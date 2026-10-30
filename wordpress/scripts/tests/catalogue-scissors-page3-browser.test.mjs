import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] };
const products = [
  { code: '04-1901', name: 'Metzenbaum Scissors, Regular', image: 'scissors-metzenbaum-regular-short', size: '11 cm', direction: 'Straight' },
  { code: '04-1913', name: 'Metzenbaum Scissors, Regular', image: 'scissors-metzenbaum-regular-long', size: '18 cm', direction: 'Curved' },
  { code: '05-1909', name: 'Metzenbaum Scissors, Super Cut', image: 'scissors-metzenbaum-super-cut-short', size: '16 cm', direction: 'Straight' },
  { code: '05-1915', name: 'Metzenbaum Scissors, Super Cut', image: 'scissors-metzenbaum-super-cut-long', size: '23 cm', direction: 'Curved' },
  { code: '06-1902', name: 'TC Metzenbaum Scissors', image: 'scissors-metzenbaum-tungsten-carbide-short', size: '14 cm', direction: 'Straight' },
  { code: '06-1914', name: 'TC Metzenbaum Scissors', image: 'scissors-metzenbaum-tungsten-carbide-long', size: '20 cm', direction: 'Curved' },
];

const browser = await chromium.launch(launchOptions);
try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const product of products) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', product.code);
    searchUrl.searchParams.set('lang', 'en');
    const response = await page.request.get(searchUrl.href);
    assert.ok(response.ok(), `${product.code} exact-code search returned ${response.status()}`);
    const matches = (await response.json()).filter((result) => result.name === product.name);
    assert.equal(matches.length, 1, `${product.code} must resolve to one finish-specific canonical product`);

    const detailResponse = await page.goto(matches[0].url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(detailResponse?.ok(), `${product.code} detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);

    const selector = page.locator('[data-rosa-quote-configuration]');
    const option = selector.locator(`option[data-sku="${product.code}"]`);
    assert.equal(await option.count(), 1, `${product.code} must be a selectable WooCommerce configuration`);
    const optionText = (await option.textContent()) || '';
    for (const label of [product.size, product.direction, 'Blunt']) {
      assert.ok(optionText.includes(label), `${product.code} option must show ${label}; received ${optionText}`);
    }
    await selector.selectOption(await option.getAttribute('value'));
    await page.waitForFunction((imageName) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(imageName);
    }, product.image);
  }

  await page.goto(new URL('/product/metzenbaum-scissors-regular/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await page.screenshot({ path: '/tmp/rosa-scissors-page3-metzenbaum-detail.png', fullPage: true });

  const arabic = await page.goto(new URL('/ar/product/metzenbaum-scissors-regular/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabic?.ok(), `Arabic Metzenbaum detail returned ${arabic?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Metzenbaum Scissors, Regular');
  const arabicSelector = page.locator('[data-rosa-quote-configuration]');
  assert.equal(await arabicSelector.getAttribute('dir'), 'ltr', 'Latin reference/configuration options must retain their logical order inside the RTL page');
  const arabicOption = arabicSelector.locator('option[data-sku="04-1913"]');
  assert.equal(await arabicOption.count(), 1);
  assert.ok((await arabicOption.textContent())?.includes('Blunt'));
  await page.screenshot({ path: '/tmp/rosa-scissors-page3-metzenbaum-detail-ar.png', fullPage: true });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const mobileResponse = await mobile.goto(new URL('/product/tc-metzenbaum-scissors/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(mobileResponse?.ok(), `390px Product Detail returned ${mobileResponse?.status() ?? 'no response'}`);
  const mobileSelector = mobile.locator('[data-rosa-quote-configuration]');
  const mobileLongOption = mobileSelector.locator('option[data-sku="06-1914"]');
  await mobileSelector.selectOption(await mobileLongOption.getAttribute('value'));
  await mobile.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes('scissors-metzenbaum-tungsten-carbide-long');
  });
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Page-3 Product Detail must not overflow 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-scissors-page3-metzenbaum-detail-mobile.png', fullPage: true });

  process.stdout.write('PASS: all three page-3 Metzenbaum products resolve from exact references; size, direction, blunt point and short/long images are correct in EN/AR and at 390px.\n');
} finally {
  await browser.close();
}
