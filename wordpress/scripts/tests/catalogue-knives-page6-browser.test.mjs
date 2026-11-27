import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}

const products = [
  { code: '41-3000', name: 'Schuknecht Knife, 16 cm', simple: true, image: 'knives-schuknecht-knife-16cm' },
  { code: '41-3100', name: 'Wullstein Knife, 16 cm', simple: true, image: 'knives-wullstein-knife-16cm' },
  { code: '41-3200', name: 'Tabb Knife, 16 cm', simple: true, image: 'knives-tabb-knife-16cm' },
  { code: '41-3300', name: 'Plester Knife, 16 cm', simple: true, image: 'knives-plester-knife-16cm' },
  ...[
    ['41-3401', '1.0 mm'],
    ['41-3402', '1.4 mm'],
    ['41-3403', '1.6 mm'],
    ['41-3404', '2.0 mm'],
    ['41-3405', '2.6 mm'],
    ['41-3406', '2.8 mm'],
    ['41-3407', '3.0 mm'],
  ].map(([code, diameter]) => ({
    code,
    name: 'Rosen Knife, 16 cm',
    diameter,
    image: `knives-rosen-knife-16cm-${code}`,
  })),
];

const browser = await chromium.launch(launchOptions);
try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const product of products) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', product.code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${product.code} exact-reference search returned ${searchResponse.status()}`);
    const matches = (await searchResponse.json()).filter((result) => result.name === product.name);
    assert.equal(matches.length, 1, `${product.code} must resolve to its one canonical source group`);

    const response = await page.goto(matches[0].url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${product.code} Product Detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    await page.waitForFunction(() => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
    });

    const selector = page.locator('[data-rosa-quote-configuration]');
    if (product.simple) {
      assert.equal(await selector.count(), 0, `${product.name} should not show an unnecessary configuration selector`);
      const imageUrl = await page.locator('[data-preview-product-gallery] img').first().getAttribute('src');
      assert.ok(imageUrl?.includes(product.image), `${product.name} should use its reviewed catalogue image`);
      continue;
    }

    const option = selector.locator(`option[data-sku="${product.code}"]`);
    assert.equal(await option.count(), 1, `${product.code} must be a valid selectable WooCommerce variation`);
    assert.ok((await option.textContent())?.includes(product.diameter), `${product.code} should be labelled ${product.diameter}`);
    await selector.selectOption(await option.getAttribute('value'));
    await page.waitForFunction((assetId) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(assetId);
    }, product.image);
  }

  await page.goto(new URL('/product/rosen-knife-16cm/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  const rosenSelector = page.locator('[data-rosa-quote-configuration]');
  const selected = rosenSelector.locator('option[data-sku="41-3406"]');
  await rosenSelector.selectOption(await selected.getAttribute('value'));
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '41-3406'));
  const quoteLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '41-3406'));
  assert.equal(quoteLine.displayTitle, 'Rosen Knife, 16 cm');
  assert.ok(quoteLine.displayImage?.includes('knives-rosen-knife-16cm-41-3406'), 'The quote should retain the selected Rosen tip image');

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(new URL('/ar/product/rosen-knife-16cm/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicSelector = mobile.locator('[data-rosa-quote-configuration]');
  assert.equal(await arabicSelector.getAttribute('dir'), 'ltr', 'Catalogue codes and size values stay legible in Arabic RTL');
  const arabicOption = arabicSelector.locator('option[data-sku="41-3405"]');
  assert.ok((await arabicOption.textContent())?.includes('2.6 mm'));
  await arabicSelector.selectOption(await arabicOption.getAttribute('value'));
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('knives-rosen-knife-16cm-41-3405');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Arabic Product Detail should not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-knives-page6-rosen-detail-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 11 Knives printed-page-6 references resolve; Rosen tip-diameter choices and exact images, simple-product behavior, quote selection, and Arabic mobile layout are correct.\n');
} finally {
  await browser.close();
}
