<?php
if (!defined('IN_GAME')) exit('Access Denied');

function flash_lock() {
    global $plock, $flash_lock_handle;
    if (is_resource($plock) || is_resource($flash_lock_handle)) return true;
    $flash_lock_handle = @fopen(GAME_ROOT.'gamedata/process.lock', 'ab');
    if (!$flash_lock_handle || !flock($flash_lock_handle, LOCK_EX)) return false;
    load_gameinfo();
    return true;
}

function flash_room($at) {
    $order = array_values(array_filter(array_keys($GLOBALS['xyinfo']), function ($id) {
        return is_int($id) && $id > 0 && $id <= 34;
    }));
    shuffle($order);
    return array(
        'start' => $at,
        'round_id' => bin2hex(random_bytes(12)),
        'order' => $order,
        'route' => '',
        'stage_floor' => 0,
        'npcs' => array(),
        'owner' => 0,
        'account_settled' => 0,
    );
}

function flash_sync_arealist() {
    global $gamevars, $arealist;
    if (empty($gamevars['flash']['order'])) return;
    // 无月之影(0)排在崩坏序列末尾，使原生 search/move/地图始终视原点为非禁区。
    $arealist = array_merge(array(-1), $gamevars['flash']['order'], array(0));
}

function flash_closed() {
    return array_slice($GLOBALS['gamevars']['flash']['order'] ?? array(), 0, max(0, (int)$GLOBALS['areanum']));
}

function flash_safe() {
    $order = $GLOBALS['gamevars']['flash']['order'] ?? array();
    return array_merge(array(0), array_values(array_diff($order, flash_closed())));
}

function flash_tier($p = null) {
    $deaths = $p ? (int)($p['clbpara']['flash']['deaths'] ?? 0) : 0;
    $p_stage = $p ? (int)($p['clbpara']['flash']['seal_stage'] ?? 0) : 0;
    $stage = max((int)($GLOBALS['gamevars']['flash']['stage_floor'] ?? 0), $p_stage);
    $step = max(1, (int)flash_cfg('deaths_per_tier'));
    return min(4, max((int)floor($deaths / $step), $stage));
}

function flash_npcs() {
    global $db, $tablepre;
    $all = array();
    $q = $db->query("SELECT * FROM {$tablepre}players WHERE type>0");
    while ($row = $db->fetch_array($q)) {
        $row['clbpara'] = get_clbpara($row['clbpara']);
        $all[(int)$row['pid']] = $row;
    }
    return $all;
}

function flash_npc($key) {
    $id = $GLOBALS['gamevars']['flash']['npcs'][$key] ?? 0;
    return $id ? fetch_playerdata_by_pid((int)$id) : null;
}

function flash_first_encounter_active($p = null) {
    return !$p || ((int)($p['clbpara']['flash']['deaths'] ?? 0) === 0 && empty($p['clbpara']['flash']['events']['first_step']));
}

function flash_ensure_jojo_claws(&$j) {
    if (!$j) return;
    // 斩系无限耐久('∞')在原生战斗中会扣减武器效果值导致利爪折断；使用高额数字耐久并兜底恢复。
    $j['wep'] = '利爪';
    $j['wepk'] = 'WK';
    $j['wepe'] = max(25, (int)($j['wepe'] ?? 25));
    $j['weps'] = 99999;
    $sk = (string)($j['wepsk'] ?? '');
    if (strpos($sk, 'r') === false) $sk .= 'r';
    $j['wepsk'] = $sk;
    if (empty($j['arbs']) || $j['arbk'] !== 'DB') {
        $j['arb'] = '小小的探险斗篷';
        $j['arbk'] = 'DB';
        $j['arbe'] = max(180, (int)($j['arbe'] ?? 180));
        $j['arbs'] = 99999;
        $j['arbsk'] = 'EH';
    } elseif ($j['arbs'] === '∞' || (int)$j['arbs'] < 1000) {
        $j['arbs'] = 99999;
    }
}

function flash_source($pool, $type, $sub) {
    static $pools;
    if (!$pools) {
        require GAME_ROOT.'gamedata/cache/npc_1.php';
        $pools['npc'] = $npcinfo;
        require GAME_ROOT.'gamedata/cache/addnpc_1.php';
        $pools['add'] = $anpcinfo;
        require GAME_ROOT.'gamedata/ruleset/ACDTS_298SP4/cache/npc_1.php';
        $pools['old'] = $npcinfo;
    }
    $base = $pools[$pool][$type];
    $npc = array_merge($base, $base['sub'][$sub]);
    unset($npc['sub']);
    $npc['type'] = (int)$type;
    return $npc;
}

function flash_spawn($spec, $key, $role, $place, $persist = false) {
    global $db, $tablepre, $gamevars, $now, $baseexp;
    $n = array_merge(create_dummy_playerdata(), $spec);
    if ($role === 'jojo') $n['type'] = 97;
    elseif ($role === 'final') $n['type'] = 96;
    elseif ($role === 'friend' && empty($n['type'])) $n['type'] = 98;
    elseif (empty($n['type'])) $n['type'] = 90;
    $n['pls'] = (int)$place;
    $n['pgroup'] = 0;
    $n['horizon'] = (int)($spec['horizon'] ?? 0);
    $n['endtime'] = $now;
    $n['validtime'] = $now;
    $n['hp'] = $n['mhp'];
    $n['sp'] = $n['msp'];
    $n['exp'] = max((int)($n['exp'] ?? 0), ((int)$n['lvl'] * 2 + 1) * max(9, (int)$baseexp));
    if (($n['gd'] ?? '') === 'r' || !in_array($n['gd'] ?? '', array('m', 'f'), true)) {
        $n['gd'] = mt_rand(0, 1) ? 'm' : 'f';
    }
    $n['clbpara'] = is_array($n['clbpara'] ?? null) ? $n['clbpara'] : array();
    $n['clbpara'] += array('skill' => array(), 'skillpara' => array(), 'charge1' => 0, 'charge2' => 0, 'charge3' => 0, 'charge4' => 0);
    $n['teamID'] = $n['teamPass'] = '';
    $n['action'] = '';
    $n['bid'] = 0;
    $n['state'] = 0;
    foreach (array('wp', 'wk', 'wg', 'wc', 'wd', 'wf') as $field) {
        if (!isset($spec[$field]) && empty($n[$field])) $n[$field] = $n['skill'] ?? 50;
    }
    require_once GAME_ROOT.'include/game/clubslct.func.php';
    // 保留 club 98（换装武器库，如 HOROU）与 club 99（二形态进化，如数据碎片/DF），普通社团正常授予技能。
    $club_id = (int)($n['club'] ?? 0);
    if ($club_id > 0 && $club_id < 90) {
        $old_gclub = $GLOBALS['club'] ?? 0;
        $GLOBALS['club'] = 0;
        $n['club'] = 0;
        changeclub($club_id, $n);
        $GLOBALS['club'] = $old_gclub;
    }
    if (!empty($n['clubskill']) || !empty($n['clubskillpara'])) customtclubskill($n);
    if ($role === 'jojo') flash_ensure_jojo_claws($n);
    $n['clbpara']['flash_npc'] = array('key' => $key, 'role' => $role, 'persist' => $persist);
    $row = player_format_with_db_structure($n);
    unset($row['pid']);
    $db->array_insert($tablepre.'players', $row);
    $n['pid'] = (int)$db->insert_id();
    if ($key !== '') $gamevars['flash']['npcs'][$key] = $n['pid'];
    return $n;
}

function flash_summon_enforcers(&$p, $route) {
    global $gamevars, $now;
    if (!empty($gamevars['flash']['route'])) {
        throw new RuntimeException('本局挑战路线已经确定，请寻找战场上的幻影执行官。');
    }
    $gamevars['flash']['route'] = $route;
    $gamevars['flash']['stage_floor'] = max((int)($gamevars['flash']['stage_floor'] ?? 0), $route === 'hard' ? 2 : 1);
    $p['clbpara']['flash']['events']['first_step'] = true;
    $safe = array_values(array_diff(flash_safe(), array(0, 34)));
    if (!$safe) $safe = array(0);
    shuffle($safe);
    for ($i = 0; $i < 3; $i++) {
        $sub = $route === 'hard' ? ($i + 3) : $i;
        $spec = flash_source('add', 7, $sub);
        if ($route === 'normal') {
            // 简单路线（FL1）调低旧执行官面板，保证新手靠常规商店与合成能顺畅拿首通奖励。
            $spec['mhp'] = 3800;
            $spec['att'] = 340;
            $spec['def'] = 300;
            $spec['skill'] = 200;
            $spec['wepe'] = min(320, (int)$spec['wepe']);
            $spec['itmsk1'] = 'v';
        } else {
            // 困难路线（FL2）完整保留朱鹮三人组的大房间技能与装备，并在 ID 卡附带真路线标记。
            for ($slot = 1; $slot <= 6; $slot++) {
                if (($spec['itm'.$slot] ?? '') === '社员专用的ID卡') $spec['itmsk'.$slot] = 'Z';
            }
        }
        $place = $safe[$i % count($safe)];
        $enforcer = flash_spawn($spec, 'enforcer'.$i, 'enforcer', $place, true);
        $enforcer['clbpara']['flash_npc']['route'] = $route;
        player_save($enforcer);
    }
    // 清理玩家背包和找回包裹中的另一枚印记，避免两条路线混刷。
    $other = $route === 'hard' ? '挑战者之印' : '挑战者之印Ⅱ';
    for ($slot = 1; $slot <= 6; $slot++) {
        if (($p['itm'.$slot] ?? '') === $other) flash_set_item($p, $slot);
    }
    foreach ($p['clbpara']['quest']['active'] ?? array() as $qid => &$q) {
        if (strpos($qid, 'FL_recover_') !== 0 || empty($q['loss']['bag'])) continue;
        $q['loss']['bag'] = array_values(array_filter($q['loss']['bag'], function ($it) use ($other) {
            return ($it['itm'] ?? '') !== $other;
        }));
    }
    unset($q);
    flash_mapitems_populate(array_values(array_diff(flash_safe(), array(0))), flash_tier($p), false);
    addnews($now, 'secphase', $p['name'], $p['nick'] ?? '');
    save_gameinfo();
}

function flash_awaken_final($route) {
    $final = flash_npc('final');
    if (!$final) return null;
    if ($route === 'hard') {
        $final['mhp'] = 24000;
        $final['hp'] = 24000;
        $final['att'] = 980;
        $final['def'] = 920;
        $final['skill'] = 780;
        $final['wp'] = $final['wk'] = $final['wg'] = $final['wc'] = $final['wd'] = $final['wf'] = 780;
        $final['wep'] = '缠藤重兵';
        $final['wepk'] = 'WK';
        $final['wepe'] = 820;
        $final['weps'] = 99999;
        $final['wepsk'] = 're';
        $final['arbe'] = 780;
    } else {
        $final['mhp'] = 5600;
        $final['hp'] = 5600;
        $final['att'] = 360;
        $final['def'] = 320;
        $final['skill'] = 220;
        $final['wp'] = $final['wk'] = $final['wg'] = $final['wc'] = $final['wd'] = $final['wf'] = 220;
        $final['wep'] = '缠藤重兵';
        $final['wepk'] = 'WK';
        $final['wepe'] = 300;
        $final['weps'] = 99999;
        $final['wepsk'] = 'r';
        $final['arbe'] = 240;
    }
    $final['pls'] = 0;
    $final['inf'] = '';
    $final['clbpara']['flash_npc']['route'] = $route;
    $final['clbpara']['flash_npc']['rewinds'] = 0;
    $final['clbpara']['flash_npc']['turns'] = 0;
    unset($final['clbpara']['flash_npc']['rewarded']);
    player_save($final);
    return $final;
}

function flash_world_reset(&$p = null, $initial = false) {
    global $gamevars, $db, $tablepre;
    flash_sync_arealist();
    $safe = array_values(array_diff(flash_safe(), array(0, 34)));
    if (!$safe) $safe = array(0);
    foreach (flash_npcs() as $n) {
        $meta = $n['clbpara']['flash_npc'] ?? array();
        if (empty($meta['persist'])) {
            $db->query("DELETE FROM {$tablepre}players WHERE pid=".(int)$n['pid']);
            continue;
        }
        if (($meta['role'] ?? '') === 'final') {
            $n['hp'] = $n['mhp'];
            $n['sp'] = $n['msp'];
            $n['pls'] = 0;
            $n['inf'] = '';
            $n['clbpara']['flash_npc']['rewinds'] = 0;
            $n['clbpara']['flash_npc']['turns'] = 0;
            unset($n['clbpara']['flash_npc']['rewarded']);
        } elseif (($meta['role'] ?? '') === 'jojo') {
            $n['pls'] = 0;
            flash_ensure_jojo_claws($n);
            if ($n['hp'] > 0) {
                $n['hp'] = $n['mhp'];
                $n['sp'] = $n['msp'];
                $n['inf'] = '';
            }
        } elseif ($n['hp'] > 0 && (int)$n['pls'] !== 0 && in_array((int)$n['pls'], flash_closed(), true)) {
            $n['pls'] = $safe[array_rand($safe)];
        }
        $n['action'] = '';
        $n['bid'] = 0;
        player_save($n);
    }
    if ($initial) {
        flash_spawn(array(
            'name' => '乔乔', 'gd' => 'f', 'icon' => 0, 'club' => 0,
            'mhp' => 3200, 'msp' => 400, 'att' => 360, 'def' => 280, 'lvl' => 30, 'skill' => 900, 'wk' => 120,
            'wep' => '利爪', 'wepk' => 'WK', 'wepe' => 25, 'weps' => 99999, 'wepsk' => 'r',
            'arb' => '小小的探险斗篷', 'arbk' => 'DB', 'arbe' => 180, 'arbs' => 99999, 'arbsk' => 'EH',
        ), 'jojo', 'jojo', 0, true);

        // 无月之影红暮：掉落普通路线『挑战者之印』、困难路线『挑战者之印Ⅱ』及旧解离素材『黑色碎片』。
        $crimson = flash_source('npc', 1, 0);
        $crimson['mhp'] = 5200;
        $crimson['att'] = 360;
        $crimson['def'] = 320;
        $crimson['skill'] = 200;
        $crimson['wepe'] = 320;
        $crimson['weps'] = 9999;
        $crimson['rage'] = 0;
        flash_set_item($crimson, 1, flash_item('挑战者之印', 'Y', 1, 1));
        flash_set_item($crimson, 2, flash_item('挑战者之印Ⅱ', 'Y', 1, 1));
        flash_set_item($crimson, 3, flash_item('黑色碎片', 'Y', 1, 1));
        for ($slot = 4; $slot <= 6; $slot++) flash_set_item($crimson, $slot);
        flash_spawn($crimson, 'crimson', 'crimson', 0, true);

        $final = flash_source('npc', 1, 0);
        $final = array_merge($final, array(
            'name' => '无面黑袍剪影', 'gd' => 'f', 'icon' => 0, 'club' => 0, 'clubskill' => array(), 'clubskillpara' => array(),
            'mhp' => 5600, 'att' => 360, 'def' => 320, 'skill' => 220,
            'wep' => '缠藤重兵', 'wepk' => 'WK', 'wepe' => 300, 'weps' => 99999, 'wepsk' => 'r',
            'arbe' => 240, 'arhe' => 160, 'arae' => 160, 'arfe' => 160, 'arte' => 1, 'artsk' => 'H',
        ));
        for ($slot = 0; $slot <= 6; $slot++) flash_set_item($final, $slot);
        flash_spawn($final, 'final', 'final', 0, true);

        foreach (flash_friends() as $key => $source) {
            flash_spawn(flash_source('add', $source[0], $source[1]), 'friend_'.$key, 'friend', 0, true);
        }
    }

    // 正常大房间生态：杂兵、全息幻象、真职人、杏仁豆腐、数据碎片（二形态掉歌词卡）、种火与英灵殿武神。
    foreach ($safe as $place) {
        for ($i = 0; $i < 2; $i++) flash_spawn(flash_source('npc', 90, mt_rand(0, 3)), '', 'minion', $place);
    }
    for ($i = 0; $i < 8; $i++) flash_spawn(flash_source('add', 2, $i % 8), '', 'holo', $safe[array_rand($safe)]);
    for ($i = 0; $i < 3; $i++) flash_spawn(flash_source('npc', 14, $i % 3), '', 'fragment', $safe[array_rand($safe)]);
    for ($i = 0; $i < 2; $i++) flash_spawn(flash_source('add', 11, $i % 3), '', 'elite', $safe[array_rand($safe)]);
    flash_spawn(flash_source('add', 5, 0), '', 'elite', $safe[array_rand($safe)]);
    flash_spawn(flash_source('add', 12, 0), '', 'elite', $safe[array_rand($safe)]);
    for ($i = 0; $i < 5; $i++) {
        $seed = flash_source('npc', 92, $i % 5);
        $seed['horizon'] = 1;
        flash_spawn($seed, '', 'fireseed', $safe[array_rand($safe)]);
    }
    for ($i = 0; $i < 3; $i++) {
        flash_spawn(flash_source('npc', 21, $i), '', 'valkyrie', 34);
    }

    if (flash_first_encounter_active($p)) {
        foreach (array(array('old', 5, 0), array('old', 5, 1), array('old', 6, 0)) as $i => $source) {
            flash_spawn(call_user_func_array('flash_source', $source), 'hazard'.$i, 'hazard', $safe[array_rand($safe)]);
        }
    } else {
        for ($i = 0; $i < 3; $i++) unset($gamevars['flash']['npcs']['hazard'.$i]);
    }

    flash_mapitems_reset($safe, $p, $initial);
    if (!$initial) flash_shop_reset();
    if ($p) {
        $s = &$p['clbpara']['flash'];
        $first_done = !flash_first_encounter_active($p);
        $first_move = !empty($s['events']['first_move']);
        $gate_opened = !empty($s['gate_opened']);
        $s['events'] = $first_done ? array('first_step' => true) : array('first_move' => $first_move);
        $s['gate_opened'] = $gate_opened;
        $s['scouted'] = array();
        $s['target'] = 0;
        $s['snare'] = 0;
        $p['clbpara']['smeo'] = array();
        unset($s['reset_world']);
    }
    save_gameinfo();
}

function flash_shop_reset() {
    global $db, $tablepre, $gamecfg;
    $db->query("DELETE FROM {$tablepre}shopitem");
    $file = config('shopitem', $gamecfg);
    foreach (openfile($file) as $line) {
        if (empty($line)) continue;
        $json_start = strpos($line, '{');
        $json_end = strrpos($line, '}');
        $json_content = '';
        if ($json_start !== false && $json_end !== false && $json_end > $json_start) {
            $json_content = substr($line, $json_start, $json_end - $json_start + 1);
            $line = substr($line, 0, $json_start).'JSON_PLACEHOLDER';
        }
        $parts = array_pad(explode(',', $line), 10, '');
        $itmpara = $parts[9] === 'JSON_PLACEHOLDER' ? $json_content : trim($parts[9]);
        list($kind, $num, $price, $area, $item, $itmk, $itme, $itms, $itmsk) = $parts;
        $kind = (int)$kind;
        if ($kind <= 0 || in_array($kind, array(19, 30), true)) continue;
        $db->array_insert($tablepre.'shopitem', array(
            'kind' => $kind, 'num' => (int)$num, 'price' => (int)$price, 'area' => (int)$area,
            'item' => $item, 'itmk' => $itmk, 'itme' => (int)$itme, 'itms' => $itms, 'itmsk' => $itmsk, 'itmpara' => $itmpara,
        ));
    }
}

function flash_mapitems_populate($safe, $max_tier, $include_base = true) {
    global $db, $tablepre;
    if (!$safe) $safe = array(0);
    foreach (openfile(GAME_ROOT.'gamedata/cache/mapitem_1.php') as $idx => $line) {
        if ($idx === 0 || empty(trim($line))) continue;
        $json_start = strpos($line, '{');
        $json_end = strrpos($line, '}');
        $json_content = '';
        if ($json_start !== false && $json_end !== false && $json_end > $json_start) {
            $json_content = substr($line, $json_start, $json_end - $json_start + 1);
            $line = substr($line, 0, $json_start).'JSON_PLACEHOLDER';
        }
        $parts = array_pad(explode(',', $line), 9, '');
        $itmpara = trim($parts[8] === 'JSON_PLACEHOLDER' ? $json_content : $parts[8]);
        list($ban, $place, $count, $name, $kind, $effect, $durability, $keys) = array_slice($parts, 0, 8);
        if ($name === '' || $name === '【动物团的七封请柬】' || strpos($kind, 'TO') === 0) continue;
        $ban = (int)$ban;
        if ($include_base) {
            if ($ban !== 99 && $ban > $max_tier) continue;
        } else {
            if ($ban === 99 || $ban !== $max_tier) continue;
        }
        $place = (int)$place;
        for ($i = 0; $i < (int)$count; $i++) {
            if ($place === 99) $dest = $safe[array_rand($safe)];
            elseif ($place === 0 || $place === 34) $dest = $place;
            else $dest = in_array($place, $safe, true) ? $place : $safe[array_rand($safe)];
            $db->array_insert($tablepre.'mapitem', array(
                'itm' => $name, 'itmk' => $kind, 'itme' => $effect, 'itms' => $durability,
                'itmsk' => $keys, 'pls' => $dest, 'itmpara' => $itmpara,
            ));
        }
    }
}

function flash_mapitems_reset($safe, $p = null, $initial = false) {
    global $db, $tablepre, $gamevars;
    $db->query("DELETE FROM {$tablepre}mapitem");
    if ($initial) {
        $db->query("DELETE FROM {$tablepre}maptrap");
        foreach (flash_cfg('mine_places') as $place) {
            $db->array_insert($tablepre.'maptrap', array(
                'itm' => '阔剑地雷', 'itmk' => 'TO', 'itme' => 1200, 'itms' => 1, 'itmsk' => '', 'pls' => $place, 'itmpara' => '',
            ));
        }
        $gamevars['flash']['mines_total'] = count(flash_cfg('mine_places'));
    }
    flash_mapitems_populate($safe, flash_tier($p), true);
    foreach (array_slice($safe, 0, 8) as $place) {
        foreach (array(flash_item('压缩饼干', 'HB', 100, 4), flash_item('混沌人肉探雷车', 'Y', 1, 1)) as $item) {
            $item['pls'] = $place;
            $item['itmpara'] = '';
            $db->array_insert($tablepre.'mapitem', $item);
        }
    }
    $pc = flash_item('移动PC', 'EE', 5, 1);
    $pc['pls'] = 0;
    $pc['itmpara'] = '';
    $db->array_insert($tablepre.'mapitem', $pc);
}

function flash_neighbours($place) {
    global $xyinfo;
    if (!isset($xyinfo[$place])) return array(0);
    $origin = explode('-', $xyinfo[$place]);
    $dist = array();
    foreach ($xyinfo as $id => $coords) {
        if (is_int($id) && $id !== $place && $id < 34) {
            $xy = explode('-', $coords);
            $dist[$id] = abs(ord($xy[0]) - ord($origin[0])) + abs((int)$xy[1] - (int)$origin[1]);
        }
    }
    asort($dist);
    return array_slice(array_keys($dist), 0, 6);
}

function flash_item($name, $kind, $effect, $amount, $keys = '', $para = array()) {
    return array('itm' => $name, 'itmk' => $kind, 'itme' => $effect, 'itms' => $amount, 'itmsk' => $keys, 'itmpara' => $para);
}

function flash_item_at($p, $slot) {
    $out = array();
    foreach (array('itm', 'itmk', 'itme', 'itms', 'itmsk', 'itmpara') as $f) $out[$f] = $p[$f.$slot] ?? '';
    $out['itmpara'] = get_itmpara($out['itmpara']);
    return $out;
}

function flash_set_item(&$p, $slot, $item = array()) {
    foreach (array('itm', 'itmk', 'itme', 'itms', 'itmsk', 'itmpara') as $f) {
        $p[$f.$slot] = $item[$f] ?? (in_array($f, array('itme', 'itms'), true) ? 0 : '');
    }
}

function flash_equipment($p, $slot) {
    $out = array();
    foreach (array('' => 'itm', 'k' => 'itmk', 'e' => 'itme', 's' => 'itms', 'sk' => 'itmsk', 'para' => 'itmpara') as $suffix => $f) {
        $out[$f] = $p[$slot.$suffix] ?? '';
    }
    $out['itmpara'] = get_itmpara($out['itmpara']);
    return $out;
}

function flash_set_equipment(&$p, $slot, $item) {
    foreach (array('' => 'itm', 'k' => 'itmk', 'e' => 'itme', 's' => 'itms', 'sk' => 'itmsk', 'para' => 'itmpara') as $suffix => $f) {
        $p[$slot.$suffix] = $item[$f] ?? (in_array($suffix, array('e', 's'), true) ? 0 : '');
    }
}

function flash_take(&$p, $item) {
    if (preg_match('/^(H|C|GB|WC|WD|WF)/', $item['itmk']) && $item['itms'] !== '∞') {
        for ($i = 1; $i <= 6; $i++) {
            $old = flash_item_at($p, $i);
            if (!$old['itms'] || $old['itms'] === '∞') continue;
            $a = $old;
            $b = $item;
            unset($a['itms'], $b['itms']);
            if ($a == $b) {
                $p['itms'.$i] += (int)$item['itms'];
                return true;
            }
        }
    }
    for ($i = 1; $i <= 6; $i++) {
        if (empty($p['itms'.$i])) {
            flash_set_item($p, $i, $item);
            return true;
        }
    }
    return false;
}

function flash_parcel_add(&$p, $items) {
    foreach ($items as $item) {
        if (!empty($item['itms']) && !flash_take($p, $item)) {
            $p['clbpara']['flash']['parcel'][] = $item;
        }
    }
}
