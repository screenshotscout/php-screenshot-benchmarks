<?php

$accessKey = getenv('SCREENSHOT_SCOUT_ACCESS_KEY');
$url = 'https://screenshotscout.com/';
$selector = '#pricing';

$image = file_get_contents('https://api.screenshotscout.com/v1/capture?' . http_build_query([
    'access_key' => $accessKey,
    'url' => $url,
    'selector' => $selector,
]));

file_put_contents('element_screenshot.png', $image);
