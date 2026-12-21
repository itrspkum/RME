@extends('layouts.app')

@section('title', 'Instalasi Laboratorium Klinik')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Instalasi Laboratorium Klinik</h4>
        <p class="text-muted small mb-0">Penerimaan order laboratorium, pencatatan pengambilan sampel, dan pengisian hasil pemeriksaan (LOINC).</p>
    </div>
    <a href="{{ route('master.lab-tests.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-eyedropper me-1"></i> Master Parameter Lab</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Order Masuk</div><h4 class="fw-bold mb-0 text-warning">{{ $summary['ordered'] }}</h4>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Sampel Diambil / Proses</div><h4 class="fw-bold mb-0 text-info">{{ $summary['sample_taken'] }}</h4>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Selesai Hari Ini</div><h4 class="fw-bold mb-0 text-success">{{ $summary['completed_today'] }}</h4>
    </div></div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" action="{{ route('support.lab.index') }}" class="row g-2">
        <div class="col-md-7"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari No. Order Lab, No. RM, atau Nama Pasien..."></div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach(['ordered' => 'Order Masuk', 'sample_taken' => 'Sampel Diambil', 'completed' => 'Selesai'] as $k => $v)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Filter</button><a href="{{ route('support.lab.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>No. Order &amp; Prioritas</th><th>Pasien (No. RM)</th><th>Dokter Pengirim</th><th>Parameter</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($orders as $o)
                    <tr>
                        <td><div><code>{{ $o->order_number }}</code> <span class="badge {{ $o->priority === 'cito' ? 'bg-danger' : 'bg-light text-dark border' }}">{{ strtoupper($o->priority) }}</span></div><small class="text-muted">{{ $o->ordered_at?->format('d/m/Y H:i') }}</small></td>
                        <td><div class="fw-semibold">{{ $o->patient?->name }}</div><span class="badge bg-light text-dark border">RM: {{ $o->patient?->medical_record_number }}</span></td>
                        <td>{{ $o->doctor?->name ?? '-' }}</td>
                        <td>{{ $o->results->count() }} pemeriksaan</td>
                        <td><span class="badge bg-{{ $o->statusBadgeColor() }}">{{ strtoupper($o->status) }}</span></td>
                        <td class="text-end"><a href="{{ route('support.lab.show', $o) }}" class="btn btn-sm btn-primary">Input / Lihat Hasil</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada order laboratorium.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())<div class="card-footer bg-white">{{ $orders->links() }}</div>@endif
</div>
@endsection
