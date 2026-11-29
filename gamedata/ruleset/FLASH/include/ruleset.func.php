<?php
if (!defined('IN_GAME')) exit('Access Denied');
require_once __DIR__.'/flash.content.php';
require_once __DIR__.'/flash.world.php';
require_once __DIR__.'/flash.state.php';
require_once __DIR__.'/flash.combat.php';
require_once __DIR__.'/flash.actions.php';
require_once __DIR__.'/flash.native.php';
require_once __DIR__.'/flash.ui.php';

function ruleset_legacy_bot_allowed_hook() { return false; }
function ruleset_should_auto_gameover($alive, $context = '') { return false; }
// FLASH 账户切糕、胜场、专属成就与头衔由 flash_award_account() 原子结算，跳过公共积分重复计算。
function ruleset_set_credits_hook() { return true; }
function ruleset_end_achievement_hook($owner, $winmode, $p) { return true; }

function ruleset_format_news_hook($news, $time, $a, $b, $c, $d, $e) {
    $ends = array(
        'end1' => '幻境与旅人一起，爆发四散。',
        'end3' => '门在身后合拢。新的一天开始了。',
        'end5' => '人流中，一个装扮成猫娘的身影与你擦肩而过。',
        'end6' => '单人脱离缝隙合拢，那只牵着衣角的小手留在了门内。',
        'end7' => '舞台布景轰然倒塌，旅人从剧本之外走了出去。',
    );
    return isset($ends[$news]) ? '<li>'.date('H:i:s', (int)$time).'，<span class="yellow">FLASH · '.$ends[$news].'</span></li>' : null;
}

function ruleset_round_init_hook($mode) {
    global $gamevars, $starttime, $now, $areanum, $weather;
    if (!(($mode & 4) || empty($gamevars['flash']))) return;
    require_once GAME_ROOT.'include/game.func.php';
    require_once GAME_ROOT.'include/game/quest.func.php';
    $gamevars['flash'] = flash_room($starttime ?: $now);
    $areanum = 0;
    flash_sync_arealist();
    $weather = 0;
    $empty = null;
    flash_world_reset($empty, true);
    flash_shop_reset();
    save_gameinfo();
}

function ruleset_round_clock_hook() {
    global $gamevars, $gamestate, $now;
    if (empty($gamevars['flash']) || $gamestate < 20 || !flash_lock()) return true;
    require_once GAME_ROOT.'include/game.func.php';
    require_once GAME_ROOT.'include/game/quest.func.php';
    $p = flash_read_player();
    if ($p) {
        flash_tick($p);
        if (!empty($p['clbpara']['flash']['result'])) flash_settle($p);
        else player_save($p);
    } elseif ($now >= $gamevars['flash']['start'] + flash_cfg('seconds')) {
        gameover($now, 'end4');
    }
    return true;
}

function ruleset_command_request_begin_hook() { return flash_lock(); }
function ruleset_valid_page_hook() { flash_http('join'); return true; }
function ruleset_game_page_hook() { flash_http('game'); return true; }
function ruleset_command_page_hook() { flash_http('command'); return true; }
function ruleset_ending_page_hook() { flash_http('end'); return true; }

function flash_read_player() {
    global $db, $tablepre;
    $q = $db->query("SELECT * FROM {$tablepre}players WHERE type=0");
    $p = $db->fetch_array($q);
    if ($p) {
        $p['clbpara'] = get_clbpara($p['clbpara']);
        $p['pls'] = (int)$p['pls'];
        $p['type'] = (int)$p['type'];
        $p['pid'] = (int)$p['pid'];
    }
    return $p;
}

function flash_authorized() {
    global $udata, $cuser, $cpass;
    if (empty($udata) || empty($cuser) || empty($cpass) || $udata['username'] !== $cuser || !hash_equals((string)$udata['password'], (string)$cpass) || $udata['groupid'] <= 0) {
        throw new RuntimeException('请先登录再进入闪回。');
    }
    return $udata;
}

function flash_join_token($user) {
    return hash_hmac('sha256', 'FLASH:'.$GLOBALS['groomid'].':'.$GLOBALS['gamevars']['flash']['start'].':'.$user['username'], (string)$user['password']);
}

function flash_join($user, $kind, $club = 0) {
    global $gamevars, $gamestate, $now, $db, $tablepre, $validnum, $alivenum;
    if ($gamestate < 20 || $now >= $gamevars['flash']['start'] + flash_cfg('seconds')) {
        throw new RuntimeException('请等待下一次醒来。');
    }
    if (flash_read_player()) throw new RuntimeException('这是单人旅程，本局已经有人醒来了。');
    if (!in_array($kind, array('WP', 'WK', 'WG', 'WC', 'WD', 'WF'), true)) {
        throw new RuntimeException('请选择一种起始武器。');
    }
    require_once GAME_ROOT.'include/game/clubslct.func.php';
    $allowed_clubs = array_merge(array(0), valid_getclublist_t1($user), valid_getclublist_t2($user));
    $club = (int)$club;
    if (!in_array($club, array_map('intval', $allowed_clubs), true)) {
        throw new RuntimeException('所选内定称号不可用。');
    }

    $gd = in_array($user['gender'] ?? '', array('m', 'f'), true) ? $user['gender'] : 'm';
    $nick = isset($user['nick']) && is_numeric($user['nick']) ? (int)$user['nick'] : 0;
    $p = create_dummy_playerdata();
    $p = array_merge($p, array(
        'name' => $user['username'], 'pass' => $user['password'], 'type' => 0, 'gd' => $gd,
        'icon' => $user['icon'] ?? 0, 'nick' => $nick, 'sNo' => 1, 'validtime' => $now, 'endtime' => $now,
        'pls' => 0, 'pgroup' => 0, 'money' => 300, 'pose' => 1, 'tactic' => 2, 'club' => 0, 'itmnumlimit' => 6,
    ));
    $p['clbpara'] = array(
        'flash' => flash_state(), 'skill' => array(), 'skillpara' => array(),
        'bgmbook' => array(), 'valid_bgmbook' => $GLOBALS['regular_bgm'] ?? array(), 'BGMBrand' => '',
        'randver1' => mt_rand(1, 128), 'randver2' => mt_rand(1, 256), 'randver3' => mt_rand(1, 1024),
        'charge1' => 0, 'charge2' => 0, 'charge3' => 0, 'charge4' => 0,
    );
    foreach (flash_baseline($p) as $key => $value) $p[$key] = $value;
    $p['hp'] = $p['mhp'];
    $p['sp'] = $p['msp'];
    quest_init_state($p['clbpara']);

    $wep_names = array('WP' => '木棍', 'WK' => '短刀', 'WG' => '手枪', 'WC' => '飞镖', 'WD' => '爆破包', 'WF' => '音叉');
    flash_set_equipment($p, 'wep', flash_item('醒来时攥着的'.$wep_names[$kind], $kind, 80, 200));
    flash_set_equipment($p, 'wep2', flash_item('拳头', 'WN', 0, '∞'));
    flash_set_equipment($p, 'arb', flash_item($gd === 'f' ? '女生校服' : '男生校服', 'DB', 30, 100));
    flash_starting_supplies($p);
    flash_set_item($p, 3, flash_item('混沌人肉探雷车', 'Y', 1, 1));
    flash_set_item($p, 4, flash_item('万能药', 'Ca', 1, 3));
    if ($club > 0) {
        $old_gclub = $GLOBALS['club'] ?? 0;
        $GLOBALS['club'] = 0;
        changeclub($club, $p);
        $GLOBALS['club'] = $old_gclub;
        updateskill($p);
    }
    flash_update_quests($p);
    $row = player_format_with_db_structure($p);
    unset($row['pid']);
    $db->array_insert($tablepre.'players', $row);
    $p['pid'] = (int)$db->insert_id();
    $gamevars['flash']['owner'] = $p['pid'];
    $validnum = $alivenum = 1;
    save_gameinfo();
    $scene = $p['clbpara']['flash']['scene'];
    flash_story($p, $scene['title'], $scene['text']);
    return $p;
}

function flash_validate_command($p, $post) {
    foreach (array('command', 'flash_csrf', 'flash_rev') as $key) {
        if (!isset($post[$key]) || !is_string($post[$key])) throw new RuntimeException('请刷新页面后重新操作。');
    }
    if (!hash_equals($p['clbpara']['flash']['csrf'], $post['flash_csrf'])) {
        throw new RuntimeException('请从当前游戏页面操作。');
    }
    if (!ctype_digit($post['flash_rev']) || (int)$post['flash_rev'] !== $p['clbpara']['flash']['revision']) {
        throw new RuntimeException('刚才的操作已经处理，界面已更新。');
    }
    foreach (array('arg', 'extra') as $key) {
        if (isset($post[$key]) && (!is_string($post[$key]) || strlen($post[$key]) > 80)) {
            throw new RuntimeException('行动参数无效。');
        }
    }
    $req_mode = (string)($post['mode'] ?? 'command');
    if ($post['command'] === 'menu' && $req_mode === 'command') return array('status', '', '');
    if ($post['command'] === 'flash_status') return array('status', '', '');
    if ($req_mode === 'command') {
        if ($post['command'] === 'changewep') return array('swap', '', '');
        if ($post['command'] === 'move') return array('move', (string)flash_native_int($post, 'moveto', 0, 34), '');
        if ($post['command'] === 'search') return array('explore', '1', '');
        if (preg_match('/^off(wep|arb|arh|ara|arf|art)$/D', $post['command'], $m)) return array('unequip', $m[1], '');
        if (preg_match('/^itm([0-6])$/D', $post['command'], $m)) return array('use', $m[1], '');
        if (preg_match('/^drop(?:itm)?([0-6])$/D', $post['command'], $m)) return array('drop', $m[1], '');
    }
    if (strpos($post['command'], 'flash_') !== 0) return array('native', $post, '');
    if (!preg_match('/^flash_([a-z_]+)$/D', $post['command'], $m)) {
        throw new RuntimeException('请使用闪回的行动选项。');
    }
    $action = $m[1];
    $arg = $post['arg'] ?? '';
    if (in_array($action, array('move', 'rush', 'use', 'feed', 'drop', 'parcel'), true) && !ctype_digit($arg)) {
        throw new RuntimeException('行动对象无效。');
    }
    return array($action, $arg, $post['extra'] ?? '');
}

function flash_http($kind) {
    global $now, $gamevars, $gamestate, $log, $pdata, $mode, $cmd, $main, $flash_cmd_template, $flash_cmd_vars, $opendialog;
    require_once GAME_ROOT.'include/game.func.php';
    require_once GAME_ROOT.'include/game/quest.func.php';
    $p = null;
    $error = '';
    $user = null;
    $log = '';
    $cmd = '';
    $main = '';
    $mode = 'command';
    $flash_cmd_template = '';
    $flash_cmd_vars = array();
    $opendialog = '';
    try {
        $user = flash_authorized();
        if (!flash_lock()) throw new RuntimeException('这一次闪回尚未结束，请稍后重试。');
        if (empty($gamevars['flash'])) throw new RuntimeException('房间正在准备，请稍后再来。');
        $p = flash_read_player();
        if ($p && $p['name'] !== $user['username']) {
            $p = null;
            throw new RuntimeException('这是一段属于另一位旅人的单人旅程。请从大厅另开一间 FLASH。');
        }
        if ($p) {
            $pdata = &$p;
            flash_tick($p);
        }
        if ($kind === 'join' && !$p && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!is_string($_POST['flash_csrf'] ?? null) || !hash_equals(flash_join_token($user), $_POST['flash_csrf'])) {
                throw new RuntimeException('请刷新开局页面后重试。');
            }
            $weapon = $_POST['weapon'] ?? '';
            $club = $_POST['club'] ?? '0';
            if (!is_string($weapon) || !is_scalar($club)) throw new RuntimeException('开局选项无效。');
            $p = flash_join($user, $weapon, (int)$club);
            $pdata = &$p;
        }
        if ($p && $kind === 'command') {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') throw new RuntimeException('请通过行动按钮提交。');
            list($action, $arg, $extra) = flash_validate_command($p, $_POST);
            if ($action !== 'status') {
                $p['clbpara']['flash']['revision']++;
                $p['clbpara']['flash']['clicks']++;
                $p['clbpara']['flash']['stage_clicks']++;
                flash_action($p, $action, $arg, $extra);
            }
        }
        if ($p) flash_settle($p);
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
        if ($p) flash_settle($p);
    }
    if ($p && $log !== '') {
        $p['clbpara']['flash']['last_log'] = $log;
        player_save($p);
    }
    if ($p && $log === '') {
        $log = $p['clbpara']['flash']['last_log'] ?? '';
        if ($log === '') {
            $scene = $p['clbpara']['flash']['scene'];
            flash_story($p, $scene['title'], $scene['text']);
        }
    }
    if ($error !== '') $log .= '<span class="yellow" role="alert">'.flash_html($error).'</span><br>';
    if ($kind === 'command') {
        if (ob_get_level()) ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($p ? flash_game_view($p, true) : array('url' => 'valid.php'), JSON_UNESCAPED_UNICODE);
        return;
    }
    if ($kind === 'end' && $p && !empty($p['clbpara']['flash']['result'])) {
        list($etitle, $etext) = flash_ending_copy($p);
        $extras = '';
        if (!in_array($p['clbpara']['flash']['result'], array('lost', 'escape_bad'), true)) {
            foreach (flash_ending_extras($p) as $k => $v) {
                $extras .= '<p><strong class="yellow">'.flash_html($k).'</strong>：'.flash_html($v).'</p>';
            }
        }
        if (ob_get_level()) ob_clean();
        header('Cache-Control: no-store');
        extract($GLOBALS, EXTR_SKIP);
        $flash_body = '<h2>'.flash_html($etitle).'</h2><p>'.flash_html($etext).'</p>'.$extras.'<p><a href="index.php">返回常磐大厅</a></p>';
        include template('flash');
        return;
    }
    if (ob_get_level()) ob_clean();
    header('Cache-Control: no-store');
    if ($p) echo flash_game_view($p);
    else {
        extract($GLOBALS, EXTR_SKIP);
        $flash_body = flash_join_panel($user, $error);
        include template('flash');
    }
}
