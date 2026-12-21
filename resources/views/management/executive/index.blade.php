@extends('layouts.app')

@section('title', 'Dashboard Direksi SIMRS')

@section('content')
<div class="exec-hero-banner d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <div class="badge bg-success mb-1">Enterprise Hospital Executive Dashboard</div>
        <h4 class="fw-bold mb-0">Dashboard Manajemen &amp; Direksi Rumah Sakit</h4>
        <div class="small text-white-50">
            Periode Aktif: <strong class="text-white">{{ $filter['label'] }}</strong>
            &bull; Pembanding: {{ $filter['prev_label'] }}
            &bull; Perubahan Kunjungan:
            <span class="badge {{ $kpis['visits_growth_pct'] >= 0 ? 'bg-success' : 'bg-danger' }}">
                {{ $kpis['visits_growth_pct'] >= 0 ? '+' : '' }}{{ $kpis['visits_growth_pct'] }}%
            </span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('management.notifications.index') }}" class="btn btn-light btn-sm fw-semibold">
            <i class="bi bi-bell-fill text-danger me-1"></i> Pusat Warning
        </a>
        @if(auth()->user()->hasPermission('ai.analytics.view'))
            <a href="{{ route('management.ai-analytics.index') }}" class="btn btn-success btn-sm fw-semibold">
                <i class="bi bi-stars me-1"></i> AI Analytics
            </a>
        @endif
    </div>
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.executive.index'),
    'exportBaseUrl' => route('management.executive.export'),
    'polyclinics' => $polyclinics,
])

<!-- KPI Pelayanan & Kepesertaan (1-7) -->
<div class="row g-2 mb-3">
    @php
        $patientCards = [
            ['Pasien Hari Ini', $kpis['today_visits'], 'bi-people-fill', 'text-primary', ''],
            ['Rawat Jalan', $kpis['outpatient_count'], 'bi-person-walking', 'text-info', 'lightblue'],
            ['Rawat Inap Aktif', $kpis['inpatient_count'], 'bi-hospital-fill', 'text-success', 'green'],
            ['Pasien IGD', $kpis['igd_count'], 'bi-heart-pulse-fill', 'text-danger', 'danger'],
            ['Pasien BPJS', $kpis['bpjs_patients'], 'bi-shield-plus', 'text-success', 'green'],
            ['Pasien Umum', $kpis['umum_patients'], 'bi-cash-stack', 'text-primary', ''],
            ['Pasien Asuransi', $kpis['asuransi_patients'], 'bi-building-check', 'text-info', 'lightblue'],
        ];
    @endphp
    @foreach($patientCards as [$lbl, $val, $icon, $clr, $tile])
        <div class="col-6 col-md-3 col-xl">
            <div class="card kpi-card exec-kpi-tile {{ $tile }} h-100">
                <div class="card-body p-2 px-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted" style="font-size:0.72rem;">{{ $lbl }}</div>
                        <div class="fs-4 fw-bold {{ $clr }}">{{ number_format($val, 0, ',', '.') }}</div>
                    </div>
                    <i class="bi {{ $icon }} fs-4 {{ $clr }} opacity-75"></i>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- KPI Tempat Tidur & Klaim BPJS (8-13 & 17-20) -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-2">
        <div class="card exec-kpi-tile lightblue h-100"><div class="card-body p-2 px-3">
            <div class="text-muted" style="font-size:0.72rem;">BOR (Okupansi)</div>
            <div class="fs-5 fw-bold text-primary">{{ $kpis['bor'] }}%</div>
            <small class="text-muted">Ideal 60–85%</small>
        </div></div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card exec-kpi-tile green h-100"><div class="card-body p-2 px-3">
            <div class="text-muted" style="font-size:0.72rem;">ALOS / TOI / BTO</div>
            <div class="fw-bold text-success">{{ $kpis['alos'] }} hr &bull; {{ $kpis['toi'] }} hr &bull; {{ $kpis['bto'] }}x</div>
            <small class="text-muted">Efisiensi Rawat Inap</small>
        </div></div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card exec-kpi-tile h-100"><div class="card-body p-2 px-3">
            <div class="text-muted" style="font-size:0.72rem;">Bed Tersedia / Terisi</div>
            <div class="fs-5 fw-bold text-dark">{{ $kpis['available_beds'] }} / {{ $kpis['occupied_beds'] }}</div>
            <small class="text-muted">Total {{ $kpis['total_beds'] }} tempat tidur</small>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card exec-kpi-tile amber h-100"><div class="card-body p-2 px-3">
            <div class="text-muted" style="font-size:0.72rem;">Klaim BPJS (Total / Pending)</div>
            <div class="fs-5 fw-bold text-warning-emphasis">{{ $kpis['total_claims'] }} SEP / {{ $kpis['pending_claims'] }} Pending</div>
            <small class="text-muted">Casemix INA-CBG</small>
        </div></div>
    </div>
    <div class="col-12 col-md-3">
        <div class="card exec-kpi-tile danger h-100"><div class="card-body p-2 px-3">
            <div class="text-muted" style="font-size:0.72rem;">Klaim Dispute / Tidak Layak</div>
            <div class="fs-5 fw-bold text-danger">{{ $kpis['dispute_claims'] }} Dispute &bull; {{ $kpis['ineligible_claims'] }} Tidak Layak</div>
            <small class="text-muted"><a href="{{ route('management.casemix.index') }}" class="text-decoration-none">Detail Casemix &rarr;</a></small>
        </div></div>
    </div>
</div>

<!-- KPI Keuangan RS (14-16 & 21-24) - Strict RBAC finance.view -->
@if($includeFinance)
<div class="row g-2 mb-4">
    @php
        $finCards = [
            ['Total Pendapatan RS', $kpis['total_income'], 'Target: Rp '.number_format($kpis['revenue_target'], 0, ',', '.')." ({$kpis['target_realization_pct']}%)", 'green', 'text-success'],
            ['Total Pengeluaran', $kpis['total_expense'], 'Surplus: Rp '.number_format($kpis['total_income'] - $kpis['total_expense'], 0, ',', '.'), 'danger', 'text-danger'],
            ['Piutang BPJS', $kpis['bpjs_receivable'], 'Outstanding klaim BPJS', 'amber', 'text-warning-emphasis'],
            ['Piutang Pasien Umum', $kpis['umum_receivable'], 'Tagihan pasien non-JKN', 'amber', 'text-dark'],
            ['Pendapatan Farmasi', $kpis['pharmacy_income'], 'Resep & depo farmasi', 'lightblue', 'text-primary'],
            ['Pendapatan Laboratorium', $kpis['lab_income'], 'Instalasi Lab Klinik', 'lightblue', 'text-info'],
            ['Pendapatan Radiologi', $kpis['radiology_income'], 'X-Ray, USG, CT-Scan', 'lightblue', 'text-primary'],
        ];
    @endphp
    @foreach($finCards as [$lbl, $amt, $sub, $tile, $txt])
        <div class="col-6 col-md-4 col-xl">
            <div class="card exec-kpi-tile {{ $tile }} h-100">
                <div class="card-body p-2 px-3">
                    <div class="text-muted" style="font-size:0.72rem;">{{ $lbl }}</div>
                    <div class="fw-bold {{ $txt }}" style="font-size:0.98rem;">Rp {{ number_format($amt, 0, ',', '.') }}</div>
                    <small class="text-muted" style="font-size:0.7rem;">{{ $sub }}</small>
                </div>
            </div>
        </div>
    @endforeach
</div>
@else
<div class="alert alert-light border small mb-4">
    <i class="bi bi-lock-fill text-secondary me-1"></i> Ringkasan nominal keuangan hanya ditampilkan untuk otoritas Manajemen Keuangan dan Direksi (`finance.view`).
</div>
@endif

<!-- Row 1 Charts: Kunjungan Harian + Jenis Pembayaran + Realisasi Target -->
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up text-primary me-2"></i>Grafik Kunjungan Pasien Harian (14 Hari)</div>
            <div class="card-body"><canvas id="execDailyVisitChart" height="135"></canvas></div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart text-success me-2"></i>Pasien per Jenis Pembayaran</div>
            <div class="card-body"><canvas id="execPaymentMixChart" height="185"></canvas></div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bullseye text-primary me-2"></i>Realisasi Target Rumah Sakit</div>
            <div class="card-body d-flex flex-column justify-content-center">
                <canvas id="execTargetChart" height="175"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Row 2 Charts: Pendapatan vs Pengeluaran + BOR Bulanan + Performa Unit -->
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart-line text-success me-2"></i>Pendapatan &amp; Pengeluaran Bulanan (6 Bulan)</div>
            <div class="card-body"><canvas id="execMonthlyFinanceChart" height="145"></canvas></div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-hospital text-info me-2"></i>Grafik BOR Bulanan (%)</div>
            <div class="card-body"><canvas id="execMonthlyBorChart" height="145"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-building-check text-primary me-2"></i>Performa Unit Pelayanan (Kunjungan)</div>
            <div class="card-body"><canvas id="execUnitPerfChart" height="145"></canvas></div>
        </div>
    </div>
</div>

<!-- Tabel Performa Unit & Klaim Terbaru -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-grid-3x3-gap me-2 text-primary"></i>Kinerja Unit Pelayanan &amp; Poliklinik</span>
                <a href="{{ route('management.reports.patients.index') }}" class="btn btn-outline-primary btn-sm">Laporan Pasien</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small simrs-datatable">
                    <thead>
                        <tr>
                            <th>Unit / Poli</th>
                            <th>Instalasi</th>
                            <th class="text-end">Kunjungan</th>
                            @if($includeFinance)<th class="text-end">Pendapatan Tercatat</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unitPerformance as $u)
                            <tr>
                                <td class="fw-semibold">{{ $u['name'] }}</td>
                                <td>{{ $u['department'] }}</td>
                                <td class="text-end fw-bold">{{ $u['visits_count'] }}</td>
                                @if($includeFinance)<td class="text-end">Rp {{ number_format($u['revenue'], 0, ',', '.') }}</td>@endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-file-medical me-2 text-success"></i>Status Klaim BPJS Terbaru</span>
                <a href="{{ route('management.casemix.index') }}" class="btn btn-outline-success btn-sm">Kelola Casemix</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>No. SEP</th>
                            <th>Pasien</th>
                            <th>INA-CBG</th>
                            <th class="text-end">Diajukan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentClaims as $c)
                            <tr>
                                <td class="fw-semibold">{{ $c->sep_number }}</td>
                                <td>{{ $c->patient?->name ?? '-' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $c->inacbg_code ?? '-' }}</span></td>
                                <td class="text-end">Rp {{ number_format((float) $c->submitted_amount, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ match($c->status) { 'dibayar' => 'bg-success', 'pending' => 'bg-warning text-dark', 'dispute', 'tidak_layak' => 'bg-danger', default => 'bg-primary' } }}">
                                        {{ strtoupper(str_replace('_', ' ', $c->status)) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada klaim BPJS tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const charts = @json($charts);
    const includeFinance = @json($includeFinance);
    const revTargetPct = @json($kpis['target_realization_pct']);

    new Chart(document.getElementById('execDailyVisitChart'), {
        type: 'line',
        data: {
            labels: charts.dailyVisits.labels,
            datasets: [
                { label: 'Rawat Jalan', data: charts.dailyVisits.rj, borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,0.12)', fill: true, tension: 0.3 },
                { label: 'Rawat Inap', data: charts.dailyVisits.ri, borderColor: '#15803d', backgroundColor: 'rgba(21,128,61,0.12)', fill: true, tension: 0.3 },
                { label: 'IGD', data: charts.dailyVisits.igd, borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,0.1)', fill: true, tension: 0.3 }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('execPaymentMixChart'), {
        type: 'doughnut',
        data: {
            labels: charts.paymentMix.labels,
            datasets: [{ data: charts.paymentMix.values, backgroundColor: ['#15803d', '#0d6efd', '#0284c7', '#f59e0b'] }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    const achieved = includeFinance ? Math.min(100, revTargetPct) : 0;
    new Chart(document.getElementById('execTargetChart'), {
        type: 'doughnut',
        data: {
            labels: includeFinance ? ['Realisasi Target (%)', 'Sisa Target (%)'] : ['Akses Keuangan Terbatas'],
            datasets: [{ data: includeFinance ? [achieved, Math.max(0, 100 - achieved)] : [100], backgroundColor: includeFinance ? ['#15803d', '#e2e8f0'] : ['#cbd5e1'] }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('execMonthlyFinanceChart'), {
        type: 'bar',
        data: {
            labels: charts.monthlyFinance.labels,
            datasets: [
                { label: 'Pendapatan (Rp)', data: charts.monthlyFinance.income, backgroundColor: '#15803d' },
                { label: 'Pengeluaran (Rp)', data: charts.monthlyFinance.expense, backgroundColor: '#0a2e5c' }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('execMonthlyBorChart'), {
        type: 'line',
        data: {
            labels: charts.monthlyBor.labels,
            datasets: [{ label: 'BOR (%)', data: charts.monthlyBor.values, borderColor: '#0284c7', backgroundColor: 'rgba(2,132,199,0.15)', fill: true, tension: 0.3 }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, max: 100 } }, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('execUnitPerfChart'), {
        type: 'bar',
        data: {
            labels: charts.unitPerformance.labels,
            datasets: [{ label: 'Jumlah Kunjungan', data: charts.unitPerformance.values, backgroundColor: '#0d47a1' }]
        },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
    });
});
</script>
@endpush
