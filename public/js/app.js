const authToast = document.querySelector('[data-auth-toast]');
if (authToast) {
 window.setTimeout(() => authToast.remove(), 3500);
}

document.querySelector('.menu-toggle')?.addEventListener('click',function(){
 const open=this.getAttribute('aria-expanded')!=='true';
 this.setAttribute('aria-expanded',String(open));
 document.querySelector('.main-nav').classList.toggle('is-open',open);
});
document.addEventListener('keydown',event=>{
 if(event.key==='Escape'){
  const toggle=document.querySelector('.menu-toggle');
  if(toggle?.getAttribute('aria-expanded')==='true'){toggle.setAttribute('aria-expanded','false');document.querySelector('.main-nav').classList.remove('is-open');toggle.focus();}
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
document.querySelectorAll('[data-gallery]').forEach(button=>button.addEventListener('click',()=>{
 const main=document.getElementById('main-product-image');
 if(button.dataset.galleryRetina) main.srcset=button.dataset.galleryRetina+' 2x';
 else main.removeAttribute('srcset');
 main.src=button.dataset.gallery;
 const picture=main.closest('[data-food-picture]');
 if(picture){
  const filename=button.dataset.galleryFile||'';
  const bakery=filename.match(/^foodfast-bakery-([1-3])-([0-5])-view([1-4])\.webp$/);
  const frame=filename.match(/^foodfast-morning-([0-5])-view([1-4])\.webp$/)||(bakery?[bakery[0],bakery[2],bakery[3]]:null);
  picture.classList.toggle('is-tile',Boolean(frame));
  if(frame){const tile=Number(frame[1]),view=Number(frame[2]);picture.style.setProperty('--tile-column',tile%3);picture.style.setProperty('--tile-row',Math.floor(tile/3));picture.style.setProperty('--tile-zoom',({1:1,2:1.18,3:1.35,4:1.35})[view]);picture.style.setProperty('--tile-origin',({1:'50% 50%',2:'50% 50%',3:'35% 50%',4:'65% 50%'})[view]);}
 }
 document.querySelectorAll('[data-gallery]').forEach(el=>el.setAttribute('aria-pressed',String(el===button)));
}));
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
