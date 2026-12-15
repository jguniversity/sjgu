<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelLow;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Label\Label;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;
use Endroid\QrCode\Writer\PngWriter;
use Intervention\Image\Facades\Image;
use App\Models\Data;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class QrController extends Controller
{
    public function index(Request $request)
    {
        return view('qr.index');            
    }

    public function qrcode(Request $request)
    {
        $data = route('qrcode')."?data=X";
        if($request->data){
            $data = $request->data;
        }
        $writer = new PngWriter();
        
        // Create QR code
        $qrCode = QrCode::create($data)
            ->setEncoding(new Encoding('UTF-8'))
            ->setErrorCorrectionLevel(new ErrorCorrectionLevelLow())
            ->setSize(350)
            ->setMargin(2)
            ->setRoundBlockSizeMode(new RoundBlockSizeModeMargin())
            ->setForegroundColor(new Color(0, 0, 0))
            ->setBackgroundColor(new Color(255, 255, 255));

        // Create generic logo
        $logo = Logo::create(public_path('/assets/img/logo-jgu-white.png'))->setResizeToWidth(80);       

        if(!$request->data){
            // Create generic label
            $label = Label::create($data)
            ->setTextColor(new Color(255, 0, 0));
            $result = $writer->write($qrCode, $logo, $label);
        } elseif($request->label) {
            $label = Label::create($request->label)
            ->setTextColor(new Color(255, 0, 0));
            $result = $writer->write($qrCode, $logo, $label);
        } else {
            $result = $writer->write($qrCode, $logo);
        }
        
        $dataUri = $result->getDataUri();

        return Image::make($dataUri)->response();
    }

    public function url($id, Request $request)
    {
        $data = Data::with('protection')
            ->where('shortlink', $id)
            ->first();

        if (!$data) {
            abort(404);
        }

        $protection = $data->protection;

        // Periksa proteksi aktif
        if ($protection && $protection->is_active) {

            // Proteksi Password
            if ($protection->protection_type === 'password') {
                return response()->view('data.protection.password', [
                    'data' => $data,
                    'protection' => $protection,
                ]);
            }
            // Proteksi PIN
            if ($protection->protection_type === 'pin') {
                return response()->view('data.protection.pin', [
                    'data' => $data,
                    'protection' => $protection,
                ]);
            }
            // Proteksi Login
            if ($protection->protection_type === 'login') {

                if (!Auth::check()) {
                    $request->session()->put(
                        'url.intended',
                        route('url.url', ['id' => $data->shortlink])
                    );

                    return response()->view('data.protection.login', [
                        'data' => $data,
                        'protection' => $protection,
                    ]);
                }

                // Catat akses yang berhasil
                $protection->accesses()->create([
                    'user_id' => Auth::id(),
                    'session_id' => $request->session()->getId(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'status' => 'allowed',
                ]);
            }
            // Proteksi Role
            if ($protection->protection_type === 'role') {

                if (!Auth::check()) {
                    $request->session()->put(
                        'url.intended',
                        route('url.url', ['id' => $data->shortlink])
                    );

                    return response()->view('data.protection.login', [
                        'data' => $data,
                        'protection' => $protection,
                    ]);
                }

                $allowedRoles = $protection->roles()
                    ->pluck('role_id')
                    ->toArray();

                $userRoles = Auth::user()->roles()
                    ->pluck('roles.id')
                    ->toArray();

                $hasAccess = !empty(array_intersect($allowedRoles, $userRoles));

                // Catat percobaan akses
                $protection->accesses()->create([
                    'user_id' => Auth::id(),
                    'session_id' => $request->session()->getId(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'status' => $hasAccess ? 'allowed' : 'denied',
                ]);

                if (!$hasAccess) {
                    return response()->view('data.protection.role-denied', [
                        'data' => $data,
                        'protection' => $protection,
                    ]);
                }
            }

            // Proteksi Formulir
            if ($protection->protection_type === 'form') {
                return response()->view('data.protection.form', [
                    'data' => $data,
                    'protection' => $protection,
                    'hasSessionAccess' => $request->session()->get('shortlink_form_' . $data->id, false)
                ]);
            }
        }

        // Penghitungan views setiap 30 menit
        $sessionKey = 'shortlink_view_' . $data->id;

        $lastVisit = $request->session()->get($sessionKey);

        if (!$lastVisit || now()->diffInMinutes($lastVisit) >= 30) {
            $data->increment('views');

            $request->session()->put($sessionKey, now());
        }

        return redirect()->away($data->url);
    }

    public function confirmForm($id, Request $request)
    {
        $data = Data::with('protection')
            ->where('shortlink', $id)
            ->first();

        if (!$data) {
            abort(404);
        }

        $protection = $data->protection;

        if (
            !$protection ||
            !$protection->is_active ||
            $protection->protection_type !== 'form'
        ) {
            abort(403);
        }

        if (empty($data->url)) {
            abort(404);
        }

        // Simpan submission
        $protection->submissions()->create([
            'session_id' => $request->session()->getId(),
            'ip_address' => $request->ip(),
            'data' => [
                'type' => 'shortlink',
                'shortlink' => $data->shortlink,
                'confirmed_at' => now()->toDateTimeString(),
            ],
        ]);

        // Catat akses berhasil
        $protection->accesses()->create([
            'user_id' => Auth::check() ? Auth::id() : null,
            'session_id' => $request->session()->getId(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'allowed',
        ]);

        // Simpan session akses form
        $sessionKey = 'shortlink_form_' . $data->id;
        $request->session()->put($sessionKey, true);

        // Catat views jika belum dihitung dalam 30 menit
        $viewSessionKey = 'shortlink_view_' . $data->id;
        $lastVisit = $request->session()->get($viewSessionKey);

        if (!$lastVisit || now()->diffInMinutes($lastVisit) >= 30) {
            $data->increment('views');
            $request->session()->put($viewSessionKey, now());
        }

        // Langsung menuju URL tujuan setelah konfirmasi
        return redirect()->away($data->url);
    }

    public function confirmPassword($id, Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);
        $data = Data::with('protection')
            ->where('shortlink', $id)
            ->first();
        if (!$data) {
            abort(404);
        }
        $protection = $data->protection;
        if (
            !$protection ||
            !$protection->is_active ||
            $protection->protection_type !== 'password'
        ) {
            abort(403);
        }
        // Periksa password
        if (!Hash::check($request->password, $protection->password_hash)) {

            $protection->accesses()->create([
                'user_id' => Auth::id(),
                'session_id' => $request->session()->getId(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'denied',
            ]);

            return back()->withErrors([
                'password' => 'Password yang Anda masukkan salah.',
            ]);
        }
        // Catat password yang benar
        $protection->accesses()->create([
            'user_id' => Auth::id(),
            'session_id' => $request->session()->getId(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'allowed',
        ]);
        // Password benar, langsung hitung klik jika memenuhi interval
        $sessionKey = 'shortlink_view_' . $data->id;
        $lastVisit = $request->session()->get($sessionKey);
        if (!$lastVisit || now()->diffInMinutes($lastVisit) >= 30) {
            $data->increment('views');
            $request->session()->put($sessionKey, now());
        }
        // Langsung arahkan ke URL tujuan
        return redirect()->away($data->url);
    }
    
    public function confirmPin($id, Request $request)
    {
        $request->validate([
            'pin' => ['required', 'digits:6'],
        ]);

        $data = Data::with('protection')
            ->where('shortlink', $id)
            ->first();

        if (!$data) {
            abort(404);
        }

        $protection = $data->protection;

        if (
            !$protection ||
            !$protection->is_active ||
            $protection->protection_type !== 'pin'
        ) {
            abort(403);
        }

        // Periksa PIN
        if (!Hash::check($request->pin, $protection->pin_hash)) {

            $protection->accesses()->create([
                'user_id' => Auth::id(),
                'session_id' => $request->session()->getId(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'denied',
            ]);

            return back()->withErrors([
                'pin' => 'PIN yang Anda masukkan salah.',
            ]);
        }

        // Catat PIN yang benar
        $protection->accesses()->create([
            'user_id' => Auth::id(),
            'session_id' => $request->session()->getId(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'allowed',
        ]);

        // PIN benar, hitung klik jika memenuhi interval 30 menit
        $sessionKey = 'shortlink_view_' . $data->id;
        $lastVisit = $request->session()->get($sessionKey);

        if (!$lastVisit || now()->diffInMinutes($lastVisit) >= 30) {
            $data->increment('views');
            $request->session()->put($sessionKey, now());
        }

        return redirect()->away($data->url);
    }
}
