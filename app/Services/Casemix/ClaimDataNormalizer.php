<?php

namespace App\Services\Casemix;

use Carbon\Carbon;

class ClaimDataNormalizer
{
    /**
     * Normalize raw mapped claim fields into the canonical Casemix schema.
     * Fields not present in $presentSourceFields remain null and are NOT fabricated.
     *
     * @param  array<string, mixed>  $mapped
     * @param  array<int, string>  $presentSourceFields
     * @return array{
     *   normalized: array<string, mixed>,
     *   present_fields: array<int, string>,
     *   date_errors: array<string, string>,
     *   raw_values: array<string, mixed>
     * }
     */
    public function normalize(array $mapped, array $presentSourceFields): array
    {
        $allKeys = TxtRecordMapper::allTargetFieldKeys();
        $normalized = array_fill_keys($allKeys, null);
        $actualPresent = [];
        $dateErrors = [];

        $has = fn (string $field): bool => in_array($field, $presentSourceFields, true);

        // A. IDENTITAS KLAIM
        if ($has('nomor_sep')) {
            $actualPresent[] = 'nomor_sep';
            $normalized['nomor_sep'] = $this->cleanText($mapped['nomor_sep'] ?? null);
        }

        if ($has('nomor_kartu')) {
            $actualPresent[] = 'nomor_kartu';
            $normalized['nomor_kartu'] = $this->cleanText($mapped['nomor_kartu'] ?? null);
        }

        if ($has('nama_pasien')) {
            $actualPresent[] = 'nama_pasien';
            $normalized['nama_pasien'] = $this->cleanText($mapped['nama_pasien'] ?? null);
        }

        if ($has('tanggal_lahir')) {
            $actualPresent[] = 'tanggal_lahir';
            $normalized['tanggal_lahir'] = $this->normalizeDate($mapped['tanggal_lahir'] ?? null, 'tanggal_lahir', $dateErrors);
        }

        if ($has('jenis_kelamin')) {
            $actualPresent[] = 'jenis_kelamin';
            $normalized['jenis_kelamin'] = $this->normalizeGender($mapped['jenis_kelamin'] ?? null);
        }

        // B. INFORMASI PELAYANAN
        if ($has('jenis_pelayanan')) {
            $actualPresent[] = 'jenis_pelayanan';
            $normalized['jenis_pelayanan'] = $this->normalizeServiceType($mapped['jenis_pelayanan'] ?? null);
        }

        if ($has('tanggal_masuk')) {
            $actualPresent[] = 'tanggal_masuk';
            $normalized['tanggal_masuk'] = $this->normalizeDate($mapped['tanggal_masuk'] ?? null, 'tanggal_masuk', $dateErrors);
        }

        if ($has('tanggal_keluar')) {
            $actualPresent[] = 'tanggal_keluar';
            $normalized['tanggal_keluar'] = $this->normalizeDate($mapped['tanggal_keluar'] ?? null, 'tanggal_keluar', $dateErrors);
        }

        if ($has('kelas_rawat')) {
            $actualPresent[] = 'kelas_rawat';
            $normalized['kelas_rawat'] = $this->normalizeKelasRawat($mapped['kelas_rawat'] ?? null);
        }

        if ($has('kode_rs')) {
            $actualPresent[] = 'kode_rs';
            $normalized['kode_rs'] = $this->cleanText($mapped['kode_rs'] ?? null);
        }

        // C. DIAGNOSIS
        $icd10List = [];
        if ($has('kode_icd10')) {
            $icd10List = $this->parseCodeList($mapped['kode_icd10'] ?? null);
        }

        $diagUtama = $has('diagnosis_utama') ? $this->cleanCode($mapped['diagnosis_utama'] ?? null) : null;
        $diagSekunder = $has('diagnosis_sekunder') ? $this->parseCodeList($mapped['diagnosis_sekunder'] ?? null) : [];

        $isSecondaryOnlyRecord = $has('diagnosis_sekunder') && !$has('diagnosis_utama');
        if ($diagUtama === null && !$isSecondaryOnlyRecord && count($icd10List) > 0) {
            $diagUtama = $icd10List[0];
            if (empty($diagSekunder) && count($icd10List) > 1) {
                $diagSekunder = array_slice($icd10List, 1);
            }
        } elseif ($diagUtama !== null && empty($icd10List)) {
            $icd10List = array_values(array_unique(array_merge([$diagUtama], $diagSekunder)));
        }

        if ($has('diagnosis_utama') || (!$isSecondaryOnlyRecord && $has('kode_icd10'))) {
            $actualPresent[] = 'diagnosis_utama';
            $normalized['diagnosis_utama'] = $diagUtama;
        }
        if ($has('diagnosis_sekunder') || $has('kode_icd10')) {
            $actualPresent[] = 'diagnosis_sekunder';
            $normalized['diagnosis_sekunder'] = $diagSekunder;
        }
        if ($has('kode_icd10') || $has('diagnosis_utama') || $has('diagnosis_sekunder')) {
            $actualPresent[] = 'kode_icd10';
            $normalized['kode_icd10'] = $icd10List;
        }
        if ($has('deskripsi_diagnosis')) {
            $actualPresent[] = 'deskripsi_diagnosis';
            $normalized['deskripsi_diagnosis'] = $this->cleanText($mapped['deskripsi_diagnosis'] ?? null);
        }

        // D. PROSEDUR
        if ($has('kode_icd9cm')) {
            $actualPresent[] = 'kode_icd9cm';
            $normalized['kode_icd9cm'] = $this->parseCodeList($mapped['kode_icd9cm'] ?? null);
        }
        if ($has('deskripsi_prosedur')) {
            $actualPresent[] = 'deskripsi_prosedur';
            $normalized['deskripsi_prosedur'] = $this->cleanText($mapped['deskripsi_prosedur'] ?? null);
        }

        // E. INA-CBG
        if ($has('kode_inacbg')) {
            $actualPresent[] = 'kode_inacbg';
            $kodeInacbg = $this->cleanText($mapped['kode_inacbg'] ?? null);
            $normalized['kode_inacbg'] = $kodeInacbg !== null ? strtoupper($kodeInacbg) : null;
        }
        if ($has('deskripsi_inacbg')) {
            $actualPresent[] = 'deskripsi_inacbg';
            $normalized['deskripsi_inacbg'] = $this->cleanText($mapped['deskripsi_inacbg'] ?? null);
        }
        if ($has('severity_level')) {
            $actualPresent[] = 'severity_level';
            $explicitSeverity = $this->cleanText($mapped['severity_level'] ?? null);
            $normalized['severity_level'] = $this->normalizeSeverity(
                $explicitSeverity,
                $normalized['kode_inacbg']
            );
        }
        if ($has('tarif_inacbg')) {
            $actualPresent[] = 'tarif_inacbg';
            $normalized['tarif_inacbg'] = $this->normalizeAmount($mapped['tarif_inacbg'] ?? null);
        }
        if ($has('tarif_rs')) {
            $actualPresent[] = 'tarif_rs';
            $normalized['tarif_rs'] = $this->normalizeAmount($mapped['tarif_rs'] ?? null);
        }
        if ($has('total_tarif')) {
            $actualPresent[] = 'total_tarif';
            $normalized['total_tarif'] = $this->normalizeAmount($mapped['total_tarif'] ?? null);
        }

        // F. STATUS KLAIM
        if ($has('status_klaim')) {
            $actualPresent[] = 'status_klaim';
            $normalized['status_klaim'] = $this->cleanText($mapped['status_klaim'] ?? null);
        }
        if ($has('tanggal_pengajuan')) {
            $actualPresent[] = 'tanggal_pengajuan';
            $normalized['tanggal_pengajuan'] = $this->normalizeDate($mapped['tanggal_pengajuan'] ?? null, 'tanggal_pengajuan', $dateErrors);
        }
        if ($has('tanggal_verifikasi')) {
            $actualPresent[] = 'tanggal_verifikasi';
            $normalized['tanggal_verifikasi'] = $this->normalizeDate($mapped['tanggal_verifikasi'] ?? null, 'tanggal_verifikasi', $dateErrors);
        }
        if ($has('nilai_disetujui')) {
            $actualPresent[] = 'nilai_disetujui';
            $normalized['nilai_disetujui'] = $this->normalizeAmount($mapped['nilai_disetujui'] ?? null);
        }
        if ($has('nilai_pending')) {
            $actualPresent[] = 'nilai_pending';
            $normalized['nilai_pending'] = $this->normalizeAmount($mapped['nilai_pending'] ?? null);
        }

        return [
            'normalized' => $normalized,
            'present_fields' => array_values(array_unique($actualPresent)),
            'date_errors' => $dateErrors,
            'raw_values' => $mapped,
        ];
    }

    private function cleanText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        if ($str === '' || $str === '-' || strcasecmp($str, 'null') === 0 || strcasecmp($str, 'none') === 0) {
            return null;
        }
        return preg_replace('/\s+/', ' ', $str) ?? $str;
    }

    private function cleanCode(mixed $value): ?string
    {
        $clean = $this->cleanText($value);
        return $clean !== null ? strtoupper($clean) : null;
    }

    /**
     * @return array<int, string>
     */
    private function parseCodeList(mixed $value): array
    {
        $clean = $this->cleanText($value);
        if ($clean === null) {
            return [];
        }

        $parts = preg_split('/[;|,]+/', $clean) ?: [];
        $codes = [];
        foreach ($parts as $part) {
            $token = strtoupper(trim($part));
            if ($token !== '' && $token !== '-') {
                $codes[] = $token;
            }
        }

        return array_values(array_unique($codes));
    }

    /**
     * @param  array<string, string>  $dateErrors
     */
    private function normalizeDate(mixed $value, string $field, array &$dateErrors): ?string
    {
        $clean = $this->cleanText($value);
        if ($clean === null) {
            return null;
        }

        // Remove time component if present (e.g. "2026-06-02 09:26:05" or "02/06/2026 09:00")
        $dateOnly = trim(explode(' ', $clean)[0]);
        if ($dateOnly === '0000-00-00' || $dateOnly === '00/00/0000') {
            $dateErrors[$field] = "Tanggal {$clean} tidak valid (zero date).";
            return null;
        }

        $formats = ['d/m/Y', 'Y-m-d', 'd-m-Y', 'Y/m/d', 'Ymd', 'd.m.Y'];
        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $dateOnly);
                if ($dt !== false && $dt->format($fmt) === $dateOnly) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        $dateErrors[$field] = "Format tanggal '{$clean}' pada {$field} tidak dikenali.";
        return null;
    }

    private function normalizeGender(mixed $value): ?string
    {
        $clean = $this->cleanText($value);
        if ($clean === null) {
            return null;
        }

        return match (strtoupper($clean)) {
            '1', 'L', 'LK', 'LAKI-LAKI', 'LAKI', 'M', 'MALE' => 'L',
            '2', 'P', 'PR', 'PEREMPUAN', 'WANITA', 'F', 'FEMALE' => 'P',
            default => strtoupper($clean),
        };
    }

    private function normalizeServiceType(mixed $value): ?string
    {
        $clean = $this->cleanText($value);
        if ($clean === null) {
            return null;
        }

        return match (strtoupper($clean)) {
            '1', 'RI', 'RANAP', 'RAWAT INAP', 'RAWAT_INAP', 'INPATIENT' => 'Rawat Inap',
            '2', 'RJ', 'RAJAL', 'RAWAT JALAN', 'RAWAT_JALAN', 'OUTPATIENT' => 'Rawat Jalan',
            '3', 'IGD', 'UGD', 'EMERGENCY' => 'IGD',
            default => $clean,
        };
    }

    private function normalizeKelasRawat(mixed $value): ?string
    {
        $clean = $this->cleanText($value);
        if ($clean === null) {
            return null;
        }

        return match (strtoupper($clean)) {
            '1', 'KELAS 1', 'KLS 1' => 'Kelas 1',
            '2', 'KELAS 2', 'KLS 2' => 'Kelas 2',
            '3', 'KELAS 3', 'KLS 3' => 'Kelas 3',
            'VIP', 'VVIP' => strtoupper($clean),
            default => $clean,
        };
    }

    private function normalizeSeverity(?string $explicitSeverity, ?string $kodeInacbg): ?string
    {
        if ($explicitSeverity !== null) {
            return match (strtoupper($explicitSeverity)) {
                '0', 'NONE', 'NON' => '0',
                '1', 'I', 'RINGAN' => 'I',
                '2', 'II', 'SEDANG' => 'II',
                '3', 'III', 'BERAT' => 'III',
                default => strtoupper($explicitSeverity),
            };
        }

        if ($kodeInacbg !== null && preg_match('/^[A-Z]-\d-\d{2}-([0I]|II|III|[1-3])$/i', $kodeInacbg, $m)) {
            return match (strtoupper($m[1])) {
                '0' => '0',
                '1', 'I' => 'I',
                '2', 'II' => 'II',
                '3', 'III' => 'III',
                default => strtoupper($m[1]),
            };
        }

        return null;
    }

    private function normalizeAmount(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '-' || strcasecmp($str, 'null') === 0) {
            return null;
        }

        // Strip currency prefix (Rp, IDR, spaces)
        $str = preg_replace('/[^\d.,\-]/', '', $str) ?? '';
        if ($str === '' || $str === '-') {
            return null;
        }

        // Handle Indonesian format like "1.250.000,00" or "196.100" vs standard decimal "196100.00"
        if (str_contains($str, ',') && str_contains($str, '.')) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (str_contains($str, ',')) {
            $parts = explode(',', $str);
            if (strlen(end($parts)) === 2) {
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $str)) {
            // Indonesian thousands-grouped integer (e.g. 196.100 or 1.250.000)
            $str = str_replace('.', '', $str);
        } elseif (substr_count($str, '.') > 1) {
            $str = str_replace('.', '', $str);
        }

        return is_numeric($str) ? round((float) $str, 2) : null;
    }
}
