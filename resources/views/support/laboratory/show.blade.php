@extends('layouts.app')

@section('title', 'Input Hasil Laboratorium')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Order Laboratorium {{ $order->order_number }}</h4>
        <p class="text-muted small mb-0">Pasien: <strong>{{ $order->patient?->name }}</strong> (RM {{ $order->patient?->medical_record_number }}) &bull; Catatan Klinis: {{ $order->clinical_notes ?? '-' }}</p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->hasPermission('documents.view'))
            <a href="{{ route('documents.lab.pdf', $order) }}" target="_blank" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF</a>
        @endif
        @if($order->status === 'ordered')
            <form method="POST" action="{{ route('support.lab.take-sample', $order) }}">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-info text-white btn-sm"><i class="bi bi-droplet me-1"></i> Catat Sampel Diambil</button>
            </form>
        @endif
        <a href="{{ route('support.lab.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold">Parameter Pemeriksaan Laboratorium</span>
        <span class="badge bg-{{ $order->statusBadgeColor() }}">{{ strtoupper($order->status) }}</span>
    </div>
    <form method="POST" action="{{ route('support.lab.results.save', $order) }}">
        @csrf @method('PUT')
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead><tr><th>Parameter (LOINC)</th><th>Nilai Rujukan</th><th>Hasil *</th><th>Abnormal</th><th>Interpretasi / Catatan</th></tr></thead>
                <tbody>
                    @foreach($order->results as $res)
                        <tr>
                            <td><div class="fw-semibold">{{ $res->test_name }}</div><small class="text-muted">{{ $res->test_code }} &bull; LOINC: {{ $res->loinc_code ?? '-' }}</small></td>
                            <td>{{ $res->normal_range ?? '-' }} {{ $res->unit }}</td>
                            <td style="width: 170px;">
                                <div class="input-group input-group-sm">
                                    <input type="text" name="results[{{ $res->id }}][result_value]" value="{{ old("results.{$res->id}.result_value", $res->result_value) }}" class="form-control" required>
                                    @if($res->unit)<span class="input-group-text">{{ $res->unit }}</span>@endif
                                </div>
                            </td>
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input" name="results[{{ $res->id }}][is_abnormal]" value="1" @checked(old("results.{$res->id}.is_abnormal", $res->is_abnormal))>
                            </td>
                            <td>
                                <input type="text" name="results[{{ $res->id }}][interpretation]" value="{{ old("results.{$res->id}.interpretation", $res->interpretation) }}" class="form-control form-control-sm" placeholder="Normal / Tinggi / Rendah">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <small class="text-muted">
                @if($order->completed_at) Selesai: {{ $order->processedBy?->name }} ({{ $order->completed_at->format('d/m/Y H:i') }}) @endif
            </small>
            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check2-circle me-1"></i> Simpan &amp; Selesaikan Hasil Lab</button>
        </div>
    </form>
</div>
@endsection
