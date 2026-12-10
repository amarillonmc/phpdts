<?php
if(!defined('IN_GAME')) exit('Access Denied');

function raid_skill_has($p, $sk) {
    $c = isset($p['clbpara']) ? $p['clbpara'] : array();
    if(!is_array($c)) $c = json_decode((string)$c, true);
    if(!empty($c['flash'])) return false;
    return !empty($c['skill']) && is_array($c['skill']) && in_array('tl_raid_'.$sk, $c['skill'], true);
}

function raid_pouch_capacity($p) {
    if(raid_skill_has($p, 'pouch_3')) return 3;
    if(raid_skill_has($p, 'pouch_2')) return 2;
    if(raid_skill_has($p, 'pouch_1')) return 1;
    return 0;
}

function raid_bag_has_empty_slot($p) {
    global $nosta;
    for($s = 1; $s <= 6; $s++) {
        $sta = $p['itms'.$s] ?? 0;
        if(empty($p['itm'.$s]) || (empty($sta) && $sta !== $nosta && (string)$sta !== (string)$nosta)) {
            return true;
        }
    }
    return false;
}

function raid_skill_log($p, $message) {
    global $log;
    $who = htmlspecialchars(isset($p['nm']) && $p['nm'] !== '' ? $p['nm'] : (isset($p['name']) ? $p['name'] : '你'), ENT_QUOTES, 'UTF-8');
    $log .= '<span class="clan">'.$who.'：'.$message.'</span><br>';
}

function raid_give_entry_item(&$p, $item, &$depot_items = null) {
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

function raid_skills_initialize(&$p, $user, &$depot_items = null) {
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    if(!empty($c['flash'])) return;

    $cap = raid_pouch_capacity($p);
    $has_appraise = raid_skill_has($p, 'appraise');
    $has_ledger = raid_skill_has($p, 'ledger');
    $has_evade = raid_skill_has($p, 'evade');
    $has_seal = raid_skill_has($p, 'seal');
    $has_shackle = raid_skill_has($p, 'shackle');
    if($cap <= 0 && !$has_appraise && !$has_ledger && !$has_evade && !$has_seal && !$has_shackle) return;

    if(!isset($c['raid_tl']) || !is_array($c['raid_tl'])) $c['raid_tl'] = array();
    $tl = &$c['raid_tl'];

    if($cap > 0) {
        $tl['pouch'] = array();
        if($cap === 2) $p['money'] = (int)($p['money'] ?? 0) + 120;
        elseif($cap >= 3) $p['money'] = (int)($p['money'] ?? 0) + 300;
    }
    if($has_appraise) {
        $tl['appraise_left'] = 30;
        raid_give_entry_item($p, array(
            'itm' => '武器师安雅的奖赏',
            'itmk' => 'Y',
            'itme' => 1,
            'itms' => 1,
            'itmsk' => '',
            'itmpara' => '',
        ), $depot_items);
    }
    if($has_ledger) {
        $tl['looted_pids'] = array();
    }
    if($has_seal) {
        foreach(array('wp', 'wk', 'wg', 'wc', 'wd', 'wf') as $wf) {
            $p[$wf] = (int)($p[$wf] ?? 0) + 18;
        }
    }
    if($has_shackle) {
        $pendant_para = function_exists('compatible_json_encode')
            ? compatible_json_encode(array('raid_shackle' => 1))
            : json_encode(array('raid_shackle' => 1));
        raid_give_entry_item($p, array(
            'itm' => '崩裂的铁脚镣挂坠',
            'itmk' => 'A',
            'itme' => 1,
            'itms' => 1,
            'itmsk' => 'vZ',
            'itmpara' => $pendant_para,
        ), $depot_items);
    }
}

function raid_pouch_item_forbidden($item) {
    $sk = (string)($item['itmsk'] ?? '');
    if(strpos($sk, 'v') !== false || strpos($sk, 'V') !== false || strpos($sk, '^') !== false) return true;
    $para_raw = $item['itmpara'] ?? '';
    if(function_exists('fcg_phantom') && fcg_phantom($para_raw)) return true;
    if(function_exists('raid_is_protected_item') && raid_is_protected_item($item)) return true;
    $para = is_array($para_raw) ? $para_raw : json_decode((string)$para_raw, true);
    if(is_array($para) && (!empty($para['raid_part']) || !empty($para['raid_protected']))) return true;
    if(($item['itm'] ?? '') === '【源流折跃信标】') return true;
    return false;
}

function raid_skill_command(&$p, $command, $input, $blocked = false) {
    global $log, $nosta;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    $cap = raid_pouch_capacity($p);
    if($cap <= 0) return;

    if($blocked || !empty($p['action']) || !empty($p['itms0']) || (int)($p['hp'] ?? 0) <= 0
        || !empty($c['dialogue']) || !empty($c['noskip_dialogue'])) {
        $log .= '请先结束当前遭遇或对话并收起手中的物品，再操作折叠收纳夹。<br>';
        return;
    }
    if(!isset($input['rdskill_nonce']) || !is_scalar($input['rdskill_nonce'])
        || (string)$input['rdskill_nonce'] !== (string)($c['rdskill_nonce'] ?? 0)) {
        $log .= '收纳夹状态已更新，请刷新面板后重试。<br>';
        return;
    }
    $c['rdskill_nonce'] = (int)($c['rdskill_nonce'] ?? 0) + 1;
    if(!isset($c['raid_tl']['pouch']) || !is_array($c['raid_tl']['pouch'])) {
        $c['raid_tl']['pouch'] = array();
    }
    $pouch = &$c['raid_tl']['pouch'];

    if(preg_match('/^rdskill_pouch_put_([1-6])$/', $command, $m)) {
        $slot = (int)$m[1];
        $itms = $p['itms'.$slot] ?? 0;
        if(empty($p['itm'.$slot]) || (empty($itms) && $itms !== $nosta && (string)$itms !== (string)$nosta)) {
            $log .= '该背包栏位没有可存入的物品。<br>';
            return;
        }
        if(count($pouch) >= $cap) {
            $log .= '折叠收纳夹已满（当前容量 '.$cap.' 格）。<br>';
            return;
        }
        $item = array(
            'itm' => (string)$p['itm'.$slot],
            'itmk' => (string)$p['itmk'.$slot],
            'itme' => $p['itme'.$slot],
            'itms' => $p['itms'.$slot],
            'itmsk' => (string)$p['itmsk'.$slot],
            'itmpara' => $p['itmpara'.$slot] ?? '',
        );
        if(raid_pouch_item_forbidden($item)) {
            $log .= '灵魂绑定、诅咒、背包容器或受路线保护的特殊物品不能放入折叠收纳夹。<br>';
            return;
        }
        $pouch[] = $item;
        $p['itm'.$slot] = $p['itmk'.$slot] = $p['itmsk'.$slot] = $p['itmpara'.$slot] = '';
        $p['itme'.$slot] = $p['itms'.$slot] = 0;
        $nm = htmlspecialchars($item['itm'], ENT_QUOTES, 'UTF-8');
        $log .= '<span class="lime">你将【'.$nm.'】折入随身收纳夹（'.count($pouch).'/'.$cap.'）。</span><br>';
        return;
    }

    if(preg_match('/^rdskill_pouch_take_([0-2])$/', $command, $m)) {
        $idx = (int)$m[1];
        if(!isset($pouch[$idx]) || empty($pouch[$idx]['itm'])) {
            $log .= '收纳夹对应格位为空。<br>';
            return;
        }
        $dest = 0;
        for($s = 1; $s <= 6; $s++) {
            $s_sta = $p['itms'.$s] ?? 0;
            if(empty($p['itm'.$s]) || (empty($s_sta) && $s_sta !== $nosta && (string)$s_sta !== (string)$nosta)) {
                $dest = $s;
                break;
            }
        }
        if(!$dest) {
            $log .= '你的背包已满，请先腾出一个空位再取出收纳夹内的物品。<br>';
            return;
        }
        $item = $pouch[$idx];
        array_splice($pouch, $idx, 1);
        $p['itm'.$dest] = $item['itm'];
        $p['itmk'.$dest] = $item['itmk'];
        $p['itme'.$dest] = $item['itme'];
        $p['itms'.$dest] = $item['itms'];
        $p['itmsk'.$dest] = $item['itmsk'];
        $p['itmpara'.$dest] = $item['itmpara'] ?? '';
        $nm = htmlspecialchars((string)$item['itm'], ENT_QUOTES, 'UTF-8');
        $log .= '<span class="lime">你从随身收纳夹取出了【'.$nm.'】。</span><br>';
        return;
    }
}

function raid_skill_drop_pouch_on_death(&$pd) {
    global $db, $tablepre, $log, $nosta;
    if(!is_array($pd) || !empty($pd['type'])) return;
    if(!is_array($pd['clbpara'])) {
        $pd['clbpara'] = function_exists('get_clbpara') ? get_clbpara($pd['clbpara'] ?? '') : json_decode((string)($pd['clbpara'] ?? ''), true);
    }
    if(empty($pd['clbpara']['raid_tl']['pouch']) || !is_array($pd['clbpara']['raid_tl']['pouch'])) return;
    $pouch = $pd['clbpara']['raid_tl']['pouch'];
    $pd['clbpara']['raid_tl']['pouch'] = array();
    // 暴走笼中鸟正面抹杀不留尸且销毁全部携带物
    if(!empty($pd['clbpara']['raid']['bird_direct_hit']) || (int)($pd['state'] ?? 0) === 61) {
        return;
    }
    $dropped = 0;
    $pls = (int)($pd['pls'] ?? 0);
    foreach($pouch as $item) {
        if(empty($item['itm']) || empty($item['itmk'])) continue;
        $itms = $item['itms'] ?? 0;
        if(empty($itms) && $itms !== $nosta && (string)$itms !== (string)$nosta) continue;
        $para_val = $item['itmpara'] ?? '';
        if(is_array($para_val)) {
            $para_val = function_exists('compatible_json_encode') ? compatible_json_encode($para_val) : json_encode($para_val);
        }
        if(isset($db, $tablepre) && $pls >= 0 && $pls < 250) {
            $db->array_insert("{$tablepre}mapitem", array(
                'itm' => (string)$item['itm'],
                'itmk' => (string)$item['itmk'],
                'itme' => $item['itme'],
                'itms' => $item['itms'],
                'itmsk' => (string)($item['itmsk'] ?? ''),
                'itmpara' => (string)$para_val,
                'pls' => $pls,
            ));
            $dropped++;
        }
    }
    if($dropped > 0) {
        $who = htmlspecialchars((string)($pd['nm'] ?? $pd['name'] ?? '死者'), ENT_QUOTES, 'UTF-8');
        $log .= '<span class="yellow">'.$who.'随身折叠收纳夹中的 '.$dropped.' 件物品散落在了地面上！</span><br>';
    }
}

function raid_skill_find_rate($p, $find_obbs) {
    if(empty($p['type']) && raid_skill_has($p, 'appraise')) {
        return min(100, $find_obbs + 8);
    }
    return $find_obbs;
}

function raid_skill_on_ground_pickup(&$p) {
    global $log;
    if(!empty($p['type']) || !raid_skill_has($p, 'appraise')) return;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    if(!isset($p['clbpara']['raid_tl']) || !is_array($p['clbpara']['raid_tl'])) {
        $p['clbpara']['raid_tl'] = array('appraise_left' => 30);
    }
    $left = isset($p['clbpara']['raid_tl']['appraise_left']) ? (int)$p['clbpara']['raid_tl']['appraise_left'] : 30;
    if($left <= 0) return;
    $p['clbpara']['raid_tl']['appraise_left'] = $left - 1;
    $p['money'] = (int)($p['money'] ?? 0) + 25;
    $log .= '<span class="lime">「黑箱拆解」回收估价补贴：额外获得了 25 金钱！</span><br>';
}

function raid_skill_corpse_dice_bonus($p) {
    return (empty($p['type']) && raid_skill_has($p, 'ledger')) ? 6 : 0;
}

function raid_skill_on_corpse_loot(&$p, $corpse) {
    global $log;
    if(!empty($p['type']) || !raid_skill_has($p, 'ledger') || !is_array($corpse)) return;
    $cpid = (int)($corpse['pid'] ?? 0);
    if($cpid <= 0) return;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    if(!isset($p['clbpara']['raid_tl']['looted_pids']) || !is_array($p['clbpara']['raid_tl']['looted_pids'])) {
        $p['clbpara']['raid_tl']['looted_pids'] = array();
    }
    $looted = &$p['clbpara']['raid_tl']['looted_pids'];
    if(in_array($cpid, $looted, true) || count($looted) >= 24) return;
    $looted[] = $cpid;
    $sp_gain = max(1, (int)round(((int)($p['msp'] ?? 0)) * 0.08));
    if((int)($p['sp'] ?? 0) < (int)($p['msp'] ?? 0)) {
        $p['sp'] = min((int)$p['msp'], (int)$p['sp'] + $sp_gain);
    }
    $p['money'] = (int)($p['money'] ?? 0) + 40;
    $log .= '<span class="lime">「战场清点」你从遗物中清点出 40 金钱并恢复了 '.$sp_gain.' 点体力！</span><br>';
}

function raid_action_sp_cost(&$p, $costsp, $act) {
    if($act === 'move' && empty($p['type']) && raid_skill_has($p, 'evade')) {
        return max(1, (int)$costsp - 3);
    }
    return $costsp;
}

function raid_is_in_warn_area($p) {
    global $arealist, $areanum, $areaadd;
    if(!empty($p['type']) || (int)($p['pgroup'] ?? 0) !== 0) return false;
    if(empty($arealist) || !is_array($arealist) || !isset($areanum)) return false;
    $step = max(1, (int)($areaadd ?? 0));
    $warn = array_map('intval', array_slice($arealist, (int)$areanum + 1, $step));
    return in_array((int)($p['pls'] ?? -1), $warn, true);
}

function raid_skill_adjust_hitrate(&$pa, &$pd, $hitrate) {
    if(empty($pd['type']) && raid_skill_has($pd, 'evade')) {
        return max(5, $hitrate - 8);
    }
    return $hitrate;
}

function raid_active_rate_override(&$pa, &$pd) {
    if(empty($pa['type']) && raid_skill_has($pa, 'evade') && raid_is_in_warn_area($pa)) return 100;
    if(empty($pd['type']) && raid_skill_has($pd, 'evade') && raid_is_in_warn_area($pd)) return 0;
    return null;
}

function raid_skill_att_bonus(&$pa, $base_att) {
    if(empty($pa['type']) && raid_skill_has($pa, 'shackle')) {
        return (int)round($base_att * 1.10);
    }
    return $base_att;
}

function raid_skill_adjust_damage(&$pa, &$pd, $damage) {
    if($damage <= 0) return $damage;
    if(!empty($pa['_raid_seal_suppressed'])) {
        $damage = max(1, (int)round($damage * 0.94));
    }
    if(empty($pa['type']) && raid_skill_has($pa, 'seal') && (int)($pd['hp'] ?? 0) > (int)($pa['hp'] ?? 0)) {
        $damage = (int)round($damage * 1.10);
        $pd['_raid_seal_suppressed'] = 1;
    }
    if(empty($pa['type']) && raid_skill_has($pa, 'shackle') && (int)($pa['rp'] ?? 0) >= 100) {
        $damage = (int)round($damage * 1.08);
    }
    if(empty($pd['type']) && raid_skill_has($pd, 'evade') && raid_is_in_warn_area($pd)) {
        $damage = max(1, (int)round($damage * 0.88));
    }
    return $damage;
}

function raid_skills_battle_end(&$p) {
    unset($p['_raid_seal_suppressed']);
}

function raid_shackle_lines() {
    return array(
        '断裂的乌黑铁环入手极沉，裂口处还残留着高能场烧灼后的焦痕。',
        '你晃了晃半截锁链，里面早已没有困住任何飞鸟——只剩一声沉闷的金属回响。',
        '挂坠内侧刻着一行极细的遥测编号，那是芙蓉在风暴平息前最后一次校准的坐标。',
        '越是背负沉重报应的人，越能听见铁环深处细微的蜂鸣。',
        '曾有人试图用更重的枷锁留住失控的羽翼，最终连锁链本身也被风暴扯碎。',
        '指尖拂过冰冷的断口，你想起撤离信标亮起前一秒，身后整片街区化作白光的轰鸣。',
    );
}

function raid_ensure_shackle_dialogue($line_idx = null) {
    global $dialogues, $dialogue_branch;
    if(!isset($dialogues) || !is_array($dialogues)) $dialogues = array();
    if(!isset($dialogue_branch) || !is_array($dialogue_branch)) $dialogue_branch = array();
    $lines = raid_shackle_lines();
    $idx = ($line_idx !== null && isset($lines[(int)$line_idx])) ? (int)$line_idx : mt_rand(0, count($lines) - 1);
    $dialogues['raid_shackle_pendant'] = array(
        '<span class="clan b">【崩裂的铁脚镣挂坠】</span><br><br>'.$lines[$idx],
    );
    $dialogue_branch['raid_shackle_pendant'] = array(
        0 => '将挂坠佩戴至饰品栏',
        1 => '收起挂坠',
    );
}

function raid_special_item_use($itmn, &$data) {
    global $mode, $dialogue_id, $opendialog;
    $itmn = (int)$itmn;
    if($itmn < 1 || $itmn > 6) return false;
    $para = function_exists('get_itmpara') ? get_itmpara($data['itmpara'.$itmn] ?? '') : json_decode((string)($data['itmpara'.$itmn] ?? ''), true);
    if(empty($para['raid_shackle'])) return false;

    if(!is_array($data['clbpara'])) $data['clbpara'] = get_clbpara($data['clbpara']);
    if(!empty($data['clbpara']['flash'])) return false;
    if(!isset($data['clbpara']['raid_tl']) || !is_array($data['clbpara']['raid_tl'])) $data['clbpara']['raid_tl'] = array();

    $lines = raid_shackle_lines();
    $pick_idx = mt_rand(0, count($lines) - 1);
    $data['clbpara']['raid_tl']['pendant_slot'] = $itmn;
    $data['clbpara']['raid_tl']['pendant_line'] = $pick_idx;
    raid_ensure_shackle_dialogue($pick_idx);
    $data['clbpara']['dialogue'] = 'raid_shackle_pendant';
    $dialogue_id = 'raid_shackle_pendant';
    $opendialog = 'dialogue';
    $mode = 'command';
    return true;
}

function raid_shackle_apply_choice(&$p, $choice_idx) {
    global $log, $nosta;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $slot = (int)($p['clbpara']['raid_tl']['pendant_slot'] ?? 0);
    unset($p['clbpara']['raid_tl']['pendant_slot'], $p['clbpara']['raid_tl']['pendant_line']);
    unset($p['clbpara']['dialogue'], $p['clbpara']['noskip_dialogue']);
    if((int)$choice_idx === 0 && $slot >= 1 && $slot <= 6) {
        $para = function_exists('get_itmpara') ? get_itmpara($p['itmpara'.$slot] ?? '') : json_decode((string)($p['itmpara'.$slot] ?? ''), true);
        if(!empty($para['raid_shackle'])) {
            $old_art = array(
                'itm' => $p['art'] ?? '',
                'itmk' => $p['artk'] ?? '',
                'itme' => $p['arte'] ?? 0,
                'itms' => $p['arts'] ?? 0,
                'itmsk' => $p['artsk'] ?? '',
                'itmpara' => $p['artpara'] ?? '',
            );
            $p['art'] = $p['itm'.$slot];
            $p['artk'] = $p['itmk'.$slot];
            $p['arte'] = $p['itme'.$slot];
            $p['arts'] = $p['itms'.$slot];
            $p['artsk'] = $p['itmsk'.$slot];
            $p['artpara'] = $p['itmpara'.$slot] ?? '';
            if(!empty($old_art['itm']) && (!empty($old_art['itms']) || $old_art['itms'] === $nosta)) {
                $p['itm'.$slot] = $old_art['itm'];
                $p['itmk'.$slot] = $old_art['itmk'];
                $p['itme'.$slot] = $old_art['itme'];
                $p['itms'.$slot] = $old_art['itms'];
                $p['itmsk'.$slot] = $old_art['itmsk'];
                $p['itmpara'.$slot] = $old_art['itmpara'];
            } else {
                $p['itm'.$slot] = $p['itmk'.$slot] = $p['itmsk'.$slot] = $p['itmpara'.$slot] = '';
                $p['itme'.$slot] = $p['itms'.$slot] = 0;
            }
            $log .= '<span class="clan">你将【崩裂的铁脚镣挂坠】扣在了胸前。</span><br>';
            return true;
        }
    }
    $log .= '<span class="grey">你将冰冷的铁环断片重新收进贴身行囊。</span><br>';
    return true;
}
