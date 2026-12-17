<?php
if(!defined('IN_GAME')) exit('Access Denied');
define('GAME_ROOT',dirname(__DIR__,2).'/');
require GAME_ROOT.'gamedata/cache/achievement_1.php';
require GAME_ROOT.'include/game/achievement.func.php';
require GAME_ROOT.'gamedata/ruleset/RAIDCAGEDBIRD/include/raid.core.php';
require GAME_ROOT.'gamedata/ruleset/RAIDCAGEDBIRD/include/raid.routes.php';

function showcase_ach_assert($ok,$msg) {
	if(!$ok) throw new RuntimeException($msg);
}
function get_achlist($id) { return $GLOBALS['ach_list'][$id] ?? array(); }
function get_title($title,$who) { $GLOBALS['titles'][] = $title; }
function get_clbpara($v) { return is_array($v) ? $v : json_decode($v,true); }
class ShowcaseAchievementDb {
	public $raw = '', $credits2 = 0;
	function query($sql,$mode='') {
		if(strpos($sql,'SELECT achrev FROM ') === 0) return array('achrev'=>$this->raw);
		if(preg_match("/SET achrev='([^']*)' WHERE/",$sql,$m)) $this->raw = $m[1];
		elseif(preg_match("/SET achrev=X'([a-f0-9]+)' WHERE/",$sql,$m)) $this->raw = hex2bin($m[1]);
		elseif(preg_match('/SET credits2=credits2\+(\d+)/',$sql,$m)) $this->credits2 += (int)$m[1];
		elseif(strpos($sql,'SET credits=credits') !== false) return true;
		elseif(strpos($sql,'SELECT COUNT(*) FROM test_elevator_results') === 0) return array('count'=>3);
		else throw new RuntimeException($sql);
		return true;
	}
	function fetch_array($row) { return $row; }
	function result($row,$idx) { return reset($row); }
	function affected_rows() { return 1; }
	function counts() { return showcase_achievement_counts(array('username'=>'P','achrev'=>$this->raw)); }
}
$db = new ShowcaseAchievementDb;
$gtablepre = 'test_'; $titles = array(); $titles_list = array(124=>'请勿投喂');
$groomid = 0; $gamenum = 20; $starttime = 101; $ending_routes_v2 = $club_skills = 1;
$pdata = array('name'=>'P','type'=>0,'hp'=>1,'clbpara'=>array());
$udata = array('username'=>'P','daily'=>'');
showcase_ach_assert(count($db->counts()) === 13 && !array_sum($db->counts()),'新账号无达成次数');
$old = array(200=>array('l'=>1,'v'=>450),624=>array('l'=>1,'v'=>26),674=>array('l'=>1,'v'=>180000));
foreach(array(17,659,660,667,669) as $id) $old[$id] = array('l'=>1,'v'=>8);
$db->raw = json_encode($old);
$counts = $db->counts();
showcase_ach_assert($counts[200] === 1 && $counts[674] === 1 && $counts[624] === 3,'最佳时间、最高分、最深层均不作次数');
foreach(array(17,659,660,667,669) as $id) showcase_ach_assert($counts[$id] === 8,'保留原累计次数 '.$id);
showcase_ach_assert(showcase_achievement_counts(array('achrev'=>array(17=>array('l'=>2))))[17] === 7,'仅保留阶段的核爆成就');

$pdata['clbpara']['achvars'] = array('ach505'=>1,'ach506'=>1);
check_misc_achievement_rev($pdata);
check_misc_achievement_rev($pdata);
showcase_ach_assert($db->counts()[505] === 1 && $db->counts()[506] === 1,'重复保存不重复消费标记');
foreach(array(901,900,300) as $seconds) {
	$now = $starttime+$seconds;
	check_mixitem_achievement_rev('P','火水木金土符『贤者之石』',$pdata);
}
showcase_ach_assert($db->counts()[200] === 3 && fetch_achievement_rev(200,'P') === 300,'仅计限时内合成，未刷新纪录也计数');
showcase_ach_assert(!in_array('哲学家',$titles,true),'旧成就不重发奖励');

$pdata['clbpara']['achvars'] = array('c25_trap_hit'=>1,'c25_food_hit'=>1);
foreach(array(20,20,21) as $gamenum) {
	check_club25_achievement('P',2,$pdata);
	$gamevars['ending_subroute'] = 'jiejin_Zv';
	ending_routes_check_end_achievement('P',3,$pdata);
	$gamevars['ending_subroute'] = 'jieli_true';
	ending_routes_check_end_achievement('P',7,$pdata);
}
foreach(array(210,631,633) as $id) showcase_ach_assert($db->counts()[$id] === 2,'同局只记一次，跨局累计 '.$id);
showcase_ach_assert(count(array_keys($titles,'请勿投喂')) === 1,'称号只授予一次');
$gamevars['raid']['boss_wipes'] = 1;
raid_settle_achievements($pdata,200000);
$gamevars['raid']['boss_wipes'] = 2;
raid_settle_achievements($pdata,99999);
showcase_ach_assert($db->counts()[674] === 1,'区域抹消次数和积分缺一不可');
raid_settle_achievements($pdata,100000);
raid_settle_achievements($pdata,100000);
showcase_ach_assert($db->counts()[674] === 2 && fetch_achievement_rev(674,'P') === 180000,'重复撤离不重复计数，旧最高分不变');
$gamenum++;
raid_settle_achievements($pdata,200000,true);
showcase_ach_assert($db->counts()[674] === 3 && fetch_achievement_rev(674,'P') === 200000,'下一局封印胜利刷新累计与最高分');
echo "Showcase achievements: OK\n";
