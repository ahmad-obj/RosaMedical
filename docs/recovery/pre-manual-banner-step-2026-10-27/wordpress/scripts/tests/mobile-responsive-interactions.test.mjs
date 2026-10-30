import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
const require=createRequire(new URL('../../../apps/web/package.json',import.meta.url));
const {chromium}=require('@playwright/test');
const base=new URL(process.argv[2]||'http://localhost:8088/');
const browser=await chromium.launch({headless:true,executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH||'/usr/bin/chromium'});
let checks=0;const failures=[];
const check=(condition,message)=>{checks++;if(!condition)failures.push(message);};
async function swipe(page,x1,y1,x2,y2,cancel=false){
 const cdp=await page.context().newCDPSession(page);await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:x1,y:y1}]});
 for(let i=1;i<=10;i++){await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:x1+(x2-x1)*i/10,y:y1+(y2-y1)*i/10}]});await page.waitForTimeout(25);}
 await cdp.send('Input.dispatchTouchEvent',{type:cancel?'touchCancel':'touchEnd',touchPoints:[]});await page.waitForTimeout(150);await cdp.detach();
}
async function fits(page,locator,label){const r=await locator.boundingBox(),v=page.viewportSize();check(r&&r.x>=-1&&r.y>=-1&&r.x+r.width<=v.width+1&&r.y+r.height<=v.height+1,label+' fits viewport');}
try{
 for(const prefix of ['','/ar']){
  const context=await browser.newContext({viewport:{width:390,height:844},hasTouch:true,isMobile:true,reducedMotion:'reduce'});
  const page=await context.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.route('**/wp-admin/admin-ajax.php*',route=>route.request().method()==='POST'?route.abort():route.continue());
  const load=path=>page.goto(new URL(prefix+path,base).href,{waitUntil:'domcontentloaded'});
  await load('/');
  const hero=page.locator('[data-restored-home-hero]'),active=()=>hero.locator('[data-rosa-hero-slide].is-active').getAttribute('data-slide-index');
  const first=await active();await swipe(page,300,170,80,170);check(await active()!==first,'Touch banner swipe changes slide');
  await swipe(page,280,170,170,170,true);await hero.locator('[data-rosa-hero-dot]').first().tap();check(await active()==='0','Cancelled gesture leaves controls working');
  for(let i=0;i<4;i++){
   await hero.locator('[data-rosa-hero-dot]').nth(i).tap();
   const image=hero.locator('[data-rosa-hero-slide].is-active img');
   await image.evaluate(async e=>{await e.decode();});
   const m=await image.evaluate(e=>({w:e.naturalWidth,h:e.naturalHeight,fit:getComputedStyle(e).objectFit,src:e.currentSrc}));
   check(m.w>m.h&&m.fit==='contain','Banner '+i+' uses complete wide photograph: '+m.src);
  }
  await page.evaluate(()=>scrollTo(0,0));await swipe(page,190,330,190,150);check(await page.evaluate(()=>scrollY)>30,'Vertical gesture scrolls over banner');
  await load('/shop/');
  const search=page.locator('#rosa-live-shop-search');
  await search.fill('scissors');
  const suggestions=page.locator('.rosa-search-autocomplete');
  await suggestions.waitFor({state:'visible'});
  await fits(page,suggestions,'Portrait search suggestions');
  await page.setViewportSize({width:390,height:360});await page.waitForTimeout(180);
  await fits(page,suggestions,'Short visible viewport search suggestions');
  await search.press('ArrowDown');
  check(await suggestions.locator('.is-highlighted').count()===1,'Search keyboard navigation retained');
  await search.press('Escape');check(await suggestions.isHidden(),'Search Escape closes suggestions');
  await page.setViewportSize({width:390,height:844});await load('/shop/');
  const catalogueOpen=page.locator('[data-rosa-catalogue-downloads-open]');assert.equal(await catalogueOpen.count(),1,'Latest catalogue component missing');
  await catalogueOpen.tap();const catalogue=page.locator('.rosa-catalogue-downloads__panel');
  await fits(page,catalogue,'Catalogue dialog');check(await catalogue.locator('a[href]').count()>=5,'All catalogue downloads retained');
  await page.setViewportSize({width:844,height:390});await page.waitForTimeout(100);await fits(page,catalogue,'Landscape catalogue dialog');
  await page.locator('.rosa-catalogue-downloads__close').tap();await page.setViewportSize({width:390,height:844});
  await page.locator('[data-rosa-filter-toggle]').tap();await fits(page,page.locator('[data-rosa-filter-close]'),'Filter close');
  await page.setViewportSize({width:844,height:390});await page.waitForTimeout(100);await fits(page,page.locator('[data-rosa-filter-close]'),'Landscape filter close');
  await page.locator('[data-rosa-filter-close]').tap();await page.setViewportSize({width:390,height:844});
  await load('/shop/');
  await page.locator('[data-rosa-filter-toggle]').tap();
  await page.locator('input[data-filter="family"][value="punches"]').check();
  await page.locator('[data-rosa-filter-close]').tap();
  const ferris=page.locator('[data-rosa-quick-add][data-product-name="Ferris-Smith-Kerrison Punch"]');
  for(let n=0;n<4&&!await ferris.isVisible();n++)await page.locator('[data-rosa-page-next]').tap();
  await ferris.tap();const quick=page.locator('[data-rosa-quote-quick-dialog]');
  await quick.waitFor({state:'visible'});await fits(page,quick.locator('.rosa-preview-quote-quick-dialog__panel'),'Quick-add dialog');
  const select=quick.locator('[data-rosa-quick-configuration]'),count=await select.locator('option').count();
  check(count>=132,'Largest configuration set retained');await select.selectOption({index:count-1});
  const sku=await select.locator('option:checked').getAttribute('data-sku');
  await quick.locator('[data-rosa-quick-quantity]').fill('2');
  await page.setViewportSize({width:844,height:390});await page.waitForTimeout(100);await fits(page,quick.locator('.rosa-preview-quote-quick-dialog__panel'),'Landscape quick add');
  await quick.locator('[data-rosa-quick-confirm]').tap();await page.setViewportSize({width:390,height:844});
  const state=await page.evaluate(()=>window.RosaQuoteBasket.getState());check(state.items.some(x=>x.sku===sku&&x.quantity===2),'Exact configuration and quantity preserved');
  await load('/quote-request/');check(await page.locator('[data-rosa-quote-request-item]').count()===1,'Selected quote line appears in review');
  await page.evaluate(()=>window.RosaQuoteBasket.clear());
  await load('/news/sample-catalogue-note-replace-before-launch/');
  const picker=page.locator('.rosa-news-sidebar__disclosure');check(!await picker.evaluate(e=>e.open),'Phone reader starts compact');
  await picker.locator('summary').tap();check(await picker.evaluate(e=>e.open),'Reader picker opens with touch');
  await picker.locator('summary').focus();await page.keyboard.press('Enter');check(!await picker.evaluate(e=>e.open),'Picker keyboard interaction retained');
  await page.setViewportSize({width:1280,height:900});check(await picker.evaluate(e=>e.open),'Wide reader list visible');
  check(errors.length===0,'No browser script errors: '+errors.join('; '));await context.close();
 }
}finally{await browser.close();}
for(const f of failures)console.error('FAIL: '+f);
assert.equal(failures.length,0,failures.length+' latest interaction failures');console.log('PASS: '+checks+' latest touch and quotation checks');
