// node gamedata/tests/location_background_test.js，执行实际 AJAX 刷新，只替换媒体、网络与计时器。
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const events = {}, elements = {main: {}, cmd: {}}, requests = [], revoked = [];
const listen = (name, fn) => { events[name] = fn; };
const motion = {matches: false, addEventListener: listen};
let timer, plays = 0, finishLate;
const video = {
    hidden: true, canPlayType: () => 'probably', addEventListener: listen,
    hasAttribute(name) { return name in this; }, removeAttribute(name) { delete this[name]; },
    play() { ++plays; this.paused = false; return Promise.resolve(); },
    pause() { this.paused = true; }, load() {}
};
const context = vm.createContext({
    CURSCRIPT: 'game', document: {body: {style: {}}, getElementById: id => elements[id]},
    matchMedia: () => motion, addEventListener: listen,
    setTimeout(fn, ms) { assert.strictEqual(ms, 500); timer = fn; }, clearTimeout() { timer = null; },
    URL: {createObjectURL: url => 'blob:' + url, revokeObjectURL: url => revoked.push(url)},
    fetch(url) {
        requests.push(url);
        const response = {ok: !url.includes('empty'), blob: () => url};
        if (url.includes('121')) return new Promise(resolve => { finishLate = () => resolve(response); });
        return Promise.resolve(response);
    }
});
context.window = context;
for (const file of ['common.js', 'json.js', 'game20130526.js']) {
    vm.runInContext(fs.readFileSync(path.resolve(__dirname, '../../include', file), 'utf8'), context);
}
context.document.addEventListener = listen;
context.document.forms = {gamecmd: {elements: [{name: 'command', value: 'move'}]}};
function move(id, scene = '', weatherId, extra = {}) {
    let updated = false;
    context.zXmlHttp.createRequest = () => ({
        open() {}, setRequestHeader() {}, status: 200, readyState: 4,
        responseText: JSON.stringify({innerHTML: {main: '战斗', cmd: '拾取', pls: scene || '普通地图'}, locationId: id, locationScene: scene, weatherId, ...extra}),
        send(body) { assert.strictEqual(body, 'command=move&moveto=' + id); this.onreadystatechange(); }
    });
    context.postCmd('gamecmd', 'command.php', {bypassDelay: true, data: {moveto: id}, onSuccess() { updated = true; }});
    assert(updated);
}
const settle = () => new Promise(resolve => setImmediate(resolve));
async function dwell() { const fn = timer; timer = null; fn(); await settle(); }

(async () => {
    // 湾城状态区进入、搜索、交战、返回。只给当前节点计时，耗尽时不发指令。
    const intervals = new Set();
    context.setInterval = (fn, delay) => { assert.strictEqual(delay, 1000); intervals.add(fn); return fn; };
    context.clearInterval = fn => intervals.delete(fn);
    vm.runInContext('var originalNow = Date.now; Date.now = () => testTime', context);
    context.testTime = 0;
    function tick(seconds) {
        context.testTime += seconds * 1000;
        intervals.forEach(fn => fn());
    }
    function status(seconds) {
        if (seconds) elements['projection-clock'] = {getAttribute: () => String(seconds)};
        else delete elements['projection-clock'];
        context.showData(JSON.stringify({innerHTML: {main: seconds ? '湾城' : '交战'}}));
        assert.strictEqual(intervals.size, seconds ? 1 : 0);
        return elements['projection-clock'];
    }
    const first = status(20);
    tick(3); assert.strictEqual(first.textContent, 17);
    const searched = status(16);
    tick(4); assert.strictEqual(searched.textContent, 12); assert.strictEqual(first.textContent, 17);
    status(0);
    const returned = status(6);
    tick(2); assert.strictEqual(returned.textContent, 4);
    tick(7); assert.strictEqual(returned.textContent, 0); assert.strictEqual(intervals.size, 0);
    vm.runInContext('Date.now = originalNow', context);
    delete elements['projection-clock'];

    const controls = Array.from({length: 6}, () => ({}));
    elements.terminal = {querySelectorAll: () => controls};
    elements.bgmname = {}; elements.volume_num = {};
    context.refreshBGMControls();
    assert(controls.every(button => button.disabled));
    context.changeVolume(-0.05); context.changeBGM();
    const songs = [{id:1,name:'曲一',url:'1.mp3'}, {id:2,name:'曲二',url:'2.mp3'}];
    elements.bgmlist = {textContent: JSON.stringify(songs)};
    elements.nowbgm = {textContent: '0'}; elements.nowbgmvolume = {textContent:'0.2'};
    elements.gbgm = {};
    elements.gamebgm = {load() {}, play() { this.played = true; }};
    context.showData(JSON.stringify({innerHTML:{cmd:'子面板'}}));
    assert(controls.every(button => !button.disabled) && elements.bgmname.textContent === '曲一');
    context.changeVolume(0.05); context.changeBGM(-1);
    assert(elements.gamebgm.played && elements.gamebgm.volume === 0.25 && elements.volume_num.textContent === '25%');
    assert(elements.bgmname.textContent === '曲二' && elements.gbgm.src === '2.mp3');
    delete elements.terminal; delete elements.bgmname;
    context.changeBGM();
    assert.strictEqual(elements.gbgm.src, '1.mp3');
    console.log('PASS: 湾城倒计时跨指令重启与停止，终端缺曲、切歌、音量和战斗中续播');

    for (const theme of ['mobile', 'nouveau']) {
        const img = elements['location-image'] = {
            'data-fallback-label': '', addEventListener: listen,
            hasAttribute(k) { return k in this; }, getAttribute(k) { return this[k]; }, setAttribute(k,v) { this[k] = v; }
        };
        context.document.querySelectorAll = () => [img];
        vm.runInContext(fs.readFileSync(path.resolve(__dirname, '../../templates', theme, 'assets/js/image-fallback.js'), 'utf8'), context);
        if (events.DOMContentLoaded) events.DOMContentLoaded();
        move(121, 'source/empty');
        assert.strictEqual(img.src, 'img/location/source/empty.jpg');
        events.error();
        assert(img.src.endsWith('location-default.svg'));
        move(134);
        assert.strictEqual(img.src, 'img/location/134.jpg');
        move(0);
        assert.strictEqual(img.src, 'img/location/0.jpg');
        assert(img.alt === '普通地图' && img['data-fallback-label'] === img.alt && !timer);
    }
    // nouveau 的地图和存活数在 main 外，连续操作时需要根据回包更新。
    function element() {
        const flags = {};
        return {flags, style: {}, dataset: {}, children: [],
            set textContent(value) { this.children = []; this.text = value; },
            get textContent() { return this.text; },
            setAttribute(name, value) { this[name] = value; },
            appendChild(child) { this.children.push(child); },
            classList: {toggle(name, on) { flags[name] = on; }}};
    }
    context.document.createElement = element;
    const label = element(), grid = elements['nv-map-grid'] = element();
    for (const id of ['nv-map-overview', 'nv-map-group', 'nv-map-hint']) elements[id] = element();
    const select = {matches: () => false, options: ['main','14','21'].map(value => ({value, matches: () => false}))};
    let active = select;
    elements.gamecmd = {querySelector: () => active};
    elements.anum = {innerHTML: 5};
    context.document.querySelectorAll = selector => selector === '[data-nv-pls]' ? [label] : [];
    const field = {mapGroup: 0, mapPlaces: {1:'端点',5:'指挥中心',14:'光坂高校',21:'圣Gradius学园'}};
    const bay = {mapGroup: 3, mapPlaces: {120:'中央旧城区',121:'新金融核心区'}};
    context.nouveauMapCoords = {1:'A-6',5:'D-6',14:'H-8',21:'F-7'};
    context.shwData = {...field, locationId:1, dangerAreas:[5], warnAreas:[14]};
    vm.runInContext(fs.readFileSync(path.resolve(__dirname, '../../templates/nouveau/assets/js/panel-bindings.js'), 'utf8'), context);
    const panels = context.NouveauPanels;
    assert(grid.children.length === 4 && grid.children[0].disabled && grid.children[1].disabled && !grid.children[2].disabled);
    assert(elements['nv-map-overview'].children.length === 4 && label.textContent === '端点');
    const sent = [];
    context.zXmlHttp.createRequest = () => ({open(){}, setRequestHeader(){}, send(body){ sent.push(body); }});
    panels.moveTo(5);
    panels.moveTo(1);
    panels.moveTo(121);
    select.disabled = true;
    panels.moveTo(14);
    select.disabled = false;
    select.options[1].disabled = true;
    panels.moveTo(14);
    select.options[1].disabled = false;
    assert(sent.length === 0 && select.options.length === 3);
    context.showData(JSON.stringify({innerHTML:{chatlist:'消息'}}));
    panels.refresh();
    assert(grid.children[1].flags['is-danger'] && grid.children[2].flags['is-warn']);
    context.lastRun = 0;
    grid.children[2].onclick();
    assert.deepStrictEqual(sent, ['mode=command&command=move&moveto=14']);
    active = null;
    move(1, '', 0, {...field, innerHTML: {anum: 4, main: '拾取'}, dangerAreas: [0,5], warnAreas: [14]});
    panels.refresh();
    assert(grid.children.every(n => n.disabled) && !panels.moveTo(14));
    assert(grid.children[1].flags['is-danger'] && grid.children[2].flags['is-warn'] && elements.anum.innerHTML === 4);
    move(1, '', 0, {...field, innerHTML: {anum: 3, main: '战斗'}, dangerAreas: [0,5,14], warnAreas: [21]});
    panels.refresh();
    assert(grid.children[2].flags['is-danger'] && !grid.children[2].flags['is-warn']);
    assert(grid.children[3].flags['is-warn'] && elements.anum.innerHTML === 3);
    move(120, 'bay/120', 0, bay);
    panels.refresh();
    assert(grid.children.length === 2 && label.textContent === '中央旧城区' && elements['nv-map-overview'].hidden);
    active = {matches: () => false, options: ['121','14'].map(value => ({value, matches: () => false}))};
    panels.refresh();
    assert(!panels.moveTo(14) && grid.children[0].disabled && !grid.children[1].disabled);
    move(121, 'bay/121', 0, bay);
    panels.refresh();
    assert(grid.children[1].flags['is-current'] && label.textContent === '新金融核心区');
    move(134, '', 0, {mapGroup:4, mapPlaces:{134:'英灵殿'}});
    panels.refresh();
    assert(grid.children.length === 1 && grid.children[0].disabled && label.textContent === '英灵殿');
    active = select;
    move(1, '', 0, field);
    panels.refresh();
    assert(grid.children.length === 4 && label.textContent === '端点' && !grid.children[2].disabled);
    console.log('PASS: nouveau 连续刷新、战斗拾取、地图组切换与移动选项校验');

    delete elements['location-image'];
    elements['location-video'] = video;
    context.updateBackgroundImage(34, 'source/stall');
    move(120, 'bay/120');
    await dwell();
    assert.deepStrictEqual(requests, ['img/location/bay/120.mp4']);
    assert(!video.hidden && video.muted);
    move(120, 'bay/120');
    assert(!timer && plays === 1 && elements.main.innerHTML === '战斗');
    context.document.hidden = true; events.visibilitychange();
    assert(video.paused);
    context.document.hidden = false; events.visibilitychange(); await settle();
    assert(!video.paused && plays === 2);
    move(121, 'bay/121'); await dwell();
    move(120, 'bay/120'); await dwell();
    finishLate(); await settle();
    assert.strictEqual(video.src, 'blob:img/location/bay/120.mp4');
    assert.strictEqual(requests.length, 2);
    motion.matches = true; events.change(); move(121, 'source/empty');
    assert(!timer && video.hidden && video.paused);
    assert.deepStrictEqual(revoked, ['blob:img/location/bay/120.mp4']);
    motion.matches = false; events.change(); await dwell();
    assert(video.hidden && context.document.body.style.backgroundImage.includes('source/empty.jpg'));
    move(120, 'bay/120'); await dwell(); move(0);
    assert(!video.src && video.paused && context.document.body.style.backgroundImage.includes('0.jpg'));
    assert.strictEqual(revoked.length, 2);
    move(34, 'source/stall'); await dwell(); move(134);
    assert(video.hidden && !video.src && !timer && context.document.body.style.backgroundImage.includes('img/location/134.jpg'));
    assert.strictEqual(context.document.body.style.backgroundSize, 'cover');
    move(0);
    assert.strictEqual(context.document.body.style.backgroundSize, 'auto');
    video.play = () => Promise.reject(new Error('拒绝自动播放'));
    move(34, 'source/stall'); await dwell();
    assert(video.hidden && !video.src && context.document.body.style.backgroundImage.includes('source/stall.jpg'));
    events.pagehide({persisted: false});
    assert.strictEqual(revoked[3], 'blob:img/location/source/stall.mp4');
    console.log('PASS: 静帧、延迟加载、同地点连续操作、后台暂停、重访缓存、过期请求、减少动态、失败回退、离开释放');

    // 天气与地点分别更新。没有新天气的响应和同天气的连续操作都不应重播。
    let frame, stored = 'light', strokes = 0, copies = 0;
    const canvas = elements['weather-effects'] = {
        getAttribute: () => '4', setAttribute(key, value) { this[key] = value; },
        getContext: () => ({clearRect() {}, beginPath() {}, moveTo() {}, lineTo() {}, stroke() { ++strokes; }})
    };
    const thumb = elements['weather-thumbnail'] = {
        width: 92, height: 60, getContext: () => ({clearRect() {}, drawImage() { ++copies; }})
    };
    const level = elements['weather-effects-level'] = {addEventListener(key, fn) { this[key] = fn; }};
    Object.assign(context, {
        innerWidth: 1920, innerHeight: 1080,
        localStorage: {getItem: () => stored, setItem(key, value) { stored = value; }},
        requestAnimationFrame(fn) { assert(!frame); frame = fn; return 1; },
        cancelAnimationFrame() { frame = null; }
    });
    vm.runInContext(fs.readFileSync(path.resolve(__dirname, '../../include/weather.js'), 'utf8'), context);
    assert(level.value === 'light' && strokes > 0 && copies === 1 && frame);
    move(1, '', 4); move(2);
    assert.strictEqual(copies, 1);
    move(3, '', 0);
    for (let ms = 100; frame && ms < 1500; ms += 100) {
        const tick = frame; frame = null; tick(ms);
    }
    assert(canvas.hidden && thumb.hidden && !frame);
    level.value = 'off'; level.change(); move(4, '', 3);
    assert(stored === 'off' && canvas.hidden && !frame);
    motion.matches = true; level.value = 'standard'; level.change();
    assert(stored === 'standard' && !canvas.hidden && !thumb.hidden && !frame);
    motion.matches = false; events.change(); assert(frame);
    context.document.hidden = true; events.visibilitychange(); assert(!frame);
    context.document.hidden = false; events.visibilitychange(); assert(frame);
    console.log('PASS: 天气初始档位、连续指令、转晴淡出、动效开关、静态天气、后台暂停与恢复');
})().catch(err => { console.error(err); process.exitCode = 1; });
