
@extends('layouts.authentication.master')
@section('title', $protection->title ?? 'Login Akses')

@section('script')
<script type="text/javascript">
    const getRandomNumber = (limit) => Math.floor(Math.random() * limit);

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

    setInterval(setBackgroundColor, 1500);
</script>
@endsection
@section('content')
<div class="authentication-wrapper authentication-basic px-4">
    <div class="authentication-inner py-4">

        <div class="card">
            <div class="card-body text-center">

                <div class="mb-4">
                    <i class="bx bx-lock-alt text-primary"
                       style="font-size: 60px;"></i>
                </div>

                <h4 class="mb-2">
                    Login Diperlukan
                </h4>

                <p class="mb-4">
                    Link ini hanya dapat diakses oleh pengguna
                    yang sudah login. Silakan login terlebih dahulu
                    untuk melanjutkan.
                </p>

                <a href="{{ route('login') }}"
                   class="btn btn-primary w-100">
                    <i class="bx bx-log-in me-1"></i>
                    Login Sekarang
                </a>

            </div>
        </div>

    </div>
</div>
@endsection
