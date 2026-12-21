@extends('layouts.app')

@section('title', 'Master Laboratorium')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage') || auth()->user()->hasPermission('support.lab.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="fw-bold mb-0">Master Pemeriksaan Laboratorium</h4><p class="text-muted small mb-0">Parameter pemeriksaan lab, spesimen, nilai rujukan, tarif, dan kode LOINC SATUSEHAT.</p></div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#labModal" id="btnNewLab"><i class="bi bi-plus-lg me-1"></i> Tambah Parameter Lab</button>
    @endif
</div>

@include('master.partials.nav-tabs')
@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card mb-3"><div class="card-body"><form method="GET" action="{{ route('master.lab-tests.index') }}" class="row g-2"><div class="col-md-10"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Kode lab, LOINC, nama pemeriksaan, atau kategori..."></div><div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Cari</button><a href="{{ route('master.lab-tests.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div></form></div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode / LOINC</th><th>Nama Pemeriksaan</th><th>Kategori &amp; Spesimen</th><th>Nilai Rujukan</th><th>Tarif</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($labTests as $lab)
                    <tr>
                        <td><div><code>{{ $lab->code }}</code></div><small class="text-muted">LOINC: {{ $lab->loinc_code ?? '-' }}</small></td>
                        <td class="fw-semibold">{{ $lab->name }}</td>
                        <td>{{ $lab->category }} &bull; {{ $lab->specimen_type }}</td>
                        <td>{{ $lab->normal_range ?? '-' }} {{ $lab->unit ?? '' }}</td>
                        <td>Rp {{ number_format((float) $lab->tariff, 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap">
                            @if($canManage)<button type="button" class="btn btn-sm btn-outline-primary btn-edit-lab" data-action="{{ route('master.lab-tests.update', $lab) }}" data-item='@json($lab)'><i class="bi bi-pencil-square"></i></button>@endif
                            @if(auth()->user()->hasPermission('master.manage'))
                                <form method="POST" action="{{ route('master.lab-tests.destroy', $lab) }}" class="d-inline" onsubmit="return confirm('Hapus {{ $lab->name }}?');">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data pemeriksaan laboratorium.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($labTests->hasPages())<div class="card-footer bg-white">{{ $labTests->links() }}</div>@endif
</div>

<div class="modal fade" id="labModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="labForm" method="POST" action="{{ route('master.lab-tests.store') }}" class="modal-content">
            @csrf <input type="hidden" name="_method" id="labMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="labTitle">Tambah Pemeriksaan Lab</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode Lab *</label><input type="text" name="code" id="lCode" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode LOINC</label><input type="text" name="loinc_code" id="lLoinc" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kategori *</label><input type="text" name="category" id="lCat" class="form-control" value="Hematologi" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Nama Pemeriksaan *</label><input type="text" name="name" id="lName" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Spesimen *</label><input type="text" name="specimen_type" id="lSpec" class="form-control" value="Darah Vena" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Satuan</label><input type="text" name="unit" id="lUnit" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Nilai Rujukan</label><input type="text" name="normal_range" id="lRange" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Tarif (Rp) *</label><input type="number" name="tariff" id="lTariff" class="form-control" value="0" min="0" required></div>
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
    const form = document.getElementById('labForm');
    document.getElementById('btnNewLab')?.addEventListener('click', () => { form.reset(); form.action = '{{ route('master.lab-tests.store') }}'; document.getElementById('labMethod').value = 'POST'; document.getElementById('labTitle').textContent = 'Tambah Pemeriksaan Lab'; });
    document.querySelectorAll('.btn-edit-lab').forEach((btn) => {
        btn.addEventListener('click', () => {
            const l = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action; document.getElementById('labMethod').value = 'PUT'; document.getElementById('labTitle').textContent = 'Edit Pemeriksaan Lab';
            document.getElementById('lCode').value = l.code || ''; document.getElementById('lLoinc').value = l.loinc_code || '';
            document.getElementById('lCat').value = l.category || ''; document.getElementById('lName').value = l.name || '';
            document.getElementById('lSpec').value = l.specimen_type || ''; document.getElementById('lUnit').value = l.unit || '';
            document.getElementById('lRange').value = l.normal_range || ''; document.getElementById('lTariff').value = l.tariff ?? 0;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('labModal')).show();
        });
    });
});
</script>
@endpush
