const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs');const path=require('node:path');const assert=require('node:assert/strict');
const base='http://127.0.0.1:8013';const root=path.resolve(__dirname,'..');const out=path.join(root,'docs/screenshots');fs.mkdirSync(out,{recursive:true});
const credentials=JSON.parse(fs.readFileSync(path.join(__dirname,'ui-credentials.json')));
const results=[];const consoleErrors=[];
async function main(){
 const browser=await chromium.launch({channel:'chrome',headless:true});
 const context=await browser.newContext({viewport:{width:1440,height:1000}});const page=await context.newPage();page.on('pageerror',e=>consoleErrors.push(e.message));page.on('dialog',d=>d.accept());
 const visit=async(url)=>{const r=await page.goto(base+url);await page.evaluate(()=>document.fonts.ready);await page.waitForFunction(()=>[...document.images].filter(i=>{const r=i.getBoundingClientRect();return r.width>0&&r.height>0&&r.bottom>0&&r.top<innerHeight;}).every(i=>i.complete));return r;};
 const login=async(user)=>{await visit('/dang-nhap');await page.locator('#username').fill(user);await page.locator('#password').fill(credentials.password);await page.locator('.auth-panel button[type=submit]').click();await page.waitForURL(base+'/');};
 const shot=async(name)=>{await page.evaluate(async()=>{await Promise.all([...document.images].map(async image=>{image.loading='eager';try{await image.decode();}catch{}}));});await page.screenshot({path:path.join(out,name+'.png'),fullPage:true,animations:'disabled'});};
 const check=async(name,fn)=>{await fn();results.push({name,pass:true});console.log('PASS '+name);};
 const audit=async(name)=>{
  const data=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,missingLabels:[...document.querySelectorAll('input:not([type=hidden]),select,textarea')].filter(i=>!i.labels?.length&&!i.getAttribute('aria-label')).map(i=>i.name),brokenImages:[...document.images].filter(i=>{const r=i.getBoundingClientRect();return r.width>0&&r.height>0&&r.bottom>0&&r.top<innerHeight&&(!i.complete||!i.naturalWidth);}).map(i=>i.src),h1:document.querySelectorAll('h1').length}));
  assert.ok(data.scroll<=data.width+1,`${name}: horizontal overflow ${JSON.stringify(data)}`);assert.equal(data.missingLabels.length,0,name+' missing labels');assert.equal(data.brokenImages.length,0,name+' missing images');assert.equal(data.h1,1,name+' one h1');results.push({name:'layout '+name,pass:true,...data});
 };
 await check('guest admin redirects',async()=>{await visit('/quan-tri');assert.ok(page.url().endsWith('/dang-nhap'));});
 await check('registration and login',async()=>{
  await visit('/dang-ky');await page.locator('#username').fill('__ui_register');await page.locator('#password').fill(credentials.password);await page.locator('#password-confirm').fill(credentials.password);await page.locator('#fullname').fill('Khách giao diện');await page.locator('#email').fill('ui-foodfast@example.test');await shot('register-desktop');await page.locator('.auth-panel button[type=submit]').click();await require('./verify-ui-registration.cjs')(page);await login('__ui_register');
 });
 await check('customer 403 and forged POST',async()=>{
  await page.locator('.account-menu summary').click();assert.equal(await page.getByRole('link',{name:'Quản trị',exact:true}).count(),0);
  const r=await visit('/sanpham.php');assert.equal(r.status(),403);await shot('403-desktop');
  const statuses=await page.evaluate(async()=>{const token=document.querySelector('meta[name=csrf-token]').content;const values=[];for(const method of ['GET','POST','PUT','DELETE']){const r=await fetch('/quan-tri/products/245/xoa',{method,headers:{'X-CSRF-TOKEN':token}});values.push(r.status);}return values;});assert.deepEqual(statuses,[403,403,403,403]);
 });
 await check('search category URL reload and reset',async()=>{
  await visit('/thuc-don?nhom_id=3242');await page.locator('#search').fill('phô');await page.locator('.search-form button').click();await page.waitForURL('**/thuc-don?**');assert.equal(await page.locator('.product-card').count(),1);assert.ok(page.url().includes('nhom_id=3242'));await page.reload();assert.equal(await page.locator('.product-card').count(),1);await shot('catalog-filtered-desktop');await page.getByRole('link',{name:'Xóa bộ lọc',exact:true}).click();assert.equal(await page.locator('.product-card').count(),10);
  await visit('/thuc-don?timkiem=__no_such_meal');await shot('catalog-empty-desktop');assert.ok(await page.getByText('Chưa tìm thấy món phù hợp.',{exact:true}).isVisible());
 });
 await check('four photos and quantity',async()=>{
  await visit('/mon/245');assert.equal(await page.locator('[data-gallery]').count(),4);for(const thumb of await page.locator('[data-gallery]').all()){await thumb.click();assert.equal(await page.locator('#main-product-image').getAttribute('src'),await thumb.getAttribute('data-gallery'));}await page.locator('[data-step="1"]').click();assert.equal(await page.locator('#quantity').inputValue(),'2');await shot('detail-desktop');await page.getByRole('button',{name:'Thêm vào giỏ hàng',exact:true}).click();await page.waitForURL('**/gio-hang');
 });
 await check('cart update remove and checkout',async()=>{
  await page.locator('[name=soluong]').fill('3');await page.getByRole('button',{name:'Cập nhật',exact:true}).click();await page.waitForLoadState();assert.ok(await page.locator('.cart-total').innerText().then(t=>t.includes('123.000')));await shot('cart-desktop');
  await page.setViewportSize({width:390,height:844});await audit('cart-filled-mobile');await shot('cart-mobile');await page.setViewportSize({width:1440,height:1000});
  await page.locator('#hoten').fill('Khách giao diện');await page.locator('#dienthoai').fill('0901234567');await page.locator('#diachi').fill('Địa chỉ thử trong database test');await page.locator('#email').fill('ui-foodfast@example.test');await page.locator('[data-checkout] button[type=submit]').click();await page.waitForURL('**/don-hang');assert.ok((await page.locator('.order-panel').first().innerText()).includes('123.000'));await shot('orders-desktop');await page.setViewportSize({width:390,height:844});await audit('orders-filled-mobile');await shot('orders-mobile');await page.setViewportSize({width:1440,height:1000});
  await page.getByRole('button',{name:'Hủy đơn hàng',exact:true}).first().click();await page.waitForLoadState();assert.equal(await page.locator('.order-panel').count(),0);
  await visit('/mon/245');await page.getByRole('button',{name:'Thêm vào giỏ hàng',exact:true}).click();await page.waitForURL('**/gio-hang');await page.getByRole('button',{name:'Xóa',exact:true}).click();await page.waitForLoadState();assert.ok(await page.getByText('Giỏ hàng đang trống.',{exact:true}).isVisible());
 });
 await check('contact submission',async()=>{await visit('/lien-he');await page.locator('#hoten').fill('Kiểm thử UI');await page.locator('#sdt').fill('0987654321');await page.locator('#email').fill('ui-foodfast@example.test');await page.locator('#noidung').fill('Liên hệ kiểm thử riêng.');await page.getByRole('button',{name:'Gửi liên hệ'}).click();await page.waitForLoadState();assert.ok(await page.getByText('Đã gửi liên hệ thành công.',{exact:true}).isVisible());});
 await check('logout',async()=>{await page.locator('.account-menu summary').click();await page.getByRole('button',{name:'Đăng xuất',exact:true}).click();await page.waitForURL(base+'/');assert.ok(await page.getByRole('link',{name:'Đăng nhập',exact:true}).isVisible());});
 await login('__ui_admin');
 await check('admin management lists and forms',async()=>{
  for(const section of ['products','categories','accounts','contacts','orders','items']){await visit('/quan-tri/'+section);await audit('admin-'+section+'-desktop');await shot('admin-'+section+'-desktop');}
  for(const section of ['products','categories','accounts']){await visit('/quan-tri/'+section+'/them');await audit('admin-'+section+'-form-desktop');await shot('admin-'+section+'-form-desktop');}
 });
 await check('admin category create edit delete',async()=>{
  await visit('/quan-tri/categories/them');await page.locator('[name=id]').fill('987653');await page.locator('[name=tennhom]').fill('Nhóm thử UI');await page.locator('[name=ghichu]').fill('Ghi chú thử');await page.locator('.form-actions button').click();await page.waitForURL('**/quan-tri/categories');
  await visit('/quan-tri/categories/987653/sua');await page.locator('[name=tennhom]').fill('Nhóm sửa UI');await page.locator('.form-actions button').click();await page.waitForURL('**/quan-tri/categories');assert.ok(await page.getByText('Nhóm sửa UI',{exact:true}).isVisible());await page.locator('tr').filter({hasText:'Nhóm sửa UI'}).getByRole('button',{name:'Xóa',exact:true}).click();await page.waitForLoadState();
 });
 await check('admin account create edit delete',async()=>{
  await visit('/quan-tri/accounts/them');await page.locator('[name=tendangnhap]').fill('__ui_managed');await page.locator('[name=matkhau]').fill(credentials.password);await page.locator('[name=hoten]').fill('Tài khoản thử UI');await page.locator('.form-actions button').click();await page.waitForURL('**/quan-tri/accounts');await visit('/quan-tri/accounts/__ui_managed/sua');await page.locator('[name=hoten]').fill('Tài khoản sửa UI');await page.locator('.form-actions button').click();await page.waitForURL('**/quan-tri/accounts');await page.locator('tr').filter({hasText:'__ui_managed'}).getByRole('button',{name:'Xóa',exact:true}).click();await page.waitForLoadState();
 });
 await check('admin product four uploads create edit delete',async()=>{
  await visit('/quan-tri/products/them');await page.locator('[name=masp]').fill('__UI_MEAL');await page.locator('[name=tensp]').fill('Món thử UI');await page.locator('[name=nhom_id]').selectOption('3242');await page.locator('[name=dongiacu]').fill('50');await page.locator('[name=dongiamoi]').fill('41');for(const name of ['img1','img2','img3','img4'])await page.locator('[name='+name+']').setInputFiles(path.join(root,'public/upload/a1.jpg'));await page.locator('.form-actions button').click();await page.waitForURL('**/quan-tri/products');await visit('/quan-tri/products/__UI_MEAL/sua');await page.locator('[name=tensp]').fill('Món sửa UI');await page.locator('.form-actions button').click();await page.waitForURL('**/quan-tri/products');await page.locator('tr').filter({hasText:'Món sửa UI'}).getByRole('button',{name:'Xóa',exact:true}).click();await page.waitForLoadState();
 });
 await check('admin live table search and empty reset',async()=>{await visit('/quan-tri/products');await page.locator('[name=q]').fill('__missing');await page.getByRole('button',{name:'Tìm bản ghi'}).click();await page.waitForLoadState();assert.ok(await page.getByText('Không có bản ghi phù hợp.',{exact:true}).isVisible());await page.getByRole('link',{name:'Xóa tìm kiếm',exact:true}).click();await page.waitForLoadState();assert.equal(await page.locator('[data-visible-count]').textContent(),'10');});
 for(const size of [{width:1440,height:1000},{width:768,height:1024},{width:390,height:844},{width:360,height:800}]){
  await page.setViewportSize(size);const suffix=size.width>=1000?'desktop':size.width===768?'tablet':size.width===390?'mobile':'small';
  for(const [url,name] of [['/','home'],['/thuc-don','catalog'],['/mon/245','detail'],['/dang-nhap','login'],['/dang-ky','register'],['/gio-hang','cart-empty'],['/don-hang','orders-empty'],['/lien-he','contact'],['/tin-tuc','news'],['/gioi-thieu','about'],['/missing-page','404'],['/quan-tri/products','admin-products'],['/quan-tri/products/245/sua','admin-edit'],['/quan-tri/accounts','admin-accounts'],['/quan-tri/categories','admin-categories'],['/quan-tri/contacts','admin-contacts'],['/quan-tri/orders','admin-orders'],['/quan-tri/items','admin-items']]){
   await visit(url);await audit(name+'-'+suffix);if(suffix!=='small')await shot(name+'-'+suffix);
  }
 }
 await check('mobile menu keyboard escape and reduced motion',async()=>{
  await visit('/');await page.locator('.menu-toggle').click();assert.equal(await page.locator('.menu-toggle').getAttribute('aria-expanded'),'true');await page.keyboard.press('Escape');assert.equal(await page.locator('.menu-toggle').getAttribute('aria-expanded'),'false');assert.ok(await page.locator('.menu-toggle').evaluate(el=>el===document.activeElement));
  await page.emulateMedia({reducedMotion:'reduce'});assert.equal(await page.locator('.opening-copy').evaluate(el=>getComputedStyle(el).animationName),'none');await page.keyboard.press('Tab');
 });
 assert.deepEqual(consoleErrors,[]);fs.writeFileSync(path.join(root,'docs/ui-results.json'),JSON.stringify({results,consoleErrors},null,2));await browser.close();console.log('UI audit complete: '+results.length+' checks.');
}
main().catch(e=>{console.error(e);fs.writeFileSync(path.join(root,'docs/ui-results.json'),JSON.stringify({results,error:String(e),consoleErrors},null,2));process.exit(1);});
