<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture\Adapters;

use RuntimeException;
use ScreenshotBenchmarks\Capture\CaptureAdapter;
use ScreenshotBenchmarks\Capture\CaptureOptions;
use ScreenshotBenchmarks\Capture\CaptureResult;
use ScreenshotBenchmarks\Support\Filesystem;
use ScreenshotBenchmarks\Support\Sanitize;
use Throwable;

final class ScreenshotScoutAdapter implements CaptureAdapter
{
    private const API_URL = 'https://api.screenshotscout.com/v1/capture';

    public function name(): string
    {
        return 'screenshot_scout';
    }

    public function capture(CaptureOptions $options): CaptureResult
    {
        try {
            Filesystem::ensureDir(dirname($options->outputPath));
            $accessKey = getenv('SCREENSHOT_SCOUT_ACCESS_KEY');
            if (!is_string($accessKey) || $accessKey === '') {
                throw new RuntimeException('SCREENSHOT_SCOUT_ACCESS_KEY is not set.');
            }

            $params = [
                'access_key' => $accessKey,
                'url' => $options->url,
            ];

            if ($options->isFullPage()) {
                $params['full_page'] = 'true';
            }
            if ($options->isSelector()) {
                $params['selector'] = $options->selector;
            }
            if ($options->reliabilityCategory !== null && $options->settleSeconds > 0) {
                $params['delay'] = (string) $options->settleSeconds;
            }
            if ($options->reliabilityCategory === 'ads') {
                $params['block_ads'] = 'true';
            } elseif ($options->reliabilityCategory === 'cookie_banners') {
                $params['block_cookie_banners'] = 'true';
            }

            $url = self::API_URL . '?' . http_build_query($params);
            $body = $this->get($url, $options->timeoutSeconds);
            file_put_contents($options->outputPath, $body);

            return CaptureResult::success($this->name(), $options);
        } catch (Throwable $throwable) {
            return CaptureResult::failure($this->name(), $options, $throwable);
        }
    }

    private function get(string $url, int $timeoutSeconds): string
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Could not initialize cURL.');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_USERAGENT => 'php-screenshot-benchmarks',
        ]);

        $body = curl_exec($handle);
        $error = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        if (!is_string($body)) {
            throw new RuntimeException('Screenshot Scout request failed: ' . $error);
        }
        if ($status >= 400) {
            throw new RuntimeException('Screenshot Scout returned HTTP ' . $status . ' for ' . Sanitize::text($url));
        }

        return $body;
    }
}

