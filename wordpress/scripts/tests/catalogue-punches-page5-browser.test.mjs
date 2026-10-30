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
for (const [angle, codeBases] of [
  ['Upwards cutting 90°', ['38-280', '38-281', '38-282']],
  ['Upwards cutting 40°', ['38-290', '38-291', '38-292']],
]) {
  for (let width = 1; width <= 6; width += 1) {
    for (const [lengthIndex, shaftLength] of ['15.2 cm (6 in)', '18.0 cm (7 in)', '20.3 cm (8 in)'].entries()) {
      configurations.push({
        code: `${codeBases[lengthIndex]}${width}`,
        direction: angle,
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
    assert.ok(match, `${configuration.code} must resolve to its canonical Ferris-Smith-Kerrison product`);
    assert.equal(match.name, expectedName);
    assert.equal(match.matchedSku, configuration.code, `${configuration.code} exact search must preserve its variation identity`);
    assert.ok(match.thumbnail?.includes(imageAsset), `${configuration.code} search result must use the reviewed source image`);
  }

  for (const code of ['38-2801', '38-2812', '38-2826', '38-2903', '38-2914', '38-2925']) {
    const resultUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    resultUrl.searchParams.set('q', code);
    resultUrl.searchParams.set('lang', 'en');
    const results = await (await page.request.get(resultUrl.href)).json();
    const match = results.find((item) => item.matchedSku === code || item.sku === code);
    assert.ok(match, `${code} must have an exact search route`);
    const detailResponse = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(detailResponse?.ok(), `${code} Product Detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), expectedName);
    const summary = await page.locator('.rosa-product-detail__summary').innerText();
    assert.ok(summary.includes('+R'), 'the source-listed optional ring-handle ordering note must remain visible');
    const selector = page.locator('[data-rosa-quote-configuration]');
    const option = selector.locator(`option[data-sku="${code}"]`);
    assert.equal(await option.count(), 1, `${code} must be a real selectable configuration`);
    const expectedConfiguration = configurations.find((configuration) => configuration.code === code);
    const optionText = (await option.textContent()) ?? '';
    assert.ok(optionText.includes(expectedConfiguration.direction), `${code} option must state its exact cutting angle`);
    assert.ok(optionText.includes(expectedConfiguration.size), `${code} option must state its exact jaw width`);
    assert.ok(optionText.includes(expectedConfiguration.shaftLength), `${code} option must state its exact shaft length`);
    assert.equal(await option.evaluate((element) => element.selected), true, `${code} exact search should preselect its configuration`);
    await page.waitForFunction((asset) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, imageAsset);
    if (code === '38-2801') {
      await page.screenshot({ path: '/tmp/rosa-punches-ferris-smith-detail.png', fullPage: true });
    }
  }

  await page.locator('[data-rosa-quote-quantity]').fill('3');
  await page.locator('[data-rosa-add-to-quote]').click();
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const quoteLine = page.locator('[data-rosa-quote-drawer-item]').filter({ hasText: '38-2925' });
  assert.equal(await quoteLine.count(), 1, 'a selected Ferris-Smith-Kerrison variation must become one quote line');
  assert.equal((await quoteLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), expectedName);
  assert.equal(await quoteLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '3');
  const quoteConfiguration = (await quoteLine.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  for (const value of ['Upwards cutting 40°', '5 mm', '20.3 cm (8 in)']) {
    assert.ok(quoteConfiguration.includes(value), `quote configuration must retain ${value}; got: ${quoteConfiguration}`);
  }
  assert.equal(quoteConfiguration.includes('38-2925'), false, 'the selected SKU must remain a separate quote field, not be repeated inside configuration');

  const arabicCode = '38-2926';
  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', arabicCode);
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicResults = await (await page.request.get(arabicSearch.href)).json();
  const arabicMatch = arabicResults.find((item) => item.matchedSku === arabicCode || item.sku === arabicCode);
  assert.ok(arabicMatch, 'Arabic exact-reference search must resolve the 40° Ferris-Smith-Kerrison configuration');
  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  assert.equal(
    await mobile.locator('.rosa-product-detail__summary h1').evaluate((element) => getComputedStyle(element).direction),
    'ltr',
    'the Latin product name must retain natural reading order inside Arabic RTL pages',
  );
  const selectedOption = mobile.locator(`[data-rosa-quote-configuration] option[data-sku="${arabicCode}"]`);
  assert.equal(await selectedOption.count(), 1, 'Arabic Product Detail must keep the exact 40° configuration selectable');
  assert.equal(await selectedOption.evaluate((element) => element.selected), true, 'Arabic exact search should preselect its reference');
  const dimensions = await mobile.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(dimensions.scroll <= dimensions.client + 1, `Arabic 390px detail must not overflow (${JSON.stringify(dimensions)})`);
  const summaryBounds = await mobile.locator('.rosa-product-detail__summary-copy').boundingBox();
  const reviewBounds = await mobile.locator('[data-rosa-quote-review-trigger]').boundingBox();
  assert.ok(summaryBounds && reviewBounds, 'Arabic summary and quote review action must remain visible');
  const overlapsSummary = summaryBounds.x < reviewBounds.x + reviewBounds.width
    && summaryBounds.x + summaryBounds.width > reviewBounds.x
    && summaryBounds.y < reviewBounds.y + reviewBounds.height
    && summaryBounds.y + summaryBounds.height > reviewBounds.y;
  assert.equal(overlapsSummary, false, 'floating quote review must not cover the source-note summary in Arabic');
  await mobile.screenshot({ path: '/tmp/rosa-punches-ferris-smith-ar-mobile.png', fullPage: true });

  const shop = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  const shopResponse = await shop.goto(new URL('/shop/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(shopResponse?.ok(), `Shop returned ${shopResponse?.status() ?? 'no response'}`);
  const filterCard = shop.locator('.rosa-shop-grid-item[data-name="ferris-smith-kerrison punch"]');
  assert.equal(await filterCard.count(), 1, 'the canonical Ferris-Smith-Kerrison parent must be present in the Shop product grid');
  assert.equal(await filterCard.getAttribute('data-profile'), '', 'an unlabelled punch profile must remain unknown instead of being guessed straight');
  assert.equal(await filterCard.getAttribute('data-grade'), '', 'an unspecified material/grade must remain unknown instead of being called standard surgical steel');
  assert.equal(await filterCard.getAttribute('data-length'), 'medium,large,xlarge', 'all three printed shaft lengths must populate every matching length facet');
  assert.equal(await shop.locator('input[data-filter="grade"][value="standard"]').count(), 0, 'the Shop must not claim unspecified products use standard surgical steel');
  const xlargeFilter = shop.locator('input[data-filter="length"][value="xlarge"]');
  assert.ok(await xlargeFilter.isEnabled(), 'the xlarge facet should be available when source products contain lengths above 20 cm');
  await xlargeFilter.check();
  assert.equal(await filterCard.isVisible(), true, 'a product with multiple source lengths must match each of its length facets');
  await xlargeFilter.uncheck();
  await shop.locator('#rosa-live-shop-search').fill('38-2926');
  const shopResult = shop.locator('.rosa-search-autocomplete__item').filter({ hasText: expectedName });
  await shopResult.waitFor({ state: 'visible', timeout: 10_000 });
  assert.ok((await shopResult.innerText()).includes('REF: 38-2926'), 'Shop search must display the exact variation reference, not only the parent reference');
  const href = new URL(await shopResult.getAttribute('href'), baseUrl);
  assert.equal(href.searchParams.get('rosa_sku'), '38-2926', 'Shop search must carry the selected reference into Product Detail');
  await shop.waitForFunction((asset) => {
    const image = document.querySelector('.rosa-search-autocomplete__item img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
  }, imageAsset);

  process.stdout.write('PASS: all 36 Ferris-Smith-Kerrison references resolve to the correct parent/image; angle, jaw width, and shaft length remain selectable; Arabic 390px detail is RTL and overflow-free.\n');
} finally {
  await browser.close();
}
