import * as THREE from 'three';
import {mergeGeometries,mergeVertices} from 'three/addons/utils/BufferGeometryUtils.js';

export async function buildSandwich(){
 const group=new THREE.Group();let seed=83;
 const rnd=()=>{seed=(seed*1664525+1013904223)>>>0;return seed/4294967296;};
 const load=async name=>{const t=await new THREE.TextureLoader().loadAsync('/models/'+name);t.colorSpace=THREE.SRGBColorSpace;return t;};
 const [breadMap,leafMap,eggMap]=await Promise.all([load('bread-real.webp'),load('cilantro-real.png'),load('egg-white-real.webp')]);
 // Derivative normal maps preserve relief when the material is exported to glTF.
 const details=(image,strength)=>{
  const size=512,c=document.createElement('canvas');c.width=c.height=size;const ctx=c.getContext('2d');ctx.drawImage(image,0,0,size,size);const pixels=ctx.getImageData(0,0,size,size).data,norm=ctx.createImageData(size,size),rough=ctx.createImageData(size,size);
  const l=(x,y)=>{const i=(((y+size)%size)*size+(x+size)%size)*4;return(pixels[i]*.3+pixels[i+1]*.59+pixels[i+2]*.11)/255;};
  for(let y=0;y<size;y++)for(let x=0;x<size;x++){const i=(y*size+x)*4,n=new THREE.Vector3((l(x-1,y)-l(x+1,y))*strength,(l(x,y-1)-l(x,y+1))*strength,1).normalize();norm.data.set([(n.x*.5+.5)*255,(n.y*.5+.5)*255,(n.z*.5+.5)*255,255],i);const r=150+l(x,y)*85;rough.data.set([r,r,r,255],i);}
  const a=document.createElement('canvas'),b=document.createElement('canvas');a.width=a.height=b.width=b.height=size;a.getContext('2d').putImageData(norm,0,0);b.getContext('2d').putImageData(rough,0,0);return {normal:new THREE.CanvasTexture(a),rough:new THREE.CanvasTexture(b)};
 };
 const bd=details(breadMap.image,3.8),ld=details(leafMap.image,1.1),ed=details(eggMap.image,.6);
 const crust=new THREE.MeshStandardMaterial({map:breadMap,normalMap:bd.normal,normalScale:new THREE.Vector2(.8,.8),roughnessMap:bd.rough,roughness:.95,vertexColors:true});
 crust.name='Golden crust — albedo, normal and roughness';
 const plain=(color,roughness=.65)=>new THREE.MeshStandardMaterial({color,roughness}),crumb=plain('#eed9af',.95);
 const mesh=(g,m,p=[0,0,0])=>{const o=new THREE.Mesh(g,m);o.position.set(...p);group.add(o);return o;};
 const tube=(points,radius,m)=>mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(points.map(p=>new THREE.Vector3(...p))),14,radius,6,false),m);
 const profile=u=>Math.pow(Math.max(0,1-Math.pow(Math.abs(u),2.5)),.55);
 const gap=(u,z)=>.42*Math.pow(Math.max(0,1-u*u),.6)*(.65+.35*z/1.08);
 // Matching half-loaf shells meet at the ends and open along the front slit.
 for(const upper of [true,false]){
  const p=[],uv=[],color=[],ix=[],rows=112,cols=64;
  for(let i=0;i<=rows;i++)for(let j=0;j<=cols;j++){
   const u=i/rows*2-1,r=profile(u),a=(upper?-Math.PI/2:Math.PI/2)+j/cols*Math.PI;
   let z=Math.sin(a)*1.08*r,x=u*2.4;const grain=Math.sin(x*31+z*17)*Math.sin(z*43-x*23)*.006;
   let y=(upper?.15+gap(u,z):.15-.23*r)+Math.cos(a)*(upper?.87:.6)*r;
   if(upper){const d=Math.min(...[-1.4,-.45,.55,1.45].map(k=>Math.abs(x+z*.45-k)));y-=Math.exp(-((d/.055)**2))*.045*Math.max(0,Math.cos(a));}
   y+=grain*r;z+=grain*r;p.push(x,y,z);uv.push(i/rows,j/cols);const toast=.93+.07*Math.cos(a);color.push(toast,toast,toast);
   if(i<rows&&j<cols){const a=i*(cols+1)+j,b=a+1,c=a+cols+1,d=c+1;ix.push(a,b,c,b,d,c);}
  }
  const g=new THREE.BufferGeometry();g.setAttribute('position',new THREE.Float32BufferAttribute(p,3));g.setAttribute('uv',new THREE.Float32BufferAttribute(uv,2));g.setAttribute('color',new THREE.Float32BufferAttribute(color,3));g.setIndex(ix);g.computeVertexNormals();mesh(g,crust);
  const cp=[],cu=[],ci=[],n=96,k=16;
  for(let i=0;i<=k;i++)for(let j=0;j<=n;j++){const a=j/n*Math.PI*2,s=i/k,x=Math.cos(a)*2.4*s,z=Math.sin(a)*1.08*s,u=x/2.4;cp.push(x,(upper?.15+gap(u,z):.15-.23*profile(u))+(upper?-.006:.006),z);cu.push(x/4.8+.5,z/2.16+.5);if(i<k&&j<n){const a=i*(n+1)+j,b=a+1,c=a+n+1,d=c+1;upper?ci.push(a,c,b,b,c,d):ci.push(a,b,c,b,d,c);}}
  const cg=new THREE.BufferGeometry();cg.setAttribute('position',new THREE.Float32BufferAttribute(cp,3));cg.setAttribute('uv',new THREE.Float32BufferAttribute(cu,2));cg.setIndex(ci);cg.computeVertexNormals();mesh(cg,crumb);
 }
 // Uncut rear hinge: both halves belong to the same loaf at the back.
 {const p=[],uv=[],colors=[],ix=[],rows=112,cols=12;for(let i=0;i<=rows;i++)for(let j=0;j<=cols;j++){const u=i/rows*2-1,r=profile(u),s=j/cols,z=-1.08*r,low=.15-.23*r,high=.15+gap(u,z);p.push(u*2.4,THREE.MathUtils.lerp(low,high,s),z-.025*Math.sin(s*Math.PI)*r);uv.push(i/rows,s*.25);colors.push(.92,.92,.92);if(i<rows&&j<cols){const a=i*(cols+1)+j,b=a+1,c=a+cols+1,d=c+1;ix.push(a,b,c,b,d,c);}}const g=new THREE.BufferGeometry();g.setAttribute('position',new THREE.Float32BufferAttribute(p,3));g.setAttribute('uv',new THREE.Float32BufferAttribute(uv,2));g.setAttribute('color',new THREE.Float32BufferAttribute(colors,3));g.setIndex(ix);g.computeVertexNormals();mesh(g,crust);}
 // Textured cucumber cross-sections, thin rinds and small translucent seeds.
 const cc=document.createElement('canvas');cc.width=cc.height=256;const cx=cc.getContext('2d'),data=cx.createImageData(256,256);
 for(let y=0;y<256;y++)for(let x=0;x<256;x++){const r=Math.hypot(x-128,y-128)/128,n=(rnd()-.5)*22,i=(y*256+x)*4;data.data.set([181+n-r*15,207+n-r*8,133+n-r*14,255],i);}cx.putImageData(data,0,0);
 for(let j=0;j<13;j++){const a=j/13*Math.PI*2;cx.fillStyle=j%3?'#e4e6ad':'#f1edca';cx.beginPath();cx.ellipse(128+Math.cos(a)*42,128+Math.sin(a)*42,5,13,a,0,Math.PI*2);cx.fill();}
 const cucumberMap=new THREE.CanvasTexture(cc);cucumberMap.colorSpace=THREE.SRGBColorSpace;
 const flesh=new THREE.MeshPhysicalMaterial({map:cucumberMap,roughness:.38,clearcoat:.16,clearcoatRoughness:.4}),rind=plain('#376b26');
 for(let i=0;i<6;i++){const x=-1.7+i*.65+(rnd()-.5)*.18,z=.6+Math.sin(i*.9)*.22,y=-.02+rnd()*.035,angle=(rnd()-.5)*.3;const side=mesh(new THREE.CylinderGeometry(.37,.38,.07,48,1,true),rind,[x,y,z]);side.rotation.z=angle;const top=mesh(new THREE.CircleGeometry(.365,48),flesh,[x,y+.038,z]);top.rotation.set(-Math.PI/2,angle,0);}
 const carrot=plain('#e59631',.45),radish=plain('#f4ead6',.45),stem=plain('#5c8530',.7);
 for(let i=0;i<80;i++){const x=(rnd()-.5)*4.05,z=(rnd()-.5)*1.65,y=.01+rnd()*.12,bend=(rnd()-.5)*.35;tube([[x-.23,y,z],[x,y+.035,z+.12+bend],[x+.25,y-.07,z+.23]],.013+rnd()*.014,i%3?carrot:radish);}
 // Fried white is a thin rippled surface with a browned, irregular edge.
 const eggMat=new THREE.MeshPhysicalMaterial({map:eggMap,normalMap:ed.normal,normalScale:new THREE.Vector2(.35,.35),roughness:.4,clearcoat:.18,clearcoatRoughness:.35,vertexColors:true,side:THREE.DoubleSide});
 eggMat.name='Thin fried white — moist surface and crisp edge';
 const ep=[],eu=[],ec=[],ei=[],rings=28,segments=128;
 for(let i=0;i<=rings;i++)for(let j=0;j<=segments;j++){
  const r=i/rings,a=j/segments*Math.PI*2,edge=1+.055*Math.sin(a*7+.7)+.035*Math.sin(a*13)+.02*Math.cos(a*21),x=Math.cos(a)*r*1.13*edge,z=Math.sin(a)*r*.66*edge;
  const ripple=(Math.sin(x*17)*Math.cos(z*22)*.012+Math.sin(a*11)*.014)*r*r;ep.push(x+.28,.13+ripple+.018*(1-r),z+1.1);eu.push(x/2.5+.5,z/1.5+.5);
  const burnt=THREE.MathUtils.smoothstep(r,.85,1)*(.55+.35*Math.sin(a*9)**2);ec.push(1,1-burnt*.35,1-burnt*.68);
  if(i<rings&&j<segments){const a=i*(segments+1)+j,b=a+1,c=a+segments+1,d=c+1;ei.push(a,c,b,b,c,d);}
 }
 const eg=new THREE.BufferGeometry();eg.setAttribute('position',new THREE.Float32BufferAttribute(ep,3));eg.setAttribute('uv',new THREE.Float32BufferAttribute(eu,2));eg.setAttribute('color',new THREE.Float32BufferAttribute(ec,3));eg.setIndex(ei);eg.computeVertexNormals();mesh(eg,eggMat);
 const yolkMat=new THREE.MeshPhysicalMaterial({color:'#df9205',roughness:.34,clearcoat:.05,clearcoatRoughness:.35});const yolk=mesh(new THREE.SphereGeometry(1,64,40),yolkMat,[.28,.15,1.17]);yolk.scale.set(.49,.15,.44);
 const toast=plain('#ad6228',.82),bubbleMat=plain('#f7e3b8',.55),pepper=plain('#5c4732',.9);
 for(let i=0;i<80;i++){const a=rnd()*Math.PI*2,r=.88+rnd()*.12,x=Math.cos(a)*1.13*r+.28,z=Math.sin(a)*.66*r+1.1;const bubble=mesh(new THREE.SphereGeometry(.012+rnd()*.018,8,6),i%4?bubbleMat:toast,[x,.142,z]);bubble.scale.y=.35;}
 for(let i=0;i<32;i++){const a=rnd()*Math.PI*2,r=Math.sqrt(rnd())*.43,p=mesh(new THREE.IcosahedronGeometry(.006+rnd()*.006,0),pepper,[.28+Math.cos(a)*r,.15+.15*Math.sqrt(Math.max(0,1-r*r/.24)),1.17+Math.sin(a)*r*.88]);p.scale.y=.3;}
 // Curved, veined alpha-cut leaves retain real leaf silhouettes from every angle.
 const leafMat=new THREE.MeshPhysicalMaterial({map:leafMap,normalMap:ld.normal,normalScale:new THREE.Vector2(.32,.32),roughness:.58,clearcoat:.06,alphaTest:.38,side:THREE.DoubleSide});
 leafMat.name='Cilantro — veined, curved, alpha-cut leaves';
 for(let i=0;i<22;i++){const x=(rnd()-.5)*4.1;let z=(i%3===0?-.55:.65)+(rnd()-.5)*.6;if(Math.abs(x-.28)<.95&&z>.35)z=-.25-rnd()*.4;const y=.21+rnd()*.08,angle=rnd()*Math.PI*2,lg=new THREE.PlaneGeometry(.67,.8,12,14),lp=lg.attributes.position;
  for(let j=0;j<lp.count;j++){const x=lp.getX(j),y=lp.getY(j);lp.setZ(j,Math.sin(y*6)*.065+Math.sin(x*10+y*4)*.025+Math.abs(x)*.1);}lg.computeVertexNormals();const leaf=mesh(lg,leafMat,[x,y,z]);leaf.rotation.set(-Math.PI/2+(rnd()-.5)*.85,(rnd()-.5)*.3,angle);leaf.scale.setScalar(.8+rnd()*.5);tube([[x-.12,y-.1,z-.12],[x,y,z],[x+.05,y+.01,z+.14]],.009,stem);
 }
 group.name='Bep Som — detailed egg banh mi, continuous 3D';group.scale.set(.86,1.2,1);group.updateMatrixWorld(true);const batches=new Map();
 for(const part of group.children){let g=part.geometry.clone().applyMatrix4(part.matrixWorld);if(g.index)g=g.toNonIndexed();if(!g.attributes.color){const colors=new Float32Array(g.attributes.position.count*3);colors.fill(1);g.setAttribute('color',new THREE.BufferAttribute(colors,3));}if(!batches.has(part.material))batches.set(part.material,[]);batches.get(part.material).push(g);}
 const optimized=new THREE.Group();optimized.name=group.name;
 for(const [mat,parts]of batches){const joined=mergeGeometries(parts),m=new THREE.Mesh(mergeVertices(joined),mat);joined.dispose();parts.forEach(p=>p.dispose());m.castShadow=true;optimized.add(m);}return optimized;
}
