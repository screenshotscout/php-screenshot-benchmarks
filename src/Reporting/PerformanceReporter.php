<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Reporting;

use ScreenshotBenchmarks\Support\Csv;

final class PerformanceReporter
{
    public const RAW_FIELDS = [
        'tool',
        'kind',
        'run_index',
        'is_warmup',
        'success',
        'wall_time_seconds',
        'peak_ram_mb',
        'cpu_seconds',
        'avg_cores_busy',
        'cpu_load_percent',
        'error',
    ];

    public const SUMMARY_FIELDS = [
        'tool',
        'kind',
        'successful_runs',
        'median_wall_time_seconds',
        'median_peak_ram_mb',
        'median_cpu_seconds',
        'median_avg_cores_busy',
        'median_cpu_load_percent',
    ];

    /**
     * @param list<array<string, mixed>> $rows
     */
    public static function writeRaw(string $path, array $rows): void
    {
        Csv::write($path, self::RAW_FIELDS, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public static function writeSummary(string $path, array $rows): void
    {
        Csv::write($path, self::SUMMARY_FIELDS, self::summarize($rows));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function summarize(array $rows): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            if (($row['is_warmup'] ?? false) || !($row['success'] ?? false)) {
                continue;
            }

            $key = $row['tool'] . '|' . $row['kind'];
            $grouped[$key][] = $row;
        }

        ksort($grouped);
        $summary = [];
        foreach ($grouped as $group) {
            $first = $group[0];
            $summary[] = [
                'tool' => $first['tool'],
                'kind' => $first['kind'],
                'successful_runs' => count($group),
                'median_wall_time_seconds' => self::median($group, 'wall_time_seconds'),
                'median_peak_ram_mb' => self::median($group, 'peak_ram_mb'),
                'median_cpu_seconds' => self::median($group, 'cpu_seconds'),
                'median_avg_cores_busy' => self::median($group, 'avg_cores_busy'),
                'median_cpu_load_percent' => self::median($group, 'cpu_load_percent'),
            ];
        }

        return $summary;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private static function median(array $rows, string $field): float
    {
        $values = array_map(static fn(array $row): float => (float) $row[$field], $rows);
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        if ($count % 2 === 1) {
            return round($values[$middle], 6);
        }

        return round(($values[$middle - 1] + $values[$middle]) / 2, 6);
    }
}

