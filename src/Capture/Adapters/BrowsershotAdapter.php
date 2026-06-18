<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture\Adapters;

use ScreenshotBenchmarks\Capture\CaptureAdapter;
use ScreenshotBenchmarks\Capture\CaptureOptions;
use ScreenshotBenchmarks\Capture\CaptureResult;
use ScreenshotBenchmarks\Capture\ChromiumArguments;
use ScreenshotBenchmarks\Support\BrowserPaths;
use ScreenshotBenchmarks\Support\Filesystem;
use Spatie\Browsershot\Browsershot;
use Throwable;

final class BrowsershotAdapter implements CaptureAdapter
{
    public function name(): string
    {
        return 'browsershot';
    }

    public function capture(CaptureOptions $options): CaptureResult
    {
        try {
            Filesystem::ensureDir(dirname($options->outputPath));

            $shot = Browsershot::url($options->url)
                ->setChromePath(BrowserPaths::chrome())
                ->setNodeModulePath(BrowserPaths::nodeModules())
                ->windowSize($options->viewportWidth, $options->viewportHeight)
                ->timeout($options->timeoutSeconds)
                ->addChromiumArguments(ChromiumArguments::browsershot($options->useUbol));

            if ($options->settleSeconds > 0) {
                $shot->setDelay($options->settleSeconds * 1000);
            }

            if ($options->isFullPage()) {
                $shot->fullPage();
            } elseif ($options->isSelector()) {
                $shot->select($options->selector);
            }

            $shot->save($options->outputPath);
            return CaptureResult::success($this->name(), $options);
        } catch (Throwable $throwable) {
            return CaptureResult::failure($this->name(), $options, $throwable);
        }
    }
}

