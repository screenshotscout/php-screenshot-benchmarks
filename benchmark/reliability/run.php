<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use ScreenshotBenchmarks\Capture\AdapterFactory;
use ScreenshotBenchmarks\Capture\CaptureOptions;
use ScreenshotBenchmarks\Config;
use ScreenshotBenchmarks\Reporting\ReliabilityReporter;
use ScreenshotBenchmarks\Support\Cli;
use ScreenshotBenchmarks\Support\Filesystem;
use ScreenshotBenchmarks\Support\ReliabilityManifest;
use ScreenshotBenchmarks\Support\RunPaths;

try {
    $options = Cli::parse($argv);
    $tools = Cli::list($options, 'tool') ?: Config::TOOLS;
    $categories = Cli::list($options, 'category') ?: Config::RELIABILITY_CATEGORIES;
    validateTools($tools);

    $manifestPaths = Config::reliabilityManifests();
    foreach ($categories as $category) {
        if (!isset($manifestPaths[$category])) {
            throw new InvalidArgumentException("Unknown reliability category: {$category}");
        }
    }

    $paths = RunPaths::create(Cli::string($options, 'run-id'));
    $pages = [];
    foreach ($categories as $category) {
        array_push($pages, ...ReliabilityManifest::read($category, $manifestPaths[$category]));
    }

    $failed = false;
    $rows = [];
    foreach ($pages as $page) {
        foreach ($tools as $tool) {
            $outputPath = $paths['screenshots_dir']
                . DIRECTORY_SEPARATOR . 'reliability'
                . DIRECTORY_SEPARATOR . $page['category']
                . DIRECTORY_SEPARATOR . $tool
                . DIRECTORY_SEPARATOR . RunPaths::safeUrlFilename($page['url'])
                . '.png';

            $result = AdapterFactory::get($tool)->capture(new CaptureOptions(
                url: $page['url'],
                outputPath: $outputPath,
                kind: kindForCategory($page['category']),
                settleSeconds: 2,
                reliabilityCategory: $page['category'],
                useUbol: usesUbol($tool, $page['category']),
            ));

            if ($result->success) {
                echo "ok: {$page['category']}/{$tool}/{$page['url']}\n";
            } else {
                $failed = true;
                echo "failed: {$page['category']}/{$tool}/{$page['url']}: {$result->error}\n";
            }

            $rows[] = [
                'category' => $page['category'],
                'url' => $page['url'],
                'tool' => $tool,
                'screenshot' => Filesystem::relativePath($outputPath, $paths['run_dir']),
                'capture_success' => $result->success ? 'true' : 'false',
                'capture_error' => $result->error,
                'result' => '',
                'notes' => '',
            ];
        }
    }

    ReliabilityReporter::writeRaw($paths['results_dir'] . DIRECTORY_SEPARATOR . 'reliability_raw.csv', $rows);
    echo 'Wrote screenshots to ' . $paths['screenshots_dir'] . "\n";
    echo 'Wrote raw reliability rows to ' . $paths['results_dir'] . DIRECTORY_SEPARATOR . "reliability_raw.csv\n";
    exit($failed ? 1 : 0);
} catch (Throwable $throwable) {
    fwrite(STDERR, $throwable::class . ': ' . $throwable->getMessage() . "\n");
    exit(1);
}

/**
 * @param list<string> $tools
 */
function validateTools(array $tools): void
{
    foreach ($tools as $tool) {
        if (!in_array($tool, Config::TOOLS, true)) {
            throw new InvalidArgumentException("Unknown screenshot tool: {$tool}");
        }
    }
}

function kindForCategory(string $category): string
{
    return in_array($category, ['ads', 'full_page'], true) ? 'full_page' : 'viewport';
}

function usesUbol(string $tool, string $category): bool
{
    return $tool !== 'screenshot_scout' && in_array($category, ['ads', 'cookie_banners'], true);
}

