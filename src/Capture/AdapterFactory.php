<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture;

use InvalidArgumentException;
use ScreenshotBenchmarks\Capture\Adapters\BrowsershotAdapter;
use ScreenshotBenchmarks\Capture\Adapters\ChromePhpAdapter;
use ScreenshotBenchmarks\Capture\Adapters\PhpWebDriverAdapter;
use ScreenshotBenchmarks\Capture\Adapters\ScreenshotScoutAdapter;

final class AdapterFactory
{
    public static function get(string $tool): CaptureAdapter
    {
        return match ($tool) {
            'browsershot' => new BrowsershotAdapter(),
            'php_webdriver' => new PhpWebDriverAdapter(),
            'chrome_php' => new ChromePhpAdapter(),
            'screenshot_scout' => new ScreenshotScoutAdapter(),
            default => throw new InvalidArgumentException("Unknown screenshot tool: {$tool}"),
        };
    }
}

