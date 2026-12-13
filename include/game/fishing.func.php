<?php

if(!defined('IN_GAME')) {
	exit('Access Denied');
}

/**
 * 钓鱼功能核心逻辑（含水窝枯竭、旱地旋钮、灵子/EX双层水面、鱼人亲水与混沌大动静）
 */

/**
 * 加载并缓存钓鱼配置（允许测试或运行时通过 $GLOBALS 同名变量覆盖顶部旋钮）
 *
 * @param bool $reload 是否强制重新加载
 * @return array
 */
function fishing_cfg($reload = false) {
	static $base = null;
	if ($base === null || $reload) {
		include GAME_ROOT . './gamedata/cache/fishing.php';
		$base = get_defined_vars();
		unset($base['reload'], $base['base']);
	}
	$cfg = $base;
	$knobs = array(
		'fishing_check_interval', 'fishing_max_checks', 'fishing_base_catch_rate',
		'fishing_first_catch_bonus', 'fishing_spot_tier1', 'fishing_spot_tier2',
		'fishing_spot_tier2_mult', 'fishing_spot_depleted_mult', 'fishing_rest3_severe_bonus',
		'fishing_stat_chance', 'fishing_chaos_chance', 'fishing_anywhere_items',
		'fishing_straight_hook_empty_rate', 'fishing_dryland_mode',
		'fishing_dryland_empty_rate', 'fishing_fishfolk_eat_bonus',
	);
	foreach ($knobs as $k) {
		if (isset($GLOBALS[$k])) {
			$cfg[$k] = $GLOBALS[$k];
		}
	}
	return $cfg;
}

/**
 * 判断某物品是否属于可串烤/可炖汤的鱼鲜水产
 */
function fishing_is_cookable_fish($itm) {
	$cfg = fishing_cfg();
	return in_array((string)$itm, $cfg['fishing_cookable_fish'], true);
}

/**
 * 判断某补给是否为鱼人（race==4）食用享受额外回复加成的鱼类/鱼料理
 */
function fishing_is_fish_food($itm) {
	$cfg = fishing_cfg();
	return in_array((string)$itm, $cfg['fishing_edible_fish_foods'], true);
}

/**
 * 获取鱼人食用鱼类补给的倍率（非鱼人或非鱼类返回 1.0）
 */
function fishing_fishfolk_food_mult($data, $itm) {
	if (!function_exists('race_is') || !race_is($data, 4)) return 1.0;
	if (!fishing_is_fish_food($itm)) return 1.0;
	$cfg = fishing_cfg();
	return 1.0 + max(0.0, (float)$cfg['fishing_fishfolk_eat_bonus']);
}

/**
 * 判断指定地图组与地点是否为天然/概念可钓水域
 */
function fishing_is_water_spot($pls, $pgroup = 0) {
	$cfg = fishing_cfg();
	$pls = (int)$pls;
	$pgroup = (int)$pgroup;
	if ($pgroup === 3) {
		return isset($cfg['fishing_bay_places'][$pls]);
	}
	if ($pgroup === 0) {
		if ($pls === 34) {
			return function_exists('ending_routes_enabled') && ending_routes_enabled();
		}
		return isset($cfg['fishing_places'][$pls]);
	}
	return false;
}

/**
 * 解析玩家当前手臂防具（$ara）的钓竿加成信息
 */
function fishing_rod_info($data) {
	$cfg = fishing_cfg();
	$default = array(
		'has_rod' => false,
		'name' => '',
		'anywhere' => false,
		'catch_add' => 0,
		'rare_mult' => 1.0,
		'double_rate' => 0,
		'stat_rate' => (int)$cfg['fishing_stat_chance'],
		'chaos_mult' => 1.0,
		'straight_hook' => 0,
	);
	$ara = isset($data['ara']) ? (string)$data['ara'] : '';
	$aras = isset($data['aras']) ? $data['aras'] : 0;
	$arask = isset($data['arask']) ? (string)$data['arask'] : '';
	if ($ara === '' || empty($aras) || $aras === '0') {
		return $default;
	}

	$anywhere = in_array($ara, $cfg['fishing_anywhere_items'], true);
	if (!$anywhere) {
		foreach ($cfg['fishing_anywhere_items'] as $aw_item) {
			if ($aw_item !== '' && strpos($ara, $aw_item) !== false) {
				$anywhere = true;
				break;
			}
		}
		if (!$anywhere && strpos($ara, '姜太公的直钩') !== false) {
			$anywhere = true;
		}
	}

	$matched = null;
	if (isset($cfg['fishing_rods'][$ara])) {
		$matched = $cfg['fishing_rods'][$ara];
	} else {
		foreach ($cfg['fishing_rods'] as $rod_key => $rod_val) {
			if (strpos($ara, $rod_key) !== false) {
				$matched = $rod_val;
				break;
			}
		}
	}

	if ($matched === null) {
		if (strpos($ara, '直钩') !== false) {
			$matched = $cfg['fishing_rods']['『姜太公的直钩』'];
		} elseif (strpos($ara, '拖网') !== false) {
			$matched = $cfg['fishing_rods']['『深海拖网机械臂』'];
		} elseif (strpos($ara, '钓竿') !== false || strpos($ara, '钓鱼竿') !== false) {
			$matched = $cfg['fishing_rods']['简易钓竿'];
			if (strpos($arask, 'z') !== false) $matched['rare_mult'] += 0.3;
			if (strpos($arask, 'Z') !== false) $matched['rare_mult'] += 0.5;
		} elseif ($anywhere) {
			$matched = $cfg['fishing_rods']['简易钓竿'];
		}
	}

	if ($matched === null) {
		return $default;
	}

	return array(
		'has_rod' => true,
		'name' => $ara,
		'anywhere' => $anywhere,
		'catch_add' => (int)$matched['catch_add'],
		'rare_mult' => (float)$matched['rare_mult'],
		'double_rate' => (int)$matched['double_rate'],
		'stat_rate' => (int)$matched['stat_rate'],
		'chaos_mult' => (float)$matched['chaos_mult'],
		'straight_hook' => (int)$matched['straight_hook'],
	);
}

/**
 * 检查当前位置与装备状态下是否可以钓鱼
 *
 * @param int $pls 当前位置ID
 * @param array|null $data 玩家数据（省略时回退读取全局 $pdata）
 * @return bool
 */
function can_fishing($pls, $data = null) {
	if ($data === null) {
		global $pdata;
		$data = isset($pdata) && is_array($pdata) ? $pdata : array('pls' => $pls, 'pgroup' => 0);
	}
	$pgroup = isset($data['pgroup']) ? (int)$data['pgroup'] : 0;
	if (fishing_is_water_spot($pls, $pgroup)) {
		return true;
	}
	$rod = fishing_rod_info($data);
	if ($rod['anywhere']) {
		return true;
	}
	$cfg = fishing_cfg();
	$dry_mode = (int)$cfg['fishing_dryland_mode'];
	if ($dry_mode >= 2) {
		return true;
	}
	if ($dry_mode === 1 && $rod['has_rod']) {
		return true;
	}
	return false;
}

/**
 * 确保并同步当前地点的水窝计数状态
 */
function fishing_ensure_spot(&$clbpara, $pls, $pgroup) {
	$pls = (int)$pls;
	$pgroup = (int)$pgroup;
	if (
		empty($clbpara['fishing_spot']) ||
		!is_array($clbpara['fishing_spot']) ||
		(int)($clbpara['fishing_spot']['pls'] ?? -1) !== $pls ||
		(int)($clbpara['fishing_spot']['pgroup'] ?? -1) !== $pgroup
	) {
		$clbpara['fishing_spot'] = array(
			'pgroup' => $pgroup,
			'pls' => $pls,
			'count' => 0,
			'warn_half' => 0,
			'warn_empty' => 0,
		);
	}
}

/**
 * 开始钓鱼
 *
 * @param array &$data 玩家数据
 * @return void
 */
function start_fishing(&$data) {
	global $log, $mode, $now, $hospitals;
	extract($data, EXTR_REFS);
	$clbpara = get_clbpara($clbpara);
	$pgroup_i = isset($pgroup) ? (int)$pgroup : 0;

	if (!can_fishing($pls, $data)) {
		$log .= '<span class="yellow">这个地方没有水，也没法下钩！</span><br>';
		if (!in_array((int)$state, array(1, 2, 3), true)) {
			$mode = 'command';
		} else {
			$mode = 'rest';
		}
		return;
	}

	// 若直接从普通指令进入钓鱼，自动补上合理的休息状态（医院默认静养，其余默认睡眠）
	if (!in_array((int)$state, array(1, 2, 3), true)) {
		$state = (isset($hospitals) && is_array($hospitals) && $pgroup_i === 0 && in_array((int)$pls, $hospitals)) ? 3 : 1;
		$endtime = $now;
	}

	fishing_ensure_spot($clbpara, $pls, $pgroup_i);

	$clbpara['fishing'] = array(
		'start_time' => $now,
		'last_check_time' => $now,
		'caught_items' => array(),
	);

	$cfg = fishing_cfg();
	$rod = fishing_rod_info($data);
	$is_water = fishing_is_water_spot($pls, $pgroup_i);

	if (!$is_water) {
		$intro_key = $rod['straight_hook'] ? 'straight_dry' : 'dryland';
		$log .= $cfg['fishing_place_intro'][$intro_key] . '<br>';
	} elseif (isset($cfg['fishing_place_intro'][(int)$pls])) {
		$log .= $cfg['fishing_place_intro'][(int)$pls] . '<br>';
	} else {
		$log .= '你在水边找了个稳当的位置，甩出了鱼线……<br>';
	}

	$rest_word = ($state == 1 ? '睡眠' : ($state == 2 ? '治疗' : '静养'));
	$log .= '<span class="clan">你一边垂钓，一边进行着' . $rest_word . '。收竿时渔获会自动装入鱼篓子。</span><br>';

	$mode = 'fishing';
}

/**
 * 结束钓鱼并结算鱼篓
 *
 * @param array &$data 玩家数据
 * @return void
 */
function end_fishing(&$data) {
	global $log, $mode;
	extract($data, EXTR_REFS);
	$clbpara = get_clbpara($clbpara);

	if (empty($clbpara['fishing'])) {
		$log .= '你没有在钓鱼！<br>';
		$mode = 'command';
		return;
	}

	// 收竿前执行最后一次判定
	check_fishing($data);

	$caught_items = isset($clbpara['fishing']['caught_items']) && is_array($clbpara['fishing']['caught_items'])
		? $clbpara['fishing']['caught_items']
		: array();
	$count = count($caught_items);

	if ($count > 0) {
		$summary_counts = array();
		foreach ($caught_items as $item) {
			$nm = $item['name'];
			$qty = is_numeric($item['quantity']) ? max(1, (int)$item['quantity']) : 1;
			$summary_counts[$nm] = (isset($summary_counts[$nm]) ? $summary_counts[$nm] : 0) + ($item['quantity'] === '∞' ? 1 : $qty);
		}
		$log .= '你收起鱼线结束了垂钓，共收获了 <span class="yellow">' . $count . '</span> 竿渔获：<br>';
		foreach ($summary_counts as $nm => $cnt) {
			$log .= '- <span class="yellow">' . $nm . '</span>' . ($cnt > 1 ? ' ×' . $cnt : '') . '<br>';
		}
		create_fish_basket($data, $caught_items);
	} else {
		$log .= '你收起鱼线结束了垂钓，这一趟什么也没捞着……<br>';
	}

	if (!empty($clbpara['fishing']['stat_increases'])) {
		$stat_summary = array();
		foreach ($clbpara['fishing']['stat_increases'] as $increase) {
			$t = $increase['type'];
			$stat_summary[$t] = (isset($stat_summary[$t]) ? $stat_summary[$t] : 0) + (int)$increase['amount'];
		}
		$log .= '<span class="lime">垂钓调息期间，你的状态得到了锤炼：';
		$parts = array();
		foreach ($stat_summary as $type => $amount) {
			if ($amount > 0) $parts[] = $type . ' +' . $amount;
		}
		$log .= implode('、', $parts) . '！</span><br>';
	}

	unset($clbpara['fishing']);
	$mode = 'command';
}

/**
 * 检查玩家当前已穿戴装备是否包含特定属性字母（如 M 陷阱探测、m 陷阱迎击、D 防爆）
 */
function fishing_player_has_equip_sk($data, $target_sk) {
	$slots = array(
		array('weps', 'wepsk'),
		array('arbs', 'arbsk'),
		array('arhs', 'arhsk'),
		array('aras', 'arask'),
		array('arfs', 'arfsk'),
		array('arts', 'artsk'),
	);
	foreach ($slots as $pair) {
		$s_key = $pair[0];
		$sk_key = $pair[1];
		if (!empty($data[$s_key]) && $data[$s_key] !== '0' && !empty($data[$sk_key])) {
			if (function_exists('get_itmsk_array')) {
				if (in_array($target_sk, get_itmsk_array($data[$sk_key]), true)) return true;
			} elseif (strpos((string)$data[$sk_key], $target_sk) !== false) {
				return true;
			}
		}
	}
	return false;
}

/**
 * 按权重数组随机抽取键名
 */
function fishing_weighted_pick($weights) {
	$total = 0;
	$scaled = array();
	foreach ($weights as $key => $w) {
		$iw = max(1, (int)round($w * 100));
		$total += $iw;
		$scaled[] = array($total, $key);
	}
	if ($total <= 0) return null;
	$roll = mt_rand(1, $total);
	foreach ($scaled as $entry) {
		if ($roll <= $entry[0]) return $entry[1];
	}
	return null;
}

/**
 * 抽取一件渔获物品（含模式ＥＸ、灵子视界、直钩过滤与常规水域加权）
 */
function fishing_draw_item(&$data, $cfg, $is_water, $rod, $is_fishfolk, $time_period, $seed_nums, &$fireseed_chirped) {
	global $log, $weather;
	$pls = (int)$data['pls'];
	$pgroup = isset($data['pgroup']) ? (int)$data['pgroup'] : 0;
	$horizon = isset($data['horizon']) ? (int)$data['horizon'] : 0;
	$pose = isset($data['pose']) ? (int)$data['pose'] : 0;
	$wth = isset($weather) ? (int)$weather : 0;

	// 1. 真解离·模式ＥＸ（horizon == 2 且在湾城投影 pgroup == 3）
	if ($horizon === 2 && $pgroup === 3 && !empty($cfg['fishing_ex_items'])) {
		$picked_name = fishing_weighted_pick($cfg['fishing_ex_items']);
		if ($picked_name && isset($cfg['fishing_items'][$picked_name])) {
			$info = $cfg['fishing_items'][$picked_name];
			return array(
				'name' => $picked_name, 'type' => $info[0], 'effect' => $info[1],
				'quantity' => $info[2], 'attribute' => $info[3], 'is_spirit' => false,
			);
		}
	}

	// 计算稀有物品权重倍率（基础权重 < 25 视为稀有）
	$rare_mult = (float)$rod['rare_mult'];
	if ($is_fishfolk) {
		$rare_mult += $rod['has_rod'] ? 0.25 : 0.35;
	}
	if ($pose === 5) {
		$rare_mult *= 1.25;
	}

	// 2. 灵子视界（horizon == 1）：双层水面，60%（有种火时 75%）抽灵子暗流池
	if ($horizon === 1) {
		$spirit_gate = $seed_nums > 0 ? 75 : 60;
		if (mt_rand(1, 100) <= $spirit_gate) {
			$seed_mult = 1.0 + 0.25 * min(4, max(0, (int)$seed_nums));
			$s_weights = array();
			foreach ($cfg['fishing_spirit_items'] as $s_name => $s_info) {
				$w = (float)$s_info[4];
				if ($w < 30) {
					$w *= $rare_mult * $seed_mult;
				}
				$s_weights[$s_name] = $w;
			}
			$picked = fishing_weighted_pick($s_weights);
			if ($picked !== null) {
				if ($seed_nums > 0 && !$fireseed_chirped && !empty($cfg['fishing_fireseed_lines'])) {
					$line = $cfg['fishing_fireseed_lines'][array_rand($cfg['fishing_fireseed_lines'])];
					$log .= $line . '<br>';
					$fireseed_chirped = true;
				}
				if ($picked === '__RANDOM_SONGCARD__') {
					$card = $cfg['fishing_song_cards'][array_rand($cfg['fishing_song_cards'])];
					return array(
						'name' => $card[0], 'type' => 'ss', 'effect' => $card[1],
						'quantity' => 1, 'attribute' => '', 'is_spirit' => true,
					);
				}
				$s_info = $cfg['fishing_spirit_items'][$picked];
				return array(
					'name' => $picked, 'type' => $s_info[0], 'effect' => $s_info[1],
					'quantity' => $s_info[2], 'attribute' => $s_info[3], 'is_spirit' => true,
				);
			}
		}
	}

	// 3. 确定当前地点基础候选池
	if ($pgroup === 3 && isset($cfg['fishing_bay_places'][$pls])) {
		$pool_names = $cfg['fishing_bay_places'][$pls];
	} elseif ($is_water && isset($cfg['fishing_places'][$pls])) {
		$pool_names = $cfg['fishing_places'][$pls];
	} else {
		$pool_names = $cfg['fishing_places']['default'];
	}

	// 灵子视界剩余 40% 分支或『姜太公的直钩』过滤低阶鱼鲜与破靴罐头
	$filtered = array();
	foreach ($pool_names as $nm) {
		if (!isset($cfg['fishing_items'][$nm])) continue;
		$base_w = (float)$cfg['fishing_items'][$nm][4];
		if (!empty($rod['straight_hook'])) {
			if (in_array($nm, $cfg['fishing_cookable_fish'], true)) continue;
			if ($nm === '灌满泥沙的破军靴' || $nm === '生锈的空罐头') continue;
		} elseif ($horizon === 1) {
			if ($nm === '灌满泥沙的破军靴' || $nm === '生锈的空罐头') continue;
			if (in_array($nm, $cfg['fishing_cookable_fish'], true) && $base_w >= 35) continue;
		}
		$filtered[] = $nm;
	}
	if (empty($filtered)) {
		foreach ($cfg['fishing_places']['default'] as $nm) {
			if (!empty($rod['straight_hook']) && ($nm === '灌满泥沙的破军靴' || $nm === '生锈的空罐头')) continue;
			if (isset($cfg['fishing_items'][$nm])) $filtered[] = $nm;
		}
	}

	$weights = array();
	foreach ($filtered as $nm) {
		$info = $cfg['fishing_items'][$nm];
		$w = (float)$info[4];
		if ($w < 25) {
			$w *= $rare_mult;
		}
		if (isset($cfg['fishing_time_bonus'][$time_period][$nm])) {
			$w *= (float)$cfg['fishing_time_bonus'][$time_period][$nm];
		}
		if (isset($cfg['fishing_weather_bonus'][$wth][$nm])) {
			$w *= (float)$cfg['fishing_weather_bonus'][$wth][$nm];
		}
		// 风祭森林河水瓶双倍权重特惠
		if ($pgroup === 0 && $pls === 29 && $nm === '清冽的河水瓶') {
			$w *= 2.0;
		}
		$weights[$nm] = $w;
	}

	$picked_name = fishing_weighted_pick($weights);
	if ($picked_name === null || !isset($cfg['fishing_items'][$picked_name])) {
		$picked_name = '清甜溪鲫';
	}
	$info = $cfg['fishing_items'][$picked_name];
	return array(
		'name' => $picked_name,
		'type' => $info[0],
		'effect' => $info[1],
		'quantity' => $info[2],
		'attribute' => $info[3],
		'is_spirit' => ($horizon === 1),
	);
}

/**
 * 触发一次「水下大动静」混沌事件
 */
function fishing_trigger_chaos_event(&$data, $cfg, $is_fishfolk) {
	global $log, $db, $tablepre, $now, $corpseprotect;
	extract($data, EXTR_REFS);
	$pgroup_i = isset($pgroup) ? (int)$pgroup : 0;
	$pls_i = (int)$pls;

	$event_weights = array(
		'corpse' => 30,
		'mine' => 25,
		'bite' => 20,
		'visitor' => 15,
		'randver' => 10,
	);
	$ev = fishing_weighted_pick($event_weights);

	if ($ev === 'corpse') {
		$tm = $now - (isset($corpseprotect) ? (int)$corpseprotect : 10);
		$corpses = array();
		if (isset($db)) {
			$res = $db->query(
				"SELECT pid,name FROM {$tablepre}players WHERE hp<=0 AND pgroup={$pgroup_i} AND pls<>{$pls_i} AND pls<>254 AND endtime<={$tm} " .
				"AND (money>0 OR weps!='0' OR arbs!='0' OR arhs!='0' OR aras!='0' OR arfs!='0' OR arts!='0' " .
				"OR itms1!='0' OR itms2!='0' OR itms3!='0' OR itms4!='0' OR itms5!='0' OR itms6!='0') LIMIT 20"
			);
			while ($row = $db->fetch_array($res)) {
				$corpses[] = $row;
			}
		}
		if (!empty($corpses)) {
			$picked = $corpses[array_rand($corpses)];
			$cpid = (int)$picked['pid'];
			$db->query("UPDATE {$tablepre}players SET pls={$pls_i} WHERE pid={$cpid}");
			$rp += 15;
			$log .= '鱼线猛地绷得笔直，手感沉重得根本不像活鱼！<br>';
			$log .= '你咬牙拽上岸一看——好家伙，竟然把一具不知从哪个角落漂来的遇难者遗体钩到了脚边！<br>';
			$log .= '<span class="grey">（虽然纯属意外，但打扰死者安宁还是让你觉得脊背有些发凉……收竿后原地探索没准能摸到遗物。）</span><br>';
		} else {
			$clbpara['fishing']['caught_items'][] = array(
				'name' => '湿漉漉的许愿硬币袋', 'type' => 'Y', 'effect' => 1, 'quantity' => 1, 'attribute' => '',
			);
			$log .= '鱼钩在水底挂住了一团沉甸甸的布包，拽上来一看，是个 <span class="yellow">湿漉漉的许愿硬币袋</span>！<br>';
		}
		return;
	}

	if ($ev === 'mine') {
		$has_detect = $is_fishfolk || fishing_player_has_equip_sk($data, 'M') || fishing_player_has_equip_sk($data, 'm');
		if ($has_detect) {
			$clbpara['fishing']['caught_items'][] = array(
				'name' => '★深水感应水雷★', 'type' => 'TN', 'effect' => 900, 'quantity' => 1, 'attribute' => '',
			);
			if ($is_fishfolk) {
				$log .= '水底一枚感应水雷刚要合拢引信，你凭着鱼人敏锐的水流直觉一指卡死保险销，顺手把 <span class="yellow">★深水感应水雷★</span> 拆进了鱼篓里！<br>';
			} else {
				$log .= '提竿出水的一刹那，你敏锐地瞥见钩尖挂着一枚红灯狂闪的感应水雷！<br>你在引信合拢前稳稳卡住保险销，顺手把这枚 <span class="yellow">★深水感应水雷★</span> 揣进了鱼篓里——这波叫专业对口！<br>';
			}
		} else {
			$raw_dmg = mt_rand(120, 260);
			if (fishing_player_has_equip_sk($data, 'D')) {
				$raw_dmg = (int)ceil($raw_dmg * 0.5);
			}
			$dmg = max(0, min(max(0, (int)$hp - 1), $raw_dmg));
			$hp = max(1, (int)$hp - $raw_dmg);
			$log .= '“咔哒。”水底下传来一声清脆得令人心肺骤停的机械声。<br>';
			$log .= '轰——！！冲天水柱连人带竿把你掀翻在地，你受到了 <span class="red">' . $dmg . '</span> 点爆炸伤害，浑身湿透地咳出一口黑烟！谁这么缺德往池子里扔水雷啊？！<br>';
		}
		return;
	}

	if ($ev === 'bite') {
		$raw_dmg = mt_rand(30, 70);
		$dmg = max(0, min(max(0, (int)$hp - 1), $raw_dmg));
		$hp = max(1, (int)$hp - $raw_dmg);
		$wound_msg = '';
		if (mt_rand(1, 100) <= 15 && strpos((string)$inf, 'a') === false) {
			$inf .= 'a';
			$wound_msg = '手腕还被咬出了一道血口子，';
		}
		$prizes = array(
			array('『祝福宝石』', 'Y', 1, 1, 'Z'),
			array('『灵魂宝石』', 'Y', 1, 1, 'Z'),
			array('贤者之磨刀石', 'Y', 60, 1, ''),
			array('全恢复药剂', 'Ca', 1, 1, ''),
		);
		$p = $prizes[array_rand($prizes)];
		$clbpara['fishing']['caught_items'][] = array(
			'name' => $p[0], 'type' => $p[1], 'effect' => $p[2], 'quantity' => $p[3], 'attribute' => $p[4],
		);
		$log .= '一条满嘴利齿的怪鱼跃出水面，狠狠一口啃在你的手腕上（受到 <span class="red">' . $dmg . '</span> 点伤害）！<br>';
		$log .= '你吃痛一甩胳膊，' . $wound_msg . '怪鱼噗通落回水里逃走了，却在岸边吐出了一枚它吞在肚子里的 <span class="yellow">' . $p[0] . '</span>！<br>';
		return;
	}

	if ($ev === 'visitor') {
		if ($pgroup_i === 0 && ($pls_i === 4 || $pls_i === 32)) {
			$rage = min(255, (int)$rage + 50);
			if (isset($mss) && (int)$mss > 0) {
				$ss = (int)$mss;
			}
			$wp += 4; $wk += 4; $wg += 4; $wc += 4; $wd += 4; $wf += 4;
			$log .= '<span class="clan">液面映出一道不属于你的模糊倒影，低沉的耳语顺着鱼线直抵脑海……你的怒气激增了 50 点，歌魂充盈，全系熟练度提升了 4 点！</span><br>';
		} else {
			if (mt_rand(0, 1) === 0) {
				$gain = mt_rand(180, 450);
				$money += $gain;
				$log .= '一只路过水边喝水的野生电子生物被你的鱼线绊了个跟头，慌乱间丢下 <span class="yellow">' . $gain . '</span> 元零钱一溜烟跑没影了！<br>';
			} else {
				$drops = array(
					array('电池', 'BE', 2, 1, ''),
					array('磨刀石', 'Y', 5, 5, ''),
					array('钢钉', 'Y', 60, 1, ''),
				);
				$d = $drops[array_rand($drops)];
				$clbpara['fishing']['caught_items'][] = array(
					'name' => $d[0], 'type' => $d[1], 'effect' => $d[2], 'quantity' => $d[3], 'attribute' => $d[4],
				);
				$log .= '岸边草丛里窜过一道毛茸茸的影子，被你的鱼竿惊得丢下一件 <span class="yellow">' . $d[0] . '</span>，落进了你的鱼篓旁！<br>';
			}
		}
		return;
	}

	// randver 三随机数共鸣事件
	$rv1 = isset($clbpara['randver1']) ? (int)$clbpara['randver1'] : 64;
	$rv3 = isset($clbpara['randver3']) ? (int)$clbpara['randver3'] : 512;
	$roll = mt_rand(1, 128);
	if (abs($roll - $rv1) <= 24 || $rv3 > 800) {
		$jackpots = array(
			array('『波塞冬的生锈三叉戟』', 'WKP', 580, 60, 'nc'),
			array('『微缩核潜艇模型』', 'WDG', 720, 25, 'du'),
			array('『深海拖网机械臂』', 'DA', 320, 120, 'ZN'),
			array('［Ｄ６］', '🎲', 1, 1, ''),
		);
		$jp = $jackpots[array_rand($jackpots)];
		$clbpara['fishing']['caught_items'][] = array(
			'name' => $jp[0], 'type' => $jp[1], 'effect' => $jp[2], 'quantity' => $jp[3], 'attribute' => $jp[4],
		);
		$log .= '水面突然毫无征兆地卷起一道违背流体力学的漩涡！<br>';
		$log .= '你拼尽全力往上一拽——伴随着哗啦巨响，一件根本不该出现在鱼篓里的 <span class="yellow b">' . $jp[0] . '</span> 被你硬生生拔出了水面！<br>';
		$log .= '<span class="lime">请不要用鱼类学的常识来质疑幻境！</span><br>';
	} else {
		$clbpara['fishing']['caught_items'][] = array(
			'name' => '礼品盒', 'type' => 'p', 'effect' => 1, 'quantity' => 1, 'attribute' => '',
		);
		$log .= '水面咕嘟咕嘟冒出一串彩色气泡，一只裹着防水油布的 <span class="yellow">礼品盒</span> 顺着水流挂上了你的鱼钩！<br>';
	}
}

/**
 * 检查钓鱼状态，按周期结算渔获、混沌事件、静养加速与属性锻炼
 *
 * @param array &$data 玩家数据
 * @return void
 */
function check_fishing(&$data) {
	global $log, $now, $db, $tablepre;
	extract($data, EXTR_REFS);
	$clbpara = get_clbpara($clbpara);

	if (empty($clbpara['fishing'])) {
		return;
	}

	$cfg = fishing_cfg();
	$check_interval = max(1, (int)$cfg['fishing_check_interval']);
	$last_check_time = (int)$clbpara['fishing']['last_check_time'];
	$elapsed_time = $now - $last_check_time;

	if ($elapsed_time < $check_interval) {
		return;
	}

	$pgroup_i = isset($pgroup) ? (int)$pgroup : 0;
	$pls_i = (int)$pls;
	fishing_ensure_spot($clbpara, $pls_i, $pgroup_i);

	$raw_ticks = (int)floor($elapsed_time / $check_interval);
	$clbpara['fishing']['last_check_time'] = $last_check_time + ($raw_ticks * $check_interval);

	$max_cfg = (int)$cfg['fishing_max_checks'];
	$check_times = $max_cfg > 0 ? min($raw_ticks, $max_cfg, 120) : min($raw_ticks, 120);

	$is_water = fishing_is_water_spot($pls_i, $pgroup_i);
	$is_fishfolk = function_exists('race_is') && race_is($data, 4);
	$rod = fishing_rod_info($data);

	if (empty($clbpara['fishing']['rod_message_shown'])) {
		if ($rod['has_rod']) {
			$log .= '<span class="lime">你架起了装备中的' . $rod['name'] . '，咬钩率与稀有渔获感应大幅提高了！</span><br>';
		} elseif ($is_fishfolk) {
			$log .= '<span class="lime">凭着与生俱来的亲水本能，哪怕不用专业鱼竿，你也能清晰感知水下的动静！</span><br>';
		}
		$clbpara['fishing']['rod_message_shown'] = true;
	}

	$hour = (int)date('H', $now);
	if ($hour >= 5 && $hour < 11) {
		$time_period = 'morning';
	} elseif ($hour >= 11 && $hour < 17) {
		$time_period = 'noon';
	} elseif ($hour >= 17 && $hour < 22) {
		$time_period = 'evening';
	} else {
		$time_period = 'night';
	}

	$horizon_i = isset($horizon) ? (int)$horizon : 0;
	$seed_nums = 0;
	if ($horizon_i === 1 && isset($db)) {
		$res = $db->query("SELECT pid FROM {$tablepre}players WHERE type=92 AND pgroup={$pgroup_i} AND pls={$pls_i} AND hp>0");
		$seed_nums = (int)$db->num_rows($res);
	}

	$tier1 = (int)$cfg['fishing_spot_tier1'];
	$tier2 = (int)$cfg['fishing_spot_tier2'];
	$tier2_mult = (float)$cfg['fishing_spot_tier2_mult'];
	$depleted_mult = (float)$cfg['fishing_spot_depleted_mult'];
	$severe_bonus_sec = (int)$cfg['fishing_rest3_severe_bonus'];
	$severe_soothed_logged = false;
	$fireseed_chirped = false;

	global $weather;
	$wth_i = isset($weather) ? (int)$weather : 0;
	$eerie_wth = in_array($wth_i, array(4, 5, 6, 8, 9, 12, 13), true);

	for ($i = 0; $i < $check_times; $i++) {
		$spot_count = (int)$clbpara['fishing_spot']['count'];
		$is_depleted = false;
		if ($spot_count <= $tier1) {
			$spot_mult = 1.0;
		} elseif ($spot_count <= $tier2) {
			$spot_mult = $tier2_mult;
			if (empty($clbpara['fishing_spot']['warn_half'])) {
				$log .= '<span class="grey">这片水面渐渐安静下来，底下的鱼群似乎已经认出你的鱼钩了……</span><br>';
				$clbpara['fishing_spot']['warn_half'] = 1;
			}
		} else {
			$spot_mult = $depleted_mult;
			$is_depleted = true;
			if (empty($clbpara['fishing_spot']['warn_empty'])) {
				$log .= '<span class="yellow">半天连一个水泡都没有——这片水窝已经被你彻底钓空啦，收拾收拾换个地方碰运气吧！</span><br>';
				$clbpara['fishing_spot']['warn_empty'] = 1;
			}
		}

		// 1. 水下大动静判定（水窝枯竭后不再触发）
		if (!$is_depleted) {
			$chaos_base = (int)$cfg['fishing_chaos_chance'] + (($time_period === 'night' || $eerie_wth) ? 4 : 0);
			$chaos_chance = min(60, (int)round($chaos_base * $rod['chaos_mult'] * $spot_mult));
			if ($chaos_chance > 0 && mt_rand(1, 100) <= $chaos_chance) {
				fishing_trigger_chaos_event($data, $cfg, $is_fishfolk);
				$clbpara['fishing_spot']['count']++;
				if ((int)$state === 3 && $severe_bonus_sec > 0 && function_exists('severe_rest')) {
					severe_rest($data, $severe_bonus_sec);
					if (!$severe_soothed_logged) {
						$log .= '<span class="clan">垂钓的专注让你紧绷的神经渐渐舒缓，体内的沉疴与恶咒似乎消退得更快了一些。</span><br>';
						$severe_soothed_logged = true;
					}
				}
				continue;
			}
		}

		// 2. 常规咬钩率计算（区分旱地强钓、直钩与正常水域）
		if (!$is_water) {
			$empty_rate = $rod['straight_hook']
				? (int)$cfg['fishing_straight_hook_empty_rate']
				: (int)$cfg['fishing_dryland_empty_rate'];
			$catch_chance = max(1, (int)round(max(0, 100 - $empty_rate) * $spot_mult));
		} elseif ($rod['straight_hook']) {
			$empty_rate = (int)$cfg['fishing_straight_hook_empty_rate'];
			$catch_chance = max(1, (int)round(max(0, 100 - $empty_rate) * $spot_mult));
		} else {
			$base_rate = (int)$cfg['fishing_base_catch_rate']
				+ $rod['catch_add']
				+ ($is_fishfolk ? 10 : 0)
				+ ($spot_count === 0 ? (int)$cfg['fishing_first_catch_bonus'] : 0);
			$catch_chance = max(1, min(98, (int)round(min(100, $base_rate) * $spot_mult)));
		}

		if (mt_rand(1, 100) <= $catch_chance) {
			$hooks = 1;
			if ($rod['double_rate'] > 0 && mt_rand(1, 100) <= $rod['double_rate']) {
				$hooks = 2;
			}
			for ($h = 0; $h < $hooks; $h++) {
				$caught = fishing_draw_item($data, $cfg, $is_water, $rod, $is_fishfolk, $time_period, $seed_nums, $fireseed_chirped);
				$clbpara['fishing']['caught_items'][] = array(
					'name' => $caught['name'],
					'type' => $caught['type'],
					'effect' => $caught['effect'],
					'quantity' => $caught['quantity'],
					'attribute' => $caught['attribute'],
				);
				if (!empty($caught['is_spirit'])) {
					$log .= '在灵子视界的微光下，水面如半透明的琉璃般层层剥开。你提竿从记忆暗流中拽出了 <span class="lime">' . $caught['name'] . '</span>！<br>';
				} elseif ($rod['has_rod']) {
					$log .= '你熟练地操竿收线，用' . $rod['name'] . '钓上了一件 <span class="yellow">' . $caught['name'] . '</span>！<br>';
				} else {
					$log .= '浮漂猛地一沉，你顺势提线，钓上了一件 <span class="yellow">' . $caught['name'] . '</span>！<br>';
				}
			}
			$clbpara['fishing_spot']['count']++;
			if ((int)$state === 3 && $severe_bonus_sec > 0 && function_exists('severe_rest')) {
				severe_rest($data, $severe_bonus_sec);
				if (!$severe_soothed_logged) {
					$log .= '<span class="clan">浮漂规律的轻晃让你紧绷的神经渐渐舒缓下来，体内的沉疴与恶咒似乎也随着呼吸消退得更快了一些。</span><br>';
					$severe_soothed_logged = true;
				}
			}
		}

		// 3. 属性锻炼判定（水窝枯竭后停止）
		if (!$is_depleted) {
			$stat_chance = $rod['has_rod'] ? $rod['stat_rate'] : (int)$cfg['fishing_stat_chance'];
			// 《小黄》套装部件联动
			if (
				$rod['has_rod'] && strpos($rod['name'], '小黄的钓鱼竿') !== false &&
				((!empty($arhs) && strpos((string)$arh, '小黄的草帽') !== false) ||
				 (!empty($arfs) && strpos((string)$arf, '小黄的行军靴') !== false))
			) {
				$stat_chance = max($stat_chance, 45);
			}

			if (mt_rand(1, 100) <= $stat_chance) {
				$stat_type = mt_rand(1, 5);
				$stat_increase = 0;
				$stat_name = '';

				switch ($stat_type) {
					case 1:
						$stat_increase = mt_rand(2, 5);
						$att += $stat_increase;
						$stat_name = '基础攻击';
						break;
					case 2:
						$stat_increase = mt_rand(2, 5);
						$def += $stat_increase;
						$stat_name = '基础防御';
						break;
					case 3:
						$stat_increase = mt_rand(12, 25);
						$mhp += $stat_increase;
						$hp = min($mhp, $hp + $stat_increase);
						$stat_name = '生命上限';
						break;
					case 4:
						$stat_increase = mt_rand(12, 25);
						$msp += $stat_increase;
						$sp = min($msp, $sp + $stat_increase);
						$stat_name = '体力上限';
						break;
					case 5:
						$stat_increase = mt_rand(1, 2);
						$wp += $stat_increase;
						$wk += $stat_increase;
						$wg += $stat_increase;
						$wc += $stat_increase;
						$wd += $stat_increase;
						$wf += $stat_increase;
						$stat_name = '全系熟练度';
						break;
				}

				if (!isset($clbpara['fishing']['stat_increases'])) {
					$clbpara['fishing']['stat_increases'] = array();
				}
				$clbpara['fishing']['stat_increases'][] = array(
					'type' => $stat_name,
					'amount' => $stat_increase,
				);

				if ($rod['has_rod']) {
					$log .= '<span class="lime">操持' . $rod['name'] . '控线搏鱼的过程中，你的' . $stat_name . '提升了 ' . $stat_increase . ' 点！</span><br>';
				} else {
					$log .= '<span class="lime">水畔屏息凝神的调养让你神清气爽，你的' . $stat_name . '提升了 ' . $stat_increase . ' 点！</span><br>';
				}
			}
		}
	}
}

/**
 * 判断鱼篓内的两条物品记录是否可以直接叠加数量 itms
 */
function fishing_can_stack_basket_item($itmk, $itms) {
	if (!is_numeric($itms) || (int)$itms <= 0) return false;
	return (bool)preg_match('/^(HH|HS|HB|HR|HM|HT|PB|PH|PS|GB|GA|TN|X|BE|BR|B|C|M|V|p|ygo|Y)$/', (string)$itmk);
}

/**
 * 将新钓获列表合并进已有鱼篓数组（同名同属性且可堆叠的物品自动累加数量）
 */
function fishing_merge_basket_entries($existing, $caught_items) {
	if (!is_array($existing)) $existing = array();
	foreach ($caught_items as $item) {
		$entry = array(
			'itm' => (string)$item['name'],
			'itmk' => (string)$item['type'],
			'itme' => $item['effect'],
			'itms' => $item['quantity'],
			'itmsk' => (string)$item['attribute'],
			'itmpara' => isset($item['itmpara']) ? $item['itmpara'] : '',
		);
		$merged = false;
		if (fishing_can_stack_basket_item($entry['itmk'], $entry['itms'])) {
			foreach ($existing as $idx => $ex) {
				if (
					$ex['itm'] === $entry['itm'] &&
					$ex['itmk'] === $entry['itmk'] &&
					(string)$ex['itme'] === (string)$entry['itme'] &&
					(string)$ex['itmsk'] === (string)$entry['itmsk'] &&
					(string)($ex['itmpara'] ?? '') === (string)$entry['itmpara'] &&
					fishing_can_stack_basket_item($ex['itmk'], $ex['itms'])
				) {
					$existing[$idx]['itms'] = (int)$ex['itms'] + (int)$entry['itms'];
					$merged = true;
					break;
				}
			}
		}
		if (!$merged) {
			$existing[] = $entry;
		}
	}
	return array_values($existing);
}

/**
 * 创建或追加鱼篓子并将钓到的物品存入其中
 *
 * @param array &$data 玩家数据
 * @param array $caught_items 钓到的物品列表
 * @return void
 */
function create_fish_basket(&$data, $caught_items) {
	global $log, $db, $tablepre;
	extract($data, EXTR_REFS);

	$basket_index = -1;
	for ($i = 1; $i <= 6; $i++) {
		if (!empty(${'itms'.$i}) && ${'itm'.$i} === '鱼篓子' && in_array(${'itmk'.$i}, array('Z', 'DA'), true)) {
			$basket_index = $i;
			break;
		}
	}

	if ($basket_index > 0) {
		$basket_items = json_decode(${'itmpara'.$basket_index}, true);
		if (!is_array($basket_items)) $basket_items = array();
		$basket_items = fishing_merge_basket_entries($basket_items, $caught_items);

		${'itmk'.$basket_index} = 'Z';
		${'itmsk'.$basket_index} = 'Z';
		${'itme'.$basket_index} = count($basket_items);
		${'itms'.$basket_index} = count($basket_items);
		${'itmpara'.$basket_index} = json_encode($basket_items, JSON_UNESCAPED_UNICODE);

		$log .= '你将渔获统统归拢进了随身的<span class="yellow">鱼篓子</span>中（当前共 ' . count($basket_items) . ' 格）。<br>';
		return;
	}

	$basket_items = fishing_merge_basket_entries(array(), $caught_items);
	$encoded = json_encode($basket_items, JSON_UNESCAPED_UNICODE);
	$cnt = count($basket_items);

	// 优先直接放入背包空槽，省去多余的拾取点击；满包时落入待拾取槽 itm0，极端情况落脚下地图
	for ($i = 1; $i <= 6; $i++) {
		if (empty(${'itms'.$i})) {
			${'itm'.$i} = '鱼篓子';
			${'itmk'.$i} = 'Z';
			${'itme'.$i} = $cnt;
			${'itms'.$i} = $cnt;
			${'itmsk'.$i} = 'Z';
			${'itmpara'.$i} = $encoded;
			$log .= '你将钓到的物品装进了一个新的<span class="yellow">鱼篓子</span>，收进了背包。<br>';
			return;
		}
	}

	if (empty($itms0)) {
		$itm0 = '鱼篓子';
		$itmk0 = 'Z';
		$itme0 = $cnt;
		$itms0 = $cnt;
		$itmsk0 = 'Z';
		$itmpara0 = $encoded;
		$log .= '背包已满！你将渔获装进了<span class="yellow">鱼篓子</span>拿在手里，请腾出背包位置。<br>';
		return;
	}

	if (isset($db)) {
		$db->array_insert($tablepre . 'mapitem', array(
			'itm' => '鱼篓子', 'itmk' => 'Z', 'itme' => $cnt,
			'itms' => $cnt, 'itmsk' => 'Z', 'itmpara' => $encoded, 'pls' => (int)$pls,
		));
	}
	$log .= '背包与双手均已占满，装满渔获的<span class="yellow">鱼篓子</span>放在了你的脚边。<br>';
}

/**
 * 格式化鱼篓子单行物品显示文本（供模板直接输出，规避模板正则对复杂表达式的转义问题）
 */
function fish_basket_format_entry($item, $horizon = 0) {
	global $iteminfo;
	$itm = isset($item['itm']) ? (string)$item['itm'] : '';
	$itmk = isset($item['itmk']) ? (string)$item['itmk'] : '';
	$itme = isset($item['itme']) ? $item['itme'] : 0;
	$itms = isset($item['itms']) ? $item['itms'] : 0;
	$itmsk = isset($item['itmsk']) ? (string)$item['itmsk'] : '';
	$itmpara = isset($item['itmpara']) ? $item['itmpara'] : '';

	$name_html = function_exists('parse_nameinfo_desc')
		? parse_nameinfo_desc($itm, $horizon, '', '', $itmpara, $itmk)
		: htmlspecialchars($itm, ENT_QUOTES, 'UTF-8');
	if (function_exists('parse_kinfo_desc')) {
		$kind_html = parse_kinfo_desc($itmk, $itmsk);
	} else {
		$kind_html = isset($iteminfo[$itmk]) ? $iteminfo[$itmk] : htmlspecialchars($itmk, ENT_QUOTES, 'UTF-8');
	}
	$sk_html = (!empty($itmsk) && !is_numeric($itmsk) && function_exists('parse_skinfo_desc'))
		? parse_skinfo_desc($itmsk, $itmk, 1)
		: '';

	$out = '<span class="yellow">' . $name_html . '</span> / ' . $kind_html . ' / 效:' . $itme . ' / 耐:' . $itms;
	if ($sk_html !== '') {
		$out .= ' / ' . $sk_html;
	}
	return $out;
}

/**
 * 处理钓鱼状态下的命令
 *
 * @param string $command 命令
 * @param array &$data 玩家数据
 * @return void
 */
function fishing_command($command, &$data) {
	global $log;

	if ($command == 'back') {
		end_fishing($data);
	} elseif ($command == 'rest') {
		$log .= '你凝视着水面上的浮漂，继续垂钓……<br>';
		check_fishing($data);
	} else {
		$log .= '你正在专心钓鱼，请先收竿再执行其他行动！<br>';
	}
}
