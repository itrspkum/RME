@extends('layouts.app')

@section('title', 'Casemix & Klaim BPJS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Casemix &amp; Klaim BPJS (INA-CBG)</h4>
        <p class="text-muted small mb-0">Monitoring SEP, pengajuan klaim, analisis pending/dispute, kelengkapan berkas, serta integrasi AI Casemix TXT Parser.</p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->hasPermission('casemix.verify'))
            <a href="{{ route('casemix.imports.index') }}" class="btn btn-success btn-sm">
                <i class="bi bi-filetype-txt me-1"></i> Upload TXT INA-CBG ({{ $txtStats['imports_count'] }} file)
            </a>
            <a href="{{ route('casemix.analysis.index') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-cpu me-1"></i> AI Analyzer TXT ({{ $txtStats['high_risk_count'] }} risiko tinggi)
            </a>
        @endif
    </div>
</div>

@component('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.casemix.index'),
    'exportBaseUrl' => route('management.casemix.export'),
    'showUnitFilter' => false,
])
    @slot('extraFields')
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Status Klaim</label>
            <select name="claim_status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach(['draft','diajukan','terkirim','pending','dispute','tidak_layak','dibayar'] as $st)
                    <option value="{{ $st }}" {{ $activeClaimStatus === $st ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
    @endslot
@endcomponent

<!-- 12 KPI Casemix -->
<div class="row g-2 mb-4">
    @php
        $cmCards = [
            ['Total SEP', $kpis['total_sep'], ''],
            ['Diajukan / Terkirim', $kpis['diajukan_count'].' / '.$kpis['terkirim_count'], 'lightblue'],
            ['Pending / Dispute', $kpis['pending_count'].' / '.$kpis['dispute_count'], 'amber'],
            ['Tidak Layak / Dibayar', $kpis['tidak_layak_count'].' / '.$kpis['dibayar_count'], 'green'],
            ['Nilai Pengajuan Klaim', 'Rp '.number_format($kpis['submitted_value'], 0, ',', '.'), ''],
            ['Nilai Disetujui', 'Rp '.number_format($kpis['approved_value'], 0, ',', '.'), 'green'],
            ['Nilai Pending & Piutang BPJS', 'Rp '.number_format($kpis['pending_value'], 0, ',', '.').' (AR: Rp '.number_format($kpis['bpjs_receivable_value'], 0, ',', '.').')', 'danger'],
            ['Rata-rata Nilai Klaim/Pasien', 'Rp '.number_format($kpis['avg_claim_value'], 0, ',', '.'), 'lightblue'],
        ];
    @endphp
    @foreach($cmCards as [$lbl, $val, $tile])
        <div class="col-6 col-md-3">
            <div class="card exec-kpi-tile {{ $tile }} h-100"><div class="card-body p-2 px-3">
                <div class="text-muted" style="font-size:0.72rem;">{{ $lbl }}</div>
                <div class="fw-bold text-dark">{{ $val }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-exclamation-diamond text-danger me-2"></i>Analisis Klaim Pending, Dispute &amp; Penyebabnya</div>
            <div class="table-responsive" style="max-height:280px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>SEP</th><th>Pasien / Dokter</th><th>Nilai</th><th>Penyebab &amp; Berkas Kurang</th></tr></thead>
                    <tbody>
                        @forelse($pendingReasons as $pr)
                            <tr>
                                <td class="fw-semibold">{{ $pr['sep_number'] }}<br><span class="badge bg-danger">{{ strtoupper($pr['status']) }}</span></td>
                                <td>{{ $pr['patient'] }}<br><small class="text-muted">{{ $pr['doctor'] }}</small></td>
                                <td class="text-nowrap">Rp {{ number_format($pr['amount'], 0, ',', '.') }}</td>
                                <td>
                                    <div>{{ $pr['reason'] }}</div>
                                    <small class="text-danger">Kelengkapan: {{ $pr['completeness_score'] }}% @if(!empty($pr['missing_documents'])) | Kurang: {{ implode(', ', $pr['missing_documents']) }} @endif</small>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada klaim pending/dispute.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart text-primary me-2"></i>Klaim per Kode INA-CBG &amp; Diagnosis</div>
            <div class="table-responsive" style="max-height:280px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Kode / Deskripsi INA-CBG</th><th class="text-end">Klaim</th><th class="text-end">Total Diajukan</th></tr></thead>
                    <tbody>
                        @foreach($byInacbg as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-end fw-bold">{{ $row['count'] }}</td>
                                <td class="text-end">Rp {{ number_format($row['submitted'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Daftar Semua Klaim BPJS -->
<div class="card">
    <div class="card-header"><i class="bi bi-table me-2 text-primary"></i>Daftar Klaim BPJS &amp; Kelengkapan Berkas</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small simrs-datatable">
            <thead>
                <tr>
                    <th>No. SEP</th><th>Tgl</th><th>Pasien</th><th>Dokter</th><th>Layanan</th><th>ICD-10 / INA-CBG</th>
                    <th class="text-end">Diajukan</th><th class="text-end">Disetujui</th><th>Kelengkapan</th><th>Status</th><th>Update</th>
                </tr>
            </thead>
            <tbody>
                @forelse($claims as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->sep_number }}</td>
                        <td>{{ $c->claim_date?->format('d/m/Y') }}</td>
                        <td>{{ $c->patient?->name ?? '-' }}</td>
                        <td>{{ $c->doctor?->name ?? '-' }}</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $c->service_type)) }}</td>
                        <td><strong>{{ $c->primary_icd10_code }}</strong> / {{ $c->inacbg_code }}</td>
                        <td class="text-end">Rp {{ number_format((float) $c->submitted_amount, 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format((float) $c->approved_amount, 0, ',', '.') }}</td>
                        <td>
                            <div class="progress" style="height:14px;width:85px;">
                                <div class="progress-bar {{ $c->document_completeness_score >= 90 ? 'bg-success' : ($c->document_completeness_score >= 75 ? 'bg-warning text-dark' : 'bg-danger') }}" style="width:{{ $c->document_completeness_score }}%">{{ $c->document_completeness_score }}%</div>
                            </div>
                        </td>
                        <td><span class="badge {{ $c->status === 'dibayar' ? 'bg-success' : ($c->status === 'pending' ? 'bg-warning text-dark' : ($c->status === 'dispute' || $c->status === 'tidak_layak' ? 'bg-danger' : 'bg-primary')) }}">{{ strtoupper(str_replace('_', ' ', $c->status)) }}</span></td>
                        <td>
                            @if(auth()->user()->hasPermission('casemix.claims.manage') || auth()->user()->hasPermission('casemix.verify'))
                                <form method="POST" action="{{ route('management.casemix.claims.status', $c) }}" class="d-flex gap-1">
                                    @csrf @method('PATCH')
                                    <select name="status" class="form-select form-select-sm py-0" style="width:110px;">
                                        @foreach(['diajukan','terkirim','pending','dispute','tidak_layak','dibayar'] as $st)
                                            <option value="{{ $st }}" {{ $c->status === $st ? 'selected' : '' }}>{{ strtoupper($st) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-outline-primary btn-sm py-0 px-2">Simpan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted py-3">Belum ada klaim pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
