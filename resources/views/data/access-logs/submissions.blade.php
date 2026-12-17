@extends('layouts.master')

@section('title', 'Riwayat Submission Form')
@section('breadcrumb-items')
<span class="text-muted fw-light">Pengaturan /</span>
@endsection
@section('content')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-1">
                <i class="bx bx-file me-1"></i>
                Riwayat Submission Form
            </h5>
            <small class="text-muted">
                Riwayat konfirmasi pengisian formulir pada tautan terproteksi.
            </small>
        </div>

        <a href="{{ route('setting_access_logs') }}"
            class="btn btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i>
            Riwayat Akses
        </a>
    </div>

    <div class="card-body">

        {{-- Filter --}}
        <form action="{{ route('setting_submissions') }}" method="GET" class="mb-3">
            <div class="row g-2">
                <div class="col-md-3">
                    <select name="type" class="form-select">
                        <option value="">Semua Jenis Tautan</option>
                        <option value="shortlink" {{ request('type') == 'shortlink' ? 'selected' : '' }}>
                            Shortlink
                        </option>
                        <option value="microsite" {{ request('type') == 'microsite' ? 'selected' : '' }}>
                            Microsite
                        </option>
                    </select>
                </div>

                <div class="col-md-3">
                    <input type="text"
                        name="ip_address"
                        class="form-control"
                        placeholder="Cari IP Address"
                        value="{{ request('ip_address') }}">
                </div>

                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-search me-1"></i> Cari
                    </button>

                    <a href="{{ route('setting_submissions') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Tautan</th>
                        <th>IP Address</th>
                        <th>Session ID</th>
                        <th>Waktu Konfirmasi</th>
                        <th width="8%">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($submissions as $submission)
                        @php
                            $protectable = optional($submission->protection)->protectable;
                            $submissionData = $submission->data ?? [];
                        @endphp

                        <tr>
                            <td>
                                {{ $submissions->firstItem() + $loop->index }}
                            </td>

                            <td>
                                @if($protectable instanceof \App\Models\Data)
                                    <span class="badge bg-label-primary me-1">Shortlink</span>
                                    {{ $protectable->shortlink }}

                                @elseif($protectable instanceof \App\Models\MicrositeLink)
                                    <span class="badge bg-label-info me-1">Microsite</span>
                                    {{ $protectable->title }}

                                @else
                                    -
                                @endif
                            </td>

                            <td>{{ $submission->ip_address ?? '-' }}</td>

                            <td>
                                <span title="{{ $submission->session_id }}">
                                    {{ \Illuminate\Support\Str::limit($submission->session_id, 18) }}
                                </span>
                            </td>

                            <td>
                                {{ $submissionData['confirmed_at'] ?? $submission->created_at?->format('d/m/Y H:i:s') ?? '-' }}
                            </td>
                            <td>
                                <a href="{{ route('setting_submission_detail', $submission->id) }}"
                                    class="btn btn-sm btn-icon btn-outline-primary"
                                    title="Detail">
                                    <i class="bx bx-show"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="bx bx-info-circle me-1"></i>
                                Belum ada data submission.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <small class="text-muted">
                Showing {{ $submissions->firstItem() ?? 0 }}
                to {{ $submissions->lastItem() ?? 0 }}
                of {{ $submissions->total() }} results
            </small>

            {{ $submissions->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>

    </div>
</div>

@endsection