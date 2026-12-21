@extends('layouts.app')

@section('title', 'Master Tindakan Medis')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="fw-bold mb-0">Master Data Tindakan Medis</h4><p class="text-muted small mb-0">Katalog tarif tindakan, kategori klinis, dan mapping ICD-9-CM.</p></div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#actModal" id="btnNewAct"><i class="bi bi-plus-lg me-1"></i> Tambah Tindakan</button>
    @endif
</div>

@include('master.partials.nav-tabs')
@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card mb-3"><div class="card-body"><form method="GET" action="{{ route('master.actions.index') }}" class="row g-2"><div class="col-md-10"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Kode tindakan, ICD-9-CM, atau nama tindakan..."></div><div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Cari</button><a href="{{ route('master.actions.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div></form></div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode</th><th>ICD-9-CM</th><th>Nama Tindakan</th><th>Kategori / Poli</th><th>Tarif</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($actions as $act)
                    <tr>
                        <td><code>{{ $act->code }}</code></td>
                        <td><span class="badge bg-info-subtle text-dark">{{ $act->icd9cm_code ?? '-' }}</span></td>
                        <td class="fw-semibold">{{ $act->name }}</td>
                        <td>{{ $act->category }} {{ $act->polyclinic ? "({$act->polyclinic->name})" : '' }}</td>
                        <td>Rp {{ number_format((float) $act->tariff, 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap">
                            @if($canManage)
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-act" data-action="{{ route('master.actions.update', $act) }}" data-item='@json($act)'><i class="bi bi-pencil-square"></i></button>
                                <form method="POST" action="{{ route('master.actions.destroy', $act) }}" class="d-inline" onsubmit="return confirm('Hapus tindakan {{ $act->name }}?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data tindakan medis.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($actions->hasPages())<div class="card-footer bg-white">{{ $actions->links() }}</div>@endif
</div>

<div class="modal fade" id="actModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="actForm" method="POST" action="{{ route('master.actions.store') }}" class="modal-content">
            @csrf <input type="hidden" name="_method" id="actMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="actTitle">Tambah Tindakan Medis</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode Tindakan *</label><input type="text" name="code" id="aCode" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode ICD-9-CM</label><input type="text" name="icd9cm_code" id="aIcd" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kategori *</label><input type="text" name="category" id="aCat" class="form-control" value="Tindakan Medis" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Nama Tindakan *</label><input type="text" name="name" id="aName" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Tarif (Rp) *</label><input type="number" name="tariff" id="aTariff" class="form-control" value="0" min="0" required></div>
                    <div class="col-md-12"><label class="form-label small fw-semibold">Poliklinik Terkait</label><select name="polyclinic_id" id="aPoli" class="form-select"><option value="">Semua Unit</option>@foreach($polyclinics as $poli)<option value="{{ $poli->id }}">{{ $poli->name }}</option>@endforeach</select></div>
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
    const form = document.getElementById('actForm');
    document.getElementById('btnNewAct')?.addEventListener('click', () => { form.reset(); form.action = '{{ route('master.actions.store') }}'; document.getElementById('actMethod').value = 'POST'; document.getElementById('actTitle').textContent = 'Tambah Tindakan Medis'; });
    document.querySelectorAll('.btn-edit-act').forEach((btn) => {
        btn.addEventListener('click', () => {
            const a = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action; document.getElementById('actMethod').value = 'PUT'; document.getElementById('actTitle').textContent = 'Edit Tindakan Medis';
            document.getElementById('aCode').value = a.code || ''; document.getElementById('aIcd').value = a.icd9cm_code || '';
            document.getElementById('aCat').value = a.category || ''; document.getElementById('aName').value = a.name || '';
            document.getElementById('aTariff').value = a.tariff ?? 0; document.getElementById('aPoli').value = a.polyclinic_id || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('actModal')).show();
        });
    });
});
</script>
@endpush
