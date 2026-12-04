<?php
if(!defined('IN_GAME')) exit('Access Denied');

function build_skill_has($p, $sk) {
    $c = isset($p['clbpara']) ? $p['clbpara'] : array();
    if(!is_array($c)) $c = json_decode((string)$c, true);
    if(!empty($c['flash'])) return false;
    return !empty($c['skill']) && in_array('tl_build_'.$sk, $c['skill'], true);
}

function build_companion_skill_active($p) {
    return build_skill_has($p, 'companion');
}

function build_skill_log($p, $message) {
    global $log;
    $who = htmlspecialchars($p['nm'] ?? $p['name'] ?? '你', ENT_QUOTES, 'UTF-8');
    $log .= '<span class="clan">'.$who.'：'.$message.'</span><br>';
}

function build_skills_initialize(&$p, $user, &$depot_items = null) {
    global $db, $gtablepre;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    if(!empty($c['flash'])) return;

    $has_kiosk = build_skill_has($p, 'kiosk');
    $has_comp = build_companion_skill_active($p);
    $has_anchor = build_skill_has($p, 'anchor');
    if(!$has_kiosk && !$has_comp && !$has_anchor) return;

    $city = null;
    if($has_kiosk || $has_comp) {
        $raw_city = $user['citydata'] ?? null;
        if($raw_city === null && !empty($user['uid']) && isset($db)) {
            $res = $db->query("SELECT citydata FROM {$gtablepre}users WHERE uid=".(int)$user['uid'], 'SILENT');
            if($res && $db->num_rows($res)) {
                $r = $db->fetch_array($res);
                $raw_city = $r['citydata'] ?? '';
            }
        }
        if(is_string($raw_city) && $raw_city !== '') {
            $dec = json_decode($raw_city, true);
            if(is_array($dec)) $city = $dec;
        } elseif(is_array($raw_city)) {
            $city = $raw_city;
        }
    }

    if($has_kiosk) {
        $shop_lvl = 1;
        if(is_array($city)) {
            foreach(($city['buildings'] ?? array()) as $b) {
                if(($b['type'] ?? '') === 'shop') {
                    $shop_lvl = max($shop_lvl, (int)($b['level'] ?? 1));
                } elseif(($b['type'] ?? '') === 'wonder_underlink' && $b['row'] !== null) {
                    $shop_lvl = max($shop_lvl, 5);
                }
            }
        }
        $c['build_kiosk'] = array(
            'uses_left' => 2,
            'shop_lvl' => min(5, max(1, $shop_lvl)),
        );
    }

    if($has_comp) {
        $sec = null;
        if(is_array($city) && !empty($city['fireseeds']) && is_array($city['fireseeds'])) {
            $sec_id = $city['secretary_fid'] ?? null;
            if($sec_id !== null && isset($city['fireseeds'][$sec_id])) {
                $sec = $city['fireseeds'][$sec_id];
            } else {
                foreach($city['fireseeds'] as $fs) {
                    if($sec_id !== null && (int)($fs['id'] ?? -1) === (int)$sec_id) { $sec = $fs; break; }
                }
            }
            if(!$sec) $sec = reset($city['fireseeds']);
        }
        if(!$sec) {
            include_once GAME_ROOT.'./include/build/selfy.php';
            $uid_seed = (int)($user['uid'] ?? 1) * 97 + 13;
            $sec = array(
                'serial' => '#001',
                'name' => 'ΛДЙЖЮ',
                'memo' => '',
                'rarity' => 'R',
                'color' => 'B',
                'sf1' => build_selfy_random_code('B', $uid_seed),
            );
        }
        $c['build_comp'] = array(
            'steps' => 0,
            'mix_saves' => 4,
            'serial' => (string)($sec['serial'] ?? '#001'),
            'cipher' => (string)($sec['name'] ?? ($sec['cipher'] ?? 'ΛДЙЖЮ')),
            'memo' => (string)($sec['memo'] ?? ''),
            'rarity' => (string)($sec['rarity'] ?? 'R'),
            'color' => (string)($sec['color'] ?? 'B'),
            'sf1' => (string)($sec['sf1'] ?? ''),
        );
    }

    if($has_anchor) {
        $c['build_anchor'] = array(
            'sets_left' => 2,
            'jumps_left' => 1,
            'pls' => null,
        );
    }
}

function build_skill_command(&$p, $command, $input, $blocked = false) {
    global $log, $plsinfo, $arealist, $areanum, $hack, $db, $tablepre;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    if($blocked || !empty($p['action']) || !empty($p['itms0']) || (int)$p['hp'] <= 0) {
        $log .= '请先结束当前遭遇并收起手中的物品，再操作湾城技能。<br>';
        return;
    }
    if(!isset($input['bdskill_nonce']) || !is_scalar($input['bdskill_nonce']) || (string)$input['bdskill_nonce'] !== (string)($c['bdskill_nonce'] ?? 0)) {
        $log .= '状态已更新，请刷新面板后重试。<br>';
        return;
    }
    $c['bdskill_nonce'] = (int)($c['bdskill_nonce'] ?? 0) + 1;

    if($command === 'bdskill_kiosk' && build_skill_has($p, 'kiosk')) {
        $k = &$c['build_kiosk'];
        if((int)($k['uses_left'] ?? 0) <= 0) {
            $log .= '本局的街角补给站呼叫次数已用尽。<br>';
            return;
        }
        if((int)$p['rage'] < 20) {
            $log .= '呼叫街角补给站需要 20 点怒气。<br>';
            return;
        }
        $slot = 0;
        for($s = 1; $s <= 6; $s++) {
            if(empty($p['itms'.$s])) { $slot = $s; break; }
        }
        if(!$slot) {
            $log .= '背包已满，请先腾出一格空位再呼叫街角补给站。<br>';
            return;
        }
        $p['rage'] = (int)$p['rage'] - 20;
        $k['uses_left'] = (int)$k['uses_left'] - 1;
        $eff = min(330, 150 + 35 * max(1, (int)($k['shop_lvl'] ?? 1)));
        $p['itm'.$slot] = '湾城特制热便当';
        $p['itmk'.$slot] = 'HH';
        $p['itme'.$slot] = $eff;
        $p['itms'.$slot] = 2;
        $p['itmsk'.$slot] = 'v';
        $p['itmpara'.$slot] = array('fcg_phantom' => 1);
        build_skill_log($p, '街角铁卷门叮当升起，伴生店员递来一份热气腾腾的【湾城特制热便当】（效果 '.$eff.'，剩余呼叫 '.$k['uses_left'].' 次）！');
    } elseif($command === 'bdskill_anchor_set' && build_skill_has($p, 'anchor')) {
        $an = &$c['build_anchor'];
        if((int)($p['pgroup'] ?? 0) !== 0 || (int)$p['pls'] === 34) {
            $log .= '只能在常规地图区域架设天青锚点。<br>';
            return;
        }
        $pos = is_array($arealist) ? array_search((int)$p['pls'], $arealist) : false;
        if($pos !== false && $pos <= (int)$areanum && empty($hack)) {
            $log .= '当前区域已处于禁区，无法架设天青锚点。<br>';
            return;
        }
        if((int)($an['sets_left'] ?? 0) <= 0) {
            $log .= '本局架设天青锚点的次数已用尽。<br>';
            return;
        }
        $an['sets_left'] = (int)$an['sets_left'] - 1;
        $an['pls'] = (int)$p['pls'];
        $pname = htmlspecialchars($plsinfo[(int)$p['pls']] ?? ('#'.$p['pls']), ENT_QUOTES, 'UTF-8');
        build_skill_log($p, '在【'.$pname.'】立起一枚天青路标（身处该区域交战攻防 +10%，剩余架设 '.$an['sets_left'].' 次）。');
    } elseif($command === 'bdskill_anchor_jump' && build_skill_has($p, 'anchor')) {
        $an = &$c['build_anchor'];
        if((int)($p['pgroup'] ?? 0) !== 0) {
            $log .= '特殊视界中无法折返天青锚点。<br>';
            return;
        }
        if(empty($an['jumps_left'])) {
            $log .= '本局的天青锚点折返权限已经使用过了。<br>';
            return;
        }
        if(!isset($an['pls']) || $an['pls'] === null) {
            $log .= '尚未架设天青锚点。<br>';
            return;
        }
        $an['jumps_left'] = 0;
        $dest = (int)$an['pls'];
        $pos = is_array($arealist) ? array_search($dest, $arealist) : false;
        if(($pos !== false && $pos <= (int)$areanum && empty($hack)) || $dest === 34) {
            $dest = 0;
        }
        $p['pls'] = $dest;
        if(function_exists('lost_searchmemory')) lost_searchmemory('all', $p);
        else unset($c['smeo']);
        $recover = max(25, (int)round((int)$p['msp'] * 0.30));
        $p['sp'] = min((int)$p['msp'], (int)$p['sp'] + $recover);
        $pname = htmlspecialchars($plsinfo[$dest] ?? ('#'.$dest), ENT_QUOTES, 'UTF-8');
        build_skill_log($p, '循着天青桥墩的坐标折返至【'.$pname.'】，并恢复了 '.$recover.' 点体力！');
    } elseif($command === 'bdskill_radar' && (int)($c['boon_radar_left'] ?? 0) > 0) {
        $c['boon_radar_left'] = (int)$c['boon_radar_left'] - 1;
        $reports = array();
        if(isset($db)) {
            $self_pid = (int)($p['pid'] ?? 0);
            $res = $db->query("SELECT name,type,pls,lvl FROM {$tablepre}players WHERE hp>0 AND pid!={$self_pid} AND pgroup=0 ORDER BY type ASC, lvl DESC LIMIT 4", 'SILENT');
            if($res) {
                while($r = $db->fetch_array($res)) {
                    $pnm = htmlspecialchars($plsinfo[(int)$r['pls']] ?? ('#'.$r['pls']), ENT_QUOTES, 'UTF-8');
                    $tnm = htmlspecialchars((string)$r['name'], ENT_QUOTES, 'UTF-8');
                    $reports[] = '【'.$pnm.'】'.$tnm.'(Lv.'.(int)$r['lvl'].')';
                }
            }
        }
        $msg = $reports ? ('天青雷达捕获信标：'.implode('、', $reports).'。') : '天青雷达扫过常规频段，暂未发现其它活动信标。';
        build_skill_log($p, $msg.'（剩余扫描 '.(int)$c['boon_radar_left'].' 次）');
    }
}

function build_on_action(&$p) {
    global $nosta;
    if(!build_companion_skill_active($p)) return;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    if(empty($p['clbpara']['build_comp']) || !is_array($p['clbpara']['build_comp'])) {
        $p['clbpara']['build_comp'] = array('steps' => 0, 'mix_saves' => 4, 'serial' => '#001', 'cipher' => 'ΛДЙЖЮ', 'memo' => '', 'rarity' => 'R', 'color' => 'B', 'sf1' => '');
    }
    $comp = &$p['clbpara']['build_comp'];
    $comp['steps'] = (int)($comp['steps'] ?? 0) + 1;
    if($comp['steps'] < 12) return;
    $comp['steps'] = 0;

    $fixed = array();
    if(($p['wepk'] ?? 'WN') !== 'WN' && $p['weps'] !== $nosta && is_numeric($p['weps']) && (int)$p['weps'] > 0) {
        $p['weps'] = (int)$p['weps'] + 3;
        $fixed[] = '武器耐久+3';
    }
    if(($p['arbk'] ?? 'DN') !== 'DN' && $p['arbs'] !== $nosta && is_numeric($p['arbs']) && (int)$p['arbs'] > 0) {
        $p['arbs'] = (int)$p['arbs'] + 3;
        $fixed[] = '身体防具耐久+3';
    }
    if($fixed) {
        $label = htmlspecialchars($comp['memo'] !== '' ? $comp['memo'] : $comp['cipher'], ENT_QUOTES, 'UTF-8');
        build_skill_log($p, '随行的伴生小种火「'.$label.'」叮叮当当替你修补了装备（'.implode('、', $fixed).'）！');
    }
}

function build_find_rate($p, $find_obbs) {
    if(!build_skill_has($p, 'turf')) return $find_obbs;
    $pg = (int)($p['pgroup'] ?? 0);
    $urban = array(1,2,3,5,6,11,12,14,17,18,19,20,21,25,27,28,30,31,32);
    if($pg === 3 || ($pg === 0 && in_array((int)($p['pls'] ?? 0), $urban, true))) {
        return min(98, (int)$find_obbs + 8);
    }
    return $find_obbs;
}

function build_trap_defuse(&$p, $damage) {
    if($damage <= 0 || !build_skill_has($p, 'turf')) return $damage;
    if($damage >= (int)($p['mhp'] ?? 1)) return $damage;
    if(mt_rand(1, 100) <= 35) {
        $gain = mt_rand(80, 180);
        $p['money'] = (int)($p['money'] ?? 0) + $gain;
        build_skill_log($p, '凭借【街巷熟路】一脚踩住引信顺手拆除了陷阱，免受伤害并回收了 '.$gain.' 元零件费！');
        return 0;
    }
    return $damage;
}

function build_on_itemmix(&$p) {
    global $nosta;
    if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara']);
    $c = &$p['clbpara'];
    if(build_companion_skill_active($p) && (int)($c['build_comp']['mix_saves'] ?? 0) > 0 && $p['itms0'] !== $nosta && is_numeric($p['itms0']) && (int)$p['itms0'] > 0) {
        $c['build_comp']['mix_saves'] = (int)$c['build_comp']['mix_saves'] - 1;
        if(mt_rand(1, 100) <= 30) {
            $p['itms0'] = max((int)$p['itms0'] + 1, (int)ceil((int)$p['itms0'] * 1.20));
            build_skill_log($p, '伴生小种火扶稳了焊点，合成产物的耐久提升至 '.$p['itms0'].'！');
        }
    }
    if((int)($c['boon_mix_left'] ?? 0) > 0) {
        $c['boon_mix_left'] = (int)$c['boon_mix_left'] - 1;
        if((int)$p['itme0'] > 0) {
            $p['itme0'] = max((int)$p['itme0'] + 1, (int)ceil((int)$p['itme0'] * 1.15));
        }
        if($p['itms0'] !== $nosta && is_numeric($p['itms0']) && (int)$p['itms0'] > 0) {
            $p['itms0'] = max((int)$p['itms0'] + 1, (int)ceil((int)$p['itms0'] * 1.15));
        }
        build_skill_log($p, '湾城工坊赐福生效，合成产物的效果与耐久提升了 15%（剩余 '.(int)$c['boon_mix_left'].' 次）！');
    }
}

function build_up_kit_use($itmn, &$data) {
    global $log, $mode, $nosta;
    if($itmn < 1 || $itmn > 6) return false;
    $para = get_itmpara($data['itmpara'.$itmn] ?? '');
    if(empty($para['build_up_kit'])) return false;

    extract($data, EXTR_REFS);
    if($wepk !== 'WN' && !empty($weps)) {
        $wepe = (int)$wepe + 25;
        if($weps !== $nosta && is_numeric($weps)) $weps = (int)$weps + 10;
        $log .= '<span class="lime">你用【★湾城特制强化套件】加固了手持武器，效果 +25'.($weps !== $nosta ? '、耐久 +10' : '').'！</span><br>';
    } elseif($arbk !== 'DN' && !empty($arbs)) {
        $arbe = (int)$arbe + 25;
        if($arbs !== $nosta && is_numeric($arbs)) $arbs = (int)$arbs + 10;
        $log .= '<span class="lime">你用【★湾城特制强化套件】加固了身体防具，防御 +25'.($arbs !== $nosta ? '、耐久 +10' : '').'！</span><br>';
    } else {
        $log .= '请先装备一件武器或身体防具，再使用强化套件。<br>';
        $mode = 'command';
        return true;
    }

    $itm_ref = &${'itm'.$itmn};
    $itmk_ref = &${'itmk'.$itmn};
    $itme_ref = &${'itme'.$itmn};
    $itms_ref = &${'itms'.$itmn};
    $itmsk_ref = &${'itmsk'.$itmn};
    $itmpara_ref = &${'itmpara'.$itmn};
    if($itms_ref != $nosta) {
        $itms_ref = (int)$itms_ref - 1;
        if($itms_ref <= 0) {
            $itm_ref = $itmk_ref = $itmsk_ref = $itmpara_ref = '';
            $itme_ref = $itms_ref = 0;
        }
    }
    $mode = 'command';
    return true;
}

function build_shop_price($price, $p) {
    $c = isset($p['clbpara']) ? $p['clbpara'] : array();
    if(!is_array($c)) $c = json_decode((string)$c, true);
    if(($c['entry_boon_perk'] ?? '') === 'shop_discount_85') {
        return max(1, (int)ceil((int)$price * 0.85));
    }
    return $price;
}

function build_boon_immune_inf(&$pa) {
    if(!is_array($pa['clbpara'])) $pa['clbpara'] = get_clbpara($pa['clbpara'] ?? '');
    if(!empty($pa['clbpara']['boon_immune_inf'])) {
        unset($pa['clbpara']['boon_immune_inf']);
        build_skill_log($pa, '湾城生态赐福的净水滤层发动，替你抵御了一次异常状态侵袭！');
        return 1;
    }
    return 0;
}

function build_escape_doll_guard(&$p) {
    global $plsinfo;
    if((int)$p['hp'] <= 0 && empty($p['gg_flag']) && empty($p['clbpara']['kimi_overloaded'])) {
        if(!is_array($p['clbpara'])) $p['clbpara'] = get_clbpara($p['clbpara'] ?? '');
        if(!empty($p['clbpara']['boon_escape_doll'])) {
            unset($p['clbpara']['boon_escape_doll']);
            $p['hp'] = 1;
            $moved_note = '';
            if((int)($p['pgroup'] ?? 0) === 0) {
                if(!function_exists('get_safe_plslist')) include_once GAME_ROOT.'./include/game.func.php';
                $safe = function_exists('get_safe_plslist') ? get_safe_plslist(0) : array(0);
                if(!is_array($safe)) $safe = array(0);
                $cands = array();
                foreach($safe as $sp_pls) {
                    if((int)$sp_pls !== 34 && (int)$sp_pls !== (int)$p['pls']) $cands[] = (int)$sp_pls;
                }
                if($cands) {
                    $p['pls'] = $cands[array_rand($cands)];
                    if(function_exists('lost_searchmemory')) lost_searchmemory('all', $p);
                    $pnm = htmlspecialchars($plsinfo[(int)$p['pls']] ?? ('#'.$p['pls']), ENT_QUOTES, 'UTF-8');
                    $moved_note = '并借烟幕脱身至【'.$pnm.'】';
                }
            }
            build_skill_log($p, '怀中的湾城替身木偶应声碎裂，替你挡下致命一击保留 1 点生命'.$moved_note.'！');
            return true;
        }
    }
    return false;
}

function build_anchor_att_def($p, $val) {
    if(!build_skill_has($p, 'anchor')) return $val;
    if((int)($p['pgroup'] ?? 0) !== 0) return $val;
    $c = is_array($p['clbpara']) ? $p['clbpara'] : json_decode((string)($p['clbpara'] ?? ''), true);
    $apls = $c['build_anchor']['pls'] ?? null;
    if($apls !== null && (int)($p['pls'] ?? -1) === (int)$apls) {
        return (int)round($val * 1.10);
    }
    return $val;
}

function build_bigroom_companion($p) {
    if(!build_companion_skill_active($p)) return '';
    include_once GAME_ROOT.'./include/build/selfy.php';
    $c = is_array($p['clbpara']) ? $p['clbpara'] : get_clbpara($p['clbpara']);
    $comp = $c['build_comp'] ?? array('steps' => 0, 'mix_saves' => 4, 'serial' => '#001', 'cipher' => 'ΛДЙЖЮ', 'memo' => '', 'rarity' => 'R', 'color' => 'B', 'sf1' => '');
    $sf1 = (string)($comp['sf1'] ?? '');
    if($sf1 === '') $sf1 = build_selfy_random_code('B', 101);
    $img = 'build_avatar.php?code='.rawurlencode($sf1);
    $studio_url = build_selfy_studio_url($sf1);
    $serial = (string)($comp['serial'] ?? '#001');
    $cipher = (string)($comp['cipher'] ?? 'ΛДЙЖЮ');
    $memo = trim((string)($comp['memo'] ?? ''));
    $display_name = $memo !== '' ? ($cipher.'「'.$memo.'」') : $cipher;
    $short_name = $memo !== '' ? $memo : $cipher;
    $steps = (int)($comp['steps'] ?? 0);
    $saves = (int)($comp['mix_saves'] ?? 0);

    $lines = array(
        '「叽叽——已同步湾城工坊校准参数！再走 '.max(1, 12 - $steps).' 步就能帮大人敲敲装备铆钉啦！」',
        '「就算在大房间里，只要听见铁锤和风铃的声音，湾城的街灯就还在亮着哦。」',
        '「合成零件时交给我扶稳焊点吧，说不定能多省下几成损耗呢！」',
    );
    if(!empty($p['inf'])) {
        $line = '「监测到外伤信号……快找点补给包扎一下，别让露比小姐担心呀！」';
    } elseif((int)$p['hp'] * 5 < (int)$p['mhp'] * 2) {
        $line = '「警报叽！生命体征偏低，要不要先撤回安全街区喘口气？」';
    } else {
        $seed = abs((int)($p['pls'] ?? 0) + $steps * 5 + $saves);
        $line = $lines[$seed % count($lines)];
    }
    $meta = $serial.' '.$display_name.' · 修补进度 '.$steps.'/12 · 合成巧思 '.$saves.'/4';

    $actions = '<a href="build.php" target="_blank" rel="noopener" class="cmdbutton" style="text-decoration:none;display:inline-block">🏙️ 查看湾城</a> ';
    if($studio_url !== '') {
        $actions .= '<a href="'.htmlspecialchars($studio_url, ENT_QUOTES, 'UTF-8').'" target="_blank" rel="noopener" class="cmdbutton" style="text-decoration:none;display:inline-block">👗 纸娃娃工坊</a>';
    }

    return '<div id="flash-jojo" class="flash-jojo">'
        .'<button type="button" id="flash-jojo-toggle" class="flash-jojo__button flash-jojo__avatar" aria-expanded="false" aria-controls="flash-jojo-bubble" title="拖拽移动伴生小种火，点击打开互动">'
        .'<img src="'.htmlspecialchars($img, ENT_QUOTES, 'UTF-8').'" alt="'.htmlspecialchars($short_name, ENT_QUOTES, 'UTF-8').'">'
        .'<span class="flash-jojo__name" style="display:inline-block;margin-top:-16px;padding:1px 7px;border-radius:8px;background:rgba(14,24,38,.86);border:1px solid #4897b8;color:#dff6ff;font-size:12px">'.htmlspecialchars($short_name, ENT_QUOTES, 'UTF-8').'</span></button>'
        .'<div id="flash-jojo-bubble" class="flash-jojo__bubble" role="dialog" aria-label="伴生小种火互动" hidden>'
        .'<button type="button" class="flash-jojo__close" aria-label="收起对话">×</button>'
        .'<p class="flash-jojo__line">'.htmlspecialchars($line, ENT_QUOTES, 'UTF-8').'</p>'
        .'<p class="flash-jojo__meta">'.htmlspecialchars($meta, ENT_QUOTES, 'UTF-8').'</p>'
        .'<div style="margin-top:6px;display:flex;flex-wrap:wrap;gap:4px">'.$actions.'</div>'
        .'</div></div>';
}
