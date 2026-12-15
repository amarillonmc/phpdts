// node gamedata/tests/club22_ui_test.js
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert');
const read = file => fs.readFileSync(path.resolve(__dirname, '../..', file), 'utf8');
const form = {elements: [{name:'mode', type:'hidden', value:'corpse'}, {name:'command', type:'radio', value:'wep', checked:true}]};
function select() {
    return {
        options: [], value: '',
        set innerHTML(value) { this.options = []; this.value = ''; },
        appendChild(option) {
            if (!this.options.length || option.selected) this.value = option.value;
            this.options.push(option);
        }
    };
}
const elements = {
    cmd: {}, log: {}, 'fireseed-tab': {}, fireseed_id_panel: select(), fireseed_item_id_panel: select(),
    enhance_fireseed_id_panel: select(), enhance_item_panel: select(), enhance_fireseed_button: {},
    deploy_mode_panel: {value:'0'}, deploy_pls_panel: {value:'4'}
};
let request, closed = 0, selected;
function element(tag) {
    const node = {
        style:{}, appendChild() {}, insertRow:element, insertCell:element,
        setAttribute(name, value) { this[name] = value; }, getAttribute(name) { return this[name]; }
    };
    if (tag === 'input') selected = node;
    return node;
}
elements['fireseed-items-list'] = element('div');
const context = vm.createContext({
    document: {
        forms: {gamecmd:form}, getElementById: id => elements[id], createElement: element,
        querySelectorAll: () => [], querySelector: selector => selector.includes(':checked') ? selected : null
    },
    XMLHttpRequest: function () {
        this.open = () => {};
        this.setRequestHeader = () => {};
        this.send = body => { this.params = new URLSearchParams(body); request = this; };
    },
    addEventListener: () => {}, alert: message => { throw Error(message); }
});
context.window = context;
for (const file of ['include/common.js','include/game20130526.js','include/json.js']) vm.runInContext(read(file), context);
const panel = read('templates/default/slidingpanel.htm');
vm.runInContext(panel.slice(panel.lastIndexOf('<script>')+8, panel.lastIndexOf('</script>')), context);
context.closePanel = () => { closed++; };
context.updateQuestPanel = context.updateChargeProgressBars = context.updateSisPanel = () => {};
context.showUpdateMessage = (message,type) => { throw Error(type + ' ' + message); };
const data = {
    fireseed:{501:{level:1,items:{2:{itm:'鱼篓子',itmk:'Z',itms:1}}},502:{level:8}}, fireseed_ui_state:{enhance:502},
    fireseed_enhance_items:{1:{name:'◆焰火',count:1,multiplier:1},3:{name:'✦烈焰火',count:2,multiplier:8}}
};
context.clbpara = data;
context.initFireseedManagement();
assert.strictEqual(elements.enhance_fireseed_id_panel.value, '502');
assert.strictEqual(elements.enhance_fireseed_button.disabled, true);
elements.enhance_fireseed_id_panel.value = '501';
context.updateFireseedEnhanceItems();
assert.deepStrictEqual(elements.enhance_item_panel.options.map(option => option.value), ['3']);
assert.strictEqual(elements.enhance_fireseed_button.disabled, false);

function respond(cmd, log) {
    assert.deepStrictEqual(request.params.getAll('command'), ['special']);
    assert.deepStrictEqual(request.params.getAll('mode'), ['command']);
    request.responseText = JSON.stringify({innerHTML:{cmd,log},clbpara:data});
    request.status = 200;
    request.readyState = 4;
    request.onreadystatechange();
    assert.strictEqual(elements.cmd.innerHTML, cmd);
    assert.strictEqual(elements.log.innerHTML, log);
    context.lastRun = 0;
}
context.enhanceFireseed();
assert.strictEqual(request.params.get('enhance_item'), '3');
assert.strictEqual(request.params.get('enhance_fireseed_id'), '501');
data.fireseed[501].level = 8;
respond('command', '不能重复或降级强化');
assert.strictEqual(elements.enhance_fireseed_button.disabled, true);
context.deployFireseed();
assert.strictEqual(request.params.get('deploy_mode'), '0');
assert.strictEqual(request.params.get('deploy_pls'), '4');
respond('command', '部署完成');
context.getFireseedItem('501');
assert.strictEqual(request.params.get('item_id'), '2');
assert.strictEqual(request.params.get('fireseed_item_id'), '501');
respond('itemfind', '取回了探索到的物品');
assert.strictEqual(closed, 3);
assert.strictEqual(form.elements[0].value, 'corpse');

// 采撷等普通指令也会改变背包，晚到的打开面板请求不能倒退列表。
context.fetchLatestClbpara();
const older = request;
older.responseText = 'var clbpara_data = '+JSON.stringify(data)+';';
older.status = 200;
data.fireseed_enhance_items[6] = {name:'★华焰火★',count:1,multiplier:32};
context.showData(JSON.stringify({innerHTML:{cmd:'command'},clbpara:data}));
older.onload();
assert.strictEqual(elements.enhance_item_panel.value, '6');
delete data.fireseed_enhance_items[6];
context.showData(JSON.stringify({innerHTML:{cmd:'command'},clbpara:data}));
assert.strictEqual(elements.enhance_fireseed_button.disabled, true);
console.log('PASS: 种火部署、取回、强化的表单与回包，目标档位、背包和迟到响应。');
