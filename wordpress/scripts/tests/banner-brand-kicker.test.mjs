import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const bannerEyebrowSelector = [
  '.rosa-preview-hero__copy > .rosa-preview-eyebrow',
  '.rosa-preview-page-hero > .rosa-preview-rail > .rosa-preview-eyebrow',
  '.rosa-preview-about-feature__content > .rosa-preview-eyebrow',
  '.rosa-live-shop-hero__inner > .rosa-preview-eyebrow',
].join(', ');
const brandOnly = /^(?:rosa(?:\s+medical)?|روسا(?:\s+(?:الطبية|ميديكال))?|روزا(?:\s+(?:الطبية|ميديكال))?)$/iu;

const browser = await chromium.launch({ headless: true });
try {
  for (const [path, direction] of [
    ['/', 'ltr'], ['/about/', 'ltr'], ['/contact/', 'ltr'], ['/shop/', 'ltr'],
    ['/news/', 'ltr'], ['/ar/', 'rtl'], ['/ar/about/', 'rtl'], ['/ar/contact/', 'rtl'], ['/ar/shop/', 'rtl'], ['/ar/news/', 'rtl'],
  ]) {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'domcontentloaded', timeout: 30_000 });
    assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
    assert.equal(await page.locator('html').getAttribute('dir'), direction, `${path} locale direction changed`);
    assert.ok(await page.locator('h1').count() > 0, `${path} should retain its banner headline`);
    const bannerLabels = await page.locator(bannerEyebrowSelector).allTextContents();
    assert.ok(bannerLabels.every((label) => !brandOnly.test(label.trim())), `${path} should not place Rosa/Rosa Medical by itself above banner copy: ${bannerLabels.join(' | ')}`);
    if (path === '/') {
      assert.equal((await page.locator('.rosa-preview-feature .rosa-preview-eyebrow').innerText()).trim().toLocaleLowerCase(), 'procurement support', 'useful non-brand banner eyebrow remains available');
    }
    if (path === '/ar/') {
      assert.equal((await page.locator('.rosa-preview-feature .rosa-preview-eyebrow').innerText()).trim(), 'دعم التوريد', 'useful Arabic non-brand banner eyebrow remains available');
    }
    const hero = page.locator(path.includes('/shop/') ? '.rosa-preview-shop-hero' : '.rosa-preview-hero, .rosa-preview-page-hero').first();
    const heroGeometry = await hero.evaluate((node) => ({
      height: Math.round(node.getBoundingClientRect().height),
      headlineTop: Math.round(node.querySelector('h1')?.getBoundingClientRect().top ?? 0),
      hasVisibleBrandKicker: Array.from(node.querySelectorAll(':scope > .rosa-preview-rail > .rosa-preview-eyebrow, :scope > .rosa-preview-hero__copy > .rosa-preview-eyebrow, :scope > .rosa-live-shop-hero__inner > .rosa-preview-eyebrow')).some((label) => /^(?:rosa(?:\s+medical)?|روسا(?:\s+(?:الطبية|ميديكال))?|روزا(?:\s+(?:الطبية|ميديكال))?)$/iu.test(label.textContent.trim())),
    }));
    assert.ok(heroGeometry.height > 150 && heroGeometry.headlineTop > 0, `${path} banner layout collapsed after removing its brand kicker`);
    assert.equal(heroGeometry.hasVisibleBrandKicker, false, `${path} must not leave a brand-only kicker in the primary banner`);
    await page.close();
  }
  process.stdout.write('PASS: brand-only banner kickers are removed in EN/AR while meaningful labels remain\n');
} finally {
  await browser.close();
}
