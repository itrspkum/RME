@extends('layouts.app')

@section('title', 'Mapping Kolom Manual — ' . $import->import_code)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Mapping Kolom Manual &amp; Profil Format</h4>
        <p class="text-muted small mb-0">Hubungkan kolom TXT dari <strong>{{ $import->original_filename }}</strong> ke struktur data klaim Casemix.</p>
    </div>
    <a href="{{ route('casemix.imports.preview', $import) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Preview
    </a>
</div>

<form method="POST" action="{{ route('casemix.imports.mapping.save', $import) }}">
    @csrf
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-gear me-1 text-primary"></i> Pengaturan Delimiter &amp; Header
        </div>
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Delimiter</label>
                <select name="custom_delimiter" class="form-select form-select-sm">
                    <option value="">Gunakan Terdeteksi ({{ $import->detection_meta['delimiter_label'] ?? 'None' }})</option>
                    <option value="\t" @selected($import->delimiter === "\t")>Tab (\t)</option>
                    <option value=";" @selected($import->delimiter === ';')>Titik Koma (;)</option>
                    <option value="|" @selected($import->delimiter === '|')>Pipe (|)</option>
                    <option value="," @selected($import->delimiter === ',')>Koma (,)</option>
                    <option value="^" @selected($import->delimiter === '^')>Caret (^)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Baris Pertama adalah Header?</label>
                <select name="has_header" class="form-select form-select-sm">
                    <option value="1" @selected($import->has_header)>Ya, Baris 1 adalah Nama Kolom</option>
                    <option value="0" @selected(!$import->has_header)>Tidak, File Tanpa Header</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Simpan sebagai Profil Reusable?</label>
                <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" name="save_as_profile" value="1" id="saveProfileCheck">
                    <label class="form-check-label small" for="saveProfileCheck">Simpan konfigurasi mapping ini</label>
                </div>
                <input type="text" name="profile_name" class="form-control form-control-sm mt-1" placeholder="Nama profil (misal: Ekspor SIMRS Vendor X)">
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-diagram-3 me-1 text-warning"></i> Pemetaan Kolom TXT ke Field Database
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nama / Indeks Kolom TXT</th>
                        <th>Contoh Isi Baris Data</th>
                        <th>Field Database Casemix</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $firstDataLine = $import->has_header ? ($sampleRows[1] ?? '') : ($sampleRows[0] ?? '');
                        $sampleCols = $import->delimiter ? explode($import->delimiter, $firstDataLine) : [$firstDataLine];
                    @endphp
                    @forelse($preview['headers'] as $idx => $colName)
                        @php $currentTarget = $preview['mappings'][$colName] ?? ''; @endphp
                        <tr>
                            <td class="text-muted">{{ $idx + 1 }}</td>
                            <td><code>{{ $colName }}</code></td>
                            <td class="text-muted text-truncate" style="max-width: 280px;">{{ $sampleCols[$idx] ?? '-' }}</td>
                            <td>
                                <select name="mappings[{{ $colName }}]" class="form-select form-select-sm">
                                    <option value="">-- Abaikan / Tidak Dipetakan --</option>
                                    @foreach($targetFieldGroups as $groupLabel => $fields)
                                        <optgroup label="{{ $groupLabel }}">
                                            @foreach($fields as $fieldKey => $fieldLabel)
                                                <option value="{{ $fieldKey }}" @selected($currentTarget === $fieldKey)>
                                                    {{ $fieldLabel }} ({{ $fieldKey }})
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">
                                Kolom belum terdeteksi. Pilih delimiter di atas lalu klik Simpan Mapping untuk memisahkan kolom.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Mapping &amp; Perbarui Preview
            </button>
        </div>
    </div>
</form>
@endsection
