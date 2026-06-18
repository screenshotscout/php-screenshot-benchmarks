<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Support;

final class Sanitize
{
    private const SCREENSHOT_SCOUT_API_HOST = 'api.screenshotscout.com';
    private const SENSITIVE_QUERY_KEYS = [
        'access_key' => true,
        'signature' => true,
        'cookies' => true,
        'proxy' => true,
        'headers' => true,
    ];

    public static function text(string $text): string
    {
        return (string) preg_replace_callback(
            '/https?:\/\/[^\s"\'<>]+/',
            static fn(array $matches): string => self::requestUrl($matches[0]),
            $text
        );
    }

    private static function requestUrl(string $url): string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['host'] ?? '') !== self::SCREENSHOT_SCOUT_API_HOST) {
            return $url;
        }

        $query = [];
        parse_str($parts['query'] ?? '', $query);
        foreach ($query as $key => $value) {
            if (isset(self::SENSITIVE_QUERY_KEYS[strtolower((string) $key)])) {
                $query[$key] = '<redacted>';
            }
        }

        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'];
        $path = $parts['path'] ?? '';
        $rebuilt = "{$scheme}://{$host}{$path}";
        if ($query !== []) {
            $rebuilt .= '?' . http_build_query($query);
        }
        if (isset($parts['fragment'])) {
            $rebuilt .= '#' . $parts['fragment'];
        }

        return $rebuilt;
    }
}

