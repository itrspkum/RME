<?php

namespace App\Services\Management;

use App\Enums\AuditAction;
use App\Models\FinanceTransaction;
use App\Models\HospitalBudget;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinanceAnalyticsService
{
    public function getFinanceDashboardData(PeriodFilter $filter): array
    {
        $today = Carbon::today();
        $base = FinanceTransaction::query()
            ->where('status', 'posted')
            ->when($filter->departmentId, fn ($q) => $q->where('department_id', $filter->departmentId));

        $dailyIncome = (float) (clone $base)->where('entry_type', 'income')->whereDate('transaction_date', $today)->sum('amount');
        $monthlyIncome = (float) (clone $base)->where('entry_type', 'income')->whereYear('transaction_date', $filter->startDate->year)->whereMonth('transaction_date', $filter->startDate->month)->sum('amount');
        $yearlyIncome = (float) (clone $base)->where('entry_type', 'income')->whereYear('transaction_date', $filter->startDate->year)->sum('amount');

        $periodIncomeQuery = (clone $base)->where('entry_type', 'income')->whereBetween('transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()]);
        $periodExpenseQuery = (clone $base)->where('entry_type', 'expense')->whereBetween('transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()]);

        $periodIncome = (float) (clone $periodIncomeQuery)->sum('amount');
        $periodExpense = (float) (clone $periodExpenseQuery)->sum('amount');

        $incomeByCategory = (clone $periodIncomeQuery)
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->pluck('total', 'category');

        $incomeByPayer = (clone $periodIncomeQuery)
            ->select('payment_method_category', DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method_category')
            ->pluck('total', 'payment_method_category');

        $expenseByCategory = (clone $periodExpenseQuery)
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->pluck('total', 'category');

        $medPurchaseCost = (float) ($expenseByCategory['pembelian_obat'] ?? 0);
        $hrCost = (float) ($expenseByCategory['biaya_sdm'] ?? 0);
        $operationalCost = (float) ($expenseByCategory['operasional'] ?? 0);
        $grossProfit = $periodIncome - $medPurchaseCost;
        $operatingSurplus = $periodIncome - $periodExpense;

        $receivables = Receivable::query()->with(['patient:id,medical_record_number,name', 'bpjsClaim:id,sep_number,status'])->orderByDesc('invoice_date')->get();
        $totalReceivable = (float) $receivables->whereIn('status', ['unpaid', 'partial', 'dispute', 'overdue'])->sum('remaining_amount');
        $bpjsReceivable = (float) $receivables->where('receivable_type', 'BPJS')->whereIn('status', ['unpaid', 'partial', 'dispute', 'overdue'])->sum('remaining_amount');
        $umumReceivable = (float) $receivables->where('receivable_type', 'Umum')->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('remaining_amount');

        $incomeByUnit = DB::table('finance_transactions')
            ->leftJoin('departments', 'departments.id', '=', 'finance_transactions.department_id')
            ->where('finance_transactions.status', 'posted')
            ->where('finance_transactions.entry_type', 'income')
            ->whereBetween('finance_transactions.transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
            ->selectRaw("COALESCE(departments.name, finance_transactions.category) as unit_name, SUM(finance_transactions.amount) as total")
            ->groupBy('unit_name')
            ->orderByDesc('total')
            ->get();

        $incomeByDoctor = DB::table('finance_transactions')
            ->join('doctors', 'doctors.id', '=', 'finance_transactions.doctor_id')
            ->where('finance_transactions.status', 'posted')
            ->where('finance_transactions.entry_type', 'income')
            ->whereBetween('finance_transactions.transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
            ->select('doctors.name', 'doctors.specialization', DB::raw('SUM(finance_transactions.amount) as total'), DB::raw('COUNT(*) as tx_count'))
            ->groupBy('doctors.id', 'doctors.name', 'doctors.specialization')
            ->orderByDesc('total')
            ->get();

        $budgets = HospitalBudget::query()
            ->with('department:id,name')
            ->where('fiscal_year', (int) $filter->startDate->format('Y'))
            ->where('fiscal_month', (int) $filter->startDate->format('m'))
            ->get()
            ->map(function ($b) use ($filter) {
                $actual = (float) FinanceTransaction::query()
                    ->where('status', 'posted')
                    ->where('entry_type', $b->budget_type === 'revenue_target' ? 'income' : 'expense')
                    ->where('category', $b->category)
                    ->whereYear('transaction_date', $filter->startDate->year)
                    ->whereMonth('transaction_date', $filter->startDate->month)
                    ->sum('amount');

                return [
                    'id' => $b->id,
                    'department' => $b->department?->name ?? ucfirst($b->category),
                    'category' => $b->category,
                    'budget_type' => $b->budget_type,
                    'target' => (float) $b->target_amount,
                    'actual' => $actual,
                    'realization_pct' => (float) $b->target_amount > 0 ? round(($actual / (float) $b->target_amount) * 100, 1) : 0.0,
                ];
            });

        $trendLabels = [];
        $trendIncome = [];
        $trendExpense = [];
        for ($m = 5; $m >= 0; $m--) {
            $dt = Carbon::today()->subMonths($m);
            $trendLabels[] = $dt->translatedFormat('M Y');
            $trendIncome[] = (float) FinanceTransaction::query()->where('status', 'posted')->where('entry_type', 'income')
                ->whereYear('transaction_date', $dt->year)->whereMonth('transaction_date', $dt->month)->sum('amount');
            $trendExpense[] = (float) FinanceTransaction::query()->where('status', 'posted')->where('entry_type', 'expense')
                ->whereYear('transaction_date', $dt->year)->whereMonth('transaction_date', $dt->month)->sum('amount');
        }

        return [
            'kpis' => [
                'daily_income' => $dailyIncome,
                'monthly_income' => $monthlyIncome,
                'yearly_income' => $yearlyIncome,
                'period_income' => $periodIncome,
                'rawat_jalan_income' => (float) ($incomeByCategory['rawat_jalan'] ?? 0),
                'rawat_inap_income' => (float) ($incomeByCategory['rawat_inap'] ?? 0),
                'igd_income' => (float) ($incomeByCategory['igd'] ?? 0),
                'farmasi_income' => (float) ($incomeByCategory['farmasi'] ?? 0),
                'laboratorium_income' => (float) ($incomeByCategory['laboratorium'] ?? 0),
                'radiologi_income' => (float) ($incomeByCategory['radiologi'] ?? 0),
                'operasi_income' => (float) ($incomeByCategory['operasi'] ?? 0),
                'bpjs_income' => (float) ($incomeByPayer['BPJS'] ?? 0),
                'umum_income' => (float) ($incomeByPayer['Umum'] ?? 0),
                'asuransi_income' => (float) ($incomeByPayer['Asuransi Lain'] ?? 0),
                'total_receivable' => $totalReceivable,
                'bpjs_receivable' => $bpjsReceivable,
                'umum_receivable' => $umumReceivable,
                'total_expense' => $periodExpense,
                'operational_cost' => $operationalCost,
                'medication_purchase_cost' => $medPurchaseCost,
                'hr_cost' => $hrCost,
                'gross_profit' => $grossProfit,
                'operating_surplus' => $operatingSurplus,
            ],
            'transactions' => FinanceTransaction::query()->with(['department:id,name', 'patient:id,medical_record_number,name', 'doctor:id,name'])
                ->whereBetween('transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
                ->latest('transaction_date')
                ->latest('id')
                ->get(),
            'payments' => Payment::query()->with(['patient:id,medical_record_number,name'])->latest('payment_date')->limit(30)->get(),
            'receivables' => $receivables,
            'incomeByUnit' => $incomeByUnit,
            'incomeByDoctor' => $incomeByDoctor,
            'budgets' => $budgets,
            'trendChart' => ['labels' => $trendLabels, 'income' => $trendIncome, 'expense' => $trendExpense],
        ];
    }

    public function createTransaction(array $data, User $actor): FinanceTransaction
    {
        $tx = FinanceTransaction::query()->create([
            'transaction_number' => 'FIN-'.now()->format('YmdHis').'-'.random_int(10, 99),
            'transaction_date' => $data['transaction_date'],
            'entry_type' => $data['entry_type'],
            'category' => $data['category'],
            'department_id' => $data['department_id'] ?? null,
            'payment_method_category' => $data['payment_method_category'] ?? 'Umum',
            'amount' => $data['amount'],
            'description' => $data['description'],
            'status' => 'posted',
            'created_by' => $actor->id,
        ]);

        AuditService::log(AuditAction::CREATE, 'FinanceTransaction', "Mencatat transaksi keuangan {$tx->transaction_number} ({$tx->entry_type}) Rp ".number_format((float) $tx->amount, 0, ',', '.'), $tx);

        return $tx;
    }

    public function settleReceivable(Receivable $receivable, float $paidAmount, string $paymentMethod, User $actor): Receivable
    {
        return DB::transaction(function () use ($receivable, $paidAmount, $paymentMethod, $actor) {
            $apply = min((float) $receivable->remaining_amount, max(0, $paidAmount));
            $newPaid = (float) $receivable->paid_amount + $apply;
            $newRemaining = max(0, (float) $receivable->total_amount - $newPaid);

            $receivable->update([
                'paid_amount' => $newPaid,
                'remaining_amount' => $newRemaining,
                'status' => $newRemaining <= 0 ? 'paid' : 'partial',
            ]);

            Payment::query()->create([
                'payment_number' => 'PAY-'.now()->format('YmdHis').'-'.random_int(10, 99),
                'payment_date' => now(),
                'encounter_id' => $receivable->encounter_id,
                'patient_id' => $receivable->patient_id,
                'payer_type' => $receivable->receivable_type,
                'payment_method' => $paymentMethod,
                'amount' => $apply,
                'reference_number' => $receivable->receivable_number,
                'status' => 'paid',
                'received_by' => $actor->id,
                'notes' => 'Pelunasan piutang '.$receivable->receivable_number,
            ]);

            AuditService::log(AuditAction::UPDATE, 'Receivable', "Pelunasan piutang {$receivable->receivable_number} sebesar Rp ".number_format($apply, 0, ',', '.'), $receivable);

            return $receivable;
        });
    }
}
