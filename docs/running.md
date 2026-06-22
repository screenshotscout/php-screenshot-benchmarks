# Running The Project

Run all commands below from the `php-screenshot-benchmarks/` project root unless stated otherwise.

## Install

Use PHP 8.2 or newer, Composer, Node.js 22.12 or newer, and npm.

```bash
composer install
npm ci
npm run setup-browsers
```

`npm run setup-browsers` downloads the current stable Chrome for Testing and matching ChromeDriver into `.cache/browsers/`. The PHP adapters read `.cache/browsers/paths.json`.

Local Chromium tools use shared automation/stability flags to avoid first-run setup and suppress successful Chrome/ChromeDriver console noise. Failed captures still print error details.

## Screenshot Scout Credentials

Set an API key before running Screenshot Scout examples or benchmarks:

On Windows PowerShell:

```powershell
$env:SCREENSHOT_SCOUT_ACCESS_KEY = "your_access_key"
```

On macOS/Linux:

```bash
export SCREENSHOT_SCOUT_ACCESS_KEY=your_access_key
```

## Run Examples

```bash
php examples/browsershot/screenshot.php
php examples/php_webdriver/full_page_screenshot.php
php examples/chrome_php/element_screenshot.php
```

## Run All Benchmarks

```bash
php benchmark/run.php
```

Limit both benchmark types to one or more tools:

```bash
php benchmark/run.php --tool browsershot
```

Choose the performance screenshot kind:

```bash
php benchmark/run.php --performance-kind full_page
```

Limit reliability categories:

```bash
php benchmark/run.php --category ads --category cookie_banners
```

After reviewing the reliability screenshots, fill the `result` column in `reliability_raw.csv` with `pass`, `fail`, or `na`, then create the reliability summary:

```bash
php benchmark/reliability/summarize.php runs/<timestamp>/results/reliability_raw.csv
```

## Run With Docker

Build the benchmark image from the `php-screenshot-benchmarks/` project root:

```bash
docker build -t php-screenshot-benchmarks .
```

Start an interactive container with only the `runs/` folder mounted out to the host:

```bash
docker run --rm -it \
  --shm-size=2g \
  -e SCREENSHOT_SCOUT_ACCESS_KEY="$SCREENSHOT_SCOUT_ACCESS_KEY" \
  -v "$PWD/runs:/app/runs" \
  php-screenshot-benchmarks
```

Then run the benchmark manually inside the container:

```bash
php benchmark/run.php
```

The container does not set CPU or memory limits, so benchmark results depend on the host machine. The mounted `runs/` directory is the intended persistent output.

## Run Performance Benchmark Only

```bash
php benchmark/performance/run.php
```

By default, this benchmarks normal viewport screenshots. The runner also supports optional screenshot kinds:

```bash
php benchmark/performance/run.php --kind viewport
php benchmark/performance/run.php --kind full_page
php benchmark/performance/run.php --kind selector
```

Limit to one tool:

```bash
php benchmark/performance/run.php --tool chrome_php
```

## Run Reliability Benchmark Only

```bash
php benchmark/reliability/run.php
```

Limit to one category and tool:

```bash
php benchmark/reliability/run.php --category ads --tool browsershot
```

For the `bot_protection` category, `php_webdriver` uses `sapistudio/seleniumstealth` plus matching Selenium ChromeOptions. Browsershot and chrome-php/chrome use their default automation behavior.

Available categories:

- `ads`
- `cookie_banners`
- `full_page`
- `bot_protection`

Available tools:

- `browsershot`
- `php_webdriver`
- `chrome_php`
- `screenshot_scout`
