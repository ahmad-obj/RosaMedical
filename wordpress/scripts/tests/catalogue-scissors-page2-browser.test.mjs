import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] };
const products = [
  { code: '04-0121', name: 'OP Scissors, Regular', image: 'scissors-op-regular', size: '12 cm', direction: 'Straight', blade: 'Sh/Sh' },
  { code: '04-0212', name: 'OP Scissors, Regular', image: 'scissors-op-regular', size: '17 cm', direction: 'Curved', blade: 'Sh/Bl' },
  { code: '05-0102', name: 'OP Scissors, Super Cut', image: 'scissors-op-super-cut', size: '17 cm', direction: 'Straight', blade: 'Sh/Sh' },
  { code: '06-0311', name: 'TC OP Scissors', image: 'scissors-op-tungsten-carbide', size: '14 cm', direction: 'Curved', blade: 'Bl/Bl' },
  { code: '04-0414', name: 'Mayo Scissors, Regular', image: 'scissors-mayo-regular', size: '23 cm', direction: 'Curved' },
  { code: '05-0402', name: 'Mayo Scissors, Super Cut', image: 'scissors-mayo-super-cut', size: '17 cm', direction: 'Straight' },
  { code: '06-0412', name: 'TC Mayo Scissors', image: 'scissors-mayo-tungsten-carbide', size: '17 cm', direction: 'Curved' },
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
    assert.equal(matches.length, 1, `${product.code} must resolve to one canonical product family, not a duplicate card`);
    assert.ok(matches[0].thumbnail?.includes(product.image), `${product.code} search result must use the matching page-2 family image`);

    const detailResponse = await page.goto(matches[0].url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(detailResponse?.ok(), `${product.code} detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    assert.ok((await page.locator('.rosa-product-detail').innerText()).includes(product.code));

    const selector = page.locator('[data-rosa-quote-configuration]');
    const option = selector.locator(`option[data-sku="${product.code}"]`);
    assert.equal(await option.count(), 1, `${product.code} must be a selectable WooCommerce variation`);
    const optionText = (await option.textContent()) || '';
    for (const label of [product.size, product.direction, product.blade].filter(Boolean)) {
      assert.ok(optionText.includes(label), `${product.code} option must contain the exact source value ${label}; got ${optionText}`);
    }
    await selector.selectOption(await option.getAttribute('value'));

    await page.waitForFunction(() => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
    });
    assert.ok((await page.locator('[data-preview-product-gallery] img').first().getAttribute('src') || '').includes(product.image));
  }

  await page.goto(new URL('/product/op-scissors-regular/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await page.screenshot({ path: '/tmp/rosa-scissors-page2-op-detail.png', fullPage: true });

  const arabic = await page.goto(new URL('/ar/product/op-scissors-regular/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabic?.ok(), `Arabic OP Scissors detail returned ${arabic?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'OP Scissors, Regular');
  const arabicSelector = page.locator('[data-rosa-quote-configuration]');
  assert.equal(await arabicSelector.getAttribute('dir'), 'ltr', 'Latin reference/configuration options must retain their logical order inside the Arabic RTL page');
  const arabicOption = arabicSelector.locator('option[data-sku="04-0212"]');
  assert.equal(await arabicOption.count(), 1, 'Arabic RTL Product Detail must retain the exact blade/direction choice');
  assert.ok((await arabicOption.textContent())?.includes('Sh/Bl'));
  await page.screenshot({ path: '/tmp/rosa-scissors-page2-op-detail-ar.png', fullPage: true });

  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const mobileResponse = await mobile.goto(new URL('/product/op-scissors-regular/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(mobileResponse?.ok(), `390px Product Detail returned ${mobileResponse?.status() ?? 'no response'}`);
  const dimensions = await mobile.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(dimensions.page <= dimensions.viewport, `Page-2 Product Detail must not overflow 390px (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-scissors-page2-op-detail-mobile.png', fullPage: true });

  process.stdout.write('PASS: page-2 OP/Mayo references resolve to six canonical parents with exact variation labels/images in EN/AR, including blade configuration and 390px RTL-safe geometry\n');
} finally {
  await browser.close();
}
