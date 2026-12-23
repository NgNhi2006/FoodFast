const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const assert=require('assert/strict');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});
 try {
 for(const width of [1440,390]){
  const page=await browser.newPage({viewport:{width,height:900},hasTouch:width===390});
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.goto('http://127.0.0.1:8012/');
  if(width===390)await page.locator('.menu-toggle').click();
  await page.locator('#main-nav a').filter({hasText:/^Thực đơn$/}).click();
  assert.equal(new URL(page.url()).pathname,'/thuc-don');assert.equal(new URL(page.url()).search,'');
  assert(await page.locator('.type-link[aria-current=true]').textContent().then(t=>t.includes('Tất cả món')));
  if(width===1440)await page.locator('.type-link').nth(1).click();
  else {const select=page.locator('#menu-type');await select.selectOption({index:1});await page.locator('.type-select button').click();}
  assert(new URL(page.url()).searchParams.has('nhom_id'));assert(await page.locator('.product-card').count()>0);
  await page.goto('http://127.0.0.1:8012/mon/FF-MORNING-02');
  await page.locator('[data-image-open]').click();
  const ready=()=>page.waitForFunction(()=>!document.querySelector('[data-image-stage]').hasAttribute('aria-busy')&&document.querySelector('[data-image-canvas] img')?.naturalWidth>0);
  await ready();
  await page.locator('[data-image-select]').nth(2).click();await ready();
  assert.equal(await page.locator('[data-image-canvas]>.food-picture:last-child img').getAttribute('src'),await page.locator('[data-image-select]').nth(2).getAttribute('data-image-source'));
  await page.locator('[data-image-zoom]').click();
  await page.waitForFunction(()=>Number(document.querySelector('[data-image-canvas]').style.getPropertyValue('--image-scale'))===2);
  const viewport=await page.locator('[data-image-viewport]').boundingBox();
  assert(Math.abs(viewport.width-viewport.height)<1,'Zoom viewport must retain its square proportions');
  assert.equal(await page.locator('[data-image-viewport]').evaluate(e=>getComputedStyle(e).overflow),'hidden');
  assert.equal(await page.locator('[data-image-canvas]>.food-picture:last-child img').evaluate(e=>getComputedStyle(e).objectFit),'contain');
  const box=await page.locator('[data-image-stage]').boundingBox(),cx=box.x+box.width/2,cy=box.y+box.height/2;
  await page.mouse.move(cx,cy);await page.mouse.down();await page.mouse.move(cx+70,cy+30,{steps:10});await page.mouse.up();
  await page.waitForFunction(()=>parseFloat(document.querySelector('[data-image-canvas]').style.getPropertyValue('--pan-x'))>40);
  await page.locator('[data-image-zoom]').click();
  const stage=page.locator('[data-image-stage]');
  if(width===390){
   const cdp=await page.context().newCDPSession(page);
   const touch=(id,x)=>({id,x,y:cy,radiusX:1,radiusY:1,force:1});
   await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[touch(11,cx-30),touch(12,cx+30)]});
   await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[touch(11,cx-30),touch(12,cx+90)]});
   await page.waitForFunction(()=>Number(document.querySelector('[data-image-canvas]').style.getPropertyValue('--image-scale'))>1.5);
   await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[touch(12,cx+90)]});
   const before=await page.locator('[data-image-canvas]').evaluate(e=>parseFloat(e.style.getPropertyValue('--pan-x')));
   await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[touch(11,cx)]});
   await page.waitForFunction(v=>parseFloat(document.querySelector('[data-image-canvas]').style.getPropertyValue('--pan-x'))>v+10,before);
   await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
  }
  await page.keyboard.press('Escape');await page.waitForFunction(()=>!document.querySelector('dialog').open);
  assert(await page.locator('[data-image-open]').evaluate(e=>e===document.activeElement));
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
  assert.deepEqual(errors,[]);console.log(JSON.stringify({width,menuNavigation:true,categoryFilter:true,originalImage:true,zoom:true,pan:true,pinch:width===390,errors}));
  await page.close();
 }
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
