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
  {
    slug: 'joseph-knife', name: 'Joseph Knife, 14.5–16 cm', image: 'knives-joseph-knife',
    configurations: [
      ['42-2101', '14.5 cm', 'Straight', 'knives-joseph-knife-42-2101'],
      ['42-2102', '16 cm', 'Straight', 'knives-joseph-knife-42-2102'],
      ['42-2111', '14.5 cm', 'Curved', 'knives-joseph-knife-42-2111'],
      ['42-2112', '16 cm', 'Curved', 'knives-joseph-knife-42-2112'],
    ],
  },
  { slug: 'joseph-knife-15cm', name: 'Joseph Knife, 15 cm', image: 'knives-joseph-knife-15cm', simple: true, code: '42-2201' },
  { slug: 'convers-knife-16cm', name: 'Convers Knife, 16 cm', image: 'knives-convers-knife-16cm', simple: true, code: '42-2211' },
  {
    slug: 'cottle-knife-15cm', name: 'Cottle Knife, 15 cm', image: 'knives-cottle-knife-15cm',
    configurations: [
      ['42-2202', '15 cm', 'Option 1', 'knives-cottle-knife-15cm-42-2202'],
      ['42-2203', '15 cm', 'Option 2', 'knives-cottle-knife-15cm-42-2203'],
    ],
  },
  { slug: 'freer-knife-15cm', name: 'Freer Knife, 15 cm', image: 'knives-freer-knife-15cm', simple: true, code: '42-2204' },
];
const references = products.flatMap((product) => product.configurations
  ? product.configurations.map(([code]) => ({ code, product }))
  : [{ code: product.code, product }]);

const browser = await chromium.launch(launchOptions);
try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const { code, product } of references) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${code} exact-reference search returned ${searchResponse.status()}`);
    const matches = (await searchResponse.json()).filter((result) => result.name === product.name);
    assert.equal(matches.length, 1, `${code} must resolve to exactly one canonical parent`);
  }

  for (const product of products) {
    const response = await page.goto(new URL(`/product/${product.slug}/`, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${product.name} detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    await page.waitForFunction((assetId) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(assetId);
    }, product.image);

    const selector = page.locator('[data-rosa-quote-configuration]');
    if (product.simple) {
      assert.equal(await selector.count(), 0, `${product.name} must not show a meaningless configuration selector`);
      continue;
    }

    assert.equal(await selector.locator('option').count(), product.configurations.length);
    for (const [code, size, optionOrDirection, image] of product.configurations) {
      const choice = selector.locator(`option[data-sku="${code}"]`);
      assert.equal(await choice.count(), 1, `${code} must be a selectable catalogue configuration`);
      const label = (await choice.textContent()) ?? '';
      assert.ok(label.includes(size), `${code} should display its exact source length`);
      assert.ok(label.includes(optionOrDirection), `${code} should display its exact source direction/neutral option`);
      await selector.selectOption(await choice.getAttribute('value'));
      await page.waitForFunction((assetId) => {
        const imageElement = document.querySelector('[data-preview-product-gallery] img');
        return imageElement instanceof HTMLImageElement && imageElement.complete && imageElement.naturalWidth > 0 && imageElement.src.includes(assetId);
      }, image);
    }
  }

  await page.goto(new URL('/product/joseph-knife/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  const josephSelector = page.locator('[data-rosa-quote-configuration]');
  const josephChoice = josephSelector.locator('option[data-sku="42-2112"]');
  await josephSelector.selectOption(await josephChoice.getAttribute('value'));
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '42-2112'));
  const quoteLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '42-2112'));
  assert.equal(quoteLine.displayTitle, 'Joseph Knife, 14.5–16 cm');
  assert.ok(quoteLine.displayImage?.includes('knives-joseph-knife-42-2112'));

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(new URL('/ar/product/cottle-knife-15cm/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Cottle Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicSelector = mobile.locator('[data-rosa-quote-configuration]');
  assert.equal(await arabicSelector.getAttribute('dir'), 'ltr', 'Reference codes and option labels stay legible in Arabic RTL');
  const arabicChoice = arabicSelector.locator('option[data-sku="42-2203"]');
  assert.ok((await arabicChoice.textContent())?.includes('Option 2'));
  await arabicSelector.selectOption(await arabicChoice.getAttribute('value'));
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('knives-cottle-knife-15cm-42-2203');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Arabic Product Detail should not overflow at 390px (${JSON.stringify(dimensions)})`);

  process.stdout.write('PASS: all nine Knives printed-page-8 references resolve; Joseph/Cottle selectors, exact images, simple-product behavior, quote selection, and Arabic mobile layout are correct.\n');
} finally {
  await browser.close();
}
