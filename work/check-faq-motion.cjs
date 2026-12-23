const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');const assert=require('assert/strict'),fs=require('fs');
(async()=>{const b=await chromium.launch({channel:'chrome',headless:true}),checks=[];
for(const width of [1440,390]){const p=await b.newPage({viewport:{width,height:1000}});await p.goto('http://127.0.0.1:8012/');await p.evaluate(()=>document.fonts.ready);const d=p.locator('.brand-faq-list details').nth(0),s=d.locator('summary');
assert.ok(await p.evaluate(()=>CSS.supports('interpolate-size','allow-keywords')&&CSS.supports('selector(details::details-content)')));
const h=()=>d.evaluate(e=>parseFloat(getComputedStyle(e,'::details-content').blockSize));
await h();await s.click();await h();await p.waitForTimeout(100);const opening=await h();await p.waitForTimeout(360);const expanded=await h();assert.ok(opening>0&&opening<expanded,JSON.stringify({opening,expanded}));
await s.click();await p.waitForTimeout(40);const closing=await h();await p.waitForTimeout(280);const collapsed=await h();assert.ok(closing>0&&closing<expanded);assert.equal(collapsed,0);
await s.click();await p.waitForTimeout(50);await s.click();await p.waitForTimeout(40);await s.click();await p.waitForTimeout(360);assert.equal(await d.getAttribute('open'),'');assert.ok(await h()>0);
await p.locator('.brand-faq-list summary').nth(1).click();await p.waitForTimeout(360);assert.equal(await p.locator('.brand-faq-list details[open]').count(),1);assert.equal(await h(),0);
await p.emulateMedia({reducedMotion:'reduce'});await s.focus();await p.keyboard.press('Enter');assert.equal(await d.getAttribute('open'),'');assert.equal(await d.evaluate(e=>e.getAnimations({subtree:true}).length),0);await p.keyboard.press('Enter');assert.equal(await h(),0);
checks.push({width,opening,expanded,closing,collapsed,rapidToggle:'passed',exclusiveOpening:'passed',keyboard:'passed',reducedMotion:'passed'});await p.close();}
fs.writeFileSync('docs/home-guide/motion-checks.json',JSON.stringify(checks,null,2));await b.close();console.log('Passed smooth opening/closing at desktop and mobile, interrupted toggles, exclusive questions, keyboard and reduced motion.');})().catch(e=>{console.error(e);process.exit(1)});
