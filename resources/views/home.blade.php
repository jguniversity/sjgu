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
    .calendar-button-wrapper {
        width: auto;
    }

    @media (max-width: 767.98px) {
        .calendar-button-wrapper {
            width: 100%;
        }
    }
</style>
@endsection

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <div class="row align-items-center">

            {{-- Kolom 1: Welcome --}}
            <div class="col-md-6 mb-3 mb-md-0">
                <h4 class="mb-1">
                    Selamat Datang {{ Auth::user()->name_with_title }}! 👋
                </h4>

                <p class="text-secondary mb-2">
                    Senang melihat Anda kembali di S.JGU.ac.id
                </p>

                <div>
                    <small class="me-1 text-muted">Anda memiliki role :</small><br>

                    @foreach(Auth::user()->roles as $role)
                        <span class="badge bg-label-secondary me-1">
                            {{ $role->title }}
                        </span>
                    @endforeach
                </div>
            </div>

            {{-- Kolom 2: Pengingat Absensi --}}
            <div class="col-md-6">
                @if(Auth::user()->hasRole('ST'))
                <div class="p-3 rounded bg-light border">
                    <div class="d-flex align-items-center">
                        <i class="bx bx-time-five fs-2 me-3"></i>

                        <div>
                            <h6 class="mb-1">Absensi Hari Ini</h6>

                            @if(!$userRegistered)
                                <span class="text-danger">
                                    Username Anda belum terdaftar dalam mesin absensi.
                                </span>
                            @elseif($firstAttendance)
                                <span class="text-success">
                                    Anda sudah melakukan absensi kerja pada:
                                </span>
                                <div class="fw-bold">
                                    <i class="bx bx-log-in-circle text-success me-1"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    data-bs-title="Masuk: Absensi pertama hari ini"></i>
                                    {{ \Carbon\Carbon::parse($firstAttendance->timestamp)->format('H:i') }} WIB

                                    @if($lastAttendance)
                                        <span class="mx-1"></span>
                                        <i class="bx bx-log-out-circle text-danger me-1"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Keluar: Absensi terakhir hari ini"></i>
                                        {{ \Carbon\Carbon::parse($lastAttendance->timestamp)->format('H:i') }} WIB
                                    @endif
                                </div>
                            @else
                                <span class="text-danger">
                                    Anda belum tercatat melakukan absensi kerja hari ini.
                                </span>
                                <br>
                                <a href="{{ route('WH.index') }}" class="badge bg-danger me-1">cek disini</a>
                            @endif
                        </div>
                    </div>
                </div>
                @else
                {{-- Informasi Hari Ini --}}
                <div class="p-3 rounded bg-light border h-100">
                    <div class="d-flex align-items-center">
                        <i class="bx bx-calendar-event fs-1 me-3 "></i>

                        <div>
                            <h6 class="mb-1">Informasi Hari Ini</h6>

                            <div class="fs-3 fw-bold text-info" id="digitalClock">
                                {{ now()->format('H:i:s') }}
                            </div>

                            <div class="text-muted" id="todayDate">
                                {{ now()->translatedFormat('l, d F Y') }}
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>

        </div>
    </div>
</div>
{{-- Statistik --}}
<div class="row g-3 mb-3">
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
                        <a href="{{ route('url.index') }}" class="avatar-initial rounded bg-label-primary">
                            <i class="bx bx-link-alt fs-3"></i>
                        </a>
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
                        <a href="{{ route('MICROSITE.index') }}" class="avatar-initial rounded bg-label-info">
                            <i class="bx bx-globe fs-3"></i>
                        </a>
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
                        <a href="{{ route('url.index') }}" class="avatar-initial rounded bg-label-success">
                            <i class="bx bx-shield-quarter fs-3"></i>
                        </a>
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
                        <a href="{{ route('REPOSITORY.index') }}" class="avatar-initial rounded bg-label-warning">
                            <i class="bx bx-folder-open fs-3"></i>
                        </a>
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
                        <a  href="{{ route('mt.index') }}" class="avatar-initial rounded bg-label-info">
                            <i class="bx bx-calendar-check fs-3"></i>
                        </a>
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
                        <a href="{{ route('mom.note-taker') }}" class="avatar-initial rounded bg-label-primary">
                            <i class="bx bx-notepad fs-3"></i>
                        </a>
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
                        <a href="{{ route('WH.index') }}" class="avatar-initial rounded bg-label-warning">
                            <i class="bx bx-user-check fs-3"></i>
                        </a>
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
                        <a href="{{ route('wifi') }}" class="avatar-initial rounded bg-label-success">
                            <i class="bx bx-wifi fs-3"></i>
                        </a>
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
<div class="row g-3 mb-3">
    {{-- Top 3 Peserta Rapat --}}
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="card-title mb-1">
                            Top 3 Peserta Acara & Rapat {{ $selectedYear }}
                        </h5>
                        <p class="text-muted mb-0">
                            User dengan keikutsertaan terbanyak
                        </p>
                    </div>

                    <form method="GET" action="{{ route('home') }}">
                        <input type="hidden" name="year" value="{{ $selectedYear }}">
                        <input type="hidden" name="group_id" value="{{ $groupId }}">

                        <select name="activity_type"
                            class="form-select form-select-sm"
                            onchange="this.form.submit()">

                            <option value="all" {{ $activityType == 'all' ? 'selected' : '' }}>
                                Semua
                            </option>
                            <option value="E" {{ $activityType == 'E' ? 'selected' : '' }}>
                                Acara
                            </option>
                            <option value="M" {{ $activityType == 'M' ? 'selected' : '' }}>
                                Rapat
                            </option>
                        </select>
                    </form>
                </div>
            </div>

            <div class="card-body">
                <div class="row align-items-end text-center justify-content-center"
                    style="min-height: 250px;">
                    @php
                        $podiumOrder = [1, 0, 2];
                        $podiumHeights = [145, 100, 75];
                        $podiumColors = ['warning','secondary', 'danger'];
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
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="card-title mb-1">
                            Top 3 Absensi Jam Kerja {{ $selectedYear }}
                        </h5>
                        <p class="text-muted mb-0">
                            User dengan jam kerja terbanyak di mesin
                        </p>
                    </div>

                    <form method="GET" action="{{ route('home') }}">
                        <input type="hidden" name="year" value="{{ $selectedYear }}">
                        <input type="hidden" name="activity_type" value="{{ $activityType }}">

                        <select name="group_id"
                            class="form-select form-select-sm"
                            onchange="this.form.submit()">

                            <option value="all" {{ $groupId == 'all' ? 'selected' : '' }}>
                                Semua Grup
                            </option>

                            <option value="internal" {{ $groupId == 'internal' ? 'selected' : '' }}>
                                Internal
                            </option>

                            <option value="eksternal" {{ $groupId == 'eksternal' ? 'selected' : '' }}>
                                Eksternal
                            </option>
                        </select>
                    </form>
                </div>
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
                            2 => 'secondary',
                            3 => 'danger'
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
<div class="row mb-3">
    <div class="col-12">
        <div class="card chart-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h5 class="card-title mb-1">
                        <i class="bx bx-calendar me-1"></i>
                        Kalender JGU {{ $selectedYear }}
                    </h5>
                    <small class="text-muted">
                        Informasi kalender akademik, acara, rapat, hari libur nasional dan cuti bersama
                    </small>
                </div>
                <div class="calendar-button-wrapper">
                    <button type="button" class="btn btn-outline-dark w-100" id="addCalendarCategory">
                        <i class="bx bx-calendar-plus me-1"></i>
                        Tambahkan ke Device Anda
                    </button>
                </div>
            </div>
            <div class="card-body">
                {{-- Ringkasan Hari Libur --}}
                <div class="row g-3 mb-4">
                    {{-- Total Kalender Akademik --}}
                    <div class="col-md-2">
                        <div class="d-flex align-items-center p-3 rounded" style="background:#e0f7fa;">
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded" style="background:#0dcaf0;color:white;">
                                    <i class="bx bx-calendar-event"></i>
                                </span>
                            </div>
                            <div>
                                <small style="color:#087990;">Akademik</small>
                                <h4 class="mb-0" style="color:#087990;">
                                    {{ $totalAcademic }}
                                </h4>
                            </div>
                        </div>
                    </div>
                    {{-- Total Acara --}}
                    <div class="col-md-2">
                        <div class="d-flex align-items-center p-3 rounded" style="background:#e7f1ff;">
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded" style="background:#696cff;color:white;">
                                    <i class="bx bx-calendar-star"></i>
                                </span>
                            </div>
                            <div>
                                <small style="color:#084298;">Acara</small>
                                <h4 class="mb-0" style="color:#084298;">
                                    {{ $totalAcara }}
                                </h4>
                            </div>
                        </div>
                    </div>
                    {{-- Total Rapat --}}
                    <div class="col-md-2">
                        <div class="d-flex align-items-center p-3 rounded" style="background:#e8f5e9;">
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded" style="background:#198754;color:white;">
                                    <i class="bx bx-calendar-heart"></i>
                                </span>
                            </div>
                            <div>
                                <small style="color:#146c43;">Rapat</small>
                                <h4 class="mb-0" style="color:#146c43;">
                                    {{ $totalRapat }}
                                </h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="d-flex align-items-center p-3 rounded" style="background:#ffebe9;">
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded" style="background:#dc3545;color:white;">
                                    <i class="bx bx-calendar-x"></i>
                                </span>
                            </div>
                            <div>
                                <small style="color:#b42318;">Hari Libur</small>
                                <h4 class="mb-0" style="color:#b42318;">
                                    {{ $totalHoliday }}
                                </h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="d-flex align-items-center p-3 rounded" style="background:#fff3d6;">
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded" style="background:#f0ad4e;color:white;">
                                    <i class="bx bx-calendar-check"></i>
                                </span>
                            </div>
                            <div>
                                <small class="text-truncate" style="color:#946200;">Cuti Bersama</small>
                                <h4 class="mb-0" style="color:#946200;">
                                    {{ $totalLeave }}
                                </h4>
                            </div>
                        </div>
                    </div>
                    {{-- Total  --}}
                    <div class="col-md-2">
                        <div class="d-flex align-items-center p-3 rounded bg-secondary" >
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded" style="background:#fff;color:#666;">
                                    <i class="bx bx-calendar"></i>
                                </span>
                            </div>
                            <div>
                                <small style="color:#fff;">Total</small>
                                <h4 class="mb-0" style="color:#fff;">
                                    {{
                                        intval($totalAcademic) +
                                        intval($totalRapat) +
                                        intval($totalAcara) +
                                        intval($totalLeave) +
                                        intval($totalHoliday)
                                    }}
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
function updateDigitalClock() {
    const now = new Date();

    document.getElementById('digitalClock').textContent =
        now.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
            timeZone: 'Asia/Jakarta'
        });

    document.getElementById('todayDate').textContent =
        now.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric',
            timeZone: 'Asia/Jakarta'
        });
}

updateDigitalClock();
setInterval(updateDigitalClock, 1000);
</script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function downloadCalendarEvents(events, filename) {

    function formatDate(date) {
        return date.getFullYear() +
            String(date.getMonth() + 1).padStart(2, '0') +
            String(date.getDate()).padStart(2, '0');
    }

    function escapeICS(text) {
        return String(text || '')
            .replace(/\\/g, '\\\\')
            .replace(/\n/g, '\\n')
            .replace(/,/g, '\\,')
            .replace(/;/g, '\\;');
    }

    const now = new Date().toISOString()
        .replace(/[-:]/g, '')
        .replace(/\.\d{3}/, '');

    let content = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//JGU//Calendar//ID',
        'CALSCALE:GREGORIAN',
        'METHOD:PUBLISH'
    ];

    events.forEach(function(event, index) {

        const startDate = event.start;

        const endDate = event.end
            ? event.end
            : new Date(
                startDate.getFullYear(),
                startDate.getMonth(),
                startDate.getDate() + 1
            );

        const temp = document.createElement('div');
        temp.innerHTML = event.extendedProps.description || '';

        const description = temp.textContent || '';

        content.push(
            'BEGIN:VEVENT',
            'UID:' + Date.now() + '-' + index + '@jgu.ac.id',
            'DTSTAMP:' + now,
            'DTSTART;VALUE=DATE:' + formatDate(startDate),
            'DTEND;VALUE=DATE:' + formatDate(endDate),
            'SUMMARY:' + escapeICS(event.title),
            'DESCRIPTION:' + escapeICS(description),
            'END:VEVENT'
        );
    });

    content.push('END:VCALENDAR');

    const blob = new Blob(
        [content.join('\r\n')],
        { type: 'text/calendar;charset=utf-8' }
    );

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = filename + '.ics';

    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('holidayCalendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        initialDate: '{{ $selectedYear }}-{{ date('m-d') }}',
        locale: 'id',
        height: 'auto',
        firstDay: 1,
        datesSet: function(info) {
            const year = info.view.currentStart.getFullYear();
            const selectedYear = {{ $selectedYear }};

            const prevButton = document.querySelector('.fc-prev-button');
            const nextButton = document.querySelector('.fc-next-button');

            if (prevButton) {
                prevButton.disabled = year <= selectedYear && info.view.currentStart.getMonth() === 0;
            }

            if (nextButton) {
                nextButton.disabled = year >= selectedYear && info.view.currentStart.getMonth() === 11;
            }
        },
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
        dayCellDidMount: function(info) {
            if (info.date.getDay() === 0) {
                const dayNumber = info.el.querySelector('.fc-daygrid-day-number');
                if (dayNumber) {
                    dayNumber.style.color = '#dc3545';
                    dayNumber.style.fontWeight = 'bold';
                }
            }
        },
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
                badgeClass = 'bg-warning';
                badgeText = 'Cuti Bersama';
            } else if (isAcademic) {
                badgeClass = 'bg-info';
                badgeText = 'Kalender Akademik';
            } else if (isAttendance) {
                const type = event.extendedProps.type;

                if (type === 'E') {
                    badgeClass = 'bg-primary';
                    badgeText = 'Acara';
                } else if (type === 'M') {
                    badgeClass = 'bg-success';
                    badgeText = 'Rapat';
                } else {
                    badgeClass = 'bg-secondary';
                    badgeText = 'Kegiatan Lainnya';
                }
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
                confirmButtonColor: '#666'
            });
        }
    });

    calendar.render();
    document.getElementById('addCalendarCategory')
    .addEventListener('click', function() {

        Swal.fire({
            title: 'Tambahkan ke Device Anda',
            text: 'Pilih kategori kalender yang ingin ditambahkan ke Device Anda.',
            input: 'select',
            inputOptions: {
                academic: 'Kalender Akademik',
                holiday: 'Hari Libur & Cuti Bersama',
                acara: 'Acara',
                rapat: 'Rapat'
            },
            inputPlaceholder: 'Pilih kategori',
            showCancelButton: true,
            confirmButtonText: 'Lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#198754'
        }).then((result) => {

            if (!result.isConfirmed || !result.value) {
                return;
            }

            const category = result.value;

            const allEvents = calendar.getEvents();

            let filteredEvents = [];

            if (category === 'academic') {
                filteredEvents = allEvents.filter(event =>
                    event.classNames.includes('academic-event')
                );

            } else if (category === 'holiday') {
                filteredEvents = allEvents.filter(event =>
                    event.classNames.includes('holiday-event') ||
                    event.classNames.includes('leave-event')
                );

            } else if (category === 'acara') {
                filteredEvents = allEvents.filter(event =>
                    event.classNames.includes('attendance-event') &&
                    event.extendedProps.type === 'E'
                );

            } else if (category === 'rapat') {
                filteredEvents = allEvents.filter(event =>
                    event.classNames.includes('attendance-event') &&
                    event.extendedProps.type === 'M'
                );
            }

            if (filteredEvents.length === 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'Tidak Ada Kegiatan',
                    text: 'Tidak ditemukan kegiatan pada kategori tersebut.'
                });

                return;
            }

            const categoryNames = {
                academic: 'Kalender Akademik',
                holiday: 'Hari Libur dan Cuti Bersama',
                acara: 'Acara',
                rapat: 'Rapat'
            };

            Swal.fire({
                title: 'Konfirmasi',
                html: `
                    Anda akan menambahkan
                    <b>${filteredEvents.length} kegiatan</b>
                    kategori <b>${categoryNames[category]}</b>
                    ke kalender perangkat.
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tambahkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#198754'
            }).then((confirm) => {

                if (confirm.isConfirmed) {
                    downloadCalendarEvents(
                        filteredEvents,
                        'kalender-jgu-' + category
                    );
                }

            });

        });

    });

});

$(function () {
    $('[data-bs-toggle="tooltip"]').tooltip();
});
</script>
@endsection
