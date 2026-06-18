<?php

require __DIR__ . '/../../vendor/autoload.php';

use HeadlessChromium\BrowserFactory;

$paths = json_decode(file_get_contents('.cache/browsers/paths.json'), true);
$url = 'https://screenshotscout.com/';

$browserFactory = new BrowserFactory($paths['chrome']);
$browser = $browserFactory->createBrowser([
    'headless' => true,
    'windowSize' => [1920, 1080],
]);

try {
    $page = $browser->createPage();
    $page->navigate($url)->waitForNavigation();
    $page->screenshot([
        'captureBeyondViewport' => true,
        'clip' => $page->getFullPageClip(),
    ])->saveToFile('full_page_screenshot.png');
} finally {
    $browser->close();
}
