const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('fs'),assert=require('assert/strict');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});const results=[],errors=[];
 for(const width of [1440,390,320]){
  const page=await browser.newPage({viewport:{width,height:1000}});page.on('pageerror',e=>errors.push(e.message));
  await page.goto('http://127.0.0.1:8012/duyet-banner.html');await page.evaluate(()=>document.fonts.ready);
  assert.equal(await page.locator('[data-options] button').count(),10);
  for(let n=1;n<=10;n++){
   await page.locator('[data-options] button').nth(n-1).click();
   const info=await page.locator('[data-stage] .banner-demo').evaluate(el=>({
    text:el.querySelector('h2').textContent,
    pageOverflow:document.documentElement.scrollWidth>innerWidth,
    clipped:[...el.querySelectorAll('h2 span,h2 em,p,a')].filter(x=>getComputedStyle(x).display!=='none').some(x=>x.scrollWidth>x.clientWidth+2),
    broken:[...el.querySelectorAll('img')].some(i=>!i.complete||!i.naturalWidth)
   }));
   assert.equal(info.pageOverflow,false,`Page overflow ${width}/${n}`);assert.equal(info.clipped,false,`Text clipped ${width}/${n}`);assert.equal(info.broken,false);
   results.push({width,variant:n,...info});
   if(width===1440||width===390)await page.locator('[data-stage]').screenshot({path:`docs/banner-options/sample-${String(n).padStart(2,'0')}-${width}.png`});
  }
  await page.locator('[data-next]').click();assert.match(page.url(),/#01$/);await page.locator('[data-prev]').click();assert.match(page.url(),/#10$/);
  await page.locator('[data-options] button').nth(0).focus();await page.keyboard.press('ArrowRight');assert.match(page.url(),/#01$/);
  await page.locator('[data-overview]').click();assert.equal(await page.locator('[data-grid] .sample-card').count(),10);
  await page.locator('[data-view="6"]').click();assert.match(page.url(),/#07$/);await page.reload();assert.equal(await page.locator('[data-options] button[aria-pressed=true]').textContent(),'07');
  await page.goto('http://127.0.0.1:8012/');assert.equal(await page.locator('.brand-contact a').getAttribute('href'),'http://127.0.0.1:8012/lien-he');
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
  await page.close();
 }
 assert.deepEqual(errors,[]);fs.writeFileSync('docs/banner-options/checks.json',JSON.stringify({results,errors,navigation:'passed',homeContact:'passed'},null,2));await browser.close();console.log('Passed: 30 banner layouts, 3 viewport sizes, navigation, reload, keyboard, contact link, no page errors.');
})().catch(e=>{console.error(e);process.exit(1)});
