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
function move(id, scene = '', weatherId) {
    let updated = false;
    context.zXmlHttp.createRequest = () => ({
        open() {}, setRequestHeader() {}, status: 200, readyState: 4,
        responseText: JSON.stringify({innerHTML: {main: '战斗', cmd: '拾取', pls: scene || '普通地图'}, locationId: id, locationScene: scene, weatherId}),
        send(body) { assert.strictEqual(body, 'command=move&moveto=' + id); this.onreadystatechange(); }
    });
    context.postCmd('gamecmd', 'command.php', {bypassDelay: true, data: {moveto: id}, onSuccess() { updated = true; }});
    assert(updated);
}
const settle = () => new Promise(resolve => setImmediate(resolve));
async function dwell() { const fn = timer; timer = null; fn(); await settle(); }

(async () => {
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
        move(0);
        assert.strictEqual(img.src, 'img/location/0.jpg');
        assert(img.alt === '普通地图' && img['data-fallback-label'] === img.alt && !timer);
    }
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
    video.play = () => Promise.reject(new Error('拒绝自动播放'));
    move(34, 'source/stall'); await dwell();
    assert(video.hidden && !video.src && context.document.body.style.backgroundImage.includes('source/stall.jpg'));
    events.pagehide({persisted: false});
    assert.strictEqual(revoked[2], 'blob:img/location/source/stall.mp4');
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
    const select = elements['weather-effects-level'] = {addEventListener(key, fn) { this[key] = fn; }};
    Object.assign(context, {
        innerWidth: 1920, innerHeight: 1080,
        localStorage: {getItem: () => stored, setItem(key, value) { stored = value; }},
        requestAnimationFrame(fn) { assert(!frame); frame = fn; return 1; },
        cancelAnimationFrame() { frame = null; }
    });
    vm.runInContext(fs.readFileSync(path.resolve(__dirname, '../../include/weather.js'), 'utf8'), context);
    assert(select.value === 'light' && strokes > 0 && copies === 1 && frame);
    move(1, '', 4); move(2);
    assert.strictEqual(copies, 1);
    move(3, '', 0);
    for (let ms = 100; frame && ms < 1500; ms += 100) {
        const tick = frame; frame = null; tick(ms);
    }
    assert(canvas.hidden && thumb.hidden && !frame);
    select.value = 'off'; select.change(); move(4, '', 3);
    assert(stored === 'off' && canvas.hidden && !frame);
    motion.matches = true; select.value = 'standard'; select.change();
    assert(stored === 'standard' && !canvas.hidden && !thumb.hidden && !frame);
    motion.matches = false; events.change(); assert(frame);
    context.document.hidden = true; events.visibilitychange(); assert(!frame);
    context.document.hidden = false; events.visibilitychange(); assert(frame);
    console.log('PASS: 天气初始档位、连续指令、转晴淡出、动效开关、静态天气、后台暂停与恢复');
})().catch(err => { console.error(err); process.exitCode = 1; });
