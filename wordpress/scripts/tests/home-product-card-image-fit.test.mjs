import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { settlePageMedia } from '../client-preview-capture.mjs';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}
const browser = await chromium.launch(launchOptions);

try {
  for (const [path, direction] of [['/', 'ltr'], ['/ar/', 'rtl']]) {
    for (const viewport of [{ width: 1440, height: 900 }, { width: 390, height: 844 }]) {
      const page = await browser.newPage({ viewport, deviceScaleFactor: 1, reducedMotion: 'reduce' });
      const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
      assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
      assert.equal(await page.locator('html').getAttribute('dir'), direction, `${path} direction changed`);
      const grid = page.locator('.rosa-preview-products--featured');
      await grid.waitFor({ state: 'visible' });
      await settlePageMedia(page, { scrollDelayMs: 10 });
      const images = page.locator('.rosa-preview-products--featured .rosa-preview-product:not(.rosa-preview-product--family) .rosa-preview-product__media > img');
      const states = await images.evaluateAll((nodes) => nodes.map((image) => ({
        loaded: image.complete && image.naturalWidth > 0,
        objectFit: getComputedStyle(image).objectFit,
        transform: getComputedStyle(image).transform,
        frameBackground: getComputedStyle(image.parentElement).backgroundColor,
        imageWidth: image.getBoundingClientRect().width,
        imageHeight: image.getBoundingClientRect().height,
        imageRatio: image.getBoundingClientRect().width / image.getBoundingClientRect().height,
        // Responsive srcset density-corrects and rounds naturalWidth/Height.
        sourceRatio: Number(image.getAttribute('width')) / Number(image.getAttribute('height')),
        frameWidth: image.parentElement.getBoundingClientRect().width,
        frameHeight: image.parentElement.getBoundingClientRect().height,
      })));
      assert.ok(states.length > 0, `${path} ${viewport.width}px Home must have featured product images`);
      assert.ok(states.every((state) => state.loaded), `${path} ${viewport.width}px Home product images must load`);
      assert.ok(states.every((state) => state.objectFit === 'contain'), `${path} ${viewport.width}px Home product images must never crop`);
      assert.ok(states.every((state) => state.frameBackground === 'rgb(255, 255, 255)'), `${path} ${viewport.width}px image frames must blend into the photo-white background`);
      assert.ok(states.every((state) => state.transform === 'none'), `${path} ${viewport.width}px product images must not be zoomed by default`);
      assert.ok(states.every((state) => state.imageWidth <= state.frameWidth + 1 && state.imageHeight <= state.frameHeight + 1), `${path} ${viewport.width}px product images must fit both frame dimensions`);
      assert.ok(states.every((state) => Math.abs(state.imageRatio / state.sourceRatio - 1) < 0.02), `${path} ${viewport.width}px product images must retain their source aspect ratio`);
      await page.emulateMedia({ reducedMotion: 'no-preference' });
      await images.first().hover();
      await page.waitForFunction((image) => Math.abs(new DOMMatrixReadOnly(getComputedStyle(image).transform).a - 1.05) < 0.01, await images.first().elementHandle(), { timeout: 2_000 });
      const hoverScale = await images.first().evaluate((image) => new DOMMatrixReadOnly(getComputedStyle(image).transform).a);
      assert.ok(Math.abs(hoverScale - 1.05) < 0.01, `${path} ${viewport.width}px product images must retain the 1.05 hover zoom`);
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      assert.ok(overflow <= 1, `${path} ${viewport.width}px Home must not overflow horizontally`);
      await page.close();
    }
  }
  process.stdout.write('PASS: Home EN/AR product thumbnails are complete, uncropped, white-backed, and mobile-safe\n');
} finally {
  await browser.close();
}
