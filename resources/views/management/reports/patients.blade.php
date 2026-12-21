@extends('layouts.app')

@section('title', 'Laporan Kunjungan Pasien (20 Jenis)')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Modul Laporan Pasien Terintegrasi</h4>
        <p class="text-muted small mb-0">{{ $activeReportTitle }} &bull; Periode {{ $filter['label'] }} (Pembanding {{ $filter['prev_label'] }}: {{ $prevPeriodTotal }} kunjungan)</p>
    </div>
    <span class="badge bg-primary fs-6">Total Sesuai Filter: {{ $totalFiltered }} Kunjungan</span>
</div>

@component('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.reports.patients.index'),
    'exportBaseUrl' => route('management.reports.patients.export'),
    'polyclinics' => $polyclinics,
])
    @slot('extraFields')
        <div class="col-12 col-md-3">
            <label class="form-label small fw-semibold mb-1">Jenis Laporan (20 Pilihan)</label>
            <select name="report_type" class="form-select form-select-sm">
                @foreach($reportTypes as $key => $label)
                    <option value="{{ $key }}" {{ $activeReportType === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Dokter</label>
            <select name="doctor_id" class="form-select form-select-sm">
                <option value="">Semua Dokter</option>
                @foreach($doctors as $doc)
                    <option value="{{ $doc->id }}" {{ (int) request('doctor_id') === $doc->id ? 'selected' : '' }}>{{ $doc->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Pembayaran</label>
            <select name="payment_type" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="BPJS" {{ request('payment_type') === 'BPJS' ? 'selected' : '' }}>BPJS</option>
                <option value="Umum" {{ request('payment_type') === 'Umum' ? 'selected' : '' }}>Umum</option>
                <option value="Asuransi" {{ request('payment_type') === 'Asuransi' ? 'selected' : '' }}>Asuransi</option>
            </select>
        </div>
        <div class="col-12 col-md-2">
            <label class="form-label small fw-semibold mb-1">Cari No. RM / Nama</label>
            <input type="text" name="search_rm" class="form-control form-control-sm" value="{{ request('search_rm') }}" placeholder="000001 / Nama">
        </div>
    @endslot
@endcomponent

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up text-primary me-2"></i>Grafik Tren Kunjungan Pasien</div>
            <div class="card-body"><canvas id="patientTrendChart" height="125"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-list-ol text-success me-2"></i>Rekapitulasi: {{ $activeReportTitle }}</div>
            <div class="table-responsive" style="max-height: 260px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Kategori</th><th class="text-end">Jumlah</th><th class="text-end">%</th></tr></thead>
                    <tbody>
                        @forelse($aggregation as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-end fw-bold">{{ $row['count'] }}</td>
                                <td class="text-end">{{ $row['percentage'] }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2 text-primary"></i>Daftar Detail Kunjungan Pasien</span>
        <span class="small text-muted">Menampilkan {{ $visits->count() }} dari {{ $visits->total() }} data</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small simrs-datatable">
            <thead>
                <tr>
                    <th>Waktu Kunjungan</th>
                    <th>No. Encounter</th>
                    <th>No. RM / Pasien</th>
                    <th>Unit / Poli</th>
                    <th>Dokter</th>
                    <th>Kecamatan</th>
                    <th>Pembayaran</th>
                    <th>Outcome / Status</th>
                    <th class="no-print">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visits as $v)
                    <tr>
                        <td class="text-nowrap">{{ ($v->arrived_at ?? $v->created_at)?->format('d/m/Y H:i') }}</td>
                        <td class="fw-semibold">{{ $v->encounter_number }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $v->patient?->medical_record_number ?? '-' }}</span>
                            {{ $v->patient?->name ?? '-' }}
                        </td>
                        <td>{{ $v->polyclinic?->name ?? $v->encounter_type->label() }}</td>
                        <td>{{ $v->doctor?->name ?? '-' }}</td>
                        <td>{{ $v->patient?->district_name ?? '-' }}</td>
                        <td><span class="badge bg-info-subtle text-info-emphasis">{{ $v->registration?->payment_type ?? 'Umum' }}</span></td>
                        <td><span class="badge bg-secondary-subtle text-dark">{{ strtoupper($v->visit_outcome ?? $v->status->label()) }}</span></td>
                        <td class="no-print">
                            <a href="{{ route('management.reports.patients.show', $v) }}" class="btn btn-outline-primary btn-sm py-0 px-2">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada kunjungan pasien sesuai kriteria filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $visits->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const t = @json($trendChart);
    new Chart(document.getElementById('patientTrendChart'), {
        type: 'bar',
        data: {
            labels: t.labels,
            datasets: [{ label: 'Jumlah Kunjungan', data: t.values, backgroundColor: '#0d6efd', borderRadius: 4 }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });
});
</script>
@endpush
