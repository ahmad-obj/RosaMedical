import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import {mkdtemp,rm} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const require=createRequire(new URL('../../../apps/web/package.json',import.meta.url));
const {chromium}=require('@playwright/test');
const base=new URL(process.argv[2]||'http://localhost:8088/');
const profile=await mkdtemp(join(tmpdir(),'rosa-native-zoom-'));
const context=await chromium.launchPersistentContext(profile,{headless:true,viewport:null,hasTouch:true,executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH||'/usr/bin/chromium',args:['--window-size=780,1000']});
const failures=[];let checks=0;
const check=(v,m)=>{checks++;if(!v)failures.push(m);};
try{
 const settings=await context.newPage();await settings.goto('chrome://settings/appearance');
 await settings.evaluate(()=>new Promise(resolve=>chrome.settingsPrivate.setDefaultZoom(2,resolve)));
 const page=await context.newPage();
 for(const path of ['/','/ar/','/about/','/contact/','/shop/','/ar/shop/','/news/','/quote-request/','/product/spurling-punch/']){
  await page.goto(new URL(path,base).href,{waitUntil:'domcontentloaded'});
  const m=await page.evaluate(()=>({w:innerWidth,client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,dpr:devicePixelRatio}));
  check(Math.abs(m.w-390)<3&&m.dpr===2,'Native 200% browser zoom must actually be active');
  check(m.scroll<=m.client+1,path+' must reflow at native 200% zoom');
 }
 // Separate stress case: enlarged text with the original CSS viewport retained.
 await context.close();
 const browser=await chromium.launch({headless:true,executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH||'/usr/bin/chromium'});
 for(const path of ['/','/ar/','/shop/','/ar/shop/','/news/','/ar/news/','/contact/','/quote-request/']){
  const page=await browser.newPage({viewport:{width:390,height:844},hasTouch:true,isMobile:true,reducedMotion:'reduce'});
  await page.goto(new URL(path,base).href,{waitUntil:'domcontentloaded'});
  await page.evaluate(()=>{
   const title=document.querySelector('.rosa-preview-product__title');
   if(title)title.textContent='Long bilingual instrument configuration تكوين أداة جراحية طويل';
   const reference=document.querySelector('.rosa-preview-product__sku');
   if(reference)reference.textContent='REF-2026-LONG-CONFIGURATION-1234567890';
   const nodes=[...document.querySelectorAll('body *')].filter(e=>e instanceof HTMLElement&&e.getBoundingClientRect().height>0);
   const sizes=nodes.map(e=>parseFloat(getComputedStyle(e).fontSize));
   nodes.forEach((e,i)=>e.style.setProperty('font-size',sizes[i]*2+'px','important'));
  });
  const result=await page.evaluate(()=>({w:innerWidth,client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,clipped:[...document.querySelectorAll('h1,.rosa-preview-product__title,.rosa-card-quote-btn')].filter(e=>{const r=e.getBoundingClientRect();return r.width>0&&r.height>0&&(e.scrollWidth>e.clientWidth+3||e.scrollHeight>e.clientHeight+3);}).map(e=>e.innerText.slice(0,60))}));
  check(result.w<=391&&result.scroll<=result.client+1,path+' doubled-text viewport expansion '+JSON.stringify(result));
  check(result.clipped.length===0,path+' doubled-text clipping '+result.clipped.slice(0,3).join('; '));
  await page.close();
 }
 for(const prefix of ['','/ar'])for(const width of [320,390])for(const kind of ['catalogue','quick']){
  const page=await browser.newPage({viewport:{width,height:568},hasTouch:true,isMobile:true,reducedMotion:'reduce'});
  await page.goto(new URL(prefix+'/shop/',base).href,{waitUntil:'domcontentloaded'});
  await page.locator(kind==='catalogue'?'[data-rosa-catalogue-downloads-open]':'[data-rosa-quick-add]:visible').first().tap();
  const panel=page.locator(kind==='catalogue'?'.rosa-catalogue-downloads__panel':'.rosa-preview-quote-quick-dialog__panel');
  await panel.evaluate(root=>{
   const nodes=[root,...root.querySelectorAll('*')].filter(e=>e instanceof HTMLElement&&e.getBoundingClientRect().height>0);
   const sizes=nodes.map(e=>parseFloat(getComputedStyle(e).fontSize));
   nodes.forEach((e,i)=>e.style.setProperty('font-size',sizes[i]*2+'px','important'));
  });
  await page.waitForTimeout(180);
  const m=await panel.evaluate(e=>({scroll:e.scrollWidth,client:e.clientWidth,clipped:[...e.querySelectorAll('h2,h3,.rosa-catalogue-downloads__item-button,.rosa-preview-quote-quick-dialog__confirm')].filter(n=>n.scrollWidth>n.clientWidth+3||n.scrollHeight>n.clientHeight+3).map(n=>n.innerText.slice(0,50))}));
  check(m.scroll<=m.client+1,prefix+' '+width+' enlarged '+kind+' horizontal overflow '+JSON.stringify(m));
  check(m.clipped.length===0,prefix+' '+width+' enlarged '+kind+' label clipping '+m.clipped.join('; '));
  await page.close();
 }
 await browser.close();
}finally{await context.close().catch(()=>{});await rm(profile,{recursive:true,force:true});}
for(const f of failures)console.error('FAIL: '+f);
assert.equal(failures.length,0,failures.length+' text enlargement failures');
console.log('PASS: '+checks+' native 200% zoom and text-stress checks');
