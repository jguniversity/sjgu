
@extends('layouts.authentication.master')

@section('content')
<div class="authentication-wrapper authentication-basic px-4">
    <div class="authentication-inner py-4">
        <div class="card">
            <div class="card-body text-center">

                <div class="mb-4">
                    <i class="bx bx-shield-x text-danger"
                       style="font-size: 60px;"></i>
                </div>

                <h4 class="mb-2">Akses Tidak Diizinkan</h4>

                <p class="mb-4">
                    Maaf, akun Anda tidak memiliki hak akses
                    untuk membuka shortlink ini.
                </p>

                <a href="{{ url('/') }}" class="btn btn-primary w-100">
                    <i class="bx bx-home me-1"></i>
                    Kembali ke Halaman Utama
                </a>

            </div>
        </div>
    </div>
</div>
@endsection
