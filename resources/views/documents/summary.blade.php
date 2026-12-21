@extends('layouts.app')

@section('title', 'Resume Medis & Dokumen')

@section('content')
@php
    $u = auth()->user();
    $canEdit = ! $summary->is_finalized && ($u->hasPermission('emr.outpatient.write') || $u->hasPermission('emr.igd.write') || $u->hasPermission('emr.inpatient.write') || $u->hasPermission('casemix.verify'));
    $canCasemix = $u->hasPermission('casemix.verify');
    $canSign = $u->hasPermission('emr.sign') && ! $summary->is_finalized;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Resume Medis {{ $summary->summary_number }}</h4>
        <p class="text-muted small mb-0">
            Pasien: <strong>{{ $summary->patient?->name }}</strong> (No. RM {{ $summary->patient?->medical_record_number }}) &bull;
            Encounter: <code>{{ $summary->encounter?->encounter_number }}</code>
        </p>
    </div>
    <div class="d-flex gap-2">
        @if($u->hasPermission('satusehat.manage'))
            <form method="POST" action="{{ route('satusehat.encounters.sync', $summary->encounter_id) }}">
                @csrf
                <button type="submit" class="btn btn-info text-white btn-sm">
                    <i class="bi bi-cloud-upload me-1"></i> Kirim SATUSEHAT
                </button>
            </form>
        @endif
        <a href="{{ route('documents.summaries.pdf', $summary) }}" target="_blank" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Ekspor PDF Resume
        </a>
        @if($canSign)
            <form method="POST" action="{{ route('documents.summaries.finalize', $summary) }}" onsubmit="return confirm('Finalisasi & TTE Resume Medis ini?');">
                @csrf
                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-pen-fill me-1"></i> Finalisasi &amp; TTE</button>
            </form>
        @endif
        <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-3">
    <!-- Left: Resume Medis Editor -->
    <div class="col-xl-8">
        <form method="POST" action="{{ route('documents.summaries.update', $summary) }}" class="card">
            @csrf @method('PUT')
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Isi Resume Medis Pasien</span>
                <div>
                    @if($summary->casemix_verified)<span class="badge bg-info text-dark">Casemix Terverifikasi</span>@endif
                    @if($summary->is_finalized)<span class="badge bg-success">Final / TTE Sah</span>@endif
                </div>
            </div>
            <div class="card-body small">
                <fieldset @disabled(! $canEdit)>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Indikasi / Keluhan Masuk *</label>
                            <textarea name="admission_reason" rows="2" class="form-control" required>{{ old('admission_reason', $summary->admission_reason) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Ringkasan Klinis / Riwayat Penyakit</label>
                            <textarea name="clinical_summary" rows="3" class="form-control">{{ old('clinical_summary', $summary->clinical_summary) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Ringkasan Pemeriksaan Fisik &amp; TTV</label>
                            <textarea name="physical_summary" rows="3" class="form-control">{{ old('physical_summary', $summary->physical_summary) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Ringkasan Penunjang (Lab &amp; Radiologi)</label>
                            <textarea name="supporting_exam_summary" rows="3" class="form-control">{{ old('supporting_exam_summary', $summary->supporting_exam_summary) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Diagnosis Akhir (ICD-10) *</label>
                            <textarea name="final_diagnoses_text" rows="3" class="form-control" required>{{ old('final_diagnoses_text', $summary->final_diagnoses_text) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tindakan / Prosedur (ICD-9-CM)</label>
                            <textarea name="procedures_text" rows="3" class="form-control">{{ old('procedures_text', $summary->procedures_text) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Terapi &amp; Obat Pulang</label>
                            <textarea name="medications_text" rows="2" class="form-control">{{ old('medications_text', $summary->medications_text) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Kondisi Pulang *</label>
                            <select name="discharge_condition" class="form-select" required>
                                @foreach(['Sembuh', 'Membaik', 'Pulang Paksa', 'Dirujuk', 'Meninggal'] as $dc)
                                    <option value="{{ $dc }}" @selected(old('discharge_condition', $summary->discharge_condition) === $dc)>{{ $dc }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Tanggal Kontrol</label>
                            <input type="date" name="follow_up_date" value="{{ old('follow_up_date', $summary->follow_up_date?->format('Y-m-d')) }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Instruksi Tindak Lanjut</label>
                            <input type="text" name="follow_up_instruction" value="{{ old('follow_up_instruction', $summary->follow_up_instruction) }}" class="form-control">
                        </div>
                    </div>
                </fieldset>
            </div>
            @if($canEdit)
                <div class="card-footer bg-white text-end">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i> Simpan Resume Medis</button>
                </div>
            @endif
        </form>
    </div>

    <!-- Right: Casemix Verification & Issue Certificates -->
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header bg-white fw-bold small"><i class="bi bi-shield-check me-1 text-info"></i> Verifikasi Koding &amp; Casemix</div>
            <form method="POST" action="{{ route('documents.summaries.casemix', $summary) }}" class="card-body small">
                @csrf @method('PATCH')
                <div class="mb-2">
                    <label class="form-label fw-semibold">Kode INA-CBG / Grouping</label>
                    <input type="text" name="ina_cbg_code" value="{{ old('ina_cbg_code', $summary->ina_cbg_code) }}" class="form-control form-control-sm" placeholder="Contoh: I-4-10-I" @disabled(! $canCasemix)>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Catatan Verifikator Casemix</label>
                    <textarea name="casemix_notes" rows="2" class="form-control form-control-sm" @disabled(! $canCasemix)>{{ old('casemix_notes', $summary->casemix_notes) }}</textarea>
                </div>
                @if($summary->casemix_verified_at)
                    <div class="text-success mb-2">Diverifikasi oleh {{ $summary->casemixVerifiedBy?->name }} ({{ $summary->casemix_verified_at->format('d/m/Y H:i') }})</div>
                @endif
                @if($canCasemix)
                    <button type="submit" class="btn btn-info text-white btn-sm w-100">Verifikasi Koding &amp; Klaim</button>
                @endif
            </form>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-bold small"><i class="bi bi-file-earmark-plus me-1 text-primary"></i> Terbitkan Surat Medis / Rujukan</div>
            <form method="POST" action="{{ route('documents.issue', $summary->encounter_id) }}" class="card-body small">
                @csrf
                <div class="mb-2">
                    <label class="form-label fw-semibold">Jenis Dokumen</label>
                    <select name="document_type" class="form-select form-select-sm" required>
                        <option value="surat_rujukan">Surat Rujukan Medis</option>
                        <option value="surat_sakit">Surat Keterangan Sakit</option>
                        <option value="surat_sehat">Surat Keterangan Sehat</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Judul Dokumen *</label>
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Contoh: Surat Keterangan Istirahat Sakit" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><input type="number" name="payload[rest_days]" class="form-control form-control-sm" placeholder="Lama istirahat (hari)"></div>
                    <div class="col-6"><input type="text" name="payload[destination_hospital]" class="form-control form-control-sm" placeholder="RS Rujukan (opsional)"></div>
                </div>
                <div class="mb-2">
                    <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Isi keterangan klinis / catatan surat..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Terbitkan &amp; Siapkan PDF</button>

                @if($summary->encounter?->medicalDocuments?->isNotEmpty())
                    <hr>
                    <div class="fw-semibold mb-1">Dokumen Terbit:</div>
                    @foreach($summary->encounter->medicalDocuments as $doc)
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span><code>{{ $doc->document_number }}</code> — {{ $doc->title }}</span>
                            <a href="{{ route('documents.pdf', $doc) }}" target="_blank" class="btn btn-xs btn-outline-danger py-0 px-1"><i class="bi bi-file-earmark-pdf"></i></a>
                        </div>
                    @endforeach
                @endif
            </form>
        </div>
    </div>
</div>
@endsection
