@extends('layouts.app')

@section('title', 'Indikator Mutu Rumah Sakit')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Manajemen Indikator Mutu Rumah Sakit</h4>
        <p class="text-muted small mb-0">Pemantauan BOR, ALOS, TOI, BTO, NDR, GDR, Waktu Tunggu, Identifikasi Pasien, Hand Hygiene &amp; Mutu Unit dengan status Merah/Kuning/Hijau.</p>
    </div>
    @if(auth()->user()->hasPermission('quality.manage'))
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addQualityModal"><i class="bi bi-plus-circle me-1"></i> Input Capaian Mutu</button>
    @endif
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.quality.index'),
    'exportBaseUrl' => route('management.quality.export'),
    'showUnitFilter' => false,
])

<div class="row g-2 mb-4">
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile h-100"><div class="card-body p-3"><div class="small text-muted">Total Indikator Mutu</div><div class="fs-4 fw-bold">{{ $summary['total'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile green h-100"><div class="card-body p-3"><div class="small text-muted">Sesuai Target (Hijau)</div><div class="fs-4 fw-bold text-success">{{ $summary['green'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile amber h-100"><div class="card-body p-3"><div class="small text-muted">Perlu Perhatian (Kuning)</div><div class="fs-4 fw-bold text-warning-emphasis">{{ $summary['yellow'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile danger h-100"><div class="card-body p-3"><div class="small text-muted">Di Bawah Target (Merah)</div><div class="fs-4 fw-bold text-danger">{{ $summary['red'] }}</div></div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart text-success me-2"></i>Grafik Capaian vs Target Indikator Mutu</div>
            <div class="card-body"><canvas id="qualityChart" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-award text-primary me-2"></i>Matriks Capaian Indikator Mutu</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small simrs-datatable">
                    <thead><tr><th>Kode</th><th>Indikator</th><th>Kategori</th><th>Unit</th><th class="text-end">Target</th><th class="text-end">Capaian</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($indicators as $ind)
                            <tr>
                                <td class="fw-semibold">{{ $ind->indicator_code }}</td>
                                <td>{{ $ind->indicator_name }}</td>
                                <td>{{ $ind->category }}</td>
                                <td>{{ $ind->department?->name ?? 'RS' }}</td>
                                <td class="text-end">{{ $ind->comparison_operator }} {{ $ind->target_value }} {{ $ind->unit_label }}</td>
                                <td class="text-end fw-bold">{{ $ind->actual_value }} {{ $ind->unit_label }}</td>
                                <td>
                                    <span class="badge {{ $ind->status_color === 'green' ? 'bg-success' : ($ind->status_color === 'yellow' ? 'bg-warning text-dark' : 'bg-danger') }}">
                                        {{ $ind->status_color === 'green' ? 'HIJAU (TERCAPAI)' : ($ind->status_color === 'yellow' ? 'KUNING (WASPADA)' : 'MERAH (KRITIS)') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->hasPermission('quality.manage'))
<div class="modal fade" id="addQualityModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('management.quality.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h6 class="modal-title fw-bold">Input Capaian Indikator Mutu</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body small row g-2">
        <div class="col-md-4"><label class="form-label">Kode</label><input type="text" name="indicator_code" class="form-control form-control-sm" placeholder="IND-RM" required></div>
        <div class="col-md-8"><label class="form-label">Nama Indikator</label><input type="text" name="indicator_name" class="form-control form-control-sm" required></div>
        <div class="col-md-6"><label class="form-label">Kategori</label><select name="category" class="form-select form-select-sm"><option value="Pelayanan">Pelayanan</option><option value="Mutu Nasional">Mutu Nasional</option><option value="Keselamatan Pasien">Keselamatan Pasien</option><option value="Unit">Unit</option></select></div>
        <div class="col-md-6"><label class="form-label">Unit</label><select name="department_id" class="form-select form-select-sm"><option value="">Rumah Sakit</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Tahun</label><input type="number" name="period_year" class="form-control form-control-sm" value="{{ $filter['year'] }}" required></div>
        <div class="col-md-3"><label class="form-label">Bulan</label><input type="number" name="period_month" class="form-control form-control-sm" min="1" max="12" value="{{ $filter['month'] }}" required></div>
        <div class="col-md-3"><label class="form-label">Operator</label><select name="comparison_operator" class="form-select form-select-sm"><option value=">=">&ge;</option><option value="<=">&le;</option></select></div>
        <div class="col-md-3"><label class="form-label">Satuan</label><input type="text" name="unit_label" class="form-control form-control-sm" value="%" required></div>
        <div class="col-md-6"><label class="form-label">Target</label><input type="number" step="0.01" name="target_value" class="form-control form-control-sm" required></div>
        <div class="col-md-6"><label class="form-label">Capaian Aktual</label><input type="number" step="0.01" name="actual_value" class="form-control form-control-sm" required></div>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Simpan Capaian</button></div>
</form></div></div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const inds = @json($indicators);
    new Chart(document.getElementById('qualityChart'), {
        type: 'bar',
        data: {
            labels: inds.map(i => i.indicator_code),
            datasets: [
                { label: 'Target', data: inds.map(i => Number(i.target_value)), backgroundColor: '#94a3b8' },
                { label: 'Capaian Aktual', data: inds.map(i => Number(i.actual_value)), backgroundColor: inds.map(i => i.status_color === 'green' ? '#15803d' : (i.status_color === 'yellow' ? '#d97706' : '#dc2626')) }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
