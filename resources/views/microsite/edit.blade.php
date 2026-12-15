@extends('layouts.master')
@section('title', $data->title)

@section('css')
<link rel="stylesheet" href="{{asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/datatables-checkboxes-jquery/datatables.checkboxes.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/sweetalert2.css')}}">
<link rel="stylesheet" href="{{asset('assets/vendor/libs/select2/select2.css')}}" />
<link rel="stylesheet" href="https://cdn.datatables.net/rowreorder/1.2.8/css/rowReorder.dataTables.min.css">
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
        max-width: 50px;
    }

    table.dataTable td {
        white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;
        word-wrap: break-word;
    }

    table.dataTable.dtr-column>tbody>tr>td.dtr-control,
    table.dataTable.dtr-column>tbody>tr>th.dtr-control {
        width: 25px !important;
        min-width: 25px !important;
        max-width: 25px !important;
        padding: 4px !important;
        text-align: center;
    }

</style>
@endsection

@section('breadcrumb-items')
<span class="text-muted fw-light">Situs Mikro / Edit /</span>
@endsection


@section('content')
@if(session('msg'))
<div class="alert alert-primary alert-dismissible" role="alert">
    {{session('msg')}}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif
<div class="row">
    <div class="col-md-7">
        <div class="row">
            <div class="nav-align-top mb-4">
                <ul class="nav nav-tabs">
                    <li class="nav-item">
                        <button type="button" class="nav-link {{(old('bio') == null? 'active' : '')}}" role="tab"
                            data-bs-toggle="tab" data-bs-target="#navs-1" aria-controls="navs-1"
                            aria-selected="true">Daftar Tautan</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link {{(old('bio') != null? 'active' : '')}}" role="tab"
                            data-bs-toggle="tab" data-bs-target="#navs-2" aria-controls="navs-2" aria-selected="false"
                            tabindex="-1">Kustomisasi Situs</button>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade {{(old('bio') == null? 'active show' : '')}}" id="navs-1" role="tabpanel">
                        <form action="" method="POST" enctype="multipart/form-data">
                            @csrf

                            <div class="row">
                                <div class="text-right mb-2">
                                    <a class="btn m-0 p-0" title="Salin URL Anda"
                                        onclick="navigator.clipboard.writeText('{{ 's.jgu.ac.id/m/'.$data->shortlink }}')">
                                        <i class="bx bx-copy"></i>
                                    </a>
                                    <span class="text-muted">s.jgu.ac.id/</span><b>m/{{ $data->shortlink }}</b>
                                    <a class="btn m-0 p-0 ms-3" title="Cetak" target="_blank"
                                        href="{{ url('MICROSITE/print/') }}/{{ Crypt::encrypt($data->id) }}">
                                        <i class="bx bx-printer"></i>
                                    </a>
                                    <span class="text-muted">Cetak</span>
                                </div>

                                <input type="hidden" name="type_form" value="add">
                                <input type="hidden" name="microsite_id" value="{{ $data->id }}">

                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <input type="text"
                                            class="form-control @error('judul_tautan') is-invalid @enderror"
                                            name="judul_tautan" placeholder="Judul Tautan"
                                            value="{{ old('judul_tautan') }}">
                                        @error('judul_tautan')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="input-group mb-3">
                                        <select name="protection_type" id="protection_type"
                                            class="form-select @error('protection_type') is-invalid @enderror">
                                            <option value="public"
                                                {{ old('protection_type', 'public') == 'public' ? 'selected' : '' }}>
                                                Publik
                                            </option>
                                            <option value="login"
                                                {{ old('protection_type') == 'login' ? 'selected' : '' }}>
                                                Login
                                            </option>
                                            <option value="form"
                                                {{ old('protection_type') == 'form' ? 'selected' : '' }}>
                                                Formulir
                                            </option>
                                        </select>
                                    </div>
                                    @error('protection_type')
                                    <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group mb-3">
                                        <input type="url" class="form-control @error('tautan') is-invalid @enderror"
                                            name="tautan" placeholder="Tautan (https://...)"
                                            value="{{ old('tautan') }}">
                                        @error('tautan')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror

                                        <button class="btn btn-outline-primary" type="submit">
                                            Tambahkan!
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Pengaturan Login --}}
                            <div class="row">
                                <div class="col-md-12 d-none" id="loginSettings">
                                    <div class="mb-3">
                                        <label class="form-label">Petunjuk untuk Pengunjung</label>
                                        <textarea name="description" id="login_description"
                                            class="form-control protection-field" rows="2"
                                            placeholder="Silakan login untuk melanjutkan.">{{ old('protection_type') == 'login' ? old('description', 'Silakan login untuk melanjutkan.') : 'Silakan login untuk melanjutkan.' }}</textarea>
                                    </div>
                                </div>
                            </div>

                            {{-- Pengaturan Formulir --}}
                            <div class="row">
                                <div class="col-md-12 d-none" id="formSettings">

                                    <div class="mb-3">
                                        <label class="form-label">
                                            Link Formulir Eksternal <i class="text-danger">*</i>
                                        </label>
                                        <input type="url" name="form_url"
                                            class="form-control protection-field @error('form_url') is-invalid @enderror"
                                            value="{{ old('form_url') }}" placeholder="https://forms.google.com/...">
                                        @error('form_url')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                        <small class="text-muted">
                                            Masukkan link Google Forms, Microsoft Forms, atau formulir eksternal
                                            lainnya.
                                        </small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Judul Halaman</label>
                                        <input type="text" name="title" class="form-control protection-field"
                                            value="{{ old('title', 'Formulir Akses') }}">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Petunjuk untuk Pengunjung</label>
                                        <textarea name="description" class="form-control protection-field"
                                            rows="2">{{ old('protection_type') == 'form' ? old('description', 'Silakan isi formulir terlebih dahulu untuk melanjutkan.') : 'Silakan isi formulir terlebih dahulu untuk melanjutkan.' }}</textarea>
                                    </div>

                                    <div class="row">
                                        <div class="mb-3 col-md-6">
                                            <label class="form-label">Countdown (detik)</label>
                                            <input type="number" name="countdown_seconds"
                                                class="form-control protection-field"
                                                value="{{ old('countdown_seconds', 10) }}" min="0">
                                            <small class="text-muted">
                                                Waktu tunggu sebelum pengunjung dapat melanjutkan.
                                            </small>
                                        </div>

                                        <div class="mb-3 col-md-6">
                                            <label class="form-label">Skip Countdown</label>
                                            <div class="form-check form-switch">
                                                <input type="hidden" name="allow_skip" value="0"
                                                    class="protection-field">

                                                <input class="form-check-input protection-field" type="checkbox"
                                                    name="allow_skip" id="microsite_allow_skip" value="1"
                                                    {{ old('allow_skip') ? 'checked' : '' }}>

                                                <label class="form-check-label" for="microsite_allow_skip">
                                                    Izinkan pengunjung melewati countdown
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="card-datatable table-responsive">
                                    <table class="table table-hover table-sm" id="datatable" width="100%">
                                        <thead>
                                            <tr>
                                                <th width="25px"></th>
                                                <th width="40" data-priority="1">Urutan</th>
                                                <th width="20px">No</th>
                                                <th data-priority="2">Judul</th>
                                                <th>Tautan</th>
                                                <th width="20px" data-priority="5">Prot.</th>
                                                <th width="20px" data-priority="4">Klik</th>
                                                <th width="85px" data-priority="3">Aksi</th>
                                            </tr>
                                        </thead>
                                    </table>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade {{(old('bio') != null? 'active show' : '')}}" id="navs-2" role="tabpanel">
                        <form action="" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="mb-3 col-md-12">
                                    <label class="form-label">Judul <i class="text-danger">*</i></label>
                                    <div class="input-group">
                                        <input type="text" name="judul"
                                            class="form-control @error('judul') is-invalid @enderror"
                                            value="{{ (old('judul') != null ? old('judul') : $data->title) }}">
                                        @error('judul')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="mb-3 col-md-12">
                                    <label class="form-label">Shortlink <i class="text-danger">*</i></label>
                                    <div class="input-group">
                                        <span class="input-group-text @error('shortlink') btn-danger @enderror">
                                            s.jgu.ac.id/m/
                                        </span>
                                        <input type="text" name="shortlink"
                                            class="form-control @error('shortlink') is-invalid @enderror"
                                            value="{{ (old('shortlink') != null ? old('shortlink') : $data->shortlink) }}"
                                            placeholder="something">
                                        @error('shortlink')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="mb-3 col-md-12">
                                    <label class="form-label">Avatar/Logo</label>
                                    <div class="input-group">
                                        <input class="form-control @error('avatar') is-invalid @enderror" name="avatar"
                                            type="file" accept=".jpg, .jpeg, .png" title="JPG/PNG">
                                        @error('avatar')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="mb-3 col-md-12">
                                    <label for="link" class="form-label">Bio <i class="text-danger">*</i>
                                        <small><i>support tag html</i></small></label>
                                    <textarea name="bio"
                                        class="form-control @error('bio') is-invalid @enderror">{{ (old('bio') != null ? old('bio') : $data->bio) }}</textarea>
                                    @error('bio')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                    @enderror
                                </div>
                                <div class="mt-2">
                                    <input type="hidden" name="type_form" value="edit">
                                    <button type="submit" name="ubah" class="btn btn-primary me-2">Simpan</button>
                                    <a class="btn btn-outline-secondary"
                                        href="{{ route('MICROSITE.index') }}">Kembali</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <iframe src="{{ route('MICROSITE.view', ['id' => $data->shortlink]) }}" id="iframe_view" width="100%"
            style="height: 75vh;">
        </iframe>
    </div>
</div>
<div class="modal fade" id="editProtectionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bx bx-shield-quarter me-1"></i>
                    Edit Proteksi Tautan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="formEditProtection">
                @csrf

                <div class="modal-body">

                    <input type="hidden" name="id" id="protection_id">
                    <input type="hidden" name="microsite_id" value="{{ $data->id }}">

                    <div class="mb-3">
                        <label class="form-label">Jenis Proteksi</label>
                        <select name="protection_type" id="edit_protection_type" class="form-select" required>
                            <option value="public">Public</option>
                            <option value="login">Login</option>
                            <option value="form">Formulir</option>
                        </select>
                    </div>

                    {{-- Pengaturan Login --}}
                    <div id="editLoginSettings" class="d-none">
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="description" id="edit_login_description"
                                class="form-control protection-field"
                                rows="3"></textarea>
                        </div>
                    </div>

                    {{-- Pengaturan Form --}}
                    <div id="editFormSettings" class="d-none">

                        <div class="mb-3">
                            <label class="form-label">URL Formulir</label>
                            <input type="url" name="form_url" id="form_url" class="form-control protection-field"
                                placeholder="https://forms.google.com/...">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Judul</label>
                            <input type="text" name="title" id="form_title" class="form-control protection-field"
                                maxlength="191" placeholder="Contoh: Konfirmasi Pengisian Formulir">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="description" id="form_description" class="form-control protection-field"
                                rows="3" placeholder="Masukkan deskripsi"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Countdown (Detik)</label>
                            <input type="number" name="countdown_seconds" id="countdown_seconds"
                                class="form-control protection-field" min="0" value="5">
                        </div>

                        <div class="mb-3">
                            <input type="hidden" name="allow_skip" value="0" class="protection-field">

                            <div class="form-check">
                                <input type="checkbox" name="allow_skip" value="1" id="allow_skip"
                                    class="form-check-input protection-field">
                                <label class="form-check-label" for="allow_skip">
                                    Izinkan pengguna melewati formulir
                                </label>
                            </div>
                        </div>

                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnSaveProtection">
                        <i class="bx bx-save me-1"></i> Simpan
                    </button>
                </div>

            </form>
        </div>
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
<script src="{{asset('assets/js/sweetalert.min.js')}}"></script>
<script src="{{asset('assets/vendor/libs/select2/select2.js')}}"></script>
<script src="https://cdn.datatables.net/rowreorder/1.2.8/js/dataTables.rowReorder.min.js"></script>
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

    $(document).ready(function () {

        const protectionType = $('#protection_type');

        function updateProtectionSettings() {

            const selectedType = protectionType.val();

            $('#loginSettings').toggleClass('d-none', selectedType !== 'login');
            $('#formSettings').toggleClass('d-none', selectedType !== 'form');

            $('#loginSettings, #formSettings')
                .find('.protection-field')
                .prop('disabled', true);

            if (selectedType === 'login') {
                $('#loginSettings')
                    .find('.protection-field')
                    .prop('disabled', false);
            }

            if (selectedType === 'form') {
                $('#formSettings')
                    .find('.protection-field')
                    .prop('disabled', false);
            }
        }

        updateProtectionSettings();

        protectionType.on('change', updateProtectionSettings);
    });

</script>
<script type="text/javascript">
    $(document).ready(function () {
        var table = $('#datatable').DataTable({
            responsive: {
                details: {
                    type: 'column',
                    target: 0
                }
            },
            processing: true,
            serverSide: true,
            ordering: false,

            language: {
                searchPlaceholder: 'Cari Judul..',
                url: "{{ asset('assets/vendor/libs/datatables/id.json') }}"
            },

            ajax: {
                url: "{{ route('MICROSITE.links',['id' => $data->id]) }}",
                data: function (d) {
                    d.search = $('input[type="search"]').val();
                },
                error: function (xhr, error, thrown) {
                    console.log('Status:', xhr.status);
                    console.log('Error:', error);
                    console.log('Response:', xhr.responseText);
                }
            },
            columnDefs: [{
                    targets: 0,
                    className: 'dtr-control',
                    orderable: false,
                    searchable: false,
                    defaultContent: ''
                },
                {
                    targets: 1,
                    className: 'text-center reorder-handle',
                    orderable: false
                },
                {
                    targets: '_all',
                    defaultContent: '-'
                }
            ],

            // Drag & Drop
            rowReorder: {
                dataSrc: 'position',
                selector: 'td.reorder-handle'
            },

            columns: [{
                    data: null,
                    defaultContent: '',
                    className: 'dtr-control',
                    orderable: false,
                    searchable: false,
                    width: '25px'
                },
                {
                    data: null,
                    defaultContent: '<i class="bx bx-menu" style="font-size: 22px; cursor: move;"></i>',
                    className: 'text-md-center reorder-handle',
                    orderable: false
                },
                {
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    },
                    className: 'text-md-center'
                },
                {
                    render: function (data, type, row, meta) {
                        return row.title;
                    }
                },
                {
                    render: function (data, type, row, meta) {
                        return `<a class="text-primary" target="_blank" href="${row.link}">${row.link}</a>`;
                    }
                },
                {
                    render: function (data, type, row, meta) {
                        let protectionType = row.protection ?
                            row.protection.protection_type :
                            'public';

                        let icon = '';
                        let title = '';

                        switch (protectionType) {
                            case 'login':
                                icon = 'bx-lock-alt text-warning';
                                title = 'Login';
                                break;
                            case 'form':
                                icon = 'bx-file text-info';
                                title = 'Formulir';
                                break;
                            default:
                                icon = 'bx-globe text-success';
                                title = 'Public';
                        }

                        return `
            <a href="javascript:void(0)"
                onclick="EditProtectionId(${row.id})"
                title="Edit Proteksi: ${title}">
                <i class="bx ${icon}" style="font-size: 20px;"></i>
            </a>`;
                    },
                    className: 'text-center'
                },
                {
                    render: function (data, type, row, meta) {
                        return `<span class="badge bg-label-primary me-2">${row.views}</span>`;
                    }
                },
                {
                    render: function (data, type, row, meta) {
                        return `<a class="text-primary" title="edit title" style="cursor:pointer" onclick="EditTitleId(${row.id})"><i class="bx bxs-pencil"></i></a>
                        <a class="text-success" title="edit link" style="cursor:pointer" onclick="EditId(${row.id})"><i class="bx bxs-edit-alt"></i></a>
                        <a class="text-danger" title="Hapus" style="cursor:pointer" onclick="DeleteId(${row.id})"><i class="bx bx-trash"></i></a>`;
                    },
                    className: "text-md-center"
                }
            ],
        });
        window.micrositeLinksTable = table;
        // Simpan perubahan urutan
        table.on('row-reorder', function (e, diff, edit) {

            if (!diff.length) return;

            var order = [];

            diff.forEach(function (item) {
                var row = table.row(item.node).data();
                console.log({
                    id: row.id,
                    oldData: item.oldData,
                    newData: item.newData
                });
                order.push({
                    id: row.id,
                    position: parseInt(item.newData, 10) + 1
                });
            });

            console.log('Data dikirim:', order);

            console.log('Data order:', order);

            $.ajax({
                url: "{{ route('MICROSITE.updateOrder', ['id' => $data->id]) }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    order: order
                },
                success: function (response) {
                    console.log('Berhasil:', response);

                    table.ajax.reload(null, false);
                    document.getElementById('iframe_view').contentWindow.location.reload();
                },
                error: function (xhr) {
                    console.log('Status:', xhr.status);
                    console.log('Detail validasi:', xhr.responseJSON.errors);
                    console.table(xhr.responseJSON.errors);
                    console.log('Response lengkap:', xhr.responseJSON);
                }
            });
        });
    });


    function DeleteId(id) {
        swal({
                title: "Apa kamu yakin?",
                icon: "warning",
                buttons: true,
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {
                    $.ajax({
                        url: "{{ route('MICROSITE.delete_link') }}",
                        type: "DELETE",
                        data: {
                            "id": id,
                            "microsite_id": "{{$data->id}}",
                            "_token": $("meta[name='csrf-token']").attr("content"),
                        },
                        success: function (data) {
                            if (data['success']) {
                                swal(data['message'], {
                                    icon: "success",
                                });
                                location.reload();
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

    function EditId(id) {
        swal({
                text: 'Silahkan masukkan tautan pengganti (http://...)',
                content: "input",
                button: {
                    text: "Simpan",
                },
            })
            .then(name => {
                if (!name) {
                    swal('Tidak boleh Kosong!', {
                        icon: "error",
                    });
                } else {
                    $.ajax({
                        url: "{{ route('MICROSITE.edit_link') }}",
                        type: "POST",
                        data: {
                            "id": id,
                            "microsite_id": "{{$data->id}}",
                            "link": name,
                            "_token": $("meta[name='csrf-token']").attr("content"),
                        },
                        success: function (data) {
                            if (data['success']) {
                                swal(data['message'], {
                                    icon: "success",
                                });
                                location.reload();
                            } else {
                                swal(data['message'], {
                                    icon: "error",
                                });
                            }
                        }
                    })
                };
            })
    }

    function EditTitleId(id) {
        swal({
                text: 'Silahkan masukkan judul pengganti',
                content: "input",
                button: {
                    text: "Simpan",
                },
            })
            .then(name => {
                if (!name) {
                    swal('Tidak boleh Kosong!', {
                        icon: "error",
                    });
                } else {
                    $.ajax({
                        url: "{{ route('MICROSITE.edit_title') }}",
                        type: "POST",
                        data: {
                            "id": id,
                            "microsite_id": "{{$data->id}}",
                            "title": name,
                            "_token": $("meta[name='csrf-token']").attr("content"),
                        },
                        success: function (data) {
                            if (data['success']) {
                                swal(data['message'], {
                                    icon: "success",
                                });
                                location.reload();
                            } else {
                                swal(data['message'], {
                                    icon: "error",
                                });
                            }
                        }
                    })
                };
            })
    }

    function EditProtectionId(id) {

        let row = window.micrositeLinksTable.rows().data().toArray()
            .find(item => item.id == id);

        if (!row) {
            swal('Gagal', 'Data tautan tidak ditemukan!', 'error');
            return;
        }

        let protection = row.protection || {};

        $('#protection_id').val(row.id);

        $('#edit_protection_type').val(
            protection.protection_type || 'public'
        );

        $('#edit_login_description').val(
            protection.protection_type === 'login'
                ? (protection.description || '')
                : ''
        );

        $('#form_url').val(protection.form_url || '');
        $('#form_title').val(protection.title || '');

        $('#form_description').val(
            protection.protection_type === 'form'
                ? (protection.description || '')
                : ''
        );

        $('#countdown_seconds').val(
            protection.countdown_seconds ?? 5
        );

        $('#allow_skip').prop('checked', !!protection.allow_skip);

        updateEditProtectionSettings();

        $('#editProtectionModal').modal('show');
    }

    function updateEditProtectionSettings() {

        let type = $('#edit_protection_type').val();

        $('#editLoginSettings').toggleClass('d-none', type !== 'login');
        $('#editFormSettings').toggleClass('d-none', type !== 'form');

        // Nonaktifkan seluruh field konfigurasi terlebih dahulu
        $('#editProtectionModal .protection-field').prop('disabled', true);

        if (type === 'login') {
            $('#editLoginSettings .protection-field').prop('disabled', false);
        }

        if (type === 'form') {
            $('#editFormSettings .protection-field').prop('disabled', false);
        }
    }

    $('#edit_protection_type').on('change', function () {
        updateEditProtectionSettings();
    });

    $('#formEditProtection').on('submit', function (e) {
        e.preventDefault();

        let btn = $('#btnSaveProtection');

        btn.prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: "{{ route('MICROSITE.edit_protection') }}",
            type: "POST",
            data: $(this).serialize(),

            success: function (response) {
                console.log('Success:', response);

                if (response.success) {
                    $('#editProtectionModal').modal('hide');

                    window.micrositeLinksTable.ajax.reload(null, false);

                    swal('Berhasil!', response.message, 'success');
                } else {
                    swal('Gagal', response.message, 'error');
                }
            },

            error: function (xhr) {
                console.log('Error:', xhr.responseText);

                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    let messages = Object.values(errors).flat().join('\n');

                    swal('Periksa Kembali!', messages, 'warning');
                } else {
                    swal('Gagal', 'Terjadi kesalahan saat menyimpan proteksi tautan.', 'error');
                }
            },

            complete: function () {
                console.log('AJAX selesai.');

                btn.prop('disabled', false)
                    .html('<i class="bx bx-save me-1"></i> Simpan');
            }
        });
    });

</script>
@endsection
