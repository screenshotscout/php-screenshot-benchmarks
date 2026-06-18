<?php

$accessKey = getenv('SCREENSHOT_SCOUT_ACCESS_KEY');
$url = 'https://screenshotscout.com/';

$image = file_get_contents('https://api.screenshotscout.com/v1/capture?' . http_build_query([
    'access_key' => $accessKey,
    'url' => $url,
    'full_page' => 'true',
]));

file_put_contents('full_page_screenshot.png', $image);
