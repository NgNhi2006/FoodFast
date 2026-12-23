const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('fs'),assert=require('assert/strict'),{execFileSync}=require('child_process');
(async()=>{
 fs.mkdirSync('docs/cart-redesign',{recursive:true});execFileSync('C:/Users/Nguyen Nhi/.config/herd/bin/php85/php.exe',['work/render-cart-preview.php']);const html=fs.readFileSync('work/cart-preview.html','utf8');
 const browser=await chromium.launch({channel:'chrome',headless:true}),results=[];
 for(const width of [1440,1024,768,390,320]){
  const context=await browser.newContext({viewport:{width,height:1000}}),p=await context.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));
  let inFlight=0,maxFlight=0,saves=0,fail=false;const state={'FF-MORNING-01':{price:32000,q:2},'FF-MORNING-02':{price:35000,q:1},'FF-MORNING-19':{price:42000,q:1}};
  await p.route('**/gio-hang',r=>r.fulfill({contentType:'text/html',body:html}));
  await p.route('**/gio-hang/*/so-luong',async r=>{
   inFlight++;maxFlight=Math.max(maxFlight,inFlight);saves++;
   const id=r.request().url().split('/').at(-2),q=Number(r.request().postData().match(/name="soluong"\r\n\r\n(\d+)/)[1]);
   await new Promise(resolve=>setTimeout(resolve,120));inFlight--;
   if(fail){fail=false;await r.fulfill({status:500,json:{message:'Test failure'}});return;}
   state[id].q=q;const total=Object.values(state).reduce((n,i)=>n+i.price*i.q,0),count=Object.values(state).reduce((n,i)=>n+i.q,0);
   await r.fulfill({json:{quantity:q,subtotal:state[id].price*q,total,count}});
  });
  await p.goto('http://127.0.0.1:8012/gio-hang');await p.waitForFunction(()=>document.querySelector('.cart-enhanced'));
  await p.evaluate(()=>Promise.all([...document.querySelectorAll('.basket-photo img')].map(i=>i.decode())));
  const photos=await p.locator('.basket-photo').evaluateAll(es=>es.map(e=>({width:e.clientWidth,height:e.clientHeight})));assert(photos.every(i=>i.width>=64&&i.height>=64));
  assert.equal(await p.locator('.basket-order').isEnabled(),true);
  const plus=p.locator('[data-cart-quantity]').nth(0).locator('[data-cart-step="1"]');await plus.click();await plus.click();await plus.click();
  assert.equal(await p.locator('.basket-order').isEnabled(),false);
  await p.waitForFunction(()=>document.querySelector('[data-cart-total]').textContent==='237.000đ');assert.equal(saves,1);
  assert.equal(await p.locator('[data-cart-subtotal]').first().textContent(),'160.000đ');
  assert.equal(await p.locator('.cart-count').textContent(),'7');
  // Two separate rows save serially and keep their combined total.
  await p.locator('[data-cart-quantity]').nth(1).locator('[data-cart-step="1"]').click();await p.locator('[data-cart-quantity]').nth(2).locator('[data-cart-step="1"]').click();
  await p.waitForFunction(()=>document.querySelector('[data-cart-total]').textContent==='314.000đ');assert.equal(maxFlight,1);
  fail=true;await plus.click();await p.locator('.basket-status.is-error').waitFor();
  assert.equal(await p.locator('[name=soluong]').first().inputValue(),'5');assert.equal(await p.locator('[data-cart-total]').first().textContent(),'314.000đ');
  await p.locator('.basket-quantity.has-error .basket-save').click();await p.waitForFunction(()=>document.querySelector('[data-cart-total]').textContent==='346.000đ');
  assert.equal(await p.locator('.basket-order').isEnabled(),true);
  // Browser validation prevents an incomplete delivery form from submitting.
  await p.locator('.basket-order').click();assert.equal(await p.locator('#dienthoai').evaluate(e=>e.validity.valueMissing),true);
  assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
  // Capture the initial visual state, not modified test quantities.
  await p.goto('http://127.0.0.1:8012/gio-hang');await p.evaluate(()=>document.fonts.ready);await p.waitForFunction(()=>[...document.querySelectorAll('.basket-photo img')].every(i=>i.complete&&i.naturalWidth>0));
  await p.screenshot({path:`docs/cart-redesign/cart-${width}.png`,fullPage:true});assert.deepEqual(errors,[]);
  results.push({width,photos:true,rapidQuantitySave:true,serialUpdates:true,totals:true,failureAndRetry:true,checkoutValidation:true,overflow:false,errors});await context.close();
 }
 execFileSync('C:/Users/Nguyen Nhi/.config/herd/bin/php85/php.exe',['work/render-cart-preview.php','--empty']);const empty=fs.readFileSync('work/cart-preview.html','utf8');
 for(const width of [1440,390]){const p=await browser.newPage({viewport:{width,height:950}});await p.route('**/gio-hang',r=>r.fulfill({contentType:'text/html',body:empty}));await p.goto('http://127.0.0.1:8012/gio-hang');assert.equal(await p.locator('.cart-empty').count(),1);assert.equal(await p.locator('.basket-order').count(),0);await p.screenshot({path:`docs/cart-redesign/empty-${width}.png`,fullPage:true});await p.close();}
 fs.writeFileSync('docs/cart-redesign/checks.json',JSON.stringify(results,null,2));console.log(JSON.stringify(results,null,2));await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});

