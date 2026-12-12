<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 仅入场实际学到的头衔技能生效。分体、NPC 与关闭奖励的房间不能只凭编号触发。
function title_reward_has($p,$id)
{
	global $current_ruleset_config;
	if((int)($p['nick'] ?? 0) !== $id || !empty($p['type']) || ($current_ruleset_config['title_system'] ?? 2) < 2) return false;
	$c = $p['clbpara'] ?? Array();
	if(!is_array($c)) $c = get_clbpara($c);
	return in_array('tl_reward_'.$id,$c['skill'] ?? Array(),true);
}

function title_reward_mastery(&$p,$amount)
{
	foreach(Array('wp','wk','wg','wc','wd','wf') as $key) $p[$key] = ($p[$key] ?? 0) + $amount;
}

function title_reward_give(&$p,$item)
{
	foreach(Array(1,2,3,4,5,6,0) as $i) {
		if(!empty($p['itms'.$i])) continue;
		list($p['itm'.$i],$p['itmk'.$i],$p['itme'.$i],$p['itms'.$i],$p['itmsk'.$i]) = $item;
		$p['itmpara'.$i] = $item[5] ?? '';
		return true;
	}
	return false;
}

function title_reward_keep_box(&$p,$box,&$depot)
{
	for($i=5;$i>=1;$i--) {
		if(!empty($p['itms'.$i])) continue;
		wheelchair_set_item($p,'itm'.$i,$box);
		return true;
	}
	$box['itmpara'] = Array('wheelchair_free_depot'=>1);
	$depot[] = $box;
	return false;
}

function title_reward_half_hp(&$p,$before)
{
	global $log;
	if(!title_reward_has($p,73) || !empty($p['clbpara']['tr_73']) || $p['hp'] <= 0
		|| $before * 2 <= $p['mhp'] || $p['hp'] * 2 > $p['mhp']) return;
	$p['clbpara']['tr_73'] = 1;
	$p['inf'] = str_replace(Array('i','e','w'),'', $p['inf']);
	title_reward_mastery($p,80);
	$log .= '<span class="lime">'.($p['nm'] ?? '你').'进入第二形态！解除了冻结、麻痹和混乱，全系熟练度提高了80点。</span><br>';
}

function title_reward_duel(&$p)
{
	global $gamestate,$log;
	if($gamestate != 50 || !empty($p['clbpara']['tr_80']) || $p['hp'] <= 0) return;
	if(title_reward_has($p,79)) $gain = 40;
	elseif(title_reward_has($p,80)) $gain = 60;
	else return;
	$p['clbpara']['tr_80'] = 1;
	$p['sp'] = $p['msp'];
	$p['rage'] = min(255,$p['rage']+$gain);
	$log .= '<span class="lime">死斗开始！体力恢复至全满，怒气增加'.$gain.'点。</span><br>';
}

function title_reward_daily(&$p,$count)
{
	global $log;
	if(($p['hp'] ?? 0) <= 0 || $count <= 0) return;
	if(title_reward_has($p,118) && empty($p['clbpara']['tr_118'])) {
		$p['clbpara']['tr_118'] = 1;
		$p['sp'] = $p['msp'];
		$p['exp'] += 100;
		$log .= '「每日练习」完成！体力回满，获得100点经验。<br>';
	} elseif(title_reward_has($p,119)) {
		$done = $p['clbpara']['tr_119'] ?? 0;
		$gain = min(3-$done,$count);
		if($gain <= 0) return;
		$p['clbpara']['tr_119'] = $done + $gain;
		$p['sp'] = $p['msp'];
		title_reward_mastery($p,30*$gain);
		$log .= '「常驻进程」完成'.$gain.'项挑战！体力回满，全系熟练度提高了'.(30*$gain).'点。<br>';
	}
}

// 就地取材和更衣室共用本房的普通地图投放表。按原名、种类查，不认改名或同名的其他物品。
function title_reward_map_items()
{
	global $gamecfg;
	static $items;
	if(!isset($items)) {
		$items = Array();
		foreach(openfile(config('mapitem',$gamecfg)) as $line) {
			$r = explode(',',trim($line));
			if(count($r)<8 || !is_numeric($r[0]) || !is_numeric($r[1])) continue;
			$items[$r[3]][$r[4]] = array_slice($r,3,5);
		}
	}
	return $items;
}

function title_reward_weapon(&$p)
{
	global $nosta,$log;
	if(!title_reward_has($p,115) || !empty($p['clbpara']['achvars']['immix']) || !empty($p['clbpara']['achvars']['team'])
		|| empty($p['weps']) || $p['wepk'] === 'WN') return;
	$used = $p['clbpara']['tr_115'] ?? Array();
	if(count($used) >= 3 || in_array($p['wep'],$used,true)) return;
	if(!isset(title_reward_map_items()[$p['wep']][$p['wepk']])) return;
	$p['clbpara']['tr_115'][] = $p['wep'];
	$p['wepe'] += 60;
	if($p['weps'] !== $nosta) $p['weps'] += 30;
	$log .= '「就地取材」武器效果提高60点'.($p['weps'] === $nosta ? '' : '，耐久增加30点').'。<br>';
}

// 窗口与提交共用同一份可选项。补件只认当前装备，删除只认背包。
function title_reward_choices($p)
{
	$id = (int)($p['nick'] ?? 0);
	if(!in_array($id,Array(46,85,112),true) || !title_reward_has($p,$id) || !empty($p['clbpara']['tr_'.$id])) return Array();
	$choices = Array();
	if($id === 85) {
		for($i=1;$i<=6;$i++) {
			if(empty($p['itms'.$i]) || empty($p['itmk'.$i]) || in_array($p['itmk'.$i],Array('XX','XY','WN','DN'),true)
				|| strpos($p['itmsk'.$i],'V') !== false || fcg_phantom($p['itmpara'.$i] ?? '')) continue;
			$choices['erase_'.$i] = Array('删除'.$i.'格·'.$p['itm'.$i],$i);
		}
	} elseif($id === 46) {
		$cards = title_element_cards();
		for($i=1;$i<=6;$i++) {
			if(empty($p['itms'.$i]) || $p['itmk'.$i] !== 'WF') continue;
			foreach($cards as $k => $card) if($p['itm'.$i] === $card[0]) unset($cards[$k]);
		}
		if(count($cards) === 1) {
			$card = reset($cards);
			$choices['card_'.key($cards)] = Array('补齐'.$card[0],$card);
		}
	} else {
		require_once GAME_ROOT.'./include/game/setitems.func.php';
		include config('setitems',1);
		$counts = set_item_counts($p,$set_items);
		foreach(Array('proto','nurse','paper') as $sid) {
			if(!isset($set_items_info[$sid]) || ($counts[$sid] ?? 0) != $set_items_info[$sid]['active'][1]-1) continue;
			$map = title_reward_map_items();
			foreach($set_items as $slot => $names) {
				$parts = array_keys($names,$sid,true);
				if(!$parts || (!empty($p[$slot.'s']) && in_array($p[$slot],$parts,true))) continue;
				foreach($parts as $index => $name) {
					if(empty($map[$name])) continue;
					$item = reset($map[$name]);
					$item[3] = 1;
					$choices[$sid.'_'.$slot.'_'.$index] = Array('补齐'.$name,$item);
				}
			}
		}
	}
	return $choices;
}

function title_reward_use(&$p,$key,$turn)
{
	global $log;
	if($p['hp'] <= 0 || (!empty($p['action']) && !in_array($p['action'],Array('corpse','pacorpse','focus'),true))) {
		$log .= '请先处理当前遭遇。<br>';
		return;
	}
	$choices = title_reward_choices($p);
	if(!isset($choices[$key],$p['cmdnum']) || !is_scalar($turn) || (string)$turn !== (string)$p['cmdnum']) {
		$log .= '当前无法使用这项头衔技能，请重新查看技能窗口。<br>';
		return;
	}
	$id = (int)$p['nick'];
	$item = $choices[$key][1];
	if($id === 85) {
		require_once GAME_ROOT.'./include/game/itemmain.func.php';
		itemdrop('itm'.$item,$p,true);
		if(!empty($p['itms'.$item])) return;
		$p['sp'] = min($p['msp'],$p['sp']+28);
		$log .= '纸上还剩一个名字。体力恢复了28点。<br>';
	} elseif(title_reward_give($p,$item)) {
		$log .= '补齐了<span class="lime">'.$item[0].'</span>。<br>';
	} else {
		$log .= '背包已满，请先腾出一格再领取。<br>';
		return;
	}
	$p['clbpara']['tr_'.$id] = 1;
}
