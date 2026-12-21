@extends('layouts.app')

@section('title', 'AI Analytics Eksekutif RS')

@section('content')
<div class="exec-hero-banner d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="badge bg-light text-primary mb-1">Read-Only Executive Decision Support</div>
        <h4 class="fw-bold mb-0"><i class="bi bi-stars me-2"></i>AI Analytics Kinerja Rumah Sakit</h4>
        <div class="small text-white-50">Dihasilkan secara analitis dari data transaksi database aktual (Periode: {{ $filter['label'] }}) &bull; Diperbarui: {{ $generatedAt }}</div>
    </div>
</div>

<div class="alert alert-info border-0 shadow-sm small mb-3">
    <i class="bi bi-shield-lock-fill me-2"></i>
    <strong>Prinsip Keamanan AI SIMRS:</strong> Modul AI Analytics bekerja secara <em>read-only</em> berbasis agregasi data aktual rumah sakit, tidak pernah mengubah data transaksi, dan tidak mengambil keputusan klinis secara otomatis.
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.ai-analytics.index'),
    'exportBaseUrl' => route('management.ai-analytics.export'),
    'showUnitFilter' => false,
])

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up text-primary me-2"></i>Tren Kunjungan 7 Hari &amp; Proyeksi ({{ $predictedNext7 }} Kunjungan)</div>
            <div class="card-body"><canvas id="aiVisitForecastChart" height="175"></canvas></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="row g-2">
            @foreach($insights as $ins)
                <div class="col-12">
                    <div class="card exec-kpi-tile {{ $ins['severity'] === 'danger' ? 'danger' : ($ins['severity'] === 'warning' ? 'amber' : ($ins['severity'] === 'success' ? 'green' : 'lightblue')) }}">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                <span class="badge bg-primary-subtle text-primary">{{ $ins['category'] }}</span>
                                <span class="small text-muted">Keyakinan: <strong>{{ $ins['confidence'] }}</strong></span>
                            </div>
                            <h6 class="fw-bold mb-1 text-dark">{{ $ins['title'] }}</h6>
                            <p class="small mb-1 text-dark">{{ $ins['analysis'] }}</p>
                            <div class="small text-success fw-semibold mb-1"><i class="bi bi-lightbulb me-1"></i>Rekomendasi: {{ $ins['recommendation'] }}</div>
                            <div class="text-muted" style="font-size:0.72rem;">Sumber Data: <code>{{ $ins['source_tables'] }}</code> &bull; Periode Analisis: {{ $ins['period'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const s = @json($dailySeries);
    const pred = @json($predictedNext7);
    const avgNext = Math.round(pred / 7);
    new Chart(document.getElementById('aiVisitForecastChart'), {
        type: 'line',
        data: {
            labels: ['H-6','H-5','H-4','H-3','H-2','H-1','Hari Ini','Proyeksi H+1..7'],
            datasets: [{
                label: 'Kunjungan Aktual & Proyeksi Harian',
                data: [...s, avgNext],
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13,110,253,0.12)',
                fill: true,
                tension: 0.3
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
