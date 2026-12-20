@extends('layouts.admin.app')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-title mb-1">Ubah Foto Profil</h1>
        <p class="page-subtitle text-muted mb-0">Unggah foto JPEG, PNG, atau GIF hingga 2 MB.</p>
    </div>
    <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary">Kembali ke Profil</a>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        @if ($user->profile_picture)
            <div class="mb-4">
                <img
                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->profile_picture) }}"
                    alt="Foto profil {{ $user->name }}"
                    class="rounded-circle"
                    style="width: 160px; height: 160px; object-fit: cover;"
                >
            </div>
        @endif

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="profile_picture" class="form-label fw-semibold">Foto Profil</label>
                <input
                    type="file"
                    id="profile_picture"
                    name="profile_picture"
                    accept="image/jpeg,image/png,image/gif"
                    class="form-control @error('profile_picture') is-invalid @enderror"
                    required
                >
                @error('profile_picture')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-success" style="background-color: #0D3B2E; border-color: #0D3B2E;">
                    Simpan Foto
                </button>
            </div>
        </form>
        @if ($user->profile_picture)
            <form action="{{ route('profile.destroy') }}" method="POST" class="mt-2">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Hapus Foto Profil</button>
            </form>
        @endif
    </div>
</div>
@endsection
