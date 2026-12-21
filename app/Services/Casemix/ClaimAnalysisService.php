<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\CasemixClaimAnalysis;
use App\Models\CasemixImport;
use App\Models\CasemixImportRecord;
use Illuminate\Support\Carbon;

class ClaimAnalysisService
{
    public function __construct(
        private readonly ClaimFinancialService $financialService,
        private readonly PendingRiskService $pendingRiskService
    ) {
    }

    /**
     * Run AI Casemix Analyzer engines (Pending Risk, Revenue Analyzer, ICD Coding Validator,
     * INA-CBG Grouper Validation, and AI Recommendations) for a persisted CasemixClaim.
     * Never modifies diagnosis or grouping codes automatically.
     */
    public function analyzeAndPersist(CasemixClaim $claim, CasemixImportRecord $record, CasemixImport $import): CasemixClaimAnalysis
    {
        $claimData = [
            'nomor_sep' => $claim->nomor_sep,
            'nomor_kartu' => $claim->nomor_kartu,
            'nama_pasien' => $claim->nama_pasien,
            'jenis_pelayanan' => $claim->jenis_pelayanan,
            'diagnosis_utama' => $claim->diagnosis_utama,
            'diagnosis_sekunder' => $claim->diagnosis_sekunder ?? [],
            'kode_icd10' => $claim->kode_icd10 ?? [],
            'kode_icd9cm' => $claim->kode_icd9cm ?? [],
            'kode_inacbg' => $claim->kode_inacbg,
            'severity_level' => $claim->severity_level,
            'tarif_inacbg' => $claim->tarif_inacbg,
            'tarif_rs' => $claim->tarif_rs,
            'total_tarif' => $claim->total_tarif,
            'status_klaim' => $claim->status_klaim,
            'nilai_disetujui' => $claim->nilai_disetujui,
            'nilai_pending' => $claim->nilai_pending,
        ];

        $issues = is_array($record->validation_messages) ? $record->validation_messages : [];
        $extra = is_array($claim->extra_attributes) ? $claim->extra_attributes : [];

        // A. Revenue Analyzer
        $financial = $this->financialService->analyze($claimData, $extra);

        // B. Pending Risk Engine
        $pendingRisk = $this->pendingRiskService->evaluate($claimData, $issues, $financial);

        // C. ICD Coding Validator summary
        $icdValidation = $this->buildIcdValidationSummary($claimData, $issues);

        // D. INA-CBG Grouper Validation summary
        $grouperValidation = $this->buildGrouperValidationSummary($claimData, $issues, $extra);

        // E. AI Recommendations (advisory only — never mutates diagnosis/grouper!)
        $recommendations = $this->generateRecommendations(
            $claimData,
            $pendingRisk,
            $financial,
            $icdValidation,
            $grouperValidation,
            $record->row_number
        );

        $traceability = [
            'import_id' => $import->id,
            'import_code' => $import->import_code,
            'original_filename' => $import->original_filename,
            'record_id' => $record->id,
            'row_number' => $record->row_number,
            'present_fields' => $claim->present_fields ?? [],
        ];

        return CasemixClaimAnalysis::query()->updateOrCreate(
            ['casemix_claim_id' => $claim->id],
            [
                'casemix_import_id' => $import->id,
                'casemix_import_record_id' => $record->id,
                'nomor_sep' => $claim->nomor_sep,
                'pending_risk_score' => $pendingRisk['score'],
                'pending_risk_level' => $pendingRisk['level'],
                'pending_risk_factors' => $pendingRisk['factors'],
                'revenue_status' => $financial['revenue_status'],
                'selisih_tarif' => $financial['selisih_tarif'],
                'financial_summary' => $financial,
                'icd_validation' => $icdValidation,
                'grouper_validation' => $grouperValidation,
                'ai_recommendations' => $recommendations,
                'traceability' => $traceability,
                'analyzed_at' => Carbon::now(),
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $claimData
     * @param  array<int, array<string, mixed>>  $issues
     * @return array<string, mixed>
     */
    private function buildIcdValidationSummary(array $claimData, array $issues): array
    {
        $icdIssues = array_values(array_filter(
            $issues,
            fn (array $i): bool => in_array($i['error_code'] ?? '', [
                'PRIMARY_DIAGNOSIS_EMPTY',
                'ICD10_FORMAT_INVALID',
                'ICD10_NOT_IN_REFERENCE',
                'ICD9CM_FORMAT_INVALID',
                'ICD9CM_NOT_IN_REFERENCE',
            ], true)
        ));

        return [
            'diagnosis_utama' => $claimData['diagnosis_utama'],
            'diagnosis_sekunder_count' => count($claimData['diagnosis_sekunder'] ?? []),
            'icd10_count' => count($claimData['kode_icd10'] ?? []),
            'icd9cm_count' => count($claimData['kode_icd9cm'] ?? []),
            'has_errors' => count(array_filter($icdIssues, fn (array $i): bool => ($i['severity'] ?? '') === 'ERROR')) > 0,
            'issues' => $icdIssues,
        ];
    }

    /**
     * @param  array<string, mixed>  $claimData
     * @param  array<int, array<string, mixed>>  $issues
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function buildGrouperValidationSummary(array $claimData, array $issues, array $extra): array
    {
        $grouperIssues = array_values(array_filter(
            $issues,
            fn (array $i): bool => in_array($i['error_code'] ?? '', [
                'INACBG_EMPTY',
                'INACBG_UNKNOWN_FORMAT',
                'SEVERITY_INVALID',
                'SEVERITY_INACBG_MISMATCH',
                'SEVERITY_SERVICE_MISMATCH',
            ], true)
        ));

        $kode = (string) ($claimData['kode_inacbg'] ?? '');
        $caseType = null;
        if ($kode !== '' && preg_match('/^[A-Z]-(\d)-/', $kode, $m)) {
            $caseType = match ($m[1]) {
                '1' => 'Rawat Inap Prosedur/Bedah',
                '2' => 'Rawat Jalan Prosedur',
                '3' => 'Rawat Jalan Non-Prosedur / Penunjang',
                '4' => 'Rawat Inap Non-Bedah / Medis',
                '5' => 'Rawat Jalan Medis / Kronis',
                default => 'Grup ' . $m[1],
            };
        }

        return [
            'kode_inacbg' => $claimData['kode_inacbg'],
            'severity_level' => $claimData['severity_level'],
            'case_type' => $caseType,
            'versi_inacbg' => $extra['versi_inacbg'] ?? null,
            'versi_grouper' => $extra['versi_grouper'] ?? null,
            'idrg' => $extra['c2_parsed']['idrg'] ?? null,
            'is_consistent' => count($grouperIssues) === 0 && $kode !== '',
            'issues' => $grouperIssues,
        ];
    }

    /**
     * @param  array<string, mixed>  $claimData
     * @param  array<string, mixed>  $pendingRisk
     * @param  array<string, mixed>  $financial
     * @param  array<string, mixed>  $icdValidation
     * @param  array<string, mixed>  $grouperValidation
     * @return array<int, array{category: string, priority: string, title: string, action: string, source_row: int, source_fields: array<int, string>}>
     */
    private function generateRecommendations(
        array $claimData,
        array $pendingRisk,
        array $financial,
        array $icdValidation,
        array $grouperValidation,
        int $rowNumber
    ): array {
        $recs = [];

        if ($icdValidation['has_errors']) {
            $recs[] = [
                'category' => 'ICD Coding Validator',
                'priority' => 'high',
                'title' => 'Perlu Review Koding ICD oleh Koder & DPJP',
                'action' => 'Verifikasi ulang diagnosis utama/sekunder dan kode prosedur pada sumber TXT baris #' . $rowNumber . ' sebelum pengajuan final. Sistem tidak mengubah kode secara otomatis.',
                'source_row' => $rowNumber,
                'source_fields' => ['diagnosis_utama', 'kode_icd10', 'kode_icd9cm'],
            ];
        }

        if (!$grouperValidation['is_consistent']) {
            $recs[] = [
                'category' => 'INA-CBG Grouper Validation',
                'priority' => 'high',
                'title' => 'Ketidaksesuaian Struktur Grouper / Severity INA-CBG',
                'action' => 'Lakukan re-grouping manual di aplikasi E-Klaim untuk memastikan kode INA-CBG dan severity level sesuai jenis pelayanan.',
                'source_row' => $rowNumber,
                'source_fields' => ['kode_inacbg', 'severity_level', 'jenis_pelayanan'],
            ];
        }

        if (($financial['revenue_status'] ?? '') === 'deficit') {
            $recs[] = [
                'category' => 'Revenue Analyzer',
                'priority' => 'medium',
                'title' => 'Defisit Tarif RS terhadap Tarif INA-CBG',
                'action' => 'Evaluasi resume medis untuk memastikan seluruh komorbid/komplikasi (diagnosis sekunder) dan tindakan penunjang yang terdokumentasi di RME sudah terkode sesuai aturan BPJS.',
                'source_row' => $rowNumber,
                'source_fields' => ['tarif_rs', 'tarif_inacbg', 'diagnosis_sekunder'],
            ];
        }

        if (($pendingRisk['score'] ?? 0) >= 40) {
            $recs[] = [
                'category' => 'Pending Risk Engine',
                'priority' => 'critical',
                'title' => 'Risiko Tinggi Klaim Pending / Dispute (' . $pendingRisk['score'] . '/100)',
                'action' => 'Lengkapi dokumen pendukung (SEP, bukti penunjang, tanda tangan DPJP) dan perbaiki temuan validasi pada baris #' . $rowNumber . ' sebelum kirim klaim kolektif.',
                'source_row' => $rowNumber,
                'source_fields' => ['nomor_sep', 'nomor_kartu', 'status_klaim'],
            ];
        }

        if (count($recs) === 0) {
            $recs[] = [
                'category' => 'AI Casemix Summary',
                'priority' => 'info',
                'title' => 'Klaim Memenuhi Kriteria Dasar Siap Verifikasi',
                'action' => 'Struktur identitas, ICD, INA-CBG, dan tarif pada baris #' . $rowNumber . ' konsisten dan berisiko pending rendah.',
                'source_row' => $rowNumber,
                'source_fields' => ['nomor_sep', 'kode_inacbg', 'total_tarif'],
            ];
        }

        return $recs;
    }
}
