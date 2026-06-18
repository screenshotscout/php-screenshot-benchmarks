<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use ScreenshotBenchmarks\Config;
use ScreenshotBenchmarks\Reporting\PerformanceReporter;
use ScreenshotBenchmarks\Support\Cli;
use ScreenshotBenchmarks\Support\Filesystem;
use ScreenshotBenchmarks\Support\PerformanceConfig;
use ScreenshotBenchmarks\Support\ProcessSampler;
use ScreenshotBenchmarks\Support\RunMetadata;
use ScreenshotBenchmarks\Support\RunPaths;
use ScreenshotBenchmarks\Support\Sanitize;
use Symfony\Component\Process\Process;

try {
    $options = Cli::parse($argv);
    $kind = Cli::choice($options, 'kind', ['viewport', 'full_page', 'selector'], 'viewport');
    $config = PerformanceConfig::read();
    $tools = Cli::list($options, 'tool') ?: array_values($config['tools']);
    validateTools($tools);

    $runs = (int) $config['runs'];
    $warmups = (int) $config['warmups'];
    $totalRuns = $runs + $warmups;
    $paths = RunPaths::create(Cli::string($options, 'run-id'));
    $metadata = RunMetadata::collect($paths['run_id']);
    RunMetadata::write($paths['results_dir'] . DIRECTORY_SEPARATOR . 'run_metadata.json', $metadata);
    $cpuCoresLogical = max(1, (int) $metadata['cpu_cores_logical']);

    $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'screenshot-performance-' . bin2hex(random_bytes(6));
    Filesystem::ensureDir($tempDir);
    $rows = [];

    try {
        foreach ($tools as $tool) {
            for ($index = 0; $index < $totalRuns; $index++) {
                $output = $tempDir . DIRECTORY_SEPARATOR . "{$tool}_{$kind}_{$index}.png";
                $rows[] = runTrial(
                    tool: $tool,
                    kind: $kind,
                    runIndex: $index,
                    isWarmup: $index < $warmups,
                    url: (string) $config['url'],
                    selector: (string) $config['selector'],
                    output: $output,
                    viewportWidth: (int) $config['viewport_width'],
                    viewportHeight: (int) $config['viewport_height'],
                    timeoutSeconds: (int) $config['timeout_seconds'],
                    cpuCoresLogical: $cpuCoresLogical,
                );
            }
        }
    } finally {
        Filesystem::removeDir($tempDir);
    }

    PerformanceReporter::writeRaw($paths['results_dir'] . DIRECTORY_SEPARATOR . 'performance_raw.csv', $rows);
    PerformanceReporter::writeSummary($paths['results_dir'] . DIRECTORY_SEPARATOR . 'performance_summary.csv', $rows);

    echo 'Wrote results to ' . $paths['results_dir'] . "\n";
    exit(0);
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

function runTrial(
    string $tool,
    string $kind,
    int $runIndex,
    bool $isWarmup,
    string $url,
    string $selector,
    string $output,
    int $viewportWidth,
    int $viewportHeight,
    int $timeoutSeconds,
    int $cpuCoresLogical,
): array {
    $command = [
        PHP_BINARY,
        Config::root() . DIRECTORY_SEPARATOR . 'benchmark' . DIRECTORY_SEPARATOR . 'performance' . DIRECTORY_SEPARATOR . 'worker.php',
        '--tool',
        $tool,
        '--kind',
        $kind,
        '--url',
        $url,
        '--selector',
        $selector,
        '--output',
        $output,
        '--viewport-width',
        (string) $viewportWidth,
        '--viewport-height',
        (string) $viewportHeight,
        '--timeout-seconds',
        (string) $timeoutSeconds,
    ];

    $started = microtime(true);
    $process = new Process($command, Config::root());
    $process->setTimeout(null);
    $process->start();
    $pid = $process->getPid() ?? 0;
    $sampler = new ProcessSampler($pid);
    $peakRss = 0;
    $peakCpu = 0.0;

    while ($process->isRunning()) {
        $sample = $sampler->sample();
        $peakRss = max($peakRss, $sample['rss_bytes']);
        $peakCpu = max($peakCpu, $sample['cpu_seconds']);
        usleep(100000);
    }

    $process->wait();
    $sample = $sampler->sample();
    $peakRss = max($peakRss, $sample['rss_bytes']);
    $peakCpu = max($peakCpu, $sample['cpu_seconds']);
    $wallTime = microtime(true) - $started;
    $avgCoresBusy = $wallTime > 0 ? $peakCpu / $wallTime : 0.0;
    $cpuLoadPercent = ($avgCoresBusy / $cpuCoresLogical) * 100;

    $success = $process->getExitCode() === 0;
    $error = '';
    $stdout = trim($process->getOutput());
    if ($stdout !== '') {
        $lines = preg_split('/\R/', $stdout) ?: [];
        $payload = json_decode((string) end($lines), true);
        if (is_array($payload)) {
            $success = (bool) ($payload['success'] ?? $success);
            $error = (string) ($payload['error'] ?? '');
        } else {
            $error = $stdout;
        }
    }

    $stderr = trim($process->getErrorOutput());
    if ($stderr !== '' && !$success) {
        $error = trim($error . "\n" . $stderr);
    }

    return [
        'tool' => $tool,
        'kind' => $kind,
        'run_index' => $runIndex,
        'is_warmup' => $isWarmup,
        'success' => $success,
        'wall_time_seconds' => round($wallTime, 6),
        'peak_ram_mb' => round($peakRss / 1024 / 1024, 6),
        'cpu_seconds' => round($peakCpu, 6),
        'avg_cores_busy' => round($avgCoresBusy, 6),
        'cpu_load_percent' => round($cpuLoadPercent, 6),
        'error' => Sanitize::text($error),
    ];
}

