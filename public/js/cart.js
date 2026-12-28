(() => {
 const cart=document.querySelector('[data-cart]');if(!cart)return;
 cart.classList.add('cart-enhanced');
 const money=value=>new Intl.NumberFormat('vi-VN').format(value)+'đ';
 const timers=new Map(),forms=[...cart.querySelectorAll('[data-cart-quantity]')];
 let queue=Promise.resolve(),pending=0;
 const checkout=cart.querySelector('[data-checkout]'),order=checkout.querySelector('[type=submit]');
 const quoteInput=checkout.elements.checkout_quote;
 const quote=JSON.parse(quoteInput.value);
 const promo=checkout.elements.promotion_code;
 const result=checkout.querySelector('[data-promo-result]');
 let revision=0, checking=false, invalid=false;
 const lockCheckout=()=>{const busy=pending>0||timers.size>0||checking||invalid;order.disabled=busy;cart.querySelectorAll('.basket-remove,.basket-clear').forEach(button=>button.disabled=pending>0||timers.size>0);};
 const code=()=>promo.value.trim().toUpperCase();
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 function markUpdated(...fields){
  if(reduced.matches)return;
  fields.forEach(field=>field?.animate?.(
   [{backgroundColor:'#f5dfbe'},{backgroundColor:'transparent'}],
   {duration:600,easing:'ease-out'}
  ));
 }
 function renderDiscount(discount, name){
  const subtotal=Object.values(quote.items).reduce((sum,item)=>sum+item.price*item.quantity,0);
  quote.discount=discount;
  quote.promotion=name;
  quoteInput.value=JSON.stringify(quote);
  cart.querySelector('[data-fee]').textContent='+'+money(quote.fee*1000);
  cart.querySelector('.voucher-saving').hidden=!discount;
  cart.querySelector('[data-saving]').textContent='−'+money(discount*1000);
  cart.querySelector('[data-promo-name]').textContent=name;
  cart.querySelector('[data-cart-grand]').textContent=money((subtotal+quote.fee-discount)*1000);
 }
 function reset(){
  revision++;
  checking=false;
  invalid=false;
  result.textContent='';
  result.removeAttribute('data-error');
  renderDiscount(0,'');
  lockCheckout();
 }
 async function apply(){
  if(!code()){reset();return;}
  if(checking || pending || timers.size)return;
  const current=++revision, requested=code();
  checking=true;
  lockCheckout();
  result.removeAttribute('data-error');
  result.textContent='Đang kiểm tra mã…';
  try{
   const response=await fetch(promo.closest('.voucher').dataset.preview,{
    method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':checkout.elements._token.value},
    body:JSON.stringify({promotion_code:requested})
   });
   const data=await response.json();
   if(current!==revision)return;
   if(response.status===422)throw new Error(Object.values(data.errors).flat()[0]);
   if(!response.ok || !Number.isInteger(data.discount))throw new Error();
   if(JSON.stringify(data.items)!==JSON.stringify(quote.items))throw new Error('Giỏ hàng đã thay đổi. Hãy tải lại trang.');
   quote.fee=data.fee;
   renderDiscount(data.discount,data.promotion);
   invalid=false;
   result.textContent='Áp dụng mã '+data.promotion+' thành công. Bạn được giảm '+money(data.discount*1000)+'.';
   markUpdated(cart.querySelector('[data-saving]'),cart.querySelector('[data-cart-grand]'));
  }catch(error){
   if(current!==revision)return;
   invalid=true;
   renderDiscount(0,'');
   result.dataset.error='true';
   result.textContent=(error.constructor===Error && error.message || 'Chưa kiểm tra được mã.')+' Thử lại hoặc xóa mã để tiếp tục.';
  }finally{
   if(current===revision){checking=false;lockCheckout();}
  }
 }
 promo.addEventListener('keydown',event=>{
  if(event.key==='Enter' && !event.isComposing){event.preventDefault();apply();}
 });
 promo.addEventListener('input',reset);
 promo.addEventListener('blur',()=>{if(code()!==quote.promotion)apply();});
 checkout.querySelector('[data-apply]').onclick=apply;
 if(code())apply();
 const sync=form=>{
  const input=form.querySelector('input[name=soluong]'),value=Number(input.value);
  form.querySelectorAll('[data-cart-step]').forEach(button=>{button.disabled=Number(button.dataset.cartStep)<0?value<=1:value>=999;});
 };
 const save=form=>{
  clearTimeout(timers.get(form));timers.delete(form);
  const input=form.querySelector('input[name=soluong]');
  if(!input.reportValidity()){lockCheckout();return;}
  pending++;reset();
  queue=queue.then(async()=>{
   const quantity=input.value,status=form.closest('[data-cart-item]').querySelector('[data-cart-status]');
   if(quantity===input.dataset.savedQuantity){pending--;lockCheckout();if(code())apply();return;}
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
    markUpdated(form.closest('[data-cart-item]').querySelector('[data-cart-subtotal]'),cart.querySelector('[data-cart-grand]'));
   }catch{
    if(input.value===quantity)input.value=input.dataset.savedQuantity;
    form.dataset.retryQuantity=quantity;form.querySelector('.basket-save').textContent='Thử lại';
    status.textContent='Chưa lưu được số lượng. Hãy thử lại.';status.classList.add('is-error');form.classList.add('has-error');
   }finally{form.removeAttribute('aria-busy');pending--;sync(form);lockCheckout();if(code())apply();}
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
 checkout.addEventListener('submit',event=>{if(checking||invalid||code()!==quote.promotion){event.preventDefault();apply();return;}if(pending||timers.size){event.preventDefault();forms.forEach(form=>{if(timers.has(form))save(form);});}},true);
})();

(() => {
    const section = document.querySelector('.cart-delivery');
    if (!section) return;
    const fields = document.querySelector('#checkout-form').elements;
    const details = section.querySelector('details');
    details.addEventListener('invalid', () => details.open = true, true);
    const toggle = section.querySelector('[data-change]');
    if (!toggle) return;
    const list = document.getElementById('destinations');
    const options = list.querySelectorAll('.cart-option');
    const display = () => {
        section.querySelector('[data-recipient]').textContent = fields.hoten.value;
        section.querySelector('[data-phone]').textContent = fields.dienthoai.value;
        section.querySelector('[data-location]').textContent = fields.diachi.value;
        document.querySelectorAll('[data-remove-address]').forEach(el => el.value = fields.address_id.value);
        options.forEach(btn => btn.setAttribute('aria-pressed', btn.dataset.id === fields.address_id.value));
    };
    function expand(show) {
        list.hidden = !show;
        toggle.setAttribute('aria-expanded', show);
        toggle.textContent = show ? 'Đóng' : 'Thay đổi';
    }
    toggle.onclick = () => expand(list.hidden);
    options.forEach(btn => btn.onclick = () => {
        const data = btn.dataset;
        fields.hoten.value = data.name;
        fields.dienthoai.value = data.phoneNumber;
        fields.diachi.value = data.text;
        fields.address_id.value = data.id;
        const url = new URL(location.href);
        url.searchParams.set('address', data.id);
        history.replaceState(null, '', url);
        display();
        expand(false);
        details.open = !data.phoneNumber || !fields.email.validity.valid;
        toggle.focus();
    });
    details.open = details.dataset.check === '1';
    details.addEventListener('input', event => {
        if (event.target === fields.diachi) fields.address_id.value = '';
        display();
    });
    display();
})();
