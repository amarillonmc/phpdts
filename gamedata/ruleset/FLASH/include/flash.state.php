<?php
if (!defined('IN_GAME')) exit('Access Denied');

function flash_state() {
    return array(
        'csrf' => bin2hex(random_bytes(24)),
        'revision' => 0,
        'deaths' => 0,
        'pending' => false,
        'result' => '',
        'reason' => '',
        'finished' => 0,
        'jojo_deaths' => 0,
        'jojo_missing' => false,
        'fed' => 0,
        'food_buff' => 0,
        'stance' => 'attack',
        'target' => 0,
        'snare' => 0,
        'gate_opened' => false,
        'scouted' => array(),
        'parcel' => array(),
        'death_places' => array(),
        'events' => array(),
        'erosion' => 0,
        'eroded_actions' => 0,
        'path' => false,
        'clues' => array(),
        'actions' => 0,
        'clicks' => 0,
        'stage_clicks' => 0,
        'stage_max' => 0,
        'last_place' => 0,
        'idle_at' => $GLOBALS['now'],
        'scene' => array(
            'title' => '大人同盟探险队',
            'text' => '你在无月之影醒来，却记不起自己的名字。猫耳少女蹲在身旁，始终没有放开你的衣角。「乔乔是大人同盟探险队的乔乔的说！不记得名字的话，就先叫旅人酱的说。醒了的话，就是同伴了的说！」',
        ),
    );
}

function flash_stats() {
    return array('mhp', 'msp', 'att', 'def', 'lvl', 'exp', 'wp', 'wk', 'wg', 'wc', 'wd', 'wf', 'skills', 'skillpoint', 'ss', 'mss');
}

function flash_limit_stats(&$p) {
    $p['lvl'] = min(255, max(0, (int)$p['lvl']));
    foreach (array('exp', 'skillpoint', 'skills', 'wp', 'wk', 'wg', 'wc', 'wd', 'wf', 'ss', 'mss') as $key) {
        if (isset($p[$key])) $p[$key] = min(65535, max(0, (int)$p[$key]));
    }
}

function flash_baseline($p) {
    $wear = (int)($p['clbpara']['flash']['erosion'] ?? 0);
    return array(
        'mhp' => max(20, $GLOBALS['hplimit'] - $wear),
        'msp' => max(60, $GLOBALS['splimit'] - $wear),
        'att' => 100, 'def' => 100, 'lvl' => 1, 'exp' => 0,
        'wp' => 50, 'wk' => 50, 'wg' => 50, 'wc' => 50, 'wd' => 50, 'wf' => 50,
        'skills' => 0, 'skillpoint' => 0, 'ss' => 30, 'mss' => 30,
    );
}

function flash_snapshot($p) {
    $out = array(
        'stats' => array_intersect_key($p, array_flip(flash_stats())),
        'club' => (int)($p['club'] ?? 0),
        'equipment' => array(),
        'bag' => array(),
        'skill' => $p['clbpara']['skill'] ?? array(),
        'skillpara' => $p['clbpara']['skillpara'] ?? array(),
    );
    foreach (get_equip_list() as $slot) $out['equipment'][$slot] = flash_equipment($p, $slot);
    for ($i = 0; $i <= 6; $i++) {
        if (!empty($p['itms'.$i])) $out['bag'][] = flash_item_at($p, $i);
    }
    return $out;
}

function flash_mark(&$p, $qid, $reason = '') {
    quest_init_state($p['clbpara']);
    if (isset($p['clbpara']['quest']['completed'][$qid])) return false;
    $p['clbpara']['quest']['active'][$qid] = array('start' => $GLOBALS['now']);
    quest_complete($qid, $p, $reason);
    return true;
}

function flash_report(&$p, $key, $text = '') {
    if (flash_mark($p, 'FL_report_'.$key, $text ?: flash_report_text($key))) {
        flash_say('死亡报告册自动记下了新的一页。');
    }
}

function flash_stage(&$p) {
    $s = &$p['clbpara']['flash'];
    $s['stage_max'] = max($s['stage_max'], $s['stage_clicks']);
    $s['stage_clicks'] = 0;
}

function flash_die(&$p, $reason, $enemy = null, $state = 10) {
    $s = &$p['clbpara']['flash'];
    if (!empty($s['result']) || !empty($s['pending'])) return;
    if ($GLOBALS['now'] >= $GLOBALS['gamevars']['flash']['start'] + flash_cfg('seconds')) {
        flash_finish($p, 'lost', 'timeout');
        return;
    }
    $s['last_place'] = (int)$p['pls'];
    $s['death_places'][$p['pls']] = ($s['death_places'][$p['pls']] ?? 0) + 1;
    $s['deaths']++;
    $s['events']['first_step'] = true;
    $step = flash_cfg('ban_steps')[$s['deaths'] - 1];
    $GLOBALS['areanum'] = min(count($GLOBALS['gamevars']['flash']['order']), $GLOBALS['areanum'] + $step);
    $s['deaths_log'][$s['deaths']] = array('time' => $GLOBALS['now'], 'place' => $p['pls'], 'reason' => $reason, 'text' => flash_revival_text($s['deaths']));
    $p['hp'] = 0;
    $p['state'] = $state;
    $p['endtime'] = $p['deathtime'] = $GLOBALS['now'];
    $p['action'] = '';
    $p['bid'] = $enemy ? (int)$enemy['pid'] : 0;
    if ($s['deaths'] > flash_cfg('revivals')) {
        flash_finish($p, 'lost', 'deaths');
        return;
    }
    flash_report($p, 'first');
    $ename = (string)($enemy['name'] ?? $reason);
    if (strpos($ename, 'HOROU') !== false || $state === 29) flash_report($p, 'horou');
    elseif (strpos($ename, 'ORIHIME') !== false) flash_report($p, 'orihime');
    elseif (strpos($ename, 'SAYA') !== false) flash_report($p, 'saya');
    elseif (strpos($ename, '无面黑袍剪影') !== false) flash_report($p, 'final');
    elseif (strpos($reason, '按钮') !== false) flash_report($p, 'button');

    $s['loss'] = flash_snapshot($p);
    $s['pending'] = true;
    $s['path'] = false;
    flash_stage($p);
    flash_say('你死了。死因：'.$reason.'。点击「继续复活」后，才能再次醒来。');
}

function flash_revive(&$p) {
    $s = &$p['clbpara']['flash'];
    if ($s['result'] || !$s['pending'] || $p['hp'] > 0) throw new RuntimeException('现在没有等待继续的复活。');
    $p['hp'] = 1;
    $p['sp'] = 0;
    $p['pls'] = 0;
    $p['pgroup'] = 0;
    $p['inf'] = '';
    $p['state'] = 0;
    $p['action'] = '';
    $p['bid'] = 0;
    flash_set_item($p, 0);
    flash_world_reset($p);
    $step = flash_cfg('ban_steps')[$s['deaths'] - 1];
    flash_story($p, '第 '.$s['deaths'].' 次醒来 · +'.$step.' 片崩坏（当前物资档位 '.flash_tier($p).' 禁）', flash_revival_text($s['deaths']));
}

function flash_keep(&$p, $choice) {
    $s = &$p['clbpara']['flash'];
    if (!$s['pending'] || $p['hp'] <= 0 || !in_array($choice, array('weapon', 'armor', 'stats'), true)) {
        throw new RuntimeException('请先继续复活，再选择这一次要带回的东西。');
    }
    $old = $s['loss'];
    $lost = array('stats' => array(), 'equipment' => array(), 'bag' => array(), 'skill' => array(), 'skillpara' => array());
    $base = flash_baseline($p);
    if ($choice !== 'stats') {
        foreach ($base as $key => $value) {
            $lost['stats'][$key] = max(0, ($old['stats'][$key] ?? $value) - $value);
            $p[$key] = $value;
        }
        $lost['skill'] = $old['skill'];
        $lost['skillpara'] = $old['skillpara'];
        $p['clbpara']['skill'] = array();
        $p['clbpara']['skillpara'] = array();
        if (!empty($p['club'])) {
            require_once GAME_ROOT.'include/game/clubslct.func.php';
            changeclub((int)$p['club'], $p);
            updateskill($p);
        }
    }
    $uniform = ($p['gd'] ?? 'm') === 'f' ? '女生校服' : '男生校服';
    foreach ($old['equipment'] as $slot => $item) {
        $keep = (strpos($slot, 'wep') === 0 ? $choice === 'weapon' : $choice === 'armor');
        if (!$keep) {
            if (!empty($item['itms']) && ($item['itmk'] !== 'WN') && !in_array($item['itm'], array('男生校服', '女生校服'), true)) {
                $lost['equipment'][$slot] = $item;
            }
            if (strpos($slot, 'wep') === 0) {
                flash_set_equipment($p, $slot, flash_item('拳头', 'WN', 0, '∞'));
            } elseif ($slot === 'arb') {
                flash_set_equipment($p, 'arb', flash_item($uniform, 'DB', 30, 100));
            } else {
                flash_set_equipment($p, $slot, array());
            }
        }
    }
    for ($i = 0; $i <= 6; $i++) flash_set_item($p, $i);
    $slot = 1;
    foreach ($old['bag'] as $item) {
        if (empty($item['itms'])) continue;
        // 关键通关与任务凭证直接留在口袋或原样进包裹，绝不丢失。
        $is_key = in_array($item['itm'], array('挑战者之印', '挑战者之印Ⅱ', '社员专用的ID卡', '游戏解除钥匙', '『C.H.A.O.S』', '『T.E.R.R.A』', '『A.Q.U.A』', '『V.E.N.T.U.S』', '『G.A.M.E.O.V.E.R』', '奇怪的按钮', '【E.S.C.A.P.E】'), true);
        $category = strpos($item['itmk'], 'W') === 0 ? 'weapon' : (preg_match('/^[DA]/', $item['itmk']) ? 'armor' : '');
        if (($is_key || ($category !== '' && $category === $choice)) && $slot <= 6) {
            flash_set_item($p, $slot++, $item);
        } elseif (!in_array($item['itm'], array('面包', '矿泉水'), true)) {
            $lost['bag'][] = $item;
        }
    }
    $has_loss = !empty($lost['equipment']) || !empty($lost['bag']) || array_sum($lost['stats']) > 0;
    if ($has_loss) {
        $qid = 'FL_recover_'.$s['deaths'];
        $p['clbpara']['quest']['active'][$qid] = array(
            'accepted' => true,
            'progress' => 0,
            'loss' => $lost,
            'death' => $s['deaths'],
            'need' => 2 + (int)floor($s['deaths'] / 2),
        );
    }
    unset($s['loss']);
    $s['pending'] = false;
    $p['hp'] = $p['mhp'];
    $p['sp'] = $p['msp'];
    $p['rage'] = 0;
    $p['money'] = max(100, (int)floor($p['money'] * .5));
    $p['action'] = '';
    $p['bid'] = 0;
    flash_starting_supplies($p);
    $s['idle_at'] = $GLOBALS['now'];
    flash_update_quests($p);
    flash_say('你把选中的东西攥在手里。其余遗落的装备与物资，完成几次探索或战斗后可向搬运工原样取回。');
}

function flash_starting_supplies(&$p) {
    flash_parcel_add($p, array(
        flash_item('面包', 'HH', 120, 15),
        flash_item('矿泉水', 'HS', 140, 15),
    ));
}

function flash_ready($p) {
    return !empty($p['clbpara']['flash']) && empty($p['clbpara']['flash']['result']) && empty($p['clbpara']['flash']['pending']);
}

function flash_finish(&$p, $result, $reason = '') {
    $s = &$p['clbpara']['flash'];
    if ($s['result']) return;
    $s['result'] = $result;
    $s['reason'] = $reason;
    $s['finished'] = $GLOBALS['now'];
    $s['pending'] = false;
    $s['target'] = 0;
    unset($s['reset_world']);
    $is_bad = in_array($result, array('lost', 'escape_bad'), true);
    $p['hp'] = $is_bad ? 0 : max(1, $p['hp']);
    $p['state'] = $result === 'escape_bad' ? 39 : ($result === 'lost' ? max(10, $p['state']) : 6);
    $p['endtime'] = $GLOBALS['now'];
    $p['action'] = '';
    if (!$is_bad) $p['bid'] = 0;
    flash_stage($p);
    list($title, $text) = flash_ending_copy($p);
    flash_story($p, $title, $text);
    if (!$is_bad) {
        foreach (flash_ending_extras($p) as $etitle => $etext) {
            flash_say($etitle.'：'.$etext);
        }
    }
}

function flash_award_account($p) {
    global $db, $gtablepre, $gamevars;
    if (!empty($gamevars['flash']['account_settled'])) return;
    $s = $p['clbpara']['flash'] ?? array();
    $res = $s['result'] ?? '';
    if ($res === '') return;
    $gamevars['flash']['account_settled'] = 1;
    save_gameinfo();

    $username = (string)($p['name'] ?? '');
    if ($username === '') return;
    $who = "X'".bin2hex($username)."'";
    $won = in_array($res, array('normal', 'true', 'easter'), true);
    $win_credits = $won ? (int)(flash_cfg('credits_win')[$res] ?? 0) : 0;

    for ($retry = 0; $retry < 6; $retry++) {
        $q = $db->query("SELECT credits, credits2, validgames, wingames, achrev, nicksrev FROM {$gtablepre}users WHERE username={$who}");
        $u = $db->fetch_array($q);
        if (!$u) return;
        $raw_ach = (string)($u['achrev'] ?? '');
        $raw_nicks = (string)($u['nicksrev'] ?? '');
        $ach = json_decode($raw_ach, true);
        if (!is_array($ach)) $ach = array();
        $titles = json_decode($raw_nicks, true);
        if (!is_array($titles) || empty($titles['nicks']) || !is_array($titles['nicks'])) $titles = array('nicks' => array(0));

        $bonus_c1 = 0;
        $bonus_c2 = $win_credits;
        $unlock_ach = array();
        if ($res === 'normal') $unlock_ach[] = 658;
        elseif ($res === 'true') { $unlock_ach[] = 658; $unlock_ach[] = 659; }
        elseif ($res === 'easter') $unlock_ach[] = 660;

        $meta = array(
            658 => array('c1' => 100, 'c2' => 30, 'titles' => array(9341)),
            659 => array('c1' => 300, 'c2' => 80, 'titles' => array(9342, 9343)),
            660 => array('c1' => 200, 'c2' => 77, 'titles' => array(9344)),
        );
        foreach ($unlock_ach as $aid) {
            $ach[$aid]['v'] = (int)($ach[$aid]['v'] ?? 0) + 1;
            if (empty($ach[$aid]['l']) || (int)$ach[$aid]['l'] < 1) {
                $ach[$aid]['l'] = 1;
                $bonus_c1 += $meta[$aid]['c1'];
                $bonus_c2 += $meta[$aid]['c2'];
            }
            foreach ($meta[$aid]['titles'] as $tid) {
                if (!in_array($tid, $titles['nicks'])) $titles['nicks'][] = $tid;
            }
        }
        $ach_hex = "X'".bin2hex(json_encode($ach, JSON_UNESCAPED_UNICODE))."'";
        $nicks_hex = "X'".bin2hex(json_encode($titles, JSON_UNESCAPED_UNICODE))."'";
        $win_inc = $won ? 1 : 0;
        $db->query("UPDATE {$gtablepre}users
            SET credits = credits + {$bonus_c1},
                credits2 = credits2 + {$bonus_c2},
                validgames = validgames + 1,
                wingames = wingames + {$win_inc},
                achrev = {$ach_hex},
                nicksrev = {$nicks_hex}
            WHERE username={$who}
              AND BINARY COALESCE(achrev,'')=X'".bin2hex($raw_ach)."'
              AND BINARY COALESCE(nicksrev,'')=X'".bin2hex($raw_nicks)."'");
        if ($db->affected_rows()) return;
    }
}

function flash_tick(&$p) {
    flash_sync_arealist();
    if (empty($p['clbpara']['flash']['result']) && $GLOBALS['now'] >= $GLOBALS['gamevars']['flash']['start'] + flash_cfg('seconds')) {
        flash_finish($p, 'lost', 'timeout');
    }
    if (!empty($p['clbpara']['flash']['reset_world'])) flash_world_reset($p);
    $s = &$p['clbpara']['flash'];
    if (!isset($s['idle_at']) || !flash_ready($p) || $p['hp'] <= 0) {
        $s['idle_at'] = $GLOBALS['now'];
    } else {
        $ticks = (int)floor(max(0, $GLOBALS['now'] - $s['idle_at']) / flash_cfg('idle_seconds'));
        if ($ticks) {
            $p['hp'] = min($p['mhp'], $p['hp'] + $ticks * flash_cfg('idle_hp'));
            $p['sp'] = min($p['msp'], $p['sp'] + $ticks * flash_cfg('idle_sp'));
            $s['idle_at'] += $ticks * flash_cfg('idle_seconds');
        }
    }
    flash_update_quests($p);
}

function flash_settle(&$p) {
    global $gamestate;
    flash_tick($p);
    flash_limit_stats($p);
    player_save($p);
    save_gameinfo();
    if (!empty($p['clbpara']['flash']['result'])) {
        flash_award_account($p);
        if ($gamestate >= 10 && function_exists('gameover')) {
            $result = $p['clbpara']['flash']['result'];
            $news_map = array('lost' => 'end1', 'escape_bad' => 'end6', 'normal' => 'end3', 'true' => 'end5', 'easter' => 'end7');
            $winner = in_array($result, array('lost', 'escape_bad'), true) ? '' : $p['name'];
            gameover($GLOBALS['now'], $news_map[$result] ?? 'end3', $winner);
        }
    }
}

function flash_pay(&$p, $cost) {
    if ($p['sp'] < $cost) throw new RuntimeException('体力不足。稍候恢复，或使用补给再出发。');
    $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
    $p['sp'] -= $cost;
    $p['clbpara']['flash']['actions'] += max(1, (int)round($cost / 15));
}

function flash_erosion(&$p, $search = false) {
    $s = &$p['clbpara']['flash'];
    if (!in_array((int)$p['pls'], flash_closed(), true)) return;
    $p['hp'] -= max(1, (int)ceil($p['hp'] * flash_cfg('erosion_hp')));
    $s['erosion'] += flash_cfg('erosion_max');
    $s['eroded_actions']++;
    $p['mhp'] = max(20, $p['mhp'] - flash_cfg('erosion_max'));
    $p['msp'] = max(60, $p['msp'] - flash_cfg('erosion_max'));
    $p['hp'] = min($p['hp'], $p['mhp']);
    $p['sp'] = min($p['sp'], $p['msp']);
    if ($s['eroded_actions'] >= 3) {
        $inf = $s['eroded_actions'] % 2 ? 'u' : 'w';
        if (strpos($p['inf'], $inf) === false) $p['inf'] .= $inf;
    }
    flash_say('空白掠过皮肤。你失去了一些生命，命体上限各减少 2；回溯也填不回这一小块缺口。');
    if ($search) {
        $s['clues'][$p['pls']] = min(flash_cfg('clue_searches'), ($s['clues'][$p['pls']] ?? 0) + 1);
        $clue = '被擦掉一半的街道上躺着一张学生证。照片中的人你不认识，背面的折痕却像自己的指印。乔乔没有跟进来，只在外面喊：「别看太久的说！那里的东西会记住你的说！」';
        if ($s['clues'][$p['pls']] === flash_cfg('clue_searches') && flash_mark($p, 'FL_clue_'.$p['pls'], $clue)) {
            flash_story($p, '空白里的学生证', $clue);
        }
    }
    if ($p['hp'] <= 0) flash_die($p, '崩坏侵蚀');
}

function flash_progress_recovery(&$p, $count = 1) {
    quest_init_state($p['clbpara']);
    foreach ($p['clbpara']['quest']['active'] as $qid => &$q) {
        if (strpos($qid, 'FL_recover_') === 0 && !empty($q['accepted'])) {
            $q['progress'] = min($q['need'], ($q['progress'] ?? 0) + $count);
        }
    }
    unset($q);
}
