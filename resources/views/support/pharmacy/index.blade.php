@extends('layouts.app')

@section('title', 'Instalasi Farmasi & Resep')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Instalasi Farmasi &amp; Dispensing Resep</h4>
        <p class="text-muted small mb-0">Verifikasi resep elektronik, telaah alergi/stok, dan penyerahan obat pasien (otomatis mengurangi stok master obat).</p>
    </div>
    <a href="{{ route('master.medications.index') }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-capsule me-1"></i> Master &amp; Stok Obat
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Menunggu Verifikasi</div>
        <h4 class="fw-bold mb-0 text-warning">{{ $summary['pending'] }}</h4>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Siap Diserahkan (Terverifikasi)</div>
        <h4 class="fw-bold mb-0 text-info">{{ $summary['verified'] }}</h4>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Diserahkan Hari Ini</div>
        <h4 class="fw-bold mb-0 text-success">{{ $summary['dispensed_today'] }}</h4>
    </div></div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" action="{{ route('support.pharmacy.index') }}" class="row g-2">
        <div class="col-md-7"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari No. Resep, No. RM, atau Nama Pasien..."></div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach(['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'dispensed' => 'Diserahkan', 'cancelled' => 'Dibatalkan'] as $k => $v)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Filter</button><a href="{{ route('support.pharmacy.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>No. Resep &amp; Waktu</th><th>Pasien (No. RM)</th><th>Dokter &amp; Layanan</th><th>Item Obat</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($prescriptions as $rx)
                    <tr>
                        <td><div><code>{{ $rx->prescription_number }}</code></div><small class="text-muted">{{ $rx->prescribed_at?->format('d/m/Y H:i') }}</small></td>
                        <td>
                            <div class="fw-semibold">{{ $rx->patient?->name }}</div>
                            <span class="badge bg-light text-dark border">RM: {{ $rx->patient?->medical_record_number }}</span>
                            @if($rx->patient?->allergy_notes)<div class="text-danger" style="font-size:0.72rem;">Alergi: {{ $rx->patient->allergy_notes }}</div>@endif
                        </td>
                        <td><div>{{ $rx->doctor?->name ?? '-' }}</div><small class="text-muted">{{ $rx->encounter?->encounter_type?->label() }}</small></td>
                        <td>{{ $rx->details->count() }} item</td>
                        <td><span class="badge bg-{{ $rx->statusBadgeColor() }}">{{ strtoupper($rx->status) }}</span></td>
                        <td class="text-end"><a href="{{ route('support.pharmacy.show', $rx) }}" class="btn btn-sm btn-primary">Proses Resep</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada antrean resep.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($prescriptions->hasPages())<div class="card-footer bg-white">{{ $prescriptions->links() }}</div>@endif
</div>
@endsection
