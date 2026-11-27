import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const browser = await chromium.launch({ headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] });

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  const response = await page.goto(new URL('/shop/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.ok(response?.ok(), `Shop returned HTTP ${response?.status() ?? 'no response'}`);

  const search = async (query) => page.evaluate(async (value) => {
    const result = await fetch(`/wp-json/rosa/v1/search?q=${encodeURIComponent(value)}&lang=en`);
    return result.json();
  }, query);

  const familyResults = await search('knives');
  assert.ok(familyResults.length >= 4, 'A broad family search must return several useful catalogue matches');
  assert.ok(familyResults.every((item) => item.id > 0 && item.name && item.sku), 'Family results must remain canonical parent products with names and references');

  const exactVariationResults = await search('36-6834');
  const exactVariation = exactVariationResults.find((item) => /Alexander Chisel/i.test(item.name));
  assert.ok(exactVariation, 'An exact variation SKU search must surface its canonical parent product');
  assert.equal(exactVariation.matchedSku, '36-6834', 'An exact variation search must preserve the matched configuration reference instead of replacing it with the parent reference');
  assert.equal(new URL(exactVariation.url).searchParams.get('rosa_sku'), '36-6834', 'Opening an exact variation result must carry its selected code into Product Detail');

  const input = page.locator('#rosa-live-shop-search');
  await input.fill('scissors');
  await page.waitForTimeout(700);
  assert.ok(await page.locator('.rosa-search-autocomplete__item').count() >= 4, 'The visible autocomplete must show multiple best matches when available');
  assert.equal(await page.locator('.rosa-search-autocomplete__all').count(), 1, 'Autocomplete must retain View all results');
  const layering = await page.evaluate(() => {
    const hero = document.querySelector('.rosa-live-shop-hero');
    const dropdown = document.querySelector('.rosa-search-autocomplete');
    if (!(hero instanceof HTMLElement) || !(dropdown instanceof HTMLElement)) return null;
    const heroRect = hero.getBoundingClientRect();
    const dropdownRect = dropdown.getBoundingClientRect();
    return {
      heroOverflow: getComputedStyle(hero).overflow,
      dropdownExtendsPastHero: dropdownRect.bottom > heroRect.bottom,
      dropdownZIndex: Number.parseInt(getComputedStyle(dropdown).zIndex, 10),
    };
  });
  assert.equal(layering?.heroOverflow, 'visible', 'The Shop hero must allow autocomplete to extend into the catalogue area');
  assert.equal(layering?.dropdownExtendsPastHero, true, 'Autocomplete must remain visible below the hero instead of being clipped');
  assert.ok((layering?.dropdownZIndex || 0) > 0, 'Autocomplete must retain a positive stacking level');
  await input.press('ArrowDown');
  assert.equal(await page.locator('.rosa-search-autocomplete__item.is-highlighted').count(), 1, 'Autocomplete must expose a keyboard-highlighted result');
  await input.press('Escape');
  assert.equal(await page.locator('.rosa-search-autocomplete').isHidden(), true, 'Escape must close autocomplete');

  process.stdout.write('PASS: autocomplete discovers family terms, variation references, multiple matches, and View all results\n');
} finally {
  await browser.close();
}
