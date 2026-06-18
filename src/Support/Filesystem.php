<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

use RuntimeException;

final class Filesystem
{
    public static function ensureDir(string $path): void
    {
        if (is_dir($path)) {
            return;
        }

        if (!mkdir($path, 0777, true) && !is_dir($path)) {
            throw new RuntimeException("Could not create directory: {$path}");
        }
    }

    public static function relativePath(string $path, string $base): string
    {
        $path = str_replace('\\', '/', realpath($path) ?: $path);
        $base = rtrim(str_replace('\\', '/', realpath($base) ?: $base), '/');

        if (str_starts_with($path, $base . '/')) {
            return substr($path, strlen($base) + 1);
        }

        return $path;
    }

    public static function removeDir(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $items = scandir($path);
        if ($items === false) {
            throw new RuntimeException("Could not list directory: {$path}");
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $child = $path . DIRECTORY_SEPARATOR . $item;
            if (is_dir($child) && !is_link($child)) {
                self::removeDir($child);
            } elseif (!unlink($child)) {
                throw new RuntimeException("Could not remove file: {$child}");
            }
        }

        if (!rmdir($path)) {
            throw new RuntimeException("Could not remove directory: {$path}");
        }
    }
}

