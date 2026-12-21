<?php

namespace App\Services\Management;

use App\Enums\AuditAction;
use App\Models\BpjsClaim;
use App\Models\CasemixClaim;
use App\Models\CasemixImport;
use App\Models\Receivable;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class CasemixManagementService
{
    public function getCasemixDashboardData(PeriodFilter $filter, ?string $statusFilter = null): array
    {
        $base = BpjsClaim::query()
            ->with(['patient:id,medical_record_number,name', 'doctor:id,name,specialization', 'polyclinic:id,name', 'details'])
            ->whereBetween('claim_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()]);

        $allPeriodClaims = (clone $base)->orderByDesc('claim_date')->get();
        $filteredClaims = $statusFilter ? $allPeriodClaims->where('status', $statusFilter)->values() : $allPeriodClaims;

        $totalSep = $allPeriodClaims->count();
        $avgPerPatient = $totalSep > 0 ? round((float) $allPeriodClaims->avg('submitted_amount'), 0) : 0;
        $totalArBpjs = (float) Receivable::query()->where('receivable_type', 'BPJS')->whereIn('status', ['unpaid', 'partial', 'dispute', 'overdue'])->sum('remaining_amount');

        $byDoctor = $allPeriodClaims->groupBy(fn ($c) => $c->doctor?->name ?? 'Belum Ditentukan')
            ->map(fn ($grp, $name) => [
                'name' => $name,
                'count' => $grp->count(),
                'submitted' => (float) $grp->sum('submitted_amount'),
                'approved' => (float) $grp->sum('approved_amount'),
                'pending' => (float) $grp->sum('pending_amount'),
            ])->values();

        $byDiagnosis = $allPeriodClaims->groupBy(fn ($c) => $c->primary_icd10_code ?: 'N/A')
            ->map(fn ($grp, $code) => [
                'code' => $code,
                'count' => $grp->count(),
                'submitted' => (float) $grp->sum('submitted_amount'),
                'pending_count' => $grp->whereIn('status', ['pending', 'dispute', 'tidak_layak'])->count(),
            ])->sortByDesc('submitted')->values();

        $byInacbg = $allPeriodClaims->groupBy(fn ($c) => ($c->inacbg_code ?: 'N/A').' — '.($c->inacbg_description ?: ''))
            ->map(fn ($grp, $label) => [
                'label' => $label,
                'count' => $grp->count(),
                'submitted' => (float) $grp->sum('submitted_amount'),
                'approved' => (float) $grp->sum('approved_amount'),
            ])->sortByDesc('count')->values();

        $pendingReasons = $allPeriodClaims->whereIn('status', ['pending', 'dispute', 'tidak_layak'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'sep_number' => $c->sep_number,
                'patient' => $c->patient?->name ?? '-',
                'doctor' => $c->doctor?->name ?? '-',
                'status' => $c->status,
                'amount' => (float) $c->submitted_amount,
                'reason' => $c->pending_reason ?: 'Perlu verifikasi kelengkapan berkas klinis & koding ICD',
                'completeness_score' => $c->document_completeness_score,
                'missing_documents' => $c->missing_documents ?? [],
            ])->values();

        $monthlySummary = DB::table('bpjs_claims')
            ->whereNull('deleted_at')
            ->selectRaw("DATE_FORMAT(claim_date, '%Y-%m') as ym, COUNT(*) as total, SUM(submitted_amount) as submitted, SUM(approved_amount) as approved, SUM(pending_amount) as pending")
            ->groupBy('ym')
            ->orderBy('ym')
            ->limit(12)
            ->get();

        // Integrasikan ringkasan TXT Analyzer existing
        $txtStats = [
            'imports_count' => CasemixImport::query()->count(),
            'claims_count' => CasemixClaim::query()->count(),
            'high_risk_count' => DB::table('casemix_claim_analyses')->where('pending_risk_level', 'high')->count(),
            'recent_imports' => CasemixImport::query()->latest()->limit(5)->get(),
        ];

        return [
            'kpis' => [
                'total_sep' => $totalSep,
                'diajukan_count' => $allPeriodClaims->where('status', 'diajukan')->count(),
                'terkirim_count' => $allPeriodClaims->where('status', 'terkirim')->count(),
                'pending_count' => $allPeriodClaims->where('status', 'pending')->count(),
                'dispute_count' => $allPeriodClaims->where('status', 'dispute')->count(),
                'tidak_layak_count' => $allPeriodClaims->where('status', 'tidak_layak')->count(),
                'dibayar_count' => $allPeriodClaims->where('status', 'dibayar')->count(),
                'submitted_value' => (float) $allPeriodClaims->sum('submitted_amount'),
                'approved_value' => (float) $allPeriodClaims->sum('approved_amount'),
                'pending_value' => (float) $allPeriodClaims->sum('pending_amount'),
                'bpjs_receivable_value' => $totalArBpjs,
                'avg_claim_value' => $avgPerPatient,
            ],
            'claims' => $filteredClaims,
            'byDoctor' => $byDoctor,
            'byDiagnosis' => $byDiagnosis,
            'byInacbg' => $byInacbg,
            'byServiceType' => $allPeriodClaims->groupBy('service_type')->map->count(),
            'pendingReasons' => $pendingReasons,
            'monthlySummary' => $monthlySummary,
            'txtStats' => $txtStats,
        ];
    }

    public function updateClaimStatus(BpjsClaim $claim, array $data, User $actor): BpjsClaim
    {
        $claim->update([
            'status' => $data['status'],
            'approved_amount' => $data['approved_amount'] ?? $claim->approved_amount,
            'pending_amount' => $data['pending_amount'] ?? $claim->pending_amount,
            'paid_amount' => $data['paid_amount'] ?? $claim->paid_amount,
            'pending_reason' => $data['pending_reason'] ?? $claim->pending_reason,
            'document_completeness_score' => $data['document_completeness_score'] ?? $claim->document_completeness_score,
            'verified_by' => $actor->id,
        ]);

        AuditService::log(AuditAction::UPDATE, 'BpjsClaim', "Status klaim SEP {$claim->sep_number} diperbarui menjadi {$claim->status}", $claim);

        return $claim;
    }
}
