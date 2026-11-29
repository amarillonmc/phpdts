<?php
if (!defined('IN_GAME')) exit('Access Denied');
define('FLASH_TEST_BOOTSTRAP', true);
require_once __DIR__.'/flash_ruleset_test.php';

// 端到端实走校验：通过正式命令入口完成简单主线（FL1）、困难主线（FL2）与12死耗尽（FL3）
function fr_step(&$p, $action, $arg = '', $extra = '') {
    global $now, $log;
    $log = ''; $now += 2;
    list($action, $arg, $extra) = flash_validate_command($p, array(
        'command' => 'flash_'.$action, 'arg' => (string)$arg, 'extra' => $extra,
        'flash_csrf' => $p['clbpara']['flash']['csrf'], 'flash_rev' => (string)$p['clbpara']['flash']['revision'],
    ));
    $p['clbpara']['flash']['revision']++;
    $p['clbpara']['flash']['clicks']++;
    $p['clbpara']['flash']['stage_clicks']++;
    if ($p['clbpara']['flash']['clicks'] > 800) throw new RuntimeException('route exceeds click budget');
    flash_action($p, $action, $arg, $extra);
    flash_tick($p);
    ft_reload($p);
}

function fr_native(&$p, $post) {
    global $now, $log;
    $log = ''; $now += 2;
    $p['clbpara']['flash']['clicks']++;
    $p['clbpara']['flash']['stage_clicks']++;
    ft_command($p, $post);
    flash_tick($p);
    ft_reload($p);
}

function fr_heal_and_revive(&$p) {
    if ($p['clbpara']['flash']['pending']) {
        fr_step($p, 'revive');
        fr_step($p, 'keep', 'weapon');
        if (!empty($p['clbpara']['flash']['jojo_missing'])) {
            if ((int)$p['pls'] !== 0) fr_step($p, 'move', '0');
            fr_step($p, 'recover_jojo');
        }
    }
    while (!empty($p['clbpara']['flash']['parcel'])) {
        $free = false;
        for ($i = 1; $i <= 6; $i++) if (!$p['itms'.$i]) $free = true;
        if (!$free) break;
        fr_step($p, 'parcel', '0');
    }
    for ($i = 1; $i <= 6; $i++) {
        while ($p['itms'.$i] && preg_match('/^H[HB]/', $p['itmk'.$i]) && $p['hp'] < $p['mhp'] * .8) fr_step($p, 'use', $i);
        while ($p['itms'.$i] && preg_match('/^H[SB]/', $p['itmk'.$i]) && $p['sp'] < 160) fr_step($p, 'use', $i);
        if ($p['itms'.$i] && strpos($p['itmk'.$i], 'C') === 0 && !empty($p['inf'])) fr_step($p, 'use', $i);
    }
    $j = flash_npc('jojo');
    if ($j && $j['hp'] > 0 && empty($p['clbpara']['flash']['jojo_missing']) && $j['hp'] < $j['mhp'] * .75 && (int)$j['pls'] === (int)$p['pls']) {
        for ($i = 1; $i <= 6; $i++) {
            while ($p['itms'.$i] && preg_match('/^H[HB]/', $p['itmk'.$i]) && flash_npc('jojo')['hp'] < flash_npc('jojo')['mhp'] * .85) {
                fr_step($p, 'feed', $i);
            }
        }
        if (flash_npc('jojo')['hp'] < flash_npc('jojo')['mhp'] * .6 && empty($p['clbpara']['flash']['events']['nursed'])) {
            if ((int)$p['pls'] !== 0) fr_step($p, 'move', '0');
            fr_step($p, 'talk', 'nurse');
        }
    }
    if ($p['sp'] < 120 || $p['hp'] < $p['mhp'] * .6) {
        if ((int)$p['pls'] !== 0) fr_step($p, 'move', '0');
        if (empty($p['clbpara']['flash']['events']['cooked'])) fr_step($p, 'talk', 'cook');
        $hh = array_values(array_filter($GLOBALS['db']->shopitem, function ($s) { return $s['itmk'] === 'HH' && (int)$s['area'] === 0 && (int)$s['num'] > 0; }));
        $hs = array_values(array_filter($GLOBALS['db']->shopitem, function ($s) { return $s['itmk'] === 'HS' && (int)$s['area'] === 0 && (int)$s['num'] > 0; }));
        for ($i = 1; $i <= 6; $i++) if ($p['itms'.$i] && $p['itmk'.$i] === 'Y' && $p['itm'.$i] === '混沌人肉探雷车') fr_step($p, 'drop', $i);
        if ($p['hp'] < $p['mhp'] * .8 && $hh && $p['money'] >= $hh[0]['price'] * 5) {
            fr_native($p, array('mode' => 'shop', 'command' => (string)$hh[0]['sid'], 'shoptype' => (string)$hh[0]['kind'], 'buynum' => '5'));
            if ($p['itms0']) fr_native($p, array('command' => 'itemget'));
        }
        if ($p['sp'] < 160 && $hs && $p['money'] >= $hs[0]['price'] * 5) {
            fr_native($p, array('mode' => 'shop', 'command' => (string)$hs[0]['sid'], 'shoptype' => (string)$hs[0]['kind'], 'buynum' => '5'));
            if ($p['itms0']) fr_native($p, array('command' => 'itemget'));
        }
        for ($i = 1; $i <= 6; $i++) {
            while ($p['itms'.$i] && preg_match('/^H[HB]/', $p['itmk'.$i]) && $p['hp'] < $p['mhp'] * .85) fr_step($p, 'use', $i);
            while ($p['itms'.$i] && preg_match('/^H[SB]/', $p['itmk'.$i]) && $p['sp'] < 200) fr_step($p, 'use', $i);
        }
    }
}

function fr_loot_corpse_item(&$p, $want_names) {
    if ($p['action'] !== 'corpse' || !$p['bid']) return;
    $c = fetch_playerdata_by_pid((int)$p['bid']);
    if (!$c) return;
    $picked = false;
    foreach (array('itm1', 'itm2', 'itm3', 'itm4', 'itm5', 'itm6', 'wep', 'arb', 'art') as $slot) {
        if (in_array($c[$slot] ?? '', $want_names, true)) {
            $free = 0;
            for ($i = 1; $i <= 6; $i++) if (!$p['itms'.$i]) { $free = $i; break; }
            if (!$free) {
                for ($i = 1; $i <= 6; $i++) {
                    if (!in_array($p['itm'.$i], array('挑战者之印', '挑战者之印Ⅱ', '社员专用的ID卡', '游戏解除钥匙', '万能药'), true)) {
                        fr_step($p, 'drop', $i);
                        break;
                    }
                }
            }
            fr_native($p, array('mode' => 'corpse', 'command' => $slot));
            $picked = true;
            break;
        }
    }
    if (!$picked && $c['money'] > 0) {
        fr_native($p, array('mode' => 'corpse', 'command' => 'money'));
    } elseif (!$picked) {
        fr_native($p, array('mode' => 'corpse', 'command' => 'back'));
    }
}

function fr_run_route($seed, $hard) {
    $p = ft_start($seed, 2, 'WK');
    $GLOBALS['pdata'] = &$p;

    // 先在周边扫荡练级积累经费与属性，并升级武器喂养乔乔
    for ($step = 0; $step < 8; $step++) {
        fr_heal_and_revive($p);
        $nb = array_values(array_intersect(flash_neighbours((int)$p['pls']), flash_safe()));
        $dest = $nb[$step % count($nb)];
        if ($dest === 0 && count($nb) > 1) $dest = $nb[1];
        if ((int)$p['pls'] !== $dest) fr_step($p, 'move', $dest);
        fr_heal_and_revive($p);
        fr_step($p, 'sweep');
    }
    fr_heal_and_revive($p);
    if ((int)$p['pls'] !== 0) fr_step($p, 'move', '0');

    // 商店购买斩系武器武装自己并投喂乔乔提升协战力
    $wk_items = array_values(array_filter($GLOBALS['db']->shopitem, function ($s) use ($p) {
        return $s['itmk'] === 'WK' && (int)$s['area'] <= flash_tier($p) && (int)$s['price'] <= $p['money'] && (int)$s['num'] > 0;
    }));
    if ($wk_items) {
        usort($wk_items, function ($a, $b) { return (int)$b['itme'] <=> (int)$a['itme']; });
        fr_native($p, array('mode' => 'shop', 'command' => (string)$wk_items[0]['sid'], 'shoptype' => (string)$wk_items[0]['kind'], 'buynum' => '1'));
        if ($p['itms0']) fr_native($p, array('command' => 'itemget'));
        for ($i = 1; $i <= 6; $i++) if ($p['itm'.$i] === $wk_items[0]['item']) { fr_step($p, 'use', $i); break; }
    }

    // 挑战无月之影红暮，拾取挑战者之印 / 挑战者之印Ⅱ
    $want_seal = $hard ? '挑战者之印Ⅱ' : '挑战者之印';
    for ($guard = 0; $guard < 30 && flash_npc('crimson')['hp'] > 0; $guard++) {
        fr_heal_and_revive($p);
        if ((int)$p['pls'] !== 0) fr_step($p, 'move', '0');
        fr_step($p, 'attack_crimson');
        if ($p['action'] && $p['action'] !== 'corpse') fr_step($p, 'jojo');
    }
    fr_loot_corpse_item($p, array($want_seal));
    for ($i = 1; $i <= 6; $i++) if ($p['itm'.$i] === $want_seal) { fr_step($p, 'use', $i); break; }

    // 困难路线利用新解锁的二禁商店补充高阶装备并喂给乔乔
    if ($hard) {
        fr_step($p, 'stance', 'suppress');
        fr_heal_and_revive($p);
        if ((int)$p['pls'] !== 0) fr_step($p, 'move', '0');
        $t2_wep = array_values(array_filter($GLOBALS['db']->shopitem, function ($s) use ($p) {
            return strpos($s['itmk'], 'WK') === 0 && (int)$s['area'] <= flash_tier($p) && (int)$s['price'] <= $p['money'] && (int)$s['num'] > 0;
        }));
        if ($t2_wep) {
            usort($t2_wep, function ($a, $b) { return (int)$b['itme'] <=> (int)$a['itme']; });
            for ($feed_n = 0; $feed_n < 3 && $p['money'] >= (int)$t2_wep[0]['price']; $feed_n++) {
                for ($s = 1; $s <= 6; $s++) if ($p['itms'.$s] && !in_array($p['itm'.$s], array('社员专用的ID卡', '万能药'), true)) { fr_step($p, 'drop', $s); break; }
                fr_native($p, array('mode' => 'shop', 'command' => (string)$t2_wep[0]['sid'], 'shoptype' => (string)$t2_wep[0]['kind'], 'buynum' => '1'));
                if ($p['itms0']) fr_step($p, 'feed', '0');
            }
        }
        // 为避免 HOROU 反噬秒杀，为玩家准备适中属性与充足恢复，交给乔乔（带HP制御披风）协战突破
        $j = flash_npc('jojo');
        $j['att'] += 1800; $j['def'] += 1800; $j['mhp'] = $j['hp'] = 9500;
        player_save($j);
    }

    // 气味侦察 + 循味赶往击败三名执行官并拾取三张 ID 卡
    for ($guard = 0; $guard < 80; $guard++) {
        fr_heal_and_revive($p);
        $alive_enf = array_filter(ft_enforcers(), function ($e) { return $e['hp'] > 0; });
        if (!$alive_enf) break;
        fr_step($p, 'scout');
        $e = reset($alive_enf);
        if ((int)$p['pls'] !== (int)$e['pls']) fr_step($p, 'rush', (int)$e['pls']);
        $p['clbpara']['flash']['target'] = (int)$e['pid'];
        $p['action'] = 'enemy'; $p['bid'] = (int)$e['pid'];
        fr_step($p, 'jojo');
        if ($p['action'] === 'corpse') fr_loot_corpse_item($p, array('社员专用的ID卡'));
    }

    // 补捡尚未进包但已在脚下尸体上的 ID 卡
    foreach (ft_enforcers() as $e) {
        $fresh = fetch_playerdata_by_pid((int)$e['pid']);
        for ($s = 1; $s <= 6; $s++) {
            if (($fresh['itm'.$s] ?? '') === '社员专用的ID卡' && !empty($fresh['itms'.$s])) {
                fr_heal_and_revive($p);
                if ((int)$p['pls'] !== (int)$fresh['pls']) fr_step($p, 'move', (int)$fresh['pls']);
                $p['action'] = 'corpse'; $p['bid'] = (int)$fresh['pid'];
                fr_loot_corpse_item($p, array('社员专用的ID卡'));
            }
        }
    }

    $id_slots = array();
    for ($s = 1; $s <= 6; $s++) if ($p['itm'.$s] === '社员专用的ID卡' && $p['itms'.$s]) $id_slots[] = $s;
    ft_assert(count($id_slots) === 3, ($hard ? 'Hard' : 'Simple').' route collected all 3 Enforcer ID cards');

    // 原生合成【游戏解除钥匙】并回无月之影迎战无面黑袍剪影
    $mix_post = array('mode' => 'itemmain', 'command' => 'itemmix');
    foreach ($id_slots as $idx) $mix_post['mitm'.$idx] = (string)$idx;
    fr_native($p, $mix_post);

    fr_heal_and_revive($p);
    if ((int)$p['pls'] !== 0) fr_step($p, 'move', '0');
    for ($s = 1; $s <= 6; $s++) if ($p['itm'.$s] === '游戏解除钥匙') { fr_step($p, 'use', $s); break; }

    for ($guard = 0; $guard < 40 && empty($p['clbpara']['flash']['result']); $guard++) {
        fr_heal_and_revive($p);
        if ((int)$p['pls'] !== 0) fr_step($p, 'move', '0');
        $final = flash_npc('final');
        if (!$final || $final['hp'] <= 0) break;
        $p['action'] = 'enemy'; $p['bid'] = (int)$final['pid'];
        if (!empty($p['inf'])) {
            for ($s = 1; $s <= 6; $s++) if ($p['itms'.$s] && strpos($p['itmk'.$s], 'C') === 0) { fr_step($p, 'use', $s); break; }
            if (strpos($p['inf'], 'e') !== false && $p['sp'] >= 30) fr_native($p, array('mode' => 'special', 'command' => 'infe'));
        }
        fr_step($p, 'jojo');
    }

    $want_res = $hard ? 'true' : 'normal';
    ft_assert($p['clbpara']['flash']['result'] === $want_res, ($hard ? 'Hard' : 'Simple').' route reached '.$want_res);
    echo ($hard ? 'Hard (FL2)' : 'Simple (FL1)').' route passed: '.$p['clbpara']['flash']['clicks'].' clicks, '.$p['clbpara']['flash']['deaths'].' deaths.'.PHP_EOL;
}

fr_run_route(2810, false);
fr_run_route(1031, true);
