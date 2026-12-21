<?php

if (!defined('IN_GAME')) {
    exit('Access Denied');
}

require_once GAME_ROOT.'./gamedata/ruleset/LAIKAADVENT/laika_1.php';

/*
 * 莱卡的进击 2.0 RuleSet 行为逻辑
 * Laika Advent 2.0 RuleSet behavior
 *
 * 所有持久状态均保存在玩家 clbpara['laika'] 中。
 * All persistent state is stored in clbpara['laika'].
 */

function laika_get_config($section = '')
{
    global $laika_mode_config;

    if (empty($laika_mode_config) || !is_array($laika_mode_config)) return Array();
    if ($section !== '') {
        return isset($laika_mode_config[$section]) && is_array($laika_mode_config[$section])
            ? $laika_mode_config[$section]
            : Array();
    }
    return $laika_mode_config;
}

function laika_html($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function laika_pick_copy($key, $seed = 0, $fallback = '')
{
    $copy = laika_get_config('copy');
    if (empty($copy[$key]) || !is_array($copy[$key])) return $fallback;
    $list = array_values($copy[$key]);
    $cnt = count($list);
    if ($cnt <= 0) return $fallback;
    $idx = abs(intval($seed)) % $cnt;
    return $list[$idx];
}

// 在整条玩家指令期间持有全局进程锁，保护团队齿轮的 JSON 读改写。
function laika_acquire_command_lock()
{
    global $laika_command_lock_handle;
    if (is_resource($laika_command_lock_handle)) return true;
    if (!defined('GAME_ROOT')) return false;

    $handle = @fopen(GAME_ROOT.'./gamedata/process.lock', 'ab');
    if (!$handle || !flock($handle, LOCK_EX)) {
        if ($handle) fclose($handle);
        return false;
    }
    $laika_command_lock_handle = $handle;

    if (function_exists('load_gameinfo')) load_gameinfo();
    return true;
}

function laika_command_lock_is_held()
{
    global $laika_command_lock_handle;
    return is_resource($laika_command_lock_handle);
}

function laika_release_command_lock()
{
    global $laika_command_lock_handle;
    if (!is_resource($laika_command_lock_handle)) return;
    flock($laika_command_lock_handle, LOCK_UN);
    fclose($laika_command_lock_handle);
    $laika_command_lock_handle = null;
}

function laika_init_state(&$data)
{
    $cfg = laika_get_config('blessing');

    if (!isset($data['clbpara']) || !is_array($data['clbpara'])) {
        $data['clbpara'] = get_clbpara(isset($data['clbpara']) ? $data['clbpara'] : Array());
    }
    if (empty($data['clbpara']['laika']) || !is_array($data['clbpara']['laika'])) {
        $data['clbpara']['laika'] = Array();
    }

    $state = &$data['clbpara']['laika'];
    if (empty($state['version']) || intval($state['version']) < 2) $state['version'] = 2;
    if (!isset($state['actions'])) $state['actions'] = 0;
    if (!isset($state['npc_tax_points'])) {
        // 兼容 v1 的 npc_tax_count（旧 5 只 = 15 分，每只折合 3 分）
        $state['npc_tax_points'] = isset($state['npc_tax_count']) ? intval($state['npc_tax_count']) * 3 : 0;
    }
    if (!isset($state['npc_tax_count'])) $state['npc_tax_count'] = 0;
    if (empty($state['thresholds']) || !is_array($state['thresholds'])) $state['thresholds'] = Array();
    if (empty($state['tax_conditions']) || !is_array($state['tax_conditions'])) $state['tax_conditions'] = Array();
    if (!isset($state['rerolls_left'])) {
        $base_rerolls = isset($cfg['initial_rerolls']) ? max(0, intval($cfg['initial_rerolls'])) : 2;
        if (!empty($data['clbpara']['skill']) && is_array($data['clbpara']['skill'])
            && in_array('tl_laika_axiom', $data['clbpara']['skill'], true)) {
            $base_rerolls += isset($cfg['axiom_title_bonus_rerolls']) ? max(0, intval($cfg['axiom_title_bonus_rerolls'])) : 1;
        }
        $state['rerolls_left'] = $base_rerolls;
    }
    if (empty($state['stats']) || !is_array($state['stats'])) {
        $state['stats'] = Array();
    }
    foreach (Array('tax_paid', 'tax_refused', 'blessings_taken', 'boss_killed_with_blessing') as $skey) {
        if (!isset($state['stats'][$skey])) $state['stats'][$skey] = 0;
    }
    if (!isset($state['next_blessing'])) {
        $min_actions = max(1, intval(isset($cfg['first_offer_min_actions']) ? $cfg['first_offer_min_actions'] : 1));
        $max_actions = max($min_actions, intval(isset($cfg['first_offer_max_actions']) ? $cfg['first_offer_max_actions'] : $min_actions));
        $state['next_blessing'] = rand($min_actions, $max_actions);
    }
    if (empty($state['progress_snapshot']) || !is_array($state['progress_snapshot'])) {
        $state['progress_snapshot'] = laika_collect_progress_snapshot($data);
    }
}

function laika_has_active_blessing($data, $blessing_id = '')
{
    $c = isset($data['clbpara']) && is_array($data['clbpara']) ? $data['clbpara'] : get_clbpara(isset($data['clbpara']) ? $data['clbpara'] : Array());
    if (empty($c['laika']['blessing']) || !is_array($c['laika']['blessing'])) return false;
    $bl = $c['laika']['blessing'];
    if (intval(isset($bl['remaining']) ? $bl['remaining'] : 0) <= 0) return false;
    if ($blessing_id !== '') return isset($bl['id']) && $bl['id'] === $blessing_id;
    return !empty($bl['id']);
}

function laika_has_active_debuff($data, $debuff_id)
{
    if (!laika_has_active_blessing($data)) return false;
    $c = is_array($data['clbpara']) ? $data['clbpara'] : get_clbpara($data['clbpara']);
    return isset($c['laika']['blessing']['debuff_id']) && $c['laika']['blessing']['debuff_id'] === $debuff_id;
}

function laika_get_best_mastery($data, &$best_field = null)
{
    $fields = Array('wp', 'wk', 'wg', 'wc', 'wd', 'wf');
    $best_field = 'wp';
    $best = isset($data['wp']) ? intval($data['wp']) : 0;
    foreach ($fields as $field) {
        if (isset($data[$field]) && intval($data[$field]) > $best) {
            $best = intval($data[$field]);
            $best_field = $field;
        }
    }
    return $best;
}

function laika_get_current_wep_skill_field($data)
{
    $wepk = isset($data['wepk']) ? (string)$data['wepk'] : 'WN';
    $kind = strlen($wepk) >= 2 ? substr($wepk, 1, 1) : 'N';
    $map = Array(
        'N' => 'wp', 'P' => 'wp',
        'K' => 'wk',
        'G' => 'wg', 'J' => 'wg',
        'C' => 'wc', 'B' => 'wc',
        'D' => 'wd',
        'F' => 'wf',
    );
    return isset($map[$kind]) ? $map[$kind] : 'wp';
}

function laika_collect_progress_snapshot($data)
{
    $snapshot = Array();
    $fields = Array('lvl', 'exp', 'money', 'rp', 'mhp', 'msp', 'att', 'def', 'skillpoint', 'wp', 'wk', 'wg', 'wc', 'wd', 'wf');
    foreach ($fields as $field) {
        if (isset($data[$field])) $snapshot[$field] = $data[$field];
    }
    if (!empty($data['clbpara']) && is_array($data['clbpara'])) {
        $tax_cfg = laika_get_config('tax');
        $snapshot['_clbpara'] = Array();
        $keys = !empty($tax_cfg['rollback_clbpara_keys']) && is_array($tax_cfg['rollback_clbpara_keys'])
            ? $tax_cfg['rollback_clbpara_keys'] : Array('achvars', 'quest', 'skillpara');
        foreach ($keys as $key) {
            $snapshot['_clbpara'][$key] = array_key_exists($key, $data['clbpara']) ? $data['clbpara'][$key] : null;
        }
    }
    return $snapshot;
}

function laika_restore_progress_snapshot(&$data, $snapshot)
{
    if (!is_array($snapshot)) return;
    foreach ($snapshot as $field => $value) {
        if ($field == '_clbpara') continue;
        if (array_key_exists($field, $data)) $data[$field] = $value;
    }
    if (isset($data['mhp'], $data['hp'])) $data['hp'] = min(intval($data['hp']), intval($data['mhp']));
    if (isset($data['msp'], $data['sp'])) $data['sp'] = min(intval($data['sp']), intval($data['msp']));
    if (isset($snapshot['_clbpara']) && is_array($snapshot['_clbpara'])) {
        foreach ($snapshot['_clbpara'] as $key => $value) {
            if ($value === null) unset($data['clbpara'][$key]);
            else $data['clbpara'][$key] = $value;
        }
    }
}

function laika_has_pending_event($data)
{
    return !empty($data['clbpara']['laika']['pending']);
}

function laika_set_dialogue(&$data, $dialogue_id, $noskip = true)
{
    $data['clbpara']['dialogue'] = $dialogue_id;
    if ($noskip) $data['clbpara']['noskip_dialogue'] = 1;
}

function laika_clear_dialogue(&$data)
{
    unset($data['clbpara']['dialogue']);
    unset($data['clbpara']['noskip_dialogue']);
}

function laika_restore_pending_dialogue(&$data)
{
    if (empty($data['clbpara']['laika']['pending']['type'])) return false;
    $pending_type = $data['clbpara']['laika']['pending']['type'];
    if ($pending_type != 'tax' && $pending_type != 'blessing') return false;

    $dialogue_id = $pending_type == 'tax' ? 'laika_tax' : 'laika_blessing';
    if (empty($data['clbpara']['noskip_dialogue'])
        || empty($data['clbpara']['dialogue'])
        || $data['clbpara']['dialogue'] != $dialogue_id) {
        laika_set_dialogue($data, $dialogue_id, true);
        return true;
    }
    return false;
}

function laika_parse_dialogue_choice($command, $dialogue_id, &$choice)
{
    $choice = -1;
    $pattern = '/^dialogue_choice '.preg_quote($dialogue_id, '/').' (0|[1-9][0-9]*)$/';
    if (!is_string($command) || !preg_match($pattern, $command, $matches)) return false;
    $choice = intval($matches[1]);
    return true;
}

function laika_generate_blessing_duration($randomize = true)
{
    $cfg = laika_get_config('blessing');
    $min_actions = max(1, intval(isset($cfg['duration_min_actions']) ? $cfg['duration_min_actions'] : 1));
    $max_actions = max($min_actions, intval(isset($cfg['duration_max_actions']) ? $cfg['duration_max_actions'] : $min_actions));
    return $randomize ? rand($min_actions, $max_actions) : $min_actions;
}

function laika_generate_blessing_interval($randomize = true)
{
    $cfg = laika_get_config('blessing');
    $min_actions = max(1, intval(isset($cfg['offer_min_actions']) ? $cfg['offer_min_actions'] : 1));
    $max_actions = max($min_actions, intval(isset($cfg['offer_max_actions']) ? $cfg['offer_max_actions'] : $min_actions));
    return $randomize ? rand($min_actions, $max_actions) : $min_actions;
}

// 生成本次祝福的候选项，并为每项锁定随机抽取的反面词条。
function laika_generate_blessing_offers($randomize = true, $exclude_ids = Array())
{
    $cfg = laika_get_config('blessing');
    $pool = !empty($cfg['pool']) && is_array($cfg['pool']) ? $cfg['pool'] : Array();
    $debuff_pool = !empty($cfg['debuff_pool']) && is_array($cfg['debuff_pool']) ? $cfg['debuff_pool'] : Array();
    if (empty($pool)) return Array();

    $all_keys = array_keys($pool);
    $preferred_keys = array_values(array_diff($all_keys, is_array($exclude_ids) ? $exclude_ids : Array()));
    $fallback_keys = array_values(array_intersect($all_keys, is_array($exclude_ids) ? $exclude_ids : Array()));
    if ($randomize) {
        shuffle($preferred_keys);
        shuffle($fallback_keys);
    }
    $ordered_keys = array_merge($preferred_keys, $fallback_keys);
    $offer_count = min(max(0, intval(isset($cfg['offer_count']) ? $cfg['offer_count'] : 3)), count($ordered_keys));
    $default_duration = laika_generate_blessing_duration($randomize);
    $offers = Array();

    for ($i = 0; $i < $offer_count; $i++) {
        $offer_id = $ordered_keys[$i];
        if (empty($pool[$offer_id]) || !is_array($pool[$offer_id])) continue;
        $raw = $pool[$offer_id];
        $offer = $raw;
        $offer['id'] = $offer_id;
        if (empty($offer['duration']) || intval($offer['duration']) < 1) {
            $offer['duration'] = $default_duration;
        }
        if (empty($offer['debuff_id'])) {
            $allowed = !empty($raw['allowed_debuffs']) && is_array($raw['allowed_debuffs'])
                ? array_values(array_filter($raw['allowed_debuffs'], function ($did) use ($debuff_pool) {
                    return isset($debuff_pool[$did]);
                }))
                : array_keys($debuff_pool);
            if (!empty($allowed)) {
                $picked_did = $randomize ? $allowed[array_rand($allowed)] : $allowed[0];
                $offer['debuff_id'] = $picked_did;
                $offer['debuff_name'] = $debuff_pool[$picked_did]['name'];
                $offer['debuff_desc'] = $debuff_pool[$picked_did]['desc'];
                if (!empty($debuff_pool[$picked_did]['comment'])) {
                    $offer['debuff_comment'] = $debuff_pool[$picked_did]['comment'];
                }
            } else {
                $offer['debuff_id'] = '';
                $offer['debuff_name'] = '未知反面';
                $offer['debuff_desc'] = isset($offer['debuff_desc']) ? $offer['debuff_desc'] : '星轨产生了未知的反向张力';
            }
        }
        $offers[] = $offer;
    }
    return $offers;
}

// 计算当前待选祝福弹窗的选项索引映射（候选项 + 可选重掷 + 消费放弃）。
function laika_get_blessing_choice_map($data)
{
    $offers = !empty($data['clbpara']['laika']['pending']['offers']) && is_array($data['clbpara']['laika']['pending']['offers'])
        ? $data['clbpara']['laika']['pending']['offers'] : Array();
    $offer_count = count($offers);
    $rerolls_left = isset($data['clbpara']['laika']['rerolls_left']) ? intval($data['clbpara']['laika']['rerolls_left']) : 0;
    $reroll_idx = $rerolls_left > 0 ? $offer_count : -1;
    $skip_idx = $rerolls_left > 0 ? ($offer_count + 1) : $offer_count;
    $max_idx = $offer_count > 0 ? $skip_idx : -1;
    return Array(
        'offer_count' => $offer_count,
        'reroll_idx'  => $reroll_idx,
        'skip_idx'    => $skip_idx,
        'max_idx'     => $max_idx,
    );
}

// 兼容读取待选征税的支付方案列表（支持 v2 多方案与 v1 单方案旧存档）。
function laika_get_pending_tax_demands($pending)
{
    if (!empty($pending['demands']) && is_array($pending['demands'])) {
        return array_values($pending['demands']);
    }
    if (!empty($pending['demand']) && is_array($pending['demand'])) {
        return Array($pending['demand']);
    }
    return Array();
}

// 修复旧版本留下的空祝福候选或缺失的反面词条。
function laika_restore_pending_blessing(&$data, &$changed = NULL)
{
    global $log;

    $changed = false;
    if (empty($data['clbpara']['laika']['pending']['type'])
        || $data['clbpara']['laika']['pending']['type'] != 'blessing') return false;

    $pending = &$data['clbpara']['laika']['pending'];
    if (empty($pending['offers']) || !is_array($pending['offers'])) {
        $pending['offers'] = laika_generate_blessing_offers(false);
        $changed = true;
        if (empty($pending['offers'])) {
            unset($data['clbpara']['laika']['pending']);
            if (!empty($data['clbpara']['dialogue']) && $data['clbpara']['dialogue'] == 'laika_blessing') {
                laika_clear_dialogue($data);
            }
            $log .= '<span class="red">莱卡的祝福配置无效，本次选择已取消。</span><br>';
            return false;
        }
        $state = &$data['clbpara']['laika'];
        if (intval($state['next_blessing']) <= intval($state['actions'])) {
            $state['next_blessing'] = intval($state['actions']) + laika_generate_blessing_interval(false);
        }
        $log .= '<span class="yellow">莱卡重新整理了本次祝福选项。</span><br>';
    }
    if (empty($pending['duration']) || intval($pending['duration']) < 1) {
        $pending['duration'] = laika_generate_blessing_duration(false);
        $changed = true;
    }
    $cfg = laika_get_config('blessing');
    $debuff_pool = !empty($cfg['debuff_pool']) && is_array($cfg['debuff_pool']) ? $cfg['debuff_pool'] : Array();
    foreach ($pending['offers'] as $idx => $offer) {
        if (empty($offer['debuff_id']) && empty($offer['changes']) && !empty($debuff_pool)) {
            $allowed = !empty($offer['allowed_debuffs']) && is_array($offer['allowed_debuffs'])
                ? $offer['allowed_debuffs'] : array_keys($debuff_pool);
            $did = $allowed[0];
            if (isset($debuff_pool[$did])) {
                $pending['offers'][$idx]['debuff_id'] = $did;
                $pending['offers'][$idx]['debuff_name'] = $debuff_pool[$did]['name'];
                $pending['offers'][$idx]['debuff_desc'] = $debuff_pool[$did]['desc'];
                if (!empty($debuff_pool[$did]['comment'])) {
                    $pending['offers'][$idx]['debuff_comment'] = $debuff_pool[$did]['comment'];
                }
                $changed = true;
            }
        }
    }
    return true;
}

function laika_install_dynamic_dialogue(&$data)
{
    global $dialogues, $dialogue_branch, $dialogue_log;

    laika_init_state($data);
    $state = &$data['clbpara']['laika'];
    $blessing_state_changed = false;
    $seed = intval($state['actions']) + intval(isset($data['pid']) ? $data['pid'] : 0);

    if (!empty($state['pending']['type']) && $state['pending']['type'] == 'tax') {
        $pending = $state['pending'];
        $demands = laika_get_pending_tax_demands($pending);
        $intro = laika_pick_copy('tax_intro', $seed, '白色披风的内侧掠过一片没有温度的星空。<br>莱卡并未看向你，只是在衡量刚刚发生的“前进”。');
        $demand_lines = Array();
        $branches = Array();
        foreach ($demands as $d_idx => $demand) {
            $label_no = $d_idx + 1;
            $demand_lines[] = '【方案 '.$label_no.'】'.laika_html($demand['description']);
            $branches[] = isset($demand['button']) ? laika_html($demand['button']) : ('支付方案 '.$label_no.'：'.laika_html($demand['description']));
        }
        $branches[] = '拒绝支付（抹除本次前进进度）';
        $dialogues['laika_tax'] = Array(
            '<span class="yellow b">【星辰之代价（Astra Pretium）】</span><br><br>'.$intro,
            '“前进并非无偿。你的增量已经完成计价。”<br><br><span class="lime">'.laika_html($pending['description']).'</span>',
            '<span class="red b">可选交付代价：</span><br>'.implode('<br>', $demand_lines).'<br><br>择一交付，进度成立。拒绝交付，进度归零。',
        );
        $dialogue_branch['laika_tax'] = $branches;
        $dialogue_log['laika_tax'] = '';
    }

    if (!empty($state['pending']['type']) && $state['pending']['type'] == 'blessing'
        && laika_restore_pending_blessing($data, $blessing_state_changed)) {
        $pending = $state['pending'];
        $bcfg = laika_get_config('blessing');
        $intro = laika_pick_copy('blessing_intro', $seed, '<span class="lime b">“哇呼～”</span><br><br>只有这一声感叹还残留着少女般的轻盈。紧接着，三道彼此矛盾的星光落到你面前。');
        $dialogues['laika_blessing'] = Array(
            $intro,
            '“请选择你所期待的最好结果。”<br><br>她没有说明结果背面的内容。',
        );
        $dialogue_branch['laika_blessing'] = Array();
        foreach ($pending['offers'] as $offer) {
            $dialogue_branch['laika_blessing'][] = laika_html($offer['choice']).'（'.laika_html($offer['buff_desc']).'）';
        }
        $rerolls_left = intval(isset($state['rerolls_left']) ? $state['rerolls_left'] : 0);
        if ($rerolls_left > 0) {
            $dialogue_branch['laika_blessing'][] = '重新观测星轨（重掷候选，剩余 '.$rerolls_left.' 次）';
        }
        $sp_cost = intval(isset($bcfg['skip_sp_cost']) ? $bcfg['skip_sp_cost'] : 60);
        $money_cost = intval(isset($bcfg['skip_money_cost']) ? $bcfg['skip_money_cost'] : 300);
        $dialogue_branch['laika_blessing'][] = '放弃本次祈愿（消耗 '.$sp_cost.' 体力或 '.$money_cost.' 金钱）';
        $dialogue_log['laika_blessing'] = '';
    }

    if (!empty($state['cog']['active'])) {
        $cog = $state['cog'];
        $cog_cfg = laika_get_config('cog');
        $route_key = isset($cog['route']) ? (string)$cog['route'] : '';
        $verdict = !empty($cog_cfg['route_verdicts'][$route_key])
            ? '<br><br><span class="clan">'.laika_html($cog_cfg['route_verdicts'][$route_key]).'</span>'
            : '';
        $team_text = !empty($cog['member_pids']) && count($cog['member_pids']) > 1
            ? '齿轮同时嵌入了当时的整支队伍（共享预算已随队伍扩容）。'
            : '齿轮已经嵌入你的个人规则。';
        $cog_pages = Array(
            '<span class="red b">【宇宙公理之齿轮（Cog of Cosmic Axiom）】</span><br><br>你使用剧情物品的瞬间，一枚看不见的齿轮咬进了世界的底层。',
            '“体系已经解析。为了让这段前进成立，我会把牺牲写入它的核心。”'.$verdict,
            '<span class="yellow">路线：'.laika_html($cog['route_name']).'</span><br><span class="yellow">行动预算：'.intval($cog['budget']).'</span><br><br>'.$team_text.'<br>达成路线关键节点可令齿轮短暂退火回拨，但齿轮不会因换路或退队而归零。',
        );
        $dialogues['laika_cog_start'] = $cog_pages;

        // 破灭之诗在 item.npc.php 中会覆写 dialogue 为 thiphase；将齿轮宣告无缝拼入 thiphase 末尾。
        if (!empty($data['clbpara']['dialogue']) && $data['clbpara']['dialogue'] === 'thiphase'
            && !empty($dialogues['thiphase']) && is_array($dialogues['thiphase'])) {
            $last_page = end($dialogues['thiphase']);
            if (strpos((string)$last_page, '宇宙公理之齿轮') === false) {
                foreach ($cog_pages as $cp) {
                    $dialogues['thiphase'][] = $cp;
                }
            }
        }
    }

    return $blessing_state_changed;
}

function laika_is_effective_action($command, $data)
{
    global $mode, $sp_cmd, $moveto;

    if (!is_string($command) || $command === '') return false;
    if (strpos($command, 'dialogue_choice') === 0 || strpos($command, 'end_dialogue') === 0) return false;
    if (in_array($command, Array('menu', 'back'), true)) return false;
    if (!empty($data['clbpara']['noskip_dialogue'])) return false;

    if (in_array($command, Array('chase', 'pchase', 'dfight', 'cover'), true)) return true;
    if (in_array($mode, Array('combat', 'revcombat', 'corpse', 'senditem'), true)) return true;
    if ($command == 'move' || $command == 'search') return laika_can_start_move_search($command, $data, isset($moveto) ? $moveto : 99);

    if (in_array($command, Array(
        'fishing', 'song', 'itemget', 'itemmix', 'elementmix',
        'itemencase', 'quest_accept', 'quest_cancel', 'fireseed_recruit',
    ), true)) return true;
    if (preg_match('/^itm([0-6])$/', $command, $item_match)) {
        $slot = $item_match[1];
        return !empty($data['itm'.$slot]) && !empty($data['itms'.$slot]);
    }
    if (preg_match('/^rest[0-9]*$/', $command)) {
        global $pls, $hospitals;
        if ($command == 'rest3' && isset($hospitals) && !in_array($pls, $hospitals)) return false;
        return true;
    }
    if (strpos($command, 'actskill_') === 0) return true;

    if ($command == 'special' && !empty($sp_cmd)) {
        $effective_specials = Array(
            'sp_word', 'sp_adtsk', 'sp_trapadtskselected', 'sp_extract_trait_selected',
            'sp_add_trait_selected', 'sp_consume_trait_selected', 'sp_weapon',
            'sp_pickpocket_selected', 'sp_fireseed_deploy', 'sp_fireseed_getitem',
            'sp_fireseed_enhance',
        );
        return in_array($sp_cmd, $effective_specials, true);
    }
    if ($mode == 'sp_pbomb' && $command == 'YES') return true;
    return false;
}

function laika_can_start_move_search($command, $data, $moveto)
{
    global $plsinfo, $hplsinfo, $arealist, $areanum, $hack;
    global $movesp, $movehp, $inf_move_sp;

    $pls = isset($data['pls']) ? $data['pls'] : 0;
    $pgroup = isset($data['pgroup']) ? $data['pgroup'] : 0;
    $in_hidden_area = !isset($plsinfo[$pls]) && isset($hplsinfo[$pgroup]);

    if ($command == 'move') {
        if ($moveto === 'main') return false;
        if ((int)$pls === (int)$moveto) return false;
        if ($in_hidden_area) {
            if (!array_key_exists($moveto, $hplsinfo[$pgroup])) return false;
        } else {
            $plsnum = count($plsinfo);
            if (!is_numeric($moveto) || !array_key_exists((int)$moveto, $plsinfo) || (int)$moveto < 0 || (int)$moveto >= $plsnum) return false;
            if (array_search((int)$moveto, $arealist) <= $areanum && !$hack) return false;
        }
    } elseif (!$in_hidden_area && array_search($pls, $arealist) <= $areanum && !$hack) {
        return false;
    }

    if ($command == 'move' && !empty($data['clbpara']['skill']) && in_array('npc_flying', $data['clbpara']['skill'])) return true;
    $costsp = intval($movesp);
    if (!empty($data['clbpara']['skill'])
        && in_array('npc_wrelease', $data['clbpara']['skill'])
        && !empty($data['clbpara']['skillpara']['npc_wrelease']['active'])) {
        $costsp *= isset($data['clbpara']['skillpara']['npc_wrelease']['level']) ? intval($data['clbpara']['skillpara']['npc_wrelease']['level']) : 2;
    }
    if (!empty($data['inf']) && is_array($inf_move_sp)) {
        foreach ($inf_move_sp as $injury => $cost) {
            if (strpos($data['inf'], $injury) !== false) $costsp += intval($cost);
        }
    }
    if (isset($data['club']) && intval($data['club']) == 6) {
        $level = isset($data['lvl']) ? intval($data['lvl']) : 0;
        $costsp -= $level >= 20 ? 14 : 10 + floor($level / 5);
    }

    $horizon = isset($data['horizon']) ? intval($data['horizon']) : 0;
    $primary = $horizon == 1 ? 'hp' : 'sp';
    $secondary = $horizon == 1 ? 'sp' : 'hp';
    $primary_value = isset($data[$primary]) ? intval($data[$primary]) : 0;
    $secondary_value = isset($data[$secondary]) ? intval($data[$secondary]) : 0;
    return $primary_value > $costsp || $secondary_value > round($costsp * floatval($movehp));
}

// 规则集属性修正钩子：作用于含装备总攻(att)、含防具总防(def)与命中率(hit)，零面板污染。
function ruleset_attribute_value_hook($p, $attr, $val)
{
    if (!empty($p['type']) || !laika_has_active_blessing($p)) return $val;
    $c = is_array($p['clbpara']) ? $p['clbpara'] : get_clbpara($p['clbpara']);
    $bl = $c['laika']['blessing'];
    $bid = isset($bl['id']) ? $bl['id'] : '';
    $did = isset($bl['debuff_id']) ? $bl['debuff_id'] : '';

    if ($attr === 'att') {
        $mult = 1.0;
        if ($bid === 'roche_limit') $mult *= 1.35;
        if ($bid === 'blue_shift') $mult *= 1.45;
        if ($bid === 'retrograde_cog' && !empty($bl['unactivated_cog_bonus'])) $mult *= 1.30;
        if (!empty($bl['legacy_changes']['att'])) $mult *= max(0.1, 1 + intval($bl['legacy_changes']['att']) / 100);
        return max(1, intval(round($val * $mult)));
    }
    if ($attr === 'def') {
        $mult = 1.0;
        if ($bid === 'blue_shift') $mult *= 1.45;
        if ($bid === 'retrograde_cog' && !empty($bl['unactivated_cog_bonus'])) $mult *= 1.30;
        if ($did === 'armor_collapse') $mult *= 0.55;
        if (!empty($bl['legacy_changes']['def'])) $mult *= max(0.1, 1 + intval($bl['legacy_changes']['def']) / 100);
        return max(0.01, round($val * $mult));
    }
    if ($attr === 'hit') {
        if ($bid === 'blue_shift') $val += 25;
        if ($did === 'blind_fire') $val = max(35, $val - 22);
        return $val;
    }
    return $val;
}

// 规则集先制判定钩子
function ruleset_force_player_initiative_hook($edata, $data)
{
    if (!empty($data['type']) || !laika_has_active_blessing($data)) return NULL;
    if (laika_has_active_blessing($data, 'roche_limit') && !laika_has_active_debuff($data, 'exposed_orbit')) {
        return true;
    }
    if (laika_has_active_debuff($data, 'exposed_orbit') && rand(1, 100) <= 35) {
        return false;
    }
    return NULL;
}

// 规则集最终战斗伤害钩子
function ruleset_attack_damage_hook(&$pa, &$pd, $active, $damage)
{
    global $log, $nosta;

    $damage = max(0, intval($damage));

    // 攻击方为持有祝福的玩家
    if (empty($pa['type']) && laika_has_active_blessing($pa)) {
        $pa_c = is_array($pa['clbpara']) ? $pa['clbpara'] : get_clbpara($pa['clbpara']);
        $bl = $pa_c['laika']['blessing'];
        $bid = isset($bl['id']) ? $bl['id'] : '';
        $did = isset($bl['debuff_id']) ? $bl['debuff_id'] : '';

        if ($bid === 'supernova') {
            $damage = intval(round($damage * 1.75));
        } elseif ($bid === 'gravity_assist' && intval(isset($pd['mhp']) ? $pd['mhp'] : 0) > intval(isset($pa['mhp']) ? $pa['mhp'] : 0)) {
            $damage = intval(round($damage * 1.90));
            if ($damage > 0) {
                $log .= '<span class="lime">引力弹弓借强敌质量加速，最终伤害跃升至 190%！</span><br>';
            }
        } elseif ($bid === 'quantum_superposition') {
            $q_pct = rand(50, 260);
            $damage = intval(round($damage * ($q_pct / 100)));
            if ($damage > 0) {
                $q_cls = $q_pct >= 100 ? 'lime' : 'yellow';
                $log .= '<span class="'.$q_cls.'">量子叠加坍缩：本次攻击伤害锁定为 '.$q_pct.'%！</span><br>';
            }
        }
        if ($bid === 'pulsar') {
            $best_sk = laika_get_best_mastery($pa);
            $star_dmg = min(1200, max(60, intval(isset($pa['lvl']) ? $pa['lvl'] : 1) * 22 + intval(round($best_sk * 0.6))));
            $damage += $star_dmg;
            $log .= '<span class="clan">脉冲星光贯穿防御，追加了 '.$star_dmg.' 点星辰伤害！</span><br>';
        }

        if ($did === 'thrust_decay') {
            $damage = intval(round($damage * 0.65));
        } elseif ($did === 'bully_giant' && intval(isset($pd['mhp']) ? $pd['mhp'] : 0) <= intval(isset($pa['mhp']) ? $pa['mhp'] : 0)) {
            $damage = intval(round($damage * 0.55));
        }

        if ($did === 'recoil_burn' && $damage > 0 && intval(isset($pa['hp']) ? $pa['hp'] : 0) > 1) {
            $burn = max(1, intval(ceil(max(1, intval($pa['mhp'])) * 0.07)));
            $pa['hp'] = max(1, intval($pa['hp']) - $burn);
            if (!empty($pa['weps']) && $pa['weps'] !== $nosta && is_numeric($pa['weps']) && intval($pa['weps']) > 1) {
                $pa['weps'] = intval($pa['weps']) - 1;
            }
            $log .= '<span class="red">过热轨道反冲灼烧了你 '.$burn.' 点生命！</span><br>';
        }
    }

    // 防守方为持有祝福的玩家
    if (empty($pd['type']) && laika_has_active_blessing($pd)) {
        $pd_c = is_array($pd['clbpara']) ? $pd['clbpara'] : get_clbpara($pd['clbpara']);
        $bl = $pd_c['laika']['blessing'];
        $bid = isset($bl['id']) ? $bl['id'] : '';
        $did = isset($bl['debuff_id']) ? $bl['debuff_id'] : '';

        if ($bid === 'event_horizon') {
            $damage = intval(round($damage * 0.45));
        }
        if ($did === 'no_escape') {
            $damage = intval(round($damage * 1.20));
        } elseif ($did === 'quantum_fragile') {
            $q_pct = rand(70, 190);
            $damage = intval(round($damage * ($q_pct / 100)));
            if ($damage > 0) {
                $q_cls = $q_pct <= 100 ? 'clan' : 'red';
                $log .= '<span class="'.$q_cls.'">相位不稳坍缩：本次承受伤害偏转为 '.$q_pct.'%！</span><br>';
            }
        }
    }

    return max(0, $damage);
}

// 规则集环境/陷阱/毒伤修正钩子
function ruleset_damage_immunity_hook(&$data, $source, $damage)
{
    if (!empty($data['type']) || !laika_has_active_blessing($data)) return $damage;
    $damage = max(0, intval($damage));
    if (laika_has_active_blessing($data, 'lagrange_point')) {
        return 0;
    }
    if (laika_has_active_blessing($data, 'event_horizon')) {
        $damage = intval(round($damage * 0.45));
    }
    if (laika_has_active_debuff($data, 'exposed_orbit')) {
        $damage = intval(round($damage * 1.80));
    }
    return max(0, $damage);
}

// 移动/探索成功完成钩子
function ruleset_move_search_success_hook(&$data, $act, $ok)
{
    global $log;

    if (empty($ok) || !empty($data['type']) || intval(isset($data['hp']) ? $data['hp'] : 0) <= 0) return;
    if (!laika_has_active_blessing($data)) return;

    laika_init_state($data);
    $state = &$data['clbpara']['laika'];

    if ($act === 'move' && laika_has_active_blessing($data, 'warp_drive')) {
        if (!empty($state['_pre_action']) && isset($state['_pre_action']['sp']) && intval($state['_pre_action']['sp']) > intval($data['sp'])) {
            $data['sp'] = min(intval($data['msp']), intval($state['_pre_action']['sp']));
        }
        $hp_heal = max(1, intval(round(max(1, intval($data['mhp'])) * 0.05)));
        $sp_heal = max(1, intval(round(max(1, intval($data['msp'])) * 0.05)));
        $data['hp'] = min(intval($data['mhp']), intval($data['hp']) + $hp_heal);
        $data['sp'] = min(intval($data['msp']), intval($data['sp']) + $sp_heal);
        $log .= '<span class="lime">曲率航行抹去了移动消耗，并为你恢复了 '.$hp_heal.' 点生命与 '.$sp_heal.' 点体力。</span><br>';
    }

    if ($act === 'search') {
        if (laika_has_active_blessing($data, 'deep_survey') && rand(1, 100) <= 45) {
            $equip_targets = Array();
            if (!empty($data['wep']) && intval(isset($data['wepe']) ? $data['wepe'] : 0) > 0) $equip_targets[] = 'wep';
            if (!empty($data['arb']) && intval(isset($data['arbe']) ? $data['arbe'] : 0) > 0) $equip_targets[] = 'arb';
            if (!empty($equip_targets) && rand(0, 1) === 1) {
                $slot = $equip_targets[array_rand($equip_targets)];
                $boost = rand(10, 18);
                $data[$slot.'e'] = intval($data[$slot.'e']) + $boost;
                $log .= '<span class="lime">深空巡天析出的星尘附着在 '.laika_html($data[$slot]).' 上，效果提高了 '.$boost.' 点！</span><br>';
            } else {
                $gain = rand(250, 500);
                $data['money'] = intval($data['money']) + $gain;
                $log .= '<span class="lime">深空巡天发现了散落的星尘筹码，获得了 '.$gain.' 金钱！</span><br>';
            }
        }
        if (laika_has_active_debuff($data, 'heavy_search')) {
            $extra = 25;
            if (intval($data['sp']) >= $extra) {
                $data['sp'] = intval($data['sp']) - $extra;
            } else {
                $deficit = $extra - intval($data['sp']);
                $data['sp'] = 0;
                $data['hp'] = max(1, intval($data['hp']) - $deficit);
            }
            $log .= '<span class="red">高重勘探压迫着你的躯体，额外消耗了 25 点体能。</span><br>';
        }
    }
}

// 战斗结束钩子（处理星核聚变、余烬回收报应、静默戒律破碎及 Dark Force 进化节点退火）
function ruleset_battle_finish_hook(&$pa, &$pd)
{
    global $log;

    // 检查 Dark Force 幼体进化节点退火
    if (!empty($pd['type']) && intval($pd['type']) === 12 && isset($pd['name']) && $pd['name'] === 'Dark Force' && empty($pa['type'])) {
        laika_try_cog_checkpoint($pa, 'darkforce', 'df_evo', 20, 'Dark Force 真身显现');
    } elseif (!empty($pa['type']) && intval($pa['type']) === 12 && isset($pa['name']) && $pa['name'] === 'Dark Force' && empty($pd['type'])) {
        laika_try_cog_checkpoint($pd, 'darkforce', 'df_evo', 20, 'Dark Force 真身显现');
    }

    $sides = Array(&$pa, &$pd);
    foreach ($sides as $idx => &$side) {
        if (!empty($side['type']) || intval(isset($side['hp']) ? $side['hp'] : 0) <= 0) continue;
        if (!laika_has_active_blessing($side)) continue;
        laika_init_state($side);

        if (laika_has_active_blessing($side, 'nucleosynthesis')) {
            $sk_field = laika_get_current_wep_skill_field($side);
            $side[$sk_field] = intval(isset($side[$sk_field]) ? $side[$sk_field] : 0) + 10;
            $log .= '<span class="lime">星核聚变淬炼了你的战斗技艺，当前系熟练度 +10！</span><br>';
        }
        if (laika_has_active_debuff($side, 'wealth_reclaim')) {
            $side['rp'] = intval(isset($side['rp']) ? $side['rp'] : 0) + 35;
            $log .= '<span class="red">余烬回收在战火中记下一笔因果，你的报应增加了 35 点。</span><br>';
        }
        if ($idx === 0 && laika_has_active_debuff($side, 'peace_pact')
            && !empty($side['clbpara']['laika']['_initiated_attack'])) {
            $side['clbpara']['laika']['_break_peace_pact'] = 1;
        }
    }
    unset($side);
}

// 模式自定义新闻格式化钩子
function ruleset_format_news_hook($news, $time, $a = '', $b = '', $c = '', $d = '', $e = '')
{
    if ($news === 'laika_star_mark') {
        return '<li>'.date('H时i分s秒', intval($time)).'，<span class="clan">【星标显影】群星在夜空中标出了 '.laika_html($a).' 位于 '.laika_html($b).' 的坐标。</span><br>'."\n";
    }
    return NULL;
}

function laika_broadcast_location($data)
{
    global $now, $plsinfo, $hplsinfo;

    if (!function_exists('addnews')) return;
    $pls = isset($data['pls']) ? intval($data['pls']) : 0;
    $pgroup = isset($data['pgroup']) ? intval($data['pgroup']) : 0;
    $place = isset($hplsinfo[$pgroup][$pls]) ? $hplsinfo[$pgroup][$pls] : (isset($plsinfo[$pls]) ? $plsinfo[$pls] : ('#'.$pls));
    addnews(isset($now) ? $now : time(), 'laika_star_mark', isset($data['name']) ? $data['name'] : '挑战者', $place);
}

// 道具使用前钩子 / Pre-item-use hook
function ruleset_itemuse_hook(&$data, $itmn, $item_snapshot = Array())
{
    global $log;

    laika_init_state($data);
    $state = &$data['clbpara']['laika'];
    $cog_cfg = laika_get_config('cog');
    $item_name = isset($item_snapshot['itm']) ? $item_snapshot['itm'] : (isset($data['itm'.$itmn]) ? $data['itm'.$itmn] : '');

    if ($item_name == $cog_cfg['warning_item'] && empty($state['pc_warned'])) {
        $state['pc_warned'] = 1;
        laika_set_dialogue($data, 'laika_pc_warning', true);
        $log .= '<span class="grey">有一道没有感情的视线短暂扫过了移动PC。</span><br>';
    }

    if (isset($cog_cfg['trigger_items'][$item_name])) {
        laika_activate_cog($data, $item_name);
    }

    // 结局物品即将直接调用 gameover()，而旧路线下 item.ending.php 不会先执行 player_save；此处提前落库以供结局成就读取最新状态。
    if (in_array($item_name, Array('游戏解除钥匙', '『G.A.M.E.O.V.E.R』', '奇怪的按钮'), true)) {
        $GLOBALS['laika_live_pdata_cache'][$data['name']] = $data;
        if (function_exists('player_save') && !empty($data['pid'])) {
            player_save($data);
        }
    }
}

// 物品获得前钩子：只登记候选，待物品真正进入背包后再收税。
function ruleset_itemget_hook(&$data)
{
    laika_init_state($data);
    $tax_cfg = laika_get_config('tax');
    $item_name = isset($data['itm0']) ? $data['itm0'] : '';

    if ($item_name === '' || !in_array($item_name, $tax_cfg['important_items'], true)) return;
    if (laika_has_pending_event($data)) return;

    if (empty($data['clbpara']['laika']['item_candidates']) || !is_array($data['clbpara']['laika']['item_candidates'])) {
        $data['clbpara']['laika']['item_candidates'] = Array();
    }
    $data['clbpara']['laika']['item_candidates'][] = Array(
        'name' => $item_name,
        'before_count' => laika_count_inventory_item($data, $item_name),
        'amount' => isset($data['itms0']) && is_numeric($data['itms0']) ? max(1, intval($data['itms0'])) : 1,
    );
}

function laika_get_npc_tax_points($npc)
{
    $tax_cfg = laika_get_config('tax');
    $type = intval(isset($npc['type']) ? $npc['type'] : 0);
    if ($type <= 0) return 0;
    if (!empty($tax_cfg['excluded_npc_types']) && in_array($type, $tax_cfg['excluded_npc_types'], true)) return 0;
    $npc_clb = get_clbpara(isset($npc['clbpara']) ? $npc['clbpara'] : Array());
    if (!empty($tax_cfg['exclude_quest_npcs']) && !empty($npc_clb['quest_id'])) return 0;
    if (laika_npc_has_external_death_side_effects($npc)) return 0;
    if (isset($tax_cfg['npc_type_points'][$type])) return max(0, intval($tax_cfg['npc_type_points'][$type]));
    return isset($tax_cfg['default_npc_points']) ? max(0, intval($tax_cfg['default_npc_points'])) : 5;
}

// NPC 真正死亡后的钩子 / Final NPC death hook
function ruleset_player_kill_hook(&$pa, &$pd, $active)
{
    global $log, $gamevars;

    if (!empty($pa['type']) || empty($pd['type'])) return;
    laika_init_state($pa);

    $pd['clbpara'] = get_clbpara(isset($pd['clbpara']) ? $pd['clbpara'] : Array());
    $npc_type = intval($pd['type']);

    // 记录携带悖论祝福击破路线终局个体（供成就 666 判定）
    if (laika_has_active_blessing($pa) && in_array($npc_type, Array(7, 12, 19, 21), true)) {
        $pa['clbpara']['laika']['stats']['boss_killed_with_blessing'] = 1;
    }

    // 星核聚变：击杀种火直接强化主武器与身体防具
    if (laika_has_active_blessing($pa, 'nucleosynthesis') && $npc_type === 92) {
        $upgraded = Array();
        if (!empty($pa['wep']) && intval(isset($pa['wepe']) ? $pa['wepe'] : 0) > 0) {
            $pa['wepe'] = intval($pa['wepe']) + 12;
            $upgraded[] = laika_html($pa['wep']).'+12';
        }
        if (!empty($pa['arb']) && intval(isset($pa['arbe']) ? $pa['arbe'] : 0) > 0) {
            $pa['arbe'] = intval($pa['arbe']) + 12;
            $upgraded[] = laika_html($pa['arb']).'+12';
        }
        if (!empty($upgraded)) {
            $log .= '<span class="lime">星核聚变吸收了种火余温（'.implode('、', $upgraded).'）！</span><br>';
        }
    }

    // 星标显影：击杀广播坐标
    if (laika_has_active_debuff($pa, 'coordinate_broadcast')) {
        laika_broadcast_location($pa);
    }

    // 宇宙公理之齿轮：击破路线节点退火回拨
    $cog_cfg = laika_get_config('cog');
    $cp_cfg = isset($cog_cfg['checkpoints']) ? $cog_cfg['checkpoints'] : Array();
    if ($npc_type === 7) {
        $max_exec = isset($cp_cfg['executor_max_kills']) ? intval($cp_cfg['executor_max_kills']) : 3;
        $rebate = isset($cp_cfg['executor_kill_rebate']) ? intval($cp_cfg['executor_kill_rebate']) : 15;
        for ($ek = 1; $ek <= $max_exec; $ek++) {
            if (laika_try_cog_checkpoint($pa, 'executor', 'exec_'.$ek, $rebate, '击破幻影执行官')) break;
        }
    } elseif ($npc_type === 19) {
        $rebate = isset($cp_cfg['redblue_half_rebate']) ? intval($cp_cfg['redblue_half_rebate']) : 25;
        laika_try_cog_checkpoint($pa, 'redblue', 'rb_half', $rebate, '击破红蓝双星之一');
    }

    // 公理食相期间冻结击杀积分累加
    if (laika_has_active_blessing($pa, 'axiom_eclipse')) return;

    $pts = laika_get_npc_tax_points($pd);
    if ($pts <= 0) return;
    if (laika_has_pending_event($pa)) return;

    $tax_cfg = laika_get_config('tax');
    $threshold = max(1, intval(isset($tax_cfg['npc_point_threshold']) ? $tax_cfg['npc_point_threshold'] : 15));
    $points_before = intval($pa['clbpara']['laika']['npc_tax_points']);
    $new_points = $points_before + $pts;

    if ($new_points < $threshold) {
        $pa['clbpara']['laika']['npc_tax_points'] = $new_points;
        return;
    }

    $pa['clbpara']['laika']['npc_tax_points'] = $new_points - $threshold;
    $rollback = Array(
        'kind' => 'npc',
        'npc_pid' => intval($pd['pid']),
        'npc_type' => $npc_type,
        'npc_name' => $pd['name'],
        'mhp' => max(1, intval($pd['mhp'])),
        'msp' => max(0, intval($pd['msp'])),
        'npc_rage' => isset($pd['rage']) ? intval($pd['rage']) : 0,
        'npc_clbpara' => $pd['clbpara'],
        'npc_inventory' => laika_collect_npc_inventory_snapshot($pd),
        'sanmadead_existed' => isset($gamevars['sanmadead']),
        'sanmadead_before' => isset($gamevars['sanmadead']) ? $gamevars['sanmadead'] : null,
        'npc_tax_points_before' => $points_before,
        'progress_snapshot' => $pa['clbpara']['laika']['progress_snapshot'],
    );
    $description = '你击倒了 '.$pd['name'].'（累计击杀计价达到 '.$new_points.' / '.$threshold.'）。';

    if (laika_schedule_tax($pa, 'ordinary_npc', $description, $rollback, 'ordinary')) {
        $log .= '<span class="yellow">星光在尸体上方组成了一架无形的天平。</span><br>';
    }
}

function laika_collect_npc_inventory_snapshot($npc)
{
    $snapshot = Array();
    foreach (Array('wep', 'wep2', 'arb', 'arh', 'ara', 'arf', 'art') as $slot) {
        foreach (Array('', 'k', 'e', 's', 'sk', 'para') as $suffix) {
            $field = $slot.$suffix;
            if (array_key_exists($field, $npc)) $snapshot[$field] = $npc[$field];
        }
    }
    for ($i = 1; $i <= 6; $i++) {
        foreach (Array('itm', 'itmk', 'itme', 'itms', 'itmsk', 'itmpara') as $prefix) {
            $field = $prefix.$i;
            if (array_key_exists($field, $npc)) $snapshot[$field] = $npc[$field];
        }
    }
    return $snapshot;
}

function laika_npc_has_external_death_side_effects($npc)
{
    if (!empty($npc['clbpara']['post']) || !empty($npc['clbpara']['oid']) || !empty($npc['clbpara']['zombieoid'])) return true;
    if (!empty($npc['wep2e']) && !empty($npc['wep2sk']) && function_exists('get_itmsk_array') && in_array('z', get_itmsk_array($npc['wep2sk']))) return true;
    return false;
}

function ruleset_command_request_begin_hook()
{
    return laika_acquire_command_lock();
}

function ruleset_command_request_end_hook()
{
    laika_release_command_lock();
}

function ruleset_command_post_save_hook(&$data, $command)
{
    ruleset_command_request_end_hook();
}

function laika_capture_pre_action_snapshot($data, $command)
{
    global $mode;

    $snap = Array(
        'command' => $command,
        'mode' => isset($mode) ? (string)$mode : '',
        'hp' => isset($data['hp']) ? intval($data['hp']) : 0,
        'sp' => isset($data['sp']) ? intval($data['sp']) : 0,
        'money' => isset($data['money']) ? intval($data['money']) : 0,
        'exp' => isset($data['exp']) ? intval($data['exp']) : 0,
        'ss' => isset($data['ss']) ? intval($data['ss']) : 0,
        'mss' => isset($data['mss']) ? intval($data['mss']) : 0,
        'att' => isset($data['att']) ? intval($data['att']) : 0,
        'def' => isset($data['def']) ? intval($data['def']) : 0,
        'wepe' => isset($data['wepe']) ? intval($data['wepe']) : 0,
        'arbe' => isset($data['arbe']) ? intval($data['arbe']) : 0,
        'arhe' => isset($data['arhe']) ? intval($data['arhe']) : 0,
        'arae' => isset($data['arae']) ? intval($data['arae']) : 0,
        'arfe' => isset($data['arfe']) ? intval($data['arfe']) : 0,
        'mastery' => Array(),
        'equip_dur' => Array(),
        'elec_dur' => Array(),
        'used_itm' => '',
        'used_itmk' => '',
    );
    foreach (Array('wp', 'wk', 'wg', 'wc', 'wd', 'wf') as $mf) {
        $snap['mastery'][$mf] = isset($data[$mf]) ? intval($data[$mf]) : 0;
    }
    foreach (Array('wep', 'arb', 'arh', 'ara', 'arf', 'art') as $eq) {
        if (!empty($data[$eq]) && isset($data[$eq.'s']) && is_numeric($data[$eq.'s']) && intval($data[$eq.'s']) > 0) {
            $snap['equip_dur'][$eq] = Array('name' => $data[$eq], 's' => intval($data[$eq.'s']));
        }
    }
    for ($i = 1; $i <= 6; $i++) {
        $ik = isset($data['itmk'.$i]) ? (string)$data['itmk'.$i] : '';
        if (!empty($data['itm'.$i]) && (strpos($ik, 'EE') === 0 || strpos($ik, 'ER') === 0)
            && isset($data['itms'.$i]) && is_numeric($data['itms'.$i]) && intval($data['itms'.$i]) > 0) {
            $snap['elec_dur'][$i] = Array('name' => $data['itm'.$i], 's' => intval($data['itms'.$i]));
        }
    }
    if (preg_match('/^itm([0-6])$/', $command, $m)) {
        $sl = $m[1];
        $snap['used_itm'] = isset($data['itm'.$sl]) ? (string)$data['itm'.$sl] : '';
        $snap['used_itmk'] = isset($data['itmk'.$sl]) ? (string)$data['itmk'.$sl] : '';
    }
    return $snap;
}

// 指令处理前钩子 / Pre-command hook
function ruleset_command_prepare_hook(&$data, $command)
{
    global $log, $mode;

    laika_init_state($data);
    laika_install_dynamic_dialogue($data);
    laika_restore_pending_dialogue($data);
    laika_inherit_team_cog($data);

    // 祝福和征税必须在本次对话中结算；只允许当前事件的有效选项。
    if (!empty($data['clbpara']['laika']['pending']['type'])) {
        $pending_type = $data['clbpara']['laika']['pending']['type'];
        if ($pending_type == 'tax' || $pending_type == 'blessing') {
            $pending_dialogue = $pending_type == 'tax' ? 'laika_tax' : 'laika_blessing';
            $choice = -1;
            $valid_choice = laika_parse_dialogue_choice($command, $pending_dialogue, $choice);
            if ($valid_choice && $pending_type == 'tax') {
                $demands = laika_get_pending_tax_demands($data['clbpara']['laika']['pending']);
                $valid_choice = ($choice >= 0 && $choice <= count($demands));
            } elseif ($valid_choice && $pending_type == 'blessing') {
                $cmap = laika_get_blessing_choice_map($data);
                $valid_choice = ($choice >= 0 && $choice <= $cmap['max_idx']);
            }
            if (!$valid_choice) {
                laika_restore_pending_dialogue($data);
                laika_install_dynamic_dialogue($data);
                $log .= '<span class="yellow">莱卡等待你完成当前选择。</span><br>';
                return false;
            }
        }
    }

    // 引力井锁定：禁止在遭遇战中选择逃跑
    if (in_array(isset($mode) ? $mode : '', Array('combat', 'revcombat'), true)
        && $command === 'back'
        && laika_has_active_debuff($data, 'no_escape')) {
        $log .= '<span class="red">引力井锁死了退路，你无法从这场遭遇中逃跑！</span><br>';
        return false;
    }

    // 移动/探索必须在预计单步齿轮扣除后仍付得起行动消耗
    if (($command == 'move' || $command == 'search')
        && laika_can_start_move_search($command, $data, isset($GLOBALS['moveto']) ? $GLOBALS['moveto'] : 99)
        && !empty($data['clbpara']['laika']['cog']['active'])) {
        $projected_data = laika_project_next_cog_effects($data);
        if (!laika_can_start_move_search($command, $projected_data, isset($GLOBALS['moveto']) ? $GLOBALS['moveto'] : 99)) {
            $log .= '<span class="red">齿轮预计会让你无法支付这次行动；请先恢复资源。</span><br>';
            return false;
        }
    }

    if (!laika_is_effective_action($command, $data)) return true;

    $state = &$data['clbpara']['laika'];
    $state['actions']++;
    $state['action_in_progress'] = 1;
    $state['important_items_before'] = laika_collect_important_item_counts($data);
    $state['_pre_action'] = laika_capture_pre_action_snapshot($data, $command);
    if ((in_array(isset($mode) ? $mode : '', Array('combat', 'revcombat'), true) && $command !== 'back')
        || in_array($command, Array('chase', 'pchase', 'dfight', 'cover'), true)) {
        $state['_initiated_attack'] = 1;
    } else {
        unset($state['_initiated_attack']);
    }

    if (!empty($state['cog']['active'])) {
        $should_step_cog = true;
        if (laika_has_active_blessing($data, 'retrograde_cog')) {
            // 逆行摆锤：齿轮每 2 次有效行动才推进 1 格
            $state['cog_half_step'] = empty($state['cog_half_step']) ? 1 : 0;
            if (!empty($state['cog_half_step'])) $should_step_cog = false;
        }
        if ($should_step_cog) {
            $new_progress = laika_advance_cog_progress($data);
            // 仅对当前行动者应用单步侵蚀，避免待机队友一次性补扣几十步暴毙
            $state['cog']['applied_progress'] = laika_apply_cog_single_step($data, $new_progress);

            if (intval($data['hp']) <= 0) {
                $log .= '<span class="red b">齿轮碾过了你最后能够被称为“存在”的部分。</span><br>';
                unset($state['action_in_progress'], $state['_pre_action'], $state['_initiated_attack']);
                include_once GAME_ROOT.'./include/state.func.php';
                death('event', '', 0, '宇宙公理之齿轮', $data);
                return false;
            }
        }
    }

    $state['progress_snapshot'] = laika_collect_progress_snapshot($data);
    if (!empty($data['name'])) $GLOBALS['laika_live_pdata_cache'][$data['name']] = $data;

    return true;
}

function laika_project_next_cog_effects($data)
{
    if (laika_has_active_blessing($data, 'retrograde_cog') && empty($data['clbpara']['laika']['cog_half_step'])) {
        return $data;
    }
    $projected = $data;
    $cfg = laika_get_config('cog');
    $cog = $data['clbpara']['laika']['cog'];
    $budget = max(1, intval($cog['budget']));
    $next_step = isset($cog['progress']) ? intval($cog['progress']) + 1 : 1;
    $stage = laika_get_cog_stage($next_step, $budget);
    if ($stage > 0 && !empty($cfg['effects'][$stage])) {
        laika_apply_cog_effect($projected, $cfg['effects'][$stage]);
    }
    return $projected;
}

function laika_apply_post_action_blessing_effects(&$data, $pre)
{
    global $log, $nosta;

    if (!is_array($pre) || intval($data['hp']) <= 0 || !laika_has_active_blessing($data)) return;
    $state = &$data['clbpara']['laika'];

    // 零点能：还原穿戴装备有限耐久与电子设备电量
    if (laika_has_active_blessing($data, 'zero_point')) {
        $restored_names = Array();
        foreach ($pre['equip_dur'] as $eq => $info) {
            if (!empty($data[$eq]) && $data[$eq] === $info['name']
                && isset($data[$eq.'s']) && $data[$eq.'s'] !== $nosta && is_numeric($data[$eq.'s'])
                && intval($data[$eq.'s']) < intval($info['s'])) {
                $data[$eq.'s'] = intval($info['s']);
                $restored_names[] = laika_html($info['name']);
            }
        }
        foreach ($pre['elec_dur'] as $sl => $info) {
            if (!empty($data['itm'.$sl]) && $data['itm'.$sl] === $info['name']
                && isset($data['itms'.$sl]) && is_numeric($data['itms'.$sl])
                && intval($data['itms'.$sl]) < intval($info['s'])) {
                $data['itms'.$sl] = intval($info['s']);
                $restored_names[] = laika_html($info['name']);
            }
        }
        if (!empty($restored_names)) {
            $log .= '<span class="lime">零点能抹去了器物损耗（'.implode('、', array_unique($restored_names)).'耐久已还原）。</span><br>';
        }
    }

    // 熵增补给：补给品恢复量减半
    if (laika_has_active_debuff($data, 'half_supply')
        && $pre['used_itmk'] !== '' && strpos($pre['used_itmk'], 'H') === 0) {
        $cut_parts = Array();
        if (intval($data['hp']) > intval($pre['hp'])) {
            $gain = intval($data['hp']) - intval($pre['hp']);
            $cut = intval(floor($gain * 0.5));
            if ($cut > 0) {
                $data['hp'] -= $cut;
                $cut_parts[] = $cut.' 点生命';
            }
        }
        if (intval($data['sp']) > intval($pre['sp'])) {
            $gain = intval($data['sp']) - intval($pre['sp']);
            $cut = intval(floor($gain * 0.5));
            if ($cut > 0) {
                $data['sp'] -= $cut;
                $cut_parts[] = $cut.' 点体力';
            }
        }
        if (!empty($cut_parts)) {
            $log .= '<span class="red">熵增补给耗散了半数药效（少恢复了 '.implode('、', $cut_parts).'）。</span><br>';
        }
    }

    // 丰饶星云：交战/拾尸金钱 ×2.5，磨刀石/钉/针线包/技能书收益 +50%
    if (laika_has_active_blessing($data, 'nebula_plenty')) {
        if (in_array($pre['mode'], Array('combat', 'revcombat', 'corpse'), true)
            && intval($data['money']) > intval($pre['money'])) {
            $extra = intval(round((intval($data['money']) - intval($pre['money'])) * 1.5));
            if ($extra > 0) {
                $data['money'] = intval($data['money']) + $extra;
                $log .= '<span class="lime">丰饶星云聚拢了额外 '.$extra.' 金钱！</span><br>';
            }
        }
        $is_enhance_tool = ($pre['used_itm'] !== '' && (
            strpos($pre['used_itm'], '磨刀石') !== false
            || strpos($pre['used_itm'], '钉') !== false
            || strpos($pre['used_itm'], '针线包') !== false
            || strpos($pre['used_itmk'], 'V') === 0
        ));
        if ($is_enhance_tool) {
            foreach (Array('wepe', 'arbe', 'arhe', 'arae', 'arfe', 'att', 'def') as $ef) {
                if (isset($data[$ef], $pre[$ef]) && intval($data[$ef]) > intval($pre[$ef])) {
                    $bonus = max(1, intval(round((intval($data[$ef]) - intval($pre[$ef])) * 0.5)));
                    $data[$ef] = intval($data[$ef]) + $bonus;
                }
            }
            foreach (Array('wp', 'wk', 'wg', 'wc', 'wd', 'wf') as $mf) {
                if (isset($data[$mf], $pre['mastery'][$mf]) && intval($data[$mf]) > intval($pre['mastery'][$mf])) {
                    $bonus = max(1, intval(round((intval($data[$mf]) - intval($pre['mastery'][$mf])) * 0.5)));
                    $data[$mf] = intval($data[$mf]) + $bonus;
                }
            }
            $log .= '<span class="lime">丰饶星云增幅了本次强化与研读收益！</span><br>';
        }
    }

    // 引力弹弓：交战经验与熟练增量翻倍
    if (laika_has_active_blessing($data, 'gravity_assist')
        && (in_array($pre['mode'], Array('combat', 'revcombat'), true) || intval($data['exp']) > intval($pre['exp']))) {
        $exp_bonus = 0;
        $sk_bonus = 0;
        if (intval($data['exp']) > intval($pre['exp'])) {
            $exp_bonus = intval($data['exp']) - intval($pre['exp']);
            $data['exp'] = intval($data['exp']) + $exp_bonus;
        }
        foreach (Array('wp', 'wk', 'wg', 'wc', 'wd', 'wf') as $mf) {
            if (isset($data[$mf], $pre['mastery'][$mf]) && intval($data[$mf]) > intval($pre['mastery'][$mf])) {
                $delta_m = intval($data[$mf]) - intval($pre['mastery'][$mf]);
                $data[$mf] = intval($data[$mf]) + $delta_m;
                $sk_bonus += $delta_m;
            }
        }
        if ($exp_bonus > 0 || $sk_bonus > 0) {
            $ga_parts = Array();
            if ($exp_bonus > 0) $ga_parts[] = '经验 +'.$exp_bonus;
            if ($sk_bonus > 0) $ga_parts[] = '熟练度 +'.$sk_bonus;
            $log .= '<span class="lime">引力弹弓牵引余势，额外获得了 '.implode('、', $ga_parts).'！</span><br>';
        }
    }

    // 拉格朗日：每步清除 1 项普通异常，休整恢复 ×2.5
    if (laika_has_active_blessing($data, 'lagrange_point')) {
        if (!empty($data['inf']) && is_string($data['inf'])) {
            $data['inf'] = substr($data['inf'], 1);
            $log .= '<span class="lime">拉格朗日静默点抚平了你身上的一处伤势。</span><br>';
        }
        if (strpos($pre['command'], 'rest') === 0 || $pre['mode'] === 'rest') {
            if (intval($data['hp']) > intval($pre['hp'])) {
                $add = intval(round((intval($data['hp']) - intval($pre['hp'])) * 1.5));
                $data['hp'] = min(intval($data['mhp']), intval($data['hp']) + $add);
            }
            if (intval($data['sp']) > intval($pre['sp'])) {
                $add = intval(round((intval($data['sp']) - intval($pre['sp'])) * 1.5));
                $data['sp'] = min(intval($data['msp']), intval($data['sp']) + $add);
            }
        }
    }

    // 天球和声：歌唱返还 50% 体力、歌魂增长翻倍、回 12% 生命
    if ($pre['command'] === 'song') {
        if (laika_has_active_blessing($data, 'musica_universalis')) {
            if (intval($pre['sp']) > intval($data['sp'])) {
                $refund = intval(round((intval($pre['sp']) - intval($data['sp'])) * 0.5));
                $data['sp'] = min(intval($data['msp']), intval($data['sp']) + $refund);
            }
            if (isset($data['mss'], $pre['mss']) && intval($data['mss']) > intval($pre['mss'])) {
                $data['mss'] = intval($data['mss']) + (intval($data['mss']) - intval($pre['mss']));
            }
            if (isset($data['ss'], $pre['ss']) && intval($data['ss']) > intval($pre['ss'])) {
                $data['ss'] = intval($data['ss']) + (intval($data['ss']) - intval($pre['ss']));
                if (isset($data['mss'])) $data['mss'] = max(intval($data['mss']), intval($data['ss']));
            }
            $heal = max(1, intval(round(max(1, intval($data['mhp'])) * 0.12)));
            $data['hp'] = min(intval($data['mhp']), intval($data['hp']) + $heal);
            $log .= '<span class="lime">天球和声与你的旋律共鸣，恢复了 '.$heal.' 点生命并增幅了歌魂！</span><br>';
        }
        if (laika_has_active_debuff($data, 'coordinate_broadcast')) {
            laika_broadcast_location($data);
        }
    }

    // 静默戒律：主动发起攻击后祝福立即破碎并流失 50% 当前体力
    if ((!empty($state['_break_peace_pact']) || !empty($state['_initiated_attack']))
        && laika_has_active_debuff($data, 'peace_pact')) {
        $bname = $state['blessing']['name'];
        unset($state['blessing'], $state['_break_peace_pact']);
        $data['sp'] = intval(floor(max(0, intval($data['sp'])) * 0.5));
        $log .= '<span class="red">你打破了静默戒律，'.laika_html($bname).'应声破碎，体力流失了一半！</span><br>';
    }
    unset($state['_break_peace_pact']);
}

// 指令处理后钩子 / Post-command hook
function ruleset_command_end_hook(&$data, $command)
{
    global $log;

    laika_init_state($data);
    $state = &$data['clbpara']['laika'];

    $choice = -1;
    if (laika_parse_dialogue_choice($command, 'laika_tax', $choice)) {
        laika_resolve_tax($data, $choice);
    } elseif (laika_parse_dialogue_choice($command, 'laika_blessing', $choice)) {
        laika_resolve_blessing($data, $choice);
    }

    $did_action = !empty($state['action_in_progress']);
    $pre_action = isset($state['_pre_action']) ? $state['_pre_action'] : null;
    unset($state['action_in_progress'], $state['_pre_action']);

    if ($did_action && intval($data['hp']) > 0) {
        laika_apply_post_action_blessing_effects($data, $pre_action);
    }
    unset($state['_initiated_attack']);

    if ($did_action) {
        laika_queue_important_item_gains($data, isset($state['important_items_before']) ? $state['important_items_before'] : Array());
    }
    unset($state['important_items_before']);

    if ($did_action && intval($data['hp']) > 0) {
        laika_tick_blessing($data);
        laika_tick_tax_conditions($data);
    }

    if (intval($data['hp']) > 0 && !laika_has_pending_event($data) && empty($data['clbpara']['dialogue'])) {
        laika_process_item_candidate($data);
    }
    if ($did_action && intval($data['hp']) > 0 && !laika_has_pending_event($data) && empty($data['clbpara']['dialogue'])) {
        laika_check_stat_thresholds($data);
    }
    if ($did_action && intval($data['hp']) > 0 && !laika_has_pending_event($data) && empty($data['clbpara']['dialogue'])) {
        laika_maybe_offer_blessing($data);
    }

    if (intval($data['hp']) <= 0 && !empty($state['tax_condition_death'])) {
        unset($state['tax_condition_death']);
        $log .= '<span class="red">你没能承受已经签下的星辰契约。</span><br>';
        include_once GAME_ROOT.'./include/state.func.php';
        death('event', '', 0, '星辰之代价', $data);
    }

    if (!laika_has_pending_event($data)) {
        $state['progress_snapshot'] = laika_collect_progress_snapshot($data);
    }
    laika_install_dynamic_dialogue($data);
    laika_restore_pending_dialogue($data);
    if (!empty($data['name'])) $GLOBALS['laika_live_pdata_cache'][$data['name']] = $data;
}

function ruleset_game_render_hook(&$data)
{
    if (!laika_has_pending_event($data)) return false;
    $changed = laika_install_dynamic_dialogue($data);
    if (laika_restore_pending_dialogue($data)) $changed = true;
    return $changed;
}

function laika_activate_cog(&$data, $item_name)
{
    global $log, $db, $tablepre, $now;

    laika_init_state($data);
    $cfg = laika_get_config('cog');
    if (empty($cfg['trigger_items'][$item_name])) return false;

    $state = &$data['clbpara']['laika'];
    if (!empty($state['cog']['active'])) {
        $log .= '<span class="grey">齿轮确认了新的剧情分支，但拒绝重置已经产生的牺牲。</span><br>';
        return false;
    }

    $trigger = $cfg['trigger_items'][$item_name];
    $team_key = !empty($data['teamID']) ? $data['teamID'] : '';
    $member_pids = Array(intval($data['pid']));
    $member_rows = Array();
    if ($team_key !== '' && isset($db) && isset($tablepre) && method_exists($db, 'query')) {
        $safe_team = gstrfilter($team_key);
        $result = $db->query("SELECT pid,clbpara FROM {$tablepre}players WHERE teamID='$safe_team' AND type=0");
        while ($row = $db->fetch_array($result)) {
            $member_pid = intval($row['pid']);
            if ($member_pid == intval($data['pid'])) continue;
            $member_clbpara = get_clbpara($row['clbpara']);
            if (!empty($member_clbpara['laika']['cog']['active'])) continue;
            $member_pids[] = $member_pid;
            $member_rows[] = Array('pid' => $member_pid, 'clbpara' => $member_clbpara);
        }
    }
    $member_pids = array_values(array_unique($member_pids));
    sort($member_pids, SORT_NUMERIC);

    $max_scale_members = isset($cfg['team_scale_max_members']) ? max(1, intval($cfg['team_scale_max_members'])) : 4;
    $scale_per_extra = isset($cfg['team_scale_per_extra_member']) ? floatval($cfg['team_scale_per_extra_member']) : 0.5;
    $effective_members = min($max_scale_members, max(1, count($member_pids)));
    $scaled_budget = intval(round(intval($trigger['budget']) * (1 + $scale_per_extra * ($effective_members - 1))));

    $cog_time = isset($now) ? intval($now) : time();
    $state['cog'] = Array(
        'active' => 1,
        'cog_id' => intval($data['pid']).'-'.$cog_time.'-'.rand(1000, 9999),
        'route' => $trigger['route'],
        'route_name' => $trigger['name'],
        'budget' => max(1, $scaled_budget),
        'progress' => 0,
        'applied_progress' => 0,
        'stage' => 0,
        'team_key' => $team_key,
        'member_pids' => $member_pids,
        'trigger_item' => $item_name,
        'checkpoints' => Array(),
    );

    if (isset($db) && isset($tablepre)) {
        foreach ($member_rows as $member) {
            $member_clbpara = $member['clbpara'];
            if (empty($member_clbpara['laika']) || !is_array($member_clbpara['laika'])) $member_clbpara['laika'] = Array();
            $member_clbpara['laika']['cog'] = $state['cog'];
            $member_clbpara['dialogue'] = 'laika_cog_start';
            $member_clbpara['noskip_dialogue'] = 1;
            $db->array_update(
                "{$tablepre}players",
                Array('clbpara' => json_encode($member_clbpara, JSON_UNESCAPED_UNICODE)),
                "pid='".$member['pid']."'"
            );
        }
    }

    laika_set_dialogue($data, 'laika_cog_start', true);
    $log .= '<span class="red b">你听见了并不存在于空气中的齿轮声（路线：'.laika_html($trigger['name']).'，行动预算：'.$state['cog']['budget'].'）。</span><br>';
    if (!empty($cfg['route_verdicts'][$trigger['route']])) {
        $log .= '<span class="clan">莱卡：'.laika_html($cfg['route_verdicts'][$trigger['route']]).'</span><br>';
    }
    laika_install_dynamic_dialogue($data);
    return true;
}

function laika_inherit_team_cog(&$data)
{
    global $db, $tablepre;

    if (!empty($data['clbpara']['laika']['cog']['active']) || empty($data['teamID'])) return;
    if (!isset($db) || !isset($tablepre) || !method_exists($db, 'query')) return;

    $safe_team = gstrfilter($data['teamID']);
    $result = $db->query("SELECT clbpara FROM {$tablepre}players WHERE teamID='$safe_team' AND type=0");
    $best = Array();
    while ($row = $db->fetch_array($result)) {
        $member_clbpara = get_clbpara($row['clbpara']);
        if (empty($member_clbpara['laika']['cog']['active'])) continue;
        $candidate = $member_clbpara['laika']['cog'];
        if (empty($candidate['member_pids']) || !in_array(intval($data['pid']), $candidate['member_pids'])) continue;
        if (empty($best) || intval($candidate['progress']) > intval($best['progress'])) $best = $candidate;
    }
    if (!empty($best)) {
        $best['applied_progress'] = intval($best['progress']);
        $data['clbpara']['laika']['cog'] = $best;
        laika_set_dialogue($data, 'laika_cog_start', true);
    }
}

function laika_advance_cog_progress(&$data)
{
    global $db, $tablepre;

    $cog = &$data['clbpara']['laika']['cog'];
    $current = isset($cog['progress']) ? intval($cog['progress']) : 0;
    $checkpoints = !empty($cog['checkpoints']) && is_array($cog['checkpoints']) ? $cog['checkpoints'] : Array();
    $member_pids = !empty($cog['member_pids']) ? array_map('intval', $cog['member_pids']) : Array(intval($data['pid']));
    $member_pids = array_values(array_unique(array_filter($member_pids)));
    if (count($member_pids) <= 1 || !isset($db) || !isset($tablepre) || !method_exists($db, 'query')) {
        $cog['progress'] = $current + 1;
        return $cog['progress'];
    }

    $pid_list = implode(',', $member_pids);
    $result = $db->query("SELECT pid,clbpara FROM {$tablepre}players WHERE pid IN ($pid_list) AND type=0");
    $members = Array();
    $max_progress = $current;
    while ($row = $db->fetch_array($result)) {
        $member_clbpara = get_clbpara($row['clbpara']);
        if (!empty($member_clbpara['laika']['cog']['active']) && laika_is_same_cog($member_clbpara['laika']['cog'], $cog)) {
            $max_progress = max($max_progress, intval($member_clbpara['laika']['cog']['progress']));
            if (!empty($member_clbpara['laika']['cog']['checkpoints']) && is_array($member_clbpara['laika']['cog']['checkpoints'])) {
                $checkpoints = array_merge($checkpoints, $member_clbpara['laika']['cog']['checkpoints']);
            }
        }
        $members[] = Array('pid' => intval($row['pid']), 'clbpara' => $member_clbpara);
    }

    $new_progress = $max_progress + 1;
    $cog['progress'] = $new_progress;
    $cog['checkpoints'] = $checkpoints;
    foreach ($members as $member) {
        if ($member['pid'] == intval($data['pid'])) continue;
        $member_clbpara = $member['clbpara'];
        if (empty($member_clbpara['laika']) || !is_array($member_clbpara['laika'])) $member_clbpara['laika'] = Array();
        if (empty($member_clbpara['laika']['cog']['active'])) {
            $member_clbpara['laika']['cog'] = $cog;
            $member_clbpara['laika']['cog']['applied_progress'] = $new_progress;
            $member_clbpara['dialogue'] = 'laika_cog_start';
            $member_clbpara['noskip_dialogue'] = 1;
        } elseif (laika_is_same_cog($member_clbpara['laika']['cog'], $cog)) {
            $member_clbpara['laika']['cog']['progress'] = $new_progress;
            $member_clbpara['laika']['cog']['checkpoints'] = $checkpoints;
        } else {
            continue;
        }
        $db->array_update(
            "{$tablepre}players",
            Array('clbpara' => json_encode($member_clbpara, JSON_UNESCAPED_UNICODE)),
            "pid='".$member['pid']."'"
        );
    }
    return $new_progress;
}

// 回拨宇宙公理之齿轮刻度（支持路线 Checkpoint 退火与逆行摆锤祝福，团队同步）。
function laika_rebate_cog_progress(&$data, $rebate, $reason_text = '', $checkpoint_key = '')
{
    global $log, $db, $tablepre;

    if (empty($data['clbpara']['laika']['cog']['active'])) return false;
    $rebate = max(0, intval($rebate));
    if ($rebate <= 0) return false;

    $cog = &$data['clbpara']['laika']['cog'];
    if (empty($cog['checkpoints']) || !is_array($cog['checkpoints'])) $cog['checkpoints'] = Array();
    if ($checkpoint_key !== '' && !empty($cog['checkpoints'][$checkpoint_key])) return false;

    $current = isset($cog['progress']) ? intval($cog['progress']) : 0;
    $checkpoints = $cog['checkpoints'];
    $member_pids = !empty($cog['member_pids']) ? array_map('intval', $cog['member_pids']) : Array(intval($data['pid']));
    $member_pids = array_values(array_unique(array_filter($member_pids)));
    $members = Array();

    if (count($member_pids) > 1 && isset($db) && isset($tablepre) && method_exists($db, 'query')) {
        $pid_list = implode(',', $member_pids);
        $result = $db->query("SELECT pid,clbpara FROM {$tablepre}players WHERE pid IN ($pid_list) AND type=0");
        while ($row = $db->fetch_array($result)) {
            $member_clbpara = get_clbpara($row['clbpara']);
            if (!empty($member_clbpara['laika']['cog']['active']) && laika_is_same_cog($member_clbpara['laika']['cog'], $cog)) {
                $current = max($current, intval($member_clbpara['laika']['cog']['progress']));
                if (!empty($member_clbpara['laika']['cog']['checkpoints']) && is_array($member_clbpara['laika']['cog']['checkpoints'])) {
                    $checkpoints = array_merge($checkpoints, $member_clbpara['laika']['cog']['checkpoints']);
                }
            }
            $members[] = Array('pid' => intval($row['pid']), 'clbpara' => $member_clbpara);
        }
        if ($checkpoint_key !== '' && !empty($checkpoints[$checkpoint_key])) {
            $cog['checkpoints'] = $checkpoints;
            return false;
        }
    }

    if ($checkpoint_key !== '') $checkpoints[$checkpoint_key] = 1;
    $new_progress = max(0, $current - $rebate);
    $budget = max(1, intval($cog['budget']));
    $new_stage = laika_get_cog_stage($new_progress, $budget);

    $cog['progress'] = $new_progress;
    $cog['applied_progress'] = $new_progress;
    $cog['stage'] = $new_stage;
    $cog['checkpoints'] = $checkpoints;

    foreach ($members as $member) {
        if ($member['pid'] == intval($data['pid'])) continue;
        $member_clbpara = $member['clbpara'];
        if (!empty($member_clbpara['laika']['cog']['active']) && laika_is_same_cog($member_clbpara['laika']['cog'], $cog)) {
            $member_clbpara['laika']['cog']['progress'] = $new_progress;
            $member_clbpara['laika']['cog']['applied_progress'] = $new_progress;
            $member_clbpara['laika']['cog']['stage'] = $new_stage;
            $member_clbpara['laika']['cog']['checkpoints'] = $checkpoints;
            $db->array_update(
                "{$tablepre}players",
                Array('clbpara' => json_encode($member_clbpara, JSON_UNESCAPED_UNICODE)),
                "pid='".$member['pid']."'"
            );
        }
    }

    if ($reason_text !== '') {
        $log .= '<span class="lime">【公理退火】'.laika_html($reason_text).'，齿轮刻度回拨至 '.$new_progress.' / '.$budget.'。</span><br>';
    }
    return true;
}

function laika_try_cog_checkpoint(&$data, $expected_route, $checkpoint_key, $rebate, $label)
{
    global $log;

    if (empty($data['clbpara']['laika']['cog']['active'])) return false;
    $route = isset($data['clbpara']['laika']['cog']['route']) ? $data['clbpara']['laika']['cog']['route'] : '';
    if ($route !== $expected_route) return false;
    $ok = laika_rebate_cog_progress($data, $rebate, $label.'（退火 -'.intval($rebate).'）', $checkpoint_key);
    if ($ok) {
        $cog_cfg = laika_get_config('cog');
        if (!empty($cog_cfg['anneal_verdicts'][$expected_route])) {
            $log .= '<span class="clan">莱卡：'.laika_html($cog_cfg['anneal_verdicts'][$expected_route]).'</span><br>';
        }
    }
    return $ok;
}

function laika_is_same_cog($left, $right)
{
    if (!empty($left['cog_id']) && !empty($right['cog_id'])) return $left['cog_id'] === $right['cog_id'];
    return !empty($left['trigger_item']) && !empty($right['trigger_item'])
        && $left['trigger_item'] === $right['trigger_item']
        && intval($left['budget']) === intval($right['budget']);
}

function laika_get_cog_stage($progress, $budget)
{
    if (intval($progress) <= 0) return 0;
    $cfg = laika_get_config('cog');
    $percent = $budget > 0 ? ($progress * 100 / $budget) : 100;
    $stage = 0;
    foreach ($cfg['stage_percentages'] as $candidate => $required) {
        if ($percent >= $required) $stage = intval($candidate);
    }
    return $stage;
}

// 仅应用当前这一步的齿轮侵蚀（用于 v2 正常行动，杜绝组队连坐补扣）。
function laika_apply_cog_single_step(&$data, $step)
{
    global $log;

    $cfg = laika_get_config('cog');
    $cog = &$data['clbpara']['laika']['cog'];
    $budget = max(1, intval($cog['budget']));
    $old_stage = isset($cog['stage']) ? intval($cog['stage']) : 0;
    $step = max(1, intval($step));
    $stage = laika_get_cog_stage($step, $budget);

    $eroded = Array();
    if ($stage > 0 && !empty($cfg['effects'][$stage])) {
        laika_apply_cog_effect($data, $cfg['effects'][$stage], $eroded);
    }
    if (intval($data['hp']) > 0) {
        $cog['stage'] = $stage;
        if ($stage > $old_stage && isset($cfg['stage_text'][$stage])) {
            $log .= '<span class="red">'.laika_html($cfg['stage_text'][$stage]).'</span><br>';
        } elseif ($step % 10 == 0) {
            $log .= '<span class="grey">齿轮刻度：'.$step.' / '.$budget.'。</span><br>';
        }
        if ($stage >= 2 && !empty($eroded)) {
            $log .= '<span class="red">【齿轮侵蚀·阶段 '.$stage.'】公理磨损了你的存在（'.implode('、', $eroded).'）。</span><br>';
        }
    }
    return $step;
}

// 保留区间辅助函数供单人连续步进测试调用。
function laika_apply_cog_range(&$data, $from, $to)
{
    global $log;

    if ($to < $from) return intval($from) - 1;
    $cfg = laika_get_config('cog');
    $cog = &$data['clbpara']['laika']['cog'];
    $budget = max(1, intval($cog['budget']));
    $old_stage = isset($cog['stage']) ? intval($cog['stage']) : 0;

    $from = max(1, intval($from));
    $to = min(intval($to), $from + $budget + 100);
    $last_step = $from - 1;
    for ($step = $from; $step <= $to; $step++) {
        $stage = laika_get_cog_stage($step, $budget);
        if ($stage <= 0 || empty($cfg['effects'][$stage])) continue;
        laika_apply_cog_effect($data, $cfg['effects'][$stage]);
        $last_step = $step;
        if (intval($data['hp']) <= 0) break;
        $cog['stage'] = $stage;
    }

    if (intval($cog['stage']) > $old_stage && isset($cfg['stage_text'][$cog['stage']])) {
        $log .= '<span class="red">'.laika_html($cfg['stage_text'][$cog['stage']]).'</span><br>';
    } elseif ($to % 10 == 0) {
        $log .= '<span class="grey">齿轮刻度：'.$to.' / '.$budget.'。</span><br>';
    }
    return $last_step;
}

function laika_apply_cog_effect(&$data, $effect, &$eroded = null)
{
    $mhp = max(1, intval($data['mhp']));
    $msp = max(1, intval($data['msp']));
    $eroded = Array();

    if (!empty($effect['hp_loss_percent'])) {
        $data['hp'] -= max(1, intval(ceil($mhp * $effect['hp_loss_percent'] / 100)));
    }
    if (!empty($effect['sp_loss_percent'])) {
        $data['sp'] = max(0, intval($data['sp']) - max(1, intval(ceil($msp * $effect['sp_loss_percent'] / 100))));
    }
    if (!empty($effect['att_decay_percent'])) {
        $old_att = intval($data['att']);
        $data['att'] = max(1, $old_att - max(1, intval(ceil(max(1, $old_att) * $effect['att_decay_percent'] / 100))));
        if ($old_att > $data['att']) $eroded[] = '基础攻击 -'.($old_att - $data['att']);
    }
    if (!empty($effect['def_decay_percent'])) {
        $old_def = intval($data['def']);
        $data['def'] = max(1, $old_def - max(1, intval(ceil(max(1, $old_def) * $effect['def_decay_percent'] / 100))));
        if ($old_def > $data['def']) $eroded[] = '基础防御 -'.($old_def - $data['def']);
    }
    if (!empty($effect['max_decay_percent'])) {
        $old_mhp = intval($data['mhp']);
        $old_msp = intval($data['msp']);
        $data['mhp'] = max(1, $old_mhp - max(1, intval(ceil(max(1, $old_mhp) * $effect['max_decay_percent'] / 100))));
        $data['msp'] = max(1, $old_msp - max(1, intval(ceil(max(1, $old_msp) * $effect['max_decay_percent'] / 100))));
        if ($old_mhp > $data['mhp']) $eroded[] = '生命上限 -'.($old_mhp - $data['mhp']);
        if ($old_msp > $data['msp']) $eroded[] = '体力上限 -'.($old_msp - $data['msp']);
        $data['hp'] = min(intval($data['hp']), intval($data['mhp']));
        $data['sp'] = min(intval($data['sp']), intval($data['msp']));
    }
}

function laika_process_item_candidate(&$data)
{
    global $log;

    if (empty($data['clbpara']['laika']['item_candidates'])) return false;
    $candidate = array_shift($data['clbpara']['laika']['item_candidates']);
    $after_count = laika_count_inventory_item($data, $candidate['name']);
    $gained = $after_count - intval($candidate['before_count']);

    if ($gained <= 0) {
        if (!empty($data['itm0']) && $data['itm0'] == $candidate['name']) {
            array_unshift($data['clbpara']['laika']['item_candidates'], $candidate);
            return false;
        }
        return false;
    }

    if (laika_has_active_blessing($data, 'axiom_eclipse')) {
        $log .= '<span class="lime">公理食相遮蔽了天平，重要进度“'.laika_html($candidate['name']).'”免代价成立。</span><br>';
        return false;
    }

    $rollback = Array(
        'kind' => 'item',
        'item_name' => $candidate['name'],
        'amount' => max(1, $gained),
    );
    return laika_schedule_tax(
        $data,
        'important_item',
        '你获得了重要进度“'.$candidate['name'].'”。',
        $rollback,
        'important'
    );
}

function laika_check_stat_thresholds(&$data)
{
    global $log;

    $cfg = laika_get_config('tax');
    $state = &$data['clbpara']['laika'];
    $eclipse = laika_has_active_blessing($data, 'axiom_eclipse');

    foreach ($cfg['stat_thresholds'] as $stat => $thresholds) {
        $stat_info = laika_get_threshold_stat($data, $stat);
        $crossed_keys = Array();
        $lowest_crossed = null;
        $highest_crossed = null;
        foreach ($thresholds as $threshold) {
            $tval = intval($threshold);
            $key = $stat.':'.$tval;
            if (!empty($state['thresholds'][$key])) continue;
            if ($stat_info['value'] <= $tval) continue;
            $crossed_keys[] = $key;
            if ($lowest_crossed === null || $tval < $lowest_crossed) $lowest_crossed = $tval;
            if ($highest_crossed === null || $tval > $highest_crossed) $highest_crossed = $tval;
        }
        if (empty($crossed_keys)) continue;

        if ($eclipse) {
            foreach ($crossed_keys as $ck) {
                $state['thresholds'][$ck] = 1;
            }
            $log .= '<span class="lime">公理食相遮蔽了天平，你的'.$cfg['stat_labels'][$stat].'免代价越过了星辰范畴 '.$highest_crossed.'。</span><br>';
            continue;
        }

        $rollback = Array(
            'kind' => 'threshold',
            'key' => $stat.':'.$highest_crossed,
            'keys' => $crossed_keys,
            'stat' => $stat,
            'field' => $stat_info['field'],
            'threshold' => intval($lowest_crossed),
        );
        return laika_schedule_tax(
            $data,
            'stat_threshold',
            '你的'.$cfg['stat_labels'][$stat].'越过了星辰范畴 '.$highest_crossed.'。',
            $rollback,
            'threshold'
        );
    }
    return false;
}

function laika_get_threshold_stat($data, $stat)
{
    if ($stat == 'mastery') {
        $best_field = 'wp';
        $best = laika_get_best_mastery($data, $best_field);
        return Array('value' => $best, 'field' => $best_field);
    }
    if ($stat == 'weapon_power') {
        return Array('value' => isset($data['wepe']) ? intval($data['wepe']) : 0, 'field' => 'wepe');
    }
    if ($stat == 'armor_power') {
        $total = intval(isset($data['arbe']) ? $data['arbe'] : 0)
            + intval(isset($data['arhe']) ? $data['arhe'] : 0)
            + intval(isset($data['arae']) ? $data['arae'] : 0)
            + intval(isset($data['arfe']) ? $data['arfe'] : 0);
        return Array('value' => $total, 'field' => 'armor_power');
    }
    return Array('value' => isset($data[$stat]) ? intval($data[$stat]) : 0, 'field' => $stat);
}

function laika_schedule_tax(&$data, $source, $description, $rollback, $severity)
{
    global $log;

    laika_init_state($data);
    if (laika_has_pending_event($data)) return false;

    $demands = laika_generate_tax_demands($data, $severity);
    $data['clbpara']['laika']['pending'] = Array(
        'type' => 'tax',
        'source' => $source,
        'description' => $description,
        'rollback' => $rollback,
        'demands' => $demands,
        'demand' => $demands[0],
    );
    laika_set_dialogue($data, 'laika_tax', true);
    $log .= '<span class="yellow b">【星辰之代价】莱卡要求结算这次前进。</span><br>';
    laika_install_dynamic_dialogue($data);
    return true;
}

// 同时生成数值献祭、器物献祭（优先背包/副槽）、公理契约最多三种缴付方案供玩家选择。
function laika_generate_tax_demands($data, $severity)
{
    $cfg = laika_get_config('tax');
    $rate = isset($cfg['severity_rates'][$severity]) ? intval($cfg['severity_rates'][$severity]) : 10;
    $demands = Array();

    $stat_candidates = laika_get_tax_stat_candidates($data, $rate);
    if (!empty($stat_candidates)) {
        $sc = $stat_candidates[array_rand($stat_candidates)];
        $demands[] = Array(
            'type' => 'stat',
            'field' => $sc['field'],
            'name' => $sc['name'],
            'amount' => $sc['amount'],
            'floor' => $sc['floor'],
            'description' => '永久交出 '.intval($sc['amount']).' 点'.$sc['name'].'。',
            'button' => '交付数值（-'.intval($sc['amount']).' '.$sc['name'].'）',
        );
    }

    $item_candidates = laika_get_tax_item_candidates($data);
    if (!empty($item_candidates)) {
        $ic = $item_candidates[array_rand($item_candidates)];
        $demands[] = Array(
            'type' => 'item',
            'slot' => $ic['slot'],
            'name' => $ic['name'],
            'description' => '交出你身上的 '.$ic['name'].'。',
            'button' => '交付器物（'.$ic['name'].'）',
        );
    }

    $condition_key = array_rand($cfg['conditions']);
    $condition = $cfg['conditions'][$condition_key];
    $loss_desc = Array();
    if (!empty($condition['hp_loss_percent'])) $loss_desc[] = '每次行动失去'.$condition['hp_loss_percent'].'%最大生命';
    if (!empty($condition['sp_loss_percent'])) $loss_desc[] = '每次行动失去'.$condition['sp_loss_percent'].'%最大体力';
    $demands[] = Array(
        'type' => 'condition',
        'condition_key' => $condition_key,
        'condition' => $condition,
        'description' => '接受契约“'.$condition['name'].'”：接下来'.intval($condition['actions']).'次行动，'.implode('，', $loss_desc).'。',
        'button' => '签下契约（'.$condition['name'].' · '.intval($condition['actions']).'动）',
    );

    return $demands;
}

function laika_get_tax_stat_candidates($data, $rate)
{
    $cfg = laika_get_config('tax');
    $candidates = Array();
    foreach ($cfg['stat_pool'] as $field => $info) {
        if (!isset($data[$field]) || !is_numeric($data[$field])) continue;
        $value = intval($data[$field]);
        $floor = intval($info['floor']);
        if ($value <= $floor) continue;
        $amount = max(1, intval(ceil($value * $rate / 100)));
        $amount = min($amount, $value - $floor);
        if ($amount <= 0) continue;
        $candidates[] = Array('field' => $field, 'name' => $info['name'], 'amount' => $amount, 'floor' => $floor);
    }
    return $candidates;
}

// 优先抽取背包与副手/饰品，仅当无可用非保护物品时才抽取穿戴中的主武器与四防具。
function laika_get_tax_item_candidates($data)
{
    $cfg = laika_get_config('tax');
    $preferred = Array();
    for ($i = 1; $i <= 6; $i++) {
        $slot = 'itm'.$i;
        if (empty($data[$slot]) || empty($data['itms'.$i])) continue;
        if (in_array($data[$slot], $cfg['protected_items'], true)) continue;
        $preferred[] = Array('slot' => $slot, 'name' => $data[$slot]);
    }
    foreach (Array('wep2', 'art') as $slot) {
        if (empty($data[$slot]) || empty($data[$slot.'s'])) continue;
        if (in_array($data[$slot], $cfg['protected_items'], true)) continue;
        $preferred[] = Array('slot' => $slot, 'name' => $data[$slot]);
    }
    if (!empty($preferred)) return $preferred;

    $fallback = Array();
    foreach (Array('wep', 'arb', 'arh', 'ara', 'arf') as $slot) {
        if (empty($data[$slot]) || empty($data[$slot.'s'])) continue;
        if (in_array($data[$slot], $cfg['protected_items'], true)) continue;
        $fallback[] = Array('slot' => $slot, 'name' => $data[$slot]);
    }
    return $fallback;
}

function laika_resolve_tax(&$data, $choice)
{
    global $log;

    if (empty($data['clbpara']['laika']['pending']['type']) || $data['clbpara']['laika']['pending']['type'] != 'tax') return false;
    $pending = $data['clbpara']['laika']['pending'];
    $demands = laika_get_pending_tax_demands($pending);
    $refuse_idx = count($demands);
    $paid = false;

    if ($choice >= 0 && $choice < $refuse_idx && isset($demands[$choice])) {
        $paid = laika_apply_tax_demand($data, $demands[$choice]);
        if ($paid) {
            if ($pending['rollback']['kind'] == 'threshold') {
                $keys = !empty($pending['rollback']['keys']) && is_array($pending['rollback']['keys'])
                    ? $pending['rollback']['keys'] : Array($pending['rollback']['key']);
                foreach ($keys as $k) {
                    $data['clbpara']['laika']['thresholds'][$k] = 1;
                }
            }
            $data['clbpara']['laika']['stats']['tax_paid'] = intval($data['clbpara']['laika']['stats']['tax_paid']) + 1;
            $chosen_demand = $demands[$choice];
            if ($chosen_demand['type'] === 'stat') {
                if (in_array($chosen_demand['field'], Array('mhp', 'msp'), true)) {
                    $log .= '<span class="lime">你献祭了 '.intval($chosen_demand['amount']).' 点'.laika_html($chosen_demand['name']).'。天平沉下，莱卡平静地记录道：“生命与体魄的刻度已经折抵，本次前进成立。”</span><br>';
                } else {
                    $log .= '<span class="lime">你永久交出了 '.intval($chosen_demand['amount']).' 点'.laika_html($chosen_demand['name']).'。星光收拢，莱卡合上账页：“等价的削减已经核收，本次前进成立。”</span><br>';
                }
            } elseif ($chosen_demand['type'] === 'item') {
                $log .= '<span class="lime">你交出了「'.laika_html($chosen_demand['name']).'」，器物在无温的星光中化作尘埃。莱卡微微颔首：“哇呼～武装与器物的重量，足以抵消这一步。”</span><br>';
            } elseif ($chosen_demand['type'] === 'condition') {
                $cname = isset($chosen_demand['condition']['name']) ? $chosen_demand['condition']['name'] : '星辰契约';
                $cacts = isset($chosen_demand['condition']['actions']) ? intval($chosen_demand['condition']['actions']) : 0;
                $log .= '<span class="lime">你立下了契约【'.laika_html($cname).'】（持续 '.$cacts.' 次行动）。莱卡指尖的星轨缠上你的脉搏：“分期偿付的代价同样有效，请按约走完这段轨道。”</span><br>';
            } else {
                $log .= '<span class="lime">你交付了代价。莱卡承认这次前进已经成立。</span><br>';
            }
        } else {
            $log .= '<span class="red">所选代价已无法交付；归零结算自动生效。</span><br>';
        }
    }

    if (!$paid) {
        laika_rollback_progress($data, $pending['rollback']);
        $data['clbpara']['laika']['stats']['tax_refused'] = intval($data['clbpara']['laika']['stats']['tax_refused']) + 1;
        $seed = intval($data['clbpara']['laika']['actions']) + intval($data['clbpara']['laika']['stats']['tax_refused']);
        $refuse_msg = laika_pick_copy('tax_refuse_log', $seed, '你拒绝了代价。与其对应的进度被公理抹除。');
        $log .= '<span class="red">'.laika_html($refuse_msg).'</span><br>';
    }

    unset($data['clbpara']['laika']['pending']);
    laika_clear_dialogue($data);
    return $paid;
}

function laika_apply_tax_demand(&$data, $demand)
{
    if ($demand['type'] == 'stat') {
        $field = $demand['field'];
        if (!isset($data[$field]) || intval($data[$field]) - intval($demand['amount']) < intval($demand['floor'])) return false;
        $data[$field] = intval($data[$field]) - intval($demand['amount']);
        if ($field == 'mhp') $data['hp'] = min(intval($data['hp']), intval($data['mhp']));
        if ($field == 'msp') $data['sp'] = min(intval($data['sp']), intval($data['msp']));
        return true;
    }
    if ($demand['type'] == 'item') {
        $slot = $demand['slot'];
        if (empty($data[$slot]) || $data[$slot] != $demand['name']) return false;
        laika_destroy_slot($data, $slot);
        return true;
    }
    if ($demand['type'] == 'condition') {
        $condition = $demand['condition'];
        $condition['key'] = $demand['condition_key'];
        $data['clbpara']['laika']['tax_conditions'][] = $condition;
        return true;
    }
    return false;
}

function laika_rollback_armor_power(&$data, $limit)
{
    $slots = Array('arbe', 'arhe', 'arae', 'arfe');
    $total = 0;
    foreach ($slots as $ef) {
        $total += isset($data[$ef]) ? max(0, intval($data[$ef])) : 0;
    }
    $excess = $total - max(0, intval($limit));
    while ($excess > 0) {
        $best_slot = '';
        $best_val = 1;
        foreach ($slots as $ef) {
            $v = isset($data[$ef]) ? intval($data[$ef]) : 0;
            if ($v > $best_val) {
                $best_val = $v;
                $best_slot = $ef;
            }
        }
        if ($best_slot === '') break;
        $cut = min($excess, $best_val - 1);
        $data[$best_slot] = $best_val - $cut;
        $excess -= $cut;
    }
}

function laika_rollback_progress(&$data, $rollback)
{
    global $db, $tablepre, $deathnum, $gamevars;

    if ($rollback['kind'] == 'npc') {
        if (isset($db) && isset($tablepre)) {
            $npc_update = Array(
                'hp' => intval($rollback['mhp']),
                'sp' => intval($rollback['msp']),
                'rage' => intval($rollback['npc_rage']),
                'state' => 0,
                'bid' => 0,
                'endtime' => 0,
                'deathtime' => 0,
                'action' => '',
                'clbpara' => json_encode($rollback['npc_clbpara'], JSON_UNESCAPED_UNICODE),
            );
            if (!empty($rollback['npc_inventory']) && is_array($rollback['npc_inventory'])) {
                $npc_update = array_merge($npc_update, $rollback['npc_inventory']);
            }
            $db->array_update(
                "{$tablepre}players",
                $npc_update,
                "pid='".intval($rollback['npc_pid'])."' AND type<>'0'"
            );
        }
        if (intval($rollback['npc_type']) == 15) {
            if (!empty($rollback['sanmadead_existed'])) $gamevars['sanmadead'] = $rollback['sanmadead_before'];
            else unset($gamevars['sanmadead']);
        }
        if (isset($deathnum)) $deathnum = max(0, intval($deathnum) - 1);
        if (function_exists('save_gameinfo')) save_gameinfo();
        laika_restore_progress_snapshot($data, $rollback['progress_snapshot']);
        if (isset($rollback['npc_tax_points_before'])) {
            $data['clbpara']['laika']['npc_tax_points'] = intval($rollback['npc_tax_points_before']);
        } elseif (isset($rollback['npc_tax_count_before'])) {
            $data['clbpara']['laika']['npc_tax_count'] = intval($rollback['npc_tax_count_before']);
            $data['clbpara']['laika']['npc_tax_points'] = intval($rollback['npc_tax_count_before']) * 3;
        }
        return;
    }
    if ($rollback['kind'] == 'item') {
        laika_remove_inventory_item($data, $rollback['item_name'], intval($rollback['amount']));
        return;
    }
    if ($rollback['kind'] == 'threshold') {
        $field = $rollback['field'];
        if ($field === 'armor_power') {
            laika_rollback_armor_power($data, intval($rollback['threshold']));
            return;
        }
        if (isset($data[$field])) $data[$field] = min(intval($data[$field]), intval($rollback['threshold']));
        if ($field == 'mhp') $data['hp'] = min(intval($data['hp']), intval($data['mhp']));
        if ($field == 'msp') $data['sp'] = min(intval($data['sp']), intval($data['msp']));
    }
}

function laika_tick_tax_conditions(&$data)
{
    global $log;

    if (empty($data['clbpara']['laika']['tax_conditions'])) return;
    $remaining_conditions = Array();
    $expired_names = Array();
    $total_hp_loss = 0;
    $total_sp_loss = 0;
    foreach ($data['clbpara']['laika']['tax_conditions'] as $condition) {
        if (!empty($condition['hp_loss_percent'])) {
            $hl = max(1, intval(ceil(max(1, $data['mhp']) * $condition['hp_loss_percent'] / 100)));
            $data['hp'] -= $hl;
            $total_hp_loss += $hl;
        }
        if (!empty($condition['sp_loss_percent'])) {
            $sl = max(1, intval(ceil(max(1, $data['msp']) * $condition['sp_loss_percent'] / 100)));
            $before_sp = intval($data['sp']);
            $data['sp'] = max(0, $before_sp - $sl);
            $total_sp_loss += ($before_sp - intval($data['sp']));
        }
        $condition['actions'] = intval($condition['actions']) - 1;
        if ($condition['actions'] > 0) {
            $remaining_conditions[] = $condition;
        } elseif (!empty($condition['name'])) {
            $expired_names[] = $condition['name'];
        }
    }
    $data['clbpara']['laika']['tax_conditions'] = $remaining_conditions;
    if ($total_hp_loss > 0 || $total_sp_loss > 0) {
        $parts = Array();
        if ($total_hp_loss > 0) $parts[] = $total_hp_loss.' 点生命';
        if ($total_sp_loss > 0) $parts[] = $total_sp_loss.' 点体力';
        $log .= '<span class="grey">星辰契约运转，抽走了你 '.implode('、', $parts).'。</span><br>';
    }
    if (!empty($expired_names) && intval($data['hp']) > 0) {
        $log .= '<span class="lime">星辰契约【'.laika_html(implode('】、【', array_unique($expired_names))).'】已期满解除，缠绕脉搏的星轨随之消散。</span><br>';
    }
    if (intval($data['hp']) <= 0) $data['clbpara']['laika']['tax_condition_death'] = 1;
}

function laika_maybe_offer_blessing(&$data)
{
    global $log;

    $state = &$data['clbpara']['laika'];
    if (!empty($state['blessing']) || intval($state['actions']) < intval($state['next_blessing'])) return false;
    $offers = laika_generate_blessing_offers();
    if (empty($offers)) {
        $log .= '<span class="red">莱卡的祝福配置无效，未生成选择事件。</span><br>';
        return false;
    }
    $duration = laika_generate_blessing_duration();
    $state['pending'] = Array('type' => 'blessing', 'offers' => $offers, 'duration' => $duration);
    $state['next_blessing'] = intval($state['actions']) + laika_generate_blessing_interval();
    laika_set_dialogue($data, 'laika_blessing', true);
    $log .= '<span class="lime b">“哇呼～请选择一个祝福吧。”</span><br>';
    laika_install_dynamic_dialogue($data);
    return true;
}

function laika_resolve_blessing(&$data, $choice)
{
    global $log;

    if (empty($data['clbpara']['laika']['pending']['type']) || $data['clbpara']['laika']['pending']['type'] != 'blessing') return false;
    if (!laika_restore_pending_blessing($data)) return false;

    $state = &$data['clbpara']['laika'];
    $pending = $state['pending'];
    $cmap = laika_get_blessing_choice_map($data);
    $cfg = laika_get_config('blessing');

    // 分支 A：重掷候选（不计行动、不关弹窗）
    if ($cmap['reroll_idx'] >= 0 && $choice === $cmap['reroll_idx']) {
        if (intval($state['rerolls_left']) <= 0) return false;
        $exclude = Array();
        foreach ($pending['offers'] as $old_offer) {
            if (!empty($old_offer['id'])) $exclude[] = $old_offer['id'];
        }
        $state['rerolls_left'] = intval($state['rerolls_left']) - 1;
        $new_offers = laika_generate_blessing_offers(true, $exclude);
        if (!empty($new_offers)) {
            $state['pending']['offers'] = $new_offers;
            $state['pending']['duration'] = laika_generate_blessing_duration();
        }
        laika_set_dialogue($data, 'laika_blessing', true);
        laika_install_dynamic_dialogue($data);
        $log .= '<span class="clan">星轨重新偏转，三道新的星光落到了你面前（剩余重掷 '.$state['rerolls_left'].' 次）。</span><br>';
        return true;
    }

    // 分支 B：支付体力或金钱放弃本次祈愿
    if ($choice === $cmap['skip_idx']) {
        $sp_cost = intval(isset($cfg['skip_sp_cost']) ? $cfg['skip_sp_cost'] : 60);
        $money_cost = intval(isset($cfg['skip_money_cost']) ? $cfg['skip_money_cost'] : 300);
        if (intval($data['sp']) > $sp_cost) {
            $data['sp'] = intval($data['sp']) - $sp_cost;
            unset($state['pending']);
            laika_clear_dialogue($data);
            $log .= '<span class="grey">你交出了 '.$sp_cost.' 点体力，让三道星光从身侧滑过。</span><br>';
            return true;
        }
        if (intval($data['money']) >= $money_cost) {
            $data['money'] = intval($data['money']) - $money_cost;
            unset($state['pending']);
            laika_clear_dialogue($data);
            $log .= '<span class="grey">天平收下了 '.$money_cost.' 金钱，本次星轨观测作罢。</span><br>';
            return true;
        }
        laika_set_dialogue($data, 'laika_blessing', true);
        laika_install_dynamic_dialogue($data);
        $log .= '<span class="red">你已无力支付空置星轨的代价，必须从候选星光中择一承受。</span><br>';
        return false;
    }

    // 分支 C：接受某项悖论祝福
    if (!isset($pending['offers'][$choice])) return false;
    $offer = $pending['offers'][$choice];
    $duration = !empty($offer['duration']) ? intval($offer['duration']) : intval($pending['duration']);
    $unactivated_cog_bonus = 0;

    if (isset($offer['id']) && $offer['id'] === 'retrograde_cog') {
        if (!empty($state['cog']['active'])) {
            laika_rebate_cog_progress($data, 12, '逆行摆锤暂缓了咬合');
        } else {
            $data['money'] = intval($data['money']) + 800;
            $data['exp'] = intval($data['exp']) + 120;
            $unactivated_cog_bonus = 1;
            $log .= '<span class="lime">逆行摆锤预支了星轨势能：获得了 800 金钱与 120 经验！</span><br>';
        }
    }

    $blessing_entry = Array(
        'id' => isset($offer['id']) ? $offer['id'] : 'legacy',
        'name' => isset($offer['name']) ? $offer['name'] : '悖论祝福',
        'remaining' => max(1, $duration),
        'buff_desc' => isset($offer['buff_desc']) ? $offer['buff_desc'] : '',
        'debuff_id' => isset($offer['debuff_id']) ? $offer['debuff_id'] : '',
        'debuff_name' => isset($offer['debuff_name']) ? $offer['debuff_name'] : '悖论反面',
        'debuff_desc' => isset($offer['debuff_desc']) ? $offer['debuff_desc'] : '',
        'unactivated_cog_bonus' => $unactivated_cog_bonus,
    );
    if (!empty($offer['changes']) && is_array($offer['changes'])) {
        $blessing_entry['legacy_changes'] = $offer['changes'];
    }

    $state['blessing'] = $blessing_entry;
    $state['stats']['blessings_taken'] = intval($state['stats']['blessings_taken']) + 1;
    unset($state['pending'], $state['cog_half_step']);
    laika_clear_dialogue($data);
    $log .= '<span class="lime">【'.laika_html($blessing_entry['name']).'】'.laika_html($blessing_entry['buff_desc']).'（持续 '.$blessing_entry['remaining'].' 次行动）。</span><br>';
    $log .= '<span class="red">悖论反面显现【'.laika_html($blessing_entry['debuff_name']).'】：'.laika_html($blessing_entry['debuff_desc']).'。</span><br>';
    $debuff_comment = !empty($offer['debuff_comment']) ? (string)$offer['debuff_comment']
        : (!empty($cfg['debuff_pool'][$blessing_entry['debuff_id']]['comment']) ? (string)$cfg['debuff_pool'][$blessing_entry['debuff_id']]['comment'] : '');
    if ($debuff_comment !== '') {
        $log .= '<span class="clan">莱卡：'.laika_html($debuff_comment).'</span><br>';
    }
    return true;
}

function laika_tick_blessing(&$data)
{
    global $log;

    if (empty($data['clbpara']['laika']['blessing'])) return;
    $blessing = &$data['clbpara']['laika']['blessing'];
    $blessing['remaining'] = intval($blessing['remaining']) - 1;
    if ($blessing['remaining'] > 0) return;

    // 兼容极早期旧存档 deltas
    if (!empty($blessing['deltas']) && is_array($blessing['deltas'])) {
        foreach ($blessing['deltas'] as $field => $delta) {
            if (!isset($data[$field])) continue;
            $data[$field] = max(1, intval($data[$field]) - intval($delta));
        }
        if (isset($data['mhp'])) $data['hp'] = min(intval($data['hp']), intval($data['mhp']));
        if (isset($data['msp'])) $data['sp'] = min(intval($data['sp']), intval($data['msp']));
    }

    if (isset($blessing['debuff_id']) && $blessing['debuff_id'] === 'wealth_reclaim') {
        $reclaim = intval(floor(max(0, intval($data['money'])) * 0.40));
        if ($reclaim > 0) {
            $data['money'] = max(0, intval($data['money']) - $reclaim);
            $log .= '<span class="red">余烬回收生效：群星在祝福消散时收走了你 '.$reclaim.' 金钱。</span><br>';
        }
    }

    $log .= '<span class="grey">'.laika_html($blessing['name']).'的因果扭曲已经消散。</span><br>';
    unset($data['clbpara']['laika']['blessing'], $data['clbpara']['laika']['cog_half_step']);
}

function laika_count_inventory_item($data, $item_name)
{
    $count = 0;
    for ($i = 1; $i <= 6; $i++) {
        if (!empty($data['itm'.$i]) && $data['itm'.$i] == $item_name && !empty($data['itms'.$i])) {
            $count += is_numeric($data['itms'.$i]) ? intval($data['itms'.$i]) : 1;
        }
    }
    return $count;
}

function laika_collect_important_item_counts($data)
{
    $cfg = laika_get_config('tax');
    $counts = Array();
    foreach ($cfg['important_items'] as $item_name) {
        $count = laika_count_inventory_item($data, $item_name);
        if ($count > 0) $counts[$item_name] = $count;
    }
    return $counts;
}

function laika_queue_important_item_gains(&$data, $before_counts)
{
    $cfg = laika_get_config('tax');
    $cog_cfg = laika_get_config('cog');
    $dis_items = isset($cog_cfg['checkpoints']['dissociation_items']) && is_array($cog_cfg['checkpoints']['dissociation_items'])
        ? $cog_cfg['checkpoints']['dissociation_items'] : Array();

    if (empty($data['clbpara']['laika']['item_candidates']) || !is_array($data['clbpara']['laika']['item_candidates'])) {
        $data['clbpara']['laika']['item_candidates'] = Array();
    }

    foreach ($cfg['important_items'] as $item_name) {
        $before = isset($before_counts[$item_name]) ? intval($before_counts[$item_name]) : 0;
        $after = laika_count_inventory_item($data, $item_name);
        if ($after <= $before) continue;

        // 旧解离线节点退火：首次取得十字发卡 / 琉璃血 / 武神之魂 / CHAOS 时回拨齿轮
        if (isset($dis_items[$item_name])) {
            laika_try_cog_checkpoint(
                $data,
                'dissociation',
                $dis_items[$item_name]['key'],
                intval($dis_items[$item_name]['rebate']),
                '取得解离节点“'.$item_name.'”'
            );
        }

        $already_queued = 0;
        foreach ($data['clbpara']['laika']['item_candidates'] as $candidate) {
            if ($candidate['name'] == $item_name) $already_queued += max(1, intval($candidate['amount']));
        }
        $gained = $after - $before;
        if ($already_queued >= $gained) continue;
        $data['clbpara']['laika']['item_candidates'][] = Array(
            'name' => $item_name,
            'before_count' => $before + $already_queued,
            'amount' => $gained - $already_queued,
        );
    }
}

function laika_remove_inventory_item(&$data, $item_name, $amount)
{
    $remaining = max(1, intval($amount));
    for ($i = 1; $i <= 6 && $remaining > 0; $i++) {
        if (empty($data['itm'.$i]) || $data['itm'.$i] != $item_name || empty($data['itms'.$i])) continue;
        $uses = is_numeric($data['itms'.$i]) ? intval($data['itms'.$i]) : 1;
        if ($uses > $remaining) {
            $data['itms'.$i] = $uses - $remaining;
            $remaining = 0;
        } else {
            $remaining -= $uses;
            laika_destroy_slot($data, 'itm'.$i);
        }
    }
}

function laika_destroy_slot(&$data, $slot)
{
    if (strpos($slot, 'itm') === 0) {
        $index = substr($slot, 3);
        $data['itm'.$index] = '';
        $data['itmk'.$index] = '';
        $data['itme'.$index] = 0;
        $data['itms'.$index] = 0;
        $data['itmsk'.$index] = '';
        if (isset($data['itmpara'.$index])) $data['itmpara'.$index] = '';
        return;
    }
    $data[$slot] = '';
    $data[$slot.'k'] = '';
    $data[$slot.'e'] = 0;
    $data[$slot.'s'] = 0;
    $data[$slot.'sk'] = '';
    if (isset($data[$slot.'para'])) $data[$slot.'para'] = '';
}

function laika_find_important_item($data)
{
    $cfg = laika_get_config('tax');
    foreach (Array('wep', 'wep2', 'arb', 'arh', 'ara', 'arf', 'art') as $slot) {
        if (!empty($data[$slot]) && in_array($data[$slot], $cfg['important_items'], true)) return $data[$slot];
    }
    for ($i = 0; $i <= 6; $i++) {
        if (!empty($data['itm'.$i]) && in_array($data['itm'.$i], $cfg['important_items'], true)) return $data['itm'.$i];
    }
    return '';
}

// 结算单名获胜玩家的莱卡专属成就（665~669）与跨模式头衔（9381~9385）。
function laika_settle_player_achievements($account_name, $winmode, $player_row)
{
    global $db, $gtablepre, $titles_list;

    if (!is_string($account_name) || $account_name === '' || !isset($db) || !isset($gtablepre)) return;
    if (!in_array(intval($winmode), Array(2, 3, 7), true)) return;
    if (!method_exists($db, 'query')) return;

    if (!isset($titles_list[9381]) && file_exists(GAME_ROOT.'./gamedata/cache/laika_titles.php')) {
        include GAME_ROOT.'./gamedata/cache/laika_titles.php';
    }

    $clb = get_clbpara(isset($player_row['clbpara']) ? $player_row['clbpara'] : Array());
    $lk = isset($clb['laika']) && is_array($clb['laika']) ? $clb['laika'] : Array();
    $stats = isset($lk['stats']) && is_array($lk['stats']) ? $lk['stats'] : Array();
    $cog = isset($lk['cog']) && is_array($lk['cog']) ? $lk['cog'] : Array();

    $who_hex = "X'".bin2hex($account_name)."'";
    $q = $db->query("SELECT credits,credits2,achrev,nicksrev FROM {$gtablepre}users WHERE username={$who_hex}");
    if (!$q || !$db->num_rows($q)) return;
    $u = $db->fetch_array($q);
    $raw_ach = isset($u['achrev']) ? (string)$u['achrev'] : '';
    $raw_nicks = isset($u['nicksrev']) ? (string)$u['nicksrev'] : '';
    $ach = json_decode($raw_ach, true);
    if (!is_array($ach)) $ach = Array();
    $nicks = json_decode($raw_nicks, true);
    if (!is_array($nicks) || !isset($nicks['nicks']) || !is_array($nicks['nicks'])) {
        $nicks = Array('nicks' => Array(0));
    }

    $c1_add = 0;
    $c2_add = 0;
    $changed = false;

    $unlock_simple = function ($aid, $title_id, $c1, $c2) use (&$ach, &$nicks, &$c1_add, &$c2_add, &$changed) {
        $prev_v = isset($ach[$aid]['v']) && is_numeric($ach[$aid]['v']) ? intval($ach[$aid]['v']) : 0;
        $ach[$aid]['v'] = $prev_v + 1;
        $changed = true;
        if (empty($ach[$aid]['l'])) {
            $ach[$aid]['l'] = 1;
            $c1_add += $c1;
            $c2_add += $c2;
        }
        if ($title_id > 0 && !in_array($title_id, $nicks['nicks'])) {
            $nicks['nicks'][] = $title_id;
        }
    };

    // 665: 足额的前进（单局完成 >= 5 次支付获胜 -> 9381 等价观测者）
    if (intval(isset($stats['tax_paid']) ? $stats['tax_paid'] : 0) >= 5) {
        $unlock_simple(665, 9381, 100, 30);
    }

    // 666: 背面的星光（单局接受 >= 4 次祝福，且获胜或斩路线终局个体时仍带祝福 -> 9382 悖论祈愿）
    $has_end_blessing = laika_has_active_blessing($player_row) || !empty($stats['boss_killed_with_blessing']);
    if (intval(isset($stats['blessings_taken']) ? $stats['blessings_taken'] : 0) >= 4 && $has_end_blessing) {
        $unlock_simple(666, 9382, 150, 45);
    }

    // 667: 第一宇宙速度（启动齿轮后于 progress < 65% 预算达成 end3/end7 -> 9383 逃逸轨道）
    if (in_array(intval($winmode), Array(3, 7), true) && !empty($cog['active'])) {
        $budget = intval(isset($cog['budget']) ? $cog['budget'] : 0);
        $progress = intval(isset($cog['progress']) ? $cog['progress'] : 0);
        if ($budget > 0 && ($progress * 100 < $budget * 65)) {
            $unlock_simple(667, 9383, 200, 60);
        }

        // 668: 未登记的公理（累计通过 >= 2 条不同齿轮路线达成 end3/end7 -> 9384 ✦未登记公理✦）
        $route = isset($cog['route']) ? (string)$cog['route'] : '';
        if ($route !== '') {
            $routes = Array();
            if (isset($ach[668]['routes']) && is_array($ach[668]['routes'])) {
                $routes = $ach[668]['routes'];
            } elseif (isset($ach[668]['v']) && is_array($ach[668]['v'])) {
                $routes = $ach[668]['v'];
            }
            if (!in_array($route, $routes, true)) {
                $routes[] = $route;
                $changed = true;
            }
            $routes = array_values(array_unique($routes));
            $ach[668]['routes'] = $routes;
            $ach[668]['v'] = count($routes);
            if (count($routes) >= 2) {
                if (empty($ach[668]['l'])) {
                    $ach[668]['l'] = 1;
                    $c1_add += 350;
                    $c2_add += 100;
                    $changed = true;
                }
                if (!in_array(9384, $nicks['nicks'])) {
                    $nicks['nicks'][] = 9384;
                    $changed = true;
                }
            }
        }
    }

    // 669: 被拒收的归零（单局拒绝支付 >= 3 次仍获胜 -> 9385 ✧哇呼～✧）
    if (intval(isset($stats['tax_refused']) ? $stats['tax_refused'] : 0) >= 3) {
        $unlock_simple(669, 9385, 200, 66);
    }

    if (!$changed) return;

    $ach_hex = "X'".bin2hex(json_encode($ach, JSON_UNESCAPED_UNICODE))."'";
    $nicks_hex = "X'".bin2hex(json_encode($nicks, JSON_UNESCAPED_UNICODE))."'";
    $new_credits = intval(isset($u['credits']) ? $u['credits'] : 0) + $c1_add;
    $db->query("UPDATE {$gtablepre}users SET credits={$new_credits},achrev={$ach_hex},nicksrev={$nicks_hex} WHERE username={$who_hex}");
    if ($c2_add > 0) {
        if (function_exists('wheelchair_award_credits2')) {
            wheelchair_award_credits2($account_name, $c2_add);
        } else {
            $db->query("UPDATE {$gtablepre}users SET credits2=credits2+{$c2_add} WHERE username={$who_hex}");
        }
    }
}

// 结局成就钩子：结算本模式专属成就并返回 false，保留标准传承成就流程。
function ruleset_end_achievement_hook($winner, $winmode, $pdata)
{
    global $db, $tablepre;

    if (!in_array(intval($winmode), Array(2, 3, 7), true) || empty($pdata)) return false;

    $rows = Array();
    $main_row = $pdata;
    if (!empty($pdata['name']) && !empty($GLOBALS['laika_live_pdata_cache'][$pdata['name']])) {
        $main_row = $GLOBALS['laika_live_pdata_cache'][$pdata['name']];
    }
    $rows[] = $main_row;

    if (in_array(intval($winmode), Array(3, 7), true) && !empty($pdata['teamMate'])
        && isset($db) && isset($tablepre) && method_exists($db, 'query')) {
        $mates = explode('+', (string)$pdata['teamMate']);
        foreach ($mates as $mname) {
            $mname = trim($mname);
            if ($mname === '' || $mname === $pdata['name']) continue;
            if (!empty($GLOBALS['laika_live_pdata_cache'][$mname])) {
                $mrow = $GLOBALS['laika_live_pdata_cache'][$mname];
                if (intval(isset($mrow['hp']) ? $mrow['hp'] : 0) > 0) $rows[] = $mrow;
                continue;
            }
            $mhex = "X'".bin2hex($mname)."'";
            $res = $db->query("SELECT * FROM {$tablepre}players WHERE name={$mhex} AND type=0");
            if ($res && $db->num_rows($res)) {
                $mrow = $db->fetch_array($res);
                if (intval(isset($mrow['hp']) ? $mrow['hp'] : 0) > 0) $rows[] = $mrow;
            }
        }
    }

    $settled_accounts = Array();
    foreach ($rows as $row) {
        $acct = function_exists('ending_routes_achievement_account')
            ? ending_routes_achievement_account($row, isset($row['name']) ? $row['name'] : '')
            : (function_exists('race_account_name') ? race_account_name(isset($row['name']) ? $row['name'] : '') : (isset($row['name']) ? $row['name'] : ''));
        if ($acct === '' || isset($settled_accounts[$acct])) continue;
        $settled_accounts[$acct] = 1;
        laika_settle_player_achievements($acct, $winmode, $row);
    }

    return false;
}

?>
