<?php
if (!defined('IN_GAME')) exit('Access Denied');

function flash_role($p) { return $p['clbpara']['flash_npc']['role'] ?? ''; }
function flash_is_final($p) { return flash_role($p) === 'final'; }

function flash_clean(&$p) {
    $fields = player_format_with_db_structure($p);
    foreach (array_keys($p) as $key) {
        if (!array_key_exists($key, $fields)) unset($p[$key]);
    }
    if (!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    foreach (get_equip_list() as $slot) $p[$slot.'para'] = get_itmpara($p[$slot.'para']);
    for ($i = 0; $i <= 6; $i++) $p['itmpara'.$i] = get_itmpara($p['itmpara'.$i]);
}

function flash_prepare_fighter(&$a, &$b) {
    global $pdata;
    if (!$a['type'] && !empty($a['clbpara']['flash']['food_buff'])) $a['bskill_c2_raiding'] = 1;
    if (flash_role($a) === 'jojo') {
        flash_ensure_jojo_claws($a);
        $a['flash_chain'] = true;
        $a['skill_c12_swell'] = 4;
        if ($a['rage'] >= 100) {
            $a['rage'] -= 70;
            $a['bskill_c2_raiding'] = 1;
            $pdata['inf'] = '';
            flash_say('乔乔：「哇哇，开饭了的说——！！」熟悉的声音把疼痛和晕眩赶了出去。');
        }
    }
    if (flash_is_final($a)) {
        $hard = ($a['clbpara']['flash_npc']['route'] ?? ($GLOBALS['gamevars']['flash']['route'] ?? '')) === 'hard';
        if ($hard) {
            $a['flash_chain'] = true;
            $a['skill_c12_swell'] = 4;
            $meta = &$a['clbpara']['flash_npc'];
            $meta['turns'] = ($meta['turns'] ?? 0) + 1;
            if ($meta['turns'] % 3 === 1) {
                $pdata['clbpara']['flash']['snare'] = 2;
                $a['bskill_c7_electric'] = 1;
                flash_say('藤蔓收紧。接下来两次交战中，你无法离开无月之影。');
            }
        }
    }
}

function ruleset_encounter_allowed_hook($data, $edata) {
    if (empty($edata['type'])) return false;
    $role = flash_role($edata);
    if ($role === 'jojo' || $role === 'friend') return false;
    if ($role === 'final') return !empty($data['clbpara']['flash']['gate_opened']) && (int)$edata['hp'] > 0;
    if ($role === 'hazard' && !flash_first_encounter_active($data)) return false;
    return true;
}

function ruleset_combat_allowed_hook(&$a, &$b) {
    if ($a['hp'] <= 0 || $b['hp'] <= 0 || (int)$a['pls'] !== (int)$b['pls']) return false;
    if (!$a['type'] && !$b['type']) return false;
    flash_prepare_fighter($a, $b);
    flash_prepare_fighter($b, $a);
    $owner = &$GLOBALS['pdata'];
    if (empty($owner['clbpara']['flash'])) return true;
    $s = $owner['clbpara']['flash'];
    $j = flash_npc('jojo');
    if ($j && $j['hp'] > 0 && empty($s['jojo_missing']) && (int)$j['pls'] === (int)$owner['pls']) {
        $enemy = &$a;
        if (!$a['type'] || flash_role($a) === 'jojo') $enemy = &$b;
        if (($s['stance'] ?? 'attack') === 'suppress') {
            $enemy['flash_suppressed'] = true;
            flash_say('乔乔：「这就是大人的乐趣的说……！」她绕到敌人背后，打乱了连续出招的节奏。');
        }
        if (($s['fed'] ?? 0) >= 6 && $j['hp'] >= $j['mhp'] * .8) {
            if (!$a['type']) $a['skill_fireseed1'] = 1;
            if (!$b['type']) $b['skill_fireseed1'] = 1;
        }
    }
    return true;
}

function ruleset_hit_count_hook(&$a, &$b, $active, $count) {
    if (!empty($a['flash_suppressed'])) {
        unset($a['skill_c12_swell'], $a['skill_c13_quick'], $a['bskill_c5_double']);
        return 1;
    }
    if (!empty($a['flash_chain'])) {
        return isset($a['skill_c12_swell']) && $a['skill_c12_swell'] === 4 ? 3 : 1;
    }
    return $count;
}

function ruleset_attack_damage_hook(&$a, &$b, $active, $damage) {
    if (!$a['type'] && flash_ready($a) && ($a['clbpara']['flash']['stance'] ?? 'attack') === 'attack' && mt_rand(1, 100) <= 40) {
        $j = flash_npc('jojo');
        if ($j && $j['hp'] > 0 && empty($a['clbpara']['flash']['jojo_missing']) && (int)$j['pls'] === (int)$a['pls']) {
            flash_ensure_jojo_claws($j);
            $j['nm'] = '乔乔';
            flash_prepare_fighter($j, $b);
            \revcombat\get_attr_wepbase($j, $b, 1);
            $extra = 0;
            for ($i = 0; $i < 5; $i++) {
                $extra += max(0, \revcombat\rev_attack($j, $b, 1));
                if (!\revcombat\attack_check_can_loop($j, $b, 1)) break;
            }
            flash_ensure_jojo_claws($j);
            $j['rage'] = min($GLOBALS['mrage'], $j['rage'] + 20);
            flash_limit_stats($j);
            player_save($j);
            $chases = array(
                '乔乔从侧面高高跃起：「这招了结你，敌人！预备——！」连续利爪紧追着你的攻势撕开破绽！',
                '乔乔顺着气味绕到死角：「哼哼，逃不出乔乔鼻子的说！」爆裂利爪紧随你的攻击落下！',
            );
            flash_say($chases[(int)($a['clbpara']['flash']['actions'] ?? 0) % count($chases)]);
            return $damage + $extra;
        }
    }
    return $damage;
}

function ruleset_backlash_damage_hook(&$a, &$b, $damage) {
    return flash_is_final($a) ? 0 : $damage;
}

function ruleset_combat_result_hook(&$a, &$b, $active) {
    if ($b['hp'] > 0) return null;
    if (!$b['type'] && !empty($b['clbpara']['flash'])) {
        $states = array('P' => 20, 'K' => 21, 'G' => 22, 'C' => 23, 'D' => 24, 'F' => 25);
        $kind = $a['wep_kind'] ?? substr((string)$a['wepk'], 1, 1);
        flash_die($b, $a['name'], $a, $states[$kind] ?? 20);
        return 0;
    }
    $owner = &$GLOBALS['pdata'];
    if (empty($owner['clbpara']['flash'])) return null;
    $s = &$owner['clbpara']['flash'];
    $role = flash_role($b);
    if ($role === 'jojo') {
        flash_ensure_jojo_claws($b);
        $b['hp'] = 0;
        $b['action'] = '';
        $b['bid'] = 0;
        $s['jojo_deaths']++;
        $s['jojo_missing'] = true;
        flash_story($owner, '没能握住的手', '少女倒下时，你伸手去接，却抓到一片空白。视野一同暗了下去。');
        flash_die($owner, '乔乔倒下');
        return 0;
    }
    if ($role === 'final') {
        $meta = &$b['clbpara']['flash_npc'];
        $hard = ($meta['route'] ?? ($GLOBALS['gamevars']['flash']['route'] ?? '')) === 'hard';
        if ($hard && ($meta['rewinds'] ?? 0) < 2 && strpos((string)$owner['inf'], 'e') !== false) {
            $meta['rewinds'] = ($meta['rewinds'] ?? 0) + 1;
            $b['hp'] = $b['mhp'];
            flash_say('麻痹使你松开了手。剪影把这一瞬折回原处，伤口全部消失。先清除麻痹，才能截断倒带。');
            return 0;
        }
        $b['hp'] = 0;
        $b['action'] = '';
        $b['bid'] = 0;
        $s['snare'] = 0;
        $s['target'] = 0;
        // 击败门前剪影后自动消耗背包中的游戏解除钥匙并完成通关。
        for ($slot = 1; $slot <= 6; $slot++) {
            if (($owner['itm'.$slot] ?? '') === '游戏解除钥匙') {
                flash_set_item($owner, $slot);
                break;
            }
        }
        $is_true = $hard && empty($s['jojo_missing']);
        flash_finish($owner, $is_true ? 'true' : 'normal');
        return 0;
    }

    // 其余全部普通/首领/进化型 NPC 走原生击杀、摸尸与 club 99 二形态进化流程。
    if ((int)($b['club'] ?? 0) === 99 && (int)$b['type'] > 0 && ($b['clbpara']['lifedestroyed'] ?? 0) < 111) {
        return null;
    }
    flash_progress_recovery($owner, 1);
    if (flash_role($a) === 'jojo') {
        // 乔乔代打完成击杀时，把经验、金钱与摸尸焦点归给玩家。
        $owner['killnum']++;
        $owner['money'] += (int)$b['money'];
        $b['money'] = 0;
        $owner['exp'] += max(20, (int)$b['lvl'] * 4);
        lvlup_rev($owner, $b, 1);
        $b['hp'] = 0;
        $b['action'] = '';
        $b['bid'] = 0;
        $owner['action'] = 'corpse';
        $owner['bid'] = (int)$b['pid'];
        return 0;
    }
    return null;
}

function ruleset_battle_finish_hook(&$a, &$b) {
    foreach (array(&$a, &$b) as &$n) {
        if (flash_role($n) === 'jojo') {
            flash_ensure_jojo_claws($n);
            $n['rage'] = min($GLOBALS['mrage'], $n['rage'] + 20);
        }
        flash_limit_stats($n);
        if (!$n['type'] && !empty($n['clbpara']['flash']['food_buff'])) {
            $n['clbpara']['flash']['food_buff']--;
        }
    }
    unset($n);
}

function ruleset_natural_death_hook(&$p, $death, $name = '', $type = 0, $annex = '') {
    if (!$p['type'] && !empty($p['clbpara']['flash'])) {
        $causes = array('trap' => '陷阱', 'poison' => '中毒', 'hack' => '通路崩塌', 'injured' => '伤势恶化', 'area' => '崩坏区域', 'sdestruct' => '七色弹幕反弹', 'button' => '奇怪的按钮爆炸', 'event' => '突发意外');
        $states = array('trap' => 27, 'poison' => 26, 'hack' => 14, 'injured' => 10, 'area' => 11, 'sdestruct' => 29, 'button' => 30, 'event' => 13);
        flash_die($p, $name ?: ($annex ?: ($causes[$death] ?? '意外')), null, $states[$death] ?? 10);
        return true;
    }
    return null;
}

function ruleset_move_allowed_hook(&$p, $dest) {
    $dest = (int)$dest;
    return flash_ready($p)
        && empty($p['clbpara']['flash']['snare'])
        && (isset($GLOBALS['xyinfo'][$dest]) || $dest === 34)
        && ($dest === 0 || $dest === 34 || !in_array($dest, flash_closed(), true) || !empty($p['clbpara']['flash']['path']));
}

function flash_fight(&$p, $id, $jojo = false, $rounds = 1, $charge = true, $ambush = false) {
    $s = &$p['clbpara']['flash'];
    $enemy = fetch_playerdata_by_pid($id);
    if (!$enemy || $enemy['hp'] <= 0 || !$enemy['type'] || (int)$enemy['pls'] !== (int)$p['pls'] || flash_role($enemy) === 'jojo') {
        $p['action'] = '';
        $p['bid'] = 0;
        throw new RuntimeException('目标已经不在这里。');
    }
    if (flash_role($enemy) === 'hazard' && !flash_first_encounter_active($p)) {
        $p['action'] = '';
        $p['bid'] = 0;
        throw new RuntimeException('那段初见时的回声已经散去了。');
    }
    if (flash_is_final($enemy) && empty($s['gate_opened'])) {
        throw new RuntimeException('先集齐三张社员ID卡合成『游戏解除钥匙』，再到无月之影开门。');
    }
    if ($jojo && (!empty($s['jojo_missing']) || !($j = flash_npc('jojo')) || $j['hp'] <= 0 || (int)$j['pls'] !== (int)$p['pls'])) {
        throw new RuntimeException('乔乔现在不能替你出击。');
    }
    $s['target'] = (int)$id;
    if ($jojo) {
        $cries = array(
            '乔乔往前蹦出一步，亮出利爪大喊：「旅人酱退后，这里交给大人们了的说！」',
            '乔乔压低斗篷，气势十足地宣布：「这招了结你，敌人！预备——！」',
            '乔乔竖起尾巴瞄准破绽：「大人同盟探险队，堂堂正正出击的说——！」',
        );
        flash_say($cries[(int)($s['actions'] ?? 0) % count($cries)]);
    }
    require_once GAME_ROOT.'include/game/revcombat.func.php';
    for ($i = 0; $i < $rounds && flash_ready($p); $i++) {
        if ($charge && $p['sp'] < 30) {
            if (!$i) throw new RuntimeException('战斗需要 30 体力。');
            break;
        }
        if ($charge) flash_pay($p, 30);
        flash_clean($p);
        $GLOBALS['pdata'] = &$p;
        $enemy = fetch_playerdata_by_pid($id);
        if (!$enemy || $enemy['hp'] <= 0) break;
        $fighter = &$p;
        if ($jojo) {
            $j = flash_npc('jojo');
            flash_ensure_jojo_claws($j);
            $fighter = &$j;
        }
        $near = flash_npc('jojo');
        $suppress = ($s['stance'] ?? 'attack') === 'suppress' && empty($s['jojo_missing']) && $near && $near['hp'] > 0 && (int)$near['pls'] === (int)$p['pls'];
        $first = ((flash_is_final($enemy) && ($GLOBALS['gamevars']['flash']['route'] ?? '') === 'hard') || $ambush) && !$suppress;
        if ($first) \revcombat\rev_combat_prepare($enemy, $fighter, 0, '', 0);
        else \revcombat\rev_combat_prepare($fighter, $enemy, 1, '', 0);
        if ($jojo && isset($j)) {
            flash_ensure_jojo_claws($j);
            player_save($j);
        }
        unset($fighter);
        if (flash_ready($p)) {
            if ($s['snare'] > 0) $s['snare']--;
            flash_erosion($p);
        }
        flash_clean($p);
        $GLOBALS['pdata'] = &$p;
        $enemy = fetch_playerdata_by_pid($id);
        $jojo_low = $jojo && isset($j) && $j['hp'] <= $j['mhp'] * flash_cfg('sweep_hp');
        if (!$enemy || $enemy['hp'] <= 0 || !flash_ready($p) || ($rounds > 1 && ($jojo_low || $p['hp'] <= $p['mhp'] * flash_cfg('sweep_hp')))) break;
    }
    if (flash_role($enemy) === 'hazard') {
        $s['events']['first_step'] = true;
        $s['target'] = 0;
    }
    $latest = fetch_playerdata_by_pid($id);
    if ($latest && $latest['hp'] <= 0) {
        $s['target'] = 0;
        if (flash_ready($p) && !flash_is_final($latest)) {
            $p['action'] = 'corpse';
            $p['bid'] = (int)$latest['pid'];
            include_once GAME_ROOT.'include/game/battle.func.php';
            findcorpse($latest);
        }
    } elseif (flash_ready($p) && $latest && $latest['hp'] > 0 && (int)$latest['pls'] === (int)$p['pls']) {
        $p['action'] = 'enemy';
        $p['bid'] = (int)$latest['pid'];
        include_once GAME_ROOT.'include/game/revbattle.func.php';
        \revbattle\findenemy_rev($latest);
    }
    player_save($p);
}

function ruleset_ai_event_hook($rate, &$p) {
    if (!$p || !flash_ready($p)) return true;
    $s = &$p['clbpara']['flash'];
    // 困难路线推开门后若中途离开无月之影，黑袍剪影会每隔数次行动追上来。
    if (!empty($s['gate_opened']) && ($GLOBALS['gamevars']['flash']['route'] ?? '') === 'hard' && (int)$p['pls'] !== 0 && $s['actions'] > 0 && $s['actions'] % 4 === 0) {
        $final = flash_npc('final');
        if ($final && $final['hp'] > 0) {
            $final['pls'] = (int)$p['pls'];
            player_save($final);
            flash_say('门后的脚步追了上来！');
            flash_fight($p, (int)$final['pid'], false, 1, false, true);
        }
    }
    return true;
}
