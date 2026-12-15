<?php

if(!defined('IN_GAME')) {
	exit('Access Denied');
}

/**
 * 更新或清空指定背包槽位上的鱼篓子
 */
function fish_basket_write_slot(&$data, $basket_position, $remain_items) {
	global $log;
	if (empty($remain_items)) {
		$data['itm'.$basket_position] = '';
		$data['itmk'.$basket_position] = '';
		$data['itme'.$basket_position] = 0;
		$data['itms'.$basket_position] = 0;
		$data['itmsk'.$basket_position] = '';
		$data['itmpara'.$basket_position] = '';
		$log .= '鱼篓子已经空了，你随手将空篓丢弃。<br>';
	} else {
		$remain_items = array_values($remain_items);
		$cnt = count($remain_items);
		$data['itme'.$basket_position] = $cnt;
		$data['itms'.$basket_position] = $cnt;
		$data['itmpara'.$basket_position] = json_encode($remain_items, JSON_UNESCAPED_UNICODE);
		$log .= '鱼篓子中还留有 ' . $cnt . ' 格物品。<br>';
	}
}

/**
 * 统计鱼篓内可料理鱼鲜的份数
 */
function fish_basket_count_cookable($basket_items) {
	include_once GAME_ROOT.'./include/game/fishing.func.php';
	$portions = 0;
	if (!is_array($basket_items)) return 0;
	foreach ($basket_items as $bi) {
		if (!empty($bi['itm']) && fishing_is_cookable_fish($bi['itm'])) {
			$portions += (isset($bi['itms']) && is_numeric($bi['itms'])) ? max(1, (int)$bi['itms']) : 1;
		}
	}
	return $portions;
}

/**
 * 处理 nouveau 版本特殊物品（鱼篓子交互、新钓鱼功能奇物、技能书、核子核心等）
 *
 * @param int $itmn 物品在物品栏中的位置
 * @param array &$data 玩家数据
 * @return bool 是否成功处理
 */
function item_nouveau_booster1($itmn, &$data) {
	global $log, $mode, $cmd, $command, $nosta;
	extract($data, EXTR_REFS);

	// 1. 鱼篓子二级菜单操作（关闭 / 取出 / 烤鱼串 / 大排档炖汤）
	if (in_array($command, array('choose_fish', 'grill_fish', 'soup_fish', 'close_fish_basket'), true) && isset($clbpara['fish_basket'])) {
		if ($command === 'close_fish_basket') {
			unset($clbpara['fish_basket']);
			$mode = 'command';
			$cmd = '';
			return true;
		}

		$basket_position = (int)($clbpara['fish_basket']['position'] ?? 0);
		if (
			$basket_position < 1 || $basket_position > 6 ||
			${'itm'.$basket_position} !== '鱼篓子' ||
			!in_array(${'itmk'.$basket_position}, array('Z', 'DA'), true) ||
			empty(${'itms'.$basket_position})
		) {
			unset($clbpara['fish_basket']);
			$log .= '未找到对应的鱼篓子，请重新打开。<br>';
			$mode = 'command';
			$cmd = '';
			return true;
		}

		if (!empty($itms0)) {
			unset($clbpara['fish_basket']);
			$log .= '请先处理当前手头的待拾取物品，再操作鱼篓子。<br>';
			$mode = 'command';
			$cmd = '';
			return true;
		}

		// 始终以背包槽内真实 JSON 为准，防止会话缓存与实际物品脱节
		$basket_items = json_decode(${'itmpara'.$basket_position}, true);
		if (!is_array($basket_items) || empty($basket_items)) {
			unset($clbpara['fish_basket']);
			$log .= '这个鱼篓子已经是空的了！<br>';
			$mode = 'command';
			$cmd = '';
			return true;
		}

		if ($command === 'choose_fish') {
			$chosen_index = isset($_POST['choose']) ? intval($_POST['choose']) : -1;
			if ($chosen_index < 0 || !isset($basket_items[$chosen_index])) {
				$log .= '你没有选择任何物品，或者选择的物品不存在。<br>';
				$mode = 'command';
				$cmd = '';
				return true;
			}

			$chosen_item = $basket_items[$chosen_index];
			$itm0 = $chosen_item['itm'];
			$itmk0 = $chosen_item['itmk'];
			$itme0 = $chosen_item['itme'];
			$itms0 = $chosen_item['itms'];
			$itmsk0 = $chosen_item['itmsk'];
			$itmpara0 = isset($chosen_item['itmpara']) ? $chosen_item['itmpara'] : '';

			unset($basket_items[$chosen_index]);
			$log .= '你从鱼篓子中取出了<span class="yellow">' . $itm0 . '</span>。<br>';
			fish_basket_write_slot($data, $basket_position, $basket_items);
			unset($clbpara['fish_basket']);

			include_once GAME_ROOT.'./include/game/itemmain.func.php';
			$mode = 'command';
			$cmd = '';
			itemget($data);
			return true;
		}

		include_once GAME_ROOT.'./include/game/fishing.func.php';
		$cook_fish = array();
		$remain_items = array();
		$total_portions = 0;
		$e_sum = 0;
		$has_blowfish = false;

		foreach ($basket_items as $bi) {
			if (!empty($bi['itm']) && fishing_is_cookable_fish($bi['itm'])) {
				$cook_fish[] = $bi;
				$qty = (isset($bi['itms']) && is_numeric($bi['itms'])) ? max(1, (int)$bi['itms']) : 1;
				$total_portions += $qty;
				$e_sum += max(1, (int)$bi['itme']) * $qty;
				if (strpos((string)$bi['itmk'], 'P') === 0 || $bi['itm'] === '未处理的虎河豚') {
					$has_blowfish = true;
				}
			} else {
				$remain_items[] = $bi;
			}
		}

		if ($command === 'grill_fish') {
			if ($total_portions < 2) {
				$log .= '<span class="yellow">鱼篓里的鲜鱼不足两份，还串不起一串像样的烤鱼！</span><br>';
				unset($clbpara['fish_basket']);
				$mode = 'command';
				$cmd = '';
				return true;
			}

			$bites = min(5, max(2, (int)ceil($total_portions / 2)));
			$bite_eff = min(2000, max(1, (int)ceil($e_sum * 1.25 / $bites)));

			if ($has_blowfish && (int)$club === 8) {
				// 黑衣组织专属剔毒并提炼毒药回篓
				$itm0 = '热腾腾的炭烤鱼串';
				$itmk0 = 'HB';
				$itme0 = $bite_eff;
				$itms0 = $bites;
				$itmsk0 = '';
				$itmpara0 = '';
				$remain_items = fishing_merge_basket_entries($remain_items, array(
					array('name' => '毒药', 'type' => 'Y', 'effect' => 1, 'quantity' => 1, 'attribute' => ''),
				));
				$log .= '你挑出篓里的虎河豚，手起刀落精准剔下剧毒内脏装进小瓶留在了鱼篓里，再把雪白无毒的鱼肉与其余鲜鱼一同架火慢烤。<br>';
				$log .= '制成了无毒的 <span class="yellow">热腾腾的炭烤鱼串</span>，并顺手提炼出了一份 <span class="purple">毒药</span>！<br>';
			} elseif ($has_blowfish) {
				$itm0 = '香气扑鼻但可疑的烤鱼串';
				$itmk0 = 'PB';
				$itme0 = $bite_eff;
				$itms0 = $bites;
				$itmsk0 = '';
				$itmpara0 = '';
				$log .= '你把篓里的鱼一股脑串起来烤得滋滋冒油……等等，刚才里面是不是混进去了一条圆滚滚的虎河豚？<br>';
				$log .= '算了，烤熟了应该……大概……也许没毒吧？制成了 <span class="purple">香气扑鼻但可疑的烤鱼串</span>！<br>';
			} else {
				$itm0 = '热腾腾的炭烤鱼串';
				$itmk0 = 'HB';
				$itme0 = $bite_eff;
				$itms0 = $bites;
				$itmsk0 = '';
				$itmpara0 = '';
				$log .= '你生起小火将篓里的 ' . $total_portions . ' 份水产串成一排烤得外焦里嫩，油脂香气扑鼻！制成了 <span class="yellow">热腾腾的炭烤鱼串</span>！<br>';
			}

			fish_basket_write_slot($data, $basket_position, $remain_items);
			unset($clbpara['fish_basket']);

			include_once GAME_ROOT.'./include/game/itemmain.func.php';
			$mode = 'command';
			$cmd = '';
			itemget($data);
			return true;
		}

		if ($command === 'soup_fish') {
			$pgroup_i = isset($pgroup) ? (int)$pgroup : 0;
			if ($pgroup_i !== 0 || (int)$pls !== 34 || !function_exists('ending_routes_enabled') || !ending_routes_enabled()) {
				$log .= '<span class="yellow">这里看不到动物大排档的灶火，没法请人帮忙炖汤。</span><br>';
				unset($clbpara['fish_basket']);
				$mode = 'command';
				$cmd = '';
				return true;
			}
			if ($total_portions < 1) {
				$log .= '<span class="yellow">鱼篓里连一条能下锅的鱼鲜都没有！</span><br>';
				unset($clbpara['fish_basket']);
				$mode = 'command';
				$cmd = '';
				return true;
			}

			$bowl_eff = min(3000, max(450, (int)ceil(($e_sum * 1.6 + 300) / 3)));
			$itm0 = '『大排档秘制鲜鱼浓汤』';
			$itmk0 = 'HB';
			$itme0 = $bowl_eff;
			$itms0 = 3;
			$itmsk0 = 'Z';
			$itmpara0 = '';

			$cfg = fishing_cfg();
			if (!empty($cfg['fishing_stall_lines'])) {
				$log .= '<span class="lime">' . $cfg['fishing_stall_lines'][array_rand($cfg['fishing_stall_lines'])] . '</span><br>';
			}

			// 当场喝一口热汤暖身福利：解除普通冻伤/中毒/麻痹，恢复 50 歌魂
			$cleared = array();
			global $exdmginf;
			foreach (array('i', 'p', 'e') as $c_inf) {
				if (strpos((string)$inf, $c_inf) !== false) {
					$inf = str_replace($c_inf, '', (string)$inf);
					$cleared[] = isset($exdmginf[$c_inf]) ? $exdmginf[$c_inf] : $c_inf;
				}
			}
			if (isset($mss) && (int)$mss > 0) {
				$ss = min((int)$mss, (int)$ss + 50);
			}
			$warm_msg = '扑面的鲜香热气让你浑身暖洋洋的';
			if (!empty($cleared)) {
				$warm_msg .= '，身上的' . implode('、', $cleared) . '状态一扫而空';
			}
			if (isset($mss) && (int)$mss > 0) {
				$warm_msg .= '，歌魂也恢复了 50 点';
			}
			$log .= '<span class="clan">' . $warm_msg . '！</span><br>';

			fish_basket_write_slot($data, $basket_position, $remain_items);
			unset($clbpara['fish_basket']);

			include_once GAME_ROOT.'./include/game/itemmain.func.php';
			$mode = 'command';
			$cmd = '';
			itemget($data);
			return true;
		}
	}

	if (!is_numeric($itmn) || (int)$itmn < 0 || (int)$itmn > 6) {
		return false;
	}

	$itm = ${'itm' . $itmn};
	$itmk = ${'itmk' . $itmn};
	$itme = ${'itme' . $itmn};
	$itms = ${'itms' . $itmn};
	$itmsk = ${'itmsk' . $itmn};
	$itmpara = ${'itmpara' . $itmn};

	// 2. 打开鱼篓子
	if ($itm == '鱼篓子' && in_array($itmk, array('Z', 'DA'), true)) {
		if ((int)$itmn === 0) {
			unset($clbpara['fish_basket']);
			$log .= '请先拾取鱼篓子。背包已满时，请与包内道具置换，再从背包里打开鱼篓子。<br>';
			$mode = 'command';
			$cmd = '';
			return true;
		}
		$basket_items = json_decode($itmpara, true);
		if (!$basket_items || empty($basket_items)) {
			$log .= '这个鱼篓子是空的！<br>';
			return true;
		}

		$pgroup_i = isset($pgroup) ? (int)$pgroup : 0;
		$cookable_portions = fish_basket_count_cookable($basket_items);
		$can_stall_soup = ($cookable_portions >= 1 && $pgroup_i === 0 && (int)$pls === 34 && function_exists('ending_routes_enabled') && ending_routes_enabled());

		$mode = 'fish_basket';
		$cmd = '';
		$clbpara['fish_basket'] = array(
			'position' => (int)$itmn,
			'items' => array_values($basket_items),
			'cookable_portions' => $cookable_portions,
			'can_stall_soup' => $can_stall_soup ? 1 : 0,
		);
		return true;
	}

	// 3. 钓鱼新功能奇物（许愿硬币袋 / 清冽的河水瓶 / 防水急救包）
	if ($itmk == 'Y' && $itm == '湿漉漉的许愿硬币袋') {
		$rv2 = isset($clbpara['randver2']) ? (int)$clbpara['randver2'] : 128;
		if ($rv2 > 200 && mt_rand(1, 100) <= 50) {
			$gain = 1200;
			$log .= '<span class="lime">硬币袋底下居然压着几枚罕见的纪念金币！</span><br>';
		} else {
			$gain = mt_rand(250, 750);
		}
		$money += $gain;
		$rp += 18;
		$log .= '你抖开<span class="yellow">湿漉漉的许愿硬币袋</span>，哗啦啦倒出了 <span class="yellow">' . $gain . '</span> 元硬币！<br>';
		$log .= '<span class="grey">你心安理得地把池底别人的愿望揣进了兜里，总觉得背后凉飕飕的……</span><br>';

		if (${'itms'.$itmn} !== $nosta) {
			${'itms'.$itmn}--;
			if (${'itms'.$itmn} <= 0) {
				${'itm'.$itmn} = ${'itmk'.$itmn} = ${'itmsk'.$itmn} = ${'itmpara'.$itmn} = '';
				${'itme'.$itmn} = ${'itms'.$itmn} = 0;
			}
		}
		return true;
	}

	if ($itmk == 'Y' && $itm == '清冽的河水瓶') {
		$oldsp = $sp;
		$addsp = max(0, min($msp - $sp, 300));
		if (function_exists('severe_heal_ratio')) $addsp = (int)floor($addsp * severe_heal_ratio($data));
		$sp += $addsp;
		if (function_exists('erc_cap_sp')) {
			erc_cap_sp($data);
			$addsp = max(0, $sp - $oldsp);
		}
		$rploss = mt_rand(40, 100);
		$rp = max(0, (int)$rp - $rploss);
		$log .= '你将<span class="yellow">清冽的河水瓶</span>一饮而尽，恢复了 <span class="yellow">' . $addsp . '</span> 点体力，心头郁结的晦气也随之涤荡一空！<br>';

		if (${'itms'.$itmn} !== $nosta) {
			${'itms'.$itmn}--;
			if (${'itms'.$itmn} <= 0) {
				${'itm'.$itmn} = ${'itmk'.$itmn} = ${'itmsk'.$itmn} = ${'itmpara'.$itmn} = '';
				${'itme'.$itmn} = ${'itms'.$itmn} = 0;
			}
		}
		return true;
	}

	if ($itmk == 'Y' && $itm == '防水急救包') {
		$has_internal = function_exists('severe_has') && (severe_has($data, 'bleeding') || severe_has($data, 'rupture'));
		$need_hp = empty($clbpara['kimi_no_hp']) && ($hp < $mhp);
		if (!$has_internal && !$need_hp) {
			$log .= '你目前既无重度内伤，生命值也无需急救。<br>';
			return true;
		}
		if ($has_internal && function_exists('severe_cure')) {
			severe_cure($data, array('bleeding', 'rupture'));
			$log .= '<span class="lime">急救包内的止血凝胶与强效凝血剂迅速封住了你体内的重度创伤！</span><br>';
			if (function_exists('daily_bingo_event')) daily_bingo_event($data, 702);
		}
		$addhp = 0;
		if (empty($clbpara['kimi_no_hp']) && $hp < $mhp) {
			$addhp = max(0, min($mhp - $hp, 800));
			if (function_exists('severe_heal_ratio')) $addhp = (int)floor($addhp * severe_heal_ratio($data));
			$hp += $addhp;
			if ($addhp > 0 && isset($clbpara['tl_oncemore_used'])) {
				unset($clbpara['tl_oncemore_used']);
				$log .= "<span class='yellow'>「起迹」技能恢复了效果！</span><br>";
			}
		}
		$log .= '你拆开<span class="yellow">防水急救包</span>紧急处理伤势，恢复了 <span class="yellow">' . $addhp . '</span> 点生命。<br>';

		if (${'itms'.$itmn} !== $nosta) {
			${'itms'.$itmn}--;
			if (${'itms'.$itmn} <= 0) {
				${'itm'.$itmn} = ${'itmk'.$itmn} = ${'itmsk'.$itmn} = ${'itmpara'.$itmn} = '';
				${'itme'.$itmn} = ${'itms'.$itmn} = 0;
			}
		}
		return true;
	}

	// 4. 处理技能书物品
	if ($itmk == 'VS') {
		// 现实逃避论 ～风中残烛之卷：获得奇机技能
		if ($itm == '现实逃避论～风中残烛之卷' && $itmsk == 'tl_2ndchance') {
			global $cskills, $now;
			$flag = getclubskill('tl_2ndchance', $clbpara);
			if ($flag) {
				$log .= "你仔细阅读了<span class='red'>{$itm}</span>，书中详细描述了在危机时刻如何保持最后一丝生机的秘诀。<br>";
				$log .= "哇！没想到这本书里竟然介绍了<span class='yellow'>「{$cskills['tl_2ndchance']['name']}」</span>的原理！<br>";
				$log .= "获得了技能<span class='yellow'>「{$cskills['tl_2ndchance']['name']}」</span>！<br>";
				$log .= "你心满意足地把<span class='red'>{$itm}</span>吃进了肚里。<br>";
			} else {
				$log .= "什么嘛！原来里面都是些你看过的东西了，你没有从书中学到任何新东西。<br>";
				$log .= "你一怒之下把这本破书撕了个稀巴烂！<br>";
			}

			${'itm'.$itmn} = '';
			${'itmk'.$itmn} = '';
			${'itmsk'.$itmn} = '';
			${'itme'.$itmn} = 0;
			${'itms'.$itmn} = 0;
			${'itmpara'.$itmn} = '';
			return true;
		}

		// 现实逃避论 ～一转攻势之卷：获得起迹技能
		if ($itm == '现实逃避论～一转攻势之卷' && $itmsk == 'tl_oncemore') {
			global $cskills, $now;
			$flag = getclubskill('tl_oncemore', $clbpara);
			if ($flag) {
				$log .= "你仔细阅读了<span class='red'>{$itm}</span>，书中详细描述了如何在生死一线之际转危为安的秘诀。<br>";
				$log .= "哇！没想到这本书里竟然介绍了<span class='yellow'>「{$cskills['tl_oncemore']['name']}」</span>的原理！<br>";
				$log .= "获得了技能<span class='yellow'>「{$cskills['tl_oncemore']['name']}」</span>！<br>";
				$log .= "你心满意足地把<span class='red'>{$itm}</span>吃进了肚里。<br>";
			} else {
				$log .= "什么嘛！原来里面都是些你看过的东西了，你没有从书中学到任何新东西。<br>";
				$log .= "你一怒之下把这本破书撕了个稀巴烂！<br>";
			}

			${'itm'.$itmn} = '';
			${'itmk'.$itmn} = '';
			${'itmsk'.$itmn} = '';
			${'itme'.$itmn} = 0;
			${'itms'.$itmn} = 0;
			${'itmpara'.$itmn} = '';
			return true;
		}

		// 现实逃避论 ～全卷：同时获得奇机和起迹技能
		if ($itm == '现实逃避论～全卷' ) {
			global $cskills, $now;
			$flag1 = getclubskill('tl_2ndchance', $clbpara);
			$flag2 = getclubskill('tl_oncemore', $clbpara);

			if ($flag1 || $flag2) {
				$log .= "你仔细阅读了<span class='red'>{$itm}</span>，这是一本完整的生存指南，详细描述了如何在绝境中求生的各种技巧。<br>";

				if ($flag1) {
					$log .= "哇！没想到这本书里竟然介绍了<span class='yellow'>「{$cskills['tl_2ndchance']['name']}」</span>的原理！<br>";
					$log .= "获得了技能<span class='yellow'>「{$cskills['tl_2ndchance']['name']}」</span>！<br>";
				}

				if ($flag2) {
					$log .= "哇！没想到这本书里竟然还介绍了<span class='yellow'>「{$cskills['tl_oncemore']['name']}」</span>的原理！<br>";
					$log .= "获得了技能<span class='yellow'>「{$cskills['tl_oncemore']['name']}」</span>！<br>";
				}

				$log .= "你心满意足地把<span class='red'>{$itm}</span>吃进了肚里。<br>";
			} else {
				$log .= "什么嘛！原来里面都是些你看过的东西了，你没有从书中学到任何新东西。<br>";
				$log .= "你一怒之下把这本破书撕了个稀巴烂！<br>";
			}

			${'itm'.$itmn} = '';
			${'itmk'.$itmn} = '';
			${'itmsk'.$itmn} = '';
			${'itme'.$itmn} = 0;
			${'itms'.$itmn} = 0;
			${'itmpara'.$itmn} = '';
			return true;
		}
	}

	// 5. 核子核心武器改造物品
	if ($itm == '☢核子核心☢' && $itmk == 'Y') {
		if (empty($wep) || $weps == 0) {
			$log .= "你必须装备武器才能使用<span class='red'>{$itm}</span>。<br>";
			return true;
		}

		$weapon_para = get_itmpara($weppara);
		if (!empty($weapon_para['isNuclearWeapon'])) {
			$log .= "你的<span class='yellow'>{$wep}</span>已经是核武器了，不需要再次改造。<br>";
			return true;
		}

		$weapon_para['isNuclearWeapon'] = 1;
		$weppara = $weapon_para;

		if (strpos($wep, '☢') === false) {
			$wep = "☢" . $wep;
		}

		$log .= "你将<span class='red'>{$itm}</span>安装到了你的武器上。<br>";
		$log .= "你的武器变成了<span class='yellow'>{$wep}</span>！现在它可以对战斗区域内的所有人造成伤害了。<br>";

		${'itm'.$itmn} = '';
		${'itmk'.$itmn} = '';
		${'itmsk'.$itmn} = '';
		${'itme'.$itmn} = 0;
		${'itms'.$itmn} = 0;
		${'itmpara'.$itmn} = '';
		return true;
	}

	return false;
}
