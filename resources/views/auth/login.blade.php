@extends('layouts.guest')

@section('title', 'Masuk Sistem EMR')

@section('content')
@php
    $hospitalName = \App\Models\HospitalSetting::getValue('hospital_name', 'RS PKU Muhammadiyah Pamotan');
@endphp
<div class="login-shell">
    <div class="card login-card">
        <div class="row g-0">
            <div class="col-lg-5 login-hero d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-4">
                        <div class="simrs-brand-icon">
                            <i class="bi bi-hospital"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">SIMRS EMR</h5>
                            <small class="text-white-50">Electronic Medical Record</small>
                        </div>
                    </div>

                    <h3 class="fw-bold mb-3">{{ $hospitalName }}</h3>
                    <p class="text-white-50 small mb-4">
                        Sistem Rekam Medis Elektronik terpadu untuk pelayanan Rawat Jalan, Rawat Inap, IGD, Penunjang Medis, serta siap terintegrasi dengan SATUSEHAT FHIR R4 Kemenkes RI.
                    </p>

                    <div class="d-flex flex-column gap-2 small">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-shield-check text-info"></i>
                            <span>Role-Based Access Control (8 Peran Klinis &amp; Admin)</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-journal-check text-info"></i>
                            <span>Audit Trail &amp; Session Timeout Otomatis</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-cloud-arrow-up text-info"></i>
                            <span>Standar Interoperabilitas FHIR R4</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-top border-light border-opacity-25 small text-white-50">
                    Infrastruktur Server Lokal Rumah Sakit &bull; Aman &amp; Terenkripsi
                </div>
            </div>

            <div class="col-lg-7 bg-white p-4 p-lg-5">
                <h4 class="fw-bold text-primary mb-1">Masuk ke SIMRS EMR</h4>
                <p class="text-muted small mb-4">Gunakan username atau email resmi rumah sakit Anda.</p>

                @if(session('success'))
                    <div class="alert alert-success py-2 small">{{ session('success') }}</div>
                @endif
                @if(session('warning'))
                    <div class="alert alert-warning py-2 small">{{ session('warning') }}</div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="identity" class="form-label fw-semibold small">Username atau Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                            <input
                                type="text"
                                id="identity"
                                name="identity"
                                value="{{ old('identity') }}"
                                class="form-control @error('identity') is-invalid @enderror"
                                placeholder="contoh: admin atau dr.hendra"
                                autofocus
                                required
                            >
                            @error('identity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold small">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Masukkan password"
                                required
                            >
                            <button class="btn btn-outline-secondary" type="button" id="toggleLoginPassword" title="Tampilkan password">
                                <i class="bi bi-eye"></i>
                            </button>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                            <label class="form-check-label small" for="remember">Ingat sesi saya</label>
                        </div>
                        <span class="small text-muted">Idle timeout: {{ config('session.lifetime') }} menit</span>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sistem
                    </button>
                </form>

                @if(app()->isLocal())
                    <div class="mt-4 p-3 rounded bg-light border small">
                        <div class="fw-semibold text-secondary mb-2">
                            <i class="bi bi-info-circle me-1"></i> Akun Uji Coba Lokal (Password: <code>Password123!</code>)
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-outline-primary btn-sm quick-fill-btn" data-identity="admin">admin</button>
                            <button type="button" class="btn btn-outline-success btn-sm quick-fill-btn" data-identity="dr.hendra">dr.hendra</button>
                            <button type="button" class="btn btn-outline-info btn-sm quick-fill-btn" data-identity="ns.siti">ns.siti</button>
                            <button type="button" class="btn btn-outline-warning btn-sm quick-fill-btn" data-identity="admisi.rina">admisi.rina</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm quick-fill-btn" data-identity="apt.budi">apt.budi</button>
                            <button type="button" class="btn btn-outline-dark btn-sm quick-fill-btn" data-identity="lab.dewi">lab.dewi</button>
                            <button type="button" class="btn btn-outline-primary btn-sm quick-fill-btn" data-identity="rad.agus">rad.agus</button>
                            <button type="button" class="btn btn-outline-info btn-sm quick-fill-btn" data-identity="casemix.nadia">casemix.nadia</button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('toggleLoginPassword');
    const passwordInput = document.getElementById('password');
    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', () => {
            const isPass = passwordInput.type === 'password';
            passwordInput.type = isPass ? 'text' : 'password';
            toggleBtn.innerHTML = isPass ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
    }

    document.querySelectorAll('.quick-fill-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('identity').value = btn.dataset.identity;
            document.getElementById('password').value = 'Password123!';
        });
    });
});
</script>
@endpush
