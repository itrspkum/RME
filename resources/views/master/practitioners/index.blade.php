@extends('layouts.app')

@section('title', 'Master Tenaga Kesehatan')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Master Tenaga Kesehatan</h4>
        <p class="text-muted small mb-0">Perawat, Bidan, Apoteker, Analis Lab, Radiografer, dan Perekam Medis.</p>
    </div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#pracModal" id="btnNewPrac">
            <i class="bi bi-plus-lg me-1"></i> Tambah Tenaga Kesehatan
        </button>
    @endif
</div>

@include('master.partials.nav-tabs')

@if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('master.practitioners.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6"><label class="form-label small fw-semibold">Cari Nakes</label><input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Kode, Nama, atau Unit..."></div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Profesi</label>
                <select name="profession" class="form-select">
                    <option value="">Semua Profesi</option>
                    @foreach($professions as $prof)<option value="{{ $prof }}" @selected($profession === $prof)>{{ $prof }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
                <a href="{{ route('master.practitioners.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Kode</th><th>Nama</th><th>Profesi</th><th>Unit / Poli</th><th>SIP / STR</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse($practitioners as $item)
                    <tr>
                        <td><code>{{ $item->code }}</code></td>
                        <td class="fw-semibold">{{ $item->name }}</td>
                        <td><span class="badge bg-info-subtle text-dark">{{ $item->profession }}</span></td>
                        <td>{{ $item->unit_name ?? ($item->polyclinic?->name ?? '-') }}</td>
                        <td><div>SIP: {{ $item->sip ?? '-' }}</div><div class="text-muted">STR: {{ $item->str_number ?? '-' }}</div></td>
                        <td><span class="badge {{ $item->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end text-nowrap">
                            @if($canManage)
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-prac" data-action="{{ route('master.practitioners.update', $item) }}" data-item='@json($item)'><i class="bi bi-pencil-square"></i></button>
                                <form method="POST" action="{{ route('master.practitioners.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus {{ $item->name }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data tenaga kesehatan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($practitioners->hasPages())<div class="card-footer bg-white">{{ $practitioners->links() }}</div>@endif
</div>

<div class="modal fade" id="pracModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="pracForm" method="POST" action="{{ route('master.practitioners.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="pracMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="pracTitle">Tambah Tenaga Kesehatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode Nakes *</label><input type="text" name="code" id="prCode" class="form-control" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Nama Lengkap *</label><input type="text" name="name" id="prName" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Profesi *</label>
                        <select name="profession" id="prProf" class="form-select" required>@foreach($professions as $prof)<option value="{{ $prof }}">{{ $prof }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Unit Kerja</label><input type="text" name="unit_name" id="prUnit" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">NIK (16 Digit)</label><input type="text" name="nik" id="prNik" class="form-control" maxlength="16"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">No. SIP / SIK</label><input type="text" name="sip" id="prSip" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">No. STR</label><input type="text" name="str_number" id="prStr" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">IHS SATUSEHAT</label><input type="text" name="ihs_number" id="prIhs" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">No. HP</label><input type="text" name="phone" id="prPhone" class="form-control"></div>
                    <div class="col-md-6 d-flex align-items-end"><div class="form-check form-switch mb-2"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="prActive" checked><label class="form-check-label small fw-semibold" for="prActive">Aktif</label></div></div>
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
    const form = document.getElementById('pracForm');
    document.getElementById('btnNewPrac')?.addEventListener('click', () => {
        form.reset(); form.action = '{{ route('master.practitioners.store') }}';
        document.getElementById('pracMethod').value = 'POST';
        document.getElementById('pracTitle').textContent = 'Tambah Tenaga Kesehatan';
        document.getElementById('prActive').checked = true;
    });
    document.querySelectorAll('.btn-edit-prac').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action;
            document.getElementById('pracMethod').value = 'PUT';
            document.getElementById('pracTitle').textContent = 'Edit Tenaga Kesehatan';
            document.getElementById('prCode').value = p.code || '';
            document.getElementById('prName').value = p.name || '';
            document.getElementById('prProf').value = p.profession || 'Perawat';
            document.getElementById('prUnit').value = p.unit_name || '';
            document.getElementById('prNik').value = p.nik || '';
            document.getElementById('prSip').value = p.sip || '';
            document.getElementById('prStr').value = p.str_number || '';
            document.getElementById('prIhs').value = p.ihs_number || '';
            document.getElementById('prPhone').value = p.phone || '';
            document.getElementById('prActive').checked = Boolean(p.is_active);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('pracModal')).show();
        });
    });
});
</script>
@endpush
