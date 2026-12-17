@extends('layouts.master')

@section('title', 'Detail Access Log')
@section('breadcrumb-items')
<span class="text-muted fw-light">Pengaturan /</span>
@endsection
@section('content')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">
                <i class="bx bx-detail me-1"></i>
                Detail Riwayat Akses
            </h5>
            <small class="text-muted">Informasi aktivitas akses shortlink.</small>
        </div>

        <a href="{{ route('setting_access_logs') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bx bx-arrow-back me-1"></i> Kembali
        </a>
    </div>

    <div class="card-body">

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Tautan</label>
                <div class="fw-semibold">
                    @php
                        $protectable = optional($log->protection)->protectable;
                    @endphp

                    @if($protectable instanceof \App\Models\Data)
                        <span class="badge bg-label-primary me-1">Shortlink</span>
                        {{ $protectable->shortlink }}

                    @elseif($protectable instanceof \App\Models\MicrositeLink)
                        <span class="badge bg-label-info me-1">Microsite</span>
                        {{ $protectable->title }}

                    @else
                        -
                    @endif
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Jenis Proteksi</label>
                <div class="fw-semibold">
                    {{ ucfirst($log->protection->protection_type ?? '-') }}
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Pengguna</label>
                <div class="fw-semibold">
                    {{ $log->user->name ?? 'Pengunjung' }}
                </div>
                <small class="text-muted">
                    User ID: {{ $log->user_id ?? '-' }}
                </small>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Status Akses</label>
                <div>
                    @if($log->status == 'allowed')
                    <span class="badge bg-label-success">Berhasil</span>
                    @else
                    <span class="badge bg-label-danger">Ditolak</span>
                    @endif
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">IP Address</label>
                <div class="fw-semibold">
                    {{ $log->ip_address ?? '-' }}
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Browser</label>
                <div class="fw-semibold">
                    <i class="bx bx-globe me-1"></i>
                    {{ $browser }}
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Sistem Operasi</label>
                <div class="fw-semibold">
                    <i class="bx bx-desktop me-1"></i>
                    {{ $platform }}
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Perangkat</label>
                <div class="fw-semibold">
                    <i class="bx bx-devices me-1"></i>
                    {{ $device }}
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Waktu Akses</label>
                <div class="fw-semibold">
                    {{ $log->created_at->format('d/m/Y H:i:s') }}
                </div>
            </div>

            <div class="col-12 mb-3">
                <label class="form-label text-muted">Session ID</label>
                <div class="border rounded p-2 bg-light text-break">
                    {{ $log->session_id ?? '-' }}
                </div>
            </div>

            <div class="col-12 mb-3">
                <label class="form-label text-muted">User Agent</label>
                <div class="border rounded p-3 bg-light text-break">
                    {{ $log->user_agent ?? '-' }}
                </div>
            </div>

        </div>

    </div>
</div>

@endsection
