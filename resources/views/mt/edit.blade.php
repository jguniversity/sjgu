@extends('layouts.master')
@section('title', 'Edit')

@section('css')
<link rel="stylesheet" href="{{asset('assets/vendor/libs/select2/select2.css')}}" />
@endsection

@section('style')
<style>
</style>
@endsection

@section('breadcrumb-items')
<span class="text-muted fw-light">Absensi / Rapat / </span>
@endsection


@section('content')
<div class="card">
    <div class="card-datatable table-responsive">
        <div class="card-body">
            <form action="" method="POST">
                @csrf
                <div class="row">
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="basicDate">Judul</label>
                        <input type="text" class="form-control @error('judul') is-invalid @enderror" name="judul"
                            placeholder="" value="{{ $data->title }}">
                        @error('judul')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror
                    </div>
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="basicDate">Lokasi</label>
                        <input type="text" class="form-control @error('lokasi') is-invalid @enderror" name="lokasi"
                            placeholder="" value="{{ $data->location }}">
                        @error('lokasi')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror
                    </div>
                    <div class="mb-3 col-md-6">
                    <label class="form-label" for="basicDate">Tanggal</label>
                        <input type="date" class="form-control @error('tanggal') is-invalid @enderror" name="tanggal"
                            placeholder="yyyy-mm-dd" value="{{ $data->date }}">
                        @error('tanggal')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror
                    </div>
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="basicDate">Tenggat Absensi</label>
                        <input type="datetime-local" class="form-control @error('tenggat_absensi') is-invalid @enderror"
                            name="tenggat_absensi" placeholder="yyyy-mm-dd hh:mm" value="{{ $data->expired }}">
                        @error('tenggat_absensi')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror
                    </div>

                    <div class="mb-3 col-md-6">
                    <label class="form-label" for="basicDate">Peserta</label>
                        <input type="text" class="form-control @error('peserta') is-invalid @enderror" name="peserta"
                            placeholder="" value="{{ $data->participant }}">
                        @error('peserta')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror
                    </div>
                    <div class="mb-3 col-md-6">
                    <label class="form-label" for="basicDate">Notulen (boleh dikosongkan)</label>
                        <select class="form-select select2 col-sm-12 @error('notulen') is-invalid @enderror" name="notulen" data-placeholder="-- Pilih Notulen Rapat --">
                            <option value="" selected disabled>-- Pilih Notulen Rapat --</option>
                            @foreach($user as $d)
                            <option value="{{ $d->username }}" {{ ($d->username==$data->notulen_username ? "selected": "") }}>
                            {{ $d->name }} ({{ $d->job }})</option>
                            @endforeach
                        </select>
                        @error('notulen')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror
                    </div>
                    <div class="mb-3 col-md-12">
                        <label class="form-label">Pimpinan Rapat</label>
                        <div class="mb-2">
                            <select class="form-select" id="host_type">
                                <option value="user" {{ $data->host_user_id ? 'selected' : '' }}>
                                    Pengguna JGU
                                </option>
                                <option value="external" {{ !$data->host_user_id ? 'selected' : '' }}>
                                    Bukan Pengguna JGU
                                </option>
                            </select>
                        </div>

                        <div id="host_user_container"
                            style="{{ $data->host_user_id ? '' : 'display:none;' }}">
                            <select class="form-select select2" id="host_user_id">
                                <option value="">Pilih Pemimpin</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}"
                                        data-name="{{ $u->name_with_title }}"
                                        {{ $data->host_user_id == $u->id ? 'selected' : '' }}>
                                        {{ $u->name_with_title }} ({{ $u->username }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <input type="text"
                            class="form-control mt-2 @error('pimpinan_rapat') is-invalid @enderror"
                            name="pimpinan_rapat"
                            id="pimpinan_rapat"
                            placeholder="Nama Pimpinan Rapat dengan gelar"
                            value="{{ old('pimpinan_rapat', $data->host) }}">

                        <input type="hidden"
                            name="host_user_id"
                            id="host_user_id_input"
                            value="{{ old('host_user_id', $data->host_user_id) }}">

                        @error('pimpinan_rapat')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                    <div class="mt-2">
                        <button type="submit" name="ubah" class="btn btn-primary me-2">Simpan</button>
                        <a class="btn btn-outline-secondary" href="{{ route('mt.index') }}">Kembali</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>


@endsection
@section('script')
<script src="{{asset('assets/vendor/libs/select2/select2.js')}}"></script>
<script>
    "use strict";
    setTimeout(function () {
        (function ($) {
            "use strict";
            $(".select2").select2({
                minimumResultsForSearch: 5,
                allowClear: true,
            });
        })(jQuery);
    }, 350);
    $(document).ready(function () {
        $('.select2').select2({
            placeholder: 'Cari Pemimpin',
            allowClear: true,
            width: '100%'
        });

        $('#host_type').on('change', function () {
            if ($(this).val() === 'user') {
                $('#host_user_container').show();
            } else {
                $('#host_user_container').hide();
                $('#host_user_id').val('').trigger('change');
                $('#host_user_id_input').val('');
                $('#pimpinan_rapat').val('');
            }
        });

        $('#host_user_id').on('change', function () {
            var selected = $(this).find(':selected');
            var name = selected.data('name');

            if ($(this).val()) {
                $('#host_user_id_input').val($(this).val());
                $('#pimpinan_rapat').val(name);
            } else {
                $('#host_user_id_input').val('');
            }
        });
    });
</script>
@endsection
