(() => {
 const forms=[...document.querySelectorAll('[data-add-cart]')],notice=document.querySelector('[data-cart-notice]');
 if(!forms.length||!notice||!window.fetch)return;
 const title=notice.querySelector('[data-cart-notice-title]'),message=notice.querySelector('[data-cart-notice-message]'),link=notice.querySelector('[data-cart-notice-link]');
 let queue=Promise.resolve(),timer;const pending=new Set();
 const icon=notice.querySelector('.cart-notice-icon');
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 function showDish(form){
  // Use the full set cover even if the buyer is viewing an individual dish.
  const card=form.closest('.product-card');
  const source=card?.querySelector('.product-photo') || document.querySelector('.gallery-open');
  const cover=card?null:document.querySelector('[data-gallery] .food-picture');
  const thumbnail=(cover||source?.querySelector('.food-picture'))?.cloneNode(true);
  if(!source||!thumbnail)return;
  thumbnail.classList.remove('detail-image');
  const image=thumbnail.querySelector('img');
  image.removeAttribute('id');
  image.alt='';
  image.loading='eager';
  icon.append(thumbnail);
  if(reduced.matches||!thumbnail.animate)return;
  thumbnail.animate([
   {transform:'translateY(4px) scale(.96)',opacity:.25},
   {transform:'translateY(0) scale(1)',opacity:1}
  ],{duration:250,easing:'cubic-bezier(.22,.72,.26,1)'});
  document.querySelector('.cart-count')?.animate(
   [{scale:'1'},{scale:'1.12'},{scale:'1'}],{duration:250,easing:'ease-in-out'}
  );
 }
 const hide=()=>{notice.hidden=true;clearTimeout(timer);};
 const expire=()=>{clearTimeout(timer);if(!notice.classList.contains('is-error'))timer=setTimeout(()=>{if(!notice.contains(document.activeElement)&&!notice.matches(':hover'))hide();},6000);};
 const inform=(heading,text,error=false,login=false,target=null)=>{
  icon.querySelector('.food-picture')?.remove();
  title.textContent=heading;message.textContent=text;notice.classList.toggle('is-error',error);
  link.href=target||(login?notice.dataset.loginUrl:notice.dataset.cartUrl);
  link.firstChild.textContent=login?'Đăng nhập ':target?'Kiểm tra tài khoản ':'Xem giỏ hàng ';
  notice.hidden=false;expire();
 };
 notice.querySelector('[data-cart-notice-close]').addEventListener('click',hide);
 notice.addEventListener('pointerenter',()=>clearTimeout(timer));notice.addEventListener('pointerleave',expire);
 notice.addEventListener('focusin',()=>clearTimeout(timer));notice.addEventListener('focusout',expire);
 forms.forEach(form=>form.addEventListener('submit',event=>{
  event.preventDefault();if(pending.has(form)||!form.reportValidity())return;
  const body=new FormData(form),button=event.submitter||form.querySelector('[type=submit]');
  const original=button.innerHTML,minWidth=button.style.minWidth,hadFocus=document.activeElement===button;
  pending.add(form);button.style.minWidth=`${button.getBoundingClientRect().width}px`;button.disabled=true;button.setAttribute('aria-busy','true');
  button.innerHTML='<svg class="cart-add-spinner" aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9"/></svg>'+(button.classList.contains('add-button')?'':'Đang thêm…');
  queue=queue.then(async()=>{
   try{
    const response=await fetch(form.action,{method:'POST',body,credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
    if(response.redirected){
     const destination=new URL(response.url);
     const allowed=destination.origin===location.origin&&['/dang-nhap','/tai-khoan/bao-mat'].includes(destination.pathname);
     inform('Cần xác nhận tài khoản','Đăng nhập hoặc kiểm tra tài khoản để thêm món.',true,false,allowed?destination.href:notice.dataset.loginUrl);return;
    }
    if(response.status===401){inform('Bạn chưa đăng nhập','Đăng nhập để thêm món và tiếp tục chọn món nhé.',true,true);return;}
    if(response.status===419){inform('Phiên đã hết hạn','Hãy tải lại trang trước khi thêm món.',true);return;}
    let data;try{data=await response.json();}catch{throw new Error('unconfirmed');}
    if(!response.ok){inform('Chưa thêm được món',response.status===422?(data.errors?.soluong?.[0]||data.message||'Kiểm tra số lượng rồi thử lại.'):'Món này chưa thêm được. Hãy xem giỏ hàng trước khi thử lại.',true);return;}
    if(!Number.isInteger(data.count)||!data.name||!Number.isInteger(data.added))throw new Error('unconfirmed');
    document.querySelectorAll('.cart-count').forEach(el=>el.textContent=String(data.count));
    document.querySelectorAll('.cart-link').forEach(el=>el.setAttribute('aria-label',`Giỏ hàng, ${data.count} món`));
    inform('Đã thêm vào giỏ hàng',`${data.name} · ${data.added} phần`);
    // Run after the button is restored, outside the network error handler and request queue.
    queueMicrotask(()=>showDish(form));
   }catch{inform('Chưa xác nhận được món đã thêm','Hãy xem giỏ hàng trước khi thử lại để tránh thêm trùng.',true);}
   finally{pending.delete(form);button.disabled=false;button.removeAttribute('aria-busy');button.style.minWidth=minWidth;button.innerHTML=original;if(hadFocus&&document.activeElement===document.body)button.focus({preventScroll:true});}
  });
 },true));
})();
