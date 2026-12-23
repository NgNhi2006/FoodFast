const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const assert=require('assert/strict'),fs=require('fs');
(async()=>{
 fs.mkdirSync('docs/add-to-cart',{recursive:true});const b=await chromium.launch({channel:'chrome',headless:true}),results=[];
 for(const width of [1440,390])for(const path of ['/','/thuc-don?timkiem=b%C3%A1nh','/mon/FF-MORNING-02']){
  const context=await b.newContext({viewport:{width,height:950}}),p=await context.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));
  let mode='ok',count=0,posts=0,inFlight=0,maxFlight=0;
  await p.route('**/gio-hang',async route=>{
   if(route.request().method()!=='POST'){await route.continue();return;}
   posts++;inFlight++;maxFlight=Math.max(maxFlight,inFlight);await new Promise(r=>setTimeout(r,160));inFlight--;
   if(mode==='network'){await route.abort();return;}
   if(mode==='guest'){await route.fulfill({status:401,json:{message:'Vui lòng đăng nhập'}});return;}
   if(mode==='limit'){await route.fulfill({status:422,json:{message:'Mỗi món tối đa 999 phần trong giỏ hàng.'}});return;}
   const body=route.request().postData(),q=Number(body.match(/name="soluong"\r\n\r\n(\d+)/)[1]);count+=q;
   await route.fulfill({json:{name:'Bánh mì trứng',added:q,quantity:q,count,message:'Đã thêm vào giỏ hàng'}});
  });
  await p.goto('http://127.0.0.1:8012'+path);
  const form=p.locator('[data-add-cart]').first(),button=form.locator('[type=submit]');
  if(path.includes('/mon/'))await form.locator('[name=soluong]').fill('3');
  await button.scrollIntoViewIfNeeded();const url=p.url(),scroll=await p.evaluate(()=>scrollY),bodyWidth=await button.evaluate(e=>e.getBoundingClientRect().width);
  await button.click();await p.locator('[data-cart-notice]:visible').waitFor();
  assert.equal(p.url(),url);assert.equal(await p.evaluate(()=>scrollY),scroll);assert.equal(await p.locator('.cart-count').textContent(),path.includes('/mon/')?'3':'1');
  assert(Math.abs(await button.evaluate(e=>e.getBoundingClientRect().width)-bodyWidth)<1);assert.equal(await button.isEnabled(),true);
  assert.equal(await p.locator('[data-cart-notice-link]').getAttribute('href'),'http://127.0.0.1:8012/gio-hang');
  await p.locator('[data-cart-notice-close]').click();const before=posts;
  await form.evaluate(f=>{f.requestSubmit();f.requestSubmit();f.requestSubmit()});
  await p.waitForFunction(()=>!document.querySelector('[data-add-cart] [aria-busy]'));assert.equal(posts,before+1);
  // Different forms are queued; no simultaneous session writes.
  if(await p.locator('[data-add-cart]').count()>1){await p.evaluate(()=>{const f=document.querySelectorAll('[data-add-cart]');f[0].requestSubmit();f[1].requestSubmit()});await p.waitForFunction(()=>!document.querySelector('[data-add-cart] [aria-busy]'));assert.equal(maxFlight,1);}
  mode='guest';await button.click();await p.waitForFunction(()=>document.querySelector('[data-cart-notice-title]').textContent==='Bạn chưa đăng nhập');assert.equal(p.url(),url);assert((await p.locator('[data-cart-notice-link]').getAttribute('href')).endsWith('/dang-nhap'));
  mode='limit';await button.click();await p.waitForFunction(()=>document.querySelector('[data-cart-notice-message]').textContent.includes('999'));
  const badge=await p.locator('.cart-count').textContent();mode='network';await button.click();await p.waitForFunction(()=>document.querySelector('[data-cart-notice-title]').textContent==='Chưa xác nhận được món đã thêm');assert.equal(await p.locator('.cart-count').textContent(),badge);
  mode='ok';await button.click();await p.waitForFunction(()=>document.querySelector('[data-cart-notice-title]').textContent==='Đã thêm vào giỏ hàng');
  assert.equal(p.url(),url);assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);assert.deepEqual(errors,[]);
  if(path.includes('thuc-don'))await p.screenshot({path:`docs/add-to-cart/notice-${width}.png`});
  results.push({width,path,stayOnPage:true,preserveScroll:true,badge:true,detailQuantity:true,preventDuplicate:true,serialQueue:true,guestPrompt:true,limit:true,networkRecovery:true,noOverflow:true,errors});await context.close();
 }
 fs.writeFileSync('docs/add-to-cart/checks.json',JSON.stringify(results,null,2));console.log(JSON.stringify(results,null,2));await b.close();
})().catch(e=>{console.error(e);process.exit(1)});
