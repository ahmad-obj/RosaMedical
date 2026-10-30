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

const productName = 'Ferris-Smith-Cushing Punch';
const profiles = [
  {
    option: 'Illustrated profile 1',
    asset: 'punches-ferris-smith-cushing-profile-1',
    references: [['38-3902', '2x10 mm'], ['38-3903', '3x10 mm'], ['38-3904', '4x10 mm'], ['38-3906', '6x10 mm']],
  },
  {
    option: 'Illustrated profile 2',
    asset: 'punches-ferris-smith-cushing-profile-2',
    references: [['38-3912', '2x10 mm'], ['38-3913', '3x10 mm'], ['38-3914', '4x10 mm'], ['38-3916', '6x10 mm']],
  },
  {
    option: 'Illustrated profile 3',
    asset: 'punches-ferris-smith-cushing-profile-3',
    references: [['38-3922', '2x10 mm'], ['38-3923', '3x10 mm'], ['38-3924', '4x10 mm'], ['38-3926', '6x10 mm']],
  },
];

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const profile of profiles) {
    for (const [code] of profile.references) {
      const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
      searchUrl.searchParams.set('q', code);
      searchUrl.searchParams.set('lang', 'en');
      const response = await page.request.get(searchUrl.href);
      assert.ok(response.ok(), `${code} exact search returned ${response.status()}`);
      const matches = (await response.json()).filter((item) => item.matchedSku === code);
      assert.equal(matches.length, 1, `${code} must resolve once to the canonical Ferris-Smith-Cushing parent`);
      assert.equal(matches[0].name, productName);
    }
  }

  const representativeCode = '38-3926';
  const exactSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  exactSearch.searchParams.set('q', representativeCode);
  exactSearch.searchParams.set('lang', 'en');
  const match = (await (await page.request.get(exactSearch.href)).json()).find((item) => item.matchedSku === representativeCode);
  assert.ok(match, 'the last 6x10 mm option for illustrated profile 3 must resolve by exact reference');
  const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(response?.ok(), `Product Detail returned ${response?.status() ?? 'no response'}`);
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), productName);
  const selector = page.locator('[data-rosa-quote-configuration]');
  const option = selector.locator(`option[data-sku="${representativeCode}"]`);
  assert.equal(await option.count(), 1);
  for (const value of ['Illustrated profile 3', '6x10 mm']) {
    assert.ok((await option.textContent())?.includes(value), `configuration must show ${value}`);
  }
  assert.equal(await option.evaluate((element) => element.selected), true);

  for (const profile of profiles) {
    const profileOption = selector.locator(`option[data-sku="${profile.references[0][0]}"]`);
    await selector.selectOption(await profileOption.getAttribute('value'));
    await page.waitForFunction((asset) => {
      const image = document.querySelector('[data-rosa-product-main-image]');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, profile.asset);
  }
  const finalOption = selector.locator(`option[data-sku="${representativeCode}"]`);
  await selector.selectOption(await finalOption.getAttribute('value'));
  await page.waitForFunction((asset) => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
  }, 'punches-ferris-smith-cushing-profile-3');
  await page.screenshot({ path: '/tmp/rosa-punches-ferris-smith-cushing-detail.png', fullPage: true });

  await page.locator('[data-rosa-quote-quantity]').fill('3');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const line = page.locator('[data-rosa-quote-drawer-item]').filter({ hasText: representativeCode });
  assert.equal(await line.count(), 1);
  assert.equal((await line.locator('[data-rosa-quote-item-title]').textContent())?.trim(), productName);
  assert.equal(await line.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '3');
  const quoteConfiguration = (await line.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  assert.ok(quoteConfiguration.includes('Illustrated profile 3'), `quote must retain its selected profile; got ${quoteConfiguration}`);
  assert.ok(quoteConfiguration.includes('6x10 mm'), `quote must retain its selected opening; got ${quoteConfiguration}`);

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-3916');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicMatch = (await (await mobile.request.get(arabicSearch.href)).json()).find((item) => item.matchedSku === '38-3916');
  assert.ok(arabicMatch, 'Arabic reference search must resolve profile 2');
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicOption = mobile.locator('[data-rosa-quote-configuration] option[data-sku="38-3916"]');
  assert.equal(await arabicOption.count(), 1);
  assert.ok((await arabicOption.textContent())?.includes('Illustrated profile 2'));
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-rosa-product-main-image]');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('punches-ferris-smith-cushing-profile-2');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport + 1, `Arabic Product Detail must not overflow at 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-ferris-smith-cushing-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 12 page-10 references resolve to one parent; three profile images change with selection; quote details persist; Arabic mobile RTL fits.\n');
} finally {
  await browser.close();
}
