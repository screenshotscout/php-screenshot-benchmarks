<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use ScreenshotBenchmarks\Capture\AdapterFactory;
use ScreenshotBenchmarks\Capture\CaptureOptions;
use ScreenshotBenchmarks\Config;
use ScreenshotBenchmarks\Support\Cli;

try {
    $options = Cli::parse($argv);
    $tool = Cli::string($options, 'tool');
    $url = Cli::string($options, 'url');
    $output = Cli::string($options, 'output');

    if ($tool === null || $url === null || $output === null) {
        throw new InvalidArgumentException('--tool, --url, and --output are required.');
    }

    $kind = Cli::choice($options, 'kind', ['viewport', 'full_page', 'selector'], 'viewport');
    $selector = Cli::string($options, 'selector', Config::DEFAULT_SELECTOR) ?? Config::DEFAULT_SELECTOR;
    $viewportWidth = (int) (Cli::string($options, 'viewport-width', (string) Config::DEFAULT_VIEWPORT_WIDTH));
    $viewportHeight = (int) (Cli::string($options, 'viewport-height', (string) Config::DEFAULT_VIEWPORT_HEIGHT));
    $timeoutSeconds = (int) (Cli::string($options, 'timeout-seconds', (string) Config::DEFAULT_TIMEOUT_SECONDS));

    $result = AdapterFactory::get($tool)->capture(new CaptureOptions(
        url: $url,
        outputPath: $output,
        kind: $kind,
        selector: $selector,
        viewportWidth: $viewportWidth,
        viewportHeight: $viewportHeight,
        timeoutSeconds: $timeoutSeconds,
    ));

    echo json_encode($result->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    exit($result->success ? 0 : 1);
} catch (Throwable $throwable) {
    fwrite(STDERR, $throwable::class . ': ' . $throwable->getMessage() . "\n");
    exit(1);
}

