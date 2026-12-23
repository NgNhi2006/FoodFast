(() => {
 const opener=document.querySelector('[data-image-open]'),dialog=document.querySelector('#product-image-viewer');
 if(!opener||!dialog)return;
 const stage=dialog.querySelector('[data-image-stage]'),canvas=dialog.querySelector('[data-image-canvas]');
 const thumbs=[...dialog.querySelectorAll('[data-image-select]')],pageThumbs=[...document.querySelectorAll('[data-gallery]')];
 const previous=dialog.querySelector('[data-image-previous]'),next=dialog.querySelector('[data-image-next]');
 const zoom=dialog.querySelector('[data-image-zoom]'),counter=dialog.querySelector('[data-image-count]'),error=dialog.querySelector('[data-image-error]');
 const reduced=matchMedia('(prefers-reduced-motion: reduce)'),pointers=new Map();
 let index=0,scale=1,x=0,y=0,generation=0,overflow='',closing=false,drag=null,pinch=null,lastTap=0,closeTimer,suppressClick=false,lastPointer='mouse';
 const render=()=>{
  const bx=canvas.offsetWidth*(scale-1)/2,by=canvas.offsetHeight*(scale-1)/2;
  x=Math.max(-bx,Math.min(bx,x));y=Math.max(-by,Math.min(by,y));
  canvas.style.setProperty('--image-scale',scale);canvas.style.setProperty('--pan-x',`${x}px`);canvas.style.setProperty('--pan-y',`${y}px`);
  stage.classList.toggle('is-zoomed',scale>1.01);zoom.setAttribute('aria-pressed',String(scale>1.01));
  zoom.setAttribute('aria-label',scale>1.01?'Thu nhỏ về kích thước ban đầu':'Phóng to ảnh');
 };
 const reset=()=>{scale=1;x=y=0;render();};
 const toggleZoom=()=>{scale=scale>1.01?1:2;x=y=0;render();};
 const show=async(value,direction=0)=>{
  if(!thumbs.length)return;
  const id=++generation;index=(value+thumbs.length)%thumbs.length;reset();error.hidden=true;
  thumbs.forEach((button,i)=>button.setAttribute('aria-pressed',String(i===index)));
  counter.textContent=`${index+1} / ${thumbs.length}`;
  thumbs[index].scrollIntoView({block:'nearest',inline:'nearest',behavior:reduced.matches?'instant':'smooth'});
  const picture=thumbs[index].querySelector('[data-food-picture]').cloneNode(true),image=picture.querySelector('img');
  image.alt=dialog.querySelector('h2').textContent+` — ảnh ${index+1}`;image.loading='eager';image.draggable=false;
  image.removeAttribute('id');image.removeAttribute('fetchpriority');stage.setAttribute('aria-busy','true');
  try{
   await image.decode();if(id!==generation||!dialog.open||closing)return;
   const outgoing=[...canvas.children];canvas.append(picture);
   picture.style.setProperty('--image-direction',`${direction*14}px`);picture.classList.add('is-arriving');
   if(reduced.matches)outgoing.forEach(el=>el.remove());else setTimeout(()=>outgoing.forEach(el=>el.remove()),240);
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
  dialog.classList.remove('is-closing');dialog.classList.add('is-entering');dialog.showModal();
  const selected=pageThumbs.findIndex(button=>button.getAttribute('aria-pressed')==='true');show(Math.max(0,selected));
 });
 dialog.querySelector('[data-image-close]').addEventListener('click',close);
 dialog.addEventListener('cancel',event=>{event.preventDefault();close();});
 dialog.addEventListener('close',()=>{
  clearTimeout(closeTimer);generation++;document.body.style.overflow=overflow;closing=false;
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
 stage.addEventListener('wheel',event=>{event.preventDefault();scale=Math.max(1,Math.min(3,scale-event.deltaY*.002));render();},{passive:false});
 const distance=()=>{const [a,b]=[...pointers.values()];return Math.hypot(a.x-b.x,a.y-b.y);};
 stage.addEventListener('pointerdown',event=>{
  if(event.button!==0||closing)return;
  lastPointer=event.pointerType;
  suppressClick=false;pointers.set(event.pointerId,{x:event.clientX,y:event.clientY});stage.setPointerCapture(event.pointerId);
  if(pointers.size===2){pinch={distance:distance(),scale};drag=null;suppressClick=true;stage.classList.add('is-pinching');}
  else{drag={id:event.pointerId,startX:event.clientX,startY:event.clientY,x:event.clientX,y:event.clientY,moved:false};if(scale>1)stage.classList.add('is-dragging');}
 });
 stage.addEventListener('pointermove',event=>{
  if(!pointers.has(event.pointerId))return;pointers.set(event.pointerId,{x:event.clientX,y:event.clientY});
  if(pinch&&pointers.size===2){scale=Math.max(1,Math.min(3,pinch.scale*distance()/Math.max(1,pinch.distance)));render();return;}
  if(!drag||drag.id!==event.pointerId)return;
  if(Math.hypot(event.clientX-drag.startX,event.clientY-drag.startY)>8)drag.moved=true;
  if(scale>1){x+=event.clientX-drag.x;y+=event.clientY-drag.y;render();}drag.x=event.clientX;drag.y=event.clientY;
 });
 const stop=event=>{
  if(drag&&event.type==='pointerup'){
   suppressClick=drag.moved;
   const dx=event.clientX-drag.startX,dy=event.clientY-drag.startY;
   if(scale<=1.01&&Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)*1.3)show(index+(dx<0?1:-1),dx<0?1:-1);
   else if(event.pointerType==='touch'&&!drag.moved){const now=performance.now();if(now-lastTap<300){toggleZoom();lastTap=0;}else lastTap=now;}
  }
  pointers.delete(event.pointerId);drag=null;pinch=null;stage.classList.remove('is-dragging','is-pinching');
 };
 stage.addEventListener('pointerup',stop);stage.addEventListener('pointercancel',stop);stage.addEventListener('lostpointercapture',stop);
 stage.addEventListener('click',event=>{const rect=canvas.getBoundingClientRect();if(event.target===stage&&!suppressClick&&(event.clientX<rect.left||event.clientX>rect.right||event.clientY<rect.top||event.clientY>rect.bottom))close();});
 window.addEventListener('resize',()=>{if(dialog.open)render();});
})();
