@extends('layouts.app')

@section('title', 'Master Fasilitas Kesehatan')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="fw-bold mb-0">Master Fasilitas Pelayanan Kesehatan</h4><p class="text-muted small mb-0">Data fasyankes utama, jejaring/rujukan, kode Kemkes, dan Organization ID SATUSEHAT.</p></div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#facModal" id="btnNewFac"><i class="bi bi-plus-lg me-1"></i> Tambah Fasyankes</button>
    @endif
</div>

@include('master.partials.nav-tabs')
@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode</th><th>Nama Fasyankes</th><th>Jenis / Kelas</th><th>Kota &amp; Provinsi</th><th>SATUSEHAT Org ID</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($facilities as $fac)
                    <tr>
                        <td><code>{{ $fac->code }}</code></td>
                        <td>
                            <div class="fw-semibold">{{ $fac->name }} @if($fac->is_main)<span class="badge bg-primary ms-1">Utama</span>@endif</div>
                            <div class="text-muted">{{ $fac->address ?? '-' }}</div>
                        </td>
                        <td>{{ $fac->facility_type }} {{ $fac->hospital_class ? "({$fac->hospital_class})" : '' }}</td>
                        <td>{{ $fac->city ?? '-' }}, {{ $fac->province ?? '-' }}</td>
                        <td><code>{{ $fac->satusehat_organization_id ?? 'Belum diset' }}</code></td>
                        <td class="text-end text-nowrap">
                            @if($canManage)
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-fac" data-action="{{ route('master.facilities.update', $fac) }}" data-item='@json($fac)'><i class="bi bi-pencil-square"></i></button>
                                <form method="POST" action="{{ route('master.facilities.destroy', $fac) }}" class="d-inline" onsubmit="return confirm('Hapus {{ $fac->name }}?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data fasyankes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($facilities->hasPages())<div class="card-footer bg-white">{{ $facilities->links() }}</div>@endif
</div>

<div class="modal fade" id="facModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="facForm" method="POST" action="{{ route('master.facilities.store') }}" class="modal-content">
            @csrf <input type="hidden" name="_method" id="facMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="facTitle">Tambah Fasilitas Kesehatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode Fasyankes *</label><input type="text" name="code" id="fCode" class="form-control" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Nama Fasyankes *</label><input type="text" name="name" id="fName" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Jenis *</label><input type="text" name="facility_type" id="fType" class="form-control" value="Rumah Sakit Umum" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kelas</label><input type="text" name="hospital_class" id="fClass" class="form-control" placeholder="Kelas B / C"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">SATUSEHAT Org ID</label><input type="text" name="satusehat_organization_id" id="fSsOrg" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Telepon</label><input type="text" name="phone" id="fPhone" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" id="fEmail" class="form-control"></div>
                    <div class="col-md-12"><label class="form-label small fw-semibold">Alamat</label><input type="text" name="address" id="fAddr" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kota</label><input type="text" name="city" id="fCity" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Provinsi</label><input type="text" name="province" id="fProv" class="form-control"></div>
                    <div class="col-md-4 d-flex align-items-end"><div class="form-check form-switch mb-2"><input type="hidden" name="is_main" value="0"><input class="form-check-input" type="checkbox" name="is_main" value="1" id="fMain"><label class="form-check-label small fw-semibold" for="fMain">RS Utama</label></div></div>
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
    const form = document.getElementById('facForm');
    document.getElementById('btnNewFac')?.addEventListener('click', () => { form.reset(); form.action = '{{ route('master.facilities.store') }}'; document.getElementById('facMethod').value = 'POST'; document.getElementById('facTitle').textContent = 'Tambah Fasyankes'; });
    document.querySelectorAll('.btn-edit-fac').forEach((btn) => {
        btn.addEventListener('click', () => {
            const f = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action; document.getElementById('facMethod').value = 'PUT'; document.getElementById('facTitle').textContent = 'Edit Fasyankes';
            document.getElementById('fCode').value = f.code || ''; document.getElementById('fName').value = f.name || '';
            document.getElementById('fType').value = f.facility_type || ''; document.getElementById('fClass').value = f.hospital_class || '';
            document.getElementById('fSsOrg').value = f.satusehat_organization_id || ''; document.getElementById('fPhone').value = f.phone || '';
            document.getElementById('fEmail').value = f.email || ''; document.getElementById('fAddr').value = f.address || '';
            document.getElementById('fCity').value = f.city || ''; document.getElementById('fProv').value = f.province || '';
            document.getElementById('fMain').checked = Boolean(f.is_main);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('facModal')).show();
        });
    });
});
</script>
@endpush
