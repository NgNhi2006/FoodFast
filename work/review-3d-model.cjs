const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');const fs=require('fs'),assert=require('assert');
(async()=>{const browser=await chromium.launch({channel:'chrome',headless:true});const report=[];
for(const width of [1440,390]){
 const context=await browser.newContext({viewport:{width,height:950},hasTouch:width===390,reducedMotion:width===390?'reduce':'no-preference'});const page=await context.newPage(),errors=[],requests=[];page.on('pageerror',e=>errors.push(e.message));page.on('request',r=>requests.push(r.url()));
 await page.goto('http://127.0.0.1:8012/mon/FF-MORNING-02');assert.strictEqual(await page.locator('[data-turntable-frames]').count(),0);assert(!requests.some(r=>r.includes('.glb')));
 await page.locator('[data-image-open]').click();await page.waitForFunction(()=>window.bepSomModel?.model);await page.waitForTimeout(150);
 const initial=await page.evaluate(()=>bepSomModel.camera.position.toArray());assert(requests.some(r=>r.includes('banh-mi-trung.glb')));assert.strictEqual(await page.locator('.turntable-frame').count(),0);assert(!requests.some(r=>r.includes('spin-clean/')));
 await page.screenshot({path:'docs/model-3d/front-'+width+'.png'});
 const stage=await page.locator('[data-image-stage]').boundingBox();
 if(width===1440){await page.mouse.move(600,500);await page.mouse.down();await page.mouse.move(1100,350,{steps:40});await page.mouse.up();}
 else{const cdp=await context.newCDPSession(page);await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:90,y:450}]});await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:270,y:350}]});await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});}
 await page.waitForTimeout(500);const rotated=await page.evaluate(()=>bepSomModel.camera.position.toArray());assert.notDeepStrictEqual(rotated,initial);await page.screenshot({path:'docs/model-3d/rotated-'+width+'.png'});
 const before=await page.evaluate(()=>bepSomModel.camera.position.distanceTo(bepSomModel.controls.target));await page.mouse.move(width/2,450);await page.mouse.wheel(0,-350);await page.waitForTimeout(350);const after=await page.evaluate(()=>bepSomModel.camera.position.distanceTo(bepSomModel.controls.target));assert(after<before);
 const stats=await page.evaluate(()=>({calls:bepSomModel.renderer.info.render.calls,triangles:bepSomModel.renderer.info.render.triangles,meshCount:bepSomModel.model.children.length,frameImages:document.querySelectorAll('.turntable-frame').length}));
 await page.keyboard.press('Escape');assert.strictEqual(await page.locator('dialog[open]').count(),0);assert(await page.locator('[data-image-open]').evaluate(e=>e===document.activeElement));assert.strictEqual(await page.locator('body').evaluate(e=>e.style.overflow),'');
 await page.locator('[data-image-open]').click();await page.waitForTimeout(150);assert.strictEqual(await page.locator('[data-image-canvas] canvas').count(),1);await page.locator('[data-image-close]').click();assert.deepStrictEqual(errors,[]);
 report.push({width,actualGLB:true,noTurntableImages:true,rotation:true,verticalRotation:initial[1]!==rotated[1],zoom:true,closeReopen:true,stats,errors});await context.close();
}
const glb=fs.readFileSync('public/models/banh-mi-trung.glb');assert.strictEqual(glb.readUInt32LE(0),0x46546c67);assert.strictEqual(glb.readUInt32LE(4),2);fs.writeFileSync('docs/model-3d/checks.json',JSON.stringify({glbBytes:glb.length,report},null,2));console.log(JSON.stringify({glbBytes:glb.length,report}));await browser.close();})().catch(e=>{console.error(e);process.exit(1)});
