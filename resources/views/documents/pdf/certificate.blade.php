@extends('documents.pdf._layout', ['docTitle' => strtoupper($document->typeLabel())])

@section('pdf-body')
<p>Nomor Dokumen: <strong>{{ $document->document_number }}</strong></p>

<table class="meta">
    <tr><td style="width: 25%;">No. Rekam Medis</td><td>: <strong>{{ $document->patient?->medical_record_number }}</strong></td></tr>
    <tr><td>Nama Pasien</td><td>: {{ $document->patient?->name }}</td></tr>
    <tr><td>Tanggal Lahir / JK</td><td>: {{ $document->patient?->birth_date?->format('d/m/Y') }} ({{ $document->patient?->gender === 'L' ? 'Laki-laki' : 'Perempuan' }})</td></tr>
    <tr><td>Alamat</td><td>: {{ $document->patient?->address ?? '-' }}</td></tr>
    <tr><td>Unit Pelayanan</td><td>: {{ $document->encounter?->polyclinic?->name ?? '-' }}</td></tr>
</table>

<div class="section">
    <div class="section-title">{{ $document->title }}</div>
    <div class="box">
        @if(!empty($document->payload['destination_hospital']))
Kepada Yth. {{ $document->payload['destination_hospital'] }} {{ !empty($document->payload['destination_department']) ? '(' . $document->payload['destination_department'] . ')' : '' }}
        @endif
        @if(!empty($document->payload['rest_days']))
Pasien memerlukan istirahat medis selama <strong>{{ $document->payload['rest_days'] }} hari</strong>.
        @endif
        {{ $document->notes ?: 'Diterbitkan berdasarkan pemeriksaan medis pada tanggal ' . $document->issued_at?->format('d/m/Y') . '.' }}
    </div>
</div>

<table class="signature">
    <tr>
        <td></td>
        <td>
            {{ $hospital['name'] }}, {{ $document->issued_at?->format('d/m/Y') }}<br>
            Dokter / Petugas Penerbit<br><br><br>
            <strong>{{ $document->issuedBy?->name ?? ($document->encounter?->doctor?->name ?? '-') }}</strong>
        </td>
    </tr>
</table>
@endsection
