import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] };

const products = [
  { slug: 'satterlee', name: 'Satterlee, 29 cm', code: '45-6007', image: 'knives-satterlee' },
  { slug: 'langebeck', name: 'Langebeck, 23.5 cm', code: '45-6008', image: 'knives-langebeck' },
  { slug: 'bier', name: 'Bier, 42 cm', code: '45-6009', image: 'knives-bier' },
  { slug: 'charriere', name: 'Charriere, 27 cm', code: '45-6010', image: 'knives-charriere' },
  { slug: 'goulian', name: 'Goulian, 18 cm', code: '45-6011', image: 'knives-goulian' },
  { slug: 'silver', name: 'Silver, 19 cm', code: '45-6012', image: 'knives-silver' },
  { slug: 'braithwaite', name: 'Braithwaite, 31.5 cm', code: '45-6013', image: 'knives-braithwaite' },
  { slug: 'humby', name: 'Humby, 36.5 cm', code: '45-6014', image: 'knives-humby' },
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
    assert.equal(matches.length, 1, `${product.code} must resolve to exactly one canonical parent`);

    const response = await page.goto(new URL(`/product/${product.slug}/`, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${product.name} detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    assert.equal(await page.locator('[data-rosa-quote-configuration]').count(), 0, `${product.name} is a single-reference product`);
    await page.waitForFunction((assetId) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(assetId);
    }, product.image);
  }

  await page.goto(new URL('/product/goulian/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await page.locator('[data-rosa-quote-quantity]').fill('2');
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '45-6011'));
  const quoteLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '45-6011'));
  assert.equal(quoteLine.displayTitle, 'Goulian, 18 cm');
  assert.equal(quoteLine.quantity, 2);
  assert.ok(quoteLine.displayImage?.includes('knives-goulian'));

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(new URL('/ar/product/bier/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Bier Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('knives-bier');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Arabic Product Detail should not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-knives-page11-bier-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all eight Knives printed-page-11 references resolve to source-matched simple products; quote identity and Arabic mobile layout are correct.\n');
} finally {
  await browser.close();
}
