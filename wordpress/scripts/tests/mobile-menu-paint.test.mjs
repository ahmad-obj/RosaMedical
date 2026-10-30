import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import {spawnSync} from 'node:child_process';
const require=createRequire(new URL('../../../apps/web/package.json',import.meta.url));
const {chromium}=require(process.env.ROSA_PLAYWRIGHT_MODULE||'@playwright/test');
const browser=await chromium.launch({executablePath:process.env.ROSA_CHROMIUM_PATH,args:['--no-sandbox']});
try {
 const page=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true,reducedMotion:'reduce'});
 await page.goto((process.argv[2]||'http://127.0.0.1:18089')+'/shop/',{waitUntil:'networkidle'});
 await page.locator('.rosa-shop-products-grid').evaluate(e=>e.scrollIntoView({block:'start'}));
 // Capturing the long grid exercises the scrolled header's compositing path.
 await page.locator('.rosa-shop-products-grid').screenshot({path:'/tmp/rosa-menu-grid-regression.png'});
 await page.locator('[data-rosa-preview-menu-trigger]').tap();
 assert.equal(await page.locator('[data-rosa-preview-menu-drawer]').isVisible(),true);
 const path=process.env.ROSA_PAINT_CAPTURE||'/tmp/rosa-menu-paint-regression.png';
 await page.screenshot({path});
 const pixel=spawnSync('magick',[path,'-format','%[pixel:p{10,120}]','info:'],{encoding:'utf8'});
 assert.equal(pixel.status,0,'ImageMagick must read the screenshot pixel');
 assert.match(pixel.stdout,/255,\s*255,\s*255/,'Open menu must actually paint its white Home row; DOM visibility alone is insufficient');
 await page.locator('[data-rosa-preview-menu-drawer] a').first().tap();
 await page.waitForURL(url=>url.pathname==='/');
 console.log('PASS menu paints after catalogue scrolling and its Home link navigates');
} finally {await browser.close();}
