@extends('layouts.app')

@section('title', 'Master Radiologi')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage') || auth()->user()->hasPermission('support.radiology.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="fw-bold mb-0">Master Pemeriksaan Radiologi</h4><p class="text-muted small mb-0">Jenis pemeriksaan X-Ray, USG, CT-Scan, MRI, tarif, dan kode LOINC.</p></div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#radModal" id="btnNewRad"><i class="bi bi-plus-lg me-1"></i> Tambah Radiologi</button>
    @endif
</div>

@include('master.partials.nav-tabs')
@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card mb-3"><div class="card-body"><form method="GET" action="{{ route('master.radiology-tests.index') }}" class="row g-2"><div class="col-md-10"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Kode, nama pemeriksaan, atau modalitas (X-Ray/USG/CT-Scan)..."></div><div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Cari</button><a href="{{ route('master.radiology-tests.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div></form></div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode / LOINC</th><th>Nama Pemeriksaan</th><th>Modalitas</th><th>Tarif</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($radiologyTests as $rad)
                    <tr>
                        <td><div><code>{{ $rad->code }}</code></div><small class="text-muted">LOINC: {{ $rad->loinc_code ?? '-' }}</small></td>
                        <td class="fw-semibold">{{ $rad->name }}</td>
                        <td><span class="badge bg-info-subtle text-dark">{{ $rad->modality }}</span></td>
                        <td>Rp {{ number_format((float) $rad->tariff, 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap">
                            @if($canManage)<button type="button" class="btn btn-sm btn-outline-primary btn-edit-rad" data-action="{{ route('master.radiology-tests.update', $rad) }}" data-item='@json($rad)'><i class="bi bi-pencil-square"></i></button>@endif
                            @if(auth()->user()->hasPermission('master.manage'))
                                <form method="POST" action="{{ route('master.radiology-tests.destroy', $rad) }}" class="d-inline" onsubmit="return confirm('Hapus {{ $rad->name }}?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data pemeriksaan radiologi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($radiologyTests->hasPages())<div class="card-footer bg-white">{{ $radiologyTests->links() }}</div>@endif
</div>

<div class="modal fade" id="radModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="radForm" method="POST" action="{{ route('master.radiology-tests.store') }}" class="modal-content">
            @csrf <input type="hidden" name="_method" id="radMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="radTitle">Tambah Pemeriksaan Radiologi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Kode *</label><input type="text" name="code" id="rdCode" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Kode LOINC</label><input type="text" name="loinc_code" id="rdLoinc" class="form-control"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Nama Pemeriksaan *</label><input type="text" name="name" id="rdName" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Modalitas *</label><select name="modality" id="rdMod" class="form-select" required><option value="X-Ray">X-Ray</option><option value="USG">USG</option><option value="CT-Scan">CT-Scan</option><option value="MRI">MRI</option></select></div>
                <div class="mb-0"><label class="form-label small fw-semibold">Tarif (Rp) *</label><input type="number" name="tariff" id="rdTariff" class="form-control" value="0" min="0" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('radForm');
    document.getElementById('btnNewRad')?.addEventListener('click', () => { form.reset(); form.action = '{{ route('master.radiology-tests.store') }}'; document.getElementById('radMethod').value = 'POST'; document.getElementById('radTitle').textContent = 'Tambah Pemeriksaan Radiologi'; });
    document.querySelectorAll('.btn-edit-rad').forEach((btn) => {
        btn.addEventListener('click', () => {
            const r = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action; document.getElementById('radMethod').value = 'PUT'; document.getElementById('radTitle').textContent = 'Edit Pemeriksaan Radiologi';
            document.getElementById('rdCode').value = r.code || ''; document.getElementById('rdLoinc').value = r.loinc_code || '';
            document.getElementById('rdName').value = r.name || ''; document.getElementById('rdMod').value = r.modality || 'X-Ray';
            document.getElementById('rdTariff').value = r.tariff ?? 0;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('radModal')).show();
        });
    });
});
</script>
@endpush
