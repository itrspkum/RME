@extends('layouts.app')

@section('title', 'Keuangan & Akuntansi RS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Dashboard Keuangan &amp; Akuntansi Rumah Sakit</h4>
        <p class="text-muted small mb-0">Laporan pendapatan, pengeluaran, kas masuk/keluar, piutang BPJS/Umum, dan realisasi anggaran berdasarkan transaksi aktual.</p>
    </div>
    @if(auth()->user()->hasPermission('finance.manage'))
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#financeTxModal">
            <i class="bi bi-plus-circle me-1"></i> Catat Transaksi Keuangan
        </button>
    @endif
</div>

@include('management.partials.filter-bar', [
    'filter' => $filter,
    'actionUrl' => route('management.finance.index'),
    'exportBaseUrl' => route('management.finance.export'),
    'departments' => $departments,
])

<!-- 20 Indikator Keuangan -->
<div class="row g-2 mb-3">
    @php
        $finTop = [
            ['Pendapatan Hari Ini', $kpis['daily_income'], 'lightblue'],
            ['Pendapatan Bulan Ini', $kpis['monthly_income'], 'green'],
            ['Pendapatan Tahun Ini', $kpis['yearly_income'], ''],
            ['Total Pengeluaran Periode', $kpis['total_expense'], 'danger'],
            ['Laba Kotor (Pendapatan - Obat)', $kpis['gross_profit'], 'green'],
            ['Surplus/Defisit Operasional', $kpis['operating_surplus'], $kpis['operating_surplus'] >= 0 ? 'green' : 'danger'],
            ['Total Piutang (BPJS & Umum)', $kpis['total_receivable'], 'amber'],
            ['Biaya SDM & Operasional', $kpis['hr_cost'] + $kpis['operational_cost'], ''],
        ];
    @endphp
    @foreach($finTop as [$lbl, $amt, $tile])
        <div class="col-6 col-md-3">
            <div class="card exec-kpi-tile {{ $tile }} h-100"><div class="card-body p-2 px-3">
                <div class="text-muted" style="font-size:0.72rem;">{{ $lbl }}</div>
                <div class="fw-bold text-dark">Rp {{ number_format($amt, 0, ',', '.') }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<!-- Rincian Sumber Pendapatan & Penjamin -->
<div class="row g-2 mb-3">
    @php
        $finUnits = [
            ['Rawat Jalan', $kpis['rawat_jalan_income']],
            ['Rawat Inap', $kpis['rawat_inap_income']],
            ['IGD', $kpis['igd_income']],
            ['Farmasi', $kpis['farmasi_income']],
            ['Laboratorium', $kpis['laboratorium_income']],
            ['Radiologi', $kpis['radiologi_income']],
            ['Operasi / Bedah', $kpis['operasi_income']],
            ['BPJS / Umum / Asuransi', 'Rp '.number_format($kpis['bpjs_income'],0,',','.').' / Rp '.number_format($kpis['umum_income'],0,',','.').' / Rp '.number_format($kpis['asuransi_income'],0,',','.')],
        ];
    @endphp
    @foreach($finUnits as [$lbl, $val])
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body p-2 px-3">
                <div class="text-muted" style="font-size:0.72rem;">Pendapatan {{ $lbl }}</div>
                <div class="fw-semibold text-primary small">{{ is_numeric($val) ? 'Rp '.number_format($val, 0, ',', '.') : $val }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up-arrow text-success me-2"></i>Tren Pendapatan vs Pengeluaran (6 Bulan)</div>
            <div class="card-body"><canvas id="financeTrendChart" height="135"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bullseye text-primary me-2"></i>Realisasi Anggaran &amp; Target RKAP Bulan Ini</div>
            <div class="table-responsive" style="max-height:260px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Unit / Kategori</th><th class="text-end">Target</th><th class="text-end">Realisasi</th><th class="text-end">%</th></tr></thead>
                    <tbody>
                        @forelse($budgets as $b)
                            <tr>
                                <td>{{ $b['department'] }} <small class="text-muted">({{ $b['budget_type'] === 'revenue_target' ? 'Pendapatan' : 'Belanja' }})</small></td>
                                <td class="text-end">Rp {{ number_format($b['target'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($b['actual'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold">{{ $b['realization_pct'] }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada target RKAP bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Piutang & Pendapatan Dokter / Unit -->
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-receipt-cutoff text-warning me-2"></i>Piutang BPJS &amp; Pasien Umum</div>
            <div class="table-responsive" style="max-height:300px;">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead><tr><th>No. Piutang</th><th>Jenis</th><th>Penjamin / Pasien</th><th class="text-end">Sisa Tagihan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach($receivables as $ar)
                            <tr>
                                <td>{{ $ar->receivable_number }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $ar->receivable_type }}</span></td>
                                <td>{{ $ar->payer_name }}</td>
                                <td class="text-end fw-bold">Rp {{ number_format((float) $ar->remaining_amount, 0, ',', '.') }}</td>
                                <td><span class="badge {{ $ar->status === 'paid' ? 'bg-success' : ($ar->status === 'overdue' || $ar->status === 'dispute' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ strtoupper($ar->status) }}</span></td>
                                <td>
                                    @if($ar->remaining_amount > 0 && auth()->user()->hasPermission('finance.manage'))
                                        <form method="POST" action="{{ route('management.finance.receivables.settle', $ar) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="paid_amount" value="{{ $ar->remaining_amount }}">
                                            <input type="hidden" name="payment_method" value="Transfer">
                                            <button class="btn btn-outline-success btn-sm py-0 px-2">Lunasi</button>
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
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person-badge text-primary me-2"></i>Pendapatan per Unit &amp; Dokter</div>
            <div class="table-responsive" style="max-height:300px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Dokter / Unit</th><th>Spesialisasi</th><th class="text-end">Total Pendapatan</th></tr></thead>
                    <tbody>
                        @foreach($incomeByDoctor as $doc)
                            <tr>
                                <td class="fw-semibold">{{ $doc->name }}</td>
                                <td>{{ $doc->specialization }}</td>
                                <td class="text-end fw-bold text-success">Rp {{ number_format((float) $doc->total, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        @foreach($incomeByUnit as $u)
                            <tr class="table-light">
                                <td colspan="2"><i class="bi bi-building me-1"></i>{{ $u->unit_name }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format((float) $u->total, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Buku Kas Masuk & Kas Keluar -->
<div class="card">
    <div class="card-header"><i class="bi bi-journal-check me-2 text-primary"></i>Buku Transaksi Kas Masuk &amp; Kas Keluar (Periode {{ $filter['label'] }})</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small simrs-datatable">
            <thead><tr><th>Tanggal</th><th>No. Transaksi</th><th>Jenis</th><th>Kategori</th><th>Unit</th><th>Penjamin</th><th>Deskripsi</th><th class="text-end">Nominal</th></tr></thead>
            <tbody>
                @forelse($transactions as $tx)
                    <tr>
                        <td>{{ $tx->transaction_date?->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $tx->transaction_number }}</td>
                        <td><span class="badge {{ $tx->entry_type === 'income' ? 'bg-success' : 'bg-danger' }}">{{ $tx->entry_type === 'income' ? 'KAS MASUK' : 'KAS KELUAR' }}</span></td>
                        <td>{{ strtoupper(str_replace('_', ' ', $tx->category)) }}</td>
                        <td>{{ $tx->department?->name ?? '-' }}</td>
                        <td>{{ $tx->payment_method_category }}</td>
                        <td>{{ $tx->description }}</td>
                        <td class="text-end fw-bold">Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">Belum ada transaksi keuangan di periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->hasPermission('finance.manage'))
<div class="modal fade" id="financeTxModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('management.finance.transactions.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Catat Transaksi Keuangan Aktual</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body small row g-2">
                <div class="col-md-6"><label class="form-label">Tanggal</label><input type="date" name="transaction_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required></div>
                <div class="col-md-6"><label class="form-label">Jenis</label><select name="entry_type" class="form-select form-select-sm"><option value="income">Kas Masuk / Pendapatan</option><option value="expense">Kas Keluar / Pengeluaran</option></select></div>
                <div class="col-md-6"><label class="form-label">Kategori</label><select name="category" class="form-select form-select-sm"><option value="rawat_jalan">Rawat Jalan</option><option value="rawat_inap">Rawat Inap</option><option value="igd">IGD</option><option value="farmasi">Farmasi</option><option value="laboratorium">Laboratorium</option><option value="radiologi">Radiologi</option><option value="operasi">Operasi</option><option value="pembelian_obat">Pembelian Obat</option><option value="biaya_sdm">Biaya SDM</option><option value="operasional">Operasional</option></select></div>
                <div class="col-md-6"><label class="form-label">Penjamin</label><select name="payment_method_category" class="form-select form-select-sm"><option value="BPJS">BPJS</option><option value="Umum">Umum</option><option value="Asuransi Lain">Asuransi Lain</option><option value="Internal">Internal</option></select></div>
                <div class="col-md-6"><label class="form-label">Unit</label><select name="department_id" class="form-select form-select-sm"><option value="">-</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Nominal (Rp)</label><input type="number" name="amount" class="form-control form-control-sm" min="1" required></div>
                <div class="col-12"><label class="form-label">Deskripsi</label><input type="text" name="description" class="form-control form-control-sm" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Simpan Pembukuan</button></div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const t = @json($trendChart);
    new Chart(document.getElementById('financeTrendChart'), {
        type: 'line',
        data: {
            labels: t.labels,
            datasets: [
                { label: 'Pendapatan (Rp)', data: t.income, borderColor: '#15803d', backgroundColor: 'rgba(21,128,61,0.12)', fill: true, tension: 0.3 },
                { label: 'Pengeluaran (Rp)', data: t.expense, borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,0.08)', fill: true, tension: 0.3 }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
