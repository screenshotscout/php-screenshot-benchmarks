<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture;

use ScreenshotBenchmarks\Ubol\UbolInstaller;

final class ChromiumArguments
{
    /**
     * @return list<string>
     */
    public static function commandLine(bool $useUbol = false): array
    {
        $args = [
            '--no-sandbox',
            '--disable-gpu',
            '--disable-component-update',
            '--disable-logging',
            '--disable-sync',
            '--log-level=3',
            '--no-default-browser-check',
            '--no-first-run',
            '--v=0',
        ];

        if ($useUbol) {
            array_push($args, ...UbolInstaller::extensionArgs());
        }

        return $args;
    }

    /**
     * @return array<int|string, string>
     */
    public static function browsershot(bool $useUbol = false): array
    {
        $args = [
            'no-sandbox',
            'disable-gpu',
            'disable-component-update',
            'disable-logging',
            'disable-sync',
            'log-level' => '3',
            'no-default-browser-check',
            'no-first-run',
            'v' => '0',
        ];

        if ($useUbol) {
            foreach (UbolInstaller::browsershotArguments() as $key => $value) {
                $args[$key] = $value;
            }
        }

        return $args;
    }
}
