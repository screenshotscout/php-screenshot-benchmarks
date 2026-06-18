# Methodology

This companion project supports the Screenshot Scout article [How to Take Website Screenshots in PHP (Benchmarked)](https://screenshotscout.com/blog/php-screenshot) and separates article examples from benchmark code.

## Article Examples

The `examples/` scripts are intentionally standalone. They are the code readers can copy from the article.

The default URL is `https://screenshotscout.com/`. Element screenshot examples use `#pricing`.

Local Chromium-based tools use the Chrome for Testing binary installed by `npm run setup-browsers`. php-webdriver starts ChromeDriver directly for every capture so ChromeDriver and Chrome are part of the measured process tree.

Local Chromium-based tools also use the same small set of automation and stability flags, including `--no-sandbox`, `--disable-gpu`, `--disable-logging`, `--log-level=3`, `--disable-sync`, and `--no-first-run`. These flags reduce startup prompts, background service noise, and platform-specific console chatter. They are applied consistently across the local tools and are part of the benchmark setup.

## Performance

Performance benchmarks measure one screenshot at a time.

- Each trial is a cold start: launch, capture, close.
- The default run count is 20 measured runs plus 2 warm-ups.
- Warm-ups are written to `performance_raw.csv` but excluded from medians.
- Local browser tools are measured by sampling the worker process and child processes.
- Metrics are wall time, peak local RAM usage across the tool's process tree, CPU-seconds, average cores busy, and average CPU load percent.
- CPU and RAM metrics are local to the benchmark machine.
- uBlock Origin Lite is not enabled for normal performance runs.
- Local Chromium launch flags are part of the measured cold start. They keep the comparison focused on screenshot tooling rather than Chrome first-run setup or background service logging.

Screenshot Scout rendering is offloaded to Screenshot Scout infrastructure. Wall time measures how long the screenshot request takes from start to finish. Local CPU and RAM numbers represent only the local PHP client process and should be described that way.

Official article numbers should be run in the Docker/Linux environment on a named machine. Windows and macOS local runs are supported for development and exploratory comparison.

## Reliability

Reliability benchmarks capture screenshots only. They do not grade success or failure.

There are four separate page manifests:

- ads;
- cookie banners;
- full page;
- bot protection.

The runner captures each page once per tool. Reliability captures use each tool's practical readiness strategy rather than forcing a shared `networkidle` condition. All reliability captures then use a fixed 2-second settle delay before screenshot capture.

Ad-removal reliability uses full-page screenshots because ads often appear below the initial viewport. Full-page reliability does not enable cleanup features. Cookie banner and bot protection reliability use viewport screenshots.

The reliability runner writes `reliability_raw.csv` as a grading scaffold. It includes one row for every attempted category, URL, and tool combination, including failed captures. `result` and `notes` are left blank for manual review. Valid `result` values are `pass`, `fail`, `na`, or blank.

### Cleanup Blocking

Local browser libraries use uBlock Origin Lite for:

- ad removal;
- cookie banner removal.

uBOL is downloaded from the official `uBlockOrigin/uBOL-home` release ZIP on first use and cached under `.cache/`. It is not committed to the repository.

Screenshot Scout uses documented API options:

- `block_ads=true`;
- `block_cookie_banners=true`.

### Bot Protection

Bot protection reliability uses viewport screenshots and does not enable uBlock Origin Lite. Browsershot and chrome-php/chrome use their default PHP browser automation behavior.

php-webdriver uses `sapistudio/seleniumstealth` only for the `bot_protection` reliability category. The adapter applies the package before navigation and also uses the matching Selenium ChromeOptions for that same category: it excludes Chrome's `enable-automation` switch, disables the automation extension, and adds `--disable-blink-features=AutomationControlled`. Those stealth settings are not used for performance, examples, ads, cookie banners, or full-page reliability.

Screenshot Scout is tested with its default screenshot API behavior.

No custom site-specific bypass code, CAPTCHA solving, proxy rotation, or proxy setup is part of this benchmark.

## Known Limitations

- Reliability results are point-in-time snapshots because websites, browser versions, and filter lists change.
- Datacenter IPs may affect bot protection results.
- Very tall pages may hit browser-specific full-page screenshot limits.
- Cross-platform CPU/RAM sampling uses OS-specific process APIs, so official numbers should be produced in one canonical environment.
