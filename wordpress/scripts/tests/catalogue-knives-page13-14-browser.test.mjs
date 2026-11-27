import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const browser = await chromium.launch({ headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] });

const simpleProducts = [
  { code: '700/120', name: 'Weston', image: 'knives-weston-700-120' },
  { code: '700/121', name: 'Flexible', image: 'knives-flexible-700-121' },
  { code: '700/122', name: 'Thin', image: 'knives-thin-700-122' },
  { code: '700/131', name: 'Spatula 8x, 230 mm', image: 'knives-spatula-8x-700-131' },
];

const configuredProducts = [
  { code: '700/601', name: 'Fahnenstock', size: '125 mm', image: 'knives-fahnenstock-700-601', slug: 'fahnenstock', requiresMatchedSku: true },
  { code: '700/602', name: 'Fahnenstock', size: '175 mm', image: 'knives-fahnenstock-700-602', slug: 'fahnenstock', requiresMatchedSku: true },
  { code: '700/605', name: 'Lessmann', size: '125 mm', image: 'knives-lessmann-700-605', slug: 'lessmann', requiresMatchedSku: true },
  { code: '700/606', name: 'Lessmann', size: '175 mm', image: 'knives-lessmann-700-606', slug: 'lessmann', requiresMatchedSku: true },
  { code: '700/603', name: 'With bowl', size: '125 mm', image: 'knives-with-bowl-700-603', slug: 'with-bowl', requiresMatchedSku: true },
  { code: '700/604', name: 'With bowl', size: '170 mm', image: 'knives-with-bowl-700-604', slug: 'with-bowl', requiresMatchedSku: true },
];

async function exactReference(page, code, name) {
  const url = new URL('/wp-json/rosa/v1/search', baseUrl);
  url.searchParams.set('q', code);
  url.searchParams.set('lang', 'en');
  const response = await page.request.get(url.href);
  assert.ok(response.ok(), `${code} exact-reference search returned ${response.status()}`);
  const matches = (await response.json()).filter((result) => result.matchedSku === code || result.sku === code);
  assert.equal(matches.length, 1, `${code} must resolve to one source-backed product`);
  assert.equal(matches[0].name, name, `${code} must resolve to its printed canonical name`);
  return matches[0];
}

async function waitForImage(page, assetId) {
  await page.waitForFunction((id) => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(id);
  }, assetId);
}

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const product of simpleProducts) {
    const match = await exactReference(page, product.code, product.name);
    const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${product.code} detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    assert.equal(await page.locator('[data-rosa-quote-configuration]').count(), 0, `${product.code} is simple and has no configuration selector`);
    await waitForImage(page, product.image);
  }

  for (const product of configuredProducts) {
    const match = await exactReference(page, product.code, product.name);
    const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${product.code} detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    await waitForImage(page, product.image);
    if (product.requiresMatchedSku) {
      assert.equal(match.matchedSku, product.code, `${product.code} search must retain the exact matched size SKU`);
      assert.equal(new URL(match.url).searchParams.get('rosa_sku'), product.code, `${product.code} result must carry the selected SKU into Product Detail`);
      const selected = page.locator(`[data-rosa-quote-configuration] option[data-sku="${product.code}"]`);
      assert.equal(await selected.evaluate((option) => option.selected), true, `${product.code} should be preselected from the exact search result`);
    }
    const selector = page.locator('[data-rosa-quote-configuration]');
    const option = selector.locator(`option[data-sku="${product.code}"]`);
    assert.equal(await option.count(), 1, `${product.code} must remain a selectable WooCommerce variation`);
    assert.ok((await option.textContent())?.includes(product.size), `${product.code} must show its source size`);
    await selector.selectOption(await option.getAttribute('value'));
    await waitForImage(page, product.image);
  }

  await page.goto(new URL('/shop/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  const searchInput = page.locator('#rosa-live-shop-search');
  await searchInput.fill('700/602');
  const searchRow = page.locator('.rosa-search-autocomplete__item').filter({ hasText: '700/602' });
  await searchRow.waitFor({ state: 'visible', timeout: 10_000 });
  assert.match((await searchRow.textContent()) || '', /Fahnenstock/);
  await searchRow.click();
  await page.waitForURL((url) => url.searchParams.get('rosa_sku') === '700/602', { timeout: 10_000 });
  const selector = page.locator('[data-rosa-quote-configuration]');
  const longSize = selector.locator('option[data-sku="700/602"]');
  await selector.selectOption(await longSize.getAttribute('value'));
  await page.locator('[data-rosa-quote-quantity]').fill('3');
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '700/602'));
  const quoteLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '700/602'));
  assert.equal(quoteLine.displayTitle, 'Fahnenstock');
  assert.equal(quoteLine.quantity, 3);
  assert.ok(quoteLine.displayImage?.includes('knives-fahnenstock-700-602'));

  await page.goto(new URL('/product/with-bowl/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await page.screenshot({ path: '/tmp/rosa-knives-printed14-with-bowl-detail.png', fullPage: true });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(new URL('/ar/product/fahnenstock/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Fahnenstock Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicSize = mobile.locator('[data-rosa-quote-configuration] option[data-sku="700/602"]');
  await mobile.locator('[data-rosa-quote-configuration]').selectOption(await arabicSize.getAttribute('value'));
  await waitForImage(mobile, 'knives-fahnenstock-700-602');
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Arabic Product Detail should not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-knives-printed14-fahnenstock-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all eleven printed references resolve to source-matched products; selectable size images, quote identity/quantity, and Arabic mobile layout are correct.\n');
} finally {
  await browser.close();
}
