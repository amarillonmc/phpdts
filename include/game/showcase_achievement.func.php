<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 结局按局计数。快速合成按实际成功次数计数，最快用时和 RAID 最高分仍归卡册。
function showcase_achievement_hit(&$entry,$id,$value=1)
{
	global $groomid,$gamenum,$starttime;
	$best = $id == 200 || $id == 674;
	if($best) $entry['v'] = $value;
	if($id != 200) {
		$round = (int)$groomid.':'.(int)$gamenum.':'.(int)$starttime;
		if(($entry['last_round'] ?? '') === $round) return false;
		$entry['last_round'] = $round;
	}
	$key = $best ? 'hits' : 'v';
	$entry[$key] = max((int)($entry[$key] ?? 0), (int)!empty($entry['l'])) + 1;
	return true;
}

function showcase_achievement_counts($udata)
{
	global $db,$gtablepre;
	$ach = $udata['achrev'] ?? array();
	if(!is_array($ach)) $ach = json_decode($ach,true) ?: array();
	$counts = array();
	foreach(array(17,200,210,505,506,624,631,633,659,660,667,669,674) as $id) {
		$level = (int)($ach[$id]['l'] ?? 0);
		$minimum = $id == 17 && $level >= 2 ? 7 : (int)($level > 0);
		$key = in_array($id,array(200,624,674),true) ? 'hits' : 'v';
		$counts[$id] = max($minimum,(int)($ach[$id][$key] ?? 0));
	}
	// 电梯 v 是最大深度。逐局结算表每名玩家每局一行，能直接还原历史达标次数。
	if($counts[624] && isset($db,$gtablepre) && !empty($udata['username'])) {
		$who = "X'".bin2hex($udata['username'])."'";
		$result = $db->query("SELECT COUNT(*) FROM {$gtablepre}elevator_results WHERE username=$who AND depth>=15 AND paid=1",'SILENT');
		if($result) $counts[624] = max($counts[624],(int)$db->result($result,0));
	}
	return $counts;
}
