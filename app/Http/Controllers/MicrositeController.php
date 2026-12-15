<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Microsite;
use App\Models\MicrositeLink;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;
use Yajra\DataTables\DataTables;
use Illuminate\Validation\Rule;
use Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PDF;

class MicrositeController extends Controller
{
    //
    public function index(Request $request)
    {
       
        if ($request->isMethod('post')) {

            $this->validate($request, [
                'judul' => ['required', 'string', 'max:191'],
                'shortlink' => ['required', 'string', 'max:191', Rule::unique('microsites')],
                'bio' => ['required', 'string'],
                'avatar' => ['nullable', 'mimes:jpg,jpeg,png', 'max:3000']
            ], [
                'shortlink.unique' => 'Link ini sudah ada yang menggunakan, silakan gunakan yang lain.',
                'avatar.mimes' => 'Avatar harus berupa JPG, JPEG, atau PNG.',
                'avatar.max' => 'Ukuran avatar maksimal 3 MB.',
            ]);

            // Default avatar sistem
            $fileName = 'assets/img/jgu.png';

            if ($request->hasFile('avatar')) {

                $name = str_replace(' ', '_', $request->avatar->getClientOriginalName());
                $fileName = Auth::id().'_'.$name;

                $folderName = "storage/FILE/microsite/".Carbon::now()->format('Y/m');
                $path = public_path($folderName);

                if (!File::exists($path)) {
                    File::makeDirectory($path, 0755, true);
                }

                $upload = $request->avatar->move($path, $fileName);

                if ($upload) {
                    $fileName = $folderName.'/'.$fileName;
                } else {
                    $fileName = 'assets/img/jgu.png';
                }
            }

            $data = Microsite::create([
                'title' => $request->judul,
                'shortlink' => str_replace(" ", "", $request->shortlink),
                'bio' => $request->bio,
                'avatar' => $fileName,
                'user_id' => Auth::id()
            ]);

            if ($data) {
                return redirect()->route('MICROSITE.edit', [
                    'id' => Crypt::encrypt($data->id)
                ])->with('msg', 'Situs Mikro BERHASIL dibuat');
            }

            return redirect()->route('MICROSITE.index')
                ->with('msg', 'Situs Mikro GAGAL dibuat!');

        } else {
            $data = "";
            return view('microsite.index', compact('data'));
        }
            
    }

    public function data(Request $request)
    {
        $data = Microsite::where('user_id',Auth::user()->id)->with('user')->select('*')->orderByDesc("id");
        if(Auth::user()->hasRole('AD')){
            $data = Microsite::with('user')->select('*')->orderByDesc("id");
        }
            return Datatables::of($data)
                    ->filter(function ($instance) use ($request) {
                        if (!empty($request->get('search'))) {
                            $search = $request->get('search');
                            $instance->where('title', 'LIKE', "%$search%")
                            ->orWhere('shortlink', 'LIKE', "%$search%")
                            ->orWhereHas('user', function($query) use ($search) {
                                $query->where('name', 'LIKE', "%$search%");
                            });
                        }
                    })
                    ->addColumn('idd', function($x){
                        return Crypt::encrypt($x['id']);
                      })
                    ->addColumn('uid', function($x){
                        return Crypt::encrypt($x['user_id']);
                      })
                    ->rawColumns(['idd','uid'])
                    ->make(true);
    }

    public function edit($idd, Request $request) 
    {
        try {
            $id = Crypt::decrypt($idd);
        } catch (DecryptException $e) {
            return redirect()->route('MICROSITE.index');
        }
        if ($request->isMethod('post')) {
            if($request->type_form == 'add'){
                $this->validate($request, [
                    'microsite_id' => ['required'],
                    'tautan' => ['required', 'url', 'max:191'],
                    'judul_tautan' => ['required', 'string', 'max:191'],

                    'protection_type' => [
                        'required',
                        Rule::in(['public', 'login', 'form']),
                    ],

                    'form_url' => [
                        'required_if:protection_type,form',
                        'nullable',
                        'url',
                        'max:2000',
                    ],

                    'title' => ['nullable', 'string', 'max:191'],
                    'description' => ['nullable', 'string', 'max:1000'],
                    'countdown_seconds' => ['nullable', 'integer', 'min:0'],
                    'allow_skip' => ['nullable', 'boolean'],
                ]);
                
                $data = (new MicrositeLink)->getConnection()->transaction(function () use ($request) {

                    // Simpan Microsite Link
                    $micrositeLink = MicrositeLink::create([
                        'title' => $request->judul_tautan,
                        'link' => $request->tautan,
                        'microsite_id' => $request->microsite_id,
                    ]);

                    // Konfigurasi proteksi
                    $protectionData = [
                        'protection_type' => $request->protection_type,
                        'is_active' => true,
                    ];

                    if ($request->protection_type === 'login') {
                        $protectionData['description'] = $request->description;
                    }

                    if ($request->protection_type === 'form') {
                        $protectionData['form_url'] = $request->form_url;
                        $protectionData['title'] = $request->title;
                        $protectionData['description'] = $request->description;
                    }

                    $protectionData['countdown_seconds'] =
                        $request->protection_type === 'form'
                            ? ($request->countdown_seconds ?? 0)
                            : 0;

                    $protectionData['allow_skip'] =
                        $request->protection_type === 'form'
                            ? ($request->allow_skip ?? 0)
                            : 0;

                    // Simpan proteksi melalui relasi model
                    $micrositeLink->protection()->create($protectionData);

                    return $micrositeLink;
                });

                if($data){
                    return redirect()->route('MICROSITE.edit',['id' => Crypt::encrypt($data->microsite_id)])
                    ->with('msg','Tautan BERHASIL ditambahkan!');
                }else{
                    return redirect()->route('MICROSITE.edit',['id' => Crypt::encrypt($data->microsite_id)])
                    ->with('msg','Tautan GAGAL ditambahkan!');
                }
            } else {
                $this->validate($request, 
                    [ 
                        'shortlink'=> ['required', 'string', 'max:191', Rule::unique('microsites')->ignore($id, 'id')],
                        'judul'=> ['required', 'string', 'max:191'],
                        'bio' => ['required','string'],
                    ],
                    [
                        'shortlink.unique' => 'Link ini sudah ada yang menggunakan, silahkan gunakan yang lain.',
                    ]
                );
                $data = Microsite::findOrFail($id);
                $fileName = $data->avatar;
                if(isset($request->avatar)){
                    $name = str_replace(' ', '_', $request->avatar->getClientOriginalName());
                    $fileName = Auth::user()->id.'_'.$name; 
                    $folderName =  "storage/FILE/microsite/".Carbon::now()->format('Y/m');
                    $path = public_path()."/".$folderName;
                    if (!File::exists($path)) {
                        File::makeDirectory($path, 0755, true); //create folder
                    }
                    $upload = $request->avatar->move($path, $fileName); //upload image to folder
                    if($upload){
                        $fileName=$folderName."/".$fileName;
                        if($data->avatar != null){
                            File::delete(public_path()."/".$data->avatar);
                        }
                    } else {
                        $fileName = $data->avatar;
                    }
                }
                $d = $data->update([ 
                    'title' => $request->judul,
                    'shortlink' => str_replace(" ","",$request->shortlink),
                    'avatar' => $fileName,
                    'bio' => $request->bio,
                ]);
                if($d){
                    return redirect()->route('MICROSITE.edit',['id' => Crypt::encrypt($data->id)])
                    ->with('msg','Situs Mikro berhasil diubah!');
                }else{
                    return redirect()->route('MICROSITE.edit',['id' => Crypt::encrypt($data->id)])
                    ->with('msg','Situs Mikro gagal diubah!');
                }
            }

        }
        
        $data = Microsite::findOrFail($id);
        if($data->user_id != Auth::user()->id && Auth::user()->id != 1){
            abort(403);
        } else {
            return view('microsite.edit', compact('data'));
        }
    }

    public function delete(Request $request) 
    {
        $data = Microsite::find($request->id);
        if($data && $data->user_id == Auth::user()->id){
            $data->delete();
            return response()->json([
                'success' => true,
                'message' => 'Situs Mikro berhasil dihapus!'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan untuk menghapus data ini!'
            ]);
        }
    }

    public function links($id, Request $request)
    {
        $data = MicrositeLink::with('protection')
            ->where('microsite_id', $id)
            ->orderBy('position', 'asc')
            ->orderBy('id', 'asc')
            ->select('*');

        return Datatables::of($data)->make(true);
    }

    public function updateOrder(Request $request, $id)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*.id' => 'required|integer',
            'order.*.position' => 'required|integer|min:1',
        ]);

        $updated = 0;

        DB::transaction(function () use ($request, $id, &$updated) {
            foreach ($request->order as $item) {
                $updated += MicrositeLink::where('microsite_id', $id)
                    ->where('id', $item['id'])
                    ->update([
                        'position' => $item['position']
                    ]);
            }
        });

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'received' => $request->order
        ]);
    }

    public function delete_link(Request $request) 
    {
        $data = MicrositeLink::find($request->id);
        if($data && $data->microsite_id == $request->microsite_id){
            $data->delete();
            return response()->json([
                'success' => true,
                'message' => 'Tautan berhasil dihapus!'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan untuk menghapus Tautan ini!'
            ]);
        }
    }

    public function edit_link(Request $request) 
    {
        $data = MicrositeLink::find($request->id);
        if($data && $data->microsite_id == $request->microsite_id){
            $data->update([ 
                'link' => $request->link
            ]);
            return response()->json([
                'success' => true,
                'message' => 'Tautan berhasil diedit!'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan untuk mengedit Tautan ini!'
            ]);
        }
    }

    public function edit_title(Request $request) 
    {
        $data = MicrositeLink::find($request->id);
        if($data && $data->microsite_id == $request->microsite_id){
            $data->update([ 
                'title' => $request->title
            ]);
            return response()->json([
                'success' => true,
                'message' => 'Tautan berhasil diedit!'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan untuk mengedit Tautan ini!'
            ]);
        }
    }

    public function edit_protection(Request $request)
    {
        $data = MicrositeLink::find($request->id);

        if (!$data || $data->microsite_id != $request->microsite_id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan untuk mengedit proteksi tautan ini!'
            ]);
        }

        $request->validate([
            'protection_type' => ['required', 'in:public,login,form'],
            'form_url' => ['required_if:protection_type,form', 'nullable', 'url', 'max:2000'],
            'title' => ['nullable', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:1000'],
            'countdown_seconds' => ['nullable', 'integer', 'min:0'],
            'allow_skip' => ['nullable', 'boolean'],
        ]);

        $protectionData = [
            'protection_type' => $request->protection_type,
            'is_active' => true,
            'title' => null,
            'description' => null,
            'form_url' => null,
            'countdown_seconds' => 0,
            'allow_skip' => false,
        ];

        if ($request->protection_type == 'login') {
            $protectionData['description'] = $request->description;
        }

        if ($request->protection_type == 'form') {
            $protectionData['title'] = $request->title;
            $protectionData['description'] = $request->description;
            $protectionData['form_url'] = $request->form_url;
            $protectionData['countdown_seconds'] = $request->countdown_seconds ?? 0;
            $protectionData['allow_skip'] = $request->allow_skip ?? false;
        }

        $data->protection()->updateOrCreate(
            [],
            $protectionData
        );

        return response()->json([
            'success' => true,
            'message' => 'Proteksi tautan berhasil diperbarui!'
        ]);
    }

    public function view($id, Request $request)
    {
        $data = Microsite::where('shortlink', $id)->first();

        if ($data) {

            // Hitung views Microsite
            $sessionKey = 'microsite_view_' . $data->id;
            $lastVisit = $request->session()->get($sessionKey);

            if (!$lastVisit || now()->diffInMinutes($lastVisit) >= 30) {
                $data->increment('views');
                $request->session()->put($sessionKey, now());
            }

            // Ambil daftar link beserta konfigurasi proteksi
            $links = MicrositeLink::with('protection')
                ->where('microsite_id', $data->id)
                ->orderBy('position', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            return view('microsite.view', compact('data', 'links'));

        } else {
            abort(404);
        }
    }

    public function redirectLink($token, Request $request)
    {
        try {
            $id = Crypt::decryptString($token);
        } catch (\Exception $e) {
            abort(404);
        }

        $link = MicrositeLink::with('protection')->findOrFail($id);

        if (empty($link->link)) {
            abort(404);
        }

        $protection = $link->protection;

        // Periksa proteksi aktif
        if ($protection && $protection->is_active) {

            // Proteksi Login
            if ($protection->protection_type === 'login') {

                if (!Auth::check()) {
                    $request->session()->put(
                        'url.intended',
                        $request->fullUrl()
                    );

                    return response()->view('microsite.protection.login', [
                        'link' => $link,
                        'protection' => $protection,
                    ]);
                }

                // Catat akses berhasil
                $protection->accesses()->create([
                    'user_id' => Auth::id(),
                    'session_id' => $request->session()->getId(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'status' => 'allowed',
                ]);
            }

            // Proteksi Formulir
            if ($protection->protection_type === 'form') {

                // Selalu tampilkan formulir setiap akses
                return response()->view('microsite.protection.form', [
                    'link' => $link,
                    'protection' => $protection,
                    'token' => $token,
                    'hasSessionAccess' => false,
                ]);
            }
        }

        // Penghitungan views setiap 30 menit
        $sessionKey = 'microsite_link_view_' . $link->id;
        $lastVisit = $request->session()->get($sessionKey);

        if (!$lastVisit || now()->diffInMinutes($lastVisit) >= 30) {
            $link->increment('views');
            $request->session()->put($sessionKey, now());
        }

        return redirect()->away($link->link);
    }

    use Illuminate\Support\Facades\DB;

    public function confirmForm($token, Request $request)
    {
        try {
            $id = Crypt::decryptString($token);
        } catch (\Exception $e) {
            abort(404);
        }

        $link = MicrositeLink::with('protection')->findOrFail($id);
        $protection = $link->protection;

        if (
            !$protection ||
            !$protection->is_active ||
            $protection->protection_type !== 'form'
        ) {
            abort(403);
        }

        if (empty($link->link)) {
            abort(404);
        }

        DB::transaction(function () use ($protection, $link, $request) {

            // Simpan submission
            $protection->submissions()->create([
                'session_id' => $request->session()->getId(),
                'ip_address' => $request->ip(),
                'data' => [
                    'type' => 'microsite',
                    'microsite_link_id' => $link->id,
                    'title' => $link->title,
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
        });

        // Hitung views setiap 30 menit
        $viewSessionKey = 'microsite_link_view_' . $link->id;
        $lastVisit = $request->session()->get($viewSessionKey);

        if (!$lastVisit || now()->diffInMinutes($lastVisit) >= 30) {
            $link->increment('views');
            $request->session()->put($viewSessionKey, now());
        }

        return redirect()->away($link->link);
    }


    public function print($idd) {
        try {
            $id = Crypt::decrypt($idd);
        } catch (DecryptException $e) {
            return redirect()->route('MICROSITE.index');
        }
        $x = Microsite::findOrFail($id);
        $tok = $x->shortlink;
            $data = Microsite::with('user')->findOrFail($id);
            $link = route('MICROSITE.view', ['id' => $tok] );
            $qr = "https://s.jgu.ac.id/qrcode?data=".$link;
            $pdf = PDF::loadview('microsite.qr', compact('qr','data','link','tok'))->setPaper('a5');
            return $pdf->stream("MICROSITE #".$data->id."-".$tok." - ".Carbon::now()->translatedFormat('j F Y').".pdf");
            // return view('microsite.qr', compact('qr','data','link','tok'));
    }
}
