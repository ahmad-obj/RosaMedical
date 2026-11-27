import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { settlePageMedia } from '../client-preview-capture.mjs';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}
const browser = await chromium.launch(launchOptions);

async function load(path, viewport) {
  const page = await browser.newPage({ viewport, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(response?.ok(), `${path} returned ${response?.status() ?? 'no response'}`);
  await page.evaluate(async () => { if (document.fonts?.ready) await document.fonts.ready; });
  await settlePageMedia(page, { scrollDelayMs: 10 });
  await page.evaluate(() => window.scrollTo(0, 0));
  return page;
}

async function assertNoHorizontalOverflow(page, path) {
  const size = await page.evaluate(() => ({
    client: document.documentElement.clientWidth,
    scroll: document.documentElement.scrollWidth,
  }));
  assert.ok(size.scroll <= size.client + 1, `${path} overflows horizontally: ${size.scroll} > ${size.client}`);
}

async function assertProductImagesFit(page, path) {
  const imageStates = await page.locator('[data-preview-shop-grid] .rosa-preview-product:not(.rosa-preview-product--family) .rosa-preview-product__media > img').evaluateAll((images) => images
    .filter((image) => image.closest('.rosa-preview-product')?.checkVisibility())
    .map((image) => {
    const frame = image.parentElement;
    const imageStyle = getComputedStyle(image);
    const frameStyle = getComputedStyle(frame);
    return {
      objectFit: imageStyle.objectFit,
      transform: imageStyle.transform,
      frameBackground: frameStyle.backgroundColor,
      imageReady: image.complete && image.naturalWidth > 0,
      imageWidth: image.getBoundingClientRect().width,
      imageHeight: image.getBoundingClientRect().height,
      imageRatio: image.getBoundingClientRect().width / image.getBoundingClientRect().height,
      // Responsive srcset density-corrects and rounds naturalWidth/Height.
      sourceRatio: Number(image.getAttribute('width')) / Number(image.getAttribute('height')),
      frameWidth: frame.getBoundingClientRect().width,
      frameHeight: frame.getBoundingClientRect().height,
    };
  }));
  assert.ok(imageStates.length > 0, `${path} must render real product thumbnail images`);
  assert.ok(imageStates.every((item) => item.imageReady), `${path} must load the product thumbnail images`);
  assert.ok(imageStates.every((item) => item.objectFit === 'contain'), `${path} thumbnails must show the complete image without cropping`);
  assert.ok(imageStates.every((item) => item.transform === 'none'), `${path} thumbnails must start at their unzoomed size`);
  assert.ok(imageStates.every((item) => item.frameBackground === 'rgb(255, 255, 255)'), `${path} image frame must blend with the white product-photo background`);
  assert.ok(imageStates.every((item) => item.frameWidth > 0 && item.frameHeight > 0), `${path} image frame must have visible dimensions`);
  assert.ok(imageStates.every((item) => item.imageWidth <= item.frameWidth + 1 && item.imageHeight <= item.frameHeight + 1), `${path} each image must fit within both frame dimensions before hover`);
  assert.ok(imageStates.every((item) => Math.abs(item.imageRatio / item.sourceRatio - 1) < 0.02), `${path} each image must retain its source aspect ratio while fitting the frame`);
  const firstImage = page.locator('[data-preview-shop-grid] .rosa-preview-product:not(.rosa-preview-product--family) .rosa-preview-product__media > img').first();
  await page.emulateMedia({ reducedMotion: 'no-preference' });
  await firstImage.hover();
  await page.waitForFunction((image) => Math.abs(new DOMMatrixReadOnly(getComputedStyle(image).transform).a - 1.05) < 0.01, await firstImage.elementHandle(), { timeout: 2_000 });
  const hoverScale = await firstImage.evaluate((image) => new DOMMatrixReadOnly(getComputedStyle(image).transform).a);
  assert.ok(Math.abs(hoverScale - 1.05) < 0.01, `${path} product thumbnails must retain the 1.05 hover zoom`);
}

async function assertLiveShop(page, path, locale) {
  assert.equal(await page.locator('[data-preview-shop-hero]').count(), 1, `${path} must render one Shop hero`);
  assert.equal(await page.locator('[data-preview-shop-grid]').count(), 1, `${path} must render one catalogue grid`);

  const heroTitle = (await page.locator('[data-preview-shop-hero] h1').textContent())?.trim() || '';
  if (locale === 'en') {
    assert.equal(heroTitle, 'Products', `${path} must use the approved Products hero title`);
  } else {
    assert.notEqual(heroTitle, 'المنتجات', `${path} must not use the obsolete generic Shop hero title`);
  }

  const visibleCards = await page.locator('[data-preview-shop-grid] .rosa-preview-product').evaluateAll((elements) =>
    elements.filter((element) => element.checkVisibility()).length,
  );
  assert.ok(visibleCards >= 5, `${path} must expose the populated multi-family catalogue; found ${visibleCards} visible cards`);

  assert.equal(await page.locator('[data-preview-shop-workflow]').count(), 0, `${path} must not reintroduce the removed workflow filler section`);
  assert.equal(await page.locator('[data-preview-shop-support]').count(), 0, `${path} must not reintroduce the removed support filler section`);
  assert.equal(await page.locator('[data-preview-shop-families]').count(), 0, `${path} must not render the removed Instrument Families navigation section`);
  assert.equal(await page.locator('[data-rosa-shop-pagination]').count(), 1, `${path} must expose catalogue pagination controls`);
  assert.ok(await page.locator('[data-rosa-page-pages] button').count() >= 1, `${path} must render a current page button`);
  assert.ok(visibleCards <= 16, `${path} must show no more than 16 cards per page; found ${visibleCards}`);
  await assertProductImagesFit(page, path);
  assert.equal(await page.locator('.rosa-preview-prefooter').count(), 0, `${path} must not render the retired shared quotation prefooter`);
  assert.equal(await page.locator('[data-preview-contact-cta]').count(), 0, `${path} must not render the retired footer CTA wrapper`);
  assert.equal(await page.locator('[data-preview-shop-hero] .rosa-live-shop-hero__media img').count(), 1, `${path} must render a trusted responsive hero image`);

  await assertNoHorizontalOverflow(page, path);
}

try {
  for (const viewport of [
    { width: 1440, height: 900 },
    { width: 1024, height: 768 },
    { width: 390, height: 844 },
  ]) {
    for (const [path, locale] of [['/shop/', 'en'], ['/ar/shop/', 'ar']]) {
      const page = await load(path, viewport);
      await assertLiveShop(page, path, locale);
      await page.close();
    }
  }
  process.stdout.write('PASS: Shop EN/AR preserves the live catalogue, removes obsolete filler sections, and remains responsive\n');
} finally {
  await browser.close();
}
