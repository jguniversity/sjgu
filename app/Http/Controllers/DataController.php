<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Auth;
use App\Models\Role;
use App\Models\User;
use App\Models\Data;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class DataController extends Controller
{
    //
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if ($request->isMethod('post')) {

            // Normalisasi request
            $request->merge([
                'shortlink' => preg_replace('/\s+/', '-', trim($request->shortlink ?? '')),
                'protection_type' => $request->input('protection_type', 'public'),
            ]);

            // Validasi
            $this->validate($request, [
                'shortlink' => [
                    'required',
                    'string',
                    'max:191',
                    'regex:/^[a-zA-Z0-9._-]+$/',
                    Rule::unique('data', 'shortlink'),
                ],
                'url' => [
                    'required',
                    'url',
                ],
                'protection_type' => [
                    'required',
                    Rule::in(['public', 'login', 'role', 'password', 'pin', 'form']),
                ],
                'roles' => [
                    'required_if:protection_type,role',
                    'array',
                ],
                'roles.*' => [
                    'required',
                    'distinct',
                    Rule::exists('roles', 'id'),
                ],
                'password' => [
                    'nullable',
                    'required_if:protection_type,password',
                    'string',
                    'min:6',
                    'confirmed',
                ],

                'pin' => [
                    'nullable',
                    'required_if:protection_type,pin',
                    'digits:6',
                    'confirmed',
                ],'form_url' => [
                    'required_if:protection_type,form',
                    'nullable',
                    'url',
                    'max:2000',
                ],
                'title' => ['nullable', 'string', 'max:191'],
                'description' => ['nullable', 'string', 'max:1000'],
                'countdown_seconds' => ['nullable','integer','min:0'],
                'allow_skip' => ['nullable','boolean'],
            ], [
                'shortlink.required' => 'Shortlink wajib diisi.',
                'shortlink.regex' => 'Shortlink hanya boleh menggunakan huruf, angka, titik, strip, dan underscore.',
                'shortlink.unique' => 'Link ini sudah digunakan, silakan menggunakan yang lain.',
                'url.required' => 'URL wajib diisi.',
                'url.url' => 'Format URL tidak valid.',
                'roles.required_if' => 'Silakan pilih minimal satu role.',
                'roles.*.exists' => 'Role yang dipilih tidak valid.',
                'roles.*.distinct' => 'Role tidak boleh dipilih lebih dari satu kali.',
            ]);

            // Simpan seluruh data dalam satu transaksi
            DB::transaction(function () use ($request) {

                // Simpan Shortlink
                $data = Data::create([
                    'shortlink' => $request->shortlink,
                    'url' => $request->url,
                    'user_id' => Auth::id(),
                ]);

                // Simpan konfigurasi proteksi
                $protectionData = [
                    'protection_type' => $request->protection_type,
                    'is_active' => true,
                ];

                if ($request->protection_type === 'password') {
                    $protectionData['password_hash'] = Hash::make($request->password);
                    $protectionData['description'] = $request->description;
                }

                if ($request->protection_type === 'pin') {
                    $protectionData['pin_hash'] = Hash::make($request->pin);
                    $protectionData['description'] = $request->description;
                }

                if ($request->protection_type === 'login') {
                    $protectionData['description'] = $request->description;
                }

                if ($request->protection_type === 'role') {
                    $protectionData['description'] = $request->description;
                }

                if ($request->protection_type === 'form') {
                    $protectionData['form_url'] = $request->form_url;
                    $protectionData['title'] = $request->title;
                    $protectionData['description'] = $request->description;
                }

                $protectionData['countdown_seconds'] = $request->protection_type === 'form'
                    ? ($request->countdown_seconds ?? 0)
                    : 0;

                $protectionData['allow_skip'] = $request->protection_type === 'form'
                    ? ($request->allow_skip ?? 0)
                    : 0;

                // Simpan konfigurasi proteksi
                $protection = $data->protection()->create($protectionData);

                // Simpan role jika jenis proteksi adalah role
                if ($request->protection_type === 'role') {
                    foreach ($request->roles as $roleId) {
                        $protection->roles()->create([
                            'role_id' => $roleId,
                        ]);
                    }
                }

            });

            return redirect()->route('url.index')
                ->with('msg', 'Data berhasil ditambahkan');

        } else {

            $data = "";
            $roles = Role::orderBy('title', 'desc')->get();
            $users = User::whereHas('data')
                ->select('id', 'name')
                ->orderBy('name')
                ->get();

            return view('data.index', compact('data', 'roles','users'));
        }
    }
    
    public function data(Request $request)
    {
        $data = Data::where('user_id', Auth::user()->id)
            ->with(['user', 'protection'])
            ->select('*')
            ->orderByDesc('id');

        if (Auth::user()->hasRole('AD')) {
            $data = Data::with(['user', 'protection'])
                ->select('*')
                ->orderByDesc('id');

            if ($request->filled('user_id')) {
                $data->where('user_id', $request->user_id);
            }
        }
        if ($request->filled('protection_type')) {
            $data->whereHas('protection', function ($query) use ($request) {
                $query->where('protection_type', $request->protection_type);                
            });
        }

        return Datatables::of($data)
            ->filter(function ($instance) use ($request) {
                $search = $request->input('search.value');

                if (!empty($search)) {
                    $instance->where(function ($query) use ($search) {
                        $query->where('shortlink', 'LIKE', "%{$search}%")
                            ->orWhere('url', 'LIKE', "%{$search}%")
                            ->orWhereHas('user', function ($userQuery) use ($search) {
                                $userQuery->where('name', 'LIKE', "%{$search}%");
                            });
                    });
                }
            })
            ->addColumn('idd', function ($x) {
                return Crypt::encrypt($x['id']);
            })
            ->addColumn('uid', function ($x) {
                return Crypt::encrypt($x['user_id']);
            })
            ->addColumn('protection_type', function ($x) {
                return optional($x->protection)->protection_type;
            })
            ->rawColumns(['idd', 'uid'])
            ->make(true);
    }


    public function delete(Request $request) 
    {
        $data = Data::find($request->id);
        if($data && $data->user_id == Auth::user()->id){
            $data->delete();
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus!'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan untuk menghapus data ini!'
            ]);
        }
    }


    public function edit($idd, Request $request)
    {
        try {
            $id = Crypt::decrypt($idd);
        } catch (DecryptException $e) {
            return redirect()->route('url.index');
        }

        $data = Data::with(['protection.roles'])->findOrFail($id);

        // Pemeriksaan kepemilikan, berlaku untuk GET dan POST
        if ($data->user_id != Auth::user()->id && Auth::user()->id != 1) {
            abort(403);
        }

        if ($request->isMethod('post')) {

            $existingProtection = $data->protection;

            // Password lama boleh dipertahankan jika jenis proteksi tidak berubah
            $hasExistingPassword = $existingProtection
                && $existingProtection->protection_type == 'password'
                && $existingProtection->password_hash;

            // PIN lama boleh dipertahankan jika jenis proteksi tidak berubah
            $hasExistingPin = $existingProtection
                && $existingProtection->protection_type == 'pin'
                && $existingProtection->pin_hash;

            $rules = [
                'shortlink' => [
                    'required',
                    'string',
                    'max:191',
                    Rule::unique('data')->ignore($id, 'id')
                ],
                'url' => ['required', 'url'],

                'protection_type' => [
                    'required',
                    Rule::in(['public', 'login', 'role', 'password', 'pin', 'form'])
                ],

                'protection_title' => ['nullable', 'string', 'max:191'],
                'protection_description' => ['nullable', 'string'],

                'roles' => ['required_if:protection_type,role', 'array'],
                'roles.*' => ['exists:roles,id'],

                'password' => ['nullable', 'string', 'min:6', 'confirmed'],
                'pin' => ['nullable', 'digits:6', 'confirmed'],

                'form_url' => [
                    'nullable',
                    'required_if:protection_type,form',
                    'url'
                ],
                'countdown_seconds' => ['nullable','integer','min:0'],
                'allow_skip' => ['nullable','boolean'],
            ];

            if ($request->protection_type == 'password' && !$hasExistingPassword) {
                $rules['password'] = ['required', 'string', 'min:6', 'confirmed'];
            }

            if ($request->protection_type == 'pin' && !$hasExistingPin) {
                $rules['pin'] = ['required', 'digits:6', 'confirmed'];
            }

            $this->validate($request, $rules, [
                'shortlink.unique' => 'Link ini sudah ada yang menggunakan, silahkan gunakan yang lain.',
                'password.required' => 'Password wajib diisi.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'pin.required' => 'PIN wajib diisi.',
                'pin.digits' => 'PIN harus terdiri dari 6 angka.',
                'pin.confirmed' => 'Konfirmasi PIN tidak cocok.',
                'form_url.required_if' => 'URL form wajib diisi.',
                'roles.required_if' => 'Pilih minimal satu role.',
            ]);

            // Update data Shortlink
            $data->update([
                'shortlink' => str_replace(' ', '_', $request->shortlink),
                'url' => $request->url,
            ]);

            // Ambil atau buat konfigurasi proteksi
            $protection = $data->protection()->firstOrNew([]);

            $protection->protection_type = $request->protection_type;
            $protection->title = $request->protection_title;
            $protection->description = $request->protection_description;

            // Password
            if ($request->protection_type == 'password') {
                if ($request->filled('password')) {
                    $protection->password_hash = \Illuminate\Support\Facades\Hash::make($request->password);
                }
            } else {
                $protection->password_hash = null;
            }

            // PIN
            if ($request->protection_type == 'pin') {
                if ($request->filled('pin')) {
                    $protection->pin_hash = \Illuminate\Support\Facades\Hash::make($request->pin);
                }
            } else {
                $protection->pin_hash = null;
            }

            // URL Form
            $protection->form_url = $request->protection_type == 'form'
                ? $request->form_url
                : null;
            // Countdown
            $protection->countdown_seconds = $request->protection_type == 'form'
                ? ($request->countdown_seconds ?? 0)
                : 0;
            // Allow Skip
            $protection->allow_skip = $request->protection_type == 'form'
                ? ($request->allow_skip ?? 0)
                : 0;


            $protection->save();

            // Sinkronisasi role
            $protection->roles()->delete();

            if ($request->protection_type == 'role') {
                foreach ($request->roles as $roleId) {
                    $protection->roles()->create([
                        'role_id' => $roleId
                    ]);
                }
            }

            return redirect()->route('url.index')
                ->with('msg', 'Data berhasil diubah!');

        }

        $roles = \App\Models\Role::orderBy('title', 'desc')->get();

        $selectedRoles = $data->protection
            ? $data->protection->roles->pluck('role_id')->toArray()
            : [];

        return view('data.edit', compact(
            'data',
            'roles',
            'selectedRoles'
        ));
    }



    public function generateShortlink()
    {
        $characters = 'abcdefghijklmnopqrstuvwxyz0123456789';

        do {
            $shortlink = '';

            for ($i = 0; $i < 5; $i++) {
                $shortlink .= $characters[random_int(0, 35)];
            }

            $exists = Data::where('shortlink', $shortlink)->exists();

        } while ($exists);

        return response()->json([
            'success' => true,
            'shortlink' => $shortlink
        ]);
    }


}
