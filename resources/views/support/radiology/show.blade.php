@extends('layouts.app')

@section('title', 'Input Expertise Radiologi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Order Radiologi {{ $order->order_number }}</h4>
        <p class="text-muted small mb-0">Pasien: <strong>{{ $order->patient?->name }}</strong> (RM {{ $order->patient?->medical_record_number }}) &bull; Indikasi: {{ $order->clinical_indication ?? '-' }}</p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->hasPermission('documents.view'))
            <a href="{{ route('documents.radiology.pdf', $order) }}" target="_blank" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF</a>
        @endif
        @if($order->status === 'ordered')
            <form method="POST" action="{{ route('support.radiology.start', $order) }}">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-info text-white btn-sm">Mulai Pemeriksaan</button>
            </form>
        @endif
        <a href="{{ route('support.radiology.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ route('support.radiology.results.save', $order) }}">
    @csrf @method('PUT')
    @foreach($order->results as $res)
        <div class="card mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">[{{ $res->modality }}] {{ $res->test_name }} (<code>{{ $res->test_code }}</code>)</span>
                <span class="badge bg-{{ $order->statusBadgeColor() }}">{{ strtoupper($order->status) }}</span>
            </div>
            <div class="card-body small">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Temuan / Hasil Bacaan (Findings) *</label>
                        <textarea name="results[{{ $res->id }}][findings]" rows="3" class="form-control" required>{{ old("results.{$res->id}.findings", $res->findings) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kesan (Impression) *</label>
                        <textarea name="results[{{ $res->id }}][impression]" rows="2" class="form-control" required>{{ old("results.{$res->id}.impression", $res->impression) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Saran / Rekomendasi</label>
                        <textarea name="results[{{ $res->id }}][recommendation]" rows="2" class="form-control">{{ old("results.{$res->id}.recommendation", $res->recommendation) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Dokter Radiologi / Pemeriksa</label>
                        <input type="text" name="results[{{ $res->id }}][radiologist_name]" value="{{ old("results.{$res->id}.radiologist_name", $res->radiologist_name ?? auth()->user()->name) }}" class="form-control">
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="text-end">
        <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i> Simpan &amp; Selesaikan Expertise</button>
    </div>
</form>
@endsection
