<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

use RuntimeException;

final class Csv
{
    /**
     * @param list<string> $fields
     * @param iterable<array<string, mixed>> $rows
     */
    public static function write(string $path, array $fields, iterable $rows): void
    {
        Filesystem::ensureDir(dirname($path));
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Could not open CSV for writing: {$path}");
        }

        fputcsv($handle, $fields, ',', '"', '\\');
        foreach ($rows as $row) {
            $values = [];
            foreach ($fields as $field) {
                $value = $row[$field] ?? '';
                if (is_bool($value)) {
                    $value = $value ? 'true' : 'false';
                }
                $values[] = $value;
            }
            fputcsv($handle, $values, ',', '"', '\\');
        }

        fclose($handle);
    }

    /**
     * @return list<array<string, string>>
     */
    public static function read(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Could not open CSV for reading: {$path}");
        }

        $header = fgetcsv($handle, null, ',', '"', '\\');
        if (!is_array($header)) {
            fclose($handle);
            throw new RuntimeException("CSV has no header row: {$path}");
        }
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        }

        $rows = [];
        while (($values = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            $row = [];
            foreach ($header as $index => $field) {
                $row[(string) $field] = isset($values[$index]) ? (string) $values[$index] : '';
            }
            $rows[] = $row;
        }

        fclose($handle);
        return $rows;
    }
}
