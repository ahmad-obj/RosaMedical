import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}

const products = [
  { code: '04-0701', name: 'Sims Scissors, Regular', image: 'scissors-sims-regular', size: '20 cm', direction: 'Straight' },
  { code: '05-0701', name: 'Sims Scissors, Super Cut', image: 'scissors-sims-super-cut', size: '20 cm', direction: 'Straight' },
  { code: '06-0701', name: 'TC Sims Scissors', image: 'scissors-sims-tungsten-carbide', size: '20 cm', direction: 'Straight' },
  { code: '04-1501', name: 'Jameson Scissors, Regular', image: 'scissors-jameson-regular', size: '14.5 cm', direction: 'Straight' },
  { code: '05-1501', name: 'Jameson Scissors, Super Cut', image: 'scissors-jameson-super-cut', size: '14.5 cm', direction: 'Straight' },
  { code: '06-1501', name: 'TC Jameson Scissors', image: 'scissors-jameson-tungsten-carbide', size: '14.5 cm', direction: 'Straight' },
  { code: '04-1502', name: 'Goldman Fox Scissors, Regular', image: 'scissors-goldman-fox-regular', size: '13 cm', direction: 'Straight' },
  { code: '05-1502', name: 'Goldman Fox Scissors, Super Cut', image: 'scissors-goldman-fox-super-cut', size: '13 cm', direction: 'Straight' },
  { code: '04-1601', name: 'Kilner Scissors, Regular', image: 'scissors-kilner-regular', size: '12 cm', direction: 'Straight' },
  { code: '05-1601', name: 'Kilner Scissors, Super Cut', image: 'scissors-kilner-super-cut', size: '12 cm', direction: 'Straight' },
  { code: '06-1601', name: 'TC Kilner Scissors', image: 'scissors-kilner-tungsten-carbide', size: '12 cm', direction: 'Straight' },
  { code: '04-2701', name: 'Kelly Scissors, Regular', image: 'scissors-kelly-regular', size: '16 cm', direction: 'Straight' },
  { code: '05-2701', name: 'Kelly Scissors, Super Cut', image: 'scissors-kelly-super-cut', size: '16 cm', direction: 'Straight' },
  { code: '06-2701', name: 'TC Kelly Scissors', image: 'scissors-kelly-tungsten-carbide', size: '16 cm', direction: 'Straight' },
  { code: '04-3301', name: 'Gorney Scissors, Regular', image: 'scissors-gorney-regular', size: '19 cm', direction: 'Straight' },
  { code: '05-3301', name: 'Gorney Scissors, Super Cut', image: 'scissors-gorney-super-cut', size: '19 cm', direction: 'Straight' },
  { code: '06-3301', name: 'TC Gorney Scissors', image: 'scissors-gorney-tungsten-carbide', size: '19 cm', direction: 'Straight' },
  { code: '04-2901', name: 'Stitch Scissors, Regular', image: 'scissors-stitch-regular', size: '9 cm', simple: false },
  { code: '04-3101', name: 'Bandage Scissors, Regular', image: 'scissors-bandage-regular', size: '14 cm', simple: false },
  { code: '04-3111', name: 'Universal Bandage Scissors', image: 'scissors-universal-bandage', size: '14 cm', simple: false },
  { code: '04-2501', name: 'Braun Stadler Scissors', image: 'scissors-braun-stadler', size: '14.0 cm', simple: false },
  { code: '04-2201', name: 'Ferguson Scissors', image: 'scissors-ferguson', selectedImage: 'scissors-ferguson-right-cvd', size: '18 cm', direction: 'Right CVD', simple: false },
  { code: '04-2202', name: 'Ferguson Scissors', image: 'scissors-ferguson', selectedImage: 'scissors-ferguson-front-cvd', size: '18 cm', direction: 'Front CVD', simple: false },
  { code: '04-2300', name: 'Episiotomy Scissors, Regular', image: 'scissors-episiotomy-regular', size: '18 cm', simple: true },
  { code: '06-2300', name: 'TC Episiotomy Scissors', image: 'scissors-episiotomy-tungsten-carbide', size: '18 cm', simple: true },
  { code: '04-3000', name: 'Wire Cut Scissors, Regular', image: 'scissors-wire-cut-regular', size: '12 cm', simple: true },
  { code: '06-3000', name: 'TC Wire Cut Scissors', image: 'scissors-wire-cut-tungsten-carbide', size: '12 cm', simple: true },
  { code: '04-3010', name: 'Bee Bee Scissors, Regular', image: 'scissors-bee-bee-regular', size: '11 cm', simple: true },
  { code: '06-3010', name: 'TC Bee Bee Scissors', image: 'scissors-bee-bee-tungsten-carbide', size: '11 cm', simple: true },
  { code: '04-3501', name: 'Dean Scissors, Regular', image: 'scissors-dean-regular', size: '15 cm', simple: false },
  { code: '04-3502', name: 'Dean Scissors, Regular', image: 'scissors-dean-regular', size: '17 cm', simple: false },
  { code: '06-3501', name: 'TC Dean Scissors', image: 'scissors-dean-tungsten-carbide', size: '15 cm', simple: false },
  { code: '06-3502', name: 'TC Dean Scissors', image: 'scissors-dean-tungsten-carbide', size: '17 cm', simple: false },
  { code: '04-3600', name: 'Locklin Scissors, Regular', image: 'scissors-locklin-regular', size: '16.5 cm', simple: true },
  { code: '06-3600', name: 'TC Locklin Scissors', image: 'scissors-locklin-tungsten-carbide', size: '16.5 cm', simple: true },
  { code: '04-1800', name: 'Goldman Scissors, Side Curved, Regular', image: 'scissors-goldman-side-curved-regular', size: '11 cm', direction: 'Side Curved', simple: true },
  { code: '06-1800', name: 'TC Goldman Scissors, Side Curved', image: 'scissors-goldman-side-curved-tungsten-carbide', size: '11 cm', direction: 'Side Curved', simple: true },
  { code: '04-1801', name: 'Goldman Scissors, Front Curved, Regular', image: 'scissors-goldman-front-curved-regular', size: '11 cm', direction: 'Front Curved', simple: true },
  { code: '06-1801', name: 'TC Goldman Scissors, Front Curved', image: 'scissors-goldman-front-curved-tungsten-carbide', size: '11 cm', direction: 'Front Curved', simple: true },
  { code: '04-3202', name: 'Heyman Scissors', image: 'scissors-heyman-regular', size: '18 cm', simple: true },
  { code: '05-3202', name: 'Heyman Scissors, Super Cut', image: 'scissors-heyman-super-cut', size: '18 cm', simple: true },
  { code: '06-3202', name: 'TC Heyman Scissors', image: 'scissors-heyman-tungsten-carbide', size: '18 cm', simple: true },
  { code: '04-3203', name: 'Fomon Scissors', image: 'scissors-fomon-regular', size: '14 cm', simple: false },
  { code: '04-3204', name: 'Fomon Scissors', image: 'scissors-fomon-regular', size: '16 cm', simple: false },
  { code: '05-3203', name: 'Fomon Scissors, Super Cut', image: 'scissors-fomon-super-cut', size: '14 cm', simple: false },
  { code: '05-3204', name: 'Fomon Scissors, Super Cut', image: 'scissors-fomon-super-cut', size: '16 cm', simple: false },
  { code: '06-3203', name: 'TC Fomon Scissors', image: 'scissors-fomon-tungsten-carbide', size: '14 cm', simple: false },
  { code: '06-3204', name: 'TC Fomon Scissors', image: 'scissors-fomon-tungsten-carbide', size: '16 cm', simple: false },
  { code: '04-1050', name: 'Iris Ribbon Scissors', image: 'scissors-iris-ribbon-regular', size: '12 cm', direction: 'Straight', simple: false },
  { code: '04-1051', name: 'Iris Ribbon Scissors', image: 'scissors-iris-ribbon-regular', size: '12 cm', direction: 'Curved', simple: false },
  { code: '05-1050', name: 'Iris Ribbon Scissors, Super Cut', image: 'scissors-iris-ribbon-super-cut', size: '12 cm', direction: 'Straight', simple: false },
  { code: '05-1051', name: 'Iris Ribbon Scissors, Super Cut', image: 'scissors-iris-ribbon-super-cut', size: '12 cm', direction: 'Curved', simple: false },
  { code: '04-1060', name: 'Steven Ribbon Scissors', image: 'scissors-steven-ribbon-regular', size: '12 cm', direction: 'Straight', simple: false },
  { code: '04-1061', name: 'Steven Ribbon Scissors', image: 'scissors-steven-ribbon-regular', size: '12 cm', direction: 'Curved', simple: false },
  { code: '05-1060', name: 'Steven Ribbon Scissors, Super Cut', image: 'scissors-steven-ribbon-super-cut', size: '12 cm', direction: 'Straight', simple: false },
  { code: '05-1061', name: 'Steven Ribbon Scissors, Super Cut', image: 'scissors-steven-ribbon-super-cut', size: '12 cm', direction: 'Curved', simple: false },
  { code: '08-0601', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', size: '10 cm', direction: 'Straight', simple: false },
  { code: '08-0611', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', size: '10 cm', direction: 'Curved', simple: false },
  { code: '08-0602', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', size: '12 cm', direction: 'Straight', simple: false },
  { code: '08-0612', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', size: '12 cm', direction: 'Curved', simple: false },
  { code: '08-0601T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', size: '10 cm', direction: 'Straight', simple: false },
  { code: '08-0611T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', size: '10 cm', direction: 'Curved', simple: false },
  { code: '08-0602T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', size: '12 cm', direction: 'Straight', simple: false },
  { code: '08-0612T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', size: '12 cm', direction: 'Curved', simple: false },
  { code: '08-1101', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', selectedImage: 'scissors-micro-scissors-regular-long', size: '15 cm', direction: 'Straight', simple: false },
  { code: '08-1111', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', selectedImage: 'scissors-micro-scissors-regular-long', size: '15 cm', direction: 'Curved', simple: false },
  { code: '08-1102', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', selectedImage: 'scissors-micro-scissors-regular-long', size: '18 cm', direction: 'Straight', simple: false },
  { code: '08-1112', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', selectedImage: 'scissors-micro-scissors-regular-long', size: '18 cm', direction: 'Curved', simple: false },
  { code: '08-1103', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', selectedImage: 'scissors-micro-scissors-regular-long', size: '20 cm', direction: 'Straight', simple: false },
  { code: '08-1113', name: 'Micro Scissors', image: 'scissors-micro-scissors-regular-compact', selectedImage: 'scissors-micro-scissors-regular-long', size: '20 cm', direction: 'Curved', simple: false },
  { code: '08-1101T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', selectedImage: 'scissors-micro-scissors-tungsten-carbide-long', size: '15 cm', direction: 'Straight', simple: false },
  { code: '08-1111T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', selectedImage: 'scissors-micro-scissors-tungsten-carbide-long', size: '15 cm', direction: 'Curved', simple: false },
  { code: '08-1102T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', selectedImage: 'scissors-micro-scissors-tungsten-carbide-long', size: '18 cm', direction: 'Straight', simple: false },
  { code: '08-1112T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', selectedImage: 'scissors-micro-scissors-tungsten-carbide-long', size: '18 cm', direction: 'Curved', simple: false },
  { code: '08-1103T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', selectedImage: 'scissors-micro-scissors-tungsten-carbide-long', size: '20 cm', direction: 'Straight', simple: false },
  { code: '08-1113T', name: 'TC Micro Scissors', image: 'scissors-micro-scissors-tungsten-carbide-compact', selectedImage: 'scissors-micro-scissors-tungsten-carbide-long', size: '20 cm', direction: 'Curved', simple: false },
  { code: '04-3701', name: 'Pottsmith Scissors', image: 'scissors-pottsmith-regular-25-angled', selectedImage: 'scissors-pottsmith-regular-25-angled', direction: '25° Angled', simple: false },
  { code: '04-3702', name: 'Pottsmith Scissors', image: 'scissors-pottsmith-regular-25-angled', selectedImage: 'scissors-pottsmith-regular-45-angled', direction: '45° Angled', simple: false },
  { code: '04-3703', name: 'Pottsmith Scissors', image: 'scissors-pottsmith-regular-25-angled', selectedImage: 'scissors-pottsmith-regular-60-angled', direction: '60° Angled', simple: false },
  { code: '04-3704', name: 'Pottsmith Scissors', image: 'scissors-pottsmith-regular-25-angled', selectedImage: 'scissors-pottsmith-regular-90-angled', direction: '90° Angled', simple: false },
  { code: '04-3705', name: 'Pottsmith Scissors', image: 'scissors-pottsmith-regular-25-angled', selectedImage: 'scissors-pottsmith-regular-120-angled', direction: '120° Angled', simple: false },
  { code: '04-3902', name: 'Pottsmith Scissors', image: 'scissors-pottsmith-regular-25-angled', selectedImage: 'scissors-pottsmith-regular-flat-angled', direction: 'Flat Angled', simple: false },
  { code: '06-3701', name: 'TC Pottsmith Scissors', image: 'scissors-pottsmith-tungsten-carbide-25-angled', selectedImage: 'scissors-pottsmith-tungsten-carbide-25-angled', direction: '25° Angled', simple: false },
  { code: '06-3702', name: 'TC Pottsmith Scissors', image: 'scissors-pottsmith-tungsten-carbide-25-angled', selectedImage: 'scissors-pottsmith-tungsten-carbide-45-angled', direction: '45° Angled', simple: false },
  { code: '06-3703', name: 'TC Pottsmith Scissors', image: 'scissors-pottsmith-tungsten-carbide-25-angled', selectedImage: 'scissors-pottsmith-tungsten-carbide-60-angled', direction: '60° Angled', simple: false },
  { code: '06-3704', name: 'TC Pottsmith Scissors', image: 'scissors-pottsmith-tungsten-carbide-25-angled', selectedImage: 'scissors-pottsmith-tungsten-carbide-90-angled', direction: '90° Angled', simple: false },
  { code: '06-3705', name: 'TC Pottsmith Scissors', image: 'scissors-pottsmith-tungsten-carbide-25-angled', selectedImage: 'scissors-pottsmith-tungsten-carbide-120-angled', direction: '120° Angled', simple: false },
  { code: '06-3902', name: 'TC Pottsmith Scissors', image: 'scissors-pottsmith-tungsten-carbide-25-angled', selectedImage: 'scissors-pottsmith-tungsten-carbide-flat-angled', direction: 'Flat Angled', simple: false },
];

const browser = await chromium.launch(launchOptions);
try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  let quoteTested = false;
  let simpleQuoteTested = false;
  let regularDetailUrl = '';
  let pageFiveDetailUrl = '';
  let pageSixDetailUrl = '';
  let pageSevenDetailUrl = '';
  let pageEightDetailUrl = '';
  let pageEightSimpleQuoteTested = false;
  let pageNineDetailUrl = '';
  let pageNineQuoteTested = false;
  let pageTenDetailUrl = '';
  let pageTenQuoteTested = false;

  for (const product of products) {
    const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
    searchUrl.searchParams.set('q', product.code);
    searchUrl.searchParams.set('lang', 'en');
    const searchResponse = await page.request.get(searchUrl.href);
    assert.ok(searchResponse.ok(), `${product.code} search API returned ${searchResponse.status()}`);
    const results = await searchResponse.json();
    const matches = results.filter((result) => result.name === product.name);
    assert.equal(matches.length, 1, `${product.code} must resolve to one canonical parent, not a duplicate card/result`);
    const match = matches[0];
    assert.ok(match.thumbnail?.includes(product.image), `${product.code} search result must use its source-matched catalogue image`);

    const detailResponse = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
    if (product.code === '04-0701') regularDetailUrl = match.url;
    if (product.code === '04-1601') pageFiveDetailUrl = match.url;
    if (product.code === '04-2901') pageSixDetailUrl = match.url;
    if (product.code === '04-3000') pageSevenDetailUrl = match.url;
    if (product.code === '04-3203') pageEightDetailUrl = match.url;
    if (product.code === '08-0601') pageNineDetailUrl = match.url;
    if (product.code === '04-3701') pageTenDetailUrl = match.url;
    assert.ok(detailResponse?.ok(), `${product.code} Product Detail returned ${detailResponse?.status() ?? 'no response'}`);
    assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), product.name);
    assert.ok((await page.locator('.rosa-product-detail').innerText()).includes(product.code), `${product.code} must be visible on its exact parent detail route`);

    const selector = page.locator('[data-rosa-quote-configuration]');
    if (product.simple) {
      assert.equal(await selector.count(), 0, `${product.code} is a single simple catalogue item and must not show a meaningless selector`);
    } else {
      const option = selector.locator(`option[data-sku="${product.code}"]`);
      assert.equal(await option.count(), 1, `${product.code} must appear as one selectable WooCommerce configuration`);
      const optionText = await option.textContent();
      if (product.size) assert.ok(optionText?.includes(product.size), `${product.code} must show its exact size`);
      if (product.direction) assert.ok(optionText?.includes(product.direction), `${product.code} must show its exact direction/profile`);
      await selector.selectOption(await option.getAttribute('value'));
    }

    const galleryImage = page.locator('[data-preview-product-gallery] img').first();
    await page.waitForFunction(() => {
      const image = document.querySelector('[data-preview-product-gallery] img');
      return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
    });
    assert.ok((await galleryImage.getAttribute('src') || '').includes(product.selectedImage || product.image), `${product.code} selected configuration must keep its source-matched image`);

    if (product.code === '04-2201') {
      await page.screenshot({ path: '/tmp/rosa-scissors-page6-ferguson-detail.png', fullPage: true });
    }

    if (product.code === '04-3000') {
      await page.screenshot({ path: '/tmp/rosa-scissors-page7-wire-cut-detail.png', fullPage: true });
      await page.evaluate(() => window.RosaQuoteBasket?.clear());
      await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
      await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '04-3000'));
      const simpleLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '04-3000'));
      assert.equal(simpleLine.displayTitle, product.name, 'The page-7 simple quote line must preserve the real product title');
      assert.ok(simpleLine.displayImage?.includes(product.image), 'The page-7 simple quote line must preserve its source-matched product image');
      simpleQuoteTested = true;
    }

    if (product.code === '04-3202') {
      await page.screenshot({ path: '/tmp/rosa-scissors-page8-heyman-detail.png', fullPage: true });
      await page.evaluate(() => window.RosaQuoteBasket?.clear());
      await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
      await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '04-3202'));
      const heymanLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '04-3202'));
      assert.equal(heymanLine.displayTitle, product.name, 'The page-8 simple quote line must retain its actual product name');
      assert.ok(heymanLine.displayImage?.includes(product.image), 'The page-8 simple quote line must retain its exact source-matched image');
      pageEightSimpleQuoteTested = true;
    }

    if (product.code === '04-1050') {
      await page.screenshot({ path: '/tmp/rosa-scissors-page9-iris-ribbon-detail.png', fullPage: true });
    }

    if (product.code === '08-0601') {
      await page.screenshot({ path: '/tmp/rosa-scissors-page9-micro-detail.png', fullPage: true });
      await page.evaluate(() => window.RosaQuoteBasket?.clear());
      await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
      await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '08-0601'));
      const microLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '08-0601'));
      assert.equal(microLine.displayTitle, product.name, 'The page-9 configured quote line must retain its actual product name');
      assert.ok(microLine.displayImage?.includes(product.image), 'The page-9 configured quote line must retain its source-matched image');
      pageNineQuoteTested = true;
    }

    if (product.code === '04-3701') {
      await page.screenshot({ path: '/tmp/rosa-scissors-page10-pottsmith-detail.png', fullPage: true });
    }

    if (product.code === '04-3705') {
      await page.evaluate(() => window.RosaQuoteBasket?.clear());
      await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
      await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '04-3705'));
      const pottsmithLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '04-3705'));
      assert.equal(pottsmithLine.displayTitle, product.name, 'The page-10 quote line must retain the actual Pottsmith product name');
      assert.ok(pottsmithLine.displayImage?.includes(product.selectedImage), 'The page-10 quote line must retain the selected angle image');
      pageTenQuoteTested = true;
    }

    if (product.code === '04-2300') {
      await page.evaluate(() => window.RosaQuoteBasket?.clear());
      await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
      await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '04-2300'));
      const simpleLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '04-2300'));
      assert.equal(simpleLine.displayTitle, product.name, 'The simple product quote line must retain its actual product title');
      assert.ok(simpleLine.displayImage?.includes(product.image), 'The simple product quote line must retain its exact image');
      simpleQuoteTested = true;
    }

    if (product.code === '04-0701') {
      const addButton = page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]');
      const reviewTrigger = page.locator('[data-rosa-quote-review-trigger]');
      const [addBox, reviewBox] = await Promise.all([addButton.boundingBox(), reviewTrigger.boundingBox()]);
      assert.ok(addBox && reviewBox, 'The product Add to Quote action and quote-review trigger must both be visible');
      const overlaps = addBox.x < reviewBox.x + reviewBox.width && addBox.x + addBox.width > reviewBox.x
        && addBox.y < reviewBox.y + reviewBox.height && addBox.y + addBox.height > reviewBox.y;
      assert.equal(overlaps, false, `The floating quote-review trigger must not cover Add to Quote (CTA ${JSON.stringify(addBox)}, trigger ${JSON.stringify(reviewBox)})`);
      await page.screenshot({ path: '/tmp/rosa-scissors-page4-product-detail.png', fullPage: true });
      await page.evaluate(() => window.RosaQuoteBasket?.clear());
      await page.locator('[data-preview-product-summary] [data-rosa-add-to-quote]').click();
      await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.some((item) => item.sku === '04-0701'));
      const quoteLine = await page.evaluate(() => window.RosaQuoteBasket.getState().items.find((item) => item.sku === '04-0701'));
      assert.equal(quoteLine.displayTitle, product.name, 'The quote basket must preserve the actual product name');
      assert.ok(quoteLine.displayImage?.includes(product.image), 'The quote basket must preserve the selected product image');
      quoteTested = true;
    }
  }

  const arabicUrl = new URL('/ar/product/sims-scissors-regular/', baseUrl);
  const arabicResponse = await page.goto(arabicUrl.href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicResponse?.ok(), `Arabic Sims Scissors detail returned ${arabicResponse?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic Product Detail must retain RTL layout');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Sims Scissors, Regular');
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
  });
  assert.ok((await page.locator('[data-preview-product-gallery] img').first().getAttribute('src') || '').includes('scissors-sims-regular'));
  const arabicPageFive = await page.goto(new URL('/ar/product/kilner-scissors-regular/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicPageFive?.ok(), `Arabic Scissors printed-page-5 detail returned ${arabicPageFive?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic page-5 Product Detail must retain RTL layout');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Kilner Scissors, Regular');
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
  });
  assert.ok((await page.locator('[data-preview-product-gallery] img').first().getAttribute('src') || '').includes('scissors-kilner-regular'));
  const arabicPageSix = await page.goto(new URL('/ar/product/stitch-scissors-regular/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicPageSix?.ok(), `Arabic Scissors printed-page-6 detail returned ${arabicPageSix?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic page-6 Product Detail must retain RTL layout');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Stitch Scissors, Regular');
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
  });
  assert.ok((await page.locator('[data-preview-product-gallery] img').first().getAttribute('src') || '').includes('scissors-stitch-regular'));
  const arabicPageSeven = await page.goto(new URL('/ar/product/wire-cut-scissors-regular/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicPageSeven?.ok(), `Arabic Scissors printed-page-7 detail returned ${arabicPageSeven?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic page-7 Product Detail must retain RTL layout');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Wire Cut Scissors, Regular');
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
  });
  assert.ok((await page.locator('[data-preview-product-gallery] img').first().getAttribute('src') || '').includes('scissors-wire-cut-regular'));
  const arabicPageEight = await page.goto(new URL('/ar/product/heyman-scissors/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicPageEight?.ok(), `Arabic Scissors printed-page-8 detail returned ${arabicPageEight?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic page-8 Product Detail must retain RTL layout');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Heyman Scissors');
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
  });
  assert.ok((await page.locator('[data-preview-product-gallery] img').first().getAttribute('src') || '').includes('scissors-heyman-regular'));
  const arabicPageNine = await page.goto(new URL('/ar/product/tc-micro-scissors/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicPageNine?.ok(), `Arabic Scissors printed-page-9 detail returned ${arabicPageNine?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic page-9 Product Detail must retain RTL layout');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'TC Micro Scissors');
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
  });
  assert.ok((await page.locator('[data-preview-product-gallery] img').first().getAttribute('src') || '').includes('scissors-micro-scissors-tungsten-carbide-compact'));
  const arabicPageTen = await page.goto(new URL('/ar/product/pottsmith-scissors/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(arabicPageTen?.ok(), `Arabic Scissors printed-page-10 detail returned ${arabicPageTen?.status() ?? 'no response'}`);
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic page-10 Product Detail must retain RTL layout');
  assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), 'Pottsmith Scissors');
  await page.waitForFunction(() => {
    const image = document.querySelector('[data-preview-product-gallery] img');
    return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0;
  });
  assert.ok((await page.locator('[data-preview-product-gallery] img').first().getAttribute('src') || '').includes('scissors-pottsmith-regular-25-angled'));
  assert.ok(quoteTested, 'The representative page-4 item must complete an Add to Quote persistence check');
  assert.ok(simpleQuoteTested, 'The simple Episiotomy item must complete an Add to Quote identity/image check');
  assert.ok(pageEightSimpleQuoteTested, 'The simple Heyman item must complete an Add to Quote identity/image check');
  assert.ok(pageNineQuoteTested, 'The configured Micro Scissors item must complete an Add to Quote identity/image check');
  assert.ok(pageTenQuoteTested, 'The 120-degree Pottsmith item must complete an Add to Quote identity/selected-image check');

  const mobilePage = await browser.newPage({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
  const mobileResponse = await mobilePage.goto(pageTenDetailUrl || pageNineDetailUrl || pageEightDetailUrl || pageSevenDetailUrl || pageSixDetailUrl || pageFiveDetailUrl || regularDetailUrl, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(mobileResponse?.ok(), `Mobile Product Detail returned ${mobileResponse?.status() ?? 'no response'}`);
  const expectedMobileName = pageTenDetailUrl ? 'Pottsmith Scissors' : pageNineDetailUrl ? 'Micro Scissors' : pageEightDetailUrl ? 'Fomon Scissors' : pageSevenDetailUrl ? 'Wire Cut Scissors, Regular' : 'Stitch Scissors, Regular';
  assert.equal((await mobilePage.locator('.rosa-product-detail__summary h1').textContent())?.trim(), expectedMobileName);
  const mobileWidths = await mobilePage.evaluate(() => ({ viewport: document.documentElement.clientWidth, page: document.documentElement.scrollWidth }));
  assert.ok(mobileWidths.page <= mobileWidths.viewport, `Mobile Scissors product detail must not overflow 390px (${JSON.stringify(mobileWidths)})`);
  const mobileAddButton = mobilePage.locator('[data-preview-product-summary] [data-rosa-add-to-quote]');
  await mobileAddButton.scrollIntoViewIfNeeded();
  const [mobileAddBox, mobileReviewBox] = await Promise.all([
    mobileAddButton.boundingBox(),
    mobilePage.locator('[data-rosa-quote-review-trigger]').boundingBox(),
  ]);
  assert.ok(mobileAddBox && mobileReviewBox, 'Mobile Add to Quote and quote-review controls must be visible');
  const mobileOverlap = mobileAddBox.x < mobileReviewBox.x + mobileReviewBox.width && mobileAddBox.x + mobileAddBox.width > mobileReviewBox.x
    && mobileAddBox.y < mobileReviewBox.y + mobileReviewBox.height && mobileAddBox.y + mobileAddBox.height > mobileReviewBox.y;
  assert.equal(mobileOverlap, false, `Mobile quote-review control must not cover Add to Quote (CTA ${JSON.stringify(mobileAddBox)}, trigger ${JSON.stringify(mobileReviewBox)})`);
  await mobilePage.close();

  process.stdout.write('PASS: 88 source-reviewed Scissors references across printed pages 4–10 resolve by exact code with correct configuration/simple-product behavior, source images, quote identity, 390px detail geometry, and Arabic RTL detail\n');
} finally {
  await browser.close();
}
