<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\WhUser;
use App\Models\WhUserGroup;
use App\Models\WhUserUnit;
use App\Models\Role;
use Yajra\DataTables\DataTables;
use Auth;
use Rats\Zkteco\Lib\ZKTeco;
use DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;


class SettingController extends Controller
{
    //
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function update_birth_date($data)
    {
        foreach ($data as $d) {

            $attributes = $d->attributes;

            $nip_or_nim = $attributes->nip ?? $attributes->nim ?? null;

            if (empty($nip_or_nim)) {
                continue;
            }

            $id_status = $attributes->id_status_aktif
                ?? $attributes->id_status_mahasiswa
                ?? null;

            $status = in_array($id_status, ['A', 'AA']);

            $nama_x = $attributes->nama ?? '-';
            $email = trim($attributes->email ?? '');

            echo $nip_or_nim . " " . $nama_x . " <br>";

            try {

                DB::transaction(function () use (
                    $attributes,
                    $nip_or_nim,
                    $id_status,
                    $status,
                    $email
                ) {

                    // =================================================
                    // 1. DATA SIAP
                    // =================================================

                    $jobSIAP = (
                        $id_status == 'A'
                            ? 'Mahasiswa ' . ($attributes->id_jenjang ?? '') . ' ' . ($attributes->program_studi ?? '')
                            : ($id_status == 'AA'
                                ? (!empty($attributes->jabatan_struktural)
                                    ? $attributes->jabatan_struktural
                                    : ($attributes->jabatan_fungsional ?? null))
                                : null)
                    );

                    $front_titleSIAP = ($id_status == 'AA')
                        ? ($attributes->gelar_depan ?? null)
                        : null;

                    $back_titleSIAP = ($id_status == 'AA')
                        ? ($attributes->gelar_belakang ?? null)
                        : null;


                    // =================================================
                    // 2. CARI USER BERDASARKAN USERNAME DAN EMAIL
                    // =================================================

                    $usernameUser = User::where('username', $nip_or_nim)
                        ->lockForUpdate()
                        ->first();

                    $emailUser = !empty($email)
                        ? User::where('email', $email)
                            ->lockForUpdate()
                            ->first()
                        : null;

                    $user = null;


                    // =================================================
                    // 3. USERNAME DAN EMAIL ADA PADA DUA AKUN BERBEDA
                    // =================================================

                    if (
                        $usernameUser &&
                        $emailUser &&
                        $usernameUser->id != $emailUser->id
                    ) {

                        // Akun berdasarkan username menjadi akun utama
                        $user = $usernameUser;

                        // Pastikan username email belum digunakan akun lain
                        $usernameExists = User::where(
                            'username',
                            $emailUser->email
                        )
                        ->where('id', '!=', $emailUser->id)
                        ->exists();

                        if ($usernameExists) {
                            throw new \RuntimeException(
                                "Username email {$emailUser->email} sudah digunakan akun lain."
                            );
                        }

                        // =============================================
                        // GABUNGKAN ROLE
                        // =============================================

                        $roles = $emailUser->roles()
                            ->pluck('roles.id')
                            ->toArray();

                        $usernameUser->roles()
                            ->syncWithoutDetaching($roles);


                        // =============================================
                        // GOOGLE ID
                        // =============================================

                        // Google ID tetap pada akun kedua karena
                        // email kedua berbeda dengan email akun utama.
                        // Tidak memindahkan google_id.


                        // =============================================
                        // NONAKTIFKAN AKUN KEDUA
                        // =============================================

                        $emailUser->update([
                            'username' => $emailUser->email,
                            'status' => false,
                        ]);

                        echo $nip_or_nim . " ------ akun duplikat berhasil dinonaktifkan, akun utama ID " . $usernameUser->id . " <br>";

                    }


                    // =================================================
                    // 4. USERNAME SUDAH TERDAFTAR
                    // =================================================

                    elseif ($usernameUser) {

                        $user = $usernameUser;

                    }


                    // =================================================
                    // 5. USERNAME BELUM ADA, EMAIL SUDAH TERDAFTAR
                    // =================================================

                    elseif ($emailUser) {

                        $user = $emailUser;

                        // Periksa username agar tidak terjadi konflik
                        $usernameExists = User::where('username', $nip_or_nim)
                            ->where('id', '!=', $user->id)
                            ->exists();

                        if ($usernameExists) {
                            throw new \RuntimeException(
                                "Username {$nip_or_nim} sudah digunakan akun lain."
                            );
                        }

                        // Gunakan akun berdasarkan email
                        $user->update([
                            'username' => $nip_or_nim,
                        ]);

                        echo $nip_or_nim . " ------ username berhasil diperbarui berdasarkan email <br>";

                    }


                    // =================================================
                    // 6. USERNAME DAN EMAIL BELUM TERDAFTAR
                    // =================================================

                    else {

                        // Buat akun hanya jika status aktif
                        if (!$status) {
                            echo $nip_or_nim . " ------ dilewati karena belum aktif <br>";
                            return;
                        }

                        if (empty($email)) {
                            echo $nip_or_nim . " ------ dilewati karena email kosong <br>";
                            return;
                        }

                        $user = User::create([
                            'name' => $attributes->nama ?? '-',
                            'email' => $email,
                            'username' => $nip_or_nim,
                            'password' => Hash::make($nip_or_nim),
                            'email_verified_at' => Carbon::now(),
                            'birth_date' => $attributes->tanggal_lahir ?? null,
                            'status' => $status,
                            'job' => $jobSIAP,
                            'front_title' => $front_titleSIAP,
                            'back_title' => $back_titleSIAP,
                        ]);

                        echo $nip_or_nim . " ------ berhasil dibuat otomatis dengan email " . $email . " <br>";

                    }


                    // =================================================
                    // 7. UPDATE DATA USER UTAMA
                    // =================================================

                    if (!$user) {
                        return;
                    }

                    // Pertahankan nomor HP jika sudah tersedia
                    $hp = $user->phone;

                    if (empty($hp)) {
                        $hp = $attributes->telepon
                            ?? $attributes->nomor_hp
                            ?? $attributes->hp
                            ?? null;
                    }

                    $updateData = [
                        'birth_date' => $attributes->tanggal_lahir ?? null,
                        'phone' => $hp,
                        'name' => $attributes->nama ?? '-',
                        'status' => $status,
                    ];

                    if (!empty($jobSIAP)) {
                        $updateData['job'] = $jobSIAP;
                    }

                    if (!empty($front_titleSIAP)) {
                        $updateData['front_title'] = $front_titleSIAP;
                    }

                    if (!empty($back_titleSIAP)) {
                        $updateData['back_title'] = $back_titleSIAP;
                    }

                    $user->update($updateData);


                    // =================================================
                    // 8. PENGELOLAAN ROLE
                    // =================================================

                    if ($id_status == 'A') {

                        if (!$user->hasRole('SD')) {
                            $role = Role::where('id', 'SD')->first();

                            if ($role) {
                                $user->roles()->attach($role);
                            }
                        }

                    } elseif ($id_status == 'AA') {

                        if (!$user->hasRole('ST')) {
                            $role = Role::where('id', 'ST')->first();

                            if ($role) {
                                $user->roles()->attach($role);
                            }
                        }

                    }

                    // Jika tidak memiliki role, tambahkan GS
                    if ($user->roles()->count() == 0) {

                        $role = Role::where('id', 'GS')->first();

                        if ($role) {
                            $user->roles()->attach($role);
                        }

                    } else {

                        // Jika sudah memiliki role lain, lepaskan GS
                        if ($user->hasRole('GS')) {

                            $role = Role::where('id', 'GS')->first();

                            if ($role) {
                                $user->roles()->detach($role);
                            }
                        }
                    }

                    echo $nip_or_nim . " ------ berhasil update TL "
                        . ($attributes->tanggal_lahir ?? '-')
                        . ", jabatan " . ($jobSIAP ?? '-')
                        . " <br>";

                });

            } catch (\Throwable $e) {

                echo $nip_or_nim . " ------ GAGAL: "
                    . $e->getMessage()
                    . " <br>";

                \Log::error('Update Birth Date SIAP gagal', [
                    'username' => $nip_or_nim,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);

                continue;
            }
        }
    }

    // public function update_birth_date($data){
    //      foreach ($data as $d) {
    //         $nip_or_nim = $d->attributes->nip ?? $d->attributes->nim;
    //         $id_status = $d->attributes->id_status_aktif ?? $d->attributes->id_status_mahasiswa;
    //         $status = false;
    //         if($id_status == "A" || $id_status == "AA" ){
    //             $status = true;
    //         }
    //         $nama_x = $d->attributes->nama ?? "-";
    //         echo $nip_or_nim." $nama_x <br>";
    //         $check_user = User::where('username', $nip_or_nim)->exists();
    //         if ($status && !$check_user){ //jika usernema nim/nip belum terdaftar
    //             $check_email = User::where('email', $d->attributes->email)->exists();
    //             $jobSIAP = (
    //                 $id_status == 'A'
    //                     ? 'Mahasiswa '.$d->attributes->id_jenjang." ".$d->attributes->program_studi
    //                     : ($id_status == 'AA'
    //                         ? (!empty($d->attributes->jabatan_struktural)
    //                             ? $d->attributes->jabatan_struktural
    //                             : ($d->attributes->jabatan_fungsional ?? null))
    //                         : null)
    //             );
    //             if(!$check_email){ //jika email belum terdaftar
    //                 $new_user = User::insert([
    //                     'name' => $d->attributes->nama,
    //                     'email' => $d->attributes->email,
    //                     'username' => $nip_or_nim,
    //                     'password'=> Hash::make($nip_or_nim),
    //                     'email_verified_at' => Carbon::now(),
    //                     'created_at' => Carbon::now(),
    //                     'birth_date' => $d->attributes->tanggal_lahir,
    //                     'status' => $status,
    //                     'job' => $jobSIAP,
    //                 ]);
    //                 echo $nip_or_nim." ------ berhasil dibuat otomatis dengan email ".$d->attributes->email."<br>";

    //                 $user = User::where('username', $nip_or_nim)->first();
    //                 if($id_status == "A" && !$user->hasRole('SD')){
    //                     $user->roles()->attach(Role::where('id', 'SD')->first());
    //                 } else if($id_status == "AA" && !$user->hasRole('ST')){
    //                     $user->roles()->attach(Role::where('id', 'ST')->first());
    //                 } else {
    //                     if(!$user->hasRole('GS')){
    //                         $user->roles()->attach(Role::where('id', 'GS')->first());
    //                     }
    //                 }
    //             }
    //         } else { //jika username sudah terdaftar
    //             $user = User::where('username', $nip_or_nim)->first();
    //             $hp = $user->phone ?? null;
    //             if($hp == null){
    //                 $hp = $d->attributes->telepon ?? ($d->attributes->nomor_hp ?? $d->attributes->hp);
    //             }
    //             $jobSIAP = (
    //                 $id_status == 'A'
    //                     ? 'Mahasiswa '.$d->attributes->id_jenjang." ".$d->attributes->program_studi
    //                     : ($id_status == 'AA'
    //                         ? (!empty($d->attributes->jabatan_struktural)
    //                             ? $d->attributes->jabatan_struktural
    //                             : ($d->attributes->jabatan_fungsional ?? null))
    //                         : null)
    //             );
    //             $front_titleSIAP = ($id_status == 'AA' ? $d->attributes->gelar_depan : null);
    //             $back_titleSIAP = ($id_status == 'AA' ? $d->attributes->gelar_belakang : null);
    //             $updateData = [
    //                 'birth_date' => $d->attributes->tanggal_lahir,
    //                 'phone' => $hp,
    //                 'name' => $d->attributes->nama,
    //                 'status' => $status
    //             ];

    //             if (!empty($jobSIAP)) {
    //                 $updateData['job'] = $jobSIAP;
    //             }
    //             if (!empty($front_titleSIAP)) {
    //                 $updateData['front_title'] = $front_titleSIAP;
    //             }
    //             if (!empty($back_titleSIAP)) {
    //                 $updateData['back_title'] = $back_titleSIAP;
    //             }

    //             $user_update = User::where('username', $nip_or_nim)
    //                 ->update($updateData);
    //             if($user_update){
    //                 if($id_status == "A" && !$user->hasRole('SD')){
    //                     $user->roles()->attach(Role::where('id', 'SD')->first());
    //                 } else if($id_status == "AA" && !$user->hasRole('ST')){
    //                     $user->roles()->attach(Role::where('id', 'ST')->first());
    //                 }
    //                 if($user->roles->isEmpty()){
    //                     $user->roles()->attach(Role::where('id', 'GS')->first());
    //                 } else {
    //                     if($user->hasRole('GS')){
    //                         $user->roles()->detach(
    //                             Role::where('id', 'GS')->first()
    //                         );
    //                     }
    //                 }
    //                 echo $nip_or_nim." ------ berhasil update TL ".$d->attributes->tanggal_lahir.", jabatan ".$jobSIAP."<br>";
    //             }
    //         }
    //     }
    // }

    public function callSevimaAPI($url){
        $response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'X-App-Key' => env('SevimaAPI_key'),
                    'X-Secret-Key' => env('SevimaAPI_secret'),
                ])->get($url);
        if ($response->successful()) {
            $data = json_decode(json_encode($response->json()));
            if(is_object($data)){ 
                $update = $this->update_birth_date($data->data);
                if($data->meta->last_page != $data->meta->current_page){
                    echo "next----------------------------".$data->urls->next."<br>";
                    self::callSevimaAPI($data->urls->next);
                }
            }
        }
    }
    public function sync_birth_date(Request $request)
    {
        try {
            $change_status_to_false = User::query()->update(['status' => false]);
            $url = env('SevimaAPI_url').'/siakadcloud/v1/pegawai';
            $update = $this->callSevimaAPI($url);
            $url = env('SevimaAPI_url').'/siakadcloud/v1/dosen';
            $update = $this->callSevimaAPI($url);
            $url = env('SevimaAPI_url').'/siakadcloud/v1/mahasiswa';
            $update = $this->callSevimaAPI($url);
            
        } catch (\Exception $e) {
            Log::warning($e);
        }
    }

    public function user_login_us($id) {       
        $data = User::find($id);
        if($id == 1 || $data == null){
            abort(403, "Cannot access to restricted page");
        } else {
            Log::warning(Auth::user()->username." (".Auth::user()->name.")"." Login us #".$data->username." = ".$data->name);
            Auth::loginUsingId($data->id);
            return redirect()->route('home');
        }
    }

    public function account(Request $request)
    {
            $roles          = Role::get();
            $job            = User::select('job')->groupBy('job')->get();
            return view('setting.account', compact('roles','job'));      
    }

    public function account_data(Request $request)
    {
        $data = User::select('*');
        return Datatables::of($data)
                ->addColumn('roles',function(User $admin){
                    return $admin->roles->toArray();
                })
                ->filter(function ($instance) use ($request) {
                    if (!empty($request->get('select_role'))) {
                        $instance->whereHas('roles', function($q) use($request){
                            $q->where('role_id', $request->get('select_role'));
                        });
                    }
                    if (!empty($request->get('select_job'))) {
                        $instance->where('job', $request->get('select_job'));
                    }if (!empty($request->get('month'))) {
                        $instance->whereMonth('birth_date', $request->get('month'));
                    }
                    if (!empty($request->get('search'))) {
                         $instance->where(function($w) use($request){
                            $search = $request->get('search');
                                $w->orWhere('username', 'LIKE', "%$search%")
                                ->orWhere('name', 'LIKE', "%$search%")
                                ->orWhere('email', 'LIKE', "%$search%")
                                ->orWhere('job', 'LIKE', "%$search%")
                                ->orWhere('birth_date', 'LIKE', "%$search%")
                                ->orWhere('phone', 'LIKE', "%$search%");
                        });
                    }
                })
                ->addColumn('idd', function($x){
                    return Crypt::encrypt($x['id']);
                  })
                ->rawColumns(['idd'])
                ->make(true);
    }

    public function account_edit ($idd, Request $request)
    {
        try {
            $id = Crypt::decrypt($idd);
        } catch (DecryptException $e) {
            return redirect()->route('setting_account');
        }
        $roles   = Role::get();
        if ($request->isMethod('post')) {
            $this->validate($request, [ 
                'name' => ['required', 'string'],
                'username'=> ['required', 'string', 'max:255', Rule::unique('users')->ignore($id, 'id')],
                'email'=> ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($id, 'id')],
                'job' => ['required', 'string'],
                'gender' => ['required', 'string'],
            ]);
            User::where('id', $id)->update([
                'name'=> $request->name,
                'username'=> $request->username,
                'email'=> $request->email,
                'job' => $request->job,
                'gender' => $request->gender,
                'front_title' => $request->front_title,
                'back_title' => $request->back_title,
                'updated_at' => Carbon::now()
            ]);
            $detach = User::find($id)->roles()->detach();
            $attach = User::find($id)->roles()->attach($request->roles);
            Log::info(Auth::user()->name." update user profile #".$id.", ".$request->name);
            return redirect()->route('setting_account_edit', ['id'=>$idd])->with('msg','Profil '.$request->name.' diperbarui!');
        }
        $data = User::find($id);
        if ($data == null || ($id == 1 && Auth::user()->id != 1)) {
            abort(403, "Access not allowed!");
        }
        return view('setting.account_edit', compact('data','roles'));
    }

    public function account_delete(Request $request) {
        $user = User::find($request->id);
        if($user){
            Log::warning(Auth::user()->username." deleted user #".$user->id.", username : ".$user->username.", name : ".$user->name);
            $user->delete();
            return response()->json([
                'success' => true,
                'message' => 'Akun berhasil dihapus!'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Akun gagal dihapus!'
            ]);
        }
    }

    public function account_att(Request $request)
    {
        if ($request->isMethod('post')) {
            $this->validate($request, [ 
                'nama' => ['required', 'string','max:24'],
                'nik' => ['required'],
                'grup' => ['required']
            ]);
            $latest = WhUser::orderByDesc('uid')->first();
            $id = ($latest->uid + 1);
            try {
                $zk = new ZKTeco(env('IP_ATTENDANCE_MACHINE'));
                if ($zk->connect()){
                    $x = app('App\Http\Controllers\ZKTecoController')
                    ->setUser($zk, $id, $request->nik, $request->nama, '', 0); 
                    $zk->disconnect();   
                    $new = WhUser::create([
                        'uid'=> $id,
                        'name'=> $request->nama,
                        'username'=> $request->nik,
                        'status'=> 1,
                        'role'=> 0,
                        'group_id' => $request->grup,
                        'unit_id' => $request->unit
                    ]);
                    if($new){
                        return redirect()->route('setting_account_att')->with('msg','Pengguna '.$request->nama.' BERHASIL dibuat!');
                    }
                }
            } catch (DecryptException $e) {
                Log::info(Auth::user()->name." Failed created data user att in machine uid = ".$id);
                return redirect()->route('setting_account_att')->with('msg','Pengguna '.$request->nama.' GAGAL dibuat!');
            }
        }
        $status          = json_decode(json_encode(array(['id' => "1", 'title' => "Aktif"], ['id' => "0", 'title' => "Tidak Aktif"])));
        $group          = WhUserGroup::get();
        $unit          = WhUserUnit::get();
        return view('setting.account_att', compact('status', 'group', 'unit'));      
    }

    public function account_att_data(Request $request)
    {
        $data = WhUser::with('user')->with('group')->with('unit')->select('*')->orderBy('uid');
        return Datatables::of($data)
                ->filter(function ($instance) use ($request) {
                    if (!is_null($request->get('select_status'))) {
                        $instance->where('status', $request->get('select_status'));
                    }
                    if (!is_null($request->get('select_group'))) {
                        $instance->where('group_id', $request->get('select_group'));
                    }
                    if (!is_null($request->get('select_unit'))) {
                        $instance->where('unit_id', $request->get('select_unit'));
                    }
                    if (!empty($request->get('search'))) {
                         $instance->where(function($w) use($request){
                            $search = $request->get('search');
                                $w->orWhere('username', 'LIKE', "%$search%")
                                ->orWhere('name', 'LIKE', "%$search%")
                                ->orWhere('username_old', 'LIKE', "%$search%")
                                ->orWhere('cardno', 'LIKE', "%$search%");
                        });
                    }
                })
                ->addColumn('idd', function($x){
                    return Crypt::encrypt($x['uid']);
                  })
                ->addColumn('userid', function($x){
                    if($x->user != null){
                        return Crypt::encrypt($x->user->id);
                    } else {
                        return null;
                    }
                  })
                ->rawColumns(['idd','userid'])
                ->make(true);
    }

     //sync data from machine
    public function account_att_sync()
    {
        $data = null;
        $i = 0;
        $info = (Auth::check() ? Auth::user()->username." : ".Auth::user()->name : "CronJob");
        $zk = new ZKTeco(env('IP_ATTENDANCE_MACHINE'));
        if ($zk->connect()){
            $data = json_decode(json_encode(app('App\Http\Controllers\ZKTecoController')->getUser($zk)));
            $zk->disconnect();   
        } else {
            return response()->json([
                'success' => false
            ]);
        }       
        $NewUser = array();
        $UpdatedUser = array();
        $FailedUser = array();
        foreach ($data as $u) {
            $user = WhUser::where('uid',$u->uid)->first();
            if($user == null){
                $new_user = false;
                $new_user=WhUser::insert([
                        'uid' => $u->uid,
                        'username' => (strlen($u->userid) <  13 ? null : $u->userid),
                        'username_old' => (strlen($u->userid) <  13 ? $u->userid : null),
                        'name' => $u->name,
                        'role' => $u->role,
                        'password'=> $u->password,
                        'cardno' => $u->cardno,
                        'status' => true,
                        'created_at' => Carbon::now()
                ]);
                if($new_user){
                    array_push($NewUser,$u->name);
                    $i++;
                } else {
                    array_push($FailedUser,$u->name);
                }  
            } else {
                $old_user = WhUser::where('uid',$u->uid)->update([
                    'username' => (strlen($u->userid) <  13 ? null : $u->userid),
                    'name' => $u->name,
                    'role' => $u->role,
                    'password'=> $u->password,
                    'cardno' => $u->cardno,
                    'updated_at' => Carbon::now()
                ]);
                
                if($old_user){
                    array_push($UpdatedUser,$u->name);
                    $i++;
                } else {
                    array_push($FailedUser,$u->name);
                }  
            }
        }
        if(Auth::check()){
            Log::info($info." sync user att from machine, total user ".$i);
        }
        return response()->json([
            'success' => true,
            'total' => $i,
            'new' => $NewUser,
            'updated' => $UpdatedUser,
            'failed' => $FailedUser
        ]);
    }

    public function account_att_edit ($idd, Request $request)
    {
        try {
            $id = Crypt::decrypt($idd);
        } catch (DecryptException $e) {
            return redirect()->route('setting_account_att');
        }
        if ($request->isMethod('post')) {
            $this->validate($request, [ 
                'name' => ['required', 'string','max:24'],
                'status' => ['required', 'string','max:1'],
                'role' => ['required'],
                'grup' => ['required']
            ]);
            WhUser::where('uid', $id)->update([
                'name'=> $request->name,
                'status'=> $request->status,
                'role'=> $request->role,
                'username_old' => $request->old,
                'group_id' => $request->grup,
                'unit_id' => $request->unit,
                'updated_at' => Carbon::now()
            ]);
            try {
                $zk = new ZKTeco(env('IP_ATTENDANCE_MACHINE'));
                if ($zk->connect()){
                    $userid = ($request->username == null ? $request->old : $request->username);
                    $x = app('App\Http\Controllers\ZKTecoController')->setUser($zk, $id, $userid, $request->name, '', $request->role); 
                    $zk->disconnect();   
                }
            } catch (DecryptException $e) {
                Log::info(Auth::user()->name." Failed update data user att in macchine uid = ".$id);
            }
            Log::info(Auth::user()->name." update user att #".$id.", ".$request->name);
            return redirect()->route('setting_account_att', ['id'=>$idd])->with('msg','Profil '.$request->name.' diperbarui!');
        }
        $status   = json_decode(json_encode(array(['id' => "1", 'title' => "Aktif"], ['id' => "0", 'title' => "Tidak Aktif"])));
        $data = WhUser::where('uid',$id)->first();
        $group          = WhUserGroup::get();
        $unit          = WhUserUnit::get();
        if($data == null){
            abort(403, "Access not allowed!");
        }
        return view('setting.account_att_edit', compact('data','status','group','unit'));
    }

    public function account_att_delete(Request $request) {
        $user = WhUser::where('uid', $request->uid)->first();
        if($user){
            Log::warning(Auth::user()->username." deleted WH-USER ATT #".$user->uid.", username : ".$user->username.", name : ".$user->name);
            WhUser::where('uid', $request->uid)->delete();
            try {
                $zk = new ZKTeco(env('IP_ATTENDANCE_MACHINE'));
                if ($zk->connect()){
                    $x = app('App\Http\Controllers\ZKTecoController')->removeUser($zk,$request->uid); 
                    $zk->disconnect();   
                }
            } catch (DecryptException $e) {
                Log::info(Auth::user()->name." Failed deleted data user att in macchine uid = ".$request->uid);
            }
            return response()->json([
                'success' => true,
                'message' => 'Akun berhasil dihapus!'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Akun gagal dihapus!'
            ]);
        }
    }

}
