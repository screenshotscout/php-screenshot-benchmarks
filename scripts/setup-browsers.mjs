import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import {
  Browser,
  computeExecutablePath,
  detectBrowserPlatform,
  install,
  resolveBuildId,
} from '@puppeteer/browsers';

const projectRoot = path.resolve(import.meta.dirname, '..');
const cacheDir = path.join(projectRoot, '.cache', 'browsers');
const outputPath = path.join(cacheDir, 'paths.json');
const platform = detectBrowserPlatform();

if (!platform) {
  throw new Error('Could not detect the current browser platform.');
}

await mkdir(cacheDir, { recursive: true });

const buildId = await resolveBuildId(Browser.CHROME, platform, 'stable');

await install({
  browser: Browser.CHROME,
  buildId,
  cacheDir,
  platform,
});

await install({
  browser: Browser.CHROMEDRIVER,
  buildId,
  cacheDir,
  platform,
});

const paths = {
  chrome: computeExecutablePath({
    browser: Browser.CHROME,
    buildId,
    cacheDir,
    platform,
  }),
  chromedriver: computeExecutablePath({
    browser: Browser.CHROMEDRIVER,
    buildId,
    cacheDir,
    platform,
  }),
  buildId,
  platform,
};

await writeFile(outputPath, `${JSON.stringify(paths, null, 2)}\n`, 'utf8');
console.log(`Chrome for Testing ${buildId}: ${paths.chrome}`);
console.log(`ChromeDriver ${buildId}: ${paths.chromedriver}`);
console.log(`Wrote ${outputPath}`);

