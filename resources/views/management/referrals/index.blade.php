@extends('layouts.app')

@section('title', 'Manajemen Rujukan RS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Manajemen Rujukan Masuk &amp; Keluar</h4>
        <p class="text-muted small mb-0">Pemantauan rujukan dari FKTP, fasilitas asal/tujuan, sebaran kecamatan, poli, dan diagnosis.</p>
    </div>
    @if(auth()->user()->hasPermission('referrals.manage'))
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addReferralModal"><i class="bi bi-plus-circle me-1"></i> Catat Rujukan</button>
    @endif
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.referrals.index'),
    'exportBaseUrl' => route('management.referrals.export'),
    'showUnitFilter' => false,
])

<div class="row g-2 mb-4">
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile h-100"><div class="card-body p-3"><div class="small text-muted">Total Rujukan</div><div class="fs-4 fw-bold">{{ $kpis['total_referrals'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile green h-100"><div class="card-body p-3"><div class="small text-muted">Rujukan Masuk</div><div class="fs-4 fw-bold text-success">{{ $kpis['incoming_count'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile amber h-100"><div class="card-body p-3"><div class="small text-muted">Rujukan Keluar</div><div class="fs-4 fw-bold text-warning-emphasis">{{ $kpis['outgoing_count'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile lightblue h-100"><div class="card-body p-3"><div class="small text-muted">Rujukan dari FKTP</div><div class="fs-4 fw-bold text-primary">{{ $kpis['fktp_count'] }}</div></div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up text-primary me-2"></i>Tren Rujukan Bulanan</div>
            <div class="card-body"><canvas id="referralTrendChart" height="140"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-geo-alt text-success me-2"></i>Sebaran per Faskes, Kecamatan &amp; Diagnosis</div>
            <div class="card-body small">
                <div class="row">
                    <div class="col-md-6"><strong>Top Faskes:</strong><ul class="mt-1">@foreach($byFacility as $f => $cnt)<li>{{ $f }}: <strong>{{ $cnt }}</strong></li>@endforeach</ul></div>
                    <div class="col-md-6"><strong>Per Kecamatan:</strong><ul class="mt-1">@foreach($byDistrict as $d => $cnt)<li>{{ $d }}: <strong>{{ $cnt }}</strong></li>@endforeach</ul></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Daftar Transaksi Rujukan</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 small simrs-datatable">
            <thead><tr><th>No. Rujukan</th><th>Arah</th><th>Tanggal</th><th>Pasien</th><th>Faskes Asal</th><th>Faskes Tujuan</th><th>Kecamatan</th><th>Poli</th><th>Diagnosis</th></tr></thead>
            <tbody>
                @foreach($referrals as $r)
                    <tr>
                        <td class="fw-semibold">{{ $r->referral_number }}</td>
                        <td><span class="badge {{ $r->direction === 'masuk' ? 'bg-success' : 'bg-warning text-dark' }}">{{ strtoupper($r->direction) }}</span></td>
                        <td>{{ $r->referral_date?->format('d/m/Y') }}</td>
                        <td>{{ $r->patient?->name ?? '-' }}</td>
                        <td>{{ $r->origin_facility_name }}</td>
                        <td>{{ $r->destination_facility_name }}</td>
                        <td>{{ $r->district_name ?? '-' }}</td>
                        <td>{{ $r->polyclinic?->name ?? '-' }}</td>
                        <td><strong>{{ $r->icd10_code }}</strong> {{ $r->diagnosis_name }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->hasPermission('referrals.manage'))
<div class="modal fade" id="addReferralModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('management.referrals.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h6 class="modal-title fw-bold">Catat Rujukan Baru</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body small row g-2">
        <div class="col-md-6"><label class="form-label">Arah Rujukan</label><select name="direction" class="form-select form-select-sm"><option value="masuk">Rujukan Masuk</option><option value="keluar">Rujukan Keluar</option></select></div>
        <div class="col-md-6"><label class="form-label">Tanggal</label><input type="date" name="referral_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required></div>
        <div class="col-md-6"><label class="form-label">Pasien</label><select name="patient_id" class="form-select form-select-sm"><option value="">-</option>@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->medical_record_number }} — {{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Jenis Faskes Asal</label><select name="origin_facility_type" class="form-select form-select-sm"><option value="FKTP">FKTP</option><option value="Puskesmas">Puskesmas</option><option value="Klinik">Klinik</option><option value="RS Lain">RS Lain</option></select></div>
        <div class="col-md-6"><label class="form-label">Faskes Asal</label><input type="text" name="origin_facility_name" class="form-control form-control-sm" required></div>
        <div class="col-md-6"><label class="form-label">Faskes Tujuan</label><input type="text" name="destination_facility_name" class="form-control form-control-sm" value="RS PKU Muhammadiyah Pamotan" required></div>
        <div class="col-md-6"><label class="form-label">Kecamatan</label><input type="text" name="district_name" class="form-control form-control-sm"></div>
        <div class="col-md-6"><label class="form-label">Poli Tujuan</label><select name="polyclinic_id" class="form-select form-select-sm"><option value="">-</option>@foreach($polyclinics as $po)<option value="{{ $po->id }}">{{ $po->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Kode ICD-10</label><input type="text" name="icd10_code" class="form-control form-control-sm"></div>
        <div class="col-md-8"><label class="form-label">Diagnosis</label><input type="text" name="diagnosis_name" class="form-control form-control-sm"></div>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Simpan</button></div>
</form></div></div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const t = @json($monthlyTrend);
    new Chart(document.getElementById('referralTrendChart'), {
        type: 'bar',
        data: {
            labels: t.map(x => x.ym),
            datasets: [
                { label: 'Rujukan Masuk', data: t.map(x => Number(x.masuk)), backgroundColor: '#15803d' },
                { label: 'Rujukan Keluar', data: t.map(x => Number(x.keluar)), backgroundColor: '#d97706' }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
