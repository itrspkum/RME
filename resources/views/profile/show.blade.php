@extends('layouts.app')

@section('title', 'Profil & Keamanan Akun')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-0">Profil Pengguna &amp; Keamanan Akun</h4>
    <p class="text-muted small mb-0">Informasi akun aktif, daftar hak akses role Anda, dan pembaruan password.</p>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-person-vcard me-2 text-primary"></i>Identitas Akun
            </div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-3">
                    <tr><td class="text-muted" width="150">Nama Lengkap</td><td class="fw-semibold">{{ $user->name }}</td></tr>
                    <tr><td class="text-muted">Username</td><td><code>{{ $user->username }}</code></td></tr>
                    <tr><td class="text-muted">Email</td><td>{{ $user->email }}</td></tr>
                    <tr><td class="text-muted">Role</td><td><span class="badge bg-{{ $user->roleBadgeColor() }}">{{ $user->role?->name }}</span></td></tr>
                    <tr><td class="text-muted">Unit / Poli</td><td>{{ $user->unit_name ?? '-' }}</td></tr>
                    <tr><td class="text-muted">NIP</td><td>{{ $user->nip ?? '-' }}</td></tr>
                    <tr><td class="text-muted">SIP / STR</td><td>{{ $user->sip ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Login Terakhir</td><td>{{ $user->last_login_at?->format('d/m/Y H:i:s') ?? '-' }} ({{ $user->last_login_ip ?? '-' }})</td></tr>
                </table>

                <div class="fw-semibold small mb-2">Hak Akses Aktif:</div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach($user->allPermissionCodes() as $code)
                        <span class="badge bg-light text-dark border">{{ $code }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-shield-lock me-2 text-primary"></i>Ubah Password
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password Baru</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" required>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Password Baru
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
