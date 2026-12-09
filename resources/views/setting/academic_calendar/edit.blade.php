
@extends('layouts.master')
@section('title', $data->title)

@section('breadcrumb-items')
<span class="text-muted fw-light">Pengaturan / Kalender Akademik / </span>
@endsection

@section('css')
<link rel="stylesheet" href="{{asset('assets/vendor/libs/select2/select2.css')}}" />
@endsection

@section('style')
<style>
</style>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        @if(session('msg'))
        <div class="alert alert-primary alert-dismissible" role="alert">
            {{session('msg')}}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        <div class="card mb-4">
            <hr class="my-0">

            <div class="card-body">
                <form action="" method="POST">
                    <div class="row">
                        @csrf

                        <div class="mb-3 col-md-12">
                            <label for="nama" class="form-label">Nama Kegiatan</label>
                            <input type="text"
                                class="form-control @error('nama') is-invalid @enderror"
                                id="nama"
                                name="nama"
                                value="{{ old('nama', $data->title) }}"
                                autofocus />

                            @error('nama')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                            @enderror
                        </div>

                        <div class="mb-3 col-md-6">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date"
                                class="form-control @error('tanggal') is-invalid @enderror"
                                name="tanggal"
                                value="{{ old('tanggal', $data->start_date) }}">

                            @error('tanggal')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                            @enderror
                        </div>

                        <div class="mb-3 col-md-6">
                            <label class="form-label">
                                Tanggal Selesai
                                <small class="text-muted">(Opsional)</small>
                            </label>
                            <input type="date"
                                class="form-control @error('tanggal_akhir') is-invalid @enderror"
                                name="tanggal_akhir"
                                value="{{ old('tanggal_akhir', $data->end_date) }}">

                            @error('tanggal_akhir')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                            @enderror
                        </div>

                        <div class="mb-3 col-md-12">
                            <label for="detail" class="form-label">Detail / Keterangan</label>
                            <textarea
                                class="form-control @error('detail') is-invalid @enderror"
                                id="detail"
                                name="detail"
                                rows="4"
                                placeholder="Keterangan kegiatan, PIC, atau informasi tambahan">{{ old('detail', $data->detail) }}</textarea>

                            @error('detail')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-2">
                        <button type="submit" class="btn btn-primary me-2">
                            Simpan
                        </button>

                        <a class="btn btn-outline-secondary"
                            href="{{ route('setting_academic_calendar') }}">
                            Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{asset('assets/vendor/libs/select2/select2.js')}}"></script>
<script>
    "use strict";

    $(function () {
        const e = $(".selectpicker"),
            t = $(".select2"),
            c = $(".select2-icons");

        function i(e) {
            return e.id ? "<i class='bx bxl-" + $(e.element).data("icon") + " me-2'></i>" + e.text : e.text
        }

        e.length && e.selectpicker(),
        t.length && t.each(function () {
            var e = $(this);
            e.wrap('<div class="position-relative"></div>').select2({
                placeholder: "Select value",
                dropdownParent: e.parent()
            })
        }),
        c.length && c.wrap('<div class="position-relative"></div>').select2({
            templateResult: i,
            templateSelection: i,
            escapeMarkup: function (e) {
                return e
            }
        })
    });
</script>
@endsection
