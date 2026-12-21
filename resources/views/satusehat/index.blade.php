@extends('layouts.app')

@section('title', 'Monitoring Integrasi SATUSEHAT FHIR R4')

@section('content')
@php $canManage = auth()->user()->hasPermission('satusehat.manage'); @endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Monitoring SATUSEHAT FHIR R4</h4>
        <p class="text-muted small mb-0">
            Environment: <span class="badge {{ $config->environment === 'production' ? 'bg-success' : 'bg-warning text-dark' }}">{{ strtoupper($config->environment) }}</span>
            &bull; Mode: <span class="badge bg-light text-dark border">{{ $config->simulation_mode ? 'Simulasi / Dry-Run' : 'Live HTTP FHIR R4' }}</span>
            &bull; Org ID: <code>{{ $config->organization_id ?: '-' }}</code>
        </p>
    </div>
    @if($canManage)
        <div class="d-flex gap-2">
            @if($kpis['failed'] > 0)
                <form method="POST" action="{{ route('satusehat.logs.retry-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-warning btn-sm">
                        <i class="bi bi-arrow-repeat me-1"></i> Retry Semua Gagal ({{ $kpis['failed'] }})
                    </button>
                </form>
            @endif
            <a href="{{ route('satusehat.config') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-gear me-1"></i> Konfigurasi &amp; Lookup IHS
            </a>
        </div>
    @endif
</div>

<!-- KPI Row -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3 col-xl"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Total Pengiriman</div><h4 class="fw-bold mb-0 text-primary">{{ $kpis['total'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3 col-xl"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Sukses Terkirim</div><h4 class="fw-bold mb-0 text-success">{{ $kpis['success'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3 col-xl"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Menunggu / Pending</div><h4 class="fw-bold mb-0 text-warning">{{ $kpis['pending'] }}</h4>
    </div></div></div>
    <div class="col-6 col-md-3 col-xl"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Gagal (Perlu Retry)</div><h4 class="fw-bold mb-0 text-danger">{{ $kpis['failed'] }}</h4>
    </div></div></div>
    <div class="col-12 col-xl"><div class="card h-100"><div class="card-body py-2 px-3">
        <div class="text-muted small">Tingkat Keberhasilan</div><h4 class="fw-bold mb-0 text-dark">{{ $kpis['success_rate'] }}%</h4>
    </div></div></div>
</div>

<div class="row g-3 mb-3">
    <!-- Resource Breakdown Chart -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold small">Distribusi Resource FHIR R4 Terkirim</div>
            <div class="card-body">
                <canvas id="satusehatResourceChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Encounters Ready to Sync -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold small d-flex justify-content-between align-items-center">
                <span>Kunjungan Siap / Belum Sinkron Penuh ke SATUSEHAT</span>
                <span class="badge bg-light text-dark border">{{ $pendingEncounters->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead><tr><th>Encounter</th><th>Pasien (No. RM / IHS)</th><th>Poli &amp; Dokter</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @forelse($pendingEncounters as $enc)
                            <tr>
                                <td><code>{{ $enc->encounter_number }}</code></td>
                                <td>
                                    <div class="fw-semibold">{{ $enc->patient?->name }} ({{ $enc->patient?->medical_record_number }})</div>
                                    <small class="text-muted">IHS: {{ $enc->patient?->ihs_number ?? 'Simulasi/Belum' }}</small>
                                </td>
                                <td>{{ $enc->polyclinic?->name ?? '-' }}<div class="text-muted">{{ $enc->doctor?->name ?? '-' }}</div></td>
                                <td><span class="badge bg-{{ $enc->satusehat_status === 'failed' ? 'danger' : 'warning text-dark' }}">{{ strtoupper($enc->satusehat_status) }}</span></td>
                                <td class="text-end">
                                    @if($canManage)
                                        <form method="POST" action="{{ route('satusehat.encounters.sync', $enc) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-cloud-upload me-1"></i>Kirim Bundle</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Seluruh kunjungan telah tersinkronisasi ke SATUSEHAT.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Logs -->
<div class="card mb-3"><div class="card-body py-2">
    <form method="GET" action="{{ route('satusehat.index') }}" class="row g-2">
        <div class="col-md-5"><input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari SATUSEHAT ID, Encounter, Resource, atau Error..."></div>
        <div class="col-md-3">
            <select name="resource_type" class="form-select form-select-sm">
                <option value="">Semua Resource FHIR</option>
                @foreach(['Patient', 'Practitioner', 'Encounter', 'Condition', 'Observation', 'Procedure', 'MedicationRequest', 'MedicationDispense', 'ServiceRequest', 'DiagnosticReport'] as $rt)
                    <option value="{{ $rt }}" @selected($resourceType === $rt)>{{ $rt }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="success" @selected($status === 'success')>Sukses</option>
                <option value="pending" @selected($status === 'pending')>Pending</option>
                <option value="failed" @selected($status === 'failed')>Gagal</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1"><button type="submit" class="btn btn-sm btn-primary w-100">Filter</button><a href="{{ route('satusehat.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
    </form>
</div></div>

<div class="card">
    <div class="card-header bg-white fw-bold small">Riwayat Log Pengiriman API FHIR R4</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
            <thead><tr><th>Waktu</th><th>Resource &amp; Encounter</th><th>SATUSEHAT ID</th><th>HTTP / Status</th><th>Keterangan</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ ($log->sent_at ?? $log->created_at)?->format('d/m/Y H:i:s') }}</td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary">{{ $log->resource_type }}</span>
                            <div class="text-muted">{{ $log->encounter?->encounter_number ?? '-' }}</div>
                        </td>
                        <td><code>{{ $log->satusehat_id ?? '-' }}</code></td>
                        <td>
                            <span class="badge bg-{{ $log->statusBadgeColor() }}">{{ strtoupper($log->status) }}</span>
                            @if($log->response_status)<span class="text-muted">({{ $log->response_status }})</span>@endif
                            @if($log->retry_count > 0)<div class="text-muted" style="font-size:0.72rem;">Retry: {{ $log->retry_count }}x</div>@endif
                        </td>
                        <td>{{ \Illuminate\Support\Str::limit($log->error_message ?: $log->endpoint, 55) }}</td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-view-payload" data-payload="{{ $log->request_payload }}" data-response="{{ $log->response_body }}" title="Lihat JSON Payload">
                                <i class="bi bi-code-slash"></i>
                            </button>
                            @if($canManage && $log->status !== 'success')
                                <form method="POST" action="{{ route('satusehat.logs.retry', $log) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Kirim Ulang"><i class="bi bi-arrow-repeat"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada log pengiriman SATUSEHAT.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="card-footer bg-white">{{ $logs->links() }}</div>@endif
</div>

<!-- JSON Payload Modal -->
<div class="modal fade" id="payloadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title fw-bold">Inspeksi Payload FHIR R4 &amp; Respons</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body small">
                <label class="fw-bold mb-1">Request JSON:</label>
                <pre id="modalReqJson" class="bg-light p-2 rounded border" style="max-height: 240px; overflow: auto;"></pre>
                <label class="fw-bold mb-1 mt-2">Response JSON:</label>
                <pre id="modalResJson" class="bg-light p-2 rounded border" style="max-height: 200px; overflow: auto;"></pre>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('satusehatResourceChart');
    if (ctx && typeof Chart !== 'undefined') {
        const labels = @json($resourceStats->pluck('resource_type'));
        const values = @json($resourceStats->pluck('total')->map(fn ($v) => (int) $v));
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels.length ? labels : ['Belum ada data'],
                datasets: [{
                    label: 'Jumlah Resource',
                    data: values.length ? values : [0],
                    backgroundColor: '#0d6efd',
                    borderRadius: 6,
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    document.querySelectorAll('.btn-view-payload').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('modalReqJson').textContent = btn.dataset.payload || '{}';
            document.getElementById('modalResJson').textContent = btn.dataset.response || '{}';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('payloadModal')).show();
        });
    });
});
</script>
@endpush
