import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
const require = createRequire(new URL('../../../apps/web/package.json', import.meta.url));
const { chromium } = require(process.env.ROSA_PLAYWRIGHT_MODULE || '@playwright/test');
const base = process.argv[2] || 'http://127.0.0.1:18089';
const browser = await chromium.launch({headless:true, executablePath:process.env.ROSA_CHROMIUM_PATH, args:['--no-sandbox']});
const ctx = await browser.newContext({viewport:{width:390,height:844},isMobile:true,hasTouch:true,reducedMotion:'reduce'});
const page = await ctx.newPage();
const failures=[];
async function check(name, fn) {try {await fn(); console.log(`PASS ${name}`);} catch(e) {failures.push(name);console.log(`FAIL ${name}: ${e.message}`);}}
const load=async(path)=>{await page.goto(base+path,{waitUntil:'networkidle'});};
await load('/shop/');
await check('menu after filters closes and opens reliably',async()=>{
 await page.locator('[data-rosa-filter-toggle]').click();
 await page.locator('[data-rosa-filter-close]').click();
 await page.locator('[data-rosa-preview-menu-trigger]').click();
 assert.equal(await page.locator('[data-rosa-preview-menu-trigger]').getAttribute('aria-expanded'),'true');
 assert.equal(await page.locator('[data-rosa-preview-menu-drawer] a').count()>=5,true);
 await page.locator('[data-rosa-preview-menu-close]').click();
});
await check('opening menu retires competing shop overlay',async()=>{
 await page.locator('[data-rosa-filter-toggle]').click();
 await page.locator('[data-rosa-preview-menu-trigger]').evaluate(e=>e.click());
 assert.equal(await page.locator('.rosa-shop-sidebar').evaluate(e=>e.classList.contains('is-open')),false);
});
await load('/');
await check('empty basket launcher is discoverable on Home',async()=>{
 assert.equal(await page.locator('[data-rosa-quote-review-trigger]').isVisible(),true);
});
await page.locator('[data-rosa-quick-add]').first().click();
await check('quantity supports empty draft and replacement',async()=>{
 const q=page.locator('[data-rosa-quick-quantity]'); await q.fill('');
 assert.equal(await q.inputValue(),'');
 assert.equal(await page.locator('[data-rosa-quick-confirm]').isDisabled(),true);
 await q.fill('2'); assert.equal(await page.locator('[data-rosa-quick-confirm]').isEnabled(),true);
});
await page.locator('[data-rosa-quick-quantity]').fill('2');
await page.locator('[data-rosa-quick-confirm]').click();
await page.locator('[data-rosa-quote-review-trigger]').click();
await check('drawer renders a selected product image',async()=>{
 assert.equal(await page.locator('[data-rosa-quote-drawer-item] img').count(),1);
});
await page.locator('[data-rosa-quote-drawer-close]').click();
await check('basket reconciles same-origin tab changes',async()=>{
 const second=await ctx.newPage();await second.goto(base+'/');
 await second.evaluate(()=>window.RosaQuoteBasket.clear());
 await page.waitForTimeout(150);
 assert.equal(await page.evaluate(()=>window.RosaQuoteBasket.getState().items.length),0);await second.close();
});
await check('completion removes submitted units and preserves newer additions',async()=>{
 const result=await page.evaluate(()=>{const b=window.RosaQuoteBasket;b.clear();const item={productId:197,variationId:0,sku:'18-0647',quantity:2};b.add(item);const snapshot=b.getState().items;b.add({...item,quantity:1});if(!b.complete)return 'missing';b.complete(snapshot);return b.getState().items[0]?.quantity;});
 assert.equal(result,1);
});
await check('completion preserves a removed and newly reselected product',async()=>{
 const result=await page.evaluate(()=>{const b=window.RosaQuoteBasket;b.clear();const item={productId:197,variationId:0,sku:'18-0647',quantity:2};b.add(item);const snapshot=b.getState().items;b.remove(item);b.add({...item,quantity:1});b.complete(snapshot);return b.getState().items[0]?.quantity;});
 assert.equal(result,1);
});
await ctx.close();await browser.close();
if(failures.length){console.log(`${failures.length} failed`);process.exitCode=1;} else console.log('All behavior checks passed');
