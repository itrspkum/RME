@extends('layouts.app')

@section('title', 'Pendaftaran & Kunjungan Pasien')

@section('content')
@php
    $canManage = auth()->user()->hasPermission('registration.manage');
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Pendaftaran &amp; Kunjungan Pasien</h4>
        <p class="text-muted small mb-0">Registrasi pasien baru/lama, pembuatan nomor kunjungan, encounter, dan antrean poliklinik.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('registrations.queue') }}" class="btn btn-outline-primary">
            <i class="bi bi-megaphone me-1"></i> Papan Antrean
        </a>
        @if($canManage)
            <a href="{{ route('registrations.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus me-1"></i> Daftar Kunjungan Baru
            </a>
        @endif
    </div>
</div>

<!-- Summary KPIs -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Total Tanggal Ini</div>
            <h4 class="fw-bold mb-0 text-primary">{{ $summary['total_today'] }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Rawat Jalan</div>
            <h4 class="fw-bold mb-0 text-info">{{ $summary['rawat_jalan'] }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">IGD</div>
            <h4 class="fw-bold mb-0 text-danger">{{ $summary['igd'] }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Rawat Inap</div>
            <h4 class="fw-bold mb-0 text-success">{{ $summary['rawat_inap'] }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Menunggu</div>
            <h4 class="fw-bold mb-0 text-warning">{{ $summary['waiting'] }}</h4>
        </div></div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card h-100"><div class="card-body py-2 px-3">
            <div class="text-muted small">Selesai</div>
            <h4 class="fw-bold mb-0 text-secondary">{{ $summary['finished'] }}</h4>
        </div></div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('registrations.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Tanggal</label>
                <input type="date" name="date" value="{{ $date }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Cari Pasien / No. Reg</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="No. RM, Nama, NIK, Antrean...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Layanan</label>
                <select name="service_type" class="form-select">
                    <option value="">Semua Layanan</option>
                    @foreach(\App\Enums\EncounterType::cases() as $type)
                        <option value="{{ $type->value }}" @selected($serviceType === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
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
                <a href="{{ route('registrations.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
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
                    <th>Antrean / No. Reg</th>
                    <th>Pasien (No. RM)</th>
                    <th>Layanan &amp; Poli</th>
                    <th>Dokter Tujuan</th>
                    <th>Penjamin</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registrations as $reg)
                    <tr>
                        <td>
                            @if($reg->queue_code)
                                <span class="badge bg-primary fs-6 mb-1">{{ $reg->queue_code }}</span>
                            @endif
                            <div class="fw-semibold"><code>{{ $reg->registration_number }}</code></div>
                            <div class="text-muted">{{ $reg->encounter?->encounter_number ?? '-' }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $reg->patient?->name }}</div>
                            <div>
                                <span class="badge bg-light text-dark border">RM: {{ $reg->patient?->medical_record_number }}</span>
                                <span class="badge bg-{{ $reg->visit_type === 'baru' ? 'info' : 'secondary' }}-subtle text-dark">{{ ucfirst($reg->visit_type) }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-{{ $reg->service_type->badgeColor() }}-subtle text-{{ $reg->service_type->badgeColor() === 'info' ? 'primary' : $reg->service_type->badgeColor() }}">
                                {{ $reg->service_type->label() }}
                            </span>
                            <div class="fw-medium mt-1">{{ $reg->polyclinic?->name ?? '-' }}</div>
                            @if($reg->room)
                                <small class="text-muted">{{ $reg->room->name }}</small>
                            @endif
                        </td>
                        <td>
                            <div>{{ $reg->doctor?->name ?? '-' }}</div>
                            <small class="text-muted">{{ $reg->doctor?->specialization ?? '' }}</small>
                        </td>
                        <td>
                            <span class="badge {{ $reg->payment_type === 'BPJS' ? 'bg-success' : 'bg-secondary' }}">{{ $reg->payment_type }}</span>
                            @if($reg->sep_number)
                                <div class="text-muted mt-1">SEP: {{ $reg->sep_number }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $reg->status->badgeColor() }}">{{ $reg->status->label() }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            @if($reg->encounter && $reg->service_type === \App\Enums\EncounterType::RAWAT_JALAN && auth()->user()->hasPermission('emr.outpatient.view'))
                                <a href="{{ route('emr.outpatient.show', $reg->encounter) }}" class="btn btn-sm btn-outline-info" title="Buka EMR Rawat Jalan">
                                    <i class="bi bi-clipboard2-pulse"></i>
                                </a>
                            @elseif($reg->encounter && $reg->service_type === \App\Enums\EncounterType::IGD && auth()->user()->hasPermission('emr.igd.view'))
                                <a href="{{ route('emr.igd.show', $reg->encounter) }}" class="btn btn-sm btn-outline-danger" title="Buka EMR IGD">
                                    <i class="bi bi-ambulance"></i>
                                </a>
                            @elseif($reg->encounter && $reg->service_type === \App\Enums\EncounterType::RAWAT_INAP && auth()->user()->hasPermission('emr.inpatient.view'))
                                <a href="{{ route('emr.inpatient.show', $reg->encounter) }}" class="btn btn-sm btn-outline-success" title="Buka EMR Rawat Inap">
                                    <i class="bi bi-hospital"></i>
                                </a>
                            @endif
                            <a href="{{ route('registrations.show', $reg) }}" class="btn btn-sm btn-outline-secondary" title="Ringkasan & Cetak">
                                <i class="bi bi-printer"></i>
                            </a>
                            @if($canManage)
                                @if($reg->status === \App\Enums\EncounterStatus::ARRIVED)
                                    <form method="POST" action="{{ route('registrations.status.update', $reg) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="in_progress">
                                        <button type="submit" class="btn btn-sm btn-outline-primary" title="Panggil / Mulai Dilayani">
                                            <i class="bi bi-play-fill"></i>
                                        </button>
                                    </form>
                                @endif
                                @if(in_array($reg->status, [\App\Enums\EncounterStatus::ARRIVED, \App\Enums\EncounterStatus::IN_PROGRESS], true))
                                    <form method="POST" action="{{ route('registrations.status.update', $reg) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="finished">
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Tandai Selesai">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('registrations.status.update', $reg) }}" class="d-inline" onsubmit="return confirm('Batalkan kunjungan {{ $reg->registration_number }}?');">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Batalkan">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data kunjungan pada tanggal ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($registrations->hasPages())
        <div class="card-footer bg-white">{{ $registrations->links() }}</div>
    @endif
</div>
@endsection
