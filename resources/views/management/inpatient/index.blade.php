@extends('layouts.app')

@section('title', 'Monitoring Rawat Inap & Tempat Tidur')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Rawat Inap &amp; Manajemen Tempat Tidur</h4>
        <p class="text-muted small mb-0">Monitoring BOR, ALOS, TOI, BTO, okupansi per ruangan &amp; kelas, pasien LOS tinggi, dan mutasi ruangan.</p>
    </div>
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.inpatient.index'),
    'exportBaseUrl' => route('management.inpatient.export'),
    'showUnitFilter' => false,
])

<!-- 12 KPI Rawat Inap -->
<div class="row g-2 mb-4">
    @php
        $bedCards = [
            ['Total Tempat Tidur', $kpis['total_beds'], ''],
            ['Bed Tersedia', $kpis['available_beds'], 'green'],
            ['Bed Terisi', $kpis['occupied_beds'], 'lightblue'],
            ['Pasien Masuk / Keluar', $kpis['admitted_count'].' / '.$kpis['discharged_count'], ''],
            ['Pindah Ruang', $kpis['transfer_count'], 'amber'],
            ['Pulang / Meninggal', $kpis['home_discharged_count'].' / '.$kpis['deceased_count'], 'danger'],
            ['BOR / ALOS', $kpis['bor'].'% / '.$kpis['alos'].' hr', 'lightblue'],
            ['TOI / BTO', $kpis['toi'].' hr / '.$kpis['bto'].'x', 'green'],
        ];
    @endphp
    @foreach($bedCards as [$lbl, $val, $tile])
        <div class="col-6 col-md-3">
            <div class="card exec-kpi-tile {{ $tile }} h-100"><div class="card-body p-2 px-3">
                <div class="text-muted" style="font-size:0.72rem;">{{ $lbl }}</div>
                <div class="fw-bold text-dark fs-5">{{ $val }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart text-primary me-2"></i>Okupansi Tempat Tidur per Kelas Perawatan</div>
            <div class="card-body"><canvas id="bedOccupancyChart" height="145"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-door-open text-success me-2"></i>Monitoring Tempat Tidur per Ruangan</div>
            <div class="table-responsive" style="max-height:260px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Ruangan</th><th>Kelas</th><th class="text-end">Kapasitas</th><th class="text-end">Terisi</th><th class="text-end">Tersedia</th></tr></thead>
                    <tbody>
                        @foreach($rooms as $r)
                            @php $avail = max(0, $r->bed_capacity - $r->occupied_beds); @endphp
                            <tr>
                                <td class="fw-semibold">{{ $r->name }}</td>
                                <td>{{ $r->class_name ?? strtoupper($r->room_type) }}</td>
                                <td class="text-end">{{ $r->bed_capacity }}</td>
                                <td class="text-end fw-bold text-primary">{{ $r->occupied_beds }}</td>
                                <td class="text-end fw-bold {{ $avail === 0 ? 'text-danger' : 'text-success' }}">{{ $avail }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Pasien Rawat Inap Aktif + Warning LOS Tinggi & Potensi Pulang -->
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-lines-fill me-2 text-primary"></i>Pasien Rawat Inap Aktif, Lama Rawat (LOS) &amp; Mutasi Ruangan</span>
        <span class="badge bg-danger">{{ $highLosPatients->count() }} Pasien LOS Tinggi (&ge; 7 Hari)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small simrs-datatable">
            <thead>
                <tr>
                    <th>No. Admisi</th><th>Pasien</th><th>Ruangan / Kelas</th><th>DPJP</th><th>Tgl Masuk</th>
                    <th>LOS</th><th>Potensi Pulang</th><th>Pindah Ruangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activePatients as $p)
                    <tr class="{{ $p->is_high_los ? 'table-warning' : '' }}">
                        <td class="fw-semibold">{{ $p->admission_number }}</td>
                        <td>{{ $p->patient?->name }} <small class="text-muted">({{ $p->patient?->medical_record_number }})</small></td>
                        <td>{{ $p->room?->name }} ({{ $p->room?->class_name }})</td>
                        <td>{{ $p->attendingDoctor?->name ?? '-' }}</td>
                        <td>{{ $p->admitted_at?->format('d/m/Y') }}</td>
                        <td>
                            <span class="fw-bold">{{ $p->current_los }} hari</span>
                            @if($p->is_high_los)<span class="badge bg-danger ms-1">LOS TINGGI</span>@endif
                        </td>
                        <td>
                            @if(auth()->user()->hasPermission('inpatient.bed.manage'))
                                <form method="POST" action="{{ route('management.inpatient.readiness', $p) }}" class="d-flex gap-1">
                                    @csrf @method('PATCH')
                                    <select name="discharge_readiness" class="form-select form-select-sm py-0" style="width:130px;">
                                        <option value="perawatan" {{ $p->discharge_readiness === 'perawatan' ? 'selected' : '' }}>Perawatan</option>
                                        <option value="potensi_pulang" {{ $p->discharge_readiness === 'potensi_pulang' ? 'selected' : '' }}>Potensi Pulang</option>
                                        <option value="siap_pulang" {{ $p->discharge_readiness === 'siap_pulang' ? 'selected' : '' }}>Siap Pulang</option>
                                    </select>
                                    <button class="btn btn-outline-success btn-sm py-0 px-2">OK</button>
                                </form>
                            @else
                                <span class="badge bg-info-subtle text-dark">{{ strtoupper(str_replace('_', ' ', $p->discharge_readiness)) }}</span>
                            @endif
                        </td>
                        <td>
                            @if(auth()->user()->hasPermission('inpatient.bed.manage'))
                                <form method="POST" action="{{ route('management.inpatient.transfer', $p) }}" class="d-flex gap-1">
                                    @csrf
                                    <select name="to_room_id" class="form-select form-select-sm py-0" style="width:140px;">
                                        @foreach($rooms as $rm)
                                            <option value="{{ $rm->id }}" {{ $p->room_id === $rm->id ? 'selected' : '' }}>{{ $rm->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-outline-primary btn-sm py-0 px-2">Pindah</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada pasien rawat inap aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const byClass = @json($byClass);
    new Chart(document.getElementById('bedOccupancyChart'), {
        type: 'bar',
        data: {
            labels: byClass.map(c => c.class_name),
            datasets: [
                { label: 'Terisi', data: byClass.map(c => c.occupied), backgroundColor: '#0d6efd' },
                { label: 'Tersedia', data: byClass.map(c => c.available), backgroundColor: '#15803d' }
            ]
        },
        options: { responsive: true, scales: { x: { stacked: true }, y: { stacked: true } }, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
