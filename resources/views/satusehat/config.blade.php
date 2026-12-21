@extends('layouts.app')

@section('title', 'Konfigurasi SATUSEHAT FHIR R4')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Konfigurasi &amp; Kredensial SATUSEHAT FHIR R4</h4>
        <p class="text-muted small mb-0">Pengaturan Environment Sandbox/Production, Organization ID, Client ID/Secret terenkripsi, tes koneksi OAuth2, dan Lookup IHS.</p>
    </div>
    <div class="d-flex gap-2">
        <form method="POST" action="{{ route('satusehat.test-connection') }}">
            @csrf
            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-plug me-1"></i> Uji Koneksi OAuth2</button>
        </form>
        <a href="{{ route('satusehat.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Dashboard Monitoring</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-3 mb-4">
    @foreach(['sandbox' => $sandbox, 'production' => $production] as $envKey => $cfg)
        <div class="col-lg-6">
            <form method="POST" action="{{ route('satusehat.config.update') }}" class="card h-100 {{ $activeEnv === $envKey ? 'border-primary' : '' }}">
                @csrf @method('PUT')
                <input type="hidden" name="environment" value="{{ $envKey }}">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-uppercase">{{ $envKey }} Environment</span>
                    @if($activeEnv === $envKey)
                        <span class="badge bg-primary">Aktif Digunakan</span>
                    @endif
                </div>
                <div class="card-body small">
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Organization ID Kemkes *</label>
                        <input type="text" name="organization_id" value="{{ $cfg->organization_id }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">OAuth2 Base URL *</label>
                        <input type="url" name="auth_url" value="{{ $cfg->auth_url }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">FHIR R4 Base URL *</label>
                        <input type="url" name="fhir_base_url" value="{{ $cfg->fhir_base_url }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Client ID {{ $cfg->client_id ? '(Tersimpan)' : '' }}</label>
                            <input type="password" name="client_id" class="form-control form-control-sm" placeholder="{{ $cfg->client_id ? '•••••••• (kosongkan jika tetap)' : 'Isi Client ID' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Client Secret {{ $cfg->client_secret ? '(Tersimpan)' : '' }}</label>
                            <input type="password" name="client_secret" class="form-control form-control-sm" placeholder="{{ $cfg->client_secret ? '•••••••• (kosongkan jika tetap)' : 'Isi Client Secret' }}">
                        </div>
                    </div>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="simulation_mode" value="1" id="sim_{{ $envKey }}" @checked($cfg->simulation_mode)>
                        <label class="form-check-label fw-semibold" for="sim_{{ $envKey }}">Mode Simulasi / Dry-Run Lokal (tanpa panggilan HTTP live)</label>
                    </div>
                </div>
                <div class="card-footer bg-white text-end">
                    <button type="submit" class="btn btn-primary btn-sm">Simpan &amp; Aktifkan {{ strtoupper($envKey) }}</button>
                </div>
            </form>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-bold small">Lookup IHS Number Pasien (berdasarkan NIK)</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead><tr><th>No. RM</th><th>Nama Pasien</th><th>IHS Number</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @foreach($patients as $p)
                            <tr>
                                <td><code>{{ $p->medical_record_number }}</code></td>
                                <td>{{ $p->name }}</td>
                                <td><code>{{ $p->ihs_number ?? '-' }}</code></td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('satusehat.patients.lookup-ihs', $p) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Sync IHS</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-bold small">Lookup IHS Number Dokter / Practitioner</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead><tr><th>Kode</th><th>Nama Dokter</th><th>IHS Number</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @foreach($doctors as $d)
                            <tr>
                                <td><code>{{ $d->code }}</code></td>
                                <td>{{ $d->name }}</td>
                                <td><code>{{ $d->ihs_number ?? '-' }}</code></td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('satusehat.doctors.lookup-ihs', $d) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Sync IHS</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
