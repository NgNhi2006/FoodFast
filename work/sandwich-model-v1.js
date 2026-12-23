import * as THREE from 'three';
import { mergeGeometries, mergeVertices } from 'three/addons/utils/BufferGeometryUtils.js';

// Authored geometry: every ingredient occupies real three-dimensional space.
export async function buildSandwich() {
    const group = new THREE.Group();
    let seed = 83;
    const random = () => { seed = (seed * 1664525 + 1013904223) >>> 0; return seed / 4294967296; };
    const material = (color, roughness = .8) => new THREE.MeshStandardMaterial({ color, roughness });
    const crust = material('#dbad70'), crumb = material('#eed49e');
    const textureCanvas = document.createElement('canvas');
    textureCanvas.width = textureCanvas.height = 512;
    const ctx = textureCanvas.getContext('2d');
    ctx.fillStyle = '#d99a48'; ctx.fillRect(0,0,512,512);
    for(let i=0;i<18000;i++) {
        ctx.fillStyle = random()>.45 ? 'rgba(100,49,13,.15)' : 'rgba(255,230,170,.38)';
        ctx.beginPath(); ctx.ellipse(random()*512,random()*512,random()*2.5+.3,random()*1.5+.2,random()*Math.PI,0,Math.PI*2); ctx.fill();
    }
    const texture = new THREE.CanvasTexture(textureCanvas); texture.colorSpace = THREE.SRGBColorSpace;
    const crustTexture=await new THREE.TextureLoader().loadAsync('/models/bread-crust.webp');crustTexture.colorSpace=THREE.SRGBColorSpace;
    crust.map=crustTexture; crust.bumpMap=crustTexture; crust.bumpScale=.055;
    const mesh = (geometry, mat, position, scale) => {
        const object=new THREE.Mesh(geometry,mat); object.position.set(...position);
        if(scale)object.scale.set(...scale); object.castShadow=true;object.receiveShadow=true;group.add(object);return object;
    };
    const breadGeometry = new THREE.SphereGeometry(1,96,64);
    const positions=breadGeometry.attributes.position;
    for(let i=0;i<positions.count;i++) {
        const x=positions.getX(i),y=positions.getY(i),z=positions.getZ(i);
        const grain=Math.sin(x*49+y*31)*Math.sin(z*61+x*29)*.009 + Math.sin(x*13+z*17)*.012;
        positions.setXYZ(i,x*(1+grain),y*(1+grain),z*(1+grain));
    }
    breadGeometry.computeVertexNormals();
    mesh(breadGeometry,crust,[0,-.65,0],[2.35,.4,1.1]);
    mesh(new THREE.SphereGeometry(1,64,32),crumb,[0,-.34,0],[2.25,.13,1.04]);
    const topGeometry=breadGeometry.clone(),tp=topGeometry.attributes.position;
    for(let i=0;i<tp.count;i++){const x=tp.getX(i),y=tp.getY(i),z=tp.getZ(i);if(y<=0)continue;const d=Math.min(...[-1.4,-.45,.5,1.4].map(c=>Math.abs(x*2.4+z*.45-c)));tp.setY(i,y-Math.exp(-((d/.07)**2))*.09*y);}
    topGeometry.computeVertexNormals();
    const top=mesh(topGeometry,crust,[0,.51,-.1],[2.4,.95,1.14]); top.rotation.x=-.21;
    const tube=(points,radius,mat)=>mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(points.map(p=>new THREE.Vector3(...p))),12,radius,5,false),mat,[0,0,0]);
    // Pale flour traces follow the crown instead of floating in front of it.
    const flour=material('#ead0a0');
    const rind=material('#32692c'),flesh=material('#d2e0a0'),seedMat=material('#e9eac0');
    for(let i=0;i<5;i++) {
        const x=-1.7+i*.8,z=.7+(i%2)*.13;
        mesh(new THREE.CylinderGeometry(.43,.43,.09,40),rind,[x,-.12,z]);
        mesh(new THREE.CylinderGeometry(.365,.365,.095,40),flesh,[x,-.11,z]);
        for(let j=0;j<7;j++) {const a=j/7*Math.PI*2;mesh(new THREE.SphereGeometry(.035,8,6),seedMat,[x+Math.cos(a)*.19,-.055,z+Math.sin(a)*.19],[.6,.3,1.3]);}
    }
    const carrot=material('#e88c28'),radish=material('#f5e8cc');
    for(let i=0;i<65;i++) {
        const x=(random()-.5)*4.7,z=(random()-.5)*1.6,y=-.13+random()*.3;
        tube([[x-.25,y,z],[x,y+.06,z+.18],[x+.26,y-.1,z+.32]],.025+random()*.012,i%3?carrot:radish);
    }
    const whiteShape=new THREE.Shape();
    for(let i=0;i<=80;i++) {const a=i/80*Math.PI*2,r=1+.08*Math.sin(a*7)+.045*Math.sin(a*13);const x=Math.cos(a)*r*1.35,y=Math.sin(a)*r*.83;i?whiteShape.lineTo(x,y):whiteShape.moveTo(x,y);}
    const white=mesh(new THREE.ExtrudeGeometry(whiteShape,{depth:.06,bevelEnabled:true,bevelThickness:.035,bevelSize:.035,bevelSegments:2,steps:1}),material('#fff0cc'),[.4,.12,.95]);white.rotation.x=-Math.PI/2;
    mesh(new THREE.SphereGeometry(1,48,32),material('#eda51a',.35),[.52,.36,1.02],[.59,.22,.5]);
    const pepper=material('#4c3924');
    for(let i=0;i<28;i++){const a=random()*Math.PI*2,r=Math.sqrt(random())*.5;mesh(new THREE.SphereGeometry(.012,5,4),pepper,[.52+Math.cos(a)*r,.37+.2*Math.sqrt(1-r*r/.36),1.02+Math.sin(a)*r*.8]);}
    const leafMat=material('#37862f');leafMat.side=THREE.DoubleSide;
    const vein=material('#77a342');
    for(let i=0;i<26;i++) {
        const x=(random()-.5)*4.2,z=(random()-.5)*1.9,y=.12+random()*.12;
        const shape=new THREE.Shape();shape.moveTo(0,0);
        shape.bezierCurveTo(-.3,.06,-.36,.22,-.17,.25);shape.bezierCurveTo(-.38,.42,-.11,.47,0,.38);
        shape.bezierCurveTo(.12,.57,.3,.37,.17,.25);shape.bezierCurveTo(.45,.2,.29,.03,0,0);
        const leafGeometry=new THREE.ShapeGeometry(shape,8),lp=leafGeometry.attributes.position;
        for(let j=0;j<lp.count;j++)lp.setZ(j,Math.sin(lp.getY(j)*8)*.045);
        leafGeometry.computeVertexNormals();const leaf=mesh(leafGeometry,leafMat,[x,y,z]);
        leaf.rotation.set(-Math.PI/2+(random()-.5)*.9,0,random()*Math.PI*2);leaf.scale.setScalar(.9+random()*.65);
        tube([[x,y-.09,z],[x+.06,y+.01,z+.14]],.012,vein);
    }
    // Small crust flakes add silhouette detail and survive at close viewing distances.
    for(let i=0;i<65;i++) {
        const a=random()*Math.PI*2,b=Math.acos(random()*2-1),x=Math.sin(b)*Math.cos(a),y=Math.cos(b),z=Math.sin(b)*Math.sin(a);
        if(y<.15)continue;
        mesh(new THREE.IcosahedronGeometry(.009+random()*.015,0),i%4?crust:flour,[x*2.4,.51+y*.954,z*1.14-.1],[1.8,.5,1]);
    }
    group.name='Bep Som — egg banh mi, authored 3D illustration';
    group.updateMatrixWorld(true);const batches=new Map();
    for(const part of group.children){let g=part.geometry.clone().applyMatrix4(part.matrixWorld);if(g.index)g=g.toNonIndexed();if(!batches.has(part.material))batches.set(part.material,[]);batches.get(part.material).push(g);}
    const optimized=new THREE.Group();optimized.name=group.name;
    for(const [mat,geometries]of batches){const merged=mergeGeometries(geometries),part=new THREE.Mesh(mergeVertices(merged),mat);merged.dispose();part.castShadow=true;optimized.add(part);geometries.forEach(g=>g.dispose());}
    texture.dispose();return optimized;
}

