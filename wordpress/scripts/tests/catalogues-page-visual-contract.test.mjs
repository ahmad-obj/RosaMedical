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
    const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
    await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
    assert.equal(await page.locator('html').getAttribute('dir'), direction, `${path} direction mismatch`);
    assert.equal(await page.locator('link[href*="shop-live-visual-recovery.css"]').count(), 1, `${path} must enqueue Shop visual styling`);
    await page.locator('[data-rosa-catalogue-downloads-open]').click();
    const dialog = page.locator('[data-rosa-catalogue-downloads-dialog] [role="dialog"]');
    assert.equal(await dialog.count(), 1, `${path} must expose one catalogue dialog`);
    const cardCount = await dialog.locator('.rosa-catalogue-downloads__item').count();
    assert.ok(cardCount >= 5, `${path} must expose all assigned family catalogues`);
    assert.equal(await dialog.locator('.rosa-catalogue-downloads__item-media').count(), 0, `${path} must not regress to the old catalogue-card markup`);
    for (const selector of ['.rosa-catalogue-downloads__all', '.rosa-catalogue-downloads__item-button']) {
      const box = await dialog.locator(selector).first().boundingBox();
      assert.ok(box && box.height >= 44, `${path} ${selector} target must remain touch-sized`);
    }
    await page.keyboard.press('Escape');
    await page.close();
  }
  process.stdout.write('PASS: integrated catalogue dialog preserves bilingual visual and touch-target contract\n');
} finally {
  await browser.close();
}
