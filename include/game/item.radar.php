<?php

if (! defined ( 'IN_GAME' )) {
	exit ( 'Access Denied' );
}

require_once GAME_ROOT.'./include/game/title_search.func.php';

function item_radar_spend(&$data,&$charge)
{
	global $log;
	$charge--;
	if(($data['clbpara']['tr_48'] ?? 0) < 3 && title_reward_has($data,48)) {
		$data['clbpara']['tr_48'] = ($data['clbpara']['tr_48'] ?? 0)+1;
		$charge++;
		$log .= '「知人和」补回了1点电力。<br>';
	}
}

// Handle old radar items
function item_radar_old($itmn, &$data) {
	global $log;
	extract($data, EXTR_REFS);
	
	$itm = & ${'itm' . $itmn};
	$itmk = & ${'itmk' . $itmn};
	$itme = & ${'itme' . $itmn};
	$itms = & ${'itms' . $itmn};
	$itmsk = & ${'itmsk' . $itmn};
	
	//$log.= $itm .'已经废弃，请联系管理员。';
	if ($itme > 0) {
		$log .= "使用了<span class=\"red\">$itm</span>。<br>";
		include_once GAME_ROOT . './include/game/item2.func.php';
		if(newradar($itmsk) && in_array($itm,Array('生命探测器','广域生命探测器'),true)
			&& function_exists('daily_bingo_event')) daily_bingo_event($data,701);
		if(!title_search_window($data,87)) item_radar_spend($data,$itme);
		if ($itme <= 0) {
			$log .= $itm . '的电力用光了，请使用电池充电。<br>';
		}
	} else {
		$itme = 0;
		$log .= $itm . '没有电了，请先充电。<br>';
	}
}

// Handle new radar items
function item_radar_new($itmn, &$data) {
	global $log;
	extract($data, EXTR_REFS);
	
	$itm = & ${'itm' . $itmn};
	$itmk = & ${'itmk' . $itmn};
	$itme = & ${'itme' . $itmn};
	$itms = & ${'itms' . $itmn};
	$itmsk = & ${'itmsk' . $itmn};
	
	if ($itme > 0) {
		$log .= "使用了<span class=\"red\">$itm</span>。<br>";
		include_once GAME_ROOT . './include/game/item2.func.php';
		if(newradar($itmsk) && in_array($itm,Array('生命探测器','广域生命探测器'),true)
			&& function_exists('daily_bingo_event')) daily_bingo_event($data,701);
		if(title_search_window($data,87)) return;
		if($club == 7){
			$e_dice = rand(0,1);
			if($e_dice == 1){
				$log .= "消耗了<span class=\"yellow\">$itm</span>的电力。<br>";
				item_radar_spend($data,$itme);
			}else{
				$log .= "由于操作迅速，<span class=\"yellow\">$itm</span>的电力没有消耗。<br>";
			}
		}else{
			$log .= "消耗了<span class=\"yellow\">$itm</span>的电力。<br>";
			item_radar_spend($data,$itme);
		}
		if ($itme <= 0) {
			$log .= $itm . '的电力用光了，请使用电池充电。<br>';
		}
	} else {
		$itme = 0;
		$log .= $itm . '没有电了，请先充电。<br>';
	}
}

// Handle battery items
function item_battery($itmn, &$data) {
	global $log, $elec_cap;
	extract($data, EXTR_REFS);
	
	$itm = & ${'itm' . $itmn};
	$itmk = & ${'itmk' . $itmn};
	$itme = & ${'itme' . $itmn};
	$itms = & ${'itms' . $itmn};
	$itmsk = & ${'itmsk' . $itmn};
	
	$flag = false;
	$bat_kind = substr($itmk,1,1);
	for($i = 1; $i <= 6; $i ++) {
		//global ${'itm' . $i}, ${'itmk' . $i}, ${'itme' . $i}, ${'itms' . $i};
		if (${'itmk' . $i} == 'E'.$bat_kind && ${'itms' . $i}) {
			if(${'itme' . $i} >= $elec_cap){
				$log .= "包裹{$i}里的<span class=\"yellow\">{${'itm'.$i}}</span>已经充满电了。<br>";
			}else{
				${'itme' . $i} += $itme;
				if(${'itme' . $i} > $elec_cap){${'itme' . $i} = $elec_cap;}
				$itms --;
				$flag = true;
				if($itme > 0 && function_exists('daily_bingo_event')) daily_bingo_event($data,706);
				$log .= "为包裹{$i}里的<span class=\"yellow\">{${'itm'.$i}}</span>充了电。";
				break;
			}				
		}
	}
	if (! $flag) {
		$log .= '你没有需要充电的物品。<br>';
	}
	if ($itms <= 0 && $itm) {
		$log .= "<span class=\"red\">$itm</span>用光了。<br>";
		$itm = $itmk = $itmsk = '';
		$itme = $itms = 0;
	}
}
