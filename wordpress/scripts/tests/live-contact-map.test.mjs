import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
const browser = await chromium.launch(launchOptions);

try {
  for (const [path, language, heading] of [
    ['/contact/', 'en', 'Find our Riyadh location'],
    ['/ar/contact/', 'ar', 'موقعنا في الرياض'],
  ]) {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
    const map = page.locator('[data-preview-map-role]');
    assert.equal(await map.count(), 1, `${path} must render one map section`);
    const contactLayoutBox = await page.locator('[data-preview-contact-layout]').boundingBox();
    const mapBox = await map.boundingBox();
    assert.ok(contactLayoutBox && mapBox && mapBox.y >= contactLayoutBox.y + contactLayoutBox.height - 1, `${path} map must appear below the contact form composition`);
    assert.equal((await map.locator('h2').textContent())?.trim(), heading, `${path} map heading mismatch`);
    assert.equal(await map.locator('iframe[data-rosa-map-frame]').count(), 1, `${path} must render one embedded map`);
    const iframe = map.locator('iframe[data-rosa-map-frame]');
    const src = await iframe.getAttribute('src');
    assert.match(src || '', /^https:\/\/www\.google\.com\/maps\/embed\?pb=/i, `${path} must use the Google Maps embed`);
    assert.match(src || '', /!2d46\.7763354!3d24\.641344/i, `${path} map must use the client-provided place coordinates`);
    assert.match(src || '', /Rosa(?:%20|\+)International(?:%20|\+)Trading(?:%20|\+)Co\./i, `${path} map must identify the client’s Google Maps place`);
    assert.equal(
      (await map.locator('.rosa-preview-map__footer .rosa-preview-button').textContent())?.trim(),
      language === 'ar' ? 'فتح في خرائط Google' : 'Open in Google Maps',
      `${path} map action must use the Google Maps provider label`,
    );
    assert.equal(await iframe.getAttribute('title'), language === 'ar' ? 'خريطة موقع روسا الطبية' : 'Rosa Medical location map', `${path} map needs a localized accessible title`);
    assert.ok((await iframe.boundingBox())?.height >= 300, `${path} map must remain a substantial visual section`);
    await iframe.scrollIntoViewIfNeeded();
    await page.waitForTimeout(1800);
    assert.ok(await iframe.evaluate((element) => element.contentWindow !== null), `${path} map iframe must initialize when it enters the viewport`);
    const dimensions = await page.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
    assert.ok(dimensions.scroll <= dimensions.client + 1, `${path} overflows horizontally: ${dimensions.scroll} > ${dimensions.client}`);
    await page.close();
  }
  process.stdout.write('PASS: Contact EN/AR expose the localized Google Maps section below the form\n');
} finally {
  await browser.close();
}
