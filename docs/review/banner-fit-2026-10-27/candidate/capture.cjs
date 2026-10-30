const {chromium}=require('@playwright/test');
(async()=>{
 const b=await chromium.launch({headless:true,executablePath:'/usr/bin/chromium'});
 const p=await b.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true,reducedMotion:'reduce'});
 for(const prefix of ['','/ar']){
  for(const [name,route] of [['home','/'],['about','/about/'],['contact','/contact/'],['shop','/shop/']]){
   await p.goto('http://localhost:18089'+prefix+route,{waitUntil:'domcontentloaded'});
   const selector=name==='home'?'[data-restored-home-hero]':name==='shop'?'.rosa-live-shop-hero':'.rosa-preview-page-hero';
   const root=p.locator(selector);
   if(name==='home'){
    for(let i=0;i<4;i++){
     await p.locator('[data-rosa-hero-dot]').nth(i).click();
     await p.locator('[data-rosa-hero-slide].is-active img').evaluate(async img=>await img.decode());
     if(prefix==='')await root.screenshot({path:'docs/review/banner-fit-2026-10-27/candidate/home-'+i+'.png'});
    }
   }else if(prefix===''){
    await root.screenshot({path:'docs/review/banner-fit-2026-10-27/candidate/'+name+'.png'});
   }
   console.log(prefix+name,await root.evaluate(e=>({size:[Math.round(e.getBoundingClientRect().width),Math.round(e.getBoundingClientRect().height)],fit:getComputedStyle(e.querySelector('img')).objectFit})));
  }
 }
 await b.close();
})();
