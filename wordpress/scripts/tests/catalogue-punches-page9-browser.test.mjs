import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}
const browser = await chromium.launch(launchOptions);

const productName = 'Love-Kerrison Punch';
const imageAsset = 'punches-love-kerrison';
const configurations = [];
for (const [direction, prefix] of [
  ['Upwards cutting 90°', '36'],
  ['Downwards cutting 90°', '37'],
  ['Upwards cutting 40°', '38'],
]) {
  for (let width = 2; width <= 6; width += 1) {
    for (const [lengthIndex, shaftLength] of ['15.0 cm (6 in)', '18.0 cm (7 in)', '20.0 cm (8 in)'].entries()) {
      configurations.push({ code: `38-${prefix}${lengthIndex}${width}`, direction, size: `${width} mm`, shaftLength });
    }
  }
}

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const config of configurations) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', config.code);
    searchUrl.searchParams.set('lang', 'en');
    const response = await page.request.get(searchUrl.href);
    assert.ok(response.ok(), `${config.code} exact search returned ${response.status()}`);
    const results = await response.json();
    const matches = results.filter((item) => item.matchedSku === config.code);
    assert.equal(matches.length, 1, `${config.code} must resolve once to the canonical Love-Kerrison parent`);
    assert.equal(matches[0].name, productName);
    assert.ok(matches[0].url.includes(`rosa_sku=${config.code}`));
  }

  const representativeCode = '38-3826';
  const search = new URL('/wp-json/rosa/v1/search', baseUrl);
  search.searchParams.set('q', representativeCode);
  search.searchParams.set('lang', 'en');
  const match = (await (await page.request.get(search.href)).json()).find((item) => item.matchedSku === representativeCode);
  assert.ok(match, 'the 40°/6 mm/20 cm reference must resolve exactly');
  const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(response?.ok(), `Product Detail returned ${response?.status() ?? 'no response'}`);
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), productName);
  const option = page.locator(`[data-rosa-quote-configuration] option[data-sku="${representativeCode}"]`);
  assert.equal(await option.count(), 1);
  for (const value of ['Upwards cutting 40°', '6 mm', '20.0 cm (8 in)']) {
    assert.ok((await option.textContent())?.includes(value), `configuration must show ${value}`);
  }
  assert.equal(await option.evaluate((element) => element.selected), true);
  await page.waitForFunction((asset) => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
  }, imageAsset);
  await page.screenshot({ path: '/tmp/rosa-punches-love-kerrison-detail.png', fullPage: true });

  await page.locator('[data-rosa-quote-quantity]').fill('2');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const line = page.locator('[data-rosa-quote-drawer-item]').filter({ hasText: representativeCode });
  assert.equal(await line.count(), 1);
  assert.equal((await line.locator('[data-rosa-quote-item-title]').textContent())?.trim(), productName);
  assert.equal(await line.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '2');
  const quoteConfiguration = (await line.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  for (const value of ['Upwards cutting 40°', '6 mm', '20.0 cm (8 in)']) {
    assert.ok(quoteConfiguration.includes(value), `quote configuration must retain ${value}`);
  }

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-3726');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicMatch = (await (await mobile.request.get(arabicSearch.href)).json()).find((item) => item.matchedSku === '38-3726');
  assert.ok(arabicMatch, 'Arabic search must resolve a source-listed downward option');
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  await mobile.waitForFunction((asset) => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
  }, imageAsset);
  const dimensions = await mobile.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(dimensions.scroll <= dimensions.client + 1, `Arabic 390px Product Detail must not overflow (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-love-kerrison-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 45 Love-Kerrison references resolve to one parent; product image, selected axes, quote name/quantity, and Arabic RTL are verified.\n');
} finally {
  await browser.close();
}
