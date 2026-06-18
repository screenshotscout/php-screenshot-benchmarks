<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

final class RunMetadata
{
    /**
     * @return array<string, mixed>
     */
    public static function collect(string $runId): array
    {
        $logical = self::logicalCpuCores();

        return [
            'run_id' => $runId,
            'measured_at_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'cpu_cores_logical' => $logical,
            'cpu_cores_physical' => self::physicalCpuCores() ?: $logical,
            'cpu_model' => self::cpuModel(),
            'total_ram_mb' => self::totalRamMb(),
            'os' => php_uname('s') . ' ' . php_uname('r'),
            'php_version' => PHP_VERSION,
        ];
    }

    public static function write(string $path, array $metadata): void
    {
        Filesystem::ensureDir(dirname($path));
        file_put_contents($path, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }

    public static function logicalCpuCores(): int
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $value = getenv('NUMBER_OF_PROCESSORS');
            return max(1, (int) ($value ?: 1));
        }

        if (PHP_OS_FAMILY === 'Darwin') {
            return max(1, (int) trim((string) @shell_exec('sysctl -n hw.logicalcpu')));
        }

        return max(1, (int) trim((string) @shell_exec('nproc')));
    }

    private static function physicalCpuCores(): int
    {
        if (PHP_OS_FAMILY === 'Darwin') {
            return max(0, (int) trim((string) @shell_exec('sysctl -n hw.physicalcpu')));
        }

        return 0;
    }

    private static function cpuModel(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $model = trim((string) @shell_exec(
                'powershell -NoProfile -ExecutionPolicy Bypass -Command "(Get-CimInstance Win32_Processor | Select-Object -First 1 -ExpandProperty Name)"'
            ));
            return $model !== '' ? $model : 'unknown';
        }

        if (PHP_OS_FAMILY === 'Darwin') {
            $model = trim((string) @shell_exec('sysctl -n machdep.cpu.brand_string'));
            return $model !== '' ? $model : 'unknown';
        }

        $cpuinfo = @file('/proc/cpuinfo', FILE_IGNORE_NEW_LINES);
        if (is_array($cpuinfo)) {
            foreach ($cpuinfo as $line) {
                if (str_starts_with($line, 'model name')) {
                    return trim((string) substr($line, (int) strpos($line, ':') + 1));
                }
            }
        }

        return php_uname('m') ?: 'unknown';
    }

    private static function totalRamMb(): int
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $bytes = (int) trim((string) @shell_exec(
                'powershell -NoProfile -ExecutionPolicy Bypass -Command "(Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory"'
            ));
            return $bytes > 0 ? (int) round($bytes / 1024 / 1024) : 0;
        }

        if (PHP_OS_FAMILY === 'Darwin') {
            $bytes = (int) trim((string) @shell_exec('sysctl -n hw.memsize'));
            return $bytes > 0 ? (int) round($bytes / 1024 / 1024) : 0;
        }

        $meminfo = @file('/proc/meminfo', FILE_IGNORE_NEW_LINES);
        if (is_array($meminfo)) {
            foreach ($meminfo as $line) {
                if (preg_match('/^MemTotal:\s+(\d+)\s+kB$/', $line, $matches)) {
                    return (int) round(((int) $matches[1]) / 1024);
                }
            }
        }

        return 0;
    }
}

