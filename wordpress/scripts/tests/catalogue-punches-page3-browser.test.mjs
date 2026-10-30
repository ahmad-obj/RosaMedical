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
  { code: '38-2401', name: 'Fahlbusch Micro Scissors', image: 'punches-fahlbusch', size: '16.5 cm', simple: true },
  { code: '38-2410', name: 'Nicola Forceps', image: 'punches-nicola-spoon-shaped', size: '16.5 cm', simple: true },
  { code: '38-2402', name: 'Nicola Forceps Scissors', image: 'punches-nicola-biopsy-straight', size: '16.5 cm', simple: true },
  { code: '038-2420', name: 'Yasargil-Nicola Forceps', image: 'punches-yasargil-nicola', size: '16.5 cm', simple: true },
  { code: '38-2501', name: 'Citelly Laminectomy Punches', image: 'punches-citelly', size: '1.0 mm', simple: false },
  { code: '38-2502', name: 'Citelly Laminectomy Punches', image: 'punches-citelly', size: '2.0 mm', simple: false },
  { code: '38-2503', name: 'Citelly Laminectomy Punches', image: 'punches-citelly', size: '3.0 mm', simple: false },
  { code: '38-2510', name: 'Beyer Laminectomy Punch', image: 'punches-beyer', size: '1.5 mm', simple: true },
];

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const product of products) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', product.code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${product.code} exact search returned ${searchResponse.status()}`);
    const results = await searchResponse.json();
    const match = results.find((item) => item.matchedSku === product.code || item.sku === product.code);
    assert.ok(match, `${product.code} must resolve to one canonical product`);
    assert.equal(match.name, product.name, `${product.code} must retain its printed product name`);
    assert.ok(match.thumbnail?.includes(product.image), `${product.code} search result must use its page-3 image`);

    const detailResponse = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(detailResponse?.ok(), `${product.code} detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    await page.waitForFunction((asset) => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
    }, product.image);

    const selector = page.locator('[data-rosa-quote-configuration]');
    if (product.simple) {
      assert.equal(await selector.count(), 0, `${product.code} is one simple catalogue item`);
    } else {
      const option = selector.locator(`option[data-sku="${product.code}"]`);
      assert.equal(await option.count(), 1, `${product.code} must be selectable as its exact Citelly opening`);
      assert.ok((await option.textContent())?.includes(product.size), `${product.code} must show its printed opening size`);
      assert.equal(await option.evaluate((element) => element.selected), true, `${product.code} should be preselected from exact search`);
    }
    if (product.code === '38-2402') {
      const summary = await page.locator('.rosa-product-detail__summary').innerText();
      assert.doesNotMatch(summary, /\bBiopsy\b/i, 'unprinted “Biopsy” must not leak into the public product details');
      await page.screenshot({ path: '/tmp/rosa-punches-nicola-forceps-scissors-detail.png', fullPage: true });
    }
  }

  const arabicSearch = new URL('/wp-json/rosa/v1/search', baseUrl);
  arabicSearch.searchParams.set('q', '38-2402');
  arabicSearch.searchParams.set('lang', 'ar');
  const arabicResults = await (await page.request.get(arabicSearch.href)).json();
  const arabicMatch = arabicResults.find((item) => item.matchedSku === '38-2402' || item.sku === '38-2402');
  assert.ok(arabicMatch, 'Arabic exact-reference search must resolve the same product');
  const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const arabicResponse = await mobile.goto(arabicMatch.url, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Product Detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await mobile.locator('html').getAttribute('dir'), 'rtl');
  const dimensions = await mobile.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(dimensions.scroll <= dimensions.client + 1, `Arabic 390px detail must not overflow (${JSON.stringify(dimensions)})`);
  await mobile.screenshot({ path: '/tmp/rosa-punches-nicola-forceps-scissors-ar-mobile.png', fullPage: true });

  process.stdout.write('PASS: all eight printed page-3 references resolve with accurate product names, source imagery and sizes; the unprinted “Biopsy” label is gone; Arabic 390px detail remains RTL and overflow-free.\n');
} finally {
  await browser.close();
}
