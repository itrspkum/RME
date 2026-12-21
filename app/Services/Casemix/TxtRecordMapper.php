<?php

namespace App\Services\Casemix;

class TxtRecordMapper
{
    /**
     * Canonical normalized fields grouped by domain.
     *
     * @var array<string, array<string, string>>
     */
    public const TARGET_FIELDS = [
        'A. Identitas Klaim' => [
            'nomor_sep' => 'Nomor SEP',
            'nomor_kartu' => 'Nomor Kartu JKN/BPJS',
            'nama_pasien' => 'Nama Pasien',
            'tanggal_lahir' => 'Tanggal Lahir',
            'jenis_kelamin' => 'Jenis Kelamin',
        ],
        'B. Informasi Pelayanan' => [
            'jenis_pelayanan' => 'Jenis Pelayanan',
            'tanggal_masuk' => 'Tanggal Masuk',
            'tanggal_keluar' => 'Tanggal Keluar',
            'kelas_rawat' => 'Kelas Rawat',
            'kode_rs' => 'Kode RS',
        ],
        'C. Diagnosis' => [
            'diagnosis_utama' => 'Diagnosis Utama',
            'diagnosis_sekunder' => 'Diagnosis Sekunder',
            'kode_icd10' => 'Kode ICD-10 (Semua / List)',
            'deskripsi_diagnosis' => 'Deskripsi Diagnosis',
        ],
        'D. Prosedur' => [
            'kode_icd9cm' => 'Kode ICD-9-CM (Prosedur)',
            'deskripsi_prosedur' => 'Deskripsi Prosedur',
        ],
        'E. INA-CBG' => [
            'kode_inacbg' => 'Kode INA-CBG',
            'deskripsi_inacbg' => 'Deskripsi INA-CBG',
            'severity_level' => 'Severity Level',
            'tarif_inacbg' => 'Tarif INA-CBG',
            'tarif_rs' => 'Tarif RS',
            'total_tarif' => 'Total Tarif',
        ],
        'F. Status Klaim' => [
            'status_klaim' => 'Status Klaim',
            'tanggal_pengajuan' => 'Tanggal Pengajuan',
            'tanggal_verifikasi' => 'Tanggal Verifikasi',
            'nilai_disetujui' => 'Nilai Disetujui',
            'nilai_pending' => 'Nilai Pending',
        ],
    ];

    /**
     * Built-in header aliases (normalized uppercase underscore tokens -> canonical target field).
     *
     * @var array<string, string>
     */
    private const AUTO_ALIASES = [
        // A. Identitas
        'SEP' => 'nomor_sep',
        'NO_SEP' => 'nomor_sep',
        'NOMOR_SEP' => 'nomor_sep',
        'NOSEP' => 'nomor_sep',
        'NOKARTU' => 'nomor_kartu',
        'NO_KARTU' => 'nomor_kartu',
        'NOMOR_KARTU' => 'nomor_kartu',
        'KARTU_BPJS' => 'nomor_kartu',
        'NO_PESERTA' => 'nomor_kartu',
        'NAMA_PASIEN' => 'nama_pasien',
        'NAMA' => 'nama_pasien',
        'PATIENT_NAME' => 'nama_pasien',
        'NM_PASIEN' => 'nama_pasien',
        'BIRTH_DATE' => 'tanggal_lahir',
        'TGL_LAHIR' => 'tanggal_lahir',
        'TANGGAL_LAHIR' => 'tanggal_lahir',
        'DOB' => 'tanggal_lahir',
        'SEX' => 'jenis_kelamin',
        'JENIS_KELAMIN' => 'jenis_kelamin',
        'JK' => 'jenis_kelamin',
        'GENDER' => 'jenis_kelamin',

        // B. Informasi Pelayanan
        'PTD' => 'jenis_pelayanan',
        'JENIS_PELAYANAN' => 'jenis_pelayanan',
        'JNS_PELAYANAN' => 'jenis_pelayanan',
        'TIPE_PELAYANAN' => 'jenis_pelayanan',
        'SERVICE_TYPE' => 'jenis_pelayanan',
        'ADMISSION_DATE' => 'tanggal_masuk',
        'TGL_MASUK' => 'tanggal_masuk',
        'TANGGAL_MASUK' => 'tanggal_masuk',
        'TGL_SEP' => 'tanggal_masuk',
        'DISCHARGE_DATE' => 'tanggal_keluar',
        'TGL_KELUAR' => 'tanggal_keluar',
        'TANGGAL_KELUAR' => 'tanggal_keluar',
        'TGL_PULANG' => 'tanggal_keluar',
        'KELAS_RAWAT' => 'kelas_rawat',
        'KELAS' => 'kelas_rawat',
        'KLS_RAWAT' => 'kelas_rawat',
        'KODE_RS' => 'kode_rs',
        'KD_RS' => 'kode_rs',
        'HOSPITAL_CODE' => 'kode_rs',
        'KODE_FASKES' => 'kode_rs',

        // C. Diagnosis
        'DIAGNOSIS_UTAMA' => 'diagnosis_utama',
        'DIAG_UTAMA' => 'diagnosis_utama',
        'PRIMARY_DIAGNOSIS' => 'diagnosis_utama',
        'DIAGNOSA_UTAMA' => 'diagnosis_utama',
        'DIAGNOSIS_SEKUNDER' => 'diagnosis_sekunder',
        'DIAG_SEKUNDER' => 'diagnosis_sekunder',
        'SECONDARY_DIAGNOSIS' => 'diagnosis_sekunder',
        'DIAGNOSA_SEKUNDER' => 'diagnosis_sekunder',
        'DIAGLIST' => 'kode_icd10',
        'KODE_ICD10' => 'kode_icd10',
        'ICD10' => 'kode_icd10',
        'ICD_10' => 'kode_icd10',
        'DIAG_LIST' => 'kode_icd10',
        'DESKRIPSI_DIAGNOSIS' => 'deskripsi_diagnosis',
        'NAMA_DIAGNOSIS' => 'deskripsi_diagnosis',
        'DESC_DIAGNOSIS' => 'deskripsi_diagnosis',

        // D. Prosedur
        'PROCLIST' => 'kode_icd9cm',
        'KODE_ICD9CM' => 'kode_icd9cm',
        'ICD9CM' => 'kode_icd9cm',
        'ICD9' => 'kode_icd9cm',
        'ICD_9_CM' => 'kode_icd9cm',
        'PROC_LIST' => 'kode_icd9cm',
        'PROSEDUR' => 'kode_icd9cm',
        'DESKRIPSI_PROSEDUR' => 'deskripsi_prosedur',
        'NAMA_PROSEDUR' => 'deskripsi_prosedur',
        'DESC_PROSEDUR' => 'deskripsi_prosedur',

        // E. INA-CBG
        'INACBG' => 'kode_inacbg',
        'KODE_INACBG' => 'kode_inacbg',
        'INA_CBG' => 'kode_inacbg',
        'CBG_CODE' => 'kode_inacbg',
        'DESKRIPSI_INACBG' => 'deskripsi_inacbg',
        'DESC_INACBG' => 'deskripsi_inacbg',
        'NAMA_INACBG' => 'deskripsi_inacbg',
        'SEVERITY_LEVEL' => 'severity_level',
        'SEVERITY' => 'severity_level',
        'TARIF_INACBG' => 'tarif_inacbg',
        'TARIFF_INACBG' => 'tarif_inacbg',
        'TARIF_CBG' => 'tarif_inacbg',
        'TARIF_RS' => 'tarif_rs',
        'TARIFF_RS' => 'tarif_rs',
        'BIAYA_RS' => 'tarif_rs',
        'TOTAL_TARIF' => 'total_tarif',
        'TOTAL_TARIFF' => 'total_tarif',
        'TARIF_TOTAL' => 'total_tarif',

        // F. Status Klaim
        'STATUS_KLAIM' => 'status_klaim',
        'STATUS' => 'status_klaim',
        'CLAIM_STATUS' => 'status_klaim',
        'TANGGAL_PENGAJUAN' => 'tanggal_pengajuan',
        'TGL_PENGAJUAN' => 'tanggal_pengajuan',
        'SUBMIT_DATE' => 'tanggal_pengajuan',
        'TANGGAL_VERIFIKASI' => 'tanggal_verifikasi',
        'TGL_VERIFIKASI' => 'tanggal_verifikasi',
        'VERIFY_DATE' => 'tanggal_verifikasi',
        'NILAI_DISETUJUI' => 'nilai_disetujui',
        'TARIF_DISETUJUI' => 'nilai_disetujui',
        'APPROVED_AMOUNT' => 'nilai_disetujui',
        'NILAI_PENDING' => 'nilai_pending',
        'PENDING_AMOUNT' => 'nilai_pending',
    ];

    /**
     * Extra E-Klaim columns preserved in extra_attributes for audit & Casemix analytics.
     *
     * @var array<string, string>
     */
    private const EXTRA_ATTRIBUTE_KEYS = [
        'MRN' => 'mrn',
        'NO_RM' => 'mrn',
        'DPJP' => 'dpjp',
        'LOS' => 'los',
        'KELAS_RS' => 'kelas_rs',
        'KODE_TARIF' => 'kode_tarif',
        'DISCHARGE_STATUS' => 'discharge_status',
        'BIRTH_WEIGHT' => 'birth_weight',
        'UMUR_TAHUN' => 'umur_tahun',
        'UMUR_HARI' => 'umur_hari',
        'PAYOR_ID' => 'payor_id',
        'CODER_ID' => 'coder_id',
        'VERSI_INACBG' => 'versi_inacbg',
        'VERSI_GROUPER' => 'versi_grouper',
        'ICU_INDIKATOR' => 'icu_indikator',
        'ICU_LOS' => 'icu_los',
        'VENT_HOUR' => 'vent_hour',
        'C1' => 'c1',
        'C2' => 'c2_raw',
        'C3' => 'c3',
        'C4' => 'c4',
    ];

    /**
     * @return array<int, string>
     */
    public static function allTargetFieldKeys(): array
    {
        $keys = [];
        foreach (self::TARGET_FIELDS as $fields) {
            foreach (array_keys($fields) as $key) {
                $keys[] = $key;
            }
        }
        return $keys;
    }

    /**
     * Suggest automatic source_column -> target_field mappings from detected header columns.
     *
     * @param  array<int, string>  $headers
     * @param  array<string, string>  $explicitMappings  ['SOURCE_COL' => 'target_field']
     * @return array<string, string>  ['SOURCE_COL' => 'target_field']
     */
    public function resolveColumnMappings(array $headers, array $explicitMappings = []): array
    {
        $resolved = [];

        foreach ($headers as $index => $header) {
            $colKey = trim($header) !== '' ? trim($header) : 'COL_' . ($index + 1);

            if (isset($explicitMappings[$colKey]) && $explicitMappings[$colKey] !== '') {
                $resolved[$colKey] = $explicitMappings[$colKey];
                continue;
            }

            $colIndexKey = 'COL_' . ($index + 1);
            if (isset($explicitMappings[$colIndexKey]) && $explicitMappings[$colIndexKey] !== '') {
                $resolved[$colKey] = $explicitMappings[$colIndexKey];
                continue;
            }

            $normalized = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', $colKey) ?? '');
            if (isset(self::AUTO_ALIASES[$normalized])) {
                $resolved[$colKey] = self::AUTO_ALIASES[$normalized];
            }
        }

        return $resolved;
    }

    /**
     * Split a raw line into indexed or associative columns depending on format.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array{name: string, start: int, length: int}>  $fixedWidthSpecs
     * @return array{columns: array<string, string>, raw_list: array<int, string>, record_type: string}
     */
    public function extractColumnsFromLine(
        string $line,
        string $format,
        ?string $delimiter,
        bool $isCsvQuoted,
        array $headers,
        array $fixedWidthSpecs = []
    ): array {
        $rawList = [];

        if ($format === TxtFormatDetector::FORMAT_FIXED_WIDTH && count($fixedWidthSpecs) > 0) {
            $assoc = [];
            foreach ($fixedWidthSpecs as $idx => $spec) {
                $val = trim(mb_substr($line, (int) $spec['start'], (int) $spec['length'], 'UTF-8'));
                $colName = $headers[$idx] ?? $spec['name'] ?? ('COL_' . ($idx + 1));
                $assoc[$colName] = $val;
                $rawList[] = $val;
            }

            return [
                'columns' => $assoc,
                'raw_list' => $rawList,
                'record_type' => 'CLAIM',
            ];
        }

        $parts = $delimiter !== null
            ? ($isCsvQuoted
                ? array_map(fn (?string $v): string => trim((string) $v), str_getcsv($line, $delimiter, '"', '\\'))
                : array_map(fn (string $v): string => trim($v), explode($delimiter, $line)))
            : [trim($line)];

        $rawList = $parts;
        $recordType = 'CLAIM';

        if ($format === TxtFormatDetector::FORMAT_MULTI_RECORD && count($parts) > 0) {
            $recordType = strtoupper(trim($parts[0])) ?: 'UNKNOWN';
        }

        $assoc = [];
        $count = max(count($headers), count($parts));
        for ($i = 0; $i < $count; $i++) {
            $key = $headers[$i] ?? ('COL_' . ($i + 1));
            $assoc[$key] = $parts[$i] ?? '';
        }

        return [
            'columns' => $assoc,
            'raw_list' => $rawList,
            'record_type' => $recordType,
        ];
    }

    /**
     * Map extracted columns to raw canonical slots and extra audit attributes.
     * Only slots present in the source columns are marked in present_source_fields.
     *
     * @param  array<string, string>  $columns
     * @param  array<string, string>  $columnMappings  ['SOURCE_COL' => 'target_field']
     * @return array{
     *   mapped: array<string, mixed>,
     *   present_source_fields: array<int, string>,
     *   extra_attributes: array<string, mixed>
     * }
     */
    public function mapColumnsToClaimSlots(array $columns, array $columnMappings, string $recordType = 'CLAIM'): array
    {
        $mapped = [];
        $present = [];
        $extra = [];

        // Support multi-record positional mapping if no explicit mapping was supplied
        if ($recordType !== 'CLAIM' && empty($columnMappings)) {
            return $this->mapDefaultMultiRecordLine($columns, $recordType);
        }

        foreach ($columns as $sourceCol => $value) {
            $targetField = $columnMappings[$sourceCol] ?? null;

            if ($targetField !== null && $targetField !== '') {
                $present[] = $targetField;
                if (isset($mapped[$targetField]) && $mapped[$targetField] !== '' && $value !== '') {
                    // Concatenate if two source columns map to same list field (e.g. multiple ICD codes)
                    $mapped[$targetField] = $mapped[$targetField] . ';' . $value;
                } else {
                    $mapped[$targetField] = $value;
                }
            }

            $normalizedKey = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', $sourceCol) ?? '');
            if (isset(self::EXTRA_ATTRIBUTE_KEYS[$normalizedKey])) {
                $extraKey = self::EXTRA_ATTRIBUTE_KEYS[$normalizedKey];
                $extra[$extraKey] = $value;

                if ($normalizedKey === 'C2' && $value !== '') {
                    $c2Parsed = $this->parseEklaimC2Payload($value);
                    if ($c2Parsed !== null) {
                        $extra['c2_parsed'] = $c2Parsed;
                    }
                }
            }
        }

        // E-Klaim specific: DIAGLIST -> diagnosis_utama + diagnosis_sekunder if not separately mapped
        if (in_array('kode_icd10', $present, true)) {
            if (!in_array('diagnosis_utama', $present, true)) {
                $present[] = 'diagnosis_utama';
            }
            if (!in_array('diagnosis_sekunder', $present, true)) {
                $present[] = 'diagnosis_sekunder';
            }
        }

        // If diagnosis_utama / diagnosis_sekunder mapped without kode_icd10, also populate kode_icd10
        if ((in_array('diagnosis_utama', $present, true) || in_array('diagnosis_sekunder', $present, true)) && !in_array('kode_icd10', $present, true)) {
            $present[] = 'kode_icd10';
        }

        // If kode_inacbg is present with severity suffix (e.g., Q-5-44-0 or K-4-17-I) and severity_level wasn't explicitly mapped
        if (in_array('kode_inacbg', $present, true) && !in_array('severity_level', $present, true)) {
            $present[] = 'severity_level';
        }

        return [
            'mapped' => $mapped,
            'present_source_fields' => array_values(array_unique($present)),
            'extra_attributes' => $extra,
        ];
    }

    /**
     * Built-in convention for standard multi-record TXT (H/CLM/01, D/DGN/02, P/PRC/03, C/TRM/04).
     *
     * @param  array<string, string>  $columns
     * @return array{mapped: array<string, mixed>, present_source_fields: array<int, string>, extra_attributes: array<string, mixed>}
     */
    private function mapDefaultMultiRecordLine(array $columns, string $recordType): array
    {
        $vals = array_values($columns);
        $mapped = [];
        $present = [];
        $extra = ['record_type' => $recordType];

        // Typical multi-record format:
        // H|SEP|NOKARTU|NAMA_PASIEN|TGL_LAHIR|JK|JENIS_PELAYANAN|TGL_MASUK|TGL_KELUAR|KELAS|KODE_RS
        // D|SEP|KODE_ICD10|DESKRIPSI_DIAGNOSIS|TIPE(UTAMA/SEKUNDER)
        // P|SEP|KODE_ICD9CM|DESKRIPSI_PROSEDUR
        // C|SEP|KODE_INACBG|DESKRIPSI_INACBG|SEVERITY|TARIF_INACBG|TARIF_RS|TOTAL_TARIF|STATUS_KLAIM|NILAI_DISETUJUI|NILAI_PENDING
        $assign = function (string $field, ?string $val) use (&$mapped, &$present): void {
            if ($val === null) {
                return;
            }
            $mapped[$field] = $val;
            $present[] = $field;
        };

        if (in_array($recordType, ['H', 'HDR', 'CLM', '01'], true)) {
            $assign('nomor_sep', $vals[1] ?? null);
            $assign('nomor_kartu', $vals[2] ?? null);
            $assign('nama_pasien', $vals[3] ?? null);
            $assign('tanggal_lahir', $vals[4] ?? null);
            $assign('jenis_kelamin', $vals[5] ?? null);
            $assign('jenis_pelayanan', $vals[6] ?? null);
            $assign('tanggal_masuk', $vals[7] ?? null);
            $assign('tanggal_keluar', $vals[8] ?? null);
            $assign('kelas_rawat', $vals[9] ?? null);
            $assign('kode_rs', $vals[10] ?? null);
        } elseif (in_array($recordType, ['D', 'DGN', '02'], true)) {
            $assign('nomor_sep', $vals[1] ?? null);
            $diagType = strtoupper(trim((string) ($vals[4] ?? '')));
            if ($diagType === 'SEKUNDER' || $diagType === 'SECONDARY' || $diagType === '2') {
                $assign('diagnosis_sekunder', $vals[2] ?? null);
            } else {
                $assign('diagnosis_utama', $vals[2] ?? null);
            }
            $assign('kode_icd10', $vals[2] ?? null);
            $assign('deskripsi_diagnosis', $vals[3] ?? null);
        } elseif (in_array($recordType, ['P', 'PRC', '03'], true)) {
            $assign('nomor_sep', $vals[1] ?? null);
            $assign('kode_icd9cm', $vals[2] ?? null);
            $assign('deskripsi_prosedur', $vals[3] ?? null);
        } elseif (in_array($recordType, ['C', 'I', 'T', 'TRM', '04'], true)) {
            $assign('nomor_sep', $vals[1] ?? null);
            $assign('kode_inacbg', $vals[2] ?? null);
            $assign('deskripsi_inacbg', $vals[3] ?? null);
            $assign('severity_level', $vals[4] ?? null);
            $assign('tarif_inacbg', $vals[5] ?? null);
            $assign('tarif_rs', $vals[6] ?? null);
            $assign('total_tarif', $vals[7] ?? null);
            $assign('status_klaim', $vals[8] ?? null);
            $assign('nilai_disetujui', $vals[9] ?? null);
            $assign('nilai_pending', $vals[10] ?? null);
        }

        return [
            'mapped' => $mapped,
            'present_source_fields' => array_values(array_unique($present)),
            'extra_attributes' => $extra,
        ];
    }

    /**
     * Parse E-Klaim C2 payload (`#` segments + embedded JSON containing billing_group and idrg).
     *
     * @return ?array<string, mixed>
     */
    private function parseEklaimC2Payload(string $c2): ?array
    {
        $jsonStart = strpos($c2, '{');
        if ($jsonStart === false) {
            return null;
        }

        $metaPart = substr($c2, 0, $jsonStart);
        $jsonPart = substr($c2, $jsonStart);
        $decoded = json_decode($jsonPart, true);

        if (!is_array($decoded)) {
            return null;
        }

        $metaSegments = array_values(array_filter(
            explode('#', rtrim($metaPart, '#')),
            fn (string $s): bool => $s !== ''
        ));

        return [
            'meta_segments' => $metaSegments,
            'billing_group' => $decoded['billing_group'] ?? null,
            'selisih_biaya' => $decoded['selisih_biaya'] ?? null,
            'idrg' => $decoded['idrg'] ?? null,
            'total_tarif_rs_c2' => $decoded['total_tarif_rs'] ?? null,
        ];
    }
}
