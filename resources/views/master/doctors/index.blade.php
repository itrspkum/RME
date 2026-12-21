@extends('layouts.app')

@section('title', 'Master Data Dokter')

@section('content')
@php $canManage = auth()->user()->hasPermission('master.manage'); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Master Data Dokter</h4>
        <p class="text-muted small mb-0">Dokter umum &amp; spesialis, poliklinik tugas, SIP/STR, dan IHS Practitioner SATUSEHAT.</p>
    </div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#doctorModal" id="btnNewDoctor">
            <i class="bi bi-plus-lg me-1"></i> Tambah Dokter
        </button>
    @endif
</div>

@include('master.partials.nav-tabs')

@if($errors->any())
    <div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('master.doctors.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Cari Dokter</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Kode, Nama, Spesialisasi, atau SIP...">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Poliklinik</label>
                <select name="polyclinic_id" class="form-select">
                    <option value="">Semua Poliklinik</option>
                    @foreach($polyclinics as $poli)
                        <option value="{{ $poli->id }}" @selected((string) $polyclinicId === (string) $poli->id)>{{ $poli->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
                <a href="{{ route('master.doctors.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Dokter &amp; Spesialisasi</th>
                    <th>Poliklinik</th>
                    <th>SIP / STR / IHS</th>
                    <th>Tarif Konsul</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($doctors as $doc)
                    <tr>
                        <td><code>{{ $doc->code }}</code></td>
                        <td>
                            <div class="fw-semibold">{{ $doc->name }}</div>
                            <div class="text-muted">{{ $doc->specialization }}</div>
                        </td>
                        <td>{{ $doc->polyclinic?->name ?? '-' }}</td>
                        <td>
                            <div>SIP: {{ $doc->sip ?? '-' }}</div>
                            <div class="text-muted">STR: {{ $doc->str_number ?? '-' }}</div>
                        </td>
                        <td>Rp {{ number_format((float) $doc->consultation_fee, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge {{ $doc->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                {{ $doc->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            @if($canManage)
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-doctor"
                                    data-action="{{ route('master.doctors.update', $doc) }}"
                                    data-item='@json($doc)'>
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form method="POST" action="{{ route('master.doctors.destroy', $doc) }}" class="d-inline" onsubmit="return confirm('Hapus dokter {{ $doc->name }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data dokter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($doctors->hasPages())<div class="card-footer bg-white">{{ $doctors->links() }}</div>@endif
</div>

<div class="modal fade" id="doctorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="doctorForm" method="POST" action="{{ route('master.doctors.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="doctorMethod" value="POST">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="doctorModalTitle">Tambah Dokter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode Dokter *</label><input type="text" name="code" id="dCode" class="form-control" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar *</label><input type="text" name="name" id="dName" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Spesialisasi *</label><input type="text" name="specialization" id="dSpec" class="form-control" required></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Poliklinik Utama</label>
                        <select name="polyclinic_id" id="dPoli" class="form-select">
                            <option value="">- Pilih Poliklinik -</option>
                            @foreach($polyclinics as $poli)<option value="{{ $poli->id }}">{{ $poli->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">NIK (16 Digit)</label><input type="text" name="nik" id="dNik" class="form-control" maxlength="16"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">No. SIP</label><input type="text" name="sip" id="dSip" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">No. STR</label><input type="text" name="str_number" id="dStr" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">IHS SATUSEHAT</label><input type="text" name="ihs_number" id="dIhs" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">No. Telepon</label><input type="text" name="phone" id="dPhone" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Tarif Konsultasi (Rp) *</label><input type="number" name="consultation_fee" id="dFee" class="form-control" value="150000" min="0" required></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tautkan Akun Login</label>
                        <select name="user_id" id="dUser" class="form-select">
                            <option value="">- Tidak ditautkan -</option>
                            @foreach($doctorUsers as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->username }})</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="dActive" checked>
                            <label class="form-check-label small fw-semibold" for="dActive">Dokter Aktif Praktik</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('doctorForm');
    document.getElementById('btnNewDoctor')?.addEventListener('click', () => {
        form.reset();
        form.action = '{{ route('master.doctors.store') }}';
        document.getElementById('doctorMethod').value = 'POST';
        document.getElementById('doctorModalTitle').textContent = 'Tambah Dokter';
        document.getElementById('dActive').checked = true;
    });

    document.querySelectorAll('.btn-edit-doctor').forEach((btn) => {
        btn.addEventListener('click', () => {
            const d = JSON.parse(btn.dataset.item);
            form.action = btn.dataset.action;
            document.getElementById('doctorMethod').value = 'PUT';
            document.getElementById('doctorModalTitle').textContent = 'Edit Data Dokter';
            document.getElementById('dCode').value = d.code || '';
            document.getElementById('dName').value = d.name || '';
            document.getElementById('dSpec').value = d.specialization || '';
            document.getElementById('dPoli').value = d.polyclinic_id || '';
            document.getElementById('dNik').value = d.nik || '';
            document.getElementById('dSip').value = d.sip || '';
            document.getElementById('dStr').value = d.str_number || '';
            document.getElementById('dIhs').value = d.ihs_number || '';
            document.getElementById('dPhone').value = d.phone || '';
            document.getElementById('dFee').value = d.consultation_fee || 0;
            document.getElementById('dUser').value = d.user_id || '';
            document.getElementById('dActive').checked = Boolean(d.is_active);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('doctorModal')).show();
        });
    });
});
</script>
@endpush
