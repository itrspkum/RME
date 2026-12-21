@extends('layouts.app')

@section('title', 'Detail Kunjungan Pasien')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Detail Kunjungan: {{ $encounter->encounter_number }}</h4>
        <p class="text-muted small mb-0">No. RM: {{ $encounter->patient?->medical_record_number }} &bull; {{ $encounter->patient?->name }}</p>
    </div>
    <a href="{{ route('management.reports.patients.index') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Laporan</a>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Informasi Kunjungan &amp; Pasien</div>
            <div class="card-body small">
                <table class="table table-sm mb-0">
                    <tr><th style="width:38%">Nama Pasien</th><td>{{ $encounter->patient?->name ?? '-' }}</td></tr>
                    <tr><th>Nomor Rekam Medis</th><td>{{ $encounter->patient?->medical_record_number ?? '-' }}</td></tr>
                    <tr><th>Jenis Layanan</th><td>{{ $encounter->encounter_type->label() }}</td></tr>
                    <tr><th>Poliklinik / Unit</th><td>{{ $encounter->polyclinic?->name ?? '-' }}</td></tr>
                    <tr><th>Dokter Pemeriksa</th><td>{{ $encounter->doctor?->name ?? '-' }}</td></tr>
                    <tr><th>Cara Bayar</th><td>{{ $encounter->registration?->payment_type ?? '-' }}</td></tr>
                    <tr><th>Sumber Rujukan</th><td>{{ $encounter->registration?->referral_source ?? '-' }}</td></tr>
                    <tr><th>Waktu Datang</th><td>{{ ($encounter->arrived_at ?? $encounter->created_at)?->format('d/m/Y H:i') }}</td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Diagnosis, Resep &amp; Penunjang</div>
            <div class="card-body small">
                <div class="fw-semibold mb-1">Diagnosis (ICD-10):</div>
                <ul class="mb-2">
                    @forelse($encounter->diagnosisDetails as $d)
                        <li><strong>{{ $d->icd10_code }}</strong> — {{ $d->icd10_name }} ({{ $d->diagnosis_type }})</li>
                    @empty
                        <li class="text-muted">Belum ada diagnosis tercatat.</li>
                    @endforelse
                </ul>
                <div class="fw-semibold mb-1">Resep Obat ({{ $encounter->prescriptions->count() }}):</div>
                <ul class="mb-2">
                    @forelse($encounter->prescriptions->flatMap->details as $pd)
                        <li>{{ $pd->medication_name }} — {{ $pd->quantity }} ({{ $pd->frequency }})</li>
                    @empty
                        <li class="text-muted">Tidak ada resep obat.</li>
                    @endforelse
                </ul>
                <div class="fw-semibold mb-1">Order Lab ({{ $encounter->laboratoryOrders->count() }}) &amp; Radiologi ({{ $encounter->radiologyOrders->count() }})</div>
            </div>
        </div>
    </div>
</div>
@endsection
