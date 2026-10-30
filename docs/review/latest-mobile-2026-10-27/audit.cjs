const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto');
const {chromium}=require('@playwright/test');
const [before,after,out]=process.argv.slice(2);
if(!before||!after||!out)throw new Error('Usage: node audit.cjs baselineURL candidateURL evidenceDirectory');
fs.mkdirSync(path.join(out,'screens'),{recursive:true});
const inventory=JSON.parse(fs.readFileSync(path.join(out,'inventory.json')));
const pathname=p=>new URL(p.url).pathname;
const simple=inventory.products.find(p=>p.type==='simple');
const variable=inventory.products.find(p=>p.type==='variable'&&p.variations>2&&p.variations<12);
const complex=[...inventory.products].sort((a,b)=>b.variations-a.variations)[0];
const routes=[
 ['home-en','/'],['home-ar','/ar/'],['about-en','/about/'],['about-ar','/ar/about/'],
 ['contact-en','/contact/'],['contact-ar','/ar/contact/'],['shop-en','/shop/'],['shop-ar','/ar/shop/'],
 ['news-en','/news/'],['news-ar','/ar/news/'],['quote-en','/quote-request/'],['quote-ar','/ar/quote-request/'],
 ['product-simple',pathname(simple)],['product-variable',pathname(variable)],['product-variable-ar','/ar'+pathname(variable)],
 ['product-complex',pathname(complex)],['news-reader',pathname(inventory.announcements[0])],
 ['news-reader-ar','/ar'+pathname(inventory.announcements[0])],
 ['category',pathname(inventory.categories.find(c=>c.count>30))],
 ['search','/shop/?s=scissors'],['search-empty','/shop/?s=zzzzz-nothing'],['not-found','/mobile-audit-missing-page/']
];
const summary={desktop:[],mobile:[],failures:[]};
const save=()=>fs.writeFileSync(path.join(out,'audit.json'),JSON.stringify(summary,null,2));
const hash=data=>crypto.createHash('sha256').update(JSON.stringify(data)).digest('hex');
function geometry(){
 const visible=e=>{const r=e.getBoundingClientRect(),s=getComputedStyle(e);return r.width>0&&r.height>0&&s.visibility!=='hidden'};
 return [...document.querySelectorAll('header,footer,.rosa-preview-rail,main section,h1,h2,h3,.rosa-preview-product,.rosa-preview-footer__column,main input,main textarea,main select,main img')]
 .filter(visible).map(e=>{const r=e.getBoundingClientRect(),s=getComputedStyle(e);return{
  tag:e.tagName,cls:typeof e.className==='string'?e.className:'',text:e.matches('h1,h2,h3')?e.innerText:'',
  box:[r.x,r.y+scrollY,r.width,r.height].map(n=>Math.round(n*10)/10),
  font:s.fontSize,line:s.lineHeight,padding:s.padding,fit:s.objectFit
 }});
}
function metrics(){
 const box=e=>{if(!e)return null;const r=e.getBoundingClientRect(),s=getComputedStyle(e);return{x:Math.round(r.x),y:Math.round(r.y+scrollY),w:Math.round(r.width),h:Math.round(r.height),font:s.fontSize,fit:s.objectFit,bg:s.backgroundColor}};
 const one=s=>box(document.querySelector(s));
 return{width:innerWidth,client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,height:document.documentElement.scrollHeight,
  hero:one('[data-restored-home-hero]'),footer:one('.rosa-preview-footer'),social:one('.rosa-preview-contact__social'),
  map:one('.rosa-preview-map iframe'),stats:one('.rosa-preview-who__stats'),featured:one('.rosa-preview-featured .rosa-preview-section-heading'),
  cards:[...document.querySelectorAll('.rosa-preview-product')].filter(e=>e.getBoundingClientRect().height>0).slice(0,4).map(box),
  headings:[...document.querySelectorAll('h1')].filter(e=>e.getBoundingClientRect().height>0).map(e=>({text:e.innerText,...box(e)})),
  newsImage:one('.rosa-news-feature__media'),newsCopy:one('.rosa-news-feature__content')
 };
}
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:'/usr/bin/chromium'});
 try{
  for(const width of [1024,1280,1366,1440]){
   const ctx=await browser.newContext({viewport:{width,height:1000},reducedMotion:'reduce'});
   const page=await ctx.newPage();
   for(const [name,route] of routes){
    const pair=[];
    for(const origin of [before,after]){
     await page.goto(new URL(route,origin).href,{waitUntil:'domcontentloaded',timeout:60000});
     await page.waitForTimeout(100);pair.push(await page.evaluate(geometry));
    }
    const equal=JSON.stringify(pair[0])===JSON.stringify(pair[1]);
    summary.desktop.push({name,width,equal,beforeHash:hash(pair[0]),afterHash:hash(pair[1]),count:pair[0].length});
    if(!equal){summary.failures.push('Desktop geometry '+name+' '+width);fs.writeFileSync(path.join(out,'desktop-difference-'+name+'-'+width+'.json'),JSON.stringify(pair,null,2))}
   }
   await ctx.close();save();console.log('Desktop '+summary.desktop.length+'/88');
  }
  const views=[[320,780],[360,800],[390,844],[430,932],[768,1024],[820,1180],[1024,768],[1366,1024],[844,390]];
  const queue=routes.flatMap(route=>views.map(view=>({route,view})));
  async function worker(){
   while(queue.length){
    const {route:[name,route],view:[width,height]}=queue.shift();
    const ctx=await browser.newContext({viewport:{width,height},hasTouch:true,isMobile:true,reducedMotion:'reduce'});
    const page=await ctx.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
    try{
     const response=await page.goto(new URL(route,after).href,{waitUntil:'domcontentloaded',timeout:60000});
     await page.waitForTimeout(100);
     const m={name,viewport:[width,height],status:response.status(),errors,...await page.evaluate(metrics)};
     if(m.status!==(name==='not-found'?404:200)||m.scroll>m.client+1||m.width>width+1||errors.length)summary.failures.push('Mobile bounds/status/script '+name+' '+width);
     const shot=width===390&&!['search','search-empty','category','product-complex'].includes(name)||width===820&&['home-en','home-ar','contact-en','shop-ar','news-en','news-reader-ar'].includes(name);
     if(shot){
      await page.evaluate(async()=>{for(let y=0;y<Math.min(document.documentElement.scrollHeight,12000);y+=800){scrollTo(0,y);await new Promise(r=>setTimeout(r,25))}scrollTo(0,0)});
      const file='screens/'+name+'-'+width+'.png';await page.screenshot({path:path.join(out,file),fullPage:true});m.screenshot=file;
     }
     summary.mobile.push(m);
    }catch(e){summary.failures.push(name+' '+width+': '+e.message)}
    await ctx.close();save();if(summary.mobile.length%25===0)console.log('Mobile '+summary.mobile.length+'/198');
   }
  }
  await Promise.all([worker(),worker()]);
  const ctx=await browser.newContext({viewport:{width:390,height:844},hasTouch:true,isMobile:true,reducedMotion:'reduce'});
  const page=await ctx.newPage();
  for(const [name,route] of routes.filter(([n])=>['home-en','contact-en','news-en'].includes(n))){
   await page.goto(new URL(route,before).href,{waitUntil:'domcontentloaded'});
   await page.evaluate(async()=>{for(let y=0;y<document.documentElement.scrollHeight;y+=800){scrollTo(0,y);await new Promise(r=>setTimeout(r,25))}scrollTo(0,0)});
   await page.screenshot({path:path.join(out,'screens',name+'-before-390.png'),fullPage:true});
   summary.mobile.find(x=>x.name===name&&x.viewport[0]===390).before=await page.evaluate(metrics);
  }
  await page.goto(new URL('/',after).href,{waitUntil:'domcontentloaded'});
  for(let i=0;i<4;i++){
   await page.locator('[data-rosa-hero-dot]').nth(i).tap();
   await page.locator('[data-rosa-hero-slide].is-active img').evaluate(async e=>await e.decode());
   await page.locator('[data-restored-home-hero]').screenshot({path:path.join(out,'screens','banner-'+i+'.png')});
  }
  await ctx.close();save();console.log('PASS: '+summary.desktop.length+' desktop comparisons, '+summary.mobile.length+' mobile cases, '+summary.failures.length+' failures');
  if(summary.failures.length)process.exitCode=1;
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
