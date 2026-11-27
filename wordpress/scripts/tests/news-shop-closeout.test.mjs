import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');

const browser = await chromium.launch({ headless: true });
try {
  for (const [path, expectedNews, expectedDirection] of [
    ['/news/', 'News', 'ltr'],
    ['/ar/news/', 'الأخبار', 'rtl'],
  ]) {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
    assert.equal(await page.locator('html').getAttribute('dir'), expectedDirection, `${path} direction changed`);
    assert.equal(await page.locator('.rosa-preview-nav a[aria-current="page"]').textContent(), expectedNews, `${path} must mark News current`);
    assert.equal(await page.locator('[data-rosa-news-page]').count(), 1, `${path} must render the News shell`);
    assert.equal(await page.locator('[data-rosa-cta-banner], [data-preview-contact-cta], .rosa-preview-prefooter').count(), 0, `${path} must not render the retired footer CTA`);
    await page.close();
  }

  for (const path of ['/shop/', '/ar/shop/']) {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
    await page.waitForTimeout(500);
    assert.equal(await page.locator('[data-preview-shop-hero] .rosa-live-shop-hero__media img').count(), 1, `${path} must render the Shop hero image`);
    assert.ok(await page.locator('[data-product-card-wrap]:not(.is-hidden)').count() <= 16, `${path} must paginate at 16 cards`);
    assert.ok(await page.locator('[data-rosa-page-pages] [aria-current="page"]').count() === 1, `${path} must expose the current page`);
    const titleOverflow = await page.locator('[data-product-card-wrap]:not(.is-hidden) .rosa-preview-product__title').evaluateAll((titles) => titles.filter((title) => title.scrollWidth > title.clientWidth + 1).length);
    assert.equal(titleOverflow, 0, `${path} has a product title that wraps or overflows`);
    await page.locator('[data-rosa-page-next]').click();
    assert.equal(await page.locator('[data-rosa-page-pages] [aria-current="page"]').textContent(), '2', `${path} next page must update without a reload`);
    const dimensions = await page.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
    assert.ok(dimensions.scroll <= dimensions.client + 1, `${path} overflows horizontally`);
    await page.close();
  }
  process.stdout.write('PASS: bilingual News replacement, retired footer CTA removal, responsive Shop imagery, compact cards and seamless pagination are verified\n');
} finally {
  await browser.close();
}
