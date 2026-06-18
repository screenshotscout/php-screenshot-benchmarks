<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

use RuntimeException;
use ScreenshotBenchmarks\Config;

final class BrowserPaths
{
    public static function chrome(): string
    {
        return self::pathFromEnvOrCache('CHROME_PATH', 'chrome');
    }

    public static function chromedriver(): string
    {
        return self::pathFromEnvOrCache('CHROMEDRIVER_PATH', 'chromedriver');
    }

    public static function nodeModules(): string
    {
        return Config::root() . DIRECTORY_SEPARATOR . 'node_modules';
    }

    private static function pathFromEnvOrCache(string $envName, string $cacheKey): string
    {
        $envPath = getenv($envName);
        if (is_string($envPath) && $envPath !== '') {
            return self::requireFile($envPath, $envName);
        }

        $paths = self::cachedPaths();
        if (!isset($paths[$cacheKey]) || !is_string($paths[$cacheKey])) {
            throw new RuntimeException(
                "Browser path '{$cacheKey}' is missing. Run `npm run setup-browsers` first."
            );
        }

        return self::requireFile($paths[$cacheKey], $cacheKey);
    }

    /**
     * @return array<string, mixed>
     */
    private static function cachedPaths(): array
    {
        $path = Config::cacheDir() . DIRECTORY_SEPARATOR . 'browsers' . DIRECTORY_SEPARATOR . 'paths.json';
        if (!is_file($path)) {
            throw new RuntimeException("Browser paths file not found at {$path}. Run `npm run setup-browsers` first.");
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) {
            throw new RuntimeException("Browser paths file is not valid JSON: {$path}");
        }

        return $data;
    }

    private static function requireFile(string $path, string $label): string
    {
        if (!is_file($path)) {
            throw new RuntimeException("{$label} path does not exist: {$path}");
        }

        return $path;
    }
}

