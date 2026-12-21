<?php

namespace App\Services\Casemix;

use App\Models\Icd10Code;
use App\Models\Icd9cmCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class ClaimDataValidator
{
    public const STATUS_VALID = 'VALID';
    public const STATUS_WARNING = 'WARNING';
    public const STATUS_ERROR = 'ERROR';

    /** @var array<string, bool>|null */
    private ?array $icd10Cache = null;

    /** @var array<string, bool>|null */
    private ?array $icd9cmCache = null;

    /**
     * Validate a normalized claim record against all Casemix & INA-CBG rules.
     *
     * @param  array<string, mixed>  $normalized
     * @param  array<int, string>  $presentFields
     * @param  array<string, string>  $dateErrors
     * @param  array<string, array{row: int, nomor_kartu: ?string, nama_pasien: ?string, tanggal_masuk: ?string}>  $seenSepsInFile
     * @param  array<string, bool>  $existingSepsInDb
     * @param  array<string, mixed>  $extraAttributes
     * @return array{
     *   status: string,
     *   issues: array<int, array{severity: string, error_code: string, field_name: ?string, source_value: ?string, message: string, context: array<string, mixed>}>
     * }
     */
    public function validate(
        array $normalized,
        array $presentFields,
        array $dateErrors,
        array $seenSepsInFile = [],
        array $existingSepsInDb = [],
        array $extraAttributes = []
    ): array {
        $issues = [];
        $hasField = fn (string $field): bool => in_array($field, $presentFields, true);

        $addIssue = function (string $severity, string $code, ?string $field, mixed $sourceVal, string $message, array $context = []) use (&$issues): void {
            $issues[] = [
                'severity' => $severity,
                'error_code' => $code,
                'field_name' => $field,
                'source_value' => is_array($sourceVal) ? implode(';', $sourceVal) : ($sourceVal !== null ? (string) $sourceVal : null),
                'message' => $message,
                'context' => $context,
            ];
        };

        // 1. Nomor SEP kosong
        $sep = $normalized['nomor_sep'] ?? null;
        if ($sep === null || $sep === '') {
            $addIssue(
                self::STATUS_ERROR,
                'SEP_EMPTY',
                'nomor_sep',
                null,
                'Nomor SEP kosong atau tidak ditemukan pada record.'
            );
        } else {
            // 2. Nomor SEP duplikat (dalam file & di database)
            if (isset($seenSepsInFile[$sep])) {
                $first = $seenSepsInFile[$sep];
                $addIssue(
                    self::STATUS_ERROR,
                    'SEP_DUPLICATE_IN_FILE',
                    'nomor_sep',
                    $sep,
                    "Nomor SEP {$sep} duplikat dalam file (pertama kali ditemukan pada baris {$first['row']}).",
                    ['first_row' => $first['row']]
                );

                // 12. Ketidaksesuaian antar-record untuk SEP yang sama
                $mismatches = [];
                if (($first['nomor_kartu'] ?? null) !== ($normalized['nomor_kartu'] ?? null)) {
                    $mismatches[] = 'nomor_kartu';
                }
                if (
                    ($first['nama_pasien'] ?? null) !== null
                    && ($normalized['nama_pasien'] ?? null) !== null
                    && strcasecmp((string) $first['nama_pasien'], (string) $normalized['nama_pasien']) !== 0
                ) {
                    $mismatches[] = 'nama_pasien';
                }
                if (($first['tanggal_masuk'] ?? null) !== ($normalized['tanggal_masuk'] ?? null)) {
                    $mismatches[] = 'tanggal_masuk';
                }

                if (count($mismatches) > 0) {
                    $addIssue(
                        self::STATUS_ERROR,
                        'CROSS_RECORD_MISMATCH',
                        'nomor_sep',
                        $sep,
                        "Ketidaksesuaian data antar-record untuk SEP {$sep} pada field: " . implode(', ', $mismatches) . '.',
                        ['mismatched_fields' => $mismatches, 'first_row' => $first['row']]
                    );
                }
            } elseif (isset($existingSepsInDb[$sep])) {
                $addIssue(
                    self::STATUS_WARNING,
                    'SEP_DUPLICATE_IN_DB',
                    'nomor_sep',
                    $sep,
                    "Nomor SEP {$sep} sudah pernah diimpor sebelumnya di database."
                );
            }
        }

        // 3. Nomor kartu kosong
        if ($hasField('nomor_kartu') && empty($normalized['nomor_kartu'])) {
            $addIssue(
                self::STATUS_ERROR,
                'CARD_NUMBER_EMPTY',
                'nomor_kartu',
                null,
                'Nomor kartu peserta JKN/BPJS kosong.'
            );
        } elseif (!$hasField('nomor_kartu')) {
            $addIssue(
                self::STATUS_WARNING,
                'CARD_NUMBER_COLUMN_MISSING',
                'nomor_kartu',
                null,
                'Kolom nomor kartu tidak tersedia pada sumber TXT.'
            );
        }

        // 4. Diagnosis utama kosong
        if (empty($normalized['diagnosis_utama'])) {
            $addIssue(
                self::STATUS_ERROR,
                'PRIMARY_DIAGNOSIS_EMPTY',
                'diagnosis_utama',
                null,
                'Diagnosis utama (ICD-10) kosong.'
            );
        }

        // 5. Kode ICD-10 tidak valid berdasarkan referensi
        $icd10Codes = is_array($normalized['kode_icd10'] ?? null) ? $normalized['kode_icd10'] : [];
        if (!empty($normalized['diagnosis_utama']) && !in_array($normalized['diagnosis_utama'], $icd10Codes, true)) {
            array_unshift($icd10Codes, $normalized['diagnosis_utama']);
        }

        $icd10Ref = $this->getIcd10ReferenceMap();
        foreach ($icd10Codes as $code) {
            if (!preg_match('/^[A-Z][0-9]{2}(\.[0-9A-Z]{1,4})?$/', $code)) {
                $addIssue(
                    self::STATUS_ERROR,
                    'ICD10_FORMAT_INVALID',
                    'kode_icd10',
                    $code,
                    "Format kode ICD-10 '{$code}' tidak valid."
                );
                continue;
            }

            if (count($icd10Ref) > 0 && !$this->existsInIcdReference($code, $icd10Ref)) {
                $addIssue(
                    self::STATUS_WARNING,
                    'ICD10_NOT_IN_REFERENCE',
                    'kode_icd10',
                    $code,
                    "Kode ICD-10 '{$code}' belum terdaftar pada tabel referensi master ICD-10 RS."
                );
            }
        }

        // 6. Kode prosedur ICD-9-CM tidak valid berdasarkan referensi
        $icd9Codes = is_array($normalized['kode_icd9cm'] ?? null) ? $normalized['kode_icd9cm'] : [];
        $icd9Ref = $this->getIcd9cmReferenceMap();
        foreach ($icd9Codes as $code) {
            if (!preg_match('/^[0-9]{2}(\.[0-9]{1,2})?$/', $code)) {
                $addIssue(
                    self::STATUS_ERROR,
                    'ICD9CM_FORMAT_INVALID',
                    'kode_icd9cm',
                    $code,
                    "Format kode prosedur ICD-9-CM '{$code}' tidak valid."
                );
                continue;
            }

            if (count($icd9Ref) > 0 && !$this->existsInIcdReference($code, $icd9Ref)) {
                $addIssue(
                    self::STATUS_WARNING,
                    'ICD9CM_NOT_IN_REFERENCE',
                    'kode_icd9cm',
                    $code,
                    "Kode prosedur ICD-9-CM '{$code}' belum terdaftar pada tabel referensi master ICD-9-CM RS."
                );
            }
        }

        // 7. Kode INA-CBG tidak dikenal
        $kodeInacbg = $normalized['kode_inacbg'] ?? null;
        $inacbgRegex = '/^[A-Z]-\d-\d{2}-([0I]|II|III|[1-3])$/';
        if ($hasField('kode_inacbg')) {
            if ($kodeInacbg === null || $kodeInacbg === '') {
                $addIssue(
                    self::STATUS_ERROR,
                    'INACBG_EMPTY',
                    'kode_inacbg',
                    null,
                    'Kode INA-CBG kosong (hasil grouper tidak tersedia).'
                );
            } elseif (!preg_match($inacbgRegex, $kodeInacbg)) {
                $addIssue(
                    self::STATUS_ERROR,
                    'INACBG_UNKNOWN_FORMAT',
                    'kode_inacbg',
                    $kodeInacbg,
                    "Kode INA-CBG '{$kodeInacbg}' tidak sesuai pola standar (contoh: Q-5-44-0 atau I-4-10-II)."
                );
            }
        }

        // 8. Severity tidak sesuai referensi
        $severity = $normalized['severity_level'] ?? null;
        if ($severity !== null) {
            if (!in_array($severity, ['0', 'I', 'II', 'III'], true)) {
                $addIssue(
                    self::STATUS_ERROR,
                    'SEVERITY_INVALID',
                    'severity_level',
                    $severity,
                    "Severity level '{$severity}' tidak sesuai referensi INA-CBG (harus 0, I, II, atau III)."
                );
            }

            if ($kodeInacbg !== null && preg_match($inacbgRegex, $kodeInacbg, $m)) {
                $suffixSeverity = match (strtoupper($m[1])) {
                    '0' => '0',
                    '1', 'I' => 'I',
                    '2', 'II' => 'II',
                    '3', 'III' => 'III',
                    default => strtoupper($m[1]),
                };

                if ($suffixSeverity !== $severity) {
                    $addIssue(
                        self::STATUS_ERROR,
                        'SEVERITY_INACBG_MISMATCH',
                        'severity_level',
                        $severity,
                        "Severity '{$severity}' tidak cocok dengan akhiran kode INA-CBG '{$kodeInacbg}' ({$suffixSeverity})."
                    );
                }
            }

            $serviceType = $normalized['jenis_pelayanan'] ?? null;
            if ($serviceType === 'Rawat Jalan' && $severity !== '0') {
                $addIssue(
                    self::STATUS_WARNING,
                    'SEVERITY_SERVICE_MISMATCH',
                    'severity_level',
                    $severity,
                    "Pelayanan Rawat Jalan menggunakan severity '{$severity}' (umumnya 0 untuk rawat jalan)."
                );
            } elseif ($serviceType === 'Rawat Inap' && $severity === '0') {
                $addIssue(
                    self::STATUS_WARNING,
                    'SEVERITY_SERVICE_MISMATCH',
                    'severity_level',
                    $severity,
                    "Pelayanan Rawat Inap memiliki severity '0' (umumnya I, II, atau III)."
                );
            }
        }

        // 9. Tarif kosong
        if ($hasField('tarif_inacbg') && ($normalized['tarif_inacbg'] === null || (float) $normalized['tarif_inacbg'] <= 0)) {
            $addIssue(
                self::STATUS_WARNING,
                'TARIF_INACBG_EMPTY',
                'tarif_inacbg',
                $normalized['tarif_inacbg'],
                'Tarif INA-CBG kosong atau bernilai 0.'
            );
        }
        if ($hasField('tarif_rs') && ($normalized['tarif_rs'] === null || (float) $normalized['tarif_rs'] <= 0)) {
            $addIssue(
                self::STATUS_WARNING,
                'TARIF_RS_EMPTY',
                'tarif_rs',
                $normalized['tarif_rs'],
                'Tarif RS kosong atau bernilai 0.'
            );
        }
        if ($hasField('total_tarif') && ($normalized['total_tarif'] === null || (float) $normalized['total_tarif'] <= 0)) {
            $addIssue(
                self::STATUS_WARNING,
                'TOTAL_TARIF_EMPTY',
                'total_tarif',
                $normalized['total_tarif'],
                'Total tarif klaim kosong atau bernilai 0.'
            );
        }

        // 10. Format tanggal tidak valid & kronologi tanggal
        foreach ($dateErrors as $field => $msg) {
            $addIssue(self::STATUS_ERROR, 'DATE_FORMAT_INVALID', $field, null, $msg);
        }

        $tglMasuk = $normalized['tanggal_masuk'] ?? null;
        $tglKeluar = $normalized['tanggal_keluar'] ?? null;
        $tglLahir = $normalized['tanggal_lahir'] ?? null;

        if ($tglMasuk !== null && $tglKeluar !== null && $tglKeluar < $tglMasuk) {
            $addIssue(
                self::STATUS_ERROR,
                'DATE_RANGE_INVALID',
                'tanggal_keluar',
                $tglKeluar,
                "Tanggal keluar ({$tglKeluar}) lebih awal dari tanggal masuk ({$tglMasuk})."
            );
        }

        if ($tglLahir !== null && $tglMasuk !== null && $tglLahir > $tglMasuk) {
            $addIssue(
                self::STATUS_ERROR,
                'BIRTH_DATE_INVALID',
                'tanggal_lahir',
                $tglLahir,
                "Tanggal lahir ({$tglLahir}) lebih besar dari tanggal masuk ({$tglMasuk})."
            );
        }

        // 12b. Cross-field / LOS consistency check (if LOS exists in extra_attributes)
        if ($tglMasuk !== null && $tglKeluar !== null && isset($extraAttributes['los']) && is_numeric($extraAttributes['los'])) {
            $expectedLos = max(1, Carbon::parse($tglMasuk)->diffInDays(Carbon::parse($tglKeluar)) + 1);
            $reportedLos = (int) $extraAttributes['los'];
            if (abs($expectedLos - $reportedLos) > 1) {
                $addIssue(
                    self::STATUS_WARNING,
                    'LOS_DATE_MISMATCH',
                    'tanggal_keluar',
                    (string) $reportedLos,
                    "Nilai LOS ({$reportedLos} hari) tidak selaras dengan selisih tanggal masuk–keluar ({$expectedLos} hari)."
                );
            }
        }

        // 11. Data klaim tidak lengkap
        $missingCore = [];
        foreach (['nama_pasien', 'jenis_pelayanan', 'kelas_rawat', 'kode_rs'] as $coreField) {
            if ($hasField($coreField) && empty($normalized[$coreField])) {
                $missingCore[] = $coreField;
            }
        }
        if (count($missingCore) > 0) {
            $addIssue(
                self::STATUS_WARNING,
                'CLAIM_INCOMPLETE',
                implode(',', $missingCore),
                null,
                'Data klaim belum lengkap pada field: ' . implode(', ', $missingCore) . '.'
            );
        }

        if (!empty($extraAttributes['orphan_child_record'])) {
            $addIssue(
                self::STATUS_ERROR,
                'CROSS_RECORD_ORPHAN',
                'nomor_sep',
                $sep,
                'Record detail tidak memiliki header klaim induk (H/CLM) untuk nomor SEP terkait.'
            );
        }

        $hasError = false;
        $hasWarning = false;
        foreach ($issues as $issue) {
            if ($issue['severity'] === self::STATUS_ERROR) {
                $hasError = true;
            } elseif ($issue['severity'] === self::STATUS_WARNING) {
                $hasWarning = true;
            }
        }

        $status = $hasError ? self::STATUS_ERROR : ($hasWarning ? self::STATUS_WARNING : self::STATUS_VALID);

        return [
            'status' => $status,
            'issues' => $issues,
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function getIcd10ReferenceMap(): array
    {
        if ($this->icd10Cache !== null) {
            return $this->icd10Cache;
        }

        if (!Schema::hasTable('icd10_codes')) {
            return $this->icd10Cache = [];
        }

        $codes = Icd10Code::query()->where('is_active', true)->pluck('code')->all();
        $map = [];
        foreach ($codes as $c) {
            $map[strtoupper(trim((string) $c))] = true;
        }

        return $this->icd10Cache = $map;
    }

    /**
     * @return array<string, bool>
     */
    private function getIcd9cmReferenceMap(): array
    {
        if ($this->icd9cmCache !== null) {
            return $this->icd9cmCache;
        }

        if (!Schema::hasTable('icd9cm_codes')) {
            return $this->icd9cmCache = [];
        }

        $codes = Icd9cmCode::query()->where('is_active', true)->pluck('code')->all();
        $map = [];
        foreach ($codes as $c) {
            $map[strtoupper(trim((string) $c))] = true;
        }

        return $this->icd9cmCache = $map;
    }

    /**
     * Check exact code or 3-character category match against reference map.
     *
     * @param  array<string, bool>  $referenceMap
     */
    private function existsInIcdReference(string $code, array $referenceMap): bool
    {
        if (isset($referenceMap[$code])) {
            return true;
        }

        // Also allow 3-char category parent if present when subcategory isn't seeded individually
        if (str_contains($code, '.')) {
            $prefix = explode('.', $code)[0];
            if (isset($referenceMap[$prefix])) {
                return true;
            }
        }

        return false;
    }
}
