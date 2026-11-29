(function () {
    'use strict';
    if (window.flashBigroomJojo || window.flashUI) return;
    window.flashBigroomJojo = true;

    var pos = {x: 20, y: window.innerHeight - 190}, open = false, drag = null, moved = false;
    try {
        var saved = JSON.parse(localStorage.getItem('phpdts.flash.jojo-position'));
        if (saved && Number.isFinite(saved.x) && Number.isFinite(saved.y)) pos = saved;
    } catch (e) {}

    function savePos() {
        try { localStorage.setItem('phpdts.flash.jojo-position', JSON.stringify(pos)); } catch (e) {}
    }

    function place() {
        var jojo = document.getElementById('flash-jojo'), bubble = document.getElementById('flash-jojo-bubble'), toggle = document.getElementById('flash-jojo-toggle');
        if (!jojo || !bubble || !toggle) { open = false; return; }
        pos.x = Math.max(0, Math.min(window.innerWidth - 120, pos.x));
        pos.y = Math.max(0, Math.min(window.innerHeight - 170, pos.y));
        jojo.style.left = pos.x + 'px';
        jojo.style.top = pos.y + 'px';
        bubble.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            var x = pos.x < window.innerWidth / 2 ? pos.x + 100 : pos.x - bubble.offsetWidth + 20;
            var y = pos.y - bubble.offsetHeight + 35;
            bubble.style.left = Math.max(8, Math.min(window.innerWidth - bubble.offsetWidth - 8, x)) + 'px';
            bubble.style.top = Math.max(8, Math.min(window.innerHeight - bubble.offsetHeight - 8, y)) + 'px';
        }
    }

    document.addEventListener('click', function (ev) {
        if (window.flashUI) return;
        if (ev.target.closest('#flash-jojo-toggle')) {
            if (moved) { moved = false; return; }
            open = !open;
            place();
            return;
        }
        if (ev.target.closest('.flash-jojo__close')) { open = false; place(); return; }
        var btn = ev.target.closest('[data-flskill]');
        if (btn && !btn.disabled && typeof postCmd === 'function') {
            ev.preventDefault();
            btn.disabled = true;
            postCmd('gamecmd', 'command.php', {data: {
                mode: 'command',
                command: btn.dataset.flskill,
                flskill_nonce: btn.dataset.nonce || '0'
            }});
            return;
        }
        if (!ev.target.closest('#flash-jojo') && open) { open = false; place(); }
    });

    document.addEventListener('pointerdown', function (ev) {
        var handle = ev.target.closest('#flash-jojo-toggle');
        if (!handle || ev.button !== 0 || window.flashUI) return;
        moved = false;
        drag = {id: ev.pointerId, x: ev.clientX, y: ev.clientY, left: pos.x, top: pos.y};
        handle.setPointerCapture(ev.pointerId);
    });
    document.addEventListener('pointermove', function (ev) {
        if (!drag || drag.id !== ev.pointerId) return;
        var dx = ev.clientX - drag.x, dy = ev.clientY - drag.y;
        if (Math.abs(dx) + Math.abs(dy) > 5) moved = true;
        if (moved) { pos = {x: drag.left + dx, y: drag.top + dy}; place(); }
    });
    document.addEventListener('pointerup', function (ev) {
        if (!drag || drag.id !== ev.pointerId) return;
        if (moved) savePos();
        drag = null;
    });
    document.addEventListener('pointercancel', function () { drag = null; moved = false; });
    document.addEventListener('keydown', function (ev) {
        if (window.flashUI) return;
        if (ev.key === 'Escape' && open) { open = false; place(); }
        if (!ev.target.closest('#flash-jojo-toggle')) return;
        var steps = {ArrowLeft: [-10, 0], ArrowRight: [10, 0], ArrowUp: [0, -10], ArrowDown: [0, 10]};
        if (steps[ev.key]) {
            ev.preventDefault();
            pos.x += steps[ev.key][0];
            pos.y += steps[ev.key][1];
            place();
            savePos();
        }
    });

    window.addEventListener('resize', place);
    var host = document.getElementById('flash-companion');
    if (host && typeof MutationObserver === 'function') {
        new MutationObserver(place).observe(host, {childList: true, subtree: true});
    }
    place();
}());
