import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}

const buckSizes = ['#000', '#00', '#0', '#1', '#2', '#3', '#4'];
const buckGroups = [
  { base: 4000, option: 'Option 1', sharedImage: false },
  { base: 4010, option: 'Sharp', sharedImage: true },
  { base: 4100, option: 'Option 2', sharedImage: false },
  { base: 4110, option: 'Blunt', sharedImage: true },
];
const buckProducts = buckGroups.flatMap((group) => buckSizes.map((size, index) => {
  const code = `41-${String(group.base + index + 1).padStart(4, '0')}`;
  const image = group.option === 'Sharp'
    ? 'knives-buck-knife-16cm-sharp'
    : group.option === 'Blunt'
      ? 'knives-buck-knife-16cm-blunt'
      : `knives-buck-knife-16cm-${code}`;
  return { code, name: 'Buck Knife, 16 cm', option: group.option, size, image };
}));
const ballengerProducts = [
  ...[['42-2301', 'Option 1', '3 mm'], ['42-2302', 'Option 1', '4 mm'], ['42-2303', 'Option 1', '5 mm']],
  ...[['42-2311', 'Option 2', '3 mm'], ['42-2312', 'Option 2', '4 mm'], ['42-2313', 'Option 2', '5 mm']],
].map(([code, option, size]) => ({
  code,
  name: 'Ballenger, 20 cm',
  option,
  size,
  image: `knives-ballenger-20cm-${code}`,
}));
const products = [...buckProducts, ...ballengerProducts];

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
  }

  await page.goto(new URL('/product/buck-knife-head-options-16cm/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Buck Knife, 16 cm');
  const buckSelector = page.locator('[data-rosa-quote-configuration]');
  assert.equal(await buckSelector.locator('option').count(), 28, 'All four source profile groups and seven sizes should be selectable');
  for (const code of ['41-4001', '41-4015', '41-4107', '41-4117']) {
    const product = products.find((entry) => entry.code === code);
    const option = buckSelector.locator(`option[data-sku="${code}"]`);
    assert.equal(await option.count(), 1, `${code} must have one canonical selectable option`);
    assert.ok((await option.textContent())?.includes(product.option), `${code} should retain its source profile label`);
    assert.ok((await option.textContent())?.includes(product.size), `${code} should retain its exact printed size`);
    await buckSelector.selectOption(await option.getAttribute('value'));
    await page.waitForFunction((assetId) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(assetId);
    }, product.image);
  }

  await buckSelector.selectOption(await buckSelector.locator('option[data-sku="41-4015"]').getAttribute('value'));
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '41-4015'));
  const buckQuote = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '41-4015'));
  assert.equal(buckQuote.displayTitle, 'Buck Knife, 16 cm');
  assert.ok(buckQuote.displayImage?.includes('knives-buck-knife-16cm-sharp'));

  await page.goto(new URL('/product/ballenger-20cm/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Ballenger, 20 cm');
  const ballengerSelector = page.locator('[data-rosa-quote-configuration]');
  assert.equal(await ballengerSelector.locator('option').count(), 6);
  const ballengerOption = ballengerSelector.locator('option[data-sku="42-2313"]');
  assert.ok((await ballengerOption.textContent())?.includes('Option 2'));
  assert.ok((await ballengerOption.textContent())?.includes('5 mm'));
  await ballengerSelector.selectOption(await ballengerOption.getAttribute('value'));
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('knives-ballenger-20cm-42-2313');
  });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(new URL('/ar/product/buck-knife-head-options-16cm/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicSelector = mobile.locator('[data-rosa-quote-configuration]');
  assert.equal(await arabicSelector.getAttribute('dir'), 'ltr', 'Catalogue codes and numbered sizes stay legible in Arabic RTL');
  const arabicOption = arabicSelector.locator('option[data-sku="41-4117"]');
  assert.ok((await arabicOption.textContent())?.includes('Blunt'));
  await arabicSelector.selectOption(await arabicOption.getAttribute('value'));
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('knives-buck-knife-16cm-blunt');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Arabic Product Detail should not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-knives-page7-buck-detail-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 34 Knives printed-page-7 references resolve; Buck and Ballenger options, exact images, quote selection and Arabic mobile layout are correct.\n');
} finally {
  await browser.close();
}
