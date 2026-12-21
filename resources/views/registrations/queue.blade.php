@extends('layouts.app')

@section('title', 'Papan Antrean Poliklinik')

@section('content')
@php $canManage = auth()->user()->hasPermission('registration.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Papan Antrean Poliklinik &amp; IGD</h4>
        <p class="text-muted small mb-0">Pemantauan antrean real-time per unit pelayanan untuk tanggal {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}.</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <form method="GET" action="{{ route('registrations.queue') }}" class="d-flex gap-2">
            <input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm">
            <button type="submit" class="btn btn-sm btn-outline-primary">Lihat</button>
        </form>
        <a href="{{ route('registrations.index', ['date' => $date]) }}" class="btn btn-sm btn-outline-secondary">Data Kunjungan</a>
    </div>
</div>

<div class="row g-3">
    @foreach($board as $unit)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0">{{ $unit['polyclinic']->name }}</h6>
                        <small class="text-muted">{{ $unit['polyclinic']->code }} &bull; Kuota: {{ $unit['polyclinic']->daily_quota }}</small>
                    </div>
                    <span class="badge bg-warning-subtle text-dark">{{ $unit['waiting_count'] }} menunggu</span>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3 text-center">
                        <div class="col-6">
                            <div class="p-2 rounded bg-primary-subtle">
                                <div class="text-muted" style="font-size: 0.72rem;">SEDANG DILAYANI</div>
                                <div class="fw-bold fs-5 text-primary">{{ $unit['serving']?->queue_code ?? '-' }}</div>
                                <small class="text-truncate d-block">{{ $unit['serving']?->patient?->name ?? 'Kosong' }}</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded bg-light border">
                                <div class="text-muted" style="font-size: 0.72rem;">ANTRIAN BERIKUTNYA</div>
                                <div class="fw-bold fs-5 text-dark">{{ $unit['next_waiting']?->queue_code ?? '-' }}</div>
                                <small class="text-truncate d-block">{{ $unit['next_waiting']?->patient?->name ?? 'Tidak ada' }}</small>
                            </div>
                        </div>
                    </div>

                    @if($canManage && ($unit['next_waiting'] || $unit['serving']))
                        <div class="d-flex gap-2 mb-3">
                            @if($unit['next_waiting'])
                                <form method="POST" action="{{ route('registrations.status.update', $unit['next_waiting']) }}" class="flex-fill">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="in_progress">
                                    <button type="submit" class="btn btn-sm btn-primary w-100">
                                        <i class="bi bi-megaphone me-1"></i> Panggil {{ $unit['next_waiting']->queue_code }}
                                    </button>
                                </form>
                            @endif
                            @if($unit['serving'])
                                <form method="POST" action="{{ route('registrations.status.update', $unit['serving']) }}" class="flex-fill">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="finished">
                                    <button type="submit" class="btn btn-sm btn-success w-100">
                                        <i class="bi bi-check2 me-1"></i> Selesai {{ $unit['serving']->queue_code }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    <div class="small">
                        <div class="fw-semibold text-muted mb-1">Daftar Antrean ({{ $unit['items']->count() }})</div>
                        <div class="list-group list-group-flush" style="max-height: 170px; overflow-y: auto;">
                            @forelse($unit['items'] as $row)
                                <div class="list-group-item px-0 py-1 d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="fw-semibold">{{ $row->queue_code }}</span>
                                        <span class="text-muted">— {{ $row->patient?->name }}</span>
                                    </div>
                                    <span class="badge bg-{{ $row->status->badgeColor() }}">{{ $row->status->label() }}</span>
                                </div>
                            @empty
                                <div class="text-muted py-2">Belum ada antrean pada poli ini.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
