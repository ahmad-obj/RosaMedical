import assert from 'node:assert/strict';
import fs from 'node:fs';
import { createRequire } from 'node:module';
const require=createRequire(new URL('../../../apps/web/package.json',import.meta.url));
const {chromium}=require(process.env.ROSA_PLAYWRIGHT_MODULE||'@playwright/test');
const base=process.argv[2]||'http://127.0.0.1:18089';
const out='docs/review/mobile-completion-2026-10-28';fs.mkdirSync(out,{recursive:true});
const browser=await chromium.launch({executablePath:process.env.ROSA_CHROMIUM_PATH,args:['--no-sandbox']});
const ctx=await browser.newContext({viewport:{width:390,height:844},isMobile:true,hasTouch:true,reducedMotion:'reduce'});
const page=await ctx.newPage();const failures=[],measurements=[];
async function check(name,fn){try{await fn();console.log('PASS '+name);}catch(e){failures.push(name);console.log('FAIL '+name+': '+e.message);}}
async function load(path){await page.goto(base+path,{waitUntil:'networkidle'});await page.evaluate(()=>document.fonts.ready);}
const measure=()=>page.evaluate(()=>{const box=e=>{if(!e)return null;const r=e.getBoundingClientRect(),s=getComputedStyle(e);return{x:r.x,y:r.y,w:r.width,h:r.height,font:parseFloat(s.fontSize),display:s.display}};const card=document.querySelector('.rosa-preview-products--featured .rosa-preview-product,.rosa-shop-products-grid .rosa-preview-product'),button=card?.querySelector('.rosa-card-quote-btn'),label=button?.querySelector('.rosa-card-quote-btn__text');const br=box(button),lr=box(label);const cards=[...document.querySelectorAll('.rosa-shop-grid-item')].filter(e=>e.getClientRects().length).map(e=>box(e.querySelector('.rosa-preview-product')));let rows={};for(const c of cards)(rows[Math.round(c.y)]??=[]).push(c.h);return{path:location.pathname,width:innerWidth,overflow:document.documentElement.scrollWidth-innerWidth,card:box(card),button:br,label:lr,buttonCenterDelta:br&&lr?Math.abs((lr.x+lr.w/2)-(br.x+br.w/2)):null,hero:box(document.querySelector('[data-restored-home-hero]')),heroDescription:box(document.querySelector('.rosa-preview-hero__copy>p:not(.rosa-preview-eyebrow)')),procurementDescription:box(document.querySelector('.rosa-preview-feature__content>p:not(.rosa-preview-eyebrow)')),footerDescription:box(document.querySelector('.rosa-preview-footer__description')),logo:box(document.querySelector('.rosa-preview-footer__brand-logo')),placeholders:document.querySelectorAll('[data-rosa-logo-placeholder]').length,rowDelta:Math.max(0,...Object.values(rows).map(a=>Math.max(...a)-Math.min(...a))),aboutTotal:[...document.querySelectorAll('.rosa-preview-about-cards__card')].reduce((s,e)=>s+e.getBoundingClientRect().height,0)};});
for(const width of [320,360,390,430,768,834]){
 await page.setViewportSize({width,height:844});
 for(const prefix of ['', '/ar']){
  let home;
  for(const route of ['/','/shop/','/about/']){
   await load(prefix+route);const m=await measure();measurements.push(m);
   await check(`${width} ${prefix+route} layout`,async()=>{
    assert.ok(m.overflow<=1,'page overflows');assert.equal(m.placeholders,0,'logos remain');assert.equal(m.footerDescription?.display,'none');assert.ok(m.logo.w>=145);
    // The owner requested 0.8 × the previous 44px handheld action height on October 29.
    if(m.button){assert.ok(m.button.h>=35.1,'action is too short');assert.ok(m.button.w>=m.card.w-20,'action boundary has shrunk');assert.ok(m.buttonCenterDelta<1,'label is off center');}
    if(route==='/'){home=m;assert.equal(m.heroDescription?.display,'none');assert.equal(m.procurementDescription?.display,'none');assert.ok(m.hero.h>=250&&m.hero.h<=300,'hero height is not about 70%');}
    if(route==='/shop/'){assert.ok(Math.abs(m.card.w-home.card.w)<1,`card widths differ ${m.card.w} vs ${home.card.w}`);assert.ok(m.rowDelta<1,'row heights differ');}
    if(route==='/about/'&&width===390)assert.ok(m.aboutTotal<500,'About section too tall');
   });
   if(route==='/shop/')await check(`${width} ${prefix} menu activation`,async()=>{await page.locator('[data-rosa-preview-menu-trigger]').click();assert.equal(await page.locator('[data-rosa-preview-menu-drawer]').isVisible(),true);await page.locator('[data-rosa-preview-menu-close]').click();});
  }
 }
}
await page.setViewportSize({width:390,height:844});
await load('/');await page.locator('[data-rosa-quick-add]').first().click();await page.locator('[data-rosa-quick-quantity]').fill('2');await page.locator('[data-rosa-quick-confirm]').click();await load('/quote-request/');
await page.locator('[name=name]').fill('Local UI verification');await page.locator('[name=email]').fill('local-ui@example.invalid');
const endpoint=await page.locator('[data-rosa-quote-request-form]').getAttribute('data-rosa-quote-submit-endpoint');let response={accepted:false};let status=503;
await page.route(endpoint,route=>route.fulfill({status,contentType:'application/json',body:JSON.stringify(response)}));
await check('failed submission preserves selection',async()=>{await page.locator('[data-rosa-quote-request-submit]').click();await page.waitForTimeout(200);assert.equal(await page.evaluate(()=>window.RosaQuoteBasket.getState().items.length),1);});
response={accepted:true,email:{sent:true}};status=200;
await check('confirmed submission resets basket and visible count',async()=>{await page.locator('[data-rosa-quote-request-submit]').click();await page.waitForFunction(()=>window.RosaQuoteBasket.getState().items.length===0);assert.equal((await page.locator('[data-rosa-quote-review-count]').textContent()).trim(),'0');});
await page.evaluate(()=>window.RosaQuoteBasket.add({productId:197,variationId:0,sku:'18-0647',quantity:2,displayTitle:'Adjustable Scalpel Handle'}));
response={accepted:true,email:{sent:false},whatsapp:{prepared:true,url:'https://wa.me/000?text=local-only'}};
await check('unconfirmed delivery retains basket until handoff',async()=>{await page.locator('[data-rosa-quote-request-submit]').click();await page.locator('[data-rosa-quote-whatsapp-link]').waitFor({state:'visible'});assert.equal(await page.evaluate(()=>window.RosaQuoteBasket.getState().items.length),1);await page.locator('[data-rosa-quote-whatsapp-link]').evaluate(e=>e.addEventListener('click',event=>event.preventDefault()));await page.locator('[data-rosa-quote-whatsapp-link]').click();assert.equal(await page.evaluate(()=>window.RosaQuoteBasket.getState().items.length),0);});
// Keyboard edits and native controls retain a valid draft boundary.
await load('/shop/');await check('variable product keeps its configured identity',async()=>{
 const button=page.locator('[data-rosa-quick-add][data-product-type=variable]').first();await button.evaluate(e=>e.closest('[data-product-card-wrap]')?.classList.remove('is-hidden'));await button.click();await page.locator('[data-rosa-quick-configuration]').selectOption({index:1});await page.locator('[data-rosa-quick-quantity]').fill('3');await page.locator('[data-rosa-quick-confirm]').click();assert.ok(await page.evaluate(()=>window.RosaQuoteBasket.getState().items.some(x=>x.variationId>0&&x.quantity===3)));
});
// Desktop component dimensions compare against the saved incumbent CSS, not guesswork.
const desktop=await browser.newContext({viewport:{width:1440,height:900},reducedMotion:'reduce'});const dp=await desktop.newPage();
const dimensions=()=>dp.evaluate(()=>{let sel=['[data-restored-home-hero]','.rosa-preview-products--featured .rosa-preview-product','.rosa-preview-products--featured .rosa-card-quote-btn','.rosa-preview-footer__brand-logo'];return sel.map(x=>{let r=document.querySelector(x)?.getBoundingClientRect();return r&&[r.width,r.height]});});
await dp.goto(base+'/');await dp.evaluate(()=>document.fonts.ready);const currentDesktop=await dimensions();
await dp.route('**/wp-content/themes/rosa-medical-child/assets/css/**',async route=>{const rel=new URL(route.request().url()).pathname.split('/assets/css/')[1],file='/tmp/rosa-mobile-qa/theme-before/assets/css/'+rel;if(fs.existsSync(file))return route.fulfill({contentType:'text/css',body:fs.readFileSync(file)});return route.continue();});
await dp.reload({waitUntil:'networkidle'});const incumbentDesktop=await dimensions();
await check('desktop component dimensions preserved',async()=>assert.deepEqual(currentDesktop,incumbentDesktop));
fs.writeFileSync(out+'/verification.json',JSON.stringify({measurements,currentDesktop,incumbentDesktop,failures},null,2));
await desktop.close();await ctx.close();await browser.close();
console.log(`${measurements.length} responsive route cases; ${failures.length} failures`);if(failures.length)process.exitCode=1;
