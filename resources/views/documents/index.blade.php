@extends('layouts.app')

@section('title', 'Dokumen Medis & Verifikasi Casemix')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dokumen Rekam Medis, Resume &amp; Verifikasi Casemix</h4>
        <p class="text-muted small mb-0">Pembuatan resume medis pasien, verifikasi koding ICD-10/ICD-9-CM &amp; INA-CBG, penerbitan surat medis, serta ekspor PDF resmi.</p>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Total Resume Medis</div><h4 class="fw-bold mb-0 text-primary">{{ $stats['total_summaries'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Terverifikasi Casemix</div><h4 class="fw-bold mb-0 text-info">{{ $stats['casemix_verified'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Final / TTE Dokter</div><h4 class="fw-bold mb-0 text-success">{{ $stats['finalized'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Surat Medis Terbit</div><h4 class="fw-bold mb-0 text-dark">{{ $stats['total_documents'] }}</h4>
    </div></div></div>
</div>

<div class="row g-3">
    <!-- Left: Resume Medis & Casemix Queue -->
    <div class="col-xl-8">
        <div class="card mb-3"><div class="card-body py-2">
            <form method="GET" action="{{ route('documents.index') }}" class="row g-2">
                <div class="col-md-6"><input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="No. Resume, INA-CBG, No. RM, atau Nama Pasien..."></div>
                <div class="col-md-4">
                    <select name="casemix" class="form-select form-select-sm">
                        <option value="">Semua Status Casemix</option>
                        <option value="unverified" @selected($casemixFilter === 'unverified')>Belum Verifikasi Casemix</option>
                        <option value="verified" @selected($casemixFilter === 'verified')>Sudah Verifikasi Casemix</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1"><button type="submit" class="btn btn-sm btn-primary w-100">Filter</button><a href="{{ route('documents.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
            </form>
        </div></div>

        <div class="card mb-3">
            <div class="card-header bg-white fw-bold small">Daftar Resume Medis</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th>No. Resume</th><th>Pasien (No. RM)</th><th>Dokter &amp; Layanan</th><th>Casemix / TTE</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @forelse($summaries as $sum)
                            <tr>
                                <td><code>{{ $sum->summary_number }}</code><div class="text-muted">{{ $sum->encounter?->encounter_number }}</div></td>
                                <td><div class="fw-semibold">{{ $sum->patient?->name }}</div><span class="badge bg-light text-dark border">RM: {{ $sum->patient?->medical_record_number }}</span></td>
                                <td><div>{{ $sum->doctor?->name ?? '-' }}</div><small class="text-muted">{{ $sum->encounter?->encounter_type?->label() }}</small></td>
                                <td>
                                    @if($sum->casemix_verified)
                                        <span class="badge bg-info text-dark">Casemix OK ({{ $sum->ina_cbg_code ?: '-' }})</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Belum Verifikasi</span>
                                    @endif
                                    @if($sum->is_finalized)
                                        <span class="badge bg-success">TTE</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('documents.summaries.show', $sum) }}" class="btn btn-sm btn-outline-primary">Buka</a>
                                    <a href="{{ route('documents.summaries.pdf', $sum) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Cetak PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada resume medis.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($summaries->hasPages())<div class="card-footer bg-white">{{ $summaries->links() }}</div>@endif
        </div>
    </div>

    <!-- Right: Generate Summary for Encounters & Recent Letters -->
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header bg-white fw-bold small">Buat Resume Medis dari Kunjungan</div>
            <div class="list-group list-group-flush small">
                @forelse($encountersWithoutSummary as $enc)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $enc->patient?->name }} ({{ $enc->patient?->medical_record_number }})</div>
                            <small class="text-muted">{{ $enc->encounter_number }} &bull; {{ $enc->polyclinic?->name ?? '-' }}</small>
                        </div>
                        <a href="{{ route('documents.encounter.summary', $enc) }}" class="btn btn-sm btn-outline-primary">Generate</a>
                    </div>
                @empty
                    <div class="list-group-item text-muted py-3">Semua kunjungan terbaru sudah memiliki resume medis.</div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-bold small">Surat Keterangan &amp; Rujukan Terbit</div>
            <div class="list-group list-group-flush small">
                @forelse($documents as $doc)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $doc->title }}</div>
                            <small class="text-muted"><code>{{ $doc->document_number }}</code> &bull; {{ $doc->patient?->name }}</small>
                        </div>
                        <a href="{{ route('documents.pdf', $doc) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i></a>
                    </div>
                @empty
                    <div class="list-group-item text-muted py-3">Belum ada surat medis terbit.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
