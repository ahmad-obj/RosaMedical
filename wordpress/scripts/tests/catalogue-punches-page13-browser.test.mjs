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

const profiles = ['Illustrated profile 1', 'Illustrated profile 2', 'Illustrated profile 3'];
const sizes = ['2x12 mm', '3x12 mm', '4x14 mm', '5x14 mm', '6x16 mm'];
const shaftLengths = ['14.0 cm', '16.0 cm', '18.5 cm'];
const imageGroups = [];
for (let profileIndex = 0; profileIndex < profiles.length; profileIndex++) {
  for (let sizeIndex = 0; sizeIndex < sizes.length; sizeIndex++) {
    const prefix = 450 + sizeIndex * 10 + profileIndex;
    const code = `38-${prefix}1`;
    const asset = `punches-caspar-profile-${profileIndex + 1}-size-${sizes[sizeIndex].replace(' mm', '')}`;
    imageGroups.push({ profile: profiles[profileIndex], size: sizes[sizeIndex], code, asset });
  }
}
const references = imageGroups.flatMap((group) => {
  const prefix = group.code.slice(3, 6);
  return shaftLengths.map((length, index) => ({
    code: `${group.profile === profiles[2] && index === 2 ? '038' : '38'}-${prefix}${index + 1}`,
    profile: group.profile,
    size: group.size,
    length,
    asset: group.asset,
  }));
});

try {
  const api = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const reference of references) {
    const url = new URL('/wp-json/rosa/v1/search', baseUrl);
    url.searchParams.set('q', reference.code);
    url.searchParams.set('lang', 'en');
    const response = await api.request.get(url.href);
    assert.ok(response.ok(), `${reference.code} exact search returned ${response.status()}`);
    const matches = (await response.json()).filter((item) => item.matchedSku === reference.code);
    assert.equal(matches.length, 1, `${reference.code} must resolve to the CASPAR parent once`);
    assert.equal(matches[0].name, 'CASPAR Serrated and Fenestrated Jaws');
  }

  const shop = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  const shopResponse = await shop.goto(new URL('/shop/?family=punches', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(shopResponse?.ok(), `Punches Shop category returned ${shopResponse?.status() ?? 'no response'}`);
  const title = shop.locator('.rosa-preview-product__title a').getByText('CASPAR Serrated and Fenestrated Jaws', { exact: true });
  const card = shop.locator('[data-preview-shop-grid] .rosa-preview-product').filter({ has: title });
  assert.equal(await card.count(), 1, 'CASPAR must appear as one logical Shop card');
  for (let pageNumber = 1; pageNumber <= 20 && !(await card.isVisible()); pageNumber++) {
    const nextPage = shop.locator('[data-rosa-page-next]');
    assert.equal(await nextPage.isDisabled(), false, 'CASPAR must be reachable through the Products pagination');
    await nextPage.click();
  }
  assert.equal(await card.isVisible(), true, 'The canonical CASPAR card must become visible on a Products page');
  const cardImage = card.locator('.rosa-preview-product__media img');
  await cardImage.waitFor({ state: 'visible' });
  await cardImage.evaluate((image) => image.decode());
  assert.ok(await cardImage.evaluate((image) => image.naturalWidth > 0 && image.src.includes('punches-caspar-profile-1-size-2x12')),
    'CASPAR card must render its own source-matched product image');
  await card.locator('[data-rosa-quick-add]').click();
  const dialog = shop.locator('[data-rosa-quote-quick-dialog]');
  assert.equal(await dialog.getAttribute('aria-modal'), 'true');
  const quickSelect = dialog.locator('[data-rosa-quick-configuration]');
  const quoteOption = quickSelect.locator('option[data-sku="038-4923"]');
  assert.equal(await quoteOption.count(), 1, 'Quick add must expose the final profile/size/length reference');
  await quickSelect.selectOption(await quoteOption.getAttribute('value'));
  await dialog.locator('[data-rosa-quick-quantity]').fill('2');
  await dialog.locator('[data-rosa-quick-confirm]').click();
  await shop.locator('[data-rosa-quote-review-trigger]').click();
  const quoteLine = shop.locator('[data-rosa-quote-drawer-item]').filter({ hasText: '038-4923' });
  assert.equal(await quoteLine.count(), 1);
  assert.equal((await quoteLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), 'CASPAR Serrated and Fenestrated Jaws');
  assert.equal(await quoteLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '2');
  const quoteConfiguration = (await quoteLine.locator('[data-rosa-quote-item-configuration]').textContent()) ?? '';
  assert.ok(quoteConfiguration.includes('Illustrated profile 3'));
  assert.ok(quoteConfiguration.includes('6x16 mm'));
  assert.ok(quoteConfiguration.includes('18.5 cm'));
  assert.ok(!quoteConfiguration.includes('038-4923'), 'Configuration must not repeat the SKU');

  const detailUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
  detailUrl.searchParams.set('q', '38-4712');
  detailUrl.searchParams.set('lang', 'en');
  const detailMatch = (await (await api.request.get(detailUrl.href)).json()).find((item) => item.matchedSku === '38-4712');
  assert.ok(detailMatch, 'A profile-2, middle-size reference must route to detail');
  const detail = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  const detailResponse = await detail.goto(detailMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(detailResponse?.ok(), `CASPAR Product Detail returned ${detailResponse?.status() ?? 'no response'}`);
  assert.equal((await detail.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'CASPAR Serrated and Fenestrated Jaws');
  const selector = detail.locator('[data-rosa-quote-configuration]');
  assert.equal(await selector.locator('option[data-sku]').count(), 45, 'Detail must expose all 45 configurations, not duplicate product cards');
  for (const group of imageGroups) {
    const option = selector.locator(`option[data-sku="${group.code}"]`);
    assert.equal(await option.count(), 1, `${group.code} must be selectable`);
    const optionText = (await option.textContent()) ?? '';
    assert.ok(optionText.includes(group.profile));
    assert.ok(optionText.includes(group.size));
    const selectedCode = group.code;
    await selector.selectOption(await option.getAttribute('value'));
    assert.equal((await detail.locator('[data-rosa-selected-reference]').textContent())?.trim(), selectedCode);
    await detail.waitForFunction((asset) => {
      const image = document.querySelector('[data-rosa-product-main-image]');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, group.asset);
  }
  const firstOption = selector.locator('option[data-sku="38-4501"]');
  await selector.selectOption(await firstOption.getAttribute('value'));
  await detail.screenshot({ path: '/tmp/rosa-punches-caspar-page13-detail.png', fullPage: true });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicUrl.searchParams.set('q', '38-4512');
  arabicUrl.searchParams.set('lang', 'ar');
  const arabicMatch = (await (await mobile.request.get(arabicUrl.href)).json()).find((item) => item.matchedSku === '38-4512');
  assert.ok(arabicMatch, 'Arabic exact-reference search must resolve the correct CASPAR parent');
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic CASPAR detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  assert.equal((await mobile.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'CASPAR Serrated and Fenestrated Jaws');
  const arabicDimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(arabicDimensions.page <= arabicDimensions.viewport + 1, `Arabic detail must not overflow 390px (${JSON.stringify(arabicDimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-caspar-page13-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all 45 CASPAR references (including leading-zero codes) resolve; fifteen form/size images, Product Detail configuration, Shop quick-add, quote contents, and Arabic 390px RTL pass.\n');
} finally {
  await browser.close();
}
