import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}

const samples = [
  { code: '04-0800', name: 'Iris Scissors', image: 'scissors-iris-regular-straight' },
  { code: '04-0810', name: 'Iris Scissors', image: 'scissors-iris-regular-curved' },
  { code: '05-0800', name: 'Iris Scissors', image: 'scissors-iris-super-cut-straight' },
  { code: '05-0810', name: 'Iris Scissors', image: 'scissors-iris-super-cut-curved' },
  { code: '06-0800', name: 'Iris Scissors', image: 'scissors-iris-tungsten-carbide-straight' },
  { code: '06-0810', name: 'Iris Scissors', image: 'scissors-iris-tungsten-carbide-curved' },
  { code: '04-0901', name: 'Stevens Scissors', image: 'scissors-stevens-regular-straight' },
  { code: '04-0911', name: 'Stevens Scissors', image: 'scissors-stevens-regular-curved' },
  { code: '05-0901', name: 'Stevens Scissors', image: 'scissors-stevens-super-cut-straight' },
  { code: '05-0911', name: 'Stevens Scissors', image: 'scissors-stevens-super-cut-curved' },
  { code: '06-0901', name: 'Stevens Scissors', image: 'scissors-stevens-tungsten-carbide-straight' },
  { code: '06-0911', name: 'Stevens Scissors', image: 'scissors-stevens-tungsten-carbide-curved' },
  { code: '18-0644', name: 'Round Scalpel Handle', image: 'knives-round-straight' },
  { code: '18-0103', name: 'Scalpel Handle No. 3', image: 'knives-number-3' },
  { code: '19-0503', name: 'Fox Lupus Curettes', image: 'knives-fox-lupus-curettes' },
  { code: '19-0705', name: 'Keyes Dermal Punches', image: 'knives-keyes-dermal-punches' },
  { code: '19-0800', name: 'Keyes Dermal Punch Set', image: 'knives-keyes-dermal-punch-set' },
];

const browser = await chromium.launch(launchOptions);
try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });

  for (const sample of samples) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', sample.code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${sample.code} search returned ${searchResponse.status()}`);
    const results = await searchResponse.json();
    const match = results.find((result) => result.name === sample.name);
    assert.ok(match, `${sample.code} must return a canonical product result`);
    assert.equal(results.filter((result) => result.id === match.id).length, 1, `${sample.code} must not create duplicate public parent results`);
    assert.equal(match.name, sample.name, `${sample.code} must resolve to the source-verified product name`);
    assert.ok(match.thumbnail, `${sample.code} must resolve to a product thumbnail`);

    const detailResponse = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(detailResponse?.ok(), `${sample.code} detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), sample.name);
    assert.ok((await page.locator('.rosa-product-detail').innerText()).includes(sample.code), `${sample.code} search must arrive at a detail page that exposes the exact queried configuration/reference`);
    const configurationCodes = await page.locator('[data-rosa-quote-configuration] option[data-sku]').evaluateAll((options) => options.map((option) => option.dataset.sku));
    if (sample.code !== match.sku) {
      assert.ok(configurationCodes.includes(sample.code), `${sample.code} variation search must expose that exact selectable configuration`);
    }
    const selectedConfiguration = page.locator(`[data-rosa-quote-configuration] option[data-sku="${sample.code}"]`);
    if (await selectedConfiguration.count()) {
      await page.locator('[data-rosa-quote-configuration]').selectOption(await selectedConfiguration.getAttribute('value'));
    }
    const galleryImage = page.locator('[data-preview-product-gallery] img').first();
    assert.ok(await galleryImage.count(), `${sample.code} product detail should render its specific product image`);
    await page.waitForFunction(() => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
    });
    assert.match(await galleryImage.getAttribute('src') || '', new RegExp(sample.image), `${sample.code} must render its source-mapped product image`);

    if (sample.code === '04-0911') {
      await page.evaluate(() => window.RosaQuoteBasket?.clear());
      const quoteButton = page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]');
      assert.equal(await quoteButton.count(), 1, 'A canonical variable product detail must expose one Add to Quote action');
      await quoteButton.click();
      await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '04-0911'));
      const basketLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '04-0911'));
      assert.ok(basketLine, 'The exact selected Stevens configuration must enter the quote basket');
      assert.match(basketLine.displayImage || '', /scissors-stevens-regular-curved/, 'Quote identity must retain the selected configuration image');

      const quoteResponse = await page.goto(new URL('/quote-request/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
      assert.ok(quoteResponse?.ok(), `Quote request route returned ${quoteResponse?.status() ?? 'no response'}`);
      const quoteLine = page.locator('[data-rosa-quote-request-item][data-sku="04-0911"]');
      await quoteLine.waitFor({ state: 'visible' });
      assert.equal((await quoteLine.locator('[data-rosa-quote-request-item-title]').textContent())?.trim(), sample.name, 'Quote request list must show the product name, not only its SKU');
      assert.match(await quoteLine.locator('.rosa-quote-request-item__media img').getAttribute('src') || '', /scissors-stevens-regular-curved/, 'Quote request list must show the selected configuration image');
    }

    if (sample.code === '04-0800' || sample.code === '18-0644') {
      const arabicUrl = new URL(match.url);
      arabicUrl.pathname = arabicUrl.pathname.replace(/^\/product\//, '/ar/product/');
      const arabicResponse = await page.goto(arabicUrl.href, { waitUntil: 'load', timeout: 60_000 });
      assert.ok(arabicResponse?.ok(), `${sample.code} Arabic detail returned ${arabicResponse?.status() ?? 'no response'}`);
      assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', `${sample.code} Arabic route must retain RTL layout`);
      assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), sample.name);
      assert.ok(await page.locator('[data-preview-product-gallery] img').count(), `${sample.code} Arabic detail must retain the verified image`);
    }
  }

  process.stdout.write('PASS: source-corrected Scissors mappings and the 18-0644/No. 3 identities render with verified images on EN and AR product routes\n');
} finally {
  await browser.close();
}
