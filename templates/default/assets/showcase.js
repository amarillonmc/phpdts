(function () {
	'use strict';
	const root=document.getElementById('showcase');
	const {items,slots,owner}=JSON.parse(document.getElementById('showcase-data').textContent);
	const escape=s=>String(s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
	const thumb=(id,big=false)=>items[id].image || 'img/showcase/'+id+(big?'':'-sm')+'.webp?v=20261217b';
	const title=id=>escape(items[id].name);
	const icon=id=>'<img alt="" loading="lazy" src="'+escape(thumb(id))+'">';
	const marks=item=>item.seed?'种火':'◆'.repeat(item.tier);
	function tile(id) {
		const item=items[id];
		return `<button type="button" class="sc-piece sc-t${item.tier||1}" data-inspect="${id}" title="${title(id)}">
			${icon(id)}<span>${title(id)}</span><small>${marks(item)}</small></button>`;
	}
	const displayed=slots.filter(Boolean);
	const pieces=displayed.map(tile).join('');
	root.innerHTML=`<div class="sc-label">◆　公开展柜</div>
		<div class="sc-rack">${pieces || '<span>携带纪念物留名，或完成指定成就，将珍藏摆上展柜。</span>'}</div>
		${owner ? '<div class="sc-actions"><button data-arrange>布置展柜</button><button data-fold>折叠</button></div>' : ''}`;

	function modal(name,body) {
		const dialog=document.createElement('dialog');
		dialog.className='sc-dialog '+name;
		dialog.setAttribute('aria-labelledby',name+'-title');
		dialog.innerHTML='<button class="sc-close" aria-label="关闭" type="button">×</button>'+body;
		document.body.appendChild(dialog);
		dialog.querySelector('.sc-close').onclick=()=>dialog.close();
		dialog.addEventListener('close',()=>dialog.remove(),{once:true});
		dialog.showModal();
		return dialog;
	}
	function inspect(id) {
		const x=items[id], seed=x.seed;
		const next=!seed && x.steps[x.tier];
		const stats=seed ? escape(x.detail) : `${x.aid?'成就达成':'携带留名'} <b>${x.count}</b> 次　${next?'再有 '+(next-x.count)+' 次升级外观':'外观已满级'}`;
		const plaque=x.lore ? `<div class="sc-history" style="padding-bottom:2px">${escape(x.lore)}${!seed&&x.tier>=3&&x.max_lore?'<div style="margin-top:4px;font-size:12px"><b>◆◆◆</b>　'+escape(x.max_lore)+'</div>':''}</div>` : '';
		const dialog=modal('sc-detail',`
			<div class="sc-kicker">展品检视　${marks(x)}</div><h2 id="sc-detail-title">${title(id)}</h2>
			<p>${escape(x.source)}</p>
			<div class="sc-stage"><img alt="${title(id)}" src="${escape(seed?x.image:thumb(id))}">
				${seed?'':'<canvas hidden width="768" height="768" aria-label="拖动旋转模型"></canvas>'}</div>
			<p class="sc-hint">${seed?'':'正在载入模型…'}</p>${plaque}
			<div class="sc-history">${x.history?'<div>首次留名　'+escape(x.history)+'</div>':''}${stats}</div>
			<div class="sc-tools" hidden><button data-play>自动旋转</button><button data-reset>回到正面</button><button data-still>静态图</button></div>`);
		if (seed) {
			const stage=dialog.querySelector('.sc-stage');
			stage.classList.add('sc-seed');
			if (x.flame) {
				stage.classList.add('sc-flame');
				stage.style.setProperty('--fire',x.flame);
			}
			if (x.city) stage.style.backgroundImage='radial-gradient(#0b222966,#0b2229b5),url("'+x.city+'")';
			return;
		}
		const canvas=dialog.querySelector('canvas'), poster=dialog.querySelector('img');
		const tools=dialog.querySelector('.sc-tools'), hint=dialog.querySelector('.sc-hint');
		const stop=new AbortController();
		dialog.addEventListener('close',()=>stop.abort(),{once:true});
		function fallback() {
			if (!dialog.open) return;
			stop.abort();
			canvas.hidden=true;
			poster.hidden=false;
			poster.src=thumb(id,true);
			tools.hidden=true;
			hint.textContent='当前显示静态图';
		}
		import('./showcase-model.js?v=20261217b').then(module=>{
			if (dialog.open) return module.inspect(canvas,id,x.tier,stop.signal,fallback);
		}).then(setStill=>{
			if (!setStill || stop.signal.aborted) return;
			const btn=dialog.querySelector('[data-still]');
			tools.hidden=false;
			function show(still) {
				poster.hidden=!still;
				canvas.hidden=still;
				if (still) poster.src=thumb(id,true);
				setStill(still);
				btn.textContent=still?'查看模型':'静态图';
				dialog.querySelector('[data-play]').hidden=dialog.querySelector('[data-reset]').hidden=still;
				hint.textContent=still?'静态预览':'左右拖动旋转　·　上下拖动俯仰';
			}
			btn.onclick=()=>show(!canvas.hidden);
			show(false);
		}).catch(fallback);
	}
	function inspectClick(event) {
		const button=event.target.closest('[data-inspect]');
		if (button) inspect(button.dataset.inspect);
	}
	root.addEventListener('click',inspectClick);
	if (!owner) return;

	const pin=document.createElement('div');
	pin.className='sc-pin';
	pin.innerHTML=`<div class="sc-rack">${pieces}</div><button data-expand>展开展柜</button>`;
	document.querySelector('.ac-owner').appendChild(pin);
	pin.addEventListener('click',inspectClick);
	const pref='showcase-fold-'+owner.uid;
	function fold(flag) {
		root.hidden=flag;
		pin.hidden=!flag;
		try { localStorage.setItem(pref,flag?'1':'0'); } catch(e) {}
	}
	pin.querySelector('[data-expand]').onclick=()=>fold(false);
	root.querySelector('[data-fold]').onclick=()=>fold(true);
	pin.hidden=true;
	try { if (localStorage.getItem(pref)==='1') fold(true); } catch(e) {}

	function arrange() {
		const draft=slots.slice();
		let chosen=Math.max(0,draft.indexOf(''));
		const dialog=modal('sc-edit',`
			<div class="sc-kicker">参战整备室　·　${owner.balance} 切糕</div><h2 id="sc-edit-title">布置展柜</h2>
			<form method="post" action="user_profile.php">
				<input type="hidden" name="token" value="${owner.token}"><input type="hidden" name="layout">
				<div class="sc-slots"></div>
				<p class="sc-tip" aria-live="polite"></p>
				<div class="sc-collection"></div>
				<div class="sc-tools"><button type="button" data-clear>取下</button>
				<button type="submit" name="action" value="showcase_buy" data-buy>开新展位 · ${owner.price} 切糕</button>
				<button type="submit" name="action" value="showcase_save" data-save>保存布置</button></div>
			</form>`);
		const form=dialog.querySelector('form'), row=form.querySelector('.sc-slots'), collection=form.querySelector('.sc-collection');
		const buy=form.querySelector('[data-buy]'), tip=form.querySelector('.sc-tip');
		buy.hidden=draft.length>=owner.max;
		buy.disabled=owner.balance<owner.price;
		function render() {
			row.innerHTML=draft.map((id,i)=>`<button type="button" data-slot="${i}" aria-pressed="${i===chosen}">
				${id?icon(id):'<b>＋</b>'}<span>${i+1} · ${id?title(id):'空展位'}</span></button>`).join('');
			const current=row.children[chosen];
			if (current) row.scrollLeft=current.offsetLeft-row.offsetLeft-(row.clientWidth-current.clientWidth)/2;
			tip.textContent=draft.length ? '选中展位，再点击藏品下方的「摆放」。点击展品可检视。' : '解锁展位即可公开藏品。未上架的藏品只有你能看到。';
			if (buy.disabled && !buy.hidden) tip.textContent+=' 切糕不足。';
			form.querySelector('[data-clear]').disabled=!draft[chosen];
			form.querySelector('[data-save]').disabled=draft.every((v,i)=>v===slots[i]);
			collection.querySelectorAll('[data-place]').forEach(button=>{
				const id=button.dataset.place;
				const i=draft.indexOf(id);
				button.disabled=!draft.length || i===chosen;
				button.textContent=i<0?'摆放':i===chosen?'已摆放':'从第 '+(i+1)+' 格移入';
			});
		}
		const keys=Object.keys(items);
		for (const [name,ids] of [
			['留名纪念物',keys.filter(id=>items[id].kind)],['成就纪念物',keys.filter(id=>items[id].aid)],
			['伴生种火 · 限一位'+(keys.some(id=>items[id].city)?'，检视时展示湾城街景':''),keys.filter(id=>items[id].seed)]
		]) {
			if (!ids.length) continue;
			collection.insertAdjacentHTML('beforeend',`<h3>${name}</h3><div class="sc-grid">${ids.map(id=>
				`<div>${tile(id)}<button type="button" data-place="${id}"></button></div>`).join('')}</div>`);
		}
		if (!keys.length) collection.innerHTML='<p>尚未入藏。携带纪念物留名、达成指定成就，或在 BUILD 培育伴生种火后，可在这里检视和布置。</p>';
		form.addEventListener('click',event=>{
			const b=event.target.closest('button');
			if (!b || b.type==='submit') return;
			if (b.dataset.inspect) return inspect(b.dataset.inspect);
			if (b.hasAttribute('data-slot')) chosen=Number(b.dataset.slot);
			else if (b.hasAttribute('data-clear')) draft[chosen]='';
			else if (b.dataset.place && draft.length) {
				const id=b.dataset.place, old=draft.indexOf(id);
				if (old>=0) draft[old]=draft[chosen];
				if (items[id].seed) draft.forEach((v,i)=>{if(v && items[v].seed) draft[i]='';});
				draft[chosen]=id;
			}
			render();
		});
		form.onsubmit=event=>{
			if (event.submitter===buy && !confirm('保存当前布置并花费 '+owner.price+' 切糕解锁第 '+(draft.length+1)+' 个展位？\n余额 '+owner.balance+' → '+(owner.balance-owner.price))) return false;
			form.elements.layout.value=JSON.stringify(draft);
		};
		render();
		if (location.hash==='#arrange') history.replaceState(null,'','#showcase');
	}
	root.querySelector('[data-arrange]').onclick=arrange;
	if (location.hash==='#arrange') arrange();
})();
