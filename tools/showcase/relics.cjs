// 旧红杀与时光重现。参照 type39_2a、type41_0a、type40_2a 的装备和标志。
module.exports = ({model,box,cyl,ring,orb,rod,plate,gem,label,group,PI,T,Q})=>{
	const {sin,cos}=Math;
	const brass='brass', gold='gold', bone='ivory', dark='obsidian';
	const bar=(m,a,b,z,w,d)=>box(m,(a[0]+b[0])/2,(a[1]+b[1])/2,z,
		Math.hypot(b[0]-a[0],b[1]-a[1]),w,d,Math.atan2(b[1]-a[1],b[0]-a[0]));
	const path=(m,points,z,w,d)=>points.slice(1).forEach((p,i)=>bar(m,points[i],p,z,w,d));

	// 黑岩的开裂回方与斜杠在后，金色双 Z 由两条镜像折线穿插而成。
	model('legacy',()=>{
		const scarlet=[[-.934,-.546],[0,.985],[.934,-.546],[.244,.065],[0,-.415],[-.244,.065]];
		plate('red',scarlet,-.066,.136,'bronze');
		// 斜向的朱红箭簇穿过双重钢框，主徽上的开裂缺口露出赤铜。
		for(const s of [-1,1]){
			plate('ruby',[[0,.763],[s*.905,-.523],[s*.397,.04],[0,.56]],.047,.107,'red');
			plate('red',[[0,.416],[s*.657,-.443],[s*.347,-.21],[0,.177]],.066,.053,'red');
		}
		const edge=(x,y,n)=>{
			for(let j=0;j<n;j++) [x,y]=[-y,x];
			return [x,y];
		};
		for(const r of [.696,.526]){
			for(let j=0;j<4;j++){
				const h=.117, crack=[.283,-.113,.171,-.302][j]*(r>.6?1:-1);
				const pts=[[-r+.025,r],[crack-.017,r],[crack-.058,r-h*.47],[crack+.017,r-h],[-r+h+.025,r-h]];
				const pts2=[[crack+.006,r],[r-.025,r],[r-h-.025,r-h],[crack+.039,r-h],[crack-.032,r-h*.48]];
				for(const p of [pts,pts2])plate(dark,p.map(([x,y])=>edge(x,y,j)),.027,.192,'bronze');
				const arr=[[-r+.025,r],[r-.025,r],[r-.06,r-.024],[-r+.06,r-.024]];
				plate('steel',arr.map(([x,y])=>edge(x,y,j)),.129,.016,'ink');
				const cr=[[crack,r],[crack-.046,r-h*.47],[crack+.027,r-h]].map(([x,y])=>edge(x,y,j));
				path('coral',cr,.118,.012,.02);
			}
		}
		for(const s of [-1,1]) {
			rod('bronze',[.55,.55,s*.016],[.30,.30,s*.016],.053,4);
			rod('bronze',[-.55,-.55,s*.016],[-.30,-.30,s*.016],.053,4);
			cyl('ink',0,0,.048*s,.324,.048,'z',16);
			ring('steel',0,0,.084*s,.321,.036,'z',16);
			box('bronze',0,0,.113*s,1.139,.183,.081,-PI/4);
			box(dark,0,0,.16*s,1.12,.154,.03,-PI/4);
			box('silver',0,0,.183*s,.068,.068,.02);
		}
		cyl('brass',0,0,.19,.076,.094,'z',8);
		for(let s of [-1,1]){
			for(const y of [-.412,.412])cyl('bronze',s*.318,y,.154,.038,.193,'z',8);
			for(let i=0;i<2;i++){
				const w=i?.051:.093, z=i?.253:.229;
				path(i?gold:brass,[[-.359*s,.412],[.359*s,.412],[-.359*s,-.412],[.359*s,-.412]],z,w,i?.019:.037);
			}
			gem('ruby',s*.318,.412,.267,.026,.032,.02);
			gem('ruby',s*.318,-.412,.267,.026,.032,.02);
		}
		group('pulse',[0,0,.268],()=>gem('fire',0,0,.267,.063,.071,.042));
	});

	// 键刃盔甲 H。盔壳横截面由金色颈圈逐级收至顶脊，面甲在前方单独分片。
	model('echo',()=>{
		const n=20;
		const section=(y,x,z,off)=>Array.from({length:n},(_,i)=>{
			const a=i*PI*2/n;
			return [x*sin(a),y,off+z*cos(a)];
		});
		const rows=[
			[-.801,.238,.243,-.049,dark],[-.808,.382,.364,-.049,'bronze'],
			[-.774,.424,.396,-.043,gold],[-.693,.421,.407,-.032,brass],
			[-.659,.452,.436,-.039,bone],[-.57,.412,.402,-.067,brass],
			[-.404,.552,.518,-.078,'bronze'],[-.193,.623,.591,-.057,'red'],
			[.04,.59,.56,-.054,dark],[.167,.516,.502,-.049,'red'],
			[.273,.379,.401,-.041,'bronze'],[.332,.188,.243,-.052,brass],[.355,0,0,-.045,gold]
		];
		let last;
		for(const [y,x,z,off,m] of rows){
			const q=section(y,x,z,off);
			for(let i=0;i<n;i++){
				const j=(i+1)%n;
				if(!last) T(dark,q[j],q[i],[0,-.743,0]);
				else Q(m,last[i],last[j],q[j],q[i]);
			}
			last=q;
		}
		// 侧角有前后脊线，向盔后掠。左右镜像时同时翻转面序。
		for(const s of [-1,1]){
			const P=(x,y,z)=>[x*s,y,z];
			function face(m,...p) {
				if(s<0)p.reverse();
				for(let i=1;i<p.length-1;i++)T(m,p[0],p[i],p[i+1]);
			}
			const tip=P(.562,.975,-.341),a=P(.369,.174,.256),b=P(.551,-.132,.297);
			const c=P(.693,-.068,-.021),d=P(.519,-.208,-.452),e=P(.367,.151,-.377);
			const ridge=P(.566,.268,.044),j=P(.456,-.451,.146);
			face('red',a,b,ridge);face('ruby',b,c,ridge);
			face('bronze',c,d,ridge);face('red',d,e,ridge);
			face('bronze',e,a,tip);face('bronze',a,ridge,tip);
			face('red',ridge,c,tip);face(dark,c,e,tip);
			face('red',b,j,c);face('red',c,j,d);
			face('red',c,d,e);
			face('red',a,e,d,j,b);
			rod(brass,a,tip,.018,5,.004);
			rod('coral',ridge,tip,.013,5,.001);
			rod(brass,P(.578,-.236,.112),P(.63,-.134,.129),.034,6);
			// 覆额的折角与眉下深色眼缝。
			const center=P(0,.325,.069), high=P(.267,.274,.197);
			const lip=P(0,.024,.668), outer=P(.428,.118,.398), mid=P(.203,.237,.449);
			face('ivory',center,mid,high);
			face(gold,high,mid,outer,a);
			face(gold,center,P(0,.223,.504),mid);
			face(gold,P(0,.223,.504),lip,mid);
			face(brass,mid,lip,outer);
			face('bronze',high,a,P(.315,.204,-.051));
			const nose=P(0,-.195,.713),sweep=P(.51,-.079,.423);
			face('ink',lip,nose,sweep,outer);
			face('obsidian',outer,sweep,b,a);
			face(dark,P(0,-.315,.666),sweep,nose);
			// 向上翻起的面罩两翼，下颌由三片错落的金属板包住。
			const jaw=P(0,-.733,.506),blade=P(.491,-.245,.503);
			const chin=P(.177,-.622,.421), corner=P(.412,-.481,.297);
			face('bronze',nose,P(0,-.412,.656),blade,sweep);
			face(brass,P(0,-.412,.656),P(.109,-.453,.601),blade);
			face('bronze',blade,P(.109,-.453,.601),corner);
			face('red',sweep,blade,j,b);
			face('bronze',blade,corner,j);
			face('bronze',P(0,-.425,.643),jaw,chin,corner);
			face(gold,chin,P(.094,-.753,.464),P(.461,-.549,.172),P(.553,-.332,.029));
			face(brass,chin,jaw,P(.094,-.753,.464));
			face(brass,corner,chin,P(.509,-.435,.128));
			rod(brass,P(0,-.204,.711),P(.495,-.068,.428),.015,6,.007);
			rod(gold,P(.134,-.694,.428),P(.535,-.431,.068),.035,5,.026);
			// 枕甲的叶片在背面交叠。
			rod('bronze',P(.035,-.338,-.629),P(.33,-.304,-.569),.039,6,.023);
			rod(gold,P(.33,-.304,-.569),P(.505,-.26,-.401),.023,6,.015);
			rod(gold,P(0,-.503,-.555),P(.291,-.411,-.539),.025,5);
			rod(gold,P(.291,-.411,-.539),P(.508,-.33,-.377),.025,5);
			rod(brass,P(0,.288,-.339),P(.413,.037,-.491),.026,5);
		}
		plate('bronze',[[-.108,-.389],[0,-.428],[.108,-.389],[.059,-.575],[0,-.634],[-.059,-.575]],.617,.042,dark);
		gem('red',0,-.205,-.638,.092,.183,.035);
		group('pulse',[0,-.076,.64],()=>{
			for(let s of [-1,1]){
				rod('amber',[s*.046,-.108,.681],[s*.414,.034,.459],.013,5,.004);
			}
		});
	});

	// 『虚空装备III』。一体贯穿的深色刃芯，八角护手和同侧四枚方齿。
	model('ten',()=>{
		const ang=-.89,c=cos(ang),s=sin(ang);
		const P=(x,y,z=0)=>[x*c-y*s,x*s+y*c,z];
		const bar3=(m,x,y,z,w,h,d)=>box(m,...P(x,y,z),w,h,d,ang);
		const slab=(m,a,z,d,side)=>plate(m,a.map(([x,y])=>P(x,y).slice(0,2)),z,d,side);
		const grip=[[-.949,-.177],[-.855,-.303],[-.511,-.303],[-.381,-.154],[-.381,.154],[-.511,.303],[-.855,.303],[-.949,.177],[-.949,-.177]];
		for(let i=1;i<grip.length;i++){
			const a=P(...grip[i-1]),b=P(...grip[i]);
			rod(brass,a,b,.059,8);
			for(let d of [-1,1]) {
				rod(gold,[a[0],a[1],d*.036],[b[0],b[1],d*.036],.029,6);
				orb('bronze',a[0],a[1],d*.061,.018,.018,.013,7);
			}
		}
		rod('ink',P(-.988,0),P(-.345,0),.058,10);
		for(let i=0;i<6;i++)rod('bronze',P(-.865+.065*i,0),P(-.824+.065*i,0),.064,10);
		for(const x of [-.957,-.884,-.478,-.389])rod(gold,P(x-.032,0),P(x+.032,0),.083,10);
		gem('red',...P(-.994,0),.063,.068,.066);
		const edge=[[-.43,-.109],[.949,-.109],[.949,.301],[.853,.301],[.853,.119],[.748,.119],
			[.748,.254],[.662,.254],[.662,.119],[.571,.119],[.571,.222],[.484,.222],
			[.484,.119],[.375,.119],[.375,.195],[.302,.195],[.302,.103],[-.43,.103]];
		slab(gold,edge,0,.118,brass);
		for(let d of [-1,1]){
			slab('bronze',[[-.418,-.08],[.834,-.08],[.889,-.025],[.844,.058],[-.418,.058]],.059*d,.017,brass);
			slab('obsidian',[[-.399,-.057],[.798,-.057],[.86,-.009],[.808,.016],[-.399,.016]],.069*d,.009,dark);
			bar3('ivory',.201,-.09,.061*d,1.228,.015,.011);
			for(const [x,h] of [[.901,.28],[.703,.234],[.526,.205],[.338,.18]]){
				bar3(bone,x,h,.062*d,.06,.017,.007);
			}
			cyl(brass,...P(-.367,0,d*.084),.112,.053,'z',8);
			ring(gold,...P(-.367,0,d*.112),.087,.012,'z',12);
		}
		group('pulse',P(-.367,0),()=>{
			for(let d of [-1,1])gem('fire',...P(-.367,0,d*.119),.051,.075,.031);
		});
	});

	// 色子保留十点朱印，其余两面浮雕盔与钥刃，背面是可辨的骰点。
	model('dice',()=>{
		const a=.517,b=.598,axis=i=>[0,1,2].map(n=>n===i?1:0);
		const V=(k,r,x,y)=>axis(k).map((v,i)=>v?r:i===(k+1)%3?x:y);
		for(let k=0;k<3;k++){
			for(let s of [-1,1]){
				const v=V(k,s*b,-a,-a),w=V(k,s*b,a,-a),q=V(k,s*b,a,a),h=V(k,s*b,-a,a);
				if(s>0) Q('ink',v,w,q,h);
				else Q('ink',v,h,q,w);
				for(let r of [-1,1]){
					const lo=V(k,-a,s*a,r*b),hi=V(k,a,s*a,r*b),
						li=V(k,-a,s*b,r*a),ri=V(k,a,s*b,r*a);
					if(r*s>0)Q(gold,lo,hi,ri,li);else Q(gold,lo,li,ri,hi);
				}
			}
			for(let i of [-1,1]) for(let j of [-1,1]) {
				rod(gold,V(k,-a,i*a,j*b),V(k,a,i*a,j*b),.017,6);
				rod(gold,V(k,-a,i*b,j*a),V(k,a,i*b,j*a),.017,6);
			}
		}
		for(let x of [-1,1])for(let y of [-1,1])for(let z of [-1,1]){
			const p=[[x*b,y*a,z*a],[x*a,y*b,z*a],[x*a,y*a,z*b]];
			T('ivory',...(x*y*z>0?p:p.reverse()));
		}
		const goldDot=(x,y,z)=>orb(gold,x,y,z,.076,.076,.076,8);
		for(const x of [-.274,.274])for(const y of [-.274,.274]){
			goldDot(.584,x,y);goldDot(x,y,-.584);goldDot(x,-.584,y);
		}
		goldDot(0,0,-.584);for(let x of [-.274,.274])goldDot(x,-.584,0);
		// 盔与面罩。
		plate('red',[[-.3,.424],[-.164,.181],[.164,.181],[.3,.424],[.35,-.087],[.232,-.242],[0,-.403],[-.232,-.242],[-.35,-.087]],.611,.047,'bronze');
		plate(gold,[[-.197,.143],[-.115,.246],[.115,.246],[.197,.143],[.162,.014],[0,-.043],[-.162,.014]],.644,.027);
		plate(dark,[[-.291,.008],[0,-.026],[.291,.008],[0,-.158]],.658,.014);
		for(const d of [-1,1]){
			rod(gold,[0,-.347,.651],[d*.231,-.184,.651],.032,5);
			rod('amber',[0,-.093,.673],[d*.171,-.051,.673],.012,5,.004);
		}
		// 左侧钥刃的侧齿和通透护手。
		rod(gold,[-.631,-.396,-.357],[-.631,.343,.332],.049,6);
		for(let j=0;j<4;j++) rod(bone,[-.634,.345-j*.069,.334-j*.063],[-.634,.47-j*.069,.213-j*.063],.028,6);
		ring(gold,-.64,-.266,-.233,.165,.029,'x',8);
		cyl('red',0,.613,0,.377,.047);
		ring(gold,0,.634,0,.372,.026,'y');
		group('pulse',[0,.652,0],()=>{
			for(let i=0;i<2;i++)rod(bone,[.11+.144*i,.653,-.144],[.11+.144*i,.653,.144],.031,6);
			for(let i of [-1,1])rod(bone,[.11,.653,.144*i],[.254,.653,.144*i],.031,6);
			rod(bone,[-.119,.653,-.144],[-.119,.653,.144],.031,6);
			rod(bone,[-.119,.653,-.144],[-.207,.653,-.068],.031,6);
		});
	});
};
