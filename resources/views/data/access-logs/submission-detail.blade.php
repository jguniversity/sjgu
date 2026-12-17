 @extends('layouts.master')

@section('title', 'Detail Submission')
@section('breadcrumb-items')
<span class="text-muted fw-light">Pengaturan /</span>
@endsection
@section('content')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-1">
                <i class="bx bx-detail me-1"></i>
                Detail Submission
            </h5>
            <small class="text-muted">Informasi konfirmasi pengisian formulir.</small>
        </div>

        <a href="{{ route('setting_submissions') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bx bx-arrow-back me-1"></i> Kembali
        </a>
    </div>

    <div class="card-body">

        <h6 class="mb-3">Informasi Tautan</h6>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Jenis Tautan</label>
                <div class="fw-semibold">
                    @if($protectable instanceof \App\Models\Data)
                        <span class="badge bg-label-primary">Shortlink</span>
                    @elseif($protectable instanceof \App\Models\MicrositeLink)
                        <span class="badge bg-label-info">Microsite</span>
                    @else
                        -
                    @endif
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Nama Tautan</label>
                <div class="fw-semibold">
                    @if($protectable instanceof \App\Models\Data)
                        {{ $protectable->shortlink }}
                    @elseif($protectable instanceof \App\Models\MicrositeLink)
                        {{ $protectable->title }}
                    @else
                        -
                    @endif
                </div>
            </div>
        </div>

        <hr>

        <h6 class="mb-3">Informasi Submission</h6>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">IP Address</label>
                <div class="fw-semibold">{{ $submission->ip_address ?? '-' }}</div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Session ID</label>
                <div class="fw-semibold text-break">{{ $submission->session_id ?? '-' }}</div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label text-muted">Waktu Konfirmasi</label>
                <div class="fw-semibold">
                    {{ $submissionData['confirmed_at'] ?? optional($submission->created_at)->format('d/m/Y H:i:s') ?? '-' }}
                </div>
            </div>
        </div>

        <hr>

        <h6 class="mb-3">Data Submission</h6>

        @if(count($submissionData))
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tbody>
                        @foreach($submissionData as $key => $value)
                            <tr>
                                <th width="30%">{{ ucwords(str_replace('_', ' ', $key)) }}</th>
                                <td>
                                    @if(is_array($value))
                                        <pre class="mb-0">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @else
                                        {{ $value ?? '-' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted mb-0">Tidak ada data tambahan.</p>
        @endif

    </div>
</div>

@endsection