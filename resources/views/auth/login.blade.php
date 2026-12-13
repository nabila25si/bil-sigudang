@extends('layouts.auth.app')

@section('title', 'Login - SiGudang')

@section('content')
    <div class="login-card">
        <a href="{{ route('guest') }}" class="login-brand text-decoration-none">
            <img src="{{ asset('assets-admin/images/logosigudang.png') }}" alt="Logo SiGudang"
                style="width: 32px; height: 32px; object-fit: contain;">
            <span>SiGudang</span>
        </a>

        <p class="login-subtitle">Silakan masuk untuk mengakses dashboard admin</p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('auth.login') }}" id="loginForm" class="needs-validation" novalidate>
            @csrf

            <div class="login-form-group">
                <label for="email" class="login-form-label">Email</label>
                <div class="login-input-group">
                    <i class="bi bi-envelope input-icon"></i>
                    <input type="email" name="email" id="email" class="login-input"
                        placeholder="nama@email.com" value="{{ old('email') }}" autocomplete="email" required autofocus>
                </div>
            </div>

            <div class="login-form-group">
                <label for="password" class="login-form-label">Password</label>
                <div class="login-input-group">
                    <i class="bi bi-shield-lock input-icon"></i>
                    <input type="password" name="password" id="password" class="login-input login-input-password"
                        placeholder="••••••••" autocomplete="current-password" required>
                    <button type="button" class="password-toggle-btn" id="toggle-password" aria-label="Show password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="login-options">
                <label class="custom-control-label" for="remember">
                    <input type="checkbox" name="remember" value="1" class="custom-checkbox-input" id="remember">
                    <span>Remember Me</span>
                </label>
                <a href="{{ route('password.request') }}" class="forgot-password-link">Lupa Password?</a>
            </div>

            <button type="submit" class="btn-login" id="btn-submit">
                <span>Sign In to Dashboard</span>
                <i class="bi bi-arrow-right"></i>
            </button>
        </form>

        <div class="login-divider">Atau masuk dengan</div>

        <a href="{{ route('redirect.google') }}" class="btn-social w-100 text-decoration-none">
            <i class="bi bi-google text-danger"></i>
            <span>Login with Google</span>
        </a>

        <p class="login-footer-text mt-4 mb-0">
            Belum punya akun? <a href="{{ route('register') }}">Daftar</a>
            &middot;
            <a href="{{ route('guest') }}">Kembali ke Beranda</a>
        </p>
    </div>
@endsection
