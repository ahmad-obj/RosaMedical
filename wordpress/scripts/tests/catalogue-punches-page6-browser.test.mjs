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

const expectedName = 'Ferris-Smith-Kerrison Punch';
const imageAsset = 'punches-ferris-smith-kerrison';
const configurations = [];
for (const [direction, prefixes] of [
  ['Downwards cutting 90°', ['38-301', '38-302']],
  ['Downwards cutting 40°', ['38-311', '38-312']],
]) {
  for (let width = 1; width <= 6; width += 1) {
    for (const [lengthIndex, shaftLength] of ['18.0 cm (7 in)', '20.3 cm (8 in)'].entries()) {
      configurations.push({
        code: `${prefixes[lengthIndex]}${width}`,
        direction,
        size: `${width} mm`,
        shaftLength,
      });
    }
  }
}

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const configuration of configurations) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', configuration.code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${configuration.code} exact search returned ${searchResponse.status()}`);
    const results = await searchResponse.json();
    const match = results.find((item) => item.matchedSku === configuration.code || item.sku === configuration.code);
    assert.ok(match, `${configuration.code} must resolve to the existing Ferris-Smith-Kerrison parent`);
    assert.equal(match.name, expectedName);
    assert.equal(match.matchedSku, configuration.code, `${configuration.code} must preserve its selected configuration identity`);
    assert.ok(match.thumbnail?.includes(imageAsset), `${configuration.code} must use the reviewed parent image`);
  }

  for (const code of ['38-3011', '38-3024', '38-3113', '38-3126']) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', code);
    searchUrl.searchParams.set('lang', 'en');
    const results = await (await page.request.get(searchUrl.href)).json();
    const match = results.find((item) => item.matchedSku === code || item.sku === code);
    assert.ok(match, `${code} must expose a Product Detail route`);
    const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${code} Product Detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), expectedName);
    const summary = await page.locator('.rosa-product-detail__summary').innerText();
    assert.ok(summary.includes('+R'), 'the shared ring-handle suffix note must remain visible');
    const option = page.locator(`[data-rosa-quote-configuration] option[data-sku="${code}"]`);
    assert.equal(await option.count(), 1, `${code} must remain a real selectable configuration`);
    const expected = configurations.find((configuration) => configuration.code === code);
    const optionText = (await option.textContent()) ?? '';
    assert.ok(optionText.includes(expected.direction), `${code} selector must show the exact downward-cutting angle`);
    assert.ok(optionText.includes(expected.size), `${code} selector must show the exact jaw width`);
    assert.ok(optionText.includes(expected.shaftLength), `${code} selector must show the exact shaft length`);
    assert.equal(await option.evaluate((element) => element.selected), true, `${code} search must preselect its configuration`);
    await page.waitForFunction((asset) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, imageAsset);
    if (code === '38-3011') await page.screenshot({ path: '/tmp/rosa-punches-ferris-smith-downward-detail.png', fullPage: true });
  }

  await page.locator('[data-rosa-quote-quantity]').fill('2');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const line = page.locator('[data-rosa-quote-drawer-item]').filter({ hasText: '38-3126' });
  assert.equal(await line.count(), 1, 'the selected downward-cutting configuration must produce one quote line');
  assert.equal((await line.locator('[data-rosa-quote-item-title]').textContent())?.trim(), expectedName);
  assert.equal(await line.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '2');
  const selectedConfiguration = (await line.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  for (const value of ['Downwards cutting 40°', '6 mm', '20.3 cm (8 in)']) {
    assert.ok(selectedConfiguration.includes(value), `quote line must retain ${value}; got: ${selectedConfiguration}`);
  }
  assert.equal(selectedConfiguration.includes('38-3126'), false, 'the exact reference must not be repeated as configuration metadata');

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicSearchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearchUrl.searchParams.set('q', '38-3126');
  arabicSearchUrl.searchParams.set('lang', 'ar');
  const arabicResults = await (await mobile.request.get(arabicSearchUrl.href)).json();
  const arabicMatch = arabicResults.find((item) => item.matchedSku === '38-3126' || item.sku === '38-3126');
  assert.ok(arabicMatch, 'Arabic exact-reference search must resolve the downward-cutting configuration');
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicOption = mobile.locator('[data-rosa-quote-configuration] option[data-sku="38-3126"]');
  assert.equal(await arabicOption.count(), 1, 'Arabic Product Detail must expose the exact downward-cutting configuration');
  assert.equal(await arabicOption.evaluate((element) => element.selected), true);
  const dimensions = await mobile.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(dimensions.scroll <= dimensions.client + 1, `Arabic 390px Product Detail must not overflow (${JSON.stringify(dimensions)})`);

  process.stdout.write('PASS: all 24 downward-cutting references resolve to the existing parent/image; exact angles, widths, shaft lengths, quote quantity, and Arabic RTL remain correct.\n');
} finally {
  await browser.close();
}
