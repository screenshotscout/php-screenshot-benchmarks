<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use ScreenshotBenchmarks\Capture\AdapterFactory;
use ScreenshotBenchmarks\Capture\CaptureOptions;
use ScreenshotBenchmarks\Config;
use ScreenshotBenchmarks\Support\Cli;
use ScreenshotBenchmarks\Support\Filesystem;
use ScreenshotBenchmarks\Ubol\UbolInstaller;

try {
    $options = Cli::parse($argv);
    $tools = Cli::list($options, 'tool') ?: Config::LOCAL_BROWSER_TOOLS;
    foreach ($tools as $tool) {
        if (!in_array($tool, Config::LOCAL_BROWSER_TOOLS, true)) {
            throw new InvalidArgumentException("uBOL smoke only supports local browser tools: {$tool}");
        }
    }

    $extensionDir = UbolInstaller::ensure();
    echo 'uBOL ' . UbolInstaller::VERSION . ": {$extensionDir}\n";
    echo 'Expected rulesets: ' . implode(', ', UbolInstaller::rulesets()) . "\n";

    $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ubol-smoke-' . bin2hex(random_bytes(6));
    Filesystem::ensureDir($tempDir);
    $failed = false;

    try {
        foreach ($tools as $tool) {
            $outputPath = $tempDir . DIRECTORY_SEPARATOR . "{$tool}.png";
            $result = AdapterFactory::get($tool)->capture(new CaptureOptions(
                url: Config::DEFAULT_URL,
                outputPath: $outputPath,
                timeoutSeconds: 60,
                reliabilityCategory: 'ads',
                useUbol: true,
            ));

            if ($result->success && is_file($outputPath) && filesize($outputPath) > 0) {
                echo "ok: {$tool}\n";
            } else {
                $failed = true;
                echo "failed: {$tool}: {$result->error}\n";
            }
        }
    } finally {
        Filesystem::removeDir($tempDir);
    }

    exit($failed ? 1 : 0);
} catch (Throwable $throwable) {
    fwrite(STDERR, $throwable::class . ': ' . $throwable->getMessage() . "\n");
    exit(1);
}

