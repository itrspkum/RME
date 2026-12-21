@extends('documents.pdf._layout', ['docTitle' => 'LAPORAN EXPERTISE RADIOLOGI'])

@section('pdf-body')
<table class="meta">
    <tr>
        <td style="width: 20%;">No. Order Radiologi</td><td style="width: 30%;">: <strong>{{ $order->order_number }}</strong></td>
        <td style="width: 20%;">No. Rekam Medis</td><td style="width: 30%;">: <strong>{{ $order->patient?->medical_record_number }}</strong></td>
    </tr>
    <tr>
        <td>Nama Pasien</td><td>: {{ $order->patient?->name }}</td>
        <td>Dokter Pengirim</td><td>: {{ $order->doctor?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td>Indikasi Klinis</td><td colspan="3">: {{ $order->clinical_indication ?? '-' }}</td>
    </tr>
</table>

@foreach($order->results as $res)
    <div class="section">
        <div class="section-title">[{{ $res->modality }}] {{ $res->test_name }} ({{ $res->test_code }})</div>
        <div class="box"><strong>Temuan (Findings):</strong>
{{ $res->findings ?? '-' }}

<strong>Kesan (Impression):</strong>
{{ $res->impression ?? '-' }}

<strong>Saran:</strong> {{ $res->recommendation ?? '-' }}</div>
    </div>
@endforeach

<table class="signature">
    <tr>
        <td></td>
        <td>
            Dokter Radiologi / Pemeriksa<br><br><br>
            <strong>{{ $order->results->first()?->radiologist_name ?? ($order->processedBy?->name ?? '...........................') }}</strong>
        </td>
    </tr>
</table>
@endsection
