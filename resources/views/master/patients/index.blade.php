@extends('layouts.app')

@section('title', 'Master Data Pasien')

@section('content')
@php
    $canManage = auth()->user()->hasPermission('master.manage') || auth()->user()->hasPermission('registration.manage');
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Master Data Pasien</h4>
        <p class="text-muted small mb-0">Nomor Rekam Medis 6 digit otomatis, enkripsi NIK, data penjamin, dan riwayat alergi.</p>
    </div>
    @if($canManage)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#patientFormModal" id="btnNewPatient">
            <i class="bi bi-person-plus me-1"></i> Tambah Pasien Baru
        </button>
    @endif
</div>

@include('master.partials.nav-tabs')

@if($errors->any())
    <div class="alert alert-danger small">
        <ul class="mb-0">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('master.patients.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Cari Pasien</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="No. RM (6 digit), Nama, NIK (16 digit), atau No. HP...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Jenis Kelamin</label>
                <select name="gender" class="form-select">
                    <option value="">Semua</option>
                    <option value="L" @selected($gender === 'L')>Laki-laki</option>
                    <option value="P" @selected($gender === 'P')>Perempuan</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Penjamin</label>
                <select name="insurance_type" class="form-select">
                    <option value="">Semua</option>
                    @foreach(['Umum', 'BPJS', 'Asuransi Lain'] as $ins)
                        <option value="{{ $ins }}" @selected($insurance === $ins)>{{ $ins }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Cari</button>
                <a href="{{ route('master.patients.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. RM</th>
                    <th>Nama Pasien</th>
                    <th>NIK (Terenkripsi)</th>
                    <th>Tgl Lahir / Umur</th>
                    <th>Penjamin</th>
                    <th>Alamat &amp; Telepon</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($patients as $p)
                    <tr>
                        <td><span class="badge bg-primary fs-6">{{ $p->medical_record_number }}</span></td>
                        <td>
                            <div class="fw-semibold">{{ $p->name }}</div>
                            <span class="badge bg-light text-dark border">{{ $p->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                            @if($p->blood_type)
                                <span class="badge bg-danger-subtle text-danger">Gol: {{ $p->blood_type }}</span>
                            @endif
                            @if($p->allergy_notes)
                                <div class="text-danger mt-1" style="font-size: 0.75rem;"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $p->allergy_notes }}</div>
                            @endif
                        </td>
                        <td>
                            <code>{{ $p->masked_nik }}</code>
                            @if($p->ihs_number)
                                <div class="text-success" style="font-size: 0.74rem;">IHS: {{ $p->ihs_number }}</div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $p->birth_date?->format('d/m/Y') }}</div>
                            <div class="text-muted">{{ $p->age_text }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $p->insurance_type === 'BPJS' ? 'bg-success' : 'bg-secondary' }}">{{ $p->insurance_type }}</span>
                        </td>
                        <td>
                            <div>{{ $p->address ?? '-' }}</div>
                            <div class="text-muted">{{ $p->phone ?? '-' }}</div>
                        </td>
                        <td class="text-end text-nowrap">
                            @if(auth()->user()->hasPermission('registration.manage'))
                                <a href="{{ route('registrations.create', ['patient_id' => $p->id]) }}" class="btn btn-sm btn-outline-success" title="Daftar Kunjungan">
                                    <i class="bi bi-calendar-plus"></i>
                                </a>
                            @endif
                            @if($canManage)
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary btn-edit-patient"
                                    data-url="{{ route('master.patients.show', $p) }}"
                                    data-update-url="{{ route('master.patients.update', $p) }}"
                                    title="Edit Pasien"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            @endif
                            @if(auth()->user()->hasPermission('master.manage'))
                                <form method="POST" action="{{ route('master.patients.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Hapus pasien {{ $p->name }} (RM {{ $p->medical_record_number }})?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data pasien.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($patients->hasPages())
        <div class="card-footer bg-white">{{ $patients->links() }}</div>
    @endif
</div>

<!-- Create / Edit Patient Modal -->
<div class="modal fade" id="patientFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <form id="patientForm" method="POST" action="{{ route('master.patients.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="patientFormMethod" value="POST">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="patientModalTitle">Tambah Pasien Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">No. RM (6 Digit Otomatis)</label>
                        <input type="text" name="medical_record_number" id="pRm" class="form-control" value="{{ $nextRm }}" maxlength="6" placeholder="Otomatis: {{ $nextRm }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">NIK (16 Digit)</label>
                        <input type="text" name="nik" id="pNik" class="form-control" maxlength="16" placeholder="16 digit NIK KTP">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">IHS Number SATUSEHAT</label>
                        <input type="text" name="ihs_number" id="pIhs" class="form-control" placeholder="Opsional / sinkron tahap 8">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="pName" class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tempat Lahir</label>
                        <input type="text" name="birth_place" id="pBirthPlace" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" name="birth_date" id="pBirthDate" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="gender" id="pGender" class="form-select" required>
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Gol. Darah</label>
                        <select name="blood_type" id="pBloodType" class="form-select">
                            <option value="-">-</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Status Kawin</label>
                        <select name="marital_status" id="pMarital" class="form-select">
                            <option value="Belum Kawin">Belum Kawin</option>
                            <option value="Kawin">Kawin</option>
                            <option value="Cerai">Cerai</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">No. Telepon / HP</label>
                        <input type="text" name="phone" id="pPhone" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Jenis Penjamin <span class="text-danger">*</span></label>
                        <select name="insurance_type" id="pInsuranceType" class="form-select" required>
                            <option value="Umum">Umum</option>
                            <option value="BPJS">BPJS Kesehatan</option>
                            <option value="Asuransi Lain">Asuransi Lain</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">No. Kartu BPJS / Asuransi</label>
                        <input type="text" name="insurance_number" id="pInsuranceNumber" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Pekerjaan</label>
                        <input type="text" name="occupation" id="pOccupation" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <input type="text" name="address" id="pAddress" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Kota / Kabupaten</label>
                        <input type="text" name="regency_name" id="pRegency" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Provinsi</label>
                        <input type="text" name="province_name" id="pProvince" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kontak Darurat</label>
                        <input type="text" name="emergency_contact_name" id="pEmergencyName" class="form-control" placeholder="Nama keluarga/penanggung jawab">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">HP Kontak Darurat</label>
                        <input type="text" name="emergency_contact_phone" id="pEmergencyPhone" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Catatan Alergi</label>
                        <input type="text" name="allergy_notes" id="pAllergy" class="form-control" placeholder="Contoh: Alergi penisilin">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Data Pasien</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('patientForm');
    const methodInput = document.getElementById('patientFormMethod');
    const titleEl = document.getElementById('patientModalTitle');
    const modalEl = document.getElementById('patientFormModal');

    document.getElementById('btnNewPatient')?.addEventListener('click', () => {
        form.reset();
        form.action = '{{ route('master.patients.store') }}';
        methodInput.value = 'POST';
        titleEl.textContent = 'Tambah Pasien Baru';
        document.getElementById('pRm').value = '{{ $nextRm }}';
    });

    document.querySelectorAll('.btn-edit-patient').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                const res = await fetch(btn.dataset.url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Gagal memuat data pasien');
                const p = await res.json();

                form.action = btn.dataset.updateUrl;
                methodInput.value = 'PUT';
                titleEl.textContent = `Edit Pasien — No. RM ${p.medical_record_number}`;

                document.getElementById('pRm').value = p.medical_record_number || '';
                document.getElementById('pNik').value = p.nik || '';
                document.getElementById('pIhs').value = p.ihs_number || '';
                document.getElementById('pName').value = p.name || '';
                document.getElementById('pBirthPlace').value = p.birth_place || '';
                document.getElementById('pBirthDate').value = p.birth_date || '';
                document.getElementById('pGender').value = p.gender || 'L';
                document.getElementById('pBloodType').value = p.blood_type || '-';
                document.getElementById('pMarital').value = p.marital_status || 'Belum Kawin';
                document.getElementById('pPhone').value = p.phone || '';
                document.getElementById('pInsuranceType').value = p.insurance_type || 'Umum';
                document.getElementById('pInsuranceNumber').value = p.insurance_number || '';
                document.getElementById('pOccupation').value = p.occupation || '';
                document.getElementById('pAddress').value = p.address || '';
                document.getElementById('pRegency').value = p.regency_name || '';
                document.getElementById('pProvince').value = p.province_name || '';
                document.getElementById('pEmergencyName').value = p.emergency_contact_name || '';
                document.getElementById('pEmergencyPhone').value = p.emergency_contact_phone || '';
                document.getElementById('pAllergy').value = p.allergy_notes || '';

                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } catch (e) {
                window.SimrsToast(e.message, 'error');
            }
        });
    });
});
</script>
@endpush
