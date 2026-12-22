(() => {
 const opener=document.querySelector('[data-image-open]'),dialog=document.querySelector('#product-image-viewer');
 if(!opener||!dialog)return;
 const stage=dialog.querySelector('[data-image-stage]'),canvas=dialog.querySelector('[data-image-canvas]'),zoom=dialog.querySelector('#image-zoom'),output=dialog.querySelector('[data-image-scale]');
 const frameData=dialog.querySelector('[data-turntable-frames]'),urls=frameData?JSON.parse(frameData.textContent):[];
 const angleControl=dialog.querySelector('.image-turn-controls'),angleInput=dialog.querySelector('#image-angle'),angleOutput=dialog.querySelector('[data-image-angle]');
 const instruction=dialog.querySelector('[data-image-instruction]'),error=dialog.querySelector('[data-image-error]');
 const status=document.createElement('p');status.className='turntable-status';status.setAttribute('role','status');status.hidden=true;stage.append(status);
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 let scale=1,x=0,y=0,drag=null,mode='photo',angle=0,target=0,raf=0,frames=null,loading=null,original=null,requestId=0;
 const normalize=n=>((n%360)+360)%360;
 const render=()=>{
  const bx=Math.max(0,(canvas.offsetWidth*scale-stage.clientWidth)/2),by=Math.max(0,(canvas.offsetHeight*scale-stage.clientHeight)/2);
  x=Math.max(-bx,Math.min(bx,x));y=Math.max(-by,Math.min(by,y));
  canvas.style.setProperty('--image-scale',scale);canvas.style.setProperty('--pan-x',`${x}px`);canvas.style.setProperty('--pan-y',`${y}px`);
  stage.classList.toggle('is-zoomed',scale>1);stage.classList.toggle('can-rotate',mode==='turntable'&&scale===1);
  zoom.value=String(Math.round(scale*100));output.value=`${Math.round(scale*100)}%`;
 };
 const drawAngle=()=>{
  if(!frames||mode!=='turntable')return;
  const position=normalize(angle)/360*frames.length,index=Math.floor(position),blend=position-index;
  frames.forEach((image,i)=>{image.style.opacity=i===index?'1':i===(index+1)%frames.length?String(blend):'0';image.style.zIndex=i===(index+1)%frames.length?'2':'1';});
  const degrees=Math.round(normalize(angle));angleInput.value=String(degrees);angleOutput.value=`${degrees}°`;
 };
 const animateAngle=()=>{
  cancelAnimationFrame(raf);
  const tick=()=>{
   const delta=((target-angle+540)%360+360)%360-180;
   angle=reduced.matches||Math.abs(delta)<.08?target:angle+delta*.24;drawAngle();
   if(!reduced.matches&&Math.abs(delta)>=.08&&dialog.open&&mode==='turntable')raf=requestAnimationFrame(tick);
  };tick();
 };
 const reset=()=>{scale=1;x=y=0;angle=target=0;render();drawAngle();};
 const setMode=async next=>{
  const id=++requestId;mode=next;cancelAnimationFrame(raf);error.hidden=true;status.hidden=true;stage.removeAttribute('aria-busy');
  dialog.querySelectorAll('[data-image-mode]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.imageMode===next)));
  if(angleControl)angleControl.hidden=next!=='turntable';
  instruction.textContent=next==='turntable'?'Kéo ngang để xem quanh món. Khi phóng to, kéo để xem chi tiết.':'Kéo để xem chi tiết sau khi phóng to.';
  reset();
  if(next==='photo'){canvas.replaceChildren(original);return;}
  status.textContent='Đang tải các góc nhìn…';status.hidden=false;stage.setAttribute('aria-busy','true');
  try{
   if(!loading)loading=Promise.all(urls.map(url=>new Promise((resolve,reject)=>{const image=new Image();image.alt='';image.draggable=false;image.className='turntable-frame';image.onload=()=>resolve(image);image.onerror=reject;image.src=url;}))).catch(e=>{loading=null;throw e;});
   const loaded=await loading;
   if(id!==requestId||!dialog.open||mode!=='turntable')return;
   frames=loaded;canvas.replaceChildren(...frames);drawAngle();
  }catch(e){
   if(id!==requestId||!dialog.open)return;
   mode='photo';canvas.replaceChildren(original);if(angleControl)angleControl.hidden=true;
   dialog.querySelectorAll('[data-image-mode]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.imageMode==='photo')));
   instruction.textContent='Kéo để xem chi tiết sau khi phóng to.';error.textContent='Chưa tải được bộ góc nhìn. Chọn Xem 360° để thử lại.';error.hidden=false;
  }finally{if(id===requestId){status.hidden=true;stage.removeAttribute('aria-busy');render();}}
 };
 opener.addEventListener('click',()=>{
  original=opener.querySelector('[data-food-picture]').cloneNode(true);original.classList.remove('detail-image');original.querySelectorAll('[id]').forEach(el=>el.removeAttribute('id'));
  const image=original.querySelector('img');image.draggable=false;
  image.addEventListener('error',()=>{error.textContent='Không tải được ảnh. Hãy đóng và mở lại.';error.hidden=false;});
  dialog.showModal();setMode('photo');if(image.complete&&!image.naturalWidth)error.hidden=false;
 });
 dialog.querySelector('[data-image-close]').addEventListener('click',()=>dialog.close());
 dialog.addEventListener('close',()=>{requestId++;cancelAnimationFrame(raf);drag=null;stage.classList.remove('is-dragging');stage.removeAttribute('aria-busy');opener.focus();});
 dialog.querySelector('[data-image-reset]').addEventListener('click',reset);
 dialog.querySelectorAll('[data-image-mode]').forEach(button=>button.addEventListener('click',()=>setMode(button.dataset.imageMode)));
 angleInput?.addEventListener('input',()=>{target=Number(angleInput.value);animateAngle();});
 zoom.addEventListener('input',()=>{scale=Number(zoom.value)/100;render();});
 stage.addEventListener('dblclick',()=>{scale=scale>1?1:2;x=y=0;render();});
 stage.addEventListener('pointerdown',event=>{
  if(event.button!==0||(scale===1&&mode!=='turntable'))return;
  drag={id:event.pointerId,x:event.clientX,y:event.clientY};stage.setPointerCapture(event.pointerId);stage.classList.add('is-dragging');
 });
 stage.addEventListener('pointermove',event=>{
  if(!drag||event.pointerId!==drag.id)return;
  if(scale===1&&mode==='turntable'){target+=(event.clientX-drag.x)*.65;animateAngle();}
  else{x+=event.clientX-drag.x;y+=event.clientY-drag.y;render();}
  drag.x=event.clientX;drag.y=event.clientY;
 });
 const stop=()=>{drag=null;stage.classList.remove('is-dragging');};
 stage.addEventListener('pointerup',stop);stage.addEventListener('pointercancel',stop);stage.addEventListener('lostpointercapture',stop);
 stage.addEventListener('keydown',event=>{
  if(mode==='turntable'&&scale===1&&['ArrowLeft','ArrowRight'].includes(event.key)){event.preventDefault();target+=event.key==='ArrowRight'?22.5:-22.5;animateAngle();return;}
  if(['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key)&&scale>1){event.preventDefault();x+=event.key==='ArrowLeft'?40:event.key==='ArrowRight'?-40:0;y+=event.key==='ArrowUp'?40:event.key==='ArrowDown'?-40:0;render();}
  if(event.key==='+'||event.key==='='){event.preventDefault();scale=Math.min(3,scale+.25);render();}
  if(event.key==='-'){event.preventDefault();scale=Math.max(1,scale-.25);render();}
 });
 window.addEventListener('resize',()=>{if(dialog.open)render();});
})();
