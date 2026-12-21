<?php

namespace App\Http\Controllers\Casemix;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\CasemixClaim;
use App\Models\CasemixClaimAnalysis;
use App\Models\CasemixImport;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CasemixAnalyzerController extends Controller
{
    public function index(Request $request): View
    {
        $importId = $request->input('import_id');
        $riskLevel = strtolower((string) $request->input('risk_level', 'all'));
        $revenueStatus = strtolower((string) $request->input('revenue_status', 'all'));
        $search = trim((string) $request->input('search', ''));

        $analysesQuery = CasemixClaimAnalysis::query()
            ->with(['claim', 'import:id,import_code,original_filename', 'record:id,row_number,validation_status'])
            ->when($importId, fn ($q) => $q->where('casemix_import_id', $importId))
            ->when(in_array($riskLevel, ['critical', 'high', 'medium', 'low'], true), fn ($q) => $q->where('pending_risk_level', $riskLevel))
            ->when(in_array($revenueStatus, ['surplus', 'deficit', 'balanced', 'uncalculated'], true), fn ($q) => $q->where('revenue_status', $revenueStatus))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nomor_sep', 'like', "%{$search}%")
                        ->orWhereHas('claim', fn ($c) => $c->where('nama_pasien', 'like', "%{$search}%")
                            ->orWhere('kode_inacbg', 'like', "%{$search}%")
                            ->orWhere('diagnosis_utama', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('pending_risk_score')
            ->orderByDesc('id');

        $analyses = $analysesQuery->paginate(20)->withQueryString();

        $baseStatsQuery = CasemixClaimAnalysis::query()
            ->when($importId, fn ($q) => $q->where('casemix_import_id', $importId));

        $claimsStatsQuery = CasemixClaim::query()
            ->when($importId, fn ($q) => $q->where('casemix_import_id', $importId));

        $stats = [
            'total_analyzed' => (clone $baseStatsQuery)->count(),
            'high_critical_risk' => (clone $baseStatsQuery)->whereIn('pending_risk_level', ['high', 'critical'])->count(),
            'deficit_claims' => (clone $baseStatsQuery)->where('revenue_status', 'deficit')->count(),
            'total_tarif_inacbg' => (float) (clone $claimsStatsQuery)->sum('tarif_inacbg'),
            'total_tarif_rs' => (float) (clone $claimsStatsQuery)->sum('tarif_rs'),
            'net_variance' => (float) (clone $baseStatsQuery)->sum('selisih_tarif'),
        ];

        $imports = CasemixImport::query()
            ->whereIn('status', ['completed', 'completed_with_errors'])
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'import_code', 'original_filename']);

        return view('casemix.analysis.index', compact(
            'analyses',
            'stats',
            'imports',
            'importId',
            'riskLevel',
            'revenueStatus',
            'search'
        ));
    }

    public function show(CasemixClaim $claim): View
    {
        $claim->load(['import', 'record.rawData', 'record.parsingErrors', 'analysis']);

        AuditService::log(
            AuditAction::VIEW,
            'casemix_analyzer',
            "Melihat hasil analisis AI Casemix untuk SEP {$claim->nomor_sep}",
            $claim
        );

        return view('casemix.analysis.show', compact('claim'));
    }
}
