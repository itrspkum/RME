@extends('layouts.app')

@section('title', 'Manajemen SDM Rumah Sakit')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Manajemen Sumber Daya Manusia (SDM)</h4>
        <p class="text-muted small mb-0">Pemantauan dokter, perawat, nakes lain, non-medis, kehadiran, shift, lembur, pelatihan, kompetensi &amp; kinerja.</p>
    </div>
    @if(auth()->user()->hasPermission('hr.manage'))
        <div class="d-flex gap-2">
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addEmployeeModal"><i class="bi bi-person-plus me-1"></i> Tambah SDM</button>
            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addShiftModal"><i class="bi bi-calendar-check me-1"></i> Catat Shift/Absensi</button>
        </div>
    @endif
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.hr.index'),
    'exportBaseUrl' => route('management.hr.export'),
    'showUnitFilter' => false,
])

<div class="row g-2 mb-4">
    @php
        $hrCards = [
            ['Total Karyawan', $kpis['total_employees'], ''],
            ['Dokter / Perawat', $kpis['doctors_count'].' / '.$kpis['nurses_count'], 'lightblue'],
            ['Nakes Lain / Non-Medis', $kpis['other_health_count'].' / '.$kpis['non_medical_count'], ''],
            ['Aktif / Cuti / Tidak Hadir', $kpis['active_count'].' / '.$kpis['leave_count'].' / '.$kpis['absent_count'], 'amber'],
            ['Jadwal Shift / Lembur', $kpis['shifts_count'].' shift ('.$kpis['overtime_hours'].' jam)', 'lightblue'],
            ['Pelatihan & Rata-rata Kinerja', $kpis['trainings_count'].' diklat &bull; '.$kpis['avg_performance'], 'green'],
        ];
    @endphp
    @foreach($hrCards as [$lbl, $val, $tile])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card exec-kpi-tile {{ $tile }} h-100"><div class="card-body p-2 px-3">
                <div class="text-muted" style="font-size:0.72rem;">{!! $lbl !!}</div>
                <div class="fw-bold text-dark">{!! $val !!}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-building me-2 text-primary"></i>Tenaga &amp; Kinerja per Unit</div>
            <div class="card-body"><canvas id="hrDeptChart" height="165"></canvas></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-calendar2-week me-2 text-success"></i>Jadwal Shift &amp; Kehadiran Periode</div>
            <div class="table-responsive" style="max-height:270px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Tanggal</th><th>Pegawai</th><th>Unit</th><th>Shift</th><th>Lembur</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($shifts as $s)
                            <tr>
                                <td>{{ $s->shift_date?->format('d/m/Y') }}</td>
                                <td class="fw-semibold">{{ $s->employee?->name }}</td>
                                <td>{{ $s->department?->name ?? '-' }}</td>
                                <td>{{ $s->shift_name }}</td>
                                <td>{{ $s->overtime_hours }} jam</td>
                                <td><span class="badge bg-info-subtle text-dark">{{ strtoupper($s->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-people me-2 text-primary"></i>Daftar Pegawai, Kompetensi &amp; Kinerja</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small simrs-datatable">
            <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Jabatan</th><th>Unit</th><th>Status</th><th>Kompetensi/STR</th><th class="text-end">Kinerja</th></tr></thead>
            <tbody>
                @foreach($employees as $emp)
                    <tr>
                        <td>{{ $emp->employee_code }}</td>
                        <td class="fw-semibold">{{ $emp->name }}</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $emp->category)) }}</td>
                        <td>{{ $emp->position }}</td>
                        <td>{{ $emp->department?->name ?? '-' }}</td>
                        <td><span class="badge {{ $emp->employment_status === 'aktif' ? 'bg-success' : 'bg-warning text-dark' }}">{{ strtoupper($emp->employment_status) }}</span></td>
                        <td><span class="badge {{ $emp->competency_status === 'valid' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ strtoupper($emp->competency_status) }}</span></td>
                        <td class="text-end fw-bold">{{ $emp->performance_score }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->hasPermission('hr.manage'))
<div class="modal fade" id="addEmployeeModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('management.hr.employees.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h6 class="modal-title fw-bold">Tambah Data SDM</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body small row g-2">
        <div class="col-md-4"><label class="form-label">Kode Pegawai</label><input type="text" name="employee_code" class="form-control form-control-sm" required></div>
        <div class="col-md-8"><label class="form-label">Nama Lengkap</label><input type="text" name="name" class="form-control form-control-sm" required></div>
        <div class="col-md-6"><label class="form-label">Kategori</label><select name="category" class="form-select form-select-sm"><option value="dokter">Dokter</option><option value="perawat">Perawat</option><option value="nakes_lain">Tenaga Kesehatan Lain</option><option value="non_medis">Tenaga Nonmedis</option></select></div>
        <div class="col-md-6"><label class="form-label">Jabatan</label><input type="text" name="position" class="form-control form-control-sm" required></div>
        <div class="col-md-6"><label class="form-label">Unit</label><select name="department_id" class="form-select form-select-sm">@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Status</label><select name="employment_status" class="form-select form-select-sm"><option value="aktif">Aktif</option><option value="cuti">Cuti</option><option value="nonaktif">Nonaktif</option></select></div>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Simpan</button></div>
</form></div></div>

<div class="modal fade" id="addShiftModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('management.hr.shifts-attendance.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h6 class="modal-title fw-bold">Catat Shift / Kehadiran</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body small row g-2">
        <div class="col-md-6"><label class="form-label">Tipe</label><select name="record_type" class="form-select form-select-sm"><option value="shift">Jadwal Shift</option><option value="attendance">Kehadiran Harian</option></select></div>
        <div class="col-md-6"><label class="form-label">Tanggal</label><input type="date" name="date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required></div>
        <div class="col-12"><label class="form-label">Karyawan</label><select name="employee_id" class="form-select form-select-sm">@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} — {{ $e->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Shift</label><select name="shift_name" class="form-select form-select-sm"><option value="Pagi">Pagi</option><option value="Siang">Siang</option><option value="Malam">Malam</option><option value="Non-Shift">Non-Shift</option></select></div>
        <div class="col-md-4"><label class="form-label">Status Absen</label><select name="attendance_status" class="form-select form-select-sm"><option value="hadir">Hadir</option><option value="terlambat">Terlambat</option><option value="cuti">Cuti</option><option value="izin">Izin</option><option value="alpha">Alpha</option></select></div>
        <div class="col-md-4"><label class="form-label">Lembur (Jam)</label><input type="number" step="0.5" name="overtime_hours" class="form-control form-control-sm" value="0"></div>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-success btn-sm">Simpan</button></div>
</form></div></div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const byDept = @json($byDepartment);
    new Chart(document.getElementById('hrDeptChart'), {
        type: 'bar',
        data: { labels: byDept.map(d => d.department), datasets: [{ label: 'Jumlah Pegawai', data: byDept.map(d => d.total), backgroundColor: '#0d47a1' }] },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
    });
});
</script>
@endpush
