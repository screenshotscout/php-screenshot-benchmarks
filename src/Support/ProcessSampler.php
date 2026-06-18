<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

final class ProcessSampler
{
    private static ?int $linuxClockTicks = null;
    private static ?int $linuxPageSize = null;

    public function __construct(private readonly int $rootPid)
    {
    }

    /**
     * @return array{rss_bytes: int, cpu_seconds: float}
     */
    public function sample(): array
    {
        if ($this->rootPid <= 0) {
            return ['rss_bytes' => 0, 'cpu_seconds' => 0.0];
        }

        return match (PHP_OS_FAMILY) {
            'Linux' => $this->sampleLinux(),
            'Darwin' => $this->samplePs(),
            'Windows' => $this->sampleWindows(),
            default => ['rss_bytes' => 0, 'cpu_seconds' => 0.0],
        };
    }

    /**
     * @return array{rss_bytes: int, cpu_seconds: float}
     */
    private function sampleLinux(): array
    {
        $processes = [];
        foreach (glob('/proc/[0-9]*/stat') ?: [] as $statPath) {
            $stat = @file_get_contents($statPath);
            if (!is_string($stat)) {
                continue;
            }

            $parsed = $this->parseLinuxStat($stat, $statPath);
            if ($parsed !== null) {
                $processes[$parsed['pid']] = $parsed;
            }
        }

        return $this->totalsForTree($processes);
    }

    /**
     * @return array{pid: int, ppid: int, rss_bytes: int, cpu_seconds: float}|null
     */
    private function parseLinuxStat(string $stat, string $statPath): ?array
    {
        $pid = (int) basename(dirname($statPath));
        $end = strrpos($stat, ')');
        if ($end === false) {
            return null;
        }

        $parts = preg_split('/\s+/', trim(substr($stat, $end + 1))) ?: [];
        if (count($parts) < 22) {
            return null;
        }

        $clockTicks = self::linuxClockTicks();
        $pageSize = self::linuxPageSize();

        return [
            'pid' => $pid,
            'ppid' => (int) $parts[1],
            'rss_bytes' => max(0, (int) $parts[21]) * $pageSize,
            'cpu_seconds' => (((float) $parts[11]) + ((float) $parts[12])) / $clockTicks,
        ];
    }

    /**
     * @return array{rss_bytes: int, cpu_seconds: float}
     */
    private function samplePs(): array
    {
        $output = @shell_exec('ps -axo pid=,ppid=,rss=,time=');
        if (!is_string($output) || trim($output) === '') {
            return ['rss_bytes' => 0, 'cpu_seconds' => 0.0];
        }

        $processes = [];
        foreach (preg_split('/\r?\n/', trim($output)) ?: [] as $line) {
            $parts = preg_split('/\s+/', trim($line), 4);
            if (!is_array($parts) || count($parts) < 4) {
                continue;
            }

            $pid = (int) $parts[0];
            $processes[$pid] = [
                'pid' => $pid,
                'ppid' => (int) $parts[1],
                'rss_bytes' => ((int) $parts[2]) * 1024,
                'cpu_seconds' => $this->parseCpuTime($parts[3]),
            ];
        }

        return $this->totalsForTree($processes);
    }

    /**
     * @return array{rss_bytes: int, cpu_seconds: float}
     */
    private function sampleWindows(): array
    {
        $command = 'powershell -NoProfile -ExecutionPolicy Bypass -Command "Get-CimInstance Win32_Process | Select-Object ProcessId,ParentProcessId,WorkingSetSize,KernelModeTime,UserModeTime | ConvertTo-Json -Compress"';
        $output = @shell_exec($command);
        if (!is_string($output) || trim($output) === '') {
            return ['rss_bytes' => 0, 'cpu_seconds' => 0.0];
        }

        $rows = json_decode($output, true);
        if (!is_array($rows)) {
            return ['rss_bytes' => 0, 'cpu_seconds' => 0.0];
        }
        if (isset($rows['ProcessId'])) {
            $rows = [$rows];
        }

        $processes = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['ProcessId'])) {
                continue;
            }

            $pid = (int) $row['ProcessId'];
            $kernel = (float) ($row['KernelModeTime'] ?? 0);
            $user = (float) ($row['UserModeTime'] ?? 0);
            $processes[$pid] = [
                'pid' => $pid,
                'ppid' => (int) ($row['ParentProcessId'] ?? 0),
                'rss_bytes' => (int) ($row['WorkingSetSize'] ?? 0),
                'cpu_seconds' => ($kernel + $user) / 10000000,
            ];
        }

        return $this->totalsForTree($processes);
    }

    /**
     * @param array<int, array{pid: int, ppid: int, rss_bytes: int, cpu_seconds: float}> $processes
     * @return array{rss_bytes: int, cpu_seconds: float}
     */
    private function totalsForTree(array $processes): array
    {
        if (!isset($processes[$this->rootPid])) {
            return ['rss_bytes' => 0, 'cpu_seconds' => 0.0];
        }

        $children = [];
        foreach ($processes as $process) {
            $children[$process['ppid']][] = $process['pid'];
        }

        $rss = 0;
        $cpu = 0.0;
        $queue = [$this->rootPid];
        $visited = [];

        while ($queue !== []) {
            $pid = array_shift($queue);
            if (isset($visited[$pid], $processes[$pid])) {
                continue;
            }

            $visited[$pid] = true;
            $rss += $processes[$pid]['rss_bytes'];
            $cpu += $processes[$pid]['cpu_seconds'];

            foreach ($children[$pid] ?? [] as $childPid) {
                $queue[] = $childPid;
            }
        }

        return ['rss_bytes' => $rss, 'cpu_seconds' => $cpu];
    }

    private function parseCpuTime(string $time): float
    {
        $days = 0;
        if (str_contains($time, '-')) {
            [$dayPart, $time] = explode('-', $time, 2);
            $days = (int) $dayPart;
        }

        $parts = array_map('floatval', explode(':', $time));
        if (count($parts) === 3) {
            [$hours, $minutes, $seconds] = $parts;
        } elseif (count($parts) === 2) {
            $hours = 0.0;
            [$minutes, $seconds] = $parts;
        } else {
            return 0.0;
        }

        return ($days * 86400) + ($hours * 3600) + ($minutes * 60) + $seconds;
    }

    private static function linuxClockTicks(): int
    {
        if (self::$linuxClockTicks === null) {
            self::$linuxClockTicks = max(1, (int) trim((string) @shell_exec('getconf CLK_TCK')));
        }

        return self::$linuxClockTicks;
    }

    private static function linuxPageSize(): int
    {
        if (self::$linuxPageSize === null) {
            self::$linuxPageSize = max(1, (int) trim((string) @shell_exec('getconf PAGESIZE')));
        }

        return self::$linuxPageSize;
    }
}

