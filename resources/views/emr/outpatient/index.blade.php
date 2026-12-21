@extends('layouts.app')

@section('title', 'EMR Rawat Jalan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Elektronik Rekam Medis (EMR) Rawat Jalan</h4>
        <p class="text-muted small mb-0">Daftar pasien poliklinik, asesmen awal keperawatan (TTV/Anamnesis), pemeriksaan fisik, SOAP dokter, dan tanda tangan elektronik.</p>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Total Rawat Jalan</div>
            <h4 class="fw-bold mb-0 text-primary">{{ $summary['total'] }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Menunggu Periksa</div>
            <h4 class="fw-bold mb-0 text-warning">{{ $summary['waiting'] }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Sedang Dilayani</div>
            <h4 class="fw-bold mb-0 text-info">{{ $summary['in_progress'] }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Kunjungan Selesai</div>
            <h4 class="fw-bold mb-0 text-success">{{ $summary['finished'] }}</h4>
        </div></div>
    </div>
    <div class="col-12 col-md-6 col-xl">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">EMR Ter-TTE (Signed)</div>
            <h4 class="fw-bold mb-0 text-dark">{{ $summary['signed'] }}</h4>
        </div></div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('emr.outpatient.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Tanggal</label>
                <input type="date" name="date" value="{{ $date }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Cari Pasien / Encounter</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="No. RM, Nama, NIK, atau No. Encounter...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Poliklinik</label>
                <select name="polyclinic_id" class="form-select">
                    <option value="">Semua Poli</option>
                    @foreach($polyclinics as $poli)
                        <option value="{{ $poli->id }}" @selected((string) $polyclinicId === (string) $poli->id)>{{ $poli->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Dokter</label>
                <select name="doctor_id" class="form-select">
                    <option value="">Semua Dokter</option>
                    @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}" @selected((string) $doctorId === (string) $doc->id)>{{ $doc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    @foreach(\App\Enums\EncounterStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected($status === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="{{ route('emr.outpatient.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Antrean / Encounter</th>
                    <th>Pasien (No. RM)</th>
                    <th>Poliklinik &amp; Dokter</th>
                    <th>Keluhan Awal</th>
                    <th>Status Kunjungan</th>
                    <th>Status RME</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($encounters as $enc)
                    <tr>
                        <td>
                            @if($enc->registration?->queue_code)
                                <span class="badge bg-primary mb-1">{{ $enc->registration->queue_code }}</span>
                            @endif
                            <div class="fw-semibold"><code>{{ $enc->encounter_number }}</code></div>
                            <small class="text-muted">{{ $enc->registration?->registration_number }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $enc->patient?->name }}</div>
                            <div>
                                <span class="badge bg-light text-dark border">RM: {{ $enc->patient?->medical_record_number }}</span>
                                <span class="text-muted">{{ $enc->patient?->gender }} &bull; {{ $enc->patient?->age_text }}</span>
                            </div>
                            @if($enc->patient?->allergy_notes)
                                <div class="text-danger" style="font-size: 0.74rem;"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $enc->patient->allergy_notes }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-medium">{{ $enc->polyclinic?->name ?? '-' }}</div>
                            <small class="text-muted">{{ $enc->doctor?->name ?? 'Belum ditentukan' }}</small>
                        </td>
                        <td>{{ \Illuminate\Support\Str::limit($enc->registration?->chief_complaint_initial ?? '-', 45) }}</td>
                        <td>
                            <span class="badge bg-{{ $enc->status->badgeColor() }}">{{ $enc->status->label() }}</span>
                        </td>
                        <td>
                            @if($enc->medicalRecord?->is_signed)
                                <span class="badge bg-success"><i class="bi bi-patch-check-fill me-1"></i>Ditandatangani (TTE)</span>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $enc->medicalRecord->record_number }}</div>
                            @elseif($enc->medicalRecord)
                                <span class="badge bg-info text-dark">Draft / Terisi</span>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $enc->medicalRecord->record_number }}</div>
                            @else
                                <span class="badge bg-light text-secondary border">Belum Diisi</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('emr.outpatient.history', $enc->patient) }}" class="btn btn-sm btn-outline-secondary" title="Riwayat Rekam Medis">
                                <i class="bi bi-clock-history"></i>
                            </a>
                            <a href="{{ route('emr.outpatient.show', $enc) }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-clipboard2-pulse me-1"></i> {{ $enc->medicalRecord?->is_signed ? 'Lihat RME' : 'Isi RME' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada pasien rawat jalan pada tanggal ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($encounters->hasPages())
        <div class="card-footer bg-white">{{ $encounters->links() }}</div>
    @endif
</div>
@endsection
