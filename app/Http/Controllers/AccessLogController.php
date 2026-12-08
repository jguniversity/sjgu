<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LinkProtectionAccess;
use Jenssegers\Agent\Agent;

class AccessLogController extends Controller
{
    public function index(Request $request)
    {
        $query = LinkProtectionAccess::with([
            'user',
            'protection.protectable'
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter berdasarkan jenis proteksi
        if ($request->filled('protection_type')) {
            $query->whereHas('protection', function ($q) use ($request) {
                $q->where('protection_type', $request->protection_type);
            });
        }

        // Filter berdasarkan pengguna
        if ($request->filled('user')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->user . '%');
            });
        }

        if ($request->filled('shortlink')) {
            $query->whereHas('protection', function ($q) use ($request) {
                $q->whereHasMorph('protectable', [
                    \App\Models\Data::class
                ], function ($q) use ($request) {
                    $q->where('shortlink', 'like', '%' . $request->shortlink . '%');
                });
            });
        }

        $logs = $query->latest()->paginate(20)->withQueryString();

        return view('data.access-logs.index', compact('logs'));
    }
    public function detail($id)
    {
        $log = LinkProtectionAccess::with([
            'user',
            'protection.protectable'
        ])->findOrFail($id);

        $agent = new Agent();
        $agent->setUserAgent($log->user_agent);

        $browser = $agent->browser() ?: 'Tidak diketahui';
        $platform = $agent->platform() ?: 'Tidak diketahui';

        if ($agent->isTablet()) {
            $device = 'Tablet';
        } elseif ($agent->isMobile()) {
            $device = 'Mobile';
        } elseif ($agent->isDesktop()) {
            $device = 'Desktop';
        } else {
            $device = 'Tidak diketahui';
        }

        return view('data.access-logs.detail', compact(
            'log',
            'browser',
            'platform',
            'device'
        ));
    }
}