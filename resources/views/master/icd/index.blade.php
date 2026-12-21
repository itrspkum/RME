@extends('layouts.app')

@section('title', 'Master ICD-10 & ICD-9-CM')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="fw-bold mb-0">Master Diagnosis ICD-10 &amp; Prosedur ICD-9-CM</h4><p class="text-muted small mb-0">Referensi kode terminologi standar Kemenkes, Casemix INA-CBG, dan SATUSEHAT FHIR.</p></div>
    @if($canManage)
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importIcdModal"><i class="bi bi-upload me-1"></i> Import CSV</button>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#icdModal" id="btnNewIcd"><i class="bi bi-plus-lg me-1"></i> Tambah Kode</button>
        </div>
    @endif
</div>

@include('master.partials.nav-tabs')
@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'icd10' ? 'active fw-bold' : '' }}" href="{{ route('master.icd.index', ['tab' => 'icd10']) }}">ICD-10 Diagnosis <span class="badge bg-primary ms-1">{{ $icd10Count }}</span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'icd9cm' ? 'active fw-bold' : '' }}" href="{{ route('master.icd.index', ['tab' => 'icd9cm']) }}">ICD-9-CM Prosedur <span class="badge bg-info text-dark ms-1">{{ $icd9cmCount }}</span></a>
    </li>
</ul>

<div class="card mb-3"><div class="card-body"><form method="GET" action="{{ route('master.icd.index') }}" class="row g-2"><input type="hidden" name="tab" value="{{ $tab }}"><div class="col-md-10"><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari kode atau deskripsi diagnosis/prosedur..."></div><div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary w-100">Cari</button><a href="{{ route('master.icd.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a></div></form></div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode</th><th>Nama (English)</th><th>Nama (Indonesia)</th><th>Bab / Chapter</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($codes as $item)
                    <tr>
                        <td><span class="badge bg-primary-subtle text-primary fs-6">{{ $item->code }}</span></td>
                        <td class="fw-semibold">{{ $item->name_en }}</td>
                        <td>{{ $item->name_id ?? '-' }}</td>
                        <td class="text-muted">{{ $item->chapter ?? '-' }}</td>
                        <td class="text-end text-nowrap">
                            @if($canManage)
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-icd" data-action="{{ route('master.icd.update', $item->id) }}" data-item='@json($item)'><i class="bi bi-pencil-square"></i></button>
                                <form method="POST" action="{{ route('master.icd.destroy', $item->id) }}" class="d-inline" onsubmit="return confirm('Hapus kode {{ $item->code }}?');">@csrf @method('DELETE')<input type="hidden" name="type" value="{{ $tab }}"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data kode {{ strtoupper($tab) }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($codes->hasPages())<div class="card-footer bg-white">{{ $codes->links() }}</div>@endif
</div>

<div class="modal fade" id="icdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="icdForm" method="POST" action="{{ route('master.icd.store') }}" class="modal-content">
            @csrf <input type="hidden" name="_method" id="icdMethod" value="POST">
            <input type="hidden" name="type" value="{{ $tab }}">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="icdTitle">Tambah Kode {{ strtoupper($tab) }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Kode *</label><input type="text" name="code" id="icCode" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Nama (English) *</label><input type="text" name="name_en" id="icEn" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Nama (Indonesia)</label><input type="text" name="name_id" id="icId" class="form-control"></div>
                <div class="mb-0"><label class="form-label small fw-semibold">Chapter</label><input type="text" name="chapter" id="icChap" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="importIcdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('master.icd.import') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Import Kode ICD dari CSV</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body small">
                <p class="text-muted">Format kolom CSV: <code>code,name_en,name_id,chapter</code></p>
                <div class="mb-3"><label class="form-label fw-semibold">Jenis Kode</label><select name="type" class="form-select"><option value="icd10" @selected($tab === 'icd10')>ICD-10</option><option value="icd9cm" @selected($tab === 'icd9cm')>ICD-9-CM</option></select></div>
                <div class="mb-0"><label class="form-label fw-semibold">File CSV</label><input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Import Sekarang</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('icdForm');
    document.getElementById('btnNewIcd')?.addEventListener('click', () => { form.reset(); form.action = '{{ route('master.icd.store') }}'; document.getElementById('icdMethod').value = 'POST'; document.getElementById('icdTitle').textContent = 'Tambah Kode {{ strtoupper($tab) }}'; });
    document.querySelectorAll('.btn-edit-icd').forEach((btn) => {
        btn.addEventListener('click', () => {
            const x = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action; document.getElementById('icdMethod').value = 'PUT'; document.getElementById('icdTitle').textContent = 'Edit Kode {{ strtoupper($tab) }}';
            document.getElementById('icCode').value = x.code || ''; document.getElementById('icEn').value = x.name_en || '';
            document.getElementById('icId').value = x.name_id || ''; document.getElementById('icChap').value = x.chapter || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('icdModal')).show();
        });
    });
});
</script>
@endpush
