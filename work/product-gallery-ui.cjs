const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('fs'),assert=require('assert');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});const results=[],performance=[];
 for(const width of [1440,768,390,320]){
 const context=await browser.newContext({viewport:{width,height:900},reducedMotion:width===320?'reduce':'no-preference',hasTouch:width<=390});const page=await context.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.addInitScript(()=>{window.__lcp=0;window.__cls=0;new PerformanceObserver(l=>l.getEntries().forEach(e=>window.__lcp=e.startTime)).observe({type:'largest-contentful-paint',buffered:true});new PerformanceObserver(l=>l.getEntries().forEach(e=>{if(!e.hadRecentInput)window.__cls+=e.value})).observe({type:'layout-shift',buffered:true});});
 await page.goto('http://127.0.0.1:8012/mon/FF-MORNING-02');await page.locator('#main-product-image').evaluate(i=>i.decode());await page.locator('h1').waitFor();
 assert.strictEqual(await page.locator('[data-gallery]').count(),4);assert((await page.title()).includes('Bếp Ấm'));
 assert.strictEqual(await page.locator('body').innerText().then(s=>s.includes('Ảnh minh họa')),false);
 const sources=await page.locator('[data-gallery]').evaluateAll(es=>es.map(e=>e.dataset.gallery));assert.strictEqual(new Set(sources).size,4);
 await page.locator('[data-gallery]').nth(2).click();assert((await page.locator('#main-product-image').getAttribute('src')).includes('/08.webp'));
 await page.locator('[data-gallery]').first().click();await page.screenshot({path:`docs/security-screenshots/gallery-detail-${width}.png`,fullPage:true});
 performance.push({width,...await page.evaluate(()=>({lcpMs:window.__lcp,cls:window.__cls,loadedTurntableFrames:performance.getEntriesByType('resource').filter(e=>e.name.includes('/media/products/02/')).length}))});
 await page.locator('[data-image-open]').click();await page.locator('dialog[open]').waitFor();assert(await page.locator('[data-image-close]').evaluate(el=>el===document.activeElement));
 await page.locator('#image-zoom').fill('300');assert.strictEqual(await page.locator('[data-image-scale]').textContent(),'300%');
 await page.locator('[data-image-stage]').focus();await page.keyboard.press('ArrowRight');assert.notStrictEqual(await page.locator('[data-image-canvas]').evaluate(e=>e.style.getPropertyValue('--pan-x')),'0px');
 await page.screenshot({path:`docs/security-screenshots/gallery-zoom-${width}.png`});
 await page.locator('[data-image-reset]').click();await page.locator('[data-image-mode=turntable]').click();await page.locator('.turntable-frame').first().waitFor();assert.strictEqual(await page.locator('.turntable-frame').count(),16);
 await page.locator('#image-angle').fill('180');await page.waitForFunction(()=>document.querySelector('[data-image-angle]').value==='180°');
 assert.strictEqual(await page.locator('.turntable-frame').nth(8).evaluate(e=>e.style.opacity),'1');
 await page.locator('[data-image-stage]').focus();await page.keyboard.press('ArrowRight');await page.waitForFunction(()=>document.querySelector('[data-image-angle]').value==='203°');
 const box=await page.locator('[data-image-stage]').boundingBox();
 if(width<=390){await page.locator('[data-image-stage]').dispatchEvent('pointerdown',{pointerId:7,pointerType:'touch',button:0,clientX:100,clientY:200});await page.locator('[data-image-stage]').dispatchEvent('pointermove',{pointerId:7,pointerType:'touch',clientX:150,clientY:200});await page.locator('[data-image-stage]').dispatchEvent('pointerup',{pointerId:7,pointerType:'touch',clientX:150,clientY:200});}
 else{await page.mouse.move(box.x+box.width/2,box.y+box.height/2);await page.mouse.down();await page.mouse.move(box.x+box.width/2+70,box.y+box.height/2,{steps:8});await page.mouse.up();}
 await page.waitForFunction(()=>!['180°','203°'].includes(document.querySelector('[data-image-angle]').value));
 await page.screenshot({path:`docs/security-screenshots/gallery-360-${width}.png`});
 await page.locator('[data-image-mode=photo]').click();assert.strictEqual(await page.locator('.turntable-frame').count(),0);
 await page.keyboard.press('Escape');assert.strictEqual(await page.locator('dialog[open]').count(),0);assert(await page.locator('[data-image-open]').evaluate(e=>e===document.activeElement));
 assert(!await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth));assert.deepStrictEqual(errors,[]);
 results.push({width,distinctGallery:true,zoom300:true,pan:true,turntable16Frames:true,rotation180:true,keyboardRotation:true,dragRotation:true,escape:true,focusReturn:true,noOverflow:true,errors});await context.close();
 }
 const page=await browser.newPage();for(let id=1;id<=24;id++){
  await page.goto('http://127.0.0.1:8012/mon/FF-MORNING-'+String(id).padStart(2,'0'));
  assert.strictEqual(await page.locator('[data-gallery]').count(),4,'Gallery '+id);assert.strictEqual(await page.locator('[data-image-mode=turntable]').count(),1,'360 '+id);
  const files=await page.locator('[data-turntable-frames]').textContent().then(JSON.parse);assert.strictEqual(files.length,16);
  for(const url of files){const response=await page.request.get(url);assert.strictEqual(response.status(),200,'Frame '+url);}
 }
 results.push({all24Products:true,all384FrameUrls:200});await page.close();
 const failureContext=await browser.newContext();const fail=await failureContext.newPage();await fail.route('**/media/products/02/07.webp',route=>route.abort());
 await fail.goto('http://127.0.0.1:8012/mon/FF-MORNING-02');await fail.locator('[data-image-open]').click();await fail.locator('[data-image-mode=turntable]').click();await fail.locator('[data-image-error]:visible').waitFor();assert.strictEqual(await fail.locator('[data-image-mode=photo]').getAttribute('aria-pressed'),'true');
 await fail.unroute('**/media/products/02/07.webp');await fail.locator('[data-image-mode=turntable]').click();await fail.locator('.turntable-frame').first().waitFor();results.push({failedLoadFallback:true,retry360:true});await failureContext.close();
 fs.writeFileSync('docs/product-gallery-ui-results.json',JSON.stringify(results,null,2));fs.writeFileSync('docs/product-gallery-performance.json',JSON.stringify(performance,null,2));console.log(JSON.stringify({results,performance}));await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
