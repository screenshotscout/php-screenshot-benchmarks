<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

final class ReliabilityManifest
{
    /**
     * @return list<array{category: string, url: string}>
     */
    public static function read(string $category, string $path): array
    {
        $rows = Csv::read($path);
        $pages = [];

        foreach ($rows as $row) {
            $url = trim($row['url'] ?? '');
            if ($url === '') {
                continue;
            }

            $pages[] = [
                'category' => $category,
                'url' => $url,
            ];
        }

        return $pages;
    }
}

