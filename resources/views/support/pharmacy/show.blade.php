@extends('layouts.app')

@section('title', 'Detail & Dispensing Resep')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Detail Resep {{ $prescription->prescription_number }}</h4>
        <p class="text-muted small mb-0">
            Pasien: <strong>{{ $prescription->patient?->name }}</strong> (RM {{ $prescription->patient?->medical_record_number }}) &bull;
            Dokter: {{ $prescription->doctor?->name ?? '-' }}
        </p>
    </div>
    <a href="{{ route('support.pharmacy.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali ke Farmasi</a>
</div>

@if($prescription->patient?->allergy_notes)
    <div class="alert alert-danger small py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Perhatian Alergi Pasien:</strong> {{ $prescription->patient->allergy_notes }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold">Daftar Item Resep</span>
        <span class="badge bg-{{ $prescription->statusBadgeColor() }} fs-6">{{ strtoupper($prescription->status) }}</span>
    </div>
    <form method="POST" action="{{ route('support.pharmacy.dispense', $prescription) }}">
        @csrf
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead><tr><th>Obat &amp; Kode KFA</th><th>Aturan Pakai</th><th>Stok Gudang</th><th>Diminta</th><th>Diserahkan</th><th>Subtotal</th></tr></thead>
                <tbody>
                    @foreach($prescription->details as $det)
                        <tr>
                            <td><div class="fw-semibold">{{ $det->medication_name }}</div><small class="text-muted">KFA: {{ $det->kfa_code ?? '-' }}</small></td>
                            <td>{{ $det->frequency }} ({{ $det->route }})<div class="text-muted">{{ $det->instructions }}</div></td>
                            <td><span class="badge {{ ($det->medication?->stock ?? 0) < $det->quantity ? 'bg-danger' : 'bg-success-subtle text-success' }}">{{ $det->medication?->stock ?? '-' }} {{ $det->medication?->unit }}</span></td>
                            <td>{{ $det->quantity }}</td>
                            <td style="width: 120px;">
                                @if($prescription->status === 'dispensed' || $prescription->status === 'cancelled')
                                    <strong>{{ $det->dispensed_quantity }}</strong>
                                @else
                                    <input type="number" name="quantities[{{ $det->id }}]" value="{{ $det->quantity }}" min="0" class="form-control form-control-sm">
                                @endif
                            </td>
                            <td>Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted">
                @if($prescription->verified_at) Diverifikasi: {{ $prescription->verifiedBy?->name }} ({{ $prescription->verified_at->format('d/m/Y H:i') }}) @endif
                @if($prescription->dispensed_at) &bull; Diserahkan: {{ $prescription->dispensedBy?->name }} ({{ $prescription->dispensed_at->format('d/m/Y H:i') }}) @endif
            </div>
            <div class="d-flex gap-2">
                @if($prescription->status !== 'dispensed' && $prescription->status !== 'cancelled')
                    <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check2-circle me-1"></i> Serahkan Obat &amp; Potong Stok</button>
                @endif
            </div>
        </div>
    </form>
</div>

@if($prescription->status === 'pending')
    <div class="d-flex gap-2 mt-3 justify-content-end">
        <form method="POST" action="{{ route('support.pharmacy.verify', $prescription) }}">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-outline-primary btn-sm">Verifikasi Resep Saja</button>
        </form>
        <form method="POST" action="{{ route('support.pharmacy.cancel', $prescription) }}" onsubmit="return confirm('Batalkan resep ini?');">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan Resep</button>
        </form>
    </div>
@endif
@endsection
