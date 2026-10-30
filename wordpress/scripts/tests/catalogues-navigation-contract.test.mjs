import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
const browser = await chromium.launch(launchOptions);

try {
  for (const [path, direction] of [['/shop/', 'ltr'], ['/ar/shop/', 'rtl']]) {
    const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });
    await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.equal(await page.locator('html').getAttribute('dir'), direction, `${path} direction mismatch`);
    assert.equal(await page.locator('[data-rosa-nav-submenu-trigger]').count(), 0, `${path} must not expose a retired Catalogues submenu trigger`);
    assert.equal(await page.locator('[data-rosa-nav-submenu]').count(), 0, `${path} must not expose a retired Catalogues submenu`);
    const products = page.locator('.rosa-preview-nav__item--shop > .rosa-preview-nav__link-row > a');
    assert.equal(await products.count(), 1, `${path} must expose one Products navigation link`);
    assert.match((await products.textContent()) || '', direction === 'rtl' ? /المنتجات/ : /Products/);
    await page.close();
  }
  process.stdout.write('PASS: Products navigation no longer exposes a separate Catalogues page or submenu\n');
} finally {
  await browser.close();
}
