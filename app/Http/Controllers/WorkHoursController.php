<?php

namespace App\Http\Controllers;

use App\Exports\RekapJamKerja;
use Rats\Zkteco\Lib\ZKTeco;
use Rats\Zkteco\Lib\Helper\Util;
use Rats\Zkteco\Lib\Helper\Device;
use App\Models\WhUser;
use App\Models\WhAttendance;
use App\Models\WhUserGroup;
use App\Models\WhUserUnit;
use App\Models\WhPublicHoliday;
use Yajra\DataTables\DataTables;
use Auth;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use App\Mail\WeeklyAttendanceReportMail;
use App\Models\DocDepartment;
use Mail;
use App\Jobs\JobNotificationWA;
use Illuminate\Support\Facades\Artisan;

class WorkHoursController extends Controller
{
    //
    public function wh(Request $request){
        if ($request->isMethod('post')) {
            if(Auth::user()->hasRole('HR')){
                $this->validate($request, 
                    [ 
                        'range'=> ['required', 'string', 'max:191'],
                        'select_user' => ['required'],
                    ],
                    [
                        'range.required' => 'Periode tanggal wajib ditentukan.',
                        'select_user.required' => 'Akun wajib dipilih.',
                    ]
                );
                $username = $request->select_user;
            } else {
                $this->validate($request, 
                    [ 
                        'range'=> ['required', 'string', 'max:191']
                    ],
                    [
                        'range.required' => 'Periode tanggal wajib ditentukan.'
                    ]
                );
                $username = Auth::user()->username;
            }
            return $this->whr_view($username, $request);
        } else {
            $user = WhUser::where('status',1)->with('user')->select('*')->orderBy('name')->get();
            $lastData = WhAttendance::orderByDesc('timestamp')->first();
            return view('wh.index', compact('user', 'lastData')); 
        }
    }

    public function whr(Request $request){
        if ($request->isMethod('post')) {
            $start = Carbon::now()->subMonth(1)->startOfDay()->day(20);
            $end = Carbon::now();
                if($request->range != "" && $request->range != null && $request->range != "Invalid date - Invalid date"){
                    $x = explode(" - ",$request->range);
                    $start = date('Y-m-d 00:00',strtotime($x[0]));
                    $end = date('Y-m-d 23:59',strtotime($x[1]));
                }
            $query = ($request->grup == null ? "":" && u.group_id = '".$request->grup."'");
            $query2 = ($request->unit == null ? "":" && u.unit_id = '".$request->unit."'");
            // dd($query)
            $data = DB::select( DB::raw("SELECT users.name AS name2, u.name, IFNULL(u.username,u.username_old) as username, 
                uu.title as unit, a.hari, a.total, users.id AS usrid, u.group_id
                from wh_users u
                LEFT JOIN wh_user_groups g on g.uid = u.group_id
                LEFT JOIN wh_user_units uu on uu.uid = u.unit_id
                LEFT JOIN users ON users.username = u.username
                LEFT JOIN (
                    SELECT username, COUNT(hari) as hari,
                    CONCAT(FLOOR(SUM( TIME_TO_SEC( `total_jam` ))/3600),':',FLOOR(SUM( TIME_TO_SEC( `total_jam` ))/60)%60,':',SUM( TIME_TO_SEC( `total_jam` ))%60) AS total 
                    from (
                        SELECT tanggal, username, COUNT(total_jam) as hari, max(total_jam) as total_jam
                        FROM (
                            SELECT DATE(`timestamp`) AS tanggal, username, TIMEDIFF(MAX(`timestamp`), MIN(`timestamp`)) AS total_jam 
                            FROM wh_attendances
                            GROUP BY tanggal, username
                            UNION ALL
                            SELECT
                                ph.date as tanggal,
                                IFNULL(username,username_old) as username,
                                TIME('08:00:00') as total_jam
                            FROM
                                wh_users u
                                JOIN wh_public_holidays ph ON u.username != ph.id
                            GROUP BY IFNULL(username,username_old), id, ph.date, total_jam
                            ORDER BY tanggal, total_jam desc
                        ) x
                        WHERE tanggal >= '$start' && tanggal <= '$end'
                        GROUP BY tanggal, username
                    ) x2
                    GROUP BY username
                ) a on a.username = IFNULL(u.username,u.username_old)
                WHERE u.status = 1 ".$query.$query2."
                GROUP BY IFNULL(u.username,u.username_old), u.name, users.name, users.id, u.group_id, u.unit_id, uu.title, a.hari, a.total
                ORDER BY hari desc, total desc
                ") );
            $periode = Carbon::parse($start)->translatedFormat("d F Y")." - ".Carbon::parse($end)->translatedFormat("d F Y");
            $group_name = WhUserGroup::where('uid',$request->grup)->first();
            $gg = "";
            if($request->grup != null){
                $gg = " ".$group_name->title." ".$group_name->desc;
            }
            $unit_name = WhUserUnit::where('uid',$request->unit)->first();
            $uu = "";
            if($request->unit != null){
                $uu = "_".str_replace('/', '-', $unit_name->title);
            }
            return Excel::download(new RekapJamKerja($data,$periode,$group_name,$unit_name), 'Rekap Jam Kerja'.$gg.$uu."_".$periode.'.xlsx');
        }
        $user = WhUser::where('status',1)->with('user')->select('*')->orderBy('name')->get();
        $lastData = WhAttendance::orderByDesc('timestamp')->first();
        $group          = WhUserGroup::get();
        $unit          = WhUserUnit::get();
        return view('whr.index', compact('user', 'lastData','group', 'unit')); 
    }

    public function user_by_id(Request $request)
    {
        $data = WhUser::where('status',1)->where("group_id",$request->id)->with('user')->select('*')->orderBy('name')->get();
        if($request->id == null || $request->id == ""){
            $data = WhUser::where('status',1)->with('user')->select('*')->orderBy('name')->get();
        }
        return response()->json($data);
    }

    public function wh_data(Request $request)
    {
        $user = Auth::user();
        $isHR = $user->hasRole('HR');

        /*
        |--------------------------------------------------------------------------
        | Query utama
        |--------------------------------------------------------------------------
        */
        $query = WhAttendance::query()
            ->leftJoin('wh_users', function ($join) {
                $join->on('wh_users.username', '=', 'wh_attendances.username')
                    ->orOn('wh_users.username_old', '=', 'wh_attendances.username');
            })
            ->leftJoin('wh_user_units', 'wh_users.unit_id', '=', 'wh_user_units.uid');

        /*
        |--------------------------------------------------------------------------
        | Hak akses pengguna
        |--------------------------------------------------------------------------
        */
        if (!$isHR) {
            $oldUser = WhUser::where('username', $user->username)->first();

            $oldUsername = $oldUser && !empty($oldUser->username_old)
                ? $oldUser->username_old
                : $user->username;

            $query->where(function ($q) use ($user, $oldUsername) {
                $q->where('wh_attendances.username', $user->username)
                ->orWhere('wh_attendances.username', $oldUsername);
            });

            $query->where('wh_users.status', 1);
        }

        /*
        |--------------------------------------------------------------------------
        | Filter pengguna
        |--------------------------------------------------------------------------
        */
        $selectUser = $request->input('select_user');

        if (!empty($selectUser)) {
            $selectedUser = WhUser::where('username', $selectUser)->first();

            $oldSelectedUsername = $selectedUser && !empty($selectedUser->username_old)
                ? $selectedUser->username_old
                : $selectUser;

            $query->where(function ($q) use ($selectUser, $oldSelectedUsername) {
                $q->where('wh_attendances.username', $selectUser)
                ->orWhere('wh_attendances.username', $oldSelectedUsername);
            });

            $query->where('wh_users.status', 1);
        }

        /*
        |--------------------------------------------------------------------------
        | Filter tanggal
        |--------------------------------------------------------------------------
        */
        $selectRange = $request->input('select_range');

        try {
            if (
                !empty($selectRange) &&
                $selectRange !== 'Invalid date - Invalid date'
            ) {
                $dates = explode(' - ', $selectRange);

                if (count($dates) === 2) {
                    $startDate = Carbon::parse(trim($dates[0]))->startOfDay();
                    $endDate = Carbon::parse(trim($dates[1]))->startOfDay();

                    $query->where('wh_attendances.timestamp', '>=', $startDate)
                        ->where('wh_attendances.timestamp', '<', $endDate->addDay());
                }
            } else {
                // Default: mulai tanggal 20 bulan sebelumnya sampai hari ini.
                $startDate = Carbon::now()->subMonthNoOverflow()->startOfMonth()->day(20)->startOfDay();
                $endDate = Carbon::tomorrow()->startOfDay();

                $query->where('wh_attendances.timestamp', '>=', $startDate)
                    ->where('wh_attendances.timestamp', '<', $endDate);
            }
        } catch (\Exception $e) {
            // Jika format tanggal tidak valid, gunakan periode default.
            $startDate = Carbon::now()->subMonthNoOverflow()->startOfMonth()->day(20)->startOfDay();
            $endDate = Carbon::tomorrow()->startOfDay();

            $query->where('wh_attendances.timestamp', '>=', $startDate)
                ->where('wh_attendances.timestamp', '<', $endDate);
        }

        /*
        |--------------------------------------------------------------------------
        | Pencarian DataTables
        |--------------------------------------------------------------------------
        */
        $search = $request->input('search.value');

        // Kompatibilitas jika request search masih berupa string.
        if (is_string($request->input('search'))) {
            $search = $request->input('search');
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('wh_attendances.username', 'LIKE', "%{$search}%")
                ->orWhere('wh_users.name', 'LIKE', "%{$search}%");
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Pengelompokan data per pengguna per tanggal
        |--------------------------------------------------------------------------
        */
        $data = $query
            ->select(
                'wh_attendances.username',
                'wh_users.name',
                DB::raw('DATE(wh_attendances.timestamp) as tanggal'),
                DB::raw('MIN(wh_attendances.timestamp) as masuk'),
                DB::raw('MAX(wh_attendances.timestamp) as keluar'),
                DB::raw('TIMEDIFF(MAX(wh_attendances.timestamp), MIN(wh_attendances.timestamp)) as total_jam'),
                'wh_user_units.time_in',
                'wh_user_units.time_out',
                'wh_user_units.time_total'
            )
            ->groupBy(
                DB::raw('DATE(wh_attendances.timestamp)'),
                'wh_attendances.username',
                'wh_users.name',
                'wh_user_units.time_in',
                'wh_user_units.time_out',
                'wh_user_units.time_total'
            )
            ->orderByDesc('masuk');

        return Datatables::of($data)->make(true);
    }

    public function wh_user_attendance(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'select_range' => 'nullable|string',
        ]);

        $user = Auth::user();
        $isHR = $user->hasRole('HR');

        $username = $request->username;

        /*
        |--------------------------------------------------------------------------
        | Hak akses pengguna
        |--------------------------------------------------------------------------
        */
        if (!$isHR) {
            $oldUser = WhUser::where('username', $user->username)->first();

            $oldUsername = $oldUser && !empty($oldUser->username_old)
                ? $oldUser->username_old
                : $user->username;

            // Non-HR hanya boleh melihat absensinya sendiri.
            if (!in_array($username, [$user->username, $oldUsername])) {
                abort(403, 'Anda tidak memiliki akses melihat absensi pengguna ini.');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Identifikasi username lama dan baru
        |--------------------------------------------------------------------------
        */
        $whUser = WhUser::where('username', $username)
            ->orWhere('username_old', $username)
            ->first();

        $usernames = [$username];

        if ($whUser) {
            if (!empty($whUser->username)) {
                $usernames[] = $whUser->username;
            }

            if (!empty($whUser->username_old)) {
                $usernames[] = $whUser->username_old;
            }
        }

        $usernames = array_unique($usernames);

        /*
        |--------------------------------------------------------------------------
        | Query absensi
        |--------------------------------------------------------------------------
        */
        $query = WhAttendance::query()
            ->whereIn('wh_attendances.username', $usernames);

        // Samakan ketentuan status pengguna dengan DataTables.
        if (!$isHR) {
            $query->leftJoin('wh_users', function ($join) {
                $join->on('wh_users.username', '=', 'wh_attendances.username')
                    ->orOn('wh_users.username_old', '=', 'wh_attendances.username');
            });

            $query->where('wh_users.status', 1);
        }

        /*
        |--------------------------------------------------------------------------
        | Filter tanggal (sama dengan DataTables)
        |--------------------------------------------------------------------------
        */
        $selectRange = $request->input('select_range');

        try {
            if (
                !empty($selectRange) &&
                $selectRange !== 'Invalid date - Invalid date'
            ) {
                $dates = explode(' - ', $selectRange);

                if (count($dates) === 2) {
                    $startDate = Carbon::parse(trim($dates[0]))->startOfDay();
                    $endDate = Carbon::parse(trim($dates[1]))->startOfDay();

                    $query->where('wh_attendances.timestamp', '>=', $startDate)
                        ->where('wh_attendances.timestamp', '<', $endDate->addDay());
                } else {
                    throw new \Exception('Format tanggal tidak valid');
                }
            } else {
                // Default: tanggal 20 bulan sebelumnya sampai hari ini.
                $startDate = Carbon::now()
                    ->subMonthNoOverflow()
                    ->startOfMonth()
                    ->day(20)
                    ->startOfDay();

                $endDate = Carbon::tomorrow()->startOfDay();

                $query->where('wh_attendances.timestamp', '>=', $startDate)
                    ->where('wh_attendances.timestamp', '<', $endDate);
            }
        } catch (\Exception $e) {
            $startDate = Carbon::now()
                ->subMonthNoOverflow()
                ->startOfMonth()
                ->day(20)
                ->startOfDay();

            $endDate = Carbon::tomorrow()->startOfDay();

            $query->where('wh_attendances.timestamp', '>=', $startDate)
                ->where('wh_attendances.timestamp', '<', $endDate);
        }

        /*
        |--------------------------------------------------------------------------
        | Urutkan dan ambil data
        |--------------------------------------------------------------------------
        */
        $attendance = $query
            ->select([
                'wh_attendances.username',
                'wh_attendances.timestamp',
                'wh_attendances.state',
                'wh_attendances.type',
                'wh_attendances.idmesin',
            ])
            ->orderBy('wh_attendances.timestamp', 'desc')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Mapping data untuk modal
        |--------------------------------------------------------------------------
        */
        $states = [
            0 => 'Check In',
            1 => 'Check Out',
            2 => 'Break Out',
            3 => 'Break In',
            4 => 'OT In',
            5 => 'OT Out',
        ];

        $types = [
            0 => 'Password',
            1 => 'Fingerprint',
            2 => 'Card',
            3 => 'Face',
            4 => 'Card',
            15 => 'Face',
        ];

        $data = $attendance->map(function ($row) use ($states, $types) {
            $id = (string) $row->idmesin;

            if (in_array($id, ['1']) || preg_match('/^1\d{8}$/', $id)) {
                $machine = 'Lantai 1';
            } elseif (in_array($id, ['2']) || preg_match('/^2\d{8}$/', $id)) {
                $machine = 'Lantai 2';
            } elseif (in_array($id, ['3']) || preg_match('/^5\d{8}$/', $id)) {
                $machine = 'Lantai 5';
            } else {
                $machine = 'Tidak diketahui';
            }

            $timestamp = Carbon::parse($row->timestamp);

            return [
                'tanggal' => $timestamp->translatedFormat('d F Y'),
                'waktu' => $timestamp->format('H:i:s'),
                'status' => $states[$row->state] ?? 'Tidak diketahui',
                'metode' => $types[$row->type] ?? 'Lainnya',
                'mesin' => $machine,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function whr_data(Request $request)
    {
        $start = Carbon::now()->subMonth(1)->startOfDay()->day(20);
        $end = Carbon::now();
        if (!empty($request->get('select_range'))) {
            if($request->get('select_range') != "" && $request->get('select_range') != null 
                && $request->get('select_range') != "Invalid date - Invalid date"){
                $x = explode(" - ",$request->get('select_range'));
                $start = date('Y-m-d 00:00',strtotime($x[0]));
                $end = date('Y-m-d 23:59',strtotime($x[1]));
            }
        }

        if (!empty($request->get('select_user'))) {
            $user_id = $request->get('select_user');
            $old_user = WhUser::where('username',$user_id)->first();
            $old = ($old_user == null ? $user_id: $old_user->username_old);
            $query = (empty($request->get('select_group')) ? "":" && u.group_id = '".$request->get('select_group')."'");
            $query2 = (empty($request->get('select_unit')) ? "":" && u.unit_id = '".$request->get('select_unit')."'");
            $data = DB::select( DB::raw("SELECT users.name AS name2, u.name, IFNULL(u.username,u.username_old) as username, 
                uu.title as unit, a.hari, a.total, users.id AS usrid, u.group_id
                from wh_users u
                LEFT JOIN wh_user_groups g on g.uid = u.group_id
                LEFT JOIN wh_user_units uu on uu.uid = u.unit_id
                LEFT JOIN users ON users.username = u.username
                LEFT JOIN (
                    SELECT username, COUNT(hari) as hari,
                    CONCAT(FLOOR(SUM( TIME_TO_SEC( `total_jam` ))/3600),':',FLOOR(SUM( TIME_TO_SEC( `total_jam` ))/60)%60,':',SUM( TIME_TO_SEC( `total_jam` ))%60) AS total 
                    from (
                        SELECT tanggal, username, COUNT(total_jam) as hari, max(total_jam) as total_jam
                        FROM (
                            SELECT DATE(`timestamp`) AS tanggal, username, TIMEDIFF(MAX(`timestamp`), MIN(`timestamp`)) AS total_jam 
                            FROM wh_attendances
                            GROUP BY tanggal, username
                            UNION ALL
                            SELECT
                                ph.date as tanggal,
                                IFNULL(username,username_old) as username,
                                TIME('08:00:00') as total_jam
                            FROM
                                wh_users u
                                JOIN wh_public_holidays ph ON u.username != ph.id
                            GROUP BY IFNULL(username,username_old), id, ph.date, total_jam
                            ORDER BY tanggal, total_jam desc
                        ) x
                        WHERE tanggal >= '$start' && tanggal <= '$end'
                        GROUP BY tanggal, username
                    ) x2
                    GROUP BY username
                ) a on a.username = IFNULL(u.username,u.username_old)
                WHERE u.status = 1 ".$query.$query2." && (u.`username` = '".$user_id."' or u.`username_old` = '".$old."')
                GROUP BY IFNULL(u.username,u.username_old), u.name, users.name, users.id, u.group_id, u.unit_id, uu.title, a.hari, a.total
                ORDER BY hari desc, total desc
                ") );
        } else {
            $query = (empty($request->get('select_group')) ? "":" && u.group_id = '".$request->get('select_group')."'");
            $query2 = (empty($request->get('select_unit')) ? "":" && u.unit_id = '".$request->get('select_unit')."'");
            $data = DB::select( DB::raw("SELECT users.name AS name2, u.name, IFNULL(u.username,u.username_old) as username, 
                uu.title as unit, a.hari, a.total, users.id AS usrid, u.group_id
                from wh_users u
                LEFT JOIN wh_user_groups g on g.uid = u.group_id
                LEFT JOIN wh_user_units uu on uu.uid = u.unit_id
                LEFT JOIN users ON users.username = u.username
                LEFT JOIN (
                    SELECT username, COUNT(hari) as hari,
                    CONCAT(FLOOR(SUM( TIME_TO_SEC( `total_jam` ))/3600),':',FLOOR(SUM( TIME_TO_SEC( `total_jam` ))/60)%60,':',SUM( TIME_TO_SEC( `total_jam` ))%60) AS total 
                    from (
                        SELECT tanggal, username, COUNT(total_jam) as hari, max(total_jam) as total_jam
                        FROM (
                            SELECT DATE(`timestamp`) AS tanggal, username, TIMEDIFF(MAX(`timestamp`), MIN(`timestamp`)) AS total_jam 
                            FROM wh_attendances
                            GROUP BY tanggal, username
                            UNION ALL
                            SELECT
                                ph.date as tanggal,
                                IFNULL(username,username_old) as username,
                                TIME('08:00:00') as total_jam
                            FROM
                                wh_users u
                                JOIN wh_public_holidays ph ON u.username != ph.id
                            GROUP BY IFNULL(username,username_old), id, ph.date, total_jam
                            ORDER BY tanggal, total_jam desc
                        ) x
                        WHERE tanggal >= '$start' && tanggal <= '$end'
                        GROUP BY tanggal, username
                    ) x2
                    GROUP BY username
                ) a on a.username = IFNULL(u.username,u.username_old)
                WHERE u.status = 1 ".$query.$query2."
                GROUP BY IFNULL(u.username,u.username_old), u.name, users.name, users.id, u.group_id, u.unit_id, uu.title, a.hari, a.total
                ORDER BY hari desc, total desc"
                ) );
        }
        return Datatables::of($data)
        ->addColumn('userid', function($x){
            if($x->usrid != null){
                return Crypt::encrypt($x->usrid);
            } else {
                return null;
            }
          })
        ->rawColumns(['userid'])
        ->make(true);
    }

    public function wh_total_h(Request $request)
    {
        $start = Carbon::now()->subMonth(1)->startOfDay()->day(20);
        $end = Carbon::now();
        if (!empty($request->get('select_range'))) {
            if($request->get('select_range') != "" && $request->get('select_range') != null 
                && $request->get('select_range') != "Invalid date - Invalid date"){
                $x = explode(" - ",$request->get('select_range'));
                $start = date('Y-m-d 00:00',strtotime($x[0]));
                $end = date('Y-m-d 23:59',strtotime($x[1]));
            }
        }

        if (!empty($request->get('select_user')) || !Auth::user()->hasRole('HR') ) {
            $user_id = (Auth::user()->hasRole('HR') ? $request->get('select_user') : Auth::user()->username);
            $old_user = WhUser::where('username',$user_id)->first();
            $old = ($old_user == null ? $user_id: $old_user->username_old);
            $data = DB::select( DB::raw("SELECT CONCAT(FLOOR(SUM( TIME_TO_SEC( `jam` ))/3600),':',FLOOR(SUM( TIME_TO_SEC( `jam` ))/60)%60,':',SUM( TIME_TO_SEC( `jam` ))%60) AS total
                FROM (
                    SELECT username,MIN(`timestamp`) AS masuk, MAX(`timestamp`) AS pulang, TIMEDIFF(MAX(`timestamp`), MIN(`timestamp`))AS jam 
                    FROM wh_attendances
                    WHERE `timestamp` >= '$start' && `timestamp` <= '$end' && (`username` = '$user_id' or `username` = '$old')
                    GROUP BY DATE(`timestamp`),username
                    ORDER BY pulang DESC
                ) a 
                LEFT JOIN wh_users w ON w.username_old = a.username or w.username = a.username
                WHERE w.status = 1
                ") );
        } else {
            $data = DB::select( DB::raw("SELECT CONCAT(FLOOR(SUM( TIME_TO_SEC( `jam` ))/3600),':',FLOOR(SUM( TIME_TO_SEC( `jam` ))/60)%60,':',SUM( TIME_TO_SEC( `jam` ))%60) AS total
                FROM (
                    SELECT username,MIN(`timestamp`) AS masuk, MAX(`timestamp`) AS pulang, TIMEDIFF(MAX(`timestamp`), MIN(`timestamp`))AS jam 
                    FROM wh_attendances
                    WHERE `timestamp` >= '$start' && `timestamp` <= '$end'
                    GROUP BY DATE(`timestamp`),username
                    ORDER BY pulang DESC
                ) a 
                LEFT JOIN wh_users w ON w.username_old = a.username or w.username = a.username
                WHERE w.status = 1
                ") );
        }
        $total = 0;
        foreach($data as $d){
            $total = $d->total;
        }
        return response()->json([
            'success' => true,
            'total' => $total
        ]);
    }

    public function whr_view($username, Request $request){
        $username = str_replace("�","",$username);
        $start = Carbon::now()->subMonth(1)->startOfDay()->day(20)->translatedFormat("Y-m-d H:i");
        $end = Carbon::now()->translatedFormat("Y-m-d H:i");
        if(isset($request->range)){
            $x = explode(" - ",$request->range);
            $end = Carbon::parse($x[1]." 23:59")->translatedFormat("Y-m-d H:i");
            $start = Carbon::parse($x[0]." 00:00")->translatedFormat("Y-m-d H:i");
        }

        $user = WhUser::with('unit')->where('username',$username)->orWhere('username_old',$username)->with('user')->first();
        $time_in = ($user->unit_id == null ? "08:00:00" : $user->unit->time_in);
        $time_out = ($user->unit_id == null ? "16:00:00" : $user->unit->time_out);
        $time_total = ($user->unit_id == null ? "08:00:00" : $user->unit->time_total);
        if($user != null){
            try {
                $endX = Carbon::parse($end)->subDay(1)->translatedFormat("Y-m-d H:i");
                $data = DB::select("WITH recursive all_dates(dt) AS (
                        SELECT '$start' dt
                        UNION ALL 
                        SELECT dt + INTERVAL 1 DAY FROM all_dates WHERE dt <= '$endX'
                    )
                    SELECT DATE(d.dt) AS tanggal, IF(a.username IS NULL && h.detail IS NOT NULL,'$user->username',a.username) as username, 
                    IF(h.detail IS NULL, a.masuk, IF(a.masuk IS NULL,TIMESTAMP(tanggal,'".$time_in."'), a.masuk)) as masuk, 
					IF(h.detail IS NULL, a.keluar, IF(a.keluar IS NULL,TIMESTAMP(tanggal,'".$time_out."'), a.keluar)) as keluar,  
					IF(h.detail IS NULL, a.total_jam, IF(a.total_jam > TIME('".$time_total."'),a.total_jam,TIME('".$time_total."'))) as total_jam, 
					h.detail as libur
                    FROM all_dates d
                    LEFT JOIN (
                        SELECT DATE(`timestamp`) AS tanggal, username, MIN(`timestamp`) AS masuk, MAX(`timestamp`) AS keluar, TIMEDIFF(MAX(`timestamp`), MIN(`timestamp`))AS total_jam 
                        FROM wh_attendances
                        WHERE (`username` = '$user->username' OR username = '$user->username_old')
                        GROUP BY tanggal, username
                        ORDER BY tanggal
                    ) a
                    ON d.dt = a.`tanggal`
                    LEFT JOIN wh_public_holidays h on d.dt = h.date
                    GROUP BY d.dt, username, masuk, keluar, total_jam
                    ORDER BY d.dt
                ") ;
               
            } catch (\Exception $e) {
                $startX = Carbon::parse($start)->translatedFormat("Y-m-d");
                $data = DB::select("SELECT v.tanggal, IF(a.username IS NULL && h.detail IS NOT NULL,'$user->username',a.username) as username, 
                IF(h.detail IS NULL, a.masuk, IF(a.masuk IS NULL,TIMESTAMP(v.tanggal,'".$time_in."'), a.masuk)) as masuk, 
                IF(h.detail IS NULL, a.keluar, IF(a.keluar IS NULL,TIMESTAMP(v.tanggal,'".$time_out."'), a.keluar)) as keluar,  
                IF(h.detail IS NULL, a.total_jam, IF(a.total_jam > TIME('".$time_total."'),a.total_jam,TIME('".$time_total."'))) as total_jam, 
                h.detail as libur   
                FROM  
                    (SELECT ADDDATE('$startX',t4.i*10000 + t3.i*1000 + t2.i*100 + t1.i*10 + t0.i) tanggal FROM
                    (SELECT 0 i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) t0,
                    (SELECT 0 i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) t1,
                    (SELECT 0 i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) t2,
                    (SELECT 0 i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) t3,
                    (SELECT 0 i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) t4) 
                    v
                    LEFT JOIN (
                        SELECT DATE(`timestamp`) AS tanggal, username, MIN(`timestamp`) AS masuk, MAX(`timestamp`) AS keluar, TIMEDIFF(MAX(`timestamp`), MIN(`timestamp`))AS total_jam 
                        FROM wh_attendances
                        WHERE (`username` = '$user->username' OR username = '$user->username_old')
                        GROUP BY tanggal, username
                        ORDER BY tanggal
                    ) a
                    ON v.tanggal = a.`tanggal`
                    LEFT JOIN wh_public_holidays h on v.tanggal = h.date
                    WHERE v.tanggal BETWEEN '$startX' AND '$end'
                    GROUP BY v.tanggal, username, masuk, keluar, total_jam, h.detail
                    ORDER BY v.tanggal;
                ") ;
            }
            // dd($data);
            $periode = Carbon::parse($start)->translatedFormat("d F Y")." - ".Carbon::parse($end)->translatedFormat("d F Y");
            $link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

            $photo = 'assets/img/biophoto/face/'.$username.'.jpg';
            if(file_exists(public_path($photo))){
                $photo = asset($photo);
            } else {
                $photo = null;
            }
            return view('whr.view', compact('user', 'data', 'periode','link', 'photo', 'time_in', 'time_out', 'time_total')); 
        } else {
            abort(403, "User tidak ditemukan!");
        }
    }


    public function whr_live(Request $request)
    {
        $date = $request->input('date', Carbon::today()->toDateString());

        // Validasi tanggal
        try {
            $date = Carbon::createFromFormat('Y-m-d', $date)->toDateString();

            if ($date > Carbon::today()->toDateString()) {
                $date = Carbon::today()->toDateString();
            }
        } catch (\Exception $e) {
            $date = Carbon::today()->toDateString();
        }

        $summary = DB::table('wh_attendances')
            ->whereDate('timestamp', $date)
            ->selectRaw("
                COUNT(DISTINCT username) as total,

                COUNT(DISTINCT CASE WHEN state = 0 THEN username END) as check_in,
                COUNT(DISTINCT CASE WHEN state = 1 THEN username END) as check_out,
                COUNT(DISTINCT CASE WHEN state = 4 THEN username END) as ot_in,
                COUNT(DISTINCT CASE WHEN state = 5 THEN username END) as ot_out,

                COUNT(DISTINCT CASE
                    WHEN state NOT IN (0,1,4,5) OR state IS NULL
                    THEN username
                END) as unknown_state
            ")
            ->first();

        return view('whr.live', compact('summary', 'date'));
    }

    public function whr_live_data(Request $request)
    {
        $dateInput = $request->input('date', Carbon::today()->toDateString());

        try {
            $parsedDate = Carbon::createFromFormat('!Y-m-d', $dateInput);

            if (!$parsedDate || $parsedDate->format('Y-m-d') !== $dateInput) {
                $dateInput = Carbon::today()->toDateString();
            } elseif ($dateInput > Carbon::today()->toDateString()) {
                $dateInput = Carbon::today()->toDateString();
            }
        } catch (\Exception $e) {
            $dateInput = Carbon::today()->toDateString();
        }

        $query = DB::table('wh_attendances as wa')
            ->leftJoin('wh_users as wu', 'wu.username', '=', 'wa.username')
            ->leftJoin('users as u', 'u.username', '=', 'wa.username')
            ->whereDate('wa.timestamp', $dateInput)
            ->orderBy('wa.timestamp', 'desc')
            ->select([
                'wa.uid',
                'wa.username',
                'wa.timestamp',
                'wa.idmesin',
                'wa.state',
                'wa.type',
                DB::raw("
                    COALESCE(
                        NULLIF(u.name, ''),
                        NULLIF(wu.name, ''),
                        '-'
                    ) as name
                ")
            ]);

        return DataTables::of($query)

            ->filter(function ($query) use ($request) {

                $keyword = trim($request->input('search.value', ''));

                if ($keyword !== '') {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('u.name', 'LIKE', "%{$keyword}%")
                            ->orWhere('wu.name', 'LIKE', "%{$keyword}%")
                            ->orWhere('wa.username', 'LIKE', "%{$keyword}%");
                    });
                }

                $state = $request->input('state');

                if ($state === 'unknown') {
                    $query->where(function ($q) {
                        $q->whereNotIn('wa.state', [0, 1, 2, 3, 4, 5])
                            ->orWhereNull('wa.state');
                    });
                } elseif ($state !== null && $state !== '') {
                    $query->where('wa.state', $state);
                }
            })

            ->addColumn('machine', function ($row) {
                $id = (string) $row->idmesin;

                if ($id === '1') return 'Lantai 1';
                if ($id === '2') return 'Lantai 2';
                if ($id === '3') return 'Lantai 5';

                if (preg_match('/^1\d{8}$/', $id)) return 'Lantai 1';
                if (preg_match('/^2\d{8}$/', $id)) return 'Lantai 2';
                if (preg_match('/^5\d{8}$/', $id)) return 'Lantai 5';

                return 'Tidak diketahui';
            })

            ->addColumn('status', function ($row) {
                $states = [
                    0 => 'Check In',
                    1 => 'Check Out',
                    2 => 'Break Out',
                    3 => 'Break In',
                    4 => 'OT In',
                    5 => 'OT Out',
                ];

                $types = [
                    0 => 'Password',
                    1 => 'Fingerprint',
                    2 => 'Card',
                    3 => 'Face',
                    4 => 'Card',
                    15 => 'Face',
                ];

                $state = $states[$row->state] ?? 'Tidak diketahui';
                $type = $types[$row->type] ?? 'Lainnya';

                return $state . ' | ' . $type;
            })

            ->make(true);
    }
    
    public function syncMachineTime(Request $request)
    {
        $request->validate([
            'machine' => 'required|integer|in:1,2,3',
        ]);

        $devices = [
            1 => [
                'ip' => config('app.attendance_devices.1'),
                'floor' => 1,
            ],
            2 => [
                'ip' => config('app.attendance_devices.2'),
                'floor' => 2,
            ],
            3 => [
                'ip' => config('app.attendance_devices.3'),
                'floor' => 5,
            ],
        ];

        $machine = (int) $request->machine;
        $device = $devices[$machine];

        $ip = $device['ip'];
        $floor = $device['floor'];

        if (empty($ip)) {
            return response()->json([
                'success' => false,
                'message' => "IP mesin lantai {$floor} belum dikonfigurasi.",
            ], 500);
        }

        $zk = new ZKTeco($ip, 4370);
        $connected = false;
        $disabled = false;

        try {
            if (!$zk->connect()) {
                return response()->json([
                    'success' => false,
                    'message' => "Gagal terhubung ke mesin lantai {$floor}.",
                ], 500);
            }

            $connected = true;

            // Disable mesin sementara
            $disableResult = Device::disable($zk);

            if ($disableResult === false) {
                throw new \Exception('Gagal menonaktifkan mesin.');
            }

            $disabled = true;

            $deviceInfo = [
                'serial' => $zk->serialNumber(),
                'name' => $zk->deviceName(),
                'version' => $zk->version(),
                'os_version' => $zk->osVersion(),
                'platform' => $zk->platform(),
                'firmware' => $zk->fmVersion(),
            ];

            // Ambil waktu mesin sebelum sinkronisasi
            $machineTimeBefore = $zk->getTime();

            if (!$machineTimeBefore) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membaca waktu mesin sebelum sinkronisasi.',
                ], 500);
            }

            // Ambil waktu server Jakarta
            $serverTime = now('Asia/Jakarta')->format('Y-m-d H:i:s');

            // Kirim waktu server ke mesin
            $result = $this->setMachineTime($zk, $serverTime);

            if ($result === false) {
                return response()->json([
                    'success' => false,
                    'message' => "Gagal mengirim waktu ke mesin lantai {$floor}.",
                ], 500);
            }

            // Verifikasi waktu mesin setelah sinkronisasi
            // Baca waktu mesin
            $zk->_section = 'TIME READ DEBUG';

            $command = Util::CMD_GET_TIME;
            $ret = $zk->_command($command, '');

            $rawTime = is_string($ret) ? bin2hex($ret) : null;

            $reversedTime = $rawTime
                ? Util::reverseHex($rawTime)
                : null;

            $decodedTime = $reversedTime
                ? Util::decodeTime(hexdec($reversedTime))
                : false;

            $machineTime = $decodedTime;

            if (!$machineTime) {
                return response()->json([
                    'success' => false,
                    'message' => 'Perintah terkirim, tetapi gagal membaca ulang waktu mesin.',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => "Sinkronisasi waktu mesin lantai {$floor} berhasil.",
                'machine_time_before' => $machineTimeBefore,
                'server_time' => $serverTime,
                'machine_time' => $machineTime,
            ]);

        } catch (\Throwable $e) {
            \Log::error('SYNC MACHINE TIME ERROR', [
                'machine' => $machine,
                'floor' => $floor,
                'ip' => $ip,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat sinkronisasi waktu mesin.',
            ], 500);

        } finally {
            // Aktifkan kembali mesin setelah proses sinkronisasi
            if ($connected && $disabled) {
                try {
                    $enableResult = Device::enable($zk);
                } catch (\Throwable $e) {
                    \Log::error('SYNC MACHINE ENABLE ERROR', [
                        'machine' => $machine,
                        'ip' => $ip,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            // Disconnect
            if ($connected) {
                try {
                    $zk->disconnect();
                } catch (\Throwable $e) {
                    \Log::warning('SYNC MACHINE DISCONNECT ERROR', [
                        'machine' => $machine,
                        'ip' => $ip,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    private function setMachineTime(ZKTeco $zk, $time)
    {
        $zk->_section = __METHOD__;

        $command = Util::CMD_SET_TIME;
        $encodedTime = Util::encodeTime($time);
        $commandString = pack('I', $encodedTime);

        $result = $zk->_command($command, $commandString);

        return $result;
    }

    //sync data from machine
    // public function whr_sync()
    // {
    //     $data = null;
    //     $i_total = 0;
    //     $info = (Auth::check() ? Auth::user()->username." : ".Auth::user()->name : "CronJob");

    //     //mesin lantai 1
    //     try {
    //         $zk = new ZKTeco(config('app.attendance_devices.1'));
    //         $idmesin = intval("1".Carbon::now()->translatedFormat("ymdH")); //mesin lt 1
    //         $i = 0;
    //         if ($zk->connect()){
    //             $data = array_reverse(app('App\Http\Controllers\ZKTecoController')->getAttendance($zk), true);
    //             $zk->disconnect(); 
    //             $breakId = null;
    //             $user = WhAttendance::where('idmesin',$idmesin)->orderByDesc('timestamp')->first();
    //             if($user){
    //                 $breakId = $user->uid;
    //             }
    //             if($data != null){
    //                     foreach ($data as $att) {
    //                         if($att['uid'] == $breakId){
    //                             break;
    //                         } else {
    //                             $check = WhAttendance::where('username', $att['userid'])
    //                                 ->where('timestamp', $att['timestamp'])
    //                                 ->first(); //mesin 1
    //                             if(!$check){
    //                                 $new_att = false;
    //                                 $new_att=WhAttendance::insert([
    //                                         'uid' => $att['uid'],
    //                                         'username' => $att['userid'],
    //                                         'state' => $att['type'],
    //                                         'timestamp' => $att['timestamp'],
    //                                         'type' => $att['state'],
    //                                         'idmesin' => $idmesin //lantai 1
    //                                 ]);
    //                                 if($new_att){
    //                                     $i++;
    //                                 }  
    //                             }
    //                         }
    //                     }
    //                     if(Auth::check()){
    //                         Log::info($info." sync data att from machine ".$idmesin.", breakid : ".$breakId.", total new : ".$i);
    //                     }
    //                 $i_total += $i;
    //                 if (env('APP_ENV') != 'local' && $zk->connect()){
    //                     $zk->clearAttendance(); // Remove attendance log only if not empty
    //                     $zk->disconnect();
    //                 }
    //             }
    //         } else {
    //             Log::info($info." machine ".$idmesin." Not Connect!");
    //         } 
    //     } catch (DecryptException $e) {
    //         Log::error($info." failed sync from machine 1");
    //         return response()->json([
    //             'success' => false,
    //             'total' => $i,
    //         ]);
    //     }
        
    //     //mesin lantai 2
    //     if(env('IP_ATTENDANCE_MACHINE_2')){
    //         try {
    //             $zk = new ZKTeco(config('app.attendance_devices.2'));
    //             $idmesin = intval("2".Carbon::now()->translatedFormat("ymdH")); //mesin lantai 2
    //             $i = 0;
    //             if ($zk->connect()){
    //                 $data = array_reverse(app('App\Http\Controllers\ZKTecoController')->getAttendance($zk), true);
    //                 $zk->disconnect();  
    //                 $breakId = null;
    //                 $user = WhAttendance::where('idmesin',$idmesin)->orderByDesc('timestamp')->first();
    //                 if($user){
    //                     $breakId = $user->uid;
    //                 }
    //                 if($data != null){
    //                         foreach ($data as $att) {
    //                             if($att['uid'] == $breakId){
    //                                 break;
    //                             } else {
    //                                 $check = WhAttendance::where('username', $att['userid'])
    //                                     ->where('timestamp', $att['timestamp'])
    //                                     ->first(); //mesin 2
    //                                 if(!$check){
    //                                     $new_att = false;
    //                                     $new_att=WhAttendance::insert([
    //                                             'uid' => $att['uid'],
    //                                             'username' => $att['userid'],
    //                                             'state' => $att['type'],
    //                                             'timestamp' => $att['timestamp'],
    //                                             'type' => $att['state'],
    //                                             'idmesin' => $idmesin //lantai
    //                                     ]);
    //                                     if($new_att){
    //                                         $i++;
    //                                     }  
    //                                 }
    //                             }
    //                         }
    //                         if(Auth::check()){
    //                             Log::info($info." sync data att from machine ".$idmesin.", breakid : ".$breakId.", total new : ".$i);
    //                         }
    //                     $i_total += $i;
    //                     if (env('APP_ENV') != 'local' && $zk->connect()){
    //                         $zk->clearAttendance(); // Remove attendance log only if not empty
    //                         $zk->disconnect();
    //                     }
    //                 }
    //             } else {
    //                 Log::info($info." machine ".$idmesin." Not Connect!");
    //             } 
    //         } catch (DecryptException $e) {
    //             Log::error($info." failed sync from machine 2");
    //             return response()->json([
    //                 'success' => false,
    //                 'total' => $i,
    //             ]);
    //         }
    //     } 
        
    //     //mesin lantai 5
    //     if(env('IP_ATTENDANCE_MACHINE_5')){
    //         try {
    //             $zk = new ZKTeco(config('app.attendance_devices.3'));
    //             $idmesin = intval("5".Carbon::now()->translatedFormat("ymdH")); //mesin lantai 5
    //             $i = 0;
    //             if ($zk->connect()){
    //                 $data = array_reverse(app('App\Http\Controllers\ZKTecoController')->getAttendance($zk), true);
    //                 $zk->disconnect();   
    //                 $breakId = null;
    //                 $user = WhAttendance::where('idmesin',$idmesin)->orderByDesc('timestamp')->first();
    //                 if($user){
    //                     $breakId = $user->uid;
    //                 }
    //                 if($data != null){
    //                         foreach ($data as $att) {
    //                             if($att['uid'] == $breakId){
    //                                 break;
    //                             } else {
    //                                 $check = WhAttendance::where('username', $att['userid'])
    //                                     ->where('timestamp', $att['timestamp'])
    //                                     ->first(); //mesin 3
    //                                 if(!$check){
    //                                     $new_att = false;
    //                                     $new_att=WhAttendance::insert([
    //                                             'uid' => $att['uid'],
    //                                             'username' => $att['userid'],
    //                                             'state' => $att['type'],
    //                                             'timestamp' => $att['timestamp'],
    //                                             'type' => $att['state'],
    //                                             'idmesin' => $idmesin //lantai
    //                                     ]);
    //                                     if($new_att){
    //                                         $i++;
    //                                     }  
    //                                 }
    //                             }
    //                         }
    //                         if(Auth::check()){
    //                             Log::info($info." sync data att from machine ".$idmesin.", breakid : ".$breakId.", total new : ".$i);
    //                         }
    //                     $i_total += $i;
    //                     if (env('APP_ENV') != 'local' && $zk->connect()){
    //                         $zk->clearAttendance(); // Remove attendance log only if not empty
    //                         $zk->disconnect();
    //                     }
    //                 }
    //             } else {
    //                 Log::info($info." machine ".$idmesin." Not Connect!");
    //             }  
    //         } catch (DecryptException $e) {
    //             Log::error($info." failed sync from machine 5");
    //             return response()->json([
    //                 'success' => false,
    //                 'total' => $i,
    //             ]);
    //         }
    //     }
    //     return response()->json([
    //         'success' => true,
    //         'total' => $i_total,
    //     ]);
    // }

    public function whr_sync()
    {
        $devices = [
            [
                'ip' => config('app.attendance_devices.1'),
                'floor' => 1,
            ],
            [
                'ip' => config('app.attendance_devices.2'),
                'floor' => 2,
            ],
            [
                'ip' => config('app.attendance_devices.3'),
                'floor' => 5,
            ],
        ];

        $success = true;
        $total = 0;
        $duplicate = 0;
        $processed = 0;

        foreach ($devices as $device) {

            $result = $this->syncAttendanceDevice(
                $device['ip'],
                $device['floor']
            );

            $total += $result['total'] ?? 0;
            $duplicate += $result['duplicate'] ?? 0;
            $processed += $result['processed'] ?? 0;

            if (!($result['success'] ?? false)) {
                $success = false;
            }
        }

        return response()->json([
            'success' => $success,
            'total' => $total,
            'duplicate' => $duplicate,
            'processed' => $processed,
        ]);
    }

    private function syncAttendanceDevice($ip, $floor)
    {
        $zk = new ZKTeco($ip);

        $total = 0;
        $duplicate = 0;
        $processed = 0;

        try {
            if (!$zk->connect()) {
                \Log::error("Gagal koneksi mesin absensi lantai {$floor}");

                return [
                    'success' => false,
                    'total' => 0,
                    'duplicate' => 0,
                    'processed' => 0,
                ];
            }

            $data = app('App\Http\Controllers\ZKTecoController')
                ->getAttendance($zk);

            if (!is_array($data)) {
                \Log::error("Gagal membaca log mesin lantai {$floor}");

                return [
                    'success' => false,
                    'total' => 0,
                    'duplicate' => 0,
                    'processed' => 0,
                ];
            }

            if (empty($data)) {
                \Log::info("Tidak ada log absensi lantai {$floor}");

                return [
                    'success' => true,
                    'total' => 0,
                    'duplicate' => 0,
                    'processed' => 0,
                ];
            }

            $idmesin = intval(
                $floor . Carbon::now()->format('ymdH')
            );

            $syncSuccess = true;

            foreach (array_reverse($data) as $att) {

                // Pastikan data log lengkap.
                if (
                    !isset($att['uid']) ||
                    !isset($att['userid']) ||
                    !isset($att['state']) ||
                    !isset($att['type']) ||
                    !isset($att['timestamp'])
                ) {
                    $syncSuccess = false;

                    \Log::error('Data absensi tidak lengkap', [
                        'floor' => $floor,
                        'data' => $att,
                    ]);

                    break;
                }

                // Cek apakah sudah masuk melalui ADMS atau manual.
                $existing = WhAttendance::where('username', $att['userid'])
                    ->where('timestamp', $att['timestamp'])
                    ->first();

                if ($existing) {

                    // Data sudah ada, tidak perlu insert ulang.
                    $duplicate++;

                } else {

                    // Pastikan PIN terdaftar.
                    $userExists = WhUser::where('username', $att['userid'])
                        ->exists();

                    if (!$userExists) {
                        $syncSuccess = false;

                        \Log::warning('PIN tidak ditemukan', [
                            'floor' => $floor,
                            'userid' => $att['userid'],
                            'timestamp' => $att['timestamp'],
                        ]);

                        break;
                    }

                    // Masukkan data baru.
                    WhAttendance::create([
                        'uid' => $att['uid'],
                        'username' => $att['userid'],
                        'state' => $att['state'],
                        'type' => $att['type'],
                        'timestamp' => $att['timestamp'],
                        'idmesin' => $idmesin,
                        'wh_manual_id' => null,
                    ]);

                    $total++;
                }

                // Verifikasi data sudah tersimpan.
                $verified = WhAttendance::where('username', $att['userid'])
                    ->where('timestamp', $att['timestamp'])
                    ->exists();

                if (!$verified) {
                    $syncSuccess = false;

                    \Log::error('Verifikasi absensi gagal', [
                        'floor' => $floor,
                        'userid' => $att['userid'],
                        'timestamp' => $att['timestamp'],
                    ]);

                    break;
                }

                $processed++;
            }

            // Hapus log hanya jika semua data berhasil diverifikasi.
            if (
                $syncSuccess &&
                $processed === count($data) &&
                env('APP_ENV') != 'local'
            ) {
                $clearResult = $zk->clearAttendance();

                if ($clearResult === false) {
                    $syncSuccess = false;

                    \Log::error("Gagal menghapus log mesin lantai {$floor}");
                } else {
                    \Log::info("Sinkronisasi berhasil dan log mesin dibersihkan", [
                        'floor' => $floor,
                        'total_log' => count($data),
                    ]);
                }
            } else {
                \Log::warning("Log mesin lantai {$floor} dipertahankan", [
                    'total_log' => count($data),
                    'processed' => $processed,
                ]);
            }

            return [
                'success' => $syncSuccess,
                'total' => $total,
                'duplicate' => $duplicate,
                'processed' => $processed,
            ];

        } catch (\Throwable $e) {

            \Log::error("Error sinkronisasi absensi lantai {$floor}", [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'total' => $total,
                'duplicate' => $duplicate,
                'processed' => $processed,
            ];

        } finally {
            $zk->disconnect();
        }
    }

    //sync data to Siakadcloud (siap.jgu.ac.id)
    public function siap_sync(Request $request){
        $date_start = null;
        $date_end = null;
        if (!empty($request->get('select_range'))) {
            if($request->get('select_range') != "" && $request->get('select_range') != null 
                && $request->get('select_range') != "Invalid date - Invalid date"){
                $x = explode(" - ",$request->get('select_range'));
                $date_start = date('Y-m-d',strtotime($x[0]));
                $date_end = date('Y-m-d',strtotime($x[1]));
            }
        }

        $conf['token_siakad'] = env('token_siakad');
        $conf['action'] = 'updatemany';
        $conf['url_siakad'] = env('url_siakad'); 
        $conf['attend_upload'] = date('Y-m-d'); // set desire date by default it today

        $start = microtime(true);
        $now = date('Y-m-d');
        if (!empty($request->get('date'))) {
            $now  = $request->get('date');
        }

        if($date_start != null){ //manual
            $result = DB::select( DB::raw("SELECT DISTINCT(a.username) AS idfinger, DATE_FORMAT(a.timestamp,'%Y-%m-%d') AS tglabsensi, 
	             concat(DATE_FORMAT(a.timestamp,'%Y-%m-%d'),' ',DATE_FORMAT(MIN(a.timestamp), '%H:%i:%s')) AS waktumasuk, 
				 IF(MIN(a.timestamp) = MAX(a.timestamp), NULL,
                 concat(DATE_FORMAT(a.timestamp,'%Y-%m-%d'),' ',DATE_FORMAT(MAX(a.timestamp), '%H:%i:%s'))) AS waktukeluar
                    FROM wh_attendances a 
                    WHERE DATE_FORMAT(a.timestamp,'%Y-%m-%d') >= '". $date_start ."' AND DATE_FORMAT(a.timestamp,'%Y-%m-%d')  <= '". $date_end ."'
                    GROUP BY a.username, DATE_FORMAT(a.timestamp,'%Y-%m-%d')
                    ORDER BY tglabsensi"
                ) );
        } else { //(-7 hari) - hari ini
            $result = DB::select( DB::raw("SELECT DISTINCT(a.username) AS idfinger, DATE_FORMAT(a.timestamp,'%Y-%m-%d') AS tglabsensi, 
            concat(DATE_FORMAT(a.timestamp,'%Y-%m-%d'),' ',DATE_FORMAT(MIN(a.timestamp), '%H:%i:%s')) AS waktumasuk, 
            IF(MIN(a.timestamp) = MAX(a.timestamp), NULL,
            concat(DATE_FORMAT(a.timestamp,'%Y-%m-%d'),' ',DATE_FORMAT(MAX(a.timestamp), '%H:%i:%s'))) AS waktukeluar
               FROM wh_attendances a 
               WHERE DATE_FORMAT(a.timestamp,'%Y-%m-%d') >= DATE_SUB('". $now ."', INTERVAL 3 DAY) AND DATE_FORMAT(a.timestamp,'%Y-%m-%d')  <= '". $now ."'
               GROUP BY a.username, DATE_FORMAT(a.timestamp,'%Y-%m-%d')
               ORDER BY tglabsensi"
           ) );
        }
        
        $respon_message = null;
        if( (count($result) == 0) ){
            echo json_encode(['message' => 'Tidak ada data absensi.']);
            $respon_message = 'Tidak ada data.';
        } else {
            $request2 = [];
            foreach($result AS $rows) {
                foreach($rows AS $key => $row) {
                    $res[$key] = $row;
                }
                $res['nomesin'] = null;
                $request2[] = $res;
            }

            $body['token'] = $conf['token_siakad'];
            $body['action'] = $conf['action'];
            $body['data'] = $request2;

            $header[] = 'Content-type: application/json';

            $response = array();
            $curl = curl_init($conf['url_siakad']);
            curl_setopt($curl, CURLOPT_HEADER, false);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));

            $json_response = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

            curl_close($curl);

            $response = json_decode($json_response, true);
            $end = microtime(true);
            $response['time'] = round($end - $start, 4);

            echo json_encode($response);
            $resp = json_decode(json_encode($response));
            $respon_message = isset($resp->message)
            ? (is_object($resp->message) || is_array($resp->message)
                ? json_encode($resp->message, JSON_UNESCAPED_UNICODE)
                : $resp->message)
            : json_encode($resp, JSON_UNESCAPED_UNICODE);
        }
        if(Auth::check()){
            $info = (Auth::check() ? Auth::user()->username." : ".Auth::user()->name : "CronJob");
            Log::info($info." - sync data att to Siakadcloud (SIAP), response : ".$respon_message);
        } else {
            Log::info("auto sync data att to Siakadcloud (SIAP), response : ".$respon_message);
        }
    }

    public function weekly_attendance_report(){
        $hr   = DocDepartment::where('name','Wakil Rektor II')->first();
        if($hr){
            $data['email'] = $hr->email;
            $data['name'] = $hr->name;
        } else {
            $data['email'] = "no-reply@jgu.ac.id";
            $data['name'] = "(REPORT ATT ERROR)";
        }
        $data['item1'] = array();
        $data['item2'] = array();
        $date_start = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $today = new Carbon();
        if($today->dayOfWeek <= Carbon::FRIDAY){
            $date_end = $today->endOfDay();
        } else {
            $date_end =  Carbon::now()->startOfWeek(Carbon::MONDAY)->addDays(4)->endOfDay();
        }
        $diff = $date_start->diffInDays($date_end);
        $data['period'] = $date_start->format('Y-m-d')." - ".$date_end->format('Y-m-d');
        $period = $date_start->format('d M Y')." s/d ".$date_end->format('d M Y');
        $data['subject'] = "Absensi Karyawan (".$period.")";
        $data['messages'] = "Berikut ini merupakan data karyawan yang pernah <b>TIDAK MASUK</b> berdasarkan mesin absen dalam minggu ini (<b>".$period."</b>) :";
        $x = DB::select( DB::raw("SELECT IFNULL(u.username,u.`username_old`) AS ID, u.name, IFNULL(tt.days,0) AS hari, u.group_id
        FROM 
        (
				SELECT username, COUNT(hari) as days,
                    CONCAT(FLOOR(SUM( TIME_TO_SEC( `total_jam` ))/3600),':',FLOOR(SUM( TIME_TO_SEC( `total_jam` ))/60)%60,':',SUM( TIME_TO_SEC( `total_jam` ))%60) AS total 
                    from (
                        SELECT tanggal, username, COUNT(total_jam) as hari, max(total_jam) as total_jam
                        FROM (
                            SELECT DATE(`timestamp`) AS tanggal, username, TIMEDIFF(MAX(`timestamp`), MIN(`timestamp`)) AS total_jam 
                            FROM wh_attendances
                            GROUP BY tanggal, username
                            UNION ALL
                            SELECT
                                ph.date as tanggal,
                                IFNULL(username,username_old) as username,
                                TIME('08:00:00') as total_jam
                            FROM
                                wh_users u
                                JOIN wh_public_holidays ph ON u.username != ph.id
                            GROUP BY IFNULL(username,username_old), id, ph.date, total_jam
                            ORDER BY tanggal, total_jam desc
                        ) x
                        WHERE tanggal >= '".$date_start."' && tanggal <= '".$date_end."'
                        GROUP BY tanggal, username
                    ) x2
                    GROUP BY username
				) AS tt
        RIGHT JOIN wh_users u ON tt.username = u.username
        WHERE u.`status` = 1 && IFNULL(tt.days,0) <= ".$diff." && (u.group_id = 'JF' OR u.group_id = 'JE')
        ORDER BY u.group_id DESC, hari, u.name
        ") );
       
        $list_wa = "";
        $separatorAdded = false;
        foreach($x as $d){
            $x = [$d->name,(($diff+1) - $d->hari),$d->ID];
            if($d->group_id == 'JF'){
                array_push($data['item1'],$x);
                $list_wa = $list_wa."\n ".(($diff+1) - $d->hari)." hari: ".$d->name." ";
            } else {
                if (!$separatorAdded) {
                    $list_wa .= "\n❎---eksternal---❎";
                    $separatorAdded = true;
                }
                array_push($data['item2'],$x);
                $list_wa = $list_wa."\n ".(($diff+1) - $d->hari)." hari: ".$d->name;
            }
        }
        $data['catatan'] = "<br>Untuk melihat data karyawan secara keseluruhan dapat diakses melalui tautan berikut ini:<br>"
        ."<br><button><b><a target='_blank' href='".url('/WHR')."'>s.jgu.ac.id/WHR</a></b></button>";
        Mail::to($data['email'])->cc('eddy@jgu.ac.id')->queue(new WeeklyAttendanceReportMail($data));
        Log::info("Weekly report Att sended!");
        //----------------WA-------------------------------
        //$wa_to = "6281284174900"; //bu risma
        $wa_to = "6283802434392"; //revita
        if($wa_to != null){
            $WA_DATA = array();
            $WA_DATA['wa_to'] = $wa_to;
            $WA_DATA['wa_text'] = "Berikut ini merupakan data karyawan yang TIDAK ABSEN dalam minggu ini:\n".$list_wa."\n\nJika terdapat nama karyawan yg sudah resign silahkan laporkan ke tim ITIC.";
            dispatch(new JobNotificationWA($WA_DATA));
        }
        // ------------------end send to WA-----------------
    }

    public function zk(){
            $zk = new ZKTeco(config('app.attendance_devices.1'));
            if ($zk->connect()){
                $zk->testVoice();
                echo intval("1".Carbon::now()->translatedFormat("ymdH"));
                $zk->disconnect();   
            }
    }

    public function api_presensi(Request $request)
    {
        $today = Carbon::now();
        $start = $today->copy()->startOfday();
        $end = $today->copy()->endOfday();

        if (!empty($request->get('date_start')) && !empty($request->get('date_end'))) {
            $start = Carbon::createFromFormat('Y-m-d H:i:s',$request->get('date_start'));
            $end = Carbon::createFromFormat('Y-m-d H:i:s',$request->get('date_end'));
        }


        $data = DB::select( DB::raw("SELECT wh_attendances.username as NIP, wh_attendances.username as akun, 
            DATE_FORMAT(`timestamp`, '%d-%m-%Y') as tanggal, 
            TIME_FORMAT(MIN(`timestamp`), '%h%i') as masuk, TIME_FORMAT(MAX(`timestamp`), '%h%i') as keluar

            from wh_attendances
            JOIN wh_users on wh_users.username = wh_attendances.username
            WHERE `timestamp` >= '$start' and `timestamp` <= '$end'
            GROUP BY wh_attendances.username, DATE_FORMAT(`timestamp`, '%d-%m-%Y')
            ") );

        return response()->json([
            'info' => "untuk memfilter tanggal silahkan kirimkan get request date_start dan date_end dengan format Y-m-d H:i:s",
            'date_start' => $start->format('Y-m-d H:i:s'),
            'date_end' => $end->format('Y-m-d H:i:s'),
            'data' => $data
        ]);
    }

}
