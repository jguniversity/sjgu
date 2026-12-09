@extends('layouts.master')
@section('title', 'Dashboard')

@section('style')
<style>
    .dashboard-stat-card {
        border: 0;
        border-radius: 12px;
        transition: all .2s ease;
        height: 100%;
    }

    .dashboard-stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 5px 18px rgba(0, 0, 0, .08);
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 25px;
    }

    .stat-number {
        font-size: 26px;
        font-weight: 600;
        margin-bottom: 4px;
        color: #384551;
    }

    .stat-label {
        font-size: 13px;
        color: #697a8d;
        line-height: 1.5;
    }

    .chart-card {
        border: 0;
        border-radius: 12px;
    }

    .chart-container {
        position: relative;
        height: 350px;
    }

    @media (max-width: 576px) {
        .stat-number {
            font-size: 22px;
        }

        .chart-container {
            height: 280px;
        }
    }

</style>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">

<style>
    #holidayCalendar {
        font-size: 13px;
    }

    #holidayCalendar .fc-toolbar-title {
        font-size: 18px;
        font-weight: 600;
    }

    #holidayCalendar .fc-daygrid-day-number {
        color: #566a7f;
        text-decoration: none;
    }

    #holidayCalendar .fc-event {
        border: none;
        padding: 2px 4px;
        font-size: 11px;
        cursor: pointer;
    }

    /* Warna Hari Libur */
    #holidayCalendar .holiday-event {
        background-color: #ffebe9 !important;
        border: 1px solid #dc3545 !important;
        color: #b42318 !important;
    }

    /* Warna Cuti Bersama */
    #holidayCalendar .leave-event {
        background-color: #fff3d6 !important;
        border: 1px solid #f0ad4e !important;
        color: #946200 !important;
    }

    /* Pastikan teks event tidak berwarna putih */
    #holidayCalendar .fc-event,
    #holidayCalendar .fc-event .fc-event-title,
    #holidayCalendar .fc-event .fc-event-time,
    #holidayCalendar .fc-daygrid-event {
        color: #333333 !important;
    }

    /* Warna teks judul event berdasarkan kategori */
    #holidayCalendar .holiday-event .fc-event-title {
        color: #b42318 !important;
    }

    #holidayCalendar .leave-event .fc-event-title {
        color: #946200 !important;
    }

    /* Warna tanggal kalender */
    #holidayCalendar .fc-daygrid-day-number {
        color: #566a7f !important;
        text-decoration: none;
    }

    /* Highlight tanggal hari ini */
    #holidayCalendar .fc-day-today {
        background-color: #e8f2ff !important;
    }

    #holidayCalendar .fc-day-today .fc-daygrid-day-number {
        background-color: #696cff;
        color: #ffffff !important;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 4px;
        font-weight: 600;
    }

    /* Highlight tanggal yang memiliki event */
    #holidayCalendar .fc-daygrid-day:has(.holiday-event) {
        background-color: #fff5f5;
    }

    #holidayCalendar .fc-daygrid-day:has(.leave-event) {
        background-color: #fffbeb;
    }

</style>
@endsection

@section('content')

{{-- Statistik --}}
<div class="row g-3 mb-4">

    {{-- 1. Total Shortlink --}}
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold d-block mb-1">Penyingkat URL</span>
                        <h3 class="card-title mb-1">
                            {{ number_format($totalShortlink, 0, ',', '.') }}
                        </h3>
                    </div>

                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-primary">
                            <i class="bx bx-link-alt fs-3"></i>
                        </span>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">
                        Total Kunjungan
                    </span>

                    <span class="fw-semibold text-success">
                        {{ number_format($totalShortlinkViews, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Total Microsite --}}
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold d-block mb-1">Situs Mikro</span>
                        <h3 class="card-title mb-1">
                            {{ number_format($totalMicrosite, 0, ',', '.') }}
                        </h3>
                    </div>

                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-info">
                            <i class="bx bx-globe fs-3"></i>
                        </span>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">
                        Total Kunjungan
                    </span>

                    <span class="fw-semibold text-success">
                        {{ number_format($totalMicrositeViews, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    {{-- 4. URL Terproteksi --}}
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold d-block mb-1">URL Terproteksi</span>
                        <h3 class="card-title mb-1">
                            {{ number_format($totalProtectedUrl, 0, ',', '.') }}
                        </h3>
                    </div>

                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-warning">
                            <i class="bx bx-shield-quarter fs-3"></i>
                        </span>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">
                        Total Akses
                    </span>
                    <span class="fw-semibold  ms-1">
                        <span
                            class="text-success">{{ number_format($totalProtectionAccessAllowed, 0, ',', '.') }}</span>/<span
                            class="text-danger">{{ number_format($totalProtectionAccessDenied, 0, ',', '.') }}</span>
                    </span>
                </div>


            </div>
        </div>
    </div>

    {{-- 3. Repositori Digital --}}
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold d-block mb-1">Repositori Digital</span>
                        <h3 class="card-title mb-1">
                            {{ number_format($totalRepository, 0, ',', '.') }}
                        </h3>
                    </div>

                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-success">
                            <i class="bx bx-folder-open fs-3"></i>
                        </span>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">
                        Dipublikasikan
                    </span>

                    <span class="fw-semibold text-success">
                        {{ number_format($totalRepositoryPublished, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    {{-- 5. Total Absensi Acara/Rapat --}}
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold d-block mb-1">Acara & Rapat</span>
                        <h3 class="card-title mb-1">
                            {{ number_format($totalAttendance, 0, ',', '.') }}
                        </h3>
                    </div>

                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-info">
                            <i class="bx bx-calendar-check fs-3"></i>
                        </span>
                    </div>
                </div>

                <hr class="my-3">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">
                        Total Absensi
                    </span>
                    <span class="fw-semibold  ms-1">
                        <span class="text-success"
                            title="Total Absensi Acara">{{ number_format($totalAttendanceEventCheckin, 0, ',', '.') }}</span>/<span
                            class="text-success"
                            title=" Total Absensi Rapat">{{ number_format($totalAttendanceMeetingCheckin, 0, ',', '.') }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
    {{-- 6. Notulen Rapat --}}
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold d-block mb-1">Notulen Rapat</span>
                        <h3 class="card-title mb-1">
                            {{ number_format($totalMeetingWithMinutes, 0, ',', '.') }}
                        </h3>
                    </div>

                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-primary">
                            <i class="bx bx-notepad fs-3"></i>
                        </span>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">
                        Total Item Notulen
                    </span>
                    <span class="fw-semibold text-primary ms-1">
                        {{ number_format($totalMeetingMinutes, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- 7. Total Kunjungan --}}
    <div class="col-xl-3 col-md-6 col-6">
        <div class="card dashboard-stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="stat-icon" style="background:#ffe8f1;color:#db2777;">
                        <i class="bx bx-bar-chart-alt-2"></i>
                    </div>
                </div>
                <div class="stat-number">25.680</div>
                <div class="stat-label">Kunjungan Shortlink & Microsite</div>
            </div>
        </div>
    </div>

    {{-- 8. Total QR Code --}}
    <div class="col-xl-3 col-md-6 col-6">
        <div class="card dashboard-stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="stat-icon" style="background:#e0f7f4;color:#0d9488;">
                        <i class="bx bx-qr"></i>
                    </div>
                </div>
                <div class="stat-number">185</div>
                <div class="stat-label">Total QR Code</div>
            </div>
        </div>
    </div>

</div>

{{-- Grafik Kunjungan --}}
<div class="row">
    <div class="col-12">
        <div class="card chart-card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h5 class="card-title mb-1">Statistik Kunjungan</h5>
                    <small class="text-muted">
                        Perbandingan kunjungan Shortlink dan Microsite
                    </small>
                </div>

                <div class="mt-2 mt-md-0">
                    <select id="chartPeriod" class="form-select form-select-sm">
                        <option value="7">7 Hari Terakhir</option>
                        <option value="30" selected>30 Hari Terakhir</option>
                        <option value="12">12 Bulan Terakhir</option>
                    </select>
                </div>
            </div>

            <div class="card-body">
                <div class="chart-container">
                    <canvas id="visitorChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
{{-- Kalender Hari Libur --}}
<div class="row mt-4">
    <div class="col-12">
        <div class="card chart-card">
            <div class="card-header">
                <h5 class="card-title mb-1">
                    <i class="bx bx-calendar me-1"></i>
                    Kalender Hari Libur
                </h5>
                <small class="text-muted">
                    Informasi hari libur nasional dan cuti bersama
                </small>
            </div>

            <div class="card-body">

                {{-- Ringkasan Hari Libur --}}
                <div class="row g-3 mb-4">

                    <div class="col-md-6">
                        <div class="d-flex align-items-center p-3 rounded" style="background:#ffebe9;">
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded" style="background:#dc3545;color:white;">
                                    <i class="bx bx-calendar-x"></i>
                                </span>
                            </div>
                            <div>
                                <small style="color:#b42318;">Total Hari Libur</small>
                                <h4 class="mb-0" style="color:#b42318;">
                                    {{ $totalHoliday }}
                                </h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex align-items-center p-3 rounded" style="background:#fff3d6;">
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded" style="background:#f0ad4e;color:white;">
                                    <i class="bx bx-calendar-check"></i>
                                </span>
                            </div>
                            <div>
                                <small style="color:#946200;">Total Cuti Bersama</small>
                                <h4 class="mb-0" style="color:#946200;">
                                    {{ $totalLeave }}
                                </h4>
                            </div>
                        </div>
                    </div>

                </div>

                <div id="holidayCalendar"></div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const ctx = document.getElementById('visitorChart');

        const chartData = {
            7: {
                labels: ['1 Des', '2 Des', '3 Des', '4 Des', '5 Des', '6 Des', '7 Des'],
                shortlink: [120, 180, 145, 240, 210, 320, 280],
                microsite: [80, 100, 130, 150, 120, 180, 200]
            },
            30: {
                labels: Array.from({
                    length: 30
                }, (_, i) => (i + 1) + ' Des'),
                shortlink: Array.from({
                    length: 30
                }, (_, i) => 100 + ((i * 37 + 50) % 350)),
                microsite: Array.from({
                    length: 30
                }, (_, i) => 50 + ((i * 23 + 30) % 180))
            },
            12: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
                ],
                shortlink: [1200, 1500, 1350, 1800, 2100, 1900,
                    2400, 2600, 2300, 2800, 3100, 3500
                ],
                microsite: [500, 650, 700, 800, 750, 900,
                    1000, 1100, 950, 1200, 1350, 1500
                ]
            }
        };

        const visitorChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData[30].labels,
                datasets: [{
                        label: 'Shortlink',
                        data: chartData[30].shortlink,
                        borderColor: '#696cff',
                        backgroundColor: 'rgba(105,108,255,0.10)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 2
                    },
                    {
                        label: 'Microsite',
                        data: chartData[30].microsite,
                        borderColor: '#03c3ec',
                        backgroundColor: 'rgba(3,195,236,0.10)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });

        document.getElementById('chartPeriod').addEventListener('change', function () {
            const selected = this.value;
            const data = chartData[selected];

            visitorChart.data.labels = data.labels;
            visitorChart.data.datasets[0].data = data.shortlink;
            visitorChart.data.datasets[1].data = data.microsite;

            visitorChart.update();
        });

    });

</script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {

        const calendarEl = document.getElementById('holidayCalendar');

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'id',
            height: 'auto',
            firstDay: 1,

            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,listMonth'
            },

            buttonText: {
                today: 'Hari Ini',
                month: 'Bulan',
                list: 'Daftar'
            },

            events: @json($holidayEvents),

            eventClick: function (info) {
                const event = info.event;
                const isLeave = event.classNames.includes('leave-event');

                const date = event.start.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });

                Swal.fire({
                    title: event.title,
                    html: `
                    <div style="text-align:left;">
                        <div class="mb-3">
                            <small class="text-muted">Tanggal</small>
                            <div class="fw-bold">${date}</div>
                        </div>
                        <div class="mb-2">
                            <span class="badge ${isLeave ? 'bg-warning' : 'bg-danger'}">
                                ${isLeave ? 'Cuti Bersama' : 'Hari Libur'}
                            </span>
                        </div>
                        <div>
                            <small class="text-muted">Keterangan</small>
                            <div>${event.extendedProps.description || event.title}</div>
                        </div>
                    </div>
                `,
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#696cff'
                });
            }
        });

        calendar.render();

    });

</script>
@endsection
