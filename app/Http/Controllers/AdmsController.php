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
    /**
     * Handler utama komunikasi ADMS iClock.
     */
    public function receive(Request $request)
    {
        $table = strtoupper($request->query('table', ''));
        $body = $request->getContent();
        $path = trim($request->path(), '/');

        /*
         * 1. HANDSHAKE
         * GET /iclock/cdata
         */
        if ($request->isMethod('GET') && $path === 'iclock/cdata') {
            return $this->handshake($request);
        }

        /*
         * 2. DEVICE REQUEST
         * GET /iclock/getrequest
         */
        if ($path === 'iclock/getrequest') {
            return response('OK', 200)
                ->header('Content-Type', 'text/plain');
        }

        /*
         * 3. DEVICE COMMAND RESULT
         * POST /iclock/devicecmd
         */
        if ($path === 'iclock/devicecmd') {
            return response('OK', 200)
                ->header('Content-Type', 'text/plain');
        }

        /*
         * 4. PHOTO UPLOAD
         */
        if ($table === 'ATTPHOTO') {
            return response('OK', 200)
                ->header('Content-Type', 'text/plain');
        }

        /*
         * 5. OPERATION LOG
         */
        if ($table === 'OPERLOG') {
            $rows = preg_split('/\r\n|\r|\n/', trim($body));

            $total = 0;

            foreach ($rows as $row) {
                if (trim($row) !== '') {
                    $total++;
                }
            }

            return response('OK: ' . $total, 200)
                ->header('Content-Type', 'text/plain');
        }

        /*
         * 6. ATTENDANCE LOG
         * POST /iclock/cdata?table=ATTLOG
         */
        if ($table === 'ATTLOG') {
            $result = $this->handleAttendance($request, $body);

            return response('OK: ' . $result['received'], 200)
                ->header('Content-Type', 'text/plain');
        }

        return response('OK', 200)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Mengirim konfigurasi handshake kepada mesin.
     */
    private function handshake(Request $request)
    {
        $serial = $request->query('SN', '');

        $response =
            "GET OPTION FROM: {$serial}\r\n" .
            "Stamp=9999\r\n" .
            "OpStamp=" . time() . "\r\n" .
            "ErrorDelay=60\r\n" .
            "Delay=30\r\n" .
            "ResLogDay=18250\r\n" .
            "ResLogDelCount=10000\r\n" .
            "ResLogCount=50000\r\n" .
            "TransTimes=00:00;14:05\r\n" .
            "TransInterval=1\r\n" .
            "TransFlag=1111000000\r\n" .
            "TimeZone=7\r\n" .
            "Realtime=1\r\n" .
            "Encrypt=0";

        return response($response, 200)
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

            return [
                'received' => 0,
                'inserted' => 0,
                'duplicate' => 0,
                'invalid' => 0,
            ];
        }

        $rows = preg_split('/\r\n|\r|\n/', trim($body));

        $received = 0;
        $inserted = 0;
        $duplicate = 0;
        $invalid = 0;

        foreach ($rows as $row) {
            if (trim($row) === '') {
                continue;
            }

            // Jumlah baris yang diterima dari mesin.
            $received++;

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

                if (
                    !$date ||
                    $date->format('Y-m-d H:i:s') !== $timestamp
                ) {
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

            // Cek duplikasi berdasarkan mesin, PIN, dan timestamp
            $check = DB::table('wh_attendances')
                ->where('idmesin', $idmesin)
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

            $inserted++;
        }

        // Trigger Live Absensi jika ada transaksi baru
        if ($inserted > 0) {
            Cache::put(
                'live_attendance_updated',
                (string) Str::uuid(),
                now()->addDay()
            );
        }

        return [
            'received' => $received,
            'inserted' => $inserted,
            'duplicate' => $duplicate,
            'invalid' => $invalid,
        ];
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

    public function liveCheck(Request $request)
    {
        $date = $request->input('date', Carbon::today()->toDateString());

        if ($date !== Carbon::today()->toDateString()) {
            return response()->json([
                'updated' => null
            ]);
        }

        return response()->json([
            'updated' => Cache::get('live_attendance_updated', null)
        ]);
    }

}
