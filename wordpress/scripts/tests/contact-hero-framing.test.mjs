import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
const browser = await chromium.launch(launchOptions);

try {
  for (const viewport of [{ width: 1440, height: 900 }, { width: 390, height: 844 }]) {
    for (const path of ['/contact/', '/ar/contact/']) {
      const page = await browser.newPage({ viewport });
      const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
      assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
      const framing = await page.locator('[data-preview-page-hero] .rosa-preview-page-hero__media img').evaluate((image) => {
        const style = getComputedStyle(image);
        return {
          src: image.currentSrc || image.src,
          objectFit: style.objectFit,
          objectPosition: style.objectPosition,
          width: image.getBoundingClientRect().width,
          height: image.getBoundingClientRect().height,
        };
      });
      assert.match(framing.src, /about-catalogue-reference-generated\.webp$/i, `${path} should use the wider contact still-life asset`);
      assert.equal(framing.objectFit, 'cover', `${path} contact image should fill the hero without distortion`);
      assert.match(framing.objectPosition, /^50% 5[0-9]%$/, `${path} contact image should use a balanced focal point, got ${framing.objectPosition}`);
      assert.ok(framing.width >= viewport.width - 1 && framing.height >= 180, `${path} contact image should cover the hero bounds at ${viewport.width}px`);
      await page.close();
    }
  }
  process.stdout.write('PASS: Contact hero uses a wide, balanced image framing in EN and AR\n');
} finally {
  await browser.close();
}
