(() => {
 const cart=document.querySelector('[data-cart]');if(!cart)return;
 cart.classList.add('cart-enhanced');
 const money=value=>new Intl.NumberFormat('vi-VN').format(value)+'đ';
 const timers=new Map(),forms=[...cart.querySelectorAll('[data-cart-quantity]')];
 let queue=Promise.resolve(),pending=0;
 const checkout=cart.querySelector('[data-checkout]'),order=checkout.querySelector('[type=submit]');
 const lockCheckout=()=>{const busy=pending>0||timers.size>0;order.disabled=busy;cart.querySelectorAll('.basket-remove,.basket-clear').forEach(button=>button.disabled=busy);};
 const sync=form=>{
  const input=form.querySelector('input[name=soluong]'),value=Number(input.value);
  form.querySelectorAll('[data-cart-step]').forEach(button=>{button.disabled=Number(button.dataset.cartStep)<0?value<=1:value>=999;});
 };
 const save=form=>{
  clearTimeout(timers.get(form));timers.delete(form);
  const input=form.querySelector('input[name=soluong]');
  if(!input.reportValidity()){lockCheckout();return;}
  pending++;lockCheckout();
  queue=queue.then(async()=>{
   const quantity=input.value,status=form.closest('[data-cart-item]').querySelector('[data-cart-status]');
   if(quantity===input.dataset.savedQuantity){pending--;lockCheckout();return;}
   status.textContent='Đang lưu số lượng…';status.classList.remove('is-error');form.classList.remove('has-error');form.setAttribute('aria-busy','true');
   try{
    const body=new FormData(form);body.set('soluong',quantity);
    const response=await fetch(form.action,{method:'POST',body,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});
    if(!response.ok||response.redirected)throw new Error('save');
    const data=await response.json();
    if(!Number.isFinite(data.total)||!Number.isFinite(data.subtotal))throw new Error('response');
    input.dataset.savedQuantity=String(data.quantity);
    delete form.dataset.retryQuantity;
    form.closest('[data-cart-item]').querySelector('[data-cart-subtotal]').textContent=money(data.subtotal);
    cart.querySelectorAll('[data-cart-total]').forEach(el=>el.textContent=money(data.total));
    cart.querySelectorAll('[data-cart-grand]').forEach(el=>el.textContent=money(data.total+Number(el.dataset.deliveryFee||0)));
    cart.querySelectorAll('[data-cart-count]').forEach(el=>el.textContent=String(data.count));
    document.querySelectorAll('.cart-count').forEach(el=>el.textContent=String(data.count));
    const header=document.querySelector('.cart-link');if(header)header.setAttribute('aria-label',`Giỏ hàng, ${data.count} món`);
    status.textContent='Đã cập nhật số lượng.';
   }catch{
    if(input.value===quantity)input.value=input.dataset.savedQuantity;
    form.dataset.retryQuantity=quantity;form.querySelector('.basket-save').textContent='Thử lại';
    status.textContent='Chưa lưu được số lượng. Hãy thử lại.';status.classList.add('is-error');form.classList.add('has-error');
   }finally{form.removeAttribute('aria-busy');pending--;sync(form);lockCheckout();}
  });
 };
 const schedule=form=>{clearTimeout(timers.get(form));timers.set(form,setTimeout(()=>save(form),300));lockCheckout();};
 forms.forEach(form=>{
  const input=form.querySelector('input[name=soluong]');
  form.addEventListener('submit',event=>{event.preventDefault();if(form.classList.contains('has-error')&&form.dataset.retryQuantity)input.value=form.dataset.retryQuantity;save(form);},true);
  form.querySelectorAll('[data-cart-step]').forEach(button=>button.addEventListener('click',()=>{
   input.value=String(Math.max(1,Math.min(999,(Number(input.value)||1)+Number(button.dataset.cartStep))));sync(form);schedule(form);
  }));
  input.addEventListener('change',()=>{sync(form);save(form);});sync(form);
 });
 // Wait for pending quantities before allowing a real checkout submission.
 checkout.addEventListener('submit',event=>{if(pending||timers.size){event.preventDefault();forms.forEach(form=>{if(timers.has(form))save(form);});}},true);
 // Collapsible payment method picker.
 const picker=cart.querySelector('[data-payment-picker]');
 if(picker){
  const trigger=picker.querySelector('[data-payment-trigger]');
  const panel=picker.querySelector('[data-payment-panel]');
  const input=picker.querySelector('[data-payment-input]');
  const selectedIcon=picker.querySelector('[data-payment-selected-icon]');
  const selectedTitle=picker.querySelector('[data-payment-selected-title]');
  const selectedDesc=picker.querySelector('[data-payment-selected-desc]');
  const submitLabel=checkout.querySelector('[data-checkout-label]');
  const options=[...picker.querySelectorAll('[data-payment-option]')];
  const setOpen=open=>{
   picker.classList.toggle('is-open',open);
   trigger.setAttribute('aria-expanded',String(open));
   panel.inert=!open;
  };
  setOpen(false);
  trigger.addEventListener('click',()=>setOpen(!picker.classList.contains('is-open')));
  options.forEach(option=>option.addEventListener('click',()=>{
   const id=option.dataset.paymentOption;
   input.value=id;
   selectedTitle.textContent=option.dataset.title;
   selectedDesc.textContent=option.dataset.description;
   selectedIcon.innerHTML=option.querySelector('[data-option-icon]').innerHTML;
   if(submitLabel){
    submitLabel.textContent=option.dataset.showQr==='1'?'Đặt hàng & quét QR':'Đặt hàng';
   }
   options.forEach(btn=>{
    const active=btn===option;
    btn.classList.toggle('is-selected',active);
    btn.setAttribute('aria-checked',String(active));
   });
   setOpen(false);
   trigger.focus();
  }));
  picker.addEventListener('keydown',event=>{
   if(event.key==='Escape'&&picker.classList.contains('is-open')){
    event.preventDefault();setOpen(false);trigger.focus();
   }
  });
  document.addEventListener('click',event=>{
   if(picker.classList.contains('is-open')&&!picker.contains(event.target))setOpen(false);
  });
 }
})();
