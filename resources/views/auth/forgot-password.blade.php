@extends('layouts.auth.app')

@section('title', 'Lupa Password - SiGudang')

@section('content')
    <div class="login-card">
        <a href="{{ route('guest') }}" class="login-brand text-decoration-none">
            <img src="{{ asset('assets-admin/images/logosigudang.png') }}" alt="Logo SiGudang"
                style="width: 32px; height: 32px; object-fit: contain;">
            <span>SiGudang</span>
        </a>

        <p class="login-subtitle">Reset password akun Anda dengan password baru</p>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <div class="login-form-group">
                <label for="email" class="login-form-label">Email Terdaftar</label>
                <div class="login-input-group">
                    <i class="bi bi-envelope input-icon"></i>
                    <input type="email" name="email" id="email" class="login-input"
                        placeholder="nama@email.com" value="{{ old('email', request('email')) }}" autocomplete="email" required autofocus>
                </div>
            </div>

            <div class="login-form-group">
                <label for="password" class="login-form-label">Password Baru</label>
                <div class="login-input-group">
                    <i class="bi bi-shield-lock input-icon"></i>
                    <input type="password" name="password" id="password" class="login-input login-input-password"
                        placeholder="Minimal 8 karakter" autocomplete="new-password" required>
                    <button type="button" class="password-toggle-btn" id="toggle-password" aria-label="Show password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="login-form-group">
                <label for="password_confirmation" class="login-form-label">Konfirmasi Password Baru</label>
                <div class="login-input-group">
                    <i class="bi bi-shield-check input-icon"></i>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="login-input"
                        placeholder="Ulangi password baru" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <span>Reset Password</span>
                <i class="bi bi-arrow-right"></i>
            </button>
        </form>

        <p class="login-footer-text mt-4 mb-0">
            Ingat password Anda? <a href="{{ route('login') }}">Kembali ke Login</a>
        </p>
    </div>
@endsection
