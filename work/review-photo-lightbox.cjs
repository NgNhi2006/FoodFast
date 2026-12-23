const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const assert=require('node:assert/strict'),fs=require('node:fs');
(async()=>{
 fs.mkdirSync('docs/photo-lightbox',{recursive:true});
 const browser=await chromium.launch({channel:'chrome',headless:true}),results=[];
 for(const width of [1440,390,320]){
  const context=await browser.newContext({viewport:{width,height:width===1440?950:844},hasTouch:width!==1440});
  const p=await context.newPage(),errors=[],requests=[];p.on('pageerror',e=>errors.push(e.message));p.on('request',r=>requests.push(r.url()));
  await p.goto('http://127.0.0.1:8012/mon/FF-MORNING-02');
  assert.equal(await p.locator('[data-product-model], [data-turntable-frames], canvas').count(),0);
  await p.locator('[data-gallery]').nth(1).click();await p.locator('[data-image-open]').click();
  const active=()=>p.locator('[data-image-canvas]>.food-picture:last-child img');
  await p.waitForFunction(()=>document.querySelector('[data-image-canvas] img')?.src.includes('/21.webp'));
  assert.equal(await p.locator('[data-image-count]').textContent(),'2 / 4');
  await p.locator('[data-image-next]').click();await p.waitForFunction(()=>document.querySelector('[data-image-canvas]>.food-picture:last-child img')?.src.includes('/22.webp'));
  await p.keyboard.press('ArrowLeft');await p.waitForFunction(()=>document.querySelector('[data-image-canvas]>.food-picture:last-child img')?.src.includes('/21.webp'));
  await p.locator('[data-image-select="3"]').click();await p.waitForFunction(()=>document.querySelector('[data-image-canvas]>.food-picture:last-child img')?.src.includes('/23.webp'));
  await p.locator('[data-image-next]').click();await p.waitForFunction(()=>document.querySelector('[data-image-canvas]>.food-picture:last-child img')?.src.includes('/20.webp'));
  // Rapid input should settle on the final requested photo.
  await p.evaluate(()=>{for(let i=0;i<3;i++)document.querySelector('[data-image-next]').click()});
  await p.waitForFunction(()=>document.querySelector('[data-image-canvas]>.food-picture:last-child img')?.src.includes('/23.webp'));
  await p.locator('[data-image-zoom]').click();assert.equal(await p.locator('[data-image-zoom]').getAttribute('aria-pressed'),'true');
  const box=await p.locator('[data-image-canvas]').boundingBox();
  await p.mouse.move(width/2,400);await p.mouse.down();await p.mouse.move(width/2+40,420,{steps:6});await p.mouse.up();
  assert.notEqual(await p.locator('[data-image-canvas]').evaluate(e=>e.style.getPropertyValue('--pan-x')),'0px');
  await p.locator('[data-image-zoom]').click();
  if(width!==1440){
   const cdp=await context.newCDPSession(p);const stage=await p.locator('[data-image-stage]').boundingBox(),cy=stage.y+stage.height/2;
   await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:width-65,y:cy}]});
   for(const x of [width-100,width-150,65])await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x,y:cy}]});
   await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
   await p.waitForFunction(()=>document.querySelector('[data-image-count]').textContent==='1 / 4');
   await p.touchscreen.tap(width/2,cy);await p.touchscreen.tap(width/2,cy);
   assert.equal(await p.locator('[data-image-zoom]').getAttribute('aria-pressed'),'true');
   await p.locator('[data-image-zoom]').click();
   await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:width/2-30,y:cy},{x:width/2+30,y:cy}]});
   await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:width/2-65,y:cy},{x:width/2+65,y:cy}]});
   await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
   assert.equal(await p.locator('[data-image-zoom]').getAttribute('aria-pressed'),'true');
   await p.locator('[data-image-zoom]').click();
  }
  await p.locator('[data-image-select="0"]').click();
  await p.waitForTimeout(300);await p.screenshot({path:`docs/photo-lightbox/viewer-${width}.png`});
  const css=await p.locator('dialog').evaluate(d=>({background:getComputedStyle(d).backgroundColor,blur:getComputedStyle(d,'::backdrop').backdropFilter}));
  assert.equal(css.background,'rgba(0, 0, 0, 0)');assert.match(css.blur,/blur/);
  assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
  for(let i=0;i<12;i++){await p.keyboard.press('Tab');assert(await p.locator('dialog').evaluate(d=>d.contains(document.activeElement)));}
  await p.keyboard.press('Escape');await p.waitForFunction(()=>!document.querySelector('dialog').open);
  assert(await p.locator('[data-image-open]').evaluate(e=>document.activeElement===e));assert.equal(await p.evaluate(()=>document.body.style.overflow),'');
  await p.locator('[data-image-open]').click();await active().waitFor();await p.locator('[data-image-close]').click();await p.waitForFunction(()=>!document.querySelector('dialog').open);
  assert(!requests.some(url=>/\.glb|spin-clean|product-model-viewer/.test(url)));assert.deepEqual(errors,[]);
  results.push({width,navigation:true,thumbnails:true,rapidInput:true,zoomAndPan:true,swipe:width!==1440,blurredWebsite:true,focusTrap:true,escapeAndReopen:true,noModelRequests:true,errors});await context.close();
 }
 // Reduced motion and image-load error recovery.
 const context=await browser.newContext({reducedMotion:'reduce'}),p=await context.newPage();
 await p.route('**/media/products/02/21.webp*',r=>r.abort());await p.goto('http://127.0.0.1:8012/mon/FF-MORNING-02');await p.locator('[data-image-open]').click();await p.locator('[data-image-canvas] img').waitFor();
 await p.locator('[data-image-select="1"]').click();await p.locator('[data-image-error]:visible').waitFor();
 await p.locator('[data-image-select="2"]').click();await p.waitForFunction(()=>document.querySelector('[data-image-canvas] img')?.src.includes('/22.webp'));
 assert.equal(await p.locator('dialog').evaluate(d=>getComputedStyle(d).animationName),'none');await p.keyboard.press('Escape');
 await p.goto('http://127.0.0.1:8012/mon/FF-MORNING-01');await p.locator('[data-image-open]').click();await p.locator('[data-image-canvas] img').waitFor();assert.equal(await p.locator('[data-turntable-frames],canvas').count(),0);
 results.push({reducedMotion:true,imageErrorRecovery:true,otherProduct:true});
 fs.writeFileSync('docs/photo-lightbox/checks.json',JSON.stringify(results,null,2));console.log(JSON.stringify(results,null,2));await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
