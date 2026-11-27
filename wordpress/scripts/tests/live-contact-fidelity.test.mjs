import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { settlePageMedia } from '../client-preview-capture.mjs';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true, executablePath: process.env.ROSA_CHROMIUM || undefined };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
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

async function columnCount(locator) {
  const boxes = await locator.evaluateAll((elements) => elements.filter((element) => element.checkVisibility()).map((element) => {
    const rect = element.getBoundingClientRect();
    return { x: Math.round(rect.x), y: Math.round(rect.y) };
  }));
  assert.ok(boxes.length > 0, 'expected visible contact cards');
  const firstRow = Math.min(...boxes.map(({ y }) => y));
  return boxes.filter(({ y }) => Math.abs(y - firstRow) <= 2).length;
}

async function assertLiveContact(page, path, desktop) {
  assert.equal(await page.locator('[data-preview-page-hero]').count(), 1, `${path} must render one Contact hero`);
  assert.equal(await page.locator('[data-preview-contact-layout]').count(), 1, `${path} must render one Contact composition`);

  // The contact surface keeps the integrated two-card conversation/message
  // composition and now adds the requested map directly below the form.
  assert.equal(await page.locator('[data-preview-map-role]').count(), 1, `${path} must render the requested map section below the form`);
  assert.equal(await page.locator('[data-preview-map-role] iframe[data-rosa-map-frame]').count(), 1, `${path} must render one Google Maps frame`);
  assert.equal(await page.locator('.rosa-preview-contact__conversation-card').count(), 1, `${path} must render the live conversation/details card`);
  assert.equal(await page.locator('.rosa-preview-contact__message-card').count(), 1, `${path} must render the live message card`);
  assert.equal(await page.locator('.rosa-preview-contact__channel').count(), 3, `${path} must render three numbered contact channels`);
  assert.equal(
    await columnCount(page.locator('[data-preview-contact-layout] .rosa-preview-contact__card')),
    desktop ? 2 : 1,
    `${path} live Contact card layout mismatch`,
  );

  const heroFraming = await page.locator('[data-preview-page-hero] .rosa-preview-page-hero__media img').evaluate((image) => {
    const style = getComputedStyle(image);
    return {
      src: image.currentSrc || image.src,
      objectFit: style.objectFit,
      objectPosition: style.objectPosition,
      naturalWidth: image.naturalWidth,
    };
  });
  assert.match(heroFraming.src, /about-catalogue-reference-generated\.webp$/i, `${path} Contact hero must use the approved wide catalogue-reference still-life`);
  assert.equal(heroFraming.objectFit, 'cover', `${path} Contact hero image must cover its banner without distortion`);
  assert.match(heroFraming.objectPosition, /^50% 5[0-9]%$/, `${path} Contact hero must use a balanced focal point, got ${heroFraming.objectPosition}`);
  assert.ok(heroFraming.naturalWidth > 0, `${path} Contact hero image must load`);

  const form = page.locator('.rosa-preview-contact-form');
  assert.equal(await form.count(), 1, `${path} must render the message form presentation once`);
  assert.equal(new URL(await form.getAttribute('action')).searchParams.get('action'), 'rosa_submit_contact_request');
  assert.equal(await form.locator('button[type=submit]').count(), 1);
  assert.equal(await form.locator('a[href^="mailto:"]').count(), 0);
  assert.equal(await page.locator('[data-preview-contact-email] a[href^="mailto:"]').count(), 1);
  assert.equal(await page.locator('[data-rosa-inquiry-pending]').count(), 1);

  const documentSize = await page.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(documentSize.scroll <= documentSize.client + 1, `${path} overflows horizontally: ${documentSize.scroll} > ${documentSize.client}`);
}

try {
  for (const viewport of [{ width: 1440, height: 900 }, { width: 1024, height: 768 }, { width: 390, height: 844 }]) {
    const desktop = viewport.width > 768;
    for (const path of ['/contact/', '/ar/contact/']) {
      const page = await load(path, viewport);
      await assertLiveContact(page, path, desktop);
      await page.close();
    }
  }
  process.stdout.write('PASS: Contact EN/AR matches the approved Rosa topology and balanced hero image framing at desktop/tablet/mobile\n');
} finally {
  await browser.close();
}
