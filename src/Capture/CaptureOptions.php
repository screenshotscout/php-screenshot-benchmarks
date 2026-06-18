<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture;

use ScreenshotBenchmarks\Config;

final readonly class CaptureOptions
{
    public function __construct(
        public string $url,
        public string $outputPath,
        public string $kind = 'viewport',
        public string $selector = Config::DEFAULT_SELECTOR,
        public int $viewportWidth = Config::DEFAULT_VIEWPORT_WIDTH,
        public int $viewportHeight = Config::DEFAULT_VIEWPORT_HEIGHT,
        public int $timeoutSeconds = Config::DEFAULT_TIMEOUT_SECONDS,
        public int $settleSeconds = 0,
        public ?string $reliabilityCategory = null,
        public bool $useUbol = false,
    ) {
    }

    public function isFullPage(): bool
    {
        return $this->kind === 'full_page' || $this->reliabilityCategory === 'full_page';
    }

    public function isSelector(): bool
    {
        return $this->kind === 'selector';
    }
}

