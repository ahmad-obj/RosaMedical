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
  { code: '38-5000', name: 'Oldberg Sharp Pituitary Rongeur', size: '7.0 mm', length: '18.0 cm', asset: 'punches-oldberg-sharp-pituitary-rongeur' },
  { code: '38-5101', name: 'Landolt Sharp Pituitary Rongeur', size: '2.2 mm', length: '19.0 cm', asset: 'punches-landolt-sharp-pituitary-rongeur-diameter-2-2' },
  { code: '38-5100', name: 'Yasargil Sharp Pituitary Rongeur', size: '3.5 mm', length: '19.0 cm', asset: 'punches-yasargil-sharp-pituitary-rongeur-diameter-3-5' },
  { code: '38-5102', name: 'Landolt Tumor Grasping Forceps', size: '9.0 mm', length: '20.0 cm', asset: 'punches-landolt-tumor-grasping-forceps-diameter-9' },
];

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  let oldbergDetailUrl = '';
  for (const product of products) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', product.code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${product.code} exact search returned ${searchResponse.status()}`);
    const matches = (await searchResponse.json()).filter((item) => item.sku === product.code);
    assert.equal(matches.length, 1, `${product.code} must resolve to one simple canonical product`);
    assert.equal(matches[0].matchedSku, '', `${product.code} must remain a simple parent reference, not a variation`);
    assert.equal(matches[0].name, product.name);

    const detailResponse = await page.goto(matches[0].url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(detailResponse?.ok(), `${product.code} Product Detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    assert.equal(await page.locator('[data-rosa-quote-configuration]').count(), 0, `${product.name} must not show an empty configuration selector`);
    const summaryText = await page.locator('.rosa-product-detail__summary').innerText();
    assert.ok(summaryText.includes(product.code), `${product.name} must show its public reference`);
    assert.ok(summaryText.includes(product.size), `${product.name} must show the printed diameter`);
    assert.ok(summaryText.includes(product.length), `${product.name} must show the printed length`);
    await page.waitForFunction((asset) => {
      const image = document.querySelector('[data-rosa-product-main-image]');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, product.asset);
    if (product.code === '38-5000') oldbergDetailUrl = matches[0].url;
  }

  assert.notEqual(oldbergDetailUrl, '', 'The Oldberg product detail route must be available for the quote journey');
  await page.goto(oldbergDetailUrl, { waitUntil: 'load', timeout: 60_000 });
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-rosa-quote-quantity]').fill('2');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const quoteLine = page.locator('[data-rosa-quote-drawer-item][data-sku="38-5000"]');
  assert.equal(await quoteLine.count(), 1, 'The simple Oldberg product must appear once in the quote drawer');
  assert.equal((await quoteLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), 'Oldberg Sharp Pituitary Rongeur');
  assert.match((await quoteLine.locator('[data-rosa-quote-item-sku]').textContent()) ?? '', /38-5000/);
  assert.equal(await quoteLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '2');
  assert.equal(await quoteLine.locator('[data-rosa-quote-item-configuration]').isHidden(), true, 'A simple product must not repeat its SKU as a configuration');

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-5101');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicMatches = (await (await mobile.request.get(arabicSearch.href)).json()).filter((item) => item.sku === '38-5101');
  assert.equal(arabicMatches.length, 1, 'Arabic exact-reference search must resolve the Landolt simple product');
  const arabicResponse = await mobile.goto(arabicMatches[0].url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Landolt detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('punches-landolt-sharp-pituitary-rongeur-diameter-2-2');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport + 1, `Arabic Product Detail must not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-page14-landolt-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all four page-14 simple references, exact detail dimensions/images, quote identity/quantity, and Arabic 390px RTL pass.\n');
} finally {
  await browser.close();
}
