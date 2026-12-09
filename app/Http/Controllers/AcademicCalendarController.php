<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use App\Models\AcademicCalendar;
use Auth;
use Yajra\DataTables\DataTables;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AcademicCalendarController extends Controller
{
    public function index(Request $request)
    {
        Carbon::setLocale('id');

        if ($request->isMethod('post')) {
            $this->validate($request, [
                'nama'       => ['required'],
                'tanggal'    => ['required', 'date'],
                'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal'],
                'detail'     => ['nullable'],
            ]);

            $new = AcademicCalendar::create([
                'title'      => $request->nama,
                'start_date' => $request->tanggal,
                'end_date'   => $request->tanggal_akhir ?: null,
                'detail'     => $request->detail,
                'created_id' => Auth::user()->id
            ]);

            if ($new) {
                return redirect()->route('setting_academic_calendar')
                    ->with('msg', 'Kalender Akademik ('.$request->nama.') BERHASIL ditambahkan!');
            }
        }

        $tahun = AcademicCalendar::select(DB::raw("DATE_FORMAT(start_date, '%Y') year"))
            ->groupBy('year')
            ->orderByDesc('year')
            ->get();

        return view('setting.academic_calendar.index', compact('tahun'));
    }

    public function data(Request $request)
    {
        $data = AcademicCalendar::select(
            '*',
            DB::raw("DATE_FORMAT(start_date, '%Y') year")
        )->orderByDesc('year')->orderBy('start_date');

        return DataTables::of($data)
            ->filter(function ($instance) use ($request) {
                if (!empty($request->get('select_tahun'))) {
                    $instance->whereYear('start_date', $request->get('select_tahun'));
                }

                if (!empty($request->get('select_bulan'))) {
                    $instance->whereMonth('start_date', $request->get('select_bulan'));
                }

                if (!empty($request->get('search'))) {
                    $instance->where(function ($w) use ($request) {
                        $search = $request->get('search');

                        $w->orWhere('title', 'LIKE', "%$search%")
                            ->orWhere('detail', 'LIKE', "%$search%")
                            ->orWhere('start_date', 'LIKE', "%$search%")
                            ->orWhere('end_date', 'LIKE', "%$search%");
                    });
                }
            })
            ->addColumn('idd', function ($x) {
                return Crypt::encrypt($x['id']);
            })
            ->rawColumns(['idd'])
            ->make(true);
    }

    public function delete(Request $request)
    {
        $data = AcademicCalendar::find($request->id);

        if ($data) {
            Log::warning(
                Auth::user()->username .
                " deleted AcademicCalendar #" . $data->id .
                ", title : " . $data->title .
                ", start_date : " . $data->start_date
            );

            $data->delete();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil dihapus!'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Gagal dihapus!'
        ]);
    }

    public function edit($idd, Request $request)
    {
        try {
            $id = Crypt::decrypt($idd);
        } catch (DecryptException $e) {
            return redirect()->route('setting_academic_calendar');
        }

        if ($request->isMethod('post')) {
            $this->validate($request, [
                'nama'          => ['required'],
                'tanggal'       => ['required', 'date'],
                'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal'],
                'detail'        => ['nullable'],
            ]);

            AcademicCalendar::where('id', $id)->update([
                'title'      => $request->nama,
                'start_date' => $request->tanggal,
                'end_date'   => $request->tanggal_akhir ?: null,
                'detail'     => $request->detail
            ]);

            Log::info(
                Auth::user()->name .
                " update academic calendar #" . $id .
                ", " . $request->nama
            );

            return redirect()
                ->route('setting_academic_calendar', ['id' => $idd])
                ->with('msg', 'Kalender Akademik ' . $request->nama . ' diperbarui!');
        }

        $data = AcademicCalendar::find($id);

        if ($data == null) {
            abort(403, "Access not allowed!");
        }

        return view('setting.academic_calendar.edit', compact('data'));
    }
}
