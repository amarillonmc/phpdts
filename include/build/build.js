(function () {
	'use strict';

	var bootEl = document.getElementById('build-bootstrap');
	if (!bootEl) return;
	var boot = JSON.parse(bootEl.textContent || '{}');
	var csrf = boot.csrf || '';
	var catalog = boot.catalog || {};
	var state = boot.state || {};

	var activeTab = 'gacha';
	var selectedCell = null; // {r, c}
	var placingBid = null;
	var breedForm = { parentA: 0, parentB: 0, locks: [], keepTalent: '' };
	var busy = false;

	function esc(s) {
		return String(s == null ? '' : s)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function showNotice(msg, isError) {
		var el = document.getElementById('bd-notice');
		if (!el) return;
		if (!msg) {
			el.hidden = true;
			el.textContent = '';
			return;
		}
		el.hidden = false;
		el.className = 'bd-notice' + (isError ? ' is-error' : '');
		el.innerHTML = Array.isArray(msg) ? msg.map(esc).join('<br>') : esc(msg);
	}

	function findBuildingAt(r, c) {
		var list = state.buildings || [];
		for (var i = 0; i < list.length; i++) {
			var b = list[i];
			if (b.row === null || b.col === null) continue;
			if (r >= b.row && r < b.row + b.h && c >= b.col && c < b.col + b.w) {
				return b;
			}
		}
		return null;
	}

	function findBuildingById(bid) {
		var list = state.buildings || [];
		for (var i = 0; i < list.length; i++) {
			if (Number(list[i].id) === Number(bid)) return list[i];
		}
		return null;
	}

	function findFireseedById(fid) {
		var list = state.fireseeds || [];
		for (var i = 0; i < list.length; i++) {
			if (Number(list[i].id) === Number(fid)) return list[i];
		}
		return null;
	}

	function buildingActiveMutations(b) {
		if (!b || b.is_wonder) return [];
		var fam = (catalog.families || {})[b.type];
		if (!fam || !fam.mutations) return [];
		var fids = b.fireseeds || [];
		var activeColors = [];
		for (var i = 0; i < fids.length; i++) {
			var fs = findFireseedById(fids[i]);
			if (!fs) continue;
			if (fs.color && activeColors.indexOf(fs.color) === -1) activeColors.push(fs.color);
			if ((fs.talents || []).indexOf('resonance') !== -1 && fs.sub_color && activeColors.indexOf(fs.sub_color) === -1) {
				activeColors.push(fs.sub_color);
			}
		}
		var out = [];
		for (var j = 0; j < activeColors.length; j++) {
			var ck = activeColors[j];
			var raw = fam.mutations[ck];
			if (!raw) continue;
			var pIdx = raw.indexOf('（');
			out.push({
				color: ck,
				colorLabel: (catalog.colors || {})[ck] || ck,
				shortName: pIdx > 0 ? raw.slice(0, pIdx) : raw,
				fullText: raw
			});
		}
		return out;
	}

	function buildingTitle(b) {
		if (!b) return '未知建筑';
		if (b.is_wonder) {
			var w = (catalog.wonders || {})[b.type];
			return w ? w.name : b.type;
		}
		var f = (catalog.families || {})[b.type];
		var nm = f ? f.name : b.type;
		var base = nm + (b.type === 'core_council' ? '' : (' Lv.' + b.level));
		var muts = buildingActiveMutations(b);
		if (muts.length) {
			base += ' · ' + muts.map(function (m) { return m.shortName; }).join(' / ');
		}
		return base;
	}

	function fireseedLabel(fs) {
		if (!fs) return '';
		var nm = fs.name || '';
		if (fs.memo) nm += '「' + fs.memo + '」';
		return fs.serial + ' ' + nm;
	}

	function findMergePartner(b) {
		if (!b || b.is_wonder || b.type === 'core_council') return null;
		var fam = (catalog.families || {})[b.type];
		if (!fam || b.level >= fam.max_level) return null;
		var list = state.buildings || [];
		var placedMatch = null;
		for (var i = 0; i < list.length; i++) {
			var cand = list[i];
			if (cand.id === b.id || cand.is_wonder || cand.type !== b.type || cand.level !== b.level) continue;
			if (cand.row === null) return cand; // 优先消耗库存中的同名同级建筑
			if (!placedMatch) placedMatch = cand;
		}
		return placedMatch;
	}

	function api(payload, onSuccess) {
		if (busy) return;
		busy = true;
		payload.csrf = csrf;
		fetch('build.php', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'same-origin',
			body: JSON.stringify(payload)
		})
			.then(function (r) { return r.json(); })
			.then(function (res) {
				busy = false;
				if (res.error) {
					showNotice(res.error, true);
					return;
				}
				if (res.state) {
					state = res.state;
					if (state.notices && state.notices.length) {
						showNotice(state.notices, false);
					}
					renderAll();
					if (onSuccess) onSuccess(state);
				}
			})
			.catch(function () {
				busy = false;
				showNotice('网络通信异常，请稍后重试。', true);
			});
	}

	function openDialog(html) {
		var dlg = document.getElementById('bd-dialog');
		var body = document.getElementById('bd-dialog-body');
		if (!dlg || !body) return;
		body.innerHTML = html;
		if (typeof dlg.showModal === 'function') {
			if (!dlg.open) dlg.showModal();
		} else {
			dlg.setAttribute('open', 'open');
		}
	}

	function closeDialog() {
		var dlg = document.getElementById('bd-dialog');
		if (!dlg) return;
		if (typeof dlg.close === 'function' && dlg.open) dlg.close();
		else dlg.removeAttribute('open');
	}

	function renderHeader() {
		var verEl = document.getElementById('bd-version');
		if (verEl) verEl.textContent = (state.version || 'Build 0.09') + ' · ' + state.grid_size + '×' + state.grid_size;

		var budEl = document.getElementById('bd-budget');
		if (budEl) {
			var pb = state.pending_budget > 0 ? (' (+' + Math.floor(state.pending_budget) + ')') : '';
			budEl.textContent = Math.floor(state.budget || 0) + pb;
		}
		var rbEl = document.getElementById('bd-rate-budget');
		if (rbEl && state.rates) {
			var bRate = state.rates.budget_ph != null ? state.rates.budget_ph : (state.rates.budget_per_hour || 0);
			rbEl.textContent = '+' + bRate + '/h · 待收赐福 ' + (state.ready_boons ? state.ready_boons.length : 0);
		}

		var qgEl = document.getElementById('bd-credits2');
		if (qgEl) {
			var pq = state.pending_qiegao >= 1 ? (' (+' + Math.floor(state.pending_qiegao) + ')') : '';
			qgEl.textContent = (state.credits2 || 0) + pq;
		}
		var rqEl = document.getElementById('bd-rate-qiegao');
		if (rqEl && state.rates) {
			var qRate = state.rates.qiegao_ph != null ? state.rates.qiegao_ph : (state.rates.qiegao_per_hour || 0);
			rqEl.textContent = '+' + qRate + '/h · 今日 ' + state.qiegao_claimed_today + '/' + state.qiegao_daily_cap;
		}

		var expBtn = document.getElementById('bd-expand-btn');
		if (expBtn) {
			if (state.next_expand_cost != null) {
				var ns = Number(state.grid_size) + 1;
				expBtn.disabled = false;
				expBtn.textContent = '🏗 扩建 ' + ns + '×' + ns + ' (' + state.next_expand_cost + '算力)';
			} else {
				expBtn.disabled = true;
				expBtn.textContent = '🏙 已达最大 7×7';
			}
		}

		var evBar = document.getElementById('bd-event-bar');
		if (evBar) {
			var ev = state.pending_event;
			if (!ev) {
				evBar.hidden = true;
				evBar.innerHTML = '';
			} else {
				var isRuby = ev.speaker === '露比' || ev.host === 'ruby';
				var hostImg = isRuby ? 'img/redaiphoto.jpg' : 'img/blueaiphoto.jpg';
				var hostNm = isRuby ? '埃尔文·露比' : '保琳·斯诺';
				evBar.hidden = false;
				evBar.innerHTML =
					'<div class="bd-event-bar__host">' +
					'<img src="' + hostImg + '" alt="' + hostNm + '">' +
					'<div><strong>【街区日常 · ' + esc(ev.title) + '】</strong> ' + esc(hostNm) + '：<br>' +
					'<span>' + esc(ev.text) + '</span></div></div>' +
					'<button type="button" class="bd-btn bd-btn--gold" data-action="claim-event">✨ 收下街区心意</button>';
			}
		}
	}

	function renderStage() {
		var img = document.getElementById('bd-city-img');
		if (img && state.city_image && img.getAttribute('src') !== state.city_image) {
			img.setAttribute('src', state.city_image);
		}

		var cancelBtn = document.getElementById('bd-cancel-place');
		var hintEl = document.getElementById('bd-stage-hint');
		if (placingBid != null) {
			var pb = findBuildingById(placingBid);
			if (!pb) {
				placingBid = null;
			} else {
				if (cancelBtn) cancelBtn.hidden = false;
				if (hintEl) {
					hintEl.innerHTML = '正在部署 <strong style="color:#ffd166">' + esc(buildingTitle(pb)) +
						' (' + pb.w + '×' + pb.h + ')</strong>：请点击左侧全景图上的目标起点菱形格。';
				}
			}
		}
		if (placingBid == null) {
			if (cancelBtn) cancelBtn.hidden = true;
			if (hintEl) {
				hintEl.textContent = '点击任意街区格查看建筑、指派小种火或升密；道路与河岸绿化均自动生成。';
			}
		}

		var svg = document.getElementById('bd-grid-overlay');
		var m = state.metrics;
		if (!svg || !m || !m.cells) return;
		svg.setAttribute('viewBox', '0 0 ' + m.width + ' ' + m.height);

		var polys = [];
		var n = m.grid_size;
		for (var r = 0; r < n; r++) {
			for (var c = 0; c < n; c++) {
				var cell = m.cells[r + ',' + c];
				if (!cell) continue;
				var pts = cell.cx + ',' + cell.top_y + ' ' +
					cell.right_x + ',' + cell.cy + ' ' +
					cell.cx + ',' + cell.bot_y + ' ' +
					cell.left_x + ',' + cell.cy;
				var cls = 'bd-cell-poly';
				if (placingBid != null) cls += ' is-placing';
				else if (selectedCell && selectedCell.r === r && selectedCell.c === c) cls += ' is-selected';
				var occ = findBuildingAt(r, c);
				var tip = '(' + (r + 1) + ',' + (c + 1) + ') ' + (occ ? buildingTitle(occ) : '空置地块');
				polys.push(
					'<polygon class="' + cls + '" data-r="' + r + '" data-c="' + c + '" points="' + pts + '">' +
					'<title>' + esc(tip) + '</title></polygon>'
				);
			}
		}
		svg.innerHTML = polys.join('');
		renderInspector();
	}

	function renderInspector() {
		var box = document.getElementById('bd-cell-inspector');
		if (!box) return;
		if (!selectedCell) {
			// 默认选中市政中心或第一座已摆建筑
			var list = state.buildings || [];
			for (var i = 0; i < list.length; i++) {
				if (list[i].row !== null) {
					selectedCell = { r: list[i].row, c: list[i].col };
					break;
				}
			}
		}
		if (!selectedCell || selectedCell.r >= state.grid_size || selectedCell.c >= state.grid_size) {
			box.innerHTML = '<small>点击上方等轴测街区查看详情。</small>';
			return;
		}

		var r = selectedCell.r, c = selectedCell.c;
		var cellMeta = (state.metrics && state.metrics.cells) ? state.metrics.cells[r + ',' + c] : null;
		var terrain = [];
		if (cellMeta && cellMeta.water) terrain.push('🌊 岚江水岸');
		if (cellMeta && cellMeta.hill) terrain.push('⛰ 西山山麓');
		if (!terrain.length) terrain.push('🛣 常规街区');

		var b = findBuildingAt(r, c);
		if (!b) {
			var unplaced = (state.buildings || []).filter(function (x) { return x.row === null; });
			var btns = unplaced.slice(0, 6).map(function (ub) {
				return '<button type="button" class="bd-btn bd-btn--sm" data-action="place-here" data-bid="' + ub.id + '" data-r="' + r + '" data-c="' + c + '">部署 ' + esc(buildingTitle(ub)) + ' (' + ub.w + '×' + ub.h + ')</button>';
			}).join(' ');
			box.innerHTML =
				'<div class="bd-section-title"><span>地块 (' + (r + 1) + ', ' + (c + 1) + ') · 空地</span><span class="bd-tag">' + terrain.join(' · ') + '</span></div>' +
				(btns ? ('<p style="margin:4px 0 6px;font-size:12px;color:#9cb6cf">可一键将库存建筑部署至此格：</p><div class="bd-btn-row">' + btns + '</div>')
					: '<p style="margin:4px 0;font-size:12px;color:#9cb6cf">库存暂无待摆建筑，可前往右侧「钻探柜台」获取新建筑部件。</p>');
			return;
		}

		var desc = '';
		var flavor = '';
		var famDef = !b.is_wonder ? ((catalog.families || {})[b.type] || {}) : {};
		if (b.is_wonder) {
			var wDef = (catalog.wonders || {})[b.type] || {};
			desc = wDef.desc || '';
			flavor = wDef.flavor || '';
		} else {
			desc = famDef.desc || '';
			flavor = famDef.flavor || '';
		}
		var activeMuts = buildingActiveMutations(b);
		var mutationHtml = '';
		if (activeMuts.length) {
			mutationHtml = '<div style="margin:4px 0 6px;padding:5px 8px;background:#102538;border-left:3px solid #6bc5e8;border-radius:4px;font-size:12px;color:#d6f4ff">' +
				'<strong>✦ 五色街区演化：</strong>' +
				activeMuts.map(function (m) { return esc(m.colorLabel + ' ➔ ' + m.fullText); }).join('　|　') +
				'</div>';
		} else if (famDef.mutations) {
			var previewNames = Object.keys(famDef.mutations).map(function (ck) {
				var raw = famDef.mutations[ck] || '';
				var idx = raw.indexOf('（');
				return ((catalog.colors || {})[ck] || ck).slice(0, 2) + (idx > 0 ? raw.slice(0, idx) : raw);
			}).join(' / ');
			mutationHtml = '<div style="margin:2px 0 6px;font-size:11px;color:#8aa8c4">可派驻五色种火演化街区形态：' + esc(previewNames) + '</div>';
		}

		var stationedHtml = '';
		if (b.slots > 0) {
			var fids = b.fireseeds || [];
			var fsItems = fids.map(function (fid) {
				var fs = findFireseedById(fid);
				if (!fs) return '';
				return '<div class="bd-fs-row" style="margin:6px 0;padding:6px;background:#0e1824;border-radius:6px">' +
					'<img class="bd-fs-thumb" src="' + esc(fs.avatar_url) + '" alt="">' +
					'<div style="flex:1;min-width:0">' +
					'<div><span class="bd-tag bd-tag--' + esc(fs.rarity) + '">' + esc(fs.rarity) + '</span><strong>' + esc(fireseedLabel(fs)) + '</strong></div>' +
					'<div style="font-size:12px;color:#9bb6d0">' + esc((catalog.colors || {})[fs.color] || fs.color) +
					' · 干劲' + fs.output + ' 巧思' + fs.craft + ' 统筹' + fs.order + '</div>' +
					'<div class="bd-btn-row">' +
					'<button type="button" class="bd-btn bd-btn--sm" data-action="inspect-fs" data-fid="' + fs.id + '">详情/工坊</button>' +
					'<button type="button" class="bd-btn bd-btn--sm" data-action="unassign-fs" data-fid="' + fs.id + '">撤下</button>' +
					'</div></div></div>';
			}).join('');

			var options = (state.fireseeds || []).filter(function (fs) {
				return fids.indexOf(fs.id) === -1;
			}).map(function (fs) {
				var loc = fs.building_id ? ' [调岗]' : ' [待命]';
				return '<option value="' + fs.id + '">[' + esc(fs.rarity) + '] ' + esc(fireseedLabel(fs)) + ' (' + ((catalog.colors || {})[fs.color] || fs.color) + '·干' + fs.output + '/巧' + fs.craft + '/统' + fs.order + ')' + loc + '</option>';
			}).join('');

			stationedHtml = '<div style="margin-top:8px"><strong>入驻伴生种火 (' + fids.length + '/' + b.slots + ')</strong>' +
				(fsItems || '<p style="margin:4px 0;font-size:12px;color:#8ea8c2">暂未入驻小种火；指派不同五色种火可触发产出质变。</p>') +
				(options ? ('<div class="bd-btn-row" style="margin-top:6px"><select id="bd-assign-select" class="bd-select" style="max-width:260px">' + options + '</select>' +
					'<button type="button" class="bd-btn bd-btn--sm bd-btn--accent" data-action="assign-fs" data-bid="' + b.id + '">指派入驻</button></div>') : '') +
				'</div>';
		}

		var partner = findMergePartner(b);
		var mergeCost = (state.prices && state.prices.merge_costs) ? (state.prices.merge_costs[b.level] || 200) : 200;
		var actBtns = '<button type="button" class="bd-btn bd-btn--sm" data-action="start-place" data-bid="' + b.id + '">⇄ 迁移位置</button>';
		if (partner) {
			actBtns += ' <button type="button" class="bd-btn bd-btn--sm bd-btn--gold" data-action="merge-b" data-b1="' + b.id + '" data-b2="' + partner.id + '">⬆ 同格升密 Lv.' + (b.level + 1) + ' (' + mergeCost + '算力)</button>';
		}
		if (b.type !== 'core_council') {
			actBtns += ' <button type="button" class="bd-btn bd-btn--sm" data-action="store-b" data-bid="' + b.id + '">📥 收回库存</button>';
		}
		if (!b.is_wonder && b.type !== 'core_council') {
			actBtns += ' <button type="button" class="bd-btn bd-btn--sm bd-btn--danger" data-action="scrap-b" data-bid="' + b.id + '">拆解</button>';
		}

		box.innerHTML =
			'<div class="bd-section-title"><span>' + esc(buildingTitle(b)) + ' <small style="color:#8ea8c2">(' + b.w + '×' + b.h + ' · 起点 ' + (b.row + 1) + ',' + (b.col + 1) + ')</small></span>' +
			'<span class="bd-tag">' + terrain.join(' · ') + '</span></div>' +
			(flavor ? '<p style="margin:2px 0 4px;font-size:12px;color:#ebd39b;font-style:italic">“' + esc(flavor) + '”</p>' : '') +
			'<p style="margin:2px 0 6px;font-size:12px;color:#a8c1da">' + esc(desc) + '</p>' +
			mutationHtml +
			'<div class="bd-btn-row">' + actBtns + '</div>' +
			stationedHtml;
	}

	function renderGachaTab() {
		var pNorm = (state.prices && state.prices.normal_pull) || 200;
		var pDeep = (state.prices && state.prices.deep_pull) || 30;
		var freeLeft = Number(state.free_pulls_left || 0);
		var norm1Label = freeLeft > 0 ? '免费单次钻探 (今日剩余' + freeLeft + ')' : ('单次钻探 (' + pNorm + ' 算力)');
		var norm5Cost = Math.round(pNorm * 5 * 0.9);
		var norm10Cost = Math.round(pNorm * 10 * 0.8);
		var deep5Cost = Math.round(pDeep * 5 * 0.9);
		var deep10Cost = Math.round(pDeep * 10 * 0.8);

		return '<h2 class="bd-section-title"><span>⛏ 幻境钻探柜台</span><small style="color:#96b2cc">每次钻探固定产出 1 座建筑部件 + 1 只独立伴生小种火（互不绑定）</small></h2>' +
			'<div class="bd-hosts">' +
			'<div class="bd-pool">' +
			'<div class="bd-pool__head"><img src="img/blueaiphoto.jpg" alt="保琳·斯诺">' +
			'<div><strong>浅层常规钻探 · 保琳·斯诺</strong><div style="font-size:12px;color:#9cb6cf">消耗湾城自产「区块算力」，每日享 1 次免费配额。</div></div></div>' +
			'<p style="font-size:12px;color:#b2cae0;margin:4px 0">产出 Lv.1 各色街区建筑与 N / R / SR 伴生小种火，适合日常扩充建筑材料与遗传亲本。</p>' +
			'<div class="bd-btn-row">' +
			'<button type="button" class="bd-btn bd-btn--accent" data-action="gacha" data-pool="normal" data-count="1">' + esc(norm1Label) + '</button>' +
			'<button type="button" class="bd-btn" data-action="gacha" data-pool="normal" data-count="5">5连钻探 (' + norm5Cost + '算力)</button>' +
			'<button type="button" class="bd-btn" data-action="gacha" data-pool="normal" data-count="10">10连钻探 (' + norm10Cost + '算力)</button>' +
			'</div></div>' +

			'<div class="bd-pool bd-pool--deep">' +
			'<div class="bd-pool__head"><img src="img/redaiphoto.jpg" alt="埃尔文·露比">' +
			'<div><strong>深层定向精钻 · 埃尔文·露比</strong><div style="font-size:12px;color:#ebd39b">消耗账户「切糕」，5连九折、10连八折且保底 SR+ 种火！</div></div></div>' +
			'<p style="font-size:12px;color:#e8d9b5;margin:4px 0">有概率直接钻出 Lv.2 中密度建筑，伴生小种火必定为 R 及以上，且可抽出拥有五色双共鸣的 ✦SSR 真火态个体！</p>' +
			'<div class="bd-btn-row">' +
			'<button type="button" class="bd-btn bd-btn--gold" data-action="gacha" data-pool="deep" data-count="1">单次精钻 (' + pDeep + '切糕)</button>' +
			'<button type="button" class="bd-btn bd-btn--gold" data-action="gacha" data-pool="deep" data-count="5">5连精钻 (' + deep5Cost + '切糕)</button>' +
			'<button type="button" class="bd-btn bd-btn--gold" data-action="gacha" data-pool="deep" data-count="10">10连精钻 (' + deep10Cost + '切糕·保底SR+)</button>' +
			'</div></div>' +
			'</div>' +

			'<div class="bd-subbox">' +
			'<strong>📊 当前街区实时效率总览</strong>' +
			'<p style="margin:6px 0 0;font-size:13px;color:#b8d0e8">' +
			'区块算力：<strong style="color:#7bdff2">+' + (state.rates ? (state.rates.budget_ph != null ? state.rates.budget_ph : (state.rates.budget_per_hour || 0)) : 0) + ' / 小时</strong>　|　' +
			'低保切糕：<strong style="color:#ffd166">+' + (state.rates ? (state.rates.qiegao_ph != null ? state.rates.qiegao_ph : (state.rates.qiegao_per_hour || 0)) : 0) + ' / 小时</strong>（全城封顶 1.20/h，每日最多领 ' + state.qiegao_daily_cap + ' 切糕）　|　' +
			'限定衣橱研发进度：<strong style="color:#c7b8ff">' + (state.paperdoll_prog || 0) + ' / 100</strong>' +
			'</p></div>';
	}

	function renderCityTab() {
		var unplaced = (state.buildings || []).filter(function (b) { return b.row === null; });
		var invCards = unplaced.map(function (b) {
			var partner = findMergePartner(b);
			var mCost = (state.prices && state.prices.merge_costs) ? (state.prices.merge_costs[b.level] || 200) : 200;
			var bDef = ((catalog.families || {})[b.type] || (catalog.wonders || {})[b.type] || {});
			return '<div class="bd-card">' +
				'<div><strong>' + esc(buildingTitle(b)) + '</strong> <span class="bd-tag">' + b.w + '×' + b.h + '</span></div>' +
				(bDef.flavor ? '<div style="font-size:11px;color:#d8c394;font-style:italic">“' + esc(bDef.flavor) + '”</div>' : '') +
				'<div style="font-size:12px;color:#9cb6cf">' + esc(bDef.desc || '') + '</div>' +
				'<div class="bd-btn-row">' +
				'<button type="button" class="bd-btn bd-btn--sm bd-btn--accent" data-action="start-place" data-bid="' + b.id + '">部署上场</button>' +
				(partner ? '<button type="button" class="bd-btn bd-btn--sm bd-btn--gold" data-action="merge-b" data-b1="' + b.id + '" data-b2="' + partner.id + '">2合1升密 (' + mCost + ')</button>' : '') +
				(!b.is_wonder ? '<button type="button" class="bd-btn bd-btn--sm bd-btn--danger" data-action="scrap-b" data-bid="' + b.id + '">拆解</button>' : '') +
				'</div></div>';
		}).join('');

		var wonders = catalog.wonders || {};
		var wonderCards = Object.keys(wonders).map(function (wkey) {
			var w = wonders[wkey];
			var owned = (state.buildings || []).some(function (eb) { return eb.type === wkey; });
			var reqParts = Object.keys(w.recipe || {}).map(function (rtype) {
				var rlvl = w.recipe[rtype];
				var rfam = ((catalog.families || {})[rtype] || {}).name || rtype;
				var has = (state.buildings || []).some(function (eb) {
					return !eb.is_wonder && eb.type === rtype && eb.level >= rlvl;
				});
				return '<span class="bd-tag" style="background:' + (has ? '#1d4d3a;color:#a8f5cb' : '#3d2229;color:#ffb8c1') + '">' +
					esc(rfam) + ' Lv.' + rlvl + '+' + (has ? ' ✓' : ' 缺') + '</span>';
			}).join(' ');
			var edgeTxt = w.edge === 'water' ? '需靠岚江水岸（最东列）' : (w.edge === 'hill' ? '需靠西山山麓（最北行）' : '任意空旷街区');
			return '<div class="bd-card bd-card--SSR">' +
				'<div><strong>🏛 ' + esc(w.name) + '</strong> <span class="bd-tag bd-tag--SSR">' + w.w + '×' + w.h + ' · 入驻' + w.slots + '名</span></div>' +
				(w.flavor ? '<div style="font-size:11px;color:#ebd39b;font-style:italic">“' + esc(w.flavor) + '”</div>' : '') +
				'<div style="font-size:12px;color:#d8c9a3">' + esc(w.desc) + '</div>' +
				'<div style="font-size:12px;color:#9bb6d0">规模门槛：' + w.min_grid + '×' + w.min_grid + ' · 选址：' + edgeTxt + '</div>' +
				'<div>' + reqParts + '</div>' +
				'<div class="bd-btn-row">' +
				(owned
					? '<button type="button" class="bd-btn bd-btn--sm" disabled>城内已拥有</button>'
					: '<button type="button" class="bd-btn bd-btn--sm bd-btn--gold" data-action="fuse-wonder" data-wtype="' + esc(wkey) + '">合筑奇观 (' + w.cost_budget + '算力)</button>') +
				'</div></div>';
		}).join('');

		return '<h2 class="bd-section-title"><span>🏢 库存建筑部件 (' + unplaced.length + ')</span><small style="color:#96b2cc">同家族同星级建筑无论在场上或库存均可 2 合 1 升密</small></h2>' +
			(invCards ? '<div class="bd-grid-cards">' + invCards + '</div>' : '<p style="color:#8ea8c2">所有建筑均已部署在街区上！点击左侧全景图即可调整布局或升密。</p>') +
			'<h2 class="bd-section-title" style="margin-top:18px"><span>🏛 湾城地标与跨格奇观</span><small style="color:#96b2cc">合筑后可入驻 2～3 只伴生种火并提供全城光环</small></h2>' +
			'<div class="bd-grid-cards">' + wonderCards + '</div>';
	}

	function renderFireseedsTab() {
		var list = state.fireseeds || [];
		var cards = list.map(function (fs) {
			var b = fs.building_id ? findBuildingById(fs.building_id) : null;
			var isSec = Number(state.secretary_fid) === Number(fs.id);
			var tNames = (fs.talents || []).map(function (tk) {
				return ((catalog.talents || {})[tk] || {}).name || tk;
			}).join(' · ');
			return '<div class="bd-card bd-card--' + esc(fs.rarity) + '">' +
				'<div class="bd-fs-row">' +
				'<img class="bd-fs-thumb" src="' + esc(fs.avatar_url) + '" alt="">' +
				'<div style="flex:1;min-width:0">' +
				'<div><span class="bd-tag bd-tag--' + esc(fs.rarity) + '">' + esc(fs.rarity) + ' · ' + fs.gen + '代</span>' +
				(isSec ? '<span class="bd-tag bd-tag--SSR">★秘书</span>' : '') + '</div>' +
				'<div style="font-weight:700;margin-top:2px">' + esc(fireseedLabel(fs)) + '</div>' +
				'<div style="font-size:12px;color:#9bb6d0">' + esc((catalog.colors || {})[fs.color] || fs.color) +
				(fs.sub_color ? (' + ' + esc((catalog.colors || {})[fs.sub_color] || fs.sub_color)) : '') + '</div>' +
				'<div style="font-size:12px;color:#bfd5eb">干劲 ' + fs.output + ' · 巧思 ' + fs.craft + ' · 统筹 ' + fs.order + '</div>' +
				'<div style="font-size:11px;color:#a5c4d4">' + esc(tNames || '无特殊词条') + '</div>' +
				'<div style="font-size:11px;color:#8aa4be">' + (b ? ('📍 入驻：' + esc(buildingTitle(b))) : '💤 休息区待命') + '</div>' +
				'</div></div>' +
				'<div class="bd-btn-row">' +
				'<button type="button" class="bd-btn bd-btn--sm bd-btn--accent" data-action="inspect-fs" data-fid="' + fs.id + '">查看详情' + (fs.studio_url ? ' / 👗工坊' : '') + '</button>' +
				'</div></div>';
		}).join('');

		// 遗传合成面板
		var optsA = '<option value="0">-- 选择亲代 A --</option>' + list.map(function (fs) {
			return '<option value="' + fs.id + '"' + (Number(breedForm.parentA) === Number(fs.id) ? ' selected' : '') + '>[' + esc(fs.rarity) + '·' + fs.gen + '代] ' + esc(fireseedLabel(fs)) + '</option>';
		}).join('');
		var pA = findFireseedById(breedForm.parentA);
		var candidatesB = list.filter(function (fs) {
			return pA && fs.id !== pA.id && fs.rarity === pA.rarity;
		});
		var optsB = '<option value="0">-- 选择同罕贵度亲代 B --</option>' + candidatesB.map(function (fs) {
			return '<option value="' + fs.id + '"' + (Number(breedForm.parentB) === Number(fs.id) ? ' selected' : '') + '>[' + esc(fs.rarity) + '·' + fs.gen + '代] ' + esc(fireseedLabel(fs)) + '</option>';
		}).join('');
		var pB = findFireseedById(breedForm.parentB);

		var slotDefs = catalog.breed_slots || {};
		var slotChecks = Object.keys(slotDefs).map(function (sk) {
			var checked = breedForm.locks.indexOf(sk) !== -1;
			return '<label style="display:inline-flex;align-items:center;gap:4px;margin:3px 8px 3px 0;font-size:12px">' +
				'<input type="checkbox" data-breed-slot="' + esc(sk) + '"' + (checked ? ' checked' : '') + '> ' + esc(slotDefs[sk]) + '</label>';
		}).join('');

		var talentPool = [];
		if (pA) (pA.talents || []).forEach(function (t) { if (t !== 'resonance' && talentPool.indexOf(t) === -1) talentPool.push(t); });
		if (pB) (pB.talents || []).forEach(function (t) { if (t !== 'resonance' && talentPool.indexOf(t) === -1) talentPool.push(t); });
		var tOpts = '<option value="">-- 自动继承双亲词条 --</option>' + talentPool.map(function (tk) {
			var td = (catalog.talents || {})[tk];
			return '<option value="' + esc(tk) + '"' + (breedForm.keepTalent === tk ? ' selected' : '') + '>' + esc(td ? td.name : tk) + '</option>';
		}).join('');
		var lockCost = breedForm.locks.length === 2 ? ((state.prices && state.prices.breed_lock2) || 250) : 0;

		return '<h2 class="bd-section-title"><span>🔥 伴生小种火名册 (' + list.length + ')</span><small style="color:#96b2cc">点击小种火可备注昵称、设为随行秘书' + (state.selfy_enabled ? '，或一键切入纸娃娃工坊自由试衣' : '') + '</small></h2>' +
			'<div class="bd-grid-cards">' + cards + '</div>' +
			'<div class="bd-subbox" style="margin-top:16px">' +
			'<h3 class="bd-section-title"><span>🧬 伴生种火遗传培育室 (2合1)</span><small style="color:#96b2cc">同罕贵度双亲合成更高代数个体，逐槽位遗传纸娃娃外观与词条</small></h3>' +
			'<div class="bd-btn-row">' +
			'<select id="bd-breed-a" class="bd-select">' + optsA + '</select>' +
			'<select id="bd-breed-b" class="bd-select">' + optsB + '</select>' +
			'<select id="bd-breed-talent" class="bd-select">' + tOpts + '</select>' +
			'</div>' +
			'<div style="margin-top:8px"><small style="color:#9cb6cf">可选锁定亲代 A 的外观槽位（最多 2 项：第 1 项免费，锁定第 2 项耗费 ' + ((state.prices && state.prices.breed_lock2) || 250) + ' 算力）：</small><br>' + slotChecks + '</div>' +
			'<div class="bd-btn-row" style="margin-top:10px">' +
			'<button type="button" class="bd-btn bd-btn--gold" data-action="do-breed"' + (!pA || !pB ? ' disabled' : '') + '>🧬 开始遗传合成' + (lockCost ? (' (' + lockCost + '算力)') : ' (免费)') + '</button>' +
			'</div></div>';
	}

	function renderRewardsTab() {
		var armed = state.armed_boons || [];
		var wh = state.warehouse_boons || [];
		var whCap = Number(state.warehouse_cap || 0);
		var ready = state.ready_boons || [];

		var armedHtml = armed.map(function (b, idx) {
			return '<div class="bd-card bd-card--' + esc(b.rarity || 'N') + '">' +
				'<div><span class="bd-tag bd-tag--' + esc(b.rarity || 'N') + '">' + (idx === 0 ? '★下局生效' : ('队列 #' + (idx + 1))) + '</span><strong>' + esc(b.name) + '</strong></div>' +
				'<div style="font-size:12px;color:#bfd5eb">' + esc(b.desc) + '</div>' +
				(whCap > 0 ? '<div class="bd-btn-row"><button type="button" class="bd-btn bd-btn--sm" data-action="unarm-boon" data-idx="' + idx + '">撤回城内仓库</button></div>' : '') +
				'</div>';
		}).join('');

		var whHtml = wh.map(function (b, idx) {
			return '<div class="bd-card bd-card--' + esc(b.rarity || 'N') + '">' +
				'<div><span class="bd-tag bd-tag--' + esc(b.rarity || 'N') + '">' + esc(b.rarity || 'N') + '</span><strong>' + esc(b.name) + '</strong></div>' +
				'<div style="font-size:12px;color:#bfd5eb">' + esc(b.desc) + '</div>' +
				'<div class="bd-btn-row">' +
				'<button type="button" class="bd-btn bd-btn--sm bd-btn--accent" data-action="arm-boon" data-idx="' + idx + '">装填至下局队首</button>' +
				'<button type="button" class="bd-btn bd-btn--sm bd-btn--danger" data-action="scrap-boon" data-idx="' + idx + '">拆解回收</button>' +
				'</div></div>';
		}).join('');

		var pdPool = catalog.paperdoll || {};
		var unlocked = state.unlocked_paperdoll || [];
		var pdHtml = Object.keys(pdPool).map(function (pkey) {
			var p = pdPool[pkey];
			var pLabel = typeof p === 'string' ? p : (p.label || pkey);
			var slotLabel = pkey.indexOf('hair') === 0 ? '发型' : (pkey.indexOf('top') === 0 ? '上装' : (pkey.indexOf('bottom') === 0 ? '下装' : '配饰'));
			var has = unlocked.indexOf(pkey) !== -1;
			return '<div class="bd-card" style="border-color:' + (has ? '#4ea8de' : '#263a50') + '">' +
				'<div style="display:flex;justify-content:space-between;align-items:center">' +
				'<strong>' + esc(pLabel) + '</strong>' +
				'<span class="bd-tag" style="background:' + (has ? '#1b4d3e;color:#9ef5cf' : '#243447;color:#8aa4be') + '">' + (has ? '已解锁 ✓' : '待研发') + '</span></div>' +
				'<div style="font-size:12px;color:#9bb6d0">部位：' + slotLabel + ' · 解锁后可在账户资料免费穿戴</div>' +
				'</div>';
		}).join('');

		return '<h2 class="bd-section-title"><span>🎯 已装填的大房间入场赐福 (' + armed.length + '/10)</span><small style="color:#96b2cc">每局大房间入场仅消耗队首 1 份赐福，绝不叠加超模</small></h2>' +
			(ready.length ? '<p style="color:#ffd166;margin:4px 0 10px">📦 城内教育与市政建筑已产出 ' + ready.length + ' 份新赐福，点击顶部「一键收取产出」即可入库！</p>' : '') +
			(armedHtml ? '<div class="bd-grid-cards">' + armedHtml + '</div>' : '<p style="color:#8ea8c2">当前账号队列暂无待生效赐福。</p>') +

			'<h2 class="bd-section-title" style="margin-top:18px"><span>🏭 城内战备仓储中心 (' + wh.length + '/' + whCap + ')</span><small style="color:#96b2cc">' +
			(whCap > 0 ? '自由调整赐福入场顺序，或拆解多余赐福回收算力' : '尚未建造【战备仓储中心】：新产出的赐福将直接装填进账号队列') + '</small></h2>' +
			(whHtml ? '<div class="bd-grid-cards">' + whHtml + '</div>' : '<p style="color:#8ea8c2">' + (whCap > 0 ? '战备仓库当前为空。' : '建造并摆放「战备仓储中心」后，即可在此暂存和编排赐福顺序！') + '</p>') +

			'<h2 class="bd-section-title" style="margin-top:18px"><span>👗 湾城限定角色纸娃娃衣橱 (' + unlocked.length + '/12 · 当前研发 ' + (state.paperdoll_prog || 0) + '/100)</span>' +
			'<a class="bd-btn bd-btn--sm" href="user.php">前往账户资料换装 →</a></h2>' +
			'<p style="margin:0 0 8px;font-size:12px;color:#9cb6cf">指派白色「⚪器物」或蓝色「🔵秘仪」小种火入驻商业街区（或落成「下层」地下商业街），即可随时间累计衣橱研发进度，集齐 12 件湾城限定服饰！</p>' +
			'<div class="bd-grid-cards">' + pdHtml + '</div>';
	}

	function renderWorkbench() {
		var wb = document.getElementById('bd-workbench');
		if (!wb) return;
		if (activeTab === 'city') wb.innerHTML = renderCityTab();
		else if (activeTab === 'fireseeds') wb.innerHTML = renderFireseedsTab();
		else if (activeTab === 'rewards') wb.innerHTML = renderRewardsTab();
		else wb.innerHTML = renderGachaTab();
	}

	function openFireseedModal(fid) {
		var fs = findFireseedById(fid);
		if (!fs) return;
		var isSec = Number(state.secretary_fid) === Number(fs.id);
		var tList = (fs.talents || []).map(function (tk) {
			var td = (catalog.talents || {})[tk];
			return '<li><strong>' + esc(td ? td.name : tk) + '</strong>：' + esc(td ? td.desc : '') + '</li>';
		}).join('');

		var resHtml = '';
		if ((fs.talents || []).indexOf('resonance') !== -1) {
			var cOpts = Object.keys(catalog.colors || {}).filter(function (ck) { return ck !== fs.color; }).map(function (ck) {
				return '<option value="' + esc(ck) + '"' + (fs.sub_color === ck ? ' selected' : '') + '>' + esc(catalog.colors[ck]) + '</option>';
			}).join('');
			resHtml = '<div class="bd-btn-row" style="margin-top:8px">' +
				'<label style="font-size:12px">✦ 幻境共鸣副色：</label>' +
				'<select id="bd-modal-subcolor" class="bd-select">' + cOpts + '</select>' +
				'<button type="button" class="bd-btn bd-btn--sm" data-action="save-subcolor" data-fid="' + fs.id + '">切换副色</button>' +
				'</div>';
		}

		// 纸娃娃工坊外链按钮（配置了 selfy_public_url 时显示；未配置时优雅展示本地独立基因码）
		var studioBtn = fs.studio_url
			? '<a class="bd-btn bd-btn--accent" href="' + esc(fs.studio_url) + '" target="_blank" rel="noopener">👗 在纸娃娃工坊打开</a>'
			: '<span class="bd-tag" title="当前站点使用内置独立基因图谱渲染，每只小种火仍拥有唯一 SF1 外观编码">🧬 内置独立基因形象</span>';

		openDialog(
			'<h3 style="margin:0 0 12px">' + esc(fs.serial) + ' ' + esc(fs.name) + ' <span class="bd-tag bd-tag--' + esc(fs.rarity) + '">' + esc(fs.rarity) + ' · 第' + fs.gen + '代</span></h3>' +
			'<div class="bd-fs-row" style="align-items:flex-start;gap:16px">' +
			'<img class="bd-fs-thumb bd-fs-thumb--lg" src="' + esc(fs.avatar_url) + '" alt="">' +
			'<div style="flex:1;min-width:0">' +
			(fs.flavor ? '<p style="margin:0 0 8px;color:#ebd39b;font-style:italic">“' + esc(fs.flavor) + '”</p>' : '') +
			'<p style="margin:4px 0">共鸣色：<strong>' + esc((catalog.colors || {})[fs.color] || fs.color) + '</strong>' +
			(fs.sub_color ? (' + <strong>' + esc((catalog.colors || {})[fs.sub_color] || fs.sub_color) + '</strong>') : '') + '</p>' +
			'<p style="margin:4px 0">经营三维：干劲 <strong>' + fs.output + '</strong> / 巧思 <strong>' + fs.craft + '</strong> / 统筹 <strong>' + fs.order + '</strong></p>' +
			'<ul style="margin:6px 0;padding-left:18px;font-size:12px;color:#bfd5eb">' + (tList || '<li>勤勉打理街区日常</li>') + '</ul>' +
			'<div class="bd-btn-row" style="margin-top:8px">' +
			'<input type="text" id="bd-modal-memo" class="bd-input" maxlength="12" placeholder="备注中文/昵称（最多12字）" value="' + esc(fs.memo || '') + '">' +
			'<button type="button" class="bd-btn bd-btn--sm" data-action="save-memo" data-fid="' + fs.id + '">保存备注</button>' +
			'</div>' +
			resHtml +
			'<div style="margin-top:10px;font-size:11px;color:#8aa4be;word-break:break-all">外观基因码：<code>' + esc(fs.sf1) + '</code></div>' +
			'<div class="bd-btn-row" style="margin-top:10px">' +
			studioBtn +
			'<button type="button" class="bd-btn" data-action="copy-sf1" data-sf1="' + esc(fs.sf1) + '">📋 复制外观码</button>' +
			'<button type="button" class="bd-btn bd-btn--gold" data-action="set-sec" data-fid="' + fs.id + '"' + (isSec ? ' disabled' : '') + '>' + (isSec ? '★ 当前随行秘书' : '★ 设为随行秘书') + '</button>' +
			((state.fireseeds || []).length > 1 ? '<button type="button" class="bd-btn bd-btn--danger" data-action="dismiss-fs" data-fid="' + fs.id + '">遣散</button>' : '') +
			'</div></div></div>'
		);
	}

	function hostDialogueHtml(snowText, rubyText) {
		var html = '';
		if (snowText) {
			html += '<div class="bd-fs-row" style="margin-bottom:8px"><img src="img/blueaiphoto.jpg" style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:1px solid #6bc5e8" alt="斯诺">' +
				'<div style="font-size:13px;color:#d8ecff"><strong>保琳·斯诺</strong>：<br>' + esc(snowText) + '</div></div>';
		}
		if (rubyText) {
			html += '<div class="bd-fs-row" style="margin-bottom:8px"><img src="img/redaiphoto.jpg" style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:1px solid #e0b354" alt="露比">' +
				'<div style="font-size:13px;color:#f5e4c3"><strong>埃尔文·露比</strong>：<br>' + esc(rubyText) + '</div></div>';
		}
		return html;
	}

	function openMilestoneModal(ms) {
		if (!ms) return;
		openDialog(
			'<h3 style="margin:0 0 12px">' + esc(ms.title || '✨ 湾城里程碑') + '</h3>' +
			hostDialogueHtml(ms.snow, ms.ruby) +
			'<div class="bd-btn-row" style="margin-top:14px;justify-content:flex-end">' +
			'<button type="button" class="bd-btn bd-btn--accent" data-action="close-dialog">继续营造湾城</button></div>'
		);
	}

	function openGachaModal(pulled, ssrDialogue) {
		if (!pulled || !pulled.length) return;
		var items = pulled.map(function (pair) {
			var b = findBuildingById(pair.building_id);
			var fs = findFireseedById(pair.fireseed_id);
			return '<div class="bd-card bd-card--' + esc(fs ? fs.rarity : 'N') + '">' +
				'<div><strong>🏢 ' + esc(buildingTitle(b)) + '</strong></div>' +
				(fs ? ('<div class="bd-fs-row" style="margin-top:4px">' +
					'<img class="bd-fs-thumb" src="' + esc(fs.avatar_url) + '" alt="">' +
					'<div><span class="bd-tag bd-tag--' + esc(fs.rarity) + '">' + esc(fs.rarity) + '</span><br>' +
					'<strong>' + esc(fireseedLabel(fs)) + '</strong><br>' +
					'<small>' + esc((catalog.colors || {})[fs.color] || fs.color) + '</small>' +
					(fs.studio_url ? ('<br><a href="' + esc(fs.studio_url) + '" target="_blank" rel="noopener" style="color:#7bdff2;font-size:11px">👗 工坊查看</a>') : '') +
					'</div></div>') : '') +
				'</div>';
		}).join('');
		var ssrBanner = ssrDialogue
			? ('<div style="margin:0 0 12px;padding:10px 12px;border-radius:8px;background:linear-gradient(135deg,#2a2113 0%,#162436 100%);border:1px solid #e5b84b">' +
				hostDialogueHtml(ssrDialogue.snow, ssrDialogue.ruby) + '</div>')
			: '';
		openDialog(
			'<h3 style="margin:0 0 10px">✨ 钻探收获 (' + pulled.length + ' 组)</h3>' +
			ssrBanner +
			'<div class="bd-grid-cards">' + items + '</div>' +
			'<div class="bd-btn-row" style="margin-top:14px;justify-content:flex-end">' +
			'<button type="button" class="bd-btn bd-btn--accent" data-action="close-dialog">收下并继续筑城</button></div>'
		);
	}

	function openTutorialModal() {
		openDialog(
			'<h3 style="margin:0 0 12px">🏙 欢迎来到 BUILD：重构湾城</h3>' +
			'<div class="bd-fs-row" style="margin-bottom:10px"><img src="img/redaiphoto.jpg" style="width:52px;height:52px;border-radius:50%;object-fit:cover" alt="露比">' +
			'<div><strong>埃尔文·露比</strong>：<br>“哟！我们在幻境夹缝里钻出了一片 3×3 的初始街区。道路和管线都替你自动接好啦，你只管摆建筑、派小家伙入驻就行！”</div></div>' +
			'<div class="bd-fs-row" style="margin-bottom:10px"><img src="img/blueaiphoto.jpg" style="width:52px;height:52px;border-radius:50%;object-fit:cover" alt="斯诺">' +
			'<div><strong>保琳·斯诺</strong>：<br>“每只伴生小种火都拥有独一无二的外观基因码与五色属性。把不同颜色的小种火派进商业街、书院或办公楼，产出就会从区块算力质变为低保切糕、大房间一次性赐福或湾城限定服饰。”</div></div>' +
			'<ul style="margin:8px 0 14px;padding-left:18px;font-size:13px;color:#c5dcf2">' +
			'<li><strong>零负担布局</strong>：同家族同星级建筑随时 2 合 1 升密；攒够高阶建筑还能合筑 2×2 与 3×3 湾城地标奇观。</li>' +
			'<li><strong>战备仓储中心</strong>：未建仓库时赐福直接进入账号下局队列；建造「战备仓储中心」后即可暂存并自由调整入场顺序。</li>' +
			'<li><strong>纸娃娃联动</strong>：在小种火详情页可复制外观码或一键跳往纸娃娃工坊把玩；解锁【伴生火苗】头衔还能带秘书进大房间随行！</li>' +
			'</ul>' +
			'<div class="bd-btn-row" style="justify-content:flex-end">' +
			'<button type="button" class="bd-btn bd-btn--accent" data-action="finish-tutorial">明白，开始营造湾城！</button></div>'
		);
	}

	function renderAll() {
		renderHeader();
		renderStage();
		renderWorkbench();
	}

	document.addEventListener('click', function (ev) {
		var poly = ev.target.closest('.bd-cell-poly');
		if (poly) {
			var r = Number(poly.getAttribute('data-r'));
			var c = Number(poly.getAttribute('data-c'));
			if (placingBid != null) {
				var bid = placingBid;
				placingBid = null;
				selectedCell = { r: r, c: c };
				api({ action: 'place_building', building_id: bid, row: r, col: c });
			} else {
				selectedCell = { r: r, c: c };
				renderStage();
			}
			return;
		}

		var tabBtn = ev.target.closest('[data-tab]');
		if (tabBtn) {
			activeTab = tabBtn.getAttribute('data-tab');
			document.querySelectorAll('.bd-nav [data-tab]').forEach(function (b) {
				b.classList.toggle('is-active', b === tabBtn);
			});
			renderWorkbench();
			return;
		}

		if (ev.target.id === 'bd-cancel-place') {
			placingBid = null;
			renderStage();
			return;
		}

		var actEl = ev.target.closest('[data-action]');
		if (!actEl) return;
		var act = actEl.getAttribute('data-action');

		if (act === 'close-dialog') { closeDialog(); return; }
		if (act === 'tutorial') { openTutorialModal(); return; }
		if (act === 'finish-tutorial') {
			closeDialog();
			if (!state.tutorial) api({ action: 'tutorial_done' });
			return;
		}
		if (act === 'claim') { api({ action: 'claim' }); return; }
		if (act === 'claim-event') { api({ action: 'claim_event' }); return; }
		if (act === 'expand') {
			api({ action: 'expand' }, function (st) {
				if (st.milestone) openMilestoneModal(st.milestone);
			});
			return;
		}
		if (act === 'gacha') {
			api({
				action: 'gacha',
				pool: actEl.getAttribute('data-pool'),
				count: Number(actEl.getAttribute('data-count') || 1)
			}, function (st) {
				if (st.pulled && st.pulled.length) openGachaModal(st.pulled, st.ssr_dialogue || null);
			});
			return;
		}
		if (act === 'start-place') {
			placingBid = Number(actEl.getAttribute('data-bid'));
			renderStage();
			window.scrollTo({ top: 120, behavior: 'smooth' });
			return;
		}
		if (act === 'place-here') {
			api({
				action: 'place_building',
				building_id: Number(actEl.getAttribute('data-bid')),
				row: Number(actEl.getAttribute('data-r')),
				col: Number(actEl.getAttribute('data-c'))
			});
			return;
		}
		if (act === 'store-b') {
			api({ action: 'store_building', building_id: Number(actEl.getAttribute('data-bid')) });
			return;
		}
		if (act === 'scrap-b') {
			if (!window.confirm('确定要拆解这座建筑部件并回收区块算力吗？')) return;
			api({ action: 'scrap_building', building_id: Number(actEl.getAttribute('data-bid')) });
			return;
		}
		if (act === 'merge-b') {
			api({
				action: 'merge_buildings',
				primary_id: Number(actEl.getAttribute('data-b1')),
				material_id: Number(actEl.getAttribute('data-b2'))
			});
			return;
		}
		if (act === 'fuse-wonder') {
			api({ action: 'fuse_wonder', wonder_type: actEl.getAttribute('data-wtype') }, function (st) {
				if (st.milestone) openMilestoneModal(st.milestone);
			});
			return;
		}
		if (act === 'assign-fs') {
			var sel = document.getElementById('bd-assign-select');
			if (!sel || !sel.value) return;
			api({ action: 'assign_fireseed', building_id: Number(actEl.getAttribute('data-bid')), fireseed_id: Number(sel.value) });
			return;
		}
		if (act === 'unassign-fs') {
			api({ action: 'unassign_fireseed', fireseed_id: Number(actEl.getAttribute('data-fid')) });
			return;
		}
		if (act === 'inspect-fs') {
			openFireseedModal(Number(actEl.getAttribute('data-fid')));
			return;
		}
		if (act === 'save-memo') {
			var memoInput = document.getElementById('bd-modal-memo');
			var fid = Number(actEl.getAttribute('data-fid'));
			api({ action: 'memo_fireseed', fireseed_id: fid, memo: memoInput ? memoInput.value : '' }, function () {
				openFireseedModal(fid);
			});
			return;
		}
		if (act === 'save-subcolor') {
			var subSel = document.getElementById('bd-modal-subcolor');
			var sfid = Number(actEl.getAttribute('data-fid'));
			api({ action: 'set_resonance_color', fireseed_id: sfid, sub_color: subSel ? subSel.value : '' }, function () {
				openFireseedModal(sfid);
			});
			return;
		}
		if (act === 'set-sec') {
			var secFid = Number(actEl.getAttribute('data-fid'));
			api({ action: 'set_secretary', fireseed_id: secFid }, function () {
				openFireseedModal(secFid);
			});
			return;
		}
		if (act === 'copy-sf1') {
			var code = actEl.getAttribute('data-sf1') || '';
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(code).then(function () {
					showNotice('已复制外观基因码：' + code, false);
				});
			} else {
				window.prompt('复制小种火外观分享码：', code);
			}
			return;
		}
		if (act === 'dismiss-fs') {
			if (!window.confirm('确定要遣散这只伴生小种火吗？')) return;
			closeDialog();
			api({ action: 'dismiss_fireseed', fireseed_id: Number(actEl.getAttribute('data-fid')) });
			return;
		}
		if (act === 'do-breed') {
			if (!breedForm.parentA || !breedForm.parentB) return;
			if (!window.confirm('遗传合成将融合两只亲代小种火并诞生新个体，确定继续吗？')) return;
			api({
				action: 'breed_fireseeds',
				parent_a: Number(breedForm.parentA),
				parent_b: Number(breedForm.parentB),
				locks: breedForm.locks,
				keep_talent: breedForm.keepTalent
			}, function (st) {
				breedForm = { parentA: 0, parentB: 0, locks: [], keepTalent: '' };
				renderWorkbench();
				if (st.child_id) openFireseedModal(st.child_id);
			});
			return;
		}
		if (act === 'arm-boon') {
			api({ action: 'arm_boon', index: Number(actEl.getAttribute('data-idx')) });
			return;
		}
		if (act === 'unarm-boon') {
			api({ action: 'unarm_boon', index: Number(actEl.getAttribute('data-idx')) });
			return;
		}
		if (act === 'scrap-boon') {
			if (!window.confirm('确定要拆解这份赐福并回收区块算力吗？')) return;
			api({ action: 'scrap_boon', index: Number(actEl.getAttribute('data-idx')) });
		}
	});

	document.addEventListener('change', function (ev) {
		if (ev.target.id === 'bd-breed-a') {
			breedForm.parentA = Number(ev.target.value || 0);
			breedForm.parentB = 0;
			renderWorkbench();
			return;
		}
		if (ev.target.id === 'bd-breed-b') {
			breedForm.parentB = Number(ev.target.value || 0);
			renderWorkbench();
			return;
		}
		if (ev.target.id === 'bd-breed-talent') {
			breedForm.keepTalent = ev.target.value || '';
			return;
		}
		var slotCb = ev.target.getAttribute('data-breed-slot');
		if (slotCb) {
			if (ev.target.checked) {
				if (breedForm.locks.length >= 2) {
					ev.target.checked = false;
					showNotice('最多只能锁定 2 个外观槽位。', true);
					return;
				}
				if (breedForm.locks.indexOf(slotCb) === -1) breedForm.locks.push(slotCb);
			} else {
				breedForm.locks = breedForm.locks.filter(function (x) { return x !== slotCb; });
			}
			renderWorkbench();
		}
	});

	renderAll();
	if (!state.tutorial) {
		openTutorialModal();
	}
})();
