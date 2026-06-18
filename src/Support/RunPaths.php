<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

use ScreenshotBenchmarks\Config;

final class RunPaths
{
    public static function utcTimestamp(): string
    {
        return gmdate('Ymd\THis\Z');
    }

    /**
     * @return array{run_id: string, run_dir: string, screenshots_dir: string, results_dir: string}
     */
    public static function create(?string $runId = null): array
    {
        $runId ??= self::utcTimestamp();
        $runDir = Config::runsDir() . DIRECTORY_SEPARATOR . $runId;
        $screenshotsDir = $runDir . DIRECTORY_SEPARATOR . 'screenshots';
        $resultsDir = $runDir . DIRECTORY_SEPARATOR . 'results';

        Filesystem::ensureDir($screenshotsDir);
        Filesystem::ensureDir($resultsDir);

        return [
            'run_id' => $runId,
            'run_dir' => $runDir,
            'screenshots_dir' => $screenshotsDir,
            'results_dir' => $resultsDir,
        ];
    }

    public static function safeUrlFilename(string $url): string
    {
        $parts = parse_url($url);
        $source = '';
        if (is_array($parts)) {
            $source = ($parts['host'] ?? '') . ($parts['path'] ?? '');
            if (isset($parts['query'])) {
                $source .= '_' . $parts['query'];
            }
        }

        $cleaned = self::safeSlug($source !== '' ? $source : $url);
        $digest = substr(sha1($url), 0, 8);

        return "{$cleaned}_{$digest}";
    }

    private static function safeSlug(string $value): string
    {
        $value = strtolower(trim($value));
        $chars = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $allowed = '';

        foreach ($chars as $char) {
            if (preg_match('/^[a-z0-9]$/', $char)) {
                $allowed .= $char;
            } elseif (in_array($char, ['-', '_', '.', ' '], true)) {
                $allowed .= '_';
            }
        }

        $allowed = trim($allowed, '_');
        return $allowed !== '' ? $allowed : 'page';
    }
}

