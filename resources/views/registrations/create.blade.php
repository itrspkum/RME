@extends('layouts.app')

@section('title', 'Daftar Kunjungan Baru')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Pendaftaran Kunjungan Pasien</h4>
        <p class="text-muted small mb-0">Pilih pasien lama atau daftarkan pasien baru (No. RM 6 digit otomatis) sekaligus membuat nomor kunjungan dan antrean.</p>
    </div>
    <a href="{{ route('registrations.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger small">
        <strong>Validasi gagal:</strong>
        <ul class="mb-0 mt-1">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('registrations.store') }}" id="registrationForm">
    @csrf
    <input type="hidden" name="patient_mode" id="patientModeInput" value="{{ old('patient_mode', 'existing') }}">
    <input type="hidden" name="patient_id" id="selectedPatientId" value="{{ old('patient_id', $preselectedPatient?->id) }}">

    <div class="row g-3">
        <!-- Left: Patient Identity -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-person-vcard me-1 text-primary"></i> 1. Identitas Pasien</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-primary" id="btnModeExisting">Pasien Lama</button>
                        <button type="button" class="btn btn-outline-primary" id="btnModeNew">Pasien Baru</button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Existing Patient Panel -->
                    <div id="existingPatientPanel">
                        <label class="form-label small fw-semibold">Cari Pasien Lama (No. RM / Nama / NIK 16 Digit / No. HP)</label>
                        <div class="input-group mb-2">
                            <input type="text" id="patientSearchInput" class="form-control" placeholder="Ketik minimal 2 karakter, contoh: 000001 atau Ahmad...">
                            <button type="button" class="btn btn-outline-primary" id="btnSearchPatient">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </div>

                        <div id="patientSearchResults" class="list-group mb-3 small"></div>

                        <div id="selectedPatientCard" class="alert alert-primary {{ ($preselectedPatient || old('patient_id')) ? '' : 'd-none' }} mb-0 small">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold fs-6" id="selName">{{ $preselectedPatient?->name ?? 'Pasien terpilih' }}</div>
                                    <div>No. RM: <span class="badge bg-primary" id="selRm">{{ $preselectedPatient?->medical_record_number ?? '-' }}</span></div>
                                    <div class="mt-1 text-muted">
                                        NIK: <span id="selNik">{{ $preselectedPatient?->masked_nik ?? '-' }}</span> &bull;
                                        JK/Umur: <span id="selGenderAge">{{ $preselectedPatient ? ($preselectedPatient->gender . ' / ' . $preselectedPatient->age_text) : '-' }}</span>
                                    </div>
                                    <div class="text-muted">Penjamin Default: <strong id="selIns">{{ $preselectedPatient?->insurance_type ?? '-' }}</strong></div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearSelectedPatient">Ganti</button>
                            </div>
                        </div>
                    </div>

                    <!-- New Patient Panel -->
                    <div id="newPatientPanel" class="d-none">
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            No. Rekam Medis 6 digit akan dibuat otomatis (estimasi: <strong>{{ $nextRm }}</strong>).
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="new_patient[name]" value="{{ old('new_patient.name') }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">NIK (16 Digit)</label>
                                <input type="text" name="new_patient[nik]" value="{{ old('new_patient.nik') }}" maxlength="16" class="form-control" placeholder="16 digit NIK KTP">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="new_patient[birth_date]" value="{{ old('new_patient.birth_date') }}" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select name="new_patient[gender]" class="form-select">
                                    <option value="L" @selected(old('new_patient.gender', 'L') === 'L')>Laki-laki (L)</option>
                                    <option value="P" @selected(old('new_patient.gender') === 'P')>Perempuan (P)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Gol. Darah</label>
                                <select name="new_patient[blood_type]" class="form-select">
                                    <option value="-">-</option>
                                    @foreach(['A', 'B', 'AB', 'O'] as $bt)
                                        <option value="{{ $bt }}" @selected(old('new_patient.blood_type') === $bt)>{{ $bt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">No. Telepon / HP</label>
                                <input type="text" name="new_patient[phone]" value="{{ old('new_patient.phone') }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Catatan Alergi</label>
                                <input type="text" name="new_patient[allergy_notes]" value="{{ old('new_patient.allergy_notes') }}" class="form-control" placeholder="Opsional">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Alamat Lengkap</label>
                                <textarea name="new_patient[address]" rows="2" class="form-control">{{ old('new_patient.address') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Visit & Queue Details -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-bold">
                    <i class="bi bi-hospital me-1 text-primary"></i> 2. Detail Kunjungan &amp; Tujuan Layanan
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tanggal Kunjungan <span class="text-danger">*</span></label>
                            <input type="date" name="registration_date" value="{{ old('registration_date', date('Y-m-d')) }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jenis Layanan <span class="text-danger">*</span></label>
                            <select name="service_type" id="serviceTypeSelect" class="form-select" required>
                                @foreach(\App\Enums\EncounterType::cases() as $type)
                                    <option value="{{ $type->value }}" @selected(old('service_type', 'rawat_jalan') === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Poliklinik / Unit Tujuan</label>
                            <select name="polyclinic_id" id="polyclinicSelect" class="form-select">
                                <option value="">- Pilih Poliklinik / Unit -</option>
                                @foreach($polyclinics as $poli)
                                    <option value="{{ $poli->id }}" @selected((string) old('polyclinic_id') === (string) $poli->id)>{{ $poli->name }} ({{ $poli->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Dokter Tujuan</label>
                            <select name="doctor_id" id="doctorSelect" class="form-select">
                                <option value="">- Pilih Dokter -</option>
                                @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" data-poli="{{ $doc->polyclinic_id }}" @selected((string) old('doctor_id') === (string) $doc->id)>
                                        {{ $doc->name }} ({{ $doc->specialization }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ruangan / Bed (Opsional / Rawat Inap / IGD)</label>
                            <select name="room_id" class="form-select">
                                <option value="">- Tanpa Penempatan Ruang -</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}" @selected((string) old('room_id') === (string) $room->id)>
                                        {{ $room->name }} [{{ strtoupper($room->room_type) }} - Sisa Bed: {{ $room->available_beds }}]
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Asal Rujukan</label>
                            <input type="text" name="referral_source" value="{{ old('referral_source', 'Datang Sendiri') }}" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Jenis Pembayaran <span class="text-danger">*</span></label>
                            <select name="payment_type" id="paymentTypeSelect" class="form-select" required>
                                @foreach(['Umum', 'BPJS', 'Asuransi Lain'] as $pay)
                                    <option value="{{ $pay }}" @selected(old('payment_type', $preselectedPatient?->insurance_type ?? 'Umum') === $pay)>{{ $pay }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">No. Kartu BPJS / Asuransi</label>
                            <input type="text" name="insurance_number" id="insuranceNumberInput" value="{{ old('insurance_number') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">No. SEP (Jika BPJS)</label>
                            <input type="text" name="sep_number" value="{{ old('sep_number') }}" class="form-control">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Keluhan Awal / Alasan Kunjungan</label>
                            <textarea name="chief_complaint_initial" rows="2" class="form-control" placeholder="Contoh: Demam sejak 3 hari, nyeri ulu hati...">{{ old('chief_complaint_initial') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-2">
                    <a href="{{ route('registrations.index') }}" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Pendaftaran &amp; Buat Antrean
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modeInput = document.getElementById('patientModeInput');
    const existingPanel = document.getElementById('existingPatientPanel');
    const newPanel = document.getElementById('newPatientPanel');
    const btnExisting = document.getElementById('btnModeExisting');
    const btnNew = document.getElementById('btnModeNew');

    function setMode(mode) {
        modeInput.value = mode;
        const isNew = mode === 'new';
        existingPanel.classList.toggle('d-none', isNew);
        newPanel.classList.toggle('d-none', !isNew);
        btnExisting.classList.toggle('btn-primary', !isNew);
        btnExisting.classList.toggle('btn-outline-primary', isNew);
        btnNew.classList.toggle('btn-primary', isNew);
        btnNew.classList.toggle('btn-outline-primary', !isNew);
    }

    setMode(modeInput.value || 'existing');
    btnExisting.addEventListener('click', () => setMode('existing'));
    btnNew.addEventListener('click', () => setMode('new'));

    // Filter doctors by selected polyclinic
    const poliSelect = document.getElementById('polyclinicSelect');
    const doctorSelect = document.getElementById('doctorSelect');
    function filterDoctors() {
        const poliId = poliSelect.value;
        Array.from(doctorSelect.options).forEach((opt) => {
            if (!opt.value) return;
            const match = !poliId || !opt.dataset.poli || opt.dataset.poli === poliId;
            opt.hidden = !match;
        });
    }
    poliSelect.addEventListener('change', filterDoctors);
    filterDoctors();

    // AJAX Patient search
    const searchInput = document.getElementById('patientSearchInput');
    const resultsBox = document.getElementById('patientSearchResults');
    const selectedIdInput = document.getElementById('selectedPatientId');
    const selectedCard = document.getElementById('selectedPatientCard');

    async function searchPatients() {
        const q = searchInput.value.trim();
        if (q.length < 2) {
            resultsBox.innerHTML = '';
            return;
        }

        const res = await fetch(`{{ route('master.patients.search') }}?q=${encodeURIComponent(q)}`, {
            headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) return;
        const items = await res.json();

        if (!items.length) {
            resultsBox.innerHTML = '<div class="list-group-item text-muted">Pasien tidak ditemukan. Gunakan tab "Pasien Baru" untuk mendaftarkan pasien baru.</div>';
            return;
        }

        const escapeHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        resultsBox.innerHTML = '';
        items.forEach((p) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
            btn.innerHTML = `
                <div>
                    <span class="badge bg-primary me-1">${escapeHtml(p.medical_record_number)}</span>
                    <strong>${escapeHtml(p.name)}</strong>
                    <div class="text-muted" style="font-size:0.78rem;">NIK: ${escapeHtml(p.masked_nik)} &bull; ${escapeHtml(p.gender)} (${escapeHtml(p.age_text)}) &bull; ${escapeHtml(p.insurance_type)}</div>
                </div>
                <span class="btn btn-sm btn-outline-primary">Pilih</span>
            `;
            btn.addEventListener('click', () => {
                selectedIdInput.value = p.id;
                document.getElementById('selName').textContent = p.name;
                document.getElementById('selRm').textContent = p.medical_record_number;
                document.getElementById('selNik').textContent = p.masked_nik;
                document.getElementById('selGenderAge').textContent = `${p.gender} / ${p.age_text}`;
                document.getElementById('selIns').textContent = p.insurance_type;
                if (p.insurance_type) {
                    document.getElementById('paymentTypeSelect').value = p.insurance_type;
                }
                selectedCard.classList.remove('d-none');
                resultsBox.innerHTML = '';
            });
            resultsBox.appendChild(btn);
        });
    }

    let timer = null;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(searchPatients, 250);
    });
    document.getElementById('btnSearchPatient').addEventListener('click', searchPatients);
    document.getElementById('btnClearSelectedPatient').addEventListener('click', () => {
        selectedIdInput.value = '';
        selectedCard.classList.add('d-none');
        searchInput.focus();
    });
});
</script>
@endpush
