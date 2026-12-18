<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LinkProtectionAccess;
use Jenssegers\Agent\Agent;
use App\Models\Data;
use App\Models\MicrositeLink;
use App\Models\LinkProtectionSubmission;

class AccessLogController extends Controller
{
    public function index(Request $request)
    {

    dd([
        'request_ip' => $request->ip(),
        'remote_addr' => $request->server('REMOTE_ADDR'),
        'forwarded_for' => $request->header('X-Forwarded-For'),
        'real_ip' => $request->header('X-Real-IP'),
        'cf_connecting_ip' => $request->header('CF-Connecting-IP'),
    ]);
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
                    \App\Models\Data::class,
                    \App\Models\MicrositeLink::class,
                ], function ($q, $type) use ($request) {

                    if ($type === \App\Models\Data::class) {
                        $q->where('shortlink', 'like', '%' . $request->shortlink . '%');
                    }

                    if ($type === \App\Models\MicrositeLink::class) {
                        $q->where('title', 'like', '%' . $request->shortlink . '%');
                    }
                });
            });
        }

        $logs = $query->latest()->paginate(10)->withQueryString();

        return view('data.access-logs.index', compact('logs'));
    }

    public function detail($id)
    {
        $log = LinkProtectionAccess::with([
            'user',
            'protection.protectable'
        ])->findOrFail($id);

        $protectable = $log->protection->protectable;

        if ($protectable instanceof Data) {
            $linkName = $protectable->shortlink;
            $linkType = 'Shortlink';
        } elseif ($protectable instanceof MicrositeLink) {
            $linkName = $protectable->title;
            $linkType = 'Microsite';
        } else {
            $linkName = '-';
            $linkType = '-';
        }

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
            'device',
            'linkName',
            'linkType'
        ));
    }

    public function submissions(Request $request)
    {
        $query = LinkProtectionSubmission::with([
            'protection.protectable'
        ])->whereHas('protection', function ($q) {
            $q->where('protection_type', 'form');
        });

        if ($request->type === 'shortlink') {
            $query->whereHas('protection', function ($q) {
                $q->whereHasMorph('protectable', [
                    \App\Models\Data::class
                ]);
            });
        } elseif ($request->type === 'microsite') {
            $query->whereHas('protection', function ($q) {
                $q->whereHasMorph('protectable', [
                    \App\Models\MicrositeLink::class
                ]);
            });
        }

        if ($request->filled('ip_address')) {
            $query->where('ip_address', 'like', '%' . $request->ip_address . '%');
        }

        $submissions = $query->latest()->paginate(10)->withQueryString();

        return view('data.access-logs.submissions', compact('submissions'));
    }

    public function detailSubmission($id)
    {
        $submission = LinkProtectionSubmission::with([
            'protection.protectable'
        ])->findOrFail($id);

        $protectable = optional($submission->protection)->protectable;

        $submissionData = $submission->data ?? [];

        return view('data.access-logs.submission-detail', compact(
            'submission',
            'protectable',
            'submissionData'
        ));
    }
}