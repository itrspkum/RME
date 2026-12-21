@extends('layouts.app')

@section('title', 'Hasil Parsing TXT — ' . $import->import_code)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Hasil Parsing &amp; Validasi TXT</h4>
        <p class="text-muted small mb-0">{{ $import->original_filename }} ({{ $import->import_code }}) &bull; {{ $import->detection_meta['format_label'] ?? $import->detected_format }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('casemix.imports.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Riwayat Upload
        </a>
        <a href="{{ route('casemix.imports.report', [$import, 'format' => 'csv']) }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Download Laporan CSV
        </a>
        <a href="{{ route('casemix.imports.report', [$import, 'format' => 'pdf']) }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Download Laporan PDF
        </a>
        <a href="{{ route('casemix.analysis.index', ['import_id' => $import->id]) }}" class="btn btn-info text-white btn-sm">
            <i class="bi bi-cpu me-1"></i> AI Casemix Analyzer
        </a>
    </div>
</div>

<!-- Summary Cards: Biru=Info, Hijau=Valid, Kuning=Warning, Merah=Error -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
            <div class="card-body">
                <div class="text-muted small">Informasi Parsing</div>
                <h4 class="fw-bold text-info mb-0">{{ number_format($import->total_records) }} Record</h4>
                <small class="text-muted">{{ number_format($import->identified_claims_count) }} klaim teridentifikasi &bull; {{ $import->encoding }}</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
            <div class="card-body">
                <div class="text-muted small">Data Valid</div>
                <h4 class="fw-bold text-success mb-0">{{ number_format($import->valid_count) }}</h4>
                <a href="{{ route('casemix.imports.show', [$import, 'status' => 'VALID']) }}" class="small text-success text-decoration-none">Filter data valid &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
            <div class="card-body">
                <div class="text-muted small">Data Warning</div>
                <h4 class="fw-bold text-warning mb-0">{{ number_format($import->warning_count) }}</h4>
                <a href="{{ route('casemix.imports.show', [$import, 'status' => 'WARNING']) }}" class="small text-warning text-decoration-none">Filter data warning &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-danger h-100">
            <div class="card-body">
                <div class="text-muted small">Data Error</div>
                <h4 class="fw-bold text-danger mb-0">{{ number_format($import->error_count) }}</h4>
                <a href="{{ route('casemix.imports.show', [$import, 'status' => 'ERROR']) }}" class="small text-danger text-decoration-none">Filter data error &rarr;</a>
            </div>
        </div>
    </div>
</div>

@if($topErrors->isNotEmpty())
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-exclamation-triangle me-1 text-warning"></i> Ringkasan Temuan Validasi &amp; Error
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Severity</th>
                    <th>Kode</th>
                    <th>Jumlah</th>
                    <th>Contoh Pesan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($topErrors as $err)
                    <tr>
                        <td><span class="badge {{ $err->severity === 'ERROR' ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $err->severity }}</span></td>
                        <td><code>{{ $err->error_code }}</code></td>
                        <td class="fw-bold">{{ number_format($err->total) }}</td>
                        <td>{{ $err->sample_message }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Filter Tabs & Search -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <ul class="nav nav-pills nav-sm gap-1">
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $statusFilter === 'ALL' ? 'active bg-primary' : '' }}" href="{{ route('casemix.imports.show', [$import, 'status' => 'ALL']) }}">Semua</a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $statusFilter === 'VALID' ? 'active bg-success' : 'text-success' }}" href="{{ route('casemix.imports.show', [$import, 'status' => 'VALID']) }}">Valid ({{ $import->valid_count }})</a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $statusFilter === 'WARNING' ? 'active bg-warning text-dark' : 'text-warning' }}" href="{{ route('casemix.imports.show', [$import, 'status' => 'WARNING']) }}">Warning ({{ $import->warning_count }})</a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $statusFilter === 'ERROR' ? 'active bg-danger' : 'text-danger' }}" href="{{ route('casemix.imports.show', [$import, 'status' => 'ERROR']) }}">Error ({{ $import->error_count }})</a>
            </li>
        </ul>

        <form method="GET" action="{{ route('casemix.imports.show', $import) }}" class="d-flex gap-2">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari SEP / Pasien / INA-CBG...">
            <button type="submit" class="btn btn-sm btn-primary">Cari</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Baris</th>
                    <th>Status</th>
                    <th>Nomor SEP</th>
                    <th>Pasien</th>
                    <th>Pelayanan</th>
                    <th>Diag. Utama</th>
                    <th>INA-CBG</th>
                    <th class="text-end">Tarif INA-CBG / RS</th>
                    <th>Risiko Pending</th>
                    <th class="text-end">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                    @php
                        $claim = $rec->claim;
                        $analysis = $claim?->analysis;
                        $statusBadge = match($rec->validation_status) {
                            'VALID' => 'bg-success',
                            'WARNING' => 'bg-warning text-dark',
                            default => 'bg-danger',
                        };
                        $riskBadge = match($analysis?->pending_risk_level) {
                            'critical', 'high' => 'bg-danger',
                            'medium' => 'bg-warning text-dark',
                            default => 'bg-success',
                        };
                    @endphp
                    <tr>
                        <td>#{{ $rec->row_number }}</td>
                        <td><span class="badge {{ $statusBadge }}">{{ $rec->validation_status }}</span></td>
                        <td><code>{{ $claim?->nomor_sep ?? $rec->claim_key ?? '-' }}</code></td>
                        <td>{{ $claim?->nama_pasien ?? '-' }}</td>
                        <td>{{ $claim?->jenis_pelayanan ?? '-' }}</td>
                        <td><span class="badge bg-info text-dark">{{ $claim?->diagnosis_utama ?? '-' }}</span></td>
                        <td><code>{{ $claim?->kode_inacbg ?? '-' }}</code></td>
                        <td class="text-end">
                            <div>{{ $claim?->tarif_inacbg !== null ? number_format((float) $claim->tarif_inacbg, 0, ',', '.') : '-' }}</div>
                            <small class="text-muted">RS: {{ $claim?->tarif_rs !== null ? number_format((float) $claim->tarif_rs, 0, ',', '.') : '-' }}</small>
                        </td>
                        <td>
                            @if($analysis)
                                <span class="badge {{ $riskBadge }}">{{ strtoupper($analysis->pending_risk_level) }} ({{ $analysis->pending_risk_score }})</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('casemix.imports.records.show', [$import, $rec]) }}" class="btn btn-outline-primary btn-sm" title="Detail Record">
                                <i class="bi bi-file-text"></i>
                            </a>
                            @if($claim)
                                <a href="{{ route('casemix.analysis.show', $claim) }}" class="btn btn-outline-info btn-sm" title="Analisis AI SEP">
                                    <i class="bi bi-cpu"></i>
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">Tidak ada record pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
        <div class="card-footer bg-white">
            {{ $records->links() }}
        </div>
    @endif
</div>
@endsection
