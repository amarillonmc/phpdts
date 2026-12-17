// 离线生成：node tools/showcase/bake.cjs（需 sharp，仅制作用）。运行游戏只读取 GLB / WebP。
const fs = require('node:fs'), path = require('node:path'), sharp = require('sharp');
const dir = path.join(__dirname, '../../img/showcase');
fs.mkdirSync(dir,{recursive:true});
const {max,min,sin,cos,PI,ceil}=Math, pi=PI;
const colors={
	brass:'ac6527',gold:'fac35d',ivory:'ffe9b7',bronze:'7b3925',steel:'637891',silver:'b7d0de',
	obsidian:'201c2b',ink:'102c3b',jade:'15766f',mint:'69d9bb',blue:'2b619f',ice:'89dffa',
	red:'ad2932',ruby:'dc334e',coral:'fb765a',pink:'f78eab',violet:'864dba',wood:'945231',
	paper:'efd9ac',green:'629855',amber:'f69521',white:'fffaf1',glow:'53fbee',fire:'ffd456'
};
const names=Object.keys(colors);
const mats=names.map(name=>[name,colors[name].match(/../g).map(x=>parseInt(x,16))]);
const sub=(a,b)=>a.map((x,i)=>x-b[i]), cross=([x,y,z],[a,b,c])=>[y*c-z*b,z*a-x*c,x*b-y*a],norm=a=>a.map(x=>x/Math.hypot(...a));
let tri,part,parts,png;
function T(m,a,b,c,uv) {
	const n=cross(sub(b,a),sub(c,a));
	if(!colors[m] || !Number.isFinite(Math.hypot(...n))) throw Error('Invalid triangle '+m+' '+JSON.stringify([a,b,c]));
	if(Math.hypot(...n)>1e-8) tri.push({m:uv?mats.length:names.indexOf(m),part,v:[a,b,c],n:norm(n),uv});
}
function Q(m,a,b,c,d){ T(m,a,b,c); T(m,a,c,d); }
// 每枚棋子一张个人徽标。顶点从左下逆时针起，glTF 贴图原点在左上。
function insignia(id,[a,b,c,d]) {
	if(png) throw Error('Duplicate insignia '+id);
	png=fs.readFileSync(path.join(__dirname,'insignia',id+'.png'));
	T('white',a,b,c,[[0,1],[1,1],[1,0]]);
	T('white',a,c,d,[[0,1],[1,0],[0,0]]);
}
function group(motion,pivot,fn) {
	part=parts.push({motion,pivot})-1;
	fn();
	part=0;
}
function rod(m,a,b,r,n=8,R=r) {
	const d=sub(b,a);
	if(Math.hypot(...d)<1e-7) return;
	const u=norm(cross(d,Math.abs(d[0])<Math.abs(d[1])+.00001?[1,0,0]:[0,1,0])),v=norm(cross(d,u));
	const pt=(p,i,r)=>p.map((x,k)=>x+r*(cos(i*2*PI/n)*u[k]+sin(i*2*PI/n)*v[k]));
	for(let i=0;i<n;i++) {
		const A=pt(a,i,r),B=pt(a,i+1,r),C=pt(b,i+1,R),D=pt(b,i,R);
		Q(m,A,B,C,D); T(m,a,B,A); T(m,b,D,C);
	}
}
function cyl(m,x,y,z,r,h,axis='y',n=24,R=r) {
	const a=[x,y,z],b=a.slice(),k='xyz'.indexOf(axis);
	a[k]-=h/2;b[k]+=h/2;rod(m,a,b,r,n,R);
}
function surface(m,n,k,point) {
	for(let i=0;i<n;i++) for(let j=0;j<k;j++)
		Q(m,point(i,j),point(i+1,j),point(i+1,j+1),point(i,j+1));
}
function ring(m,x,y,z,r,t,axis='z',n=32) {
	surface(m,n,6,(i,j)=>{
		const a=i*2*PI/n,b=j*PI/3,q=r+t*cos(b),u=q*cos(a),v=q*sin(a),w=t*sin(b);
		if(axis==='y')return [x+v,y+w,z+u];
		if(axis==='x')return [x+w,y+u,z+v];
		return [x+u,y+v,z+w];
	});
}
function orb(m,x,y,z,rx,ry=rx,rz=rx,n=12) {
	const k=ceil(n/2);
	surface(m,n,k,(i,j)=>{
		const a=i*2*PI/n,b=(j/k-.5)*PI;
		return [x+rx*cos(a)*cos(b),y+ry*sin(b),z-rz*sin(a)*cos(b)];
	});
}
function gem(m,x,y,z,w,h,d) {
	const points=[[x+w,y,z],[x,y+h,z],[x-w,y,z],[x,y-h,z]];
	points.forEach((v,i)=>{const u=points[(i+1)%4];T(m,v,u,[x,y,z+d]);T(m,u,v,[x,y,z-d]);});
}
// 用耳切法给凹多边形封面，正背面都可检视。
function plate(m,p,z,d,side=m) {
	p=p.slice();
	if(p.reduce((s,[x,y],i)=>s+x*p[(i+1)%p.length][1]-y*p[(i+1)%p.length][0],0)<0)p.reverse();
	const f=a=>[...a,z+d/2],b=a=>[...a,z-d/2];
	p.forEach((a,i)=>{const c=p[(i+1)%p.length];Q(side,b(a),b(c),f(c),f(a));});
	const turn=([x,y],[u,v],[s,t])=>(u-x)*(t-y)-(v-y)*(s-x);
	while(p.length>2) {
		const n=p.length;
		const i=p.findIndex((a,i)=>{
			const l=p[(i+n-1)%n],r=p[(i+1)%n];
			return turn(l,a,r)>0 && !p.some(q=>q!==a&&q!==l&&q!==r&&turn(l,a,q)>=0&&turn(a,r,q)>=0&&turn(r,l,q)>=0);
		});
		if(i<0)break;
		const a=p[(i+n-1)%n],c=p[i],e=p[(i+1)%n];
		T(m,f(a),f(c),f(e)); T(m,b(e),b(c),b(a));
		p.splice(i,1);
	}
}
function box(m,x,y,z,w,h,d,t=0) {
	plate(m,[[-1,-1],[1,-1],[1,1],[-1,1]].map(([u,v])=>[x+(u*w*cos(t)-v*h*sin(t))/2,y+(u*w*sin(t)+v*h*cos(t))/2]),z,d);
}
// 每条折线压出金属字。坐标在 10 × 10 字格内，纵坐标从底部起算。
const strokes={
	'王':'1999 2585 1191 5159','车':'1898 4915 1585 1393 5650','马':'2989 8975 3725 2595 9581 8161 1373',
	'象':'4927 3888 8867 2797 9795 9525 2527 5755 5513 4544 4412 4362 6260 6040 5210 9363 6390',
	'兵':'2823 2899 2686 7376 1393 3310 7390','后':'2924 2410 2999 2696 3431 3494 9491 9131',
	'士':'1696 2181 5159','炮':'1614 4625 2923 2310 2341 6946 5898 9893 9383 5686 8684 8454 5651 5191 9192',
	'击':'2888 1595 5159 1311 1191 9193','破':'1848 3825 1513 1525 2545 4542 4222 2225 4950 5898 7679 5696 6590 9650',
	'茶':'1888 3739 7779 5714 5794 2585 5056 3311 7391','红':'4936 3616 4613 1142 5999 7179 5191',
	'杀':'2986 8916 1494 5056 3311 7391','善':'3977 7967 1888 2686 1595 5559 2414 1494 2123 2393 9391 9121',
	'拒':'1848 1345 3920 5999 5951 5191 5696 9693 9353','收':'1814 1444 4149 6955 6898 6890 9850',
	'思':'2926 2989 8986 8626 5956 2787 1310 3431 4171 7173 5553 9391','念':'5916 5996 5756 2676 7654 1310 3431 4171 7173 5452 9391',
	'证':'2928 1626 2621 2143 4999 7079 7494 5156 3191',
	A:'0119 1999 9991 1494',B:'1119 1979 7997 9775 7515 7593 9371 7111',C:'9919 1911 1191',D:'1119 1969 6996 9694 9461 6111',
	E:'9919 1911 1191 1585',F:'9919 1911 1585',G:'9919 1911 1191 9195 9555',H:'1119 9199 1595',I:'1999 5159 1191',J:'1999 7971 7111 1113',
	K:'1119 1599 1591',L:'1911 1191',M:'1119 1955 5599 9991',N:'1119 1991 9199',O:'1191 9199 9919 1911',P:'1119 1999 9995 9515',
	Q:'1191 9199 9919 1911 5490',R:'1119 1999 9995 9515 5591',S:'9919 1915 1595 9591 9111',T:'1999 5159',U:'1911 1191 9199',V:'1951 5199',W:'1911 1155 5591 9199',X:'1991 1199',Y:'1955 5599 5551',Z:'1999 9911 1191',
	0:'1999 9991 9111 1119',1:'2759 5951 2191',2:'1999 9995 9515 1511 1191',3:'1999 9991 9111 2595',4:'1915 1595 9199',5:'9919 1915 1595 9591 9111',6:'9919 1911 1191 9195 9515',7:'1999 9931',8:'1999 9991 9111 1119 1595',9:'1915 1595 9199 9919',
	'!':'5954 5152','-':'1595','+':'1595 5159','.':'5152','/':'1199',' ':''
};
function label(m,text,x,y,z,s,back=false) {
	const l=String(text).split(''),width=c=>c.charCodeAt(0)>255?1.12:.8;
	let u=x-l.reduce((t,c)=>t+width(c)*s,0)/2;
	for(const ch of l) {
		const w=width(ch),weight=w>1?.088:.119;
		if(strokes[ch])for(const line of strokes[ch].split(' ')) {
			const [a,b,c,d]=line.split('').map(Number),dx=(c-a)*w*.087,dy=(d-b)*.105;
			const cx=u+s*(w/2+((a+c)/2-5)*w*.087);
			box(m,back?2*x-cx:cx, y+((b+d)/2-5)*s*.105,z,
				s*(Math.hypot(dx,dy)+weight*.83),s*weight,.013,Math.atan2(dy,back?-dx:dx));
		}
		u+=w*s;
	}
}
function exportModel(id){
const chunks=[],bufferViews=[],accessors=[],primitives=[];
let at=0;
function add(data,type,size,extra={}){
 let id=bufferViews.length,b=Buffer.from(data.buffer);
 bufferViews.push({buffer:0,byteOffset:at,byteLength:b.length,target:!size?34963:34962});
 chunks.push(b,Buffer.alloc((4-b.length%4)%4));at+=b.length+(4-b.length%4)%4;
 accessors.push({bufferView:id,componentType:size?5126:5123,count:data.length/(size||1),type,...extra});return id;
}
const materials=mats.map(([name,color],i)=>({name,pbrMetallicRoughness:{baseColorFactor:[...color.map(x=>(x/255)**2.2),1],metallicFactor:i<6?.65:.18,roughnessFactor:.36},...(i>=23?{emissiveFactor:color.map(x=>x/1024)}:{})}));
if(png)materials.push({name:'insignia',alphaMode:'MASK',alphaCutoff:.5,pbrMetallicRoughness:{
 baseColorFactor:[1,1,1,1],baseColorTexture:{index:0},metallicFactor:.1,roughnessFactor:.55
}});
let vcount=0;
parts.forEach((part,index)=>{
 materials.forEach((v,m)=>{
 let V=[],N=[],I=[],UV=[],map=new Map();
 for(const t of tri)if(t.m===m && t.part===index)for(const [i,p] of t.v.entries()){
 const k=[...p,...t.n].map(x=>Math.round(x*1e6)).join('_');
 if(!map.has(k)){map.set(k,V.length/3);V.push(...p);N.push(...t.n);if(t.uv)UV.push(...t.uv[i]);}
 I.push(map.get(k));
 }
 if(!I.length) return;
 vcount+=V.length/3;
 const f=new Float32Array(V),extent=fn=>[0,1,2].map(i=>fn(...f.filter((x,k)=>k%3===i)));
 const P=add(f,'VEC3',3,{min:extent(min),max:extent(max)}),NN=add(new Float32Array(N),'VEC3',3),idx=add(new Uint16Array(I),'SCALAR',0);
 const attributes={POSITION:P,NORMAL:NN};
 if(UV.length)attributes.TEXCOORD_0=add(new Float32Array(UV),'VEC2',2);
 primitives.push({attributes,indices:idx,material:m,extras:part});
});
 });
 const gltf={asset:{version:'2.0',generator:'PHPDTS'},scene:0,scenes:[{nodes:[0]}],nodes:[{name:id,mesh:0}],meshes:[{primitives}],materials,bufferViews,accessors};
 if(png){
  gltf.images=[{bufferView:bufferViews.length,mimeType:'image/png'}];
  gltf.textures=[{source:0}];
  bufferViews.push({buffer:0,byteOffset:at,byteLength:png.length});
  chunks.push(png,Buffer.alloc((4-png.length%4)%4));
 }
 const bin=Buffer.concat(chunks);
 gltf.buffers=[{byteLength:bin.length}];
 const s=Buffer.from(JSON.stringify(gltf)),json=Buffer.concat([s,Buffer.alloc((4-s.length%4)%4,32)]),header=Buffer.alloc(20),foot=Buffer.alloc(8);
 header.write('glTF');header.writeUInt32LE(2,4);header.writeUInt32LE(28+json.length+bin.length,8);header.writeUInt32LE(json.length,12);header.write('JSON',16);
 foot.writeUInt32LE(bin.length);foot.write('BIN\0',4);
 const data=Buffer.concat([header,json,foot,bin]);fs.writeFileSync(path.join(dir,id+'.glb'),data);
 console.log(id,tri.length,'triangles',vcount,'vertices',data.length,'bytes');
}


const W=1024;
async function render(angle,tilt,tri,png){
 const tex=png && await sharp(png).ensureAlpha().raw().toBuffer({resolveWithObject:true});
 const ca=cos(angle),sa=sin(angle),ct=cos(tilt),st=sin(tilt);
 const rotate=([x,y,z])=>[x*ca+z*sa,y*ct+(x*sa-z*ca)*st,(z*ca-x*sa)*ct+y*st];
 const buf=Buffer.alloc(W*W*4),Z=new Float32Array(W*W).fill(-3);
 const color=new Uint32Array(buf.buffer,buf.byteOffset,W*W);
 function proj(p){let [x,y,z]=rotate(p),k=W*.434/(1-.09*z);return [W*.5+k*x,W*.5-k*y,tex?z/(1-.09*z):z]}
 for(const t of tri){
 const [nx,ny,nz]=rotate(t.n);
 if(nz<-.1)continue;
 const [[ax,ay,az],[bx,by,bz],[cx,cy,cz]]=t.v.map(proj);
 let u=bx-ax,v=by-ay,p=cx-ax,q=cy-ay,det=u*q-v*p;
 if(det>=-1e-5)continue;
 const l=max(0,Math.ceil(min(ax,bx,cx))),r=min(W-1,Math.floor(max(ax,bx,cx))),lo=max(0,Math.ceil(min(ay,by,cy))),hi=min(W-1,Math.floor(max(ay,by,cy)));
 let U=q/det,V=-p/det,P=-v/det,Q=u/det;
 const [R,G,B]=t.uv?[]:mats[t.m][1];
 const dif=.55+.47*max(0,ny*.67-nx*.38+nz*.62)+.15*max(0,nx*.9-ny*.44);
 const s1=max(.0,nx*-.38+ny*.36+nz*.854)**32,s2=max(0,nx*.85-ny*.28+nz*.445)**20;
 for(let y=lo;y<=hi;y++){
 let a=(l-ax)*U+(y-ay)*V,b=(l-ax)*P+(y-ay)*Q;
 for(let x=l;x<=r;x++,a+=U,b+=P){
 if(a<-1e-6||b<-1e-6||a+b>1.000001)continue;
 const i=x+y*W,z=az+(bz-az)*a+(cz-az)*b;if(z<Z[i])continue;
 if(t.uv){
  // 透视校正，让贴花与下层几何面在斜视下保持对齐。
  const [A,B,C]=t.uv,w=tex.info.width;
  const wa=(1-a-b)*(1+.09*az),wb=a*(1+.09*bz),wc=b*(1+.09*cz);
  const coord=k=>max(0,min(w-1,Math.floor(w*(wa*A[k]+wb*B[k]+wc*C[k])/(1+.09*z))));
  const j=(coord(0)+coord(1)*w)*4,rgba=tex.data;
  if(rgba[j+3]<128)continue;
  Z[i]=z;
  color[i]=0xff000000|(rgba[j+2]<<16)|(rgba[j+1]<<8)|rgba[j];
  continue;
 }
 Z[i]=z;
 let sheen=sin(7*x/W+4*y/W+2*nx+ny);
 const hot=(135*s1+88*s2)*(t.m==7?.25:1)+max(0,sheen)**8*(t.m===7?9:30)+max(0,.35-nz)*160;
 const m=t.m>=23?1.01:dif+.13*sheen+.09*(.5-y/W);
 color[i]=0xff000000|(min(255,B*m+hot*1.05)<<16)|(min(255,G*m+hot)<<8)|min(255,R*m+hot);
 }
 }
 }
 return sharp(buf,{raw:{width:W,height:W,channels:4}});
}

const jobs = [];
function model(id,fn) {
	if(process.argv[2] && !id.match(process.argv[2])) return;
	tri=[];parts=[{}];part=0;png=null;
	fn(); exportModel(id);
	const img=render(.27,.26,tri,png);
	for(const size of [144,512]) jobs.push(img.then(source=>source.clone().resize(size).webp({quality:84})
		.toFile(path.join(dir,id+(size===144?'-sm':'')+'.webp'))));
}
const api={model,box,cyl,ring,orb,rod,plate,gem,label,group,T,Q,insignia,PI};
require('./keepsakes.cjs')(api);
require('./tokens.cjs')(api);
require('./instructors.cjs')(api);
require('./relics.cjs')(api);
require('./crests.cjs')(api);
Promise.all(jobs).catch(e=>{console.error(e);process.exitCode=1;});
