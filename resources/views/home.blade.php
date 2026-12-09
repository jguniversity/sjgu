@extends('layouts.master')
@section('title', 'Halaman Utama')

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
                        <span class="avatar-initial rounded bg-label-success">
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
                        <span class="avatar-initial rounded bg-label-warning">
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
                            title="Total orang yang melakukan absensi Acara">{{ number_format($totalAttendanceEventCheckin, 0, ',', '.') }}</span>/<span
                            class="text-success"
                            title="Total orang yang melakukan absensi Rapat">{{ number_format($totalAttendanceMeetingCheckin, 0, ',', '.') }}</span>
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
                        Total Risalah Rapat
                    </span>
                    <span class="fw-semibold text-success ms-1">
                        {{ number_format($totalMeetingMinutes, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- 7. User Mesin Absensi --}}
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold d-block mb-1">User Mesin Absensi</span>
                        <h3 class="card-title mb-1">
                            {{ number_format($totalAttendanceMachineUsers, 0, ',', '.') }}
                        </h3>
                    </div>

                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-warning">
                            <i class="bx bx-user-check fs-3"></i>
                        </span>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">
                        Total Aktif
                    </span>
                    <span class="fw-semibold  ms-1">
                        <span class="text-success"
                            title="Total user aktif">{{ number_format($totalAttendanceMachineUsersActive, 0, ',', '.') }}</span>/<span
                            class="text-danger"
                            title="Total user non-aktif">{{ number_format($totalAttendanceMachineUsersInactive, 0, ',', '.') }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- User WiFi --}}
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold d-block mb-1">User WiFi</span>
                        <h3 class="card-title mb-1">
                            {{ number_format($totalWifiUsers, 0, ',', '.') }}
                        </h3>
                    </div>

                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-success">
                            <i class="bx bx-wifi fs-3"></i>
                        </span>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex align-items-center justify-content-between">
                    <span class="text-muted">
                        Total JGU/Tamu
                    </span>
                    <span class="fw-semibold ms-1">
                        <span class="text-success"
                            title="Total User Civitas Akademika">{{ number_format($totalWifiUsersNonGuest, 0, ',', '.') }}</span>/<span
                            class="text-primary"
                            title="Total user Tamu">{{ number_format($totalWifiUsersGuest, 0, ',', '.') }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row g-3 mb-4">

    {{-- Top 3 Peserta Rapat --}}
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-1">Top 3 Peserta Rapat {{ $selectedYear }}</h5>
                <p class="text-muted mb-0">User dengan keikutsertaan acara & rapat terbanyak</p>
            </div>

            <div class="card-body">
                <div class="row align-items-end text-center justify-content-center"
                    style="min-height: 250px;">
                    @php
                        $podiumOrder = [1, 0, 2];
                        $podiumHeights = [145, 100, 75];
                        $podiumColors = ['warning','info', 'secondary'];
                    @endphp
                    @foreach($podiumOrder as $index)
                        @php
                            $participant = $topAttendanceParticipants->get($index);
                            $rank = $index + 1;
                        @endphp

                        <div class="col-4">
                            <div class="mb-2">
                                @if($rank == 1)
                                    <i class="bx bxs-trophy text-warning" style="font-size: 2.5rem;"></i>
                                @else
                                    <i class="bx bx-medal text-{{ $podiumColors[$index] }}"
                                        style="font-size: 2rem;"></i>
                                @endif

                                <h6 class="mb-1">Juara {{ $rank }}</h6>

                                <div class="fw-semibold">
                                    {{ $participant
                                        ? \Illuminate\Support\Str::title($participant->name ?: $participant->username)
                                        : '-' }}
                                </div>

                                <small class="text-muted">
                                    {{ $participant ? number_format($participant->total_activities, 0, ',', '.') : 0 }}
                                    kegiatan
                                </small>
                            </div>

                            <div class="rounded-top bg-label-{{ $podiumColors[$index] }} d-flex align-items-center justify-content-center"
                                style="height: {{ $podiumHeights[$index] }}px;">
                                <h2 class="mb-0 text-{{ $podiumColors[$index] }}">
                                    {{ $rank }}
                                </h2>
                            </div>
                        </div>
                    @endforeach

                </div>
            </div>
        </div>
    </div>

    {{-- Top 3 Jam Kerja --}}
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-1">Top 3 Jam Kerja {{ $selectedYear }}</h5>
                <p class="text-muted mb-0">User dengan total jam kerja terbanyak di mesin absen</p>
            </div>

            <div class="card-body">
                <div class="row align-items-end text-center justify-content-center"
                    style="min-height: 250px;">

                    @php
                        $workingPodiumOrder = [1, 0, 2];

                        $workingPodiumHeight = [
                            1 => 145,
                            2 => 100,
                            3 => 75
                        ];

                        $workingPodiumColors = [
                            1 => 'warning',
                            2 => 'info',
                            3 => 'secondary'
                        ];
                    @endphp

                    @foreach($workingPodiumOrder as $index)
                        @php
                            $participant = $topWorkingHours->get($index);
                            $rank = $index + 1;

                            $totalSeconds = $participant->total_seconds ?? 0;
                            $totalHours = floor($totalSeconds / 3600);
                            $totalMinutes = floor(($totalSeconds % 3600) / 60);
                        @endphp

                        <div class="col-4">
                            <div class="mb-2">
                                @if($rank == 1)
                                    <i class="bx bxs-trophy text-warning"
                                        style="font-size: 2.5rem;"></i>
                                @else
                                    <i class="bx bx-medal text-{{ $workingPodiumColors[$rank] }}"
                                        style="font-size: 2rem;"></i>
                                @endif

                                <h6 class="mb-1">Juara {{ $rank }}</h6>

                                <div class="fw-semibold text-truncate"
                                    title="{{ $participant ? \Illuminate\Support\Str::title($participant->name ?: $participant->username) : '-' }}">
                                    {{ $participant
                                        ? \Illuminate\Support\Str::title($participant->name ?: $participant->username)
                                        : '-' }}
                                </div>

                                <small class="text-muted">
                                    {{ $participant ? $totalHours . ' jam ' . $totalMinutes . ' menit' : '0 jam' }}
                                </small>
                            </div>

                            <div class="rounded-top bg-label-{{ $workingPodiumColors[$rank] }} d-flex align-items-center justify-content-center"
                                style="height: {{ $workingPodiumHeight[$rank] }}px;">
                                <h2 class="mb-0 text-{{ $workingPodiumColors[$rank] }}">
                                    {{ $rank }}
                                </h2>
                            </div>
                        </div>
                    @endforeach

                </div>

            </div>
        </div>
    </div>

</div>

{{-- Kalender Hari Libur --}}
<div class="row mb-4">
    <div class="col-12">
        <div class="card chart-card">
            <div class="card-header">
                <h5 class="card-title mb-1">
                    <i class="bx bx-calendar me-1"></i>
                    Kalender Hari Libur {{ $selectedYear }}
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

{{-- Grafik Kunjungan --}}
<div class="row">
    <div class="col-12">
        <div class="card chart-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="card-title mb-1">Statistik Kunjungan</h5>
                    <p class="text-muted mb-0">Top 5 link paling banyak diakses</p>
                </div>
            </div>

            <div class="card-body">
                <div style="height: 350px;">
                    <canvas id="topVisitedChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script>

const topVisitedLabels = @json($topVisitedLinks->pluck('title'));
const topVisitedViews = @json($topVisitedLinks->pluck('views'));
const topVisitedTypes = @json($topVisitedLinks->pluck('type'));

const topVisitedColors = topVisitedTypes.map(type => {
    return type === 'Shortlink' ? '#7367F0' : '#00CFE8';
});

const topVisitedCtx = document.getElementById('topVisitedChart');

new Chart(topVisitedCtx, {
    type: 'bar',
    data: {
        labels: topVisitedLabels,
        datasets: [{
            label: 'Jumlah Kunjungan',
            data: topVisitedViews,
            backgroundColor: topVisitedColors,
            borderRadius: 6,
            maxBarThickness: 55
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'x',
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const index = context.dataIndex;
                        return topVisitedTypes[index] + ': ' +
                            Number(context.raw).toLocaleString('id-ID') +
                            ' kunjungan';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                },
                title: {
                    display: true,
                    text: 'Jumlah Kunjungan'
                }
            },
            x: {
                title: {
                    display: true,
                    text: 'Shortlink / Microsite'
                }
            }
        }
    }
});

</script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>

document.addEventListener('DOMContentLoaded', function () {

    const calendarEl = document.getElementById('holidayCalendar');

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        initialDate: '{{ $selectedYear }}-{{ date('m-d') }}',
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

        events: @json($calendarEvents),

        eventClick: function (info) {
            const event = info.event;

            const isLeave = event.classNames.includes('leave-event');
            const isAcademic = event.classNames.includes('academic-event');
            const isAttendance = event.classNames.includes('attendance-event');

            const dateFormat = {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            };

            const startDate = event.start.toLocaleDateString('id-ID', dateFormat);

            const endDate = event.end
                ? new Date(event.end.getTime() - 86400000).toLocaleDateString('id-ID', dateFormat)
                : null;

            const date = endDate && endDate !== startDate
                ? `${startDate} - ${endDate}`
                : startDate;

            let badgeClass = 'bg-danger';
            let badgeText = 'Hari Libur';

            if (isLeave) {
                badgeClass = 'bg-warning text-dark';
                badgeText = 'Cuti Bersama';
            } else if (isAcademic) {
                badgeClass = 'bg-info text-dark';
                badgeText = 'Kalender Akademik';
            } else if (isAttendance) {
                badgeClass = 'bg-success';
                badgeText = 'Kegiatan';
            }

            const description = event.extendedProps.description || '-';

            Swal.fire({
                title: event.title,
                customClass: {
                    title: 'fs-4'
                },
                html: `
                    <div style="text-align:left;">
                        <div class="mb-3">
                            <small class="text-muted">Tanggal</small>
                            <div class="fw-bold">${date}</div>
                        </div>

                        <div class="mb-3">
                            <span class="badge ${badgeClass}">
                                ${badgeText}
                            </span>
                        </div>

                        <div>
                            <small class="text-muted">Keterangan</small>
                            <div>${description}</div>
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
