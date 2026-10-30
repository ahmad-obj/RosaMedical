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
  { code: '40-1801', name: 'Kuhnt Corneal Scarifier', configuration: 'Fig.1', image: 'knives-kuhnt-corneal-scarifier', selectedImage: 'knives-kuhnt-corneal-scarifier-figure-1' },
  { code: '40-1802', name: 'Kuhnt Corneal Scarifier', configuration: 'Fig.2', image: 'knives-kuhnt-corneal-scarifier', selectedImage: 'knives-kuhnt-corneal-scarifier-figure-2' },
  { code: '40-1803', name: 'Kuhnt Corneal Scarifier', configuration: 'Fig.3', image: 'knives-kuhnt-corneal-scarifier', selectedImage: 'knives-kuhnt-corneal-scarifier-figure-3' },
  { code: '40-1804', name: 'Kuhnt Corneal Scarifier', configuration: 'Fig.4', image: 'knives-kuhnt-corneal-scarifier', selectedImage: 'knives-kuhnt-corneal-scarifier-figure-4' },
  { code: '40-1901', name: 'Foreign Body Needle', configuration: 'Straight', image: 'knives-foreign-body-needle' },
  { code: '40-1911', name: 'Foreign Body Needle', configuration: 'Curved', image: 'knives-foreign-body-needle' },
  { code: '40-1700', name: 'Meyhoefer', configuration: '0.5 mm', image: 'knives-meyhoefer' },
  { code: '40-1709', name: 'Meyhoefer', configuration: '4.5 mm', image: 'knives-meyhoefer' },
  { code: '40-2000', name: 'Graefe Scarifier', simple: true, image: 'knives-graefe-scarifier' },
  { code: '40-3000', name: 'Hamburg Air Keratome', simple: true, image: 'knives-hamburg-air-keratome' },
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
    assert.equal(matches.length, 1, `${product.code} must resolve to one source-matched parent product`);

    const detailResponse = await page.goto(matches[0].url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(detailResponse?.ok(), `${product.code} Product Detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    await page.waitForFunction((assetId) => {
      const selected = document.querySelector('[data-preview-product-gallery] img');
      return selected instanceof HTMLImageElement && selected.complete && selected.naturalWidth > 0 && selected.src.includes(assetId);
    }, product.image);

    if (product.simple) {
      assert.equal(await page.locator('[data-rosa-quote-configuration]').count(), 0, `${product.name} is a simple product and must not show an empty selector`);
      continue;
    }

    const selector = page.locator('[data-rosa-quote-configuration]');
    const option = selector.locator(`option[data-sku="${product.code}"]`);
    assert.equal(await option.count(), 1, `${product.code} must be a real selectable WooCommerce configuration`);
    const optionText = (await option.textContent()) || '';
    assert.ok(optionText.includes(product.configuration), `${product.code} must display ${product.configuration}; got ${optionText}`);
    await selector.selectOption(await option.getAttribute('value'));
    await page.waitForFunction((assetId) => {
      const selected = document.querySelector('[data-preview-product-gallery] img');
      return selected instanceof HTMLImageElement && selected.complete && selected.naturalWidth > 0 && selected.src.includes(assetId);
    }, product.selectedImage || product.image);
  }

  await page.goto(new URL('/product/kuhnt-corneal-scarifier/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  const selector = page.locator('[data-rosa-quote-configuration]');
  const lastFigure = selector.locator('option[data-sku="40-1804"]');
  await selector.selectOption(await lastFigure.getAttribute('value'));
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '40-1804'));
  const quoteLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '40-1804'));
  assert.equal(quoteLine.displayTitle, 'Kuhnt Corneal Scarifier', 'The configured quote line must retain the canonical product name');
  assert.ok(quoteLine.displayImage?.includes('knives-kuhnt-corneal-scarifier-figure-4'), 'The quote line must retain the selected figure image');

  const arabic = await page.goto(new URL('/ar/product/kuhnt-corneal-scarifier/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabic?.ok(), `Arabic Product Detail returned ${arabic?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
  const arabicSelector = page.locator('[data-rosa-quote-configuration]');
  assert.equal(await arabicSelector.getAttribute('dir'), 'ltr', 'Latin references and option values must remain legible inside RTL layout');
  const arabicOption = arabicSelector.locator('option[data-sku="40-1804"]');
  assert.ok((await arabicOption.textContent())?.includes('Fig.4'));
  await arabicSelector.selectOption(await arabicOption.getAttribute('value'));
  await page.waitForFunction(() => {
    const selected = document.querySelector('[data-preview-product-gallery] img');
    return selected instanceof HTMLImageElement && selected.complete && selected.naturalWidth > 0 && selected.src.includes('knives-kuhnt-corneal-scarifier-figure-4');
  });
  const dimensions = await page.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Arabic Product Detail must not overflow at desktop (${JSON.stringify(dimensions)})`);
  await page.screenshot({ path: '/tmp/rosa-knives-page4-kuhnt-detail-ar.png', fullPage: true });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const mobileResponse = await mobile.goto(new URL('/product/foreign-body-needle/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(mobileResponse?.ok(), `390px Product Detail returned ${mobileResponse?.status() ?? 'no response'}`);
  const mobileSelector = mobile.locator('[data-rosa-quote-configuration]');
  const curved = mobileSelector.locator('option[data-sku="40-1911"]');
  await mobileSelector.selectOption(await curved.getAttribute('value'));
  await mobile.waitForFunction(() => {
    const selected = document.querySelector('[data-preview-product-gallery] img');
    return selected instanceof HTMLImageElement && selected.complete && selected.naturalWidth > 0 && selected.src.includes('knives-foreign-body-needle');
  });
  const mobileDimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(mobileDimensions.page <= mobileDimensions.viewport, `Product Detail must not overflow 390px (${JSON.stringify(mobileDimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-knives-page4-foreign-body-mobile.png', fullPage: true });

  process.stdout.write('PASS: all five Knives page-4 groups resolve from exact references; Figure, Direction and Tip Diameter options, source images, Arabic RTL, 390px layout and configured quote line are correct.\n');
} finally {
  await browser.close();
}
