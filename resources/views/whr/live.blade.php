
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
</style>
@endsection

@section('content')

<div class="row">

    {{-- Total Absensi Hari Ini --}}
    <div class="col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Hari ini</span>
                    <h3 class="mb-1 mt-2">{{ $summary->total ?? 0 }}</h3>
                    <small class="text-muted">Karyawan</small>
                </div>
                <div class="icon-box bg-label-primary">
                    <i class="bx bx-calendar-check"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Check-in --}}
    <div class="col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Masuk</span>
                    <h3 class="mb-1 mt-2 text-success">
                        {{ $summary->masuk ?? 0 }}
                    </h3>
                    <small class="text-muted">Check-in</small>
                </div>
                <div class="icon-box bg-label-success">
                    <i class="bx bx-log-in-circle"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Check-out --}}
    <div class="col-md-4 col-sm-6 mb-4">
        <div class="card attendance-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted">Pulang</span>
                    <h3 class="mb-1 mt-2 text-info">
                        {{ $summary->pulang ?? 0 }}
                    </h3>
                    <small class="text-muted">Check-out</small>
                </div>
                <div class="icon-box bg-label-info">
                    <i class="bx bx-log-out-circle"></i>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Tabel Live Absensi --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap pb-0">
        <div>
            <h5 class="mb-1">Live Absensi Hari Ini</h5>
            <small class="text-muted">
                <span class="live-indicator"></span>
                Monitoring absensi secara langsung
            </small>
        </div>

        <div class="d-flex align-items-center gap-2">
            <small class="text-muted">
                Terakhir diperbarui: <span id="lastUpdate">-</span>
            </small>

            <button type="button" class="btn btn-sm btn-outline-primary" id="refreshTable">
                <i class="bx bx-refresh me-1"></i> Refresh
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

        // Auto refresh setiap 5 detik
        setInterval(function () {
            table.ajax.reload(null, false);
        }, 5000);

    });
</script>
@endsection
