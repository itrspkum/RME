@extends('layouts.app')

@section('title', 'Dashboard Utama')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Dashboard Utama SIMRS EMR</h4>
        <p class="text-muted small mb-0">Ringkasan operasional pelayanan rumah sakit, rekam medis elektronik, dan kesiapan SATUSEHAT FHIR R4.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="small text-muted" id="lastRefreshedLabel">Diperbarui: {{ now()->format('d/m/Y H:i:s') }}</span>
        <button type="button" id="refreshDashboardBtn" class="btn btn-primary btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i> Muat Ulang Statistik
        </button>
    </div>
</div>

@if(!$clinicalModulesReady)
    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center gap-3 mb-4">
        <i class="bi bi-info-circle-fill fs-4 text-primary"></i>
        <div class="small">
            <strong>Tahap 1 Aktif (Fondasi, Keamanan, RBAC &amp; Dashboard):</strong>
            Statistik pengguna, role, dan audit trail sudah terhubung langsung ke database MySQL/MariaDB.
            Angka kunjungan klinis, diagnosis, dan SATUSEHAT akan otomatis terisi saat modul Tahap 2–9 diimplementasikan.
        </div>
    </div>
@endif

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Kunjungan Hari Ini</div>
                    <h3 class="fw-bold mb-0 text-primary" id="kpiTodayVisits">{{ $kpis['today_visits'] }}</h3>
                </div>
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Rawat Jalan</div>
                    <h3 class="fw-bold mb-0 text-info" id="kpiOutpatient">{{ $kpis['outpatient_count'] }}</h3>
                </div>
                <div class="kpi-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-person-walking"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Rawat Inap Aktif</div>
                    <h3 class="fw-bold mb-0 text-success" id="kpiInpatient">{{ $kpis['inpatient_count'] }}</h3>
                </div>
                <div class="kpi-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-hospital"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Pasien IGD</div>
                    <h3 class="fw-bold mb-0 text-danger" id="kpiIgd">{{ $kpis['igd_count'] }}</h3>
                </div>
                <div class="kpi-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-heart-pulse-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Total Rekam Medis</div>
                    <h3 class="fw-bold mb-0 text-dark" id="kpiMedicalRecords">{{ $kpis['medical_records_count'] }}</h3>
                </div>
                <div class="kpi-icon bg-secondary bg-opacity-10 text-secondary">
                    <i class="bi bi-file-medical-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">SATUSEHAT Terkirim</div>
                    <h3 class="fw-bold mb-0 text-success" id="kpiSatusehatRate">{{ $kpis['satusehat_success_rate'] }}%</h3>
                    <small class="text-muted" id="kpiSatusehatDetail">{{ $kpis['satusehat_success'] }} sukses / {{ $kpis['satusehat_failed'] }} gagal</small>
                </div>
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-cloud-check-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 1 -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-graph-up me-2 text-primary"></i>Grafik Kunjungan Pasien (7 Hari Terakhir)</span>
                <span class="badge bg-light text-secondary border">RJ &bull; RI &bull; IGD</span>
            </div>
            <div class="card-body">
                <canvas id="visitTrendChart" height="110"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cloud-upload me-2 text-primary"></i>Status Pengiriman SATUSEHAT</span>
                <span class="badge {{ $systemStats['satusehat_env'] === 'PRODUCTION' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $systemStats['satusehat_env'] }}</span>
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                <canvas id="satusehatStatusChart" height="190"></canvas>
                <div class="row text-center mt-3 small">
                    <div class="col-4">
                        <div class="fw-bold text-success" id="ssSuccessCount">{{ $kpis['satusehat_success'] }}</div>
                        <div class="text-muted">Success</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-warning" id="ssPendingCount">{{ $kpis['satusehat_pending'] }}</div>
                        <div class="text-muted">Pending</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-danger" id="ssFailedCount">{{ $kpis['satusehat_failed'] }}</div>
                        <div class="text-muted">Failed</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 2 -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-clipboard2-data me-2 text-primary"></i>Statistik Diagnosis Terbanyak (ICD-10)
            </div>
            <div class="card-body">
                <canvas id="topDiagnosesChart" height="130"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-person-hearts me-2 text-primary"></i>Statistik Kunjungan Dokter
            </div>
            <div class="card-body">
                <canvas id="doctorStatsChart" height="130"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- System Readiness & Recent Audit Logs -->
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-layers me-2 text-primary"></i>Status Kesiapan Modul SIMRS</span>
                <span class="badge bg-primary">{{ $systemStats['active_users'] }}/{{ $systemStats['total_users'] }} User Aktif</span>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @foreach($moduleStatuses as $module)
                        <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                            <div>
                                <div class="fw-medium small">{{ $module['name'] }}</div>
                                <small class="text-muted">{{ $module['stage'] }}</small>
                            </div>
                            @if($module['ready'])
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-check-circle me-1"></i>Aktif
                                </span>
                            @else
                                <span class="badge bg-light text-secondary border">Terjadwal</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-shield-check me-2 text-primary"></i>Aktivitas Audit Trail Terbaru ({{ $systemStats['audit_today'] }} hari ini)</span>
                @if(auth()->user()->hasPermission('audit.view'))
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-primary btn-sm">Lihat Semua</a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAudits as $log)
                            <tr>
                                <td class="text-nowrap text-muted">{{ $log->created_at?->format('d/m H:i:s') }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $log->username ?? '-' }}</span>
                                    @if($log->role_code)
                                        <span class="badge bg-light text-secondary border ms-1">{{ $log->role_code }}</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary">{{ $log->action }}</span></td>
                                <td>{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada catatan audit.</td>
                            </tr>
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
    const initialVisitTrend = @json($visitTrend);
    const initialDiagnoses = @json($topDiagnoses);
    const initialDoctorStats = @json($doctorStats);
    const initialKpis = @json($kpis);

    const visitCtx = document.getElementById('visitTrendChart').getContext('2d');
    const visitChart = new Chart(visitCtx, {
        type: 'line',
        data: {
            labels: initialVisitTrend.labels,
            datasets: [
                {
                    label: 'Rawat Jalan',
                    data: initialVisitTrend.outpatient,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.12)',
                    fill: true,
                    tension: 0.35
                },
                {
                    label: 'Rawat Inap',
                    data: initialVisitTrend.inpatient,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    fill: true,
                    tension: 0.35
                },
                {
                    label: 'IGD',
                    data: initialVisitTrend.igd,
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    fill: true,
                    tension: 0.35
                }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    const ssCtx = document.getElementById('satusehatStatusChart').getContext('2d');
    const satusehatChart = new Chart(ssCtx, {
        type: 'doughnut',
        data: {
            labels: ['Success', 'Pending', 'Failed'],
            datasets: [{
                data: [initialKpis.satusehat_success, initialKpis.satusehat_pending, initialKpis.satusehat_failed],
                backgroundColor: ['#198754', '#ffc107', '#dc3545'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            cutout: '65%',
            plugins: { legend: { position: 'bottom' } }
        }
    });

    const diagCtx = document.getElementById('topDiagnosesChart').getContext('2d');
    const diagChart = new Chart(diagCtx, {
        type: 'bar',
        data: {
            labels: initialDiagnoses.labels,
            datasets: [{
                label: 'Jumlah Kasus',
                data: initialDiagnoses.values,
                backgroundColor: '#0d6efd',
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    const docCtx = document.getElementById('doctorStatsChart').getContext('2d');
    const docChart = new Chart(docCtx, {
        type: 'bar',
        data: {
            labels: initialDoctorStats.labels,
            datasets: [{
                label: 'Kunjungan',
                data: initialDoctorStats.values,
                backgroundColor: '#0dcaf0',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    // AJAX Refresh Dashboard
    const refreshBtn = document.getElementById('refreshDashboardBtn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', async () => {
            refreshBtn.disabled = true;
            try {
                const response = await fetch('{{ route('dashboard.stats') }}', {
                    headers: { 'Accept': 'application/json' }
                });
                if (!response.ok) throw new Error('Gagal memuat ulang statistik');
                const data = await response.json();

                document.getElementById('kpiTodayVisits').textContent = data.kpis.today_visits;
                document.getElementById('kpiOutpatient').textContent = data.kpis.outpatient_count;
                document.getElementById('kpiInpatient').textContent = data.kpis.inpatient_count;
                document.getElementById('kpiIgd').textContent = data.kpis.igd_count;
                document.getElementById('kpiMedicalRecords').textContent = data.kpis.medical_records_count;
                document.getElementById('kpiSatusehatRate').textContent = data.kpis.satusehat_success_rate + '%';
                document.getElementById('kpiSatusehatDetail').textContent = `${data.kpis.satusehat_success} sukses / ${data.kpis.satusehat_failed} gagal`;
                document.getElementById('ssSuccessCount').textContent = data.kpis.satusehat_success;
                document.getElementById('ssPendingCount').textContent = data.kpis.satusehat_pending;
                document.getElementById('ssFailedCount').textContent = data.kpis.satusehat_failed;
                document.getElementById('lastRefreshedLabel').textContent = 'Diperbarui: ' + data.refreshed_at;

                visitChart.data.labels = data.visitTrend.labels;
                visitChart.data.datasets[0].data = data.visitTrend.outpatient;
                visitChart.data.datasets[1].data = data.visitTrend.inpatient;
                visitChart.data.datasets[2].data = data.visitTrend.igd;
                visitChart.update();

                satusehatChart.data.datasets[0].data = [data.kpis.satusehat_success, data.kpis.satusehat_pending, data.kpis.satusehat_failed];
                satusehatChart.update();

                diagChart.data.labels = data.topDiagnoses.labels;
                diagChart.data.datasets[0].data = data.topDiagnoses.values;
                diagChart.update();

                docChart.data.labels = data.doctorStats.labels;
                docChart.data.datasets[0].data = data.doctorStats.values;
                docChart.update();

                window.SimrsToast('Statistik dashboard berhasil diperbarui.', 'success');
            } catch (err) {
                window.SimrsToast(err.message || 'Terjadi kesalahan saat refresh.', 'error');
            } finally {
                refreshBtn.disabled = false;
            }
        });
    }
});
</script>
@endpush
