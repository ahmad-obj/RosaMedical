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

const productName = 'Ferris-Smith-Kerrison Punch';
const downImage = 'punches-ferris-smith-kerrison-downwards';
const configs = [];
for (const [direction, prefix] of [
  ['Downwards cutting 90°', '34'],
  ['Downwards cutting 40°', '35'],
]) {
  for (let width = 1; width <= 6; width += 1) {
    for (const [lengthIndex, shaftLength] of ['27.9 cm (11 in)', '30.5 cm (12 in)', '33.0 cm (13 in)'].entries()) {
      configs.push({ code: `38-${prefix}${lengthIndex}${width}`, direction, size: `${width} mm`, shaftLength });
    }
  }
}

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const config of configs) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', config.code);
    searchUrl.searchParams.set('lang', 'en');
    const response = await page.request.get(searchUrl.href);
    assert.ok(response.ok(), `${config.code} exact search returned ${response.status()}`);
    const results = await response.json();
    const matches = results.filter((item) => item.matchedSku === config.code);
    assert.equal(matches.length, 1, `${config.code} must resolve once to the canonical parent`);
    assert.equal(matches[0].name, productName);
    assert.ok(matches[0].url.includes(`rosa_sku=${config.code}`), `${config.code} route must preserve exact configuration identity`);
  }

  const representativeCode = '38-3526';
  const exactSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  exactSearch.searchParams.set('q', representativeCode);
  exactSearch.searchParams.set('lang', 'en');
  const match = (await (await page.request.get(exactSearch.href)).json()).find((item) => item.matchedSku === representativeCode);
  assert.ok(match, 'the 40°/6 mm/33 cm configuration must resolve by exact reference');
  const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(response?.ok(), `Product Detail returned ${response?.status() ?? 'no response'}`);
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), productName);
  const selector = page.locator('[data-rosa-quote-configuration]');
  const option = selector.locator(`option[data-sku="${representativeCode}"]`);
  assert.equal(await option.count(), 1);
  for (const value of ['Downwards cutting 40°', '6 mm', '33.0 cm (13 in)']) {
    assert.ok((await option.textContent())?.includes(value), `selected configuration must show ${value}`);
  }
  assert.equal(await option.evaluate((element) => element.selected), true);
  await page.waitForFunction((asset) => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
  }, downImage);
  await page.screenshot({ path: '/tmp/rosa-punches-ferris-smith-downward-detail.png', fullPage: true });

  const upwardOption = selector.locator('option[data-sku="38-3201"]');
  assert.equal(await upwardOption.count(), 1);
  await selector.selectOption(await upwardOption.getAttribute('value'));
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement
      && image.complete
      && image.naturalWidth > 0
      && image.src.includes('punches-ferris-smith-kerrison')
      && !image.src.includes('-downwards');
  });
  await selector.selectOption(await option.getAttribute('value'));
  await page.waitForFunction((asset) => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
  }, downImage);

  await page.locator('[data-rosa-quote-quantity]').fill('4');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const line = page.locator('[data-rosa-quote-drawer-item]').filter({ hasText: representativeCode });
  assert.equal(await line.count(), 1);
  assert.equal((await line.locator('[data-rosa-quote-item-title]').textContent())?.trim(), productName);
  assert.equal(await line.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '4');
  const configText = (await line.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  for (const value of ['Downwards cutting 40°', '6 mm', '33.0 cm (13 in)']) {
    assert.ok(configText.includes(value), `quote line must retain ${value}; got: ${configText}`);
  }

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-3526');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicMatch = (await (await mobile.request.get(arabicSearch.href)).json()).find((item) => item.matchedSku === '38-3526');
  assert.ok(arabicMatch, 'Arabic exact-reference search must resolve the new downward reference');
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  await mobile.waitForFunction((asset) => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
  }, downImage);
  const dimensions = await mobile.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(dimensions.scroll <= dimensions.client + 1, `Arabic 390px Product Detail must not overflow (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-ferris-smith-downward-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 36 printed page-8 references resolve to the one parent; selected down variants show the source-correct image, preserve exact configuration/quantity in the quote, and fit Arabic mobile RTL.\n');
} finally {
  await browser.close();
}
