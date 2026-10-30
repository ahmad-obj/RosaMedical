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

const productName = 'Ferris-Smith-Kerrison Punch';
const imageAsset = 'punches-ferris-smith-kerrison';
const configurations = [];
for (const [direction, directionPrefix] of [
  ['Upwards cutting 90°', '32'],
  ['Upwards cutting 40°', '33'],
]) {
  for (let width = 1; width <= 6; width += 1) {
    for (const [lengthIndex, shaftLength] of ['27.9 cm (11 in)', '30.5 cm (12 in)', '33.0 cm (13 in)'].entries()) {
      configurations.push({
        code: `38-${directionPrefix}${lengthIndex}${width}`,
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
    const response = await page.request.get(searchUrl.href);
    assert.ok(response.ok(), `${configuration.code} exact search returned ${response.status()}`);
    const results = await response.json();
    const match = results.find((item) => item.matchedSku === configuration.code || item.sku === configuration.code);
    assert.ok(match, `${configuration.code} must resolve to the existing canonical parent`);
    assert.equal(match.name, productName);
    assert.equal(match.matchedSku, configuration.code);
    assert.ok(match.thumbnail?.includes(imageAsset), `${configuration.code} must retain the approved shared image`);
  }

  for (const code of ['38-3201', '38-3214', '38-3226', '38-3315']) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', code);
    searchUrl.searchParams.set('lang', 'en');
    const results = await (await page.request.get(searchUrl.href)).json();
    const match = results.find((item) => item.matchedSku === code || item.sku === code);
    assert.ok(match, `${code} must provide an exact Product Detail route`);
    const response = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${code} Product Detail returned ${response?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), productName);
    const config = configurations.find((entry) => entry.code === code);
    const option = page.locator(`[data-rosa-quote-configuration] option[data-sku="${code}"]`);
    assert.equal(await option.count(), 1, `${code} must remain a real selectable configuration`);
    const optionText = (await option.textContent()) ?? '';
    for (const value of [config.direction, config.size, config.shaftLength]) {
      assert.ok(optionText.includes(value), `${code} option must state ${value}`);
    }
    assert.equal(await option.evaluate((element) => element.selected), true, `${code} must preselect its exact configuration`);
    const reviewTrigger = page.locator('[data-rosa-quote-review-trigger]');
    const [addBox, reviewBox] = await Promise.all([
      page.locator('.rosa-product-detail__summary [data-rosa-add-to-quote]').boundingBox(),
      reviewTrigger.boundingBox(),
    ]);
    assert.ok(addBox && reviewBox, `${code} Product Detail must keep both quote actions visible`);
    assert.equal(await reviewTrigger.getAttribute('data-rosa-inline-review'), '', 'Product Detail review must sit in-flow below the product action');
    assert.equal(await reviewTrigger.evaluate((element) => getComputedStyle(element).position), 'static');
    assert.ok(reviewBox.height >= 44, 'The in-flow basket action must keep a touch-accessible target');
    const overlapsAddAction = addBox.x < reviewBox.x + reviewBox.width && addBox.x + addBox.width > reviewBox.x
      && addBox.y < reviewBox.y + reviewBox.height && addBox.y + addBox.height > reviewBox.y;
    assert.equal(overlapsAddAction, false, `${code} floating basket control must not cover the Add to Quote action`);
    assert.match((await reviewTrigger.getAttribute('aria-label')) ?? '', /review quote request/i);
    await page.waitForFunction((asset) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, imageAsset);
    if (code === '38-3201') {
      await page.screenshot({ path: '/tmp/rosa-punches-ferris-smith-long-shaft-detail.png', fullPage: true });
    }
  }

  const quoteCode = '38-3325';
  const quoteSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  quoteSearch.searchParams.set('q', quoteCode);
  quoteSearch.searchParams.set('lang', 'en');
  const quoteResults = await (await page.request.get(quoteSearch.href)).json();
  const quoteMatch = quoteResults.find((item) => item.matchedSku === quoteCode || item.sku === quoteCode);
  assert.ok(quoteMatch, 'the representative long 40° configuration must resolve');
  await page.goto(quoteMatch.url, { waitUntil: 'load', timeout: 60_000 });
  await page.locator('[data-rosa-quote-quantity]').fill('3');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const line = page.locator('[data-rosa-quote-drawer-item]').filter({ hasText: quoteCode });
  assert.equal(await line.count(), 1);
  assert.equal((await line.locator('[data-rosa-quote-item-title]').textContent())?.trim(), productName);
  assert.equal(await line.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '3');
  const configuration = (await line.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  for (const value of ['Upwards cutting 40°', '5 mm', '33.0 cm (13 in)']) {
    assert.ok(configuration.includes(value), `quote line must retain ${value}; got: ${configuration}`);
  }
  assert.equal(configuration.includes(quoteCode), false, 'the reference must not be repeated as configuration text');

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-3326');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicResults = await (await mobile.request.get(arabicSearch.href)).json();
  const arabicMatch = arabicResults.find((item) => item.matchedSku === '38-3326' || item.sku === '38-3326');
  assert.ok(arabicMatch, 'Arabic exact-reference search must resolve the long 40° configuration');
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const arabicOption = mobile.locator('[data-rosa-quote-configuration] option[data-sku="38-3326"]');
  assert.equal(await arabicOption.count(), 1);
  assert.equal(await arabicOption.evaluate((element) => element.selected), true);
  const arabicReview = mobile.locator('[data-rosa-quote-review-trigger]');
  const arabicReviewBounds = await arabicReview.boundingBox();
  assert.ok(arabicReviewBounds && arabicReviewBounds.height >= 44);
  assert.equal(await arabicReview.getAttribute('data-rosa-inline-review'), '', 'Arabic Product Detail review must use the in-flow placement');
  assert.equal(await arabicReview.evaluate((element) => getComputedStyle(element).position), 'static');
  assert.match((await arabicReview.getAttribute('aria-label')) ?? '', /[؀-ۿ]/, 'Arabic basket action must retain an Arabic accessible name');
  const arabicMetaValues = await mobile.locator('.rosa-product-detail__summary-copy, .rosa-product-detail__meta strong').evaluateAll((nodes) => nodes.map((node) => {
    const rect = node.getBoundingClientRect();
    return { selector: node.className || node.tagName, x: rect.x, y: rect.y, width: rect.width, height: rect.height };
  }));
  for (const valueBox of arabicMetaValues) {
    const overlapsMetadata = valueBox.x < arabicReviewBounds.x + arabicReviewBounds.width && valueBox.x + valueBox.width > arabicReviewBounds.x
      && valueBox.y < arabicReviewBounds.y + arabicReviewBounds.height && valueBox.y + valueBox.height > arabicReviewBounds.y;
    assert.equal(overlapsMetadata, false, `The in-flow basket control must not obscure Arabic product summary or metadata (${JSON.stringify({ valueBox, reviewBox: arabicReviewBounds })})`);
  }
  const dimensions = await mobile.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(dimensions.scroll <= dimensions.client + 1, `Arabic 390px Product Detail must not overflow (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-ferris-smith-long-shaft-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 36 long-shaft references resolve to the existing parent/image; selector axes, selected quote configuration, quantity, and Arabic RTL remain correct.\n');
} finally {
  await browser.close();
}
