<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

use RuntimeException;
use ScreenshotBenchmarks\Config;

final class PerformanceConfig
{
    /**
     * @return array<string, mixed>
     */
    public static function read(?string $path = null): array
    {
        $path ??= Config::manifestsDir() . DIRECTORY_SEPARATOR . 'performance.toml';
        if (!is_file($path)) {
            throw new RuntimeException("Performance config not found: {$path}");
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException("Could not read performance config: {$path}");
        }

        $section = null;
        $data = [];
        $count = count($lines);

        for ($i = 0; $i < $count; $i++) {
            $line = trim($lines[$i]);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (preg_match('/^\[(.+)]$/', $line, $matches)) {
                $section = $matches[1];
                continue;
            }
            if ($section !== 'performance') {
                continue;
            }
            if (preg_match('/^([A-Za-z0-9_]+)\s*=\s*\[$/', $line, $matches)) {
                $values = [];
                while (++$i < $count) {
                    $item = trim($lines[$i]);
                    if ($item === ']') {
                        break;
                    }
                    $item = rtrim($item, ',');
                    if (preg_match('/^"([^"]+)"$/', $item, $valueMatches)) {
                        $values[] = $valueMatches[1];
                    }
                }
                $data[$matches[1]] = $values;
                continue;
            }
            if (preg_match('/^([A-Za-z0-9_]+)\s*=\s*(.+)$/', $line, $matches)) {
                $data[$matches[1]] = self::parseValue($matches[2]);
            }
        }

        if (!isset($data['tools']) || !is_array($data['tools'])) {
            throw new RuntimeException("Performance config is missing tools list: {$path}");
        }

        return $data;
    }

    private static function parseValue(string $value): string|int
    {
        $value = trim($value);
        if (preg_match('/^"([^"]*)"$/', $value, $matches)) {
            return $matches[1];
        }
        if (preg_match('/^-?\d+$/', $value)) {
            return (int) $value;
        }

        return $value;
    }
}

