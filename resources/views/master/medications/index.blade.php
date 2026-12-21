@extends('layouts.app')

@section('title', 'Master Data Obat')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage') || auth()->user()->hasPermission('support.pharmacy.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="fw-bold mb-0">Master Data Obat &amp; Kode KFA</h4><p class="text-muted small mb-0">Katalog obat rumah sakit, stok minimum, harga satuan, dan kode KFA SATUSEHAT.</p></div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#medModal" id="btnNewMed"><i class="bi bi-plus-lg me-1"></i> Tambah Obat</button>
    @endif
</div>

@include('master.partials.nav-tabs')
@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('master.medications.index') }}" class="row g-2">
            <div class="col-md-7"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Kode obat, KFA, nama obat, atau zat aktif..."></div>
            <div class="col-md-3">
                <select name="dosage_form" class="form-select"><option value="">Semua Sediaan</option>@foreach($dosageForms as $df)<option value="{{ $df }}" @selected($dosageForm === $df)>{{ $df }}</option>@endforeach</select>
            </div>
            <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Filter</button><a href="{{ route('master.medications.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode / KFA</th><th>Nama Obat &amp; Generik</th><th>Sediaan / Kekuatan</th><th>Stok</th><th>Harga</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($medications as $m)
                    <tr>
                        <td><div><code>{{ $m->code }}</code></div><small class="text-muted">KFA: {{ $m->kfa_code ?? '-' }}</small></td>
                        <td><div class="fw-semibold">{{ $m->name }}</div><small class="text-muted">{{ $m->generic_name ?? '-' }}</small></td>
                        <td>{{ $m->dosage_form }} ({{ $m->strength ?? '-' }})</td>
                        <td><span class="badge {{ $m->isLowStock() ? 'bg-danger' : 'bg-success-subtle text-success' }}">{{ $m->stock }} {{ $m->unit }}</span></td>
                        <td>Rp {{ number_format((float) $m->price, 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap">
                            @if($canManage)<button type="button" class="btn btn-sm btn-outline-primary btn-edit-med" data-action="{{ route('master.medications.update', $m) }}" data-item='@json($m)'><i class="bi bi-pencil-square"></i></button>@endif
                            @if(auth()->user()->hasPermission('master.manage'))
                                <form method="POST" action="{{ route('master.medications.destroy', $m) }}" class="d-inline" onsubmit="return confirm('Hapus obat {{ $m->name }}?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data obat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($medications->hasPages())<div class="card-footer bg-white">{{ $medications->links() }}</div>@endif
</div>

<div class="modal fade" id="medModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="medForm" method="POST" action="{{ route('master.medications.store') }}" class="modal-content">
            @csrf <input type="hidden" name="_method" id="medMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="medTitle">Tambah Obat</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode Obat *</label><input type="text" name="code" id="mCode" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode KFA SATUSEHAT</label><input type="text" name="kfa_code" id="mKfa" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kategori</label><input type="text" name="category" id="mCat" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Nama Dagang / Obat *</label><input type="text" name="name" id="mName" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Nama Generik</label><input type="text" name="generic_name" id="mGen" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Sediaan *</label><select name="dosage_form" id="mForm" class="form-select" required>@foreach($dosageForms as $df)<option value="{{ $df }}">{{ $df }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kekuatan</label><input type="text" name="strength" id="mStr" class="form-control" placeholder="500 mg"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Satuan *</label><input type="text" name="unit" id="mUnit" class="form-control" value="Tablet" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Stok *</label><input type="number" name="stock" id="mStock" class="form-control" value="0" min="0" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Stok Minimum *</label><input type="number" name="min_stock" id="mMin" class="form-control" value="10" min="0" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Harga Satuan (Rp) *</label><input type="number" name="price" id="mPrice" class="form-control" value="0" min="0" required></div>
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
    const form = document.getElementById('medForm');
    document.getElementById('btnNewMed')?.addEventListener('click', () => { form.reset(); form.action = '{{ route('master.medications.store') }}'; document.getElementById('medMethod').value = 'POST'; document.getElementById('medTitle').textContent = 'Tambah Obat'; });
    document.querySelectorAll('.btn-edit-med').forEach((btn) => {
        btn.addEventListener('click', () => {
            const m = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action; document.getElementById('medMethod').value = 'PUT'; document.getElementById('medTitle').textContent = 'Edit Obat';
            document.getElementById('mCode').value = m.code || ''; document.getElementById('mKfa').value = m.kfa_code || '';
            document.getElementById('mCat').value = m.category || ''; document.getElementById('mName').value = m.name || '';
            document.getElementById('mGen').value = m.generic_name || ''; document.getElementById('mForm').value = m.dosage_form || 'Tablet';
            document.getElementById('mStr').value = m.strength || ''; document.getElementById('mUnit').value = m.unit || 'Tablet';
            document.getElementById('mStock').value = m.stock ?? 0; document.getElementById('mMin').value = m.min_stock ?? 10;
            document.getElementById('mPrice').value = m.price ?? 0;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('medModal')).show();
        });
    });
});
</script>
@endpush
