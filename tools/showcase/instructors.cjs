// 红杀教头。用同一组车制底座、领圈与盾牌将八个不同的棋头连成一套。
module.exports = ({model,box,cyl,ring,orb,rod,plate,gem,label,group,insignia,PI,T,Q})=>{
	const {sin,cos}=Math;
	const brass='brass', gold='gold', bone='ivory', dark='obsidian';
	const pt=(a,r,y)=>[cos(a)*r,y,-sin(a)*r];

	// 截面由下向上走，既可以车出外侧曲线，也可以折回内壁做凹槽。
	function lathe(rows,n=32) {
		for(let j=1;j<rows.length;j++) {
			const [y0,r0]=rows[j-1], [y1,r1,m]=rows[j];
			for(let i=0;i<n;i++) {
				const a=i*2*PI/n,b=(i+1)*2*PI/n;
				Q(m,pt(a,r0,y0),pt(b,r0,y0),pt(b,r1,y1),pt(a,r1,y1));
			}
		}
	}
	function badge(id) {
		// 纹章板贴合棋身的锥度。原徽上的箭尖、光环和刃尖都留在框内。
		const p=(x,y,t)=>[x,y-.302,.379-y*.295+t];
		const shape=[[-.322,.316],[-.275,.36],[.275,.36],[.322,.316],[.322,-.188],[.28,-.266],[0,-.369],[-.28,-.266],[-.322,-.188]];
		const rim=(s,t)=>shape.map(([x,y])=>p(x*s,y*s,t));
		const layers=[rim(.94,-.106),rim(1,-.027),rim(.97,0),rim(.9,.003),rim(.86,.011)];
		for(let j=0;j<shape.length;j++) {
			const k=(j+1)%shape.length;
			for(let l=0;l<4;l++){
				const a=layers[l],b=layers[l+1];
				Q([brass,gold,brass,gold][l],a[k],a[j],b[j],b[k]);
			}
			T('ink',p(0,0,.011),layers[4][k],layers[4][j]);
			T(dark,p(0,0,-.106),layers[0][j],layers[0][k]);
		}
		for(const s of [-1,1])gem(bone,...p(s*.246,.288,.016),.021,.021,.014);
		insignia(id,[p(-.291,-.293,.015),p(.291,-.293,.015),p(.291,.289,.015),p(-.291,.289,.015)]);
	}
	function piece(id,letter,body,stone,fn) {
		model(id,()=>{
			lathe([
				[-.88,0],[-.88,.46,dark],[-.854,.543,brass],[-.807,.555,gold],[-.775,.547,brass],
				[-.751,.516,dark],[-.71,.501,body],[-.686,.49,body],[-.66,.47,gold],
				[-.637,.414,brass],[-.598,.395,stone],[-.571,.368,gold],[-.548,.371,brass],
				[-.513,.358,body],[-.422,.298,body],[-.288,.237,body],[-.138,.206,body],
				[-.051,.219,body],[.02,.261,body],[.038,.336,brass],[.077,.356,gold],
				[.108,.343,brass],[.124,.303,stone],[.137,.246,body],[.137,0,body]
			]);
			for(let j=0;j<16;j++) {
				const a=(j+.5)*PI/8;
				gem(j%2?stone:bone,...pt(a,.512,-.732),.023,.033,.024);
			}
			// 背面保留原物品的棋名，镶在棋腰的另一面。
			cyl(brass,0,-.249,-.222,.235,.127,'z',16);
			cyl(gold,0,-.249,-.291,.223,.022,'z',16);
			cyl('ink',0,-.249,-.309,.195,.02,'z',16);
			label(bone,letter,0,-.249,-.33,.267,true);
			badge(id);
			fn();
		});
	}

	// 铁城 · 拳甲的护指延伸为六个垛口，中间露出背负的大剑。
	piece('rook','车','ink','amber',()=>{
		lathe([[.128,.237],[.2,.26,'steel'],[.47,.278,'steel'],[.518,.363,brass],
			[.574,.388,gold],[.644,.386,'steel'],[.656,.29,'silver'],[.635,0,dark]],24);
		for(let j=0;j<6;j++){
			const a=(j-.5)*PI/3;
			const corner=(k,r,y)=>pt(a+k*.328,r,y);
			for(let s of [-1,1]){
				const v=corner(s,.38,.636),u=corner(s,.38,.808),t=corner(s,.26,.808),w=corner(s,.26,.636);
				if(s>0) Q('steel',v,w,t,u);else Q('steel',u,t,w,v);
			}
			for(let r of [.26,.38]){
				const s=r>.3?1:-1;
				Q('silver',corner(-s,r,.63),corner(s,r,.63),corner(s,r,.808),corner(-s,r,.808));
			}
			Q(bone,corner(-1,.38,.808),corner(1,.38,.808),corner(1,.26,.808),corner(-1,.26,.808));
		}
		for(let j=0;j<12;j++){
			const a=j*PI/6;
			rod('ink',pt(a,.26,.222),pt(a,.28,.479),.012,5);
		}
		group('pulse',[0,.75,0],()=>{
			cyl(gold,0,.788,0,.048,.282,'y',8);
			box('fire',0,.737,0,.334,.049,.058);
			gem('amber',0,.928,0,.076,.078,.073);
		});
	});
	// 灵翼 · 象的斜切主教冠与银枪准星，头顶悬金环。
	piece('bishop','象','white','mint',()=>{
		lathe([[.124,.169],[.203,.163,'jade'],[.233,.267,'mint'],[.268,.252,'white'],[.29,0,'white']]);
		// 以斜槽为轴逐圈切开主教冠。槽底止于冠心，转到侧面仍能看见切口。
		const gap=.081, point=(u,v,w)=>[.276*(.69*u-.724*v),.476+.325*(.724*u+.69*v),.282*w];
		const boundary=(u,s)=>point(u,s*gap,Math.sqrt(Math.max(0,1-u*u-gap*gap)));
		for(const s of [-1,1]){
			function arc(u,j,cut){
				const r=Math.sqrt(Math.max(0,1-u*u));
				const theta=(j/8-1)*Math.acos(cut?Math.min(1,gap/r):0);
				return point(u,s*r*cos(theta),s*r*sin(theta));
			}
			for(const [cut,lo,hi] of [[false,-1,-.12],[true,-.12,Math.sqrt(1-gap*gap)]]){
				for(let i=0;i<10;i++){
					const u=lo+(hi-lo)*i/10,v=lo+(hi-lo)*(i+1)/10;
					for(let j=0;j<16;j++)Q(bone,arc(u,j,cut),arc(u,j+1,cut),arc(v,j+1,cut),arc(v,j,cut));
					if(cut) Q('steel',arc(u,0,true),arc(v,0,true),arc(v,16,true),arc(u,16,true));
				}
			}
		}
		const l=boundary(-.12,-1),r=boundary(-.12,1);
		Q(dark,r,l,[l[0],l[1],-l[2]],[r[0],r[1],-r[2]]);
		orb(gold,0,.808,0,.079);
		ring(gold,0,.224,0,.245,.023,'y',24);
		group('float',[0,.836,0],()=>{
			ring('fire',0,.847,0,.37,.017,'y');
			gem('glow',0,.905,0,.036,.076,.036);
		});
	});
	// 破石 · 马头的额面、颊骨、鬃脊和缰绳按侧影分层收分。
	piece('knight','马','white','green',()=>{
		const side=[[-.326,.115,.15],[-.194,.331,.156],[-.121,.459,.171],[-.157,.517,.142],
			[-.415,.375,.104],[-.539,.419,.101],[-.554,.524,.105],[-.323,.729,.126],
			[-.171,.824,.149],[.023,.831,.174],[.167,.781,.17],[.275,.657,.16],
			[.332,.51,.157],[.365,.29,.184],[.358,.116,.18]];
		// 每个侧面在下颌处拆分，避免用三角扇跨过马嘴下的缺口。
		for(let j=0;j<side.length;j++){
			const v=side[j],w=side[(j+1)%side.length];
			const at=([x,y,z],s)=>[x,y,s*z];
			Q(j>=10?'jade':'white',at(v,1),at(w,1),at(w,-1),at(v,-1));
			for(let s of [-1,1]){
				const c=j>=3&&j<9?[-.187,.65,s*.217]:[.09,.49,s*.252];
				T('white',c,at(s>0?w:v,s),at(s>0?v:w,s));
			}
		}
		for(const s of [-1,1]){
			const u=[.09,.49,s*.252],v=[-.187,.65,s*.217],l=[-.157,.517,s*.142],r=[.023,.831,s*.174];
			for(const t of [[u,r,v],[u,v,l]])T('white',...(s>0?t:t.reverse()));
			plate('white',[[-.154,.775],[-.16,.975],[.015,.807]],.107*s,.102,'silver');
			plate('jade',[[-.131,.819],[-.146,.928],[-.05,.82]],.166*s,.016);
			orb('ink',-.244,.69,.195*s,.054,.037,.023);
			orb('glow',-.258,.694,.214*s,.018);
			orb('ink',-.491,.485,.115*s,.024,.016,.018);
			rod(gold,[-.376,.64,.153*s],[-.44,.408,.132*s],.021);
			ring(gold,-.405,.448,.158*s,.055,.014,'z',12);
			rod(brass,[-.375,.441,.16*s],[.064,.316,.25*s],.023);
			rod(brass,[.064,.316,.25*s],[.224,.718,.176*s],.022);
			rod(gold,[-.24,.767,.156*s],[.285,.564,.174*s],.021);
		}
		for(let j=0;j<7;j++){
			const a=j*.218, x=.008+.342*sin(a),y=.796-.56*(1-cos(a));
			const side=(u,v)=>[x+u*cos(a)+v*sin(a),y-u*sin(a)+v*cos(a)];
			plate(j%2?'jade':'green',[side(-.072,-.099),side(-.1,.035),side(.032,.086),side(.212,.04),side(.091,-.025)],0,.207,'jade');
		}
		group('pulse',[.077,.391,.24],()=>gem('mint',.077,.391,.244,.056,.091,.042));
	});
	// 银锤 · 球顶、黄白箱扣和爆心星。
	piece('pawn','兵','ivory','amber',()=>{
		lathe([[.134,.233],[.176,.175,brass],[.206,.174,'amber'],[.239,.235,gold],[.258,.229,'bronze'],[.26,0,gold]]);
		orb('ivory',0,.513,0,.364,.36,.364,24);
		ring('amber',0,.511,0,.362,.024,'y');
		for(const s of [-1,1])box('brass',.159*s,.508,.337,.064,.107,.04);
		group('pulse',[0,.519,.378],()=>{
			for(let i=0;i<4;i++)box(i%2?'red':'ruby',0,.519,.375,.038,i%2?.235:.351,.027,PI*i/4);
			gem('fire',0,.519,.403,.068,.107,.053);
		});
	});

	// 电反 · 王冠和十字顶。两侧各盘一只蒸汽羊角。
	piece('king','王',dark,'violet',()=>{
		lathe([[.126,.196],[.197,.209,'violet'],[.249,.246,brass],[.507,.306,dark],[.553,.365,gold],
			[.593,.371,'violet'],[.61,.326,gold],[.644,.274,'brass'],[.678,.186,dark],[.698,.091,'violet'],[.703,0,gold]]);
		for(let j=0;j<8;j++){
			const a=j*PI/4;
			rod(gold,pt(a,.249,.25),pt(a,.319,.539),.015);
		}
		for(const s of [-1,1]) {
			let q=[.226*s,.234,.031];
			for(let j=0;j<=16;j++){
				const a=j*.426,r=.147-j*.006;
				const p=[s*(.401+r*cos(a)),.382+r*sin(a),.044];
				rod(j%3?'gold':'ivory',q,p,.032,7);
				q=p;
			}
			orb('violet',...q,.054);
		}
		box(gold,0,.839,0,.083,.392,.097);
		box(gold,0,.891,0,.302,.073,.097);
		group('pulse',[0,.89,0],()=>{
			gem('violet',0,.889,.058,.048,.067,.034);
			gem('glow',0,.386,.283,.074,.095,.049);
		});
	});
	// 三步 · 后冠的六根长尖围成提灯支架。
	piece('queen','后','red','ruby',()=>{
		lathe([[.127,.2],[.218,.192,dark],[.247,.232,gold],[.327,.317,'red'],[.36,.349,gold],
			[.389,.334,brass],[.389,0,dark]]);
		for(let j=0;j<8;j++) {
			const a=(j+.5)*PI/4,h=j%2?.62:.736;
			const corner=pt(a,.422,h);
			const v=pt(a-.346,.335,.37),w=pt(a+.346,.335,.37),c=pt(a,.357,.518);
			T(gold,v,c,corner);T(gold,c,w,corner);T(brass,w,v,corner);
			rod(gold,pt(a,.296,.341),corner,.029,7,.009);
			orb(bone,...corner,.039,.043,.039,8);
		}
		cyl('bronze',0,.526,0,.175,.267,'y',8,.211);
		ring(gold,0,.685,0,.216,.021,'y',16);
		cyl('ruby',0,.746,0,.238,.137,'y',8,.081);
		for(let j=0;j<6;j++){
			const a=j*PI/3;
			rod(gold,pt(a,.179,.416),pt(a,.224,.695),.014);
		}
		group('pulse',[0,.595,0],()=>{
			orb('fire',0,.537,0,.188,.18,.188,12);
			orb('ruby',0,.869,0,.095);
		});
	});
	// 白凰 · 座炮的蓝白护板如狐耳，瞳形枢轴与垂符取自符杖。
	piece('cannon','炮','silver','blue',()=>{
		lathe([[.119,.235],[.237,.332,'blue'],[.28,.335,gold],[.298,.29,'steel'],[.298,0,dark]],16);
		const p=t=>[.201-.858*t,.39+.431*t,-.127+.431*t];
		rod('steel',p(-.135),p(.919),.221,18,.163);
		orb('ink',...p(-.133),.201);
		for(let t of [.22,.642,.845]) rod(t===.642?'ice':gold,p(t),p(t+.049),.232-.044*t,20);
		// 让炮口外圈有厚度，内膛落在金边以内。
		rod('ink',p(.897),p(.983),.216,20);
		rod('silver',p(.983),p(1),.213,20);
		rod('ink',p(1),p(1.007),.162,20);
		rod(dark,p(1.007),p(1.012),.12,20);
		for(const s of [-1,1]){
			const cut=[[.019,.238],[.438,.249],[.543,.842],[.281,.644],[-.008,.575]];
			plate('white',cut,.246*s,.079,'steel');
			plate('ice',[[.344,.611],[.498,.761],[.433,.482]],.288*s,.019);
			ring(gold,.225,.421,.317*s,.136,.024,'z',16);
			orb('blue',.225,.421,.321*s,.116,.116,.038);
			gem('white',.225,.424,.358*s,.104,.055,.014);
		}
		group('pulse',[.225,.421,0],()=>{
			gem('ruby',.225,.421,.369,.036,.047,.015);
			gem('glow',...p(1.017),.051,.045,.045);
		});
		box('paper',-.132,.283,.343,.142,.328,.017,-.206);
		for(let j=0;j<3;j++) box('red',-.135,.19+.069*j,.357,.075,.016,.009,-.206+j*.15);
	});
	// 绯刹 · 盾形近卫，双刃交叉垂向徽标中心的血滴。
	piece('guard','士','ink','ruby',()=>{
		cyl('bronze',0,.277,0,.171,.312,'y',12,.118);
		const shield=[[0,.762],[.4,.61],[.367,.351],[.252,.18],[0,.068],[-.252,.18],[-.367,.351],[-.4,.61]];
		plate('gold',shield,0,.174,brass);
		for(const s of [-1,1]){
			plate('red',shield.map(([x,y])=>[x*.877,.422+(y-.422)*.84]),s*.089,.048);
			const P=(x,y,z)=>[x*s,y,z];
			rod('bronze',P(-.452,.113,.103),P(-.274,.321,.103),.051);
			gem('ruby',...P(-.469,.091,.102),.077,.091,.073);
			rod(gold,P(-.385,.413,.118),P(-.16,.228,.118),.034);
			const a=P(-.336,.393,.151),b=P(-.185,.248,.151),c=P(.484,.959,.133);
			const ridge=P(.018,.582,.278);
			for(let t of [[a,b,ridge,'steel'],[a,ridge,c,'white'],[ridge,b,c,'silver'],[a,c,b,'steel']]){
				const [u,v,w,m]=t;
				T(m,u,s>0?v:w,s>0?w:v);
			}
		}
		cyl('brass',0,.358,.168,.126,.159,'z',8);
		group('pulse',[0,.358,.206],()=>{
			gem(gold,0,.363,.205,.117,.212,.059);
			gem('ruby',0,.363,.258,.084,.162,.065);
			gem('fire',.017,.399,.317,.015,.037,.012);
		});
	});
};
