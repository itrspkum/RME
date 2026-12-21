<?php

namespace Tests\Feature;

use App\Models\CasemixClaim;
use App\Models\CasemixImport;
use App\Models\CasemixParserProfile;
use App\Models\CasemixParsingError;
use App\Models\User;
use App\Services\Casemix\TxtParserService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CasemixTxtParserFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $casemixUser;
    private User $pharmacyUser;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->casemixUser = User::query()->where('username', 'casemix.nadia')->firstOrFail();
        $this->pharmacyUser = User::query()->where('username', 'apt.budi')->firstOrFail();
    }

    public function test_rbac_blocks_non_casemix_role_and_allows_casemix_dashboard(): void
    {
        $this->actingAs($this->pharmacyUser)->withSession(['last_activity_ts' => time()])
            ->get(route('casemix.imports.index'))
            ->assertForbidden();

        $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->get(route('casemix.imports.index'))
            ->assertOk()
            ->assertSee('Smart TXT Parser INA-CBG / E-Klaim');
    }

    public function test_eklaim_synthetic_tab_upload_preview_process_analysis_and_reports(): void
    {
        $fixturePath = __DIR__ . '/../Fixtures/Casemix/eklaim_synthetic_tab.txt';
        $upload = new UploadedFile($fixturePath, 'eklaim_synthetic_tab.txt', 'text/plain', null, true);

        $response = $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->post(route('casemix.imports.store'), ['txt_file' => $upload]);

        $import = CasemixImport::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('casemix.imports.preview', $import));

        $this->assertSame('eklaim_unencrypted', $import->detected_format);
        $this->assertSame("\t", $import->delimiter);
        $this->assertSame('preview_ready', $import->status);

        // Preview page
        $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->get(route('casemix.imports.preview', $import))
            ->assertOk()
            ->assertSee('BUDI SANTOSO FIKTIF')
            ->assertSee('0001R00120260600001');

        // Duplicate checksum prevention
        $dupUpload = new UploadedFile($fixturePath, 'eklaim_copy.txt', 'text/plain', null, true);
        $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->post(route('casemix.imports.store'), ['txt_file' => $dupUpload])
            ->assertSessionHasErrors('txt_file');

        // Process permanently
        $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->post(route('casemix.imports.process', $import), ['sync' => 1])
            ->assertRedirect(route('casemix.imports.show', $import));

        $import->refresh();
        $this->assertSame(2, $import->total_records);
        $this->assertSame(2, $import->identified_claims_count);

        $claim1 = CasemixClaim::query()->where('nomor_sep', '0001R00120260600001')->firstOrFail();
        $this->assertSame('J06.9', $claim1->diagnosis_utama);
        $this->assertSame(['R50.9'], $claim1->diagnosis_sekunder);
        $this->assertSame('Q-5-44-0', $claim1->kode_inacbg);
        $this->assertSame('0', $claim1->severity_level);
        $this->assertNull($claim1->status_klaim);
        $this->assertNotContains('status_klaim', $claim1->present_fields);
        $this->assertNotNull($claim1->analysis);

        // Second claim has tarif_rs (2,900,000) > tarif_inacbg (2,450,000) -> deficit
        $claim2 = CasemixClaim::query()->where('nomor_sep', '0001R00120260600002')->firstOrFail();
        $this->assertSame('deficit', $claim2->analysis->revenue_status);

        // Analysis dashboard & detail
        $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->get(route('casemix.analysis.index'))
            ->assertOk()
            ->assertSee('0001R00120260600001');

        $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->get(route('casemix.analysis.show', $claim2))
            ->assertOk()
            ->assertSee('Pending Risk Engine')
            ->assertSee('Revenue Analyzer');

        // Reports CSV & PDF
        $csvRes = $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->get(route('casemix.imports.report', [$import, 'format' => 'csv']));
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));

        $pdfRes = $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->get(route('casemix.imports.report', [$import, 'format' => 'pdf']));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }

    public function test_corrupt_duplicate_sep_and_validation_errors_are_preserved(): void
    {
        /** @var TxtParserService $parser */
        $parser = app(TxtParserService::class);
        $import = $parser->ingestLocalPath(
            __DIR__ . '/../Fixtures/Casemix/corrupt_and_duplicates.txt',
            'corrupt_and_duplicates.txt',
            $this->casemixUser
        );
        $parser->processImport($import);
        $import->refresh();

        $this->assertSame(5, $import->total_records);
        $this->assertGreaterThanOrEqual(4, $import->error_count);
        $this->assertSame('completed_with_errors', $import->status);

        $errorCodes = CasemixParsingError::query()
            ->where('casemix_import_id', $import->id)
            ->pluck('error_code')
            ->all();

        $this->assertContains('SEP_EMPTY', $errorCodes);
        $this->assertContains('SEP_DUPLICATE_IN_FILE', $errorCodes);
        $this->assertContains('CROSS_RECORD_MISMATCH', $errorCodes);
        $this->assertContains('CARD_NUMBER_EMPTY', $errorCodes);
        $this->assertContains('DATE_FORMAT_INVALID', $errorCodes);
        $this->assertContains('ICD10_FORMAT_INVALID', $errorCodes);
        $this->assertContains('ICD9CM_FORMAT_INVALID', $errorCodes);
        $this->assertContains('INACBG_UNKNOWN_FORMAT', $errorCodes);
        $this->assertContains('SEVERITY_INVALID', $errorCodes);
        $this->assertContains('CORRUPT_ROW_COLUMN_COUNT', $errorCodes);
    }

    public function test_unknown_format_and_no_header_manual_mapping_saves_reusable_profile(): void
    {
        /** @var TxtParserService $parser */
        $parser = app(TxtParserService::class);

        // Unknown format shows error & 50-line preview, refuses forced parse
        $unknownImport = $parser->ingestLocalPath(
            __DIR__ . '/../Fixtures/Casemix/unknown_format.txt',
            'unknown_format.txt',
            $this->casemixUser
        );
        $this->assertSame('needs_mapping', $unknownImport->status);

        $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->post(route('casemix.imports.process', $unknownImport))
            ->assertSessionHasErrors('import');

        // No-header pipe TXT -> manual mapping + save reusable profile
        $pipeImport = $parser->ingestLocalPath(
            __DIR__ . '/../Fixtures/Casemix/no_header_pipe.txt',
            'no_header_pipe.txt',
            $this->casemixUser
        );
        $this->assertSame('delimited_no_header', $pipeImport->detected_format);
        $this->assertSame('needs_mapping', $pipeImport->status);

        $this->actingAs($this->casemixUser)->withSession(['last_activity_ts' => time()])
            ->post(route('casemix.imports.mapping.save', $pipeImport), [
                'has_header' => 0,
                'save_as_profile' => 1,
                'profile_name' => 'Profil Pipe Vendor Custom',
                'mappings' => [
                    'COL_1' => 'nomor_sep',
                    'COL_2' => 'nomor_kartu',
                    'COL_3' => 'nama_pasien',
                    'COL_4' => 'tanggal_lahir',
                    'COL_5' => 'jenis_kelamin',
                    'COL_6' => 'jenis_pelayanan',
                    'COL_7' => 'tanggal_masuk',
                    'COL_8' => 'tanggal_keluar',
                    'COL_9' => 'kelas_rawat',
                    'COL_10' => 'kode_rs',
                    'COL_11' => 'diagnosis_utama',
                    'COL_12' => 'kode_inacbg',
                    'COL_13' => 'tarif_inacbg',
                    'COL_14' => 'tarif_rs',
                ],
            ])
            ->assertRedirect(route('casemix.imports.preview', $pipeImport));

        $pipeImport->refresh();
        $this->assertNotNull($pipeImport->profile_id);
        $this->assertDatabaseHas('casemix_parser_profiles', ['name' => 'Profil Pipe Vendor Custom']);

        $parser->processImport($pipeImport);
        $pipeImport->refresh();
        $this->assertSame(2, $pipeImport->identified_claims_count);
        $this->assertDatabaseHas('casemix_claims', [
            'casemix_import_id' => $pipeImport->id,
            'nomor_sep' => '0004R00120260600001',
            'diagnosis_utama' => 'K30',
        ]);
    }

    public function test_multi_record_and_fixed_width_and_windows1252_and_empty_and_encrypted_and_large_file(): void
    {
        /** @var TxtParserService $parser */
        $parser = app(TxtParserService::class);

        // 1. Multi-record
        $multiImport = $parser->ingestLocalPath(__DIR__ . '/../Fixtures/Casemix/multi_record.txt', 'multi_record.txt', $this->casemixUser);
        $parser->processImport($multiImport);
        $multiClaim = CasemixClaim::query()->where('casemix_import_id', $multiImport->id)->firstOrFail();
        $this->assertSame('0006R00120260600001', $multiClaim->nomor_sep);
        $this->assertSame('J18.9', $multiClaim->diagnosis_utama);
        $this->assertSame(['I10'], $multiClaim->diagnosis_sekunder);
        $this->assertSame(['87.44'], $multiClaim->kode_icd9cm);
        $this->assertSame('J-4-16-I', $multiClaim->kode_inacbg);

        // 2. Fixed-width
        $fwImport = $parser->ingestLocalPath(__DIR__ . '/../Fixtures/Casemix/fixed_width.txt', 'fixed_width.txt', $this->casemixUser);
        $parser->processImport($fwImport);
        $this->assertSame(2, $fwImport->fresh()->identified_claims_count);

        // 3. Windows-1252 generated temp file
        $cp1252Path = tempnam(sys_get_temp_dir(), 'cmx1252_');
        file_put_contents($cp1252Path, "NOMOR_SEP;NOMOR_KARTU;NAMA_PASIEN;DIAGNOSIS_UTAMA;KODE_INACBG;TARIF_INACBG\n0008R00120260600001;0001112223339;\x93Pasien \x96 CP1252\x94;K30;Q-5-44-0;196100\n");
        $cpImport = $parser->ingestLocalPath($cp1252Path, 'cp1252.txt', $this->casemixUser);
        @unlink($cp1252Path);
        $this->assertSame('Windows-1252', $cpImport->encoding);
        $parser->processImport($cpImport);
        $this->assertSame(1, $cpImport->fresh()->identified_claims_count);

        // 4. Empty data file (0 bytes rejected by upload validation, whitespace-only handled safely)
        $emptyPath = tempnam(sys_get_temp_dir(), 'cmxempty_');
        file_put_contents($emptyPath, "   \n\n");
        $emptyImport = $parser->ingestLocalPath($emptyPath, 'empty_data.txt', $this->casemixUser);
        @unlink($emptyPath);
        $this->assertSame('needs_mapping', $emptyImport->status);

        // 5. Encrypted E-Klaim file rejected cleanly
        $encImport = $parser->ingestLocalPath(__DIR__ . '/../Fixtures/Casemix/encrypted_eklaim_synthetic.txt', 'encrypted.txt', $this->casemixUser);
        $this->assertSame('eklaim_encrypted', $encImport->detected_format);
        $this->assertSame('failed', $encImport->status);

        // 6. Large file streaming (2,200 rows)
        $largePath = tempnam(sys_get_temp_dir(), 'cmxlarge_');
        $fh = fopen($largePath, 'wb');
        fwrite($fh, "NOMOR_SEP\tNOMOR_KARTU\tNAMA_PASIEN\tTANGGAL_MASUK\tTANGGAL_KELUAR\tDIAGNOSIS_UTAMA\tKODE_INACBG\tTARIF_INACBG\tTARIF_RS\n");
        for ($i = 1; $i <= 2200; $i++) {
            $sep = sprintf('0099R001202606%05d', $i);
            $card = sprintf('00088800%05d', $i);
            fwrite($fh, "{$sep}\t{$card}\tPASIEN BESAR {$i}\t2026-06-01\t2026-06-01\tK30\tQ-5-44-0\t196100\t160000\n");
        }
        fclose($fh);

        $largeImport = $parser->ingestLocalPath($largePath, 'large_synthetic_2200.txt', $this->casemixUser);
        @unlink($largePath);
        $this->assertSame(2201, $largeImport->total_lines);
        $parser->processImport($largeImport, 250);
        $largeImport->refresh();

        $this->assertSame(2200, $largeImport->total_records);
        $this->assertSame(2200, $largeImport->identified_claims_count);
        $this->assertSame('completed', $largeImport->status);
    }
}
