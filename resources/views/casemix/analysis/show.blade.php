@extends('layouts.app')

@section('title', 'Analisis AI Casemix — ' . ($claim->nomor_sep ?? 'Klaim #' . $claim->id))

@section('content')
@php
    $analysis = $claim->analysis;
    $riskBadge = match($analysis?->pending_risk_level) {
        'critical', 'high' => 'bg-danger',
        'medium' => 'bg-warning text-dark',
        default => 'bg-success',
    };
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Analisis AI Casemix — SEP: <code>{{ $claim->nomor_sep ?? '(Tidak Ada SEP)' }}</code></h4>
        <p class="text-muted small mb-0">Pasien: <strong>{{ $claim->nama_pasien ?? '-' }}</strong> &bull; Sumber: {{ $claim->import?->original_filename }} (Baris #{{ $claim->record?->row_number }})</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('casemix.analysis.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Analisis
        </a>
        <a href="{{ route('casemix.imports.records.show', [$claim->import, $claim->record]) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-code me-1"></i> Lihat Raw Record TXT
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- A. Pending Risk Engine & E. AI Recommendations -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-shield-exclamation me-1 text-danger"></i> A. Pending Risk Engine</span>
                <span class="badge {{ $riskBadge }}">{{ strtoupper($analysis?->pending_risk_level ?? 'low') }} ({{ $analysis?->pending_risk_score ?? 0 }}/100)</span>
            </div>
            <div class="card-body small">
                @forelse(($analysis?->pending_risk_factors ?? []) as $factor)
                    <div class="border-start border-3 border-danger ps-2 mb-2">
                        <div class="fw-semibold"><code>{{ $factor['code'] }}</code> (Bobot +{{ $factor['weight'] }})</div>
                        <div>{{ $factor['description'] }}</div>
                        @if(!empty($factor['source_field']))
                            <div class="text-muted">Field sumber: <code>{{ $factor['source_field'] }}</code></div>
                        @endif
                    </div>
                @empty
                    <div class="text-success"><i class="bi bi-check-circle me-1"></i> Tidak ada faktor risiko pending yang terdeteksi.</div>
                @endforelse
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-stars me-1 text-primary"></i> E. AI Recommendation (Advisory — Non-Mutating)
            </div>
            <div class="card-body small">
                @foreach(($analysis?->ai_recommendations ?? []) as $rec)
                    @php
                        $recClass = match($rec['priority'] ?? 'info') {
                            'critical' => 'alert-danger',
                            'high' => 'alert-warning',
                            'medium' => 'alert-info',
                            default => 'alert-success',
                        };
                    @endphp
                    <div class="alert {{ $recClass }} py-2 px-3 mb-2">
                        <div class="fw-bold">[{{ $rec['category'] }}] {{ $rec['title'] }}</div>
                        <div class="mt-1">{{ $rec['action'] }}</div>
                        <div class="text-muted mt-1">
                            Traceability: Baris TXT #{{ $rec['source_row'] ?? $claim->record?->row_number }} &bull;
                            Field: <code>{{ implode(', ', $rec['source_fields'] ?? []) }}</code>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- B. Revenue Analyzer, C. ICD Validator, D. Grouper Validation -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-cash-coin me-1 text-success"></i> B. Revenue Analyzer
            </div>
            <div class="card-body small">
                @php $fin = $analysis?->financial_summary ?? []; @endphp
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="p-2 bg-light rounded">
                            <div class="text-muted">Tarif INA-CBG</div>
                            <div class="fw-bold">Rp {{ number_format((float) ($claim->tarif_inacbg ?? 0), 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-light rounded">
                            <div class="text-muted">Tarif RS</div>
                            <div class="fw-bold">Rp {{ number_format((float) ($claim->tarif_rs ?? 0), 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-light rounded">
                            <div class="text-muted">Selisih</div>
                            <div class="fw-bold {{ ($analysis?->selisih_tarif ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                Rp {{ number_format((float) ($analysis?->selisih_tarif ?? 0), 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>
                @foreach(($fin['notes'] ?? []) as $note)
                    <div class="text-muted">&bull; {{ $note }}</div>
                @endforeach
                @if(!empty($fin['billing_breakdown']))
                    <hr>
                    <div class="fw-semibold mb-1">Rincian Billing E-Klaim (dari C2):</div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($fin['billing_breakdown'] as $k => $v)
                            <span class="badge bg-light text-dark border">{{ $k }}: Rp {{ number_format((float) $v, 0, ',', '.') }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-journal-medical me-1 text-info"></i> C. ICD Coding Validator &amp; D. INA-CBG Grouper Validation
            </div>
            <div class="card-body small">
                @php
                    $icdVal = $analysis?->icd_validation ?? [];
                    $grpVal = $analysis?->grouper_validation ?? [];
                @endphp
                <div class="mb-2">
                    <strong>Diagnosis Utama:</strong> <span class="badge bg-primary">{{ $claim->diagnosis_utama ?? '-' }}</span>
                    <strong class="ms-2">Sekunder:</strong>
                    @forelse(($claim->diagnosis_sekunder ?? []) as $sec)
                        <span class="badge bg-info text-dark">{{ $sec }}</span>
                    @empty
                        <span class="text-muted">-</span>
                    @endforelse
                </div>
                <div class="mb-2">
                    <strong>Prosedur ICD-9-CM:</strong>
                    @forelse(($claim->kode_icd9cm ?? []) as $proc)
                        <span class="badge bg-secondary">{{ $proc }}</span>
                    @empty
                        <span class="text-muted">-</span>
                    @endforelse
                </div>
                <hr>
                <div>
                    <strong>Kode INA-CBG:</strong> <code>{{ $claim->kode_inacbg ?? '-' }}</code> &bull;
                    <strong>Severity:</strong> <span class="badge bg-dark">{{ $claim->severity_level ?? '-' }}</span> &bull;
                    <strong>Tipe Kasus:</strong> {{ $grpVal['case_type'] ?? '-' }}
                </div>
                @if(!empty($grpVal['versi_inacbg']) || !empty($grpVal['versi_grouper']))
                    <div class="text-muted mt-1">Versi E-Klaim: {{ $grpVal['versi_inacbg'] ?? '-' }} (Grouper v{{ $grpVal['versi_grouper'] ?? '-' }})</div>
                @endif
            </div>
        </div>

        <!-- Source Traceability -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-link-45deg me-1 text-secondary"></i> Traceability ke Sumber TXT
            </div>
            <div class="card-body small">
                <div>Import Code: <strong>{{ $claim->import?->import_code }}</strong></div>
                <div>File Asli: <strong>{{ $claim->import?->original_filename }}</strong> &bull; Baris #{{ $claim->record?->row_number }}</div>
                <pre class="bg-dark text-light p-2 rounded mt-2 mb-0" style="max-height: 140px; overflow: auto; font-size: 0.74rem;">{{ $claim->record?->rawData?->raw_line ?? '-' }}</pre>
            </div>
        </div>
    </div>
</div>
@endsection
