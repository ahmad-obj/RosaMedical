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
const route = (path) => new URL(path, baseUrl).href;

async function load(path, viewport) {
  const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  page.on('console', (message) => {
    if (message.type() === 'error') errors.push(message.text());
  });
  const response = await page.goto(route(path), { waitUntil: 'load', timeout: 60_000 });
  assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
  await settlePageMedia(page, { scrollDelayMs: 10 });
  assert.deepEqual(errors, [], `${path} emitted browser errors`);
  return page;
}

async function text(page, selector) {
  return ((await page.locator(selector).first().textContent()) || '').trim();
}

async function assertNoOverflow(page, label) {
  const { client, scroll } = await page.evaluate(() => ({
    client: document.documentElement.clientWidth,
    scroll: document.documentElement.scrollWidth,
  }));
  assert.ok(scroll <= client + 1, `${label} has horizontal overflow: ${scroll} > ${client}`);
}

try {
  for (const [path, expectedLanguage, expectedCurrent] of [
    ['/', 'العربية', 'Home'],
    ['/about/', 'العربية', 'About us'],
    ['/ar/', 'English', 'الرئيسية'],
    ['/ar/about/', 'English', 'من نحن'],
    ['/shop/', 'العربية', 'Products'],
    ['/contact/', 'العربية', 'Contact us'],
    ['/quote-request/', 'العربية', null],
    ['/ar/shop/', 'English', 'المنتجات'],
    ['/ar/contact/', 'English', 'اتصل بنا'],
    ['/ar/quote-request/', 'English', null],
  ]) {
    const page = await load(path, { width: 1440, height: 900 });
    assert.equal(await page.locator('[data-rosa-quote-count]').count(), 0, `${path} must not duplicate quote state in the header`);
    assert.equal(await text(page, '.rosa-preview-language'), expectedLanguage, `${path} language pairing changed`);
    assert.equal(await page.locator('.rosa-preview-language').evaluate((element) => getComputedStyle(element).backgroundColor), 'rgba(0, 0, 0, 0)', `${path} language switch must remain text-oriented`);
    assert.deepEqual(await page.locator('.rosa-preview-language').evaluate((element) => {
      const control = getComputedStyle(element);
      const body = getComputedStyle(document.body);
      return { family: control.fontFamily, weight: control.fontWeight, tracking: control.letterSpacing, bodyFamily: body.fontFamily, bodyWeight: body.fontWeight };
    }), await page.locator('.rosa-preview-language').evaluate((element) => {
      const body = getComputedStyle(document.body);
      return { family: body.fontFamily, weight: '500', tracking: 'normal', bodyFamily: body.fontFamily, bodyWeight: body.fontWeight };
    }), `${path} language switch must use the site's local typeface with a medium weight, not stretched tracking`);
    const current = page.locator('.rosa-preview-nav a[aria-current="page"]');
    if (expectedCurrent === null) {
      assert.equal(await current.count(), 0, `${path} quotation workflow must not masquerade as a primary nav page`);
    } else {
      assert.equal(await current.count(), 1, `${path} must expose exactly one semantic current navigation item`);
      assert.equal(await text(page, '.rosa-preview-nav a[aria-current="page"]'), expectedCurrent, `${path} highlights the wrong navigation item`);
    }
    const quoteLink = page.locator('.rosa-preview-header-action--inquiry');
    assert.equal(await quoteLink.locator('svg').count(), 1, `${path} quote control must retain a vector cart treatment`);
    assert.match((await quoteLink.getAttribute('aria-label')) || (await text(page, '.rosa-preview-header-action--inquiry')), /quote|عرض سعر/i, `${path} quote control needs a quotation-first accessible name`);
    const reviewTrigger = page.locator('[data-rosa-quote-review-trigger]');
    assert.equal(await reviewTrigger.evaluate((element) => getComputedStyle(element).backgroundColor), 'rgb(224, 8, 21)', `${path} floating quote review needs a readable Rosa-red default state`);
    assert.equal(await reviewTrigger.evaluate((element) => getComputedStyle(element).color), 'rgb(255, 255, 255)', `${path} floating quote review needs readable white default text`);
    await assertNoOverflow(page, `${path} desktop`);
    await page.close();
  }

  for (const [path, expectedStats] of [
    ['/', ['1000+', '10K+', '8+']],
    ['/about/', ['1000+', '10K+', '8+']],
    ['/ar/', ['1000+', '10K+', '8+']],
    ['/ar/about/', ['1000+', '10K+', '8+']],
  ]) {
    const page = await load(path, { width: 1440, height: 900 });
    const stats = page.locator(path.includes('about') ? '[data-preview-stats] strong' : '[data-home-section="who"] .rosa-preview-who__stats strong');
    assert.deepEqual(await stats.allTextContents(), expectedStats, `${path} must publish the confirmed Rosa business metrics`);
    await page.close();
  }

  for (const path of ['/', '/ar/']) {
    const page = await load(path, { width: 1440, height: 900 });
    assert.equal(await page.locator('[data-home-section="latest"], [data-home-section="evidence"]').count(), 0, `${path} retains retired Home filler sections`);
    assert.equal(await page.locator('.rosa-preview-proof [data-rosa-logo-placeholder]').count(), 5, `${path} needs neutral future-logo placeholders instead of family names`);
    const products = page.locator('.rosa-preview-products--featured .rosa-preview-product:not(.rosa-preview-product--family)');
    assert.ok(await products.count() > 0, `${path} must expose real Featured Products`);
    const featuredImages = products.locator('.rosa-preview-product__media img');
    assert.equal(await featuredImages.count(), await products.count(), `${path} Featured Products must use the product image source of truth`);
    const broken = await featuredImages.evaluateAll((images) => images.filter((image) => !image.complete || image.naturalWidth === 0).length);
    assert.equal(broken, 0, `${path} Featured Product image failed to render`);
    await assertNoOverflow(page, `${path} home desktop`);
    await page.close();
  }

  for (const path of ['/about/', '/ar/about/']) {
    const page = await load(path, { width: 1440, height: 900 });
    const cards = page.locator('.rosa-preview-about-cards__card');
    assert.equal(await cards.count(), 3, `${path} must retain three company information cards`);
    assert.equal(await cards.locator('.rosa-preview-about-cards__media').count(), 3, `${path} each About card needs a coherent media area`);
    assert.equal(await cards.locator('.rosa-preview-about-cards__media img').count(), 3, `${path} every About card media area must render its intended image`);
    assert.equal(await cards.locator('.rosa-preview-text-link').count(), 0, `${path} must not keep redundant navigation CTAs on company cards`);
    assert.equal(await cards.locator('.rosa-preview-about-cards__card--accent').count(), 0, `${path} must not single out the third About card with an unrelated accent treatment`);
    const evidenceCards = page.locator('.rosa-preview-about-evidence__cards article');
    assert.equal(await evidenceCards.count(), 3, `${path} must retain three evidence points`);
    for (const card of await evidenceCards.all()) {
      assert.ok((await card.locator('h3').textContent() || '').trim().length > 0, `${path} evidence point is missing its title`);
      assert.ok((await card.locator('p').textContent() || '').trim().length > 0, `${path} evidence point is missing its supporting explanation`);
    }
    await assertNoOverflow(page, `${path} about desktop`);
    await page.close();
  }

  {
    const page = await load('/', { width: 1440, height: 900 });
    const firstBenefit = page.locator('.rosa-preview-benefits article').first();
    const icon = await firstBenefit.locator('.rosa-preview-benefit-icon').boundingBox();
    const heading = await firstBenefit.locator('h3').boundingBox();
    assert.ok(icon && heading && icon.y + icon.height <= heading.y + 1, 'Featured support cards must place their icon above the heading, matching the approved vertical hierarchy');
    const article = await firstBenefit.boundingBox();
    assert.ok(icon && article && Math.abs((icon.x + icon.width / 2) - (article.x + article.width / 2)) <= 2, 'Featured support icons must be centered over their text block');
    assert.equal(await firstBenefit.evaluate((element) => getComputedStyle(element).textAlign), 'center', 'Featured support copy must be center aligned with its icon');
    assert.ok((icon?.width || 0) >= 46, 'Featured support icons need a little more visual weight');
    assert.ok(Number.parseFloat(await firstBenefit.locator('h3').evaluate((element) => getComputedStyle(element).fontSize)) >= 16, 'Featured support headings need a little more size');
    assert.ok(Number.parseFloat(await firstBenefit.locator('p').evaluate((element) => getComputedStyle(element).fontSize)) >= 12.8, 'Featured support descriptions need a little more size');
    await page.close();
  }

  {
    const page = await load('/', { width: 1440, height: 900 });
    const intro = await page.locator('[data-home-section="why"] .rosa-preview-why__intro').boundingBox();
    const cards = await page.locator('[data-home-section="why"] .rosa-preview-why__cards').boundingBox();
    assert.ok(intro && cards && Math.abs(intro.height - cards.height) <= 2, 'Home support copy and its three-item stack must share a deliberate vertical alignment');
    await page.close();
  }

  {
    const page = await load('/ar/', { width: 390, height: 844 });
    const section = await page.locator('[data-home-section="featured"]').boundingBox();
    const benefits = await page.locator('.rosa-preview-benefits').boundingBox();
    assert.ok(section && benefits && benefits.y + benefits.height <= section.y + section.height + 1, 'Mobile Featured Products must contain its support panel rather than clipping it below the next section');
    await page.close();
  }

  for (const [path, width] of [
    ['/', 1024], ['/ar/', 1024], ['/about/', 768], ['/ar/about/', 768],
    ['/', 390], ['/about/', 390], ['/ar/', 431], ['/ar/about/', 431],
  ]) {
    const page = await load(path, { width, height: 932 });
    await assertNoOverflow(page, `${path} ${width}px`);
    await page.close();
  }

  process.stdout.write('PASS: Batch 1 shell, Home and About finalization behavior is present in EN/AR at desktop and mobile widths\n');
} finally {
  await browser.close();
}
