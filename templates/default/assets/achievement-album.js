(function () {
	'use strict';
	var album = document.getElementById('ach-album');
	if (!album) return;

	function selectPage(tab) {
		album.querySelectorAll('[data-tab]').forEach(function (item) {
			item.setAttribute('aria-pressed', item === tab);
		});
		album.querySelectorAll('[data-page]').forEach(function (page) {
			page.hidden = page.dataset.page !== tab.dataset.tab;
		});
	}

	function filterPage(button) {
		var page = button.closest('[data-page]');
		var filter = button.dataset.filter;
		var visible = 0;
		page.querySelectorAll('[data-filter]').forEach(function (item) {
			item.setAttribute('aria-pressed', item === button);
		});
		page.querySelectorAll('.ac-card').forEach(function (card) {
			card.hidden = filter !== 'all' && !card.classList.contains('is-' + filter);
			if (!card.hidden) visible++;
		});
		page.querySelector('.ac-no-match').hidden = visible !== 0;
	}

	function flip(card) {
		var back = card.classList.toggle('is-flipped');
		card.setAttribute('aria-pressed', back);
		card.querySelector('.ac-front').setAttribute('aria-hidden', back);
		card.querySelector('.ac-back').setAttribute('aria-hidden', !back);
	}

	album.addEventListener('click', function (event) {
		var button = event.target.closest('button');
		if (button && button.dataset.tab) {
			selectPage(button);
			history.replaceState(null, '', '#album-' + button.dataset.tab);
		} else if (button && button.dataset.filter) {
			filterPage(button);
		} else {
			var card = event.target.closest('.ac-card.is-done');
			if (card) flip(card);
		}
	});

	album.addEventListener('keydown', function (event) {
		if (event.key !== 'Enter' && event.key !== ' ') return;
		var card = event.target.closest('.ac-card.is-done');
		if (card) {
			event.preventDefault();
			if (!event.repeat) flip(card);
		}
	});

	var form = album.querySelector('.ac-claim');
	if (form) form.addEventListener('submit', function (event) {
		if (form.querySelector('[data-replace]') && !window.confirm('换盘会放弃未完成的进度，已获得的奖励保留。确定换盘吗？')) {
			event.preventDefault();
		}
	});

	album.querySelectorAll('[data-tab]').forEach(function (tab) {
		if (location.hash === '#album-' + tab.dataset.tab) selectPage(tab);
	});
})();
