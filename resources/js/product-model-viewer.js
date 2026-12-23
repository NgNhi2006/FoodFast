const dialog=document.querySelector('[data-product-model]');
if(dialog){
 const opener=document.querySelector('[data-image-open]'),host=dialog.querySelector('[data-image-canvas]'),stage=dialog.querySelector('[data-image-stage]');
 let instance,pending,frame=0,overflow='',generation=0;
 const initialize=async()=>{
  const [THREE,{OrbitControls},{GLTFLoader},{buildSandwich}]=await Promise.all([import('three'),import('three/addons/controls/OrbitControls.js'),import('three/addons/loaders/GLTFLoader.js'),import('./sandwich-model.js')]);
  const renderer=new THREE.WebGLRenderer({antialias:true,alpha:false});renderer.setPixelRatio(Math.min(devicePixelRatio,2));renderer.setClearColor('#ffffff');
  renderer.toneMapping=THREE.ACESFilmicToneMapping;renderer.toneMappingExposure=1.0;renderer.shadowMap.enabled=true;renderer.shadowMap.type=THREE.PCFSoftShadowMap;renderer.shadowMap.autoUpdate=false;renderer.shadowMap.needsUpdate=true;
  renderer.domElement.addEventListener('webglcontextrestored',()=>{renderer.shadowMap.needsUpdate=true;});
  const scene=new THREE.Scene(),camera=new THREE.PerspectiveCamera(36,1,.1,100);camera.position.set(1.6,2.6,8.5);
  const {RoomEnvironment}=await import('three/addons/environments/RoomEnvironment.js');const room=new RoomEnvironment(),pmrem=new THREE.PMREMGenerator(renderer);scene.environment=pmrem.fromScene(room,.04).texture;scene.environmentIntensity=.32;room.dispose();pmrem.dispose();
  scene.add(new THREE.HemisphereLight('#fff7e9','#a38d70',.4));
  const key=new THREE.DirectionalLight('#fff6e5',3.2);key.position.set(-3,7,5);key.castShadow=true;key.shadow.mapSize.set(2048,2048);key.shadow.camera.left=-5;key.shadow.camera.right=5;key.shadow.camera.top=5;key.shadow.camera.bottom=-5;key.shadow.bias=-.0003;scene.add(key);
  key.intensity=1.8;key.shadow.camera.far=30;key.shadow.normalBias=.012;key.shadow.bias=-.0001;
  const fill=new THREE.DirectionalLight('#ffffff',.4);fill.position.set(5,3,-5);scene.add(fill);
  const model=dialog.dataset.modelUrl?(await new GLTFLoader().loadAsync(dialog.dataset.modelUrl)).scene:await buildSandwich();scene.add(model);
  model.traverse(part=>{if(part.isMesh){part.castShadow=true;part.receiveShadow=true;}});
  const shadowCanvas=document.createElement('canvas');shadowCanvas.width=shadowCanvas.height=128;const c=shadowCanvas.getContext('2d'),gradient=c.createRadialGradient(64,64,8,64,64,64);gradient.addColorStop(0,'rgba(50,30,10,.19)');gradient.addColorStop(1,'rgba(50,30,10,0)');c.fillStyle=gradient;c.fillRect(0,0,128,128);
  const ground=new THREE.Mesh(new THREE.PlaneGeometry(7.5,4.5),new THREE.MeshBasicMaterial({map:new THREE.CanvasTexture(shadowCanvas),transparent:true,depthWrite:false}));ground.rotation.x=-Math.PI/2;ground.position.y=new THREE.Box3().setFromObject(model).min.y-.01;scene.add(ground);
  host.replaceChildren(renderer.domElement);renderer.domElement.setAttribute('aria-label','Mô hình 3D bánh mì trứng');
  const controls=new OrbitControls(camera,renderer.domElement);controls.target.set(0,.1,0);controls.enablePan=false;controls.minDistance=5;controls.maxDistance=16;controls.minPolarAngle=.15;controls.maxPolarAngle=Math.PI*.87;controls.enableDamping=!matchMedia('(prefers-reduced-motion: reduce)').matches;controls.dampingFactor=.09;controls.update();
  const direction=camera.position.clone().sub(controls.target).normalize();
  const resize=()=>{const r=host.getBoundingClientRect();if(!r.width||!r.height)return;renderer.setSize(r.width,r.height,false);camera.aspect=r.width/r.height;camera.updateProjectionMatrix();const distance=9.4*Math.max(1,1/camera.aspect);controls.minDistance=distance*.5;controls.maxDistance=distance*1.8;camera.position.copy(controls.target).add(direction.clone().multiplyScalar(distance));controls.update();controls.saveState();};new ResizeObserver(resize).observe(host);resize();
  const api={renderer,scene,camera,controls,model,resize};
  window.bepSomModel=api;
  api.downloadGLB=async()=>{const {GLTFExporter}=await import('three/addons/exporters/GLTFExporter.js');const buffer=await new GLTFExporter().parseAsync(model,{binary:true,maxTextureSize:1024});const url=URL.createObjectURL(new Blob([buffer],{type:'model/gltf-binary'})),link=document.createElement('a');link.href=url;link.download='banh-mi-trung.glb';link.click();setTimeout(()=>URL.revokeObjectURL(url),60000);};
  return api;
 };
 const tick=()=>{if(!dialog.open||document.hidden){frame=0;return;}instance.controls.update();instance.renderer.render(instance.scene,instance.camera);frame=requestAnimationFrame(tick);};
 opener.addEventListener('click',async()=>{
  const id=++generation;overflow=document.body.style.overflow;document.body.style.overflow='hidden';dialog.showModal();
  const status=dialog.querySelector('[data-image-error]');status.textContent='Đang tải mô hình 3D…';status.hidden=false;
  try{pending??=initialize().catch(e=>{pending=null;throw e;});instance=await pending;if(id!==generation||!dialog.open)return;status.hidden=true;instance.resize();instance.controls.reset();if(!frame)tick();}
  catch{if(id!==generation)return;status.textContent='Chưa mở được mô hình 3D. Hãy bật tăng tốc đồ họa trong trình duyệt và thử lại.';status.hidden=false;}
 });
 dialog.querySelector('[data-image-close]').addEventListener('click',()=>dialog.close());
 dialog.addEventListener('close',()=>{generation++;cancelAnimationFrame(frame);frame=0;document.body.style.overflow=overflow;opener.focus();});
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&dialog.open&&instance&&!frame)tick();});
 stage.addEventListener('keydown',e=>{if(!instance)return;const {camera,controls}=instance;if(['ArrowLeft','ArrowRight'].includes(e.key)){e.preventDefault();const offset=camera.position.clone().sub(controls.target);offset.applyAxisAngle(camera.up,e.key==='ArrowLeft'?-.12:.12);camera.position.copy(controls.target).add(offset);controls.update();}if(['+','=','-'].includes(e.key)){e.preventDefault();camera.position.sub(controls.target).multiplyScalar(e.key==='-'?1.1:.9).add(controls.target);controls.update();}});
}
