(function () {
	'use strict';
	var studio = document.getElementById('user-studio');
	if (!studio) return;

	var tabs = Array.prototype.slice.call(studio.querySelectorAll('[data-us-tab]'));
	var panes = Array.prototype.slice.call(studio.querySelectorAll('[data-us-pane]'));

	function hasTab(name) {
		return tabs.some(function (t) { return t.getAttribute('data-us-tab') === name; });
	}

	function selectTab(name, updateHash) {
		if (!hasTab(name)) name = 'identity';
		tabs.forEach(function (tab) {
			var active = tab.getAttribute('data-us-tab') === name;
			tab.setAttribute('aria-selected', active ? 'true' : 'false');
		});
		panes.forEach(function (pane) {
			pane.hidden = pane.getAttribute('data-us-pane') !== name;
		});
		if (name === 'paperdoll' && livePdCanvas) setPreviewMode('paperdoll');
		if (updateHash && window.history && window.history.replaceState) {
			window.history.replaceState(null, '', '#' + name);
		}
	}

	function resolveHashTab(hash) {
		var clean = String(hash || '').replace(/^#/, '');
		if (clean === 'paperdoll' || clean === 'paperdoll-editor') return 'paperdoll';
		if (clean === 'talent' || clean === 'talent-panel') return 'talent';
		if (clean === 'boons' || clean === 'activation_form') return 'boons';
		if (clean === 'prefs' || clean === 'security') return 'prefs';
		if (clean === 'sync') return 'sync';
		if (clean === 'identity') return 'identity';
		return '';
	}

	// 左侧名片：纸娃娃 / 经典头像预览切换与实时镜像
	var livePdWrap = document.getElementById('us-live-pd-wrap');
	var livePdCanvas = document.getElementById('us-live-pd');
	var liveAvWrap = document.getElementById('us-live-avatar-wrap');
	var liveAvImg = document.getElementById('us-live-avatar');
	var previewBtns = Array.prototype.slice.call(studio.querySelectorAll('[data-us-preview]'));

	function setPreviewMode(mode) {
		if (mode === 'paperdoll' && !livePdWrap) mode = 'avatar';
		previewBtns.forEach(function (btn) {
			btn.setAttribute('aria-pressed', btn.getAttribute('data-us-preview') === mode ? 'true' : 'false');
		});
		if (livePdWrap) livePdWrap.hidden = mode !== 'paperdoll';
		if (liveAvWrap) liveAvWrap.hidden = mode !== 'avatar';
	}

	previewBtns.forEach(function (btn) {
		btn.addEventListener('click', function () {
			setPreviewMode(btn.getAttribute('data-us-preview'));
		});
	});

	// 监听纸娃娃画布绘制完成，实时同步至左侧名片画布
	var editorRoot = document.getElementById('paperdoll-editor');
	var editorCanvas = editorRoot ? editorRoot.querySelector('canvas[data-pd-preview="normal"]') : null;
	function mirrorPaperdoll() {
		if (!editorCanvas || !livePdCanvas) return;
		var ctx = livePdCanvas.getContext('2d');
		ctx.clearRect(0, 0, livePdCanvas.width, livePdCanvas.height);
		ctx.imageSmoothingEnabled = false;
		ctx.drawImage(editorCanvas, 0, 0, livePdCanvas.width, livePdCanvas.height);
	}
	if (editorRoot && editorCanvas && livePdCanvas && window.MutationObserver) {
		editorRoot.addEventListener('change', function () { editorCanvas.removeAttribute('data-pd-ready'); });
		editorRoot.addEventListener('input', function () { editorCanvas.removeAttribute('data-pd-ready'); });
		editorRoot.addEventListener('click', function (e) {
			if (e.target && e.target.closest && e.target.closest('.pd-colors button')) {
				editorCanvas.removeAttribute('data-pd-ready');
			}
		});
		var pdObserver = new MutationObserver(function () {
			if (editorCanvas.getAttribute('data-pd-ready') === '1') mirrorPaperdoll();
		});
		pdObserver.observe(editorCanvas, { attributes: true, attributeFilter: ['data-pd-ready'] });
	}

	// 经典头像、头衔、战斗台词实时联动至左侧名片
	var userForm = document.forms.userdata;
	var formIconImg = document.querySelector('#userIconImg img');
	var nickSelect = document.getElementById('nick');
	var nickCmt = document.getElementById('nickcmt');
	var liveNick = document.getElementById('us-live-nick');
	var defaultNickCmt = nickCmt ? (nickCmt.getAttribute('data-default-cmt') || '') : '';

	function syncAvatarFromForm(switchView) {
		if (formIconImg && liveAvImg) {
			liveAvImg.src = formIconImg.src;
			liveAvImg.alt = formIconImg.alt;
			if (switchView) setPreviewMode('avatar');
		}
	}

	function syncNickFromSelect() {
		if (!nickSelect || nickSelect.selectedIndex < 0) return;
		var opt = nickSelect.options[nickSelect.selectedIndex];
		if (!opt) return;
		var cmt = opt.getAttribute('comments') || '';
		if (nickCmt) nickCmt.innerHTML = cmt !== '' ? cmt : defaultNickCmt;
		var badge = opt.getAttribute('data-nick-html');
		if (liveNick && badge !== null) liveNick.innerHTML = badge;
	}

	function syncQuoteField(fieldName, targetId, placeholderText) {
		var el = document.getElementById(targetId);
		if (!el || !userForm || !userForm.elements[fieldName]) return;
		var val = String(userForm.elements[fieldName].value || '').trim();
		if (val !== '') {
			el.textContent = '「' + val + '」';
			el.classList.remove('is-empty');
		} else {
			el.textContent = placeholderText;
			el.classList.add('is-empty');
		}
	}

	function syncAllQuotes() {
		syncQuoteField('motto', 'us-live-motto', '尚未填写口头禅');
		syncQuoteField('killmsg', 'us-live-killmsg', '尚未填写杀人宣言');
		syncQuoteField('lastword', 'us-live-lastword', '尚未填写被害遗言');
	}

	// 音量滑块与数字框双向同步
	var volRange = document.getElementById('us-volume-range');
	var volNum = document.getElementById('us-volume-num');
	if (volRange && volNum) {
		volRange.addEventListener('input', function () { volNum.value = volRange.value; });
		volNum.addEventListener('input', function () {
			var n = Math.max(0, Math.min(100, Number(volNum.value) || 0));
			volRange.value = n;
		});
	}

	if (userForm) {
		userForm.addEventListener('input', function (e) {
			var name = e.target && e.target.name;
			if (name === 'motto' || name === 'killmsg' || name === 'lastword') syncAllQuotes();
		});
		userForm.addEventListener('change', function (e) {
			var t = e.target;
			if (!t) return;
			if (t.name === 'gender' || t.id === 'icon') {
				if (typeof window.userIconMover === 'function') window.userIconMover();
				syncAvatarFromForm(true);
			} else if (t.id === 'nick') {
				syncNickFromSelect();
			}
		});
		userForm.addEventListener('reset', function () {
			setTimeout(function () {
				if (typeof window.userIconMover === 'function') window.userIconMover();
				syncAvatarFromForm(false);
				syncNickFromSelect();
				syncAllQuotes();
				if (volRange && volNum) volRange.value = volNum.value;
			}, 0);
		});
	}

	// 页签点击与天赋树分类筛选
	studio.addEventListener('click', function (e) {
		var tabBtn = e.target.closest ? e.target.closest('[data-us-tab]') : null;
		if (tabBtn) {
			selectTab(tabBtn.getAttribute('data-us-tab'), true);
			return;
		}
		var jumpBtn = e.target.closest ? e.target.closest('[data-us-jump]') : null;
		if (jumpBtn) {
			selectTab(jumpBtn.getAttribute('data-us-jump'), true);
			return;
		}
		var filterBtn = e.target.closest ? e.target.closest('[data-ut-filter]') : null;
		if (filterBtn) {
			var filter = filterBtn.getAttribute('data-ut-filter');
			var panel = document.getElementById('talent-panel');
			if (!panel) return;
			Array.prototype.forEach.call(panel.querySelectorAll('[data-ut-filter]'), function (b) {
				b.setAttribute('aria-pressed', b === filterBtn ? 'true' : 'false');
			});
			var visible = 0;
			Array.prototype.forEach.call(panel.querySelectorAll('.ut-tree'), function (tree) {
				var show = filter === 'all'
					|| (filter === 'lit' && tree.classList.contains('is-allocated'))
					|| tree.getAttribute('data-ut-group') === filter;
				tree.hidden = !show;
				if (show) visible++;
			});
			var emptyEl = panel.querySelector('.ut-empty');
			if (emptyEl) emptyEl.hidden = visible !== 0;
		}
	});

	window.addEventListener('hashchange', function () {
		var target = resolveHashTab(window.location.hash);
		if (target) selectTab(target, false);
	});

	// 主从同步与反向迁移提交函数
	window.syncMasterData = function () {
		var u = document.getElementById('master_username');
		var p = document.getElementById('master_password');
		if (!u || !p || !u.value || !p.value) {
			window.alert('请输入主服务器的用户名和密码');
			return false;
		}
		if (!window.confirm('确定要从主服务器同步数据吗？这将覆盖当前账户的相关数据。')) {
			return false;
		}
		window.postCmd('syncform', 'user.php');
		return false;
	};

	window.reverseMigrateData = function () {
		var u = document.getElementById('reverse_remote_username');
		var p = document.getElementById('reverse_remote_password');
		if (!u || !p || !u.value || !p.value) {
			window.alert('请输入远端从服务器的用户名和密码');
			return false;
		}
		if (!window.confirm('确定要将本地账户数据推送到远端从服务器吗？需要使用远端服务器的有效账户进行身份验证。本地数据不会受影响。')) {
			return false;
		}
		window.postCmd('reversemigrateform', 'user.php');
		return false;
	};

	// 初始化默认激活页签（支持 #hash 直达及天赋操作回跳）
	var initialTab = resolveHashTab(window.location.hash) || studio.getAttribute('data-default-tab') || 'identity';
	selectTab(initialTab, false);
	syncAllQuotes();
})();
