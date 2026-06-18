<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use ScreenshotBenchmarks\Reporting\ReliabilityReporter;
use ScreenshotBenchmarks\Support\Cli;

try {
    $options = Cli::parse($argv);
    $rawPath = Cli::positional($options, 0);
    if ($rawPath === null) {
        throw new InvalidArgumentException('Usage: php benchmark/reliability/summarize.php path/to/reliability_raw.csv');
    }

    $rows = ReliabilityReporter::readRaw($rawPath);
    $summaryPath = dirname($rawPath) . DIRECTORY_SEPARATOR . 'reliability_summary.csv';
    ReliabilityReporter::writeSummary($summaryPath, $rows);

    echo "Wrote {$summaryPath}\n";
    exit(0);
} catch (Throwable $throwable) {
    fwrite(STDERR, $throwable::class . ': ' . $throwable->getMessage() . "\n");
    exit(1);
}

