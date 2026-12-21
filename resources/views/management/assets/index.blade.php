@extends('layouts.app')

@section('title', 'Logistik, Aset & Kalibrasi Alkes')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Manajemen Logistik, Aset &amp; Alat Kesehatan</h4>
        <p class="text-muted small mb-0">Monitoring aset rumah sakit, nilai aset, kalibrasi alkes, jadwal maintenance, stok logistik, dan pengadaan.</p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->hasPermission('reports.export'))
            <a href="{{ route('management.assets.export', ['format' => 'excel']) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
            <a href="{{ route('management.assets.export', ['format' => 'pdf']) }}" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> Export PDF</a>
        @endif
        @if(auth()->user()->hasPermission('assets.manage'))
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAssetModal"><i class="bi bi-plus-circle me-1"></i> Tambah Aset</button>
        @endif
    </div>
</div>

<div class="row g-2 mb-4">
    @php
        $asCards = [
            ['Total Aset RS', $kpis['total_assets'].' unit', ''],
            ['Total Nilai Aset', 'Rp '.number_format($kpis['total_asset_value'], 0, ',', '.'), 'green'],
            ['Aset Rusak / Maintenance', $kpis['damaged_assets'].' / '.$kpis['in_maintenance_assets'], 'amber'],
            ['Belum Terinventarisasi', $kpis['uninventoried_assets'], 'danger'],
            ['Jatuh Tempo Kalibrasi / Maint.', $kpis['calibration_due'].' / '.$kpis['maintenance_due'], 'danger'],
            ['Logistik Stok Min / Kosong', $kpis['inventory_low_stock'].' / '.$kpis['inventory_empty'], 'amber'],
        ];
    @endphp
    @foreach($asCards as [$lbl, $val, $tile])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card exec-kpi-tile {{ $tile }} h-100"><div class="card-body p-2 px-3">
                <div class="text-muted" style="font-size:0.72rem;">{{ $lbl }}</div>
                <div class="fw-bold text-dark">{{ $val }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<!-- Daftar Aset & Kalibrasi -->
<div class="card mb-3">
    <div class="card-header"><i class="bi bi-cpu-fill me-2 text-primary"></i>Daftar Aset Rumah Sakit, Kalibrasi Alkes &amp; Maintenance</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small simrs-datatable">
            <thead><tr><th>Kode</th><th>Nama Aset</th><th>Kategori</th><th>Unit</th><th class="text-end">Nilai Saat Ini</th><th>Kondisi</th><th>Kalibrasi / Maint.</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach($assets as $a)
                    <tr>
                        <td class="fw-semibold">{{ $a->asset_code }}</td>
                        <td>{{ $a->name }} @if(!$a->is_inventoried)<span class="badge bg-danger">Belum Inventarisasi</span>@endif</td>
                        <td>{{ $a->category }}</td>
                        <td>{{ $a->department?->name ?? '-' }}</td>
                        <td class="text-end">Rp {{ number_format((float) $a->current_value, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $a->condition_status === 'baik' ? 'bg-success' : ($a->condition_status === 'dalam_pemeliharaan' ? 'bg-warning text-dark' : 'bg-danger') }}">{{ strtoupper(str_replace('_', ' ', $a->condition_status)) }}</span></td>
                        <td>
                            <small>Kal: {{ $a->next_calibration_date?->format('d/m/Y') ?? '-' }}<br>Mnt: {{ $a->next_maintenance_date?->format('d/m/Y') ?? '-' }}</small>
                        </td>
                        <td>
                            @if(auth()->user()->hasPermission('assets.manage'))
                                <form method="POST" action="{{ route('management.assets.maintenance.store', $a) }}" class="d-flex gap-1">
                                    @csrf
                                    <input type="hidden" name="maintenance_type" value="{{ $a->is_medical_device ? 'kalibrasi' : 'pemeliharaan' }}">
                                    <input type="hidden" name="performed_date" value="{{ date('Y-m-d') }}">
                                    <input type="hidden" name="next_due_date" value="{{ now()->addMonths(6)->toDateString() }}">
                                    <button class="btn btn-outline-success btn-sm py-0 px-2">Selesai {{ $a->is_medical_device ? 'Kalibrasi' : 'Maint.' }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Logistik & Pengadaan Barang -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-boxes me-2 text-warning"></i>Stok Barang Logistik &amp; Warning Minimum</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th class="text-end">Stok</th><th class="text-end">Min</th><th>Restock Cepat</th></tr></thead>
                    <tbody>
                        @foreach($inventoryItems as $item)
                            <tr class="{{ $item->stock <= 0 ? 'table-danger' : ($item->stock <= $item->min_stock ? 'table-warning' : '') }}">
                                <td>{{ $item->item_code }}</td>
                                <td class="fw-semibold">{{ $item->name }}</td>
                                <td>{{ $item->category }}</td>
                                <td class="text-end fw-bold">{{ $item->stock }} {{ $item->unit }}</td>
                                <td class="text-end">{{ $item->min_stock }}</td>
                                <td>
                                    @if(auth()->user()->hasPermission('assets.manage'))
                                        <form method="POST" action="{{ route('management.assets.inventory.restock', $item) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="hidden" name="quantity" value="20">
                                            <input type="hidden" name="supplier_name" value="PT Logistik Medis Nusantara">
                                            <input type="hidden" name="unit_cost" value="{{ $item->unit_price }}">
                                            <button class="btn btn-outline-primary btn-sm py-0 px-2">+20 {{ $item->unit }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-truck me-2 text-success"></i>Riwayat Pengadaan Barang</div>
            <div class="table-responsive" style="max-height:280px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>No. PO</th><th>Barang</th><th>Tgl</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @foreach($procurements as $po)
                            <tr>
                                <td>{{ $po->procurement_number }}</td>
                                <td>{{ $po->item?->name }} (+{{ $po->quantity }})</td>
                                <td>{{ $po->procurement_date?->format('d/m/Y') }}</td>
                                <td class="text-end">Rp {{ number_format((float) $po->total_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->hasPermission('assets.manage'))
<div class="modal fade" id="addAssetModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('management.assets.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h6 class="modal-title fw-bold">Registrasi Aset Rumah Sakit</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body small row g-2">
        <div class="col-md-4"><label class="form-label">Kode Aset</label><input type="text" name="asset_code" class="form-control form-control-sm" required></div>
        <div class="col-md-8"><label class="form-label">Nama Aset</label><input type="text" name="name" class="form-control form-control-sm" required></div>
        <div class="col-md-6"><label class="form-label">Kategori</label><select name="category" class="form-select form-select-sm"><option value="Alat Kesehatan">Alat Kesehatan</option><option value="IT & Server">IT &amp; Server</option><option value="Sarana Prasarana">Sarana Prasarana</option><option value="Kendaraan">Kendaraan</option></select></div>
        <div class="col-md-6"><label class="form-label">Unit</label><select name="department_id" class="form-select form-select-sm">@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Nilai Aset (Rp)</label><input type="number" name="current_value" class="form-control form-control-sm" min="0" required></div>
        <div class="col-md-6"><label class="form-label">Kondisi</label><select name="condition_status" class="form-select form-select-sm"><option value="baik">Baik</option><option value="rusak_ringan">Rusak Ringan</option><option value="rusak_berat">Rusak Berat</option><option value="dalam_pemeliharaan">Dalam Pemeliharaan</option></select></div>
        <div class="col-12 form-check ms-2"><input class="form-check-input" type="checkbox" name="is_medical_device" value="1" id="isMedDev"><label class="form-check-label" for="isMedDev">Alat Kesehatan Wajib Kalibrasi</label></div>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Simpan Aset</button></div>
</form></div></div>
@endif
@endsection
