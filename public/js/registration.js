(() => {
 const page=document.querySelector('[data-account-page]'),details=page?.querySelector('[data-register-form]');
 if(!details||!window.fetch)return;
 const verify=page.querySelector('[data-register-verification]'),verifyForm=page.querySelector('[data-verify-form]'),resend=page.querySelector('[data-resend-form]');
 const resendButton=page.querySelector('[data-resend-button]'),feedback=page.querySelector('[data-auth-feedback]'),code=verifyForm.querySelector('[name=code]'),success=page.querySelector('[data-registration-success]');
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');let busy=false,retryAt=Date.now()+Number(verify.dataset.retryAfter||0)*1000;
 const syncResend=()=>{const seconds=Math.max(0,Math.ceil((retryAt-Date.now())/1000));resendButton.disabled=busy||seconds>0;resendButton.textContent=seconds?`Gửi lại sau ${seconds}s`:'Gửi lại mã';};
 const note=(text,error=false)=>{feedback.textContent=text;feedback.classList.toggle('is-error',error);feedback.hidden=!text;};
 const clearErrors=()=>{page.querySelectorAll('[data-auth-error]').forEach(el=>el.textContent='');page.querySelectorAll('[aria-invalid]').forEach(el=>el.removeAttribute('aria-invalid'));note('');};
 const report=data=>{
  let first=null;
  Object.entries(data.errors||{}).forEach(([name,messages])=>{
   const field=page.querySelector(`[name="${CSS.escape(name)}"]`),error=page.querySelector(`[data-auth-error="${CSS.escape(name)}"]`);
   if(error)error.textContent=messages[0];if(field){field.setAttribute('aria-invalid','true');if(error&&!field.getAttribute('aria-describedby')?.includes(error.id))field.setAttribute('aria-describedby',`${field.getAttribute('aria-describedby')||''} ${error.id}`.trim());if(field.getClientRects().length)first??=field;}
  });
  note(Object.keys(data.errors||{}).length?'Kiểm tra lại thông tin bên dưới.':data.message||'Chưa thực hiện được. Vui lòng thử lại.',true);
  (first||feedback).focus({preventScroll:true});if(first)first.scrollIntoView({block:'nearest',behavior:reduced.matches?'instant':'smooth'});
 };
 const showCode=(email,seconds)=>{
  const url=new URL(location.href);if(url.searchParams.has('edit')){url.searchParams.delete('edit');history.replaceState(null,'',url.pathname+url.search+url.hash);}
  details.hidden=true;verify.hidden=false;success.hidden=true;verify.classList.add('is-entering');
  page.querySelector('[data-masked-email]').textContent=email;retryAt=Date.now()+Number(seconds||0)*1000;syncResend();
  details.querySelectorAll('[name=matkhau],[name=matkhau_confirmation]').forEach(el=>{
   el.value='';el.type='password';el.setCustomValidity('');
   const toggle=details.querySelector(`[data-password="${el.id}"]`);if(toggle){toggle.textContent='Hiện';toggle.setAttribute('aria-label','Hiện mật khẩu');}
  });
  code.value='';code.focus({preventScroll:true});code.scrollIntoView({block:'nearest',behavior:reduced.matches?'instant':'smooth'});
 };
 const send=async(form,operation)=>{
  if(busy||!form.reportValidity())return;busy=true;clearErrors();
  const button=form.querySelector('[type=submit]'),original=button.innerHTML;
  button.disabled=true;button.setAttribute('aria-busy','true');button.textContent=operation==='begin'?'Đang gửi mã…':operation==='verify'?'Đang xác nhận…':'Đang gửi lại…';syncResend();
  try{
   const response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
   if(response.status===419){report({message:'Phiên đăng ký đã hết hạn. Hãy tải lại trang để tiếp tục.'});return;}
   let data;try{data=await response.json();}catch{throw new Error('response');}
   if(!response.ok){if(operation==='resend'&&Number.isFinite(data.retryAfter))retryAt=Date.now()+data.retryAfter*1000;report(data);return;}
   if(operation==='begin'){
    if(!data.sent||!data.maskedEmail)throw new Error('response');
    showCode(data.maskedEmail,data.retryAfter);note('Đã gửi mã. Kiểm tra cả thư rác nếu chưa thấy email.');
   }else if(operation==='verify'){
    if(!data.verified)throw new Error('response');
    if(data.csrfToken){document.querySelectorAll('input[name=_token]').forEach(el=>el.value=data.csrfToken);document.querySelector('meta[name=csrf-token]')?.setAttribute('content',data.csrfToken);}
    details.reset();verifyForm.reset();details.hidden=verify.hidden=true;success.hidden=false;success.classList.add('is-entering');note('');success.focus({preventScroll:true});success.scrollIntoView({block:'nearest',behavior:reduced.matches?'instant':'smooth'});
   }else{
    if(!data.sent)throw new Error('response');
    retryAt=Date.now()+Number(data.retryAfter||60)*1000;code.value='';note(data.message||'Đã gửi mã mới. Hãy dùng email mới nhất.');code.focus({preventScroll:true});
   }
  }catch{note('Chưa nhận được phản hồi. Hãy tải lại trang để kiểm tra trạng thái đăng ký.',true);}
  finally{busy=false;button.disabled=false;button.removeAttribute('aria-busy');button.innerHTML=original;syncResend();}
 };
 [[details,'begin'],[verifyForm,'verify'],[resend,'resend']].forEach(([form,operation])=>form.addEventListener('submit',event=>{event.preventDefault();if(operation==='resend'&&Date.now()<retryAt)return;send(form,operation);},true));
 page.querySelector('[data-edit-registration]').addEventListener('click',event=>{
  event.preventDefault();if(busy)return;clearErrors();verify.hidden=success.hidden=true;details.hidden=false;details.querySelector('[name=tendangnhap]').focus({preventScroll:true});details.scrollIntoView({block:'nearest',behavior:reduced.matches?'instant':'smooth'});
 });
 code.addEventListener('input',()=>{code.value=code.value.replace(/\D/g,'').slice(0,6);});
 const password=details.querySelector('[name=matkhau]'),confirm=details.querySelector('[name=matkhau_confirmation]');
 const match=()=>confirm.setCustomValidity(confirm.value&&confirm.value!==password.value?'Mật khẩu nhập lại chưa khớp.':'');password.addEventListener('input',match);confirm.addEventListener('input',match);
 syncResend();setInterval(syncResend,1000);document.addEventListener('visibilitychange',syncResend);
})();
