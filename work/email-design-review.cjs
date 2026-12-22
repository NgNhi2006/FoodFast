const {chromium}=require('C:/Users/Nguyen Nhi/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{const b=await chromium.launch({channel:'chrome',headless:true});try{
 const p=await b.newPage(),html=fs.readFileSync(path.resolve(__dirname,'../docs/email-preview.html'),'utf8'),results=[];
 for(const width of [1440,390,320]){
  await p.setViewportSize({width,height:1000});await p.setContent(html);
  assert.equal(await p.locator('[dir=ltr]').innerText(),'123456');
  assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  const selection=await p.locator('[dir=ltr]').evaluate(el=>{const range=document.createRange();range.selectNodeContents(el);const s=getSelection();s.removeAllRanges();s.addRange(range);return s.toString();});
  assert.equal(selection,'123456');await p.evaluate(()=>getSelection().removeAllRanges());
  assert.equal(await p.locator('script,input,button').count(),0);
  await p.screenshot({path:path.resolve(__dirname,'../docs/security-screenshots/email-design-'+width+'.png'),fullPage:true});results.push({width,noOverflow:true,codeSelectableWithoutSpaces:true});
 }
 fs.writeFileSync(path.resolve(__dirname,'../docs/email-design-review.json'),JSON.stringify({preview:'Browser render of email HTML; not a Gmail/Outlook rendering guarantee. Text selection checked; system clipboard not modified.',demoCode:true,results},null,2));console.log('PASS: HTML renders at 1440/390/320; six contiguous digits can be selected without extra spaces; no fake controls.');
}finally{await b.close();}})().catch(e=>{console.error(e.message);process.exitCode=1;});
