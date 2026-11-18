@extends('layouts.auth')

@section('title', 'Login')
@section('welcome', 'Welcome Back')
@section('heading', 'Sign in to your account')
@section('subheading', 'Masuk untuk mengakses sistem absensi pengajian.')

@section('content')
    <form action="{{ route('login.process') }}" method="POST" class="mt-9">
        @csrf

        <div class="mb-6 lg-anim" style="--i:5">
            <label class="lg-label" for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" value="{{ old('nama') }}" class="lg-input"
                placeholder="Masukkan nama lengkap" autocomplete="username" maxlength="150" required autofocus>
        </div>

        <div class="mb-5 lg-anim" style="--i:6">
            <label class="lg-label" for="password">Password</label>
            @include('partials.password-input', ['id' => 'password', 'placeholder' => 'Masukkan password'])
        </div>

        <div class="lg-baris mb-7 lg-anim" style="--i:6">
            <label class="lg-cek"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        </div>

        <button type="submit" class="lg-btn lg-anim" style="--i:7">
            Sign In <i class="ti ti-arrow-right"></i>
        </button>
    </form>

    <p class="lg-daftar lg-anim" style="--i:8">
        Belum punya akun? Hubungi administrator.
    </p>
@endsection
