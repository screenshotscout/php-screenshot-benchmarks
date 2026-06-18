<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture\Adapters;

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Page;
use RuntimeException;
use ScreenshotBenchmarks\Capture\CaptureAdapter;
use ScreenshotBenchmarks\Capture\CaptureOptions;
use ScreenshotBenchmarks\Capture\CaptureResult;
use ScreenshotBenchmarks\Capture\ChromiumArguments;
use ScreenshotBenchmarks\Support\BrowserPaths;
use ScreenshotBenchmarks\Support\Filesystem;
use Throwable;

final class ChromePhpAdapter implements CaptureAdapter
{
    public function name(): string
    {
        return 'chrome_php';
    }

    public function capture(CaptureOptions $options): CaptureResult
    {
        $browser = null;

        try {
            Filesystem::ensureDir(dirname($options->outputPath));
            $timeoutMs = $options->timeoutSeconds * 1000;
            $factory = new BrowserFactory(BrowserPaths::chrome());
            $browser = $factory->createBrowser([
                'headless' => true,
                'windowSize' => [$options->viewportWidth, $options->viewportHeight],
                'noSandbox' => true,
                'customFlags' => array_values(array_filter(
                    ChromiumArguments::commandLine($options->useUbol),
                    static fn(string $arg): bool => $arg !== '--no-sandbox'
                )),
                'sendSyncDefaultTimeout' => $options->timeoutSeconds * 1000,
                'startupTimeout' => $options->timeoutSeconds,
            ]);

            $page = $browser->createPage();
            $page->setViewport($options->viewportWidth, $options->viewportHeight)->await($timeoutMs);
            $page->navigate($options->url)->waitForNavigation(Page::LOAD, $timeoutMs);

            if ($options->settleSeconds > 0) {
                usleep($options->settleSeconds * 1000000);
            }

            if ($options->isFullPage()) {
                $page->screenshot([
                    'captureBeyondViewport' => true,
                    'clip' => $page->getFullPageClip($timeoutMs),
                ])->saveToFile($options->outputPath, $timeoutMs);
            } elseif ($options->isSelector()) {
                $clip = $this->selectorClip($page, $options->selector, $timeoutMs);
                $page->screenshot([
                    'captureBeyondViewport' => true,
                    'clip' => $clip,
                ])->saveToFile($options->outputPath, $timeoutMs);
            } else {
                $page->screenshot()->saveToFile($options->outputPath, $timeoutMs);
            }

            return CaptureResult::success($this->name(), $options);
        } catch (Throwable $throwable) {
            return CaptureResult::failure($this->name(), $options, $throwable);
        } finally {
            if ($browser !== null) {
                try {
                    $browser->close();
                } catch (Throwable) {
                    // Nothing useful to do during adapter cleanup.
                }
            }
        }
    }

    private function selectorClip(Page $page, string $selector, int $timeoutMs): Clip
    {
        $node = $page->dom()->querySelector($selector);
        if ($node === null) {
            throw new RuntimeException("Selector did not resolve to an element: {$selector}");
        }

        $clip = $node->getClip();
        if ($clip === null || $clip->getWidth() <= 0 || $clip->getHeight() <= 0) {
            throw new RuntimeException("Selector did not resolve to a visible element: {$selector}");
        }

        return new Clip(
            max(0, (float) $clip->getX()),
            max(0, (float) $clip->getY()),
            max(1, (float) $clip->getWidth()),
            max(1, (float) $clip->getHeight())
        );
    }
}
