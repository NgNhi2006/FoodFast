const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const assert=require('assert'),fs=require('fs');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true}),results=[];
 for(const width of [1440,390]){
  const context=await browser.newContext({viewport:{width,height:950},hasTouch:width===390});
  const page=await context.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.goto('http://127.0.0.1:8012/mon/FF-MORNING-02');
  await page.locator('#main-product-image').evaluate(i=>i.decode());
  assert.strictEqual(await page.locator('.gallery-open-label svg').count(),1);
  await page.locator('[data-gallery]').nth(1).click();
  assert((await page.locator('#main-product-image').getAttribute('src')).includes('/21.webp'));
  await page.locator('[data-image-open]').click();
  await page.waitForFunction(()=>document.querySelectorAll('.turntable-frame').length===16);
  assert.strictEqual(await page.locator('[data-image-mode=turntable]').getAttribute('aria-pressed'),'true');
  const box=await page.locator('[data-image-stage]').boundingBox();
  if(width===1440){
   await page.screenshot({path:'docs/sirv-viewer/open-'+width+'.png'});await page.mouse.move(box.x+box.width*.2,box.y+box.height*.5);await page.mouse.down();await page.waitForTimeout(100);
   const before=await page.locator('[data-image-angle]').textContent();
   await page.mouse.move(box.x+box.width*.75,box.y+box.height*.5,{steps:15});await page.mouse.up();await page.waitForTimeout(400);
   assert.notStrictEqual(await page.locator('[data-image-angle]').textContent(),before);
  }else{
   const cdp=await context.newCDPSession(page);
   await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:box.x+80,y:box.y+100}]});
   await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:box.x+200,y:box.y+100}]});
   await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
   await page.waitForTimeout(400);
   assert.notStrictEqual(await page.locator('[data-image-angle]').textContent(),'0°');
  }
  assert.strictEqual(await page.locator('.turntable-frame').evaluateAll(es=>es.filter(e=>e.style.opacity==='1').length),1);
  await page.screenshot({path:`docs/sirv-viewer/viewer-${width}.png`});
  await page.mouse.move(box.x+box.width/2,box.y+box.height/2);await page.mouse.wheel(0,-500);await page.waitForTimeout(100);
  assert.strictEqual(await page.locator('[data-image-scale]').textContent(),'200%');assert(await page.locator('.image-viewer-modes').isHidden());const full=await page.locator('dialog').boundingBox();assert(full.width>=width-1&&full.height>=949);
  await page.keyboard.press('Escape');assert.strictEqual(await page.locator('dialog[open]').count(),0);
  assert(await page.locator('[data-image-open]').evaluate(e=>document.activeElement===e));
  assert(!await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth));
  await page.screenshot({path:`docs/sirv-viewer/detail-${width}.png`,fullPage:true});
  assert.deepStrictEqual(errors,[]);results.push({width,default360:true,pointerOrTouchRotation:true,crispSingleFrame:true,zoom:true,escape:true,focusReturn:true,overflow:false,errors});
  await context.close();
 }
 fs.writeFileSync('docs/sirv-viewer/checks.json',JSON.stringify(results,null,2));console.log(JSON.stringify(results));await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});

