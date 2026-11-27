import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
const browser = await chromium.launch(launchOptions);
const route = (path) => new URL(path, baseUrl).href;

function assertNoOverflow(dimensions, label) {
  assert.ok(dimensions.scroll <= dimensions.client + 1, `${label} overflows horizontally: ${dimensions.scroll} > ${dimensions.client}`);
}

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 960 } });
  const response = await page.goto(route('/shop/'), { waitUntil: 'load', timeout: 60_000 });
  assert.ok(response?.ok(), `EN Shop returned HTTP ${response?.status() ?? 'no response'}`);
  assert.equal(await page.locator('[data-rosa-catalogue-downloads]').count(), 1, 'EN Shop must expose one catalogue-download surface');
  assert.equal(await page.locator('[data-rosa-nav-submenu-trigger]').count(), 0, 'Catalogues must no longer be a separate Shop submenu item');
  await page.locator('[data-rosa-catalogue-downloads-open]').click();
  const dialog = page.locator('[data-rosa-catalogue-downloads-dialog] [role="dialog"]');
  await dialog.waitFor({ state: 'visible' });
  const cardCount = await dialog.locator('.rosa-catalogue-downloads__item').count();
  assert.ok(cardCount >= 5, 'EN Shop catalogue dialog must expose the approved families and assigned later families');
  assert.equal(await dialog.locator('.rosa-catalogue-downloads__item-button').count(), cardCount, 'Each assigned family must expose one PDF action');
  assert.equal(await dialog.locator('.rosa-catalogue-downloads__item img').count(), cardCount, 'Each family download item must expose a trusted image/fallback image');
  const zipHref = await dialog.locator('.rosa-catalogue-downloads__all').getAttribute('href');
  assert.ok(zipHref, 'Shop catalogue dialog must expose a ZIP download action');
  assert.match(zipHref, /rosa_download_catalogues_zip/, 'Shop ZIP action must use the trusted catalogue download endpoint');
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('[data-rosa-catalogue-downloads-dialog]').getAttribute('hidden'), '', 'Catalogue dialog must close with Escape');
  assertNoOverflow(await page.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth })), 'EN Shop 1440px');
  await page.close();

  const retired = await browser.newPage({ viewport: { width: 1280, height: 800 } });
  await retired.goto(route('/catalogues/'), { waitUntil: 'load', timeout: 60_000 });
  assert.equal(new URL(retired.url()).pathname, '/shop/', 'Retired Catalogues route must redirect to Shop');
  await retired.close();

  const localized = await browser.newPage({ viewport: { width: 390, height: 844 } });
  const localizedResponse = await localized.goto(route('/ar/shop/'), { waitUntil: 'load', timeout: 60_000 });
  assert.ok(localizedResponse?.ok(), `AR Shop returned HTTP ${localizedResponse?.status() ?? 'no response'}`);
  assert.equal(await localized.locator('html').getAttribute('dir'), 'rtl', 'AR Shop direction mismatch');
  await localized.locator('[data-rosa-catalogue-downloads-open]').click();
  const localizedDialog = localized.locator('[data-rosa-catalogue-downloads-dialog] [role="dialog"]');
  await localizedDialog.waitFor({ state: 'visible' });
  assert.match((await localizedDialog.locator('h2').textContent()) || '', /[\u0600-\u06ff]/, 'AR dialog heading must be Arabic');
  const dialogBox = await localizedDialog.boundingBox();
  assert.ok(dialogBox && dialogBox.width <= 390 && dialogBox.height <= 844, 'AR dialog must remain within the viewport');
  assertNoOverflow(await localized.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth })), 'AR Shop 390px');
  await localized.close();

  process.stdout.write('PASS: integrated bilingual Shop catalogue dialog, downloads, retirement redirect, and responsive geometry\n');
} finally {
  await browser.close();
}
