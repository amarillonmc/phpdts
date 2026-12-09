<?php

if (!defined('IN_GAME')) {
    exit('Access Denied');
}

define('GAME_ROOT', dirname(__DIR__, 4).DIRECTORY_SEPARATOR);
$nosta = '∞';

function get_clbpara($value)
{
    if (is_array($value)) return $value;
    if (empty($value)) return Array();
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : Array();
}

function get_itmpara($value)
{
    if (is_array($value)) return $value;
    if (empty($value)) return Array();
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : Array();
}

function gstrfilter($value)
{
    return str_replace(Array("'", '\\'), '', $value);
}

$laika_save_gameinfo_calls = 0;
function save_gameinfo()
{
    global $laika_save_gameinfo_calls;
    $laika_save_gameinfo_calls++;
}

$laika_news_events = Array();
function addnews($time = 0, $news = '', $a = '', $b = '', $c = '', $d = '', $e = '')
{
    global $laika_news_events;
    $laika_news_events[] = Array('time' => $time, 'news' => $news, 'a' => $a, 'b' => $b);
}

class LaikaFakeDb
{
    public $updates = Array();
    public $players = Array();
    public $users = Array();

    public function array_update($table, $data, $where)
    {
        $this->updates[] = Array('table' => $table, 'data' => $data, 'where' => $where);
        if (preg_match("/pid='?(\d+)'?/", $where, $m)) {
            $pid = intval($m[1]);
            if (isset($this->players[$pid])) {
                foreach ($data as $k => $v) {
                    $this->players[$pid][$k] = $v;
                }
            }
        }
    }

    public function query($sql, $type = '')
    {
        $sql = trim($sql);
        if (stripos($sql, 'SELECT pid,clbpara FROM ') === 0 && preg_match("/teamID='([^']*)'/", $sql, $m)) {
            $tid = $m[1];
            $rows = Array();
            foreach ($this->players as $p) {
                if (empty($p['type']) && isset($p['teamID']) && $p['teamID'] === $tid) {
                    $rows[] = Array(
                        'pid' => $p['pid'],
                        'clbpara' => is_array($p['clbpara']) ? json_encode($p['clbpara'], JSON_UNESCAPED_UNICODE) : $p['clbpara'],
                    );
                }
            }
            return Array('rows' => $rows, 'idx' => 0);
        }
        if (stripos($sql, 'SELECT pid,clbpara FROM ') === 0 && preg_match('/pid IN \(([\d,\s]+)\)/', $sql, $m)) {
            $pids = array_map('intval', explode(',', $m[1]));
            $rows = Array();
            foreach ($pids as $pid) {
                if (isset($this->players[$pid]) && empty($this->players[$pid]['type'])) {
                    $p = $this->players[$pid];
                    $rows[] = Array(
                        'pid' => $p['pid'],
                        'clbpara' => is_array($p['clbpara']) ? json_encode($p['clbpara'], JSON_UNESCAPED_UNICODE) : $p['clbpara'],
                    );
                }
            }
            return Array('rows' => $rows, 'idx' => 0);
        }
        if (stripos($sql, 'SELECT clbpara FROM ') === 0 && preg_match("/pid='?(\d+)'?/", $sql, $m)) {
            $pid = intval($m[1]);
            $rows = Array();
            if (isset($this->players[$pid])) {
                $p = $this->players[$pid];
                $rows[] = Array(
                    'clbpara' => is_array($p['clbpara']) ? json_encode($p['clbpara'], JSON_UNESCAPED_UNICODE) : $p['clbpara'],
                );
            }
            return Array('rows' => $rows, 'idx' => 0);
        }
        if (stripos($sql, 'SELECT * FROM ') === 0 && strpos($sql, 'players') !== false && preg_match("/name=X'([0-9a-fA-F]+)'/", $sql, $m)) {
            $nm = hex2bin($m[1]);
            $rows = Array();
            foreach ($this->players as $p) {
                if (empty($p['type']) && isset($p['name']) && $p['name'] === $nm) {
                    $rows[] = $p;
                }
            }
            return Array('rows' => $rows, 'idx' => 0);
        }
        if (stripos($sql, 'SELECT pid,clbpara FROM ') === 0 && preg_match('/pid IN \(([\d,\s]+)\)/', $sql, $m)) {
            $pids = array_map('intval', explode(',', $m[1]));
            $rows = Array();
            foreach ($pids as $pid) {
                if (isset($this->players[$pid]) && empty($this->players[$pid]['type'])) {
                    $p = $this->players[$pid];
                    $rows[] = Array(
                        'pid' => $p['pid'],
                        'clbpara' => is_array($p['clbpara']) ? json_encode($p['clbpara'], JSON_UNESCAPED_UNICODE) : $p['clbpara'],
                    );
                }
            }
            return Array('rows' => $rows, 'idx' => 0);
        }
        if (stripos($sql, 'SELECT credits,credits2,achrev,nicksrev FROM ') === 0 && preg_match("/username=X'([0-9a-fA-F]+)'/", $sql, $m)) {
            $un = hex2bin($m[1]);
            $rows = Array();
            if (isset($this->users[$un])) $rows[] = $this->users[$un];
            return Array('rows' => $rows, 'idx' => 0);
        }
        if (stripos($sql, 'UPDATE ') === 0 && strpos($sql, 'users SET credits=') !== false && preg_match("/username=X'([0-9a-fA-F]+)'/", $sql, $m)) {
            $un = hex2bin($m[1]);
            if (isset($this->users[$un])) {
                if (preg_match('/credits=(\d+)/', $sql, $cm)) {
                    $this->users[$un]['credits'] = intval($cm[1]);
                }
                if (preg_match("/achrev=X'([0-9a-fA-F]*)'/", $sql, $am)) {
                    $this->users[$un]['achrev'] = hex2bin($am[1]);
                }
                if (preg_match("/nicksrev=X'([0-9a-fA-F]*)'/", $sql, $nm2)) {
                    $this->users[$un]['nicksrev'] = hex2bin($nm2[1]);
                }
            }
            return true;
        }
        if (stripos($sql, 'UPDATE ') === 0 && strpos($sql, 'credits2=credits2+') !== false && preg_match("/username=X'([0-9a-fA-F]+)'/", $sql, $m)) {
            $un = hex2bin($m[1]);
            if (isset($this->users[$un]) && preg_match('/credits2=credits2\+(\d+)/', $sql, $c2m)) {
                $this->users[$un]['credits2'] += intval($c2m[1]);
            }
            return true;
        }
        return Array('rows' => Array(), 'idx' => 0);
    }

    public function num_rows($res)
    {
        return is_array($res) && isset($res['rows']) ? count($res['rows']) : 0;
    }

    public function fetch_array(&$res)
    {
        if (!is_array($res) || !isset($res['rows'][$res['idx']])) return false;
        $row = $res['rows'][$res['idx']];
        $res['idx']++;
        return $row;
    }
}

function laika_test_assert($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
}

function laika_test_empty_slots()
{
    $slots = Array();
    for ($i = 1; $i <= 6; $i++) {
        $slots['itm'.$i] = '';
        $slots['itmk'.$i] = '';
        $slots['itme'.$i] = 0;
        $slots['itms'.$i] = 0;
        $slots['itmsk'.$i] = '';
        $slots['itmpara'.$i] = '';
    }
    return $slots;
}

function laika_test_player($pid = 1, $name = 'Tester')
{
    return Array(
        'pid' => $pid,
        'type' => 0,
        'name' => $name,
        'teamID' => '',
        'teamMate' => '',
        'pls' => 0,
        'pgroup' => 0,
        'horizon' => 0,
        'club' => 1,
        'inf' => '',
        'hp' => 600,
        'mhp' => 600,
        'sp' => 500,
        'msp' => 500,
        'ss' => 50,
        'mss' => 100,
        'rage' => 30,
        'att' => 100,
        'def' => 100,
        'lvl' => 1,
        'exp' => 0,
        'money' => 1000,
        'rp' => 100,
        'killnum' => 0,
        'skillpoint' => 0,
        'wp' => 100,
        'wk' => 100,
        'wg' => 100,
        'wc' => 100,
        'wd' => 100,
        'wf' => 100,
        'wep' => '测试武器',
        'wepk' => 'WP',
        'wepe' => 100,
        'weps' => 100,
        'wepsk' => '',
        'weppara' => '',
        'wep2' => '', 'wep2k' => '', 'wep2e' => 0, 'wep2s' => 0, 'wep2sk' => '', 'wep2para' => '',
        'arb' => '', 'arbk' => 'DN', 'arbe' => 0, 'arbs' => 0, 'arbsk' => '', 'arbpara' => '',
        'arh' => '', 'arhk' => '', 'arhe' => 0, 'arhs' => 0, 'arhsk' => '', 'arhpara' => '',
        'ara' => '', 'arak' => '', 'arae' => 0, 'aras' => 0, 'arask' => '', 'arapara' => '',
        'arf' => '', 'arfk' => '', 'arfe' => 0, 'arfs' => 0, 'arfsk' => '', 'arfpara' => '',
        'art' => '', 'artk' => '', 'arte' => 0, 'arts' => 0, 'artsk' => '', 'artpara' => '',
        'itm0' => '', 'itmk0' => '', 'itme0' => 0, 'itms0' => 0, 'itmsk0' => '', 'itmpara0' => '',
        'clbpara' => Array(),
    ) + laika_test_empty_slots();
}

$log = '';
function laika_test_load_ruleset_functions()
{
    require_once GAME_ROOT.'gamedata/ruleset/LAIKAADVENT/include/ruleset.func.php';
    require_once GAME_ROOT.'include/game/laika_skills.func.php';
}

laika_test_load_ruleset_functions();

// 1. 请求锁、模板安全与资源完整性验证
$request_lock_result = ruleset_command_request_begin_hook();
laika_test_assert($request_lock_result && laika_command_lock_is_held(), '莱卡请求在读取玩家行前取得共享进度锁');
ruleset_command_request_end_hook();
laika_test_assert(!laika_command_lock_is_held(), '莱卡请求结束后释放共享进度锁');

$command_source = file_get_contents(GAME_ROOT.'command.php');
$request_lock_pos = strpos($command_source, 'ruleset_command_request_begin_hook()');
$player_read_pos = strpos($command_source, 'fetch_playerdata_by_name($cuser)');
$player_save_pos = strpos($command_source, 'player_save($pdata)');
$request_unlock_pos = strpos($command_source, 'ruleset_command_post_save_hook');
laika_test_assert($request_lock_pos !== false && $player_read_pos !== false
    && $player_save_pos !== false && $request_unlock_pos !== false
    && $request_lock_pos < $player_read_pos && $player_save_pos < $request_unlock_pos,
    '莱卡共享进度锁覆盖玩家读取、团队进度改写和最终保存');

$default_game_template = file_get_contents(GAME_ROOT.'templates/default/game.htm');
$nouveau_game_template = file_get_contents(GAME_ROOT.'templates/nouveau/game.htm');
$default_header_template = file_get_contents(GAME_ROOT.'templates/default/header.htm');
$nouveau_header_template = file_get_contents(GAME_ROOT.'templates/nouveau/header.htm');
$game_client_source = file_get_contents(GAME_ROOT.'include/game20130526.js');
$dialogue_client_source = file_get_contents(GAME_ROOT.'include/dialogue.js');
$common_client_source = file_get_contents(GAME_ROOT.'include/common.js');
$corpse_template = file_get_contents(GAME_ROOT.'templates/default/corpse.htm');
$itemfind_render_pos = strpos($command_source, "include template('itemfind');");
$dialogue_render_pos = $itemfind_render_pos === false ? false
    : strpos($command_source, "include template('dialogue');", $itemfind_render_pos);
$default_dialogue_host_pos = strpos($default_game_template, 'id="dialogue-container"');
$default_log_pos = strpos($default_game_template, 'id="log"');
$nouveau_dialogue_host_pos = strpos($nouveau_game_template, 'id="dialogue-container"');
$nouveau_log_pos = strpos($nouveau_game_template, 'id="log"');
laika_test_assert(strpos($command_source, "['dialogue-container']") !== false
    && $itemfind_render_pos !== false && $dialogue_render_pos !== false
    && $itemfind_render_pos < $dialogue_render_pos
    && $default_dialogue_host_pos !== false && $default_log_pos !== false
    && $default_dialogue_host_pos < $default_log_pos
    && $nouveau_dialogue_host_pos !== false && $nouveau_log_pos !== false
    && $nouveau_dialogue_host_pos < $nouveau_log_pos
    && strpos($default_header_template, 'include/dialogue.js') !== false
    && strpos($nouveau_header_template, 'include/dialogue.js') !== false
    && strpos($game_client_source, 'dialogElement && dialogElement.showModal') !== false,
    '物品发现等非命令界面会在对话脚本已加载的前提下获得强制对话容器');

laika_test_assert(file_exists(GAME_ROOT.'templates/default/laika_status.htm')
    && strpos(file_get_contents(GAME_ROOT.'templates/default/profile.htm'), '{template laika_status}') !== false
    && strpos(file_get_contents(GAME_ROOT.'templates/nouveau/profile.htm'), '{template laika_status}') !== false
    && strpos(file_get_contents(GAME_ROOT.'templates/mobile/profile.htm'), '{template laika_status}') !== false,
    '三套角色面板均已接入传统单行【群星账簿】状态条');

foreach (Array('laika_N.png', '665_1.png', '666_1.png', '667_1.png', '668_1.png', '669_1.png') as $icon_file) {
    $icon_path = GAME_ROOT.'img/ach/'.$icon_file;
    $info = file_exists($icon_path) ? @getimagesize($icon_path) : false;
    laika_test_assert(is_array($info) && $info[0] === 100 && $info[1] === 100 && $info['mime'] === 'image/png',
        '成就图标 '.$icon_file.' 存在且为 100x100 PNG');
}

// 虚构层文案红线核验：严禁出现现代行政戏谑词汇
$banned_words = Array('税务局', '报税', '纳税人', '印花税', '清缴', '审计局');
$copy_check_files = Array(
    GAME_ROOT.'gamedata/ruleset/LAIKAADVENT/laika_1.php',
    GAME_ROOT.'gamedata/ruleset/LAIKAADVENT/include/ruleset.func.php',
    GAME_ROOT.'gamedata/cache/laika_titles.php',
    GAME_ROOT.'include/game/laika_skills.func.php',
);
foreach ($copy_check_files as $cf) {
    $txt = file_get_contents($cf);
    foreach ($banned_words as $bw) {
        laika_test_assert(strpos($txt, $bw) === false, basename($cf).' 文案遵守虚构层冷冽公理设定（不含“'.$bw.'”）');
    }
}

// YELLOWKNIFE 缓存基线对齐核验（含 club 23 崩坏心核）
$laika_res = file_get_contents(GAME_ROOT.'gamedata/ruleset/LAIKAADVENT/cache/resources_1.php');
$laika_clbsk = file_get_contents(GAME_ROOT.'gamedata/ruleset/LAIKAADVENT/cache/clubskills_1.php');
laika_test_assert(strpos($laika_res, '崩坏心核') !== false && strpos($laika_clbsk, 'club23skills') !== false,
    'LAIKAADVENT 本地缓存与 YELLOWKNIFE 基线（含 23 号社团）保持同步');

// 2. 配置结构与基础有效行动校验
$config = laika_get_config();
laika_test_assert(count($config['blessing']['pool']) === 16 && count($config['blessing']['debuff_pool']) >= 12,
    '悖论祈福池已扩展为 16 种正面祈愿 × 随机反面池');
laika_test_assert(intval($config['tax']['npc_point_threshold']) === 15, '怪物计价升级为 15 分积分制阈值');
laika_test_assert(in_array('挑战者之印Ⅱ', $config['tax']['important_items'], true)
    && !in_array('『T.E.R.R.A』', $config['tax']['important_items'], true)
    && in_array('『T.E.R.R.A』', $config['tax']['protected_items'], true),
    '挑战者之印Ⅱ纳入关键计价物，三块概念石免收过渡税但仍受保护不被没收');

$parsed_choice = -1;
laika_test_assert(laika_parse_dialogue_choice('dialogue_choice laika_blessing 0', 'laika_blessing', $parsed_choice)
    && $parsed_choice === 0
    && !laika_parse_dialogue_choice('dialogue_choice laika_blessing 00', 'laika_blessing', $parsed_choice)
    && !laika_parse_dialogue_choice('dialogue_choice laika_blessing invalid', 'laika_blessing', $parsed_choice),
    '莱卡对话选项只接受规范的数字编号');

$mode = 'command';
$sp_cmd = '';
$moveto = 1;
$plsinfo = Array(0 => '起点', 1 => '目标');
$hplsinfo = Array();
$arealist = Array();
$areanum = 0;
$hack = 1;
$movesp = 10;
$movehp = 1;
$inf_move_sp = Array();
laika_test_assert(laika_is_effective_action('move', laika_test_player()), '移动会计入有效行动');
$moveto = 0;
laika_test_assert(!laika_is_effective_action('move', laika_test_player()), '同地点移动不会计入有效行动');
$moveto = 1;
laika_test_assert(!laika_is_effective_action('menu', Array('clbpara' => Array())), '打开菜单不会计入有效行动');
laika_test_assert(!laika_is_effective_action('itm6', laika_test_player()), '空物品栏的使用指令不会计入有效行动');

// 3. 模块一【星辰之代价】测试：积分计税、三选一+拒付、单点入包税、连跨多档合并、防具总效回退
$db = new LaikaFakeDb();
$tablepre = 'test_';
$gtablepre = 'gtest_';
$deathnum = 10;

$npc_player = laika_test_player();
$npc_player['clbpara']['achvars'] = Array('test_kill_progress' => 1);
$npc_player['itm2'] = '测试备选消耗品';
$npc_player['itmk2'] = 'HH';
$npc_player['itme2'] = 100;
$npc_player['itms2'] = 1;
laika_init_state($npc_player);

$mk_npc = function ($pid, $type, $name = 'NPC', $extra = Array()) {
    return $extra + Array(
        'pid' => $pid,
        'type' => $type,
        'name' => $name,
        'mhp' => 500,
        'msp' => 200,
        'clbpara' => Array(),
    ) + laika_test_empty_slots();
};

// type 91 与任务 NPC 不计分
ruleset_player_kill_hook($npc_player, $mk_npc(901, 91, '免税个体'), 1);
ruleset_player_kill_hook($npc_player, $mk_npc(902, 20, '任务英雄', Array('clbpara' => Array('quest_id' => 'q1'))), 1);
laika_test_assert($npc_player['clbpara']['laika']['npc_tax_points'] === 0, 'type 91 与任务 NPC 不计入击杀积分');

// type 90(1) + 92(1) + 93(1) + 20(3) + 24(5) = 11 分（未触发）；再杀 1 只 type 24(+5=16 >= 15) 触发普通税并余 1 分
ruleset_player_kill_hook($npc_player, $mk_npc(910, 90, '小兵'), 1);
ruleset_player_kill_hook($npc_player, $mk_npc(911, 92, '种火'), 1);
ruleset_player_kill_hook($npc_player, $mk_npc(912, 93, '自律小兵'), 1);
ruleset_player_kill_hook($npc_player, $mk_npc(913, 20, '英雄'), 1);
ruleset_player_kill_hook($npc_player, $mk_npc(914, 24, '巫师甲'), 1);
laika_test_assert($npc_player['clbpara']['laika']['npc_tax_points'] === 11 && !laika_has_pending_event($npc_player),
    'NPC 按阶位(1/3/5)累加击杀积分，未满 15 分不触发计价');

$gamevars = Array();
$wizard_b = $mk_npc(915, 15, '抹杀使徒');
$db->players[915] = $wizard_b;
ruleset_player_kill_hook($npc_player, $wizard_b, 1);
laika_test_assert($npc_player['clbpara']['laika']['pending']['rollback']['kind'] === 'npc'
    && $npc_player['clbpara']['laika']['npc_tax_points'] === 1,
    '累计满 15 分触发普通计价并保留溢出余数 1 分');

$demands = laika_get_pending_tax_demands($npc_player['clbpara']['laika']['pending']);
$demand_kinds = array_map(function ($d) { return $d['type']; }, $demands);
laika_test_assert($demand_kinds === Array('stat', 'item', 'condition'),
    '星辰之代价同时生成【数值 / 器物 / 契约】三选一方案');
laika_test_assert($demands[1]['slot'] === 'itm2',
    '器物献祭优先抽取背包/副槽物品，不直接扒主武器');

// 选择末尾拒付索引 count($demands) === 3（模拟 state.func.php 在 hook 后设置 sanmadead）
$npc_player['clbpara']['achvars']['test_kill_progress'] = 2;
$gamevars['sanmadead'] = 1;
laika_resolve_tax($npc_player, count($demands));
laika_test_assert($npc_player['clbpara']['laika']['npc_tax_points'] === 11
    && $npc_player['clbpara']['laika']['stats']['tax_refused'] === 1
    && $deathnum === 9
    && $npc_player['clbpara']['achvars']['test_kill_progress'] === 1
    && !isset($gamevars['sanmadead']),
    '拒绝支付会回滚触发前积分、复活对应 NPC、修正死亡数并回滚衍生状态');

// 携带关键道具的重要 NPC 击杀不再双重征税，入包时唯一计价一次
$boss_player = laika_test_player();
laika_init_state($boss_player);
$important_npc = $mk_npc(920, 7, '幻影执行官', Array(
    'itm1' => '朱雀·ID卡', 'itmk1' => 'Y', 'itme1' => 1, 'itms1' => 1,
));
ruleset_player_kill_hook($boss_player, $important_npc, 1);
laika_test_assert(!laika_has_pending_event($boss_player) && $boss_player['clbpara']['laika']['npc_tax_points'] === 5,
    '击杀携带关键道具的 BOSS 仅累加 5 分击杀积分，不再触发击杀+拾取双重计价');

// 三块过渡概念石入包免税，但『C.H.A.O.S』与『挑战者之印Ⅱ』入包触发 important 税
$item_player = laika_test_player();
laika_init_state($item_player);
$before_inv = laika_collect_important_item_counts($item_player);
$item_player['itm1'] = '『T.E.R.R.A』';
$item_player['itmk1'] = 'Y';
$item_player['itms1'] = 1;
laika_queue_important_item_gains($item_player, $before_inv);
laika_process_item_candidate($item_player);
laika_test_assert(!laika_has_pending_event($item_player), '过渡概念石『T.E.R.R.A』入包免税');
$item_cands = laika_get_tax_item_candidates($item_player);
$cand_slots = array_map(function ($c) { return $c['slot']; }, $item_cands);
laika_test_assert(!in_array('itm1', $cand_slots, true), '过渡概念石仍受 protected_items 保护不会被抽为器物献祭');

$item_player['itm0'] = '挑战者之印Ⅱ';
$item_player['itms0'] = 1;
ruleset_itemget_hook($item_player);
$item_player['itm0'] = '';
$item_player['itms0'] = 0;
$item_player['itm2'] = '挑战者之印Ⅱ';
$item_player['itmk2'] = 'Y';
$item_player['itms2'] = 1;
laika_process_item_candidate($item_player);
laika_test_assert($item_player['clbpara']['laika']['pending']['source'] === 'important_item', '挑战者之印Ⅱ入包触发 important_item 计价');
// 选择方案 2（索引 1 或找到 condition 方案）验证契约支付与每步扣血日志
$item_demands = laika_get_pending_tax_demands($item_player['clbpara']['laika']['pending']);
$cond_idx = count($item_demands) - 1;
laika_resolve_tax($item_player, $cond_idx);
laika_test_assert($item_player['itm2'] === '挑战者之印Ⅱ'
    && $item_player['clbpara']['laika']['stats']['tax_paid'] === 1
    && !empty($item_player['clbpara']['laika']['tax_conditions']),
    '签下公理契约可保留关键道具并计入支付次数');
$log = '';
laika_tick_tax_conditions($item_player);
laika_test_assert(strpos($log, '星辰契约运转') !== false, '星辰契约每步流失命体时输出明确日志提示');

// 同属性单步连跨多档合并 & 防具总效 armor_power 回退
$jump_player = laika_test_player();
laika_init_state($jump_player);
$jump_player['money'] = 50000; // 一次跨过 3000 / 15000 / 45000
laika_check_stat_thresholds($jump_player);
laika_test_assert($jump_player['clbpara']['laika']['pending']['rollback']['threshold'] === 3000
    && $jump_player['clbpara']['laika']['pending']['rollback']['key'] === 'money:45000',
    '单步连跨多档金钱阈值时合并为单次计价，回退基准记为最低越过档位 3000');
// 支付数值代价后三档全部标记已登记
laika_resolve_tax($jump_player, 0);
laika_test_assert(!empty($jump_player['clbpara']['laika']['thresholds']['money:3000'])
    && !empty($jump_player['clbpara']['laika']['thresholds']['money:15000'])
    && !empty($jump_player['clbpara']['laika']['thresholds']['money:45000']),
    '支付连跨多档代价后，同维度低档位一并登记完成，后续不再连环弹窗');
laika_check_stat_thresholds($jump_player);
laika_test_assert(!laika_has_pending_event($jump_player), '合并结算后同一笔金钱不会二次触发低档计价');

$armor_player = laika_test_player();
laika_init_state($armor_player);
$armor_player['arb'] = '重甲'; $armor_player['arbk'] = 'DB'; $armor_player['arbe'] = 400; $armor_player['arbs'] = 50;
$armor_player['arh'] = '头盔'; $armor_player['arhk'] = 'DH'; $armor_player['arhe'] = 300; $armor_player['arhs'] = 50;
$armor_player['ara'] = '护手'; $armor_player['arak'] = 'DA'; $armor_player['arae'] = 150; $armor_player['aras'] = 50;
// 总和 850 > 600
laika_check_stat_thresholds($armor_player);
laika_test_assert($armor_player['clbpara']['laika']['pending']['rollback']['stat'] === 'armor_power',
    '穿戴防具总效果超过 600 触发 armor_power 越档计价');
$ar_demands = laika_get_pending_tax_demands($armor_player['clbpara']['laika']['pending']);
laika_resolve_tax($armor_player, count($ar_demands)); // 拒付
laika_test_assert(($armor_player['arbe'] + $armor_player['arhe'] + $armor_player['arae'] + $armor_player['arfe']) === 600,
    '拒付 armor_power 计价会将穿戴防具总效精确削减回阈值 600');

// 4. 模块二【悖论祝福】测试：钩子化零面板污染、重掷、消费放弃与公理食相免税
$bl_player = laika_test_player();
laika_init_state($bl_player);
laika_test_assert($bl_player['clbpara']['laika']['rerolls_left'] === 2, '默认每局拥有 2 次祈福重掷机会');

$axiom_title_player = laika_test_player();
$axiom_title_player['clbpara']['skill'] = Array('tl_laika_axiom');
laika_init_state($axiom_title_player);
laika_test_assert($axiom_title_player['clbpara']['laika']['rerolls_left'] === 3, '佩戴头衔技 tl_laika_axiom 进入本模式时重掷次数 +1（共 3 次）');

$dialogues = Array();
$dialogue_branch = Array();
$dialogue_log = Array();
$bl_player['clbpara']['laika']['next_blessing'] = 0;
laika_maybe_offer_blessing($bl_player);
$cmap = laika_get_blessing_choice_map($bl_player);
laika_test_assert(count($bl_player['clbpara']['laika']['pending']['offers']) === 3
    && $cmap['reroll_idx'] === 3 && $cmap['skip_idx'] === 4
    && count($dialogue_branch['laika_blessing']) === 5,
    '祈福弹窗渲染 3 项候选 + 重掷按钮 + 消费放弃按钮');

// 执行 1 次重掷
$first_ids = array_map(function ($o) { return $o['id']; }, $bl_player['clbpara']['laika']['pending']['offers']);
laika_resolve_blessing($bl_player, $cmap['reroll_idx']);
$second_ids = array_map(function ($o) { return $o['id']; }, $bl_player['clbpara']['laika']['pending']['offers']);
laika_test_assert($bl_player['clbpara']['laika']['rerolls_left'] === 1
    && laika_has_pending_event($bl_player)
    && count(array_intersect($first_ids, $second_ids)) === 0,
    '重掷祝福会扣减剩余次数、优先避开刚展示过的候选并保持待选状态');

// 资源不足时无法放弃跳过；补足金钱后可放弃跳过且不增加 blessings_taken
$bl_player['sp'] = 40;
$bl_player['money'] = 100;
$cmap = laika_get_blessing_choice_map($bl_player);
$skip_fail = laika_resolve_blessing($bl_player, $cmap['skip_idx']);
laika_test_assert($skip_fail === false && laika_has_pending_event($bl_player),
    '体力与金钱均不足时拒绝跳过祈福');
$bl_player['money'] = 500;
$skip_ok = laika_resolve_blessing($bl_player, $cmap['skip_idx']);
laika_test_assert($skip_ok === true && !laika_has_pending_event($bl_player)
    && $bl_player['money'] === 200
    && $bl_player['clbpara']['laika']['stats']['blessings_taken'] === 0,
    '支付 300 金钱可安全放弃本次祈福且不计入接受祝福次数');

// 验证钩子驱动祝福不污染面板基础值，不误触越档税
$hook_player = laika_test_player();
$hook_player['att'] = 240; // 距离 250 阈值仅差 10 点；若按旧版改面板 +45% 会升至 348 误触越档税
$hook_player['def'] = 240;
laika_init_state($hook_player);
$test_offer = Array(
    'id' => 'blue_shift',
    'name' => '蓝移祝福',
    'choice' => '让我理解所有武器的轨迹',
    'buff_desc' => '交战命中率 +25%，含装备总攻击力与总防御力同步 +45%',
    'debuff_id' => 'armor_collapse',
    'debuff_name' => '质量坍缩',
    'debuff_desc' => '含防具在内的总防御力降低 45%',
);
$hook_player['clbpara']['laika']['pending'] = Array('type' => 'blessing', 'offers' => Array($test_offer), 'duration' => 2);
laika_resolve_blessing($hook_player, 0);
laika_test_assert($hook_player['att'] === 240 && $hook_player['def'] === 240,
    '钩子驱动祝福保持面板基础攻防不变');
laika_check_stat_thresholds($hook_player);
laika_test_assert(!laika_has_pending_event($hook_player), '临时祝福增益绝不误触面板属性越档计价');
$eff_att = ruleset_attribute_value_hook($hook_player, 'att', 240);
$eff_def = ruleset_attribute_value_hook($hook_player, 'def', 240);
$eff_hit = ruleset_attribute_value_hook($hook_player, 'hit', 70);
laika_test_assert($eff_att === 348 && abs($eff_def - 191) <= 1 && $eff_hit === 95,
    'ruleset_attribute_value_hook 准确应用蓝移(+45%攻防/+25%命中)与质量坍缩(-45%防)战斗修正');
laika_tick_blessing($hook_player);
laika_tick_blessing($hook_player);
laika_test_assert(ruleset_attribute_value_hook($hook_player, 'att', 240) === 240, '祝福到期后动态战斗修正自动解除');

// 验证公理食相 axiom_eclipse 冻结一切计价
$eclipse_player = laika_test_player();
laika_init_state($eclipse_player);
$eclipse_player['clbpara']['laika']['blessing'] = Array(
    'id' => 'axiom_eclipse',
    'name' => '公理食相祝福',
    'remaining' => 10,
    'buff_desc' => '冻结计价',
    'debuff_id' => 'thrust_decay',
    'debuff_name' => '推力衰减',
    'debuff_desc' => '伤害降低',
);
ruleset_player_kill_hook($eclipse_player, $mk_npc(950, 24, '食相测试巫师'), 1);
$eclipse_player['att'] = 300;
laika_check_stat_thresholds($eclipse_player);
$before_ec = laika_collect_important_item_counts($eclipse_player);
$eclipse_player['itm1'] = '移动PC'; $eclipse_player['itmk1'] = 'EE'; $eclipse_player['itms1'] = 1;
laika_queue_important_item_gains($eclipse_player, $before_ec);
laika_process_item_candidate($eclipse_player);
laika_test_assert(!laika_has_pending_event($eclipse_player)
    && $eclipse_player['clbpara']['laika']['npc_tax_points'] === 0
    && !empty($eclipse_player['clbpara']['laika']['thresholds']['att:250']),
    '公理食相期间冻结击杀积分累加，且关键道具入包与跨档阈值免税放行');

// 5. 模块三【宇宙公理之齿轮】测试：组队扩容、单步扣血不连坐、4 路线 Checkpoint 回拨、破灭之诗对话合并
$team_a = laika_test_player(11, 'Leader');
$team_b = laika_test_player(12, 'Mate');
$team_a['teamID'] = 'StarTeam';
$team_b['teamID'] = 'StarTeam';
laika_init_state($team_a);
laika_init_state($team_b);
$db->players[11] = $team_a;
$db->players[12] = $team_b;

ruleset_itemuse_hook($team_a, 1, Array('itm' => '挑战者之印Ⅱ'));
$db->players[11] = $team_a;
laika_test_assert($team_a['clbpara']['laika']['cog']['route'] === 'executor'
    && $team_a['clbpara']['laika']['cog']['budget'] === 150,
    '挑战者之印Ⅱ启动执行官齿轮，双人队伍预算按 1.5x 扩容至 150');

// 队长推进至第 110 步（111/150 = 74% 属阶段 3：单步 -3% mhp = 18 HP / -8% msp = 40 SP）
$team_a['clbpara']['laika']['cog']['progress'] = 110;
$team_a['clbpara']['laika']['cog']['applied_progress'] = 110;
$db->players[11] = $team_a;
$team_b['clbpara']['laika']['cog'] = $team_a['clbpara']['laika']['cog'];
$team_b['clbpara']['laika']['cog']['applied_progress'] = 0; // 待机队友此前 0 步
$db->players[12] = $team_b;

$hp_before_b = $team_b['hp'];
$sp_before_b = $team_b['sp'];
$moveto = 1;
$ok_b = ruleset_command_prepare_hook($team_b, 'move');
$hp_loss_b = $hp_before_b - $team_b['hp'];
$sp_loss_b = $sp_before_b - $team_b['sp'];
laika_test_assert($ok_b === true && $hp_loss_b === 18 && $sp_loss_b === 40 && $team_b['clbpara']['laika']['cog']['progress'] === 111,
    '待机队友行动时仅承受当前阶段单步损耗(18 HP / 40 SP)，绝不一次性连坐补扣前 110 步伤害');

// 验证执行官击破 Checkpoint 回拨 15 格并同步回写队长数据库状态
$db->players[12] = $team_b;
ruleset_player_kill_hook($team_b, $mk_npc(960, 7, '幻影执行官'), 1);
$leader_synced_clb = get_clbpara($db->players[11]['clbpara']);
laika_test_assert($team_b['clbpara']['laika']['cog']['progress'] === 96
    && intval($leader_synced_clb['laika']['cog']['progress']) === 96,
    '击破幻影执行官触发公理退火，全队共享齿轮刻度同步回拨 15 格(111 -> 96)');

// 验证破灭之诗 thiphase 对话不被覆盖且合并宣告页
$poem_player = laika_test_player(21, 'Poet');
laika_init_state($poem_player);
$db->players[21] = $poem_player;
$dialogues = Array('thiphase' => Array('原版破灭之诗第一页'));
ruleset_itemuse_hook($poem_player, 1, Array('itm' => '破灭之诗'));
$poem_player['clbpara']['dialogue'] = 'thiphase'; // 模拟 item.npc.php 随后写入 thiphase
ruleset_command_end_hook($poem_player, 'itm1');
laika_test_assert($poem_player['clbpara']['dialogue'] === 'thiphase'
    && count($dialogues['thiphase']) === 4
    && is_string($dialogues['thiphase'][3])
    && strpos($dialogues['thiphase'][3], '旧解离线') !== false,
    '破灭之诗启动齿轮时不会冲掉 thiphase 剧情对话，并将齿轮宣告追加至对话末页');

// 验证旧解离线关键合成物入包退火回拨（20 格，同键不重复）
$poem_player['clbpara']['laika']['cog']['progress'] = 50;
$db->players[21] = $poem_player;
$before_dis = laika_collect_important_item_counts($poem_player);
$poem_player['itm1'] = '十字发卡'; $poem_player['itmk1'] = 'Y'; $poem_player['itms1'] = 1;
laika_queue_important_item_gains($poem_player, $before_dis);
$before_dis2 = laika_collect_important_item_counts($poem_player);
$poem_player['itm2'] = '十字发卡'; $poem_player['itmk2'] = 'Y'; $poem_player['itms2'] = 1;
laika_queue_important_item_gains($poem_player, $before_dis2);
laika_test_assert($poem_player['clbpara']['laika']['cog']['progress'] === 30,
    '旧解离路线首次获得十字发卡回拨 20 格刻度，且同一里程碑不会重复回拨');

// 6. 模块五【专属成就 665-669 与跨模式头衔 9381-9385】回归测试
$db->users['WinnerUser'] = Array(
    'uid' => 77,
    'username' => 'WinnerUser',
    'credits' => 0,
    'credits2' => 0,
    'achrev' => '{}',
    'nicksrev' => '{"nicks":[0]}',
);

$winner = laika_test_player(31, 'WinnerUser');
laika_init_state($winner);
$winner['clbpara']['laika']['stats']['tax_paid'] = 5;
$winner['clbpara']['laika']['stats']['blessings_taken'] = 4;
$winner['clbpara']['laika']['stats']['tax_refused'] = 3;
$winner['clbpara']['laika']['blessing'] = Array('id' => 'supernova', 'name' => '超新星祝福', 'remaining' => 5);
$winner['clbpara']['laika']['cog'] = Array(
    'active' => 1,
    'route' => 'executor',
    'route_name' => '幻影执行官线',
    'budget' => 100,
    'progress' => 48,
);
$ret = ruleset_end_achievement_hook('WinnerUser', 3, $winner);
$u_after1 = $db->users['WinnerUser'];
$ach1 = json_decode($u_after1['achrev'], true);
$nicks1 = json_decode($u_after1['nicksrev'], true);
laika_test_assert($ret === false
    && !empty($ach1[665]['l']) && !empty($ach1[666]['l']) && !empty($ach1[667]['l']) && !empty($ach1[669]['l'])
    && empty($ach1[668]['l']) && $ach1[668]['v'] === 1
    && in_array(9381, $nicks1['nicks']) && in_array(9382, $nicks1['nicks'])
    && in_array(9383, $nicks1['nicks']) && in_array(9385, $nicks1['nicks']),
    '首局满足条件时准确解锁成就 665/666/667/669 与头衔 9381/9382/9383/9385，668 记录第 1 条路线进度为整数 1');

// 第二局通过第二条不同齿轮路线 dissociation 达成 end7，解锁 668 与 9384，且已解锁成就奖励不重复发放
$c1_before2 = $u_after1['credits'];
$winner2 = laika_test_player(32, 'WinnerUser');
laika_init_state($winner2);
$winner2['clbpara']['laika']['stats']['tax_paid'] = 6; // 665 已完成，不应重复加分
$winner2['clbpara']['laika']['cog'] = Array(
    'active' => 1,
    'route' => 'dissociation',
    'route_name' => '旧解离线',
    'budget' => 150,
    'progress' => 120,
);
ruleset_end_achievement_hook('WinnerUser', 7, $winner2);
$u_after2 = $db->users['WinnerUser'];
$ach2 = json_decode($u_after2['achrev'], true);
$nicks2 = json_decode($u_after2['nicksrev'], true);
laika_test_assert(!empty($ach2[668]['l']) && $ach2[668]['v'] === 2
    && in_array(9384, $nicks2['nicks'])
    && ($u_after2['credits'] - $c1_before2) === 350,
    '完成第 2 条不同齿轮路线后解锁成就 668 与头衔 9384，且已完成成就不会重复发奖');

// 7. 跨模式头衔技能 laika_skills.func.php 全链路验证
$titles_list = Array(); $title_desc = Array(); $title_valid = Array(); $cskills = Array(); $dialogues = Array(); $dialogue_branch = Array();
require GAME_ROOT.'gamedata/cache/laika_titles.php';
laika_test_assert(isset($titles_list[9381], $titles_list[9384], $titles_list[9385])
    && isset($cskills['tl_laika_scale'], $cskills['tl_laika_watch'], $cskills['tl_laika_orbit'], $cskills['tl_laika_axiom'], $cskills['tl_laika_wafuu']),
    'laika_titles.php 正确注册 9381-9385 头衔与 5 项跨模式头衔技');

$sk_player = laika_test_player(41, 'StarBearer');
$sk_player['clbpara']['skill'] = Array('tl_laika_scale', 'tl_laika_watch', 'tl_laika_orbit', 'tl_laika_axiom', 'tl_laika_wafuu');
$depot = Array();
laika_skills_initialize($sk_player, Array('uid' => 77), $depot);
laika_test_assert($sk_player['itm6'] === '双面星轨怀表' && $sk_player['itm5'] === '没有温度的星屑披风扣'
    && $sk_player['clbpara']['laika_tl']['scale_left'] === 2,
    'laika_skills_initialize 正确发放双面星轨怀表、星屑披风扣与星辰天平次数');

// 星辰天平：拒绝灵魂绑定物，允许献祭生命上限并给满体/+400钱/+25最高熟练
$sk_player['itm1'] = '绑定测试物'; $sk_player['itmk1'] = 'Y'; $sk_player['itms1'] = 1; $sk_player['itmsk1'] = 'v';
$sk_player['sp'] = 100; $sk_player['wk'] = 180;
laika_skill_command($sk_player, 'lkskill_scale_itm', Array('lkskill_nonce' => '0'), false);
laika_test_assert($sk_player['itm1'] === '绑定测试物' && $sk_player['clbpara']['laika_tl']['scale_left'] === 2,
    '星辰天平拒绝献祭灵魂绑定物品');
laika_skill_command($sk_player, 'lkskill_scale_hp', Array('lkskill_nonce' => '1'), false);
laika_test_assert($sk_player['mhp'] === 540 && $sk_player['sp'] === 500
    && $sk_player['money'] === 1400 && $sk_player['wk'] === 205
    && $sk_player['clbpara']['laika_tl']['scale_left'] === 1,
    '星辰天平献祭 10% 生命上限后回满体力、+400 金钱且最高熟练度 +25');

// 双面星轨怀表 + 星屑披风扣使用测试
$used_watch = laika_special_item_use(6, $sk_player);
laika_test_assert($used_watch === true && $sk_player['clbpara']['dialogue'] === 'laika_watch_offer'
    && isset($dialogues['laika_watch_offer'][0]) && is_string($dialogues['laika_watch_offer'][0])
    && $sk_player['itms6'] === 1,
    '使用双面星轨怀表消耗 1 点耐久并打开字符串分页格式的三选一星轨对话');
laika_watch_apply_choice($sk_player, 1); // 曲率滑行
laika_test_assert(laika_action_sp_cost($sk_player, 15, 'move') === 0
    && laika_action_sp_cost($sk_player, 15, 'search') === 30,
    '双面星轨【曲率滑行】令跨图移动 0 体力、探索消耗 +15');

$log = '';
$used_brooch = laika_special_item_use(5, $sk_player);
laika_test_assert($used_brooch === true && strpos($log, '哇呼～') !== false && $sk_player['itms5'] === 2,
    '使用星屑披风扣消耗 10 体力输出冷面“哇呼～”短评并赋予怒气或歌魂');

// 轨道惯性与公理回响
unset($sk_player['clbpara']['laika_tl']['watch']);
for ($step = 0; $step < 10; $step++) {
    laika_on_move_search($sk_player, 'search');
}
laika_test_assert(laika_orbit_ready($sk_player) === true, '累计 10 次移动/探索充能 1 层轨道惯性');
$dummy_enemy = $mk_npc(980, 90, '靶子');
laika_test_assert(laika_active_rate_bonus($sk_player, $dummy_enemy) === 15, '轨道惯性提供主动交战 +15% 先制率');
$sk_player['sp'] = 200;
laika_skills_battle_end($sk_player, 1);
laika_test_assert(!laika_orbit_ready($sk_player) && $sk_player['sp'] === 260,
    '轨道惯性在主动交战结束时消耗并恢复 12% 最大体力');

$sk_player['lvl'] = 15;
$sk_player['hp'] = 200;
$sk_player['sp'] = 200;
$sk_player['wepe'] = 200;
$sk_player['arbk'] = 'DB'; $sk_player['arbe'] = 50;
$money_before_ax = $sk_player['money'];
laika_on_level_up($sk_player);
laika_test_assert($sk_player['money'] === $money_before_ax + 500
    && $sk_player['wepe'] === 230 && $sk_player['arbe'] === 65
    && !empty($sk_player['clbpara']['laika_tl']['axiom_15']),
    '公理回响在达到 15 级时自动恢复 40% 命体、+500 金钱并按 15%(保底+15)提升武器与身体防具效果');

// 规则集注册与模式结局文案回归校验
function laika_test_load_ruleset_config_scoped()
{
    include GAME_ROOT.'gamedata/ruleset/ruleset_config.php';
}
laika_test_load_ruleset_config_scoped();
$registered_ruleset = get_ruleset_config('LAIKAADVENT');
laika_test_assert(!empty($registered_ruleset['initial_setup']['clbpara_flags']['dialogue'])
    && empty($registered_ruleset['ending_routes_v2']),
    'LAIKAADVENT 规则集配置正确且保持 YELLOWKNIFE ($ending_routes_v2 = 0) 路线基线');

include GAME_ROOT.'gamedata/ruleset/story_config.php';
$ending_pages = get_ruleset_story_pages('LAIKAADVENT', 'ending', 1, 5, 7);
laika_test_assert(strpos(implode('', $ending_pages), 'DISSOCIATION') !== false, '模式本地结局文案可按需加载');

echo "All LAIKAADVENT v2 tests passed.\n";

?>
