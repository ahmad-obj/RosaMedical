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
    name: 'Cushing Punch', opening: '2x10 mm',
    references: [
      ['38-4201', 'Illustrated profile 1', '12.0 cm'], ['38-4202', 'Illustrated profile 1', '15.0 cm'], ['38-4203', 'Illustrated profile 1', '18.0 cm'],
      ['38-4211', 'Illustrated profile 2', '12.0 cm'], ['38-4212', 'Illustrated profile 2', '15.0 cm'], ['38-4213', 'Illustrated profile 2', '18.0 cm'],
      ['38-4221', 'Illustrated profile 3', '12.0 cm'], ['38-4222', 'Illustrated profile 3', '15.0 cm'], ['38-4223', 'Illustrated profile 3', '18.0 cm'],
    ],
  },
  {
    name: 'Love-Gruenwald Punch', opening: '3x10 mm',
    references: [
      ['38-4301', 'Illustrated profile 1', '12.0 cm'], ['38-4302', 'Illustrated profile 1', '15.0 cm'], ['38-4303', 'Illustrated profile 1', '18.0 cm'],
      ['38-4311', 'Illustrated profile 2', '12.0 cm'], ['38-4312', 'Illustrated profile 2', '15.0 cm'], ['38-4313', 'Illustrated profile 2', '18.0 cm'],
      ['38-4321', 'Illustrated profile 3', '12.0 cm'], ['38-4322', 'Illustrated profile 3', '15.0 cm'], ['38-4323', 'Illustrated profile 3', '18.0 cm'],
    ],
  },
  {
    name: 'Spurling Punch', opening: '4x10 mm',
    references: [
      ['38-4401', 'Illustrated profile 1', '12.0 cm'], ['38-4402', 'Illustrated profile 1', '15.0 cm'], ['38-4403', 'Illustrated profile 1', '18.0 cm'],
      ['38-4411', 'Illustrated profile 2', '12.0 cm'], ['38-4412', 'Illustrated profile 2', '15.0 cm'], ['38-4413', 'Illustrated profile 2', '18.0 cm'],
      ['38-4421', 'Illustrated profile 3', '12.0 cm'], ['38-4422', 'Illustrated profile 3', '15.0 cm'], ['38-4423', 'Illustrated profile 3', '18.0 cm'],
    ],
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
      const matches = (await response.json()).filter((item) => item.matchedSku === code);
      assert.equal(matches.length, 1, `${code} must resolve exactly once to its source-labelled variable parent`);
      assert.equal(matches[0].name, product.name);
    }
  }

  const shop = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  const shopResponse = await shop.goto(new URL('/shop/?s=Cushing', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(shopResponse?.ok(), `Cushing Shop search returned ${shopResponse?.status() ?? 'no response'}`);
  const exactCushingTitle = shop.locator('.rosa-preview-product__title a').getByText('Cushing Punch', { exact: true });
  const cushingCard = shop.locator('[data-preview-shop-grid] .rosa-preview-product').filter({ has: exactCushingTitle });
  assert.equal(await cushingCard.count(), 1, 'Cushing must be visible as one product card in the Products catalogue');
  const cardImage = cushingCard.locator('.rosa-preview-product__media img');
  await shop.waitForFunction(() => {
    const image = document.querySelector('[data-preview-shop-grid] .rosa-preview-product__media img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('punches-page12-tool');
  });
  assert.equal(await cardImage.count(), 1, 'The Cushing product card must show its source instrument image');
  await cushingCard.locator('[data-rosa-quick-add]').click();
  const quickDialog = shop.locator('[data-rosa-quote-quick-dialog]');
  assert.equal(await quickDialog.getAttribute('aria-modal'), 'true');
  const quickConfiguration = quickDialog.locator('[data-rosa-quick-configuration]');
  const quickOption = quickConfiguration.locator('option[data-sku="38-4223"]');
  assert.equal(await quickOption.count(), 1, 'The Cushing card dialog must expose the exact profile and shaft reference');
  await quickConfiguration.selectOption(await quickOption.getAttribute('value'));
  await quickDialog.locator('[data-rosa-quick-quantity]').fill('4');
  await quickDialog.locator('[data-rosa-quick-confirm]').click();
  await shop.locator('[data-rosa-quote-review-trigger]').click();
  const cardQuoteLine = shop.locator('[data-rosa-quote-drawer-item]').filter({ hasText: '38-4223' });
  assert.equal(await cardQuoteLine.count(), 1);
  assert.equal((await cardQuoteLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), 'Cushing Punch');
  assert.equal(await cardQuoteLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '4');
  const cardConfiguration = (await cardQuoteLine.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  assert.ok(cardConfiguration.includes('Illustrated profile 3'));
  assert.ok(cardConfiguration.includes('2x10 mm'));
  assert.ok(cardConfiguration.includes('18.0 cm'));
  assert.ok(!cardConfiguration.includes('38-4223'), 'The visible configuration must not repeat the reference already shown as SKU');
  await shop.screenshot({ path: '/tmp/rosa-punches-page12-shop-card-quote.png', fullPage: true });

  for (const [index, product] of products.entries()) {
    const representative = product.references.at(-1);
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', representative[0]);
    searchUrl.searchParams.set('lang', 'en');
    const match = (await (await page.request.get(searchUrl.href)).json()).find((item) => item.matchedSku === representative[0]);
    assert.ok(match, `${representative[0]} must route to Product Detail`);
    const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${product.name} Product Detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    const selector = page.locator('[data-rosa-quote-configuration]');
    assert.equal(await selector.count(), 1, `${product.name} must expose its explicit configuration selector`);
    for (const [code, profile, shaftLength] of product.references) {
      const option = selector.locator(`option[data-sku="${code}"]`);
      assert.equal(await option.count(), 1, `${code} must be selectable`);
      const text = (await option.textContent()) ?? '';
      assert.ok(text.includes(profile), `${code} must show its source-illustrated profile`);
      assert.ok(text.includes(product.opening), `${code} must show the source opening ${product.opening}`);
      assert.ok(text.includes(shaftLength), `${code} must show shaft length ${shaftLength}`);
    }
    for (const profileNumber of [1, 2, 3]) {
      const profileReference = product.references.find(([, profile]) => profile === `Illustrated profile ${profileNumber}`);
      assert.ok(profileReference, `${product.name} must have source references for illustrated profile ${profileNumber}`);
      const option = selector.locator(`option[data-sku="${profileReference[0]}"]`);
      await selector.selectOption(await option.getAttribute('value'));
      assert.equal(
        (await page.locator('[data-rosa-selected-reference]').textContent())?.trim(),
        profileReference[0],
        'The visible catalogue reference must follow the currently selected configuration',
      );
      await page.waitForFunction((asset) => {
        const image = document.querySelector('[data-rosa-product-main-image]');
        return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
      }, `punches-page12-profile-${profileNumber}`);
    }
    if (index === 0) await page.screenshot({ path: '/tmp/rosa-punches-cushing-page12-detail.png', fullPage: true });
  }

  const quoteCode = '38-4423';
  const quoteUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
  quoteUrl.searchParams.set('q', quoteCode);
  quoteUrl.searchParams.set('lang', 'en');
  const quoteMatch = (await (await page.request.get(quoteUrl.href)).json()).find((item) => item.matchedSku === quoteCode);
  assert.ok(quoteMatch, `${quoteCode} must be available for quotation`);
  await page.goto(quoteMatch.url, { waitUntil: 'load', timeout: 60_000 });
  await page.locator('[data-rosa-quote-quantity]').fill('3');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const quoteLine = page.locator('[data-rosa-quote-drawer-item]').filter({ hasText: quoteCode });
  assert.equal(await quoteLine.count(), 1);
  assert.equal((await quoteLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), 'Spurling Punch');
  assert.equal(await quoteLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '3');
  const configuration = (await quoteLine.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  assert.ok(configuration.includes('Illustrated profile 3'));
  assert.ok(configuration.includes('4x10 mm'));
  assert.ok(configuration.includes('18.0 cm'));
  await page.screenshot({ path: '/tmp/rosa-punches-page12-quote-drawer.png', fullPage: true });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-4312');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicMatch = (await (await mobile.request.get(arabicSearch.href)).json()).find((item) => item.matchedSku === '38-4312');
  assert.ok(arabicMatch, 'Arabic search must resolve the Love-Gruenwald 15 cm configuration');
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicSelector = mobile.locator('[data-rosa-quote-configuration]');
  const arabicOption = arabicSelector.locator('option[data-sku="38-4312"]');
  assert.equal(await arabicOption.count(), 1);
  assert.ok((await arabicOption.textContent())?.includes('Illustrated profile 2'));
  assert.ok((await arabicOption.textContent())?.includes('3x10 mm'));
  assert.ok((await arabicOption.textContent())?.includes('15.0 cm'));
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('punches-page12-profile-2');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport + 1, `Arabic Product Detail must not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-page12-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 27 page-12 references resolve to three correct variable parents; profiles, openings, shaft lengths, source images, quote line and Arabic 390px RTL pass.\n');
} finally {
  await browser.close();
}
