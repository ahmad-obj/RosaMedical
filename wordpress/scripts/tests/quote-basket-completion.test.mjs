import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const source=fs.readFileSync(new URL('../../wp-content/themes/rosa-medical-child/assets/js/quote-basket.js',import.meta.url),'utf8');
function createBasket(){const values=new Map();let failWrites=false;const win={location:{origin:'http://rosa.local'},localStorage:{getItem:k=>values.get(k)||null,setItem:(k,v)=>{if(failWrites)throw new Error('QuotaExceededError');values.set(k,v);}},addEventListener(){},dispatchEvent(){}};vm.runInNewContext(source,{window:win,URL,CustomEvent:class{constructor(type,options){this.type=type;this.detail=options?.detail;}}});return{basket:win.RosaQuoteBasket,fail:()=>{failWrites=true;}};}
const item={productId:197,variationId:0,sku:'18-0647',quantity:2};
{
 const {basket}=createBasket();basket.add(item);const submitted=basket.getState().items;basket.add({...item,quantity:1});basket.complete(submitted);assert.equal(basket.getState().items[0].quantity,1);console.log('PASS same-line unsent added units survive');
}
{
 const {basket}=createBasket();basket.add(item);const submitted=basket.getState().items;basket.remove(item);basket.add({...item,quantity:1});basket.complete(submitted);assert.equal(basket.getState().items[0].quantity,1);console.log('PASS newly reselected generation survives');
}
{
 const {basket,fail}=createBasket();basket.add(item);const submitted=basket.getState().items;fail();basket.add({productId:198,variationId:0,sku:'UNSENT',quantity:1});basket.complete(submitted);assert.equal(basket.getState().items.length,1);assert.equal(basket.getState().items[0].sku,'UNSENT');console.log('PASS storage failure preserves unsent in-memory selection');
}

{
 const {basket}=createBasket();assert.equal(basket.safeImageUrl(''),'');assert.equal(basket.safeImageUrl(undefined),'');assert.equal(basket.safeImageUrl('/instrument.webp'),'http://rosa.local/instrument.webp');assert.equal(basket.safeImageUrl('https://external.invalid/image.webp'),'');assert.equal(basket.safeImageUrl('javascript:alert(1)'),'');assert.equal(basket.safeImageUrl('http://name:pass@rosa.local/image.webp'),'');console.log('PASS shared image policy rejects foreign origins and credentials');
}
