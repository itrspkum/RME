@extends('layouts.app')

@section('title', 'Analitik Laboratorium & Radiologi')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Modul Manajemen Laboratorium &amp; Radiologi</h4>
        <p class="text-muted small mb-0">Pemantauan volume pemeriksaan, validasi hasil, hasil kritis, pembacaan radiologi, serta integrasi RIS/PACS.</p>
    </div>
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.support.index'),
    'exportBaseUrl' => route('management.support.export'),
    'showUnitFilter' => false,
])

<div class="row g-3 mb-4">
    <!-- Laboratorium KPIs -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-primary text-white"><i class="bi bi-eyedropper me-2"></i>Kinerja Instalasi Laboratorium</div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Order / Item</div><div class="fw-bold fs-5">{{ $labKpis['total_orders'] }} / {{ $labKpis['total_tests'] }}</div></div></div>
                    <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Belum Selesai</div><div class="fw-bold fs-5 text-warning-emphasis">{{ $labKpis['unfinished_count'] }}</div></div></div>
                    <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Belum Validasi / Kritis</div><div class="fw-bold fs-5 text-danger">{{ $labKpis['unvalidated_count'] }} / {{ $labKpis['critical_count'] }}</div></div></div>
                    @if($includeFinance)
                        <div class="col-12"><div class="border rounded p-2 bg-light"><span class="small text-muted">Pendapatan Laboratorium:</span> <strong class="text-success">Rp {{ number_format($labKpis['income'], 0, ',', '.') }}</strong></div></div>
                    @endif
                </div>
                <div class="table-responsive" style="max-height:260px;">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead><tr><th>Pasien</th><th>Pemeriksaan</th><th>Hasil</th><th>Kritis / Validasi</th></tr></thead>
                        <tbody>
                            @forelse($labResults as $lr)
                                <tr class="{{ $lr->is_critical ? 'table-danger' : '' }}">
                                    <td>{{ $lr->order?->patient?->name ?? '-' }}</td>
                                    <td>{{ $lr->test_name }}</td>
                                    <td class="fw-semibold">{{ $lr->result_value ?? '-' }} {{ $lr->unit }}</td>
                                    <td>
                                        @if($lr->is_critical)<span class="badge bg-danger">KRITIS</span>@endif
                                        @if($lr->validated_at)
                                            <span class="badge bg-success">Tervalidasi</span>
                                        @else
                                            <form method="POST" action="{{ route('management.support.lab.validate', $lr) }}" class="d-inline">
                                                @csrf
                                                <button class="btn btn-outline-primary btn-sm py-0 px-2">Validasi</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada hasil laboratorium di periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Radiologi KPIs -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-dark text-white"><i class="bi bi-radioactive me-2"></i>Kinerja Instalasi Radiologi &amp; RIS/PACS</div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Order / Ekspertise</div><div class="fw-bold fs-5">{{ $radKpis['total_orders'] }} / {{ $radKpis['total_exams'] }}</div></div></div>
                    <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">Belum Selesai / Belum Dibaca</div><div class="fw-bold fs-5 text-warning-emphasis">{{ $radKpis['unfinished_count'] }} / {{ $radKpis['unread_count'] }}</div></div></div>
                    <div class="col-4"><div class="border rounded p-2"><div class="small text-muted">RIS/PACS Synced</div><div class="fw-bold fs-5 text-success">{{ $radKpis['ris_synced_count'] }}</div></div></div>
                    @if($includeFinance)
                        <div class="col-12"><div class="border rounded p-2 bg-light"><span class="small text-muted">Pendapatan Radiologi:</span> <strong class="text-success">Rp {{ number_format($radKpis['income'], 0, ',', '.') }}</strong></div></div>
                    @endif
                </div>
                <div class="table-responsive" style="max-height:260px;">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead><tr><th>Pasien</th><th>Modalitas &amp; Pemeriksaan</th><th>RIS/PACS</th><th>Pembacaan</th></tr></thead>
                        <tbody>
                            @forelse($radResults as $rr)
                                <tr>
                                    <td>{{ $rr->order?->patient?->name ?? '-' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $rr->modality }}</span> {{ $rr->test_name }}</td>
                                    <td><span class="badge {{ $rr->order?->ris_pacs_status === 'synced' ? 'bg-success' : 'bg-warning text-dark' }}">{{ strtoupper($rr->order?->ris_pacs_status ?? 'pending') }}</span></td>
                                    <td>
                                        @if($rr->is_read)
                                            <span class="badge bg-success">Sudah Dibaca</span>
                                        @else
                                            <form method="POST" action="{{ route('management.support.radiology.read', $rr) }}" class="d-inline">
                                                @csrf
                                                <button class="btn btn-outline-primary btn-sm py-0 px-2">Tandai Dibaca</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada pemeriksaan radiologi di periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
