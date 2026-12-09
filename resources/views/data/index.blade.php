@extends('layouts.master')
@section('title', 'Penyingkat URL')

@section('breadcrumb-items')
<!-- <span class="text-muted fw-light">Data /</span> -->
@endsection

@section('css')
<link rel="stylesheet" href="{{asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/datatables-checkboxes-jquery/datatables.checkboxes.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/bootstrap-select/bootstrap-select.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/sweetalert2.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/select2/select2.css')}}" />
@endsection

@section('style')
<style>
    table.dataTable tbody td {
        vertical-align: middle;
    }

    table.dataTable td:nth-child(2) {
        max-width: 200px;
    }

    table.dataTable td:nth-child(3) {
        max-width: 200px;
    }

    table.dataTable td:nth-child(4) {
        max-width: 20px;
    }

    table.dataTable td:nth-child(5) {
        max-width: 50px;
    }

    table.dataTable td {
        white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;
        word-wrap: break-word;
    }

    /* Ukuran Select2 filter user */
    #select_user+.select2-container {
        width: 200px !important;
        margin-right: 10px;
        vertical-align: middle;
    }

    #select_user+.select2-container .select2-selection--single {
        height: 31px !important;
        border: 1px solid #d9dee3;
        border-radius: 5px;
    }

    #select_user+.select2-container .select2-selection__rendered {
        line-height: 29px !important;
        font-size: 13px;
    }

    #select_user+.select2-container .select2-selection__arrow {
        height: 29px !important;
    }

/* Samakan ukuran Select dengan Search */
#filter_user_container .bootstrap-select,
#filter_protection_container .bootstrap-select {
    width: 170px !important;
}

#datatable_filter .bootstrap-select > .dropdown-toggle {
    height: 31px !important;
    min-height: 31px !important;
    padding-top: 4px;
    padding-bottom: 4px;
    font-size: 13px !important;
}

/* Tampilan mobile */
@media (max-width: 767.98px) {
    #filter_user_container,
    #filter_protection_container {
        width: 100%;
    }

    #filter_user_container .bootstrap-select,
    #filter_protection_container .bootstrap-select {
        width: 100% !important;
    }
}
</style>
@endsection


@section('content')
@if(session('msg'))
<div class="alert alert-primary alert-dismissible" role="alert">
    {{session('msg')}}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif
<div class="card mb-4">
    @if ($errors->any())
    <script>
        console.group('Data gagal disimpan!');
        console.table(@json($errors->all()));
        console.groupEnd();
    </script>
    @endif
    <form class="row p-3" method="POST" action="">
        @csrf
        <div class="col-md-4">
            <label class="form-label">Shortlink <i class="text-danger">*</i></label>
            <div class="input-group mb-3">
                <span class="input-group-text @error('shortlink') btn-danger @enderror">
                    s.jgu.ac.id/
                </span>
                <input type="text" name="shortlink" id="shortlink"
                    class="form-control @error('shortlink') is-invalid @enderror" value="{{ old('shortlink') }}"
                    placeholder="something">
                <span class="btn btn-outline-secondary" id="generateShortlink" title="Buat kombinasi acak">
                    <i class="bx bx-refresh"></i>
                </span>
                @error('shortlink')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>
        </div>
        <div class="col-md-2">
            <label class="form-label">Jenis Proteksi</label>
            <div class="mb-3">
                <select name="protection_type" class="selectpicker w-100" data-style="btn-outline-secondary"
                    data-width="100%" data-live-search="false" title="Pilih Jenis Proteksi">
                    <option value="public" data-icon="bx bx-globe"
                        {{ old('protection_type', 'public') == 'public' ? 'selected' : '' }}>
                        Publik
                    </option>
                    <option value="login" data-icon="bx bx-log-in"
                        {{ old('protection_type') == 'login' ? 'selected' : '' }}>
                        Login
                    </option>
                    <option value="password" data-icon="bx bx-lock"
                        {{ old('protection_type') == 'password' ? 'selected' : '' }}>
                        Password
                    </option>
                    <option value="pin" data-icon="bx bx-key" {{ old('protection_type') == 'pin' ? 'selected' : '' }}>
                        PIN
                    </option>
                    <option value="role" data-icon="bx bx-group"
                        {{ old('protection_type') == 'role' ? 'selected' : '' }}>
                        Role
                    </option>
                    <option value="form" data-icon="bx bx-file"
                        {{ old('protection_type') == 'form' ? 'selected' : '' }}>
                        Formulir
                    </option>
                </select>
            </div>
            @error('protection_type')
            <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">URL Panjang / Destinasi <i class="text-danger">*</i></label>
            <div class="input-group mb-3">
                <input type="text" class="form-control @error('url') is-invalid @enderror" name="url"
                    placeholder="https://..." value="{{ old('url') }}">
                <button class="btn btn-outline-primary" type="submit" id="button-addon2">Buat Sekarang!</button>
                @error('url')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>
        </div>
        <div class="col-md-12" id="protectionSettings">
            {{-- Pengaturan Role --}}
            <div id="roleSettings" class="d-none">
                <label class="form-label">Pilih Role yang Diizinkan</label>
                <select class="select2 form-select @error('roles') is-invalid @enderror" multiple="multiple" name="roles[]" id="select2Dark">
                    @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ in_array($role->id, old('roles', [])) ? 'selected' : '' }}>
                        {{ $role->title }}
                    </option>
                    @endforeach
                </select>
                @error('roles')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
                <div class="mt-3">
                    <label class="form-label">Petunjuk jika tidak diizinkan</label>
                    <textarea name="description" class="form-control protection-description" rows="2"
                        placeholder="Anda tidak memiliki akses ke link ini.">{{ old('description', 'Anda tidak memiliki akses ke link ini.') }}</textarea>
                </div>
            </div>
        </div>
        {{-- Pengaturan Password --}}
        <div id="passwordSettings" class="d-none">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Password Akses <i class="text-danger">*</i></label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Masukkan password">
                    @error('password')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                    @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Konfirmasi Password <i class="text-danger">*</i></label>
                    <input type="password" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror"
                        placeholder="Ulangi password">
                    @error('password_confirmation')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                    @enderror
                </div>
                <div class="col-md-12 mb-3">
                    <label class="form-label">Petunjuk untuk Pengunjung</label>
                    <textarea name="description" class="form-control protection-description" rows="2"
                        placeholder="Masukkan password untuk melanjutkan.">{{ old('description', 'Masukkan password untuk melanjutkan.') }}</textarea>
                </div>
            </div>
        </div>
        {{-- Pengaturan PIN --}}
        <div id="pinSettings" class="d-none">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">
                        PIN Akses <i class="text-danger">*</i>
                    </label>
                    <input type="password" name="pin" class="form-control @error('pin') is-invalid @enderror" placeholder="Masukkan PIN"
                        inputmode="numeric" maxlength="6">
                    @error('pin')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">
                        Konfirmasi PIN <i class="text-danger">*</i>
                    </label>
                    <input type="password" name="pin_confirmation" class="form-control @error('pin_confirmation') is-invalid @enderror" placeholder="Ulangi PIN"
                        inputmode="numeric" maxlength="6">
                    @error('pin_confirmation')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                    @enderror
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">Petunjuk untuk Pengunjung</label>
                    <textarea name="description" class="form-control protection-description" rows="2"
                        placeholder="Masukkan PIN untuk melanjutkan.">{{ old('description', 'Masukkan 6 digit PIN untuk melanjutkan.') }}</textarea>
                </div>
            </div>
        </div>
        {{-- Pengaturan Login --}}
        <div id="loginSettings" class="d-none">
            <div class="mb-3">
                <label class="form-label">Petunjuk untuk Pengunjung</label>
                <textarea name="description" class="form-control protection-description" rows="2"
                    placeholder="Silakan login untuk melanjutkan.">{{ old('description', 'Silakan login untuk melanjutkan.') }}</textarea>
            </div>
        </div>
        {{-- Pengaturan Formulir Eksternal --}}
        <div id="formSettings" class="d-none">
            <div class="mb-3">
                <label class="form-label">
                    Link Formulir Eksternal <i class="text-danger">*</i>
                </label>
                <input type="url" name="form_url" class="form-control @error('form_url') is-invalid @enderror" value="{{ old('form_url') }}"
                    placeholder="https://forms.google.com/...">
                @error('form_url')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror

                <small class="text-muted">
                    Masukkan link Google Forms, Microsoft Forms, atau formulir eksternal lainnya.
                </small>
            </div>

            <div class="mb-3">
                <label class="form-label">Judul Halaman</label>
                <input type="text" name="title" class="form-control" value="{{ old('title', 'Formulir Akses') }}">
            </div>

            <div class="mb-3">
                <label class="form-label">Petunjuk untuk Pengunjung</label>
                <textarea name="description" class="form-control protection-description"
                    rows="2">{{ old('description', 'Silakan isi formulir terlebih dahulu untuk melanjutkan.') }}</textarea>
            </div>

            <div class="row">
            {{-- Countdown --}}
                <div class="mb-3 col-md-6">
                    <label class="form-label">Countdown (detik)</label>
                    <input type="number" name="countdown_seconds"
                        class="form-control"
                        value="{{ old('countdown_seconds', 10) }}"
                        min="0">

                    <small class="text-muted">
                        Waktu tunggu perkiraan lama mengisi formulir.
                    </small>
                </div>

                {{-- Allow Skip --}}
                <div class="mb-3 col-md-6">
                    <label class="form-label">Skip Countdown</label><br>
                    <div class="form-check form-switch">
                        <input type="hidden" name="allow_skip" value="0">

                        <input class="form-check-input" type="checkbox"
                            name="allow_skip" id="allow_skip"
                            value="1"
                            {{ old('allow_skip') ? 'checked' : '' }}>

                        <label class="form-check-label" for="allow_skip">
                            Izinkan pengunjung melewati countdown
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<div class="card">
    <div class="card-datatable table-responsive">
        @if(Auth::user()->hasRole('AD'))
            <div id="filter_user_container" class="d-inline-block me-2">
                <select id="select_user" class="selectpicker"
                    data-style="btn-outline-secondary"
                    data-width="200px"
                    data-live-search="true"
                    title="Semua User">
                    <option value="">Semua User</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
            <div id="filter_protection_container" class="d-inline-block me-2">
                <select id="protection_type_dt" class="selectpicker" data-style="btn-outline-secondary"
                        data-width="200px"
                        data-live-search="true"
                        title="Semua Proteksi">
                    <option value="">Semua Proteksi</option>
                    <option value="public">Publik</option>
                    <option value="login">Login</option>
                    <option value="password">Password</option>
                    <option value="pin">PIN</option>
                    <option value="role">Role</option>
                    <option value="form">Form</option>
                </select>
            </div>
        <table class="table table-hover table-sm" id="datatable" width="100%">
            <thead>
                <tr>
                    <th width="20px" data-priority="1">No</th>
                    <th data-priority="2">Shortlink</th>
                    <th>URL Panjang / Destinasi</th>
                    <th width="70px">QRCode</th>
                    <th>Pembuat</th>
                    <th width="50px" title="Jenis Proteksi">Proteksi</th>
                    <th width="20px" title="Total Klik">Klik</th>
                    <th width="85px" data-priority="3">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@section('script')
<script src="{{asset('assets/vendor/libs/datatables/jquery.dataTables.js')}}"></script>
<script src="{{asset('assets/vendor/libs/datatables/datatables-bootstrap5.js')}}"></script>
<script src="{{asset('assets/vendor/libs/datatables/datatables.responsive.js')}}"></script>
<script src="{{asset('assets/vendor/libs/datatables/responsive.bootstrap5.js')}}"></script>
<script src="{{asset('assets/vendor/libs/datatables/datatables.checkboxes.js')}}"></script>
<script src="{{asset('assets/vendor/libs/datatables/datatables-buttons.js')}}"></script>
<script src="{{asset('assets/vendor/libs/datatables/buttons.bootstrap5.js')}}"></script>
<script src="{{asset('assets/vendor/libs/bootstrap-select/bootstrap-select.js')}}"></script>
<script src="{{asset('assets/js/sweetalert.min.js')}}"></script>
<script src="{{asset('assets/vendor/libs/select2/select2.js')}}"></script>
<script>
    "use strict";
    setTimeout(function () {
        (function ($) {
            "use strict";
            $(".select2").select2({
                allowClear: true,
                minimumResultsForSearch: 7
            });
        })(jQuery);
    }, 350);
    setTimeout(function () {
        (function ($) {
            "use strict";
            $(".select2-modal").select2({
                dropdownParent: $('#newrecord'),
                allowClear: true,
                minimumResultsForSearch: 5
            });
        })(jQuery);
    }, 350);

</script>
<script type="text/javascript">
    $(document).ready(function () {
        $('.selectpicker').selectpicker();
    });
    $(document).ready(function () {
        var table = $('#datatable').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            ordering: false,
            language: {
                searchPlaceholder: 'Cari Shortlink..',
                url: "{{asset('assets/vendor/libs/datatables/id.json')}}"
            },
            ajax: {
                url: "{{ route('url.data') }}",
                data: function (d) {
                    d.user_id = $('#select_user').val() || '';
                    d.protection_type = $('#protection_type_dt').val() || '';
                },
            },
            columnDefs: [{
                "defaultContent": "-",
                "targets": "_all"
            }],
            initComplete: function () {
                $('#datatable_filter').prepend(
                    $('#filter_protection_container')
                );

                $('#datatable_filter').prepend(
                    $('#filter_user_container')
                );

                $('#select_user').on('changed.bs.select', function () {
                    table.ajax.reload();
                });

                $('#protection_type_dt').on('changed.bs.select', function () {
                    table.ajax.reload();
                });
            },
            columns: [{
                    render: function (data, type, row, meta) {
                        var no = (meta.row + meta.settings._iDisplayStart + 1);
                        return no;
                    },
                    className: "text-center"
                },
                {
                    render: function (data, type, row, meta) {
                        return '<button class="btn m-0 p-0" title="Salin" onclick=navigator.clipboard.writeText("s.jgu.ac.id/' +
                            row.shortlink + '")><i class="bx bx-copy"></i></button> ' +
                            `<span class="text-muted">s.jgu.ac.id/</span><b>` + row.shortlink +
                            `</b>`;
                    },
                },
                {
                    render: function (data, type, row, meta) {
                        return `<a class="text-primary" target="_blank" href="` + row.url +
                            `">` + row.url + `</a>`;
                    },
                },
                {
                    render: function (data, type, row, meta) {
                        var x = `{{ url('` + row.shortlink + `') }}`;
                        var l = 's.jgu.ac.id/' + row.shortlink;
                        if (l.length > 30) {
                            l = row.shortlink;
                            if (l.length > 30) {
                                l = "";
                            }
                        }
                        return `<a class="text-dark" target="_blank" href="{{ url('qrcode?data=` +
                            x + `&label=` + l +
                            `') }}" title="Lihat QR-Code"><i class="bx bx-qr-scan"></i></a>`;
                    },
                    className: "text-md-center"
                },

                {
                    render: function (data, type, row, meta) {
                        if (row.user != null) {
                            return "<span title='" + row.user.name + "'>" + row.user.name +
                                "</span>";
                        }
                    },
                },
                {
                    render: function (data, type, row, meta) {
                        var protection = row.protection_type;

                        var icons = {
                            'public': 'bx bx-globe text-success',
                            'login': 'bx bx-log-in text-primary',
                            'password': 'bx bx-lock text-info',
                            'pin': 'bx bx-key text-warning',
                            'role': 'bx bx-group text-danger',
                            'form': 'bx bx-file text-secondary'
                        };

                        var titles = {
                            'public': 'Publik',
                            'login': 'Login',
                            'password': 'Password',
                            'pin': 'PIN',
                            'role': 'Role',
                            'form': 'Formulir'
                        };

                        var icon = icons[protection] || 'bx bx-question-mark text-muted';
                        var title = titles[protection] || 'Tidak diketahui';

                        return '<i class="' + icon + ' fs-5" title="' + title + '"></i>';
                    },
                    className: "text-center"
                },
                {
                    render: function (data, type, row, meta) {
                        return `<span class="badge bg-label-primary me-2">` + row.views +
                            `</span>`;
                    },
                },
                {
                    render: function (data, type, row, meta) {
                        if (row.user_id == "{{Auth::user()->id}}" || "{{Auth::user()->id}}" ==
                            1) {
                            if ("{{Auth::user()->id}}" != row.user_id) {
                                return `<a class="text-success" title="Edit" href="{{ url('URL/edit/` +
                                    row.idd + `') }}"><i class="bx bxs-edit"></i></a>
                                    <a class="text-muted"><i class="bx bx-trash"></i></a>`;
                            } else {
                                return `<a class="text-success" title="Edit" href="{{ url('URL/edit/` +
                                    row.idd + `') }}"><i class="bx bxs-edit"></i></a>
                                    <a class="text-danger" title="Hapus" style="cursor:pointer" onclick="DeleteId(` +
                                    row.id +
                                    `)" ><i class="bx bx-trash"></i></a>`;
                            }
                        } else {
                            return `<a class="text-muted"><i class="bx bxs-edit"></i></a>
                                <a class="text-muted"><i class="bx bx-trash"></i></a>`;
                        }
                    },
                    className: "text-md-center"
                }

            ]
        });
    });

    function DeleteId(id) {
        swal({
                title: "Apa kamu yakin?",
                text: "Setelah dihapus, data tidak dapat dipulihkan!",
                icon: "warning",
                buttons: true,
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {
                    $.ajax({
                        url: "{{ route('url.delete') }}",
                        type: "DELETE",
                        data: {
                            "id": id,
                            "_token": $("meta[name='csrf-token']").attr("content"),
                        },
                        success: function (data) {
                            if (data['success']) {
                                swal(data['message'], {
                                    icon: "success",
                                });
                                $('#datatable').DataTable().ajax.reload();
                            } else {
                                swal(data['message'], {
                                    icon: "error",
                                });
                            }
                        }
                    })
                }
            })
    }


    $('#generateShortlink').on('click', function () {
        let button = $(this);
        button.prop('disabled', true);
        button.html('Membuat kombinasi acak...');
        $.ajax({
            url: "{{ route('generate.shortlink') }}",
            type: "GET",
            success: function (response) {
                if (response.success) {
                    $('#shortlink').val(response.shortlink);
                }
            },
            error: function () {
                alert('Gagal membuat shortlink. Silakan coba lagi.');
            },
            complete: function () {
                button.prop('disabled', false);
                button.html('<i class="bx bx-refresh"></i>');
            }
        });
    });

</script>
<script>
    $(document).ready(function () {
        const protectionType = $('select[name="protection_type"]');

        function updateProtectionSettings() {
            const selectedType = protectionType.val();

            $('#roleSettings').toggleClass('d-none', selectedType !== 'role');
            $('#passwordSettings').toggleClass('d-none', selectedType !== 'password');
            $('#pinSettings').toggleClass('d-none', selectedType !== 'pin');
            $('#loginSettings').toggleClass('d-none', selectedType !== 'login');
            $('#formSettings').toggleClass('d-none', selectedType !== 'form');

            // Nonaktifkan seluruh description terlebih dahulu
            $('.protection-description').prop('disabled', true);

            // Aktifkan hanya description sesuai jenis proteksi
            const settings = {
                role: '#roleSettings',
                password: '#passwordSettings',
                pin: '#pinSettings',
                login: '#loginSettings',
                form: '#formSettings'
            };

            if (settings[selectedType]) {
                $(settings[selectedType])
                    .find('.protection-description')
                    .prop('disabled', false);
            }
        }

        updateProtectionSettings();

        protectionType.on('changed.bs.select', updateProtectionSettings);
    });

</script>
@endsection
