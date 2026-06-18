<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Ubol;

use RuntimeException;
use ScreenshotBenchmarks\Config;
use ScreenshotBenchmarks\Support\Filesystem;
use ZipArchive;

final class UbolInstaller
{
    public const VERSION = '2026.516.1652';
    private const ASSET_NAME = 'uBOLite_' . self::VERSION . '.chromium.zip';
    private const DOWNLOAD_URL = 'https://github.com/uBlockOrigin/uBOL-home/releases/download/' . self::VERSION . '/' . self::ASSET_NAME;
    private const RULESETS = [
        'default',
        'annoyances-cookies',
        'annoyances-overlays',
        'annoyances-social',
        'annoyances-notifications',
    ];

    public static function ensure(): string
    {
        $extensionDir = self::extensionDir();
        if (is_file($extensionDir . DIRECTORY_SEPARATOR . 'manifest.json')) {
            return $extensionDir;
        }

        Filesystem::ensureDir(dirname($extensionDir));
        $archivePath = dirname($extensionDir) . DIRECTORY_SEPARATOR . self::ASSET_NAME;
        if (!is_file($archivePath)) {
            file_put_contents($archivePath, self::download(self::DOWNLOAD_URL));
        }

        $tempDir = dirname($extensionDir) . DIRECTORY_SEPARATOR . self::VERSION . '.tmp';
        Filesystem::removeDir($tempDir);
        Filesystem::ensureDir($tempDir);

        $archive = new ZipArchive();
        if ($archive->open($archivePath) !== true) {
            throw new RuntimeException("Could not open uBOL archive: {$archivePath}");
        }
        $archive->extractTo($tempDir);
        $archive->close();

        $extractedRoot = self::findExtensionRoot($tempDir);
        Filesystem::removeDir($extensionDir);
        if (!rename($extractedRoot, $extensionDir)) {
            throw new RuntimeException("Could not move uBOL extension into {$extensionDir}");
        }
        if (is_dir($tempDir)) {
            Filesystem::removeDir($tempDir);
        }

        self::validate($extensionDir);
        return $extensionDir;
    }

    /**
     * @return list<string>
     */
    public static function extensionArgs(): array
    {
        $path = self::ensure();
        return [
            "--disable-extensions-except={$path}",
            "--load-extension={$path}",
        ];
    }

    /**
     * @return array<int|string, string>
     */
    public static function browsershotArguments(): array
    {
        $path = self::ensure();
        return [
            'disable-extensions-except' => $path,
            'load-extension' => $path,
        ];
    }

    /**
     * @return list<string>
     */
    public static function rulesets(): array
    {
        return self::RULESETS;
    }

    private static function extensionDir(): string
    {
        return Config::cacheDir()
            . DIRECTORY_SEPARATOR . 'extensions'
            . DIRECTORY_SEPARATOR . 'ublock_origin_lite'
            . DIRECTORY_SEPARATOR . self::VERSION;
    }

    private static function download(string $url): string
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException("Could not initialize cURL for {$url}");
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_USERAGENT => 'php-screenshot-benchmarks',
        ]);

        $body = curl_exec($handle);
        $error = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        if (!is_string($body) || $body === '' || $status >= 400) {
            throw new RuntimeException("Could not download {$url}: HTTP {$status} {$error}");
        }

        return $body;
    }

    private static function validate(string $extensionDir): void
    {
        if (!is_file($extensionDir . DIRECTORY_SEPARATOR . 'manifest.json')) {
            throw new RuntimeException("uBOL manifest not found in {$extensionDir}");
        }

        $rulesetDetails = $extensionDir . DIRECTORY_SEPARATOR . 'rulesets' . DIRECTORY_SEPARATOR . 'ruleset-details.json';
        if (!is_file($rulesetDetails)) {
            return;
        }

        $details = json_decode((string) file_get_contents($rulesetDetails), true);
        if (!is_array($details)) {
            throw new RuntimeException("uBOL ruleset details are not valid JSON: {$rulesetDetails}");
        }

        $available = [];
        foreach ($details as $item) {
            if (is_array($item) && isset($item['id']) && is_string($item['id'])) {
                $available[$item['id']] = true;
            }
        }

        $missing = [];
        foreach (self::RULESETS as $ruleset) {
            if ($ruleset !== 'default' && !isset($available[$ruleset])) {
                $missing[] = $ruleset;
            }
        }

        if ($missing !== []) {
            throw new RuntimeException('uBOL release is missing expected rulesets: ' . implode(', ', $missing));
        }
    }

    private static function findExtensionRoot(string $directory): string
    {
        if (is_file($directory . DIRECTORY_SEPARATOR . 'manifest.json')) {
            return $directory;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getFilename() === 'manifest.json') {
                return dirname($file->getPathname());
            }
        }

        throw new RuntimeException('Downloaded uBOL archive did not contain manifest.json');
    }
}

