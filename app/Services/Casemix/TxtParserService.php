<?php

namespace App\Services\Casemix;

use App\Enums\AuditAction;
use App\Jobs\ProcessCasemixTxtImportJob;
use App\Models\CasemixClaim;
use App\Models\CasemixClaimAnalysis;
use App\Models\CasemixClaimRawData;
use App\Models\CasemixColumnMapping;
use App\Models\CasemixImport;
use App\Models\CasemixImportRecord;
use App\Models\CasemixParserProfile;
use App\Models\CasemixParsingError;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TxtParserService
{
    public const ALLOWED_EXTENSIONS = ['txt', 'csv', 'tsv', 'dat'];
    public const MAX_FILE_SIZE_BYTES = 52428800; // 50 MB
    public const PREVIEW_SAMPLE_LINES = 50;

    public function __construct(
        private readonly TxtEncodingDetector $encodingDetector,
        private readonly TxtDelimiterDetector $delimiterDetector,
        private readonly TxtFormatDetector $formatDetector,
        private readonly TxtRecordMapper $recordMapper,
        private readonly ClaimDataNormalizer $normalizer,
        private readonly ClaimDataValidator $validator,
        private readonly ClaimAnalysisService $analysisService
    ) {
    }

    /**
     * Step 1-10: Validate uploaded file, store privately, compute checksum, detect encoding/delimiter/format,
     * and create CasemixImport ready for preview & mapping or queued parsing.
     */
    public function ingestUploadedFile(UploadedFile $file, ?User $uploader = null, ?int $profileId = null): CasemixImport
    {
        $this->validateUpload($file);

        $realPath = $file->getRealPath();
        if ($realPath === false || !is_file($realPath)) {
            throw ValidationException::withMessages(['txt_file' => 'File upload tidak valid atau tidak ditemukan.']);
        }

        $checksum = hash_file('sha256', $realPath);
        if ($checksum === false) {
            throw ValidationException::withMessages(['txt_file' => 'Gagal menghitung checksum SHA-256 file.']);
        }

        $existing = CasemixImport::query()->where('checksum', $checksum)->first();
        if ($existing) {
            throw ValidationException::withMessages([
                'txt_file' => "File identik sudah pernah diunggah sebelumnya (Kode Import: {$existing->import_code}, file: {$existing->original_filename}).",
            ]);
        }

        $disk = 'local';
        $ext = strtolower($file->getClientOriginalExtension() ?: 'txt');
        $storedName = date('Ymd_His') . '_' . Str::random(10) . '.' . $ext;
        $storedPath = $file->storeAs('casemix_imports', $storedName, $disk);

        if ($storedPath === false) {
            throw new \RuntimeException('Gagal menyimpan file TXT ke private storage.');
        }

        return $this->registerStoredFile(
            storedPath: $storedPath,
            disk: $disk,
            originalFilename: $file->getClientOriginalName(),
            mimeType: (string) $file->getClientMimeType(),
            extension: $ext,
            fileSize: (int) $file->getSize(),
            checksum: $checksum,
            uploader: $uploader,
            profileId: $profileId
        );
    }

    /**
     * Ingest an already-stored/local TXT file path (useful for CLI/testing) by copying into private storage.
     */
    public function ingestLocalPath(string $sourcePath, ?string $originalName = null, ?User $uploader = null, ?int $profileId = null): CasemixImport
    {
        if (!is_file($sourcePath)) {
            throw new \RuntimeException("File tidak ditemukan: {$sourcePath}");
        }

        $checksum = hash_file('sha256', $sourcePath);
        $existing = CasemixImport::query()->where('checksum', $checksum)->first();
        if ($existing) {
            throw ValidationException::withMessages([
                'txt_file' => "File identik sudah pernah diimpor (Kode Import: {$existing->import_code}).",
            ]);
        }

        $disk = 'local';
        $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'txt');
        $storedPath = 'casemix_imports/' . date('Ymd_His') . '_' . Str::random(10) . '.' . $ext;
        $stream = fopen($sourcePath, 'rb');
        if ($stream === false) {
            throw new \RuntimeException("Tidak dapat membaca file: {$sourcePath}");
        }
        try {
            Storage::disk($disk)->put($storedPath, $stream);
        } finally {
            fclose($stream);
        }

        return $this->registerStoredFile(
            storedPath: $storedPath,
            disk: $disk,
            originalFilename: $originalName ?? basename($sourcePath),
            mimeType: 'text/plain',
            extension: $ext,
            fileSize: (int) filesize($sourcePath),
            checksum: (string) $checksum,
            uploader: $uploader,
            profileId: $profileId
        );
    }

    /**
     * Save manual column mappings for an import and optionally persist a reusable Parser Profile.
     *
     * @param  array<string, string>  $mappings  ['SOURCE_COL' => 'target_field']
     * @param  array<string, mixed>  $options
     */
    public function applyManualMapping(
        CasemixImport $import,
        array $mappings,
        bool $saveAsProfile = false,
        ?string $profileName = null,
        ?string $customDelimiter = null,
        ?bool $hasHeader = null,
        ?User $actor = null
    ): CasemixImport {
        $meta = $import->detection_meta ?? [];
        $cleanMappings = array_filter($mappings, fn ($v): bool => is_string($v) && trim($v) !== '');

        if ($customDelimiter !== null && $customDelimiter !== '') {
            $delimiter = $customDelimiter === '\t' ? "\t" : $customDelimiter;
            $import->delimiter = $delimiter;
            $meta['delimiter_label'] = TxtDelimiterDetector::labelFor($delimiter);
            $sampleLines = $this->readPreviewLines($import, self::PREVIEW_SAMPLE_LINES);
            $firstCols = $this->delimiterDetector->splitLine(
                $sampleLines[0] ?? '',
                $delimiter,
                (bool) ($meta['is_csv_quoted'] ?? false)
            );
            $effectiveHasHeader = $hasHeader ?? $import->has_header;
            $import->has_header = $effectiveHasHeader;
            $import->header_columns = $effectiveHasHeader
                ? $firstCols
                : array_map(fn (int $i): string => 'COL_' . ($i + 1), array_keys($firstCols));

            if (($import->detected_format ?? TxtFormatDetector::FORMAT_UNKNOWN) === TxtFormatDetector::FORMAT_UNKNOWN) {
                $import->detected_format = $effectiveHasHeader
                    ? TxtFormatDetector::FORMAT_DELIMITED_WITH_HEADER
                    : TxtFormatDetector::FORMAT_DELIMITED_NO_HEADER;
            }
        } elseif ($hasHeader !== null && $hasHeader !== $import->has_header) {
            $import->has_header = $hasHeader;
            $sampleLines = $this->readPreviewLines($import, 5);
            if (count($sampleLines) > 0 && $import->delimiter !== null) {
                $firstCols = $this->delimiterDetector->splitLine(
                    $sampleLines[0],
                    $import->delimiter,
                    (bool) ($meta['is_csv_quoted'] ?? false)
                );
                $import->header_columns = $hasHeader
                    ? $firstCols
                    : array_map(fn (int $i): string => 'COL_' . ($i + 1), array_keys($firstCols));
            }
        }

        $meta['manual_mappings'] = $cleanMappings;

        if ($saveAsProfile && $profileName !== null && trim($profileName) !== '') {
            $profile = CasemixParserProfile::query()->create([
                'name' => trim($profileName),
                'code' => Str::slug($profileName, '_') . '_' . Str::lower(Str::random(5)),
                'format_type' => $import->detected_format ?: TxtFormatDetector::FORMAT_DELIMITED_WITH_HEADER,
                'file_version' => $import->detected_version,
                'encoding' => $import->encoding ?: TxtEncodingDetector::UTF8,
                'delimiter' => $import->delimiter,
                'has_header' => (bool) $import->has_header,
                'enclosure' => !empty($meta['is_csv_quoted']) ? '"' : null,
                'header_signature' => $import->has_header ? ($import->header_columns ?? []) : null,
                'fixed_width_specs' => $meta['fixed_width_specs'] ?? null,
                'is_system' => false,
                'is_active' => true,
                'created_by' => $actor?->id,
            ]);

            $order = 0;
            $headers = $import->header_columns ?? [];
            foreach ($cleanMappings as $sourceCol => $targetField) {
                $idx = array_search($sourceCol, $headers, true);
                CasemixColumnMapping::query()->create([
                    'profile_id' => $profile->id,
                    'source_column' => $sourceCol,
                    'source_index' => $idx === false ? null : (int) $idx,
                    'record_type' => 'CLAIM',
                    'target_field' => $targetField,
                    'sort_order' => $order++,
                ]);
            }

            $import->profile_id = $profile->id;
        }

        $import->detection_meta = $meta;
        if (count($cleanMappings) > 0 && $import->detected_format !== TxtFormatDetector::FORMAT_EKLAIM_ENCRYPTED) {
            $import->status = 'preview_ready';
            $import->error_message = null;
        }
        $import->save();

        return $import->fresh();
    }

    /**
     * Dispatch import parsing onto Laravel Queue (or run synchronously if $runSync is true).
     */
    public function dispatchProcessing(CasemixImport $import, bool $runSync = false): CasemixImport
    {
        if ($import->detected_format === TxtFormatDetector::FORMAT_EKLAIM_ENCRYPTED) {
            throw ValidationException::withMessages([
                'import' => $import->error_message ?: 'File TXT terenkripsi tidak dapat diparsing langsung.',
            ]);
        }

        if ($import->detected_format === TxtFormatDetector::FORMAT_UNKNOWN && empty($import->detection_meta['manual_mappings'])) {
            throw ValidationException::withMessages([
                'import' => 'Format TXT tidak dikenali. Lakukan mapping kolom manual terlebih dahulu sebelum memproses.',
            ]);
        }

        $import->update([
            'status' => 'queued',
            'error_message' => null,
        ]);

        if ($runSync || config('queue.default') === 'sync') {
            ProcessCasemixTxtImportJob::dispatchSync($import->id);
        } else {
            ProcessCasemixTxtImportJob::dispatch($import->id);
        }

        return $import->fresh();
    }

    /**
     * Build paginated preview dataset + summary estimates before permanent DB persistence.
     *
     * @return array{
     *   raw_lines: array<int, string>,
     *   headers: array<int, string>,
     *   mappings: array<string, string>,
     *   paginator: LengthAwarePaginator,
     *   stats: array<string, int>
     * }
     */
    public function buildPreviewData(CasemixImport $import, int $page = 1, int $perPage = 15): array
    {
        $rawLines = $this->readPreviewLines($import, self::PREVIEW_SAMPLE_LINES);
        $meta = $import->detection_meta ?? [];
        $headers = $import->header_columns ?? [];
        $format = (string) ($import->detected_format ?? TxtFormatDetector::FORMAT_UNKNOWN);
        $delimiter = $import->delimiter;
        $isCsvQuoted = (bool) ($meta['is_csv_quoted'] ?? false);
        $fixedWidthSpecs = $meta['fixed_width_specs'] ?? [];

        $mappings = $this->getEffectiveMappings($import, $headers);
        $dataLines = $import->has_header && count($rawLines) > 0 ? array_slice($rawLines, 1) : $rawLines;

        $previewRows = [];
        $validSample = 0;
        $invalidSample = 0;
        $seenSeps = [];
        $rowNumStart = $import->has_header ? 2 : 1;

        foreach ($dataLines as $idx => $line) {
            if (trim($line) === '') {
                continue;
            }

            if ($format === TxtFormatDetector::FORMAT_UNKNOWN && empty($mappings)) {
                $previewRows[] = [
                    'row_number' => $rowNumStart + $idx,
                    'raw_line' => $line,
                    'columns' => ['RAW' => $line],
                    'normalized' => [],
                    'status' => 'ERROR',
                    'issues' => [['message' => 'Format tidak dikenali / belum dimapping']],
                ];
                $invalidSample++;
                continue;
            }

            $extracted = $this->recordMapper->extractColumnsFromLine(
                $line,
                $format,
                $delimiter,
                $isCsvQuoted,
                $headers,
                $fixedWidthSpecs
            );

            $mappedResult = $this->recordMapper->mapColumnsToClaimSlots(
                $extracted['columns'],
                $mappings,
                $extracted['record_type']
            );

            $normResult = $this->normalizer->normalize(
                $mappedResult['mapped'],
                $mappedResult['present_source_fields']
            );

            $valResult = $this->validator->validate(
                $normResult['normalized'],
                $normResult['present_fields'],
                $normResult['date_errors'],
                $seenSeps,
                [],
                $mappedResult['extra_attributes']
            );

            $sep = $normResult['normalized']['nomor_sep'] ?? null;
            if ($sep !== null && $sep !== '' && !isset($seenSeps[$sep])) {
                $seenSeps[$sep] = [
                    'row' => $rowNumStart + $idx,
                    'nomor_kartu' => $normResult['normalized']['nomor_kartu'] ?? null,
                    'nama_pasien' => $normResult['normalized']['nama_pasien'] ?? null,
                    'tanggal_masuk' => $normResult['normalized']['tanggal_masuk'] ?? null,
                ];
            }

            if ($valResult['status'] === ClaimDataValidator::STATUS_ERROR) {
                $invalidSample++;
            } else {
                $validSample++;
            }

            $previewRows[] = [
                'row_number' => $rowNumStart + $idx,
                'record_type' => $extracted['record_type'],
                'raw_line' => $line,
                'columns' => $extracted['columns'],
                'normalized' => $normResult['normalized'],
                'present_fields' => $normResult['present_fields'],
                'status' => $valResult['status'],
                'issues' => $valResult['issues'],
            ];
        }

        $totalSampleRecords = count($previewRows);
        $offset = max(0, ($page - 1) * $perPage);
        $slice = array_slice($previewRows, $offset, $perPage);
        $paginator = new LengthAwarePaginator(
            $slice,
            $totalSampleRecords,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        $estimatedDataRecords = max(0, $import->total_lines - ($import->has_header && $import->total_lines > 0 ? 1 : 0));

        return [
            'raw_lines' => $rawLines,
            'headers' => $headers,
            'mappings' => $mappings,
            'paginator' => $paginator,
            'stats' => [
                'sample_records' => $totalSampleRecords,
                'sample_valid' => $validSample,
                'sample_invalid' => $invalidSample,
                'sample_claims' => count($seenSeps) > 0 ? count($seenSeps) : $totalSampleRecords,
                'estimated_total_records' => $estimatedDataRecords,
            ],
        ];
    }

    /**
     * Step 11-16: Stream-parse the TXT file line by line in chunks, normalize, validate,
     * persist valid/warning/error records + raw data + claims + AI Casemix analysis.
     */
    public function processImport(CasemixImport $import, int $chunkSize = 250): CasemixImport
    {
        $fullPath = Storage::disk($import->storage_disk)->path($import->stored_path);
        if (!is_file($fullPath)) {
            $import->update([
                'status' => 'failed',
                'error_message' => 'File sumber TXT tidak ditemukan di private storage.',
            ]);
            return $import->fresh();
        }

        $format = (string) ($import->detected_format ?? TxtFormatDetector::FORMAT_UNKNOWN);
        if ($format === TxtFormatDetector::FORMAT_EKLAIM_ENCRYPTED) {
            $import->update(['status' => 'failed']);
            return $import->fresh();
        }

        $meta = $import->detection_meta ?? [];
        $headers = $import->header_columns ?? [];
        $mappings = $this->getEffectiveMappings($import, $headers);

        if ($format === TxtFormatDetector::FORMAT_UNKNOWN && empty($mappings)) {
            $import->update([
                'status' => 'needs_mapping',
                'error_message' => 'Format file tidak dikenali. Silakan lakukan mapping kolom manual.',
            ]);
            return $import->fresh();
        }

        // Clear any prior run data if re-processing
        DB::transaction(function () use ($import): void {
            $import->analyses()->delete();
            $import->claims()->delete();
            $import->parsingErrors()->delete();
            $import->rawData()->delete();
            $import->records()->delete();
        });

        $import->update([
            'status' => 'processing',
            'started_at' => Carbon::now(),
            'processed_records' => 0,
            'valid_count' => 0,
            'warning_count' => 0,
            'error_count' => 0,
            'identified_claims_count' => 0,
            'error_message' => null,
        ]);

        $delimiter = $import->delimiter;
        $isCsvQuoted = (bool) ($meta['is_csv_quoted'] ?? false);
        $fixedWidthSpecs = $meta['fixed_width_specs'] ?? [];
        $encoding = (string) ($import->encoding ?: TxtEncodingDetector::UTF8);

        $existingSepsInDb = CasemixClaim::query()
            ->where('casemix_import_id', '!=', $import->id)
            ->whereNotNull('nomor_sep')
            ->pluck('nomor_sep')
            ->flip()
            ->map(fn (): bool => true)
            ->all();

        $seenSepsInFile = [];
        $multiRecordGroups = [];
        $totalDataRecords = 0;
        $validCount = 0;
        $warningCount = 0;
        $errorCount = 0;

        $handle = fopen($fullPath, 'rb');
        if ($handle === false) {
            $import->update(['status' => 'failed', 'error_message' => 'Gagal membuka stream file TXT.']);
            return $import->fresh();
        }

        try {
            $lineNumber = 0;
            $chunk = [];

            while (($rawLine = fgets($handle)) !== false) {
                $lineNumber++;
                $utf8Line = rtrim($this->encodingDetector->convertToUtf8($rawLine, $encoding), "\r\n");

                if ($lineNumber === 1 && $import->has_header) {
                    continue;
                }

                if (trim($utf8Line) === '') {
                    continue;
                }

                $totalDataRecords++;
                $chunk[] = [
                    'row_number' => $lineNumber,
                    'raw_line' => $utf8Line,
                ];

                if (count($chunk) >= $chunkSize) {
                    $this->persistChunk(
                        $import,
                        $chunk,
                        $format,
                        $delimiter,
                        $isCsvQuoted,
                        $headers,
                        $fixedWidthSpecs,
                        $mappings,
                        $seenSepsInFile,
                        $existingSepsInDb,
                        $multiRecordGroups,
                        $validCount,
                        $warningCount,
                        $errorCount
                    );
                    $chunk = [];

                    $import->update([
                        'processed_records' => $totalDataRecords,
                        'valid_count' => $validCount,
                        'warning_count' => $warningCount,
                        'error_count' => $errorCount,
                    ]);
                }
            }

            if (count($chunk) > 0) {
                $this->persistChunk(
                    $import,
                    $chunk,
                    $format,
                    $delimiter,
                    $isCsvQuoted,
                    $headers,
                    $fixedWidthSpecs,
                    $mappings,
                    $seenSepsInFile,
                    $existingSepsInDb,
                    $multiRecordGroups,
                    $validCount,
                    $warningCount,
                    $errorCount
                );
            }

            if ($format === TxtFormatDetector::FORMAT_MULTI_RECORD && count($multiRecordGroups) > 0) {
                $this->finalizeMultiRecordClaims($import, $multiRecordGroups, $existingSepsInDb, $validCount, $warningCount, $errorCount);
            }
        } catch (\Throwable $e) {
            $import->update([
                'status' => 'failed',
                'error_message' => 'Terjadi kesalahan saat memproses file: ' . $e->getMessage(),
                'completed_at' => Carbon::now(),
            ]);
            throw $e;
        } finally {
            fclose($handle);
        }

        if ($totalDataRecords === 0) {
            CasemixParsingError::query()->create([
                'casemix_import_id' => $import->id,
                'row_number' => null,
                'severity' => ClaimDataValidator::STATUS_ERROR,
                'error_code' => 'EMPTY_DATA_ROWS',
                'message' => 'File tidak memiliki baris data klaim untuk diproses.',
            ]);
            $errorCount++;
        }

        $claimsCount = CasemixClaim::query()->where('casemix_import_id', $import->id)->count();
        $finalStatus = $errorCount > 0 ? 'completed_with_errors' : 'completed';

        $summaryReport = $this->buildSummaryReport($import, $totalDataRecords, $claimsCount, $validCount, $warningCount, $errorCount);

        $import->update([
            'status' => $finalStatus,
            'total_records' => $totalDataRecords,
            'processed_records' => $totalDataRecords,
            'identified_claims_count' => $claimsCount,
            'valid_count' => $validCount,
            'warning_count' => $warningCount,
            'error_count' => $errorCount,
            'summary_report' => $summaryReport,
            'completed_at' => Carbon::now(),
        ]);

        AuditService::log(
            AuditAction::CREATE,
            'casemix_parser',
            "Selesai parsing file {$import->original_filename} ({$import->import_code}): {$validCount} valid, {$warningCount} warning, {$errorCount} error.",
            $import
        );

        return $import->fresh();
    }

    /**
     * @param  array<int, array{row_number: int, raw_line: string}>  $chunk
     * @param  array<int, string>  $headers
     * @param  array<int, array{name: string, start: int, length: int}>  $fixedWidthSpecs
     * @param  array<string, string>  $mappings
     * @param  array<string, array{row: int, nomor_kartu: ?string, nama_pasien: ?string, tanggal_masuk: ?string}>  $seenSepsInFile
     * @param  array<string, bool>  $existingSepsInDb
     * @param  array<string, array<string, mixed>>  $multiRecordGroups
     */
    private function persistChunk(
        CasemixImport $import,
        array $chunk,
        string $format,
        ?string $delimiter,
        bool $isCsvQuoted,
        array $headers,
        array $fixedWidthSpecs,
        array $mappings,
        array &$seenSepsInFile,
        array $existingSepsInDb,
        array &$multiRecordGroups,
        int &$validCount,
        int &$warningCount,
        int &$errorCount
    ): void {
        DB::transaction(function () use (
            $import,
            $chunk,
            $format,
            $delimiter,
            $isCsvQuoted,
            $headers,
            $fixedWidthSpecs,
            $mappings,
            &$seenSepsInFile,
            $existingSepsInDb,
            &$multiRecordGroups,
            &$validCount,
            &$warningCount,
            &$errorCount
        ): void {
            foreach ($chunk as $item) {
                $rowNumber = $item['row_number'];
                $rawLine = $item['raw_line'];

                $extracted = $this->recordMapper->extractColumnsFromLine(
                    $rawLine,
                    $format,
                    $delimiter,
                    $isCsvQuoted,
                    $headers,
                    $fixedWidthSpecs
                );

                // Detect structural column count corruption in delimited files
                $columnMismatchIssue = null;
                if (
                    $delimiter !== null
                    && $format !== TxtFormatDetector::FORMAT_MULTI_RECORD
                    && count($headers) > 1
                    && count($extracted['raw_list']) < max(2, (int) floor(count($headers) * 0.5))
                ) {
                    $columnMismatchIssue = [
                        'severity' => ClaimDataValidator::STATUS_ERROR,
                        'error_code' => 'CORRUPT_ROW_COLUMN_COUNT',
                        'field_name' => null,
                        'source_value' => (string) count($extracted['raw_list']),
                        'message' => 'Jumlah kolom baris (' . count($extracted['raw_list']) . ') jauh di bawah ekspektasi header (' . count($headers) . ' kolom). Kemungkinan baris rusak/terpotong.',
                        'context' => ['expected_cols' => count($headers), 'actual_cols' => count($extracted['raw_list'])],
                    ];
                }

                $mappedResult = $this->recordMapper->mapColumnsToClaimSlots(
                    $extracted['columns'],
                    $mappings,
                    $extracted['record_type']
                );

                $normResult = $this->normalizer->normalize(
                    $mappedResult['mapped'],
                    $mappedResult['present_source_fields']
                );

                $normalized = $normResult['normalized'];
                $presentFields = $normResult['present_fields'];
                $sep = $normalized['nomor_sep'] ?? null;

                // If Multi-Record format, defer consolidated claim creation to finalizeMultiRecordClaims
                if ($format === TxtFormatDetector::FORMAT_MULTI_RECORD) {
                    $groupKey = $sep ?: ('ROW_' . $rowNumber);
                    $record = CasemixImportRecord::query()->create([
                        'casemix_import_id' => $import->id,
                        'row_number' => $rowNumber,
                        'record_type' => $extracted['record_type'],
                        'claim_key' => $sep,
                        'validation_status' => ClaimDataValidator::STATUS_VALID,
                        'raw_columns' => $extracted['columns'],
                        'normalized_data' => $normalized,
                        'present_fields' => $presentFields,
                        'validation_messages' => [],
                    ]);

                    CasemixClaimRawData::query()->create([
                        'casemix_import_id' => $import->id,
                        'casemix_import_record_id' => $record->id,
                        'row_number' => $rowNumber,
                        'raw_line' => $rawLine,
                        'raw_payload' => [
                            'columns' => $extracted['columns'],
                            'extra_attributes' => $mappedResult['extra_attributes'],
                        ],
                        'line_checksum' => hash('sha256', $rawLine),
                    ]);

                    if (!isset($multiRecordGroups[$groupKey])) {
                        $multiRecordGroups[$groupKey] = [
                            'has_header' => false,
                            'primary_record' => $record,
                            'records' => [],
                            'normalized' => array_fill_keys(TxtRecordMapper::allTargetFieldKeys(), null),
                            'present_fields' => [],
                            'date_errors' => [],
                            'raw_values' => [],
                            'extra_attributes' => [],
                        ];
                    }

                    $multiRecordGroups[$groupKey]['records'][] = $record;
                    if (in_array($extracted['record_type'], ['H', 'HDR', 'CLM', '01'], true)) {
                        $multiRecordGroups[$groupKey]['has_header'] = true;
                        $multiRecordGroups[$groupKey]['primary_record'] = $record;
                    }

                    $this->mergeIntoMultiRecordGroup($multiRecordGroups[$groupKey], $normalized, $presentFields, $normResult['date_errors'], $normResult['raw_values'], $mappedResult['extra_attributes']);
                    continue;
                }

                $valResult = $this->validator->validate(
                    $normalized,
                    $presentFields,
                    $normResult['date_errors'],
                    $seenSepsInFile,
                    $existingSepsInDb,
                    $mappedResult['extra_attributes']
                );

                $issues = $valResult['issues'];
                $status = $valResult['status'];
                if ($columnMismatchIssue !== null) {
                    array_unshift($issues, $columnMismatchIssue);
                    $status = ClaimDataValidator::STATUS_ERROR;
                }

                if ($sep !== null && $sep !== '' && !isset($seenSepsInFile[$sep])) {
                    $seenSepsInFile[$sep] = [
                        'row' => $rowNumber,
                        'nomor_kartu' => $normalized['nomor_kartu'] ?? null,
                        'nama_pasien' => $normalized['nama_pasien'] ?? null,
                        'tanggal_masuk' => $normalized['tanggal_masuk'] ?? null,
                    ];
                }

                if ($status === ClaimDataValidator::STATUS_ERROR) {
                    $errorCount++;
                } elseif ($status === ClaimDataValidator::STATUS_WARNING) {
                    $warningCount++;
                } else {
                    $validCount++;
                }

                $record = CasemixImportRecord::query()->create([
                    'casemix_import_id' => $import->id,
                    'row_number' => $rowNumber,
                    'record_type' => $extracted['record_type'],
                    'claim_key' => $sep,
                    'validation_status' => $status,
                    'raw_columns' => $extracted['columns'],
                    'normalized_data' => $normalized,
                    'present_fields' => $presentFields,
                    'validation_messages' => $issues,
                ]);

                CasemixClaimRawData::query()->create([
                    'casemix_import_id' => $import->id,
                    'casemix_import_record_id' => $record->id,
                    'row_number' => $rowNumber,
                    'raw_line' => $rawLine,
                    'raw_payload' => [
                        'columns' => $extracted['columns'],
                        'extra_attributes' => $mappedResult['extra_attributes'],
                    ],
                    'line_checksum' => hash('sha256', $rawLine),
                ]);

                foreach ($issues as $issue) {
                    CasemixParsingError::query()->create([
                        'casemix_import_id' => $import->id,
                        'casemix_import_record_id' => $record->id,
                        'row_number' => $rowNumber,
                        'severity' => $issue['severity'],
                        'error_code' => $issue['error_code'],
                        'field_name' => $issue['field_name'],
                        'source_value' => $issue['source_value'],
                        'message' => $issue['message'],
                        'context' => $issue['context'] ?? [],
                    ]);
                }

                $claim = $this->persistNormalizedClaim(
                    $import,
                    $record,
                    $status,
                    $normalized,
                    $presentFields,
                    $normResult['raw_values'],
                    $mappedResult['extra_attributes']
                );

                $this->analysisService->analyzeAndPersist($claim, $record, $import);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $group
     * @param  array<string, mixed>  $normalized
     * @param  array<int, string>  $presentFields
     * @param  array<string, string>  $dateErrors
     * @param  array<string, mixed>  $rawValues
     * @param  array<string, mixed>  $extra
     */
    private function mergeIntoMultiRecordGroup(
        array &$group,
        array $normalized,
        array $presentFields,
        array $dateErrors,
        array $rawValues,
        array $extra
    ): void {
        foreach ($presentFields as $field) {
            $group['present_fields'][] = $field;
            $val = $normalized[$field] ?? null;
            if (in_array($field, ['diagnosis_sekunder', 'kode_icd10', 'kode_icd9cm'], true)) {
                $existing = is_array($group['normalized'][$field]) ? $group['normalized'][$field] : [];
                $incoming = is_array($val) ? $val : ($val ? [$val] : []);
                $group['normalized'][$field] = array_values(array_unique(array_merge($existing, $incoming)));
            } elseif ($val !== null && $val !== '') {
                if ($field === 'diagnosis_utama' && !empty($group['normalized']['diagnosis_utama'])) {
                    continue;
                }
                $group['normalized'][$field] = $val;
            }
        }
        $group['present_fields'] = array_values(array_unique($group['present_fields']));
        $group['date_errors'] = array_merge($group['date_errors'], $dateErrors);
        $group['raw_values'] = array_merge($group['raw_values'], $rawValues);
        $group['extra_attributes'] = array_merge($group['extra_attributes'], $extra);
    }

    /**
     * @param  array<string, array<string, mixed>>  $multiRecordGroups
     * @param  array<string, bool>  $existingSepsInDb
     */
    private function finalizeMultiRecordClaims(
        CasemixImport $import,
        array $multiRecordGroups,
        array $existingSepsInDb,
        int &$validCount,
        int &$warningCount,
        int &$errorCount
    ): void {
        DB::transaction(function () use ($import, $multiRecordGroups, $existingSepsInDb, &$validCount, &$warningCount, &$errorCount): void {
            $seenSeps = [];
            foreach ($multiRecordGroups as $group) {
                /** @var CasemixImportRecord $primaryRecord */
                $primaryRecord = $group['primary_record'];
                $normalized = $group['normalized'];
                $extra = $group['extra_attributes'];
                if (!$group['has_header']) {
                    $extra['orphan_child_record'] = true;
                }

                // Ensure diagnosis_utama + kode_icd10 sync
                if (empty($normalized['diagnosis_utama']) && !empty($normalized['kode_icd10'])) {
                    $normalized['diagnosis_utama'] = $normalized['kode_icd10'][0];
                }

                $valResult = $this->validator->validate(
                    $normalized,
                    $group['present_fields'],
                    $group['date_errors'],
                    $seenSeps,
                    $existingSepsInDb,
                    $extra
                );

                $sep = $normalized['nomor_sep'] ?? null;
                if ($sep) {
                    $seenSeps[$sep] = [
                        'row' => $primaryRecord->row_number,
                        'nomor_kartu' => $normalized['nomor_kartu'] ?? null,
                        'nama_pasien' => $normalized['nama_pasien'] ?? null,
                        'tanggal_masuk' => $normalized['tanggal_masuk'] ?? null,
                    ];
                }

                $status = $valResult['status'];
                $issues = $valResult['issues'];

                /** @var CasemixImportRecord $rec */
                foreach ($group['records'] as $rec) {
                    $rec->update([
                        'validation_status' => $status,
                        'normalized_data' => $normalized,
                        'present_fields' => $group['present_fields'],
                        'validation_messages' => $issues,
                    ]);

                    if ($status === ClaimDataValidator::STATUS_ERROR) {
                        $errorCount++;
                    } elseif ($status === ClaimDataValidator::STATUS_WARNING) {
                        $warningCount++;
                    } else {
                        $validCount++;
                    }
                }

                foreach ($issues as $issue) {
                    CasemixParsingError::query()->create([
                        'casemix_import_id' => $import->id,
                        'casemix_import_record_id' => $primaryRecord->id,
                        'row_number' => $primaryRecord->row_number,
                        'severity' => $issue['severity'],
                        'error_code' => $issue['error_code'],
                        'field_name' => $issue['field_name'],
                        'source_value' => $issue['source_value'],
                        'message' => $issue['message'],
                        'context' => $issue['context'] ?? [],
                    ]);
                }

                $claim = $this->persistNormalizedClaim(
                    $import,
                    $primaryRecord,
                    $status,
                    $normalized,
                    $group['present_fields'],
                    $group['raw_values'],
                    $extra
                );

                $this->analysisService->analyzeAndPersist($claim, $primaryRecord, $import);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $normalized
     * @param  array<int, string>  $presentFields
     * @param  array<string, mixed>  $rawValues
     * @param  array<string, mixed>  $extra
     */
    private function persistNormalizedClaim(
        CasemixImport $import,
        CasemixImportRecord $record,
        string $status,
        array $normalized,
        array $presentFields,
        array $rawValues,
        array $extra
    ): CasemixClaim {
        return CasemixClaim::query()->create([
            'casemix_import_id' => $import->id,
            'casemix_import_record_id' => $record->id,
            'validation_status' => $status,
            'nomor_sep' => $normalized['nomor_sep'] ?? null,
            'nomor_kartu' => $normalized['nomor_kartu'] ?? null,
            'nama_pasien' => $normalized['nama_pasien'] ?? null,
            'tanggal_lahir' => $normalized['tanggal_lahir'] ?? null,
            'jenis_kelamin' => $normalized['jenis_kelamin'] ?? null,
            'jenis_pelayanan' => $normalized['jenis_pelayanan'] ?? null,
            'tanggal_masuk' => $normalized['tanggal_masuk'] ?? null,
            'tanggal_keluar' => $normalized['tanggal_keluar'] ?? null,
            'kelas_rawat' => $normalized['kelas_rawat'] ?? null,
            'kode_rs' => $normalized['kode_rs'] ?? null,
            'diagnosis_utama' => $normalized['diagnosis_utama'] ?? null,
            'diagnosis_sekunder' => in_array('diagnosis_sekunder', $presentFields, true) ? ($normalized['diagnosis_sekunder'] ?? []) : null,
            'kode_icd10' => in_array('kode_icd10', $presentFields, true) ? ($normalized['kode_icd10'] ?? []) : null,
            'deskripsi_diagnosis' => $normalized['deskripsi_diagnosis'] ?? null,
            'kode_icd9cm' => in_array('kode_icd9cm', $presentFields, true) ? ($normalized['kode_icd9cm'] ?? []) : null,
            'deskripsi_prosedur' => $normalized['deskripsi_prosedur'] ?? null,
            'kode_inacbg' => $normalized['kode_inacbg'] ?? null,
            'deskripsi_inacbg' => $normalized['deskripsi_inacbg'] ?? null,
            'severity_level' => $normalized['severity_level'] ?? null,
            'tarif_inacbg' => $normalized['tarif_inacbg'] ?? null,
            'tarif_rs' => $normalized['tarif_rs'] ?? null,
            'total_tarif' => $normalized['total_tarif'] ?? null,
            'status_klaim' => $normalized['status_klaim'] ?? null,
            'tanggal_pengajuan' => $normalized['tanggal_pengajuan'] ?? null,
            'tanggal_verifikasi' => $normalized['tanggal_verifikasi'] ?? null,
            'nilai_disetujui' => $normalized['nilai_disetujui'] ?? null,
            'nilai_pending' => $normalized['nilai_pending'] ?? null,
            'present_fields' => $presentFields,
            'raw_values' => $rawValues,
            'extra_attributes' => $extra,
        ]);
    }

    private function registerStoredFile(
        string $storedPath,
        string $disk,
        string $originalFilename,
        string $mimeType,
        string $extension,
        int $fileSize,
        string $checksum,
        ?User $uploader,
        ?int $profileId
    ): CasemixImport {
        $fullPath = Storage::disk($disk)->path($storedPath);
        $encodingInfo = $this->encodingDetector->detectFromFile($fullPath);
        $totalLines = $this->countLinesStreaming($fullPath);

        $sampleLines = $this->readLinesFromPath($fullPath, $encodingInfo['encoding'], self::PREVIEW_SAMPLE_LINES);
        $delimiterInfo = $this->delimiterDetector->detect($sampleLines);
        $formatInfo = $this->formatDetector->detect($sampleLines, $delimiterInfo);

        $matchedProfile = $profileId
            ? CasemixParserProfile::query()->with('columnMappings')->find($profileId)
            : $this->matchSavedProfile($formatInfo['headers'], $formatInfo['format'], $delimiterInfo['delimiter']);

        if ($matchedProfile && $formatInfo['format'] === TxtFormatDetector::FORMAT_UNKNOWN) {
            $formatInfo['format'] = $matchedProfile->format_type;
            $formatInfo['format_label'] = 'Profil Tersimpan: ' . $matchedProfile->name;
            $formatInfo['is_supported'] = true;
            $formatInfo['has_header'] = $matchedProfile->has_header;
            $delimiterInfo['delimiter'] = $matchedProfile->delimiter;
        }

        $status = match (true) {
            $formatInfo['format'] === TxtFormatDetector::FORMAT_EKLAIM_ENCRYPTED => 'failed',
            !$formatInfo['is_supported'] => 'needs_mapping',
            $formatInfo['requires_manual_mapping'] && $matchedProfile === null => 'needs_mapping',
            default => 'preview_ready',
        };

        $importCode = 'CMX-' . date('Ymd') . '-' . strtoupper(Str::random(6));

        $import = CasemixImport::query()->create([
            'import_code' => $importCode,
            'original_filename' => $originalFilename,
            'stored_path' => $storedPath,
            'storage_disk' => $disk,
            'mime_type' => $mimeType,
            'file_extension' => $extension,
            'file_size' => $fileSize,
            'checksum' => $checksum,
            'encoding' => $encodingInfo['encoding'],
            'delimiter' => $delimiterInfo['delimiter'],
            'detected_format' => $formatInfo['format'],
            'detected_version' => $formatInfo['file_version'],
            'has_header' => $formatInfo['has_header'],
            'header_columns' => $formatInfo['headers'],
            'detection_meta' => [
                'encoding_info' => $encodingInfo,
                'delimiter_info' => $delimiterInfo,
                'delimiter_label' => TxtDelimiterDetector::labelFor($delimiterInfo['delimiter']),
                'is_csv_quoted' => $delimiterInfo['is_csv_quoted'],
                'format_label' => $formatInfo['format_label'],
                'format_confidence' => $formatInfo['confidence'],
                'record_types' => $formatInfo['record_types'],
                'fixed_width_specs' => $formatInfo['fixed_width_specs'],
                'requires_manual_mapping' => $formatInfo['requires_manual_mapping'],
            ],
            'profile_id' => $matchedProfile?->id,
            'status' => $status,
            'total_lines' => $totalLines,
            'error_message' => $formatInfo['error_reason'],
            'uploaded_by' => $uploader?->id,
        ]);

        if ($formatInfo['error_reason'] !== null) {
            CasemixParsingError::query()->create([
                'casemix_import_id' => $import->id,
                'severity' => ClaimDataValidator::STATUS_ERROR,
                'error_code' => $formatInfo['format'] === TxtFormatDetector::FORMAT_EKLAIM_ENCRYPTED
                    ? 'EKLAIM_ENCRYPTED_FILE'
                    : 'FORMAT_UNRECOGNIZED',
                'message' => $formatInfo['error_reason'],
            ]);
        }

        return $import;
    }

    private function validateUpload(UploadedFile $file): void
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'txt_file' => 'Ekstensi file tidak didukung. Gunakan file TXT, CSV, TSV, atau DAT.',
            ]);
        }

        $mime = strtolower((string) $file->getMimeType());
        $allowedMimes = ['text/plain', 'text/csv', 'text/tab-separated-values', 'application/csv', 'application/octet-stream', 'application/vnd.ms-excel'];
        if ($mime !== '' && !str_starts_with($mime, 'text/') && !in_array($mime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'txt_file' => "MIME type file ({$mime}) bukan teks yang valid.",
            ]);
        }

        if ($file->getSize() <= 0) {
            throw ValidationException::withMessages([
                'txt_file' => 'File TXT yang diunggah kosong (0 byte).',
            ]);
        }

        if ($file->getSize() > self::MAX_FILE_SIZE_BYTES) {
            throw ValidationException::withMessages([
                'txt_file' => 'Ukuran file melebihi batas maksimal 50 MB.',
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    public function readPreviewLines(CasemixImport $import, int $limit = 50): array
    {
        $fullPath = Storage::disk($import->storage_disk)->path($import->stored_path);
        if (!is_file($fullPath)) {
            return [];
        }

        return $this->readLinesFromPath($fullPath, (string) ($import->encoding ?: TxtEncodingDetector::UTF8), $limit);
    }

    /**
     * @return array<int, string>
     */
    private function readLinesFromPath(string $fullPath, string $encoding, int $limit): array
    {
        $lines = [];
        $handle = @fopen($fullPath, 'rb');
        if ($handle === false) {
            return [];
        }

        try {
            while (count($lines) < $limit && ($raw = fgets($handle)) !== false) {
                $lines[] = rtrim($this->encodingDetector->convertToUtf8($raw, $encoding), "\r\n");
            }
        } finally {
            fclose($handle);
        }

        return $lines;
    }

    private function countLinesStreaming(string $fullPath): int
    {
        $handle = @fopen($fullPath, 'rb');
        if ($handle === false) {
            return 0;
        }

        $count = 0;
        try {
            while (!feof($handle)) {
                $chunk = fread($handle, 65536);
                if ($chunk === false) {
                    break;
                }
                $count += substr_count($chunk, "\n");
            }
            if (filesize($fullPath) > 0) {
                // Check if last byte is not newline
                fseek($handle, -1, SEEK_END);
                $last = fread($handle, 1);
                if ($last !== "\n") {
                    $count++;
                }
            }
        } finally {
            fclose($handle);
        }

        return $count;
    }

    /**
     * @param  array<int, string>  $headers
     * @return array<string, string>
     */
    private function getEffectiveMappings(CasemixImport $import, array $headers): array
    {
        $explicit = [];

        if ($import->profile_id) {
            $profileMappings = CasemixColumnMapping::query()
                ->where('profile_id', $import->profile_id)
                ->orderBy('sort_order')
                ->get();

            foreach ($profileMappings as $map) {
                $explicit[$map->source_column] = $map->target_field;
            }
        }

        $manual = $import->detection_meta['manual_mappings'] ?? [];
        if (is_array($manual)) {
            foreach ($manual as $src => $target) {
                if (is_string($target) && $target !== '') {
                    $explicit[(string) $src] = $target;
                }
            }
        }

        return $this->recordMapper->resolveColumnMappings($headers, $explicit);
    }

    /**
     * @param  array<int, string>  $headers
     */
    private function matchSavedProfile(array $headers, string $format, ?string $delimiter): ?CasemixParserProfile
    {
        if (count($headers) === 0) {
            return null;
        }

        $profiles = CasemixParserProfile::query()
            ->where('is_active', true)
            ->where('format_type', $format)
            ->get();

        $normalizedIncoming = array_map(fn (string $h): string => strtoupper(trim($h)), $headers);

        foreach ($profiles as $profile) {
            $sig = is_array($profile->header_signature) ? array_map(fn ($s) => strtoupper(trim((string) $s)), $profile->header_signature) : [];
            if (count($sig) === 0) {
                continue;
            }
            if ($profile->delimiter !== null && $delimiter !== null && $profile->delimiter !== $delimiter) {
                continue;
            }
            $matches = count(array_intersect($sig, $normalizedIncoming));
            if ($matches >= min(count($sig), max(3, (int) floor(count($sig) * 0.7)))) {
                return $profile;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSummaryReport(
        CasemixImport $import,
        int $totalRecords,
        int $claimsCount,
        int $validCount,
        int $warningCount,
        int $errorCount
    ): array {
        $topErrors = CasemixParsingError::query()
            ->where('casemix_import_id', $import->id)
            ->selectRaw('error_code, severity, COUNT(*) as total')
            ->groupBy('error_code', 'severity')
            ->orderByDesc('total')
            ->limit(15)
            ->get()
            ->toArray();

        $riskSummary = CasemixClaimAnalysis::query()
            ->where('casemix_import_id', $import->id)
            ->selectRaw('pending_risk_level, COUNT(*) as total')
            ->groupBy('pending_risk_level')
            ->pluck('total', 'pending_risk_level')
            ->toArray();

        $financialTotals = CasemixClaim::query()
            ->where('casemix_import_id', $import->id)
            ->selectRaw('COALESCE(SUM(tarif_inacbg), 0) as total_inacbg, COALESCE(SUM(tarif_rs), 0) as total_rs, COALESCE(SUM(total_tarif), 0) as grand_total_tarif')
            ->first();

        return [
            'generated_at' => Carbon::now()->toIso8601String(),
            'total_records' => $totalRecords,
            'identified_claims' => $claimsCount,
            'valid_count' => $validCount,
            'warning_count' => $warningCount,
            'error_count' => $errorCount,
            'top_errors' => $topErrors,
            'risk_distribution' => $riskSummary,
            'financial_totals' => [
                'total_tarif_inacbg' => (float) ($financialTotals->total_inacbg ?? 0),
                'total_tarif_rs' => (float) ($financialTotals->total_rs ?? 0),
                'grand_total_tarif' => (float) ($financialTotals->grand_total_tarif ?? 0),
            ],
        ];
    }
}
