@extends('layouts.authentication.master')

@section('title', $protection->title ?? 'Formulir Akses')

@section('script')
<script>
    const getRandomNumber = (limit) => Math.floor(Math.random() * limit);

    const getRandomColor = () => {
        const h = getRandomNumber(360);
        return `hsl(${h}deg, 100%, 90%)`;
    };

    const setBackgroundColor = () => {
        document.body.style.backgroundImage =
            "linear-gradient(to bottom right, " +
            getRandomColor() + ", " + getRandomColor() + ")";
    };

    setBackgroundColor();
    setInterval(setBackgroundColor, 1500);

    document.addEventListener('DOMContentLoaded', function () {

        const countdownSeconds = {{ (int) ($protection->countdown_seconds ?? 0) }};
        const allowSkip = {{ $protection->allow_skip ? 'true' : 'false' }};

        const btnFillForm = document.getElementById('btnFillForm');
        const countdownElement = document.getElementById('countdown');
        const btnSkip = document.getElementById('btnSkip');
        const formConfirm = document.getElementById('formConfirm');

        // Periksa elemen
        if (!btnFillForm || !countdownElement || !formConfirm) {
            console.error('Elemen form proteksi tidak ditemukan', {
                btnFillForm,
                countdownElement,
                btnSkip,
                formConfirm
            });
            return;
        }

        let timer = null;
        let started = false;

        function showConfirmButton() {
            clearInterval(timer);

            countdownElement.classList.add('d-none');

            if (btnSkip) {
                btnSkip.classList.add('d-none');
            }

            formConfirm.classList.remove('d-none');
        }

        function startCountdown() {
            if (started) return;

            started = true;

            if (countdownSeconds <= 0) {
                showConfirmButton();
                return;
            }

            let remaining = countdownSeconds;

            countdownElement.classList.remove('d-none');

            if (btnSkip && allowSkip) {
                btnSkip.classList.remove('d-none');
            }

            countdownElement.textContent =
                'Silakan tunggu ' + remaining + ' detik...';

            timer = setInterval(function () {
                remaining--;

                if (remaining <= 0) {
                    showConfirmButton();
                } else {
                    countdownElement.textContent =
                        'Silakan tunggu ' + remaining + ' detik...';
                }
            }, 1000);
        }

        btnFillForm.addEventListener('click', function () {
            startCountdown();
        });

        if (btnSkip && allowSkip) {
            btnSkip.addEventListener('click', function () {
                showConfirmButton();
            });
        }
    });
</script>
@endsection

@section('content')
<div class="container-xxl">
    <div class="authentication-wrapper authentication-basic container-p-y">
        <div class="authentication-inner">
            <div class="card">
                <div class="card-body text-center">

                    {{-- Icon --}}
                    <div class="mb-3">
                        <i class="bx bx-file bx-lg text-primary"></i>
                    </div>

                    {{-- Judul --}}
                    <h4 class="mb-2">
                        {{ $protection->title ?? 'Formulir Akses' }}
                    </h4>

                    {{-- Deskripsi --}}
                    <p class="text-muted mb-4">
                        {{ $protection->description ?? 'Silakan isi formulir terlebih dahulu untuk melanjutkan.' }}
                    </p>

                    {{-- Tombol Isi Formulir --}}
                    <a href="{{ $protection->form_url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-primary w-100 mb-3" id="btnFillForm">

                        <i class="bx bx-link-external me-1"></i>
                        Isi Formulir
                    </a>

                    {{-- Countdown --}}
                    <div id="countdown" class="text-muted mb-3 d-none"></div>

                    {{-- Tombol Skip --}}
                    @if($hasSessionAccess && $protection->allow_skip)
                        <button type="button" id="btnSkip"
                            class="btn btn-outline-secondary w-100 mb-3">
                            <i class="bx bx-skip-next me-1"></i>
                            Lewati Formulir
                        </button>
                    @endif

                    {{-- Tombol Konfirmasi --}}
                    <form method="POST"
                        action="{{ route('url.form.confirm', $data->shortlink) }}"
                        id="formConfirm"
                        class="d-none">

                        @csrf

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bx bx-check-circle me-1"></i>
                            Saya Sudah Mengisi Formulir
                        </button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
