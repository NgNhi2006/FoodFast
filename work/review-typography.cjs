const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const assert=require('assert/strict'),fs=require('fs');
(async()=>{
 const b=await chromium.launch({channel:'chrome',headless:true}),results=[],glyphs=[],fontUrls=new Set();
 for(const width of [1440,1280,1024,768,390,320]){
  const context=await b.newContext({viewport:{width,height:1000}}),p=await context.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));
  p.on('request',r=>{if(/\.woff2/.test(r.url()))fontUrls.add(r.url());});
  const paths=['/','/thuc-don','/mon/FF-MORNING-02','/dang-nhap','/dang-ky','/gioi-thieu','/lien-he','/tin-tuc'];
  for(const path of paths){
   await p.goto('http://127.0.0.1:8012'+path);await p.evaluate(()=>document.fonts.ready);
   assert((await p.locator('body').evaluate(e=>getComputedStyle(e).fontFamily)).includes('Be Vietnam Pro'));
   assert((await p.locator('h1').first().evaluate(e=>getComputedStyle(e).fontFamily)).includes('Noto Serif Display'));
   assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,`${width} ${path}`);
   if(path==='/'){
    assert.equal((await p.locator('#brand-hero-title').textContent()).replace(/\s+/g,' ').trim(),'Đánh thức vị giác.');
    const fit=await p.locator('#brand-hero-title').evaluate(e=>{const parent=e.parentElement.getBoundingClientRect(),r=e.getBoundingClientRect();return r.left>=parent.left&&r.right<=parent.right&&e.scrollWidth<=e.clientWidth+1});assert(fit);
    const nav=await p.locator('.main-nav').evaluate(e=>{if(getComputedStyle(e).display==='none')return true;const n=e.getBoundingClientRect(),a=document.querySelector('.header-actions').getBoundingClientRect(),brand=document.querySelector('.site-header .brand').getBoundingClientRect();return n.right<=a.left+1&&n.left>=brand.right-1});assert(nav,`${width} header overlap`);
   }
   if([1440,390].includes(width))await p.screenshot({path:`docs/typography-v2/${path==='/'?'home':path.split('/').at(-1)}-${width}.png`,fullPage:path==='/thuc-don'});
  }
  // The photograph viewer still opens and keeps the new interface font.
  await p.goto('http://127.0.0.1:8012/mon/FF-MORNING-02');await p.locator('[data-image-open]').click();await p.locator('[data-image-canvas] img').waitFor();await p.locator('[data-image-next]').click();await p.keyboard.press('Escape');await p.waitForFunction(()=>!document.querySelector('dialog').open);
  // Cart and product-only admin view use unsaved fixtures, never customer/admin data.
  for(const [name,file,url] of [['cart','work/cart-preview.html','/gio-hang'],['admin','work/admin-type-preview.html','/quan-tri/products']]){
   await p.route('**'+url,r=>r.fulfill({contentType:'text/html',body:fs.readFileSync(file,'utf8')}));await p.goto('http://127.0.0.1:8012'+url);await p.evaluate(()=>document.fonts.ready);
   assert((await p.locator('body').evaluate(e=>getComputedStyle(e).fontFamily)).includes('Be Vietnam Pro'));
   assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,`${width} ${name}`);
   if([1440,390].includes(width))await p.screenshot({path:`docs/typography-v2/${name}-${width}.png`,fullPage:true});
  }
  assert.deepEqual(errors,[]);results.push({width,pages:paths.length+2,bodyAndHeadingFonts:true,overflow:false,headerOverlap:false,heroFits:true,photoViewer:true,errors});await context.close();
 }
 // Inspect actual rendered glyph sources, including decomposed Vietnamese marks.
 const p=await b.newPage();await p.goto('http://127.0.0.1:8012/');const cdp=await p.context().newCDPSession(p);await cdp.send('DOM.enable');await cdp.send('CSS.enable');
 const sample='Đánh thức vị giác. Bếp Sớm ăâđêôơư ĂÂĐÊÔƠƯ àáảãạ ằắẳẵặ ầấẩẫậ èéẻẽẹ ềếểễệ ìíỉĩị òóỏõọ ồốổỗộ ờớởỡợ ùúủũụ ừứửữự ỳýỷỹỵ ÀÁẢÃẠ ẰẮẲẴẶ ẦẤẨẪẬ ÈÉẺẼẸ ỀẾỂỄỆ ÌÍỈĨỊ ÒÓỎÕỌ ỒỐỔỖỘ ỜỚỞỠỢ ÙÚỦŨỤ ỪỨỬỮỰ ỲÝỶỸỴ 1234567890 ₫';
 for(const [family,weight,style] of [['Be Vietnam Pro',400,'normal'],['Be Vietnam Pro',500,'normal'],['Be Vietnam Pro',600,'normal'],['Be Vietnam Pro',700,'normal'],['Noto Serif Display',500,'normal'],['Noto Serif Display',500,'italic']]){
  await p.evaluate(async({family,weight,style,sample})=>{document.querySelector('#font-probe')?.remove();const el=document.createElement('div');el.id='font-probe';el.textContent=sample+' '+sample.normalize('NFD');el.style.cssText=`font-family:"${family}";font-weight:${weight};font-style:${style};font-size:32px;position:absolute;left:-10000px`;document.body.append(el);await document.fonts.load(`${style} ${weight} 32px "${family}"`,el.textContent);el.getBoundingClientRect();},{family,weight,style,sample});
  const root=await cdp.send('DOM.getDocument'),{nodeId}=await cdp.send('DOM.querySelector',{nodeId:root.root.nodeId,selector:'#font-probe'}),{fonts}=await cdp.send('CSS.getPlatformFontsForNode',{nodeId});
  assert(fonts.length>0);assert(fonts.every(f=>f.isCustomFont&&f.familyName.startsWith(family)),JSON.stringify(fonts));glyphs.push({family,weight,style,completeVietnameseNFCandNFD:true,fonts});
 }
 assert([...fontUrls].every(url=>url.startsWith('http://127.0.0.1:8012/fonts/bep-som/')));
 fs.writeFileSync('docs/typography-v2/checks.json',JSON.stringify({results,glyphs,fontUrls:[...fontUrls]},null,2));console.log(JSON.stringify({viewports:results.length,pageChecks:results.reduce((n,r)=>n+r.pages,0),glyphChecks:glyphs.length,localFonts:true,allPassed:true}));await b.close();
})().catch(e=>{console.error(e);process.exit(1)});
