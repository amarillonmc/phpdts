<?php
if(!defined('IN_GAME')) exit('Access Denied');

function laika_skill_has($p, $sk) {
    $c = isset($p['clbpara']) ? $p['clbpara'] : array();
    if(!is_array($c)) $c = json_decode((string)$c, true);
    if(!empty($c['flash'])) return false;
    return !empty($c['skill']) && is_array($c['skill']) && in_array('tl_laika_'.$sk, $c['skill'], true);
}

function laika_skill_log($p, $message) {
    global $log;
    $who = htmlspecialchars(isset($p['nm']) && $p['nm'] !== '' ? $p['nm'] : (isset($p['name']) ? $p['name'] : '你'), ENT_QUOTES, 'UTF-8');
    $log .= '<span class="clan">'.$who.'：'.$message.'</span><br>';
}

function laika_give_entry_item(&$p, $item, &$depot_items = null) {
    $placed = 0;
    for($slot = 6; $slot >= 1; $slot--) {
        if(empty($p['itms'.$slot])) {
            $p['itm'.$slot] = $item['itm'];
            $p['itmk'.$slot] = $item['itmk'];
            $p['itme'.$slot] = $item['itme'];
            $p['itms'.$slot] = $item['itms'];
            $p['itmsk'.$slot] = $item['itmsk'];
            $p['itmpara'.$slot] = $item['itmpara'];
            $placed = $slot;
            break;
        }
    }
    if(!$placed && is_array($depot_items)) {
        $depot_items[] = $item;
    }
}

function laika_skills_initialize(&$p, $user, &$depot_items = null) {
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    if(!empty($c['flash'])) return;

    $has_scale = laika_skill_has($p, 'scale');
    $has_watch = laika_skill_has($p, 'watch');
    $has_orbit = laika_skill_has($p, 'orbit');
    $has_axiom = laika_skill_has($p, 'axiom');
    $has_wafuu = laika_skill_has($p, 'wafuu');
    if(!$has_scale && !$has_watch && !$has_orbit && !$has_axiom && !$has_wafuu) return;

    if(!isset($c['laika_tl']) || !is_array($c['laika_tl'])) $c['laika_tl'] = array();
    $tl = &$c['laika_tl'];

    if($has_scale) {
        $tl['scale_left'] = 2;
    }
    if($has_orbit) {
        $tl['orbit_steps'] = 0;
        $tl['orbit_ready'] = 0;
    }
    if($has_axiom) {
        $tl['axiom_15'] = 0;
        $tl['axiom_30'] = 0;
    }
    if($has_watch) {
        laika_give_entry_item($p, array(
            'itm' => '双面星轨怀表',
            'itmk' => 'Y',
            'itme' => 1,
            'itms' => 2,
            'itmsk' => 'v',
            'itmpara' => array('laika_watch' => 1),
        ), $depot_items);
    }
    if($has_wafuu) {
        laika_give_entry_item($p, array(
            'itm' => '没有温度的星屑披风扣',
            'itmk' => 'Y',
            'itme' => 1,
            'itms' => 3,
            'itmsk' => 'v',
            'itmpara' => array('laika_brooch' => 1),
        ), $depot_items);
    }
}

function laika_best_mastery_field($p) {
    $best = 'wp';
    $best_v = -1;
    foreach(array('wp', 'wk', 'wg', 'wc', 'wd', 'wf') as $sk) {
        $v = isset($p[$sk]) ? (int)$p[$sk] : 0;
        if($v > $best_v) {
            $best_v = $v;
            $best = $sk;
        }
    }
    return $best;
}

function laika_skill_command(&$p, $command, $input, $blocked = false) {
    global $log, $nosta;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    if($blocked || !empty($p['action']) || !empty($p['itms0']) || (int)$p['hp'] <= 0) {
        $log .= '请先结束当前遭遇并收起手中的物品，再拨动星辰天平。<br>';
        return;
    }
    if(!isset($input['lkskill_nonce']) || !is_scalar($input['lkskill_nonce']) || (string)$input['lkskill_nonce'] !== (string)($c['lkskill_nonce'] ?? 0)) {
        $log .= '状态已更新，请刷新面板后重试。<br>';
        return;
    }
    $c['lkskill_nonce'] = (int)($c['lkskill_nonce'] ?? 0) + 1;

    if(!laika_skill_has($p, 'scale')) return;
    if(!isset($c['laika_tl']) || !is_array($c['laika_tl'])) $c['laika_tl'] = array('scale_left' => 2);
    $tl = &$c['laika_tl'];
    $left = (int)($tl['scale_left'] ?? 0);
    if($left <= 0) {
        $log .= '本局星辰天平的观测次数已经用尽。<br>';
        return;
    }

    $paid_desc = '';
    if($command === 'lkskill_scale_hp') {
        $mhp = (int)($p['mhp'] ?? 0);
        if($mhp <= 120) {
            $log .= '当前生命上限不足以向星辰天平支付代价（需生命上限 > 120）。<br>';
            return;
        }
        $loss = max(1, (int)ceil($mhp * 0.10));
        if($mhp - $loss < 1) $loss = $mhp - 1;
        $p['mhp'] = $mhp - $loss;
        if((int)$p['hp'] > (int)$p['mhp']) $p['hp'] = (int)$p['mhp'];
        $paid_desc = '交出了 '.$loss.' 点生命上限';
    } elseif($command === 'lkskill_scale_itm') {
        $s1 = $p['itms1'] ?? 0;
        $sk1 = (string)($p['itmsk1'] ?? '');
        if((empty($s1) && $s1 !== $nosta) || empty($p['itm1'])) {
            $log .= '背包首格没有可供献祭的器物。<br>';
            return;
        }
        if(strpos($sk1, 'v') !== false || strpos($sk1, 'V') !== false) {
            $log .= '灵魂绑定或诅咒之物无法放上星辰天平。<br>';
            return;
        }
        $sac_name = htmlspecialchars((string)$p['itm1'], ENT_QUOTES, 'UTF-8');
        $p['itm1'] = $p['itmk1'] = $p['itmsk1'] = $p['itmpara1'] = '';
        $p['itme1'] = $p['itms1'] = 0;
        $paid_desc = '交出了【'.$sac_name.'】';
    } else {
        return;
    }

    $tl['scale_left'] = $left - 1;
    $p['sp'] = max((int)$p['sp'], (int)$p['msp']);
    $p['money'] = (int)($p['money'] ?? 0) + 400;
    $best_sk = laika_best_mastery_field($p);
    $p[$best_sk] = (int)($p[$best_sk] ?? 0) + 25;
    $sk_labels = array('wp' => '殴熟', 'wk' => '斩熟', 'wg' => '射熟', 'wc' => '投熟', 'wd' => '爆熟', 'wf' => '灵熟');
    $sk_label = isset($sk_labels[$best_sk]) ? $sk_labels[$best_sk] : '熟练';
    laika_skill_log($p, '星辰天平静止，'.$paid_desc.'；体力全满、获得 400 金钱且'.$sk_label.' +25（剩余 '.$tl['scale_left'].' 次）。');
}

function laika_ensure_watch_dialogue() {
    global $dialogues, $dialogue_branch;
    if(!isset($dialogues) || !is_array($dialogues)) $dialogues = array();
    if(!isset($dialogue_branch) || !is_array($dialogue_branch)) $dialogue_branch = array();
    $dialogues['laika_watch_offer'] = array(
        '<span class="clan b">【双面星轨】</span><br><br>怀表的表盖弹开，内侧掠过一片缩小的冷冽星空。<br>“哇呼～请选择你准备借用的那一段微光，连同它的反作用力一起。”',
    );
    $dialogue_branch['laika_watch_offer'] = array(
        0 => '星刃微光（12动内造成战斗伤害+22%，承受战斗伤害+12%）',
        1 => '曲率滑行（12动内跨图移动体力消耗归0，探索体力消耗+15）',
        2 => '星尘坍缩（12动内击败NPC金钱与经验+50%，补给恢复量-25%）',
    );
}

function laika_watch_apply_choice(&$p, $choice_idx) {
    global $log;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $idx = (int)$choice_idx;
    if(!in_array($idx, array(0, 1, 2), true)) return false;
    $names = array(
        0 => '星刃微光',
        1 => '曲率滑行',
        2 => '星尘坍缩',
    );
    $descs = array(
        0 => '造成战斗伤害 +22%，承受战斗伤害 +12%',
        1 => '跨图移动体力消耗归 0，探索体力消耗 +15',
        2 => '击败 NPC 金钱与经验 +50%，补给恢复量 -25%',
    );
    if(!isset($p['clbpara']['laika_tl']) || !is_array($p['clbpara']['laika_tl'])) $p['clbpara']['laika_tl'] = array();
    $p['clbpara']['laika_tl']['watch'] = array(
        'mode' => $idx,
        'name' => $names[$idx],
        'turns' => 12,
    );
    $log .= '<span class="clan">双面星轨指针停驻于【'.$names[$idx].'】（'.$descs[$idx].'，持续 12 次行动）。</span><br>';
    return true;
}

function laika_watch_mode($p) {
    if(!empty($p['type'])) return -1;
    $c = isset($p['clbpara']) ? $p['clbpara'] : array();
    if(!is_array($c)) $c = json_decode((string)$c, true);
    if(!empty($c['flash'])) return -1;
    $w = isset($c['laika_tl']['watch']) ? $c['laika_tl']['watch'] : null;
    if(!is_array($w) || (int)($w['turns'] ?? 0) <= 0) return -1;
    return (int)($w['mode'] ?? -1);
}

function laika_tick_watch(&$p) {
    global $log;
    if(!empty($p['type'])) return;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    if(empty($p['clbpara']['laika_tl']['watch']) || !is_array($p['clbpara']['laika_tl']['watch'])) return;
    $w = &$p['clbpara']['laika_tl']['watch'];
    $w['turns'] = (int)($w['turns'] ?? 0) - 1;
    if($w['turns'] <= 0) {
        $nm = htmlspecialchars((string)($w['name'] ?? '双面星轨'), ENT_QUOTES, 'UTF-8');
        unset($p['clbpara']['laika_tl']['watch']);
        $log .= '<span class="grey">怀表的指针归零，【'.$nm.'】的星轨偏折消散了。</span><br>';
    }
}

function laika_special_item_use($itmn, &$data) {
    global $log, $mode, $nosta, $dialogue_id, $opendialog;
    if($itmn < 1 || $itmn > 6) return false;
    $para = get_itmpara($data['itmpara'.$itmn] ?? '');
    $is_watch = !empty($para['laika_watch']);
    $is_brooch = !empty($para['laika_brooch']);
    if(!$is_watch && !$is_brooch) return false;

    if(!is_array($data['clbpara'])) $data['clbpara'] = get_clbpara($data['clbpara']);
    if(!empty($data['clbpara']['flash'])) return false;

    if($is_watch) {
        laika_ensure_watch_dialogue();
        $data['clbpara']['dialogue'] = 'laika_watch_offer';
        $data['clbpara']['noskip_dialogue'] = 'dialogue';
        $dialogue_id = 'laika_watch_offer';
        $opendialog = 'dialogue';
        $log .= '<span class="clan">你拨开了【双面星轨怀表】的冰冷表盖……</span><br>';
    } else {
        if((int)($data['sp'] ?? 0) <= 10) {
            $log .= '你的体力不足以叩响星屑披风扣（需体力 > 10）。<br>';
            $mode = 'command';
            return true;
        }
        $data['sp'] = (int)$data['sp'] - 10;
        $lvl = (int)($data['lvl'] ?? 1);
        $money = (int)($data['money'] ?? 0);
        $wepe = (int)($data['wepe'] ?? 0);
        $killnum = (int)($data['killnum'] ?? 0);
        $lines = array(
            '“哇呼～当前等级 '.$lvl.'。在群星的尺度里，勉强算是一粒看得见的微尘。”',
            '“哇呼～账面筹码 '.$money.'。即使全部堆在天平上，也压不下哪怕一秒的星轨。”',
            '“哇呼～手中兵刃的刻度是 '.$wepe.'。请继续打磨，直到它值得作为代价为止。”',
            '“哇呼～已记录的终点样本数 '.$killnum.'。前进总是建立在他物的静止之上。”',
            '“哇呼～心跳与呼吸仍在正常区间。趁着齿轮尚未合拢，再往前走一步吧。”',
            '“哇呼～披风内侧没有风，也没有回音。但刚才那 10 点体力，群星已经收下了。”',
        );
        $pick = $lines[mt_rand(0, count($lines) - 1)];
        $log .= '<span class="clan">'.htmlspecialchars($pick, ENT_QUOTES, 'UTF-8').'</span><br>';
        if(mt_rand(0, 1) === 0) {
            $rg = mt_rand(15, 25);
            $data['rage'] = min(255, (int)($data['rage'] ?? 0) + $rg);
            $log .= '<span class="lime">冷冽的星辉掠过指尖，你的怒气增加了 '.$rg.' 点！</span><br>';
        } else {
            $sg = mt_rand(20, 35);
            $data['mss'] = (int)($data['mss'] ?? 0) + $sg;
            $data['ss'] = (int)($data['ss'] ?? 0) + $sg;
            $log .= '<span class="lime">无声的天球余音在胸口回荡，歌魂与歌魂上限增加了 '.$sg.' 点！</span><br>';
        }
    }

    if($data['itms'.$itmn] != $nosta) {
        $data['itms'.$itmn] = (int)$data['itms'.$itmn] - 1;
        if($data['itms'.$itmn] <= 0) {
            $nm = htmlspecialchars((string)$data['itm'.$itmn], ENT_QUOTES, 'UTF-8');
            $log .= '<span class="grey">'.$nm.'化作细碎的星屑消散了。</span><br>';
            $data['itm'.$itmn] = $data['itmk'.$itmn] = $data['itmsk'.$itmn] = $data['itmpara'.$itmn] = '';
            $data['itme'.$itmn] = $data['itms'.$itmn] = 0;
        }
    }
    $mode = 'command';
    return true;
}

function laika_orbit_ready($p) {
    if(!laika_skill_has($p, 'orbit')) return false;
    $c = is_array($p['clbpara']) ? $p['clbpara'] : json_decode((string)($p['clbpara'] ?? ''), true);
    return !empty($c['laika_tl']['orbit_ready']);
}

function laika_action_sp_cost(&$p, $costsp, $act) {
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $wmode = laika_watch_mode($p);
    if($act === 'move') {
        if($wmode === 1) {
            return 0;
        }
        if(laika_orbit_ready($p)) {
            $p['clbpara']['laika_tl']['orbit_ready'] = 0;
            $p['clbpara']['laika_tl']['orbit_steps'] = 0;
            $p['_lk_orbit_move_used'] = 1;
            laika_skill_log($p, '【轨道惯性】借由逃逸余速滑行，本次跨图移动免除了体力消耗！');
            return 0;
        }
    } elseif($act === 'search') {
        if($wmode === 1) {
            return (int)$costsp + 15;
        }
    }
    return $costsp;
}

function laika_on_move_search(&$p, $act) {
    if(!empty($p['type'])) return;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    laika_tick_watch($p);

    if(!empty($p['_lk_orbit_move_used'])) {
        unset($p['_lk_orbit_move_used']);
        return;
    }
    if(!laika_skill_has($p, 'orbit')) return;
    if(!isset($p['clbpara']['laika_tl']) || !is_array($p['clbpara']['laika_tl'])) {
        $p['clbpara']['laika_tl'] = array('orbit_steps' => 0, 'orbit_ready' => 0);
    }
    $tl = &$p['clbpara']['laika_tl'];
    if(!empty($tl['orbit_ready'])) return;
    $tl['orbit_steps'] = (int)($tl['orbit_steps'] ?? 0) + 1;
    if($tl['orbit_steps'] >= 10) {
        $tl['orbit_steps'] = 0;
        $tl['orbit_ready'] = 1;
        laika_skill_log($p, '【轨道惯性】已充能完毕：下次跨图移动免体，或下次主动交战先制率 +15% 并于战后恢复体力！');
    }
}

function laika_active_rate_bonus(&$pa, &$pd) {
    if(!empty($pa['type']) || !laika_orbit_ready($pa)) return 0;
    $pa['_lk_orbit_combat'] = 1;
    return 15;
}

function laika_watch_adjust_damage(&$pa, &$pd, $damage) {
    $dmg = (int)$damage;
    if($dmg <= 0) return $dmg;
    if(laika_watch_mode($pa) === 0) {
        $dmg = (int)round($dmg * 1.22);
    }
    if(laika_watch_mode($pd) === 0) {
        $dmg = (int)round($dmg * 1.12);
    }
    return $dmg;
}

function laika_skills_battle_end(&$p, $is_initiator = 0) {
    if(!empty($p['type'])) return;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    laika_tick_watch($p);

    $used_orbit = !empty($p['_lk_orbit_combat']) || ($is_initiator && laika_orbit_ready($p));
    unset($p['_lk_orbit_combat']);
    if($used_orbit && laika_orbit_ready($p) && (int)($p['hp'] ?? 0) > 0) {
        $p['clbpara']['laika_tl']['orbit_ready'] = 0;
        $p['clbpara']['laika_tl']['orbit_steps'] = 0;
        $rec = max(1, (int)round(max(1, (int)($p['msp'] ?? 1)) * 0.12));
        $p['sp'] = min((int)$p['msp'], (int)$p['sp'] + $rec);
        laika_skill_log($p, '【轨道惯性】交战余速回收，恢复了 '.$rec.' 点体力！');
    }
}

function laika_watch_exp_bonus($pa, $pd, $expup) {
    if(empty($pa['type']) && !empty($pd['type']) && $expup > 0 && laika_watch_mode($pa) === 2) {
        return max(1, (int)ceil($expup * 1.5));
    }
    return $expup;
}

function laika_on_npc_kill(&$pa, &$pd) {
    if(!empty($pa['type']) || empty($pd['type'])) return;
    if(laika_watch_mode($pa) === 2 && (int)($pd['money'] ?? 0) > 0) {
        $pd['money'] = (int)round((int)$pd['money'] * 1.5);
    }
}

function laika_watch_heal_ratio($p) {
    return laika_watch_mode($p) === 2 ? 0.75 : 1.0;
}

function laika_on_level_up(&$p) {
    if(!empty($p['type']) || (int)($p['hp'] ?? 0) <= 0 || !laika_skill_has($p, 'axiom')) return;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    if(!isset($p['clbpara']['laika_tl']) || !is_array($p['clbpara']['laika_tl'])) {
        $p['clbpara']['laika_tl'] = array('axiom_15' => 0, 'axiom_30' => 0);
    }
    $tl = &$p['clbpara']['laika_tl'];
    $lvl = (int)($p['lvl'] ?? 1);
    foreach(array(15, 30) as $milestone) {
        $mkey = 'axiom_'.$milestone;
        if($lvl >= $milestone && empty($tl[$mkey])) {
            $tl[$mkey] = 1;
            $hp_rec = max(1, (int)round(max(1, (int)$p['mhp']) * 0.40));
            $sp_rec = max(1, (int)round(max(1, (int)$p['msp']) * 0.40));
            $p['hp'] = min((int)$p['mhp'], (int)$p['hp'] + $hp_rec);
            $p['sp'] = min((int)$p['msp'], (int)$p['sp'] + $sp_rec);
            $p['money'] = (int)($p['money'] ?? 0) + 500;
            $eq_notes = array();
            if(($p['wepk'] ?? 'WN') !== 'WN' && (int)($p['wepe'] ?? 0) > 0) {
                $add_w = min(100, max(15, (int)round((int)$p['wepe'] * 0.15)));
                $p['wepe'] = (int)$p['wepe'] + $add_w;
                $eq_notes[] = '武器效果+'.$add_w;
            }
            if(($p['arbk'] ?? 'DN') !== 'DN' && (int)($p['arbe'] ?? 0) > 0) {
                $add_a = min(100, max(15, (int)round((int)$p['arbe'] * 0.15)));
                $p['arbe'] = (int)$p['arbe'] + $add_a;
                $eq_notes[] = '身体防具+'.$add_a;
            }
            $eq_str = $eq_notes ? ('、'.implode('、', $eq_notes)) : '';
            laika_skill_log($p, '【公理回响·Lv.'.$milestone.'】群星承认了公理之外的成长：恢复 40% 命体、获得 500 金钱'.$eq_str.'！');
        }
    }
}
