<?php
if(!defined('IN_GAME')) exit('Access Denied');

require_once GAME_ROOT.'./include/game/title_search.func.php';

// 只在确实进入交战时推进。追加攻击和反击不会再次推进连续交战次数。
function title_battle_prepare(&$p,$enemy,$first,$active)
{
	global $alivenum;
	if($p['type']) return;
	title_search_meet($p,$enemy,$first === (bool)$active);
	$c = &$p['clbpara'];
	if(title_reward_has($p,62) && empty($c['tr_62']) && $alivenum == 2) $p['tr_last_two'] = 1;
	if($first && $active && title_reward_has($p,75) && ($c['tr_75']['used'] ?? 0) < 5) {
		if(($c['tr_75']['target'] ?? 0) == $enemy['pid']) {
			$p['tr_base'] = 100;
			unset($c['tr_75']['target']);
		} else $c['tr_75']['target'] = $enemy['pid'];
	}
	if(title_reward_has($p,102)) {
		if(!$enemy['type']) unset($c['tr_102']);
		else {
			$n = ($c['tr_102']['target'] ?? 0) == $enemy['pid'] ? $c['tr_102']['turn']+1 : 1;
			if($n > 1) $p['tr_base'] = 64*($n-1);
			if($n == 8) unset($c['tr_102']);
			else $c['tr_102'] = Array('target'=>$enemy['pid'],'turn'=>$n);
		}
	}
	if(!$first && !$enemy['type']) {
		if(!empty($enemy['killnum']) && title_reward_has($p,78) && ($c['tr_78'] ?? 0) < 9) $p['tr_guard'] = 78;
		if(title_reward_has($p,92) && is_array($c['tr_92'] ?? NULL)
			&& $c['tr_92']['pls'] == $p['pls'] && $c['tr_92']['pgroup'] == $p['pgroup']) $p['tr_guard'] = 92;
	}
}

function title_battle_guard(&$p,$damage)
{
	global $log;
	if($damage <= 0 || empty($p['tr_guard'])) return $damage;
	if($p['tr_guard'] == 78) {
		$cut = min(300,round($damage*.2));
		$p['clbpara']['tr_78'] = ($p['clbpara']['tr_78'] ?? 0)+1;
		$msg = "「九条尾巴」挡下了{$cut}点伤害。";
	} else {
		$cut = min(1000,floor($damage/2));
		$p['clbpara']['tr_92'] = 'used';
		$msg = "「守住现场」挡下了{$cut}点伤害。";
	}
	unset($p['tr_guard']);
	$log .= "{$p['nm']}的{$msg}<br>";
	$p['logsave'] = ($p['logsave'] ?? '').$msg.'<br>';
	return $damage-$cut;
}

function title_battle_end(&$p,$before)
{
	// 反噬、自伤等不经过武器扣血。被动参战者也可能在复活时被移出现场。
	title_reward_half_hp($p,$before);
	$site = $p['clbpara']['tr_92'] ?? NULL;
	if(is_array($site) && ($site['pls'] != $p['pls'] || $site['pgroup'] != $p['pgroup'])) unset($p['clbpara']['tr_92']);
	unset($p['tr_last_two'],$p['tr_guard'],$p['tr_base'],$p['tr_weapon_kind'],$p['tr_chaos_heal']);
}

// 旁观者不走战斗双方的保存流程。仅在第二形态触发时还要写回异常和熟练度。
function title_battle_save_splash($p,$before)
{
	global $db,$tablepre;
	if(empty($p['clbpara']['tr_73']) && title_reward_has($p,73)) {
		$p['nm'] = htmlspecialchars($p['name'],ENT_QUOTES,'UTF-8');
		title_reward_half_hp($p,$before);
		if(!empty($p['clbpara']['tr_73'])) {
			player_save($p);
			return;
		}
	}
	$hp = (int)$p['hp']; $pid = (int)$p['pid'];
	$para = bin2hex(json_encode($p['clbpara'],JSON_UNESCAPED_UNICODE));
	$db->query("UPDATE {$tablepre}players SET hp='$hp',clbpara=X'$para' WHERE pid='$pid'");
}

// 在实际死亡、且已有归属时结算。收尾招式在武器损耗前记录，避免把最后一发算成徒手。
function title_battle_kill(&$p,$enemy)
{
	global $log,$gamestate,$skillinfo;
	if($p['type'] || $p['hp'] <= 0 || $p['pid'] == $enemy['pid']) return;
	$c = &$p['clbpara'];
	$type = (int)$enemy['type'];
	if(!$type && $gamestate == 50 && title_reward_has($p,80) && ($c['tr_80_kills'] ?? 0) < 3) {
		$c['tr_80_kills'] = ($c['tr_80_kills'] ?? 0)+1;
		$p['hp'] = min($p['mhp'],$p['hp']+round($p['mhp']/4));
		$log .= "{$p['nm']}在死斗中恢复了生命！<br>";
	}
	if($type >= 20 && $type <= 22 && title_reward_has($p,68) && ($c['tr_68'] ?? 0) < 3) {
		$c['tr_68'] = ($c['tr_68'] ?? 0)+1;
		$p['sp'] = $p['msp'];
		title_reward_mastery($p,25);
		$log .= "「执念焰火」让{$p['nm']}恢复了全部体力，全系熟练度提高了25！<br>";
	}
	if($type == 14 && title_reward_has($p,92) && ($c['tr_92'] ?? '') !== 'used' && $p['pls'] == $enemy['pls'] && $p['pgroup'] == $enemy['pgroup']) {
		$c['tr_92'] = Array('pls'=>$p['pls'],'pgroup'=>$p['pgroup']);
		$log .= '数据碎片散落在四周，留在这里就能借它们挡下玩家的第一击。<br>';
	}
	if(!$type || empty($p['tr_weapon_kind'])) return;
	$skill = $skillinfo[$p['tr_weapon_kind']] ?? '';
	if($skill && title_reward_has($p,103) && empty($c['tr_103'][$skill])) {
		$c['tr_103'][$skill] = 1;
		title_reward_mastery($p,10);
		$log .= "「全员上场」让{$p['nm']}的全系熟练度提高了10！<br>";
		if(count($c['tr_103']) == 6) {
			$p['sp'] = $p['msp'];
			$log .= "六系齐聚，{$p['nm']}恢复了全部体力！<br>";
		}
	}
	if($type >= 90 && $type <= 93 && title_reward_has($p,104) && empty($c['tr_104']) && $p['final_damage'] >= $enemy['mhp']) {
		$c['tr_104'] = 1;
		$p['hp'] = min($p['mhp'],$p['hp']+round($p['mhp']/2));
		$p['sp'] = $p['msp'];
		$log .= "「午餐时间」到了，{$p['nm']}恢复了生命和全部体力！<br>";
	}
}

function title_helmet_block(&$p)
{
	global $log;
	if(($p['arh'] ?? '') !== '赶工安全帽' || empty($p['arhs']) || !title_reward_has($p,107)) return false;
	require_once GAME_ROOT.'./include/game/itemmain.func.php';
	$log .= '赶工安全帽挡住了这次头部受伤！<br>';
	armor_hurt($p,'arh',1);
	return true;
}
