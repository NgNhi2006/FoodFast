const authToast = document.querySelector('[data-auth-toast]');
if (authToast) {
 window.setTimeout(() => authToast.remove(), 3500);
}

const menuToggle=document.querySelector('.menu-toggle');
const mainNav=document.querySelector('#main-nav');
if(menuToggle && mainNav){
 const setMenu=open=>{
  menuToggle.setAttribute('aria-expanded',String(open));
  menuToggle.setAttribute('aria-label',open?'Đóng menu':'Mở menu');
  mainNav.classList.toggle('is-open',open);
 };
 menuToggle.addEventListener('click',()=>setMenu(!mainNav.classList.contains('is-open')));
 const dismiss=event=>{
  if(mainNav.classList.contains('is-open')&&!mainNav.contains(event.target)&&!menuToggle.contains(event.target))setMenu(false);
 };
 document.addEventListener('pointerdown',dismiss);
 document.addEventListener('focusin',dismiss);
 document.addEventListener('keydown',event=>{
  if(event.key==='Escape' && mainNav.classList.contains('is-open')){setMenu(false);menuToggle.focus();}
 });
}
document.addEventListener('keydown',event=>{
 if(event.key==='Escape'){
  document.querySelectorAll('details.account-menu[open]').forEach(el=>{el.removeAttribute('open');el.querySelector('summary').focus();});
 }
});
document.querySelectorAll('[data-step]').forEach(button=>button.addEventListener('click',()=>{
 const input=button.parentElement.querySelector('input');
 input.value=Math.min(Number(input.max)||999,Math.max(Number(input.min)||1,(Number(input.value)||1)+Number(button.dataset.step)));
 input.dispatchEvent(new Event('change',{bubbles:true}));
}));
document.addEventListener('keydown',event=>{if(event.key==='Escape'){document.querySelectorAll('.menu-categories[open]').forEach(menu=>{menu.removeAttribute('open');menu.querySelector('summary').focus();});}});
document.addEventListener('click',event=>{document.querySelectorAll('.menu-categories[open]').forEach(menu=>{if(!menu.contains(event.target))menu.removeAttribute('open');});});
document.querySelectorAll('[data-password]').forEach(button=>button.addEventListener('click',()=>{
 const input=document.getElementById(button.dataset.password);
 const visible=input.type==='password';input.type=visible?'text':'password';
 button.textContent=visible?'Ẩn':'Hiện';button.setAttribute('aria-label',visible?'Ẩn mật khẩu':'Hiện mật khẩu');
}));
document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{
 if(!window.confirm(form.dataset.confirm)) event.preventDefault();
}));
document.querySelector('[data-table-search]')?.addEventListener('input',function(){
 const search=this.value.trim().toLocaleLowerCase('vi');
 let visible=0;
 document.querySelectorAll('[data-table-row]').forEach(row=>{row.hidden=!row.textContent.toLocaleLowerCase('vi').includes(search);if(!row.hidden)visible++;});
 const count=document.querySelector('[data-visible-count]');if(count)count.textContent=visible;
 const empty=document.querySelector('[data-table-empty]');if(empty)empty.hidden=visible>0;
});

document.querySelector('[data-table-reset]')?.addEventListener('click',()=>{
 const input=document.querySelector('[data-table-search]');input.value='';input.dispatchEvent(new Event('input'));input.focus();
});
document.querySelectorAll('.quantity-control input').forEach(input=>{
 const sync=()=>input.parentElement.querySelectorAll('[data-step]').forEach(button=>{
  button.disabled=Number(button.dataset.step)<0?Number(input.value)<=Number(input.min):Number(input.value)>=Number(input.max);
 });
 input.addEventListener('change',sync);input.addEventListener('input',sync);sync();
});
document.addEventListener('click',event=>{
 document.querySelectorAll('details.account-menu[open]').forEach(menu=>{if(!menu.contains(event.target))menu.open=false;});
});
// Keep native form submissions and CSRF; show progress only after validation and confirmation.
document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',event=>{
 if(event.defaultPrevented || !form.checkValidity() || form.hasAttribute('data-kds-transition'))return;
 if(form.getAttribute('aria-busy')==='true'){event.preventDefault();return;}
 form.setAttribute('aria-busy','true');
 const button=event.submitter || form.querySelector('button[type=submit]');
 if(button?.name){const submitted=document.createElement('input');submitted.type='hidden';submitted.name=button.name;submitted.value=button.value;submitted.dataset.submitterValue='true';form.append(submitted);}
 if(button && !button.disabled){button.dataset.originalText=button.innerHTML;button.disabled=true;button.textContent=form.hasAttribute('data-checkout')?'Đang đặt hàng…':form.method==='get'?'Đang tìm…':'Đang xử lý…';}
}));
window.addEventListener('pageshow',()=>{
 document.querySelectorAll('[data-submitter-value]').forEach(input=>input.remove());
 document.querySelectorAll('form[aria-busy]').forEach(form=>form.removeAttribute('aria-busy'));
 document.querySelectorAll('[data-original-text]').forEach(button=>{button.disabled=false;button.innerHTML=button.dataset.originalText;delete button.dataset.originalText;});
});
// Associate server validation messages with their fields without changing validation rules.
document.querySelectorAll('[data-error-field]').forEach(error=>{
 const field=document.querySelector(`[name="${CSS.escape(error.dataset.errorField)}"]`);
 if(field){field.setAttribute('aria-invalid','true');field.setAttribute('aria-describedby',error.id);}
});
document.querySelector('[data-error-summary]')?.focus();
const adminNavigation=document.querySelector('.admin-sidebar nav');
if(adminNavigation && adminNavigation.scrollWidth>adminNavigation.clientWidth){
 const active=adminNavigation.querySelector('.active');if(active)adminNavigation.scrollLeft=Math.max(0,active.offsetLeft-adminNavigation.offsetLeft-12);
}
