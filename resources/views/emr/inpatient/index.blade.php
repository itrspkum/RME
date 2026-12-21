@extends('layouts.app')

@section('title', 'EMR Rawat Inap')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Elektronik Rekam Medis (EMR) Rawat Inap</h4>
        <p class="text-muted small mb-0">Asesmen awal rawat inap, CPPT terintegrasi, instruksi dokter, monitoring TTV berkala, pemberian obat, dan ringkasan pulang.</p>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Pasien Rawat Inap Aktif</div>
        <h4 class="fw-bold mb-0 text-success">{{ $summary['active'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Pulang Hari Ini</div>
        <h4 class="fw-bold mb-0 text-primary">{{ $summary['discharged_today'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Entri CPPT Hari Ini</div>
        <h4 class="fw-bold mb-0 text-info">{{ $summary['cppt_today'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">CPPT Belum Verifikasi DPJP</div>
        <h4 class="fw-bold mb-0 text-warning">{{ $summary['unverified_cppt'] }}</h4>
    </div></div></div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('emr.inpatient.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Cari Pasien / Encounter</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="No. RM, Nama, NIK, atau No. Encounter...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Ruangan / Bangsal</label>
                <select name="room_id" class="form-select">
                    <option value="">Semua Ruangan</option>
                    @foreach($rooms as $r)
                        <option value="{{ $r->id }}" @selected((string) $roomId === (string) $r->id)>{{ $r->name }} ({{ $r->class_name ?? 'Umum' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status Perawatan</label>
                <select name="status" class="form-select">
                    <option value="active" @selected($status === 'active')>Sedang Dirawat</option>
                    <option value="discharged" @selected($status === 'discharged')>Sudah Pulang</option>
                    <option value="all" @selected($status === 'all')>Semua</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="{{ route('emr.inpatient.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Admisi / Encounter</th>
                    <th>Pasien (No. RM)</th>
                    <th>Ruangan &amp; Kelas</th>
                    <th>DPJP</th>
                    <th>Diagnosis Masuk</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($encounters as $enc)
                    @php $ranap = $enc->inpatientRecord; @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold"><code>{{ $ranap?->admission_number ?? $enc->encounter_number }}</code></div>
                            <small class="text-muted">{{ $enc->encounter_number }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $enc->patient?->name }}</div>
                            <div><span class="badge bg-light text-dark border">RM: {{ $enc->patient?->medical_record_number }}</span></div>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $ranap?->room?->name ?? ($enc->room?->name ?? '-') }}</div>
                            <small class="text-muted">{{ $ranap?->room?->ward_name ?? ($enc->room?->ward_name ?? '') }} {{ $ranap?->room?->class_name ?? ($enc->room?->class_name ?? '') }}</small>
                        </td>
                        <td>{{ $ranap?->attendingDoctor?->name ?? ($enc->doctor?->name ?? '-') }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($ranap?->admission_diagnosis ?? '-', 45) }}</td>
                        <td>
                            @if($enc->discharged_at || $ranap?->status === 'discharged')
                                <span class="badge bg-secondary">Pulang ({{ $ranap?->discharge_condition ?? 'Selesai' }})</span>
                            @else
                                <span class="badge bg-success">Dirawat Aktif</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('emr.inpatient.show', $enc) }}" class="btn btn-sm btn-success">
                                <i class="bi bi-hospital me-1"></i> Buka EMR Ranap
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pasien rawat inap yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($encounters->hasPages())<div class="card-footer bg-white">{{ $encounters->links() }}</div>@endif
</div>
@endsection
