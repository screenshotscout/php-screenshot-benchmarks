<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks;

final class Config
{
    public const DEFAULT_URL = 'https://screenshotscout.com/';
    public const DEFAULT_SELECTOR = '#pricing';
    public const DEFAULT_VIEWPORT_WIDTH = 1920;
    public const DEFAULT_VIEWPORT_HEIGHT = 1080;
    public const DEFAULT_TIMEOUT_SECONDS = 120;

    public const TOOLS = [
        'browsershot',
        'php_webdriver',
        'chrome_php',
        'screenshot_scout',
    ];

    public const LOCAL_BROWSER_TOOLS = [
        'browsershot',
        'php_webdriver',
        'chrome_php',
    ];

    public const TOOL_LABELS = [
        'browsershot' => 'Spatie Browsershot',
        'php_webdriver' => 'php-webdriver with Selenium / ChromeDriver',
        'chrome_php' => 'chrome-php/chrome',
        'screenshot_scout' => 'Screenshot Scout',
    ];

    public const RELIABILITY_CATEGORIES = [
        'ads',
        'cookie_banners',
        'full_page',
        'bot_protection',
    ];

    public static function root(): string
    {
        return dirname(__DIR__);
    }

    public static function manifestsDir(): string
    {
        return self::root() . DIRECTORY_SEPARATOR . 'manifests';
    }

    public static function runsDir(): string
    {
        return self::root() . DIRECTORY_SEPARATOR . 'runs';
    }

    public static function cacheDir(): string
    {
        return self::root() . DIRECTORY_SEPARATOR . '.cache';
    }

    /**
     * @return array<string, string>
     */
    public static function reliabilityManifests(): array
    {
        $dir = self::manifestsDir();

        return [
            'ads' => $dir . DIRECTORY_SEPARATOR . 'reliability_ads.csv',
            'cookie_banners' => $dir . DIRECTORY_SEPARATOR . 'reliability_cookie_banners.csv',
            'full_page' => $dir . DIRECTORY_SEPARATOR . 'reliability_full_page.csv',
            'bot_protection' => $dir . DIRECTORY_SEPARATOR . 'reliability_bot_protection.csv',
        ];
    }
}

