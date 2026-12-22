
@extends('layouts.master')

@section('title', 'Live Absensi')

@section('breadcrumb-items')
<span class="text-muted fw-light">Absensi /</span>
@endsection


@section('css')
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}">
@endsection

@section('style')
<style>
    .attendance-card {
        border-radius: 10px;
        transition: all .2s ease;
    }

    .attendance-card .icon-box {
        width: 45px;
        height: 45px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        font-size: 22px;
    }

    .live-indicator {
        width: 9px;
        height: 9px;
        display: inline-block;
        background: #28c76f;
        border-radius: 50%;
        margin-right: 6px;
        animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: .3; }
        100% { opacity: 1; }
    }

    @media (max-width: 575.98px) {
        .live-actions {
            width: 100%;
            flex: 0 0 100%;
            margin-top: 10px;
        }

        .live-actions button {
            width: 100%;
        }
    }
</style>
@endsection

@section('content')

<div class="row">

    {{-- Total Karyawan --}}
    <div class="col-xl-3 col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Hari Ini</span>
                    <h3 class="mb-1 mt-2 text-primary">{{ $summary->total ?? 0 }}</h3>
                    <small class="text-muted">Karyawan</small>
                </div>
                <div class="icon-box bg-label-primary">
                    <i class="bx bx-calendar-check"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Check In --}}
    <div class="col-xl-3 col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Check In</span>
                    <h3 class="mb-1 mt-2 text-success">{{ $summary->check_in ?? 0 }}</h3>
                    <small class="text-muted">Masuk</small>
                </div>
                <div class="icon-box bg-label-success">
                    <i class="bx bx-log-in-circle"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Check Out --}}
    <div class="col-xl-3 col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Check Out</span>
                    <h3 class="mb-1 mt-2 text-danger">{{ $summary->check_out ?? 0 }}</h3>
                    <small class="text-muted">Pulang</small>
                </div>
                <div class="icon-box bg-label-danger">
                    <i class="bx bx-log-out-circle"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Unknown State --}}
    <div class="col-xl-3 col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Unknown State</span>
                    <h3 class="mb-1 mt-2 text-dark">{{ $summary->unknown_state ?? 0 }}</h3>
                    <small class="text-muted">State tidak dikenal</small>
                </div>
                <div class="icon-box bg-label-dark">
                    <i class="bx bx-question-mark"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Break Out --}}
    <div class="col-xl-3 col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Break Out</span>
                    <h3 class="mb-1 mt-2 text-warning">{{ $summary->break_out ?? 0 }}</h3>
                    <small class="text-muted">Mulai Istirahat</small>
                </div>
                <div class="icon-box bg-label-warning">
                    <i class="bx bx-coffee"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Break In --}}
    <div class="col-xl-3 col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Break In</span>
                    <h3 class="mb-1 mt-2 text-warning">{{ $summary->break_in ?? 0 }}</h3>
                    <small class="text-muted">Selesai Istirahat</small>
                </div>
                <div class="icon-box bg-label-warning">
                    <i class="bx bx-refresh"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- OT In --}}
    <div class="col-xl-3 col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">OT In</span>
                    <h3 class="mb-1 mt-2 text-info">{{ $summary->ot_in ?? 0 }}</h3>
                    <small class="text-muted">Mulai Lembur</small>
                </div>
                <div class="icon-box bg-label-info">
                    <i class="bx bx-time-five"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- OT Out --}}
    <div class="col-xl-3 col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">OT Out</span>
                    <h3 class="mb-1 mt-2 text-info">{{ $summary->ot_out ?? 0 }}</h3>
                    <small class="text-muted">Selesai Lembur</small>
                </div>
                <div class="icon-box bg-label-info">
                    <i class="bx bx-time"></i>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Tabel Live Absensi --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap pb-0">
        <div class="mb-2">
            <h5 class="mb-1">Live Absensi Hari Ini</h5>
            <small class="text-muted">
                <span class="live-indicator"></span>
                Monitoring absensi secara langsung
            </small>
        </div>

        <div class="live-actions d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
            <small class="text-muted">
                Terakhir diperbarui: <span id="lastUpdate">-</span>
            </small>

            <button type="button" class="btn btn-sm btn-outline-primary" id="refreshTable">
                <i class="bx bx-refresh me-1"></i> Refresh
            </button>

            <button type="button" class="btn btn-sm btn-outline-success" id="syncTimeMachine">
                <i class="bx bx-time-five me-1"></i> Sync Time
            </button>
        </div>
    </div>

    <div class="card-datatable table-responsive p-3 pt-0">
        <table id="datatable" class="table table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Waktu Absensi</th>
                    <th>Lokasi Mesin</th>
                    <th>Status</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<div class="modal fade" id="syncTimeModal" tabindex="-1" aria-labelledby="syncTimeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="syncTimeModalLabel">
                    <i class="bx bx-time-five me-1"></i> Sync Time Mesin
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <label for="syncMachine" class="form-label">Pilih Mesin Absensi</label>

                <select class="form-select" id="syncMachine">
                    <option value="">-- Pilih Mesin --</option>
                    <option value="1">Mesin 1 - Lantai 1</option>
                    <option value="2">Mesin 2 - Lantai 2</option>
                    <option value="3">Mesin 3 - Lantai 5</option>
                </select>

                <div id="syncTimeResult" class="mt-3"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Tutup
                </button>

                <button type="button" class="btn btn-success" id="btnSyncTime">
                    <i class="bx bx-time-five me-1"></i> Sync Sekarang
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{ asset('assets/vendor/libs/moment/moment.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/moment/id.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables/jquery.dataTables.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables/datatables-bootstrap5.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables/datatables.responsive.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables/responsive.bootstrap5.js') }}"></script>

<script>
    $(document).ready(function () {

        moment.locale('id');

        let table = $('#datatable').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [],
            ajax: {
                url: "{{ route('WHR.live.data') }}",
                type: "GET"
            },
            columns: [
                {
                    data: 'uid',
                    name: 'uid',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row, meta) {
                        return meta.settings._iDisplayStart + meta.row + 1;
                    }
                },
                {
                    data: 'name',
                    name: 'name',
                    searchable: false
                },
                {
                    data: 'username',
                    name: 'username',
                    searchable: false
                },
                {
                    data: 'timestamp',
                    name: 'timestamp',
                    searchable: false
                },
                {
                    data: 'machine',
                    name: 'machine',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'status',
                    name: 'status',
                    orderable: false,
                    searchable: false
                }
            ],
            language: {
                searchPlaceholder: 'Cari nama..',
                url: "{{ asset('assets/vendor/libs/datatables/id.json') }}"
            },
            drawCallback: function () {
                $('#lastUpdate').text(moment().format('HH:mm:ss'));
            }
        });

        // Refresh manual
        $('#refreshTable').on('click', function () {
            table.ajax.reload(null, false);
        });

        // ========================================
        // LIVE ATTENDANCE AUTO UPDATE
        // ========================================

        let lastUpdateToken = null;
        let checking = false;

        function checkNewAttendance() {

            if (checking) return;

            checking = true;

            $.ajax({
                url: "{{ route('WHR.live.check') }}",
                type: "GET",
                cache: false,

                success: function (response) {

                    // Inisialisasi token pertama kali
                    if (lastUpdateToken === null) {
                        lastUpdateToken = response.updated;
                        return;
                    }

                    // Jika ada transaksi baru
                    if (response.updated !== lastUpdateToken) {

                        lastUpdateToken = response.updated;

                        // Reload DataTables tanpa kembali ke halaman pertama
                        table.ajax.reload(null, false);
                    }
                },

                complete: function () {
                    checking = false;
                }
            });
        }

        // Cek trigger setiap 2 detik
        setInterval(checkNewAttendance, 2000);

        // Modal Sync Time Mesin
        const syncTimeModal = new bootstrap.Modal(
            document.getElementById('syncTimeModal')
        );

        // Buka modal
        $('#syncTimeMachine').on('click', function () {
            $('#syncMachine').val('');
            $('#syncTimeResult').html('');
            $('#btnSyncTime').prop('disabled', false).html(
                '<i class="bx bx-time-five me-1"></i> Sync Sekarang'
            );

            syncTimeModal.show();
        });

        // Jalankan sinkronisasi
        $('#btnSyncTime').on('click', function () {
            const machine = $('#syncMachine').val();
            const button = $(this);

            if (!machine) {
                $('#syncTimeResult').html(
                    '<div class="alert alert-warning mb-0">Silakan pilih mesin terlebih dahulu.</div>'
                );
                return;
            }

            button.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm me-1"></span> Sinkronisasi...'
            );

            $('#syncTimeResult').html(
                '<div class="text-muted">Menghubungkan ke mesin absensi...</div>'
            );

            $.ajax({
                url: "{{ route('WHR.live.sync-time') }}",
                type: "POST",
                data: {
                    machine: machine,
                    _token: "{{ csrf_token() }}"
                },
                success: function (response) {
                    $('#syncTimeResult').html(`
                        <div class="alert alert-success mb-0">
                            <strong>${response.message}</strong>
                            <hr>
                            ${response.machine_time_before ?? '-'} : Waktu Mesin Sebelum Sync<br>
                            ${response.server_time} : Waktu Server Saat Sync<br>
                            ${response.machine_time} : Waktu Mesin Setelah Sync
                        </div>
                    `);
                },
                error: function (xhr) {
                    let message = xhr.responseJSON?.message || 'Sinkronisasi waktu gagal.';

                    $('#syncTimeResult').html(`
                        <div class="alert alert-danger mb-0">
                            ${message}
                        </div>
                    `);
                },
                complete: function () {
                    button.prop('disabled', false).html(
                        '<i class="bx bx-time-five me-1"></i> Sync Sekarang'
                    );
                }
            });
        });

    });
</script>
@endsection
