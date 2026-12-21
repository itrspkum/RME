@extends('layouts.app')

@section('title', 'Master Data Poliklinik')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="fw-bold mb-0">Master Data Poliklinik</h4><p class="text-muted small mb-0">Unit layanan rawat jalan, IGD, kuota harian, dan Location ID SATUSEHAT.</p></div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#poliModal" id="btnNewPoli"><i class="bi bi-plus-lg me-1"></i> Tambah Poliklinik</button>
    @endif
</div>

@include('master.partials.nav-tabs')

@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('master.polyclinics.index') }}" class="row g-2">
            <div class="col-md-10"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari kode, nama poli, atau instalasi..."></div>
            <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Cari</button><a href="{{ route('master.polyclinics.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode</th><th>Nama Poliklinik</th><th>Instalasi / Lantai</th><th>Kuota Harian</th><th>Dokter / Ruang</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($polyclinics as $poli)
                    <tr>
                        <td><code>{{ $poli->code }}</code></td>
                        <td class="fw-semibold">{{ $poli->name }}</td>
                        <td>{{ $poli->department ?? '-' }} ({{ $poli->floor ?? '-' }})</td>
                        <td>{{ $poli->daily_quota }} pasien</td>
                        <td>{{ $poli->doctors_count }} dokter / {{ $poli->rooms_count }} ruang</td>
                        <td><span class="badge {{ $poli->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $poli->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end text-nowrap">
                            @if($canManage)
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-poli" data-action="{{ route('master.polyclinics.update', $poli) }}" data-item='@json($poli)'><i class="bi bi-pencil-square"></i></button>
                                <form method="POST" action="{{ route('master.polyclinics.destroy', $poli) }}" class="d-inline" onsubmit="return confirm('Hapus poliklinik {{ $poli->name }}?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data poliklinik.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($polyclinics->hasPages())<div class="card-footer bg-white">{{ $polyclinics->links() }}</div>@endif
</div>

<div class="modal fade" id="poliModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="poliForm" method="POST" action="{{ route('master.polyclinics.store') }}" class="modal-content">
            @csrf <input type="hidden" name="_method" id="poliMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="poliTitle">Tambah Poliklinik</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode Poli *</label><input type="text" name="code" id="poCode" class="form-control" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Nama Poliklinik *</label><input type="text" name="name" id="poName" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Instalasi</label><input type="text" name="department" id="poDept" class="form-control" value="Rawat Jalan"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Lantai</label><input type="text" name="floor" id="poFloor" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kuota Harian *</label><input type="number" name="daily_quota" id="poQuota" class="form-control" value="50" min="1" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">SATUSEHAT Location ID</label><input type="text" name="satusehat_location_id" id="poSsLoc" class="form-control"></div>
                    <div class="col-md-6 d-flex align-items-end"><div class="form-check form-switch mb-2"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="poActive" checked><label class="form-check-label small fw-semibold" for="poActive">Poli Aktif</label></div></div>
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
    const form = document.getElementById('poliForm');
    document.getElementById('btnNewPoli')?.addEventListener('click', () => {
        form.reset(); form.action = '{{ route('master.polyclinics.store') }}';
        document.getElementById('poliMethod').value = 'POST'; document.getElementById('poliTitle').textContent = 'Tambah Poliklinik'; document.getElementById('poActive').checked = true;
    });
    document.querySelectorAll('.btn-edit-poli').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action; document.getElementById('poliMethod').value = 'PUT'; document.getElementById('poliTitle').textContent = 'Edit Poliklinik';
            document.getElementById('poCode').value = p.code || ''; document.getElementById('poName').value = p.name || '';
            document.getElementById('poDept').value = p.department || ''; document.getElementById('poFloor').value = p.floor || '';
            document.getElementById('poQuota').value = p.daily_quota || 50; document.getElementById('poSsLoc').value = p.satusehat_location_id || '';
            document.getElementById('poActive').checked = Boolean(p.is_active);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('poliModal')).show();
        });
    });
});
</script>
@endpush
