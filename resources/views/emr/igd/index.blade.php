@extends('layouts.app')

@section('title', 'EMR IGD & Triase')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Elektronik Rekam Medis (EMR) IGD &amp; Triase</h4>
        <p class="text-muted small mb-0">Pemilahan prioritas gawat darurat (Triase Merah/Kuning/Hijau/Hitam), penilaian awal ABC, observasi darurat, dan tindak lanjut pasien.</p>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Total Pasien IGD</div>
        <h4 class="fw-bold mb-0 text-primary">{{ $summary['total'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-4 col-xl"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Sedang Ditangani</div>
        <h4 class="fw-bold mb-0 text-info">{{ $summary['active'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-4 col-xl"><div class="card h-100 border-danger border-opacity-25"><div class="card-body py-2 px-3">
        <div class="text-muted small">Triase Merah (P1)</div>
        <h4 class="fw-bold mb-0 text-danger">{{ $summary['merah'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-6 col-xl"><div class="card h-100 border-warning border-opacity-25"><div class="card-body py-2 px-3">
        <div class="text-muted small">Triase Kuning (P2)</div>
        <h4 class="fw-bold mb-0 text-warning">{{ $summary['kuning'] }}</h4>
    </div></div></div>
    <div class="col-12 col-md-6 col-xl"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Selesai / Tindak Lanjut</div>
        <h4 class="fw-bold mb-0 text-success">{{ $summary['finished'] }}</h4>
    </div></div></div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('emr.igd.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Tanggal</label>
                <input type="date" name="date" value="{{ $date }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Cari Pasien / Encounter</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="No. RM, Nama, NIK, atau No. Encounter...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Prioritas Triase</label>
                <select name="triage_level" class="form-select">
                    <option value="">Semua Triase</option>
                    @foreach(\App\Enums\TriageLevel::cases() as $tl)
                        <option value="{{ $tl->value }}" @selected($triageLevel === $tl->value)>{{ $tl->shortLabel() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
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
                <a href="{{ route('emr.igd.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Encounter</th>
                    <th>Pasien (No. RM)</th>
                    <th>Triase</th>
                    <th>Keluhan Utama</th>
                    <th>Dokter / Ruang IGD</th>
                    <th>Tindak Lanjut &amp; Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($encounters as $enc)
                    <tr>
                        <td>
                            <div class="fw-semibold"><code>{{ $enc->encounter_number }}</code></div>
                            <small class="text-muted">{{ $enc->registration?->registration_number }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $enc->patient?->name }}</div>
                            <div>
                                <span class="badge bg-light text-dark border">RM: {{ $enc->patient?->medical_record_number }}</span>
                                <span class="text-muted">{{ $enc->patient?->gender }} &bull; {{ $enc->patient?->age_text }}</span>
                            </div>
                        </td>
                        <td>
                            @if($enc->igdTriage)
                                <span class="badge bg-{{ $enc->igdTriage->triage_level->badgeColor() }}">
                                    {{ $enc->igdTriage->triage_level->shortLabel() }}
                                </span>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $enc->igdTriage->arrival_mode }}</div>
                            @else
                                <span class="badge bg-light text-secondary border">Belum Triase</span>
                            @endif
                        </td>
                        <td>{{ \Illuminate\Support\Str::limit($enc->igdTriage?->chief_complaint ?? $enc->registration?->chief_complaint_initial ?? '-', 45) }}</td>
                        <td>
                            <div>{{ $enc->doctor?->name ?? 'Dokter Jaga IGD' }}</div>
                            <small class="text-muted">{{ $enc->room?->name ?? '-' }}</small>
                        </td>
                        <td>
                            <span class="badge bg-{{ $enc->status->badgeColor() }}">{{ $enc->status->label() }}</span>
                            @if($enc->igdTriage?->disposition)
                                <div class="text-primary fw-medium mt-1" style="font-size: 0.74rem;">
                                    {{ $enc->igdTriage->disposition->label() }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('emr.igd.show', $enc) }}" class="btn btn-sm btn-danger">
                                <i class="bi bi-ambulance me-1"></i> Buka EMR IGD
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada kunjungan IGD pada tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($encounters->hasPages())<div class="card-footer bg-white">{{ $encounters->links() }}</div>@endif
</div>
@endsection
