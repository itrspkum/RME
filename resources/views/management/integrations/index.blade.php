@extends('layouts.app')

@section('title', 'Monitoring SATUSEHAT & Integrasi BPJS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard SATUSEHAT FHIR R4 &amp; Integrasi BPJS / RS Online</h4>
        <p class="text-muted small mb-0">Pemantauan status pengiriman aktual berdasarkan respons HTTP 2xx sistem tujuan. Status sukses tidak pernah ditampilkan tanpa respons berhasil aktual.</p>
    </div>
    @if(auth()->user()->hasPermission('satusehat.view'))
        <a href="{{ route('satusehat.index') }}" class="btn btn-outline-primary btn-sm">Buka Modul Teknis SATUSEHAT</a>
    @endif
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.integrations.index'),
    'exportBaseUrl' => route('management.integrations.export'),
    'showUnitFilter' => false,
])

<div class="row g-2 mb-4">
    <div class="col-6 col-md-2"><div class="card exec-kpi-tile green h-100"><div class="card-body p-2 px-3"><div class="small text-muted">SATUSEHAT Sukses</div><div class="fs-4 fw-bold text-success">{{ $summary['ss_success'] }}</div></div></div></div>
    <div class="col-6 col-md-2"><div class="card exec-kpi-tile danger h-100"><div class="card-body p-2 px-3"><div class="small text-muted">SATUSEHAT Gagal</div><div class="fs-4 fw-bold text-danger">{{ $summary['ss_failed'] }}</div></div></div></div>
    <div class="col-6 col-md-2"><div class="card exec-kpi-tile amber h-100"><div class="card-body p-2 px-3"><div class="small text-muted">SATUSEHAT Pending</div><div class="fs-4 fw-bold text-warning-emphasis">{{ $summary['ss_pending'] }}</div></div></div></div>
    <div class="col-6 col-md-2"><div class="card exec-kpi-tile green h-100"><div class="card-body p-2 px-3"><div class="small text-muted">BPJS / RS Online OK</div><div class="fs-4 fw-bold text-success">{{ $summary['bpjs_success'] }}</div></div></div></div>
    <div class="col-6 col-md-2"><div class="card exec-kpi-tile danger h-100"><div class="card-body p-2 px-3"><div class="small text-muted">BPJS / RS Online Gagal</div><div class="fs-4 fw-bold text-danger">{{ $summary['bpjs_failed'] }}</div></div></div></div>
    <div class="col-6 col-md-2"><div class="card exec-kpi-tile amber h-100"><div class="card-body p-2 px-3"><div class="small text-muted">BPJS Pending</div><div class="fs-4 fw-bold text-warning-emphasis">{{ $summary['bpjs_pending'] }}</div></div></div></div>
</div>

<!-- Matriks 9 Resource SATUSEHAT & Matriks Integrasi BPJS -->
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-cloud-check text-primary me-2"></i>Monitoring 9 Resource FHIR SATUSEHAT</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Resource Type</th><th class="text-end">Sukses (2xx)</th><th class="text-end">Gagal</th><th class="text-end">Pending</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @foreach($ssResourceMatrix as $r)
                            <tr>
                                <td class="fw-semibold">{{ $r['resource_type'] }}</td>
                                <td class="text-end fw-bold text-success">{{ $r['success'] }}</td>
                                <td class="text-end fw-bold text-danger">{{ $r['failed'] }}</td>
                                <td class="text-end text-warning-emphasis">{{ $r['pending'] }}</td>
                                <td class="text-end">{{ $r['total'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-diagram-3 text-success me-2"></i>Integrasi BPJS VClaim, Antrean Online, Mobile JKN &amp; RS Online</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Platform Eksternal</th><th class="text-end">Sukses (2xx)</th><th class="text-end">Gagal</th><th class="text-end">Pending</th><th>Status API</th></tr></thead>
                    <tbody>
                        @foreach($bpjsMatrix as $bm)
                            <tr>
                                <td class="fw-semibold">{{ $bm['service_label'] }}</td>
                                <td class="text-end fw-bold text-success">{{ $bm['success'] }}</td>
                                <td class="text-end fw-bold text-danger">{{ $bm['failed'] }}</td>
                                <td class="text-end text-warning-emphasis">{{ $bm['pending'] }}</td>
                                <td>
                                    @if($bm['failed'] > 0)
                                        <span class="badge bg-warning text-dark">Ada Error / Retry Diperlukan</span>
                                    @elseif($bm['success'] > 0)
                                        <span class="badge bg-success">Respons 2xx Terverifikasi</span>
                                    @else
                                        <span class="badge bg-secondary">Menunggu Sinkronisasi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Log SATUSEHAT & Log BPJS dengan Tombol Retry -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Log Pengiriman SATUSEHAT &amp; Error Detail</div>
            <div class="table-responsive" style="max-height:320px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Resource</th><th>HTTP</th><th>Status</th><th>Pesan Error</th><th>Retry</th></tr></thead>
                    <tbody>
                        @forelse($ssLogs as $log)
                            <tr>
                                <td class="fw-semibold">{{ $log->resource_type }}<br><small class="text-muted">{{ $log->encounter?->encounter_number }}</small></td>
                                <td>{{ $log->response_status ?? '-' }}</td>
                                <td><span class="badge {{ $log->status === 'success' ? 'bg-success' : ($log->status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ strtoupper($log->status) }}</span></td>
                                <td class="text-danger">{{ $log->error_message ?? '-' }}</td>
                                <td>
                                    @if($log->status === 'failed' && (auth()->user()->hasPermission('integrations.manage') || auth()->user()->hasPermission('satusehat.manage')))
                                        <form method="POST" action="{{ route('management.integrations.satusehat.retry', $log) }}">@csrf<button class="btn btn-outline-primary btn-sm py-0 px-2">Retry</button></form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada log SATUSEHAT di periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Log Pengiriman BPJS &amp; RS Online</div>
            <div class="table-responsive" style="max-height:320px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Layanan</th><th>Ref</th><th>HTTP</th><th>Status</th><th>Error</th><th>Retry</th></tr></thead>
                    <tbody>
                        @forelse($bpjsLogs as $blog)
                            <tr>
                                <td class="fw-semibold">{{ strtoupper($blog->service_name) }}</td>
                                <td>{{ $blog->reference_number }}</td>
                                <td>{{ $blog->response_status ?? '-' }}</td>
                                <td><span class="badge {{ $blog->status === 'success' ? 'bg-success' : ($blog->status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ strtoupper($blog->status) }}</span></td>
                                <td class="text-danger">{{ $blog->error_message ?? '-' }}</td>
                                <td>
                                    @if($blog->status === 'failed' && auth()->user()->hasPermission('integrations.manage'))
                                        <form method="POST" action="{{ route('management.integrations.bpjs.retry', $blog) }}">@csrf<button class="btn btn-outline-primary btn-sm py-0 px-2">Retry</button></form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Belum ada log BPJS di periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
