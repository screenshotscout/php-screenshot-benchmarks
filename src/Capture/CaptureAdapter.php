<?php

declare(strict_types=1);

namespace ScreenshotBenchmarks\Capture;

interface CaptureAdapter
{
    public function name(): string;

    public function capture(CaptureOptions $options): CaptureResult;
}

