import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const browser = await chromium.launch({ headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] });

try {
  for (const [path, locale, viewport] of [
    ['/product/rosa-foundation-stevens-scissors-regular/', 'en', { width: 1440, height: 900 }],
    ['/ar/product/rosa-foundation-stevens-scissors-regular/', 'ar', { width: 390, height: 844 }],
  ]) {
    const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);

    assert.equal(await page.locator('.rosa-product-detail__summary').count(), 1, `${locale} Product Detail must retain the top summary experience`);
    assert.equal(await page.locator('.rosa-product-detail__gallery').count(), 1, `${locale} Product Detail must retain the product gallery`);
    assert.equal(await page.locator('.rosa-product-detail__tabs, [data-preview-product-details], [data-preview-product-configurations], [data-preview-product-support], [data-preview-product-related]').count(), 0, `${locale} Product Detail must remove redundant lower sections and tabs`);
    assert.equal(await page.locator('.rosa-product-detail__quote-form [data-rosa-quote-configuration]').count(), 1, `${locale} Product Detail must retain the exact configuration selector`);
    assert.equal(await page.locator('.rosa-product-detail__quote-form [data-rosa-add-to-quote]').count(), 1, `${locale} Product Detail must retain Add to Quote`);
    assert.equal(await page.locator('.rosa-product-detail__quote-form [data-rosa-quote-quantity]').count(), 1, `${locale} Product Detail must retain quantity selection`);
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    assert.ok(overflow <= 1, `${locale} Product Detail must not overflow horizontally`);
    if (locale === 'ar') assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic Product Detail must remain RTL');
    await page.close();
  }

  process.stdout.write('PASS: Product Detail keeps one focused top experience and removes redundant generated sections in EN/AR\n');
} finally {
  await browser.close();
}
