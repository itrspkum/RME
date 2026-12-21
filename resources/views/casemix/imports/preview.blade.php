@extends('layouts.app')

@section('title', 'Preview Parsing TXT — ' . $import->import_code)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Preview Parsing File TXT</h4>
        <p class="text-muted small mb-0">{{ $import->original_filename }} ({{ $import->import_code }})</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('casemix.imports.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <a href="{{ route('casemix.imports.mapping', $import) }}" class="btn btn-warning btn-sm">
            <i class="bi bi-diagram-3 me-1"></i> Mapping Kolom Manual
        </a>
        @if($import->detected_format !== 'eklaim_encrypted' && ($import->detected_format !== 'unknown' || !empty($import->detection_meta['manual_mappings'])))
            <form method="POST" action="{{ route('casemix.imports.process', $import) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-database-check me-1"></i> Proses &amp; Simpan Permanen ke MySQL
                </button>
            </form>
            @if($import->total_lines > 500)
                <form method="POST" action="{{ route('casemix.imports.process', $import) }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="sync" value="0">
                    <button type="submit" class="btn btn-info text-white btn-sm">
                        <i class="bi bi-layers me-1"></i> Proses via Laravel Queue
                    </button>
                </form>
            @endif
        @endif
    </div>
</div>

@if($import->error_message)
    <div class="alert alert-danger border-0 shadow-sm">
        <div class="fw-bold"><i class="bi bi-exclamation-octagon-fill me-1"></i> Peringatan Deteksi Format</div>
        <div class="small mt-1">{{ $import->error_message }}</div>
        @if($import->detected_format !== 'eklaim_encrypted')
            <div class="mt-2">
                <a href="{{ route('casemix.imports.mapping', $import) }}" class="btn btn-sm btn-warning">
                    <i class="bi bi-diagram-3 me-1"></i> Atur Delimiter &amp; Mapping Kolom Manual
                </a>
            </div>
        @endif
    </div>
@endif

<!-- Metadata Detection Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm border-top border-4 border-info h-100">
            <div class="card-body small">
                <div class="text-muted">Informasi File</div>
                <div class="fw-bold text-dark mt-1">{{ $import->original_filename }}</div>
                <div>Ukuran: <strong>{{ number_format($import->file_size / 1024, 2) }} KB</strong></div>
                <div>Jumlah Baris: <strong>{{ number_format($import->total_lines) }}</strong></div>
                <div class="text-truncate" title="{{ $import->checksum }}">SHA-256: <code>{{ substr($import->checksum, 0, 16) }}...</code></div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm border-top border-4 border-primary h-100">
            <div class="card-body small">
                <div class="text-muted">Deteksi Teknis</div>
                <div class="mt-1">Encoding: <span class="badge bg-info text-dark">{{ $import->encoding ?? '-' }}</span></div>
                <div class="mt-1">Delimiter: <span class="badge bg-primary">{{ $import->detection_meta['delimiter_label'] ?? 'Tidak Terdeteksi' }}</span></div>
                <div class="mt-1">Header: <strong>{{ $import->has_header ? 'Ya (Baris 1)' : 'Tanpa Header' }}</strong></div>
                @if($import->detected_version)
                    <div class="mt-1">Versi: <span class="badge bg-secondary">{{ $import->detected_version }}</span></div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm border-top border-4 border-secondary h-100">
            <div class="card-body small">
                <div class="text-muted">Format &amp; Estimasi</div>
                <div class="fw-bold text-dark mt-1">{{ $import->detection_meta['format_label'] ?? $import->detected_format }}</div>
                <div>Estimasi Record: <strong>{{ number_format($preview['stats']['estimated_total_records']) }}</strong></div>
                <div>Klaim (Sampel 50 Baris): <strong>{{ $preview['stats']['sample_claims'] }}</strong></div>
                <div>Kolom Terpetakan: <strong>{{ count($preview['mappings']) }}</strong> / {{ count($preview['headers']) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm border-top border-4 border-success h-100">
            <div class="card-body small">
                <div class="text-muted">Hasil Uji Sampel Awal</div>
                <div class="mt-1 d-flex justify-content-between">
                    <span>Data Valid / Warning:</span>
                    <span class="badge bg-success">{{ $preview['stats']['sample_valid'] }}</span>
                </div>
                <div class="mt-1 d-flex justify-content-between">
                    <span>Data Error / Tidak Valid:</span>
                    <span class="badge bg-danger">{{ $preview['stats']['sample_invalid'] }}</span>
                </div>
                <div class="mt-2 text-muted">Dihitung dari maksimal 50 baris pertama sebelum simpan permanen.</div>
            </div>
        </div>
    </div>
</div>

<!-- Raw 50-line preview -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-code-square me-1 text-info"></i> Preview 50 Baris Pertama (Raw UTF-8)</span>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#rawLinesCollapse">
            Tampilkan / Sembunyikan
        </button>
    </div>
    <div class="collapse {{ $import->detected_format === 'unknown' || $import->detected_format === 'eklaim_encrypted' ? 'show' : '' }}" id="rawLinesCollapse">
        <div class="card-body bg-dark text-light p-3" style="max-height: 320px; overflow: auto; font-family: monospace; font-size: 0.78rem;">
            @forelse($preview['raw_lines'] as $idx => $rawLine)
                <div class="text-nowrap"><span class="text-secondary me-2">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}|</span>{{ $rawLine }}</div>
            @empty
                <div class="text-muted">Tidak ada baris yang dapat ditampilkan.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- Paginated Structured Preview Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-table me-1 text-primary"></i> Preview Hasil Normalisasi &amp; Validasi (Sampel)</span>
        <span class="small text-muted">Menampilkan {{ $preview['paginator']->count() }} dari {{ $preview['paginator']->total() }} baris sampel</span>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Baris</th>
                    <th>Status</th>
                    <th>Nomor SEP</th>
                    <th>Nama Pasien</th>
                    <th>Tgl Masuk</th>
                    <th>Diagnosis Utama</th>
                    <th>Kode INA-CBG</th>
                    <th>Tarif INA-CBG</th>
                    <th>Tarif RS</th>
                    <th>Catatan Validasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($preview['paginator'] as $row)
                    @php
                        $norm = $row['normalized'] ?? [];
                        $badgeClass = match($row['status']) {
                            'VALID' => 'bg-success',
                            'WARNING' => 'bg-warning text-dark',
                            default => 'bg-danger',
                        };
                    @endphp
                    <tr>
                        <td class="text-muted">#{{ $row['row_number'] }}</td>
                        <td><span class="badge {{ $badgeClass }}">{{ $row['status'] }}</span></td>
                        <td><code>{{ $norm['nomor_sep'] ?? '-' }}</code></td>
                        <td>{{ $norm['nama_pasien'] ?? '-' }}</td>
                        <td>{{ $norm['tanggal_masuk'] ?? '-' }}</td>
                        <td><span class="badge bg-info text-dark">{{ $norm['diagnosis_utama'] ?? '-' }}</span></td>
                        <td><code>{{ $norm['kode_inacbg'] ?? '-' }}</code></td>
                        <td class="text-end">{{ isset($norm['tarif_inacbg']) ? number_format((float) $norm['tarif_inacbg'], 0, ',', '.') : '-' }}</td>
                        <td class="text-end">{{ isset($norm['tarif_rs']) ? number_format((float) $norm['tarif_rs'], 0, ',', '.') : '-' }}</td>
                        <td>
                            @forelse($row['issues'] as $iss)
                                <div class="{{ ($iss['severity'] ?? 'ERROR') === 'ERROR' ? 'text-danger' : 'text-warning' }}">
                                    &bull; {{ $iss['message'] }}
                                </div>
                            @empty
                                <span class="text-success">Siap disimpan</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">Tidak ada data preview terstruktur. Gunakan fitur Mapping Kolom Manual jika format belum dikenali.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($preview['paginator']->hasPages())
        <div class="card-footer bg-white">
            {{ $preview['paginator']->links() }}
        </div>
    @endif
</div>
@endsection
