const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('fs'),assert=require('assert/strict');
(async()=>{
 fs.mkdirSync('docs/account-redesign',{recursive:true});const b=await chromium.launch({channel:'chrome',headless:true}),results=[];
 for(const width of [1440,1024,768,390,320]){
  const context=await b.newContext({viewport:{width,height:950}}),p=await context.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));
  await p.addInitScript(()=>{const original=Date.now;window.__authClock=0;Date.now=()=>original()+window.__authClock;});
  let mode='ok',sends=0,resends=0,verifies=0;
  await p.route('**/dang-ky',async r=>{
   if(r.request().method()!=='POST'){await r.continue();return;}
   sends++;
   if(mode==='validation'){await r.fulfill({status:422,json:{message:'Kiểm tra thông tin',errors:{tendangnhap:['Tên đăng nhập đã được sử dụng.']}}});return;}
   if(mode==='mail'){await r.fulfill({status:503,json:{errors:{email:['Chưa gửi được email xác nhận. Hãy thử lại sau.']}}});return;}
   if(mode==='network'){await r.abort();return;}
   await new Promise(resolve=>setTimeout(resolve,120));await r.fulfill({json:{sent:true,maskedEmail:'kh***@example.test',retryAfter:60}});
  });
  await p.route('**/dang-ky/gui-lai-ma',async r=>{resends++;if(mode==='resend-fail')await r.fulfill({status:503,json:{message:'Chưa gửi được mã. Mã trước vẫn giữ thời hạn cũ.'}});else await r.fulfill({json:{sent:true,retryAfter:60,message:'Đã gửi mã mới. Hãy dùng mã trong email mới nhất.'}});});
  await p.route('**/dang-ky/xac-nhan-email',async r=>{
   if(r.request().method()!=='POST'){await r.continue();return;}
   verifies++;if(!r.request().postData().includes('654321'))await r.fulfill({status:422,json:{errors:{code:['Mã xác nhận chưa đúng. Bạn còn 4 lần thử.']}}});
   else await r.fulfill({json:{verified:true,loginUrl:'http://127.0.0.1:8012/dang-nhap',csrfToken:'preview-session-token'}});
  });
  await p.goto('http://127.0.0.1:8012/dang-nhap');await p.evaluate(()=>document.fonts.ready);
  assert.equal(await p.locator('#username').getAttribute('autocomplete'),'username');assert.equal(await p.locator('#password').getAttribute('autocomplete'),'current-password');
  await p.screenshot({path:`docs/account-redesign/login-${width}.png`,fullPage:true});
  await p.goto('http://127.0.0.1:8012/dang-ky');await p.evaluate(()=>document.fonts.ready);
  await p.screenshot({path:`docs/account-redesign/register-${width}.png`,fullPage:true});const url=p.url();
  const fill=async()=>{await p.locator('#fullname').fill('Khách xem thử');await p.locator('#username').fill('khach-xem-thu');await p.locator('#email').fill('khach@example.test');await p.locator('#password').fill('A sample passphrase 2026');await p.locator('#password-confirm').fill('A sample passphrase 2026');};await fill();
  await p.locator('#password-confirm').fill('Another passphrase 2026');await p.locator('[data-register-form] [type=submit]').click();assert.equal(sends,0);await p.locator('#password-confirm').fill('A sample passphrase 2026');
  mode='validation';await p.locator('[data-register-form] [type=submit]').click();await p.waitForFunction(()=>document.querySelector('#username').getAttribute('aria-invalid')==='true');assert.equal(p.url(),url);
  mode='mail';await p.locator('[data-register-form] [type=submit]').click();await p.waitForFunction(()=>document.querySelector('#email').getAttribute('aria-invalid')==='true');assert(await p.locator('[data-register-form]').isVisible());
  mode='ok';await p.locator('[data-password=password]').click();assert.equal(await p.locator('#password').getAttribute('type'),'text');
  await p.locator('[data-register-form]').evaluate(f=>{f.requestSubmit();f.requestSubmit()});await p.locator('[data-register-verification]:visible').waitFor();assert.equal(sends,3);
  assert.equal(p.url(),url);assert.equal(await p.locator('#password').inputValue(),'');assert.equal(await p.locator('#password-confirm').inputValue(),'');assert.equal(await p.locator('#password').getAttribute('type'),'password');assert.equal(await p.locator('[data-resend-button]').isDisabled(),true);
  await p.waitForTimeout(250);await p.screenshot({path:`docs/account-redesign/code-${width}.png`,fullPage:true});
  await p.evaluate(()=>window.__authClock+=61000);await p.waitForFunction(()=>!document.querySelector('[data-resend-button]').disabled);
  await p.locator('#email-code').fill('123456');mode='resend-fail';await p.locator('[data-resend-button]').click();await p.waitForFunction(()=>document.querySelector('[data-auth-feedback]').textContent.includes('Mã trước'));assert.equal(await p.locator('#email-code').inputValue(),'123456');
  mode='ok';await p.locator('[data-resend-button]').click();await p.waitForFunction(()=>document.querySelector('[data-auth-feedback]').textContent.includes('Đã gửi mã mới'));assert.equal(await p.locator('#email-code').inputValue(),'');assert.equal(await p.locator('[data-resend-button]').isDisabled(),true);assert.equal(resends,2);
  await p.locator('#email-code').fill('12ab34');assert.equal(await p.locator('#email-code').inputValue(),'1234');await p.locator('[data-verify-form] [type=submit]').click();assert.equal(verifies,0);
  await p.locator('#email-code').fill('123456');await p.locator('[data-verify-form] [type=submit]').click();await p.locator('#code-error').filter({hasText:'Mã xác nhận chưa đúng'}).waitFor();assert.equal(p.url(),url);
  await p.locator('#email-code').fill('654321');await p.locator('[data-verify-form] [type=submit]').click();await p.locator('[data-registration-success]:visible').waitFor();assert.equal(p.url(),url);assert.equal(await p.locator('meta[name=csrf-token]').getAttribute('content'),'preview-session-token');
  assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);assert.deepEqual(errors,[]);
  await p.waitForTimeout(250);await p.screenshot({path:`docs/account-redesign/success-${width}.png`,fullPage:true});
  // Editing and uncertain network results keep the account details form usable.
  await p.goto('http://127.0.0.1:8012/dang-ky?edit=1');await fill();await p.locator('[data-register-form] [type=submit]').click();await p.locator('[data-register-verification]:visible').waitFor();assert.equal(new URL(p.url()).searchParams.has('edit'),false);
  await p.locator('[data-edit-registration]').click();assert(await p.locator('[data-register-form]').isVisible());assert.equal(await p.locator('#email').inputValue(),'khach@example.test');assert.equal(await p.locator('#password').inputValue(),'');
  await fill();mode='network';await p.locator('[data-register-form] [type=submit]').click();await p.waitForFunction(()=>document.querySelector('[data-auth-feedback]').textContent.includes('Chưa nhận được phản hồi'));assert.equal(await p.locator('[data-register-form] [type=submit]').isEnabled(),true);
  results.push({width,loginAndRegisterLayout:true,samePageCode:true,fieldErrors:true,passwordConfirmation:true,passwordsCleared:true,resendCooldown:true,resendFailurePreservesCode:true,wrongCode:true,inlineSuccess:true,csrfRefresh:true,edit:true,networkRecovery:true,errors});await context.close();
 }
 fs.writeFileSync('docs/account-redesign/checks.json',JSON.stringify(results,null,2));console.log(JSON.stringify(results,null,2));await b.close();
})().catch(e=>{console.error(e);process.exit(1)});
