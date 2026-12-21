<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AdmsController extends Controller
{
    public function receive(Request $request)
    {
        $table = strtoupper($request->query('table', ''));
        $body = $request->getContent();
        $path = $request->path();

        // Logging request GET dari mesin
        if ($request->isMethod('GET')) {
            Log::info('ADMS GET REQUEST', [
                'path' => $path,
                'query' => $request->query(),
                'ip' => $request->ip(),
                'serial' => $request->query('SN'),
            ]);
        }

        // Respons khusus untuk ADMS getrequest
        if ($path === 'iclock/getrequest') {
            return response('OK', 200)
                ->header('Content-Type', 'text/plain');
        }

        // Upload foto: tidak diproses sebagai absensi
        if ($table === 'ATTPHOTO') {
            return response('OK', 200)
                ->header('Content-Type', 'text/plain');
        }

        // Proses transaksi fingerprint
        if ($table === 'ATTLOG') {
            $this->handleAttendance($request, $body);
        }

        return response('OK - ' . now()->format('Y-m-d H:i:s'), 200)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Memproses data ATTLOG dari mesin fingerprint.
     */
    private function handleAttendance(Request $request, $body)
    {
        $ip = $request->ip();
        $serial = $request->query('SN');

        // Identifikasi mesin berdasarkan IP
        $idmesin = $this->resolveDeviceId($ip);

        if (!$idmesin) {
            Log::warning('ADMS UNKNOWN DEVICE', [
                'serial' => $serial,
                'ip' => $ip,
            ]);

            return;
        }

        $rows = preg_split('/\r\n|\r|\n/', trim($body));

        $total = 0;
        $duplicate = 0;
        $invalid = 0;

        foreach ($rows as $row) {
            if (trim($row) === '') {
                continue;
            }

            $data = explode("\t", $row);

            if (count($data) < 4) {
                $invalid++;
                continue;
            }

            $pin = trim($data[0]);
            $timestamp = trim($data[1]);
            $state = trim($data[2]);
            $verify = trim($data[3]);

            // Validasi data wajib
            if (
                $pin === '' ||
                $timestamp === '' ||
                $state === '' ||
                $verify === ''
            ) {
                $invalid++;
                continue;
            }

            // Validasi format timestamp
            try {
                $date = Carbon::createFromFormat(
                    '!Y-m-d H:i:s',
                    $timestamp,
                    'Asia/Jakarta'
                );

                if (!$date || $date->format('Y-m-d H:i:s') !== $timestamp) {
                    $invalid++;
                    continue;
                }

            } catch (\Throwable $e) {
                $invalid++;
                continue;
            }

            // Pastikan PIN terdaftar di wh_users
            $userExists = DB::table('wh_users')
                ->where('username', $pin)
                ->exists();

            if (!$userExists) {
                Log::warning('ADMS USER NOT FOUND', [
                    'pin' => $pin,
                    'ip' => $ip,
                    'serial' => $serial,
                ]);

                $invalid++;
                continue;
            }

            // Cek duplikasi berdasarkan identitas transaksi
            $check = DB::table('wh_attendances')
                ->where('username', $pin)
                ->where('timestamp', $timestamp)
                ->exists();

            if ($check) {
                $duplicate++;
                continue;
            }

            // Simpan transaksi fingerprint
            DB::table('wh_attendances')->insert([
                'uid' => (string) Str::uuid(),
                'username' => $pin,
                'state' => $state,
                'type' => $verify,
                'timestamp' => $timestamp,
                'idmesin' => $idmesin,
                'wh_manual_id' => null,
            ]);

            $total++;
        }
        // Trigger Live Absensi jika ada transaksi baru
        if ($total > 0) {
            Cache::put(
                'live_attendance_updated',
                (string) Str::uuid(),
                now()->addDay()
            );
        }
    }

    /**
     * Mapping IP perangkat ke ID mesin.
     */
    private function resolveDeviceId($ip)
    {
        $devices = array_flip(
            array_filter(config('app.attendance_devices'))
        );

        return $devices[$ip] ?? null;
    }

    /**
     * Mengecek perubahan data Live Absensi.
     */
    public function liveCheck()
    {
        return response()->json([
            'updated' => Cache::get('live_attendance_updated', null)
        ]);
    }
}
