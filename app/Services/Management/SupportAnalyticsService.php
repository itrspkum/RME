<?php

namespace App\Services\Management;

use App\Enums\AuditAction;
use App\Models\LaboratoryOrder;
use App\Models\LaboratoryResult;
use App\Models\RadiologyOrder;
use App\Models\RadiologyResult;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class SupportAnalyticsService
{
    public function getLabRadiologyData(PeriodFilter $filter): array
    {
        $labOrders = LaboratoryOrder::query()
            ->with(['patient:id,medical_record_number,name', 'doctor:id,name', 'results'])
            ->whereBetween('ordered_at', [$filter->startDate, $filter->endDate])
            ->latest('ordered_at')
            ->get();

        $labResults = LaboratoryResult::query()
            ->with(['order.patient:id,medical_record_number,name', 'order.doctor:id,name'])
            ->whereHas('order', fn ($q) => $q->whereBetween('ordered_at', [$filter->startDate, $filter->endDate]))
            ->get();

        $labIncome = (float) DB::table('finance_transactions')
            ->where('status', 'posted')->where('entry_type', 'income')->where('category', 'laboratorium')
            ->whereBetween('transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
            ->sum('amount');
        if ($labIncome === 0.0) {
            $labIncome = (float) $labOrders->sum('total_tariff');
        }

        $labByType = $labResults->groupBy('test_name')->map->count()->sortDesc();
        $labByDoctor = $labOrders->groupBy(fn ($o) => $o->doctor?->name ?? 'Tanpa Dokter')->map->count()->sortDesc();

        $radOrders = RadiologyOrder::query()
            ->with(['patient:id,medical_record_number,name', 'doctor:id,name', 'results'])
            ->whereBetween('ordered_at', [$filter->startDate, $filter->endDate])
            ->latest('ordered_at')
            ->get();

        $radResults = RadiologyResult::query()
            ->with(['order.patient:id,medical_record_number,name', 'order.doctor:id,name'])
            ->whereHas('order', fn ($q) => $q->whereBetween('ordered_at', [$filter->startDate, $filter->endDate]))
            ->get();

        $radIncome = (float) DB::table('finance_transactions')
            ->where('status', 'posted')->where('entry_type', 'income')->where('category', 'radiologi')
            ->whereBetween('transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
            ->sum('amount');
        if ($radIncome === 0.0) {
            $radIncome = (float) $radOrders->sum('total_tariff');
        }

        $radByType = $radResults->groupBy(fn ($r) => $r->modality.' - '.$r->test_name)->map->count()->sortDesc();

        return [
            'labKpis' => [
                'total_orders' => $labOrders->count(),
                'total_tests' => $labResults->count(),
                'income' => $labIncome,
                'unfinished_count' => $labOrders->whereIn('status', ['ordered', 'sample_taken'])->count(),
                'unvalidated_count' => $labResults->whereNull('validated_at')->count(),
                'critical_count' => $labResults->where('is_critical', true)->count(),
            ],
            'radKpis' => [
                'total_orders' => $radOrders->count(),
                'total_exams' => $radResults->count(),
                'income' => $radIncome,
                'unfinished_count' => $radOrders->whereIn('status', ['ordered', 'in_progress'])->count(),
                'unread_count' => $radResults->where('is_read', false)->count(),
                'ris_synced_count' => $radOrders->where('ris_pacs_status', 'synced')->count(),
                'ris_pending_count' => $radOrders->where('ris_pacs_status', '!=', 'synced')->count(),
                'sent_count' => $radOrders->where('delivery_status', '!=', 'pending')->count(),
            ],
            'labOrders' => $labOrders,
            'labResults' => $labResults,
            'labCriticalResults' => $labResults->where('is_critical', true)->values(),
            'labByType' => $labByType,
            'labByDoctor' => $labByDoctor,
            'radOrders' => $radOrders,
            'radResults' => $radResults,
            'radByType' => $radByType,
        ];
    }

    public function validateLabResult(LaboratoryResult $result, User $actor): LaboratoryResult
    {
        $result->update([
            'validated_by' => $actor->id,
            'validated_at' => now(),
        ]);
        $result->order?->update(['result_delivery_status' => 'validated']);

        AuditService::log(AuditAction::UPDATE, 'LaboratoryResult', "Validasi hasil lab {$result->test_name} (#{$result->id})", $result);

        return $result;
    }

    public function markRadiologyRead(RadiologyResult $result, User $actor): RadiologyResult
    {
        $result->update([
            'is_read' => true,
            'read_at' => now(),
            'reported_by' => $result->reported_by ?? $actor->id,
            'reported_at' => $result->reported_at ?? now(),
        ]);
        $result->order?->update([
            'delivery_status' => 'read',
            'ris_pacs_status' => 'synced',
        ]);

        AuditService::log(AuditAction::UPDATE, 'RadiologyResult', "Expertise radiologi dibaca untuk {$result->test_name} (#{$result->id})", $result);

        return $result;
    }
}
