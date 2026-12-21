@extends('layouts.app')

@section('title', 'Smart TXT Parser E-Klaim')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Smart TXT Parser INA-CBG / E-Klaim</h4>
        <p class="text-muted small mb-0">Unggah file TXT hasil ekspor E-Klaim / Casemix untuk deteksi format otomatis, validasi koding, dan analisis pending risk.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('casemix.profiles.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-sliders me-1"></i> Profil Format ({{ $profiles->count() }})
        </a>
        <a href="{{ route('casemix.analysis.index') }}" class="btn btn-info text-white btn-sm">
            <i class="bi bi-cpu me-1"></i> Dashboard AI Casemix
        </a>
    </div>
</div>

<!-- KPI Summary (Biru=Info, Hijau=Valid, Kuning=Warning, Merah=Error) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
            <div class="card-body">
                <div class="text-muted small">Total File Diimpor</div>
                <h3 class="fw-bold text-info mb-0">{{ number_format($stats['total_imports']) }}</h3>
                <small class="text-muted">{{ number_format($stats['completed_imports']) }} selesai diproses</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
            <div class="card-body">
                <div class="text-muted small">Record Valid</div>
                <h3 class="fw-bold text-success mb-0">{{ number_format($stats['total_valid']) }}</h3>
                <small class="text-muted">Lolos validasi struktur &amp; koding</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
            <div class="card-body">
                <div class="text-muted small">Record Warning</div>
                <h3 class="fw-bold text-warning mb-0">{{ number_format($stats['total_warning']) }}</h3>
                <small class="text-muted">Perlu review Casemix / referensi</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm border-start border-4 border-danger h-100">
            <div class="card-body">
                <div class="text-muted small">Record Error</div>
                <h3 class="fw-bold text-danger mb-0">{{ number_format($stats['total_error']) }}</h3>
                <small class="text-muted">Disimpan untuk audit &amp; perbaikan</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Upload Form -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white fw-semibold">
                <i class="bi bi-cloud-arrow-up me-1"></i> Upload File TXT E-Klaim / Casemix
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('casemix.imports.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="txt_file" class="form-label fw-semibold small">Pilih File TXT / CSV / TSV</label>
                        <input type="file" name="txt_file" id="txt_file" class="form-control" accept=".txt,.csv,.tsv,.dat,text/plain" required>
                        <div class="form-text">Maksimal 50 MB. Disimpan terenkripsi di private storage dengan validasi checksum SHA-256.</div>
                    </div>

                    <div class="mb-3">
                        <label for="profile_id" class="form-label fw-semibold small">Profil Format (Opsional)</label>
                        <select name="profile_id" id="profile_id" class="form-select">
                            <option value="">-- Deteksi Otomatis (Smart Detector) --</option>
                            @foreach($profiles as $profile)
                                <option value="{{ $profile->id }}">{{ $profile->name }} ({{ $profile->format_type }})</option>
                            @endforeach
                        </select>
                        <div class="form-text">Biarkan otomatis agar sistem mendeteksi encoding, delimiter, header, dan versi E-Klaim.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i> Unggah &amp; Deteksi Format
                    </button>
                </form>

                <hr>
                <div class="alert alert-info small mb-0">
                    <strong>Format yang Didukung:</strong>
                    <ul class="mb-0 ps-3 mt-1">
                        <li>Ekspor Unencrypted TXT E-Klaim / INA-CBG (Tab-delimited + C2 JSON)</li>
                        <li>Delimited TXT (Tab, Titik Koma, Pipe, Koma) dengan/tanpa header</li>
                        <li>CSV-like TXT &amp; Fixed-Width TXT</li>
                        <li>Multi-Record TXT (<code>H|</code>, <code>D|</code>, <code>P|</code>, <code>C|</code>)</li>
                        <li>Deteksi otomatis file terenkripsi (<code>----BEGIN ENCRYPTED DATA----</code>)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Upload -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clock-history me-1 text-primary"></i> Riwayat Upload &amp; Parsing TXT</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Kode / File</th>
                            <th>Deteksi Format</th>
                            <th>Status</th>
                            <th class="text-center">Valid / Warn / Err</th>
                            <th>Diunggah</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($imports as $imp)
                            @php
                                $statusBadge = match($imp->status) {
                                    'completed' => 'bg-success',
                                    'completed_with_errors' => 'bg-warning text-dark',
                                    'failed' => 'bg-danger',
                                    'needs_mapping' => 'bg-warning text-dark',
                                    'queued', 'processing' => 'bg-info text-dark',
                                    default => 'bg-primary',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $imp->original_filename }}</div>
                                    <div class="text-muted">{{ $imp->import_code }} &bull; {{ number_format($imp->file_size / 1024, 1) }} KB &bull; {{ number_format($imp->total_lines) }} baris</div>
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark">{{ $imp->detected_format ?? 'unknown' }}</span>
                                    <div class="text-muted mt-1">{{ $imp->encoding ?? '-' }} &bull; {{ $imp->detection_meta['delimiter_label'] ?? '-' }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $statusBadge }}">{{ strtoupper(str_replace('_', ' ', $imp->status)) }}</span>
                                    @if($imp->detected_version)
                                        <div class="text-muted mt-1">{{ $imp->detected_version }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success">{{ $imp->valid_count }}</span>
                                    <span class="badge bg-warning text-dark">{{ $imp->warning_count }}</span>
                                    <span class="badge bg-danger">{{ $imp->error_count }}</span>
                                </td>
                                <td>
                                    <div>{{ $imp->created_at?->format('d/m/Y H:i') }}</div>
                                    <div class="text-muted">{{ $imp->uploader?->name ?? '-' }}</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('casemix.imports.preview', $imp) }}" class="btn btn-outline-primary btn-sm" title="Preview">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if(in_array($imp->status, ['completed', 'completed_with_errors'], true))
                                        <a href="{{ route('casemix.imports.show', $imp) }}" class="btn btn-outline-success btn-sm" title="Hasil Parsing">
                                            <i class="bi bi-table"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('casemix.imports.mapping', $imp) }}" class="btn btn-outline-warning btn-sm" title="Mapping Kolom">
                                            <i class="bi bi-diagram-3"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada file TXT yang diunggah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($imports->hasPages())
                <div class="card-footer bg-white">
                    {{ $imports->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
