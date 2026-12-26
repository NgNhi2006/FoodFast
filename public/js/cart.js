(() => {
 const cart=document.querySelector('[data-cart]');if(!cart)return;
 cart.classList.add('cart-enhanced');
 const money=value=>new Intl.NumberFormat('vi-VN').format(value)+'đ';
 const timers=new Map(),forms=[...cart.querySelectorAll('[data-cart-quantity]')];
 let queue=Promise.resolve(),pending=0;
 const checkout=cart.querySelector('[data-checkout]'),order=checkout.querySelector('[type=submit]');
 const quoteInput=checkout.elements.checkout_quote;
 const quote=JSON.parse(quoteInput.value);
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
    quote.items[form.dataset.quoteItem].quantity=data.quantity;
    quoteInput.value=JSON.stringify(quote);
    cart.querySelectorAll('[data-cart-grand]').forEach(el=>el.textContent=money(data.total+(quote.fee-quote.discount)*1000));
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
})();
