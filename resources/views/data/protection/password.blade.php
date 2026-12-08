
@extends('layouts.authentication.master')

@section('title', $protection->title ?? 'Password Akses')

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
<div class="container-xxl">
    <div class="authentication-wrapper authentication-basic container-p-y">
        <div class="authentication-inner">
            <div class="card">
                <div class="card-body text-center">

                    <div class="mb-3">
                        <i class="bx bx-lock bx-lg text-primary"></i>
                    </div>

                    <h4 class="mb-2">
                        {{ $protection->title ?? 'Password Akses' }}
                    </h4>

                    <p class="text-muted mb-4">
                        {{ $protection->description ?? 'Masukkan password untuk melanjutkan.' }}
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger text-start">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST"
                          action="{{ route('url.password.confirm', $data->shortlink) }}">

                        @csrf

                        <div class="mb-3">
                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   placeholder="Masukkan password"
                                   required
                                   autofocus>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bx bx-lock-open me-1"></i>
                            Lanjutkan
                        </button>

                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
