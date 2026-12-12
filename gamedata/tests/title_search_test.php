<?php
if(!defined('IN_GAME')) exit('Access Denied');
if(!defined('GAME_ROOT')) define('GAME_ROOT',dirname(__DIR__,2).DIRECTORY_SEPARATOR);
if(!defined('CURSCRIPT')) define('CURSCRIPT','botservice');
error_reporting(E_ALL);

function tr_search_check($ok,$msg)
{
	if(!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); }
	echo "PASS: $msg\n";
}

class TitleSearchDb
{
	public $trap = array(), $deleted = 0, $stale = false, $room;
	function query($sql) {
		if(strpos($sql,'SELECT gruleset FROM test_game') === 0) return new ArrayIterator();
		if(strpos($sql,'SELECT * FROM test_mapitem') === 0) {
			return new ArrayIterator(array(array('iid'=>1,'itm'=>'面包','itmk'=>'HH','itme'=>20,'itms'=>1,'itmsk'=>'','itmpara'=>'')));
		}
		if(strpos($sql,'DELETE FROM test_mapitem') === 0) return true;
		if(strpos($sql,'SELECT * FROM test_maptrap') === 0) return new ArrayIterator($this->trap);
		if(strpos($sql,'DELETE FROM test_maptrap') === 0) {
			$this->deleted = $this->stale ? 0 : count($this->trap);
			$this->trap = array();
			return true;
		}
		if(strpos($sql,'SELECT * FROM test_game') === 0) return new ArrayIterator(array($this->room));
		if(strpos($sql,'SELECT ') === 0 && strpos($sql,' FROM test_players') !== false) return new ArrayIterator();
		if(strpos($sql,'INSERT INTO test_newsinfo') === 0) return true;
		throw new Exception($sql);
	}
	function array_update($table,$row,$where) {
		if($table !== 'test_game') throw new Exception($table);
		$this->room = $row + array('noisevars'=>'{}');
	}
	function array_insert($table,$row) {
		if($table !== 'test_log') throw new Exception($table);
	}
	function affected_rows() { return $this->deleted; }
	function data_seek($rows,$offset) { $rows->seek($offset); }
	function num_rows($rows) { return count($rows); }
	function fetch_array($rows) { $row = $rows->current(); $rows->next(); return $row; }
}
function ruleset_ai_event_hook($rate,&$data) { return true; }
function lost_searchmemory($key,&$data) {}
function check_add_searchmemory($id,$type,$name,&$data) {}
function get_safe_plslist($mode) { return array(2); }
function diceroll($max) { return $GLOBALS['roll'] ?? $max; }

$db = new TitleSearchDb();
$tablepre = $gtablepre = 'test_'; $gamecfg = $gamenum = 1; $groomid = 0;
$now = $starttime = 1000; $gamestate = 20;
$gamevars = $pls_bgm = array(); $log = '';
require GAME_ROOT.'include/global.func.php';
require GAME_ROOT.'include/game/revclubskills.func.php';
require GAME_ROOT.'include/game/search.func.php';
require GAME_ROOT.'include/game/item.radar.php';
include config('resources'); include config('gamecfg'); include config('combatcfg'); include config('clubskills');
include config('titles');
require_once GAME_ROOT.'include/game/titles.func.php';

function tr_search_player($id)
{
	$p = array('pid'=>1,'name'=>'测试','pass'=>'test','type'=>0,'club'=>0,'nick'=>$id,'pose'=>1,'tactic'=>4,
		'pls'=>1,'pgroup'=>0,'horizon'=>0,'hp'=>600,'mhp'=>800,'sp'=>100,'msp'=>500,'inf'=>'','action'=>'','bid'=>0,
		'lvl'=>1,'rage'=>0,'rp'=>0,'ss'=>30,'mss'=>30,'killnum'=>0,'teamID'=>0,
		'itm0'=>'','itmk0'=>'','itme0'=>0,'itms0'=>0,'itmsk0'=>'','itmpara0'=>'',
		'clbpara'=>array('randver1'=>1,'randver2'=>1,'quest'=>array('cooldown'=>array('assign'=>2000))));
	foreach(get_title_valid($id) as $key=>$value) {
		if($key==='clbpara') $p[$key] += $value;
		else $p[$key] = parse_title_valid_operators($p[$key] ?? 0,$value);
	}
	foreach(get_equip_list() as $key) {
		$p[$key]=$p[$key.'k']=$p[$key.'sk']=$p[$key.'para']='';
		$p[$key.'e']=$p[$key.'s']=0;
	}
	reload_equip_items($p);
	reload_set_items($p);
	title_search_sync($p,true);
	return $p;
}

$arealist = range(0,34); $areanum = $hack = $weather = $event_obbs = $trap_max_obbs = $item_obbs = 0;
$pose_find_modifier[1] = -200;
$p = tr_search_player(117);
move(2,$p);
tr_search_check(empty($p['clbpara']['tr_117']),'移动扑空不消耗 LOOP');
$log = ''; search($p); search($p);
tr_search_check($p['sp']==100-3*$movesp && substr_count($log,'但是什么都没有发现。')===3 && substr_count($log,'刚才是不是来过了？')===1,'首次探索扑空只重复文字');

$p = tr_search_player(109);
move(0,$p); move(1,$p);
tr_search_check(empty($p['clbpara']['tr_109']),'禁区和重复移动不消耗次数');
$p['inf']='f'; move(2,$p);
tr_search_check($p['sp']==100-$inf_move_sp['f'] && $p['clbpara']['tr_109']==1,'只抵扣移动基础体耗，保留伤势');
$p['inf']=''; $p['horizon']=1; move(1,$p);
tr_search_check($p['hp']==600-$movesp && $p['clbpara']['tr_109']==1,'灵子视界照常消耗生命');
$p['horizon']=0; $p['sp']=0; $p['hp']=1; $p['inf']='f'; move(2,$p);
tr_search_check($p['pls']==1 && $p['clbpara']['tr_109']==1,'付不起额外移动消耗不扣次数');
$p['inf']=''; move(2,$p);
tr_search_check($p['pls']==2 && $p['hp']==1 && $p['sp']==0,'零体力可支付免费移动');
$p = tr_search_player(109);
for($i=0;$i<26;$i++) move($i%2 ? 1 : 2,$p);
tr_search_check($p['sp']==100-$movesp && $p['clbpara']['tr_109']==25,'银之键仅前25次移动免费');
$p = tr_search_player(109); $now=$starttime+1500; move(2,$p);
tr_search_check($p['sp']==100-$movesp,'25分钟截止从开局计算');
$now=$starttime;
$ending_routes_v2=$club_skills=1;
$p = tr_search_player(109); $p['clbpara']['severe_inf']['lower']=1; $p['sp']=500;
calc_move_search_sp_cost($p,'move');
tr_search_check($p['sp']==100 && empty($p['clbpara']['tr_109']),'下肢破坏保留固定八成体力支出');
$ending_routes_v2=0;
$p = tr_search_player(110);
foreach(array(20,12,18,3,12) as $town) move($town,$p);
tr_search_check($p['ss']==580 && $p['mss']==580,'入场加150，四镇各一次，重访不重复恢复歌魂');
$p = tr_search_player(110); $now=$starttime+3300; move(3,$p);
tr_search_check($p['ss']==180,'55分钟截止后到镇无效');
$now=$starttime;

$p = tr_search_player(77); $other = array('pid'=>2,'type'=>0,'name'=>'对手','hp'=>100,'killnum'=>0);
$log = ''; title_search_meet($p,$other);
$other['killnum']=1; $other['type']=90; title_search_meet($p,$other);
tr_search_check(!$p['rage'] && !$log,'未击杀者和 NPC 均不触发黄雀');
$other['type']=0; title_search_meet($p,$other); title_search_meet($p,$other);
tr_search_check($p['rage']==20 && substr_count($log,'螳螂在前')===1,'有击杀记录的玩家只提醒一次');
$log=''; $p=tr_search_player(77); title_battle_prepare($p,$other,false,1);
tr_search_check(!$log && $p['rage']==20 && strpos($p['logsave'],'螳螂在前')!==false,'被别人发现时提示只写入佩戴者的战报');

function tr_search_escape(&$p,$other,$state)
{
	$GLOBALS['action'] = $p['action'] = $state;
	$GLOBALS['bid'] = $p['bid'] = $other['pid'];
	$GLOBALS['clbpara'] = &$p['clbpara'];
	return \revbattle\escape_from_enemy($p,$other);
}
$chase_escape_obbs=50; $roll=99;
$p = tr_search_player(65);
tr_search_check(tr_search_escape($p,$other,'enemy') && empty($p['clbpara']['tr_65']),'普通成功逃跑不扣次数');
$p['clbpara']['hydraulic_mark']=1;
tr_search_check(!tr_search_escape($p,$other,'pchase') && empty($p['clbpara']['tr_65']),'禁止逃跑时不消耗、不强行逃跑');
unset($p['clbpara']['hydraulic_mark']);
tr_search_check(tr_search_escape($p,$other,'pchase') && tr_search_escape($p,$other,'dfight') && !tr_search_escape($p,$other,'dfight'),'只逆转前两次失败');
$p = tr_search_player(116); $p['clbpara']['wire']=1;
foreach(range(0,10) as $i) {
	$other['type']=90+($i%3);
	if(!tr_search_escape($p,$other,'enemy')) throw new Exception('主动离开失败');
}
tr_search_check($p['sp']==400 && !tr_search_escape($p,$other,'pchase'),'三类目标主动离开仅前十次回体，被追击不算');
$p['clbpara']['achvars']['kill_minion']=1;
tr_search_check(!tr_search_escape($p,$other,'enemy'),'击杀其中之一后不能再直接离开');
unset($clbpara);

$p = tr_search_player(84); $roll=0; $trap_max_obbs=100;
$mine = array('tid'=>42,'itm'=>'测试陷阱','itmk'=>'TO','itme'=>20,'itms'=>1,'itmsk'=>'1','itmpara'=>'{"phosphorus":1}');
$db->trap = array($mine); $db->stale = true;
discover(0,$p);
tr_search_check(empty($p['clbpara']['tr_84']) && !$p['itms0'],'已被取走的陷阱不回收');
$db->stale = false;
foreach(array(array('itmsk'=>'2'),array('itmk'=>'TOe')) as $change) {
	$db->trap=array($change+$mine);
	discover(0,$p);
	tr_search_check(empty($p['clbpara']['tr_84']),'他人布置或特殊陷阱不消耗回收次数');
	$p['itms0']=0;
}
for($i=0;$i<2;$i++) {
	$db->trap = array($mine); discover(0,$p);
	tr_search_check($mode==='itemfind' && $p['itmk0']==='TN' && !$p['itmsk0'] && $p['itmpara0']===$mine['itmpara']
		&& $p['hp']==600 && empty($p['clbpara']['phosphorus_burn']) && !$db->trap,'本人普通陷阱回收保留属性且无伤害');
	$p['itms0']=0;
}
$db->trap = array($mine); discover(0,$p);
tr_search_check($p['clbpara']['tr_84']==2 && strpos($log,'「自己人」')!==false && substr_count($log,'「自己人」')===2,'第三次回到原陷阱判定');
$trap_max_obbs = 0;

function tr_search_scan(&$p,$old=false)
{
	ob_start();
	if($old) item_radar_old(6,$p);
	else item_radar_new(6,$p);
	ob_end_clean();
}
$p = tr_search_player(48);
$p['club']=7; mt_srand(0); tr_search_scan($p);
tr_search_check($p['itme6']==1 && empty($p['clbpara']['tr_48']),'锡安省电不扣补电次数');
$p['club']=0; tr_search_scan($p); tr_search_scan($p,true); tr_search_scan($p);
tr_search_check($p['itme6']==1 && $p['clbpara']['tr_48']==3,'新旧探测器共享三次补电');
tr_search_scan($p); tr_search_scan($p);
tr_search_check(!$p['itme6'] && $p['clbpara']['tr_48']==3,'耗尽次数与电量后不能再补电');

$a = tr_search_player(86); $b = tr_search_player(87);
$club=7; $hack_obbs=100; $syschatinfo['hack']=array(); $clbpara=array();
$itm1='移动PC'; $itms1=1; $itme1=0; hack(1);
tr_search_check(empty($gamevars['tr_86']) && !$hack,'无电 PC 不触发入侵奖励');
$itme1=3; hack(1); save_gameinfo(); load_gameinfo();
title_search_sync($a); title_search_sync($a);
$late = tr_search_player(86); title_search_sync($late);
tr_search_check($a['itme6']==2 && $late['itme6']==1,'首个成功入侵只为在场玩家的探测器补电一次');
$hack=0; save_gameinfo(); load_gameinfo();
tr_search_scan($b); save_gameinfo(); tr_search_scan($b);
tr_search_check($b['sp']==150 && !$b['itme6'],'开放后仅首次扫描免费并回体，重新锁定不失效');
for($i=0;$i<5;$i++) {
	$hack=0; save_gameinfo(); $hack=1; save_gameinfo(); $b['itme6']=1;
	tr_search_scan($b,true);
}
tr_search_check($b['sp']==350 && !$b['itme6'] && $b['clbpara']['tr_87']['used']==5,'重新开放最多享受五次');

$p = tr_search_player(89); $hack=0; $weather=14; save_gameinfo(); $weather=0; save_gameinfo();
search($p);
tr_search_check(empty($p['wp']),'特殊天气与重复保存不发奖励');
$clbpara['achvars']['wthchange']=0; wthchange('驱云弹','1',1,$p); load_gameinfo();
$p['pls']=0; search($p);
tr_search_check(empty($p['wp']),'被禁区阻止的探索不消耗机会');
$p['pls']=1; search($p);
tr_search_check(empty($p['wp']),'探索扑空保留天气课机会');
$item_obbs=100; ob_start();
search($p);
$p['clbpara']=get_clbpara(json_encode($p['clbpara']));
search($p); ob_end_clean();
tr_search_check($p['wp']==15 && $p['wf']==15 && $p['sp']==150-4*$movesp,'普通天气改变后首次成功探索加六熟与体力');
ob_start();
for($i=2;$i<=7;$i++) { $weather=$i; save_gameinfo(); search($p); }
ob_end_clean(); $item_obbs=0;
tr_search_check($p['wp']==90 && $p['clbpara']['tr_89']['used']==6,'天气奖励最多六次');
$p=tr_search_player(89); $weather=11; save_gameinfo();
$item_obbs=100; ob_start(); search($p); ob_end_clean(); $item_obbs=0;
tr_search_check($p['pls']==2 && $p['wp']==15,'龙卷风移位后探索确有发现也算成功');

$a = tr_search_player(90); $b = tr_search_player(91);
// 不向真实站点投放 NPC，只模拟破灭之诗生效后写入的房间次数。
$gamevars['tr_90']=1; save_gameinfo(); load_gameinfo();
foreach(array(1,2) as $i) { title_search_sync($a); title_search_sync($b); }
tr_search_check($a['ss']==180 && $a['mss']==180 && $b['sp']==500 && $b['rage']==60,'破灭之诗奖励不因刷新重复');
$a = tr_search_player(90); $b = tr_search_player(91); $gamevars['tr_90']++;
title_search_sync($a); title_search_sync($b);
tr_search_check($a['ss']==180 && !$b['rage'],'后入场只算亲历的破灭之诗，不追发本局首诗奖励');
$weather=0;
$p=tr_search_player(109); $p['clbpara']['skill']=array(); move(2,$p);
tr_search_check($p['sp']==100-$movesp && empty($p['clbpara']['tr_109']),'没有技能时头衔编号不能单独触发效果');
$current_ruleset_config['title_system']=1;
$p = tr_search_player(109); move(2,$p);
tr_search_check($p['sp']==100-$movesp && empty($p['clbpara']['tr_109']),'仅展示头衔的房间不触发效果');
