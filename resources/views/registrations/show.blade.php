@extends('layouts.app')

@section('title', 'Ringkasan Kunjungan & Antrean')

@push('styles')
<style>
@media print {
    .simrs-sidebar, .simrs-topbar, .simrs-footer, .no-print {
        display: none !important;
    }
    .simrs-content {
        padding: 0 !important;
    }
    .card {
        border: 1px solid #000 !important;
        box-shadow: none !important;
    }
}
</style>
@endpush

@section('content')
@php
    $hospitalName = \App\Models\HospitalSetting::getValue('hospital_name', 'RS PKU Muhammadiyah Pamotan');
    $hospitalAddress = \App\Models\HospitalSetting::getValue('hospital_address', 'Jl. Kesehatan Raya No. 100');
    $hospitalPhone = \App\Models\HospitalSetting::getValue('hospital_phone', '(021) 555-0199');
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h4 class="fw-bold mb-0">Ringkasan Kunjungan &amp; Bukti Antrean</h4>
        <p class="text-muted small mb-0">Nomor Registrasi: <code>{{ $registration->registration_number }}</code> &bull; Encounter: <code>{{ $registration->encounter?->encounter_number ?? '-' }}</code></p>
    </div>
    <div class="d-flex gap-2">
        @if($registration->encounter && $registration->service_type === \App\Enums\EncounterType::RAWAT_JALAN && auth()->user()->hasPermission('emr.outpatient.view'))
            <a href="{{ route('emr.outpatient.show', $registration->encounter) }}" class="btn btn-info text-white">
                <i class="bi bi-clipboard2-pulse me-1"></i> Buka EMR Rawat Jalan
            </a>
        @elseif($registration->encounter && $registration->service_type === \App\Enums\EncounterType::IGD && auth()->user()->hasPermission('emr.igd.view'))
            <a href="{{ route('emr.igd.show', $registration->encounter) }}" class="btn btn-danger text-white">
                <i class="bi bi-ambulance me-1"></i> Buka EMR IGD
            </a>
        @elseif($registration->encounter && $registration->service_type === \App\Enums\EncounterType::RAWAT_INAP && auth()->user()->hasPermission('emr.inpatient.view'))
            <a href="{{ route('emr.inpatient.show', $registration->encounter) }}" class="btn btn-success text-white">
                <i class="bi bi-hospital me-1"></i> Buka EMR Rawat Inap
            </a>
        @endif
        <a href="{{ route('registrations.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Daftar Kunjungan
        </a>
        @if(auth()->user()->hasPermission('registration.manage'))
            <a href="{{ route('registrations.create') }}" class="btn btn-outline-primary">
                <i class="bi bi-plus-lg me-1"></i> Daftar Baru
            </a>
        @endif
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Bukti / Kartu Antrean
        </button>
    </div>
</div>

<div class="row g-3">
    <!-- Queue Slip Card -->
    <div class="col-lg-4">
        <div class="card text-center h-100">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="fw-bold text-primary">{{ $hospitalName }}</div>
                    <small class="text-muted d-block mb-3">{{ $hospitalAddress }} &bull; {{ $hospitalPhone }}</small>
                    <hr>
                    <div class="text-uppercase text-muted small fw-bold">Nomor Antrean</div>
                    <div class="display-5 fw-bold text-primary my-2">
                        {{ $registration->queue_code ?? 'NON-POLI' }}
                    </div>
                    <span class="badge bg-{{ $registration->service_type->badgeColor() }} mb-3">
                        {{ $registration->service_type->label() }}
                    </span>
                    <div class="fw-semibold fs-6">{{ $registration->polyclinic?->name ?? 'Unit Pelayanan' }}</div>
                    <div class="text-muted small">{{ $registration->doctor?->name ?? 'Dokter Jaga' }}</div>
                </div>

                <div class="mt-4 pt-3 border-top text-start small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">No. Rekam Medis:</span>
                        <strong class="fs-6">{{ $registration->patient?->medical_record_number }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Nama Pasien:</span>
                        <strong>{{ $registration->patient?->name }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Tanggal:</span>
                        <span>{{ $registration->registration_date?->format('d/m/Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Penjamin:</span>
                        <span>{{ $registration->payment_type }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Visit Detail Card -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Detail Kunjungan &amp; Identitas Pasien</span>
                <span class="badge bg-{{ $registration->status->badgeColor() }}">{{ $registration->status->label() }}</span>
            </div>
            <div class="card-body small">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary border-bottom pb-1">Identitas Pasien</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td class="text-muted" style="width: 135px;">No. Rekam Medis</td><td><span class="badge bg-primary">{{ $registration->patient?->medical_record_number }}</span></td></tr>
                            <tr><td class="text-muted">Nama Lengkap</td><td class="fw-semibold">{{ $registration->patient?->name }}</td></tr>
                            <tr><td class="text-muted">NIK</td><td><code>{{ $registration->patient?->masked_nik ?? '-' }}</code></td></tr>
                            <tr><td class="text-muted">Tgl Lahir / Umur</td><td>{{ $registration->patient?->birth_date?->format('d/m/Y') }} ({{ $registration->patient?->age_text }})</td></tr>
                            <tr><td class="text-muted">Jenis Kelamin</td><td>{{ $registration->patient?->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                            <tr><td class="text-muted">Telepon</td><td>{{ $registration->patient?->phone ?? '-' }}</td></tr>
                            <tr><td class="text-muted">Alamat</td><td>{{ $registration->patient?->address ?? '-' }}</td></tr>
                        </table>
                    </div>

                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary border-bottom pb-1">Informasi Kunjungan</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td class="text-muted" style="width: 135px;">No. Registrasi</td><td><code>{{ $registration->registration_number }}</code></td></tr>
                            <tr><td class="text-muted">No. Encounter</td><td><code>{{ $registration->encounter?->encounter_number ?? '-' }}</code></td></tr>
                            <tr><td class="text-muted">Jenis Kunjungan</td><td>{{ ucfirst($registration->visit_type) }} ({{ $registration->service_type->label() }})</td></tr>
                            <tr><td class="text-muted">Poliklinik</td><td>{{ $registration->polyclinic?->name ?? '-' }}</td></tr>
                            <tr><td class="text-muted">Dokter</td><td>{{ $registration->doctor?->name ?? '-' }}</td></tr>
                            <tr><td class="text-muted">Ruangan</td><td>{{ $registration->room?->name ?? '-' }}</td></tr>
                            <tr><td class="text-muted">Pembayaran / SEP</td><td>{{ $registration->payment_type }} {{ $registration->sep_number ? "({$registration->sep_number})" : '' }}</td></tr>
                            <tr><td class="text-muted">Petugas Loket</td><td>{{ $registration->registeredBy?->name ?? '-' }}</td></tr>
                        </table>
                    </div>

                    @if($registration->chief_complaint_initial || $registration->patient?->allergy_notes)
                        <div class="col-12">
                            <div class="p-3 bg-light rounded border">
                                <div class="mb-1"><strong>Keluhan Awal:</strong> {{ $registration->chief_complaint_initial ?? '-' }}</div>
                                @if($registration->patient?->allergy_notes)
                                    <div class="text-danger"><strong>Catatan Alergi:</strong> {{ $registration->patient->allergy_notes }}</div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
