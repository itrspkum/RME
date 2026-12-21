<?php

namespace Tests\Unit;

use App\Services\Casemix\ClaimDataNormalizer;
use App\Services\Casemix\ClaimDataValidator;
use App\Services\Casemix\TxtDelimiterDetector;
use App\Services\Casemix\TxtEncodingDetector;
use App\Services\Casemix\TxtFormatDetector;
use App\Services\Casemix\TxtRecordMapper;
use Tests\TestCase;

class CasemixTxtParserUnitTest extends TestCase
{
    private TxtEncodingDetector $encodingDetector;
    private TxtDelimiterDetector $delimiterDetector;
    private TxtFormatDetector $formatDetector;
    private TxtRecordMapper $recordMapper;
    private ClaimDataNormalizer $normalizer;
    private ClaimDataValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->encodingDetector = new TxtEncodingDetector();
        $this->delimiterDetector = new TxtDelimiterDetector();
        $this->formatDetector = new TxtFormatDetector($this->delimiterDetector);
        $this->recordMapper = new TxtRecordMapper();
        $this->normalizer = new ClaimDataNormalizer();
        $this->validator = new ClaimDataValidator();
    }

    public function test_detects_utf8_and_utf8_bom_encoding(): void
    {
        $utf8Info = $this->encodingDetector->detectFromBytes("NOMOR_SEP\tNAMA_PASIEN\n0001\tPasien Café");
        $this->assertSame(TxtEncodingDetector::UTF8, $utf8Info['encoding']);
        $this->assertTrue($utf8Info['is_valid_utf8']);

        $bomBytes = "\xEF\xBB\xBFNOMOR_SEP\tNAMA_PASIEN\n0001\tBudi";
        $bomInfo = $this->encodingDetector->detectFromBytes($bomBytes);
        $this->assertSame(TxtEncodingDetector::UTF8_BOM, $bomInfo['encoding']);
        $this->assertSame("NOMOR_SEP\tNAMA_PASIEN\n0001\tBudi", $this->encodingDetector->convertToUtf8($bomBytes, $bomInfo['encoding']));
    }

    public function test_detects_and_converts_windows_1252_encoding(): void
    {
        // Bytes 0x93, 0x94 (smart quotes) and 0x96 (en-dash) are Windows-1252 specific
        $cp1252 = "NOMOR_SEP;NAMA_PASIEN\n0001;\x93Pasien \x96 Fiktif\x94";
        $info = $this->encodingDetector->detectFromBytes($cp1252);

        $this->assertSame(TxtEncodingDetector::WINDOWS_1252, $info['encoding']);
        $this->assertFalse($info['is_valid_utf8']);

        $utf8 = $this->encodingDetector->convertToUtf8($cp1252, $info['encoding']);
        $this->assertTrue(mb_check_encoding($utf8, 'UTF-8'));
        $this->assertStringContainsString('Pasien', $utf8);
    }

    public function test_detects_comma_semicolon_tab_delimiters_and_formats(): void
    {
        $commaLines = file(__DIR__ . '/../Fixtures/Casemix/comma_csv_quoted.txt', FILE_IGNORE_NEW_LINES);
        $commaDelim = $this->delimiterDetector->detect($commaLines);
        $this->assertSame(',', $commaDelim['delimiter']);
        $this->assertTrue($commaDelim['is_csv_quoted']);
        $commaFormat = $this->formatDetector->detect($commaLines, $commaDelim);
        $this->assertSame(TxtFormatDetector::FORMAT_CSV_LIKE, $commaFormat['format']);

        $semiLines = file(__DIR__ . '/../Fixtures/Casemix/semicolon_header.txt', FILE_IGNORE_NEW_LINES);
        $semiDelim = $this->delimiterDetector->detect($semiLines);
        $this->assertSame(';', $semiDelim['delimiter']);
        $semiFormat = $this->formatDetector->detect($semiLines, $semiDelim);
        $this->assertSame(TxtFormatDetector::FORMAT_DELIMITED_WITH_HEADER, $semiFormat['format']);

        $tabLines = file(__DIR__ . '/../Fixtures/Casemix/eklaim_synthetic_tab.txt', FILE_IGNORE_NEW_LINES);
        $tabDelim = $this->delimiterDetector->detect($tabLines);
        $this->assertSame("\t", $tabDelim['delimiter']);
        $tabFormat = $this->formatDetector->detect($tabLines, $tabDelim);
        $this->assertSame(TxtFormatDetector::FORMAT_EKLAIM_UNENCRYPTED, $tabFormat['format']);
        $this->assertStringContainsString('5.10.7', (string) $tabFormat['file_version']);
    }

    public function test_detects_fixed_width_no_header_multi_record_empty_encrypted_and_unknown(): void
    {
        $fwLines = file(__DIR__ . '/../Fixtures/Casemix/fixed_width.txt', FILE_IGNORE_NEW_LINES);
        $fwDelim = $this->delimiterDetector->detect($fwLines);
        $fwFormat = $this->formatDetector->detect($fwLines, $fwDelim);
        $this->assertSame(TxtFormatDetector::FORMAT_FIXED_WIDTH, $fwFormat['format']);
        $this->assertTrue($fwFormat['has_header']);
        $this->assertGreaterThanOrEqual(5, count($fwFormat['fixed_width_specs']));

        $noHeadLines = file(__DIR__ . '/../Fixtures/Casemix/no_header_pipe.txt', FILE_IGNORE_NEW_LINES);
        $noHeadDelim = $this->delimiterDetector->detect($noHeadLines);
        $noHeadFormat = $this->formatDetector->detect($noHeadLines, $noHeadDelim);
        $this->assertSame(TxtFormatDetector::FORMAT_DELIMITED_NO_HEADER, $noHeadFormat['format']);
        $this->assertFalse($noHeadFormat['has_header']);
        $this->assertTrue($noHeadFormat['requires_manual_mapping']);

        $multiLines = file(__DIR__ . '/../Fixtures/Casemix/multi_record.txt', FILE_IGNORE_NEW_LINES);
        $multiDelim = $this->delimiterDetector->detect($multiLines);
        $multiFormat = $this->formatDetector->detect($multiLines, $multiDelim);
        $this->assertSame(TxtFormatDetector::FORMAT_MULTI_RECORD, $multiFormat['format']);
        $this->assertContains('H', $multiFormat['record_types']);
        $this->assertContains('D', $multiFormat['record_types']);

        $emptyFormat = $this->formatDetector->detect([], $this->delimiterDetector->detect([]));
        $this->assertSame(TxtFormatDetector::FORMAT_UNKNOWN, $emptyFormat['format']);
        $this->assertFalse($emptyFormat['is_supported']);

        $encLines = file(__DIR__ . '/../Fixtures/Casemix/encrypted_eklaim_synthetic.txt', FILE_IGNORE_NEW_LINES);
        $encFormat = $this->formatDetector->detect($encLines, $this->delimiterDetector->detect($encLines));
        $this->assertSame(TxtFormatDetector::FORMAT_EKLAIM_ENCRYPTED, $encFormat['format']);
        $this->assertFalse($encFormat['is_supported']);

        $unkLines = file(__DIR__ . '/../Fixtures/Casemix/unknown_format.txt', FILE_IGNORE_NEW_LINES);
        $unkFormat = $this->formatDetector->detect($unkLines, $this->delimiterDetector->detect($unkLines));
        $this->assertSame(TxtFormatDetector::FORMAT_UNKNOWN, $unkFormat['format']);
        $this->assertTrue($unkFormat['requires_manual_mapping']);
    }

    public function test_normalizer_does_not_fabricate_missing_columns_and_preserves_nullable(): void
    {
        $mapped = [
            'nomor_sep' => '0001R00120260600001',
            'kode_icd10' => 'J06.9;R50.9',
            'kode_icd9cm' => '-',
            'kode_inacbg' => 'Q-5-44-0',
            'tarif_inacbg' => '196.100',
        ];
        $present = ['nomor_sep', 'kode_icd10', 'diagnosis_utama', 'diagnosis_sekunder', 'kode_icd9cm', 'kode_inacbg', 'severity_level', 'tarif_inacbg'];

        $res = $this->normalizer->normalize($mapped, $present);

        $this->assertSame('0001R00120260600001', $res['normalized']['nomor_sep']);
        $this->assertSame('J06.9', $res['normalized']['diagnosis_utama']);
        $this->assertSame(['R50.9'], $res['normalized']['diagnosis_sekunder']);
        $this->assertSame([], $res['normalized']['kode_icd9cm']);
        $this->assertSame('0', $res['normalized']['severity_level']);
        $this->assertSame(196100.0, $res['normalized']['tarif_inacbg']);

        // Missing source fields must remain null and not appear in present_fields
        $this->assertNull($res['normalized']['status_klaim']);
        $this->assertNull($res['normalized']['nilai_disetujui']);
        $this->assertNotContains('status_klaim', $res['present_fields']);
        $this->assertNotContains('nilai_disetujui', $res['present_fields']);
    }
}
