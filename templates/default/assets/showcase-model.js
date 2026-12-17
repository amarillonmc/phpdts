// 只读取 tools/showcase/bake.cjs 产出的 GLB（单网格、浮点坐标和法线、16 位索引）。
// 拆成独立模块，点开检视且浏览器支持 WebGL 时才下载模型。
export async function inspect(canvas, id, tier, signal, failed) {
	const gl = canvas.getContext('webgl', {alpha:true, antialias:true});
	if (!gl) throw Error('WebGL');
	canvas.addEventListener('webglcontextlost', failed, {signal});
	const response = await fetch('img/showcase/'+id+'.glb?v=20261217b', {signal});
	if (!response.ok) throw Error('GLB');
	const data = await response.arrayBuffer();
	if (signal.aborted) return;
	const view = new DataView(data);
	if (view.getUint32(0,true) !== 0x46546c67) throw Error('GLB');
	const length = view.getUint32(12,true);
	const model = JSON.parse(new TextDecoder().decode(new Uint8Array(data,20,length)));
	const program = gl.createProgram(), buffers = [];
	let frame, texture;
	signal.addEventListener('abort', () => {
		cancelAnimationFrame(frame);
		buffers.forEach(b => gl.deleteBuffer(b));
		if (texture) gl.deleteTexture(texture);
		gl.useProgram(null);
		gl.deleteProgram(program);
	}, {once:true});
	function shader(type, source) {
		const s = gl.createShader(type);
		gl.shaderSource(s, source);
		gl.compileShader(s);
		const ok = gl.getShaderParameter(s,gl.COMPILE_STATUS);
		if (ok) gl.attachShader(program,s);
		gl.deleteShader(s);
		if (!ok) throw Error('Shader');
	}
	shader(gl.VERTEX_SHADER,`
		attribute vec3 pos, normal;
		attribute vec2 uv;
		varying vec2 coord;
		uniform vec2 angles;
		uniform vec3 pivot;
		uniform vec4 motion;
		varying vec3 n,v;
		vec2 turn(vec2 p,float a) {
			return mat2(cos(a),sin(a),-sin(a),cos(a))*p;
		}
		vec3 rotatePart(vec3 p) {
			p.xz=turn(p.xz,-motion.x);
			p.xy=turn(p.xy,motion.y);
			return p;
		}
		vec3 rotateView(vec3 p) {
			p.xz=turn(p.xz,-angles.x);
			p.yz=turn(p.yz,angles.y);
			return p;
		}
		void main() {
			coord=uv;
			v=rotateView(pivot+rotatePart(pos-pivot)*motion.w+vec3(0.,motion.z,0.));
			n=rotateView(rotatePart(normal));
			gl_Position=vec4(v.xy*.86,-v.z*.70,1.0-v.z*.09);
		}`);
	shader(gl.FRAGMENT_SHADER,`
		precision mediump float;
		varying vec3 n,v;
		varying vec2 coord;
		uniform sampler2D insignia;
		uniform bool textured;
		uniform vec3 tint;
		uniform float glow, polish;
		void main() {
			if (${model.textures ? 'textured' : 'false'}) {
				vec4 texel=texture2D(insignia,coord);
				if (texel.a<.5) discard;
				gl_FragColor=vec4(texel.rgb,1.);
				return;
			}
			vec3 N=normalize(n);
			vec3 eye=normalize(vec3(-.2*v.xy,1.0));
			vec3 r=reflect(-eye,N);
			vec3 key=normalize(vec3(-.65,.72,.68));
			float lit=.56+.47*max(0.,dot(key,N))+.18*max(0.,dot(normalize(vec3(.84,-.35,.2)),N));
			float stripe=sin(5.*v.x-3.1*v.y+2.*N.x+N.y+5.);
			float hi=.62*pow(max(0.,dot(key,r)),16.)+.42*pow(max(0.,dot(normalize(vec3(.84,-.24,.05)),r)),15.);
			float edge=pow(1.-clamp(dot(N,eye),0.,1.),4.);
			vec3 rgb=tint*(lit+.13*stripe+.10*v.y)+vec3(1.,.98,.85)*(hi+.089*pow(max(0.,stripe),8.))+vec3(.39,.65,.68)*edge;
			rgb+=polish*(vec3(.12,.22,.21)*edge+vec3(.25,.2,.08)*pow(max(stripe,0.),6.));
			gl_FragColor=vec4(mix(rgb,tint*(.94+.28*polish),glow),1.);
		}`);
	gl.linkProgram(program);
	if (!gl.getProgramParameter(program,gl.LINK_STATUS)) throw Error('WebGL');
	gl.useProgram(program);
	gl.enable(gl.DEPTH_TEST);
	const pos = gl.getAttribLocation(program,'pos'), normal = gl.getAttribLocation(program,'normal');
	const uniform = k => gl.getUniformLocation(program,k);
	const angles=uniform('angles'), tint=uniform('tint'), glow=uniform('glow');
	const pivot=uniform('pivot'), motion=uniform('motion');
	gl.uniform1f(uniform('polish'), tier >= 2 ? 1 : 0);
	const uv=gl.getAttribLocation(program,'uv'), textured=uniform('textured');
	// 烘焙器每个模型最多嵌入一张方形 PNG，glTF 的 v=0 对应图片顶行。
	if (model.textures) {
		const image=model.images[model.textures[0].source], slice=model.bufferViews[image.bufferView];
		const bytes=new Uint8Array(data,length+28+slice.byteOffset,slice.byteLength);
		const bitmap=await createImageBitmap(new Blob([bytes],{type:image.mimeType}));
		if (signal.aborted) { bitmap.close(); return; }
		texture=gl.createTexture();
		gl.bindTexture(gl.TEXTURE_2D,texture);
		gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,gl.RGBA,gl.UNSIGNED_BYTE,bitmap);
		bitmap.close();
		gl.generateMipmap(gl.TEXTURE_2D);
	}
	function upload(index) {
		const accessor=model.accessors[index], slice=model.bufferViews[accessor.bufferView];
		const buffer=gl.createBuffer();
		buffers.push(buffer);
		gl.bindBuffer(slice.target,buffer);
		gl.bufferData(slice.target,new Uint8Array(data, length+28+(slice.byteOffset||0), slice.byteLength),gl.STATIC_DRAW);
		return buffer;
	}
	const parts = model.meshes[0].primitives.map(p => {
		const material=model.materials[p.material];
		return {
			v:upload(p.attributes.POSITION), n:upload(p.attributes.NORMAL), i:upload(p.indices),
			uv:material.pbrMetallicRoughness.baseColorTexture && upload(p.attributes.TEXCOORD_0),
			count:model.accessors[p.indices].count, light:material.emissiveFactor ? 1 : 0,
			color:material.pbrMetallicRoughness.baseColorFactor.slice(0,3).map(x => x**(1/2.2)),
			move:tier === 3 ? p.extras.motion : '', pivot:p.extras.pivot || [0,0,0]
		};
	});
	function set(attr,b,size=3) {
		gl.bindBuffer(gl.ARRAY_BUFFER,b);
		gl.enableVertexAttribArray(attr);
		gl.vertexAttribPointer(attr,size,gl.FLOAT,false,0,0);
	}
	let yaw=.27, pitch=.26, tick=0, last=0, drag;
	function draw() {
		gl.clear(gl.COLOR_BUFFER_BIT|gl.DEPTH_BUFFER_BIT);
		gl.uniform2f(angles,yaw,pitch);
		const phase=(1-Math.cos(tick*2.6))*.5;
		for (const p of parts) {
			set(pos,p.v);
			set(normal,p.n);
			if (texture) gl.uniform1i(textured,p.uv?1:0);
			if (p.uv) set(uv,p.uv,2);
			gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER,p.i);
			gl.uniform3fv(tint,p.color);
			gl.uniform1f(glow,p.light);
			gl.uniform3fv(pivot,p.pivot);
			let shift=p.move==='float' ? .055*phase : 0;
			if (p.move==='rise' || p.move==='fall') shift=(p.move==='rise'?1:-1)*.079*((tick*2)%1-.5);
			gl.uniform4f(motion,p.move==='spinY'?tick*1.3:0,p.move==='spinZ'?-tick:0,
				shift,p.move==='pulse'?1+.08*phase:1);
			gl.drawElements(gl.TRIANGLES,p.count,gl.UNSIGNED_SHORT,0);
			if (p.uv) gl.disableVertexAttribArray(uv);
		}
	}
	function loop(t) {
		if (t-last > 32) {
			const dt=Math.min(60,t-last)/1000;
			last=t;
			if (auto) yaw+=dt*.55;
			tick+=dt;
			draw();
		}
		frame=requestAnimationFrame(loop);
	}
	const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
	let auto=!reduced, animate=!reduced, still=false;
	const dialog=canvas.closest('dialog'), play=dialog.querySelector('[data-play]');
	function sync() {
		cancelAnimationFrame(frame);
		play.textContent=auto ? '暂停旋转' : '自动旋转';
		if (still || document.hidden || signal.aborted) return;
		draw();
		last=performance.now();
		if (auto || (tier===3 && animate)) frame=requestAnimationFrame(loop);
	}
	const on=(el,event,fn)=>el.addEventListener(event,fn,{signal});
	on(canvas,'pointerdown',e=>{
		if (drag) return;
		canvas.setPointerCapture(e.pointerId);
		drag=e;
		auto=false;
		sync();
	});
	on(canvas,'pointermove',e=>{
		if (!drag || drag.pointerId!==e.pointerId) return;
		yaw+=(e.clientX-drag.clientX)*5/canvas.clientWidth;
		pitch=Math.max(-1.55,Math.min(1.55,pitch+(e.clientY-drag.clientY)*4/canvas.clientHeight));
		drag=e;
		draw();
	});
	on(canvas,'lostpointercapture',()=>drag=null);
	on(play,'click',()=>{auto=!auto;animate=auto;sync();});
	on(dialog.querySelector('[data-reset]'),'click',()=>{auto=false;yaw=.27;pitch=.26;sync();});
	on(document,'visibilitychange',sync);
	sync();
	return paused=>{still=paused;sync();};
}
