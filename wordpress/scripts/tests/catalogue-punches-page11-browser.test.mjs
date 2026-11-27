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
  {
    name: 'Weil-Blakesley, Straight (12 cm)',
    image: 'punches-weil-blakesley-straight',
    variable: true,
    references: [
      ['38-4001', 'Straight', '3.0 mm'], ['38-4002', 'Straight', '3.6 mm'], ['38-4003', 'Straight', '4.2 mm'],
      ['38-4004', 'Straight', '4.8 mm'], ['38-4005', 'Straight', '5.8 mm'],
    ],
  },
  {
    name: 'Weil-Blakesley, Curved Up (11 cm)',
    image: 'punches-weil-blakesley-curved-up',
    variable: true,
    references: [['38-4012', 'Curved up', '3.6 mm'], ['38-4013', 'Curved up', '4.2 mm'], ['38-4014', 'Curved up', '4.8 mm']],
  },
  {
    name: 'Takahashi, Straight (12 cm)',
    image: 'punches-takahashi-straight',
    variable: false,
    references: [['38-4101', 'Straight', '3.0 mm']],
  },
  {
    name: 'Takahashi, Curved Up (12 cm)',
    image: 'punches-takahashi-curved-up',
    variable: false,
    references: [['38-4111', 'Curved up', '3.0 mm']],
  },
];

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const product of products) {
    for (const [code] of product.references) {
      const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
      searchUrl.searchParams.set('q', code);
      searchUrl.searchParams.set('lang', 'en');
      const response = await page.request.get(searchUrl.href);
      assert.ok(response.ok(), `${code} exact search returned ${response.status()}`);
      const matches = (await response.json()).filter((item) => product.variable ? item.matchedSku === code : item.sku === code);
      assert.equal(matches.length, 1, `${code} must resolve exactly once to its source-labelled parent`);
      assert.equal(matches[0].name, product.name);
      if (!product.variable) assert.equal(matches[0].matchedSku, '', 'A simple product reference must not be misrepresented as a variation selection');
    }
  }

  for (const product of products) {
    const representative = product.references.at(-1);
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', representative[0]);
    searchUrl.searchParams.set('lang', 'en');
    const match = (await (await page.request.get(searchUrl.href)).json()).find((item) => product.variable
      ? item.matchedSku === representative[0]
      : item.sku === representative[0]);
    assert.ok(match, `${representative[0]} must route to Product Detail`);
    const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${product.name} Product Detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    const selector = page.locator('[data-rosa-quote-configuration]');
    if (product.variable) {
      assert.equal(await selector.count(), 1, `${product.name} must expose its printed size choices`);
      for (const [code, direction, size] of product.references) {
        const option = selector.locator(`option[data-sku="${code}"]`);
        assert.equal(await option.count(), 1, `${code} must be selectable`);
        const text = (await option.textContent()) ?? '';
        assert.ok(text.includes(direction), `${code} must show ${direction}`);
        assert.ok(text.includes(size), `${code} must show ${size}`);
      }
      const option = selector.locator(`option[data-sku="${representative[0]}"]`);
      await selector.selectOption(await option.getAttribute('value'));
    } else {
      assert.equal(await selector.count(), 0, `${product.name} must not show a meaningless configuration selector`);
    }
    await page.waitForFunction((asset) => {
      const image = document.querySelector('[data-rosa-product-main-image]');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, product.image);
  }

  const quotationCode = '38-4005';
  const quoteUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
  quoteUrl.searchParams.set('q', quotationCode);
  quoteUrl.searchParams.set('lang', 'en');
  const quoteMatch = (await (await page.request.get(quoteUrl.href)).json()).find((item) => item.matchedSku === quotationCode);
  assert.ok(quoteMatch);
  await page.goto(quoteMatch.url, { waitUntil: 'load', timeout: 60_000 });
  await page.locator('[data-rosa-quote-quantity]').fill('2');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const quoteLine = page.locator('[data-rosa-quote-drawer-item]').filter({ hasText: quotationCode });
  assert.equal(await quoteLine.count(), 1);
  assert.equal((await quoteLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), products[0].name);
  assert.equal(await quoteLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '2');
  const configuration = (await quoteLine.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  assert.ok(configuration.includes('Straight'));
  assert.ok(configuration.includes('5.8 mm'));
  await page.screenshot({ path: '/tmp/rosa-punches-weil-blakesley-quote-drawer.png', fullPage: true });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-4013');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicMatch = (await (await mobile.request.get(arabicSearch.href)).json()).find((item) => item.matchedSku === '38-4013');
  assert.ok(arabicMatch, 'Arabic search must resolve the curved-up 4.2 mm reference');
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicOption = mobile.locator('[data-rosa-quote-configuration] option[data-sku="38-4013"]');
  assert.equal(await arabicOption.count(), 1);
  assert.ok((await arabicOption.textContent())?.includes('Curved up'));
  assert.ok((await arabicOption.textContent())?.includes('4.2 mm'));
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('punches-weil-blakesley-curved-up');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport + 1, `Arabic Product Detail must not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-weil-blakesley-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 10 page-11 references resolve to four correct parents; variable/simple behavior, source images, quote state and Arabic 390px RTL pass.\n');
} finally {
  await browser.close();
}
