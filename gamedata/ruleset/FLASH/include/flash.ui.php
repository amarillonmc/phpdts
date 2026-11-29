<?php
if (!defined('IN_GAME')) exit('Access Denied');

function flash_button($label, $action, $arg = '', $extra = '', $disabled = false) {
    return '<button type="button" class="cmdbutton" data-action="'.flash_html($action).'" data-arg="'.flash_html($arg).'" data-extra="'.flash_html($extra).'"'.($disabled ? ' disabled' : '').'>'.$label.'</button> ';
}

function flash_native_template($p, $template_name, $vars = array()) {
    extract($GLOBALS, EXTR_SKIP);
    extract($p, EXTR_OVERWRITE);
    extract($vars, EXTR_OVERWRITE);
    $pdata = $p;
    ob_start();
    include template($template_name);
    return ob_get_clean();
}

function flash_join_panel($user, $error = '') {
    global $clubinfo;
    require_once GAME_ROOT.'include/game/clubslct.func.php';
    $t1 = $user ? valid_getclublist_t1($user) : array();
    $t2 = $user ? valid_getclublist_t2($user) : array();
    $html = '<p>你在无月之影醒来，身边的猫耳少女始终没有放开你的衣角。</p><p>11 次复活 · 正常合成与解禁 · 60 分钟</p>';
    if ($error !== '') $html .= '<p class="yellow">'.flash_html($error).'</p>';
    if ($user && !$error && $GLOBALS['gamestate'] >= 20) {
        $html .= '<form method="post" action="valid.php"><input type="hidden" name="flash_csrf" value="'.flash_html(flash_join_token($user)).'">';
        $html .= '<p><label>醒来时攥着什么？ <select name="weapon">';
        foreach (array('WK' => '短刀 · 斩', 'WP' => '木棍 · 殴', 'WG' => '手枪 · 射', 'WC' => '飞镖 · 投', 'WD' => '爆破包 · 爆', 'WF' => '音叉 · 灵') as $k => $label) {
            $html .= '<option value="'.$k.'">'.$label.'</option>';
        }
        $html .= '</select></label></p>';
        $html .= '<p><label>内定称号： <select name="club"><option value="0">暂不选择（局内可随时选）</option>';
        if ($t2) {
            $html .= '<optgroup label="普通称号">';
            foreach ($t2 as $cid) {
                if (!empty($clubinfo[$cid])) $html .= '<option value="'.(int)$cid.'">'.flash_html($clubinfo[$cid]).'</option>';
            }
            $html .= '</optgroup>';
        }
        if ($t1) {
            $html .= '<optgroup label="特殊称号">';
            foreach ($t1 as $cid) {
                if (!empty($clubinfo[$cid])) $html .= '<option value="'.(int)$cid.'">'.flash_html($clubinfo[$cid]).'</option>';
            }
            $html .= '</optgroup>';
        }
        $html .= '</select></label></p> <button class="cmdbutton" type="submit">睁开眼睛</button></form>';
    }
    return $html.'<p><a href="index.php">返回大厅</a></p>';
}

function flash_inventory($p) {
    $html = '<div id="flash-bag" style="margin:6px 0">';
    for ($i = 1; $i <= 6; $i++) {
        $item = flash_item_at($p, $i);
        if (!$item['itms']) continue;
        $is_equip = preg_match('/^(W|D|A)/', $item['itmk']);
        $html .= '<div style="margin:3px 0">'.flash_button('['.$i.']'.($is_equip ? '装备' : '使用'), 'use', $i).flash_button('放下', 'drop', $i);
        $html .= '<span class="yellow">'.flash_html($item['itm']).'</span> / '.(int)$item['itme'].' / '.flash_html($item['itms']).'</div>';
    }
    return $html.'</div>';
}

function flash_quests_panel($p) {
    $s = $p['clbpara']['flash'];
    $disabled = !flash_ready($p);
    $route = $GLOBALS['gamevars']['flash']['route'] ?? '';
    $route_label = $route === 'hard' ? '困难路线（朱鹮试炼）' : ($route === 'normal' ? '普通路线（幻影执行官）' : '尚未选定（击败无月之影的红暮取得挑战者之印）');
    $html = '<p>当前路线：<span class="yellow">'.flash_html($route_label).'</span><br>物资与商店档位：'.flash_tier($p).' 禁（每 3 次死亡或使用挑战者之印推进）</p>';

    if (!empty($s['parcel'])) {
        $html .= '<div class="progress-item"><div class="progress-label">寄存包裹（不占行动，随时取出）</div>';
        foreach ($s['parcel'] as $idx => $item) {
            $html .= '<p>'.flash_html($item['itm']).' / '.(int)$item['itme'].' / '.flash_html($item['itms']).' '.flash_button('取出', 'parcel', $idx, '', $disabled).'</p>';
        }
        $html .= '</div>';
    }

    $has_recover = false;
    foreach ($p['clbpara']['quest']['active'] ?? array() as $qid => $q) {
        if (strpos($qid, 'FL_recover_') !== 0) continue;
        $has_recover = true;
        $html .= '<div class="progress-item"><div class="progress-label">找回 · 第 '.(int)$q['death'].' 次遗失的包裹</div>';
        $html .= '<div class="quest-item">探索 / 击杀进度 '.(int)$q['progress'].' / '.(int)($q['need'] ?? 1).'（装备与道具 100% 原样找回）</div>';
        $html .= flash_button('向搬运工取回', 'claim', $qid, '', $disabled || ($q['progress'] ?? 0) < ($q['need'] ?? 1)).'</div>';
    }
    if (!$has_recover) {
        $html .= '<p class="grey">当前没有待找回的遗失包裹。</p>';
    }

    if (isset($p['clbpara']['quest']['active']['FL_disarm'])) {
        $q = $p['clbpara']['quest']['active']['FL_disarm'];
        $html .= '<div class="progress-item"><div class="progress-label">给后来者留条路</div>';
        $html .= '<p>已清除阔剑地雷 '.(int)$q['progress'].' / '.(int)$q['need'].'（全清自动送达 1500 元与补给）</p>';
        $places = array_unique(array_column(flash_mines(), 'pls'));
        foreach ($places as $place) {
            $html .= '<span>'.flash_html($GLOBALS['plsinfo'][$place]).(in_array((int)$place, flash_closed(), true) ? '（需移动PC）' : '').' </span>';
        }
        $html .= '</div>';
    } elseif (isset($p['clbpara']['quest']['completed']['FL_disarm'])) {
        $html .= '<p class="lime">给后来者留条路：已完成 · 报酬已送达</p>';
    }
    return $html;
}

function flash_journal_panel($p) {
    $html = '<span class="yellow">死亡报告册</span><br>';
    foreach ($p['clbpara']['quest']['completed'] ?? array() as $qid => $entry) {
        if (strpos($qid, 'FL_report_') === 0) $html .= '<p>'.flash_html($entry['reason']).'</p>';
    }
    foreach ($p['clbpara']['flash']['deaths_log'] ?? array() as $n => $entry) {
        $html .= '<details><summary>第 '.$n.' 次回溯 · '.flash_html($GLOBALS['plsinfo'][$entry['place']] ?? '').' · '.flash_html($entry['reason']).'</summary><p>'.flash_html($entry['text']).'</p></details>';
    }
    foreach ($p['clbpara']['quest']['completed'] ?? array() as $qid => $entry) {
        if (strpos($qid, 'FL_clue_') === 0) {
            $html .= '<details><summary>'.flash_html($GLOBALS['plsinfo'][(int)substr($qid, 8)] ?? '').' · 空白里的学生证</summary><p>'.flash_html($entry['reason']).'</p></details>';
        }
    }
    $closed = flash_closed();
    if ($closed) {
        $html .= '<p>已崩坏的街区：';
        foreach ($closed as $id) $html .= flash_html($GLOBALS['plsinfo'][$id] ?? '').' ';
        $html .= '</p>';
    }
    return $html;
}

function flash_panel($p) {
    $s = $p['clbpara']['flash'];
    $tier = flash_tier($p);
    $html = '<div id="flash-state" data-revision="'.(int)$s['revision'].'">';
    $html .= '<input type="hidden" name="flash_csrf" value="'.flash_html($s['csrf']).'">';
    $html .= '<input type="hidden" name="flash_rev" value="'.(int)$s['revision'].'">';
    $html .= '<input type="hidden" id="moveto" name="moveto" value="'.(int)$p['pls'].'">';
    $html .= '<p>FLASH · 复活 '.min(11, (int)$s['deaths']).' / 11 · 档位 '.$tier.' 禁';
    if (!$s['result']) {
        $rem = max(0, $GLOBALS['gamevars']['flash']['start'] + flash_cfg('seconds') - $GLOBALS['now']);
        $html .= ' · 剩余 <span id="flash-clock" data-remaining="'.$rem.'"></span>';
    }
    $html .= '</p><template id="flash-quest-source">'.flash_quests_panel($p).'</template>';

    if ($s['result']) {
        return $html.'<input type="hidden" id="mode" name="mode" value="command"><input type="hidden" id="command" name="command" value="menu"><p><a href="end.php">查看结算画面</a> · <a href="index.php">返回常磐大厅</a></p></div>';
    }
    if ($s['pending']) {
        $html .= '<input type="hidden" id="mode" name="mode" value="command"><input type="hidden" id="command" name="command" value="menu">';
        if ($p['hp'] <= 0) return $html.flash_button('继续复活', 'revive').'</div>';
        $html .= '<p>这一次回溯，要攥紧哪一类收获？</p>';
        foreach (array('weapon' => '保留武器', 'armor' => '保留防具', 'stats' => '保留属性与技能') as $key => $label) {
            $html .= flash_button($label, 'keep', $key);
        }
        return $html.'<p class="grey">关键通关信物不会遗失；未选中的装备与物资将原样存入搬运工的找回包裹。</p></div>';
    }

    // 原生子页面：待拾取物品、遭遇战斗、摸尸、商店、合成等
    if (!empty($GLOBALS['flash_cmd_template']) || !empty($GLOBALS['cmd'])) {
        $body = !empty($GLOBALS['cmd'])
            ? $GLOBALS['cmd']
            : flash_native_template($p, $GLOBALS['flash_cmd_template'], $GLOBALS['flash_cmd_vars'] ?? array());
        if (in_array($p['action'] ?? '', array('enemy', 'focus', 'chase', 'pchase', 'dfight'), true) && !empty($p['bid'])) {
            $body .= '<hr><div style="margin-top:6px">'.flash_button('连续交战（最多 5 轮）', 'burst').flash_button('让乔乔出击', 'jojo').'</div>';
        }
        return $html.$body.'</div>';
    }
    if (!empty($p['itms0'])) {
        $body = flash_native_template($p, 'itemfind');
        if (preg_match('/^(W|D|A|H[HSB])/', (string)$p['itmk0']) && empty($s['jojo_missing'])) {
            $body .= '<div style="margin-top:6px">'.flash_button('直接喂给乔乔', 'feed', '0').'</div>';
        }
        return $html.$body.'</div>';
    }

    $html .= '<input type="hidden" id="mode" name="mode" value="command"><input type="hidden" id="command" name="command" value="menu">';
    $parcel_badge = !empty($s['parcel']) ? '（'.count($s['parcel']).'）' : '';
    $html .= '<button type="button" class="cmdbutton" data-flash-quest-open>任务 / 包裹'.$parcel_badge.'</button> ';
    $html .= flash_button('报告册', 'journal').flash_button('回想刚才的事', 'recall').'<hr>';

    // 简化探索、扫荡与气味侦察
    $html .= flash_button('[Z]探索 · 15 SP', 'explore', '1');
    $html .= flash_button('连搜 5 次', 'explore', '5');
    $html .= flash_button('连搜 10 次', 'explore', '10').'<br>';
    $html .= flash_button('扫荡杂兵 · 30 SP/人', 'sweep');
    $html .= flash_button('气味侦察 · '.flash_cfg('scout_sp').' SP', 'scout');
    if ($s['deaths'] > 0) {
        $html .= flash_button('回上次遇难处 · '.flash_cfg('return_sp').' SP', 'return');
    }

    // 探索记忆视野（原生 smeo）
    if (!empty($p['clbpara']['smeo'])) {
        $html .= '<div style="margin:6px 0">';
        foreach ($p['clbpara']['smeo'] as $smkey => $sm) {
            $label = ($sm[1] === 'itm' ? '拾取 ' : ($sm[1] === 'corpse' ? '检查尸体 ' : '迎战 ')).flash_html($sm[2]);
            $html .= '<button type="button" class="cmdbutton" onclick="$(\'mode\').value=\'command\';$(\'command\').value=\'memory'.(int)$smkey.'\';postCmd(\'gamecmd\',\'command.php\');">'.$label.'</button> ';
        }
        $html .= '</div>';
    }

    // 快捷移动与气味赶路
    $html .= '<p style="margin:6px 0">附近的路 · 15 SP<br>';
    if ((int)$p['pls'] !== 0) $html .= flash_button('无月之影', 'move', 0);
    foreach (flash_neighbours((int)$p['pls']) as $id) {
        if ($id === 0) continue;
        $closed = in_array($id, flash_closed(), true);
        $html .= flash_button(flash_html($GLOBALS['plsinfo'][$id]).($closed ? '（崩坏）' : ''), 'move', $id, '', $closed && empty($s['path']));
    }
    if (($p['art'] ?? '') === 'Untainted Glory' && (int)$p['pls'] !== 34) {
        $html .= flash_button('英灵殿', 'move', 34);
    }
    $html .= '</p>';

    if (!empty($s['scouted'])) {
        $html .= '<p style="margin:6px 0"><span class="yellow">循味赶往 · '.flash_cfg('rush_sp').' SP</span><br>';
        foreach ($s['scouted'] as $sid) {
            $sid = (int)$sid;
            if ($sid === (int)$p['pls']) continue;
            $closed = in_array($sid, flash_closed(), true);
            if ($closed && empty($s['path'])) continue;
            $html .= flash_button('赶往 '.flash_html($GLOBALS['plsinfo'][$sid] ?? ''), 'rush', $sid);
        }
        $html .= '</p>';
    }

    // 无月之影驻留互动（乔乔找回、红暮挑战、三位支援旅人）
    if ((int)$p['pls'] === 0) {
        $local_btns = '';
        if (!empty($s['jojo_missing'])) {
            $local_btns .= flash_button('找回走散的乔乔 · '.flash_cfg('return_sp').' SP', 'recover_jojo');
        }
        $crimson = flash_npc('crimson');
        if ($crimson && $crimson['hp'] > 0) {
            $local_btns .= flash_button('挑战红暮', 'attack_crimson');
        }
        foreach (array('porter' => '搬运工', 'nurse' => '看护女仆', 'cook' => '烹饪女仆') as $fkey => $flabel) {
            $fn = flash_npc('friend_'.$fkey);
            if ($fn && $fn['hp'] > 0 && (int)$fn['pls'] === 0) {
                $local_btns .= flash_button('与'.$flabel.'交谈', 'talk', $fkey);
            }
        }
        if ($local_btns !== '') $html .= '<p style="margin:6px 0">无月之影：'.$local_btns.'</p>';
    }

    if (!empty($s['snare'])) {
        $html .= '<p class="yellow">藤蔓还会束缚 '.(int)$s['snare'].' 次交战。</p>';
    }

    $html .= flash_inventory($p).'<hr>'.flash_native_template($p, 'flash_controls');
    $html .= '<details id="flash-rewind" style="margin-top:6px"><summary>主动回溯</summary><p class="grey">若本轮陷入僵局，可主动结束本轮并消耗一次复活回到无月之影。</p>'.flash_button('合上这一页，回溯', 'rewind').'</details></div>';
    return $html;
}

function ruleset_death_page_copy_hook($state) {
    $p = $GLOBALS['pdata'];
    $s = $p['clbpara']['flash'];
    return array(
        'status' => $s['result'] ? '这段旅程已经结束。' : '你死了。停留在这里，直到你选择继续。',
        'controls' => flash_panel($p),
    );
}

function flash_companion($p) {
    $s = $p['clbpara']['flash'] ?? null;
    if (!$s) return '';
    $j = flash_npc('jojo');
    if (!flash_ready($p) || $p['hp'] <= 0 || !empty($s['jojo_missing']) || !$j || $j['hp'] <= 0 || (int)$j['pls'] !== (int)$p['pls']) {
        return '';
    }
    $img = (int)($p['nick'] ?? 0) === 9343 ? 'gamedata/ruleset/FLASH/img/jojo-chibi-swim.png' : 'gamedata/ruleset/FLASH/img/jojo-chibi.png';
    $html = '<div id="flash-jojo" class="flash-jojo"><button type="button" id="flash-jojo-toggle" class="flash-jojo__avatar" aria-label="乔乔：点击交谈，拖动移动" aria-expanded="false" aria-controls="flash-jojo-bubble"><img src="'.$img.'" alt="乔乔" draggable="false"></button>';
    $html .= '<div id="flash-jojo-bubble" class="flash-jojo__bubble" role="region" aria-label="乔乔的指令" hidden><button type="button" class="flash-jojo__close" aria-label="收起乔乔的气泡">×</button>';
    $html .= '<strong>乔乔 · 大人同盟探险队</strong><p>HP '.(int)$j['hp'].' / '.(int)$j['mhp'].' · 怒气 '.(int)$j['rage'].'<br>攻击 '.(int)$j['att'].' · 防御 '.(int)$j['def'].' · 斩熟 '.(int)$j['wk'].'</p>';
    $html .= flash_button('让她出击', 'jojo');
    $html .= flash_button('气味侦察', 'scout');
    $html .= flash_button('一起攻击', 'stance', 'attack', '', ($s['stance'] ?? 'attack') === 'attack');
    $html .= flash_button('挠痒牵制', 'stance', 'suppress', '', ($s['stance'] ?? 'attack') === 'suppress');
    $html .= '<hr><strong>喂给乔乔</strong><div class="flash-jojo__food">';
    $has_food = false;
    for ($i = 0; $i <= 6; $i++) {
        if (!empty($p['itms'.$i]) && preg_match('/^(W|D|A|H[HSB])/', (string)$p['itmk'.$i]) && !in_array($p['itm'.$i], array('挑战者之印', '挑战者之印Ⅱ', '社员专用的ID卡', '游戏解除钥匙'), true)) {
            $has_food = true;
            $prefix = $i === 0 ? '眼前的 ' : '';
            $html .= flash_button($prefix.flash_html($p['itm'.$i]).'（'.$p['itms'.$i].'）', 'feed', $i);
        }
    }
    if (!$has_food) $html .= '<p>没有可喂食的补给或装备。</p>';
    return $html.'</div></div></div>';
}

function flash_game_view($p, $ajax = false) {
    global $cmd, $main, $battle_title;
    $GLOBALS['pdata'] = &$p;
    if (empty($p['clbpara']['valid_bgmbook'])) $p['clbpara']['valid_bgmbook'] = $GLOBALS['regular_bgm'] ?? array();
    init_playerdata();
    init_profile();

    $view_main = !empty($main) ? $main : 'profile';
    // 页面重载时若处于原生遭遇或摸尸状态，自动恢复对应视图与指令区。
    if ($p['hp'] > 0 && flash_ready($p) && empty($cmd) && empty($GLOBALS['flash_cmd_template']) && !empty($p['action']) && !empty($p['bid'])) {
        $enemy = fetch_playerdata_by_pid((int)$p['bid']);
        if ($enemy && (int)$enemy['pls'] === (int)$p['pls']) {
            if ($p['action'] === 'corpse' && $enemy['hp'] <= 0) {
                require_once GAME_ROOT.'include/game/battle.func.php';
                findcorpse($enemy, true);
                $view_main = 'battle_rev';
            } elseif ($enemy['hp'] > 0) {
                require_once GAME_ROOT.'include/game/revbattle.func.php';
                \revbattle\findenemy_rev($enemy);
                $view_main = 'battle_rev';
            } else {
                $p['action'] = '';
                $p['bid'] = 0;
            }
        } else {
            $p['action'] = '';
            $p['bid'] = 0;
        }
    } elseif ($p['hp'] <= 0 && !empty($p['bid']) && ($enemy = fetch_playerdata_by_pid((int)$p['bid']))) {
        if (!isset($GLOBALS['sexinfo'][$enemy['gd']])) $enemy['gd'] = 'n';
        init_battle_rev($p, $enemy, 1);
        $view_main = 'battle_rev';
    }
    if (flash_ready($p) && in_array($GLOBALS['flash_cmd_template'] ?? '', array('itemmix', 'elementmix'), true)) {
        $view_main = 'itemmix_tips';
    }

    extract($GLOBALS, EXTR_SKIP);
    extract($p, EXTR_OVERWRITE);
    $pdata = $p;
    $main = $view_main;
    $mode = 'command';
    $command = 'enter';
    $flash_companion_active = true;
    if ($main === 'itemmix_tips') $itemcmd = $GLOBALS['flash_cmd_template'];
    $alivenum = $hp > 0 ? 1 : 0;
    if (empty($battle_title)) $battle_title = $hp <= 0 ? '你被击杀了' : '战斗发生';
    $dtime = date('Y年m月d日H时i分s秒', $deathtime ?: $endtime);
    $death_entry = $clbpara['flash']['deaths_log'][$clbpara['flash']['deaths']] ?? array();
    $kname = flash_html($death_entry['reason'] ?? '');
    if ($hp <= 0) {
        $stateinfo[$state] = '生命信号中断';
        $dinfo[$state] = $state === 27 ? '你踩到了地雷。爆炸吞没了眼前的路。' : ($bid ? '你没能挡下'.$kname.'的最后一击。' : '你的旅途在这里中断了。');
        if (!$bid && $kname !== '') $dinfo[$state] .= '<br>死因：'.$kname;
        ob_start();
        include template('death');
        $cmd_html = ob_get_clean();
    } else {
        $cmd_html = flash_panel($p);
    }
    $cmd = $cmd_html;

    $dialogs = '';
    if (flash_ready($p) && $hp > 0) {
        $dialogs = flash_native_template($p, 'skillpage');
        $old_map = array($GLOBALS['plsinfo'], $GLOBALS['xyinfo'], $GLOBALS['arealist'], $GLOBALS['areaadd']);
        $GLOBALS['plsinfo'] = array_intersect_key($GLOBALS['plsinfo'], array_flip(range(0, 34)));
        $GLOBALS['xyinfo'] = array_intersect_key($GLOBALS['xyinfo'], $GLOBALS['plsinfo']);
        flash_sync_arealist();
        $GLOBALS['areaadd'] = 0;
        try {
            $dialogs .= flash_native_template($p, 'sp_terminal');
        } finally {
            list($GLOBALS['plsinfo'], $GLOBALS['xyinfo'], $GLOBALS['arealist'], $GLOBALS['areaadd']) = $old_map;
        }
    }
    $flash_native_dialogs = $dialogs;
    if ($ajax) {
        if (!empty($GLOBALS['flash_cmd_template'])) $mode = 'itemmain';
        ob_start();
        include template($main);
        $profile = ob_get_clean();
        return array(
            'innerHTML' => array(
                'main' => $profile,
                'cmd' => $cmd,
                'log' => $log,
                'pls' => flash_html($plsinfo[$pls] ?? ''),
                'anum' => $alivenum,
                'notice' => '',
                'dialogue-container' => '',
                'flash-companion' => flash_companion($p),
                'flash-native-dialogs' => $dialogs,
            ),
            'clbpara' => $clbpara,
            'locationId' => (int)$pls,
            'opendialog' => $opendialog ?? '',
        );
    }
    $chatdata = getchat(0, $teamID);
    $emdata = get_emdata();
    ob_start();
    include template('game');
    return ob_get_clean();
}
