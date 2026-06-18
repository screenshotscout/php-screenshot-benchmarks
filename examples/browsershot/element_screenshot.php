<?php

require __DIR__ . '/../../vendor/autoload.php';

use Spatie\Browsershot\Browsershot;

$paths = json_decode(file_get_contents('.cache/browsers/paths.json'), true);
$url = 'https://screenshotscout.com/';
$selector = '#pricing';

Browsershot::url($url)
    ->setChromePath($paths['chrome'])
    ->setNodeModulePath('node_modules')
    ->windowSize(1920, 1080)
    ->select($selector)
    ->save('element_screenshot.png');
