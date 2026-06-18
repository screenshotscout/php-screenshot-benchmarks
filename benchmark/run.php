<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use ScreenshotBenchmarks\Config;
use ScreenshotBenchmarks\Support\Cli;
use ScreenshotBenchmarks\Support\RunPaths;
use Symfony\Component\Process\Process;

try {
    $options = Cli::parse($argv);
    $runId = Cli::string($options, 'run-id') ?? RunPaths::utcTimestamp();
    $performanceKind = Cli::choice($options, 'performance-kind', ['viewport', 'full_page', 'selector'], 'viewport');
    $tools = Cli::list($options, 'tool');
    $categories = Cli::list($options, 'category');
    $runDir = Config::runsDir() . DIRECTORY_SEPARATOR . $runId;

    echo "Run id: {$runId}\n";
    echo "Run folder: {$runDir}\n";

    $performanceCommand = [
        PHP_BINARY,
        Config::root() . DIRECTORY_SEPARATOR . 'benchmark' . DIRECTORY_SEPARATOR . 'performance' . DIRECTORY_SEPARATOR . 'run.php',
        '--run-id',
        $runId,
        '--kind',
        $performanceKind,
    ];
    $reliabilityCommand = [
        PHP_BINARY,
        Config::root() . DIRECTORY_SEPARATOR . 'benchmark' . DIRECTORY_SEPARATOR . 'reliability' . DIRECTORY_SEPARATOR . 'run.php',
        '--run-id',
        $runId,
    ];

    foreach ($tools as $tool) {
        array_push($performanceCommand, '--tool', $tool);
        array_push($reliabilityCommand, '--tool', $tool);
    }
    foreach ($categories as $category) {
        array_push($reliabilityCommand, '--category', $category);
    }

    $performanceCode = runCommand('performance benchmark', $performanceCommand);
    $reliabilityCode = runCommand('reliability screenshots', $reliabilityCommand);

    echo "Run folder: {$runDir}\n";
    echo "After grading reliability_raw.csv, create the summary with:\n";
    echo PHP_BINARY . ' benchmark/reliability/summarize.php '
        . $runDir . DIRECTORY_SEPARATOR . 'results' . DIRECTORY_SEPARATOR . "reliability_raw.csv\n";

    exit(($performanceCode || $reliabilityCode) ? 1 : 0);
} catch (Throwable $throwable) {
    fwrite(STDERR, $throwable::class . ': ' . $throwable->getMessage() . "\n");
    exit(1);
}

/**
 * @param list<string> $command
 */
function runCommand(string $label, array $command): int
{
    echo "\nRunning {$label}...\n";
    $process = new Process($command, Config::root());
    $process->setTimeout(null);
    $process->run(static function (string $type, string $buffer): void {
        echo $buffer;
    });

    return $process->getExitCode() ?? 1;
}

