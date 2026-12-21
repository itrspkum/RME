@extends('layouts.app')

@section('title', 'Workspace EMR Rawat Jalan')

@section('content')
@php
    $canWrite = auth()->user()->hasPermission('emr.outpatient.write');
    $canSign = auth()->user()->hasPermission('emr.sign');
    $isSigned = (bool) ($record?->is_signed ?? false);
    $readOnly = $isSigned || ! $canWrite;
    $patient = $encounter->patient;
    $reg = $encounter->registration;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Workspace Rekam Medis Rawat Jalan</h4>
        <p class="text-muted small mb-0">
            Encounter: <code>{{ $encounter->encounter_number }}</code>
            @if($record) &bull; No. RME: <code>{{ $record->record_number }}</code> @endif
            &bull; Poli: <strong>{{ $encounter->polyclinic?->name ?? '-' }}</strong>
        </p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->hasPermission('documents.view'))
            <a href="{{ route('documents.encounter.summary', $encounter) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Resume &amp; PDF
            </a>
        @endif
        <a href="{{ route('emr.outpatient.history', $patient) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-clock-history me-1"></i> Riwayat Lengkap Pasien
        </a>
        <a href="{{ route('emr.outpatient.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Antrean
        </a>
    </div>
</div>

<!-- Patient Identity & Allergy Banner -->
<div class="card mb-3 border-primary border-opacity-25">
    <div class="card-body py-3">
        <div class="row g-2 align-items-center">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-primary fs-6">{{ $patient?->medical_record_number }}</span>
                    <h5 class="fw-bold mb-0">{{ $patient?->name }}</h5>
                    <span class="badge bg-light text-dark border">{{ $patient?->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                    <span class="badge bg-light text-dark border">{{ $patient?->age_text }}</span>
                    @if($patient?->blood_type)
                        <span class="badge bg-danger-subtle text-danger">Gol. {{ $patient->blood_type }}</span>
                    @endif
                    <span class="badge bg-success-subtle text-success">{{ $reg?->payment_type ?? $patient?->insurance_type }}</span>
                </div>
                <div class="small text-muted">
                    NIK: <code>{{ $patient?->masked_nik ?? '-' }}</code> &bull;
                    Dokter: <strong>{{ $encounter->doctor?->name ?? '-' }}</strong> &bull;
                    Antrean: <strong>{{ $reg?->queue_code ?? '-' }}</strong>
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
                        <div class="fw-bold"><i class="bi bi-patch-check-fill me-1"></i> Tanda Tangan Elektronik Sah</div>
                        <div>Oleh: {{ $record->signedBy?->name ?? '-' }}</div>
                        <div>Waktu: {{ $record->signed_at?->format('d/m/Y H:i') }}</div>
                        <div class="text-truncate" style="max-width: 260px;">Hash: <code>{{ $record->signature_hash }}</code></div>
                    </div>
                @else
                    <span class="badge bg-{{ $encounter->status->badgeColor() }} fs-6">{{ $encounter->status->label() }}</span>
                    @if($canSign && $record)
                        <form method="POST" action="{{ route('emr.outpatient.sign', $encounter) }}" class="mt-2" onsubmit="return confirm('Tandatangani secara elektronik (TTE) dan selesaikan kunjungan ini? Setelah TTE, rekam medis tidak dapat diubah.');">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="bi bi-pen-fill me-1"></i> Tanda Tangani (TTE) &amp; Selesai
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </div>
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

<div class="row g-3">
    <!-- Main Clinical Form -->
    <div class="col-xl-8">
        <form method="POST" action="{{ route('emr.outpatient.save', $encounter) }}" id="outpatientEmrForm">
            @csrf
            @method('PUT')

            <div class="card">
                <div class="card-header bg-white">
                    <ul class="nav nav-tabs card-header-tabs" id="emrTabs" role="tablist">
                        <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabAnamnesis" type="button">1. Anamnesis</button></li>
                        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabVital" type="button">2. Tanda Vital (TTV)</button></li>
                        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabPhysical" type="button">3. Pemeriksaan Fisik</button></li>
                        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabSoap" type="button">4. SOAP &amp; Rencana</button></li>
                    </ul>
                </div>

                <div class="card-body">
                    <fieldset @disabled($readOnly)>
                        <div class="tab-content">
                            <!-- Tab 1: Anamnesis -->
                            <div class="tab-pane fade show active" id="tabAnamnesis">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Keluhan Utama <span class="text-danger">*</span></label>
                                        <textarea name="chief_complaint" id="emrChiefComplaint" rows="2" class="form-control" required>{{ old('chief_complaint', $anamnesis?->chief_complaint ?? $reg?->chief_complaint_initial) }}</textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Riwayat Penyakit Sekarang (RPS)</label>
                                        <textarea name="history_of_present_illness" rows="3" class="form-control" placeholder="Onset, kronologi, lokasi, intensitas, gejala penyerta...">{{ old('history_of_present_illness', $anamnesis?->history_of_present_illness) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Riwayat Penyakit Dahulu (RPD)</label>
                                        <textarea name="past_medical_history" rows="2" class="form-control">{{ old('past_medical_history', $anamnesis?->past_medical_history) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Riwayat Penyakit Keluarga (RPK)</label>
                                        <textarea name="family_history" rows="2" class="form-control">{{ old('family_history', $anamnesis?->family_history) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Riwayat Alergi (Obat / Makanan / Debu)</label>
                                        <input type="text" name="allergy_history" value="{{ old('allergy_history', $anamnesis?->allergy_history ?? $patient?->allergy_notes) }}" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Riwayat Penggunaan Obat</label>
                                        <input type="text" name="medication_history" value="{{ old('medication_history', $anamnesis?->medication_history) }}" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Riwayat Psikososial / Kebiasaan</label>
                                        <input type="text" name="psychosocial_history" value="{{ old('psychosocial_history', $anamnesis?->psychosocial_history) }}" class="form-control">
                                    </div>
                                </div>
                            </div>

                            <!-- Tab 2: Vital Signs -->
                            <div class="tab-pane fade" id="tabVital">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">TD Sistolik (mmHg)</label>
                                        <input type="number" name="systolic_bp" id="vsSys" value="{{ old('systolic_bp', $vital?->systolic_bp) }}" class="form-control" min="40" max="300">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">TD Diastolik (mmHg)</label>
                                        <input type="number" name="diastolic_bp" id="vsDia" value="{{ old('diastolic_bp', $vital?->diastolic_bp) }}" class="form-control" min="20" max="200">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Nadi (x/menit)</label>
                                        <input type="number" name="heart_rate" id="vsHr" value="{{ old('heart_rate', $vital?->heart_rate) }}" class="form-control" min="20" max="250">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Respirasi (x/menit)</label>
                                        <input type="number" name="respiratory_rate" id="vsRr" value="{{ old('respiratory_rate', $vital?->respiratory_rate) }}" class="form-control" min="5" max="80">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Suhu (&deg;C)</label>
                                        <input type="number" step="0.1" name="temperature" id="vsTemp" value="{{ old('temperature', $vital?->temperature) }}" class="form-control" min="30" max="45">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">SpO2 (%)</label>
                                        <input type="number" name="spo2" id="vsSpo2" value="{{ old('spo2', $vital?->spo2) }}" class="form-control" min="30" max="100">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Berat Badan (kg)</label>
                                        <input type="number" step="0.1" name="weight_kg" id="vsWeight" value="{{ old('weight_kg', $vital?->weight_kg) }}" class="form-control" min="0.5" max="400">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Tinggi Badan (cm)</label>
                                        <input type="number" step="0.1" name="height_cm" id="vsHeight" value="{{ old('height_cm', $vital?->height_cm) }}" class="form-control" min="20" max="260">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">IMT / BMI Otomatis</label>
                                        <input type="text" id="vsBmiPreview" class="form-control bg-light" value="{{ $vital?->bmi ?? '-' }}" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Skala Nyeri (0–10)</label>
                                        <input type="number" name="pain_scale" value="{{ old('pain_scale', $vital?->pain_scale ?? 0) }}" class="form-control" min="0" max="10">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Kesadaran</label>
                                        <select name="consciousness" class="form-select">
                                            @foreach(['Compos Mentis', 'Apatis', 'Somnolen', 'Sopor', 'Koma'] as $c)
                                                <option value="{{ $c }}" @selected(old('consciousness', $vital?->consciousness ?? 'Compos Mentis') === $c)>{{ $c }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Catatan TTV</label>
                                        <input type="text" name="vital_notes" value="{{ old('vital_notes', $vital?->notes) }}" class="form-control">
                                    </div>
                                </div>
                            </div>

                            <!-- Tab 3: Physical Examination -->
                            <div class="tab-pane fade" id="tabPhysical">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold">Keadaan Umum</label>
                                        <select name="general_appearance" class="form-select">
                                            @foreach(['Baik', 'Tampak Sakit Ringan', 'Tampak Sakit Sedang', 'Tampak Sakit Berat'] as $ga)
                                                <option value="{{ $ga }}" @selected(old('general_appearance', $physical?->general_appearance ?? 'Tampak Sakit Ringan') === $ga)>{{ $ga }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold">GCS E</label>
                                        <input type="number" name="gcs_eye" id="gcsE" value="{{ old('gcs_eye', $physical?->gcs_eye ?? 4) }}" class="form-control" min="1" max="4">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold">GCS V</label>
                                        <input type="number" name="gcs_verbal" id="gcsV" value="{{ old('gcs_verbal', $physical?->gcs_verbal ?? 5) }}" class="form-control" min="1" max="5">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold">GCS M</label>
                                        <input type="number" name="gcs_motor" id="gcsM" value="{{ old('gcs_motor', $physical?->gcs_motor ?? 6) }}" class="form-control" min="1" max="6">
                                    </div>
                                    <div class="col-md-1">
                                        <label class="form-label small fw-semibold">Total</label>
                                        <input type="text" id="gcsTotal" class="form-control bg-light text-center fw-bold" value="{{ $physical?->gcs_total ?? 15 }}" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Kepala &amp; Leher</label>
                                        <textarea name="head_neck" rows="2" class="form-control">{{ old('head_neck', $physical?->head_neck ?? 'Konjungtiva anemis (-/-), sklera ikterik (-/-), pembesaran KGB (-)') }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Toraks (Jantung &amp; Paru)</label>
                                        <textarea name="thorax_cardio_pulmo" rows="2" class="form-control">{{ old('thorax_cardio_pulmo', $physical?->thorax_cardio_pulmo ?? 'BJ I-II reguler, murmur (-), vesikuler (+/+), ronkhi (-/-), wheezing (-/-)') }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Abdomen</label>
                                        <textarea name="abdomen" rows="2" class="form-control">{{ old('abdomen', $physical?->abdomen ?? 'Supel, bising usus (+) normal, nyeri tekan (-)') }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Ekstremitas</label>
                                        <textarea name="extremities" rows="2" class="form-control">{{ old('extremities', $physical?->extremities ?? 'Akral hangat, CRT < 2 detik, edema (-/-)') }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Status Neurologis</label>
                                        <textarea name="neurological" rows="2" class="form-control">{{ old('neurological', $physical?->neurological) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Temuan Lain / Status Lokalis</label>
                                        <textarea name="other_findings" rows="2" class="form-control">{{ old('other_findings', $physical?->other_findings) }}</textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab 4: SOAP & Plan -->
                            <div class="tab-pane fade" id="tabSoap">
                                <div class="d-flex justify-content-end mb-2">
                                    @if(! $readOnly)
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnAutofillObjective">
                                            <i class="bi bi-magic me-1"></i> Isi Ringkasan TTV ke Objective
                                        </button>
                                    @endif
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">S — Subjective</label>
                                        <textarea name="soap_subjective" id="soapS" rows="3" class="form-control">{{ old('soap_subjective', $record?->soap_subjective) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">O — Objective</label>
                                        <textarea name="soap_objective" id="soapO" rows="3" class="form-control">{{ old('soap_objective', $record?->soap_objective) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">A — Assessment / Diagnosis Kerja</label>
                                        <textarea name="soap_assessment" rows="3" class="form-control">{{ old('soap_assessment', $record?->soap_assessment) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">P — Planning</label>
                                        <textarea name="soap_planning" rows="3" class="form-control">{{ old('soap_planning', $record?->soap_planning) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Rencana Terapi / Pengobatan</label>
                                        <textarea name="therapy_plan" rows="2" class="form-control">{{ old('therapy_plan', $record?->therapy_plan) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Edukasi Pasien &amp; Keluarga</label>
                                        <textarea name="patient_education" rows="2" class="form-control">{{ old('patient_education', $record?->patient_education) }}</textarea>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small fw-semibold">Instruksi Tindak Lanjut</label>
                                        <input type="text" name="follow_up_instruction" value="{{ old('follow_up_instruction', $record?->follow_up_instruction) }}" class="form-control">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Tanggal Kontrol</label>
                                        <input type="date" name="follow_up_date" value="{{ old('follow_up_date', $record?->follow_up_date?->format('Y-m-d')) }}" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </fieldset>
                </div>

                @if(! $readOnly)
                    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                        <small class="text-muted">Seluruh tab Anamnesis, TTV, Pemeriksaan Fisik, dan SOAP tersimpan sekaligus.</small>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Rekam Medis
                        </button>
                    </div>
                @endif
            </div>
        </form>

        @include('emr.partials._clinical_orders', ['encounter' => $encounter, 'canOrder' => $canWrite && ! $isSigned])
    </div>

    <!-- Right Column: Quick Vitals Summary & Past Visits -->
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header bg-white fw-bold small">
                <i class="bi bi-activity me-1 text-danger"></i> Ringkasan TTV Kunjungan Ini
            </div>
            <div class="card-body small">
                @if($vital)
                    <div class="row g-2 text-center">
                        <div class="col-6"><div class="p-2 bg-light rounded"><div class="text-muted">Tekanan Darah</div><strong>{{ $vital->blood_pressure_text }}</strong></div></div>
                        <div class="col-6"><div class="p-2 bg-light rounded"><div class="text-muted">Nadi / RR</div><strong>{{ $vital->heart_rate ?? '-' }} / {{ $vital->respiratory_rate ?? '-' }}</strong></div></div>
                        <div class="col-4"><div class="p-2 bg-light rounded"><div class="text-muted">Suhu</div><strong>{{ $vital->temperature ? $vital->temperature . ' °C' : '-' }}</strong></div></div>
                        <div class="col-4"><div class="p-2 bg-light rounded"><div class="text-muted">SpO2</div><strong>{{ $vital->spo2 ? $vital->spo2 . '%' : '-' }}</strong></div></div>
                        <div class="col-4"><div class="p-2 bg-light rounded"><div class="text-muted">IMT</div><strong>{{ $vital->bmi ?? '-' }}</strong></div></div>
                    </div>
                @else
                    <div class="text-muted">Tanda vital belum diinput pada kunjungan ini.</div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-bold small d-flex justify-content-between align-items-center">
                <span><i class="bi bi-journal-medical me-1 text-primary"></i> Riwayat Kunjungan Sebelumnya</span>
                <span class="badge bg-light text-dark border">{{ $pastRecords->count() }}</span>
            </div>
            <div class="list-group list-group-flush small">
                @forelse($pastRecords as $past)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $past->created_at?->format('d/m/Y') }}</strong>
                            <code>{{ $past->record_number }}</code>
                        </div>
                        <div class="text-primary">{{ $past->polyclinic?->name ?? '-' }} &bull; {{ $past->doctor?->name ?? '-' }}</div>
                        <div class="text-muted mt-1">Keluhan: {{ $past->anamnesis?->chief_complaint ?? '-' }}</div>
                        @if($past->soap_assessment)
                            <div class="text-dark">Assessment: {{ $past->soap_assessment }}</div>
                        @endif
                    </div>
                @empty
                    <div class="list-group-item text-muted py-3">Belum ada riwayat rekam medis sebelumnya.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const wEl = document.getElementById('vsWeight');
    const hEl = document.getElementById('vsHeight');
    const bmiEl = document.getElementById('vsBmiPreview');

    function updateBmi() {
        const w = parseFloat(wEl?.value);
        const h = parseFloat(hEl?.value);
        if (w > 0 && h > 0) {
            const hm = h / 100;
            const bmi = (w / (hm * hm)).toFixed(2);
            let cat = 'Normal';
            if (bmi < 18.5) cat = 'Kurus';
            else if (bmi >= 25 && bmi < 30) cat = 'Overweight';
            else if (bmi >= 30) cat = 'Obesitas';
            bmiEl.value = `${bmi} (${cat})`;
        }
    }
    wEl?.addEventListener('input', updateBmi);
    hEl?.addEventListener('input', updateBmi);

    const gcsE = document.getElementById('gcsE');
    const gcsV = document.getElementById('gcsV');
    const gcsM = document.getElementById('gcsM');
    const gcsTotal = document.getElementById('gcsTotal');
    function updateGcs() {
        const total = (parseInt(gcsE?.value || 0, 10)) + (parseInt(gcsV?.value || 0, 10)) + (parseInt(gcsM?.value || 0, 10));
        if (gcsTotal) gcsTotal.value = total;
    }
    [gcsE, gcsV, gcsM].forEach((el) => el?.addEventListener('input', updateGcs));

    document.getElementById('btnAutofillObjective')?.addEventListener('click', () => {
        const sys = document.getElementById('vsSys')?.value || '-';
        const dia = document.getElementById('vsDia')?.value || '-';
        const hr = document.getElementById('vsHr')?.value || '-';
        const rr = document.getElementById('vsRr')?.value || '-';
        const temp = document.getElementById('vsTemp')?.value || '-';
        const spo2 = document.getElementById('vsSpo2')?.value || '-';
        const summary = `TD: ${sys}/${dia} mmHg, Nadi: ${hr} x/mnt, RR: ${rr} x/mnt, Suhu: ${temp} °C, SpO2: ${spo2}%, GCS: ${gcsTotal?.value || 15}.`;
        const soapO = document.getElementById('soapO');
        if (soapO) {
            soapO.value = soapO.value ? `${summary}\n${soapO.value}` : summary;
        }
        const cc = document.getElementById('emrChiefComplaint')?.value;
        const soapS = document.getElementById('soapS');
        if (soapS && !soapS.value && cc) {
            soapS.value = cc;
        }
    });
});
</script>
@endpush
