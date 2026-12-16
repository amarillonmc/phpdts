<?php

if (! defined ( 'IN_GAME' )) {
	exit ( 'Access Denied' );
}
include_once GAME_ROOT.'./include/game/club25.func.php';
include_once GAME_ROOT.'./include/game/itemmain.func.php';

// Handle poison items
function item_poison($itmn, &$data) {
	global $log, $nosta, $db, $tablepre, $now;
	extract($data, EXTR_REFS);

	$itm = & ${'itm' . $itmn};
	$itmk = & ${'itmk' . $itmn};
	$itme = & ${'itme' . $itmn};
	$itms = & ${'itms' . $itmn};
	$itmsk = & ${'itmsk' . $itmn};
	$itmpara = & ${'itmpara' . $itmn};
	if(!club25_item_hide($itmn,$data)) return;

	# 「贝爷」头衔效果：食用有毒补给时有一定概率不产生伤害并正常恢复
	if (isset($nick) && $nick == 22 && diceroll(99) < 75) {
		$log .= "<span class=\"lime\">这点毒素对你来说不过是鸡肉味嘎嘣脆！</span><br>";
		if (substr($itmk, 1, 1) == 'H' || substr($itmk, 1, 1) == 'B') {
			$hp = min($mhp, $hp + $itme);
		}
		if (substr($itmk, 1, 1) == 'S' || substr($itmk, 1, 1) == 'B') {
			$sp = min($msp, $sp + $itme);
		}
		$log .= "你食用了<span class=\"red\">$itm</span>，恢复了<span class=\"yellow\">$itme</span>点属性！<br>";
		if ($itm == '像围棋子一样的饼干') $clbpara['achvars']['eat_weiqi'] = 1;
		if ($itm == '桔黄色的果酱') $clbpara['achvars']['eat_jelly'] = 1;
		if ($itms != $nosta) {
			$itms--;
			if ($itms <= 0) {
				$log .= "<span class=\"red\">$itm</span>用光了。<br>";
				$itm = $itmk = $itmsk = $itmpara = '';
				$itme = $itms = 0;
			}
		}
		return;
	}

	if (set_skill_equipped($data,'set_jc')) {
		$log .= "你果断地把节操吐了出来。你的节操减少了1点。<br>";
		armor_hurt($data,'art',1);
		if ($itms != $nosta && --$itms <= 0) destory_single_item($data,$itmn,1);
		return;
	}

	if (strpos($itmk, '2') === 2) {
		$damage = round($itme * 2);
	} elseif (strpos($itmk, '1') === 2) {
		$damage = round($itme * 1.5);
	} else {
		$damage = round($itme);
	}
	$new_poison = strpos($inf,'p') === false;
	if ($new_poison) {
		$inf .= 'p';
		unset($clbpara['c25_poison_owner']);
		if(is_numeric($itmsk) && intval($itmsk) > 0) $clbpara['c25_poison_owner'] = intval($itmsk);
	}

	# 「种火IV」效果判定：
	if(!empty($data['clbpara']['skill']) && in_array('fireseed4', $data['clbpara']['skill'])) {
		$log .= "<span class='yellow'>「种火IV」使{$name}受到的所有伤害变为0！</span><br>";
		$damage = 0;
	}
	if(intval($club) == 25) {
		$cfg = club25_config();
		$damage = intval(round($damage * $cfg['hazard_percent'] / 100));
	}
	# RuleSet钩子：模式技能可复用种火IV式的非战斗伤害免疫。
	# RuleSet hook: mode skills may reuse Fireseed-IV-style non-combat immunity.
	if(function_exists('ruleset_damage_immunity_hook')) {
		$ruleset_damage = ruleset_damage_immunity_hook($data, 'poison', $damage);
		if($ruleset_damage !== NULL) $damage = max(0, intval($ruleset_damage));
	}

	$hp -= $damage;
	$poison_para = get_itmpara($data['itmpara'.$itmn] ?? '');
	vanity_broadcast_sponsor($itm,$poison_para,'',true);
	if(empty($poison_para['c25_poison_done']) && ($damage > 0 || $new_poison)) {
		$poison_para['c25_poison_done'] = 1;
		club25_item_write_para($data['itmpara'.$itmn],$poison_para);
		club25_effect_reward($data,is_numeric($itmsk) ? intval($itmsk) : 0,'food',$damage,$new_poison,$itm);
	}
	if ($itmsk && is_numeric($itmsk)) {
		$result = $db->query("SELECT * FROM {$tablepre}players WHERE pid='$itmsk'");
		$wdata = $db->fetch_array($result);
		$log .= "糟糕，<span class=\"yellow\">$itm</span>中被<span class=\"yellow\">{$wdata['name']}</span>掺入了毒药！你受到了<span class=\"dmg\">$damage</span>点伤害！<br>";
		addnews($now, 'poison', $name, $wdata['name'], $itm, $nick);
	} else {
		$log .= "糟糕，<span class=\"yellow\">$itm</span>有毒！你受到了<span class=\"dmg\">$damage</span>点伤害！<br>";
	}
	if ($hp <= 0) {
		club25_item_kill($data,is_numeric($itmsk) ? intval($itmsk) : 0,$itm,'poison');
		if($hp <= 0) $log .= '你被毒死了！';
	}
	else
	{
		//吃了像围棋子一样的饼干但是活下来了……怎么做到的！
		if($itm == '像围棋子一样的饼干') $clbpara['achvars']['eat_weiqi'] = 1;
		if($itm == '桔黄色的果酱') $clbpara['achvars']['eat_jelly'] = 1;
		if($itm == '像围棋子一样的饼干' || $itm == '桔黄色的果酱') {
			require_once GAME_ROOT.'./include/game/item.recovery.php';
			title_reward_breakfast($data,$itm);
		}
	}
	if ($itms != $nosta) {
		$itms --;
		if ($itms <= 0) {
			$log .= "<span class=\"red\">$itm</span>用光了。<br>";
			$itm = $itmk = $itmsk = $itmpara = '';
			$itme = $itms = 0;
		}
	}
}
