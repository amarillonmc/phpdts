<?php
if (!defined('IN_GAME')) exit('Access Denied');
if (!defined('GAME_ROOT')) define('GAME_ROOT', dirname(__DIR__, 4).DIRECTORY_SEPARATOR);
if (!defined('CURSCRIPT')) define('CURSCRIPT', 'game');

// 独立内存数据库：使用正式物品、合成、探索、战斗与头衔技能公式；不连接或修改真实部署库。
class FlashTestResult {
    public $rows, $pos = 0;
    function __construct($rows = array()) { $this->rows = array_values($rows); }
}
class FlashTestDb {
    public $players = array(), $mapitem = array(), $maptrap = array(), $shopitem = array(), $users = array();
    public $id = 0, $last = 0, $affected = 0;

    function query($sql, $silent = '') {
        $this->affected = 0;
        if (preg_match("/^UPDATE test_shopitem SET num = '(\d+)' WHERE sid = '(\d+)'$/", $sql, $m)) {
            if (isset($this->shopitem[(int)$m[2]])) { $this->shopitem[(int)$m[2]]['num'] = (int)$m[1]; $this->affected = 1; }
            return true;
        }
        if (preg_match("/^SELECT (?:credits, credits2, validgames, wingames, achrev, nicksrev|daily,achrev,nicksrev) FROM test_users WHERE username=X'([0-9a-fA-F]*)'$/", $sql, $m)) {
            $uname = pack('H*', $m[1]);
            $rows = isset($this->users[$uname]) ? array($this->users[$uname]) : array();
            return new FlashTestResult($rows);
        }
        if (preg_match("/^UPDATE test_users\s+SET credits = credits \+ (\d+),\s+credits2 = credits2 \+ (\d+),\s+validgames = validgames \+ (\d+),\s+wingames = wingames \+ (\d+),\s+achrev = X'([0-9a-fA-F]*)',\s+nicksrev = X'([0-9a-fA-F]*)'\s+WHERE username=X'([0-9a-fA-F]*)'\s+AND BINARY COALESCE\(achrev,''\)=X'([0-9a-fA-F]*)'\s+AND BINARY COALESCE\(nicksrev,''\)=X'([0-9a-fA-F]*)'$/s", $sql, $m)) {
            $uname = pack('H*', $m[7]);
            if (isset($this->users[$uname])) {
                $u = &$this->users[$uname];
                if ((string)($u['achrev'] ?? '') === pack('H*', $m[8]) && (string)($u['nicksrev'] ?? '') === pack('H*', $m[9])) {
                    $u['credits'] = (int)($u['credits'] ?? 0) + (int)$m[1];
                    $u['credits2'] = (int)($u['credits2'] ?? 0) + (int)$m[2];
                    $u['validgames'] = (int)($u['validgames'] ?? 0) + (int)$m[3];
                    $u['wingames'] = (int)($u['wingames'] ?? 0) + (int)$m[4];
                    $u['achrev'] = pack('H*', $m[5]);
                    $u['nicksrev'] = pack('H*', $m[6]);
                    $this->affected = 1;
                }
            }
            return true;
        }
        if (strpos($sql, 'INSERT INTO test_chat') === 0) {
            $this->affected = 1;
            return true;
        }
        if (strpos($sql, 'FROM test_winners') !== false) {
            return new FlashTestResult(array(array('gid' => 1)));
        }
        if (strpos($sql, 'FROM test_game') !== false) {
            return new FlashTestResult(array(array('gamenum' => 1)));
        }
        if (preg_match("/^SELECT (uid|killmsg|motto|lastword) FROM test_users WHERE username\s*=\s*'(.*)'$/", $sql, $m)) {
            $col = $m[1];
            return new FlashTestResult(array(array($col => $col === 'uid' ? 1 : '')));
        }
        if (preg_match("/^SELECT pid FROM test_players WHERE name='(.*)' AND type=0$/", $sql, $m)) {
            foreach ($this->players as $pr) if ((int)$pr['type'] === 0 && $pr['name'] === $m[1]) return new FlashTestResult(array(array('pid' => $pr['pid'])));
            return new FlashTestResult(array());
        }
        if (preg_match('/^SELECT \* FROM test_(players|mapitem|maptrap|shopitem)(?: WHERE (.*?))?(?: ORDER BY \w+(?: ASC| DESC)?)?$/', $sql, $m)) {
            $rows = $this->{$m[1]};
            $where = trim($m[2] ?? '');
            $rows = array_filter($rows, function ($r) use ($where) {
                if ($where === '') return true;
                foreach (preg_split('/\s+AND\s+/i', $where) as $part) {
                    $part = trim($part);
                    if ($part === '') continue;
                    if (!preg_match("/^(\w+)\s*(=|!=|<>|>|<|<=|>=)\s*'?(-?\w*)'?$/", $part, $x)) {
                        throw new RuntimeException('Unsupported test filter: '.$part);
                    }
                    $val = $r[$x[1]] ?? 0;
                    $want = is_numeric($x[3]) ? (int)$x[3] : $x[3];
                    $num = is_numeric($val) ? (int)$val : $val;
                    $op = $x[2];
                    if ($op === '=' && $num != $want) return false;
                    if (($op === '!=' || $op === '<>') && $num == $want) return false;
                    if ($op === '>' && $num <= $want) return false;
                    if ($op === '<' && $num >= $want) return false;
                    if ($op === '<=' && $num > $want) return false;
                    if ($op === '>=' && $num < $want) return false;
                }
                return true;
            });
            return new FlashTestResult($rows);
        }
        if (preg_match("/^DELETE FROM test_(players|mapitem|maptrap|shopitem)(?: WHERE (pid|iid|tid|sid)\s*=\s*'?(\d+)'?)?$/", $sql, $m)) {
            if (isset($m[3]) && $m[3] !== '') { unset($this->{$m[1]}[(int)$m[3]]); $this->affected = 1; }
            else { $this->affected = count($this->{$m[1]}); $this->{$m[1]} = array(); }
            return true;
        }
        throw new RuntimeException('Unimplemented test SQL: '.$sql);
    }
    function fetch_array($result) {
        if (!$result || !isset($result->rows[$result->pos])) return false;
        return $result->rows[$result->pos++];
    }
    function num_rows($result) { return $result ? count($result->rows) : 0; }
    function result($result, $row = 0) {
        if (!$result || !isset($result->rows[$row])) return null;
        $r = $result->rows[$row];
        return is_array($r) ? reset($r) : $r;
    }
    function data_seek($result, $row) { if ($result) $result->pos = max(0, (int)$row); return true; }
    function affected_rows() { return $this->affected; }
    function array_insert($table, $row) {
        $name = substr($table, 5);
        $key = array('players' => 'pid', 'mapitem' => 'iid', 'maptrap' => 'tid', 'shopitem' => 'sid')[$name];
        $row[$key] = ++$this->id;
        $this->{$name}[$row[$key]] = $row;
        $this->last = $row[$key];
        $this->affected = 1;
    }
    function insert_id() { return $this->last; }
}

function get_clbpara($v) { return is_array($v) ? $v : (json_decode($v ?: '[]', true) ?: array()); }
function &get_itmpara($v) { $out = get_clbpara($v); return $out; }
function get_current_ruleset_id() { return $GLOBALS['ft_ruleset_id'] ?? 'FLASH'; }
function config($file, $cfg = 1) {
    if (($GLOBALS['ft_ruleset_id'] ?? 'FLASH') === 'FLASH') {
        $path = GAME_ROOT.'gamedata/ruleset/FLASH/cache/'.$file.'_1.php';
        if (is_file($path)) return $path;
    }
    return GAME_ROOT.'gamedata/cache/'.$file.'_1.php';
}
function openfile($path) { return file($path, FILE_IGNORE_NEW_LINES); }
function ft_fields() {
    static $fields;
    if ($fields) return $fields;
    preg_match_all('/^\s+`?(\w+)`?\s+(\w+)/m', file_get_contents(GAME_ROOT.'gamedata/sql/players.sql'), $matches, PREG_SET_ORDER);
    foreach ($matches as $m) $fields[$m[1]] = strpos(strtolower($m[2]), 'int') !== false ? 0 : '';
    return $fields;
}
function create_dummy_playerdata() { $p = ft_fields(); $p['clbpara'] = array(); $p['money'] = 10000; return $p; }
function update_db_player_structure($type = 0) { return array_keys(ft_fields()); }

function ft_load_function($file, $name) {
    $tokens = token_get_all(file_get_contents(GAME_ROOT.$file));
    for ($i = 0; $i < count($tokens); $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) continue;
        $found = '';
        for ($j = $i + 1; $j < count($tokens); $j++) {
            if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) { $found = $tokens[$j][1]; break; }
            if ($tokens[$j] === '(') break;
        }
        if ($found !== $name) continue;
        $code = ''; $depth = 0; $started = false;
        for (; $i < count($tokens); $i++) {
            $token = $tokens[$i];
            $code .= is_array($token) ? $token[1] : $token;
            if ($token === '{') { $depth++; $started = true; }
            elseif ($token === '}' && --$depth === 0 && $started) { eval($code); return; }
            elseif (is_array($token) && in_array($token[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), true)) $depth++;
        }
    }
    throw new RuntimeException('Missing production function: '.$name);
}
ft_load_function('include/global.func.php', 'player_format_with_db_structure');
ft_load_function('include/game.func.php', 'get_safe_plslist');
ft_load_function('include/game.func.php', 'lost_searchmemory');

function player_save($p) { $GLOBALS['db']->players[$p['pid']] = player_format_with_db_structure($p); }
function fetch_playerdata_by_pid($id) {
    $p = $GLOBALS['db']->players[$id] ?? null;
    if ($p) { $p['clbpara'] = get_clbpara($p['clbpara']); $p['pls'] = (int)$p['pls']; $p['type'] = (int)$p['type']; $p['pid'] = (int)$p['pid']; }
    return $p;
}
function save_gameinfo() { $GLOBALS['ft_saved_game'] = json_encode($GLOBALS['gamevars'], JSON_UNESCAPED_UNICODE); }
function load_gameinfo() {}
function save_combatinfo() {}
function addnews($t = 0, $n = '', $a = '', $b = '', $c = '', $d = '') { $GLOBALS['ft_news'][] = array($n, $a, $b, $c, $d); }
function logsave() {}
function init_battle_rev() {}
function npc_changewep_rev() {}
function npc_chat_rev() { return ''; }
function addnoise() {}
function check_add_searchmemory($id, $kind, $name, &$p, $tag = '') {
    $p['clbpara']['smeo'][] = array($id, $kind, $name, $tag);
}
function template($name) { return GAME_ROOT.'gamedata/ruleset/FLASH/cache/mapitem_1.php'; }
function parse_nameinfo_desc($name) { return $name; }
function parse_kinfo_desc($kind, $keys = '') { return $kind; }
function parse_skinfo_desc($keys, $kind = '', $mode = 0) { return $keys; }
function get_itmsk_array($keys) {
    return array_values(array_filter(preg_split('//u', (string)$keys, -1, PREG_SPLIT_NO_EMPTY), function ($k) {
        return isset($GLOBALS['itemspkinfo'][$k]);
    }));
}
function get_itmsk_strlen($keys, $max = 30) { return implode('', $keys); }
function diceroll($max) { return isset($GLOBALS['ft_dice']) ? min($max, $GLOBALS['ft_dice']) : mt_rand(0, $max); }
function itemuse($slot, &$p = null) {
    if ($p === null) $p = &$GLOBALS['pdata'];
    if (flash_toy_button_use($slot, $p)) return;
    if (ruleset_itemuse_hook($p, $slot, flash_item_at($p, $slot)) === true) return;
    $kind = $p['itmk'.$slot];
    require_once GAME_ROOT.'include/game/item.weapon.php';
    require_once GAME_ROOT.'include/game/item.recovery.php';
    require_once GAME_ROOT.'include/game/item.cure.php';
    if (preg_match('/^(W|D|A)/', $kind)) item_weapon($slot, $p);
    elseif ($kind === 'HB') item_recovery_both($slot, $p);
    elseif ($kind === 'HS') item_recovery_stamina($slot, $p);
    elseif ($kind === 'HH') item_recovery_health($slot, $p);
    elseif ($kind === 'HR') item_recovery_rage($slot, $p);
    elseif (strpos($kind, 'C') === 0) item_cure($slot, $p);
    else throw new RuntimeException('Unsupported test item: '.$kind);
}
function ft_assert($ok, $message) { if (!$ok) throw new RuntimeException('FAIL: '.$message); $GLOBALS['ft_count']++; }
function ft_reject($fn, $message) {
    try { $fn(); } catch (RuntimeException $e) { ft_assert(true, $message); return; }
    throw new RuntimeException('FAIL accepted: '.$message);
}

$tablepre = $gtablepre = 'test_';
$gamecfg = 1; $groomid = 7; $gamestate = 20; $starttime = $now = 1000; $areanum = 0; $weather = 0; $ft_count = 0;
$log = ''; $hdamage = 0; $hplayer = ''; $event = 0; $hack = 0; $mode = 'command'; $validnum = $alivenum = $deathnum = 0;
$can_lootdepot_type = array();
$ft_news = array(); $ft_gameover = null; $ft_ruleset_id = 'FLASH';

require GAME_ROOT.'gamedata/ruleset/FLASH/cache/resources_1.php';
require GAME_ROOT.'gamedata/ruleset/FLASH/cache/gamecfg_1.php';
require GAME_ROOT.'gamedata/cache/combatcfg_1.php';
require GAME_ROOT.'gamedata/cache/audio_1.php';
require GAME_ROOT.'gamedata/cache/clubskills_1.php';
require GAME_ROOT.'gamedata/cache/titles_1.php';
require GAME_ROOT.'gamedata/cache/achievement_1.php';
require GAME_ROOT.'include/resources.func.php';
require GAME_ROOT.'include/game/revclubskills.func.php';
require_once GAME_ROOT.'include/game/fcg_skills.func.php';
require_once GAME_ROOT.'include/game/flash_skills.func.php';
require GAME_ROOT.'include/game/quest.func.php';
require GAME_ROOT.'include/game/revcombat.func.php';
require dirname(__DIR__).'/include/ruleset.func.php';

function ft_start($seed = 2810, $club = 0, $kind = 'WK') {
    mt_srand($seed);
    $GLOBALS['ft_ruleset_id'] = 'FLASH';
    $GLOBALS['db'] = new FlashTestDb();
    $GLOBALS['db']->users['旅人'] = array(
        'username' => '旅人', 'password' => 'test-only', 'credits' => 0, 'credits2' => 0,
        'validgames' => 0, 'wingames' => 0, 'achrev' => '{}', 'nicksrev' => '{"nicks":[0]}',
    );
    $GLOBALS['now'] = $GLOBALS['starttime'] = 1000;
    $GLOBALS['log'] = $GLOBALS['cmd'] = $GLOBALS['flash_cmd_template'] = $GLOBALS['opendialog'] = '';
    $GLOBALS['flash_cmd_vars'] = array();
    $GLOBALS['ft_news'] = array();
    $GLOBALS['ft_gameover'] = null;
    $GLOBALS['gamestate'] = 20;
    $GLOBALS['areanum'] = 0;
    $GLOBALS['gamevars'] = array('flash' => flash_room(1000));
    flash_sync_arealist();
    $empty = null;
    flash_world_reset($empty, true);
    flash_shop_reset();
    $p = flash_join(array('username' => '旅人', 'password' => 'test-only', 'gender' => 'f', 'icon' => 1, 'nick' => 0), $kind, $club);
    return $p;
}
function ft_reload(&$p) {
    player_save($p);
    $p = fetch_playerdata_by_pid($p['pid']);
    $GLOBALS['pdata'] = &$p;
}
function ft_enforcers() {
    return array_values(array_filter(array(flash_npc('enforcer0'), flash_npc('enforcer1'), flash_npc('enforcer2'))));
}
function ft_command(&$p, $post) {
    $post += array('flash_csrf' => $p['clbpara']['flash']['csrf'], 'flash_rev' => (string)$p['clbpara']['flash']['revision']);
    list($action, $arg, $extra) = flash_validate_command($p, $post);
    $GLOBALS['cmd'] = $GLOBALS['flash_cmd_template'] = '';
    $GLOBALS['flash_cmd_vars'] = array();
    if ($action !== 'status') {
        $p['clbpara']['flash']['revision']++;
        flash_action($p, $action, $arg, $extra);
    }
    ft_reload($p);
}

if (defined('FLASH_TEST_BOOTSTRAP')) return;

// 1. 入场、内定称号选择与姿态/策略自由切换
$p = ft_start(2810, 2, 'WK'); $pdata = &$p;
ft_assert((int)$p['club'] === 2 && !empty($p['clbpara']['skill']), 'entry supports choosing club and initializes club skills');
ft_assert($p['itm1'] === '面包' && $p['itms1'] === 15 && $p['itm2'] === '矿泉水' && $p['itms2'] === 15, 'initial bread and mineral water');
ft_assert($p['itm3'] === '混沌人肉探雷车' && $p['itm4'] === '万能药', 'initial disarm car and panacea');
ft_assert(count(flash_closed()) === 0 && count(flash_safe()) === 35, 'zero-ban world and permanent safe origin');
ft_assert(flash_npc('crimson') && flash_npc('crimson')['name'] === '红暮' && (int)flash_npc('crimson')['pls'] === 0, 'Crimson spawns at Moonless Shadow');
ft_reject(function () { flash_join(array('username' => 'second', 'password' => 'x'), 'WK'); }, 'single participant enforced');

$p = ft_start(2810, 0, 'WP'); $pdata = &$p;
ft_assert((int)$p['club'] === 0, 'entry allows deferring club selection');
ft_command($p, array('mode' => 'special', 'command' => 'clubsel1'));
ft_assert((int)$p['club'] === 1 && !empty($p['clbpara']['skill']), 'mid-game native clubsel works');
ft_command($p, array('mode' => 'special', 'command' => 'pose3'));
ft_command($p, array('mode' => 'special', 'command' => 'tac3'));
ft_assert((int)$p['pose'] === 3 && (int)$p['tactic'] === 3, 'pose and tactic switching unlocked');

$post = array('command' => 'flash_move', 'arg' => '1', 'flash_csrf' => $p['clbpara']['flash']['csrf'], 'flash_rev' => (string)$p['clbpara']['flash']['revision']);
ft_assert(flash_validate_command($p, $post)[0] === 'move', 'valid request');
$p['clbpara']['flash']['revision']++;
ft_reject(function () use ($p, $post) { flash_validate_command($p, $post); }, 'replayed revision rejected');
$post['flash_csrf'] = 'wrong';
ft_reject(function () use ($p, $post) { flash_validate_command($p, $post); }, 'foreign csrf rejected');

// 2. 乔乔猫爪（利爪）永不因磨损损坏变成拳头
$p = ft_start(); $pdata = &$p;
$j = flash_npc('jojo');
ft_assert($j['wep'] === '利爪' && $j['wepk'] === 'WK' && (int)$j['weps'] === 99999 && (int)$j['wepe'] >= 25, 'Jojo claws use high numeric durability instead of infinite-attrition');
$dummy = flash_npc('crimson');
$dummy['pls'] = 1; $dummy['hp'] = $dummy['mhp'] = 500000; $dummy['def'] = 5000; player_save($dummy);
$j['pls'] = 1; $j['hp'] = $j['mhp'] = 500000; player_save($j);
$p['pls'] = 1;
for ($round = 0; $round < 25; $round++) {
    $p['sp'] = 400;
    flash_fight($p, $dummy['pid'], true, 1);
    $j = flash_npc('jojo');
    $j['hp'] = $j['mhp'];
    player_save($j);
    $dummy = fetch_playerdata_by_pid($dummy['pid']);
    $dummy['hp'] = $dummy['mhp'];
    player_save($dummy);
}
$j = flash_npc('jojo');
ft_assert($j['wep'] === '利爪' && $j['wepk'] === 'WK' && (int)$j['wepe'] >= 25 && (int)$j['weps'] >= 9999, 'Jojo claws never break into bare fists across heavy multi-hit combat');
$j['wep'] = '拳头'; $j['wepk'] = 'WN'; $j['wepe'] = 0; $j['weps'] = '∞';
flash_ensure_jojo_claws($j);
ft_assert($j['wep'] === '利爪' && $j['wepk'] === 'WK' && (int)$j['wepe'] === 25 && (int)$j['weps'] === 99999, 'flash_ensure_jojo_claws repairs broken claw state');

// 3. 3次死亡推进1档商店/地图刷新 + 挑战者之印保底档位 + 12死终结
$p = ft_start(); $pdata = &$p;
$expected_closed = array(1, 2, 4, 6, 9, 12, 16, 20, 24, 28, 32, 34);
for ($i = 0; $i < 12; $i++) {
    ft_assert(flash_tier($p) === (int)floor($i / 3), 'tier before death '.$i.' follows 3-deaths-per-tier');
    flash_die($p, 'sequence');
    ft_assert(count(flash_closed()) === $expected_closed[$i], 'ban expansion step '.$i);
    ft_assert(!in_array(0, flash_closed(), true), 'origin pls=0 never collapses');
    if ($i < 11) {
        flash_tick($p);
        flash_revive($p);
        flash_keep($p, 'stats');
        ft_assert($p['hp'] > 0 && $p['sp'] === $p['msp'], 'revival fills pools');
    }
}
ft_assert($p['clbpara']['flash']['result'] === 'lost' && $p['clbpara']['flash']['deaths'] === 12, 'twelfth death ends run');

$p = ft_start(); $pdata = &$p;
ft_assert(flash_tier($p) === 0, 'zero deaths starts at tier 0');
$p['clbpara']['flash']['seal_stage'] = 1;
ft_assert(flash_tier($p) === 1, 'Simple Seal sets minimum shop/map tier 1');
$p['clbpara']['flash']['seal_stage'] = 2;
ft_assert(flash_tier($p) === 2, 'Hard Seal sets minimum shop/map tier 2');
$p['pls'] = $shops[0]; $p['money'] = 50000;
$tier2_item = array_values(array_filter($db->shopitem, function ($it) { return (int)$it['area'] === 2 && (int)$it['kind'] === 1; }));
if (!empty($tier2_item)) {
    $sid = $tier2_item[0]['sid'];
    $before_num = (int)$db->shopitem[$sid]['num'];
    ft_command($p, array('mode' => 'shop', 'command' => (string)$sid, 'shoptype' => '1', 'buynum' => '1'));
    ft_assert((int)$db->shopitem[$sid]['num'] === $before_num - 1, 'shop unlocks tier-2 stock when seal_stage=2');
}

// 4. 三选一保留 + 关键道具免丢 + 未保留装备100%原样包裹找回
foreach (array('weapon', 'armor', 'stats') as $choice) {
    $p = ft_start(); $pdata = &$p;
    $p['att'] = 900; $p['def'] = 700; $p['mhp'] = 2000; $p['msp'] = 600; $p['lvl'] = 20;
    flash_set_equipment($p, 'wep', flash_item('特制长刀', 'WK', 777, 90, 'rH', array('stamp' => 'kept_wep')));
    flash_set_equipment($p, 'arb', flash_item('特制胸甲', 'DB', 555, 70, 'AH', array('stamp' => 'kept_arb')));
    flash_set_item($p, 5, flash_item('社员专用的ID卡', 'Z', 1, 1));
    flash_set_item($p, 6, flash_item('珍稀药剂', 'HB', 400, 3, '', array('stamp' => 'bag_item')));
    flash_die($p, 'test_keep');
    flash_revive($p);
    flash_keep($p, $choice);
    ft_reload($p);
    $found_id_card = false;
    for ($s = 1; $s <= 6; $s++) if ($p['itm'.$s] === '社员专用的ID卡') $found_id_card = true;
    foreach ($p['clbpara']['flash']['parcel'] as $pi) if ($pi['itm'] === '社员专用的ID卡') $found_id_card = true;
    ft_assert($found_id_card, 'key progression item never lost on death');
    ft_assert(((int)$p['wepe'] === 777) === ($choice === 'weapon'), 'weapon retention matches '.$choice);
    ft_assert(((int)$p['arbe'] === 555) === ($choice === 'armor'), 'armor retention matches '.$choice);
    ft_assert(((int)$p['att'] === 900) === ($choice === 'stats'), 'stats retention matches '.$choice);

    $qid = 'FL_recover_1';
    $need = $p['clbpara']['quest']['active'][$qid]['need'];
    flash_progress_recovery($p, $need);
    flash_claim($p, $qid);
    ft_reload($p);
    $all_names = array_merge(
        array($p['itm1'], $p['itm2'], $p['itm3'], $p['itm4'], $p['itm5'], $p['itm6']),
        array_column($p['clbpara']['flash']['parcel'], 'itm')
    );
    if ($choice !== 'weapon') ft_assert(in_array('特制长刀', $all_names, true), 'unkept weapon recovered intact into bag/parcel');
    if ($choice !== 'armor') ft_assert(in_array('特制胸甲', $all_names, true), 'unkept armor recovered intact into bag/parcel');
    ft_assert(in_array('珍稀药剂', $all_names, true), 'unkept bag item recovered intact into bag/parcel');
    ft_reject(function () use (&$p, $qid) { flash_claim($p, $qid); }, 'recovery parcel cannot be claimed twice');
}

// 5. 原生探索连搜（遇物品/敌人/陷阱即停）、气味侦察与循味赶往、排雷奖励
$p = ft_start(); $pdata = &$p;
$p['pls'] = 2; $db->mapitem = array(); $db->maptrap = array();
foreach ($db->players as $pid_k => &$np) {
    if ($np['type'] > 0 && (int)$np['pls'] === 2) $np['pls'] = 5;
}
unset($np);
$db->array_insert('test_mapitem', array_merge(flash_item('地上短剑', 'WK', 120, 30), array('pls' => 2)));
$old_item_obbs = $item_obbs; $old_enemy_obbs = $enemy_obbs;
$item_obbs = 100; $enemy_obbs = 0;
flash_explore($p, 10);
$item_obbs = $old_item_obbs; $enemy_obbs = $old_enemy_obbs;
ft_assert($p['itm0'] === '地上短剑' && (int)$p['itms0'] === 30 && $p['sp'] > 400 - 150, 'batch search stops immediately on native itm0 discovery');
ft_command($p, array('command' => 'itemget'));
ft_assert((int)$p['itms0'] === 0, 'native itemget picks up discovered item');

$p = ft_start(); $pdata = &$p;
$crimson = flash_npc('crimson'); $crimson['hp'] = 0; player_save($crimson);
flash_set_item($p, 5, flash_item('挑战者之印', 'Y', 1, 1));
flash_use($p, 5);
ft_assert($gamevars['flash']['route'] === 'normal' && count(ft_enforcers()) === 3, 'Simple Seal summons classic 3 Enforcers');
flash_scout($p);
$enf_places = array_map(function ($e) { return (int)$e['pls']; }, ft_enforcers());
ft_assert(count(array_intersect($enf_places, $p['clbpara']['flash']['scouted'])) === count(array_unique($enf_places)), 'smell scout reveals Enforcer locations');
$rush_pls = $enf_places[0];
if ($rush_pls !== (int)$p['pls']) {
    flash_move($p, $rush_pls, 'rush');
    ft_assert((int)$p['pls'] === $rush_pls && !empty($p['clbpara']['flash']['target']), 'smell rush moves and locks onto target');
}

// 6. 简单路线（FL1 · 新的一天）完整验证
$p = ft_start(); $pdata = &$p;
$crimson = flash_npc('crimson');
$crimson['hp'] = 1; player_save($crimson);
$p['att'] = 50000; $p['wepe'] = 50000;
$ft_dice = 0;
flash_fight($p, $crimson['pid'], false, 1);
ft_assert(flash_npc('crimson')['hp'] <= 0 && $p['action'] === 'corpse', 'defeating Crimson enters native corpse loot');
ft_command($p, array('mode' => 'corpse', 'command' => 'itm1'));
ft_assert(in_array('挑战者之印', array($p['itm1'], $p['itm2'], $p['itm3'], $p['itm4'], $p['itm5'], $p['itm6']), true), 'Crimson corpse yields Challenger Seal I');
for ($s = 1; $s <= 6; $s++) if ($p['itm'.$s] === '挑战者之印') { flash_use($p, $s); break; }
for ($s = 3; $s <= 6; $s++) flash_set_item($p, $s, array());
$slot_idx = 3;
foreach (ft_enforcers() as $enf) {
    $enf['pls'] = $p['pls']; $enf['hp'] = 1; player_save($enf);
    flash_fight($p, $enf['pid'], false, 1);
    ft_assert(fetch_playerdata_by_pid($enf['pid'])['hp'] <= 0, 'classic Enforcer defeated');
    flash_set_item($p, $slot_idx++, flash_item('社员专用的ID卡', 'Z', 1, 1));
}
$p['action'] = ''; $p['bid'] = 0;
ft_command($p, array('mode' => 'itemmain', 'command' => 'itemmix', 'mitm3' => '3', 'mitm4' => '4', 'mitm5' => '5'));
$key_slot = 0;
for ($s = 1; $s <= 6; $s++) if ($p['itm'.$s] === '游戏解除钥匙') $key_slot = $s;
ft_assert($key_slot > 0, '3 Enforcer ID cards synthesize Game Release Key via native itemmix');
$p['pls'] = 0;
flash_use($p, $key_slot);
$final = flash_npc('final');
ft_assert($final && (int)$final['mhp'] === 5600 && !empty($p['clbpara']['flash']['gate_opened']), 'using key on Simple route awakens lightweight Silhouette (5600 HP)');
$final['hp'] = 1; player_save($final);
$p['inf'] = 'e';
flash_fight($p, $final['pid'], false, 1);
unset($ft_dice);
ft_assert($p['clbpara']['flash']['result'] === 'normal', 'Simple route Silhouette does not paralysis-rewind and grants FL1 normal ending');
$gamestate = 0; flash_settle($p);
$u = $db->users['旅人'];
$ach = json_decode($u['achrev'], true);
$nicks = json_decode($u['nicksrev'], true)['nicks'];
ft_assert(($ach[658]['l'] ?? 0) === 1 && in_array(9341, $nicks) && $u['wingames'] === 1, 'FL1 unlocks Achievement 658 and Title 9341');
$prev_c2 = $u['credits2'];
flash_award_account($p);
ft_assert($db->users['旅人']['credits2'] === $prev_c2, 'flash_award_account is strictly idempotent');

// 7. 困难路线（FL2 · 擦肩而过）：新朱鹮三柱（HOROU/ORIHIME/SAYA）、不刷额外剪影、高复活次数不锁真结局
$p = ft_start(1031); $pdata = &$p;
$p['clbpara']['flash']['deaths'] = 9; // 验证高回溯次数仍可进真结局，仅影响演出分支
$crimson = flash_npc('crimson'); $crimson['hp'] = 0; player_save($crimson);
flash_set_item($p, 5, flash_item('挑战者之印Ⅱ', 'Y', 1, 1));
flash_use($p, 5);
$ibis = ft_enforcers();
$ibis_names = array_map(function ($e) { return $e['name']; }, $ibis);
sort($ibis_names);
ft_assert($ibis_names === array('FP-T0KI 「HOROU」', 'FP-TO2I 「SAYA」', 'FP-TOK1 「ORIHIME」'), 'Hard Seal summons the exact 3 Ibis Enforcers');
foreach ($ibis as $ie) {
    if ($ie['name'] === 'FP-T0KI 「HOROU」') ft_assert((int)$ie['club'] === 98 && in_array('npc_overrainbow', $ie['clbpara']['skill'], true), 'HOROU keeps club 98 and npc_overrainbow recoil');
    if ($ie['name'] === 'FP-TOK1 「ORIHIME」') ft_assert((int)$ie['club'] === 12 && in_array('npc_wrelease', $ie['clbpara']['skill'], true), 'ORIHIME keeps club 12 and npc_wrelease');
    if ($ie['name'] === 'FP-TO2I 「SAYA」') ft_assert((int)$ie['club'] === 4 && in_array('npc_mecstasy', $ie['clbpara']['skill'], true), 'SAYA keeps club 4 and npc_mecstasy');
    $ie['hp'] = 0; player_save($ie);
}
flash_set_item($p, 5, flash_item('游戏解除钥匙', 'Y', 1, 1, 'v'));
$p['pls'] = 0;
$p['clbpara']['flash']['jojo_missing'] = true;
ft_reject(function () use (&$p) { flash_use($p, 5); }, 'Hard route key requires Jojo by your side');
ft_assert(empty($p['clbpara']['flash']['gate_opened']) && $p['itm5'] === '游戏解除钥匙', 'rejected Hard route key is not consumed');
$p['clbpara']['flash']['jojo_missing'] = false;
flash_use($p, 5);
$final = flash_npc('final');
ft_assert($final && (int)$final['mhp'] === 24000 && !flash_npc('guardian') && !flash_npc('hunter'), 'Hard route awakens full-power Silhouette (24000 HP) with zero extra Silhouette clones');
$p['inf'] = 'e';
$final['hp'] = 0; ruleset_combat_result_hook($p, $final, 1);
ft_assert($final['hp'] === 24000 && $final['clbpara']['flash_npc']['rewinds'] === 1, 'Hard route Silhouette rewinds when player is paralyzed');
$p['inf'] = '';
$final['hp'] = 0; ruleset_combat_result_hook($p, $final, 1);
ft_assert($p['clbpara']['flash']['result'] === 'true', 'defeating Hard Silhouette without paralysis grants FL2 true ending even at 9 deaths');
$gamestate = 0; flash_settle($p);
$u = $db->users['旅人'];
$ach = json_decode($u['achrev'], true);
$nicks = json_decode($u['nicksrev'], true)['nicks'];
ft_assert(($ach[658]['l'] ?? 0) === 1 && ($ach[659]['l'] ?? 0) === 1 && in_array(9341, $nicks) && in_array(9342, $nicks) && in_array(9343, $nicks), 'FL2 unlocks Achievements 658+659 and Titles 9341, 9342, and 9343');

// 8. 彩蛋结局（FL4 · 剧本之外：G.A.M.E.O.V.E.R 与 奇怪的按钮）与单人脱出坏结局（FL5 · 松开的手）
$p = ft_start(); $pdata = &$p;
flash_set_item($p, 5, flash_item('『G.A.M.E.O.V.E.R』', 'Y', 1, 1));
flash_use($p, 5);
ft_assert($p['clbpara']['flash']['result'] === 'easter' && $p['clbpara']['flash']['reason'] === 'gameover', 'G.A.M.E.O.V.E.R triggers FL4 Easter egg ending');
$gamestate = 0; flash_settle($p);
$nicks = json_decode($db->users['旅人']['nicksrev'], true)['nicks'];
ft_assert(in_array(9344, $nicks), 'FL4 unlocks Glitch Title 9344');

for ($seed = 1; $seed < 200; $seed++) { mt_srand($seed); if (mt_rand(1, 10) <= 5) break; }
$p = ft_start($seed); $pdata = &$p;
flash_set_item($p, 5, flash_item('奇怪的按钮', 'Y', 1, 1));
mt_srand($seed); flash_use($p, 5);
ft_assert($p['clbpara']['flash']['result'] === 'easter' && $p['clbpara']['flash']['reason'] === 'button', 'Strange Button <=5 roll triggers FL4 breaker-trip Easter egg');

for ($seed = 1; $seed < 200; $seed++) { mt_srand($seed); $r = mt_rand(1, 10); if ($r > 5 && $r <= 8) break; }
$p = ft_start($seed); $pdata = &$p;
flash_set_item($p, 5, flash_item('奇怪的按钮', 'Y', 1, 1));
mt_srand($seed); flash_use($p, 5);
ft_assert($p['clbpara']['flash']['pending'] && $p['clbpara']['flash']['deaths'] === 1 && $p['hp'] === 0, 'Strange Button 6..8 roll explodes into revival loop');

for ($seed = 1; $seed < 200; $seed++) { mt_srand($seed); if (mt_rand(1, 10) > 8) break; }
$p = ft_start($seed); $pdata = &$p;
flash_set_item($p, 5, flash_item('奇怪的按钮', 'Y', 1, 1));
mt_srand($seed); flash_use($p, 5);
ft_assert(flash_ready($p) && $p['itm5'] === '奇怪的按钮' && (int)$p['itms5'] === 1, 'Strange Button >8 jammed roll preserves button');

$p = ft_start(); $pdata = &$p;
flash_set_item($p, 5, flash_item('【E.S.C.A.P.E】', 'Y', 1, 1));
flash_use($p, 5);
ft_assert($p['clbpara']['flash']['result'] === 'escape_bad' && $p['hp'] === 0, 'E.S.C.A.P.E triggers FL5 Bad Ending');
$gamestate = 0; flash_settle($p);
ft_assert($db->users['旅人']['wingames'] === 0 && $db->users['旅人']['credits2'] === 0, 'FL5 Bad Ending grants no win or credits2');

// 9. 虚构层里设定红线扫描
$p = ft_start(); $pdata = &$p;
$all_public_text = flash_panel($p).flash_companion($p).flash_journal_panel($p);
foreach (array('normal', 'true', 'lost', 'easter', 'escape_bad') as $res_type) {
    $tmp = $p; $tmp['clbpara']['flash']['result'] = $res_type;
    $tmp['clbpara']['flash']['reason'] = $res_type === 'easter' ? 'button' : '';
    list($t1, $t2) = flash_ending_copy($tmp);
    $all_public_text .= $t1.$t2;
    if ($res_type === 'easter') {
        $tmp['clbpara']['flash']['reason'] = 'gameover';
        list($t3, $t4) = flash_ending_copy($tmp);
        $all_public_text .= $t3.$t4;
    }
}
foreach (array('EA-772', '奥西戈夫', '七星', '时空特使', 'QM', 'Quartermaster', '训练程序') as $forbidden) {
    ft_assert(strpos($all_public_text, $forbidden) === false, 'public copy excludes inside-canon term '.$forbidden);
}

// 10. 大房间四个头衔技能（9341/9342/9343/9344）行为验证
$ft_ruleset_id = '';
$bp = create_dummy_playerdata();
$bp['pid'] = 500; $bp['name'] = '大房间玩家'; $bp['nm'] = '大房间玩家'; $bp['type'] = 0;
$bp['hp'] = 240; $bp['mhp'] = 400; $bp['sp'] = 120; $bp['msp'] = 300; $bp['lvl'] = 15; $bp['rage'] = 50; $bp['pls'] = 5; $bp['pgroup'] = 0;
$bp['inf'] = 'bp';
$bp['itm1'] = '面包'; $bp['itmk1'] = 'HH'; $bp['itme1'] = 100; $bp['itms1'] = 3;
$bp['clbpara'] = array('skill' => array('tl_flash_jojo_swim', 'tl_flash_bookmark', 'tl_flash_glitch'), 'severe_head' => 1);
$depot = array();
flash_skills_initialize($bp, array('achrev' => '{"660":{"l":1,"v":1}}'), $depot);
ft_assert($bp['itm6'] === '哑火的奇怪按钮' && (int)$bp['itms6'] === 3 && strpos($bp['itmsk6'], 'v') !== false, 'Title 9344 initializes soulbound Toy Strange Button');
ft_assert(!empty($bp['clbpara']['flash_ach660']) && strpos(flash_bigroom_companion($bp), 'jojo-chibi-swim.png') !== false, 'Title 9343 renders swimsuit Jojo widget in big rooms');

// 投喂、包扎普通异常（不动重伤标记）与挠痒牵制
flash_skill_command($bp, 'flskill_feed_1', array('flskill_nonce' => '0'));
ft_assert($bp['clbpara']['flash_jojo']['pep'] === 65 && $bp['clbpara']['flash_jojo']['fed'] === 1 && (int)$bp['itms1'] === 2, 'feeding big-room Jojo consumes 1 snack and adds 35 pep');
flash_skill_command($bp, 'flskill_cure', array('flskill_nonce' => '1'));
ft_assert($bp['inf'] === '' && !empty($bp['clbpara']['severe_head']) && $bp['clbpara']['flash_jojo']['pep'] === 15, 'Jojo cure clears normal inf without touching clbpara severe wounds');
flash_skill_command($bp, 'flskill_feed_1', array('flskill_nonce' => '2'));
flash_skill_command($bp, 'flskill_tickle', array('flskill_nonce' => '3'));
ft_assert($bp['clbpara']['flash_jojo']['tickle_armed'] === 1 && $bp['clbpara']['flash_jojo']['tickle_uses'] === 1, 'swimsuit Jojo arms tickle suppression');

$foe = create_dummy_playerdata();
$foe['pid'] = 501; $foe['name'] = '连击敌手'; $foe['nm'] = '连击敌手'; $foe['type'] = 1;
$foe['hp'] = $foe['mhp'] = 2000; $foe['wep_kind'] = 'K'; $foe['wep_skill'] = 800; $foe['hitrate'] = 100;
$foe['ex_keys'] = array('r'); $foe['skill_c12_swell'] = 2;
$db->players[500] = $bp; $db->players[501] = $foe;
flash_skills_battle_begin($bp, $foe);
ft_assert(!empty($foe['flash_tickled']) && empty($bp['clbpara']['flash_jojo']['tickle_armed']), 'battle begin transfers tickle debuff to enemy');
\revattr\get_hit_time_rev($foe, $bp, 0);
ft_assert($foe['hitrate_max_times'] === 4 && \revcombat\attack_check_can_loop($foe, $bp, 0) === 0, 'tickle reduces enemy max combo hits by 2 and blocks extra loop attacks');

// 护主免死：抵御1次常规致死后退场，不拦截 gg_flag 直死抹杀
$bp['hp'] = 0;
ft_assert(flash_jojo_lethal_guard($bp) === true && $bp['hp'] === 1 && $bp['clbpara']['flash_jojo']['state'] === 'resting', 'Jojo lethal guard saves player at 1 HP once and enters resting state');
$bp['hp'] = 0;
ft_assert(flash_jojo_lethal_guard($bp) === false && $bp['hp'] === 0, 'resting Jojo never triggers lethal guard a second time');
$bp['clbpara']['flash_jojo']['state'] = 'active'; $bp['hp'] = 0; $bp['gg_flag'] = 39;
ft_assert(flash_jojo_lethal_guard($bp) === false, 'Jojo lethal guard never blocks gg_flag weapon backlash/execution');
unset($bp['gg_flag']);

// 闪回书签（9342）：记录底线与异常快照，禁区回退无月之影，不回滚金钱或重伤
$arealist = range(0, 34); $areanum = 0; $hack = 0;
$bp['hp'] = 300; $bp['sp'] = 280; $bp['pls'] = 12; $bp['inf'] = 'b'; $bp['money'] = 888;
$nonce = (string)$bp['clbpara']['flskill_nonce'];
flash_skill_command($bp, 'flskill_mark', array('flskill_nonce' => $nonce));
ft_assert($bp['clbpara']['flash_bm']['mark']['pls'] === 12 && $bp['clbpara']['flash_bm']['marks_left'] === 1, 'bookmark placed at safe normal area');
$bp['pls'] = 20; $bp['hp'] = 50; $bp['sp'] = 20; $bp['inf'] = 'bpu'; $bp['money'] = 100; $bp['rage'] = 40;
$areanum = 15; // 令 pls=12 成为禁区，验证回退 pls=0
$nonce = (string)$bp['clbpara']['flskill_nonce'];
flash_skill_command($bp, 'flskill_jump', array('flskill_nonce' => $nonce));
ft_assert($bp['pls'] === 0 && $bp['hp'] === 220 && $bp['sp'] === 255 && $bp['inf'] === 'b' && $bp['money'] === 100 && $bp['rage'] === 10, 'bookmark jump falls back to pls=0 when banned, restores floors, strips only new inf, and never rolls back money');

// 哑火的奇怪按钮（9344）：三次按完自动散架且不致死
$bp['hp'] = 10; $bp['sp'] = 200;
for ($use_i = 0; $use_i < 3; $use_i++) {
    $handled = flash_toy_button_use(6, $bp);
    ft_assert($handled === true && $bp['hp'] >= 1, 'toy button press '.($use_i + 1).' is non-lethal');
}
ft_assert((int)$bp['itms6'] === 0 && $bp['itm6'] === '', 'toy button breaks cleanly after 3 uses');

echo 'FLASH: '.$ft_count." assertions passed.\n";
