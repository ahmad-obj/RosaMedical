import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] };
const browser = await chromium.launch(launchOptions);

async function load(path, viewport = { width: 1440, height: 900 }) {
  const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
  const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(response?.ok(), `${path} returned HTTP ${response?.status() ?? 'no response'}`);
  await page.waitForTimeout(250);
  return page;
}

async function assertNoOverflow(page, label) {
  const geometry = await page.evaluate(() => ({
    client: document.documentElement.clientWidth,
    scroll: document.documentElement.scrollWidth,
  }));
  assert.ok(geometry.scroll <= geometry.client + 1, `${label} overflows horizontally`);
}

try {
  const page = await load('/shop/');
  await page.evaluate(() => window.RosaQuoteBasket?.clear());

  const cards = page.locator('.rosa-shop-products-grid .rosa-preview-product:not(.rosa-preview-product--family)');
  assert.ok(await cards.count() > 0, 'Shop must expose real product cards');
  assert.equal(await cards.locator('.rosa-qty-stepper, [data-rosa-qty-minus], [data-rosa-qty-plus], input[data-rosa-quote-quantity]').count(), 0, 'Cards must not expose the old quantity stepper');
  assert.equal(await cards.locator('[data-rosa-quick-add]').count(), await cards.count(), 'Every card must expose one quick Add to Quote action');

  const simple = page.locator('.rosa-shop-products-grid .rosa-preview-product[data-product-type="simple"]').first();
  const variable = page.locator('.rosa-shop-products-grid .rosa-preview-product[data-product-type="variable"]').first();
  assert.equal(await simple.count(), 1, 'Shop must expose a simple card for quick selection');
  assert.equal(await variable.count(), 1, 'Shop must expose a variable card for quick selection');

  await simple.locator('[data-rosa-quick-add]').click();
  const dialog = page.locator('[data-rosa-quote-quick-dialog]');
  assert.equal(await dialog.getAttribute('role'), 'dialog', 'Quick selection must use dialog semantics');
  assert.equal(await dialog.getAttribute('aria-modal'), 'true', 'Quick selection must be modal');
  assert.equal(await dialog.locator('[data-rosa-quick-configuration-field]').isHidden(), true, 'Simple products must not show a meaningless configuration selector');
  assert.equal((await dialog.locator('[data-rosa-quick-title]').textContent())?.trim(), (await simple.locator('h3').textContent())?.trim(), 'Dialog must identify the selected product');
  assert.equal(await dialog.locator('[data-rosa-quick-quantity]').count(), 1, 'Dialog must own the simple-product quantity');
  await dialog.locator('[data-rosa-quick-quantity]').fill('2');
  await dialog.locator('[data-rosa-quick-confirm]').click();
  await page.locator('[data-rosa-quote-feedback]').waitFor({ state: 'visible' });
  assert.equal((await page.evaluate(() => window.RosaQuoteBasket.getState().items[0]?.quantity)), 2, 'Dialog quantity must reach the quote basket');

  await variable.locator('[data-rosa-quick-add]').click();
  assert.equal(await dialog.locator('[data-rosa-quick-configuration]').count(), 1, 'Variable products must require an explicit configuration');
  assert.equal(await dialog.locator('[data-rosa-quick-confirm]').isDisabled(), true, 'Variable confirmation must remain disabled until a configuration is selected');
  const configuration = dialog.locator('[data-rosa-quick-configuration]');
  assert.ok(await configuration.locator('option').count() >= 2, 'Variable quick selection must expose real options');
  const selectedOption = configuration.locator('option').nth(1);
  const selectedImage = (await selectedOption.getAttribute('data-image-url')) || '';
  await configuration.selectOption({ index: 1 });
  assert.equal(await dialog.locator('[data-rosa-quick-confirm]').isDisabled(), false, 'Variable confirmation must enable after a valid selection');
  if (selectedImage !== '') {
    assert.equal(await dialog.locator('[data-rosa-quick-media] img').getAttribute('src'), selectedImage, 'Quick selection image must follow the explicit selected variation where its source image exists');
  }
  await dialog.locator('[data-rosa-quick-confirm]').click();
  const state = await page.evaluate(() => window.RosaQuoteBasket.getState());
  assert.equal(state.items.length, 2, 'Simple and variable selections must remain distinct quote lines');
  assert.ok(Number(state.items[1].variationId) > 0, 'Variable quick selection must persist the chosen variation identity');
  if (selectedImage !== '') {
    assert.equal(state.items[1].displayImage, selectedImage, 'Quick selection must persist the selected variation image for the quote request list');
  }

  await page.locator('[data-rosa-quick-add]').first().click();
  await page.keyboard.press('Escape');
  assert.equal(await dialog.isHidden(), true, 'Escape must close quick selection');
  await assertNoOverflow(page, 'Shop quick selection desktop');
  await page.close();

  const arPage = await load('/ar/shop/', { width: 390, height: 844 });
  await arPage.evaluate(() => window.RosaQuoteBasket?.clear());
  await arPage.locator('[data-rosa-quick-add]').first().click();
  assert.ok((await arPage.locator('[data-rosa-quote-quick-dialog]').textContent() || '').match(/[\u0600-\u06ff]/), 'Arabic quick selection must render localized copy');
  await assertNoOverflow(arPage, 'Shop quick selection Arabic mobile');
  await arPage.keyboard.press('Escape');
  await arPage.close();

  process.stdout.write('PASS: Shop cards use accessible quick selection with explicit variable configuration and no card stepper\n');
} finally {
  await browser.close();
}
