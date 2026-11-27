import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const browser = await chromium.launch({ headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] });

const products = [
  { slug: 'le-cron-700-101', name: 'Le Cron, 165 mm', code: '700/101', image: 'knives-le-cron-700-101' },
  { slug: 'le-cron-700-102', name: 'Le Cron, 160 mm', code: '700/102', image: 'knives-le-cron-700-102' },
  { slug: 'le-cron-700-103', name: 'Le Cron, 160 mm', code: '700/103', image: 'knives-le-cron-700-103' },
  { slug: 'msy-700-104', name: 'MSY, 145 mm', code: '700/104', image: 'knives-msy-700-104' },
  { slug: 'msy-700-105', name: 'MSY, 155 mm', code: '700/105', image: 'knives-msy-700-105' },
  { slug: 'le-cron-700-106', name: 'Le Cron, 160 mm', code: '700/106', image: 'knives-le-cron-700-106' },
  { slug: 'hylin-700-107', name: 'Hylin, 135 mm', code: '700/107', image: 'knives-hylin-700-107' },
  { slug: 'hylin-700-108', name: 'Hylin, 145 mm', code: '700/108', image: 'knives-hylin-700-108' },
  { slug: 'hylin-700-109', name: 'Hylin, 135 mm', code: '700/109', image: 'knives-hylin-700-109' },
  { slug: 'zahle-700-110', name: 'Zahle, 120 mm', code: '700/110', image: 'knives-zahle-700-110' },
  { slug: 'zahle-700-111', name: 'Zahle, 130 mm', code: '700/111', image: 'knives-zahle-700-111' },
  { slug: 'zahle-700-112', name: 'Zahle, 125 mm', code: '700/112', image: 'knives-zahle-700-112' },
  { slug: 'gritman-700-113', name: 'Gritman, 180 mm', code: '700/113', image: 'knives-gritman-700-113' },
];

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const product of products) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', product.code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${product.code} exact-reference search returned ${searchResponse.status()}`);
    const matches = (await searchResponse.json()).filter((result) => result.sku === product.code);
    assert.equal(matches.length, 1, `${product.code} must resolve to exactly one parent by its slash-format reference`);
    assert.equal(Number(matches[0].id) > 0, true, `${product.code} must return a valid public product identity`);

    const response = await page.goto(new URL(`/product/${product.slug}/`, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${product.name} detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    assert.equal(await page.locator('[data-rosa-quote-configuration]').count(), 0, `${product.code} is a single-code product without a selector`);
    await page.waitForFunction((assetId) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(assetId);
    }, product.image);
    const naturalDimensions = await page.locator('[data-preview-product-gallery] img').evaluate((image) => ({
      width: image.naturalWidth,
      height: image.naturalHeight,
    }));
    assert.equal(naturalDimensions.width, naturalDimensions.height, `${product.code} must use a gallery-proportioned source canvas so the detail image is not zoom-cropped`);
  }

  await page.goto(new URL('/product/msy-700-104/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await page.locator('[data-rosa-quote-quantity]').fill('2');
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '700/104'));
  const quoteLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '700/104'));
  assert.equal(quoteLine.displayTitle, 'MSY, 145 mm');
  assert.equal(quoteLine.quantity, 2);
  assert.ok(quoteLine.displayImage?.includes('knives-msy-700-104'));

  await page.goto(new URL('/product/gritman-700-113/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await page.screenshot({ path: '/tmp/rosa-knives-page12-gritman-detail.png', fullPage: true });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(new URL('/ar/product/gritman-700-113/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Gritman Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('knives-gritman-700-113');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Arabic Product Detail should not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-knives-page12-gritman-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 13 Knives printed-page-12 slash references resolve to the matching simple product, image, quote line, and Arabic mobile detail.\n');
} finally {
  await browser.close();
}
