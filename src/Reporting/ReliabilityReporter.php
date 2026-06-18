<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Reporting;

use RuntimeException;
use ScreenshotBenchmarks\Support\Csv;

final class ReliabilityReporter
{
    public const RAW_FIELDS = [
        'category',
        'url',
        'tool',
        'screenshot',
        'capture_success',
        'capture_error',
        'result',
        'notes',
    ];

    public const SUMMARY_FIELDS = [
        'category',
        'tool',
        'total',
        'pass',
        'fail',
        'na',
        'success_rate',
    ];

    private const VALID_RESULTS = [
        '' => true,
        'pass' => true,
        'fail' => true,
        'na' => true,
    ];

    /**
     * @param list<array<string, mixed>> $rows
     */
    public static function writeRaw(string $path, array $rows): void
    {
        Csv::write($path, self::RAW_FIELDS, $rows);
    }

    /**
     * @return list<array<string, string>>
     */
    public static function readRaw(string $path): array
    {
        $rows = Csv::read($path);
        $fields = array_keys($rows[0] ?? array_fill_keys(self::RAW_FIELDS, ''));
        $missing = array_values(array_diff(self::RAW_FIELDS, $fields));
        if ($missing !== []) {
            throw new RuntimeException('Missing required columns: ' . implode(', ', $missing));
        }

        return $rows;
    }

    /**
     * @param list<array<string, string>> $rows
     */
    public static function writeSummary(string $path, array $rows): void
    {
        Csv::write($path, self::SUMMARY_FIELDS, self::summarize($rows));
    }

    /**
     * @param list<array<string, string>> $rows
     * @return list<array<string, mixed>>
     */
    public static function summarize(array $rows): array
    {
        $grouped = [];
        $blankCount = 0;
        $invalid = [];

        foreach ($rows as $index => $row) {
            $result = strtolower(trim($row['result'] ?? ''));
            if (!isset(self::VALID_RESULTS[$result])) {
                $invalid[] = 'line ' . ($index + 2) . ': ' . $result;
                continue;
            }
            if ($result === '') {
                $blankCount++;
            }

            $key = ($row['category'] ?? '') . '|' . ($row['tool'] ?? '');
            $grouped[$key] ??= [
                'category' => $row['category'] ?? '',
                'tool' => $row['tool'] ?? '',
                'total' => 0,
                'pass' => 0,
                'fail' => 0,
                'na' => 0,
            ];
            $grouped[$key]['total']++;
            if ($result !== '') {
                $grouped[$key][$result]++;
            }
        }

        if ($invalid !== []) {
            throw new RuntimeException('Invalid result values: ' . implode('; ', $invalid));
        }
        if ($blankCount > 0) {
            throw new RuntimeException(
                "{$blankCount} reliability rows still have blank result values. Grade every row before summarizing."
            );
        }

        ksort($grouped);
        $summary = [];
        foreach ($grouped as $group) {
            $denominator = $group['pass'] + $group['fail'];
            $summary[] = [
                ...$group,
                'success_rate' => $denominator === 0 ? '' : round($group['pass'] / $denominator, 6),
            ];
        }

        return $summary;
    }
}

