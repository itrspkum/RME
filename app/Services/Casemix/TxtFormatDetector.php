<?php

namespace App\Services\Casemix;

class TxtFormatDetector
{
    public const FORMAT_EKLAIM_UNENCRYPTED = 'eklaim_unencrypted';
    public const FORMAT_EKLAIM_ENCRYPTED = 'eklaim_encrypted';
    public const FORMAT_MULTI_RECORD = 'multi_record';
    public const FORMAT_CSV_LIKE = 'csv_like';
    public const FORMAT_DELIMITED_WITH_HEADER = 'delimited_with_header';
    public const FORMAT_DELIMITED_NO_HEADER = 'delimited_no_header';
    public const FORMAT_FIXED_WIDTH = 'fixed_width';
    public const FORMAT_UNKNOWN = 'unknown';

    /**
     * Signature headers commonly present in unencrypted E-Klaim / INA-CBG TXT exports.
     *
     * @var list<string>
     */
    private const EKLAIM_HEADER_SIGNATURES = [
        'KODE_RS',
        'KELAS_RAWAT',
        'PTD',
        'ADMISSION_DATE',
        'DISCHARGE_DATE',
        'DIAGLIST',
        'PROCLIST',
        'INACBG',
        'DESKRIPSI_INACBG',
        'TARIF_INACBG',
        'TOTAL_TARIF',
        'TARIF_RS',
        'SEP',
        'NOKARTU',
        'VERSI_INACBG',
        'VERSI_GROUPER',
    ];

    /**
     * Generic header keywords across hospital billing / casemix TXT exports.
     *
     * @var list<string>
     */
    private const GENERIC_HEADER_KEYWORDS = [
        'SEP', 'NO_SEP', 'NOMOR_SEP', 'NOKARTU', 'NO_KARTU', 'NOMOR_KARTU',
        'NAMA', 'NAMA_PASIEN', 'PATIENT_NAME', 'TGL_LAHIR', 'BIRTH_DATE', 'TANGGAL_LAHIR',
        'SEX', 'JENIS_KELAMIN', 'GENDER', 'ADMISSION_DATE', 'TGL_MASUK', 'TANGGAL_MASUK',
        'DISCHARGE_DATE', 'TGL_KELUAR', 'TANGGAL_KELUAR', 'KELAS_RAWAT', 'KODE_RS',
        'DIAGNOSIS', 'DIAGLIST', 'DIAGNOSA', 'ICD10', 'KODE_ICD10', 'PROCLIST', 'ICD9',
        'INACBG', 'KODE_INACBG', 'TARIF_INACBG', 'TARIF_RS', 'TOTAL_TARIF',
        'STATUS_KLAIM', 'STATUS', 'NILAI_DISETUJUI', 'NILAI_PENDING', 'SEVERITY',
        'JENIS_PELAYANAN', 'PTD', 'MRN', 'NO_RM', 'NORM',
    ];

    public function __construct(
        private readonly TxtDelimiterDetector $delimiterDetector
    ) {
    }

    /**
     * Inspect sample UTF-8 lines and detect format, header, file version, record structure, and fixed-width boundaries.
     *
     * @param  array<int, string>  $sampleLines
     * @param  array<string, mixed>  $delimiterInfo
     * @return array{
     *   format: string,
     *   format_label: string,
     *   is_supported: bool,
     *   requires_manual_mapping: bool,
     *   has_header: bool,
     *   headers: array<int, string>,
     *   file_version: ?string,
     *   record_types: array<int, string>,
     *   fixed_width_specs: array<int, array{name: string, start: int, length: int}>,
     *   confidence: float,
     *   error_reason: ?string
     * }
     */
    public function detect(array $sampleLines, array $delimiterInfo): array
    {
        $nonEmpty = array_values(array_filter(
            $sampleLines,
            fn (string $line): bool => trim($line) !== ''
        ));

        if (count($nonEmpty) === 0) {
            return [
                'format' => self::FORMAT_UNKNOWN,
                'format_label' => 'File Kosong / Tidak Ada Data',
                'is_supported' => false,
                'requires_manual_mapping' => false,
                'has_header' => false,
                'headers' => [],
                'file_version' => null,
                'record_types' => [],
                'fixed_width_specs' => [],
                'confidence' => 0.0,
                'error_reason' => 'File TXT kosong atau tidak berisi baris data yang dapat dibaca.',
            ];
        }

        $firstLine = trim($nonEmpty[0]);

        // 1. Check E-Klaim encrypted TXT signature
        if (
            str_contains($firstLine, 'BEGIN ENCRYPTED DATA')
            || str_contains($firstLine, 'BEGIN PGP MESSAGE')
        ) {
            return [
                'format' => self::FORMAT_EKLAIM_ENCRYPTED,
                'format_label' => 'E-Klaim TXT Terenkripsi',
                'is_supported' => false,
                'requires_manual_mapping' => false,
                'has_header' => false,
                'headers' => [],
                'file_version' => 'E-Klaim Encrypted',
                'record_types' => ['ENCRYPTED'],
                'fixed_width_specs' => [],
                'confidence' => 0.99,
                'error_reason' => 'File merupakan ekspor TXT E-Klaim terenkripsi (----BEGIN ENCRYPTED DATA----). Ekspor ulang dalam mode unencrypted TXT dari E-Klaim atau dekripsi file sebelum diimpor.',
            ];
        }

        $delimiter = $delimiterInfo['delimiter'] ?? null;
        $isCsvQuoted = (bool) ($delimiterInfo['is_csv_quoted'] ?? false);
        $delimConfidence = (float) ($delimiterInfo['confidence'] ?? 0.0);

        // 2. If a reliable delimiter was detected
        if ($delimiter !== null && $delimConfidence >= 0.55) {
            $firstCols = $this->delimiterDetector->splitLine($nonEmpty[0], $delimiter, $isCsvQuoted);

            // 2a. Check E-Klaim Unencrypted Export structure (TAB-delimited official export or unmistakable E-Klaim header signature)
            $eklaimMatches = $this->countMatchingTokens($firstCols, self::EKLAIM_HEADER_SIGNATURES);
            $upperFirst = array_map(fn (string $c): string => strtoupper(trim($c)), $firstCols);
            $hasEklaimCoreCols = in_array('DIAGLIST', $upperFirst, true) && in_array('INACBG', $upperFirst, true);
            if (($delimiter === "\t" && $eklaimMatches >= 5) || (!$isCsvQuoted && $eklaimMatches >= 8 && $hasEklaimCoreCols)) {
                $version = $this->extractEklaimVersion($firstCols, array_slice($nonEmpty, 1, 10), $delimiter, $isCsvQuoted);

                return [
                    'format' => self::FORMAT_EKLAIM_UNENCRYPTED,
                    'format_label' => 'E-Klaim / INA-CBG Unencrypted Export',
                    'is_supported' => true,
                    'requires_manual_mapping' => false,
                    'has_header' => true,
                    'headers' => $firstCols,
                    'file_version' => $version,
                    'record_types' => ['CLAIM'],
                    'fixed_width_specs' => [],
                    'confidence' => 0.98,
                    'error_reason' => null,
                ];
            }

            // 2b. Check Multi-record TXT (lines start with record-type prefix tokens like H|, D|, P|, 01|, HDR|, CLM|, DGN|, PRC|)
            $multiRecord = $this->detectMultiRecordStructure($nonEmpty, $delimiter, $isCsvQuoted);
            if ($multiRecord !== null) {
                return [
                    'format' => self::FORMAT_MULTI_RECORD,
                    'format_label' => 'Multi-Record TXT (' . implode(', ', $multiRecord['record_types']) . ')',
                    'is_supported' => true,
                    'requires_manual_mapping' => false,
                    'has_header' => $multiRecord['has_header'],
                    'headers' => $multiRecord['headers'],
                    'file_version' => $multiRecord['file_version'],
                    'record_types' => $multiRecord['record_types'],
                    'fixed_width_specs' => [],
                    'confidence' => 0.88,
                    'error_reason' => null,
                ];
            }

            // 2c. Determine if row 1 is a header or raw data
            $hasHeader = $this->detectHeaderRow($firstCols, array_slice($nonEmpty, 1, 10), $delimiter, $isCsvQuoted);
            $headers = $hasHeader
                ? $firstCols
                : array_map(fn (int $i): string => 'COL_' . ($i + 1), array_keys($firstCols));

            if ($isCsvQuoted || ($delimiter === ',' && $hasHeader)) {
                return [
                    'format' => self::FORMAT_CSV_LIKE,
                    'format_label' => $hasHeader ? 'CSV-like TXT (Dengan Header)' : 'CSV-like TXT (Tanpa Header)',
                    'is_supported' => true,
                    'requires_manual_mapping' => !$hasHeader,
                    'has_header' => $hasHeader,
                    'headers' => $headers,
                    'file_version' => null,
                    'record_types' => ['CLAIM'],
                    'fixed_width_specs' => [],
                    'confidence' => round(max(0.70, $delimConfidence), 2),
                    'error_reason' => null,
                ];
            }

            if ($hasHeader) {
                return [
                    'format' => self::FORMAT_DELIMITED_WITH_HEADER,
                    'format_label' => 'Delimited TXT dengan Header (' . TxtDelimiterDetector::labelFor($delimiter) . ')',
                    'is_supported' => true,
                    'requires_manual_mapping' => false,
                    'has_header' => true,
                    'headers' => $headers,
                    'file_version' => null,
                    'record_types' => ['CLAIM'],
                    'fixed_width_specs' => [],
                    'confidence' => round(max(0.75, $delimConfidence), 2),
                    'error_reason' => null,
                ];
            }

            return [
                'format' => self::FORMAT_DELIMITED_NO_HEADER,
                'format_label' => 'Delimited TXT Tanpa Header (' . TxtDelimiterDetector::labelFor($delimiter) . ')',
                'is_supported' => true,
                'requires_manual_mapping' => true,
                'has_header' => false,
                'headers' => $headers,
                'file_version' => null,
                'record_types' => ['CLAIM'],
                'fixed_width_specs' => [],
                'confidence' => round(max(0.65, $delimConfidence * 0.9), 2),
                'error_reason' => null,
            ];
        }

        // 3. Try Fixed-Width detection when no reliable delimiter was found
        $fixedWidth = $this->detectFixedWidth($nonEmpty);
        if ($fixedWidth !== null) {
            return [
                'format' => self::FORMAT_FIXED_WIDTH,
                'format_label' => 'Fixed-Width TXT (' . count($fixedWidth['specs']) . ' Kolom Terdeteksi)',
                'is_supported' => true,
                'requires_manual_mapping' => !$fixedWidth['has_header'],
                'has_header' => $fixedWidth['has_header'],
                'headers' => $fixedWidth['headers'],
                'file_version' => null,
                'record_types' => ['CLAIM'],
                'fixed_width_specs' => $fixedWidth['specs'],
                'confidence' => $fixedWidth['confidence'],
                'error_reason' => null,
            ];
        }

        // 4. Unknown format: never force parsing!
        return [
            'format' => self::FORMAT_UNKNOWN,
            'format_label' => 'Format Tidak Dikenali',
            'is_supported' => false,
            'requires_manual_mapping' => true,
            'has_header' => false,
            'headers' => [],
            'file_version' => null,
            'record_types' => [],
            'fixed_width_specs' => [],
            'confidence' => 0.10,
            'error_reason' => 'Struktur file TXT tidak dikenali secara otomatis (delimiter tidak konsisten dan bukan fixed-width standar). Periksa preview 50 baris pertama atau lakukan mapping kolom manual.',
        ];
    }

    /**
     * @param  array<int, string>  $tokens
     * @param  list<string>  $reference
     */
    private function countMatchingTokens(array $tokens, array $reference): int
    {
        $normalized = array_map(
            fn (string $t): string => strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim($t)) ?? ''),
            $tokens
        );

        return count(array_intersect($normalized, $reference));
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $dataLines
     */
    private function extractEklaimVersion(array $headers, array $dataLines, string $delimiter, bool $isCsvQuoted): ?string
    {
        $upper = array_map(fn (string $h): string => strtoupper(trim($h)), $headers);
        $versiInacbgIdx = array_search('VERSI_INACBG', $upper, true);
        $versiGrouperIdx = array_search('VERSI_GROUPER', $upper, true);

        foreach ($dataLines as $line) {
            $cols = $this->delimiterDetector->splitLine($line, $delimiter, $isCsvQuoted);
            $inacbgVer = $versiInacbgIdx !== false ? trim((string) ($cols[$versiInacbgIdx] ?? '')) : '';
            $grouperVer = $versiGrouperIdx !== false ? trim((string) ($cols[$versiGrouperIdx] ?? '')) : '';

            if ($inacbgVer !== '' || $grouperVer !== '') {
                return trim("INA-CBG {$inacbgVer}" . ($grouperVer !== '' ? " (Grouper v{$grouperVer})" : ''));
            }
        }

        return 'E-Klaim TXT (' . count($headers) . ' kolom)';
    }

    /**
     * @param  array<int, string>  $firstCols
     * @param  array<int, string>  $nextLines
     */
    private function detectHeaderRow(array $firstCols, array $nextLines, string $delimiter, bool $isCsvQuoted): bool
    {
        if ($this->countMatchingTokens($firstCols, self::GENERIC_HEADER_KEYWORDS) >= 2) {
            return true;
        }

        // Heuristic: header cells are mostly alphabetic/underscore labels without dates, SEP numbers, or pure floats
        $looksLikeHeader = 0;
        $looksLikeData = 0;

        foreach ($firstCols as $col) {
            $val = trim($col);
            if ($val === '') {
                continue;
            }
            if (preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}$/', $val) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
                $looksLikeData += 2;
            } elseif (is_numeric(str_replace([',', '.'], '', $val)) && strlen($val) >= 4) {
                $looksLikeData++;
            } elseif (preg_match('/^[A-Z][0-9]{2}(\.[0-9A-Z]+)?$/', $val)) {
                // ICD-10 code in first line -> likely data without header
                $looksLikeData += 2;
            } elseif (preg_match('/^[A-Za-z][A-Za-z0-9_ \-]{1,40}$/', $val)) {
                $looksLikeHeader++;
            }
        }

        if ($looksLikeData > 0) {
            return false;
        }

        if ($looksLikeHeader >= 2 && count($nextLines) > 0) {
            $secondCols = $this->delimiterDetector->splitLine($nextLines[0], $delimiter, $isCsvQuoted);
            $secondHasNumericOrDate = false;
            foreach ($secondCols as $val) {
                if (is_numeric($val) || preg_match('/^\d{1,4}[\/\-]\d{1,2}[\/\-]\d{1,4}$/', $val)) {
                    $secondHasNumericOrDate = true;
                    break;
                }
            }
            if ($secondHasNumericOrDate) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $lines
     * @return ?array{record_types: array<int, string>, has_header: bool, headers: array<int, string>, file_version: ?string}
     */
    private function detectMultiRecordStructure(array $lines, string $delimiter, bool $isCsvQuoted): ?array
    {
        $prefixTokens = [];
        $knownRecordPrefixes = ['H', 'D', 'P', 'C', 'I', 'T', 'HDR', 'CLM', 'DGN', 'PRC', 'TRM', 'FTR', '01', '02', '03', '04', '05'];
        $sample = array_slice($lines, 0, 40);

        foreach ($sample as $line) {
            $cols = $this->delimiterDetector->splitLine($line, $delimiter, $isCsvQuoted);
            $first = strtoupper(trim((string) ($cols[0] ?? '')));
            if ($first !== '' && in_array($first, $knownRecordPrefixes, true)) {
                $prefixTokens[] = $first;
            }
        }

        $uniquePrefixes = array_values(array_unique($prefixTokens));
        if (count($prefixTokens) >= max(2, (int) floor(count($sample) * 0.6)) && count($uniquePrefixes) >= 2) {
            $firstCols = $this->delimiterDetector->splitLine($lines[0], $delimiter, $isCsvQuoted);
            $fileVersion = null;
            if (in_array($firstCols[0] ?? '', ['H', 'HDR', '01'], true) && isset($firstCols[1])) {
                $fileVersion = trim($firstCols[1]);
            }

            return [
                'record_types' => $uniquePrefixes,
                'has_header' => false,
                'headers' => ['RECORD_TYPE', ...array_map(fn (int $i): string => 'FIELD_' . $i, range(1, max(1, count($firstCols) - 1)))],
                'file_version' => $fileVersion !== '' ? $fileVersion : null,
            ];
        }

        return null;
    }

    /**
     * Detect fixed-width TXT by inspecting consistent line lengths and whitespace column gaps across sample lines.
     *
     * @param  array<int, string>  $lines
     * @return ?array{has_header: bool, headers: array<int, string>, specs: array<int, array{name: string, start: int, length: int}>, confidence: float}
     */
    private function detectFixedWidth(array $lines): ?array
    {
        if (count($lines) < 2) {
            return null;
        }

        $sample = array_slice($lines, 0, 30);
        $lengths = array_map(fn (string $l): int => mb_strlen(rtrim($l, "\r\n"), 'UTF-8'), $sample);
        $minLen = min($lengths);
        $maxLen = max($lengths);

        // Fixed-width records should have reasonable length and relatively tight line-length variance
        if ($minLen < 25 || ($maxLen - $minLen) > 15) {
            return null;
        }

        $lineLen = $maxLen;
        // Find character positions that are space in >= 85% of sample lines
        $spacePositions = [];
        $threshold = (int) ceil(count($sample) * 0.85);

        for ($pos = 0; $pos < $lineLen; $pos++) {
            $spaceCount = 0;
            foreach ($sample as $line) {
                $ch = mb_substr($line, $pos, 1, 'UTF-8');
                if ($ch === '' || $ch === ' ') {
                    $spaceCount++;
                }
            }
            $spacePositions[$pos] = $spaceCount >= $threshold;
        }

        // Convert contiguous non-space bands (separated by >= 1 consistent space column) into column specs
        $specs = [];
        $inField = false;
        $fieldStart = 0;
        $colIdx = 1;

        for ($pos = 0; $pos < $lineLen; $pos++) {
            $isGap = $spacePositions[$pos];
            if (!$inField && !$isGap) {
                $inField = true;
                $fieldStart = $pos;
            } elseif ($inField && $isGap) {
                // Require at least 1 gap char; extend field end to next field start - 1
                $specs[] = [
                    'name' => 'COL_' . $colIdx++,
                    'start' => $fieldStart,
                    'length' => $pos - $fieldStart,
                ];
                $inField = false;
            }
        }

        if ($inField) {
            $specs[] = [
                'name' => 'COL_' . $colIdx,
                'start' => $fieldStart,
                'length' => $lineLen - $fieldStart,
            ];
        }

        // Need at least 3 distinct fixed-width fields to avoid mistaking plain prose for fixed-width
        if (count($specs) < 3) {
            return null;
        }

        // Check if line 1 looks like fixed-width header labels
        $firstSlices = array_map(
            fn (array $spec): string => trim(mb_substr($sample[0], $spec['start'], $spec['length'], 'UTF-8')),
            $specs
        );
        $hasHeader = $this->countMatchingTokens($firstSlices, self::GENERIC_HEADER_KEYWORDS) >= 2;
        if ($hasHeader) {
            foreach ($specs as $i => &$spec) {
                $candidateName = trim($firstSlices[$i] ?? '');
                if ($candidateName !== '') {
                    $spec['name'] = $candidateName;
                }
            }
            unset($spec);
        }

        return [
            'has_header' => $hasHeader,
            'headers' => array_column($specs, 'name'),
            'specs' => $specs,
            'confidence' => $minLen === $maxLen ? 0.86 : 0.74,
        ];
    }
}
