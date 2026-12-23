const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('fs'),assert=require('assert/strict');
(async()=>{
 fs.mkdirSync('docs/operations',{recursive:true});
 const browser=await chromium.launch({channel:'chrome',headless:true}), context=await browser.newContext({viewport:{width:1440,height:1000}}),page=await context.newPage(),errors=[];
 page.on('pageerror',e=>errors.push(e.message));
 const base='http://127.0.0.1:8013';
 await page.goto(base+'/dang-nhap');await page.locator('[name=tendangnhap]').fill('__ops_ui_owner');await page.locator('[name=matkhau]').fill('UI-operations-2026!');await Promise.all([page.waitForURL(base+'/'),page.getByRole('button',{name:'Đăng nhập',exact:true}).click()]);
 const sections=['dashboard','orders','kitchen','products','categories','inventory','customers','payments','promotions','content','media','contacts','staff','reports','settings','audit'],checks=[];
 for(const width of [1440,1024,768,390,320]){
  await page.setViewportSize({width,height:1000});
  for(const section of sections){
   const response=await page.goto(base+'/quan-tri/'+section);assert.equal(response.status(),200,section);
   await page.evaluate(()=>document.fonts.ready);
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,`${section} overflow ${width}`);
   assert.equal(await page.locator('h1').count(),1,section+' heading');
   if(width<821){const nav=page.locator('.ops-navigation');assert.equal(await nav.getAttribute('open'),null,`${section} ${width}: ${errors.join('; ')}`);await nav.locator('summary').click();assert.equal(await nav.locator('a').count(),16);await page.keyboard.press('Escape');assert.equal(await nav.getAttribute('open'),null,`${section} ${width}: ${errors.join('; ')}`);}
   if([1440,768,390].includes(width) && ['dashboard','orders','kitchen','inventory'].includes(section))await page.screenshot({path:`docs/operations/${section}-${width}.png`,fullPage:true});
   checks.push({section,width,status:200,overflow:false});
  }
  // Exercise form and empty/error states at each structural breakpoint.
  await page.goto(base+'/quan-tri/orders?q=__no_matching_order__');assert.equal(await page.locator('.ops-empty').count(),1);
  await page.goto(base+'/quan-tri/products/245/sua');assert.equal(await page.locator('[name=tensp]').inputValue(),'Hamberger phô mai');assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
 }
 await page.setViewportSize({width:1440,height:1000});
 await page.goto(base+'/quan-tri/orders?status=pending');await page.locator('.ops-order-table a.ops-order-id').first().click();
 const detailUrl=page.url();assert.match(await page.locator('[data-list-back]').getAttribute('href'),/status=pending/);
 await page.screenshot({path:'docs/operations/order-1440.png',fullPage:true});
 await page.setViewportSize({width:390,height:1000});await page.reload();await page.screenshot({path:'docs/operations/order-390.png',fullPage:true});assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
 // Validate and create a real order exclusively in the isolated test database.
 await page.goto(base+'/quan-tri/orders/new');
 await page.locator('[name=name]').fill('Khách kiểm thử trình duyệt');await page.locator('[name=tel]').fill('0900000000');await page.locator('[name=address]').fill('Địa chỉ test riêng');await page.locator('[name=email]').fill('operations-ui@example.test');await page.locator('[name="quantities[OPS-UI-MEAL]"]').fill('1');
 const form=await page.locator('form.ops-form').evaluate(f=>Object.fromEntries(new FormData(f)));
 await page.getByRole('button',{name:'Tạo đơn chờ xác nhận',exact:true}).click();await page.waitForURL(/\/orders\/\d+\/view$/);const createdUrl=page.url(),id=createdUrl.match(/orders\/(\d+)/)[1];
 // Retry same request key: must resolve to same order.
 const replay=await context.request.post(base+'/quan-tri/orders/new',{form});assert.equal(replay.url(),createdUrl);
 await page.reload();await page.getByRole('button',{name:'Đã xác nhận',exact:true}).click();await page.waitForLoadState();assert.match(await page.locator('.ops-order-summary').innerText(),/Đã xác nhận/);
 // Receipt is saved only after the server confirms it; native confirm is explicitly accepted.
 page.on('dialog',dialog=>dialog.accept());await page.locator('[name=amount]').fill('40000');await page.locator('[name=reference]').fill('UI-CASH-BROWSER');await page.getByRole('button',{name:'Ghi nhận tiền thực tế'}).click();await page.waitForLoadState();assert.match(await page.locator('.ops-order-summary').innerText(),/Đã thu/);
 // Invalid transition is rejected through a real HTTP request with CSRF.
 const token=await page.locator('[name=_token]').first().inputValue();await context.request.post(base+`/quan-tri/orders/${id}/action`,{form:{_token:token,action:'transition',status:'completed',version:'2'}});await page.reload();assert.match(await page.locator('.ops-order-summary').innerText(),/Đã xác nhận/);
 await page.goto(base+'/quan-tri/kitchen');await page.getByRole('button',{name:'Âm báo: tắt'}).click();assert.equal(await page.locator('[data-kitchen-sound]').getAttribute('aria-pressed'),'true');await page.getByRole('button',{name:'Âm báo: bật'}).click();
 // Reduced motion and keyboard focus use the same working surface.
 await page.emulateMedia({reducedMotion:'reduce'});await page.goto(base+'/quan-tri/orders');await page.keyboard.press('Tab');assert.equal(await page.locator('.skip-link').evaluate(e=>e===document.activeElement),true);
 assert.deepEqual(errors,[]);fs.writeFileSync('docs/operations/browser-checks.json',JSON.stringify({checks,flows:{filters:true,empty:true,forms:true,create:true,idempotency:true,transition:true,receipt:true,invalidTransition:true,kitchenSound:true,keyboard:true,reducedMotion:true},testOrder:id,errors},null,2));
 console.log(`Passed ${checks.length} screen/viewport checks and 11 interaction checks. Test order #${id}.`);await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
