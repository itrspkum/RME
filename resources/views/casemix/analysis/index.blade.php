@extends('layouts.app')

@section('title', 'Dashboard AI Casemix Analyzer')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">AI Casemix Analyzer — Analisis Klaim &amp; Pending Risk</h4>
        <p class="text-muted small mb-0">Integrasi Pending Risk Engine, Revenue Analyzer, ICD Coding Validator, INA-CBG Grouper Validation, dan Rekomendasi AI per Nomor SEP.</p>
    </div>
    <a href="{{ route('casemix.imports.index') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-filetype-txt me-1"></i> Upload / Riwayat TXT
    </a>
</div>

<div class="alert alert-info border-0 shadow-sm small mb-4">
    <i class="bi bi-info-circle-fill me-1"></i>
    <strong>Prinsip Audit Klinis:</strong> AI Casemix Analyzer hanya memberikan rekomendasi berbasis aturan &amp; dapat dilacak ke baris sumber TXT. Sistem <strong>tidak pernah mengubah</strong> diagnosis ICD-10, prosedur ICD-9-CM, atau kode INA-CBG secara otomatis.
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
            <div class="card-body">
                <div class="text-muted small">Klaim Dianalisis</div>
                <h4 class="fw-bold text-info mb-0">{{ number_format($stats['total_analyzed']) }}</h4>
                <small class="text-muted">Terhubung ke sumber TXT</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-danger h-100">
            <div class="card-body">
                <div class="text-muted small">Risiko Pending Tinggi / Kritis</div>
                <h4 class="fw-bold text-danger mb-0">{{ number_format($stats['high_critical_risk']) }}</h4>
                <small class="text-muted">Prioritas verifikasi koder &amp; DPJP</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
            <div class="card-body">
                <div class="text-muted small">Klaim Defisit (Tarif RS &gt; CBG)</div>
                <h4 class="fw-bold text-warning mb-0">{{ number_format($stats['deficit_claims']) }}</h4>
                <small class="text-muted">Perlu review kelengkapan koding</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 {{ $stats['net_variance'] >= 0 ? 'border-success' : 'border-danger' }} h-100">
            <div class="card-body">
                <div class="text-muted small">Selisih Bersih (INA-CBG - RS)</div>
                <h4 class="fw-bold {{ $stats['net_variance'] >= 0 ? 'text-success' : 'text-danger' }} mb-0">
                    Rp {{ number_format($stats['net_variance'], 0, ',', '.') }}
                </h4>
                <small class="text-muted">Total CBG: Rp {{ number_format($stats['total_tarif_inacbg'], 0, ',', '.') }}</small>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('casemix.analysis.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Batch Import TXT</label>
                <select name="import_id" class="form-select form-select-sm">
                    <option value="">-- Semua Import --</option>
                    @foreach($imports as $imp)
                        <option value="{{ $imp->id }}" @selected((string) $importId === (string) $imp->id)>
                            {{ $imp->import_code }} — {{ $imp->original_filename }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Risiko Pending</label>
                <select name="risk_level" class="form-select form-select-sm">
                    <option value="all" @selected($riskLevel === 'all')>Semua</option>
                    <option value="critical" @selected($riskLevel === 'critical')>Critical</option>
                    <option value="high" @selected($riskLevel === 'high')>High</option>
                    <option value="medium" @selected($riskLevel === 'medium')>Medium</option>
                    <option value="low" @selected($riskLevel === 'low')>Low</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status Revenue</label>
                <select name="revenue_status" class="form-select form-select-sm">
                    <option value="all" @selected($revenueStatus === 'all')>Semua</option>
                    <option value="surplus" @selected($revenueStatus === 'surplus')>Surplus</option>
                    <option value="deficit" @selected($revenueStatus === 'deficit')>Defisit</option>
                    <option value="balanced" @selected($revenueStatus === 'balanced')>Seimbang</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Cari SEP / Pasien / CBG</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="No. SEP, nama, ICD-10, INA-CBG...">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i> Terapkan</button>
            </div>
        </form>
    </div>
</div>

<!-- Results Table -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nomor SEP</th>
                    <th>Pasien &amp; Pelayanan</th>
                    <th>Diag. Utama / INA-CBG</th>
                    <th>Pending Risk</th>
                    <th>Revenue Analyzer</th>
                    <th>Rekomendasi Utama AI</th>
                    <th>Sumber TXT</th>
                    <th class="text-end">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($analyses as $item)
                    @php
                        $claim = $item->claim;
                        $riskBadge = match($item->pending_risk_level) {
                            'critical' => 'bg-danger',
                            'high' => 'bg-danger bg-opacity-75',
                            'medium' => 'bg-warning text-dark',
                            default => 'bg-success',
                        };
                        $revBadge = match($item->revenue_status) {
                            'surplus' => 'bg-success',
                            'deficit' => 'bg-danger',
                            'balanced' => 'bg-info text-dark',
                            default => 'bg-secondary',
                        };
                        $firstRec = $item->ai_recommendations[0] ?? null;
                    @endphp
                    <tr>
                        <td>
                            <code>{{ $item->nomor_sep ?? '(Tanpa SEP)' }}</code>
                            <div class="text-muted">{{ $claim?->validation_status }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $claim?->nama_pasien ?? '-' }}</div>
                            <div class="text-muted">{{ $claim?->jenis_pelayanan ?? '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-info text-dark">{{ $claim?->diagnosis_utama ?? '-' }}</span>
                            <code class="ms-1">{{ $claim?->kode_inacbg ?? '-' }}</code>
                        </td>
                        <td>
                            <span class="badge {{ $riskBadge }}">{{ strtoupper($item->pending_risk_level) }} ({{ $item->pending_risk_score }}/100)</span>
                        </td>
                        <td>
                            <span class="badge {{ $revBadge }}">{{ strtoupper($item->revenue_status ?? 'uncalculated') }}</span>
                            @if($item->selisih_tarif !== null)
                                <div class="mt-1 {{ $item->selisih_tarif >= 0 ? 'text-success' : 'text-danger' }}">
                                    Rp {{ number_format((float) $item->selisih_tarif, 0, ',', '.') }}
                                </div>
                            @endif
                        </td>
                        <td style="max-width: 260px;">
                            @if($firstRec)
                                <div class="fw-semibold">{{ $firstRec['title'] }}</div>
                                <div class="text-muted text-truncate" title="{{ $firstRec['action'] }}">{{ $firstRec['action'] }}</div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $item->import?->import_code }}</div>
                            <div class="text-muted">Baris #{{ $item->record?->row_number }}</div>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('casemix.analysis.show', $claim) }}" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-search me-1"></i> Analisis
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data analisis Casemix. Unggah dan proses file TXT terlebih dahulu.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($analyses->hasPages())
        <div class="card-footer bg-white">
            {{ $analyses->links() }}
        </div>
    @endif
</div>
@endsection
