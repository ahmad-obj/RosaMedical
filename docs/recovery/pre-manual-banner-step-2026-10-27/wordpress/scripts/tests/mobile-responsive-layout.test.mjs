import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
const require=createRequire(new URL('../../../apps/web/package.json',import.meta.url));
const {chromium}=require('@playwright/test');
const base=new URL(process.argv[2]||'http://localhost:8088/');
const browser=await chromium.launch({headless:true,executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH||'/usr/bin/chromium'});
const failures=[];let checks=0;
const check=(value,label)=>{checks++;if(!value)failures.push(label);};
const rect=locator=>locator.evaluate(e=>{const r=e.getBoundingClientRect(),s=getComputedStyle(e);return{x:r.x,y:r.y+scrollY,w:r.width,h:r.height,font:parseFloat(s.fontSize),bg:s.backgroundColor};});
async function open(path,width=390){
 const context=await browser.newContext({viewport:{width,height:844},hasTouch:true,isMobile:true,reducedMotion:'reduce'});
 const page=await context.newPage(),response=await page.goto(new URL(path,base).href,{waitUntil:'domcontentloaded'});
 check(response.ok(),path+' response');await page.waitForTimeout(100);return page;
}
async function bounded(page,label){
 const width=page.viewportSize().width,d=await page.evaluate(()=>({inner:innerWidth,client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth}));
 check(d.scroll<=d.client+1&&d.inner<=width+1,label+' viewport expansion '+JSON.stringify(d));
}
try{
 for(const prefix of ['','/ar'])for(const width of [320,390,768,820,1024,1366]){
  let page=await open(prefix+'/',width);
  assert.ok(await page.locator('[data-rosa-quick-add]').count(),'Latest quick-add components missing: wrong baseline');
  assert.equal(await page.locator('.rosa-qty-stepper').count(),0,'Stale inline-stepper cards detected');
  const hero=await rect(page.locator('[data-restored-home-hero]')),brand=await rect(page.locator('.rosa-preview-brand'));
  check(brand.w>=80&&brand.h>=40,prefix+' '+width+' brand must fit');
  if(width<768){
   check(hero.h<=450,prefix+' Home banner height '+hero.h);
   const media=await rect(page.locator('[data-rosa-hero-slide].is-active .rosa-restored-hero__media')),title=await rect(page.locator('.rosa-preview-hero h1'));
   check(media.y+media.h<=title.y+2,'Phone photograph must sit above the text');
   check(await page.locator('[data-rosa-hero-slide].is-active img').evaluate(e=>getComputedStyle(e).objectFit)==='contain','Full banner photograph must be visible');
   const stats=await rect(page.locator('.rosa-preview-who__stats')),featured=await rect(page.locator('.rosa-preview-featured .rosa-preview-section-heading'));
   check(featured.y-stats.y-stats.h<=70,prefix+' excess gap after stats '+(featured.y-stats.y-stats.h));
   const cards=page.locator('.rosa-preview-products--featured .rosa-preview-product'),a=await rect(cards.nth(0)),c=await rect(cards.nth(2));
   if(width>=360)check(Math.abs(a.y-c.y)<2,'Featured grid should fit three cards');
   check(a.h<=315,prefix+' '+width+' featured card too tall '+a.h);
   const footer=await rect(page.locator('.rosa-preview-footer'));check(footer.h<=(width===320?590:520),prefix+' footer height '+footer.h);
  }
  await bounded(page,prefix+' Home '+width);await page.context().close();
  if(![390,820].includes(width))continue;
  for(const route of ['/about/','/contact/','/shop/','/news/','/quote-request/','/product/spurling-punch/']){
   page=await open(prefix+route,width);
   if(route==='/contact/'){
    check((await rect(page.locator('.rosa-preview-contact__social'))).h<=90,'Contact social block too tall');
    for(const icon of await page.locator('.rosa-preview-contact__social-link').all()){
     const r=await rect(icon);check(r.w<=44&&r.h<=44&&r.w>=32,'Social controls should be compact and usable');
    }
    if(width===390){check((await rect(page.locator('.rosa-preview-page-hero'))).h<=180,'Contact banner too tall');check((await rect(page.locator('.rosa-preview-map__panel iframe'))).h<=260,'Phone map too tall');}
   }
   if(route==='/shop/'){
    assert.ok(await page.locator('[data-rosa-catalogue-downloads-open]').count(),'Latest catalogue dialog missing');
    const cards=page.locator('.rosa-shop-products-grid .rosa-preview-product');
    if(width===390)check((await rect(cards.first())).y<=600,'Shop starts too late');
    for(const card of await cards.all().then(es=>es.slice(0,4))){const r=await rect(card),b=await rect(card.locator('[data-rosa-quick-add]'));check(b.x>=r.x-1&&b.x+b.w<=r.x+r.w+1,'Action outside card');}
   }
   if(route==='/news/'){
    const media=page.locator('.rosa-news-feature__media'),m=await rect(media),text=await rect(page.locator('.rosa-news-feature__content'));
    check(m.bg==='rgb(255, 255, 255)','News image needs white background');
    if(width===390)check(m.y+m.h<=text.y+2,'News image should precede summary');
    if(width===820){const feature=page.locator('.rosa-news-feature');await feature.evaluate(e=>{e.querySelector('.rosa-news-feature__media')?.remove();e.classList.remove('has-media');});check((await rect(feature.locator('.rosa-news-feature__content'))).w>=(await rect(feature)).w-2,'No-image feature must fill its width');}
   }
   if(route.includes('/product/')){check((await rect(page.locator('.rosa-product-detail__summary h1'))).y<(width===390?470:420),'Product name too low');check(await page.locator('[data-rosa-product-main-image]').evaluate(e=>getComputedStyle(e).objectFit)==='contain','Whole instrument image');}
   for(const input of await page.locator('main input:not([type=hidden]):not([name=website]):not([type=checkbox]):not([type=radio]),main textarea,main select').all()){if(await input.isVisible())check((await rect(input)).font>=16,'Editable text too small '+route);}
   await bounded(page,prefix+route+width);await page.context().close();
  }
  page=await open(prefix+'/news/sample-catalogue-note-replace-before-launch/',width);
  if(width===390){check(!await page.locator('.rosa-news-sidebar__disclosure').evaluate(e=>e.open),'Phone story picker should start closed');check((await rect(page.locator('[data-rosa-news-item] h1'))).y<340,'Reader headline too low');}
  await bounded(page,'Reader');await page.context().close();
 }
}finally{await browser.close();}
for(const f of failures)console.error('FAIL: '+f);
assert.equal(failures.length,0,failures.length+' latest-site failures');
console.log('PASS: '+checks+' latest-site layout checks');
