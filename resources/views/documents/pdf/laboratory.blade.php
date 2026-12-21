@extends('documents.pdf._layout', ['docTitle' => 'HASIL PEMERIKSAAN LABORATORIUM KLINIK'])

@section('pdf-body')
<table class="meta">
    <tr>
        <td style="width: 18%;">No. Order Lab</td><td style="width: 32%;">: <strong>{{ $order->order_number }}</strong></td>
        <td style="width: 18%;">No. Rekam Medis</td><td style="width: 32%;">: <strong>{{ $order->patient?->medical_record_number }}</strong></td>
    </tr>
    <tr>
        <td>Nama Pasien</td><td>: {{ $order->patient?->name }}</td>
        <td>Dokter Pengirim</td><td>: {{ $order->doctor?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td>Waktu Order</td><td>: {{ $order->ordered_at?->format('d/m/Y H:i') }}</td>
        <td>Waktu Selesai</td><td>: {{ $order->completed_at?->format('d/m/Y H:i') ?? '-' }}</td>
    </tr>
</table>

<table class="grid">
    <thead>
        <tr>
            <th>Kode / LOINC</th>
            <th>Parameter Pemeriksaan</th>
            <th>Hasil</th>
            <th>Satuan</th>
            <th>Nilai Rujukan</th>
            <th>Interpretasi</th>
        </tr>
    </thead>
    <tbody>
        @foreach($order->results as $res)
            <tr>
                <td>{{ $res->test_code }} ({{ $res->loinc_code ?? '-' }})</td>
                <td>{{ $res->test_name }}</td>
                <td><strong>{{ $res->result_value ?? '-' }}</strong> {{ $res->is_abnormal ? '(*)' : '' }}</td>
                <td>{{ $res->unit ?? '-' }}</td>
                <td>{{ $res->normal_range ?? '-' }}</td>
                <td>{{ $res->interpretation ?? ($res->is_abnormal ? 'Abnormal' : 'Normal') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="signature">
    <tr>
        <td></td>
        <td>
            Analis / Penanggung Jawab Lab<br><br><br>
            <strong>{{ $order->processedBy?->name ?? '...........................' }}</strong>
        </td>
    </tr>
</table>
@endsection
