<?php

namespace App\Services\Casemix;

class TxtDelimiterDetector
{
    /**
     * Candidate delimiters ordered by typical E-Klaim & hospital TXT usage.
     *
     * @var array<string, string>
     */
    public const CANDIDATES = [
        "\t" => 'TAB',
        ';' => 'SEMICOLON',
        '|' => 'PIPE',
        ',' => 'COMMA',
        '^' => 'CARET',
    ];

    /**
     * Detect the best delimiter across sample lines.
     *
     * @param  array<int, string>  $sampleLines  UTF-8 lines (without trailing CRLF/LF)
     * @return array{
     *   delimiter: ?string,
     *   delimiter_name: string,
     *   is_csv_quoted: bool,
     *   confidence: float,
     *   average_columns: float,
     *   consistent_columns: bool,
     *   candidates: array<string, array{name: string, avg_cols: float, min_cols: int, max_cols: int, consistency: float, score: float}>
     * }
     */
    public function detect(array $sampleLines): array
    {
        $lines = array_values(array_filter(
            $sampleLines,
            fn (string $line): bool => trim($line) !== ''
        ));

        if (count($lines) === 0) {
            return [
                'delimiter' => null,
                'delimiter_name' => 'NONE',
                'is_csv_quoted' => false,
                'confidence' => 0.0,
                'average_columns' => 0.0,
                'consistent_columns' => false,
                'candidates' => [],
            ];
        }

        $sample = array_slice($lines, 0, 50);
        $bestDelimiter = null;
        $bestScore = 0.0;
        $bestIsQuoted = false;
        $bestAvgCols = 1.0;
        $bestConsistent = false;
        $candidateStats = [];

        foreach (self::CANDIDATES as $delimiter => $name) {
            $countsPlain = [];
            $countsCsv = [];
            $quotedHits = 0;

            foreach ($sample as $line) {
                if (str_contains($line, '"')) {
                    $quotedHits++;
                }

                $plainParts = explode($delimiter, $line);
                $countsPlain[] = count($plainParts);

                $csvParts = str_getcsv($line, $delimiter, '"', '\\');
                $countsCsv[] = count($csvParts);
            }

            $useCsv = $quotedHits > 0 && ($delimiter === ',' || $delimiter === ';');
            $counts = $useCsv ? $countsCsv : $countsPlain;

            $minCols = min($counts);
            $maxCols = max($counts);
            $avgCols = array_sum($counts) / count($counts);

            if ($avgCols <= 1.01) {
                $candidateStats[$name] = [
                    'name' => $name,
                    'avg_cols' => round($avgCols, 2),
                    'min_cols' => $minCols,
                    'max_cols' => $maxCols,
                    'consistency' => 0.0,
                    'score' => 0.0,
                ];
                continue;
            }

            // Mode frequency measures how consistently lines split into the exact same column count.
            $freq = array_count_values($counts);
            arsort($freq);
            $modeCount = reset($freq);
            $modeCols = (int) key($freq);
            $consistency = $modeCount / count($counts);

            // Detect multi-record prefix pattern (e.g., H|..., D|..., P|..., C|...) where column counts vary intentionally by record type
            $multiRecordPrefixHits = 0;
            foreach ($sample as $line) {
                $firstToken = strtoupper(trim((string) strtok($line, $delimiter)));
                if (in_array($firstToken, ['H', 'D', 'P', 'C', 'I', 'T', 'HDR', 'CLM', 'DGN', 'PRC', 'TRM', 'FTR', '01', '02', '03', '04', '05'], true)) {
                    $multiRecordPrefixHits++;
                }
            }
            $isMultiRecordCandidate = $multiRecordPrefixHits >= max(2, (int) floor(count($sample) * 0.6)) && min($counts) >= 2;

            // Bonus for TAB/PIPE when column counts are high and consistent (e.g., E-Klaim uses TAB,
            // while inside DIAGLIST/PROCLIST it uses ';' and inside descriptions it uses ',').
            $spreadPenalty = (!$isMultiRecordCandidate && $maxCols > $minCols)
                ? min(0.35, ($maxCols - $minCols) / max(1, $modeCols) * 0.25)
                : 0.0;
            $effectiveConsistency = $isMultiRecordCandidate ? max($consistency, 0.85) : $consistency;
            $columnRichness = min(1.0, log(max(2, $modeCols), 2) / 5.0);
            $delimiterPriorityBonus = match ($delimiter) {
                "\t" => 0.12,
                '|' => 0.08,
                ';' => 0.05,
                ',' => 0.03,
                default => 0.0,
            };

            $score = max(0.0, ($effectiveConsistency * 0.72) + ($columnRichness * 0.20) + $delimiterPriorityBonus - $spreadPenalty);
            if ($modeCols < 2 && !$isMultiRecordCandidate) {
                $score = 0.0;
            }

            $candidateStats[$name] = [
                'name' => $name,
                'avg_cols' => round($avgCols, 2),
                'min_cols' => $minCols,
                'max_cols' => $maxCols,
                'consistency' => round($consistency, 4),
                'score' => round($score, 4),
            ];

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestDelimiter = $delimiter;
                $bestIsQuoted = $useCsv;
                $bestAvgCols = $avgCols;
                $bestConsistent = $consistency >= 0.85 && ($maxCols - $minCols) <= 1;
            }
        }

        $confidence = $bestDelimiter !== null ? min(0.99, round($bestScore, 2)) : 0.0;

        return [
            'delimiter' => $bestDelimiter,
            'delimiter_name' => $bestDelimiter !== null ? self::CANDIDATES[$bestDelimiter] : 'NONE',
            'is_csv_quoted' => $bestIsQuoted,
            'confidence' => $confidence,
            'average_columns' => round($bestAvgCols, 2),
            'consistent_columns' => $bestConsistent,
            'candidates' => $candidateStats,
        ];
    }

    /**
     * Split a single line using the detected delimiter & quoting mode.
     *
     * @return array<int, string>
     */
    public function splitLine(string $line, string $delimiter, bool $isCsvQuoted = false): array
    {
        if ($isCsvQuoted) {
            return array_map(
                fn (?string $val): string => trim((string) $val),
                str_getcsv($line, $delimiter, '"', '\\')
            );
        }

        return array_map(
            fn (string $val): string => trim($val),
            explode($delimiter, $line)
        );
    }

    public static function labelFor(?string $delimiter): string
    {
        return match ($delimiter) {
            "\t" => 'Tab (\\t)',
            ';' => 'Titik Koma (;)',
            '|' => 'Pipe (|)',
            ',' => 'Koma (,)',
            '^' => 'Caret (^)',
            null, '' => 'Tidak Terdeteksi / Fixed-Width',
            default => "Karakter ({$delimiter})",
        };
    }
}
