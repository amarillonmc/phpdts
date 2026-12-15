(function () {
    'use strict';

    // 聊天等局部回包也会覆盖 shwData。只保留最近一次完整的地图数据。
    var mapState;

    function containsId(list, id) {
        if (!Array.isArray(list)) return false;
        var num = Number(id);
        for (var i = 0; i < list.length; i += 1) {
            if (Number(list[i]) === num) return true;
        }
        return false;
    }

    function moveOptions() {
        var form = document.getElementById('gamecmd');
        var select = form && form.querySelector('select[name="moveto"]');
        var allowed = Object.create(null);
        if (!select || select.disabled || select.matches(':disabled')) return allowed;
        Array.prototype.forEach.call(select.options, function (option) {
            if (/^\d+$/.test(option.value) && !option.disabled && !option.matches(':disabled')) {
                allowed[option.value] = true;
            }
        });
        return allowed;
    }

    function moveTo(plsId) {
        var target = String(plsId);
        if (!mapState || typeof window.postCmd !== 'function'
            || !Object.prototype.hasOwnProperty.call(mapState.mapPlaces, target)
            || Number(target) === mapState.locationId || !moveOptions()[target]) return false;
        // 不改写原表单。指令被节流或网络失败时，下拉框仍可正常使用。
        return window.postCmd('gamecmd', 'command.php', {
            data: {mode: 'command', command: 'move', moveto: target}
        });
    }

    function drawGroup(grid, overview, shw) {
        var places = shw.mapPlaces;
        var ids = Object.keys(places);
        var coords = window.nouveauMapCoords || {};
        var group = shw.mapGroup;
        var heading = group ? '特殊区域' : '战场全图';
        if (group === 3 && places[120]) heading = '湾城投影';
        if (ids.length === 1) heading = places[ids[0]];
        document.getElementById('nv-map-group').textContent = heading;
        grid.textContent = '';
        overview.textContent = '';
        overview.hidden = true;
        grid.dataset.group = String(group);
        grid.scrollTop = 0;
        ids.forEach(function (id) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'nv-map-node';
            button.dataset.plsId = id;
            button.onclick = function () { moveTo(id); };

            var coord = document.createElement('span');
            coord.className = 'nv-map-node__coord';
            coord.textContent = (!group && coords[id]) || '#' + id;
            var name = document.createElement('span');
            name.className = 'nv-map-node__name';
            name.textContent = places[id];
            button.appendChild(coord);
            button.appendChild(name);
            grid.appendChild(button);

            // 只有提供真实坐标的地点才进入方位图，隐藏组只显示地点卡。
            var point = /^([A-J])-(10|[1-9])$/.exec(coord.textContent);
            if (point) {
                var dot = document.createElement('i');
                dot.style.gridRow = point[1].charCodeAt(0) - 64;
                dot.style.gridColumn = point[2];
                dot.title = coord.textContent + ' ' + name.textContent;
                overview.appendChild(dot);
                overview.hidden = false;
                button.mapDot = dot;
            }
        });
    }

    function syncLocationFromAjax() {
        var grid = document.getElementById('nv-map-grid');
        if (!grid) return;
        var data = window.shwData || {};
        if (data.mapPlaces && typeof data.locationId === 'number') {
            mapState = {mapGroup: data.mapGroup, mapPlaces: data.mapPlaces, locationId: data.locationId,
                dangerAreas: data.dangerAreas, warnAreas: data.warnAreas};
        }
        if (!mapState) return;
        var shw = mapState;
        var current = shw.locationId;
        var places = shw.mapPlaces;
        if (grid.dataset.group !== String(shw.mapGroup)) {
            drawGroup(grid, document.getElementById('nv-map-overview'), shw);
        }
        Array.prototype.forEach.call(document.querySelectorAll('[data-nv-pls]'), function (el) {
            el.textContent = places[current] || '';
        });
        var allowed = moveOptions();
        var count = 0;
        Array.prototype.forEach.call(grid.children, function (node) {
            var id = node.dataset.plsId;
            var here = Number(id) === current;
            var danger = containsId(shw.dangerAreas, id);
            var warn = !danger && containsId(shw.warnAreas, id);
            node.disabled = here || !allowed[id];
            if (!node.disabled) count++;
            node.classList.toggle('is-current', here);
            node.classList.toggle('is-danger', danger);
            node.classList.toggle('is-warn', warn);
            if (node.mapDot) node.mapDot.className = here ? 'is-current' : danger ? 'is-danger' : warn ? 'is-warn' : '';
            var state = (here ? ' · 当前位置' : '') + (danger ? ' · 禁区' : warn ? ' · 即将禁区' : '');
            node.title = places[id] + state + (here ? '' : node.disabled ? ' · 暂不可移动' : ' · 点击移动');
            node.setAttribute('aria-label', node.title);
        });
        document.getElementById('nv-map-hint').textContent = count
            ? '可前往 ' + count + ' 处 · 点击地点移动' : '当前没有可直接移动的地点';
    }

    function refreshAll() {
        syncLocationFromAjax();
        if (window.NouveauWindows && typeof window.NouveauWindows.refresh === 'function') {
            window.NouveauWindows.refresh();
        }
        if (window.NouveauImageFallback && typeof window.NouveauImageFallback.refresh === 'function') {
            window.NouveauImageFallback.refresh();
        }
        if (window.PHPDTSPaperdoll && typeof window.PHPDTSPaperdoll.refresh === 'function') {
            window.PHPDTSPaperdoll.refresh();
        }
    }

    function observeAjaxUpdates() {
        if (typeof window.MutationObserver !== 'function') return;
        ['main', 'cmd', 'log', 'chatlist', 'notice'].forEach(function (id) {
            var target = document.getElementById(id);
            if (!target || target._nvObserved) return;
            target._nvObserved = true;
            var observer = new MutationObserver(function () {
                refreshAll();
            });
            observer.observe(target, { childList: true, subtree: false });
        });
    }

    window.NouveauPanels = {
        refresh: refreshAll,
        moveTo: moveTo
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            refreshAll();
            observeAjaxUpdates();
        });
    } else {
        refreshAll();
        observeAjaxUpdates();
    }
})();
