@extends('layouts.app')

@section('title', 'Detail Record #' . $record->row_number . ' — ' . $import->import_code)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Detail Record Baris #{{ $record->row_number }}</h4>
        <p class="text-muted small mb-0">{{ $import->original_filename }} ({{ $import->import_code }}) &bull; Tipe Record: <code>{{ $record->record_type }}</code></p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('casemix.imports.show', $import) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Hasil Parsing
        </a>
        @if($record->claim)
            <a href="{{ route('casemix.analysis.show', $record->claim) }}" class="btn btn-info text-white btn-sm">
                <i class="bi bi-cpu me-1"></i> Buka Analisis AI Casemix
            </a>
        @endif
    </div>
</div>

@php
    $statusBadge = match($record->validation_status) {
        'VALID' => 'bg-success',
        'WARNING' => 'bg-warning text-dark',
        default => 'bg-danger',
    };
    $present = $record->present_fields ?? [];
    $norm = $record->normalized_data ?? [];
@endphp

<div class="row g-4">
    <!-- Validation & Raw Traceability -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-shield-check me-1 text-primary"></i> Status Validasi</span>
                <span class="badge {{ $statusBadge }}">{{ $record->validation_status }}</span>
            </div>
            <div class="card-body small">
                @forelse($record->parsingErrors as $err)
                    <div class="alert {{ $err->severity === 'ERROR' ? 'alert-danger' : 'alert-warning' }} py-2 px-3 mb-2">
                        <div class="fw-bold">[{{ $err->error_code }}] {{ $err->field_name ?? 'Umum' }}</div>
                        <div>{{ $err->message }}</div>
                        @if($err->source_value !== null)
                            <div class="text-muted mt-1">Nilai sumber: <code>{{ $err->source_value }}</code></div>
                        @endif
                    </div>
                @empty
                    <div class="alert alert-success py-2 mb-0">
                        <i class="bi bi-check-circle me-1"></i> Semua aturan validasi terpenuhi.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-file-earmark-code me-1 text-info"></i> Referensi Audit Raw TXT
            </div>
            <div class="card-body small">
                <div class="text-muted mb-1">Checksum Baris: <code>{{ $record->rawData?->line_checksum ?? '-' }}</code></div>
                <pre class="bg-dark text-light p-2 rounded mb-3" style="max-height: 180px; overflow: auto; font-size: 0.76rem;">{{ $record->rawData?->raw_line ?? '-' }}</pre>

                <div class="fw-semibold mb-1">Kolom Mentah (Raw Columns):</div>
                <div class="table-responsive" style="max-height: 300px; overflow: auto;">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kolom TXT</th>
                                <th>Nilai Asli</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($record->raw_columns ?? []) as $col => $val)
                                <tr>
                                    <td><code>{{ $col }}</code></td>
                                    <td class="text-break">{{ $val === '' ? '(kosong)' : $val }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Normalized Structure A - F -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-card-checklist me-1 text-success"></i> Data Klaim Ternormalisasi (A–F)
            </div>
            <div class="card-body small">
                @foreach($targetFieldGroups as $groupName => $fields)
                    <h6 class="fw-bold text-primary border-bottom pb-1 mt-3 mb-2">{{ $groupName }}</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-2">
                            <tbody>
                                @foreach($fields as $key => $label)
                                    @php
                                        $isPresent = in_array($key, $present, true);
                                        $val = $norm[$key] ?? null;
                                        $rawVal = $record->claim?->raw_values[$key] ?? null;
                                    @endphp
                                    <tr>
                                        <td style="width: 34%;" class="fw-semibold">{{ $label }} <code class="text-muted">({{ $key }})</code></td>
                                        <td style="width: 42%;">
                                            @if(!$isPresent)
                                                <span class="badge bg-light text-secondary border">Tidak tersedia di sumber TXT</span>
                                            @elseif(is_array($val))
                                                @if(count($val) > 0)
                                                    @foreach($val as $item)
                                                        <span class="badge bg-info text-dark me-1">{{ $item }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            @elseif($val === null || $val === '')
                                                <span class="text-danger">(kosong)</span>
                                            @elseif(in_array($key, ['tarif_inacbg', 'tarif_rs', 'total_tarif', 'nilai_disetujui', 'nilai_pending'], true))
                                                <strong>Rp {{ number_format((float) $val, 0, ',', '.') }}</strong>
                                            @else
                                                {{ $val }}
                                            @endif
                                        </td>
                                        <td style="width: 24%;" class="text-muted text-break">
                                            @if($rawVal !== null && $rawVal !== '')
                                                <small>Asli: <code>{{ is_array($rawVal) ? json_encode($rawVal) : $rawVal }}</code></small>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
