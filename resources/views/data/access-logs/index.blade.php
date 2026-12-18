@extends('layouts.master')

@section('title', 'Access Log')

@section('breadcrumb-items')
<span class="text-muted fw-light">Pengaturan /</span>
@endsection
@section('content')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-1">
                <i class="bx bx-history me-1"></i>
                Riwayat Akses Tautan Terproteksi
            </h5>
            <small class="text-muted">
                Riwayat aktivitas akses seluruh tautan terproteksi.
            </small>
        </div>

        <a href="{{ route('setting_submissions') }}"
            class="btn btn-outline-primary">
            <i class="bx bx-file me-1"></i>
            Riwayat Submission
        </a>
    </div>

    <div class="card-body">

        {{-- Filter --}}
        <form method="GET" action="{{ route('setting_access_logs') }}" class="row mb-3">

            <div class="col-md-3 mb-2">
                <label class="form-label">Link</label>
                <input type="text" name="shortlink" class="form-control" placeholder="Cari link..."
                    value="{{ request('shortlink') }}">
            </div>

            <div class="col-md-3 mb-2">
                <label class="form-label">Nama Pengguna</label>
                <input type="text" name="user" class="form-control" placeholder="Cari nama pengguna..."
                    value="{{ request('user') }}">
            </div>

            <div class="col-md-2 mb-2">
                <label class="form-label">Status Akses</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="allowed" {{ request('status') == 'allowed' ? 'selected' : '' }}>
                        Berhasil
                    </option>
                    <option value="denied" {{ request('status') == 'denied' ? 'selected' : '' }}>
                        Ditolak
                    </option>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label class="form-label">Jenis Proteksi</label>
                <select name="protection_type" class="form-select">
                    <option value="">Semua Proteksi</option>
                    <option value="login" {{ request('protection_type') == 'login' ? 'selected' : '' }}>Login</option>
                    <option value="role" {{ request('protection_type') == 'role' ? 'selected' : '' }}>Role</option>
                    <option value="password" {{ request('protection_type') == 'password' ? 'selected' : '' }}>Password
                    </option>
                    <option value="pin" {{ request('protection_type') == 'pin' ? 'selected' : '' }}>PIN</option>
                    <option value="form" {{ request('protection_type') == 'form' ? 'selected' : '' }}>Form</option>
                </select>
            </div>

            <div class="col-md-2 mb-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="bx bx-filter-alt me-1"></i>
                    Filter
                </button>

                <a href="{{ route('setting_access_logs') }}" class="btn btn-outline-secondary">
                    Reset
                </a>
            </div>
        </form>

        {{-- Tabel --}}
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Link</th>
                        <th>Pengguna</th>
                        <th>Status</th>
                        <th>IP Address</th>
                        <th>User Agent</th>
                        <th>Waktu Akses</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td>
                            {{ $logs->firstItem() + $loop->index }}
                        </td>

                        <td>
                            @if($log->protection && $log->protection->protectable)

                                @php
                                    $protectable = $log->protection->protectable;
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

                            @else
                                -
                            @endif
                        </td>

                        <td>
                            {{ $log->user->name ?? 'Pengunjung' }}
                        </td>

                        <td>
                            @if($log->status == 'allowed')
                            <span class="badge bg-label-success">
                                Berhasil
                            </span>
                            @else
                            <span class="badge bg-label-danger">
                                Ditolak
                            </span>
                            @endif
                        </td>

                        <td>{{ $log->ip_address ?? '-' }}</td>

                        <td>
                            <span title="{{ $log->user_agent }}">
                                {{ \Illuminate\Support\Str::limit($log->user_agent, 35) }}
                            </span>
                        </td>

                        <td>
                            {{ $log->created_at->format('d/m/Y H:i:s') }}
                        </td>
                        <td>
                            <a href="{{ route('setting_access_logs.detail', $log->id) }}"
                                class="btn btn-sm btn-icon btn-outline-primary">
                                <i class="bx bx-show"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Belum ada riwayat akses.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="d-flex justify-content-end mt-3">
            {{ $logs->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>

    </div>
</div>

@endsection
