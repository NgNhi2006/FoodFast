(() => {
 const opener=document.querySelector('[data-image-open]'),dialog=document.querySelector('#product-image-viewer');
 if(!opener||!dialog)return;
 const stage=dialog.querySelector('[data-image-stage]'),canvas=dialog.querySelector('[data-image-canvas]');
 const thumbs=[...dialog.querySelectorAll('[data-image-select]')],pageThumbs=[...document.querySelectorAll('[data-gallery]')];
 const previous=dialog.querySelector('[data-image-previous]'),next=dialog.querySelector('[data-image-next]');
 const zoom=dialog.querySelector('[data-image-zoom]'),counter=dialog.querySelector('[data-image-count]'),error=dialog.querySelector('[data-image-error]');
 const reduced=matchMedia('(prefers-reduced-motion: reduce)'),pointers=new Map();
 // Keep the last decoded picture visible if a swipe is interrupted or the next image fails.
 if(pageThumbs.length>1){
  const hint=document.querySelector('.gallery-help');
  const help=matchMedia('(pointer: coarse)').matches?'Vuốt ngang để đổi ảnh, chạm để xem lớn.':hint.textContent;
  hint.textContent=help;
  hint.setAttribute('role','status');
  opener.setAttribute('aria-keyshortcuts','ArrowLeft ArrowRight');
  let current=0,requested=0,sequence=0,touch=null;
  const select=async value=>{
   const id=++sequence;
   requested=(value+pageThumbs.length)%pageThumbs.length;
   hint.textContent=help;
   opener.removeAttribute('aria-busy');
   if(requested===current)return;
   const button=pageThumbs[requested];
   const picture=button.querySelector('[data-food-picture]').cloneNode(true);
   const image=picture.querySelector('img');
   picture.classList.add('detail-image');
   image.loading='eager';
   if(button.dataset.galleryRetina)image.srcset=button.dataset.galleryRetina+' 2x';
   else image.removeAttribute('srcset');
   image.src=button.dataset.gallery;
   opener.setAttribute('aria-busy','true');
   try{await image.decode();}
   catch{
    if(id===sequence){
     requested=current;
     opener.removeAttribute('aria-busy');
     hint.textContent='Chưa tải được ảnh. Chọn lại ảnh để thử lại.';
    }
    return;
   }
   if(id!==sequence)return;
   opener.removeAttribute('aria-busy');
   const main=opener.querySelector('#main-product-image'),old=main.closest('[data-food-picture]');
   image.alt=main.alt;
   image.id=main.id;
   old.replaceWith(picture);
   opener.querySelector('.gallery-outgoing')?.remove();
   if(!reduced.matches && old.animate && !dialog.open){
    main.removeAttribute('id');
    old.classList.add('gallery-outgoing');
    old.setAttribute('aria-hidden','true');
    picture.after(old);
    const fade=old.animate([{opacity:1},{opacity:0}],{duration:200,easing:'cubic-bezier(.22,.72,.26,1)',fill:'forwards'});
    fade.onfinish=fade.oncancel=()=>old.remove();
   }
   current=requested;
   pageThumbs.forEach((item,i)=>item.setAttribute('aria-pressed',String(i===current)));
  };
  pageThumbs.forEach((button,i)=>button.addEventListener('click',()=>select(i)));
  opener.addEventListener('keydown',event=>{
   if(!['ArrowLeft','ArrowRight'].includes(event.key))return;
   event.preventDefault();
   select(requested+(event.key==='ArrowRight'?1:-1));
  });
  opener.addEventListener('touchstart',event=>{
   touch=event.touches.length===1?event.touches[0]:null;
  },{passive:true});
  opener.addEventListener('touchend',event=>{
   if(!touch)return;
   const dx=event.changedTouches[0].clientX-touch.clientX,dy=event.changedTouches[0].clientY-touch.clientY;
   touch=null;
   if(Math.abs(dx)<44||Math.abs(dx)<Math.abs(dy)*1.4)return;
   if(event.cancelable)event.preventDefault();
   select(requested+(dx<0?1:-1));
  },{passive:false});
  opener.addEventListener('touchcancel',()=>{touch=null;});
  opener.addEventListener('click',()=>{if(requested!==current)select(current);});
 }
 const pictures=new Map();
 let index=0,scale=1,x=0,y=0,generation=0,overflow='',closing=false,drag=null,pinch=null,lastTap=0,closeTimer,suppressClick=false,lastPointer='mouse',frame=0,canvasWidth=0,canvasHeight=0;
 const measure=()=>{canvasWidth=canvas.offsetWidth;canvasHeight=canvas.offsetHeight;};
 const paint=()=>{
  frame=0;
  const bx=canvasWidth*(scale-1)/2,by=canvasHeight*(scale-1)/2;
  x=Math.max(-bx,Math.min(bx,x));y=Math.max(-by,Math.min(by,y));
  canvas.style.setProperty('--image-scale',scale);canvas.style.setProperty('--pan-x',`${x}px`);canvas.style.setProperty('--pan-y',`${y}px`);
 };
 const render=()=>{
  stage.classList.toggle('is-zoomed',scale>1.01);zoom.setAttribute('aria-pressed',String(scale>1.01));
  zoom.setAttribute('aria-label',scale>1.01?'Thu nhỏ về kích thước ban đầu':'Phóng to ảnh');
  if(!frame)frame=requestAnimationFrame(paint);
 };
 const reset=()=>{scale=1;x=y=0;render();};
 const toggleZoom=()=>{scale=scale>1.01?1:2;x=y=0;render();};
 const load=value=>{
  const i=(value+thumbs.length)%thumbs.length;
  if(!pictures.has(i)){
   const picture=thumbs[i].querySelector('[data-food-picture]').cloneNode(true),image=picture.querySelector('img');
   image.alt=dialog.querySelector('h2').textContent+` — ảnh ${i+1}`;image.loading='eager';image.draggable=false;
   image.removeAttribute('id');image.removeAttribute('fetchpriority');image.src=thumbs[i].dataset.imageSource;
   pictures.set(i,image.decode().then(()=>picture).catch(error=>{pictures.delete(i);throw error;}));
  }
  return pictures.get(i);
 };
 const show=async(value,direction=0)=>{
  if(!thumbs.length)return;
  const id=++generation;index=(value+thumbs.length)%thumbs.length;error.hidden=true;
  thumbs.forEach((button,i)=>button.setAttribute('aria-pressed',String(i===index)));
  counter.textContent=`${index+1} / ${thumbs.length}`;
  thumbs[index].scrollIntoView({block:'nearest',inline:'nearest',behavior:reduced.matches?'instant':'smooth'});
  stage.setAttribute('aria-busy','true');
  try{
   const loaded=await load(index);if(id!==generation||!dialog.open||closing)return;
   const picture=loaded.cloneNode(true),outgoing=[...canvas.children];
   // Reset only once the replacement is ready; never shrink the old photo while loading.
   canvas.classList.add('is-switching');reset();canvas.append(picture);
   picture.style.setProperty('--image-direction',`${direction*14}px`);picture.classList.add('is-arriving');
   if(reduced.matches)outgoing.forEach(el=>el.remove());else setTimeout(()=>outgoing.forEach(el=>el.remove()),240);
   requestAnimationFrame(()=>requestAnimationFrame(()=>canvas.classList.remove('is-switching')));
   // Decode neighbouring original images before the next swipe.
   if(thumbs.length>1){load(index+1).catch(()=>{});load(index-1).catch(()=>{});}
  }catch{if(id===generation)error.hidden=false;}
  finally{if(id===generation)stage.removeAttribute('aria-busy');}
 };
 const close=()=>{
  if(closing||!dialog.open)return;closing=true;generation++;dialog.classList.add('is-closing');
  closeTimer=setTimeout(()=>dialog.close(),reduced.matches?0:150);
 };
 previous.hidden=next.hidden=thumbs.length<2;
 opener.addEventListener('click',()=>{
  if(dialog.open)return;
  overflow=document.body.style.overflow;document.body.style.overflow='hidden';closing=false;suppressClick=false;
  dialog.classList.remove('is-closing');dialog.classList.add('is-entering');dialog.showModal();measure();
  const selected=pageThumbs.findIndex(button=>button.getAttribute('aria-pressed')==='true');show(Math.max(0,selected));
 });
 dialog.querySelector('[data-image-close]').addEventListener('click',close);
 dialog.addEventListener('cancel',event=>{event.preventDefault();close();});
 dialog.addEventListener('close',()=>{
  if (pageThumbs[index]?.getAttribute('aria-pressed') === 'false') pageThumbs[index].click();
  clearTimeout(closeTimer);generation++;document.body.style.overflow=overflow;closing=false;lastTap=0;
  pointers.clear();drag=pinch=null;canvas.replaceChildren();reset();
  stage.classList.remove('is-dragging','is-pinching');stage.removeAttribute('aria-busy');
  dialog.classList.remove('is-closing','is-entering');opener.focus({preventScroll:true});
 });
 previous.addEventListener('click',()=>show(index-1,-1));next.addEventListener('click',()=>show(index+1,1));
 thumbs.forEach((button,i)=>button.addEventListener('click',()=>{if(i!==index)show(i,i>index?1:-1);}));
 zoom.addEventListener('click',toggleZoom);
 dialog.addEventListener('keydown',event=>{
  if(closing)return;
  if(event.key==='Tab'){
   const controls=[...dialog.querySelectorAll('button:not([hidden]),[tabindex="0"]')].filter(el=>!el.disabled);
   const first=controls[0],last=controls.at(-1);
   if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
   else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
  }
  if(event.key==='ArrowLeft'||event.key==='ArrowRight'){event.preventDefault();show(index+(event.key==='ArrowRight'?1:-1),event.key==='ArrowRight'?1:-1);}
  if(['+','=','-','0'].includes(event.key)){event.preventDefault();scale=event.key==='0'?1:Math.max(1,Math.min(3,scale+(event.key==='-'?-.25:.25)));render();}
 });
 stage.addEventListener('dblclick',()=>{if(lastPointer!=='touch')toggleZoom();});
 stage.addEventListener('wheel',event=>{
  event.preventDefault();
  const rect=stage.getBoundingClientRect(),oldScale=scale;
  const delta=event.deltaY*(event.deltaMode===1?16:event.deltaMode===2?rect.height:1);
  scale=Math.max(1,Math.min(3,scale*Math.exp(-delta*.002)));
  const ratio=scale/oldScale,px=event.clientX-rect.left-rect.width/2,py=event.clientY-rect.top-rect.height/2;
  x=px-(px-x)*ratio;y=py-(py-y)*ratio;render();
 },{passive:false});
 const distance=()=>{const [a,b]=[...pointers.values()];return Math.hypot(a.x-b.x,a.y-b.y);};
 const midpoint=()=>{const [a,b]=[...pointers.values()],rect=stage.getBoundingClientRect();return {x:(a.x+b.x)/2-rect.left-rect.width/2,y:(a.y+b.y)/2-rect.top-rect.height/2};};
 stage.addEventListener('pointerdown',event=>{
  if(event.button!==0||closing)return;
  lastPointer=event.pointerType;
  suppressClick=false;pointers.set(event.pointerId,{x:event.clientX,y:event.clientY});stage.setPointerCapture(event.pointerId);
  if(pointers.size===2){pinch={distance:distance(),scale,x,y,center:midpoint()};drag=null;suppressClick=true;stage.classList.add('is-pinching');}
  else{drag={id:event.pointerId,startX:event.clientX,startY:event.clientY,x:event.clientX,y:event.clientY,moved:false};if(scale>1)stage.classList.add('is-dragging');}
 });
 stage.addEventListener('pointermove',event=>{
  if(!pointers.has(event.pointerId))return;pointers.set(event.pointerId,{x:event.clientX,y:event.clientY});
  if(pinch&&pointers.size===2){
   scale=Math.max(1,Math.min(3,pinch.scale*distance()/Math.max(1,pinch.distance)));
   const center=midpoint(),ratio=scale/pinch.scale;
   x=center.x-(pinch.center.x-pinch.x)*ratio;y=center.y-(pinch.center.y-pinch.y)*ratio;render();return;
  }
  if(!drag||drag.id!==event.pointerId)return;
  if(Math.hypot(event.clientX-drag.startX,event.clientY-drag.startY)>8)drag.moved=true;
  if(scale>1){x+=event.clientX-drag.x;y+=event.clientY-drag.y;render();}drag.x=event.clientX;drag.y=event.clientY;
 });
 const stop=event=>{
  if(!pointers.has(event.pointerId))return;
  if(drag&&event.type==='pointerup'){
   suppressClick=drag.moved;
   const dx=event.clientX-drag.startX,dy=event.clientY-drag.startY;
   if(scale<=1.01&&Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)*1.3)show(index+(dx<0?1:-1),dx<0?1:-1);
   else if(event.pointerType==='touch'&&!drag.moved){const now=performance.now();if(now-lastTap<300){toggleZoom();lastTap=0;}else lastTap=now;}
  }
  pointers.delete(event.pointerId);drag=null;pinch=null;stage.classList.remove('is-dragging','is-pinching');
  if(pointers.size===1){
   const [id,point]=[...pointers.entries()][0];
   drag={id,startX:point.x,startY:point.y,x:point.x,y:point.y,moved:true};
   if(scale>1)stage.classList.add('is-dragging');
  }
 };
 stage.addEventListener('pointerup',stop);stage.addEventListener('pointercancel',stop);stage.addEventListener('lostpointercapture',stop);
 stage.addEventListener('click',event=>{const rect=dialog.querySelector('[data-image-viewport]').getBoundingClientRect();if(event.target===stage&&!suppressClick&&(event.clientX<rect.left||event.clientX>rect.right||event.clientY<rect.top||event.clientY>rect.bottom))close();});
 new ResizeObserver(()=>{if(dialog.open){measure();render();}}).observe(stage);
})();
