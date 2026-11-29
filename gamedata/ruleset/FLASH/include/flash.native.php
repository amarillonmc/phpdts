<?php
if (!defined('IN_GAME')) exit('Access Denied');

function flash_native_int($post, $key, $min, $max, $default = null) {
    $value = $post[$key] ?? $default;
    if (is_int($value)) $value = (string)$value;
    if (!is_string($value) || !ctype_digit($value) || strlen($value) > 10 || (int)$value < $min || (int)$value > $max) {
        throw new RuntimeException('请选择有效的操作参数。');
    }
    return (int)$value;
}

function flash_stamp_route_keys(&$p) {
    if (($GLOBALS['gamevars']['flash']['route'] ?? '') !== 'hard') return;
    for ($i = 0; $i <= 6; $i++) {
        if (!empty($p['itms'.$i]) && ($p['itm'.$i] ?? '') === '游戏解除钥匙' && strpos((string)$p['itmsk'.$i], 'Z') === false) {
            $p['itmsk'.$i] = 'Zv';
        }
    }
}

function flash_native_command(&$p, $post) {
    global $db, $tablepre, $mode, $cmd, $main, $flash_cmd_template, $flash_cmd_vars, $areanum, $areaadd;
    if (!is_array($post)) throw new RuntimeException('请使用页面上的操作按钮。');
    $command = (string)($post['command'] ?? '');
    $request_mode = (string)($post['mode'] ?? 'command');

    $GLOBALS['pdata'] = &$p;
    foreach ($p as $key => &$value) $GLOBALS[$key] = &$value;
    unset($value);

    require_once GAME_ROOT.'include/game/itemmain.func.php';
    require_once GAME_ROOT.'include/game/special.func.php';
    $mode = 'command';
    $cmd = '';

    // 1. 待拾取物品处理与背包整理/合成（兼容 mode=itemmain 与默认 mode=command 快捷键提交）
    if ($request_mode === 'itemmain'
        || in_array($command, array('itemget', 'itemadd', 'itemmerge', 'itemmove', 'itemmix', 'elementmix'), true)
        || preg_match('/^(drop|swap|split_itm)/', $command)) {
        $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
        if ($command === 'itemget') { itemget($p); return; }
        if ($command === 'itemadd') { itemadd($p); return; }
        if (strpos($command, 'drop') === 0) { itemdrop(substr($command, 4), $p); return; }
        if (strpos($command, 'swap') === 0) { itemdrop(substr($command, 4), $p); itemadd($p); return; }
        if (strpos($command, 'split_itm') === 0) {
            require_once GAME_ROOT.'include/game/elementmix.func.php';
            split_item_to_elements(substr($command, 9));
            return;
        }
        if ($command === 'itemmerge') {
            $m2 = $post['merge2'] ?? '';
            if ($m2 === 'n') { itemadd($p); return; }
            $from = flash_native_int($post, 'merge1', 0, 6);
            $to = flash_native_int($post, 'merge2', 1, 6);
            if (get_itmpara($p['itmpara'.$from]) != get_itmpara($p['itmpara'.$to])) {
                throw new RuntimeException('这两件物品的附加效果不同，不能合并。');
            }
            itemmerge($from, $to);
            if ($from > 0) $flash_cmd_template = 'itemmerge';
            return;
        }
        if ($command === 'itemmove') {
            $from = flash_native_int($post, 'from', 1, 6);
            $to = flash_native_int($post, 'to', 1, 6);
            itemmove($from, $to);
            $flash_cmd_template = 'itemmerge';
            return;
        }
        if ($command === 'itemmix') {
            flash_require_free_hands($p);
            $select = isset($post['itemselect']) ? flash_native_int($post, 'itemselect', 0, 999) : -1;
            if ($select === 999) return;
            $list = array();
            if (isset($post['mixmask'])) {
                $mask = flash_native_int($post, 'mixmask', 0, 63);
                for ($i = 1; $i <= 6; $i++) if ($mask & (1 << ($i - 1))) $list[] = $i;
            } else {
                for ($i = 1; $i <= 6; $i++) {
                    if (isset($post['mitm'.$i]) && flash_native_int($post, 'mitm'.$i, 0, 6) === $i) $list[] = $i;
                }
            }
            require_once GAME_ROOT.'include/game/itemmix.func.php';
            if ($select >= 0) {
                $results = itemmix_get_result($list, $p);
                if (!isset($results[$select])) throw new RuntimeException('素材或合成结果已经改变，请重新选择。');
            }
            itemmix_rev($list, $select >= 0 ? $select : null, $p);
            flash_stamp_route_keys($p);
            if (empty($p['itms0']) && empty($cmd)) $flash_cmd_template = 'itemmix';
            return;
        }
        if ($command === 'elementmix') {
            flash_require_free_hands($p);
            require_once GAME_ROOT.'include/game/elementmix.func.php';
            $emax = !empty($post['change_emax']) ? flash_native_int($post, 'emixitmemax', 1, 100, '100') : 100;
            $emr = !empty($post['change_emr']) ? flash_native_int($post, 'emixitmer', 1, 100, '55') : 55;
            elements_mix_prepare($post['emixlist'] ?? array(), $post['emixnums'] ?? array(), $emax, $emr);
            flash_stamp_route_keys($p);
            return;
        }
        if ($command === 'itemencase') {
            require_once GAME_ROOT.'include/game/itembag.func.php';
            $ilist = array();
            for ($i = 1; $i <= 6; $i++) if (!empty($post['mitm'.$i])) $ilist[] = $i;
            item_encase($ilist);
            return;
        }
        if ($command === 'iteminfo') {
            if (strpos((string)$p['arbsk'], '^') === false || !$p['arbs'] || !$p['arbe']) throw new RuntimeException('请先装备背包。');
            require_once GAME_ROOT.'include/game/itembag.func.php';
            item_info();
            return;
        }
        if (strpos($command, 'usebagitm') === 0) {
            require_once GAME_ROOT.'include/game/itembag.func.php';
            item_out((int)substr($command, 10));
            return;
        }
        if (strpos($command, 'changewep') !== false) {
            change_subwep(2, $p);
            return;
        }
    }

    // 2. 原生战斗与摸尸（revcombat / corpse）
    if ($request_mode === 'revcombat') {
        $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
        require_once GAME_ROOT.'include/game/revbattle.func.php';
        $msg = isset($post['message']) && is_string($post['message']) ? substr($post['message'], 0, 60) : '';
        foreach ($post as $pk => $pv) {
            if (strpos($pk, 'bskill') === 0 && is_scalar($pv)) $GLOBALS[$pk] = $pv;
        }
        if ($command !== 'back' && $command !== 'changewep') {
            if ($p['sp'] < 15) throw new RuntimeException('体力不足，无法继续出击。');
        }
        \revbattle\revbattle_prepare($command, $msg, $p);
        if (flash_ready($p)) {
            if ($p['clbpara']['flash']['snare'] > 0 && $command !== 'changewep') $p['clbpara']['flash']['snare']--;
            flash_after_action($p, 'battle');
        }
        return;
    }
    if ($request_mode === 'corpse') {
        $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
        if ($command === 'fireseed_recruit' && (int)$p['club'] === 22) {
            require_once GAME_ROOT.'include/game/club22.func.php';
            $npc = fetch_playerdata_by_pid((int)$p['bid']);
            if ($npc && $npc['hp'] <= 0) FireseedRecruit($npc);
            $p['action'] = '';
            $p['bid'] = 0;
            return;
        }
        getcorpse($command, $p);
        flash_stamp_route_keys($p);
        return;
    }

    // 3. 多步道具使用（如磨刀石、钉子、毒药、改名、雷达等 mode='item'）
    if ($request_mode === 'item' && preg_match('/^itm([0-6])$/D', $command, $m)) {
        $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
        require_once GAME_ROOT.'include/game/item2.func.php';
        foreach ($post as $pk => $pv) {
            if (is_scalar($pv) && !in_array($pk, array('flash_csrf', 'flash_rev'), true)) $GLOBALS[$pk] = $pv;
        }
        use_func_item($post['usemode'] ?? '', $m[1]);
        return;
    }

    // 4. 记忆视野（smeo）
    if (strpos($command, 'memory') === 0) {
        $smn = (int)substr($command, 6);
        if (!empty($p['clbpara']['smeo'][$smn])) {
            $iid = $p['clbpara']['smeo'][$smn][0];
            $itp = $p['clbpara']['smeo'][$smn][1];
            $is_remote = !empty($p['clbpara']['smeo'][$smn][3]) && $p['clbpara']['smeo'][$smn][3] === 'remote';
            lost_searchmemory($smn, $p);
            if ($itp === 'itm') {
                require_once GAME_ROOT.'include/game/search.func.php';
                focus_item($p, $iid, $is_remote);
            } else {
                $p['action'] = 'focus';
                $p['bid'] = (int)$iid;
                require_once GAME_ROOT.'include/game/revbattle.func.php';
                \revbattle\revbattle_prepare('focus', '', $p);
            }
        }
        return;
    }

    // 5. 面板展开（整理、合成、元素口袋、丢弃、歌唱）
    if ($command === 'itemmain') {
        $panel = (string)($post['itemcmd'] ?? '');
        if (!in_array($panel, array('itemmerge', 'itemmix', 'elementmix', 'itemdrop', 'itemencase', 'itemout'), true)) {
            throw new RuntimeException('请选择有效的包裹操作。');
        }
        if ($panel === 'elementmix' && (int)$p['club'] !== 20) throw new RuntimeException('只有元素大师才能打开元素口袋。');
        if ($panel === 'itemmix' && (int)$p['club'] === 20) $panel = 'elementmix';
        if ($panel === 'elementmix') {
            require_once GAME_ROOT.'include/game/elementmix.calc.php';
            $GLOBALS['emax'] = emix_calc_maxenum();
        }
        $flash_cmd_template = $panel;
        if ($panel === 'itemmix' && isset($post['itemindex']) && is_string($post['itemindex']) && strlen($post['itemindex']) <= 240) {
            $GLOBALS['itemindex'] = flash_html($post['itemindex']);
            $GLOBALS['opendialog'] = 'itemmix_tips';
        }
        return;
    }
    if ($command === 'song') {
        require_once GAME_ROOT.'include/game/song.inc.php';
        $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
        if (isset($post['songkind']) && is_string($post['songkind'])) {
            sing($post['songkind']);
        } elseif (!empty($p['clbpara']['songbook'])) {
            $GLOBALS['songlist'] = song_list($p);
            $flash_cmd_template = 'songlist';
        } else {
            $sname = preg_replace('/^【(.*)】$/u', '$1', (string)$p['art']);
            sing($sname);
        }
        return;
    }

    // 6. 特殊指令与商店（按 flash_tier 映射商店开放禁数）
    if ($command === 'special') {
        $special = (string)($post['sp_cmd'] ?? '');
        if ($special === 'sp_shop') $command = 'shop';
        elseif ($special === 'sp_weapon') { $p['clbpara']['flash']['idle_at'] = $GLOBALS['now']; weaponswap(); return; }
        elseif ($special === 'sp_adtsk') { $p['clbpara']['flash']['idle_at'] = $GLOBALS['now']; adtsk(); return; }
        elseif ($special === 'sp_depot' && in_array((int)$p['pls'], $GLOBALS['depots'])) {
            require_once GAME_ROOT.'include/game/depot.func.php';
            $GLOBALS['saveitem_list'] = depot_getlist($p['name'], $p['type']);
            $flash_cmd_template = 'sp_depot';
            return;
        } else throw new RuntimeException('这里没有这项操作。');
    }
    if ($request_mode === 'depot' && in_array((int)$p['pls'], $GLOBALS['depots'])) {
        require_once GAME_ROOT.'include/game/depot.func.php';
        $GLOBALS['saveitem_list'] = depot_getlist($p['name'], $p['type']);
        if ($command === 'sp_depot_save' || $command === 'sp_depot_load') { $flash_cmd_template = $command; return; }
        if (strpos($command, 'saveitem_') === 0) { depot_save((int)substr($command, 9)); return; }
        if (strpos($command, 'loaditem_') === 0) { depot_load((int)substr($command, 9)); return; }
        $flash_cmd_template = 'sp_depot';
        return;
    }
    if ($command === 'shop' || preg_match('/^shop([0-9]{1,2})$/D', $command, $match) || ($request_mode === 'shop' && ctype_digit($command))) {
        if (!in_array((int)$p['pls'], $GLOBALS['shops']) && check_skill_unlock('c11_ebuy', $p)) {
            throw new RuntimeException('这里没有商店，请先前往无月之影、花菱商厦或秋叶原等商店地点。');
        }
        if ($command === 'shop') { $flash_cmd_template = 'sp_shop'; return; }
        $old_areanum = $areanum;
        $areanum = flash_tier($p) * max(1, (int)$areaadd);
        try {
            if (!empty($match)) {
                $shop = (int)$match[1];
                if ($shop < 1 || $shop > 20) throw new RuntimeException('没有这类商品。');
                shoplist($shop);
                $flash_cmd_template = 'shop';
                $flash_cmd_vars = array('shop' => $shop);
                return;
            }
            flash_require_free_hands($p);
            $sid = flash_native_int($post, 'command', 1, 2147483647);
            $shop = flash_native_int($post, 'shoptype', 1, 20);
            $amount = flash_native_int($post, 'buynum', 1, 1000, '1');
            $item = $db->fetch_array($db->query("SELECT * FROM {$tablepre}shopitem WHERE sid = '$sid'"));
            if (!$item || (int)$item['kind'] !== $shop || $item['price'] <= 0) {
                throw new RuntimeException('这件商品不存在，或不在当前货架。');
            }
            if ($item['item'] === '✦【自律AI呼唤器】') {
                throw new RuntimeException('单人轮回空间无法呼唤外部自律 AI。');
            }
            $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
            itembuy($sid, $shop, $amount, $p);
            if (empty($p['itms0'])) {
                shoplist($shop);
                $flash_cmd_template = 'shop';
                $flash_cmd_vars = array('shop' => $shop);
            }
        } finally {
            $areanum = $old_areanum;
        }
        return;
    }

    // 7. 状态栏下拉切换（选社团、姿态、策略、视界、包扎）与技能升级
    if (preg_match('/^clubsel([0-9]{1,2})$/D', $command, $match)) {
        require_once GAME_ROOT.'include/game/clubslct.func.php';
        $ret = selectclub((int)$match[1]);
        if ($ret === 0) flash_say('内定称号选择成功！');
        elseif ($ret === 1) throw new RuntimeException('内定称号一旦选定便无法更改。');
        else throw new RuntimeException('无法选择该称号。');
        return;
    }
    if (preg_match('/^pose([0-9])$/D', $command, $match) && in_array((int)$match[1], array_merge(array(0), $GLOBALS['apose']))) {
        $p['pose'] = (int)$match[1];
        flash_say('基础姿态切换为'.$GLOBALS['poseinfo'][$p['pose']].'。');
        return;
    }
    if (preg_match('/^tac([0-9])$/D', $command, $match) && in_array((int)$match[1], array_merge(array(0), $GLOBALS['atac']))) {
        $p['tactic'] = (int)$match[1];
        flash_say('应战策略切换为'.$GLOBALS['tacinfo'][$p['tactic']].'。');
        return;
    }
    if (preg_match('/^inf([hbafpuiewA])$/D', $command, $match)) {
        $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
        chginf($match[1]);
        return;
    }
    if (preg_match('/^hor([0-9])$/D', $command, $match)) {
        if (!isset($GLOBALS['horizoninfo'][(int)$match[1]])) throw new RuntimeException('没有这种视界。');
        $p['horizon'] = (int)$match[1];
        lost_searchmemory('all', $p);
        flash_say('视界切换为'.$GLOBALS['horizoninfo'][$p['horizon']].'。');
        return;
    }
    if (preg_match('/^(upgskill|swtskill|actskill)_([a-z0-9_]+)$/D', $command, $match)) {
        $skill = $match[2];
        $spec = $GLOBALS['cskills'][$skill] ?? null;
        if (!$spec || !in_array($skill, $p['clbpara']['skill'], true)) throw new RuntimeException('你还没有学会这个技能。');
        $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];
        if ($match[1] === 'upgskill') {
            $nums = isset($spec['num_input']) ? flash_native_int($post, $command.'_nums', 1, 1000, '1') : 1;
            upgclbskills($skill, $nums);
        } elseif ($match[1] === 'swtskill') {
            $choice = $post[$skill.'upgpara'] ?? null;
            if (!is_string($choice) || !isset($spec['choice']) || !in_array($choice, $spec['choice'])) {
                throw new RuntimeException('请选择有效的技能状态。');
            }
            switchclbskills($skill, $choice, $p);
        } else {
            require_once GAME_ROOT.'include/game/revclubskills_extra.func.php';
            if ($skill === 'c4_roar' || $skill === 'c4_sniper') skill_c4_unlock($skill);
            elseif ($skill === 'c24_reforge' || $skill === 'c24_allin') club24_skill($skill, $p, $post['c24_reforge_target'] ?? '');
        }
        $GLOBALS['opendialog'] = 'skillpage';
        return;
    }
    if (preg_match('/^rest[123]?$/D', $command)) {
        throw new RuntimeException('无需进入休养读条：停留等待每 10 秒自动恢复生命与体力，也可使用补给或找无月之影的看护女仆包扎。');
    }
    throw new RuntimeException('这里没有这项操作，请返回行动菜单。');
}
