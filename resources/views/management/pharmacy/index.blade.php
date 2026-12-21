@extends('layouts.app')

@section('title', 'Dashboard Farmasi & Obat')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Manajemen Farmasi &amp; Obat</h4>
        <p class="text-muted small mb-0">Monitoring stok per depo, batch &amp; ED (30/60/90 hari), fast/slow/dead moving, serta nilai persediaan.</p>
    </div>
    @if(auth()->user()->hasPermission('pharmacy.inventory.manage') || auth()->user()->hasPermission('support.pharmacy.manage'))
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#pharmacyTxModal">
            <i class="bi bi-plus-circle me-1"></i> Catat Pembelian / Mutasi Obat
        </button>
    @endif
</div>

@component('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.pharmacy.index'),
    'exportBaseUrl' => route('management.pharmacy.export'),
    'showUnitFilter' => false,
])
    @slot('extraFields')
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Depo Farmasi</label>
            <select name="depot_id" class="form-select form-select-sm">
                <option value="">Semua Depo</option>
                @foreach($depots as $d)
                    <option value="{{ $d->id }}" {{ (int) $activeDepotId === $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
    @endslot
@endcomponent

<!-- Peringatan Otomatis Farmasi -->
@if($kpis['low_stock_count'] > 0 || $kpis['empty_stock_count'] > 0 || $kpis['expiring_soon_count'] > 0 || $kpis['expired_count'] > 0)
    <div class="alert alert-warning border-0 shadow-sm small mb-3">
        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
        <strong>Peringatan Otomatis Farmasi:</strong>
        Obat hampir habis: <strong>{{ $kpis['low_stock_count'] }}</strong> &bull;
        Stok kosong: <strong>{{ $kpis['empty_stock_count'] }}</strong> &bull;
        Mendekati ED (&le;90 hari): <strong>{{ $kpis['expiring_soon_count'] }}</strong> &bull;
        Sudah ED: <strong class="text-danger">{{ $kpis['expired_count'] }}</strong>.
    </div>
@endif

<!-- 12 KPI Farmasi -->
<div class="row g-2 mb-4">
    @php
        $medCards = [
            ['Total Jenis Obat', $kpis['total_types'].' item', ''],
            ['Total Stok Obat', number_format($kpis['total_stock_units'], 0, ',', '.').' unit', 'lightblue'],
            ['Hampir Habis / Kosong', $kpis['low_stock_count'].' / '.$kpis['empty_stock_count'], 'danger'],
            ['Mendekati ED / Sudah ED', $kpis['expiring_soon_count'].' / '.$kpis['expired_count'], 'amber'],
            ['Nilai Persediaan Obat', 'Rp '.number_format($kpis['inventory_value'], 0, ',', '.'), 'green'],
            ['Total Pembelian Periode', 'Rp '.number_format($kpis['total_purchases'], 0, ',', '.'), 'lightblue'],
            ['Total Pemakaian / Penjualan', $kpis['total_usage_qty'].' unit (Rp '.number_format($kpis['total_sales'], 0, ',', '.').')', 'green'],
            ['Pemakaian Obat BPJS & Formularium', 'Rp '.number_format($kpis['bpjs_usage_amount'], 0, ',', '.')." ({$kpis['formulary_pct']}% Form.)", ''],
        ];
    @endphp
    @foreach($medCards as [$lbl, $val, $tile])
        <div class="col-6 col-md-3">
            <div class="card exec-kpi-tile {{ $tile }} h-100"><div class="card-body p-2 px-3">
                <div class="text-muted" style="font-size:0.72rem;">{{ $lbl }}</div>
                <div class="fw-bold text-dark" style="font-size:0.95rem;">{{ $val }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart text-primary me-2"></i>Obat Paling Banyak Digunakan &amp; Diresepkan</div>
            <div class="card-body"><canvas id="topMedChart" height="145"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-clock-history text-danger me-2"></i>Warning Kedaluwarsa Batch (ED 30 / 60 / 90 Hari &amp; Expired)</div>
            <div class="table-responsive" style="max-height:260px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Batch</th><th>Obat</th><th>Tgl ED</th><th class="text-end">Sisa</th><th>Status ED</th></tr></thead>
                    <tbody>
                        @foreach($expiredBatches as $b)
                            <tr class="table-danger"><td>{{ $b->batch_number }}</td><td>{{ $b->medication?->name }}</td><td>{{ $b->expired_date->format('d/m/Y') }}</td><td class="text-end">{{ $b->remaining_qty }}</td><td><span class="badge bg-danger">SUDAH ED</span></td></tr>
                        @endforeach
                        @foreach($ed30Batches as $b)
                            <tr class="table-warning"><td>{{ $b->batch_number }}</td><td>{{ $b->medication?->name }}</td><td>{{ $b->expired_date->format('d/m/Y') }}</td><td class="text-end">{{ $b->remaining_qty }}</td><td><span class="badge bg-danger">ED &le; 30 Hari</span></td></tr>
                        @endforeach
                        @foreach($ed60Batches as $b)
                            <tr><td>{{ $b->batch_number }}</td><td>{{ $b->medication?->name }}</td><td>{{ $b->expired_date->format('d/m/Y') }}</td><td class="text-end">{{ $b->remaining_qty }}</td><td><span class="badge bg-warning text-dark">ED &le; 60 Hari</span></td></tr>
                        @endforeach
                        @foreach($ed90Batches as $b)
                            <tr><td>{{ $b->batch_number }}</td><td>{{ $b->medication?->name }}</td><td>{{ $b->expired_date->format('d/m/Y') }}</td><td class="text-end">{{ $b->remaining_qty }}</td><td><span class="badge bg-info text-dark">ED &le; 90 Hari</span></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Analisis Fast/Slow/Dead Moving & Stok Depo -->
<div class="card mb-3">
    <div class="card-header"><i class="bi bi-speedometer text-success me-2"></i>Analisis Stok, Nilai Persediaan &amp; Pergerakan Obat (Fast / Slow / Tidak Bergerak)</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small simrs-datatable">
            <thead>
                <tr>
                    <th>Kode</th><th>Nama Obat</th><th class="text-end">Stok</th><th class="text-end">Min Stok</th>
                    <th class="text-end">Nilai Persediaan</th><th>Formularium</th><th class="text-end">Pakai 30 Hr</th><th>Klasifikasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($movementClassification as $m)
                    <tr>
                        <td>{{ $m['code'] }}</td>
                        <td class="fw-semibold">{{ $m['name'] }}</td>
                        <td class="text-end fw-bold {{ $m['stock'] <= $m['min_stock'] ? 'text-danger' : 'text-dark' }}">{{ $m['stock'] }}</td>
                        <td class="text-end">{{ $m['min_stock'] }}</td>
                        <td class="text-end">Rp {{ number_format($m['inventory_value'], 0, ',', '.') }}</td>
                        <td><span class="badge {{ $m['is_formulary'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-dark' }}">{{ $m['is_formulary'] ? 'Formularium' : 'Non-Form' }}</span></td>
                        <td class="text-end">{{ $m['used_30d'] }}</td>
                        <td><span class="badge {{ $m['velocity'] === 'Fast Moving' ? 'bg-success' : ($m['velocity'] === 'Tidak Bergerak' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $m['velocity'] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-shop me-2 text-primary"></i>Stok Obat per Depo &amp; Batch</div>
            <div class="table-responsive" style="max-height:320px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Depo</th><th>Obat</th><th>Batch</th><th class="text-end">Qty</th></tr></thead>
                    <tbody>
                        @foreach($depotStocks as $ds)
                            <tr>
                                <td>{{ $ds->depot?->name }}</td>
                                <td>{{ $ds->medication?->name }}</td>
                                <td>{{ $ds->batch?->batch_number ?? '-' }}</td>
                                <td class="text-end fw-bold">{{ $ds->quantity }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-arrow-left-right me-2 text-success"></i>Laporan Mutasi, Pembelian, Distribusi &amp; Pemakaian Pasien</div>
            <div class="table-responsive" style="max-height:320px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Obat</th><th>Depo / Pasien</th><th class="text-end">Qty</th><th class="text-end">Nilai</th></tr></thead>
                    <tbody>
                        @foreach($recentTransactions as $tx)
                            <tr>
                                <td class="text-nowrap">{{ $tx->transaction_date?->format('d/m/Y') }}</td>
                                <td><span class="badge bg-light text-dark border">{{ strtoupper($tx->transaction_type) }}</span></td>
                                <td>{{ $tx->medication?->name }}</td>
                                <td>{{ $tx->patient?->name ?? ($tx->destinationDepot?->name ?: $tx->depot?->name) }}</td>
                                <td class="text-end">{{ $tx->quantity }}</td>
                                <td class="text-end">Rp {{ number_format((float) $tx->total_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->hasPermission('pharmacy.inventory.manage') || auth()->user()->hasPermission('support.pharmacy.manage'))
<div class="modal fade" id="pharmacyTxModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('management.pharmacy.transactions.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Catat Pembelian / Mutasi Obat</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body small row g-2">
                <div class="col-md-6">
                    <label class="form-label">Jenis Transaksi</label>
                    <select name="transaction_type" class="form-select form-select-sm" required>
                        <option value="pembelian">Pembelian Supplier (+)</option>
                        <option value="mutasi_masuk">Mutasi Masuk (+)</option>
                        <option value="distribusi">Distribusi Antar Depo (-)</option>
                        <option value="pemakaian_pasien">Pemakaian Pasien (-)</option>
                        <option value="kadaluarsa">Penghapusan Kadaluarsa (-)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Depo Asal</label>
                    <select name="pharmacy_depot_id" class="form-select form-select-sm" required>
                        @foreach($depots as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Obat</label>
                    <select name="medication_id" class="form-select form-select-sm" required>
                        @foreach($medications as $med)<option value="{{ $med->id }}">{{ $med->code }} — {{ $med->name }} (Stok: {{ $med->stock }})</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Jumlah (Qty)</label><input type="number" name="quantity" class="form-control form-control-sm" min="1" required></div>
                <div class="col-md-6"><label class="form-label">Harga Satuan (Rp)</label><input type="number" name="unit_price" class="form-control form-control-sm" min="0"></div>
                <div class="col-md-6"><label class="form-label">No. Batch (Opsional)</label><input type="text" name="batch_number" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label">Tanggal ED (Opsional)</label><input type="date" name="expired_date" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label">Catatan</label><input type="text" name="notes" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Simpan Transaksi</button></div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const topUsed = @json($topUsed);
    new Chart(document.getElementById('topMedChart'), {
        type: 'bar',
        data: {
            labels: topUsed.map(x => x.name),
            datasets: [{ label: 'Qty Terpakai', data: topUsed.map(x => Number(x.total_qty)), backgroundColor: '#15803d' }]
        },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
    });
});
</script>
@endpush
