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
  { code: '41-2400', name: 'Buck Knife', simple: true, image: 'knives-buck-knife' },
  { code: '41-2500', name: 'Politzer Knife, 15 cm', simple: true, image: 'knives-politzer-knife-15cm' },
  { code: '41-2601', name: 'Sexton Knife, 18 cm', option: 'Option 1', image: 'knives-sexton-18cm-41-2601' },
  { code: '41-2602', name: 'Sexton Knife, 18 cm', option: 'Option 2', image: 'knives-sexton-18cm-41-2602' },
  { code: '41-2603', name: 'Sexton Knife, 18 cm', option: 'Option 3', image: 'knives-sexton-18cm-41-2603' },
  { code: '41-2611', name: 'Sexton Knife, Angled, 17 cm', option: 'Option 1', image: 'knives-sexton-angled-17cm-41-2611' },
  { code: '41-2612', name: 'Sexton Knife, Angled, 17 cm', option: 'Option 2', image: 'knives-sexton-angled-17cm-41-2612' },
  { code: '41-2613', name: 'Sexton Knife, Angled, 17 cm', option: 'Option 3', image: 'knives-sexton-angled-17cm-41-2613' },
  { code: '041-2700', name: 'Gerzog Knife, 17 cm', simple: true, image: 'knives-gerzog-knife' },
  { code: '41-2801', name: 'Politzer Knife, 16 cm', simple: true, image: 'knives-politzer-knife-16cm' },
  { code: '41-2802', name: 'Politzer Knife, Horizontal, 16 cm', simple: true, image: 'knives-politzer-knife-16cm-horizontal' },
  { code: '41-2901', name: 'Lucae Knife, 18 cm', option: 'Option 1', image: 'knives-lucae-knife-18cm-41-2901' },
  { code: '041-2902', name: 'Lucae Knife, 18 cm', option: 'Option 2', image: 'knives-lucae-knife-18cm-041-2902' },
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
      assert.equal(await selector.count(), 0, `${product.name} should not show a meaningless configuration selector`);
      const imageUrl = await page.locator('[data-preview-product-gallery] img').first().getAttribute('src');
      assert.ok(imageUrl?.includes(product.image), `${product.name} should use its reviewed catalogue image`);
      continue;
    }

    const option = selector.locator(`option[data-sku="${product.code}"]`);
    assert.equal(await option.count(), 1, `${product.code} must be a valid selectable WooCommerce variation`);
    assert.ok((await option.textContent())?.includes(product.option), `${product.code} should be labelled ${product.option}`);
    await selector.selectOption(await option.getAttribute('value'));
    await page.waitForFunction((assetId) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(assetId);
    }, product.image);
  }

  await page.goto(new URL('/product/sexton-knife-18cm/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  const quoteSelector = page.locator('[data-rosa-quote-configuration]');
  const secondProfile = quoteSelector.locator('option[data-sku="41-2602"]');
  await quoteSelector.selectOption(await secondProfile.getAttribute('value'));
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '41-2602'));
  const quoteLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '41-2602'));
  assert.equal(quoteLine.displayTitle, 'Sexton Knife, 18 cm');
  assert.ok(quoteLine.displayImage?.includes('knives-sexton-18cm-41-2602'), 'The quote line should retain the exact selected source illustration');

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(new URL('/ar/product/sexton-angled-knife-17cm/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicSelector = mobile.locator('[data-rosa-quote-configuration]');
  assert.equal(await arabicSelector.getAttribute('dir'), 'ltr', 'Catalogue references and selector values stay legible in Arabic RTL');
  const arabicOption = arabicSelector.locator('option[data-sku="41-2613"]');
  assert.ok((await arabicOption.textContent())?.includes('Option 3'));
  await arabicSelector.selectOption(await arabicOption.getAttribute('value'));
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('knives-sexton-angled-17cm-41-2613');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Arabic Product Detail should not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-knives-page5-sexton-detail-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 13 Knives printed-page-5 references resolve; selectable Catalogue Options, leading-zero codes, source images, simple-product behavior, quote selection and Arabic mobile layout are correct.\n');
} finally {
  await browser.close();
}
