@extends('layouts.app')

@section('title', 'Workspace EMR Rawat Inap')

@section('content')
@php
    $canWrite = auth()->user()->hasPermission('emr.inpatient.write');
    $canSign = auth()->user()->hasPermission('emr.sign');
    $isDischarged = $inpatient->status === 'discharged';
    $readOnly = $isDischarged || ! $canWrite;
    $patient = $encounter->patient;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Workspace Rekam Medis Rawat Inap</h4>
        <p class="text-muted small mb-0">
            No. Admisi: <code>{{ $inpatient->admission_number }}</code> &bull;
            Encounter: <code>{{ $encounter->encounter_number }}</code> &bull;
            Kamar: <strong>{{ $inpatient->room?->name ?? 'Belum dipilih' }}</strong>
        </p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->hasPermission('documents.view'))
            <a href="{{ route('documents.encounter.summary', $encounter) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Resume &amp; PDF
            </a>
        @endif
        <a href="{{ route('emr.inpatient.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Rawat Inap
        </a>
    </div>
</div>

<!-- Patient & Admission Header -->
<div class="card mb-3 border-success border-opacity-25">
    <div class="card-body py-3">
        <div class="row g-2 align-items-center">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-primary fs-6">{{ $patient?->medical_record_number }}</span>
                    <h5 class="fw-bold mb-0">{{ $patient?->name }}</h5>
                    <span class="badge bg-light text-dark border">{{ $patient?->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} &bull; {{ $patient?->age_text }}</span>
                    <span class="badge {{ $isDischarged ? 'bg-secondary' : 'bg-success' }}">
                        {{ $isDischarged ? 'Sudah Pulang (' . $inpatient->discharge_condition . ')' : 'Dirawat Aktif' }}
                    </span>
                </div>
                <div class="small text-muted">
                    DPJP: <strong>{{ $inpatient->attendingDoctor?->name ?? '-' }}</strong> &bull;
                    Masuk: <strong>{{ $inpatient->admitted_at?->format('d/m/Y H:i') }}</strong> &bull;
                    Risiko Jatuh: <strong>{{ $inpatient->fall_risk_level }}</strong>
                </div>
                @if($patient?->allergy_notes)
                    <div class="mt-2 px-2 py-1 rounded bg-danger-subtle text-danger small d-inline-block">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Alergi:</strong> {{ $patient->allergy_notes }}
                    </div>
                @endif
            </div>
            <div class="col-lg-4 text-lg-end small">
                @if($isDischarged)
                    <div class="p-2 rounded bg-light border d-inline-block text-start">
                        <div><strong>Pulang:</strong> {{ $inpatient->discharged_at?->format('d/m/Y H:i') }}</div>
                        <div><strong>Kondisi:</strong> {{ $inpatient->discharge_condition }}</div>
                        <div><strong>Oleh:</strong> {{ $inpatient->dischargedBy?->name ?? '-' }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-header bg-white">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabRanapInit" type="button">1. Asesmen Awal</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabRanapCppt" type="button">2. CPPT ({{ $inpatient->cpptRecords->count() }})</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabRanapInst" type="button">3. Instruksi Dokter ({{ $inpatient->instructions->count() }})</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabRanapVital" type="button">4. Monitoring TTV ({{ $encounter->vitalSigns->count() }})</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabRanapMed" type="button">5. Pemberian Obat ({{ $inpatient->medicationAdministrations->count() }})</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabRanapDischarge" type="button">6. Ringkasan Pulang</button></li>
        </ul>
    </div>

    <div class="card-body">
        <div class="tab-content">
            <!-- Tab 1: Initial Assessment -->
            <div class="tab-pane fade show active" id="tabRanapInit">
                <form method="POST" action="{{ route('emr.inpatient.assessment', $encounter) }}">
                    @csrf @method('PUT')
                    <fieldset @disabled($readOnly)>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kamar / Ruang Rawat</label>
                                <select name="room_id" class="form-select">
                                    <option value="">- Pilih Kamar -</option>
                                    @foreach($rooms as $r)
                                        <option value="{{ $r->id }}" @selected((string) old('room_id', $inpatient->room_id) === (string) $r->id)>
                                            {{ $r->name }} ({{ $r->class_name ?? $r->room_type }} — Bed tersedia: {{ $r->available_beds }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">DPJP (Dokter Penanggung Jawab)</label>
                                <select name="attending_doctor_id" class="form-select">
                                    <option value="">- Pilih DPJP -</option>
                                    @foreach($doctors as $doc)
                                        <option value="{{ $doc->id }}" @selected((string) old('attending_doctor_id', $inpatient->attending_doctor_id) === (string) $doc->id)>{{ $doc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Risiko Jatuh &amp; Status Fungsional</label>
                                <div class="input-group">
                                    <select name="fall_risk_level" class="form-select">
                                        @foreach(['Rendah', 'Sedang', 'Tinggi'] as $fr)
                                            <option value="{{ $fr }}" @selected(old('fall_risk_level', $inpatient->fall_risk_level) === $fr)>Risiko {{ $fr }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="functional_status" value="{{ old('functional_status', $inpatient->functional_status) }}" class="form-control" placeholder="Mandiri/Bantuan">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Keluhan Utama Masuk <span class="text-danger">*</span></label>
                                <textarea name="chief_complaint" rows="2" class="form-control" required>{{ old('chief_complaint', $anamnesis?->chief_complaint ?? $encounter->registration?->chief_complaint_initial) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Diagnosis Masuk</label>
                                <textarea name="admission_diagnosis" rows="2" class="form-control">{{ old('admission_diagnosis', $inpatient->admission_diagnosis) }}</textarea>
                            </div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Rencana Diet</label><input type="text" name="diet_plan" value="{{ old('diet_plan', $inpatient->diet_plan) }}" class="form-control" placeholder="Contoh: Diet Lunak TKTP"></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Riwayat Alergi</label><input type="text" name="allergy_history" value="{{ old('allergy_history', $anamnesis?->allergy_history ?? $patient?->allergy_notes) }}" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Catatan Asesmen Awal</label><input type="text" name="initial_assessment_notes" value="{{ old('initial_assessment_notes', $inpatient->initial_assessment_notes) }}" class="form-control"></div>

                            <div class="col-md-2"><label class="form-label small fw-semibold">TD Sistolik</label><input type="number" name="systolic_bp" value="{{ old('systolic_bp', $vital?->systolic_bp) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">TD Diastolik</label><input type="number" name="diastolic_bp" value="{{ old('diastolic_bp', $vital?->diastolic_bp) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">Nadi</label><input type="number" name="heart_rate" value="{{ old('heart_rate', $vital?->heart_rate) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">RR</label><input type="number" name="respiratory_rate" value="{{ old('respiratory_rate', $vital?->respiratory_rate) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">Suhu (&deg;C)</label><input type="number" step="0.1" name="temperature" value="{{ old('temperature', $vital?->temperature) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">SpO2 (%)</label><input type="number" name="spo2" value="{{ old('spo2', $vital?->spo2) }}" class="form-control"></div>

                            <div class="col-md-6"><label class="form-label small fw-semibold">Pemeriksaan Fisik Toraks/Abdomen</label><input type="text" name="thorax_cardio_pulmo" value="{{ old('thorax_cardio_pulmo', $physical?->thorax_cardio_pulmo) }}" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">Rencana Perawatan (Planning)</label><input type="text" name="soap_planning" value="{{ old('soap_planning', $record?->soap_planning) }}" class="form-control"></div>
                        </div>
                    </fieldset>
                    @if(! $readOnly)
                        <div class="mt-3 text-end"><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Asesmen Awal</button></div>
                    @endif
                </form>
            </div>

            <!-- Tab 2: CPPT -->
            <div class="tab-pane fade" id="tabRanapCppt">
                @if(! $readOnly)
                    <form method="POST" action="{{ route('emr.inpatient.cppt.store', $encounter) }}" class="border rounded p-3 bg-light mb-3">
                        @csrf
                        <h6 class="fw-bold small mb-2">Tambah Catatan Perkembangan Pasien Terintegrasi (CPPT)</h6>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <select name="profession" class="form-select form-select-sm" required>
                                    @foreach(['Dokter', 'Perawat', 'Bidan', 'Farmasi', 'Gizi'] as $prof)
                                        <option value="{{ $prof }}">{{ $prof }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-9"><input type="text" name="instruction" class="form-control form-control-sm" placeholder="Instruksi / PPA terkait (opsional)"></div>
                            <div class="col-md-6"><textarea name="subjective" rows="2" class="form-control form-control-sm" placeholder="S (Subjective)"></textarea></div>
                            <div class="col-md-6"><textarea name="objective" rows="2" class="form-control form-control-sm" placeholder="O (Objective)"></textarea></div>
                            <div class="col-md-6"><textarea name="assessment" rows="2" class="form-control form-control-sm" placeholder="A (Assessment) *" required></textarea></div>
                            <div class="col-md-6"><textarea name="planning" rows="2" class="form-control form-control-sm" placeholder="P (Planning)"></textarea></div>
                            <div class="col-12 text-end"><button type="submit" class="btn btn-sm btn-primary">Simpan Entri CPPT</button></div>
                        </div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle small mb-0">
                        <thead><tr><th>Waktu &amp; Profesi</th><th>S / O</th><th>A / P &amp; Instruksi</th><th>Verifikasi DPJP</th></tr></thead>
                        <tbody>
                            @forelse($inpatient->cpptRecords as $cppt)
                                <tr>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold">{{ $cppt->recorded_at?->format('d/m/Y H:i') }}</div>
                                        <span class="badge bg-info-subtle text-dark">{{ $cppt->profession }}</span>
                                        <div class="text-muted">{{ $cppt->recordedBy?->name }}</div>
                                    </td>
                                    <td>
                                        <div><strong>S:</strong> {{ $cppt->subjective ?? '-' }}</div>
                                        <div><strong>O:</strong> {{ $cppt->objective ?? '-' }}</div>
                                    </td>
                                    <td>
                                        <div><strong>A:</strong> {{ $cppt->assessment }}</div>
                                        <div><strong>P:</strong> {{ $cppt->planning ?? '-' }}</div>
                                        @if($cppt->instruction)<div class="text-primary"><strong>Instruksi:</strong> {{ $cppt->instruction }}</div>@endif
                                    </td>
                                    <td>
                                        @if($cppt->is_verified)
                                            <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Terverifikasi</span>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $cppt->verifiedBy?->name }}</div>
                                        @elseif($canSign)
                                            <form method="POST" action="{{ route('emr.inpatient.cppt.verify', $cppt) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-success">Verifikasi DPJP</button>
                                            </form>
                                        @else
                                            <span class="badge bg-warning text-dark">Menunggu DPJP</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada catatan CPPT.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 3: Doctor Instructions -->
            <div class="tab-pane fade" id="tabRanapInst">
                @if(! $readOnly)
                    <form method="POST" action="{{ route('emr.inpatient.instructions.store', $encounter) }}" class="border rounded p-3 bg-light mb-3">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Kategori</label>
                                <select name="category" class="form-select form-select-sm" required>
                                    @foreach(['Medikamentosa', 'Observasi', 'Diet', 'Mobilisasi', 'Penunjang', 'Konsultasi'] as $cat)
                                        <option value="{{ $cat }}">{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5"><label class="form-label small fw-semibold">Instruksi *</label><input type="text" name="instruction" class="form-control form-control-sm" required></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">Frekuensi</label><input type="text" name="frequency" class="form-control form-control-sm" placeholder="Tiap 8 jam"></div>
                            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Tambah</button></div>
                        </div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle small mb-0">
                        <thead><tr><th>Waktu</th><th>Kategori</th><th>Instruksi</th><th>Frekuensi</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @forelse($inpatient->instructions as $inst)
                                <tr>
                                    <td>{{ $inst->instructed_at?->format('d/m/Y H:i') }}<div class="text-muted">{{ $inst->instructedBy?->name }}</div></td>
                                    <td><span class="badge bg-primary-subtle text-primary">{{ $inst->category }}</span></td>
                                    <td class="fw-semibold">{{ $inst->instruction }}</td>
                                    <td>{{ $inst->frequency ?? '-' }}</td>
                                    <td><span class="badge {{ $inst->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($inst->status) }}</span></td>
                                    <td class="text-end">
                                        @if(! $readOnly)
                                            <form method="POST" action="{{ route('emr.inpatient.instructions.toggle', $inst) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $inst->status === 'active' ? 'Selesaikan' : 'Aktifkan' }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Belum ada instruksi dokter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 4: Vital Signs Monitoring -->
            <div class="tab-pane fade" id="tabRanapVital">
                @if(! $readOnly)
                    <form method="POST" action="{{ route('emr.inpatient.vitals.store', $encounter) }}" class="border rounded p-3 bg-light mb-3">
                        @csrf
                        <h6 class="fw-bold small mb-2">Catat Monitoring TTV Berkala</h6>
                        <div class="row g-2">
                            <div class="col-md-2"><input type="number" name="systolic_bp" class="form-control form-control-sm" placeholder="Sistolik"></div>
                            <div class="col-md-2"><input type="number" name="diastolic_bp" class="form-control form-control-sm" placeholder="Diastolik"></div>
                            <div class="col-md-2"><input type="number" name="heart_rate" class="form-control form-control-sm" placeholder="Nadi"></div>
                            <div class="col-md-2"><input type="number" name="respiratory_rate" class="form-control form-control-sm" placeholder="RR"></div>
                            <div class="col-md-2"><input type="number" step="0.1" name="temperature" class="form-control form-control-sm" placeholder="Suhu °C"></div>
                            <div class="col-md-2"><input type="number" name="spo2" class="form-control form-control-sm" placeholder="SpO2 %"></div>
                            <div class="col-md-3"><input type="text" name="consciousness" value="Compos Mentis" class="form-control form-control-sm" placeholder="Kesadaran"></div>
                            <div class="col-md-7"><input type="text" name="vital_notes" class="form-control form-control-sm" placeholder="Catatan kondisi pasien"></div>
                            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Simpan TTV</button></div>
                        </div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle small mb-0">
                        <thead><tr><th>Waktu Ukur</th><th>TD</th><th>Nadi / RR</th><th>Suhu / SpO2</th><th>Kesadaran</th><th>Petugas</th></tr></thead>
                        <tbody>
                            @forelse($encounter->vitalSigns as $vs)
                                <tr>
                                    <td>{{ $vs->measured_at?->format('d/m/Y H:i') }}</td>
                                    <td><strong>{{ $vs->blood_pressure_text }}</strong></td>
                                    <td>{{ $vs->heart_rate ?? '-' }} / {{ $vs->respiratory_rate ?? '-' }} x/m</td>
                                    <td>{{ $vs->temperature ?? '-' }} &deg;C / {{ $vs->spo2 ?? '-' }}%</td>
                                    <td>{{ $vs->consciousness }}</td>
                                    <td>{{ $vs->recordedBy?->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat monitoring TTV.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 5: Medication Administration -->
            <div class="tab-pane fade" id="tabRanapMed">
                @if(! $readOnly)
                    <form method="POST" action="{{ route('emr.inpatient.medications.store', $encounter) }}" class="border rounded p-3 bg-light mb-3">
                        @csrf
                        <h6 class="fw-bold small mb-2">Catat Pemberian Obat (MAR)</h6>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <select name="medication_id" class="form-select form-select-sm">
                                    <option value="">- Pilih dari Master Obat (atau ketik manual) -</option>
                                    @foreach($medications as $med)
                                        <option value="{{ $med->id }}">{{ $med->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3"><input type="text" name="medication_name" class="form-control form-control-sm" placeholder="Nama obat (jika manual)"></div>
                            <div class="col-md-2"><input type="text" name="dose" class="form-control form-control-sm" placeholder="Dosis (cth: 1 g) *" required></div>
                            <div class="col-md-1">
                                <select name="route" class="form-select form-select-sm">
                                    @foreach(['Oral', 'IV', 'IM', 'SC', 'Topikal', 'Inhalasi'] as $rt)
                                        <option value="{{ $rt }}">{{ $rt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="status" class="form-select form-select-sm">
                                    <option value="given">Diberikan</option>
                                    <option value="held">Ditunda</option>
                                    <option value="refused">Ditolak</option>
                                </select>
                            </div>
                            <div class="col-md-10"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan pemberian obat"></div>
                            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Catat Obat</button></div>
                        </div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle small mb-0">
                        <thead><tr><th>Waktu</th><th>Nama Obat</th><th>Dosis &amp; Rute</th><th>Status</th><th>Petugas</th></tr></thead>
                        <tbody>
                            @forelse($inpatient->medicationAdministrations as $ma)
                                <tr>
                                    <td>{{ $ma->administered_at?->format('d/m/Y H:i') }}</td>
                                    <td class="fw-semibold">{{ $ma->medication_name }}<div class="text-muted">{{ $ma->notes }}</div></td>
                                    <td>{{ $ma->dose }} ({{ $ma->route }})</td>
                                    <td><span class="badge {{ $ma->status === 'given' ? 'bg-success' : 'bg-warning text-dark' }}">{{ strtoupper($ma->status) }}</span></td>
                                    <td>{{ $ma->administeredBy?->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada catatan pemberian obat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 6: Discharge Summary -->
            <div class="tab-pane fade" id="tabRanapDischarge">
                <form method="POST" action="{{ route('emr.inpatient.discharge', $encounter) }}" onsubmit="return confirm('Simpan ringkasan pulang dan selesaikan rawat inap pasien ini?');">
                    @csrf
                    <fieldset @disabled($readOnly)>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kondisi Saat Pulang <span class="text-danger">*</span></label>
                                <select name="discharge_condition" class="form-select" required>
                                    @foreach(['Sembuh', 'Membaik', 'Pulang Paksa', 'Dirujuk', 'Meninggal'] as $dc)
                                        <option value="{{ $dc }}" @selected(old('discharge_condition', $inpatient->discharge_condition) === $dc)>{{ $dc }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tanggal Kontrol Ulang</label>
                                <input type="date" name="follow_up_date" value="{{ old('follow_up_date', $inpatient->follow_up_date?->format('Y-m-d')) }}" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Diagnosis Akhir Pulang <span class="text-danger">*</span></label>
                                <input type="text" name="discharge_diagnosis" value="{{ old('discharge_diagnosis', $inpatient->discharge_diagnosis ?? $inpatient->admission_diagnosis) }}" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Ringkasan Perawatan &amp; Terapi Selama Rawat Inap <span class="text-danger">*</span></label>
                                <textarea name="discharge_summary" rows="3" class="form-control" required>{{ old('discharge_summary', $inpatient->discharge_summary) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Instruksi Pulang &amp; Edukasi Obat Rumah</label>
                                <textarea name="discharge_instructions" rows="2" class="form-control">{{ old('discharge_instructions', $inpatient->discharge_instructions) }}</textarea>
                            </div>
                        </div>
                    </fieldset>
                    @if(! $readOnly)
                        <div class="mt-3 text-end">
                            <button type="submit" class="btn btn-success"><i class="bi bi-box-arrow-right me-1"></i> Pulangkan Pasien &amp; Kosongkan Bed</button>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

@include('emr.partials._clinical_orders', ['encounter' => $encounter, 'canOrder' => $canWrite && ! $isDischarged])
@endsection
