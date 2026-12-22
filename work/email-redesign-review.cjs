const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{const b=await chromium.launch({channel:'chrome',headless:true});try{
 const p=await b.newPage(),results=[];
 for(const kind of['code','reset'])for(const width of[1440,390,320]){
  await p.setViewportSize({width,height:1000});await p.setContent(fs.readFileSync(path.resolve(__dirname,'../docs/'+(kind==='reset'?'email-reset-preview.html':'email-preview.html')),'utf8'));
  assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  if(kind==='code'){
   const selected=await p.locator('[dir=ltr]').evaluate(el=>{const r=document.createRange();r.selectNodeContents(el);const s=getSelection();s.removeAllRanges();s.addRange(r);return s.toString();});assert.equal(selected,'123456');await p.evaluate(()=>getSelection().removeAllRanges());
  }else{const button=p.getByRole('link',{name:'Đặt lại mật khẩu',exact:true});assert.ok(await button.isVisible());assert.equal(await button.getAttribute('href'),await p.locator('a').last().getAttribute('href'));assert.ok((await button.boundingBox()).height>=44);}
  await p.screenshot({path:path.resolve(__dirname,'../docs/security-screenshots/email-v2-'+kind+'-'+width+'.png'),fullPage:true});results.push({kind,width,passed:true});
 }
 fs.writeFileSync(path.resolve(__dirname,'../docs/email-redesign-review.json'),JSON.stringify({results,scope:'Browser rendering of explicitly labeled examples; no Gmail or Outlook rendering guarantee'},null,2));console.log('PASS six email renders; selectable code, real CTA href and matching fallback, minimum 44px action, no horizontal overflow.');
}finally{await b.close();}})().catch(e=>{console.error(e.message);process.exitCode=1;});
