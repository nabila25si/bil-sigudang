@extends('layouts.admin.app')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-title mb-1">Profil Saya</h1>
        <p class="page-subtitle text-muted mb-0">Informasi akun SiGudang Anda.</p>
    </div>
    <a href="{{ route('profile.edit') }}" class="btn btn-success" style="background-color: #0D3B2E; border-color: #0D3B2E;">
        Ubah Foto Profil
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-center gap-4">
        <img
            src="{{ $user->profile_picture ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->profile_picture) : asset('assets-admin/images/avatar.png') }}"
            alt="Foto profil {{ $user->name }}"
            class="rounded-circle"
            style="width: 160px; height: 160px; object-fit: cover;"
        >
        <div>
            <h2 class="h4 mb-2">{{ $user->name }}</h2>
            <p class="text-muted mb-2">{{ $user->email }}</p>
            <span class="badge {{ $user->role === 'Admin' ? 'bg-success' : 'bg-secondary' }}">{{ $user->role }}</span>
            @unless ($user->profile_picture)
                <p class="text-muted mt-3 mb-0">Belum ada foto profil.</p>
            @endunless
        </div>
    </div>
</div>
@endsection
