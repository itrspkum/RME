@extends('layouts.app')

@section('title', 'Workspace EMR IGD')

@section('content')
@php
    $canWrite = auth()->user()->hasPermission('emr.igd.write');
    $canSign = auth()->user()->hasPermission('emr.sign');
    $isSigned = (bool) ($record?->is_signed ?? false);
    $readOnly = $isSigned || ! $canWrite;
    $patient = $encounter->patient;
    $reg = $encounter->registration;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Workspace Rekam Medis IGD</h4>
        <p class="text-muted small mb-0">
            Encounter: <code>{{ $encounter->encounter_number }}</code>
            @if($record) &bull; No. RME: <code>{{ $record->record_number }}</code> @endif
            &bull; Ruang: <strong>{{ $encounter->room?->name ?? 'IGD' }}</strong>
        </p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->hasPermission('documents.view'))
            <a href="{{ route('documents.encounter.summary', $encounter) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Resume &amp; PDF
            </a>
        @endif
        <a href="{{ route('emr.igd.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar IGD
        </a>
    </div>
</div>

<!-- Patient Banner -->
<div class="card mb-3 border-danger border-opacity-25">
    <div class="card-body py-3">
        <div class="row g-2 align-items-center">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-primary fs-6">{{ $patient?->medical_record_number }}</span>
                    <h5 class="fw-bold mb-0">{{ $patient?->name }}</h5>
                    <span class="badge bg-light text-dark border">{{ $patient?->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} &bull; {{ $patient?->age_text }}</span>
                    @if($triage)
                        <span class="badge bg-{{ $triage->triage_level->badgeColor() }} fs-6">{{ $triage->triage_level->shortLabel() }}</span>
                    @endif
                    @if($triage?->disposition)
                        <span class="badge bg-dark">{{ $triage->disposition->label() }}</span>
                    @endif
                </div>
                <div class="small text-muted">
                    NIK: <code>{{ $patient?->masked_nik ?? '-' }}</code> &bull;
                    Penjamin: <strong>{{ $reg?->payment_type ?? $patient?->insurance_type }}</strong> &bull;
                    Dokter: <strong>{{ $encounter->doctor?->name ?? 'Dokter Jaga IGD' }}</strong>
                </div>
                @if($patient?->allergy_notes)
                    <div class="mt-2 px-2 py-1 rounded bg-danger-subtle text-danger small d-inline-block">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Alergi:</strong> {{ $patient->allergy_notes }}
                    </div>
                @endif
            </div>
            <div class="col-lg-4 text-lg-end">
                @if($isSigned)
                    <div class="p-2 rounded bg-success-subtle text-success small d-inline-block text-start">
                        <div class="fw-bold"><i class="bi bi-patch-check-fill me-1"></i> TTE IGD Sah</div>
                        <div>Oleh: {{ $record->signedBy?->name }} ({{ $record->signed_at?->format('d/m/Y H:i') }})</div>
                    </div>
                @else
                    <span class="badge bg-{{ $encounter->status->badgeColor() }} fs-6">{{ $encounter->status->label() }}</span>
                    @if($canSign && $record)
                        <form method="POST" action="{{ route('emr.igd.sign', $encounter) }}" class="mt-2" onsubmit="return confirm('Tandatangani secara elektronik (TTE) rekam medis IGD ini?');">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-pen-fill me-1"></i> TTE Rekam Medis IGD</button>
                        </form>
                    @endif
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
            <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabIgdTriage" type="button">1. Triase &amp; ABC</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabIgdAssessment" type="button">2. Penilaian Awal &amp; SOAP</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabIgdObs" type="button">3. Observasi &amp; Tindakan ({{ $encounter->igdObservations->count() }})</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabIgdDisp" type="button">4. Tindak Lanjut</button></li>
        </ul>
    </div>

    <div class="card-body">
        <div class="tab-content">
            <!-- Tab 1: Triage -->
            <div class="tab-pane fade show active" id="tabIgdTriage">
                <form method="POST" action="{{ route('emr.igd.triage', $encounter) }}">
                    @csrf @method('PUT')
                    <fieldset @disabled($readOnly)>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kategori Triase <span class="text-danger">*</span></label>
                                <select name="triage_level" class="form-select" required>
                                    @foreach(\App\Enums\TriageLevel::cases() as $tl)
                                        <option value="{{ $tl->value }}" @selected(old('triage_level', $triage?->triage_level?->value ?? 'kuning') === $tl->value)>{{ $tl->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Cara Datang <span class="text-danger">*</span></label>
                                <select name="arrival_mode" class="form-select" required>
                                    @foreach(['Datang Sendiri', 'Ambulans', 'Rujukan Faskes', 'Polisi / Kecelakaan'] as $am)
                                        <option value="{{ $am }}" @selected(old('arrival_mode', $triage?->arrival_mode ?? 'Datang Sendiri') === $am)>{{ $am }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="trauma_case" value="1" id="igdTrauma" @checked(old('trauma_case', $triage?->trauma_case))>
                                    <label class="form-check-label small fw-semibold" for="igdTrauma">Kasus Trauma / Kecelakaan</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Airway (Jalan Napas) *</label>
                                <input type="text" name="airway_status" value="{{ old('airway_status', $triage?->airway_status ?? 'Bebas / Paten') }}" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Breathing (Pernapasan) *</label>
                                <input type="text" name="breathing_status" value="{{ old('breathing_status', $triage?->breathing_status ?? 'Spontan Adekuat') }}" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Circulation (Sirkulasi) *</label>
                                <input type="text" name="circulation_status" value="{{ old('circulation_status', $triage?->circulation_status ?? 'Nadi Teraba Kuat') }}" class="form-control" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold">Keluhan Utama Triase <span class="text-danger">*</span></label>
                                <textarea name="chief_complaint" rows="2" class="form-control" required>{{ old('chief_complaint', $triage?->chief_complaint ?? $anamnesis?->chief_complaint ?? $reg?->chief_complaint_initial) }}</textarea>
                            </div>

                            <div class="col-md-2"><label class="form-label small fw-semibold">TD Sistolik</label><input type="number" name="systolic_bp" value="{{ old('systolic_bp', $vital?->systolic_bp) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">TD Diastolik</label><input type="number" name="diastolic_bp" value="{{ old('diastolic_bp', $vital?->diastolic_bp) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">Nadi (x/m)</label><input type="number" name="heart_rate" value="{{ old('heart_rate', $vital?->heart_rate) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">RR (x/m)</label><input type="number" name="respiratory_rate" value="{{ old('respiratory_rate', $vital?->respiratory_rate) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">Suhu (&deg;C)</label><input type="number" step="0.1" name="temperature" value="{{ old('temperature', $vital?->temperature) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small fw-semibold">SpO2 (%)</label><input type="number" name="spo2" value="{{ old('spo2', $vital?->spo2) }}" class="form-control"></div>
                        </div>
                    </fieldset>
                    @if(! $readOnly)
                        <div class="mt-3 text-end"><button type="submit" class="btn btn-danger"><i class="bi bi-save me-1"></i> Simpan Triase IGD</button></div>
                    @endif
                </form>
            </div>

            <!-- Tab 2: Primary Assessment & SOAP -->
            <div class="tab-pane fade" id="tabIgdAssessment">
                <form method="POST" action="{{ route('emr.igd.assessment', $encounter) }}">
                    @csrf @method('PUT')
                    <fieldset @disabled($readOnly)>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Keluhan Utama <span class="text-danger">*</span></label>
                                <textarea name="chief_complaint" rows="2" class="form-control" required>{{ old('chief_complaint', $anamnesis?->chief_complaint ?? $triage?->chief_complaint ?? $reg?->chief_complaint_initial) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Riwayat Penyakit Sekarang</label>
                                <textarea name="history_of_present_illness" rows="2" class="form-control">{{ old('history_of_present_illness', $anamnesis?->history_of_present_illness) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Riwayat Penyakit Dahulu</label>
                                <input type="text" name="past_medical_history" value="{{ old('past_medical_history', $anamnesis?->past_medical_history) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Riwayat Alergi</label>
                                <input type="text" name="allergy_history" value="{{ old('allergy_history', $anamnesis?->allergy_history ?? $patient?->allergy_notes) }}" class="form-control">
                            </div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">GCS E / V / M</label>
                                <div class="input-group">
                                    <input type="number" name="gcs_eye" value="{{ old('gcs_eye', $physical?->gcs_eye ?? 4) }}" class="form-control" min="1" max="4">
                                    <input type="number" name="gcs_verbal" value="{{ old('gcs_verbal', $physical?->gcs_verbal ?? 5) }}" class="form-control" min="1" max="5">
                                    <input type="number" name="gcs_motor" value="{{ old('gcs_motor', $physical?->gcs_motor ?? 6) }}" class="form-control" min="1" max="6">
                                </div>
                            </div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Toraks &amp; Paru</label><input type="text" name="thorax_cardio_pulmo" value="{{ old('thorax_cardio_pulmo', $physical?->thorax_cardio_pulmo) }}" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Abdomen</label><input type="text" name="abdomen" value="{{ old('abdomen', $physical?->abdomen) }}" class="form-control"></div>

                            <div class="col-md-6"><label class="form-label small fw-semibold">S — Subjective</label><textarea name="soap_subjective" rows="2" class="form-control">{{ old('soap_subjective', $record?->soap_subjective) }}</textarea></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">O — Objective</label><textarea name="soap_objective" rows="2" class="form-control">{{ old('soap_objective', $record?->soap_objective) }}</textarea></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">A — Assessment / Diagnosis IGD</label><textarea name="soap_assessment" rows="2" class="form-control">{{ old('soap_assessment', $record?->soap_assessment) }}</textarea></div>
                            <div class="col-md-6"><label class="form-label small fw-semibold">P — Planning &amp; Terapi Darurat</label><textarea name="soap_planning" rows="2" class="form-control">{{ old('soap_planning', $record?->soap_planning) }}</textarea></div>
                        </div>
                    </fieldset>
                    @if(! $readOnly)
                        <div class="mt-3 text-end"><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Penilaian IGD</button></div>
                    @endif
                </form>
            </div>

            <!-- Tab 3: Emergency Observations & Actions -->
            <div class="tab-pane fade" id="tabIgdObs">
                @if(! $readOnly)
                    <form method="POST" action="{{ route('emr.igd.observations.store', $encounter) }}" class="border rounded p-3 bg-light mb-3">
                        @csrf
                        <h6 class="fw-bold small mb-2">Tambah Catatan Observasi / Tindakan Darurat</h6>
                        <div class="row g-2">
                            <div class="col-md-2"><input type="number" name="systolic_bp" class="form-control form-control-sm" placeholder="Sistolik"></div>
                            <div class="col-md-2"><input type="number" name="diastolic_bp" class="form-control form-control-sm" placeholder="Diastolik"></div>
                            <div class="col-md-2"><input type="number" name="heart_rate" class="form-control form-control-sm" placeholder="Nadi"></div>
                            <div class="col-md-2"><input type="number" step="0.1" name="temperature" class="form-control form-control-sm" placeholder="Suhu °C"></div>
                            <div class="col-md-2"><input type="number" name="spo2" class="form-control form-control-sm" placeholder="SpO2 %"></div>
                            <div class="col-md-2"><input type="text" name="consciousness" value="Compos Mentis" class="form-control form-control-sm" placeholder="Kesadaran"></div>
                            <div class="col-md-6"><input type="text" name="emergency_action" class="form-control form-control-sm" placeholder="Tindakan darurat / terapi (cth: O2 3 Lpm, IVFD RL 500 ml) *" required></div>
                            <div class="col-md-4"><input type="text" name="response_notes" class="form-control form-control-sm" placeholder="Respon pasien pasca tindakan"></div>
                            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Tambah</button></div>
                        </div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle small mb-0">
                        <thead><tr><th>Waktu</th><th>TTV &amp; Kesadaran</th><th>Tindakan Darurat</th><th>Respon Pasien</th><th>Petugas</th></tr></thead>
                        <tbody>
                            @forelse($encounter->igdObservations as $obs)
                                <tr>
                                    <td>{{ $obs->observed_at?->format('d/m/Y H:i') }}</td>
                                    <td>TD {{ $obs->blood_pressure_text }}, N {{ $obs->heart_rate ?? '-' }}, S {{ $obs->temperature ?? '-' }}°C, SpO2 {{ $obs->spo2 ?? '-' }}% ({{ $obs->consciousness }})</td>
                                    <td class="fw-semibold">{{ $obs->emergency_action }}</td>
                                    <td>{{ $obs->response_notes ?? '-' }}</td>
                                    <td>{{ $obs->observedBy?->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada catatan observasi IGD.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 4: Disposition -->
            <div class="tab-pane fade" id="tabIgdDisp">
                <form method="POST" action="{{ route('emr.igd.disposition', $encounter) }}">
                    @csrf @method('PUT')
                    <fieldset @disabled(! $canWrite)>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tindak Lanjut Pasien IGD <span class="text-danger">*</span></label>
                                <select name="disposition" id="igdDispSelect" class="form-select" required>
                                    @foreach(\App\Enums\IgdDisposition::cases() as $disp)
                                        <option value="{{ $disp->value }}" @selected(old('disposition', $triage?->disposition?->value ?? 'observasi') === $disp->value)>{{ $disp->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">RS Tujuan Rujukan (Jika Dirujuk)</label>
                                <input type="text" name="referred_to" value="{{ old('referred_to', $triage?->referred_to) }}" class="form-control" placeholder="Nama RS rujukan">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kamar Rawat Inap (Jika Alih Rawat Inap)</label>
                                <select name="inpatient_room_id" class="form-select">
                                    <option value="">- Pilih Kamar Tersedia -</option>
                                    @foreach($inpatientRooms as $rm)
                                        <option value="{{ $rm->id }}">{{ $rm->name }} ({{ $rm->class_name ?? $rm->room_type }} — Sisa Bed: {{ $rm->available_beds }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">DPJP Rawat Inap (Jika Alih Rawat Inap)</label>
                                <select name="inpatient_doctor_id" class="form-select">
                                    <option value="">- Pilih Dokter DPJP -</option>
                                    @foreach($doctors as $doc)
                                        <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Catatan / Diagnosis Akhir Tindak Lanjut</label>
                                <input type="text" name="disposition_notes" value="{{ old('disposition_notes', $triage?->disposition_notes) }}" class="form-control">
                            </div>
                        </div>
                    </fieldset>
                    @if($canWrite)
                        <div class="mt-3 text-end"><button type="submit" class="btn btn-dark"><i class="bi bi-check2-square me-1"></i> Simpan Tindak Lanjut IGD</button></div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

@include('emr.partials._clinical_orders', ['encounter' => $encounter, 'canOrder' => $canWrite && ! $isSigned])
@endsection
