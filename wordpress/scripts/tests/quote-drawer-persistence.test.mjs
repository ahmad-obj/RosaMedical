import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const browser = await chromium.launch({ headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] });

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await page.goto(new URL('/shop/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await page.evaluate(() => window.RosaQuoteBasket?.clear());
  const card = page.locator('.rosa-shop-products-grid .rosa-preview-product[data-product-type="simple"]').first();
  const title = ((await card.locator('h3').textContent()) || '').trim();
  const sku = ((await card.locator('[data-rosa-quick-add]').getAttribute('data-sku')) || '').trim();
  await card.locator('[data-rosa-quick-add]').click();
  const dialog = page.locator('[data-rosa-quote-quick-dialog]');
  await dialog.locator('[data-rosa-quick-confirm]').click();
  await page.waitForFunction(() => window.RosaQuoteBasket?.getState().items.length === 1);

  await page.goto(new URL('/about/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await page.locator('[data-rosa-quote-review-trigger]').click();
  const line = page.locator('[data-rosa-quote-drawer-item]').first();
  await line.waitFor({ state: 'visible' });
  assert.equal(((await line.locator('[data-rosa-quote-item-title]').textContent()) || '').trim(), title, 'Persisted quote drawer line must recover the real product name after navigation');
  assert.notEqual(((await line.locator('[data-rosa-quote-item-title]').textContent()) || '').trim(), sku, 'Persisted quote drawer must never use SKU as the visible product name when metadata exists');
  assert.equal(await line.locator('[data-rosa-quote-item-configuration]').isHidden(), true, 'Simple persisted quote lines must omit a duplicate configuration row');
  const stored = await page.evaluate(() => JSON.parse(localStorage.getItem('rosa_quote_basket_v1') || '{}').items?.[0]);
  assert.equal(stored?.displayTitle, title, 'Quote persistence must retain non-authoritative display metadata alongside identity');

  const legacyPage = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await legacyPage.goto(new URL('/about/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  const aliases = await legacyPage.evaluate(() => window.RosaQuoteBasketConfig?.legacyAliases || []);
  const roundHandleAlias = aliases.find((alias) => alias?.source?.sku === '18-0644');
  assert.ok(roundHandleAlias, 'The historical 18-0644 quote identity must be published as an exact migration alias');
  await legacyPage.evaluate((alias) => {
    localStorage.setItem('rosa_quote_basket_v1', JSON.stringify({
      version: 1,
      items: [{ ...alias.source, quantity: 4 }],
    }));
  }, roundHandleAlias);
  await legacyPage.reload({ waitUntil: 'load' });
  const migratedLine = await legacyPage.evaluate(() => window.RosaQuoteBasket?.getState().items[0] || null);
  assert.deepEqual(
    { productId: migratedLine?.productId, variationId: migratedLine?.variationId, sku: migratedLine?.sku, quantity: migratedLine?.quantity, title: migratedLine?.displayTitle, configuration: migratedLine?.displayConfiguration },
    { productId: roundHandleAlias.target.productId, variationId: 0, sku: '18-0644', quantity: 4, title: 'Round Scalpel Handle', configuration: undefined },
    'A persisted duplicate-reference line must rehydrate to the canonical parent/name, preserve quantity, and omit a repeated configuration code',
  );
  const storedMigratedLine = await legacyPage.evaluate(() => JSON.parse(localStorage.getItem('rosa_quote_basket_v1') || '{}').items?.[0]);
  assert.equal(storedMigratedLine?.productId, roundHandleAlias.target.productId, 'Legacy identity must be rewritten in storage so later reloads no longer depend on the archived record');
  await legacyPage.locator('[data-rosa-quote-review-trigger]').click();
  const migratedDrawerLine = legacyPage.locator('[data-rosa-quote-drawer-item]').first();
  assert.equal((await migratedDrawerLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), 'Round Scalpel Handle');
  assert.equal((await migratedDrawerLine.locator('[data-rosa-quote-item-configuration]').isHidden()), true);
  assert.equal(await migratedDrawerLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '4');

  const scissorsAlias = aliases.find((alias) => alias?.source?.sku === '04-0131');
  assert.ok(scissorsAlias?.source?.variationId > 0, 'Archived Scissors parent must publish a variation-aware basket migration alias');
  assert.equal(scissorsAlias.target?.variationId, scissorsAlias.source.variationId, 'The reviewed migration preserves the exact variation ID');
  await legacyPage.evaluate((alias) => {
    localStorage.setItem('rosa_quote_basket_v1', JSON.stringify({ version: 1, items: [{ ...alias.source, quantity: 6 }] }));
  }, scissorsAlias);
  await legacyPage.reload({ waitUntil: 'load' });
  const migratedScissorsLine = await legacyPage.evaluate(() => window.RosaQuoteBasket?.getState().items[0] || null);
  assert.deepEqual(
    {
      productId: migratedScissorsLine?.productId,
      variationId: migratedScissorsLine?.variationId,
      sku: migratedScissorsLine?.sku,
      quantity: migratedScissorsLine?.quantity,
      title: migratedScissorsLine?.displayTitle,
      configuration: migratedScissorsLine?.displayConfiguration,
    },
    {
      productId: scissorsAlias.target.productId,
      variationId: scissorsAlias.target.variationId,
      sku: '04-0131',
      quantity: 6,
      title: 'OP Scissors, Regular',
      configuration: scissorsAlias.configuration,
    },
    'A persisted variable quote line from an archived Scissors parent must restore canonical name/configuration and preserve variation identity/quantity',
  );
  assert.ok(migratedScissorsLine.displayConfiguration.includes('12 cm'));
  assert.ok(migratedScissorsLine.displayConfiguration.includes('Curved'));
  assert.ok(migratedScissorsLine.displayConfiguration.includes('Sh/Sh'));
  await legacyPage.locator('[data-rosa-quote-review-trigger]').click();
  const migratedScissorsDrawerLine = legacyPage.locator('[data-rosa-quote-drawer-item]').first();
  assert.equal((await migratedScissorsDrawerLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), 'OP Scissors, Regular');
  assert.equal(await migratedScissorsDrawerLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '6');
  assert.ok((await migratedScissorsDrawerLine.locator('[data-rosa-quote-item-configuration]').textContent())?.includes('Sh/Sh'));

  const metzenbaumAlias = aliases.find((alias) => alias?.source?.sku === '04-1913');
  assert.ok(metzenbaumAlias?.source?.variationId > 0, 'The archived Metzenbaum curved parent must publish a variation-aware basket alias');
  assert.equal(metzenbaumAlias.target?.variationId, metzenbaumAlias.source.variationId, 'Metzenbaum quote migration must preserve the exact variation ID');
  await legacyPage.evaluate((alias) => {
    localStorage.setItem('rosa_quote_basket_v1', JSON.stringify({ version: 1, items: [{ ...alias.source, quantity: 2 }] }));
  }, metzenbaumAlias);
  await legacyPage.reload({ waitUntil: 'load' });
  const migratedMetzenbaumLine = await legacyPage.evaluate(() => window.RosaQuoteBasket?.getState().items[0] || null);
  assert.deepEqual(
    {
      productId: migratedMetzenbaumLine?.productId,
      variationId: migratedMetzenbaumLine?.variationId,
      sku: migratedMetzenbaumLine?.sku,
      quantity: migratedMetzenbaumLine?.quantity,
      title: migratedMetzenbaumLine?.displayTitle,
    },
    {
      productId: metzenbaumAlias.target.productId,
      variationId: metzenbaumAlias.target.variationId,
      sku: '04-1913',
      quantity: 2,
      title: 'Metzenbaum Scissors, Regular',
    },
    'A persisted legacy Metzenbaum line must rehydrate its canonical name and preserve reference, variation identity, and quantity',
  );
  assert.ok(migratedMetzenbaumLine.displayConfiguration.includes('18 cm'));
  assert.ok(migratedMetzenbaumLine.displayConfiguration.includes('Curved'));
  assert.ok(migratedMetzenbaumLine.displayConfiguration.includes('Blunt'));
  await legacyPage.locator('[data-rosa-quote-review-trigger]').click();
  const migratedMetzenbaumDrawerLine = legacyPage.locator('[data-rosa-quote-drawer-item]').first();
  assert.equal((await migratedMetzenbaumDrawerLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), 'Metzenbaum Scissors, Regular');
  assert.equal(await migratedMetzenbaumDrawerLine.locator('[data-rosa-quote-drawer-quantity]').inputValue(), '2');
  assert.ok((await migratedMetzenbaumDrawerLine.locator('[data-rosa-quote-item-configuration]').textContent())?.includes('Blunt'));
  await legacyPage.close();

  const arabicPage = await browser.newPage({ viewport: { width: 390, height: 844 } });
  await arabicPage.goto(new URL('/ar/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  await arabicPage.evaluate(() => window.RosaQuoteBasket?.add({
    productId: 999999,
    variationId: 0,
    sku: 'TEST-001',
    quantity: 2,
    displayTitle: 'ROSA Medical',
    displayConfiguration: 'Rosa Medical',
  }));
  await arabicPage.locator('[data-rosa-quote-review-trigger]').click();
  const arabicDrawerLine = arabicPage.locator('[data-rosa-quote-drawer-item]').filter({ hasText: 'TEST-001' });
  assert.equal((await arabicDrawerLine.locator('[data-rosa-quote-item-title]').textContent())?.trim(), 'روسا الطبية', 'Arabic quote drawer must normalize persisted Latin brand display metadata');
  assert.equal((await arabicDrawerLine.locator('[data-rosa-quote-item-configuration]').textContent())?.trim(), 'التكوين: روسا الطبية', 'Arabic quote configuration display must use the corrected brand spelling');

  await arabicPage.goto(new URL('/ar/quote-request/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  const arabicRequestLine = arabicPage.locator('[data-rosa-quote-request-item]').filter({ hasText: 'TEST-001' });
  assert.equal((await arabicRequestLine.locator('[data-rosa-quote-request-item-title]').textContent())?.trim(), 'روسا الطبية', 'Arabic quote request list must normalize persisted Latin brand display metadata');
  await arabicPage.close();

  process.stdout.write('PASS: quote lines retain names across navigation, normalize Arabic copy, and rehydrate archived simple and configured product identities safely\n');
} finally {
  await browser.close();
}
