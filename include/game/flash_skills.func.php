<?php
if(!defined('IN_GAME')) exit('Access Denied');

function flash_skill_has($p, $sk) {
    $c = isset($p['clbpara']) ? $p['clbpara'] : array();
    if(!is_array($c)) $c = json_decode((string)$c, true);
    if(!empty($c['flash'])) return false;
    return !empty($c['skill']) && in_array('tl_flash_'.$sk, $c['skill'], true);
}

function flash_jojo_skill_active($p) {
    return flash_skill_has($p, 'jojo') || flash_skill_has($p, 'jojo_swim');
}

function flash_skill_log($p, $message) {
    global $log;
    $who = htmlspecialchars($p['nm'] ?? $p['name'] ?? '你', ENT_QUOTES, 'UTF-8');
    $log .= '<span class="lime">'.$who.'：'.$message.'</span><br>';
}

function flash_skills_initialize(&$p, $user, &$depot_items = null) {
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    if(!empty($c['flash'])) return;

    $ach = is_array($user['achrev'] ?? null) ? $user['achrev'] : json_decode((string)($user['achrev'] ?? ''), true);
    if(!empty($ach[660]['l'])) $c['flash_ach660'] = 1;

    if(flash_jojo_skill_active($p)) {
        $c['flash_jojo'] = array(
            'state' => 'active',
            'pep' => 30,
            'fed' => 0,
            'tickle_uses' => flash_skill_has($p, 'jojo_swim') ? 2 : 0,
            'tickle_armed' => 0,
        );
    }
    if(flash_skill_has($p, 'bookmark')) {
        $c['flash_bm'] = array(
            'marks_left' => 2,
            'jumps_left' => 1,
            'mark' => null,
        );
    }
    if(flash_skill_has($p, 'glitch')) {
        $toy_para = array('flash_toy_button' => 1);
        $placed = 0;
        for($slot = 6; $slot >= 1; $slot--) {
            if(empty($p['itms'.$slot])) {
                $p['itm'.$slot] = '哑火的奇怪按钮';
                $p['itmk'.$slot] = 'Y';
                $p['itme'.$slot] = 1;
                $p['itms'.$slot] = 3;
                $p['itmsk'.$slot] = 'v';
                $p['itmpara'.$slot] = $toy_para;
                $placed = $slot;
                break;
            }
        }
        if(!$placed && is_array($depot_items)) {
            $depot_items[] = array(
                'itm' => '哑火的奇怪按钮',
                'itmk' => 'Y',
                'itme' => 1,
                'itms' => 3,
                'itmsk' => 'v',
                'itmpara' => $toy_para,
            );
        }
    }
}

function flash_skill_command(&$p, $command, $input, $blocked = false) {
    global $log, $nosta, $plsinfo, $arealist, $areanum, $hack;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    if($blocked || !empty($p['action']) || !empty($p['itms0']) || $p['hp'] <= 0) {
        $log .= '请先结束当前遭遇并收起手中的物品，再操作闪回技能。<br>';
        return;
    }
    if(!isset($input['flskill_nonce']) || !is_scalar($input['flskill_nonce']) || (string)$input['flskill_nonce'] !== (string)($c['flskill_nonce'] ?? 0)) {
        $log .= '状态已更新，请刷新面板后重试。<br>';
        return;
    }
    $c['flskill_nonce'] = (int)($c['flskill_nonce'] ?? 0) + 1;

    if(strpos($command, 'flskill_feed_') === 0 && flash_jojo_skill_active($p)) {
        $slot = substr($command, 13);
        if(!preg_match('/^[1-6]$/', $slot)) return;
        $j = &$c['flash_jojo'];
        if(($j['state'] ?? '') !== 'active') { $log .= '乔乔已经缩在包边睡着休息啦。<br>'; return; }
        if((int)($j['fed'] ?? 0) >= 5) { $log .= '乔乔揉着圆滚滚的小肚子摇摇头，本局已经吃饱啦。<br>'; return; }
        if(empty($p['itms'.$slot]) || !in_array($p['itmk'.$slot], array('HH', 'HS', 'HB'), true)) {
            $log .= '这件物品不是常规补给，没法分给乔乔当零食。<br>';
            return;
        }
        $food_name = htmlspecialchars((string)$p['itm'.$slot], ENT_QUOTES, 'UTF-8');
        if($p['itms'.$slot] != $nosta) {
            $p['itms'.$slot] = (int)$p['itms'.$slot] - 1;
            if($p['itms'.$slot] <= 0) {
                $p['itm'.$slot] = $p['itmk'.$slot] = $p['itmsk'.$slot] = $p['itmpara'.$slot] = '';
                $p['itme'.$slot] = $p['itms'.$slot] = 0;
            }
        }
        $j['fed'] = (int)($j['fed'] ?? 0) + 1;
        $j['pep'] = min(100, (int)($j['pep'] ?? 0) + 35);
        flash_skill_log($p, '把一份「'.$food_name.'」分给乔乔，她的猫耳开心地抖了抖！元气升至 '.$j['pep'].' / 100（投喂 '.$j['fed'].' / 5）。');
    } elseif($command === 'flskill_cure' && flash_jojo_skill_active($p)) {
        $j = &$c['flash_jojo'];
        if(($j['state'] ?? '') !== 'active') { $log .= '乔乔正在休息，暂时没法帮忙包扎。<br>'; return; }
        if((int)($j['pep'] ?? 0) < 50) { $log .= '乔乔的元气不足 50 点，先分一点补给给她吧。<br>'; return; }
        if(empty($p['inf'])) { $log .= '你身上没有需要包扎的普通伤口。<br>'; return; }
        $j['pep'] -= 50;
        $p['inf'] = '';
        $heal = max(20, (int)round($p['mhp'] * 0.08));
        $p['hp'] = min((int)$p['mhp'], (int)$p['hp'] + $heal);
        flash_skill_log($p, '乔乔踮起脚认真替你包扎好伤口，清除了普通异常状态并恢复 '.$heal.' 点生命！');
    } elseif($command === 'flskill_tickle' && flash_skill_has($p, 'jojo_swim')) {
        $j = &$c['flash_jojo'];
        if(($j['state'] ?? '') !== 'active') { $log .= '乔乔正在休息，无法发动挠痒牵制。<br>'; return; }
        if(!empty($j['tickle_armed'])) { $log .= '乔乔已经做好了挠痒牵制的准备。<br>'; return; }
        if((int)($j['tickle_uses'] ?? 0) <= 0) { $log .= '本局的挠痒牵制次数已经用完啦。<br>'; return; }
        if((int)($j['pep'] ?? 0) < 40) { $log .= '发动挠痒牵制需要 40 点元气。<br>'; return; }
        $j['pep'] -= 40;
        $j['tickle_uses'] = (int)$j['tickle_uses'] - 1;
        $j['tickle_armed'] = 1;
        flash_skill_log($p, '换上泳装的乔乔猫着腰藏进你的影子，准备在下一场交战发动「挠痒牵制」！');
    } elseif($command === 'flskill_mark' && flash_skill_has($p, 'bookmark')) {
        $bm = &$c['flash_bm'];
        if((int)($p['pgroup'] ?? 0) !== 0 || (int)$p['pls'] === 34) {
            $log .= '只能在常规地图区域夹入闪回书签。<br>';
            return;
        }
        $pos = is_array($arealist) ? array_search((int)$p['pls'], $arealist) : false;
        if($pos !== false && $pos <= (int)$areanum && empty($hack)) {
            $log .= '当前区域已处于禁区，无法夹入闪回书签。<br>';
            return;
        }
        if((int)($bm['marks_left'] ?? 0) <= 0) {
            $log .= '本局夹入闪回书签的次数已用尽。<br>';
            return;
        }
        $bm['marks_left'] = (int)$bm['marks_left'] - 1;
        $hp_floor = max(1, min((int)$p['hp'], (int)round($p['mhp'] * 0.55)));
        $sp_floor = max(1, min((int)$p['sp'], (int)round($p['msp'] * 0.85)));
        $bm['mark'] = array(
            'pls' => (int)$p['pls'],
            'hp_floor' => $hp_floor,
            'sp_floor' => $sp_floor,
            'inf' => (string)$p['inf'],
        );
        $pname = htmlspecialchars($plsinfo[(int)$p['pls']] ?? ('#'.$p['pls']), ENT_QUOTES, 'UTF-8');
        flash_skill_log($p, '在【'.$pname.'】夹入了一枚闪回书签（底线 HP '.$hp_floor.' / SP '.$sp_floor.'，剩余夹入 '.$bm['marks_left'].' 次）。');
    } elseif($command === 'flskill_jump' && flash_skill_has($p, 'bookmark')) {
        $bm = &$c['flash_bm'];
        if((int)($p['pgroup'] ?? 0) !== 0) {
            $log .= '特殊视界中无法翻回闪回书签。<br>';
            return;
        }
        if(empty($bm['jumps_left'])) {
            $log .= '本局的闪回书签已经翻回过一次了。<br>';
            return;
        }
        if(empty($bm['mark']) || !is_array($bm['mark'])) {
            $log .= '尚未夹入闪回书签。<br>';
            return;
        }
        if((int)$p['rage'] < 30) {
            $log .= '翻回闪回书签需要 30 点怒气。<br>';
            return;
        }
        $p['rage'] = (int)$p['rage'] - 30;
        $bm['jumps_left'] = 0;
        $dest = (int)$bm['mark']['pls'];
        $pos = is_array($arealist) ? array_search($dest, $arealist) : false;
        if(($pos !== false && $pos <= (int)$areanum && empty($hack)) || $dest === 34) {
            $dest = 0;
        }
        $p['pls'] = $dest;
        if(function_exists('lost_searchmemory')) lost_searchmemory('all', $p);
        else unset($c['smeo']);
        $p['hp'] = max((int)$p['hp'], min((int)$p['mhp'], (int)$bm['mark']['hp_floor']));
        $p['sp'] = max((int)$p['sp'], min((int)$p['msp'], (int)$bm['mark']['sp_floor']));
        $old_inf = (string)($bm['mark']['inf'] ?? '');
        $cur_inf = (string)$p['inf'];
        $kept_inf = '';
        for($i = 0, $len = strlen($cur_inf); $i < $len; $i++) {
            $ch = $cur_inf[$i];
            if(strpos($old_inf, $ch) !== false && strpos($kept_inf, $ch) === false) $kept_inf .= $ch;
        }
        $p['inf'] = $kept_inf;
        $pname = htmlspecialchars($plsinfo[$dest] ?? ('#'.$dest), ENT_QUOTES, 'UTF-8');
        flash_skill_log($p, '翻开夹着书签的那一页，身影在微光中闪回了【'.$pname.'】！');
    }
}

function flash_skills_battle_begin(&$pa, &$pd) {
    foreach(array(array(&$pa, &$pd), array(&$pd, &$pa)) as $pair) {
        $ally = &$pair[0];
        $foe = &$pair[1];
        if(flash_skill_has($ally, 'jojo_swim') && ($ally['clbpara']['flash_jojo']['state'] ?? '') === 'active' && !empty($ally['clbpara']['flash_jojo']['tickle_armed'])) {
            $ally['clbpara']['flash_jojo']['tickle_armed'] = 0;
            $foe['flash_tickled'] = 1;
            $foe_nm = htmlspecialchars($foe['nm'] ?? $foe['name'] ?? '对手', ENT_QUOTES, 'UTF-8');
            flash_skill_log($ally, '换上泳装的乔乔灵巧窜出，挠乱了'.$foe_nm.'的连击与追打节奏！');
        }
    }
}

function flash_skills_after_attack(&$p, &$enemy, $damage, $active) {
    if($p['hp'] <= 0 || $enemy['hp'] <= 0 || $damage <= 0 || !empty($p['is_counter']) || !empty($p['flash_jojo_followed'])) {
        return true;
    }
    if(flash_jojo_skill_active($p) && ($p['clbpara']['flash_jojo']['state'] ?? '') === 'active' && mt_rand(1, 100) <= 25) {
        $p['flash_jojo_followed'] = 1;
        $fed = (int)($p['clbpara']['flash_jojo']['fed'] ?? 0);
        $slash = min(160, max(12, (int)round(18 + 2.2 * (int)$p['lvl'] + 8 * $fed)));
        return fcg_direct_hit($p, $enemy, $slash, $active, '乔乔的轻抓');
    }
    return true;
}

function flash_jojo_lethal_guard(&$p) {
    if($p['hp'] <= 0 && empty($p['gg_flag']) && empty($p['clbpara']['kimi_overloaded']) && flash_jojo_skill_active($p) && ($p['clbpara']['flash_jojo']['state'] ?? '') === 'active') {
        $p['hp'] = 1;
        $p['clbpara']['flash_jojo']['state'] = 'resting';
        $p['clbpara']['flash_jojo']['tickle_armed'] = 0;
        flash_skill_log($p, '千钧一发之际，乔乔死死拽住你的衣角把你往后一拉！你以 1 点生命勉强站稳，耗尽力气的乔乔缩回包边休息了。');
        return true;
    }
    return false;
}

function flash_skills_battle_end(&$p) {
    unset($p['flash_tickled'], $p['flash_jojo_followed']);
}

function flash_toy_button_use($itmn, &$data) {
    global $log, $mode, $nosta, $now, $plsinfo;
    if($itmn < 1 || $itmn > 6) return false;
    $para = get_itmpara($data['itmpara'.$itmn] ?? '');
    if(empty($para['flash_toy_button'])) return false;

    extract($data, EXTR_REFS);
    if((int)$sp < 15) {
        $log .= '你连按下这枚哑火按钮的 15 点体力都挤不出来了。<br>';
        $mode = 'command';
        return true;
    }
    $sp = (int)$sp - 15;
    $itm_ref = &${'itm'.$itmn};
    $itmk_ref = &${'itmk'.$itmn};
    $itme_ref = &${'itme'.$itmn};
    $itms_ref = &${'itms'.$itmn};
    $itmsk_ref = &${'itmsk'.$itmn};
    $itmpara_ref = &${'itmpara'.$itmn};

    $log .= '你深吸一口气，按下了<span class="yellow">哑火的奇怪按钮</span>——<br>';
    $roll = mt_rand(1, 100);
    if($roll <= 20) {
        $hurt = min(50, max(0, (int)$hp - 1));
        $hp = (int)$hp - $hurt;
        $rage = min(255, (int)$rage + 40);
        $log .= '<span class="clan">按钮滋啦冒出一串塑料电火花，电得你手指发麻！生命减少 '.$hurt.' 点，怒气上升 40 点！</span><br>';
    } elseif($roll <= 45) {
        if((int)($pgroup ?? 0) === 0) {
            include_once GAME_ROOT.'./include/game/search.func.php';
            $safe = get_safe_plslist(0);
            $candidates = array();
            foreach($safe as $sp_pls) {
                if((int)$sp_pls !== 34 && (int)$sp_pls !== (int)$pls) $candidates[] = (int)$sp_pls;
            }
            if(!empty($candidates)) {
                $pls = $candidates[array_rand($candidates)];
                if(function_exists('lost_searchmemory')) lost_searchmemory('all', $data);
                $dest_nm = htmlspecialchars($plsinfo[$pls] ?? ('#'.$pls), ENT_QUOTES, 'UTF-8');
                $log .= '<span class="lime">脚下的地板忽然像舞台活板门一样弹开，把你一路抛到了【'.$dest_nm.'】！</span><br>';
            } else {
                $sp = min((int)$msp, (int)$sp + 80);
                $log .= '<span class="lime">按钮底下的弹簧卡在半空，反倒替你缓了口气，体力恢复 80 点！</span><br>';
            }
        } else {
            $sp = min((int)$msp, (int)$sp + 80);
            $log .= '<span class="lime">按钮底下的弹簧在异界卡了壳，反倒替你缓了口气，体力恢复 80 点！</span><br>';
        }
    } elseif($roll <= 70) {
        $bag_slot = 0;
        for($s = 1; $s <= 6; $s++) {
            if(empty(${'itms'.$s})) { $bag_slot = $s; break; }
        }
        if($bag_slot) {
            ${'itm'.$bag_slot} = '微焦的压缩饼干';
            ${'itmk'.$bag_slot} = 'HB';
            ${'itme'.$bag_slot} = 250;
            ${'itms'.$bag_slot} = 2;
            ${'itmsk'.$bag_slot} = '';
            ${'itmpara'.$bag_slot} = '';
            $log .= '<span class="lime">按钮底座弹开一格暗屉，掉出一包热乎乎的【微焦的压缩饼干】！</span><br>';
        } elseif(empty($itms0)) {
            $itm0 = '微焦的压缩饼干'; $itmk0 = 'HB'; $itme0 = 250; $itms0 = 2; $itmsk0 = ''; $itmpara0 = '';
            $log .= '<span class="lime">按钮底座弹出一包【微焦的压缩饼干】，直接塞进了你手里！</span><br>';
        } else {
            $hp = min((int)$mhp, (int)$hp + 180);
            $sp = min((int)$msp, (int)$sp + 180);
            $log .= '<span class="lime">按钮飘出一阵烤饼干的焦香，令你恢复了 180 点生命与体力！</span><br>';
        }
    } elseif($roll <= 85) {
        addnews($now, 'flash_toy_glitch', $name);
        $log .= '<span class="clan">远处的广播喇叭忽然传出一阵走音的电流杂讯，全场都听见了舞台穿帮的动静！</span><br>';
    } else {
        if(!empty($wepe) && $wepk !== 'WN') {
            $wepe = (int)$wepe + 25;
            $log .= '<span class="lime">按钮震出一枚备用垫片，你顺手嵌进武器里，武器效果提升了 25 点！</span><br>';
        } else {
            $money = (int)$money + 333;
            $log .= '<span class="lime">按钮底座震出了 333 元道具组零钱！</span><br>';
        }
    }

    if($itms_ref != $nosta) {
        $itms_ref = (int)$itms_ref - 1;
        if($itms_ref <= 0) {
            $log .= '<span class="grey">咔哒一声，哑火的奇怪按钮彻底散架成了一小撮塑料片。</span><br>';
            $itm_ref = $itmk_ref = $itmsk_ref = $itmpara_ref = '';
            $itme_ref = $itms_ref = 0;
        }
    }
    $mode = 'command';
    return true;
}

function flash_bigroom_companion($p) {
    if(!flash_jojo_skill_active($p)) return '';
    $c = is_array($p['clbpara']) ? $p['clbpara'] : get_clbpara($p['clbpara']);
    $j = $c['flash_jojo'] ?? array('state' => 'active', 'pep' => 30, 'fed' => 0, 'tickle_uses' => 0, 'tickle_armed' => 0);
    $swim = flash_skill_has($p, 'jojo_swim');
    $resting = ($j['state'] ?? '') !== 'active';
    $pep = (int)($j['pep'] ?? 0);
    $fed = (int)($j['fed'] ?? 0);
    $nonce = (int)($c['flskill_nonce'] ?? 0);
    $busy = (int)($p['hp'] ?? 0) <= 0 || !empty($p['action']) || !empty($p['itms0']);
    $img = $swim ? 'gamedata/ruleset/FLASH/img/jojo-chibi-swim.png' : 'gamedata/ruleset/FLASH/img/jojo-chibi.png';

    if($resting) {
        $line = '「刚才好险呀……乔乔把力气都用来拽住大人啦，先在包边眯一会儿哦。」';
        $meta = '退场休息中 · 已完成护主';
    } else {
        $lines = $swim ? array(
            '「新泳装轻飘飘的！大人要是遇到连击怪，乔乔随时能冲出去挠它痒痒哦！」',
            '「荷叶边没有沾到灰吧？跟在大人身边，大房间也像去海边郊游一样！」',
            '「有吃的可以分乔乔一口吗？攒够元气就能帮大人包扎和牵制敌人啦！」',
        ) : array(
            '「不管是哪里的战场，只要拽着大人的衣角就不会走丢啦！」',
            '「乔乔会乖乖跟在旁边帮忙轻抓的，遇到致命危险也会拉住大人哦！」',
            '「要是身上挂彩了，分乔乔一点零食攒够 50 元气就能包扎伤口啦！」',
        );
        if(!empty($c['flash_ach660'])) {
            $lines[] = '「大人，如果再看到奇怪的按钮，千万别乱按啦——上次连幻境天花板都被掀翻了喵！」';
        }
        if(!empty($p['inf'])) {
            $line = '「大人受伤啦！要是元气够 50 点，点一下包扎就能处理普通伤口哦！」';
        } elseif((int)$p['hp'] * 5 < (int)$p['mhp'] * 2) {
            $line = '「呼吸有点乱呢……别勉强硬撑，乔乔会盯紧大人的衣角的！」';
        } else {
            $seed = abs((int)($p['pls'] ?? 0) + $fed * 3 + (int)floor($pep / 15));
            $line = $lines[$seed % count($lines)];
        }
        $meta = ($swim ? '假日随行' : '小小随行').' · 元气 '.$pep.'/100 · 投喂 '.$fed.'/5';
        if($swim) {
            $meta .= ' · 牵制 '.(int)($j['tickle_uses'] ?? 0).'/2'.(!empty($j['tickle_armed']) ? '【已蓄势】' : '');
        }
    }

    $actions = '';
    if(!$resting) {
        if($fed < 5) {
            for($s = 1; $s <= 6; $s++) {
                if(!empty($p['itms'.$s]) && in_array($p['itmk'.$s], array('HH', 'HS', 'HB'), true)) {
                    $nm = htmlspecialchars((string)$p['itm'.$s], ENT_QUOTES, 'UTF-8');
                    $actions .= '<button type="button" class="cmdbutton" data-flskill="flskill_feed_'.$s.'" data-nonce="'.$nonce.'"'.($busy ? ' disabled' : '').'>投喂'.$nm.'</button> ';
                }
            }
        }
        $can_cure = !$busy && $pep >= 50 && !empty($p['inf']);
        $actions .= '<button type="button" class="cmdbutton" data-flskill="flskill_cure" data-nonce="'.$nonce.'"'.($can_cure ? '' : ' disabled').'>包扎普通异常(50元气)</button> ';
        if($swim) {
            $can_tickle = !$busy && $pep >= 40 && (int)($j['tickle_uses'] ?? 0) > 0 && empty($j['tickle_armed']);
            $tlabel = !empty($j['tickle_armed']) ? '挠痒牵制已蓄势' : '挠痒牵制(40元气)';
            $actions .= '<button type="button" class="cmdbutton" data-flskill="flskill_tickle" data-nonce="'.$nonce.'"'.($can_tickle ? '' : ' disabled').'>'.$tlabel.'</button> ';
        }
    }

    return '<div id="flash-jojo" class="flash-jojo'.($resting ? ' flash-jojo--missing' : '').'">'
        .'<button type="button" id="flash-jojo-toggle" class="flash-jojo__button" aria-expanded="false" aria-controls="flash-jojo-bubble" title="拖拽移动乔乔，点击打开互动">'
        .'<img src="'.$img.'" alt="乔乔"><span class="flash-jojo__name">乔乔'.($resting ? '·休息' : '').'</span></button>'
        .'<div id="flash-jojo-bubble" class="flash-jojo__bubble" role="dialog" aria-label="乔乔的随行互动" hidden>'
        .'<button type="button" class="flash-jojo__close" aria-label="收起对话">×</button>'
        .'<p class="flash-jojo__line">'.htmlspecialchars($line, ENT_QUOTES, 'UTF-8').'</p>'
        .'<p class="flash-jojo__meta">'.htmlspecialchars($meta, ENT_QUOTES, 'UTF-8').'</p>'
        .($actions !== '' ? '<div style="margin-top:6px;display:flex;flex-wrap:wrap;gap:4px">'.$actions.'</div>' : '')
        .'</div></div>';
}
