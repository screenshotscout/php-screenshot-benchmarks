<?php

require __DIR__ . '/../../vendor/autoload.php';

use Facebook\WebDriver\Chrome\ChromeDriver;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\WebDriverDimension;

$paths = json_decode(file_get_contents('.cache/browsers/paths.json'), true);
$url = 'https://screenshotscout.com/';

putenv('WEBDRIVER_CHROME_DRIVER=' . $paths['chromedriver']);

$options = new ChromeOptions();
$options->setBinary($paths['chrome']);
$options->addArguments(['--headless=new', '--window-size=1920,1080']);

$driver = ChromeDriver::start($options->toCapabilities());
try {
    $driver->get($url);
    $metrics = $driver->getDevTools()->execute('Page.getLayoutMetrics');
    $contentSize = $metrics['contentSize'];
    $driver->manage()->window()->setSize(new WebDriverDimension(
        (int) ceil($contentSize['width']),
        (int) ceil($contentSize['height'])
    ));
    $driver->takeScreenshot('full_page_screenshot.png');
} finally {
    $driver->quit();
}
