<?php

namespace App\Services\Management;

use App\Enums\AuditAction;
use App\Models\Medication;
use App\Models\MedicineBatch;
use App\Models\MedicineStock;
use App\Models\PharmacyDepot;
use App\Models\PharmacyTransaction;
use App\Models\PrescriptionDetail;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PharmacyAnalyticsService
{
    public function getPharmacyDashboardData(PeriodFilter $filter, ?int $depotId = null): array
    {
        $today = Carbon::today();
        $medications = Medication::query()->where('is_active', true)->orderBy('name')->get();
        $depots = PharmacyDepot::query()->where('is_active', true)->orderByDesc('is_main')->orderBy('name')->get();

        $totalTypes = $medications->count();
        $totalStockUnits = (int) $medications->sum('stock');
        $lowStockItems = $medications->filter(fn ($m) => $m->stock > 0 && $m->stock <= $m->min_stock)->values();
        $emptyStockItems = $medications->filter(fn ($m) => $m->stock <= 0)->values();
        $inventoryValue = (float) $medications->sum(fn ($m) => $m->stock * (float) $m->price);

        $batches = MedicineBatch::query()->with('medication:id,code,name,unit,price,is_formulary')
            ->where('is_active', true)
            ->orderBy('expired_date')
            ->get();

        $expiredBatches = $batches->filter(fn ($b) => $b->remaining_qty > 0 && $b->expired_date->lt($today))->values();
        $ed30Batches = $batches->filter(fn ($b) => $b->remaining_qty > 0 && $b->expired_date->between($today, $today->copy()->addDays(30)))->values();
        $ed60Batches = $batches->filter(fn ($b) => $b->remaining_qty > 0 && $b->expired_date->gt($today->copy()->addDays(30)) && $b->expired_date->lte($today->copy()->addDays(60)))->values();
        $ed90Batches = $batches->filter(fn ($b) => $b->remaining_qty > 0 && $b->expired_date->gt($today->copy()->addDays(60)) && $b->expired_date->lte($today->copy()->addDays(90)))->values();

        $txQuery = PharmacyTransaction::query()
            ->with(['medication:id,code,name,is_formulary', 'depot:id,name', 'destinationDepot:id,name', 'patient:id,medical_record_number,name'])
            ->whereBetween('transaction_date', [$filter->startDate, $filter->endDate])
            ->when($depotId, fn ($q) => $q->where('pharmacy_depot_id', $depotId));

        $totalPurchaseAmount = (float) (clone $txQuery)->where('transaction_type', 'pembelian')->sum('total_amount');
        $totalUsageQty = (int) (clone $txQuery)->where('transaction_type', 'pemakaian_pasien')->sum('quantity');
        $totalSalesAmount = (float) (clone $txQuery)->where('transaction_type', 'pemakaian_pasien')->sum('total_amount');

        $bpjsUsage = (clone $txQuery)->where('transaction_type', 'pemakaian_pasien')->where('payment_type', 'BPJS')->sum('total_amount');
        $formularyCount = $medications->where('is_formulary', true)->count();

        // Top used medications from transactions + prescription_details
        $topUsed = DB::table('pharmacy_transactions')
            ->join('medications', 'medications.id', '=', 'pharmacy_transactions.medication_id')
            ->where('pharmacy_transactions.transaction_type', 'pemakaian_pasien')
            ->whereBetween('pharmacy_transactions.transaction_date', [$filter->startDate, $filter->endDate])
            ->select('medications.code', 'medications.name', DB::raw('SUM(pharmacy_transactions.quantity) as total_qty'), DB::raw('SUM(pharmacy_transactions.total_amount) as total_sales'))
            ->groupBy('medications.id', 'medications.code', 'medications.name')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $topPrescribed = PrescriptionDetail::query()
            ->select('medication_name', DB::raw('COUNT(*) as rx_count'), DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('medication_name')
            ->orderByDesc('rx_count')
            ->limit(10)
            ->get();

        // Slow / Fast / Dead Moving Analysis
        $stocksByMed = MedicineStock::query()
            ->with(['depot:id,name', 'medication:id,code,name,stock,min_stock,price,is_formulary', 'batch:id,batch_number,expired_date'])
            ->when($depotId, fn ($q) => $q->where('pharmacy_depot_id', $depotId))
            ->get();

        $movementClassification = $medications->map(function ($med) use ($stocksByMed, $today) {
            $lastMove = $stocksByMed->where('medication_id', $med->id)->max('last_movement_at');
            $daysSinceMove = $lastMove ? (int) Carbon::parse($lastMove)->diffInDays($today) : 999;
            $usedLast30 = (int) PharmacyTransaction::query()
                ->where('medication_id', $med->id)
                ->where('transaction_type', 'pemakaian_pasien')
                ->where('transaction_date', '>=', $today->copy()->subDays(30))
                ->sum('quantity');

            $velocity = match (true) {
                $daysSinceMove > 60 && $usedLast30 === 0 => 'Tidak Bergerak',
                $usedLast30 >= 40 => 'Fast Moving',
                default => 'Slow Moving',
            };

            return [
                'id' => $med->id,
                'code' => $med->code,
                'name' => $med->name,
                'stock' => $med->stock,
                'min_stock' => $med->min_stock,
                'price' => (float) $med->price,
                'inventory_value' => $med->stock * (float) $med->price,
                'is_formulary' => $med->is_formulary,
                'used_30d' => $usedLast30,
                'days_since_move' => $daysSinceMove,
                'velocity' => $velocity,
            ];
        });

        $recentTransactions = (clone $txQuery)->latest('transaction_date')->limit(50)->get();

        return [
            'kpis' => [
                'total_types' => $totalTypes,
                'total_stock_units' => $totalStockUnits,
                'low_stock_count' => $lowStockItems->count(),
                'empty_stock_count' => $emptyStockItems->count(),
                'expiring_soon_count' => $ed30Batches->count() + $ed60Batches->count() + $ed90Batches->count(),
                'expired_count' => $expiredBatches->count(),
                'total_purchases' => $totalPurchaseAmount,
                'total_usage_qty' => $totalUsageQty,
                'total_sales' => $totalSalesAmount,
                'inventory_value' => $inventoryValue,
                'bpjs_usage_amount' => (float) $bpjsUsage,
                'formulary_pct' => $totalTypes > 0 ? round(($formularyCount / $totalTypes) * 100, 1) : 0.0,
                'top_used_name' => $topUsed->first()->name ?? '-',
                'top_prescribed_name' => $topPrescribed->first()->medication_name ?? '-',
            ],
            'depots' => $depots,
            'depotStocks' => $stocksByMed,
            'batches' => $batches,
            'expiredBatches' => $expiredBatches,
            'ed30Batches' => $ed30Batches,
            'ed60Batches' => $ed60Batches,
            'ed90Batches' => $ed90Batches,
            'lowStockItems' => $lowStockItems,
            'emptyStockItems' => $emptyStockItems,
            'topUsed' => $topUsed,
            'topPrescribed' => $topPrescribed,
            'movementClassification' => $movementClassification,
            'recentTransactions' => $recentTransactions,
            'medications' => $medications,
        ];
    }

    public function recordStockTransaction(array $data, User $actor): PharmacyTransaction
    {
        return DB::transaction(function () use ($data, $actor) {
            $med = Medication::query()->findOrFail($data['medication_id']);
            $qty = (int) $data['quantity'];
            $unitPrice = (float) ($data['unit_price'] ?? $med->price);
            $type = $data['transaction_type'];

            $batch = null;
            if (! empty($data['batch_number'])) {
                $batch = MedicineBatch::query()->firstOrNew([
                    'medication_id' => $med->id,
                    'batch_number' => $data['batch_number'],
                ]);
                $batch->supplier_name = $batch->supplier_name ?? ($data['supplier_name'] ?? 'Supplier Farmasi');
                $batch->expired_date = $batch->expired_date ?? ($data['expired_date'] ?? now()->addYear()->toDateString());
                $batch->purchase_price = $unitPrice;
                if ($type === 'pembelian' || $type === 'mutasi_masuk') {
                    $batch->initial_qty = (int) ($batch->initial_qty ?? 0) + $qty;
                    $batch->remaining_qty = (int) ($batch->remaining_qty ?? 0) + $qty;
                } else {
                    $batch->remaining_qty = max(0, (int) ($batch->remaining_qty ?? 0) - $qty);
                }
                $batch->received_at = $batch->received_at ?? now();
                $batch->is_active = true;
                $batch->save();
            }

            if ($type === 'pembelian' || $type === 'mutasi_masuk') {
                $med->increment('stock', $qty);
            } elseif (in_array($type, ['pemakaian_pasien', 'mutasi_keluar', 'kadaluarsa'], true)) {
                $med->decrement('stock', min($med->stock, $qty));
            }

            $stock = MedicineStock::query()->firstOrNew([
                'pharmacy_depot_id' => $data['pharmacy_depot_id'],
                'medication_id' => $med->id,
                'medicine_batch_id' => $batch?->id,
            ]);
            $delta = in_array($type, ['pembelian', 'mutasi_masuk'], true) ? $qty : -$qty;
            $stock->quantity = max(0, (int) ($stock->quantity ?? 0) + $delta);
            $stock->min_stock = $med->min_stock;
            $stock->last_movement_at = now();
            $stock->save();

            $tx = PharmacyTransaction::query()->create([
                'transaction_number' => 'PHM-'.now()->format('YmdHis').'-'.random_int(10, 99),
                'transaction_type' => $type,
                'pharmacy_depot_id' => $data['pharmacy_depot_id'],
                'destination_depot_id' => $data['destination_depot_id'] ?? null,
                'medication_id' => $med->id,
                'medicine_batch_id' => $batch?->id,
                'payment_type' => $data['payment_type'] ?? 'Internal',
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'total_amount' => $qty * $unitPrice,
                'transaction_date' => now(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            AuditService::log(AuditAction::CREATE, 'PharmacyTransaction', "Transaksi farmasi {$tx->transaction_number} ({$type}) {$med->name} qty {$qty}", $tx);

            return $tx;
        });
    }
}
