<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Auth;
use App\Models\Role;
use App\Models\User;
use App\Models\Attendance;
use App\Models\WhAttendance;
use App\Models\AttendanceActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;
use DB;
use App\Mail\WeeklyAttendanceReportMail;
use App\Mail\MailBirthday;
use App\Models\DocDepartment;
use App\Models\DocPIC;
use App\Jobs\JobNotificationWA;
use Illuminate\Support\Facades\Log;
use Mail;
use Illuminate\Support\Facades\Http;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $currentYear = (int) date('Y');
        $availableYears = range(2020, $currentYear + 1);
        $selectedYear = (int) request()->get('year', $currentYear);
        if (!in_array($selectedYear, $availableYears)) {
            $selectedYear = $currentYear;
        }
        $holidayEvents = DB::table('wh_public_holidays')
            ->leftJoin('users', 'wh_public_holidays.created_id', '=', 'users.id')
            ->whereYear('wh_public_holidays.date', $selectedYear)
            ->select(
                'wh_public_holidays.date',
                'wh_public_holidays.detail',
                'users.name as creator_name'
            )
            ->orderBy('wh_public_holidays.date', 'asc')
            ->get()
            ->map(function ($holiday) {

                $isLeave = stripos($holiday->detail, 'cuti') !== false;

                return [
                    'title' => $holiday->detail,
                    'start' => Carbon::parse($holiday->date)->format('Y-m-d'),
                    'className' => $isLeave ? 'leave-event' : 'holiday-event',
                    'extendedProps' => [
                        'description' =>
                            e($holiday->detail) .
                            '<br><b>Ditambahkan oleh:</b> ' .
                            e($holiday->creator_name ?? '-'),
                    ],
                ];
            });

        $totalHoliday = $holidayEvents->filter(function ($event) use ($selectedYear) {
            return $event['className'] === 'holiday-event'
                && date('Y', strtotime($event['start'])) == $selectedYear;
        })->count();

        $academicEvents = DB::table('academic_calendars')
            ->whereYear('start_date', $selectedYear)
            ->select('title', 'start_date', 'end_date', 'detail')
            ->orderBy('start_date', 'asc')
            ->get()
            ->map(function ($academic) {

                return [
                    'title' => $academic->title,
                    'start' => Carbon::parse($academic->start_date)->format('Y-m-d'),
                    'end' => $academic->end_date
                        ? Carbon::parse($academic->end_date)->addDay()->format('Y-m-d')
                        : null,
                    'className' => 'academic-event',
                    'backgroundColor' => '#d7f5fc',
                    'borderColor' => '#0dcaf0',
                    'extendedProps' => [
                        'description' => $academic->detail,
                    ],
                ];
            });

        $attendanceEvents = DB::table('attendance_activities')
            ->leftJoin('users', 'attendance_activities.user_id', '=', 'users.id')
            ->whereYear('attendance_activities.date', $selectedYear)
            ->select(
                'attendance_activities.id',
                'attendance_activities.title',
                'attendance_activities.date',
                'attendance_activities.location',
                'attendance_activities.type',
                'attendance_activities.host',
                'attendance_activities.participant',
                'users.name as creator_name'
            )
            ->get()
            ->map(function ($item) {
                $jenis = [
                    'E' => 'Acara',
                    'M' => 'Rapat',
                ];

                $warna = [
                    'E' => '#696cff',
                    'M' => '#ade6a9',
                ];

                $color = $warna[$item->type] ?? '#fff';

                return [
                    'title' => $item->title,
                    'start' => $item->date,
                    'allDay' => true,
                    'backgroundColor' => $color,
                    'borderColor' => $color,
                    'textColor' => '#333333',
                    'className' => 'attendance-event',
                    'extendedProps' => [
                        'type' => $item->type,
                        'description' =>
                            '<b>Lokasi:</b> ' . e($item->location ?? '-') .
                            '<br><b>Pimpinan:</b> ' . e($item->host ?? '-') .
                            '<br><b>Peserta:</b> ' . e($item->participant ?? '-') .
                            '<br><b>Dibuat oleh:</b> ' . e($item->creator_name ?? '-'),
                    ],
                ];
            });
        $calendarEvents = $holidayEvents
            ->concat($academicEvents)
            ->concat($attendanceEvents)
            ->values();

        $totalLeave = $holidayEvents->filter(function ($event) use ($selectedYear) {
            return $event['className'] === 'leave-event'
                && date('Y', strtotime($event['start'])) == $selectedYear;
        })->count();

        $totalShortlink = DB::table('data')->count();
        $totalShortlinkViews = DB::table('data')->sum('views');

        $totalMicrosite = DB::table('microsites')->count();
        $totalMicrositeViews = DB::table('microsites')->sum('views');

        $totalRepository = DB::table('repositories')->count();
        $totalRepositoryPublished = DB::table('repositories')
            ->where('published', 1)
            ->count();

        $totalProtectedUrl = DB::table('link_protections')
            ->where('protection_type', '!=', 'public')
            ->count();
        $totalProtectionAccess = DB::table('link_protection_accesses')->count();

        $totalProtectionAccessAllowed = DB::table('link_protection_accesses')
            ->where('status', 'allowed')
            ->count();

        $totalProtectionAccessDenied = DB::table('link_protection_accesses')
            ->where('status', 'denied')
            ->count();

        // Total seluruh kegiatan acara dan rapat
        $totalAttendance = DB::table('attendance_activities')
            ->whereIn('type', ['E', 'M'])
            ->count();
        // Total kegiatan acara
        $totalAttendanceEvent = DB::table('attendance_activities')
            ->where('type', 'E')
            ->count();
        // Total kegiatan rapat
        $totalAttendanceMeeting = DB::table('attendance_activities')
            ->where('type', 'M')
            ->count();
        // Jumlah peserta yang sudah absen pada acara
        $totalAttendanceEventCheckin = DB::table('attendances')
            ->join('attendance_activities', 'attendances.activity_id', '=', 'attendance_activities.id')
            ->where('attendance_activities.type', 'E')
            ->count();
        // Jumlah peserta yang sudah absen pada rapat
        $totalAttendanceMeetingCheckin = DB::table('attendances')
            ->join('attendance_activities', 'attendances.activity_id', '=', 'attendance_activities.id')
            ->where('attendance_activities.type', 'M')
            ->count();

        // Total rapat yang memiliki notulen
        $totalMeetingWithMinutes = DB::table('mom_lists')
            ->join('attendance_activities', 'mom_lists.activity_id', '=', 'attendance_activities.id')
            ->where('attendance_activities.type', 'M')
            ->distinct('mom_lists.activity_id')
            ->count('mom_lists.activity_id');

        // Total seluruh item notulen rapat
        $totalMeetingMinutes = DB::table('mom_lists')
            ->join('attendance_activities', 'mom_lists.activity_id', '=', 'attendance_activities.id')
            ->where('attendance_activities.type', 'M')
            ->count();

        // Total User Mesin Absensi
        $totalAttendanceMachineUsers = DB::table('wh_users')->count();
        $totalAttendanceMachineUsersActive = DB::table('wh_users')
            ->where('status', true)
            ->count();
        $totalAttendanceMachineUsersInactive = DB::table('wh_users')
            ->where('status', false)
            ->count();

        // Total User WiFi
        $totalWifiUsers = DB::table('wifi_users')->count();
        $totalWifiUsersGuest = DB::table('wifi_users')
            ->where('wifi_group', 'Tamu')
            ->count();
        $totalWifiUsersNonGuest = DB::table('wifi_users')
            ->where('wifi_group', '!=', 'Tamu')
            ->whereNotNull('wifi_group')
            ->count();

        $topVisitedLinks = DB::table('data')
            ->select(
                'shortlink as title',
                'views',
                DB::raw("'Shortlink' as type")
            )
            ->unionAll(
                DB::table('microsites')
                    ->select(
                        'title',
                        'views',
                        DB::raw("'Microsite' as type")
                    )
            );

        $topVisitedLinks = DB::query()
            ->fromSub($topVisitedLinks, 'links')
            ->orderByDesc('views')
            ->limit(5)
            ->get();

        $activityType = request()->get('activity_type', 'all');
        $groupId = request()->get('group_id', 'all');
        $attendanceQuery = DB::table('attendances')
            ->join(
                'attendance_activities',
                'attendances.activity_id',
                '=',
                'attendance_activities.id'
            )
            ->leftJoin(
                'users',
                'attendances.username',
                '=',
                'users.username'
            )
            ->whereYear('attendance_activities.date', $selectedYear);

        if ($activityType == 'E' || $activityType == 'M') {
            $attendanceQuery->where('attendance_activities.type', $activityType);
        } else {
            $attendanceQuery->whereIn('attendance_activities.type', ['E', 'M']);
        }

        $topAttendanceParticipants = $attendanceQuery
            ->select(
                'attendances.username',
                'users.name',
                DB::raw('COUNT(DISTINCT attendance_activities.id) as total_activities')
            )
            ->groupBy('attendances.username', 'users.name')
            ->orderByDesc('total_activities')
            ->limit(3)
            ->get();

        $availableGroups = collect([
            (object) [
                'uid' => 'internal',
                'title' => 'Internal'
            ],
            (object) [
                'uid' => 'eksternal',
                'title' => 'Eksternal'
            ]
        ]);

        if (!in_array($activityType, ['all', 'E', 'M'])) {
            $activityType = 'all';
        }

        // Validasi grup
        if (!in_array($groupId, ['all', 'internal', 'eksternal'])) {
            $groupId = 'all';
        }

        $dailyAttendance = DB::table('wh_attendances')
            ->whereYear('timestamp', $selectedYear)
            ->select(
                'username',
                DB::raw('DATE(`timestamp`) as attendance_date'),
                DB::raw('MIN(`timestamp`) as first_scan'),
                DB::raw('MAX(`timestamp`) as last_scan')
            )
            ->groupBy('username', DB::raw('DATE(`timestamp`)'))
            ->havingRaw('COUNT(*) >= 2');

        $workingHoursQuery = DB::query()
            ->fromSub($dailyAttendance, 'daily')
            ->leftJoin('users', 'daily.username', '=', 'users.username')
            ->leftJoin('wh_users', 'daily.username', '=', 'wh_users.username');

        if ($groupId == 'internal') {
            $workingHoursQuery->whereIn('wh_users.group_id', ['JF', 'JP', 'JR']);
        } elseif ($groupId == 'eksternal') {
            $workingHoursQuery->whereNotIn('wh_users.group_id', ['JF', 'JP', 'JR']);
        }

        $topWorkingHours = $workingHoursQuery
            ->select(
                'daily.username',
                DB::raw('COALESCE(NULLIF(users.name, ""), NULLIF(wh_users.name, ""), daily.username) as name'),
                DB::raw('SUM(TIMESTAMPDIFF(SECOND, daily.first_scan, daily.last_scan)) as total_seconds')
            )
            ->groupBy('daily.username', 'users.name', 'wh_users.name')
            ->orderByDesc('total_seconds')
            ->limit(3)
            ->get();

        $totalAcara = DB::table('attendance_activities')
            ->whereYear('date', $selectedYear)
            ->where('type', 'E')
            ->count();

        $totalRapat = DB::table('attendance_activities')
            ->whereYear('date', $selectedYear)
            ->where('type', 'M')
            ->count();

        $totalAcademic = DB::table('academic_calendars')
            ->whereYear('start_date', $selectedYear)
            ->count();

        $username = Auth::user()->username;

        $todayAttendances = WhAttendance::where('username', Auth::user()->username)
            ->whereDate('timestamp', Carbon::today())
            ->orderBy('timestamp', 'asc')
            ->get();

        $firstAttendance = $todayAttendances->first();
        $lastAttendance = $todayAttendances->count() >= 2
            ? $todayAttendances->last()
            : null;

        $userRegistered = DB::table('wh_attendances')
            ->where('username', $username)
            ->exists();
        return view('home', compact(
            'holidayEvents',
            'totalHoliday',
            'totalLeave',
            'totalShortlink',
            'totalShortlinkViews',
            'totalMicrosite',
            'totalMicrositeViews',
            'totalRepository',
            'totalRepositoryPublished',
            'totalProtectedUrl',
            'totalProtectionAccess',
            'totalProtectionAccessAllowed',
            'totalProtectionAccessDenied',
            'totalAttendance',
            'totalAttendanceEvent',
            'totalAttendanceMeeting',
            'totalAttendanceEventCheckin',
            'totalAttendanceMeetingCheckin',
            'totalMeetingWithMinutes',
            'totalMeetingMinutes',
            'totalAttendanceMachineUsers',
            'totalAttendanceMachineUsersActive',
            'totalAttendanceMachineUsersInactive',
            'totalWifiUsers',
            'totalWifiUsersGuest',
            'totalWifiUsersNonGuest',
            'topVisitedLinks',
            'currentYear',
            'availableYears',
            'selectedYear',
            'calendarEvents',
            'totalAcara',
            'totalRapat',
            'totalAcademic',
            'firstAttendance',
            'lastAttendance',
            'userRegistered',
            'topAttendanceParticipants',
            'topWorkingHours',
            'availableGroups',
            'activityType',
            'groupId'

        ));
    }

    public function attendance($idd, $token, Request $request)
    {
        if ($request->isMethod('post')) {
            $this->validate($request, [ 
                'email'=> ['required'],
                'username' => ['required'],
                'jabatan' => ['required'],
                'paraf' => ['required'],
            ]);

            if(Auth::user()->username == null){
                $user = User::where('username', $request->username)->first();
                if($user){
                    User::where('username', Auth::user()->username)->update([
                        'updated_at' => Carbon::now()
                    ]);
                } else {
                    User::where('id', Auth::user()->id)->update([
                        'username'=> $request->username,
                        'updated_at' => Carbon::now()
                    ]);
                }
            }
            
            if(Auth::user()->email == null){
                User::where('id', Auth::user()->id)->update([
                    'email'=> $request->email,
                    'updated_at' => Carbon::now()
                ]);
            }
            
            if ($request->input('update_profile_job') == '1') {
                User::where('id', Auth::user()->id)->update([
                    'job' => $request->jabatan,
                    'updated_at' => Carbon::now()
                ]);
            }

            $check = Attendance::where('activity_id', $idd)->where('username', Auth::user()->username)->first();
            if (!$check) {
                $data = Attendance::create([
                    'username' => (Auth::user()->username == null ? $request->username : Auth::user()->username),
                    'activity_id' => $idd,
                    'job' => $request->jabatan,
                    'signature_img' => $request->paraf,
                    'longitude' => $request->longitude,
                    'latitude' => $request->latitude
                ]);
            }
            return redirect()->route('attendance', ['id' => $idd, 'token' => $token])->with('msg','Absensi berhasil!');
        }
        $data = AttendanceActivity::findOrFail($idd);
        $tok = $data->type."".$data->user_id."".($data->id+3);
        $check = Attendance::where('username',Auth::user()->username)->where('activity_id', $idd)->first();
        if(strtolower($tok) != strtolower($token)){
            abort(403, "Token tidak valid!");
        } else {
            return view('attendance.index', compact('data','check'));
        }
    }

    public function sso_siap(Request $request)
    {
        if ($request->isMethod('post')) {
            $this->validate($request, 
                [ 
                    'email'=> ['required', 'email'],
                    'password' => ['required'],
                ]
            );
            try {
                if($request->urlintended != null){
                    session(['url.intended' => $request->urlintended]); //link redirect
                }
                $url = env('SevimaAPI_url').'/siakadcloud/v1/user/login';
                $response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'X-App-Key' => env('SevimaAPI_key'),
                    'X-Secret-Key' => env('SevimaAPI_secret'),
                ])->post($url, [
                    'email' => $request->email,
                    'password' => $request->password,
                ]);

                if ($response->successful()) {
                    $data = json_decode(json_encode($response->json())); // atau redirect/simpan token
                    if(is_object($data) && isset($data->attributes) && $data->attributes->status_aktif){ //mengecek akun apakah masih aktif
                        // dd($data->attributes);//test
                        $username = null;
                        $jobName = null;

                        foreach ($data->attributes->role as $role) {
                            if (is_object($role) && isset($role->nama_role)) {
                                $jobName = $role->nama_role;
                            }

                            if (is_object($role) && isset($role->nip)) {
                                $username = $role->nip;
                                break; // Ambil hanya nip yang pertama
                            } else if (is_object($role) && isset($role->nim)) {
                                $username = $role->nim;
                                break; // Ambil hanya nim yang pertama
                            }
                        }
                        $roles = collect($data->attributes->role); // Ambil bagian role saja
                        $hasMhs = $roles->contains(function ($role) {
                            return is_object($role) && $role->id_role === 'mhs';
                        });
                        $hasPeg = $roles->contains(function ($role) {
                            return is_object($role) && $role->id_role === 'peg';
                        });
                        $hasDosen = $roles->contains(function ($role) {
                            return is_object($role) && $role->id_role === 'dosen';
                        });

                        if ($username != null){ // nim/nip tidak null
                            $user = User::where('username', $username)->first(); //cari user by username
                            if ($user != null) { //login
                                if($data->attributes->email != $user->email){
                                    $email = explode("@",$data->attributes->email);
                                    if($email[1] == "jgu.ac.id" || $email[1] == "student.jgu.ac.id"){
                                        $emailcheck = User::where('email',$data->attributes->email)->first();
                                        if($emailcheck != null){ //update username base on email
                                            User::where('id',$user->id)->update([
                                                'username' => $username."x", //jika bentrok username diganti
                                            ]);
                                            User::where('email',$data->attributes->email)->update([
                                                'username' => $username,
                                            ]);
                                        } else { //update email
                                            User::where('id',$user->id)->update([
                                                'email' => $data->attributes->email,
                                            ]);
                                        }
                                    }
                                }
                                Auth::loginUsingId($user->id);
                            } else { //register jika username blm terdaftar
                                $user = User::where('email',$data->attributes->email)->first(); //cari user by email
                                if($user == null){ //jika user tdk ada
                                    $new_user = User::insert([
                                            'name' => $data->attributes->nama,
                                            'email' => $data->attributes->email,
                                            'username' => $username,
                                            'password'=> Hash::make($username),
                                            'job'=> $jobName,
                                            'email_verified_at' => Carbon::now(),
                                            'created_at' => Carbon::now()
                                    ]);
                                    
                                    if($new_user){
                                        $user = User::where('username', $username)->first();
                                        if($hasDosen || $hasPeg){
                                            $user->roles()->attach(Role::where('id', 'ST')->first());
                                        } else {
                                            if ($hasMhs) {
                                                $user->roles()->attach(Role::where('id', 'SD')->first());
                                            } else {
                                                $user->roles()->attach(Role::where('id', 'GS')->first());
                                            }
                                        }
                                    }  
                                } else { //jika user ada
                                    $old_user = $user->update([
                                        'name' => $data->attributes->nama,
                                        'username' => $username,
                                        'password'=> Hash::make($username),
                                        'updated_at' => Carbon::now()
                                    ]);
                                    
                                    if($old_user){
                                        $user = User::where('username', $username)->first();
                                        if(($hasDosen || $hasPeg) && !$user->hasRole('ST')){
                                            $user->roles()->attach(Role::where('id', 'ST')->first());
                                        } 
                                        if($hasMhs && !$user->hasRole('SD')){
                                            $user->roles()->attach(Role::where('id', 'SD')->first());
                                        }
                                    }  
                                }
                                Auth::loginUsingId($user->id);
                            }
                            if(session()->has('url.intended')){
                                $link = session('url.intended');
                                session(['url.intended' => null]);
                                Session::forget('url.intended');
                                return redirect($link);
                            } else {
                                return redirect()->route('home');
                            }
                        } else {
                            $msg = "Akun anda tidak ditemukan!";
                            return redirect()->route('sso_siap')->withErrors(['msg' => $msg]);
                        }
                    } else {
                        $msg = "Akun anda sudah tidak aktif !";
                        return redirect()->route('sso_siap')->withErrors(['msg' => $msg]);
                    }
                } else {
                    $responseBody = $response->json();
                    if($responseBody['errors']['code'] == 500){
                        $msg = "<b>".$responseBody['errors']['detail']." (".$responseBody['errors']['code']."):</b><br>Koneksi API ke Sevima gagal, silahkan coba lagi..";
                    } else {
                        $msg = "<b>Login gagal (".$responseBody['errors']['code']."):</b><br>".$responseBody['errors']['detail'];
                    }
                    return redirect()->route('sso_siap')->withErrors(['msg' => $msg]);
                }
            } catch (\Exception $e) {
                Log::warning($e);
                return redirect()->route('sso_siap')->withErrors(['msg' => $e->getMessage()]);
            }
        } else {
            return view('auth.login-siap');
        }
    }

    public function sso_klas2(Request $request)
    {
        try {
            if(Session::get('klas2_api_key') != $request->api_key){
                return redirect()->route('login')->withErrors(['msg' => 'Token API kedaluwarsa, silakan ulangi lagi!']);
            }
            Session::put('klas2_api_key', null);
            if($request->token == md5($request->api_key.$request->id) && env('APP_KEY').gmdate('Y/m/d') == Crypt::decrypt($request->api_key)){
                $user = User::where('username', $request->id)->first();
                if ($user != null) { //login
                    if(($request->dept_id  != "STUDENT" && $user->back_title == null) || $user->job == null){
                        User::where('id',$user->id)->update([
                            'front_title' => $request->front_title,
                            'back_title' => $request->back_title,
                            'job'=> $request->job,
                            'gender'=> $request->gender,
                            'updated_at' => Carbon::now()
                        ]);
                        // dd($request);
                    }
                    Auth::loginUsingId($user->id);

                } else { //register
                    $user = User::where('email',$request->email)->first();
                    if($request->email == null){
                        $user = User::where('username',$request->id)->first();
                    }
                    if($user == null){
                        $new_user = false;
                        if($request->email == null || $request->email == ""){
                            $request->email = $request->id."@jgu.ac.id";
                        }
                        $new_user=User::insert([
                                'name' => strtoupper($request->name),
                                'front_title' => $request->front_title,
                                'back_title' => $request->back_title,
                                'email' => $request->email,
                                'username' => $request->id,
                                'password'=> Hash::make($request->id),
                                'job'=> $request->job,
                                'gender'=> $request->gender,
                                'email_verified_at' => Carbon::now(),
                                'created_at' => Carbon::now()
                        ]);
                        
                        if($new_user){
                            $user = User::where('username', $request->id)->first();
                            if($request->dept_id == "ACAD" || $request->dept_id == "NACAD"){
                                $user->roles()->attach(Role::where('id', 'ST')->first());
                            } elseif ($request->dept_id == "STUDENT") {
                                $user->roles()->attach(Role::where('id', 'SD')->first());
                            }
                        }  
                    } else {
                        $old_user = $user->update([
                            'name' => $request->name,
                            'front_title' => $request->front_title,
                            'back_title' => $request->back_title,
                            'email' => $request->email,
                            'username' => $request->id,
                            'job'=> $request->job,
                            'gender'=> $request->gender,
                            'updated_at' => Carbon::now()
                        ]);
                        
                        if($old_user){
                            $user = User::where('username', $request->id)->first();
                            if(($request->dept_id == "ACAD" || $request->dept_id == "NACAD") && !$user->hasRole('ST')){
                                $user->roles()->attach(Role::where('id', 'ST')->first());
                            } else if($request->dept_id == "STUDENT" && !$user->hasRole('SD')){
                                $user->roles()->attach(Role::where('id', 'SD')->first());
                            }
                        }  
                    }
                    Auth::loginUsingId($user->id);
                }
                if( session()->has('url.intended')){
                    $link = session('url.intended');
                    session(['url.intended' => null]);
                    Session::forget('url.intended');
                    return redirect($link);
                } else {
                    return redirect()->route('home');
                }
            } else {
                abort(403, "Unable to access restricted pages!");
            }
        } catch (\Exception $e) {
            $msg = $e->getMessage();
            return redirect()->route('login')->withErrors(['msg' => $msg]);
        }
    }

    public function birthdayToday()
    {
        $today = Carbon::today();

        $users = DB::table('users')
            ->select('id', 'name', 'job', 'birth_date')
            ->whereNotNull('birth_date')
            ->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day)
            ->where('status', true)
            ->orderBy('name')
            ->get()
            ->map(function ($user) use ($today) {
                $user->age = Carbon::parse($user->birth_date)->age;
                $user->encrypted_id = Crypt::encrypt($user->id);

                return $user;
            });

        return response()->json([
            'success' => true,
            'total' => $users->count(),
            'data' => $users
        ]);
    }

    public function tes(){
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
        foreach($x as $d){
            $x = [$d->name,(($diff+1) - $d->hari),$d->ID];
            if($d->group_id == 'JF'){
                array_push($data['item1'],$x);
            } else {
                array_push($data['item2'],$x);
            }
        }
        $data['catatan'] = "<br>Untuk melihat data karyawan secara keseluruhan dapat diakses melalui tautan berikut ini:<br>"
        ."<br><button><b><a target='_blank' href='".url('/WHR')."'>s.jgu.ac.id/WHR</a></b></button>";
        return new WeeklyAttendanceReportMail($data);
        // Mail::to($data['email'])->queue(new WeeklyAttendanceReportMail($data));
    }

    public function wa(){
        echo "tes wa $ email ke fikri";
                            //----------------WA-------------------------------
                            $wa_to = "6281233933313";
                            if($wa_to != null){
                                $WA_DATA = array();
                                $WA_DATA['wa_to'] = $wa_to;
                                $WA_DATA['wa_text'] = "SJGU TES WA\nbreak\nline\ntest lagi\n_ini miring_\n*ini tebal*🎂 HBD ".$wa_to. " 🎉\n
Keluarga besar _Jakarta Global University_ mengucapkan selamat ulang tahun ke-".$wa_to.". 
Semoga panjang umur, sehat selalu, dan sukses dalam setiap langkah. 
Terima kasih atas dedikasi dan kontribusi yang telah diberikan. 🌟\n\nSalam hangat,\n*JGU*\n";
                                dispatch(new JobNotificationWA($WA_DATA));
                            }
                            // ------------------end send to WA-----------------
                            Mail::raw('Hello World!', function($msg) {$msg->to('fikri@jgu.ac.id')->subject('Test Email'); });
    }

    public function ultah(){
        // ambil tanggal & bulan hari ini
        $today = Carbon::now();

        // filter user yang tanggal lahir (bulan & hari) sama dengan hari ini
        $users = User::with('roles')
                    ->whereMonth('birth_date', $today->month)
                    ->whereDay('birth_date', $today->day)
                    ->where('status', true)
                    ->get();
        // dd($users);
        if($users){
            foreach ($users as $u){
                echo "kirim wa dan email ulang tahun ke ".$u->name."<br>";
                $umur = Carbon::parse($u->birth_date)->age;
                $data['email'] = $u->email;
                $data['name'] = $u->name;
                $data['subject'] = "🎉Birthday Greetings from JGU!🎉";
                $data['is_mhs'] = $u->roles->contains('id', 'SD') ?? false;
                $data['is_staf'] = $u->roles->contains('id', 'ST') ?? false;
                if($data['is_staf']){
                    // Mail::to($data['email'])->send(new MailBirthday($data));
                    Mail::to($data['email'])->queue(new MailBirthday($data));
                    Log::info("berhasil mengirim ucapan HBD ke ".json_encode($u->name));
                    //----------------WA-------------------------------
                    if($u->phone){
                        $WA_DATA = array();
                        $WA_DATA['wa_to'] = $u->phone;
                        $WA_DATA['wa_text'] = "🎂 HBD ".$u->name. " 🎉\n
Keluarga besar _Jakarta Global University_ mengucapkan selamat ulang tahun ke-".$umur.". 
Semoga panjang umur, sehat selalu, dan sukses dalam setiap langkah. 
Terima kasih atas dedikasi dan kontribusi yang telah diberikan. 🌟\n\nSalam hangat,\n*JGU*\n";
                        dispatch(new JobNotificationWA($WA_DATA));
                    }
                    // ------------------end send to WA-----------------
                } else if ($data['is_mhs']){
                    // Mail::to($data['email'])->send(new MailBirthday($data));
                    Mail::to($data['email'])->queue(new MailBirthday($data));
                    Log::info("berhasil mengirim ucapan HBD ke ".json_encode($u->name));
                    //----------------WA-------------------------------
                    if($u->phone){
                        $WA_DATA = array();
                        $WA_DATA['wa_to'] = $u->phone;
                        $WA_DATA['wa_text'] = "🎂 HBD ".$u->name." 🎉 \n
Seluruh civitas akademika _Jakarta Global University_ mengucapkan selamat ulang tahun ke-".$umur.". 
Semoga panjang umur, sehat selalu, dan semakin berprestasi dalam perjalanan studi serta kehidupanmu. 
Teruslah bersemangat dalam meraih mimpi dan cita-citamu. 🌟\n\nSalam hangat,\n*JGU*\n";
                        dispatch(new JobNotificationWA($WA_DATA));
                    }
                    // ------------------end send to WA-----------------
                }
            }
        }
    }

    public function academicCalendar(Request $request)
    {
        $selectedYear = $request->filled('year')
            ? (int) $request->year
            : now()->year;

        if ($selectedYear < 2000 || $selectedYear > 2100) {
            $selectedYear = now()->year;
        }

        // Kalender Akademik
        $academicEvents = DB::table('academic_calendars')
            ->whereYear('start_date', $selectedYear)
            ->get()
            ->map(function ($item) {
                return [
                    'title' => $item->title,
                    'start' => $item->start_date,
                    'end' => $item->end_date
                        ? \Carbon\Carbon::parse($item->end_date)->addDay()->toDateString()
                        : null,
                    'allDay' => true,
                    'className' => 'academic-event',
                    'extendedProps' => [
                        'description' => $item->detail,
                    ],
                ];
            });

        // Hari Libur dan Cuti Bersama
        $holidayEvents = DB::table('wh_public_holidays')
            ->whereYear('date', $selectedYear)
            ->get()
            ->map(function ($item) {
                $isLeave = stripos($item->detail, 'cuti bersama') !== false;

                return [
                    'title' => $item->detail,
                    'start' => $item->date,
                    'allDay' => true,
                    'className' => $isLeave
                        ? 'leave-event'
                        : 'holiday-event',
                    'extendedProps' => [
                        'description' => $item->detail,
                    ],
                ];
            });

        $calendarEvents = $academicEvents
            ->concat($holidayEvents)
            ->values();

        $totalAcademic = $academicEvents->count();

        $totalHoliday = $holidayEvents
            ->where('className', 'holiday-event')
            ->count();

        $totalLeave = $holidayEvents
            ->where('className', 'leave-event')
            ->count();

        return view('academic-calendar', compact(
            'selectedYear',
            'calendarEvents',
            'totalAcademic',
            'totalHoliday',
            'totalLeave'
        ));
    }

}
