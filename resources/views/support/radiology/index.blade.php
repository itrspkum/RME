@extends('layouts.app')

@section('title', 'Instalasi Radiologi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Instalasi Radiologi &amp; Pencitraan Diagnostik</h4>
        <p class="text-muted small mb-0">Penerimaan order radiologi (X-Ray, USG, CT-Scan, MRI, EKG) dan pengisian laporan expertise dokter radiologi.</p>
    </div>
    <a href="{{ route('master.radiology-tests.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-radioactive me-1"></i> Master Pemeriksaan Radiologi</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Order Masuk</div><h4 class="fw-bold mb-0 text-warning">{{ $summary['ordered'] }}</h4>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Sedang Pemeriksaan</div><h4 class="fw-bold mb-0 text-info">{{ $summary['in_progress'] }}</h4>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Expertise Selesai Hari Ini</div><h4 class="fw-bold mb-0 text-success">{{ $summary['completed_today'] }}</h4>
    </div></div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" action="{{ route('support.radiology.index') }}" class="row g-2">
        <div class="col-md-7"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari No. Order Radiologi, No. RM, atau Nama Pasien..."></div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach(['ordered' => 'Order Masuk', 'in_progress' => 'Sedang Pemeriksaan', 'completed' => 'Selesai'] as $k => $v)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Filter</button><a href="{{ route('support.radiology.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>No. Order &amp; Prioritas</th><th>Pasien (No. RM)</th><th>Dokter Pengirim</th><th>Pemeriksaan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($orders as $o)
                    <tr>
                        <td><div><code>{{ $o->order_number }}</code> <span class="badge {{ $o->priority === 'cito' ? 'bg-danger' : 'bg-light text-dark border' }}">{{ strtoupper($o->priority) }}</span></div><small class="text-muted">{{ $o->ordered_at?->format('d/m/Y H:i') }}</small></td>
                        <td><div class="fw-semibold">{{ $o->patient?->name }}</div><span class="badge bg-light text-dark border">RM: {{ $o->patient?->medical_record_number }}</span></td>
                        <td>{{ $o->doctor?->name ?? '-' }}</td>
                        <td>@foreach($o->results as $r)<span class="badge bg-info-subtle text-dark">{{ $r->modality }}: {{ $r->test_name }}</span> @endforeach</td>
                        <td><span class="badge bg-{{ $o->statusBadgeColor() }}">{{ strtoupper($o->status) }}</span></td>
                        <td class="text-end"><a href="{{ route('support.radiology.show', $o) }}" class="btn btn-sm btn-primary">Input Expertise</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada order radiologi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())<div class="card-footer bg-white">{{ $orders->links() }}</div>@endif
</div>
@endsection
