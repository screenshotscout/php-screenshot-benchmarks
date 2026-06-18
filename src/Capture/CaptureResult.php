<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture;

use ScreenshotBenchmarks\Support\Sanitize;
use Throwable;

final readonly class CaptureResult
{
    public function __construct(
        public string $tool,
        public string $url,
        public string $outputPath,
        public bool $success,
        public string $error = '',
    ) {
    }

    public static function success(string $tool, CaptureOptions $options): self
    {
        return new self($tool, $options->url, $options->outputPath, true);
    }

    public static function failure(string $tool, CaptureOptions $options, Throwable $throwable): self
    {
        $error = Sanitize::text($throwable::class . ': ' . $throwable->getMessage());
        return new self($tool, $options->url, $options->outputPath, false, $error);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tool' => $this->tool,
            'url' => $this->url,
            'output_path' => $this->outputPath,
            'success' => $this->success,
            'error' => $this->error,
        ];
    }
}

