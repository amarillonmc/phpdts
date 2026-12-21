<?php
if(!defined('IN_GAME')) exit('Access Denied');

require_once GAME_ROOT.'./include/build/selfy.php';
require_once GAME_ROOT.'./include/build/names_pool.php';
require_once GAME_ROOT.'./include/build/catalog.php';
require_once GAME_ROOT.'./include/build/city_render.php';
require_once GAME_ROOT.'./include/account_rewards.func.php';
require_once GAME_ROOT.'./include/paperdoll.func.php';

function build_sql($s) { return "X'".bin2hex((string)$s)."'"; }
function build_html($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function build_json($v) { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR); }

function build_utf8_len($s)
{
	if(function_exists('mb_strlen')) return mb_strlen($s, 'UTF-8');
	$m = array();
	return preg_match_all('/./us', $s, $m);
}

function build_ensure_storage()
{
	global $db, $gtablepre;
	static $ready = false;
	if($ready) return;
	account_boons_ensure_storage();
	paperdoll_ensure_storage();
	$result = $db->query("SHOW COLUMNS FROM {$gtablepre}users LIKE 'citydata'", 'SILENT');
	if(!$result) throw new RuntimeException('无法检查湾城存档字段。');
	if($db->num_rows($result)) { $ready = true; return; }
	$lock = roommng_acquire_create_lock();
	if($lock === false) throw new RuntimeException('暂时无法初始化湾城存档，请稍后重试。');
	try {
		$result = $db->query("SHOW COLUMNS FROM {$gtablepre}users LIKE 'citydata'", 'SILENT');
		if(!$result || (!$db->num_rows($result) && !$db->query("ALTER TABLE {$gtablepre}users ADD citydata MEDIUMTEXT NULL", 'SILENT'))) {
			throw new RuntimeException('无法添加湾城存档字段。');
		}
		$ready = true;
	} finally {
		roommng_release_create_lock($lock);
	}
}

function build_create_fireseed(&$state, $rarity = 'N', $forced_color = '')
{
	$colors = build_colors();
	$color = ($forced_color !== '' && in_array($forced_color, $colors, true))
		? $forced_color
		: $colors[random_int(0, count($colors) - 1)];

	$ranges = array(
		'N'   => array(4, 8, 0, 1),
		'R'   => array(8, 14, 1, 1),
		'SR'  => array(14, 22, 2, 2),
		'SSR' => array(24, 32, 2, 2),
	);
	$rg = $ranges[$rarity] ?? $ranges['N'];
	$talents_pool = array_keys(build_talents());
	$normal_talents = array_values(array_diff($talents_pool, array('resonance')));
	shuffle($normal_talents);

	$talents = array();
	$name = '';
	$flavor = '';
	if($rarity === 'SSR') {
		$ssr_list = build_ssr_fireseed_catalog()[$color];
		$picked_ssr = $ssr_list[random_int(0, count($ssr_list) - 1)];
		$name = $picked_ssr['name'];
		$flavor = $picked_ssr['flavor'];
		$talents[] = 'resonance';
		$talents[] = $picked_ssr['talent'];
		foreach($normal_talents as $tk) {
			if(count($talents) >= 3) break;
			if(!in_array($tk, $talents, true)) $talents[] = $tk;
		}
	} else {
		$name = build_random_encoded_name();
		$t_cnt = ($rg[2] === $rg[3]) ? $rg[2] : random_int($rg[2], $rg[3]);
		for($i = 0; $i < $t_cnt && $i < count($normal_talents); $i++) {
			$talents[] = $normal_talents[$i];
		}
	}

	$fid = (int)($state['next_fid'] ?? 1);
	$state['next_fid'] = $fid + 1;
	$alt_colors = array_values(array_diff($colors, array($color)));
	$fs = array(
		'id' => $fid,
		'serial' => sprintf('#%03d', $fid),
		'name' => $name,
		'memo' => '',
		'flavor' => $flavor,
		'rarity' => $rarity,
		'gen' => 1,
		'color' => $color,
		'sub_color' => ($rarity === 'SSR') ? $alt_colors[0] : '',
		'sf1' => build_selfy_random_code($color, $rarity),
		'output' => random_int($rg[0], $rg[1]),
		'craft' => random_int($rg[0], $rg[1]),
		'order' => random_int($rg[0], $rg[1]),
		'talents' => $talents,
		'building_id' => null,
	);
	$state['fireseeds'][$fid] = $fs;
	return $fs;
}

function build_create_building(&$state, $type, $level = 1, $is_wonder = false)
{
	$bid = (int)($state['next_bid'] ?? 1);
	$state['next_bid'] = $bid + 1;
	if($is_wonder) {
		$wcat = build_wonders_catalog()[$type];
		$b = array(
			'id' => $bid,
			'type' => $type,
			'is_wonder' => true,
			'level' => 4,
			'w' => $wcat['w'],
			'h' => $wcat['h'],
			'slots' => $wcat['slots'],
			'sprite' => $wcat['sprite'],
			'row' => null,
			'col' => null,
			'fireseeds' => array(),
			'boon_prog' => 0.0,
		);
	} else {
		$fams = build_building_families();
		$fam = $fams[$type];
		$lvl = max(1, min($fam['max_level'], (int)$level));
		$sp_pool = $fam['sprites'][$lvl] ?? $fam['sprites'][1];
		$b = array(
			'id' => $bid,
			'type' => $type,
			'is_wonder' => false,
			'level' => $lvl,
			'w' => $fam['w'],
			'h' => $fam['h'],
			'slots' => $fam['slots'],
			'sprite' => $sp_pool[random_int(0, count($sp_pool) - 1)],
			'row' => null,
			'col' => null,
			'fireseeds' => array(),
			'boon_prog' => 0.0,
		);
	}
	$state['buildings'][$bid] = $b;
	return $b;
}

function build_new_account($now)
{
	$state = array(
		'rev' => 1,
		'layout_rev' => 1,
		'tutorial' => false,
		'grid_size' => 3,
		'budget' => 240.0,
		'pending_budget' => 0.0,
		'pending_qiegao' => 0.0,
		'qiegao_day' => date('Y-m-d', $now),
		'qiegao_claimed_today' => 0,
		'paperdoll_prog' => 0.0,
		'last_tick' => (int)$now,
		'next_bid' => 1,
		'next_fid' => 1,
		'buildings' => array(),
		'fireseeds' => array(),
		'ready_boons' => array(),
		'warehouse_boons' => array(),
		'secretary_fid' => null,
		'daily_pull' => array('day' => date('Y-m-d', $now), 'free_used' => 0),
		'pending_event' => null,
		'last_event_ts' => (int)$now,
		'stats' => array('pulls' => 0, 'merges' => 0, 'breeds' => 0, 'claimed_qiegao' => 0, 'claimed_boons' => 0),
	);
	$core = build_create_building($state, 'core_council', 1, false);
	$state['buildings'][$core['id']]['row'] = 1;
	$state['buildings'][$core['id']]['col'] = 1;

	$shop = build_create_building($state, 'shop', 1, false);
	$state['buildings'][$shop['id']]['row'] = 1;
	$state['buildings'][$shop['id']]['col'] = 0;

	$starter_fs = build_create_fireseed($state, 'N', 'Y');
	$state['buildings'][$shop['id']]['fireseeds'] = array($starter_fs['id']);
	$state['fireseeds'][$starter_fs['id']]['building_id'] = $shop['id'];
	$state['secretary_fid'] = $starter_fs['id'];

	return $state;
}

function build_load_account($raw, $now)
{
	if($raw === null || $raw === '') return build_new_account($now);
	$data = json_decode((string)$raw, true);
	if(!is_array($data) || !isset($data['grid_size'], $data['buildings'], $data['fireseeds'])) {
		throw new RuntimeException('湾城存档读取失败，请联系管理员；原有存档已保留。');
	}
	$data += array(
		'rev' => 1, 'layout_rev' => 1, 'tutorial' => false,
		'budget' => 0.0, 'pending_budget' => 0.0, 'pending_qiegao' => 0.0,
		'qiegao_day' => date('Y-m-d', $now), 'qiegao_claimed_today' => 0,
		'paperdoll_prog' => 0.0, 'last_tick' => (int)$now,
		'ready_boons' => array(), 'warehouse_boons' => array(),
		'secretary_fid' => null,
		'daily_pull' => array('day' => date('Y-m-d', $now), 'free_used' => 0),
		'pending_event' => null, 'last_event_ts' => (int)$now,
		'stats' => array('pulls' => 0, 'merges' => 0, 'breeds' => 0, 'claimed_qiegao' => 0, 'claimed_boons' => 0),
	);
	return $data;
}

function build_active_sf1_codes($state)
{
	$codes = array();
	foreach(($state['fireseeds'] ?? array()) as $fs) {
		if(!empty($fs['sf1'])) $codes[] = $fs['sf1'];
	}
	return $codes;
}

function build_warehouse_capacity($state)
{
	$fams = build_building_families();
	$cap = 0;
	foreach(($state['buildings'] ?? array()) as $b) {
		if(($b['type'] ?? '') === 'func_warehouse' && $b['row'] !== null && $b['col'] !== null) {
			$lvl = (int)($b['level'] ?? 1);
			$cap += (int)($fams['func_warehouse']['boon_cap'][$lvl] ?? 4);
			foreach(($b['fireseeds'] ?? array()) as $fid) {
				$fs = $state['fireseeds'][$fid] ?? null;
				if($fs && in_array('quartermaster', $fs['talents'] ?? array(), true)) $cap += 4;
			}
		}
	}
	return $cap;
}

function build_has_placed_wonder($state, $wonder_type = '')
{
	foreach(($state['buildings'] ?? array()) as $b) {
		if(empty($b['is_wonder']) || $b['row'] === null || $b['col'] === null) continue;
		if($wonder_type === '' || $b['type'] === $wonder_type) return true;
	}
	return false;
}

function build_compute_rates($state)
{
	$cfg = build_config();
	$fams = build_building_families();
	$wonders = build_wonders_catalog();

	$cell_owner = array();
	foreach($state['buildings'] as $bid => $b) {
		if($b['row'] === null || $b['col'] === null) continue;
		for($dr = 0; $dr < (int)$b['h']; $dr++) {
			for($dc = 0; $dc < (int)$b['w']; $dc++) {
				$cell_owner[($b['row'] + $dr).','.($b['col'] + $dc)] = $bid;
			}
		}
	}

	// 全局奇观与神社交替光环
	$global_speed_mult = 1.0;
	$global_budget_mult = 1.0;
	$global_craft_Bonus = 0.0;
	$extra_storage_hours = 0.0;
	$event_mult = 1.0;

	foreach($state['buildings'] as $b) {
		if($b['row'] === null || $b['col'] === null) continue;
		if($b['type'] === 'wonder_azure_bridge') $global_speed_mult += 0.15;
		if($b['type'] === 'wonder_xuanwu') $global_budget_mult += 0.30;
		if($b['type'] === 'wonder_jishan') $global_craft_Bonus += 12.0;
		if($b['type'] === 'func_warehouse') {
			foreach(($b['fireseeds'] ?? array()) as $fid) {
				$fs = $state['fireseeds'][$fid] ?? null;
				if($fs) $extra_storage_hours += (int)$fs['order'] * 0.1;
			}
		}
		if($b['type'] === 'park') {
			foreach(($b['fireseeds'] ?? array()) as $fid) {
				$fs = $state['fireseeds'][$fid] ?? null;
				if($fs && ($fs['color'] === 'B' || ($fs['sub_color'] ?? '') === 'B')) $global_craft_Bonus += 4.0;
			}
		}
		if($b['type'] === 'res') {
			foreach(($b['fireseeds'] ?? array()) as $fid) {
				$fs = $state['fireseeds'][$fid] ?? null;
				if($fs && ($fs['color'] === 'G' || ($fs['sub_color'] ?? '') === 'G')) $event_mult = 2.0;
			}
		}
	}

	// 预计算每座已摆建筑的自身种火属性（用于十字相邻光环辐射）
	$b_fs_stats = array();
	foreach($state['buildings'] as $bid => $b) {
		if($b['row'] === null || $b['col'] === null) continue;
		$colors = array();
		$distinct_primary = array();
		foreach(($b['fireseeds'] ?? array()) as $fid) {
			if(isset($state['fireseeds'][$fid])) {
				$fs = $state['fireseeds'][$fid];
				$distinct_primary[$fs['color']] = true;
				$colors[] = $fs['color'];
				if(in_array('resonance', $fs['talents'] ?? array(), true) && !empty($fs['sub_color'])) {
					$colors[] = $fs['sub_color'];
				}
			}
		}
		$colors = array_values(array_unique($colors));
		$partner_cnt = max(0, count($distinct_primary) - 1);

		$out_sum = 0.0; $craft_sum = 0.0; $order_sum = 0.0;
		$nb_out = 0.0; $nb_craft = 0.0;
		$talents_union = array();
		foreach(($b['fireseeds'] ?? array()) as $fid) {
			if(!isset($state['fireseeds'][$fid])) continue;
			$fs = $state['fireseeds'][$fid];
			$tlist = $fs['talents'] ?? array();
			foreach($tlist as $tk) $talents_union[$tk] = true;
			$mult = 1.0;
			if(in_array('multicolor', $tlist, true) && $partner_cnt > 0) $mult += 0.20 * $partner_cnt;
			$fo = $fs['output'] * $mult * (in_array('early_shift', $tlist, true) ? 1.25 : 1.0);
			$fc = $fs['craft'] * $mult;
			$fd = $fs['order'] * $mult;
			$out_sum += $fo;
			$craft_sum += $fc;
			$order_sum += $fd;
			if(in_array('neighborly', $tlist, true)) {
				$nb_out += $fo * 0.25;
				$nb_craft += $fc * 0.25;
			}
		}
		$b_fs_stats[$bid] = array(
			'colors' => $colors,
			'output' => $out_sum,
			'craft' => $craft_sum,
			'order' => $order_sum,
			'nb_out' => $nb_out,
			'nb_craft' => $nb_craft,
			'talents' => array_keys($talents_union),
		);
	}

	$per_building = array();
	$total_budget_ph = 0.0;
	$raw_qiegao_ph = (float)($cfg['base_qiegao_per_hour'] ?? 0.25);
	$paperdoll_ph = 0.0;

	foreach($state['buildings'] as $bid => $b) {
		if($b['row'] === null || $b['col'] === null) continue;
		$st = $b_fs_stats[$bid];

		// 收集十字相邻建筑光环
		$adj_bids = array();
		for($dr = 0; $dr < (int)$b['h']; $dr++) {
			for($dc = 0; $dc < (int)$b['w']; $dc++) {
				$r = $b['row'] + $dr; $c = $b['col'] + $dc;
				foreach(array(array(-1,0), array(1,0), array(0,-1), array(0,1)) as $d) {
					$nk = ($r + $d[0]).','.($c + $d[1]);
					if(isset($cell_owner[$nk]) && $cell_owner[$nk] !== $bid) {
						$adj_bids[$cell_owner[$nk]] = true;
					}
				}
			}
		}

		$eff_out = $st['output'];
		$eff_craft = $st['craft'] + $global_craft_Bonus;
		$speed_mult = $global_speed_mult;
		$budget_mult = $global_budget_mult;
		$storage_mult = 1.0;

		foreach(array_keys($adj_bids) as $abid) {
			$nb = $state['buildings'][$abid];
			$nst = $b_fs_stats[$abid];
			$eff_out += $nst['nb_out'];
			$eff_craft += $nst['nb_craft'];
			if($nb['type'] === 'park') $eff_craft += 4.0 * (int)$nb['level'];
			if($nb['type'] === 'res' && in_array('R', $nst['colors'], true)) $speed_mult += 0.10;
			if($nb['type'] === 'office' && in_array('Y', $nst['colors'], true) && $b['type'] === 'shop') $budget_mult += 0.20;
			if($nb['type'] === 'civic' && in_array('Y', $nst['colors'], true)) $storage_mult += 0.50;
		}

		if(in_array('perfectionist', $st['talents'], true)) {
			$speed_mult *= 0.85;
			$eff_craft += 12.0;
		}
		if(in_array('early_shift', $st['talents'], true)) $storage_mult *= 0.80;
		if(in_array('night_watch', $st['talents'], true)) $storage_mult *= 2.00;

		$speed_factor = max(0.3, $speed_mult * (1.0 + $eff_out * 0.02));
		$base_cap = (float)($cfg['base_storage_hours'] ?? 12) + $extra_storage_hours + $st['order'] * 0.12;
		$cap_hours = min((float)($cfg['max_storage_hours'] ?? 36), max(3.0, $base_cap * $storage_mult));

		if(!empty($b['is_wonder'])) {
			$wc = $wonders[$b['type']];
			$b_budget = $wc['base_budget_ph'] * $speed_factor * $budget_mult;
			$b_qg = ($wc['qiegao_ph'] ?? 0) * (count($b['fireseeds']) > 0 ? 1.0 : 0.4);
			$boon_ph = count($b['fireseeds']) > 0 ? ($speed_factor / $wc['boon_hours']) : 0.0;
			if($b['type'] === 'wonder_underlink' && count($b['fireseeds']) > 0) $paperdoll_ph += 6.5 * $speed_factor;
		} else {
			$fam = $fams[$b['type']];
			$lvl = (int)$b['level'];
			$has_fs = count($b['fireseeds']) > 0;
			$active_scale = ($b['type'] === 'core_council') ? 1.0 : ($has_fs ? 1.0 : 0.35);
			$b_budget = ($fam['base_budget_ph'][$lvl] ?? 15) * $active_scale * $speed_factor * $budget_mult;
			$b_qg = 0.0;
			if($b['type'] === 'shop' && $has_fs) {
				$b_qg = ($fam['qiegao_ph'][$lvl] ?? 0.10) * (in_array('Y', $st['colors'], true) ? 1.8 : 1.0);
				if(in_array('abacus', $st['talents'], true)) $b_qg += 0.08;
				if(in_array('W', $st['colors'], true) || in_array('B', $st['colors'], true)) {
					$pd_rate = (1.2 + 0.6 * $lvl) * (in_array('mannequin', $st['talents'], true) ? 2.0 : 1.0);
					$paperdoll_ph += $pd_rate;
				}
			}
			$boon_ph = (!empty($fam['boon_hours']) && $has_fs) ? (($speed_factor * (0.85 + 0.18 * $lvl)) / $fam['boon_hours']) : 0.0;
		}

		$total_budget_ph += $b_budget;
		$raw_qiegao_ph += $b_qg;
		$per_building[$bid] = array(
			'budget_ph' => round($b_budget, 2),
			'boon_ph' => round($boon_ph, 4),
			'craft' => round($eff_craft, 1),
			'cap_hours' => round($cap_hours, 1),
			'colors' => $st['colors'],
			'talents' => $st['talents'],
		);
	}

	$capped_qg_ph = min((float)($cfg['max_qiegao_per_hour'] ?? 1.20), $raw_qiegao_ph);
	return array(
		'budget_ph' => round($total_budget_ph, 2),
		'qiegao_ph' => round($capped_qg_ph, 3),
		'budget_per_hour' => round($total_budget_ph, 2),
		'qiegao_per_hour' => round($capped_qg_ph, 3),
		'paperdoll_ph' => round($paperdoll_ph, 2),
		'event_mult' => $event_mult,
		'buildings' => $per_building,
	);
}

function build_pick_boon_rarity($craft, $is_wonder, $type, $colors)
{
	$ssr_w = max(0, (int)floor(($craft - 18) * 0.45)) + ($is_wonder ? 8 : 0);
	if($type === 'wonder_xuanwu' && count($colors) >= 3) $ssr_w += 14;
	if($type === 'wonder_jishan') $ssr_w += 16;
	$sr_w = max(4, (int)floor($craft * 0.9)) + ($is_wonder ? 25 : 0);
	$r_w = max(18, (int)floor(24 + $craft * 0.8));
	$n_w = $is_wonder ? 10 : 55;
	$total = $ssr_w + $sr_w + $r_w + $n_w;
	$roll = random_int(1, $total);
	if($roll <= $ssr_w) return 'SSR';
	if($roll <= $ssr_w + $sr_w) return 'SR';
	if($roll <= $ssr_w + $sr_w + $r_w) return 'R';
	return 'N';
}

function build_settle_passive(&$state, $now)
{
	$cfg = build_config();
	$today = date('Y-m-d', $now);
	if(($state['qiegao_day'] ?? '') !== $today) {
		$state['qiegao_day'] = $today;
		$state['qiegao_claimed_today'] = 0;
	}
	if(($state['daily_pull']['day'] ?? '') !== $today) {
		$state['daily_pull'] = array('day' => $today, 'free_used' => 0);
	}

	$elapsed = max(0, (int)$now - (int)($state['last_tick'] ?? $now));
	$rates = build_compute_rates($state);
	if($elapsed < 5) return $rates;

	$hours_raw = $elapsed / 3600.0;
	foreach($rates['buildings'] as $bid => $br) {
		$eff_h = min($hours_raw, $br['cap_hours']);
		$state['pending_budget'] = min(999999.0, ($state['pending_budget'] ?? 0.0) + $br['budget_ph'] * $eff_h);
		if($br['boon_ph'] > 0 && count($state['ready_boons']) < 12) {
			$prog = ($state['buildings'][$bid]['boon_prog'] ?? 0.0) + $br['boon_ph'] * $eff_h;
			while($prog >= 1.0 && count($state['ready_boons']) < 12) {
				$prog -= 1.0;
				$b = $state['buildings'][$bid];
				$rarity = build_pick_boon_rarity($br['craft'], !empty($b['is_wonder']), $b['type'], $br['colors']);
				// 下层商业街黄+蓝双色择优加成
				if($b['type'] === 'wonder_underlink' && in_array('Y', $br['colors'], true) && in_array('B', $br['colors'], true)) {
					$r2 = build_pick_boon_rarity($br['craft'] + 8, true, $b['type'], $br['colors']);
					$order_rank = array('N' => 1, 'R' => 2, 'SR' => 3, 'SSR' => 4);
					if($order_rank[$r2] > $order_rank[$rarity]) $rarity = $r2;
				}
				$state['ready_boons'][] = build_roll_boon($b['type'], $br['colors'], $rarity);
			}
			$state['buildings'][$bid]['boon_prog'] = round(min(0.99, $prog), 4);
		}
	}

	$qg_cap_hours = (float)($cfg['max_qiegao_cap_hours'] ?? 24);
	$qg_max_pool = round($rates['qiegao_ph'] * $qg_cap_hours, 3);
	$qg_eff_h = min($hours_raw, $qg_cap_hours);
	$state['pending_qiegao'] = min($qg_max_pool, ($state['pending_qiegao'] ?? 0.0) + $rates['qiegao_ph'] * $qg_eff_h);

	if($rates['paperdoll_ph'] > 0) {
		$pd_h = min($hours_raw, 18.0);
		$state['paperdoll_prog'] = min(300.0, ($state['paperdoll_prog'] ?? 0.0) + $rates['paperdoll_ph'] * $pd_h);
	}

	// 街角日常随机小事件（冷却 4 小时，温泉旅馆缩至 2 小时）
	$ev_cd = (int)(14400 / max(1.0, $rates['event_mult']));
	if(empty($state['pending_event']) && ($now - (int)($state['last_event_ts'] ?? 0)) >= $ev_cd) {
		$pool = build_daily_events_pool();
		$state['pending_event'] = $pool[random_int(0, count($pool) - 1)];
		$state['last_event_ts'] = (int)$now;
	}

	$state['last_tick'] = (int)$now;
	return $rates;
}

function build_grant_achievements(&$state, &$user, &$notices)
{
	$ach = is_array($user['achrev']) ? $user['achrev'] : json_decode((string)($user['achrev'] ?? ''), true);
	if(!is_array($ach)) $ach = array();
	$nicks = is_array($user['nicksrev']) ? $user['nicksrev'] : json_decode((string)($user['nicksrev'] ?? ''), true);
	if(!is_array($nicks) || !isset($nicks['nicks']) || !is_array($nicks['nicks'])) $nicks = array('nicks' => array(0));

	$has_2x2_wonder = false;
	$has_3x3_wonder = false;
	foreach($state['buildings'] as $b) {
		if(!empty($b['is_wonder']) && $b['row'] !== null) {
			if((int)$b['w'] >= 3) $has_3x3_wonder = true;
			else $has_2x2_wonder = true;
		}
	}
	$has_gen3_or_ssr = false;
	foreach($state['fireseeds'] as $fs) {
		if(($fs['gen'] ?? 1) >= 3 || ($fs['rarity'] ?? '') === 'SSR') {
			$has_gen3_or_ssr = true;
			break;
		}
	}

	$cat = account_reward_catalog();
	$checks = array(
		661 => array('cond' => ((int)$state['grid_size'] >= 4), 'title' => 9361),
		662 => array('cond' => ($has_2x2_wonder || $has_3x3_wonder), 'title' => 9362),
		663 => array('cond' => $has_gen3_or_ssr, 'title' => 9363),
		664 => array('cond' => ((int)$state['grid_size'] >= 7 && $has_3x3_wonder), 'title' => 9364),
	);

	foreach($checks as $aid => $rule) {
		if(!$rule['cond'] || !empty($ach[$aid]['l'])) continue;
		$adef = $cat['achievements'][$aid] ?? array();
		$c1 = (int)($adef['c1'][0] ?? 0);
		$c2 = (int)($adef['c2'][0] ?? 0);
		$aname = (string)($adef['name'][0] ?? ('#'.$aid));
		$tname = (string)($cat['titles'][$rule['title']] ?? ('#'.$rule['title']));
		$ach[$aid] = array('l' => 1, 'v' => 1);
		$user['credits'] = (int)($user['credits'] ?? 0) + $c1;
		$user['credits2'] = (int)($user['credits2'] ?? 0) + $c2;
		if(!in_array($rule['title'], $nicks['nicks'], false)) $nicks['nicks'][] = $rule['title'];
		$notices[] = '达成成就【'.$aname.'】与头衔【'.$tname.'】（+'.$c2.' 切糕）！';
	}

	$user['achrev'] = build_json($ach);
	$user['nicksrev'] = build_json($nicks);
}

function build_validate_placement($state, $b_id, $row, $col, $w, $h, $edge = '')
{
	$n = (int)$state['grid_size'];
	if($row < 0 || $col < 0 || $row + $h > $n || $col + $w > $n) {
		throw new InvalidArgumentException('目标位置超出当前湾城地块范围。');
	}
	if($edge === 'water' && ($n < 5 || ($col + $w) !== $n)) {
		throw new InvalidArgumentException('该临水奇观须紧贴东侧岚江水岸摆放（需扩建至 5×5）。');
	}
	if($edge === 'hill' && ($n < 6 || $row !== 0)) {
		throw new InvalidArgumentException('该靠山奇观须紧贴北侧西部山麓摆放（需扩建至 6×6 以上）。');
	}
	foreach($state['buildings'] as $other_id => $ob) {
		if((int)$other_id === (int)$b_id || $ob['row'] === null || $ob['col'] === null) continue;
		$overlap_r = ($row < $ob['row'] + $ob['h']) && ($row + $h > $ob['row']);
		$overlap_c = ($col < $ob['col'] + $ob['w']) && ($col + $w > $ob['col']);
		if($overlap_r && $overlap_c) {
			throw new InvalidArgumentException('目标街区已有其他建筑，请先移开或收起。');
		}
	}
}

function build_apply_action(&$state, &$user, $input, $now, &$layout_dirty, &$unlinked_sf1)
{
	$cfg = build_config();
	$action = (string)($input['action'] ?? 'status');
	$notices = array();

	if($action === 'status') {
		return array('notices' => $notices);
	}
	if($action === 'tutorial_seen' || $action === 'tutorial_done') {
		$state['tutorial'] = true;
		return array('notices' => array('已开启湾城监理终端。'));
	}
	if($action === 'claim_event') {
		if(empty($state['pending_event'])) throw new InvalidArgumentException('当前没有待处理的街角日常事件。');
		$ev = $state['pending_event'];
		$gain = (int)($ev['budget'] ?? 100);
		$state['budget'] = round($state['budget'] + $gain, 2);
		$state['pending_event'] = null;
		$state['last_event_ts'] = (int)$now;
		return array('notices' => array($ev['speaker'].'：'.$ev['text'].'（获得 '.$gain.' 区块算力）'));
	}
	if($action === 'claim_all' || $action === 'claim') {
		$got = array();
		if($state['pending_budget'] >= 1.0) {
			$b_add = floor($state['pending_budget']);
			$state['pending_budget'] = round($state['pending_budget'] - $b_add, 3);
			$state['budget'] = round($state['budget'] + $b_add, 2);
			$got[] = (int)$b_add.' 区块算力';
		}
		// 真切糕每日硬上限保护
		$daily_cap = (int)floor(($cfg['max_qiegao_per_hour'] ?? 1.20) * 24);
		$qg_room = max(0, $daily_cap - (int)($state['qiegao_claimed_today'] ?? 0));
		$qg_ready = (int)floor($state['pending_qiegao'] ?? 0.0);
		$qg_take = min($qg_room, $qg_ready);
		if($qg_take > 0) {
			$state['pending_qiegao'] = round($state['pending_qiegao'] - $qg_take, 3);
			$state['qiegao_claimed_today'] = (int)$state['qiegao_claimed_today'] + $qg_take;
			$user['credits2'] = (int)$user['credits2'] + $qg_take;
			$state['stats']['claimed_qiegao'] = (int)($state['stats']['claimed_qiegao'] ?? 0) + $qg_take;
			$got[] = $qg_take.' 切糕';
		} elseif($qg_ready > 0 && $qg_room === 0) {
			$notices[] = '今日真切糕低保额度已领满（明日自动刷新额度）。';
		}

		// 发放赐福：有战备仓库进仓库，无仓库直入账号 users.boons 队尾
		if(!empty($state['ready_boons'])) {
			$wh_cap = build_warehouse_capacity($state);
			$account_queue = account_boons_load($user['boons'] ?? '');
			$moved = 0;
			while(!empty($state['ready_boons'])) {
				if($wh_cap > 0) {
					if(count($state['warehouse_boons']) >= $wh_cap) {
						$notices[] = '战备仓储中心已满（'.$wh_cap.' 格），剩余赐福暂留在产线，请装填或升级仓库。';
						break;
					}
					$state['warehouse_boons'][] = array_shift($state['ready_boons']);
					$moved++;
				} else {
					if(count($account_queue) >= 10) {
						$notices[] = '账号待用赐福队列已满 10 份；建造【战备仓储中心】可在城内自由暂存管理。';
						break;
					}
					$account_queue[] = account_boon_validate(array_shift($state['ready_boons']));
					$moved++;
				}
			}
			if($moved > 0) {
				$user['boons'] = build_json($account_queue);
				$state['stats']['claimed_boons'] = (int)($state['stats']['claimed_boons'] ?? 0) + $moved;
				$got[] = $moved.' 份跨局赐福'.($wh_cap > 0 ? '（已存入战备仓库）' : '（已装填至下局队列）');
			}
		}

		// 玩家纸娃娃限定部件解锁结算
		if(($state['paperdoll_prog'] ?? 0.0) >= 100.0) {
			$pd_state = paperdoll_load($user['paperdoll'] ?? '');
			$unlocked = $pd_state['unlocked'] ?? array();
			$pool = build_paperdoll_pool();
			$missing = array_values(array_diff(array_keys($pool), $unlocked));
			while($state['paperdoll_prog'] >= 100.0) {
				$state['paperdoll_prog'] = round($state['paperdoll_prog'] - 100.0, 2);
				if(!empty($missing)) {
					$pick = $missing[random_int(0, count($missing) - 1)];
					$unlocked[] = $pick;
					$missing = array_values(array_diff($missing, array($pick)));
					$pd_state['unlocked'] = array_values(array_unique($unlocked));
					$user['paperdoll'] = paperdoll_json($pd_state);
					$got[] = '限定纸娃娃部件「'.$pool[$pick].'」';
				} else {
					$state['budget'] = round($state['budget'] + 180, 2);
					$got[] = '纸娃娃全满折算 180 算力';
				}
			}
		}

		// 梦境公寓小概率吸引野生小种火
		foreach($state['buildings'] as $b) {
			if($b['row'] !== null && $b['type'] === 'res' && count($state['fireseeds']) < 60) {
				foreach(($b['fireseeds'] ?? array()) as $fid) {
					$fs = $state['fireseeds'][$fid] ?? null;
					if($fs && $fs['color'] === 'B' && random_int(1, 100) <= 3) {
						$wild = build_create_fireseed($state, (random_int(1, 100) <= 25) ? 'R' : 'N');
						$got[] = '被梦境公寓灯火吸引而来的伴生种火 '.$wild['serial'].' '.$wild['name'];
						break 2;
					}
				}
			}
		}

		if(!$got && !$notices) $notices[] = '各街区仍在平稳运转中，稍后再来收账吧。';
		elseif($got) array_unshift($notices, '本次收获：'.implode('、', $got).'。');
		return array('notices' => $notices);
	}

	if($action === 'pull' || $action === 'gacha') {
		$pool = (string)($input['pool'] ?? 'normal');
		$count = (int)($input['count'] ?? 1);
		if(!in_array($pool, array('normal', 'deep'), true) || !in_array($count, array(1, 5, 10), true)) {
			throw new InvalidArgumentException('请选择有效的钻探深度与次数（单抽/五连/十连）。');
		}
		if(count($state['buildings']) + $count > 85) {
			throw new InvalidArgumentException('建筑部件库存已接近上限，请先进行同格升密或拆解多余部件。');
		}
		if(count($state['fireseeds']) + $count > 85) {
			throw new InvalidArgumentException('伴生小种火名册已满，请先进行遗传合成或遣散闲置种火。');
		}

		$free_avail = max(0, (int)($cfg['daily_free_pulls'] ?? 1) - (int)($state['daily_pull']['free_used'] ?? 0));
		if($pool === 'normal') {
			$use_free = ($count === 1 && $free_avail > 0) ? 1 : 0;
			$cost_budget = ($count - $use_free) * (int)($cfg['normal_pull_budget'] ?? 200);
			if($state['budget'] < $cost_budget) throw new InvalidArgumentException('区块算力不足（需 '.$cost_budget.' 算力）。');
			$state['budget'] = round($state['budget'] - $cost_budget, 2);
			$state['daily_pull']['free_used'] += $use_free;
		} else {
			$unit = (int)($cfg['deep_pull_qiegao'] ?? 30);
			$disc = ($count === 10) ? 0.8 : (($count === 5) ? 0.9 : 1.0);
			$cost_qg = (int)round($unit * $count * $disc);
			if((int)$user['credits2'] < $cost_qg) throw new InvalidArgumentException('切糕不足（需 '.$cost_qg.' 切糕）。');
			$user['credits2'] = (int)$user['credits2'] - $cost_qg;
		}

		$prod_types = array('shop', 'edu', 'res', 'office', 'civic', 'park', 'func_warehouse');
		$normal_weights = array('shop'=>20, 'edu'=>16, 'res'=>18, 'office'=>15, 'civic'=>13, 'park'=>12, 'func_warehouse'=>6);
		$pulled = array();
		$sr_plus_hit = false;
		$pulled_ssr_names = array();

		for($i = 0; $i < $count; $i++) {
			// 1. 抽取建筑部件
			$roll_b = random_int(1, 100);
			$acc = 0; $picked_type = 'shop';
			foreach($normal_weights as $tk => $w) {
				$acc += $w;
				if($roll_b <= $acc) { $picked_type = $tk; break; }
			}
			$b_lvl = ($pool === 'deep' && random_int(1, 100) <= 28) ? 2 : 1;
			$new_b = build_create_building($state, $picked_type, $b_lvl, false);

			// 2. 抽取伴生小种火
			$r_roll = random_int(1, 100);
			if($pool === 'deep') {
				if($count === 10 && $i === 9 && !$sr_plus_hit) {
					$fs_rarity = (random_int(1, 100) <= 15) ? 'SSR' : 'SR';
				} else {
					$fs_rarity = ($r_roll <= 6) ? 'SSR' : (($r_roll <= 38) ? 'SR' : 'R');
				}
			} else {
				$fs_rarity = ($r_roll <= 4) ? 'SR' : (($r_roll <= 28) ? 'R' : 'N');
			}
			if($fs_rarity === 'SR' || $fs_rarity === 'SSR') $sr_plus_hit = true;
			$new_fs = build_create_fireseed($state, $fs_rarity);
			if($fs_rarity === 'SSR') $pulled_ssr_names[] = $new_fs['name'];
			$pulled[] = array('building_id' => $new_b['id'], 'fireseed_id' => $new_fs['id']);
		}
		$state['stats']['pulls'] = (int)($state['stats']['pulls'] ?? 0) + $count;
		$notices[] = '钻探完成：获得 '.$count.' 组建筑部件与伴生小种火！';
		$ssr_dialogue = null;
		if($pulled_ssr_names) {
			$joined_ssr = implode('、', array_values(array_unique($pulled_ssr_names)));
			$ssr_dialogue = array(
				'snow' => '「哇啊啊——钻头底下升起了好明亮的双色光晕！不用翻那半页皱巴巴的种火语字典残页也能认出来，是带着真名的 ✦SSR 真火【'.$joined_ssr.'】顺着湾城的灯火找过来啦！」',
				'ruby' => '「嚯，居然把这种天生自带双色幻境共鸣的真火态家伙给钓上来了？算你今天手气爆棚——赶紧给它安排个核心工位，别放在休息区吃白饭！」',
			);
			$notices[] = '保琳·斯诺：'.$ssr_dialogue['snow'];
			$notices[] = '埃尔文·露比：'.$ssr_dialogue['ruby'];
		}
		return array('notices' => $notices, 'pulled' => $pulled, 'ssr_dialogue' => $ssr_dialogue);
	}

	if($action === 'expand') {
		$next_size = (int)$state['grid_size'] + 1;
		$costs = $cfg['expand_costs'] ?? array();
		if($next_size > 7 || !isset($costs[$next_size])) throw new InvalidArgumentException('湾城已扩建至最大规模 Build 1.04b6（7×7）。');
		$cost = (int)$costs[$next_size];
		if($state['budget'] < $cost) throw new InvalidArgumentException('区块算力不足（扩建至 '.$next_size.'×'.$next_size.' 需 '.$cost.' 算力）。');
		$state['budget'] = round($state['budget'] - $cost, 2);
		$state['grid_size'] = $next_size;
		// 同步升级市政核心外观与等级
		foreach($state['buildings'] as $bid => &$b) {
			if($b['type'] === 'core_council') {
				$lvl = min(5, $next_size - 2);
				$b['level'] = $lvl;
				$b['sprite'] = 'core_'.$lvl;
			}
		}
		unset($b);
		$layout_dirty = true;
		$notices[] = '区块扩建完成！当前规模升级为 '.$next_size.'×'.$next_size.'（'.build_version_label($next_size).'）。';
		$ms = build_expand_milestone_dialogue($next_size);
		if($ms) {
			$notices[] = '保琳·斯诺：'.$ms['snow'];
			$notices[] = '埃尔文·露比：'.$ms['ruby'];
		}
		return array('notices' => $notices, 'milestone' => $ms);
	}

	if($action === 'place_building') {
		$bid = (int)($input['building_id'] ?? 0);
		$row = isset($input['row']) ? (int)$input['row'] : -1;
		$col = isset($input['col']) ? (int)$input['col'] : -1;
		if(!isset($state['buildings'][$bid])) throw new InvalidArgumentException('找不到指定的建筑部件。');
		$b = $state['buildings'][$bid];
		$edge = !empty($b['is_wonder']) ? (build_wonders_catalog()[$b['type']]['edge'] ?? '') : '';
		build_validate_placement($state, $bid, $row, $col, (int)$b['w'], (int)$b['h'], $edge);
		$was_unplaced = ($b['row'] === null);
		$state['buildings'][$bid]['row'] = $row;
		$state['buildings'][$bid]['col'] = $col;
		$layout_dirty = true;
		if(!empty($b['is_wonder']) && $was_unplaced) {
			$wname = build_wonders_catalog()[$b['type']]['name'] ?? $b['type'];
			$notices[] = '「叮——✦」湾城地标奇观【'.$wname.'】已正式落座街区 ('.($row + 1).', '.($col + 1).')，周边灯火随之焕然一新！';
		} else {
			$notices[] = '建筑已部署至街区 ('.($row + 1).', '.($col + 1).')。';
		}
		return array('notices' => $notices);
	}

	if($action === 'store_building') {
		$bid = (int)($input['building_id'] ?? 0);
		if(!isset($state['buildings'][$bid])) throw new InvalidArgumentException('找不到指定的建筑。');
		$b = $state['buildings'][$bid];
		if($b['type'] === 'core_council') throw new InvalidArgumentException('市政基准桩为湾城核心锚点，不可收起（只可移动位置）。');
		foreach(($b['fireseeds'] ?? array()) as $fid) {
			if(isset($state['fireseeds'][$fid])) $state['fireseeds'][$fid]['building_id'] = null;
		}
		$state['buildings'][$bid]['fireseeds'] = array();
		$state['buildings'][$bid]['row'] = null;
		$state['buildings'][$bid]['col'] = null;
		$layout_dirty = true;
		$notices[] = '已将该建筑收回背包仓库，入驻的小种火已回休息区。';
		return array('notices' => $notices);
	}

	if($action === 'assign_fireseed') {
		$fid = (int)($input['fireseed_id'] ?? 0);
		$bid = (int)($input['building_id'] ?? 0);
		if(!isset($state['fireseeds'][$fid]) || !isset($state['buildings'][$bid])) {
			throw new InvalidArgumentException('找不到指定的小种火或建筑。');
		}
		if($state['buildings'][$bid]['row'] === null) {
			throw new InvalidArgumentException('请先将该建筑摆放到地块上，再指派小种火入驻。');
		}
		// 若已在其他建筑，先撤出
		$old_bid = $state['fireseeds'][$fid]['building_id'];
		if($old_bid !== null && isset($state['buildings'][$old_bid])) {
			$state['buildings'][$old_bid]['fireseeds'] = array_values(array_diff($state['buildings'][$old_bid]['fireseeds'], array($fid)));
		}
		$target = &$state['buildings'][$bid];
		if(count($target['fireseeds']) >= (int)$target['slots']) {
			// 自动顶替该建筑首个工位的种火，减少玩家反复先卸再装的操作负担
			$evict = array_shift($target['fireseeds']);
			if($evict !== null && isset($state['fireseeds'][$evict])) {
				$state['fireseeds'][$evict]['building_id'] = null;
			}
		}
		$target['fireseeds'][] = $fid;
		$state['fireseeds'][$fid]['building_id'] = $bid;
		$fs_item = $state['fireseeds'][$fid];
		$b_label = !empty($target['is_wonder'])
			? (build_wonders_catalog()[$target['type']]['name'] ?? $target['type'])
			: (build_building_families()[$target['type']]['name'] ?? $target['type']);
		unset($target);
		$whistles = array(
			'W' => '「哔噜——♪」银白微光轻巧一闪，小家伙扶正安全帽把工具摆得整整齐齐',
			'R' => '「咻啪——♪」赤红火星欢快地蹿了两下，小家伙干劲十足地拍了拍胸口',
			'Y' => '「嘀哩哩——♪」明黄光点绕着屋檐转了个圈，小家伙开心地拨响小算盘',
			'G' => '「呼噜噜——♪」暖绿微光像新芽般舒展开来，小家伙哼起了轻快的小口哨',
			'B' => '「叮铃——♪」幽蓝星屑在窗边静静亮起，小家伙乖巧地眨眨眼点了点头',
		);
		$chirp = $whistles[$fs_item['color']] ?? $whistles['W'];
		$notices[] = $chirp.'——已指派 '.$fs_item['serial'].' '.$fs_item['name'].' 入驻【'.$b_label.'】。';
		return array('notices' => $notices);
	}

	if($action === 'unassign_fireseed') {
		$fid = (int)($input['fireseed_id'] ?? 0);
		if(!isset($state['fireseeds'][$fid])) throw new InvalidArgumentException('找不到指定的小种火。');
		$old_bid = $state['fireseeds'][$fid]['building_id'];
		if($old_bid !== null && isset($state['buildings'][$old_bid])) {
			$state['buildings'][$old_bid]['fireseeds'] = array_values(array_diff($state['buildings'][$old_bid]['fireseeds'], array($fid)));
		}
		$state['fireseeds'][$fid]['building_id'] = null;
		$fs_item = $state['fireseeds'][$fid];
		$notices[] = '「噗咻——♪」'.$fs_item['serial'].' '.$fs_item['name'].' 收拢身上的微光，吹着下班的小口哨蹦跳着回到了休息区。';
		return array('notices' => $notices);
	}

	if($action === 'memo_fireseed') {
		$fid = (int)($input['fireseed_id'] ?? 0);
		$memo = trim((string)($input['memo'] ?? ''));
		if(!isset($state['fireseeds'][$fid])) throw new InvalidArgumentException('找不到指定的小种火。');
		if(build_utf8_len($memo) > 12 || preg_match('/[\x00-\x1f\x7f]/', $memo)) {
			throw new InvalidArgumentException('备注昵称最多 12 个字符。');
		}
		$state['fireseeds'][$fid]['memo'] = $memo;
		$notices[] = '备注昵称已保存。';
		return array('notices' => $notices);
	}

	if($action === 'set_secretary') {
		$fid = (int)($input['fireseed_id'] ?? 0);
		if(!isset($state['fireseeds'][$fid])) throw new InvalidArgumentException('找不到指定的小种火。');
		$state['secretary_fid'] = $fid;
		$notices[] = '已将 '.$state['fireseeds'][$fid]['serial'].' '.$state['fireseeds'][$fid]['name'].' 设为湾城看板秘书（佩戴【伴生火苗】头衔时随行入场）。';
		return array('notices' => $notices);
	}

	if($action === 'set_resonance_color') {
		$fid = (int)($input['fireseed_id'] ?? 0);
		$sub = (string)($input['sub_color'] ?? '');
		if(!isset($state['fireseeds'][$fid])) throw new InvalidArgumentException('找不到指定的小种火。');
		if(!in_array('resonance', $state['fireseeds'][$fid]['talents'] ?? array(), true)) {
			throw new InvalidArgumentException('只有拥有【幻境共鸣】天赋的 SSR 种火可切换副共鸣色。');
		}
		if(!in_array($sub, build_colors(), true) || $sub === $state['fireseeds'][$fid]['color']) {
			throw new InvalidArgumentException('请选择与主色不同的五色共鸣方向。');
		}
		$state['fireseeds'][$fid]['sub_color'] = $sub;
		$notices[] = '已切换副共鸣色为 '.build_color_labels()[$sub].'。';
		return array('notices' => $notices);
	}

	if($action === 'merge_buildings') {
		$b1_id = (int)($input['primary_id'] ?? 0);
		$b2_id = (int)($input['material_id'] ?? 0);
		if($b1_id === $b2_id || !isset($state['buildings'][$b1_id], $state['buildings'][$b2_id])) {
			throw new InvalidArgumentException('请选择两座不同的同家族同星级建筑。');
		}
		$b1 = $state['buildings'][$b1_id];
		$b2 = $state['buildings'][$b2_id];
		if(!empty($b1['is_wonder']) || !empty($b2['is_wonder']) || $b1['type'] === 'core_council' || $b1['type'] !== $b2['type'] || (int)$b1['level'] !== (int)$b2['level']) {
			throw new InvalidArgumentException('仅同家族、同星级的常规建筑可进行同格升密。');
		}
		$fams = build_building_families();
		$lvl = (int)$b1['level'];
		if($lvl >= $fams[$b1['type']]['max_level']) throw new InvalidArgumentException('该建筑已达最高密度等级 Lv.'.$lvl.'。');

		$cost = (int)($cfg['merge_building_costs'][$lvl] ?? 200);
		foreach(($b1['fireseeds'] ?? array()) as $fid) {
			if(isset($state['fireseeds'][$fid]) && in_array('foreman', $state['fireseeds'][$fid]['talents'] ?? array(), true)) {
				$cost = (int)round($cost * 0.8);
				break;
			}
		}
		if($state['budget'] < $cost) throw new InvalidArgumentException('区块算力不足（升密需 '.$cost.' 算力）。');

		// 释放副件入驻种火
		foreach(($b2['fireseeds'] ?? array()) as $fid) {
			if(isset($state['fireseeds'][$fid])) $state['fireseeds'][$fid]['building_id'] = null;
		}
		if($b2['row'] !== null) $layout_dirty = true;
		unset($state['buildings'][$b2_id]);

		$new_lvl = $lvl + 1;
		$sp_pool = $fams[$b1['type']]['sprites'][$new_lvl];
		$state['buildings'][$b1_id]['level'] = $new_lvl;
		$state['buildings'][$b1_id]['sprite'] = $sp_pool[random_int(0, count($sp_pool) - 1)];
		if($b1['row'] !== null) $layout_dirty = true;
		$state['budget'] = round($state['budget'] - $cost, 2);
		$state['stats']['merges'] = (int)($state['stats']['merges'] ?? 0) + 1;
		$notices[] = $fams[$b1['type']]['name'].' 已同格升密至 Lv.'.$new_lvl.'！';
		return array('notices' => $notices);
	}

	if($action === 'fuse_wonder') {
		$wtype = (string)($input['wonder_type'] ?? '');
		$wonders = build_wonders_catalog();
		if(!isset($wonders[$wtype])) throw new InvalidArgumentException('未知的湾城地标奇观配方。');
		foreach($state['buildings'] as $eb) {
			if($eb['type'] === $wtype) throw new InvalidArgumentException('城内已拥有一座【'.$wonders[$wtype]['name'].'】。');
		}
		$wc = $wonders[$wtype];
		if((int)$state['grid_size'] < $wc['min_grid']) {
			throw new InvalidArgumentException('需先将湾城扩建至 '.$wc['min_grid'].'×'.$wc['min_grid'].' 方可合体该奇观。');
		}
		if($state['budget'] < $wc['cost_budget']) {
			throw new InvalidArgumentException('区块算力不足（合体需 '.$wc['cost_budget'].' 算力）。');
		}

		// 自动匹配背包或地块上满足 Lv.3+ 的配方建筑（优先消耗未上架库存）
		$consume_bids = array();
		foreach($wc['recipe'] as $req_type => $req_lvl) {
			$found = null;
			foreach($state['buildings'] as $bid => $b) {
				if(in_array($bid, $consume_bids, true)) continue;
				if(empty($b['is_wonder']) && $b['type'] === $req_type && (int)$b['level'] >= $req_lvl) {
					if($found === null || ($state['buildings'][$found]['row'] !== null && $b['row'] === null)) {
						$found = $bid;
					}
				}
			}
			if($found === null) {
				$fam_name = build_building_families()[$req_type]['name'] ?? $req_type;
				throw new InvalidArgumentException('缺少合体材料：Lv.'.$req_lvl.' 及以上的【'.$fam_name.'】。');
			}
			$consume_bids[] = $found;
		}

		foreach($consume_bids as $cbid) {
			foreach(($state['buildings'][$cbid]['fireseeds'] ?? array()) as $fid) {
				if(isset($state['fireseeds'][$fid])) $state['fireseeds'][$fid]['building_id'] = null;
			}
			if($state['buildings'][$cbid]['row'] !== null) $layout_dirty = true;
			unset($state['buildings'][$cbid]);
		}

		$state['budget'] = round($state['budget'] - $wc['cost_budget'], 2);
		$wonder_b = build_create_building($state, $wtype, 4, true);

		// 若前端传入了合法摆放坐标则直接落成，否则放入建筑背包待摆
		if(isset($input['row'], $input['col']) && $input['row'] !== null && $input['col'] !== null) {
			$r = (int)$input['row']; $c = (int)$input['col'];
			build_validate_placement($state, $wonder_b['id'], $r, $c, $wc['w'], $wc['h'], $wc['edge']);
			$state['buildings'][$wonder_b['id']]['row'] = $r;
			$state['buildings'][$wonder_b['id']]['col'] = $c;
			$layout_dirty = true;
			$notices[] = '地标奇观【'.$wc['name'].'】已在湾城辉煌落成！';
		} else {
			$notices[] = '已成功合体【'.$wc['name'].'】！请在空出 '.$wc['w'].'×'.$wc['h'].' 街区后将其部署上场。';
		}
		$ms = build_wonder_milestone_dialogue($wtype);
		if($ms) {
			$notices[] = '保琳·斯诺：'.$ms['snow'];
			$notices[] = '埃尔文·露比：'.$ms['ruby'];
		}
		return array('notices' => $notices, 'wonder_id' => $wonder_b['id'], 'milestone' => $ms);
	}

	if($action === 'breed_fireseeds') {
		$fa_id = (int)($input['parent_a'] ?? 0);
		$fb_id = (int)($input['parent_b'] ?? 0);
		$locks = $input['locks'] ?? array();
		if($fa_id === $fb_id || !isset($state['fireseeds'][$fa_id], $state['fireseeds'][$fb_id])) {
			throw new InvalidArgumentException('请选择两只不同的伴生小种火进行遗传合成。');
		}
		if(!is_array($locks) || count($locks) > 2) throw new InvalidArgumentException('最多可锁定 2 个遗传外观部位。');
		$fa = $state['fireseeds'][$fa_id];
		$fb = $state['fireseeds'][$fb_id];
		if($fa['rarity'] !== $fb['rarity']) {
			throw new InvalidArgumentException('需要相同罕贵度（'.$fa['rarity'].'）的两只小种火才能进行遗传合成。');
		}

		$lock_cost = (count($locks) === 2) ? (int)($cfg['breed_lock_second_cost'] ?? 250) : 0;
		if($state['budget'] < $lock_cost) throw new InvalidArgumentException('锁定第 2 个遗传部位需 '.$lock_cost.' 区块算力。');

		$child_sf1 = build_selfy_breed_codes($fa['sf1'], $fb['sf1'], $locks);
		$new_gen = min(5, max((int)($fa['gen'] ?? 1), (int)($fb['gen'] ?? 1)) + 1);
		$child_color = (random_int(0, 1) === 0) ? $fa['color'] : $fb['color'];
		$child_rarity = $fa['rarity'];
		if($child_rarity === 'SR' && $new_gen >= 3 && random_int(1, 100) <= 18) {
			$child_rarity = 'SSR';
		} elseif($child_rarity === 'N' && $new_gen >= 2 && random_int(1, 100) <= 35) {
			$child_rarity = 'R';
		} elseif($child_rarity === 'R' && $new_gen >= 3 && random_int(1, 100) <= 25) {
			$child_rarity = 'SR';
		}

		$has_estuary = build_has_placed_wonder($state, 'wonder_estuary');
		$calc_stat = function($sa, $sb) use ($has_estuary, $child_rarity) {
			$base = $has_estuary ? (max($sa, $sb) + 2) : (int)round(($sa + $sb) * 0.625);
			if($child_rarity === 'SSR' && $base < 25) $base = 25;
			return min(60, max($sa, $sb, $base));
		};

		// 继承自选或双亲词条
		$parent_talents = array_values(array_unique(array_merge($fa['talents'] ?? array(), $fb['talents'] ?? array())));
		$parent_talents = array_values(array_diff($parent_talents, array('resonance')));
		$keep_talent = (string)($input['keep_talent'] ?? '');
		$child_talents = array();
		if($child_rarity === 'SSR') $child_talents[] = 'resonance';
		if($keep_talent !== '' && in_array($keep_talent, $parent_talents, true)) {
			$child_talents[] = $keep_talent;
		} elseif(!empty($parent_talents)) {
			$child_talents[] = $parent_talents[0];
		}
		$target_t_cnt = ($child_rarity === 'SSR') ? 3 : (($child_rarity === 'SR') ? 2 : 1);
		$all_normal = array_values(array_diff(array_keys(build_talents()), array('resonance')));
		shuffle($all_normal);
		foreach(array_merge($parent_talents, $all_normal) as $cand) {
			if(count($child_talents) >= $target_t_cnt) break;
			if(!in_array($cand, $child_talents, true)) $child_talents[] = $cand;
		}

		$name = build_random_encoded_name();
		$flavor = '';
		if($child_rarity === 'SSR') {
			$ssr_list = build_ssr_fireseed_catalog()[$child_color];
			$picked_ssr = $ssr_list[random_int(0, count($ssr_list) - 1)];
			$name = $picked_ssr['name'];
			$flavor = $picked_ssr['flavor'];
		}

		// 从原建筑卸下双亲并移除
		foreach(array($fa_id, $fb_id) as $pid) {
			$pbid = $state['fireseeds'][$pid]['building_id'];
			if($pbid !== null && isset($state['buildings'][$pbid])) {
				$state['buildings'][$pbid]['fireseeds'] = array_values(array_diff($state['buildings'][$pbid]['fireseeds'], array($pid)));
			}
			$unlinked_sf1[] = $state['fireseeds'][$pid]['sf1'];
			unset($state['fireseeds'][$pid]);
		}

		$fid = (int)$state['next_fid'];
		$state['next_fid'] = $fid + 1;
		$alt_colors = array_values(array_diff(build_colors(), array($child_color)));
		$child = array(
			'id' => $fid,
			'serial' => sprintf('#%03d', $fid),
			'name' => $name,
			'memo' => '',
			'flavor' => $flavor,
			'rarity' => $child_rarity,
			'gen' => $new_gen,
			'color' => $child_color,
			'sub_color' => ($child_rarity === 'SSR') ? $alt_colors[0] : '',
			'sf1' => $child_sf1,
			'output' => $calc_stat($fa['output'], $fb['output']),
			'craft' => $calc_stat($fa['craft'], $fb['craft']),
			'order' => $calc_stat($fa['order'], $fb['order']),
			'talents' => $child_talents,
			'building_id' => null,
		);
		$state['fireseeds'][$fid] = $child;
		if($state['secretary_fid'] === $fa_id || $state['secretary_fid'] === $fb_id || $state['secretary_fid'] === null) {
			$state['secretary_fid'] = $fid;
		}
		$state['budget'] = round($state['budget'] - $lock_cost, 2);
		$state['stats']['breeds'] = (int)($state['stats']['breeds'] ?? 0) + 1;
		if($child_rarity === 'SSR') {
			$notices[] = '「啾——叮铃铃✦」两团火影交融的刹那腾起绚烂的双色光晕，清越的口哨声响彻培育室！第 '.$new_gen.' 代具名真火 '.$child['serial'].' '.$child['name'].'（SSR）觉醒诞生了！';
		} else {
			$notices[] = '「啾——啪嗒✦」两团微光亲昵地碰了碰额头，在一串清脆的双重口哨声里融成了新火苗！第 '.$new_gen.' 代伴生种火 '.$child['serial'].' '.$child['name'].'（'.$child_rarity.'）诞生了！';
		}
		return array('notices' => $notices, 'child_id' => $fid);
	}

	if($action === 'scrap_building') {
		$bid = (int)($input['building_id'] ?? 0);
		if(!isset($state['buildings'][$bid])) throw new InvalidArgumentException('找不到该建筑。');
		$b = $state['buildings'][$bid];
		if($b['type'] === 'core_council' || !empty($b['is_wonder'])) {
			throw new InvalidArgumentException('市政核心与地标奇观不可拆解。');
		}
		foreach(($b['fireseeds'] ?? array()) as $fid) {
			if(isset($state['fireseeds'][$fid])) $state['fireseeds'][$fid]['building_id'] = null;
		}
		if($b['row'] !== null) $layout_dirty = true;
		$refund = 60 * (int)$b['level'];
		unset($state['buildings'][$bid]);
		$state['budget'] = round($state['budget'] + $refund, 2);
		$notices[] = '已拆解建筑部件，回收 '.$refund.' 区块算力。';
		return array('notices' => $notices);
	}

	if($action === 'dismiss_fireseed') {
		$fid = (int)($input['fireseed_id'] ?? 0);
		if(!isset($state['fireseeds'][$fid])) throw new InvalidArgumentException('找不到该伴生小种火。');
		if(count($state['fireseeds']) <= 1) throw new InvalidArgumentException('至少需要保留 1 只伴生小种火看家。');
		$fs = $state['fireseeds'][$fid];
		if($fs['building_id'] !== null && isset($state['buildings'][$fs['building_id']])) {
			$state['buildings'][$fs['building_id']]['fireseeds'] = array_values(array_diff($state['buildings'][$fs['building_id']]['fireseeds'], array($fid)));
		}
		$refund_map = array('N' => 45, 'R' => 100, 'SR' => 260, 'SSR' => 600);
		$refund = $refund_map[$fs['rarity']] ?? 45;
		$unlinked_sf1[] = $fs['sf1'];
		unset($state['fireseeds'][$fid]);
		if($state['secretary_fid'] === $fid) {
			$keys = array_keys($state['fireseeds']);
			$state['secretary_fid'] = $keys[0] ?? null;
		}
		$state['budget'] = round($state['budget'] + $refund, 2);
		$notices[] = '小种火已化作余温回归幻境，留下 '.$refund.' 区块算力。';
		return array('notices' => $notices);
	}

	if($action === 'arm_boon') {
		$idx = isset($input['index']) ? (int)$input['index'] : -1;
		if(!isset($state['warehouse_boons'][$idx])) throw new InvalidArgumentException('战备仓库中找不到该份赐福。');
		$queue = account_boons_load($user['boons'] ?? '');
		if(count($queue) >= 10) throw new InvalidArgumentException('账号待用赐福队列已满 10 份，请先进入大房间消耗。');
		$boon = account_boon_validate($state['warehouse_boons'][$idx]);
		array_splice($state['warehouse_boons'], $idx, 1);
		// 置入队首，确保下一局进入大房间必定优先触发这份精挑细选的赐福
		array_unshift($queue, $boon);
		$user['boons'] = build_json($queue);
		$notices[] = '已将「'.$boon['name'].'」装填至下局入场队首！';
		return array('notices' => $notices);
	}

	if($action === 'unarm_boon') {
		$idx = isset($input['index']) ? (int)$input['index'] : -1;
		$wh_cap = build_warehouse_capacity($state);
		if($wh_cap <= 0) throw new InvalidArgumentException('请先在城内建造并摆放【战备仓储中心】，方可撤回暂存赐福。');
		if(count($state['warehouse_boons']) >= $wh_cap) throw new InvalidArgumentException('战备仓库已满（'.$wh_cap.' 格）。');
		$queue = account_boons_load($user['boons'] ?? '');
		if(!isset($queue[$idx])) throw new InvalidArgumentException('待用队列中找不到该份赐福。');
		$boon = $queue[$idx];
		array_splice($queue, $idx, 1);
		$state['warehouse_boons'][] = $boon;
		$user['boons'] = build_json($queue);
		$notices[] = '已将「'.$boon['name'].'」撤回城内战备仓库。';
		return array('notices' => $notices);
	}

	if($action === 'scrap_boon') {
		$idx = isset($input['index']) ? (int)$input['index'] : -1;
		if(!isset($state['warehouse_boons'][$idx])) throw new InvalidArgumentException('战备仓库中找不到该份赐福。');
		$boon = $state['warehouse_boons'][$idx];
		array_splice($state['warehouse_boons'], $idx, 1);
		$ref_map = array('N' => 50, 'R' => 120, 'SR' => 300, 'SSR' => 800);
		$refund = $ref_map[$boon['rarity'] ?? 'N'] ?? 50;
		$state['budget'] = round($state['budget'] + $refund, 2);
		$notices[] = '已拆解赐福「'.$boon['name'].'」，回收 '.$refund.' 区块算力。';
		return array('notices' => $notices);
	}

	throw new InvalidArgumentException('未知的筑城指令。');
}

function build_export_showcase($state, $uid)
{
	$sec = (!empty($state['secretary_fid']) && isset($state['fireseeds'][$state['secretary_fid']]))
		? $state['fireseeds'][$state['secretary_fid']]
		: null;
	$wonders = array();
	$wcat = build_wonders_catalog();
	foreach(($state['buildings'] ?? array()) as $b) {
		if(!empty($b['is_wonder']) && $b['row'] !== null && isset($wcat[$b['type']])) {
			$wonders[] = $wcat[$b['type']]['name'];
		}
	}
	return array(
		'version' => build_version_label($state['grid_size'] ?? 3),
		'grid_size' => (int)($state['grid_size'] ?? 3),
		'city_image' => 'build.php?city_img=1&uid='.(int)$uid.'&rev='.(int)($state['layout_rev'] ?? 1),
		'wonders' => $wonders,
		'secretary' => $sec ? array(
			'serial' => $sec['serial'],
			'name' => $sec['name'],
			'memo' => $sec['memo'],
			'rarity' => $sec['rarity'],
			'gen' => $sec['gen'],
			'color' => $sec['color'],
			'sf1' => $sec['sf1'],
			'avatar_url' => 'build_avatar.php?code='.rawurlencode($sec['sf1']),
			'studio_url' => build_selfy_studio_url($sec['sf1']),
		) : null,
	);
}

function build_present_state($state, $user, $rates, $extra = array())
{
	$cfg = build_config();
	$uid = (int)$user['uid'];
	$metrics = build_city_layout_metrics($state['grid_size']);

	// 为每只小种火附带头像地址与可选的外部纸娃娃工坊跳转地址
	$fs_out = array();
	foreach($state['fireseeds'] as $fid => $fs) {
		$fs['avatar_url'] = 'build_avatar.php?code='.rawurlencode($fs['sf1']);
		$fs['studio_url'] = build_selfy_studio_url($fs['sf1']);
		$fs_out[$fid] = $fs;
	}

	$wh_out = array();
	foreach(($state['warehouse_boons'] ?? array()) as $wb) {
		$wb['desc'] = account_boon_describe($wb);
		$wh_out[] = $wb;
	}
	$ready_out = array();
	foreach(($state['ready_boons'] ?? array()) as $rb) {
		$rb['desc'] = account_boon_describe($rb);
		$ready_out[] = $rb;
	}
	$armed_out = array();
	foreach(account_boons_load($user['boons'] ?? '') as $ab) {
		$ab['desc'] = account_boon_describe($ab);
		$armed_out[] = $ab;
	}

	$pd_state = paperdoll_display_state($user['paperdoll'] ?? '');
	$pd_full = paperdoll_load($user['paperdoll'] ?? '');
	$unlocked_pd = $pd_full['unlocked'] ?? array();

	$daily_cap = (int)floor(($cfg['max_qiegao_per_hour'] ?? 1.20) * 24);
	$free_left = max(0, (int)($cfg['daily_free_pulls'] ?? 1) - (int)($state['daily_pull']['free_used'] ?? 0));

	return $extra + array(
		'uid' => $uid,
		'username' => $user['username'],
		'credits2' => (int)$user['credits2'],
		'version' => build_version_label($state['grid_size']),
		'tutorial' => !empty($state['tutorial']),
		'grid_size' => (int)$state['grid_size'],
		'next_expand_cost' => $cfg['expand_costs'][(int)$state['grid_size'] + 1] ?? null,
		'budget' => round($state['budget'], 1),
		'pending_budget' => round($state['pending_budget'], 1),
		'pending_qiegao' => round($state['pending_qiegao'], 2),
		'qiegao_claimed_today' => (int)$state['qiegao_claimed_today'],
		'qiegao_daily_cap' => $daily_cap,
		'paperdoll_prog' => round($state['paperdoll_prog'], 1),
		'unlocked_paperdoll' => $unlocked_pd,
		'warehouse_cap' => build_warehouse_capacity($state),
		'warehouse_boons' => $wh_out,
		'ready_boons' => $ready_out,
		'armed_boons' => $armed_out,
		'buildings' => array_values($state['buildings']),
		'fireseeds' => array_values($fs_out),
		'secretary_fid' => $state['secretary_fid'],
		'pending_event' => $state['pending_event'],
		'free_pulls_left' => $free_left,
		'rates' => $rates,
		'city_image' => 'build.php?city_img=1&uid='.$uid.'&rev='.(int)$state['layout_rev'],
		'metrics' => $metrics,
		'selfy_enabled' => ($cfg['selfy_public_url'] ?? '') !== '',
		'prices' => array(
			'normal_pull' => (int)($cfg['normal_pull_budget'] ?? 200),
			'deep_pull' => (int)($cfg['deep_pull_qiegao'] ?? 30),
			'merge_costs' => $cfg['merge_building_costs'],
			'breed_lock2' => (int)($cfg['breed_lock_second_cost'] ?? 250),
		),
		'showcase' => build_export_showcase($state, $uid),
	);
}

function build_request($input, $now)
{
	global $db, $gtablepre, $udata, $cpass;
	$uid = (int)$udata['uid'];
	$res = $db->query("SELECT uid,username,password,groupid,credits,credits2,achrev,nicksrev,boons,paperdoll,citydata FROM {$gtablepre}users WHERE uid=".$uid);
	$user = $db->fetch_array($res);
	if(!$user || (int)$user['groupid'] <= 0 || !hash_equals((string)$user['password'], (string)$cpass)) {
		throw new InvalidArgumentException('登录状态已失效，请重新登录。');
	}

	$old_city_raw = (string)($user['citydata'] ?? '');
	$old_credits2 = (int)$user['credits2'];
	$is_first_init = ($old_city_raw === '');

	$state = build_load_account($old_city_raw, $now);
	$rates = build_settle_passive($state, $now);
	$layout_dirty = $is_first_init || !is_file(build_city_cache_file($uid));
	$unlinked_sf1 = array();

	$action = (string)($input['action'] ?? 'status');
	$result_extra = build_apply_action($state, $user, $input, $now, $layout_dirty, $unlinked_sf1);

	$ach_notices = array();
	build_grant_achievements($state, $user, $ach_notices);
	if($ach_notices) {
		$result_extra['notices'] = array_merge($result_extra['notices'] ?? array(), $ach_notices);
	}

	if($action !== 'status' || $is_first_init || $ach_notices || ($now - (int)$state['last_tick']) === 0) {
		if($layout_dirty) $state['layout_rev'] = (int)($state['layout_rev'] ?? 0) + 1;
		$state['rev'] = (int)($state['rev'] ?? 0) + 1;
		$encoded_city = build_json($state);

		$spent_qg = max(0, $old_credits2 - (int)$user['credits2']);
		$delta_qg = (int)$user['credits2'] - $old_credits2;
		$qg_expr = $delta_qg >= 0 ? ('credits2+'.(int)$delta_qg) : ('credits2-'.abs($delta_qg));

		$sql = "UPDATE {$gtablepre}users SET ".
			"citydata=".build_sql($encoded_city).",".
			"credits=".(int)$user['credits'].",".
			"credits2=".$qg_expr.",".
			"achrev=".build_sql((string)$user['achrev']).",".
			"nicksrev=".build_sql((string)$user['nicksrev']).",".
			"boons=".build_sql((string)($user['boons'] ?? '')).",".
			"paperdoll=".build_sql((string)($user['paperdoll'] ?? '')).
			" WHERE uid=".$uid.
			" AND password=".build_sql((string)$user['password']).
			" AND groupid>0".
			" AND BINARY COALESCE(citydata,'')=".build_sql($old_city_raw).
			" AND credits2>=".$spent_qg;

		if(!$db->query($sql, 'SILENT') || $db->affected_rows() !== 1) {
			throw new InvalidArgumentException('湾城存档或切糕余额已在其他页面变更，请刷新后重试；本次未扣费。');
		}

		if($layout_dirty) {
			build_render_city_png($state, $uid, true);
		}
		if($unlinked_sf1) {
			$keep = build_active_sf1_codes($state);
			foreach($unlinked_sf1 as $dead_code) build_selfy_unlink_if_unused($dead_code, $keep);
		}
		$rates = build_compute_rates($state);
	}

	return build_present_state($state, $user, $rates, $result_extra);
}

function build_bootstrap($present_state, $csrf)
{
	return build_json(array(
		'csrf' => $csrf,
		'state' => $present_state,
		'catalog' => array(
			'colors' => build_color_labels(),
			'talents' => build_talents(),
			'families' => build_building_families(),
			'wonders' => build_wonders_catalog(),
			'paperdoll' => build_paperdoll_pool(),
			'breed_slots' => array(
				'hair' => '发型',
				'face' => '表情神态',
				'top' => '上装/连衣',
				'bottom' => '下装',
				'coat' => '外套大衣',
				'shoe' => '鞋履',
				'hat' => '头饰礼帽',
				'accef' => '面部配饰',
				'accen' => '颈部配饰',
				'acceh' => '手持道具',
				'back' => '背饰羽翼',
				'motion' => '站姿动作',
			),
		),
	));
}
