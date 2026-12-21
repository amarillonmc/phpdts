<?php
if (!defined('IN_GAME')) exit('Access Denied');

function flash_require_free_hands($p) {
    if (!empty($p['itms0'])) throw new RuntimeException('先处理眼前的物品（拾取、丢弃或喂给乔乔）。');
}

function flash_mines($place = null) {
    $rows = array();
    $q = $GLOBALS['db']->query('SELECT * FROM '.$GLOBALS['tablepre'].'maptrap'.($place === null ? '' : ' WHERE pls='.(int)$place));
    while ($row = $GLOBALS['db']->fetch_array($q)) {
        if (strpos((string)$row['itm'], '阔剑') !== false) $rows[] = $row;
    }
    return $rows;
}

function flash_after_action(&$p, $kind) {
    if (!flash_ready($p)) return;
    if ($kind !== 'battle') flash_erosion($p, $kind === 'explore');
    if (!flash_ready($p)) return;
    $j = flash_npc('jojo');
    if ($j && $j['hp'] > 0 && empty($p['clbpara']['flash']['jojo_missing'])) {
        $j['pls'] = in_array((int)$p['pls'], flash_closed(), true) ? 0 : (int)$p['pls'];
        player_save($j);
    }
    require_once GAME_ROOT.'include/game/aievent.func.php';
    aievent(25, $p);
}

function flash_trap(&$p, $certain = false, $search = false) {
    global $db, $tablepre;
    if ((!$search && !flash_first_encounter_active($p)) || (int)$p['pls'] === 0) return false;
    $mines = flash_mines($p['pls']);
    if (!$mines || (!$certain && mt_rand(1, 100) > 15)) return false;
    $item = $mines[0];
    $held = flash_item_at($p, 0);
    flash_set_item($p, 0, $item);
    $db->query("DELETE FROM {$tablepre}maptrap WHERE tid=".(int)$item['tid']);
    $jojo_here = empty($p['clbpara']['flash']['jojo_missing']) && ($j = flash_npc('jojo')) && $j['hp'] > 0;
    flash_say($jojo_here
        ? '脚下忽然传来一声令人头皮发麻的金属轻响——乔乔的猫耳骤然炸立：「旅人酱快趴下，是埋在死角的阔剑地雷的说——！！」'
        : '脚下忽然传来一声令人头皮发麻的金属轻响——暗处的绊线绷断，高伤阔剑地雷在咫尺之间轰然起爆！');
    require_once GAME_ROOT.'include/game/itemmain.func.php';
    trap($p);
    $p['clbpara']['flash']['events']['first_step'] = true;
    if (!flash_ready($p) || $p['hp'] <= 0) {
        flash_set_item($p, 0, $held);
    }
    flash_update_quests($p);
    return true;
}

function flash_move(&$p, $dest, $mode_type = 'move') {
    $s = &$p['clbpara']['flash'];
    flash_require_free_hands($p);
    $dest = (int)$dest;
    if (!ruleset_move_allowed_hook($p, $dest)) {
        throw new RuntimeException(!empty($s['snare']) ? '藤蔓还没松开。' : '那里已经崩坏，需要移动PC维持通路。');
    }
    if ($dest === (int)$p['pls']) throw new RuntimeException('你就在这里。');
    $cost = $mode_type === 'return' ? flash_cfg('return_sp') : ($mode_type === 'rush' ? flash_cfg('rush_sp') : 15);
    flash_pay($p, $cost);
    if ((int)$p['pls'] === 0 || $dest === 0) {
        $s['origin_trips'] = ($s['origin_trips'] ?? 0) + 1;
        if (!empty($s['gate_opened'])) $s['gate_trips'] = ($s['gate_trips'] ?? 0) + 1;
    }
    $p['pls'] = $dest;
    $p['action'] = '';
    $p['bid'] = 0;
    $s['target'] = 0;
    lost_searchmemory('all', $p);
    flash_say('你抵达了'.$GLOBALS['plsinfo'][$dest].'。');
    if (in_array($dest, flash_closed(), true)) {
        flash_say('乔乔停在边界外：「乔乔在这里等你的说！一定要回来牵手的说！」');
    }
    // 旧英灵殿门控（未佩戴 Untainted Glory 时按原生规则弹回安全区）。
    if ($dest === 34 && ($p['art'] ?? '') !== 'Untainted Glory') {
        $safe = array_values(array_diff(flash_safe(), array(0, 34)));
        $bounce = $safe ? $safe[array_rand($safe)] : 0;
        $p['pls'] = $bounce;
        if (function_exists('daily_bingo_visit')) daily_bingo_visit($p);
        flash_say('殿堂深处传来回响：「你还没有进入这里的资格。」回过神时，你已被送回'.$GLOBALS['plsinfo'][$bounce].'。');
        flash_after_action($p, 'move');
        return;
    }
    if (function_exists('daily_bingo_visit')) daily_bingo_visit($p);
    if (flash_first_encounter_active($p) && $dest !== 0) {
        if (empty($s['events']['first_move'])) {
            $s['events']['first_move'] = true;
            if (mt_rand(1, 100) <= 80) {
                $hazard = mt_rand(0, 3);
                if ($hazard !== 3 || !flash_trap($p, true)) {
                    if ($hazard === 3) $hazard = mt_rand(0, 2);
                    $n = flash_npc('hazard'.$hazard);
                    if ($n && $n['hp'] > 0) {
                        $n['pls'] = $dest;
                        player_save($n);
                        $jojo_here = empty($s['jojo_missing']) && ($j = flash_npc('jojo')) && $j['hp'] > 0;
                        flash_say('街角的空气骤然冷得像结了霜——本不该在刚开局便现身的压迫杀意迎面罩下，'.$n['name'].'的身影已堵死了前路！');
                        if ($jojo_here) {
                            flash_say('乔乔全身毛发倒竖，拽着你的袖口急退半步：「呜哇！是刚出门就会要命的危险家伙的说，小心先手袭击的说——！」');
                        }
                        flash_fight($p, (int)$n['pid'], false, 1, false, true);
                        return;
                    }
                }
            }
        } else {
            flash_trap($p);
        }
    }
    flash_after_action($p, 'move');
    if (!flash_ready($p)) return;

    // 气味侦察后的「循味赶往」：抵达后优先锁定当地关键目标进入原生遭遇界面。
    if ($mode_type === 'rush') {
        $candidates = array();
        foreach (flash_npcs() as $npc) {
            if ($npc['hp'] <= 0 || (int)$npc['pls'] !== $dest || (int)$npc['horizon'] !== (int)$p['horizon']) continue;
            if (!ruleset_encounter_allowed_hook($p, $npc)) continue;
            if (flash_is_key_scout_target($npc, $p)) $candidates[] = $npc;
        }
        if ($candidates) {
            $enemy = $candidates[array_rand($candidates)];
            if (empty($s['jojo_missing']) && ($j = flash_npc('jojo')) && $j['hp'] > 0) {
                flash_say('乔乔贴着墙根疾跑，黑尖猫耳直直锁定前方：「气味就停在这里了的说——捉住你了，'.$enemy['name'].'！」');
            }
            $p['action'] = 'enemy';
            $p['bid'] = (int)$enemy['pid'];
            $s['target'] = (int)$enemy['pid'];
            require_once GAME_ROOT.'include/game/revbattle.func.php';
            \revbattle\findenemy_rev($enemy);
        }
    }
}

function flash_is_key_scout_target($npc, $p = null) {
    $role = flash_role($npc);
    if (in_array($role, array('crimson', 'enforcer', 'fragment'), true)) return true;
    if ($role === 'final' && $p && !empty($p['clbpara']['flash']['gate_opened'])) return true;
    if (in_array((int)$npc['type'], array(1, 4, 7, 9, 12, 14), true)) return true;
    if ($p && (int)($p['clbpara']['flash']['target'] ?? 0) === (int)$npc['pid']) return true;
    return false;
}

function flash_scout(&$p) {
    $s = &$p['clbpara']['flash'];
    flash_require_free_hands($p);
    flash_pay($p, flash_cfg('scout_sp'));
    $found = array();
    $places = array();
    foreach (flash_npcs() as $npc) {
        if ($npc['hp'] <= 0 || !ruleset_encounter_allowed_hook($p, $npc)) continue;
        if (!flash_is_key_scout_target($npc, $p)) continue;
        $pls = (int)$npc['pls'];
        $loc = $GLOBALS['plsinfo'][$pls] ?? ('区域#'.$pls);
        $closed = in_array($pls, flash_closed(), true) ? '（崩坏）' : '';
        $found[] = $npc['name'].' → '.$loc.$closed;
        if ($pls !== (int)$p['pls'] && (!in_array($pls, flash_closed(), true) || !empty($s['path']))) {
            $places[$pls] = $loc;
        }
    }
    $s['scouted'] = array_slice(array_keys($places), 0, 6);
    if ($found) {
        flash_say('乔乔耸了耸鼻子：「闻到味道了的说！」');
        foreach ($found as $line) flash_say(' · '.$line);
        if ($s['scouted']) flash_say('可直接在移动栏选择「循味赶往」直达目标区域。');
    } else {
        flash_say('乔乔转了一圈耳朵：「附近暂时没有特别强烈的大家伙气味的说。」');
    }
}

function flash_explore(&$p, $count = 1) {
    global $log, $hack;
    $count = in_array((int)$count, array(1, 5, 10), true) ? (int)$count : 1;
    flash_require_free_hands($p);
    if (!ruleset_move_allowed_hook($p, (int)$p['pls']) && (int)$p['pls'] !== 0) {
        throw new RuntimeException('这里已经崩坏，请先离开或用移动PC维持通路。');
    }
    if ($p['sp'] < 15) throw new RuntimeException('体力不足 15 点，稍候恢复或使用补给再搜索。');

    $p['action'] = '';
    $p['bid'] = 0;
    $p['clbpara']['flash']['target'] = 0;
    $p['clbpara']['flash']['idle_at'] = $GLOBALS['now'];

    require_once GAME_ROOT.'include/game/search.func.php';
    $GLOBALS['pdata'] = &$p;
    foreach ($p as $k => &$v) $GLOBALS[$k] = &$v;
    unset($v);

    $old_hack = $hack;
    if (!empty($p['clbpara']['flash']['path'])) $hack = 1;
    $steps = 0;
    $start_pls = (int)$p['pls'];
    $saved_log = $log;
    try {
        for ($i = 0; $i < $count && flash_ready($p); $i++) {
            if ($p['sp'] < 15) break;
            $step_before_log = $log;
            search($p);
            $steps++;
            flash_progress_recovery($p, 1);
            if ($p['hp'] <= 0 || !flash_ready($p)) break;
            flash_after_action($p, 'explore');
            if ($p['hp'] <= 0 || !flash_ready($p)) break;
            // 一旦发现道具、遭遇敌人/尸体、踩中陷阱或位置改变，立即停在原生交互页面。
            if (!empty($p['itms0']) || !empty($p['action']) || (int)$p['pls'] !== $start_pls) {
                if ($count > 1) {
                    $delta = substr($log, strlen($step_before_log));
                    $jojo_here = empty($p['clbpara']['flash']['jojo_missing']) && ($j = flash_npc('jojo')) && $j['hp'] > 0 && !in_array($start_pls, flash_closed(), true);
                    $nose = $jojo_here
                        ? flash_html($steps > 1
                            ? '乔乔抽动小鼻子在街巷间连嗅了 '.$steps.' 圈，耳朵忽然啪地竖直：「旅人酱快看，这边的味道藏着东西的说！」'
                            : '乔乔刚耸了耸鼻子迈出一步，就拽住你的衣角：「就在脚边，闻到了的说！」').'<br>'
                        : '';
                    $badge = $steps > 1 ? '<span class="grey">（连续搜索第 '.$steps.' 次触发发现）</span><br>' : '';
                    $log = $saved_log.$nose.$badge.$delta;
                }
                break;
            }
            if ($count > 1) {
                // 折叠空搜的重复日志，避免连搜刷屏。
                $log = $saved_log;
            }
        }
    } finally {
        $hack = $old_hack;
    }
    $p['clbpara']['flash']['actions'] += max(1, $steps);
    if ($count > 1 && flash_ready($p) && empty($p['itms0']) && empty($p['action']) && (int)$p['pls'] === $start_pls) {
        $jojo_here = empty($p['clbpara']['flash']['jojo_missing']) && ($j = flash_npc('jojo')) && $j['hp'] > 0 && !in_array($start_pls, flash_closed(), true);
        flash_say($jojo_here
            ? '乔乔耸着鼻子把附近翻找了 '.$steps.' 遍，拍了拍斗篷上的灰：「闻过了的说，这一带暂时没有藏起来的新线索了的说。」'
            : '连续搜索了 '.$steps.' 次，周围暂时没有新的发现。');
    }
}

function flash_sweep(&$p) {
    flash_require_free_hands($p);
    $s = &$p['clbpara']['flash'];
    if ($p['sp'] < 30) throw new RuntimeException('扫荡至少需要 30 体力。');
    $p['pose'] = 1;
    $p['tactic'] = ($s['stance'] ?? 'attack') === 'suppress' ? 1 : 2;
    $batches = flash_cfg('sweep_batch');
    $cleared = 0;
    $gold = 0;
    $announced_lure = false;
    $jojo_here = empty($s['jojo_missing']) && ($j = flash_npc('jojo')) && $j['hp'] > 0 && (int)$j['pls'] === (int)$p['pls'] && !in_array((int)$p['pls'], flash_closed(), true);
    for ($i = 0; $i < $batches && flash_ready($p); $i++) {
        if ($p['sp'] < 30) break;
        if ($p['hp'] <= $p['mhp'] * flash_cfg('sweep_hp')) {
            flash_say('生命不足三成，扫荡已自动停下。');
            break;
        }
        $minions = array();
        $bosses = array();
        foreach (flash_npcs() as $n) {
            if ($n['hp'] <= 0 || (int)$n['pls'] !== (int)$p['pls'] || (int)$n['horizon'] !== (int)$p['horizon']) continue;
            if (!ruleset_encounter_allowed_hook($p, $n)) continue;
            if ((int)$n['type'] === 90 && flash_role($n) === 'minion') $minions[] = $n;
            else $bosses[] = $n;
        }
        if (!$minions) {
            if ($bosses) {
                $enemy = $bosses[array_rand($bosses)];
                $p['action'] = 'enemy';
                $p['bid'] = (int)$enemy['pid'];
                $s['target'] = (int)$enemy['pid'];
                flash_say($jojo_here
                    ? '杂兵已清开，乔乔耳朵猛地炸毛急刹住脚步：「等等的说！前面那个家伙的气味完全不一样——是 '.$enemy['name'].' 的说！」'
                    : '杂兵已清开，前方遭遇了 '.$enemy['name'].'！');
                require_once GAME_ROOT.'include/game/revbattle.func.php';
                \revbattle\findenemy_rev($enemy);
            } else {
                flash_say($cleared ? '附近的杂兵已经清空。' : '这一带没有可扫荡的杂兵。');
            }
            break;
        }
        if ($jojo_here && !$announced_lure) {
            $announced_lure = true;
            flash_say('乔乔压低耳朵抽动鼻子，敏捷地窜向街角：「跟紧乔乔的说！乔乔把杂兵引去撞成一团，旅人酱趁机收尾的说！」');
        }
        $enemy = $minions[array_rand($minions)];
        flash_fight($p, (int)$enemy['pid'], false, 2, true, false);
        $latest = fetch_playerdata_by_pid((int)$enemy['pid']);
        if ($latest && $latest['hp'] <= 0) {
            $cleared++;
            if (!empty($latest['money'])) {
                $gold += (int)$latest['money'];
                $p['money'] += (int)$latest['money'];
                $latest['money'] = 0;
                player_save($latest);
            }
            $p['action'] = '';
            $p['bid'] = 0;
            $GLOBALS['cmd'] = '';
        }
        flash_after_action($p, 'battle');
        if (!flash_ready($p) || !empty($p['action'])) break;
    }
    if ($cleared > 0) {
        flash_say($jojo_here
            ? '乔乔得意地叉起腰，粗尾巴一翘一翘：「哼哼，借敌制敌也是大人的拿手好戏的说！」（扫荡完成：击退 '.$cleared.' 名杂兵'.($gold ? '，收拢 '.$gold.' 元经费' : '').'）'
            : '扫荡完成：击退 '.$cleared.' 名杂兵'.($gold ? '，收拢 '.$gold.' 元经费' : '').'。');
    }
}

function flash_consume(&$p, $slot, $all = false) {
    if ($all || ($p['itms'.$slot] !== '∞' && --$p['itms'.$slot] <= 0)) {
        destory_single_item($p, $slot);
    }
}

function flash_feed(&$p, $slot) {
    $slot = (int)$slot;
    $s = &$p['clbpara']['flash'];
    $j = flash_npc('jojo');
    $item = flash_item_at($p, $slot);
    if (!$j || $j['hp'] <= 0 || !empty($s['jojo_missing']) || (int)$j['pls'] !== (int)$p['pls']) {
        throw new RuntimeException('先把乔乔找回来，或回到她身边。');
    }
    if (empty($item['itms']) || !preg_match('/^(W|D|A|H[HSB])/', $item['itmk'])) {
        throw new RuntimeException('她想要补给，或可以磨砺爪子的武器、防具。');
    }
    if (in_array($item['itm'], array('挑战者之印', '挑战者之印Ⅱ', '社员专用的ID卡', '游戏解除钥匙'), true)) {
        throw new RuntimeException('这件关键信物不能喂给乔乔。');
    }
    $power = max(1, (int)$item['itme']);
    if (strpos($item['itmk'], 'W') === 0) {
        $j['att'] += (int)ceil($power / 5);
        $j['wk'] += (int)ceil($power / 10);
        $j['mhp'] += $power;
    } elseif (preg_match('/^[DA]/', $item['itmk'])) {
        $j['def'] += (int)ceil($power / 3);
        $j['mhp'] += $power * 4;
    } else {
        $j['hp'] = min($j['mhp'], $j['hp'] + $power * 2);
        $s['food_buff'] = min(6, ($s['food_buff'] ?? 0) + 2);
    }
    $j['hp'] = min($j['mhp'], $j['hp'] + $power);
    $j['rage'] = min($GLOBALS['mrage'], $j['rage'] + 30);
    flash_ensure_jojo_claws($j);
    $s['fed'] = ($s['fed'] ?? 0) + 1;
    flash_consume($p, $slot, !preg_match('/^H/', $item['itmk']));
    flash_limit_stats($j);
    player_save($j);
    if (strpos($item['itmk'], 'W') === 0) {
        flash_say('乔乔双手接过'.$item['itm'].'，一本正经地拿爪子比划了两下，努力摆出可靠大人的架势：「哼哼，成色不错的战利品的说！交给乔乔拿来磨爪子，下次出击一定更锋利的说！」');
    } elseif (preg_match('/^[DA]/', $item['itmk'])) {
        flash_say('乔乔把'.$item['itm'].'往短斗篷旁比了比，装模作样地点头验收：「唔，大人同盟的护具储备又充实了的说！旅人酱放心，乔乔会好好收下这份装备的说！」');
    } elseif (preg_match('/药|针|绷带|急救|试剂/u', (string)$item['itm'])) {
        flash_say('乔乔盯着手里的'.$item['itm'].'，耳朵往后缩了缩又猛地挺直胸膛：「大、大人是不会怕苦的说！旅人酱看着好了，乔乔一口气就能用完的说！」');
    } elseif (preg_match('/饼干|甜|糖|巧克|蛋糕|布丁|团子|奶茶|汽水|果汁|可乐|冰淇淋|点心|果冻|薯片|饮料|咖啡|奶/u', (string)$item['itm'])) {
        flash_say('一看到'.$item['itm'].'，乔乔的黄绿眼睛瞬间亮了起来，两只黑尖猫耳和粗尾巴完全藏不住地欢快乱晃：「哇哇——这、这个真的可以给乔乔吃的说！？咳咳……才、才没有流口水呢，只是替大人同盟检查零食补给的说！诶嘿，超好吃的说♪」');
    } else {
        flash_say('乔乔捧过'.$item['itm'].'，猫耳噗地抖了两下，尾巴在身后偷偷摇个不停：「哇哇，旅人酱真懂事的说！吃饱喝足之后，乔乔也会打起十二分精神带路的说♪」');
    }
    if ($s['fed'] === 6) {
        flash_story($p, '踮起脚尖', '「乔乔有一位憧憬的大姐姐的说。总有一天，乔乔也会成为那样的大人的说！」她努力踮起脚，替你挡住迎面吹来的冷风。她生命充沛时，会帮你减轻受到的伤害。');
    }
}

function flash_use(&$p, $slot) {
    $slot = (int)$slot;
    if ($slot < 0 || $slot > 6 || empty($p['itms'.$slot])) throw new RuntimeException('这个位置没有物品。');
    $GLOBALS['pdata'] = &$p;
    foreach ($p as $k => &$v) $GLOBALS[$k] = &$v;
    unset($v);
    if (!function_exists('itemuse')) require_once GAME_ROOT.'include/game/item.main.php';
    itemuse($slot, $p);
}

function ruleset_itemuse_hook(&$p, $slot, $item) {
    global $db, $tablepre, $hack_obbs;
    $s = &$p['clbpara']['flash'];
    $name = (string)($item['itm'] ?? '');

    if ($name === '挑战者之印') {
        flash_summon_enforcers($p, 'normal');
        flash_consume($p, $slot, true);
        flash_story($p, '挑战者之印', '三位幻影执行官（御坂美琴、坂持金发、风见幽香）已进入战场！使用「气味侦察」定位他们，集齐三张『社员专用的ID卡』合成『游戏解除钥匙』吧。（1 禁商店与地图物资已开放）');
        return true;
    }
    if ($name === '挑战者之印Ⅱ') {
        flash_summon_enforcers($p, 'hard');
        flash_consume($p, $slot, true);
        flash_story($p, '挑战者之印Ⅱ · 朱鹮试炼', 'FP-T0KI「HOROU」、FP-TOK1「ORIHIME」与 FP-TO2I「SAYA」已进入战场！集齐她们的三张『社员专用的ID卡』合成钥匙，即可迎战真正的守门考官。（2 禁商店与地图物资已开放）');
        return true;
    }
    if ($name === '游戏解除钥匙') {
        if ((int)$p['pls'] !== 0) {
            throw new RuntimeException('钥匙正指向起点——请先回到「无月之影」，再使用『游戏解除钥匙』推开尽头的那扇门。');
        }
        $hard = ($GLOBALS['gamevars']['flash']['route'] ?? '') === 'hard' || strpos((string)($item['itmsk'] ?? ''), 'Z') !== false;
        if ($hard && !empty($s['jojo_missing'])) {
            throw new RuntimeException('乔乔还走散在无月之影里！先点击「找回走散的乔乔」，再和她一起推开门吧。');
        }
        $final = flash_npc('final');
        if ($final && $final['hp'] <= 0) {
            flash_consume($p, $slot, true);
            flash_finish($p, ($hard && empty($s['jojo_missing'])) ? 'true' : 'normal');
            return true;
        }
        $final = flash_awaken_final($hard ? 'hard' : 'normal');
        $s['gate_opened'] = true;
        $s['target'] = (int)$final['pid'];
        $p['action'] = 'enemy';
        $p['bid'] = (int)$final['pid'];
        flash_stage($p);
        flash_story($p, '无月之影尽头的门', $hard
            ? '钥匙插入锁孔，无月之影的尽头浮现出一扇门。门前静立着比乔乔高挑得多的无面黑袍剪影，兜帽阴影下隐约支起两片猫耳尖，不发一言，唯有手中缠藤重兵亮起七点微光。迎上那道深沉黑影的刹那，乔乔浑身一颤，本能地缩到你身后死死攥住你的衣摆，尾巴抖个不停，却还是咬着牙探出半个脑袋强撑大人的架势：「乔、乔乔才没有发抖呢！大人们就是要一边害怕一边保护旅人酱往前走的说……！」击败她即可推门离开（钥匙将在击败她后生效）。'
            : '钥匙插入锁孔，无月之影的尽头浮现出一扇门。乔乔抓紧你的手腕：「大人们就是要一边害怕一边往前走的说！」门前立着高挑的无面黑袍剪影，兜帽下露出两片猫耳尖，缠藤重兵亮起七点微光。击败她即可推门离开（钥匙将在击败她后生效）。');
        require_once GAME_ROOT.'include/game/revbattle.func.php';
        \revbattle\findenemy_rev($final);
        return true;
    }
    if ($name === '『G.A.M.E.O.V.E.R』') {
        flash_consume($p, $slot, true);
        flash_finish($p, 'easter', 'gameover');
        return true;
    }
    if ($name === '奇怪的按钮') {
        $dice = mt_rand(1, 10);
        if ($dice <= 5) {
            flash_consume($p, $slot, true);
            flash_finish($p, 'easter', 'button');
        } elseif ($dice <= 8) {
            flash_consume($p, $slot, true);
            flash_say('咦，按钮背面的标签写着「危险，勿触」……呜哇，按钮爆炸了！');
            flash_die($p, '奇怪的按钮爆炸', null, 30);
        } else {
            $p['sp'] = max(0, $p['sp'] - min(15, $p['sp']));
            flash_say('咔哒——按钮像是接触不良卡了一下，什么都没有发生，不过按钮没有坏，还能再按。');
        }
        return true;
    }
    if ($name === '【E.S.C.A.P.E】') {
        flash_consume($p, $slot, true);
        flash_finish($p, 'escape_bad', 'escape');
        return true;
    }
    if ($name === '杏仁豆腐的ID卡') {
        flash_consume($p, $slot, true);
        $p['money'] += 1500;
        flash_say('单人轮回无需开启死斗清场，你将这张 ID 卡折算成了 1500 元探险经费。');
        return true;
    }
    if ($name === '✦【自律AI呼唤器】') {
        throw new RuntimeException('这是单人轮回空间，外部自律 AI 无法接入这里。');
    }
    if ($name === '移动PC' || ($item['itmk'] ?? '') === 'EE') {
        if ((int)$item['itme'] <= 0) throw new RuntimeException('移动PC没电了。需要电池。');
        $p['itme'.$slot]--;
        if (mt_rand(0, 99) < $hack_obbs) {
            $s['path'] = true;
            flash_say('连接失败——这里根本没有「系统」。PC 强行维持了一条临时通路。崩坏区域仍然存在。');
        } else {
            flash_say('屏幕亮了一下。通路没能接上，电力却少了一格。');
        }
        $dice = mt_rand(0, 99);
        if ($dice < 5 && (int)$p['club'] !== 7) {
            destory_single_item($p, $slot);
            flash_say('外壳裂开，移动PC在你手中碎成了一地零件。');
        } elseif ($dice < 8 && (int)$p['club'] !== 7) {
            flash_say('屏幕里的裂缝伸了出来。');
            flash_die($p, '通路崩塌', null, 14);
        }
        return true;
    }
    if ($name === '混沌人肉探雷车') {
        $count = 0;
        foreach (flash_mines($p['pls']) as $trap) {
            $db->query("DELETE FROM {$tablepre}maptrap WHERE tid=".(int)$trap['tid']);
            $count++;
        }
        if (!$count) throw new RuntimeException('这一带没有阔剑地雷。');
        flash_consume($p, $slot);
        flash_say('探雷车驶过路口。'.$count.' 枚阔剑地雷被清除了。');
        flash_update_quests($p);
        return true;
    }
    return false;
}

function flash_update_quests(&$p) {
    quest_init_state($p['clbpara']);
    $s = &$p['clbpara']['flash'];
    $quests = &$p['clbpara']['quest'];
    foreach ($quests['completed'] as $qid => $unused) unset($quests['active'][$qid]);
    $ready = flash_ready($p) && $p['hp'] > 0;

    if (!isset($quests['completed']['FL_disarm']) && !isset($quests['active']['FL_disarm']) && $s['deaths'] >= 1) {
        $quests['active']['FL_disarm'] = array('need' => 3, 'progress' => 0);
    }
    if (!isset($quests['active']['FL_disarm'])) return;

    $remaining = count(flash_mines());
    if (!isset($GLOBALS['gamevars']['flash']['mines_total'])) {
        $GLOBALS['gamevars']['flash']['mines_total'] = $remaining;
        save_gameinfo();
    }
    $q = &$quests['active']['FL_disarm'];
    $q['need'] = max($remaining, (int)$GLOBALS['gamevars']['flash']['mines_total']);
    $q['progress'] = $q['need'] - $remaining;
    if (!$remaining && $ready) {
        unset($q);
        quest_complete('FL_disarm', $p);
        $p['money'] += 1500;
        flash_parcel_add($p, array(
            flash_item('非常食', 'HB', 788, 4),
            flash_item('全恢复药剂', 'Ca', 1, 2),
        ));
        flash_say('全部阔剑地雷已清除！搬运工送来了 1500 元经费与补给报酬。');
    }
}

function flash_claim(&$p, $qid) {
    $q = $p['clbpara']['quest']['active'][$qid] ?? null;
    if (!$q || isset($p['clbpara']['quest']['completed'][$qid]) || strpos($qid, 'FL_recover_') !== 0) {
        throw new RuntimeException('这份找回包裹不在进行中。');
    }
    if (($q['progress'] ?? 0) < ($q['need'] ?? 1)) {
        throw new RuntimeException('搬运工还在路上，再完成几次探索或战斗即可取回。');
    }
    quest_complete($qid, $p);
    foreach ($q['loss']['stats'] ?? array() as $key => $value) {
        $p[$key] += (int)floor($value * .75);
    }
    foreach ($q['loss']['skill'] ?? array() as $sk) {
        getclubskill($sk, $p['clbpara']);
    }
    foreach ($q['loss']['skillpara'] ?? array() as $sk => $params) {
        foreach ($params as $key => $value) {
            if (is_numeric($value)) $p['clbpara']['skillpara'][$sk][$key] = max($p['clbpara']['skillpara'][$sk][$key] ?? 0, $value);
        }
    }
    // 遗失的装备与道具 100% 原样返还，不削减辛苦合成的效果值或属性。
    $items = array_merge(array_values($q['loss']['equipment'] ?? array()), $q['loss']['bag'] ?? array());
    flash_limit_stats($p);
    flash_parcel_add($p, $items);
    flash_say('遗落的包裹找回来了！装备与关键物品完好无损（若背包已满，可在任务窗随时取出）。');
}

function flash_take_parcel(&$p, $idx) {
    $s = &$p['clbpara']['flash'];
    $idx = (int)$idx;
    if (!isset($s['parcel'][$idx])) throw new RuntimeException('这件包裹物品已经取出了。');
    $item = $s['parcel'][$idx];
    if (!flash_take($p, $item)) throw new RuntimeException('背包已满，请先腾出一个空位。');
    array_splice($s['parcel'], $idx, 1);
    flash_say('从寄存包裹中取出了 '.$item['itm'].'。');
}

function flash_talk(&$p, $key) {
    $n = flash_npc('friend_'.$key);
    $s = &$p['clbpara']['flash'];
    if (!$n || $n['hp'] <= 0 || (int)$n['pls'] !== (int)$p['pls']) throw new RuntimeException('那位旅人不在身旁。');
    if ($key === 'porter') {
        flash_story($p, '迷之搬运工', '「快递单上写着你的名字，那就没跑儿了。每次回溯遗落的装备和素材，只要在外面多走几步，我都会原样替你捡回来。」');
    } elseif ($key === 'nurse') {
        if (empty($s['events']['nursed'])) {
            $p['hp'] = $p['mhp'];
            $p['sp'] = $p['msp'];
            $p['inf'] = '';
            $j = flash_npc('jojo');
            if ($j && $j['hp'] > 0 && empty($s['jojo_missing'])) {
                $j['hp'] = $j['mhp'];
                $j['inf'] = '';
                player_save($j);
            }
            $s['events']['nursed'] = true;
            flash_story($p, '看护女仆 · 黑河', '「替您和身边的小姑娘都重新包扎好了，体力也恢复了。药箱每一轮只够用一次，请小心前路。」');
        } else {
            flash_story($p, '看护女仆 · 黑河', '「这一轮的药箱已经用完了。需要恢复的话，可以稍作等待或使用补给。」');
        }
    } elseif ($key === 'cook') {
        if (empty($s['events']['cooked'])) {
            $s['events']['cooked'] = true;
            flash_parcel_add($p, array(flash_item('两人份压缩饼干', 'HB', max(150, (int)($p['mhp'] * .5)), 6)));
            flash_story($p, '烹饪女仆 · 红烁', '「给您留了一份压缩饼干，还有一份给猫耳朵的小姑娘。她上次在这里站了很久，最后只要了半块。」乔乔在你背后拼命摇头。');
        } else {
            flash_story($p, '烹饪女仆 · 红烁', '「今天的点心已经装进您的行囊啦，记得分给那孩子一点哦。」');
        }
    }
}

function flash_action(&$p, $action, $arg, $extra = '') {
    $s = &$p['clbpara']['flash'];
    if ($s['result']) throw new RuntimeException('这一段旅程已经结束。');
    if ($action === 'revive') { flash_revive($p); return; }
    if ($action === 'keep') { flash_keep($p, $arg); return; }
    if ($s['pending']) throw new RuntimeException('先选择这次回溯要保留的东西。');
    if (!flash_ready($p)) throw new RuntimeException('你现在无法行动。');
    flash_update_quests($p);
    if (!in_array($action, array('journal', 'recall', 'native'), true)) $s['idle_at'] = $GLOBALS['now'];

    switch ($action) {
        case 'native': flash_native_command($p, $arg); break;
        case 'journal': $GLOBALS['log'] .= flash_journal_panel($p); break;
        case 'recall': flash_story($p, $s['scene']['title'], $s['scene']['text']); break;
        case 'move': flash_move($p, (int)$arg, 'move'); break;
        case 'rush': flash_move($p, (int)$arg, 'rush'); break;
        case 'return': flash_move($p, (int)$s['last_place'], 'return'); break;
        case 'scout': flash_scout($p); break;
        case 'explore':
            $n = $arg === '10' ? 10 : ($arg === '5' ? 5 : 1);
            flash_explore($p, $n);
            break;
        case 'burst':
            $target_id = (int)($p['bid'] ?: ($s['target'] ?? 0));
            if (!$target_id) throw new RuntimeException('当前没有正在交战的目标。');
            flash_fight($p, $target_id, false, flash_cfg('battle_batch'), true, false);
            flash_after_action($p, 'battle');
            break;
        case 'jojo':
            $target_id = (int)($p['bid'] ?: ($s['target'] ?? 0));
            if (!$target_id) {
                // 未锁定时尝试在同地点找一名可交战敌人让乔乔出击
                foreach (flash_npcs() as $n) {
                    if ($n['hp'] > 0 && (int)$n['pls'] === (int)$p['pls'] && (int)$n['horizon'] === (int)$p['horizon'] && ruleset_encounter_allowed_hook($p, $n)) {
                        $target_id = (int)$n['pid'];
                        break;
                    }
                }
            }
            if (!$target_id) throw new RuntimeException('附近没有可以让乔乔出击的目标。');
            flash_fight($p, $target_id, true, flash_cfg('battle_batch'), true, false);
            flash_after_action($p, 'battle');
            break;
        case 'sweep': flash_sweep($p); break;
        case 'stance':
            if (!in_array($arg, array('attack', 'suppress'), true)) throw new RuntimeException('选择一起攻击或挠痒牵制。');
            $s['stance'] = $arg;
            $p['pose'] = $arg === 'attack' ? 1 : 0;
            $p['tactic'] = $arg === 'attack' ? 2 : 1;
            flash_say('同行策略切换为：'.($arg === 'attack' ? '一起攻击' : '挠痒牵制').'。');
            break;
        case 'use': flash_use($p, (int)$arg); break;
        case 'feed': flash_feed($p, (int)$arg); break;
        case 'swap':
            require_once GAME_ROOT.'include/game/itemmain.func.php';
            change_subwep(2, $p);
            break;
        case 'unequip':
            if (!in_array($arg, array('wep', 'arb', 'arh', 'ara', 'arf', 'art'), true)) throw new RuntimeException('请选择身上的装备。');
            flash_require_free_hands($p);
            foreach (array($arg, $arg.'k', $arg.'e', $arg.'s', $arg.'sk', $arg.'para', 'itm0', 'itmk0', 'itme0', 'itms0', 'itmsk0', 'itmpara0') as $field) {
                $GLOBALS[$field] = &$p[$field];
            }
            require_once GAME_ROOT.'include/game/itemmain.func.php';
            itemoff($arg);
            break;
        case 'drop':
            $slot = (int)$arg;
            if ($slot < 0 || $slot > 6 || empty($p['itms'.$slot])) throw new RuntimeException('没有这件物品。');
            require_once GAME_ROOT.'include/game/itemmain.func.php';
            itemdrop('itm'.$slot, $p);
            break;
        case 'claim': flash_claim($p, $arg); break;
        case 'parcel': flash_take_parcel($p, (int)$arg); break;
        case 'talk': flash_talk($p, $arg); break;
        case 'attack_crimson':
            $c = flash_npc('crimson');
            if (!$c || $c['hp'] <= 0 || (int)$c['pls'] !== (int)$p['pls']) throw new RuntimeException('红暮已不在这里。');
            flash_say('无月之影的风声骤止。红暮按住武器抬起目光：「想拿走印记推开尽头那扇门，就先证明你有走出这里的本事。」');
            if (empty($s['jojo_missing']) && ($j = flash_npc('jojo')) && $j['hp'] > 0 && (int)$j['pls'] === (int)$p['pls']) {
                flash_say('乔乔耳朵绷紧，仍往前迈了半步替你压阵：「旅人酱别怕，大人同盟探险队是不会退缩的说！」');
            }
            $p['action'] = 'enemy';
            $p['bid'] = (int)$c['pid'];
            $s['target'] = (int)$c['pid'];
            require_once GAME_ROOT.'include/game/revbattle.func.php';
            \revbattle\findenemy_rev($c);
            break;
        case 'recover_jojo':
            if (empty($s['jojo_missing']) || (int)$p['pls'] !== 0) throw new RuntimeException('回到无月之影，找一找走散的她。');
            flash_pay($p, flash_cfg('return_sp'));
            $j = flash_npc('jojo');
            flash_ensure_jojo_claws($j);
            $j['hp'] = $j['mhp'];
            $j['sp'] = $j['msp'];
            $j['pls'] = 0;
            $j['inf'] = '';
            player_save($j);
            $s['jojo_missing'] = false;
            flash_story($p, '衣角上的小手', '「乔乔在这里的说……才、才没有迷路的说！」她抓住了你的衣角。这次先别松开。');
            break;
        case 'rewind':
            flash_die($p, '主动合上这一页');
            break;
        default:
            throw new RuntimeException('无法执行这项行动，请刷新页面。');
    }
    flash_update_quests($p);
}
