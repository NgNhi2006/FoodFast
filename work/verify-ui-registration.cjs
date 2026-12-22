const fs=require('node:fs'),path=require('node:path');
module.exports=async function verifyRegistration(page){
 await page.waitForURL('**/dang-ky/xac-nhan-email');
 const messages=JSON.parse(fs.readFileSync(path.join(__dirname,'smtp-test-messages.json')));
 const body=messages.at(-1).split(/\r?\n\r?\n/).slice(1).join('\n').replace(/=\r?\n/g,'').replace(/=([0-9A-F]{2})/g,(_,h)=>String.fromCharCode(parseInt(h,16)));
 const match=body.match(/: ([0-9]{6})\b/);if(!match)throw Error('Registration SMTP test code missing');
 await page.locator('#email-code').fill(match[1]);await page.getByRole('button',{name:'Xác nhận và tạo tài khoản',exact:true}).click();await page.waitForURL('**/dang-nhap');
};
