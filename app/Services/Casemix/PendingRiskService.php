<?php

namespace App\Services\Casemix;

class PendingRiskService
{
    /**
     * Evaluate pending/dispute risk for a parsed claim based on validation issues,
     * clinical coding completeness, INA-CBG grouper consistency, and tariff anomalies.
     *
     * @param  array<string, mixed>  $claimData
     * @param  array<int, array<string, mixed>>  $validationIssues
     * @param  array<string, mixed>  $financialSummary
     * @return array{score: int, level: string, factors: array<int, array{code: string, weight: int, description: string, source_field: ?string}>}
     */
    public function evaluate(array $claimData, array $validationIssues, array $financialSummary): array
    {
        $score = 0;
        $factors = [];

        $addFactor = function (string $code, int $weight, string $description, ?string $sourceField = null) use (&$score, &$factors): void {
            $score += $weight;
            $factors[] = [
                'code' => $code,
                'weight' => $weight,
                'description' => $description,
                'source_field' => $sourceField,
            ];
        };

        $issueWeights = [
            'SEP_EMPTY' => 35,
            'SEP_DUPLICATE_IN_FILE' => 30,
            'CARD_NUMBER_EMPTY' => 25,
            'PRIMARY_DIAGNOSIS_EMPTY' => 35,
            'ICD10_FORMAT_INVALID' => 25,
            'ICD9CM_FORMAT_INVALID' => 20,
            'INACBG_EMPTY' => 25,
            'INACBG_UNKNOWN_FORMAT' => 20,
            'SEVERITY_INVALID' => 20,
            'SEVERITY_INACBG_MISMATCH' => 20,
            'DATE_FORMAT_INVALID' => 20,
            'DATE_RANGE_INVALID' => 25,
            'CROSS_RECORD_MISMATCH' => 25,
            'SEP_DUPLICATE_IN_DB' => 15,
            'SEVERITY_SERVICE_MISMATCH' => 15,
            'ICD10_NOT_IN_REFERENCE' => 8,
            'ICD9CM_NOT_IN_REFERENCE' => 8,
            'CLAIM_INCOMPLETE' => 10,
            'TARIF_INACBG_EMPTY' => 12,
        ];

        $countedCodes = [];
        foreach ($validationIssues as $issue) {
            $code = (string) ($issue['error_code'] ?? '');
            if ($code === '' || isset($countedCodes[$code])) {
                continue;
            }
            $countedCodes[$code] = true;

            $weight = $issueWeights[$code] ?? (($issue['severity'] ?? '') === 'ERROR' ? 15 : 5);
            $addFactor($code, $weight, (string) ($issue['message'] ?? $code), $issue['field_name'] ?? null);
        }

        // Grouper surgical procedure check: INA-CBG group "-1-" (surgical) without ICD-9-CM procedure
        $kodeInacbg = (string) ($claimData['kode_inacbg'] ?? '');
        $procedures = is_array($claimData['kode_icd9cm'] ?? null) ? $claimData['kode_icd9cm'] : [];
        if ($kodeInacbg !== '' && preg_match('/^[A-Z]-1-\d{2}-/', $kodeInacbg) && count($procedures) === 0) {
            $addFactor(
                'SURGICAL_CBG_NO_PROCEDURE',
                20,
                "Kode INA-CBG {$kodeInacbg} termasuk grup bedah/prosedur (-1-), tetapi daftar prosedur ICD-9-CM kosong.",
                'kode_icd9cm'
            );
        }

        // Large negative variance (RS tariff > 1.5x INA-CBG tariff)
        $tarifInacbg = $financialSummary['tarif_inacbg'] ?? null;
        $tarifRs = $financialSummary['tarif_rs'] ?? null;
        if ($tarifInacbg !== null && $tarifRs !== null && $tarifInacbg > 0 && $tarifRs > ($tarifInacbg * 1.5)) {
            $addFactor(
                'HIGH_TARIFF_VARIANCE',
                15,
                'Tarif RS melebihi 150% tarif INA-CBG; berisiko dispute/audit atau kurangnya koding komorbid/prosedur.',
                'tarif_rs'
            );
        }

        // Explicit pending status or pending amount in source file
        $statusKlaim = strtoupper((string) ($claimData['status_klaim'] ?? ''));
        if (str_contains($statusKlaim, 'PENDING') || str_contains($statusKlaim, 'DISPUTE')) {
            $addFactor(
                'SOURCE_STATUS_PENDING',
                20,
                "Status klaim pada sumber TXT tercatat '{$claimData['status_klaim']}'.",
                'status_klaim'
            );
        }

        $score = min(100, $score);
        $level = match (true) {
            $score >= 70 => 'critical',
            $score >= 40 => 'high',
            $score >= 15 => 'medium',
            default => 'low',
        };

        return [
            'score' => $score,
            'level' => $level,
            'factors' => $factors,
        ];
    }
}
