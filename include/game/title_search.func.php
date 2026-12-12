<?php
if(!defined('IN_GAME')) exit('Access Denied');

require_once GAME_ROOT.'./include/game/title_rewards.func.php';

// 只在有对应头衔入场的房间记变化。保存游戏时以实际状态为准，重复保存不算新的一次。
function title_search_room_update()
{
	global $gamevars,$hack,$weather,$current_ruleset_config;
	if(($current_ruleset_config['title_system'] ?? 2) < 2) return;
	if(isset($gamevars['tr_87'])) {
		if(!$gamevars['tr_87']['last'] && $hack) $gamevars['tr_87']['seq']++;
		$gamevars['tr_87']['last'] = (int)$hack;
	}
	if(isset($gamevars['tr_89'])) {
		$old = $gamevars['tr_89']['last'];
		if($old != $weather && $old < 14 && $weather < 14) $gamevars['tr_89']['seq']++;
		$gamevars['tr_89']['last'] = (int)$weather;
	}
}

// 入场记录本局已有事件。之后在本人行动前后结算，无需扫描或回写其他玩家。
function title_search_sync(&$p,$enter=false)
{
	global $gamevars,$weather,$hack,$log,$elec_cap,$now,$starttime;
	$id = (int)($p['nick'] ?? 0);
	if(!in_array($id,array(86,87,89,90,91,110),true) || $p['hp'] <= 0 || !title_reward_has($p,$id)) return;
	$c = &$p['clbpara'];
	$key = 'tr_'.$id;
	if($enter) {
		if($id == 87 || $id == 89) {
			if(!isset($gamevars[$key])) $gamevars[$key] = array('last'=>(int)($id == 87 ? $hack : $weather),'seq'=>0);
			$c[$key] = array('seen'=>$gamevars[$key]['seq'],'used'=>0);
		} elseif($id == 86) $c[$key] = !empty($gamevars['tr_86']);
		elseif($id == 90) $c[$key] = $gamevars['tr_90'] ?? 0;
		elseif($id == 91) $c[$key] = !empty($gamevars['tr_90']);
		return;
	}
	if($id == 86 && !empty($gamevars['tr_86']) && empty($c[$key])) {
		$c[$key] = 1;
		foreach(array(1,2,3,4,5,6,0) as $i) {
			if(empty($p['itms'.$i]) || !in_array($p['itmk'.$i],array('ER','R'),true) || $p['itme'.$i] >= $elec_cap) continue;
			$p['itme'.$i]++;
			$log .= '「风纪巡查」有人成功入侵了禁区控制系统！你的探测器补充了1点电力。<br>';
			break;
		}
	} elseif($id == 91 && !empty($gamevars['tr_90']) && empty($c[$key])) {
		$c[$key] = 1;
		$p['sp'] = $p['msp'];
		$p['rage'] = min(255,$p['rage']+60);
		$log .= '「裁决之歌」破灭之诗响起，体力回满，怒气增加60点。<br>';
	} elseif($id == 90 && isset($c[$key]) && $c[$key] >= 0 && ($gamevars['tr_90'] ?? 0) > $c[$key]) {
		$c[$key] = -1;
		if(!empty($c['kimi_no_ss'])) return;
		$p['ss'] += 150;
		$p['mss'] = max($p['ss'],$p['mss']);
		$log .= '「回敬一曲」听见破灭之诗，歌魂恢复了150点。<br>';
	} elseif($id == 110 && $now >= $starttime && $now < $starttime+3300 && empty($p['pgroup']) && empty($c[$key][$p['pls']])) {
		require_once GAME_ROOT.'./include/game/song.inc.php';
		if(!isset(set_season_lines()[$p['pls']])) return;
		$c[$key][$p['pls']] = 1;
		if(!empty($c['kimi_no_ss'])) return;
		$p['ss'] += 100;
		$p['mss'] = max($p['ss'],$p['mss']);
		$log .= '「四镇星光」初次抵达这座小镇，歌魂恢复了100点。<br>';
	}
}

// 同一轮开放或天气只奖一次，未使用的次数不跨轮累积。
function title_search_window(&$p,$id)
{
	global $gamevars,$weather,$log;
	$key = 'tr_'.$id;
	if(!title_reward_has($p,$id) || !isset($p['clbpara'][$key],$gamevars[$key])) return false;
	$progress = &$p['clbpara'][$key];
	if($progress['seen'] >= $gamevars[$key]['seq'] || $progress['used'] >= ($id == 87 ? 5 : 6)) return false;
	if($id == 87) {
		$log .= '「巡查令」这次探测不消耗电力，恢复50点体力。<br>';
	} else {
		if($weather >= 14) return false;
		title_reward_mastery($p,15);
		$log .= '「天气课」全系熟练度提高15点，恢复50点体力。<br>';
	}
	$progress['seen'] = $gamevars[$key]['seq'];
	$progress['used']++;
	$p['sp'] = min($p['msp'],$p['sp']+50);
	return true;
}

function title_search_meet(&$p,$other,$own_view=true)
{
	global $log;
	if(!empty($other['type']) || empty($other['killnum']) || !empty($p['clbpara']['tr_77']) || !title_reward_has($p,77)) return;
	$p['clbpara']['tr_77'] = 1;
	$p['rage'] = min(255,$p['rage']+20);
	$msg = '「螳螂在前」怒气增加20点。<br>';
	if($own_view) $log .= $msg;
	else $p['logsave'] = ($p['logsave'] ?? '').$msg;
}
