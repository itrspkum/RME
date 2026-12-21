@extends('layouts.app')

@section('title', 'Master Data Ruangan')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="fw-bold mb-0">Master Data Ruangan &amp; Tempat Tidur</h4><p class="text-muted small mb-0">Ruangan rawat inap, IGD, ICU, poliklinik, kapasitas bed, dan tarif harian.</p></div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#roomModal" id="btnNewRoom"><i class="bi bi-plus-lg me-1"></i> Tambah Ruangan</button>
    @endif
</div>

@include('master.partials.nav-tabs')

@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('master.rooms.index') }}" class="row g-2">
            <div class="col-md-6"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Kode ruang, nama ruang, atau bangsal..."></div>
            <div class="col-md-4">
                <select name="room_type" class="form-select">
                    <option value="">Semua Tipe Ruangan</option>
                    @foreach(['rawat_inap' => 'Rawat Inap', 'poli' => 'Poliklinik', 'igd' => 'IGD', 'icu' => 'ICU', 'operasi' => 'Kamar Operasi', 'penunjang' => 'Penunjang'] as $k => $v)
                        <option value="{{ $k }}" @selected($roomType === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Filter</button><a href="{{ route('master.rooms.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode</th><th>Nama Ruangan</th><th>Tipe / Kelas</th><th>Bangsal</th><th>Bed (Terisi/Kapasitas)</th><th>Tarif/Hari</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($rooms as $r)
                    <tr>
                        <td><code>{{ $r->room_code }}</code></td>
                        <td class="fw-semibold">{{ $r->name }}</td>
                        <td><span class="badge bg-primary-subtle text-primary">{{ strtoupper($r->room_type) }}</span> {{ $r->class_name ?? '' }}</td>
                        <td>{{ $r->ward_name ?? '-' }}</td>
                        <td>{{ $r->occupied_beds }} / {{ $r->bed_capacity }} (Tersedia: {{ $r->available_beds }})</td>
                        <td>Rp {{ number_format((float) $r->daily_tariff, 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap">
                            @if($canManage)
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-room" data-action="{{ route('master.rooms.update', $r) }}" data-item='@json($r)'><i class="bi bi-pencil-square"></i></button>
                                <form method="POST" action="{{ route('master.rooms.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus ruangan {{ $r->name }}?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data ruangan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($rooms->hasPages())<div class="card-footer bg-white">{{ $rooms->links() }}</div>@endif
</div>

<div class="modal fade" id="roomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="roomForm" method="POST" action="{{ route('master.rooms.store') }}" class="modal-content">
            @csrf <input type="hidden" name="_method" id="roomMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="roomTitle">Tambah Ruangan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode Ruang *</label><input type="text" name="room_code" id="rmCode" class="form-control" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Nama Ruangan *</label><input type="text" name="name" id="rmName" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Tipe *</label>
                        <select name="room_type" id="rmType" class="form-select" required>
                            <option value="rawat_inap">Rawat Inap</option><option value="poli">Poliklinik</option><option value="igd">IGD</option><option value="icu">ICU</option><option value="operasi">Operasi</option><option value="penunjang">Penunjang</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Bangsal / Gedung</label><input type="text" name="ward_name" id="rmWard" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kelas</label><input type="text" name="class_name" id="rmClass" class="form-control" placeholder="VIP / Kelas 1 / 2 / 3"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kapasitas Bed *</label><input type="number" name="bed_capacity" id="rmCap" class="form-control" value="1" min="0" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Bed Terisi *</label><input type="number" name="occupied_beds" id="rmOcc" class="form-control" value="0" min="0" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Tarif Harian (Rp) *</label><input type="number" name="daily_tariff" id="rmTariff" class="form-control" value="0" min="0" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Terkait Poliklinik</label>
                        <select name="polyclinic_id" id="rmPoli" class="form-select"><option value="">- Tidak ada -</option>@foreach($polyclinics as $poli)<option value="{{ $poli->id }}">{{ $poli->name }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">SATUSEHAT Location ID</label><input type="text" name="satusehat_location_id" id="rmSsLoc" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('roomForm');
    document.getElementById('btnNewRoom')?.addEventListener('click', () => {
        form.reset(); form.action = '{{ route('master.rooms.store') }}';
        document.getElementById('roomMethod').value = 'POST'; document.getElementById('roomTitle').textContent = 'Tambah Ruangan';
    });
    document.querySelectorAll('.btn-edit-room').forEach((btn) => {
        btn.addEventListener('click', () => {
            const r = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action; document.getElementById('roomMethod').value = 'PUT'; document.getElementById('roomTitle').textContent = 'Edit Ruangan';
            document.getElementById('rmCode').value = r.room_code || ''; document.getElementById('rmName').value = r.name || '';
            document.getElementById('rmType').value = r.room_type || 'rawat_inap'; document.getElementById('rmWard').value = r.ward_name || '';
            document.getElementById('rmClass').value = r.class_name || ''; document.getElementById('rmCap').value = r.bed_capacity ?? 1;
            document.getElementById('rmOcc').value = r.occupied_beds ?? 0; document.getElementById('rmTariff').value = r.daily_tariff ?? 0;
            document.getElementById('rmPoli').value = r.polyclinic_id || ''; document.getElementById('rmSsLoc').value = r.satusehat_location_id || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('roomModal')).show();
        });
    });
});
</script>
@endpush
