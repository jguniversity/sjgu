@extends('layouts.master')
@section('title', 'Edit')

@section('css')
<link rel="stylesheet" href="{{asset('assets/vendor/libs/select2/select2.css')}}" />
<link rel="stylesheet" href="{{asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css')}}">
@endsection

@section('style')
<style>
</style>
@endsection

@section('breadcrumb-items')
<span class="text-muted fw-light">Penyingkat URL / </span>
@endsection


@section('content')
<div class="card">
    <div class="card-datatable table-responsive">
        <div class="card-body">

            <form action="" method="POST">
                @csrf

                <div class="row">
                    {{-- Shortlink --}}
                    <div class="mb-3 col-md-12">
                        <label class="form-label">Shortlink <i class="text-danger">*</i></label>
                        <div class="input-group">
                            <span class="input-group-text">s.jgu.ac.id/</span>
                            <input type="text" name="shortlink"
                                class="form-control @error('shortlink') is-invalid @enderror"
                                value="{{ old('shortlink', $data->shortlink) }}" placeholder="something"
                                pattern="[a-zA-Z0-9\-_]+">
                            @error('shortlink')
                            <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    {{-- URL --}}
                    <div class="mb-3 col-md-12">
                        <label class="form-label">URL Panjang <i class="text-danger">*</i></label>
                        <input type="url" name="url" value="{{ old('url', $data->url) }}"
                            class="form-control @error('url') is-invalid @enderror" placeholder="https://...">
                        @error('url')
                        <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Jenis Proteksi --}}
                    <div class="mb-3 col-md-12">
                        <label class="form-label">Jenis Proteksi</label>

                        <select name="protection_type" id="protection_type"
                            class="selectpicker w-100 @error('protection_type') is-invalid @enderror"
                            data-style="btn-outline-secondary" data-width="100%" data-live-search="false"
                            title="Pilih Jenis Proteksi">

                            <option value="public" data-icon="bx bx-globe"
                                {{ old('protection_type', optional($data->protection)->protection_type ?? 'public') == 'public' ? 'selected' : '' }}>
                                Publik
                            </option>

                            <option value="login" data-icon="bx bx-log-in"
                                {{ old('protection_type', optional($data->protection)->protection_type) == 'login' ? 'selected' : '' }}>
                                Login
                            </option>

                            <option value="password" data-icon="bx bx-lock"
                                {{ old('protection_type', optional($data->protection)->protection_type) == 'password' ? 'selected' : '' }}>
                                Password
                            </option>

                            <option value="pin" data-icon="bx bx-key"
                                {{ old('protection_type', optional($data->protection)->protection_type) == 'pin' ? 'selected' : '' }}>
                                PIN
                            </option>

                            <option value="role" data-icon="bx bx-group"
                                {{ old('protection_type', optional($data->protection)->protection_type) == 'role' ? 'selected' : '' }}>
                                Role
                            </option>

                            <option value="form" data-icon="bx bx-edit"
                                {{ old('protection_type', optional($data->protection)->protection_type) == 'form' ? 'selected' : '' }}>
                                Formulir
                            </option>
                        </select>

                        @error('protection_type')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Pengaturan Proteksi --}}
                    <div class="col-md-12" id="protection_settings">

                        <div class="row">
                            {{-- Judul --}}
                            <div class="mb-3 col-md-6">
                                <label class="form-label">Judul Halaman Proteksi</label>
                                <input type="text" name="protection_title" class="form-control"
                                    value="{{ old('protection_title', optional($data->protection)->title) }}"
                                    placeholder="">
                            </div>

                            {{-- Deskripsi --}}
                            <div class="mb-3 col-md-6">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" name="protection_description" class="form-control"
                                    value="{{ old('protection_description', optional($data->protection)->description) }}"
                                    placeholder="Masukkan informasi untuk melanjutkan.">
                            </div>
                        </div>

                        {{-- Role --}}
                        <div class="mb-3" id="role_field">
                            <label class="form-label">Role yang Diizinkan</label>
                            <select name="roles[]" class="form-select select2" multiple>
                                @foreach($roles as $role)
                                <option value="{{ $role->id }}"
                                    {{ in_array($role->id, old('roles', $selectedRoles)) ? 'selected' : '' }}>
                                    {{ $role->title }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Password --}}
                        <div class="mb-3" id="password_field">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="password" class="form-control"
                                placeholder="Kosongkan jika tidak ingin mengubah password">

                            <small class="text-muted">
                                Password lama tetap digunakan jika dikosongkan.
                            </small>

                            <label class="form-label mt-2">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" class="form-control"
                                placeholder="Ulangi password baru">
                        </div>

                        {{-- PIN --}}
                        <div class="mb-3" id="pin_field">
                            <label class="form-label">PIN Baru</label>
                            <input type="password" name="pin" class="form-control" maxlength="6" inputmode="numeric"
                                placeholder="Kosongkan jika tidak ingin mengubah PIN">

                            <small class="text-muted">
                                PIN lama tetap digunakan jika dikosongkan.
                            </small>

                            <label class="form-label mt-2">Konfirmasi PIN Baru</label>
                            <input type="password" name="pin_confirmation" class="form-control" maxlength="6"
                                inputmode="numeric" placeholder="Ulangi PIN baru">
                        </div>

                        {{-- Form URL --}}
                        <div class="mb-3" id="form_field">
                            <label class="form-label">URL Form Eksternal</label>
                            <input type="url" name="form_url" class="form-control"
                                value="{{ old('form_url', optional($data->protection)->form_url) }}"
                                placeholder="https://...">
                        </div>
                    </div>

                    <div class="mt-2">
                        <button type="submit" name="ubah" class="btn btn-primary me-2">
                            <i class="bx bx-save me-1"></i> Simpan Perubahan
                        </button>
                        <a class="btn btn-outline-secondary" href="{{ route('url.index') }}">Kembali</a>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>


@endsection
@section('script')
<script src="{{asset('assets/vendor/libs/select2/select2.js')}}"></script>
<script src="{{asset('assets/vendor/libs/bootstrap-select/bootstrap-select.js')}}"></script>
<script>
    "use strict";
    setTimeout(function () {
        (function ($) {
            "use strict";
            $(".select2").select2({
                minimumResultsForSearch: 5
            });
        })(jQuery);
    }, 350);

    function toggleProtectionFields() {
        let type = $('#protection_type').val();

        $('#protection_settings').toggle(type !== 'public');

        $('#role_field').toggle(type === 'role');
        $('#password_field').toggle(type === 'password');
        $('#pin_field').toggle(type === 'pin');
        $('#form_field').toggle(type === 'form');
    }

    $('#protection_type').on('change', toggleProtectionFields);

    toggleProtectionFields();

</script>
@endsection
