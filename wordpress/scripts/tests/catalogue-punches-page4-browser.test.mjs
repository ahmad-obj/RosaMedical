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

const products = [
  { code: '38-2601', name: 'Kerrison Punch, Upwards cutting 90°', image: 'punches-kerrison-upward-90', size: '3.0 mm', dimension: '9.0 cm' },
  { code: '38-2602', name: 'Kerrison Punch, Upwards cutting 90°', image: 'punches-kerrison-upward-90', size: '4.0 mm', dimension: '9.0 cm' },
  { code: '38-2603', name: 'Kerrison Punch, Upwards cutting 90°', image: 'punches-kerrison-upward-90', size: '5.0 mm', dimension: '9.0 cm' },
  { code: '38-2604', name: 'Kerrison Punch, Upwards cutting 90°', image: 'punches-kerrison-upward-90', size: '6.0 mm', dimension: '9.0 cm' },
  { code: '38-2701', name: 'Hajek-Kofler Punch, Upwards cutting 90°', image: 'punches-hajek-kofler-upward-90', size: '3.5 mm', dimension: '14.0 cm' },
  { code: '38-2702', name: 'Hajek-Kofler Punch, Upwards cutting 90°', image: 'punches-hajek-kofler-upward-90', size: '4.0 mm', dimension: '14.0 cm' },
  { code: '38-2711', name: 'Hajek-Kofler Punch, Downwards cutting 90°', image: 'punches-hajek-kofler-downward-90', size: '3.5 mm', dimension: '14.0 cm' },
  { code: '38-2712', name: 'Hajek-Kofler Punch, Downwards cutting 90°', image: 'punches-hajek-kofler-downward-90', size: '4.0 mm', dimension: '14.0 cm' },
];

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const product of products) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', product.code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${product.code} exact search returned ${searchResponse.status()}`);
    const results = await searchResponse.json();
    const match = results.find((item) => item.matchedSku === product.code || item.sku === product.code);
    assert.ok(match, `${product.code} must resolve to its canonical product`);
    assert.equal(match.name, product.name, `${product.code} must retain its direction-specific catalogue name`);
    assert.equal(match.matchedSku, product.code, `${product.code} exact search must preserve the selected variation reference`);
    assert.ok(match.thumbnail?.includes(product.image), `${product.code} search result must use its matched product image`);

    const detailResponse = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(detailResponse?.ok(), `${product.code} Product Detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    const summary = await page.locator('.rosa-product-detail__summary').innerText();
    assert.ok(summary.includes(product.dimension), `${product.code} summary must show its printed ${product.dimension} dimension`);
    assert.ok(summary.includes(product.size), `${product.code} summary must show its selected ${product.size} opening`);
    await page.waitForFunction((asset) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, product.image);

    const selector = page.locator('[data-rosa-quote-configuration]');
    assert.equal(await selector.count(), 1, `${product.code} must be selectable as a variable configuration`);
    const option = selector.locator(`option[data-sku="${product.code}"]`);
    assert.equal(await option.count(), 1, `${product.code} must be a real selectable WooCommerce variation`);
    assert.ok((await option.textContent())?.includes(product.size), `${product.code} must show its exact opening in the option label`);
    assert.equal(await option.evaluate((element) => element.selected), true, `${product.code} exact search should preselect its configuration`);
    if (product.code === '38-2601') {
      await page.screenshot({ path: '/tmp/rosa-punches-kerrison-detail.png', fullPage: true });
    }
  }

  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-2712');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicResults = await (await page.request.get(arabicSearch.href)).json();
  const arabicMatch = arabicResults.find((item) => item.matchedSku === '38-2712' || item.sku === '38-2712');
  assert.ok(arabicMatch, 'Arabic exact-reference search must resolve the downwards Hajek-Kofler configuration');
  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  assert.equal(
    await mobile.locator('.rosa-product-detail__summary h1').evaluate((element) => getComputedStyle(element).direction),
    'ltr',
    'Latin catalogue titles must keep natural reading order inside Arabic RTL pages',
  );
  assert.equal(
    await mobile.locator('.rosa-product-detail__summary-copy').evaluate((element) => getComputedStyle(element).direction),
    'ltr',
    'Latin dimensions and configuration summaries must keep natural reading order inside Arabic RTL pages',
  );
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('punches-hajek-kofler-downward-90');
  });
  const dimensions = await mobile.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(dimensions.scroll <= dimensions.client + 1, `Arabic 390px detail must not overflow (${JSON.stringify(dimensions)})`);
  const summaryBounds = await mobile.locator('.rosa-product-detail__summary-copy').boundingBox();
  const reviewBounds = await mobile.locator('[data-rosa-quote-review-trigger]').boundingBox();
  assert.ok(summaryBounds && reviewBounds, 'Arabic product summary and quote-review action must remain rendered');
  const overlapsSummary = summaryBounds.x < reviewBounds.x + reviewBounds.width
    && summaryBounds.x + summaryBounds.width > reviewBounds.x
    && summaryBounds.y < reviewBounds.y + reviewBounds.height
    && summaryBounds.y + summaryBounds.height > reviewBounds.y;
  assert.equal(overlapsSummary, false, 'Floating quote-review action must not cover the Arabic product summary');
  await mobile.screenshot({ path: '/tmp/rosa-punches-hajek-kofler-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all eight Punches printed-page-4 references search to the correct product/image and preselected opening; Arabic 390px detail remains RTL and overflow-free.\n');
} finally {
  await browser.close();
}
