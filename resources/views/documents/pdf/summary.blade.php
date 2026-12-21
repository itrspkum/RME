@extends('documents.pdf._layout', ['docTitle' => 'RESUME MEDIS PASIEN (MEDICAL SUMMARY)'])

@section('pdf-body')
<table class="meta">
    <tr>
        <td style="width: 18%;">No. Resume</td><td style="width: 32%;">: <strong>{{ $summary->summary_number }}</strong></td>
        <td style="width: 18%;">No. Rekam Medis</td><td style="width: 32%;">: <strong>{{ $summary->patient?->medical_record_number }}</strong></td>
    </tr>
    <tr>
        <td>Nama Pasien</td><td>: {{ $summary->patient?->name }}</td>
        <td>Tgl Lahir / JK</td><td>: {{ $summary->patient?->birth_date?->format('d/m/Y') }} ({{ $summary->patient?->gender }})</td>
    </tr>
    <tr>
        <td>No. Encounter</td><td>: {{ $summary->encounter?->encounter_number }}</td>
        <td>Unit / Poli</td><td>: {{ $summary->encounter?->polyclinic?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td>Dokter DPJP</td><td>: {{ $summary->doctor?->name ?? '-' }}</td>
        <td>Kondisi Pulang</td><td>: <strong>{{ $summary->discharge_condition }}</strong></td>
    </tr>
</table>

<div class="section">
    <div class="section-title">1. Indikasi / Keluhan Masuk</div>
    <div class="box">{{ $summary->admission_reason ?? '-' }}</div>
</div>

<div class="section">
    <div class="section-title">2. Ringkasan Klinis &amp; Pemeriksaan Fisik</div>
    <div class="box">{{ $summary->clinical_summary ?? '-' }}

<strong>Pemeriksaan Fisik / TTV:</strong>
{{ $summary->physical_summary ?? '-' }}</div>
</div>

@if($summary->supporting_exam_summary)
<div class="section">
    <div class="section-title">3. Ringkasan Pemeriksaan Penunjang</div>
    <div class="box">{{ $summary->supporting_exam_summary }}</div>
</div>
@endif

<table class="grid">
    <tr>
        <th style="width: 50%;">Diagnosis Akhir (ICD-10)</th>
        <th style="width: 50%;">Tindakan / Prosedur (ICD-9-CM)</th>
    </tr>
    <tr>
        <td style="white-space: pre-line;">{{ $summary->final_diagnoses_text ?: '-' }}</td>
        <td style="white-space: pre-line;">{{ $summary->procedures_text ?: '-' }}</td>
    </tr>
</table>

<div class="section">
    <div class="section-title">4. Terapi &amp; Instruksi Tindak Lanjut</div>
    <div class="box"><strong>Obat / Terapi:</strong>
{{ $summary->medications_text ?: '-' }}

<strong>Instruksi Kontrol:</strong> {{ $summary->follow_up_instruction ?: '-' }} {{ $summary->follow_up_date ? '(Tanggal Kontrol: ' . $summary->follow_up_date->format('d/m/Y') . ')' : '' }}</div>
</div>

<table class="signature">
    <tr>
        <td>
            Verifikasi Casemix<br><br><br>
            <strong>{{ $summary->casemixVerifiedBy?->name ?? '...........................' }}</strong><br>
            @if($summary->ina_cbg_code) INA-CBG: {{ $summary->ina_cbg_code }} @endif
        </td>
        <td>
            Dokter Penanggung Jawab Pelayanan<br><br><br>
            <strong>{{ $summary->finalizedBy?->name ?? ($summary->doctor?->name ?? '...........................') }}</strong><br>
            @if($summary->is_finalized) (TTE Sah: {{ $summary->finalized_at?->format('d/m/Y H:i') }}) @endif
        </td>
    </tr>
</table>
@endsection
