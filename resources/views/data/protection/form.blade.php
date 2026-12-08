
@extends('layouts.authentication.master')

@section('title', $protection->title ?? 'Formulir Akses')

@section('script')
<script type="text/javascript">
    const getRandomNumber = (limit) => {
        return Math.floor(Math.random() * limit);
    };

    const getRandomColor = () => {
        const h = getRandomNumber(360);
        return `hsl(${h}deg, 100%, 90%)`;
    };

    const setBackgroundColor = () => {
        const randomColor = getRandomColor();
        const randomColor2 = getRandomColor();

        document.body.style.backgroundImage =
            "linear-gradient(to bottom right, " + randomColor + ", " + randomColor2 + ")";
    };

    setBackgroundColor();

    setInterval(() => {
        setBackgroundColor();
    }, 1500);

    // Tampilkan tombol konfirmasi setelah link formulir diklik
    document.addEventListener('DOMContentLoaded', function () {
        const btnFillForm = document.getElementById('btnFillForm');
        const formConfirm = document.getElementById('formConfirm');

        btnFillForm.addEventListener('click', function () {
            formConfirm.classList.remove('d-none');
        });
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
                       id="btnFillForm"
                       class="btn btn-primary w-100 mb-3">

                        <i class="bx bx-link-external me-1"></i>
                        Isi Formulir
                    </a>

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
