<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Receivable;
use App\Services\ExportService;
use App\Services\Management\FinanceAnalyticsService;
use App\Services\Management\PeriodFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceManagementController extends Controller
{
    public function __construct(
        private readonly FinanceAnalyticsService $service,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getFinanceDashboardData($filter);

        return view('management.finance.index', [
            'filter' => $filter->toViewArray(),
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            ...$data,
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            'entry_type' => ['required', 'in:income,expense'],
            'category' => ['required', 'string', 'max:50'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'payment_method_category' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $this->service->createTransaction($validated, $request->user());

        return back()->with('success', 'Transaksi keuangan berhasil dibukukan.');
    }

    public function settleReceivable(Request $request, Receivable $receivable): RedirectResponse
    {
        $validated = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'max:50'],
        ]);

        $this->service->settleReceivable($receivable, (float) $validated['paid_amount'], $validated['payment_method'], $request->user());

        return back()->with('success', "Pembayaran piutang {$receivable->receivable_number} berhasil dicatat.");
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getFinanceDashboardData($filter);

        $headers = ['No. Transaksi', 'Tanggal', 'Jenis', 'Kategori', 'Unit', 'Penjamin', 'Deskripsi', 'Nominal'];
        $rows = $data['transactions']->map(fn ($tx) => [
            $tx->transaction_number,
            $tx->transaction_date?->format('d/m/Y'),
            $tx->entry_type === 'income' ? 'Pendapatan (Kas Masuk)' : 'Pengeluaran (Kas Keluar)',
            strtoupper(str_replace('_', ' ', $tx->category)),
            $tx->department?->name ?? '-',
            $tx->payment_method_category,
            $tx->description,
            'Rp '.number_format((float) $tx->amount, 0, ',', '.'),
        ])->all();

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_keuangan_rs.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_keuangan_rs.pdf', 'Laporan Keuangan & Akuntansi Rumah Sakit', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('laporan_keuangan_rs.xls', 'Laporan Keuangan & Akuntansi Rumah Sakit', $headers, $rows);
    }
}
