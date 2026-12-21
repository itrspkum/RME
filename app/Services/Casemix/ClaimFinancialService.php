<?php

namespace App\Services\Casemix;

class ClaimFinancialService
{
    /**
     * Analyze claim tariffs, variance (INA-CBG vs RS), billing breakdown (if C2 exists), and approval gap.
     *
     * @param  array<string, mixed>  $claimData
     * @param  array<string, mixed>  $extraAttributes
     * @return array{
     *   revenue_status: string,
     *   selisih_tarif: ?float,
     *   variance_percent: ?float,
     *   tarif_inacbg: ?float,
     *   tarif_rs: ?float,
     *   total_tarif: ?float,
     *   nilai_disetujui: ?float,
     *   nilai_pending: ?float,
     *   idrg_total_tarif: ?float,
     *   billing_breakdown: array<string, float>,
     *   notes: array<int, string>
     * }
     */
    public function analyze(array $claimData, array $extraAttributes = []): array
    {
        $tarifInacbg = isset($claimData['tarif_inacbg']) ? (float) $claimData['tarif_inacbg'] : null;
        $tarifRs = isset($claimData['tarif_rs']) ? (float) $claimData['tarif_rs'] : null;
        $totalTarif = isset($claimData['total_tarif']) ? (float) $claimData['total_tarif'] : $tarifInacbg;
        $nilaiDisetujui = isset($claimData['nilai_disetujui']) ? (float) $claimData['nilai_disetujui'] : null;
        $nilaiPending = isset($claimData['nilai_pending']) ? (float) $claimData['nilai_pending'] : null;

        $selisih = null;
        $variancePercent = null;
        $status = 'uncalculated';
        $notes = [];

        $effectiveInacbg = $totalTarif ?? $tarifInacbg;

        if ($effectiveInacbg !== null && $tarifRs !== null) {
            $selisih = round($effectiveInacbg - $tarifRs, 2);
            if ($tarifRs > 0) {
                $variancePercent = round(($selisih / $tarifRs) * 100, 2);
            }

            if ($selisih > 0) {
                $status = 'surplus';
                $notes[] = 'Tarif INA-CBG lebih tinggi Rp ' . number_format($selisih, 0, ',', '.') . ' dibanding tarif RS.';
            } elseif ($selisih < 0) {
                $status = 'deficit';
                $notes[] = 'Tarif RS melampaui tarif INA-CBG sebesar Rp ' . number_format(abs($selisih), 0, ',', '.') . ' (potensi cost overrun / review kelengkapan komorbid & prosedur).';
            } else {
                $status = 'balanced';
                $notes[] = 'Tarif INA-CBG dan tarif RS seimbang.';
            }
        } else {
            $notes[] = 'Komponen tarif INA-CBG atau tarif RS tidak lengkap pada sumber TXT.';
        }

        if ($nilaiPending !== null && $nilaiPending > 0) {
            $notes[] = 'Terdapat nilai klaim pending sebesar Rp ' . number_format($nilaiPending, 0, ',', '.') . '.';
        }

        $billingBreakdown = [];
        $idrgTotalTarif = null;
        if (isset($extraAttributes['c2_parsed']) && is_array($extraAttributes['c2_parsed'])) {
            $c2 = $extraAttributes['c2_parsed'];
            if (isset($c2['billing_group']) && is_array($c2['billing_group'])) {
                foreach ($c2['billing_group'] as $k => $v) {
                    $num = (float) $v;
                    if ($num > 0) {
                        $billingBreakdown[(string) $k] = $num;
                    }
                }
            }
            if (isset($c2['idrg']['total_tarif']) && is_numeric($c2['idrg']['total_tarif'])) {
                $idrgTotalTarif = (float) $c2['idrg']['total_tarif'];
                if ($effectiveInacbg !== null && $idrgTotalTarif > $effectiveInacbg * 1.15) {
                    $notes[] = 'Referensi iDRG pada C2 (Rp ' . number_format($idrgTotalTarif, 0, ',', '.') . ') lebih tinggi >15% dari total tarif INA-CBG.';
                }
            }
        }

        return [
            'revenue_status' => $status,
            'selisih_tarif' => $selisih,
            'variance_percent' => $variancePercent,
            'tarif_inacbg' => $tarifInacbg,
            'tarif_rs' => $tarifRs,
            'total_tarif' => $totalTarif,
            'nilai_disetujui' => $nilaiDisetujui,
            'nilai_pending' => $nilaiPending,
            'idrg_total_tarif' => $idrgTotalTarif,
            'billing_breakdown' => $billingBreakdown,
            'notes' => $notes,
        ];
    }
}
