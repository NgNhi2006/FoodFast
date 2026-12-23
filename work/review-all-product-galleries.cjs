const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('fs'),assert=require('assert/strict');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true}),page=await browser.newPage(),errors=[],results=[];
 page.on('pageerror',e=>errors.push(e.message));await page.goto('http://127.0.0.1:8012/thuc-don');
 const urls=await page.locator('.product-card a.product-photo').evaluateAll(es=>[...new Set(es.map(e=>e.href))]);assert(urls.length>0);
 for(const url of urls){
  await page.goto(url);const title=await page.locator('.detail-copy h1').textContent();
  assert.equal(await page.locator('[data-product-model],[data-turntable-frames],canvas').count(),0,title);
  await page.locator('[data-image-open]').click();const thumbs=page.locator('[data-image-select]'),count=await thumbs.count();assert(count>0,title);
  for(let i=0;i<count;i++){
   await thumbs.nth(i).click();
   await page.waitForFunction(index=>{const d=document.querySelector('dialog'),stage=d.querySelector('[data-image-stage]'),img=d.querySelector('[data-image-canvas]>.food-picture:last-child img');return d.querySelector('[data-image-count]').textContent.startsWith(`${index+1} /`) && !stage.hasAttribute('aria-busy') && img?.naturalWidth>0 && d.querySelector('[data-image-error]').hidden},i);
  }
  if(count>1){await page.locator('[data-image-next]').click();await page.waitForFunction(()=>document.querySelector('[data-image-count]').textContent.startsWith('1 /'));}
  await page.locator('[data-image-zoom]').click();assert.equal(await page.locator('[data-image-zoom]').getAttribute('aria-pressed'),'true');
  await page.keyboard.press('Escape');await page.waitForFunction(()=>!document.querySelector('dialog').open);
  results.push({product:url.split('/').pop(),name:title,images:count,allImagesLoaded:true,photoViewer:true,noRotation:true});
 }
 assert.deepEqual(errors,[]);fs.writeFileSync('docs/photo-lightbox/all-products.json',JSON.stringify({count:results.length,products:results,errors},null,2));console.log(JSON.stringify({products:results.length,images:results.reduce((n,r)=>n+r.images,0),allPassed:true,errors}));await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
