<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture\Adapters;

use Facebook\WebDriver\Chrome\ChromeDriver;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverDimension;
use ScreenshotBenchmarks\Capture\CaptureAdapter;
use ScreenshotBenchmarks\Capture\CaptureOptions;
use ScreenshotBenchmarks\Capture\CaptureResult;
use ScreenshotBenchmarks\Capture\ChromiumArguments;
use ScreenshotBenchmarks\Support\BrowserPaths;
use ScreenshotBenchmarks\Support\Filesystem;
use SapiStudio\SeleniumStealth\SeleniumStealth;
use Throwable;

final class PhpWebDriverAdapter implements CaptureAdapter
{
    public function name(): string
    {
        return 'php_webdriver';
    }

    public function capture(CaptureOptions $options): CaptureResult
    {
        $driver = null;

        try {
            Filesystem::ensureDir(dirname($options->outputPath));
            $driver = $this->buildDriver($options);
            $this->applySeleniumStealthForBotProtection($driver, $options);
            $driver->manage()->timeouts()->pageLoadTimeout($options->timeoutSeconds);
            $driver->get($options->url);

            if ($options->settleSeconds > 0) {
                usleep($options->settleSeconds * 1000000);
            }

            if ($options->isFullPage()) {
                $this->saveFullPage($driver, $options);
            } elseif ($options->isSelector()) {
                $driver
                    ->findElement(WebDriverBy::cssSelector($options->selector))
                    ->takeElementScreenshot($options->outputPath);
            } else {
                $driver->takeScreenshot($options->outputPath);
            }

            return CaptureResult::success($this->name(), $options);
        } catch (Throwable $throwable) {
            return CaptureResult::failure($this->name(), $options, $throwable);
        } finally {
            if ($driver !== null) {
                try {
                    $driver->quit();
                } catch (Throwable) {
                    // Nothing useful to do during adapter cleanup.
                }
            }
        }
    }

    private function buildDriver(CaptureOptions $options): ChromeDriver
    {
        putenv('WEBDRIVER_CHROME_DRIVER=' . BrowserPaths::chromedriver());

        $chromeOptions = new ChromeOptions();
        $chromeOptions->setBinary(BrowserPaths::chrome());
        $chromeOptions->setExperimentalOption('excludeSwitches', $this->chromeExcludeSwitches($options));

        if ($this->usesSeleniumStealth($options)) {
            $chromeOptions->setExperimentalOption('useAutomationExtension', false);
        }

        $chromeOptions->addArguments([
            '--headless=new',
            '--remote-debugging-pipe',
            "--window-size={$options->viewportWidth},{$options->viewportHeight}",
            ...$this->seleniumStealthArguments($options),
            ...ChromiumArguments::commandLine($options->useUbol),
        ]);

        $capabilities = DesiredCapabilities::chrome();
        $capabilities->setCapability(ChromeOptions::CAPABILITY_W3C, $chromeOptions);

        return ChromeDriver::start($capabilities);
    }

    private function applySeleniumStealthForBotProtection(ChromeDriver $driver, CaptureOptions $options): void
    {
        if (!$this->usesSeleniumStealth($options)) {
            return;
        }

        (new SeleniumStealth($driver))
            ->usePhpWebriverClient()
            ->makeStealth();
    }

    /**
     * @return list<string>
     */
    private function chromeExcludeSwitches(CaptureOptions $options): array
    {
        $switches = ['enable-logging'];

        if ($this->usesSeleniumStealth($options)) {
            $switches[] = 'enable-automation';
        }

        return $switches;
    }

    /**
     * @return list<string>
     */
    private function seleniumStealthArguments(CaptureOptions $options): array
    {
        if (!$this->usesSeleniumStealth($options)) {
            return [];
        }

        return ['--disable-blink-features=AutomationControlled'];
    }

    private function usesSeleniumStealth(CaptureOptions $options): bool
    {
        return $options->reliabilityCategory === 'bot_protection';
    }

    private function saveFullPage(ChromeDriver $driver, CaptureOptions $options): void
    {
        $metrics = $driver->getDevTools()->execute('Page.getLayoutMetrics');
        $contentSize = $metrics['contentSize'] ?? [];
        $width = max((int) ceil((float) ($contentSize['width'] ?? $options->viewportWidth)), $options->viewportWidth);
        $height = max((int) ceil((float) ($contentSize['height'] ?? $options->viewportHeight)), $options->viewportHeight);

        $driver->manage()->window()->setSize(new WebDriverDimension($width, $height));
        $driver->takeScreenshot($options->outputPath);
    }
}
