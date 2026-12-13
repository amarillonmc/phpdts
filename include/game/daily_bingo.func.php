<?php
if(!defined('IN_GAME')) exit('Access Denied');

require_once __DIR__.'/title_rewards.func.php';
require_once __DIR__.'/wheelchair.func.php';
require_once __DIR__.'/achievement_routes.func.php';

function daily_bingo_tasks()
{
	static $pool;
	if(!isset($pool)) $pool = require GAME_ROOT.'gamedata/cache/daily_bingo.php';
	return $pool;
}

// 旧三项和生涯里程碑仍按公共成就表发奖，换房时不重抽、不改价格。
function daily_bingo_achievement($id)
{
	static $ach_list;
	if(!isset($ach_list)) include GAME_ROOT.'gamedata/cache/achievement_1.php';
	return $ach_list[$id];
}

function daily_bingo_draw()
{
	$tiers = array();
	foreach(daily_bingo_tasks() as $id=>$task) $tiers[$task['tier']][] = $id;
	foreach($tiers as $tier=>$unused) shuffle($tiers[$tier]);
	$ids = array();
	foreach(array('轻松','常规','挑战','常规','轻松','轻松','轻松','挑战','常规') as $tier) {
		$ids[] = array_pop($tiers[$tier]);
	}
	// 整盘旋转或镜像，保留中心轻松、三条无挑战路线。
	$rows = array_chunk($ids,3);
	if(rand(0,1)) $rows = array_reverse($rows);
	for($i=rand(0,3);$i>0;$i--) {
		$rows = array_reverse($rows);
		$rows = array(array_column($rows,0),array_column($rows,1),array_column($rows,2));
	}
	return array_merge(...$rows);
}

function daily_bingo_round()
{
	global $groomid,$gamenum,$starttime;
	return (int)$groomid.':'.(int)$gamenum.':'.(int)$starttime;
}

function daily_bingo_view($user)
{
	global $now,$reset_daily_cd;
	$daily = $user['daily'] ?? '';
	$ach = $user['achrev'] ?? '';
	if(!is_array($daily)) $daily = json_decode($daily,true);
	if(!is_array($ach)) $ach = json_decode($ach,true);
	$st = (int)($daily['st'] ?? 0);
	$reset_time = $st + ($reset_daily_cd ?? 21600);
	if(!$st || $now >= $reset_time) $reset_time = 0;
	$ids = $daily['ach'] ?? array();
	if(!is_array($ids) || !in_array(count($ids),array(3,9),true) || count(array_unique($ids)) !== count($ids)) $ids = array();
	$legacy = count($ids) === 3;
	$cells = $lines = array();
	$line_count = 0;
	$pool = daily_bingo_tasks();
	foreach($ids as $id) {
		if(!is_numeric($id) || !isset($pool[$id]) || ($legacy && $id > 610)) {
			$cells = array();
			$legacy = false;
			break;
		}
		$cell = $pool[$id];
		if($legacy) {
			$old = daily_bingo_achievement($id);
			$cell['c1'] = $old['c1'][0];
			$cell['c2'] = $old['c2'][0];
		}
		$cell['done'] = !empty($ach[$id]['l']);
		$cell['progress'] = $cell['done'] ? $cell['target'] : (int)($ach[$id]['v'] ?? 0);
		if(!$cell['done'] && isset($ach[$id]['round']) && $ach[$id]['round'] !== daily_bingo_round()) $cell['progress'] = 0;
		$cell['near'] = 0;
		$cells[] = $cell;
	}
	if(count($cells) === 9) {
		foreach(array(array(0,1,2),array(3,4,5),array(6,7,8),array(0,3,6),array(1,4,7),array(2,5,8),array(0,4,8),array(2,4,6)) as $line) {
			$missing = array();
			foreach($line as $i) if(!$cells[$i]['done']) $missing[] = $i;
			$lines[] = array('cells'=>$line,'done'=>!$missing);
			if(!$missing) $line_count++;
			elseif(count($missing) === 1) $cells[$missing[0]]['near']++;
		}
	}
	return compact('st','reset_time','legacy','cells','lines','line_count');
}

function daily_bingo_read($who)
{
	global $db,$gtablepre;
	$result = $db->query("SELECT daily,achrev,nicksrev FROM {$gtablepre}users WHERE username=X'".bin2hex($who)."'");
	return $result ? $db->fetch_array($result) : false;
}

// 进度、账户奖励和跨过里程碑获得的头衔一起提交。其他指令已写过同一条记录时重新读取。
function daily_bingo_write($who,$old,$ach,$set)
{
	global $db,$gtablepre;
	$json = json_encode($ach);
	if($json === false) return false;
	$set[] = "achrev=X'".bin2hex($json)."'";
	$where = "username=X'".bin2hex($who)."'";
	foreach(array('daily','achrev','nicksrev') as $key) {
		$where .= " AND BINARY COALESCE($key,'')=X'".bin2hex((string)($old[$key] ?? ''))."'";
	}
	return $db->query("UPDATE {$gtablepre}users SET ".implode(',',$set)." WHERE $where") && $db->affected_rows() == 1;
}

function reset_daily_achievement($who)
{
	global $now,$cuser;
	if(!$who || $who !== $cuser) return false;
	// 资料页由 common.inc.php 释放了初始化锁，领取必须在锁内复核六小时。
	$lock = roommng_acquire_create_lock();
	if($lock === false) return false;
	try {
		for($retry=0;$retry<3;$retry++) {
			$old = daily_bingo_read($who);
			if(!$old || daily_bingo_view($old)['reset_time']) return false;
			$ach = json_decode($old['achrev'] ?: '{}',true);
			if(!is_array($ach)) return false;
			foreach(daily_bingo_tasks() as $id=>$task) unset($ach[$id]);
			$daily = json_encode(array('st'=>$now,'ach'=>daily_bingo_draw()));
			if(daily_bingo_write($who,$old,$ach,array("daily=X'".bin2hex($daily)."'"))) return true;
		}
		return false;
	} finally {
		roommng_release_create_lock($lock);
	}
}

function daily_bingo_progress($cell,$old,$value)
{
	global $skillinfo;
	$id = $cell['id'];
	if($id === 607) {
		if($value < 20) return $old;
		$old['v'] = 20;
	} elseif(in_array($id,array(703,714,717,718),true)) {
		$town = $id === 703 || $id === 717;
		$part = $town ? (int)$value : ($skillinfo[$value] ?? $value);
		if(!in_array($part,$town ? array(20,12,18,3) : array('wp','wk','wg','wc','wd','wf'),true)) return $old;
		if($id !== 703) {
			$round = daily_bingo_round();
			if(($old['round'] ?? '') !== $round) $old = array('round'=>$round);
		}
		$old['seen'][$part] = 1;
		$old['v'] = count($old['seen']);
	} else {
		$old['v'] = ($old['v'] ?? 0)+1;
	}
	if($old['v'] >= $cell['target']) $old = array('v'=>$cell['target'],'l'=>1);
	return $old;
}

function daily_bingo_event(&$p,$ids,$value=null)
{
	global $db,$gtablepre,$udata,$log,$cuser;
	if(empty($p['name']) || !empty($p['type']) || !isset($db,$gtablepre) || !method_exists($db,'affected_rows')) return 0;
	$who = ending_routes_achievement_account($p);
	$ids = (array)$ids;
	// 当前登录人先用请求开始时的任务过滤。反击者、陷阱主人和优胜者以本人资料为准。
	$board = null;
	if(($udata['username'] ?? '') === $who && array_key_exists('daily',$udata)) {
		$board = $udata['daily'];
		$assigned = $board ? json_decode($board,true)['ach'] ?? array() : array();
		if(!is_array($assigned) || !array_intersect($ids,$assigned)) return 0;
	}
	// 游戏指令或模式钩子已持有 process.lock，不能在这里再申请同一把锁。
	for($retry=0;$retry<3;$retry++) {
		$user = daily_bingo_read($who);
		if(empty($user['daily']) || ($board !== null && $user['daily'] !== $board)) return 0;
		$board = $user['daily'];
		$ach = json_decode($user['achrev'] ?: '{}',true);
		if(!is_array($ach)) return 0;
		$view = daily_bingo_view($user);
		if(!$view['legacy'] && count($view['cells']) !== 9) return 0;
		$changed = false;
		$c1 = $c2 = 0;
		$done = $set = array();
		foreach($view['cells'] as $cell) {
			$id = $cell['id'];
			if($cell['done'] || !in_array($id,$ids,true)) continue;
			$old = $ach[$id] ?? array();
			$progress = daily_bingo_progress($cell,$old,$value);
			if($old === $progress) continue;
			$ach[$id] = $progress;
			$changed = true;
			if(empty($progress['l'])) continue;
			$done[] = $cell['name'];
			$c1 += $cell['c1'];
			$c2 += $cell['c2'];
		}
		if(!$changed) return 0;
		if($done) {
			$lines = daily_bingo_view(array('daily'=>$board,'achrev'=>$ach))['line_count'] - $view['line_count'];
			$first = $lines && !$view['line_count'];
			$c1 += $lines*10 + ($first ? 50 : 0);
			$c2 += $lines*10 + ($first ? 70 : 0);
			$gain = wheelchair_credit_gain($c2,$who,$p);

			// #600 只累计新完成的格子。里程碑仍独立折算切糕，不把首线或普通连线算成任务。
			$total = ($ach[600]['v'] ?? 0)+count($done);
			$level = (int)($ach[600]['l'] ?? 0);
			$milestone = daily_bingo_achievement(600);
			$extra = 0;
			$unlock = array();
			foreach(array(1,10,100,1001) as $i=>$target) {
				if($level !== $i || $total < $target) continue;
				$c1 += $milestone['c1'][$i];
				$extra += $milestone['c2'][$i];
				if($target === 100) $unlock[] = 118;
				if($target === 1001) $unlock[] = 119;
				$level++;
			}
			$ach[600] = array('v'=>$total,'l'=>$level);
			if($unlock) {
				$titles = json_decode($user['nicksrev'] ?: '{}',true);
				if(!is_array($titles)) return 0;
				$titles['nicks'] = array_values(array_unique(array_merge($titles['nicks'] ?? array(0),$unlock)));
				$set[] = "nicksrev=X'".bin2hex(json_encode($titles))."'";
			}
			if($extra) $gain += wheelchair_credit_gain($extra,$who,$p);
			$set[] = "credits=credits+$c1";
			$set[] = "credits2=credits2+$gain";
		}
		if(!daily_bingo_write($who,$user,$ach,$set)) continue;
		if(!$done) return 0;
		$previous = $log;
		$log .= '<span class="lime">每日挑战完成了「'.implode('」「',$done).'」！';
		if($lines) $log .= '新连成'.$lines.'条线！'.($first ? '获得首线奖励！' : '');
		$log .= '获得'.$c1.'积分、'.$gain.'切糕。</span><br>';
		title_reward_daily($p,count($done));
		if(isset($cuser) && $cuser !== $who) {
			$p['logsave'] = ($p['logsave'] ?? '').substr($log,strlen($previous));
			$log = $previous;
		}
		return count($done);
	}
	return 0;
}

function daily_bingo_visit(&$p)
{
	if(empty($p['type']) && empty($p['pgroup']) && in_array((int)$p['pls'],array(20,12,18,3),true)) daily_bingo_event($p,703,(int)$p['pls']);
}
