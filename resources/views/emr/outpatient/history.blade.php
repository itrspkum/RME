@extends('layouts.app')

@section('title', 'Riwayat Rekam Medis Pasien')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Riwayat Rekam Medis Pasien</h4>
        <p class="text-muted small mb-0">
            <span class="badge bg-primary me-1">{{ $patient->medical_record_number }}</span>
            <strong>{{ $patient->name }}</strong> &bull; {{ $patient->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} &bull; {{ $patient->age_text }}
        </p>
    </div>
    <a href="{{ route('emr.outpatient.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke EMR Rawat Jalan
    </a>
</div>

@if($patient->allergy_notes)
    <div class="alert alert-danger small py-2">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Alergi Tercatat:</strong> {{ $patient->allergy_notes }}
    </div>
@endif

@forelse($records as $rec)
    <div class="card mb-3">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="badge bg-primary-subtle text-primary me-1">{{ $rec->record_number }}</span>
                <strong>{{ $rec->created_at?->format('d/m/Y H:i') }}</strong>
                <span class="text-muted small">&bull; {{ $rec->polyclinic?->name ?? '-' }} &bull; {{ $rec->doctor?->name ?? '-' }}</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if($rec->is_signed)
                    <span class="badge bg-success"><i class="bi bi-patch-check-fill me-1"></i> TTE Sah ({{ $rec->signedBy?->name }})</span>
                @else
                    <span class="badge bg-warning text-dark">Draft</span>
                @endif
                <a href="{{ route('emr.outpatient.show', $rec->encounter_id) }}" class="btn btn-sm btn-outline-primary">Buka</a>
            </div>
        </div>
        <div class="card-body small">
            <div class="row g-3">
                <div class="col-md-6">
                    <div><strong>Keluhan Utama:</strong> {{ $rec->anamnesis?->chief_complaint ?? '-' }}</div>
                    <div class="mt-1"><strong>RPS:</strong> {{ $rec->anamnesis?->history_of_present_illness ?? '-' }}</div>
                    @if($rec->latestVitalSign)
                        <div class="mt-2 p-2 bg-light rounded">
                            <strong>TTV:</strong>
                            TD {{ $rec->latestVitalSign->blood_pressure_text }},
                            Nadi {{ $rec->latestVitalSign->heart_rate ?? '-' }} x/m,
                            Suhu {{ $rec->latestVitalSign->temperature ?? '-' }} &deg;C,
                            SpO2 {{ $rec->latestVitalSign->spo2 ?? '-' }}%,
                            IMT {{ $rec->latestVitalSign->bmi ?? '-' }}
                        </div>
                    @endif
                </div>
                <div class="col-md-6">
                    <div><strong>S:</strong> {{ $rec->soap_subjective ?? '-' }}</div>
                    <div><strong>O:</strong> {{ $rec->soap_objective ?? '-' }}</div>
                    <div><strong>A:</strong> {{ $rec->soap_assessment ?? '-' }}</div>
                    <div><strong>P:</strong> {{ $rec->soap_planning ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="card">
        <div class="card-body text-center text-muted py-4">Belum ada riwayat rekam medis untuk pasien ini.</div>
    </div>
@endforelse

@if($records->hasPages())
    <div>{{ $records->links() }}</div>
@endif
@endsection
