import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const baseUrl = new URL(process.argv[2] || 'http://localhost:8088/');
const launchOptions = { headless: true };
if (process.env.ROSA_PLAYWRIGHT_NO_SANDBOX === '1') {
  launchOptions.args = ['--no-sandbox', '--disable-setuid-sandbox'];
}
const browser = await chromium.launch(launchOptions);

const groups = [
  { name: 'Yeoman Punch', image: 'punches-yeoman-21-10', codes: [['21-1001', '28.0 cm'], ['21-1002', '35.0 cm'], ['21-1003', '42.0 cm']] },
  { name: 'Yeoman Punch', image: 'punches-yeoman-21-11', codes: [['21-1101', '28.0 cm'], ['21-1102', '35.0 cm'], ['21-1103', '42.0 cm']] },
  { name: 'Yeoman Punch', image: 'punches-yeoman-21-12', codes: [['21-1201', '28.0 cm'], ['21-1202', '35.0 cm'], ['21-1203', '42.0 cm']] },
  { name: 'Yeoman Punch', image: 'punches-yeoman-21-13', codes: [['21-1301', '28.0 cm'], ['21-1302', '35.0 cm'], ['21-1303', '42.0 cm']] },
  { name: 'Yeoman Punch, 360° Turnable', image: 'punches-yeoman-21-14', codes: [['21-1401', '28.0 cm'], ['21-1402', '35.0 cm'], ['21-1403', '40.0 cm']] },
  { name: 'Yeoman Punch, 360° Turnable', image: 'punches-yeoman-21-15', codes: [['21-1501', '28.0 cm'], ['21-1502', '35.0 cm'], ['21-1503', '40.0 cm']] },
  { name: 'Turrel Punch, 360° Turnable', image: 'punches-turrel-21-16', codes: [['21-1601', '28.0 cm'], ['21-1602', '35.0 cm'], ['21-1603', '40.0 cm']] },
  { name: 'Turrel Punch, 360° Turnable', image: 'punches-turrel-21-17', codes: [['21-1701', '28.0 cm'], ['21-1702', '35.0 cm'], ['21-1703', '40.0 cm']] },
];

try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  for (const group of groups) {
    for (const [code, size] of group.codes) {
      const searchUrl = new URL('/wp-json/rosa/v1/search', baseUrl);
      searchUrl.searchParams.set('q', code);
      searchUrl.searchParams.set('lang', 'en');
      const searchResponse = await page.request.get(searchUrl.href);
      assert.ok(searchResponse.ok(), `${code} exact search returned ${searchResponse.status()}`);
      const matches = (await searchResponse.json()).filter((item) => item.matchedSku === code || item.sku === code);
      assert.equal(matches.length, 1, `${code} must resolve to exactly one Yeoman parent/configuration`);
      const match = matches[0];
      assert.equal(match.name, group.name, `${code} must retain its canonical product name`);
      assert.equal(match.matchedSku, code, `${code} must remain the exact matched configuration`);
      assert.equal(new URL(match.url).searchParams.get('rosa_sku'), code, `${code} must carry through to Product Detail`);

      const detailResponse = await page.goto(match.url, { waitUntil: 'load', timeout: 60_000 });
      assert.ok(detailResponse?.ok(), `${code} detail returned ${detailResponse?.status() ?? 'no response'}`);
      assert.equal((await page.locator('.rosa-product-detail__summary h1').textContent())?.trim(), group.name);
      const selector = page.locator('[data-rosa-quote-configuration]');
      const option = selector.locator(`option[data-sku="${code}"]`);
      assert.equal(await option.count(), 1, `${code} must be a selectable WooCommerce size`);
      assert.ok((await option.textContent())?.includes(size), `${code} must show its catalogue length`);
      assert.equal(await option.evaluate((element) => element.selected), true, `${code} must be preselected from exact search`);
      await page.waitForFunction((asset) => {
        const image = document.querySelector('[data-preview-product-gallery] img');
        return image instanceof HTMLImageElement && image.complete && image.naturalWidth > 0 && image.src.includes(asset);
      }, group.image);
    }
  }

  await page.goto(new URL('/ar/product/yeoman/', baseUrl).href, { waitUntil: 'load', timeout: 60_000 });
  assert.equal(await page.locator('html').getAttribute('dir'), 'rtl', 'Arabic Product Detail must remain RTL');
  const dimensions = await page.evaluate(() => ({ client: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth }));
  assert.ok(dimensions.scroll <= dimensions.client + 1, `Arabic Product Detail must not overflow horizontally (${JSON.stringify(dimensions)})`);

  process.stdout.write('PASS: all 24 references on printed pages 1–2 search to the correct Punches group, size and image; Arabic Product Detail remains RTL without overflow.\n');
} finally {
  await browser.close();
}
