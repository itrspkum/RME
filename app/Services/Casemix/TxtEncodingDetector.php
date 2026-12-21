<?php

namespace App\Services\Casemix;

class TxtEncodingDetector
{
    public const UTF8 = 'UTF-8';
    public const UTF8_BOM = 'UTF-8-BOM';
    public const UTF16_LE = 'UTF-16LE';
    public const UTF16_BE = 'UTF-16BE';
    public const WINDOWS_1252 = 'Windows-1252';
    public const ISO_8859_1 = 'ISO-8859-1';
    public const ASCII = 'ASCII';

    /**
     * Detect file encoding from a sample byte stream without loading the whole file into memory.
     *
     * @return array{encoding: string, has_bom: bool, bom_length: int, is_valid_utf8: bool, confidence: float, sample_bytes: int}
     */
    public function detectFromFile(string $filePath, int $sampleBytes = 65536): array
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException("Tidak dapat membuka file untuk deteksi encoding: {$filePath}");
        }

        try {
            $chunk = fread($handle, $sampleBytes);
            $chunk = $chunk === false ? '' : $chunk;
        } finally {
            fclose($handle);
        }

        return $this->detectFromBytes($chunk);
    }

    /**
     * Detect encoding from raw bytes.
     *
     * @return array{encoding: string, has_bom: bool, bom_length: int, is_valid_utf8: bool, confidence: float, sample_bytes: int}
     */
    public function detectFromBytes(string $bytes): array
    {
        $length = strlen($bytes);
        if ($length === 0) {
            return [
                'encoding' => self::UTF8,
                'has_bom' => false,
                'bom_length' => 0,
                'is_valid_utf8' => true,
                'confidence' => 1.0,
                'sample_bytes' => 0,
            ];
        }

        if (str_starts_with($bytes, "\xEF\xBB\xBF")) {
            $withoutBom = substr($bytes, 3);
            return [
                'encoding' => self::UTF8_BOM,
                'has_bom' => true,
                'bom_length' => 3,
                'is_valid_utf8' => mb_check_encoding($withoutBom, 'UTF-8'),
                'confidence' => 1.0,
                'sample_bytes' => $length,
            ];
        }

        if (str_starts_with($bytes, "\xFF\xFE")) {
            return [
                'encoding' => self::UTF16_LE,
                'has_bom' => true,
                'bom_length' => 2,
                'is_valid_utf8' => false,
                'confidence' => 1.0,
                'sample_bytes' => $length,
            ];
        }

        if (str_starts_with($bytes, "\xFE\xFF")) {
            return [
                'encoding' => self::UTF16_BE,
                'has_bom' => true,
                'bom_length' => 2,
                'is_valid_utf8' => false,
                'confidence' => 1.0,
                'sample_bytes' => $length,
            ];
        }

        // Check for pure 7-bit ASCII
        if (!preg_match('/[\x80-\xFF]/', $bytes)) {
            return [
                'encoding' => self::ASCII,
                'has_bom' => false,
                'bom_length' => 0,
                'is_valid_utf8' => true,
                'confidence' => 0.99,
                'sample_bytes' => $length,
            ];
        }

        // Check if valid UTF-8 (strip potentially truncated trailing multi-byte sequence from sample)
        $trimmed = $this->trimTrailingIncompleteUtf8($bytes);
        if ($trimmed !== '' && mb_check_encoding($trimmed, 'UTF-8')) {
            return [
                'encoding' => self::UTF8,
                'has_bom' => false,
                'bom_length' => 0,
                'is_valid_utf8' => true,
                'confidence' => 0.96,
                'sample_bytes' => $length,
            ];
        }

        // Distinguish Windows-1252 vs ISO-8859-1:
        // Windows-1252 uses 0x80..0x9F for printable punctuation (€, “, ”, –, —, ™, etc.),
        // whereas ISO-8859-1 reserves 0x80..0x9F as unused C1 control characters.
        $cp1252SpecificCount = preg_match_all('/[\x80\x82-\x8C\x8E\x91-\x9C\x9E\x9F]/', $bytes);
        if ($cp1252SpecificCount > 0) {
            return [
                'encoding' => self::WINDOWS_1252,
                'has_bom' => false,
                'bom_length' => 0,
                'is_valid_utf8' => false,
                'confidence' => 0.92,
                'sample_bytes' => $length,
            ];
        }

        // Fallback via mb_detect_encoding
        $detected = mb_detect_encoding($bytes, ['UTF-8', 'Windows-1252', 'ISO-8859-1', 'ASCII'], true);
        if ($detected === false) {
            $detected = self::WINDOWS_1252;
        }

        return [
            'encoding' => $detected === 'CP1252' ? self::WINDOWS_1252 : $detected,
            'has_bom' => false,
            'bom_length' => 0,
            'is_valid_utf8' => false,
            'confidence' => 0.80,
            'sample_bytes' => $length,
        ];
    }

    /**
     * Safely convert a single line/chunk from detected encoding to normalized UTF-8.
     */
    public function convertToUtf8(string $text, string $detectedEncoding): string
    {
        // Strip BOM if present on first line
        if (str_starts_with($text, "\xEF\xBB\xBF")) {
            $text = substr($text, 3);
        } elseif (str_starts_with($text, "\xFF\xFE") || str_starts_with($text, "\xFE\xFF")) {
            $text = substr($text, 2);
        }

        $sourceEncoding = match ($detectedEncoding) {
            self::UTF8_BOM, self::UTF8, self::ASCII => 'UTF-8',
            self::WINDOWS_1252 => 'Windows-1252',
            self::ISO_8859_1 => 'ISO-8859-1',
            self::UTF16_LE => 'UTF-16LE',
            self::UTF16_BE => 'UTF-16BE',
            default => $detectedEncoding,
        };

        if ($sourceEncoding === 'UTF-8') {
            if (mb_check_encoding($text, 'UTF-8')) {
                return $text;
            }
            $converted = @mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
            return $converted !== false ? $converted : mb_scrub($text, 'UTF-8');
        }

        $converted = @mb_convert_encoding($text, 'UTF-8', $sourceEncoding);
        if ($converted === false || !mb_check_encoding($converted, 'UTF-8')) {
            return mb_scrub((string) @iconv($sourceEncoding, 'UTF-8//IGNORE', $text), 'UTF-8');
        }

        return $converted;
    }

    private function trimTrailingIncompleteUtf8(string $bytes): string
    {
        $len = strlen($bytes);
        if ($len <= 4) {
            return $bytes;
        }

        // Up to last 3 bytes might be an incomplete UTF-8 char at sample boundary
        for ($i = 1; $i <= 3; $i++) {
            $byte = ord($bytes[$len - $i]);
            if (($byte & 0xC0) === 0xC0) {
                return substr($bytes, 0, $len - $i);
            }
            if (($byte & 0x80) === 0) {
                break;
            }
        }

        return $bytes;
    }
}
