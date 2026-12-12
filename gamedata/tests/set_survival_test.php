<?php
if(!defined('IN_GAME')) exit('Access Denied');
if(!defined('GAME_ROOT')) define('GAME_ROOT',dirname(__DIR__,2).DIRECTORY_SEPARATOR);
if(!defined('CURSCRIPT')) define('CURSCRIPT','command');
error_reporting(E_ALL);

function survival_check($ok,$msg)
{
	if(!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); }
	echo "PASS: $msg\n";
}

// 只替换站点数据库和随机 AI 事件。探索、道具消耗、包扎和套装刷新使用正式函数。
class SurvivalDb
{
	public $item = array(), $enemy = array(), $queries = 0;
	function query($sql) {
		$this->queries++;
		if(strpos($sql,'SELECT * FROM test_mapitem') === 0) return $this->item;
		if(strpos($sql,'DELETE FROM test_mapitem') === 0) { $this->item = array(); return true; }
		if(strpos($sql,'SELECT * FROM test_players') === 0) return $this->enemy;
		throw new Exception($sql);
	}
	function num_rows($rows) { return count($rows); }
	function data_seek($rows,$offset) {}
	function fetch_array($rows) { return $rows[0]; }
}
function fetch_playerdata_by_pid($pid) { return $GLOBALS['db']->enemy[0]; }
function ruleset_ai_event_hook($rate,&$data) { return true; }
function lost_searchmemory($key,&$data) {}
function get_safe_plslist($mode) { return array(2); }
function diceroll($max) { return $max; }

$db = new SurvivalDb();
$tablepre = 'test_'; $gamecfg = 1; $now = 1000; $gamestate = 20;
$gamevars = $pls_bgm = array(); $log = '';
require GAME_ROOT.'include/global.func.php';
require GAME_ROOT.'include/game/revclubskills.func.php';
require GAME_ROOT.'include/game/search.func.php';
require GAME_ROOT.'include/game/item.poison.php';
require GAME_ROOT.'include/game/special.func.php';
include config('resources'); include config('gamecfg'); include config('combatcfg'); include config('clubskills');

function survival_player($equipment)
{
	$p = array('pid'=>1,'name'=>'测试','pass'=>'test','type'=>0,'club'=>0,'nick'=>0,'pose'=>1,'tactic'=>4,
		'pls'=>1,'pgroup'=>0,'horizon'=>0,'hp'=>600,'mhp'=>800,'sp'=>1,'msp'=>200,'inf'=>'','action'=>'','bid'=>0,
		'itm0'=>'','itmk0'=>'','itme0'=>0,'itms0'=>0,'itmsk0'=>'','itmpara0'=>'',
		'clbpara'=>array('skill'=>array(),'randver1'=>1,'randver2'=>1,'quest'=>array('cooldown'=>array('assign'=>2000))));
	foreach(get_equip_list() as $key) {
		$p[$key]=$p[$key.'k']=$p[$key.'sk']=$p[$key.'para']='';
		$p[$key.'e']=$p[$key.'s']=0;
		if(isset($equipment[$key])) list($p[$key],$p[$key.'k'],$p[$key.'s'])=$equipment[$key];
	}
	reload_equip_items($p);
	reload_set_items($p);
	return $p;
}

$arealist = array(0,1,2); $areanum = $hack = $weather = $event_obbs = $trap_max_obbs = 0;
$pose_find_modifier[1] = -200; $item_obbs = 0;
$jm = survival_player(array('wep'=>array('寂寞','WK',5),'arh'=>array('寂寞','DH',5),
	'ara'=>array('寂寞','DA',5),'arf'=>array('寂寞','DF',5)));
$p = $jm; $log = ''; search($p);
survival_check($p['hp']==600 && strpos($log,'你搜了个寂寞')!==false,'原地扑空返还生命');
$p = $jm; $p['sp']=100; search($p);
survival_check($p['hp']==600 && $p['sp']==100-$movesp,'正常消耗体力不返还');
$p = $jm; $p['horizon']=1; search($p);
survival_check($p['hp']==600-$movesp,'视界反转直接消耗生命不返还');
$p = $jm; move(2,$p);
survival_check($p['pls']==2 && $p['hp']==600-$movesp,'主动移动未发现目标不返还');
$p = $jm; $weather=11; search($p);
survival_check($p['pls']==2 && $p['hp']==600-$movesp,'龙卷风移位不算原地探索');
$p = $jm; $p['hp']=$movesp; $log=''; search($p);
survival_check($p['hp']==$movesp && strpos($log,'你搜了个寂寞')===false,'无法支付探索消耗时不能凭空恢复');
$p = $jm; $p['inf']='pu'; $weather=13; $other=$p;
$other['arfs']=0; reload_set_items($other);
mt_srand(17); search($p); mt_srand(17); search($other);
survival_check($p['hp']<600 && $p['hp']==$other['hp']+$movesp,'保留冰雹、中毒、烧伤伤害，缺件无返还');
$weather=0; $item_obbs=100;
$p=$jm; search($p);
survival_check($p['hp']==600,'地图无物品也算落空');
$db->item[]=array('iid'=>1,'itm'=>'面包','itmk'=>'HH','itme'=>20,'itms'=>1,'itmsk'=>'','itmpara'=>'');
$p=$jm; search($p);
survival_check($p['hp']==600-$movesp && $p['itm0']==='面包','成功发现物品不返还');
$pose_find_modifier[1]=200; $enemy_obbs=0;
$p=$jm; search($p);
survival_check($p['hp']==600,'空地图无人也算落空');
$db->enemy[]=array('pid'=>2,'name'=>'隐身者','hp'=>100,'type'=>0,'horizon'=>0,'artk'=>'','pose'=>1,'tactic'=>4,'pls'=>1,'clbpara'=>array());
$p=$jm; $log=''; $db->queries=0; search($p);
survival_check($p['hp']==600 && !$p['bid'] && strpos($log,'隐身者')===false && $db->queries===1,'隐藏未遇与无人同判，不追加探测');

$p = survival_player(array('wep'=>array('节操炸弹','WD',5),'arb'=>array('节操','DB',5),'arh'=>array('节操','DH',5),
	'ara'=>array('节操','DA',5),'arf'=>array('节操','DF',5),'art'=>array('节操','A',2)));
$p['itm0']='节操'; $p['itmk0']='PB'; $p['itme0']=120; $p['itms0']=3; $p['itmpara0']='{"test":1}';
$p['itmsk0']='73';
item_poison(0,$p);
survival_check($p['hp']==600 && $p['sp']==1 && $p['inf']==='' && $p['itms0']==2 && $p['arts']==1 && $p['itmpara0']==='{"test":1}','吐出毒补给消耗一份和饰品一耐，不恢复不染毒');
$p['inf']='p'; $p['clbpara']['c25_poison_owner']=42; item_poison(0,$p);
survival_check($p['hp']==600 && $p['inf']==='p' && $p['clbpara']['c25_poison_owner']==42 && !$p['arts'] && !in_array('set_jc',$p['clbpara']['skill']),'保留原中毒归属，节操破损立即失效');
$p['inf']=''; $p['itmsk0']=''; reload_set_items($p); item_poison(0,$p);
survival_check($p['hp']==480 && $p['inf']==='p' && !$p['itms0'] && !$p['itmpara0'],'重载后缺件中毒，最后一份完整清空');

$nurse=array('arh'=>array('护士帽','DH',8),'arb'=>array('白衣','DB',2),'wep'=>array('针筒','WK',2));
$pdata=survival_player($nurse);
$inf=&$pdata['inf']; $sp=&$pdata['sp']; $clbpara=&$pdata['clbpara']; $club=&$pdata['club'];
$inf='hfab'; $clbpara['boon_bandage_left']=1; chginf('h');
survival_check($inf==='fab' && $pdata['arbs']==2 && !$clbpara['boon_bandage_left'],'先用免费包扎');
$sp=$inf_sp+1; chginf('f');
survival_check($inf==='ab' && $sp==1 && $pdata['arbs']==2,'体力足够时不撕白衣');
$sp=$inf_sp; chginf('a'); chginf('a');
survival_check($inf==='b' && $sp==$inf_sp && $pdata['arbs']==1,'体力不足时包扎单处伤口，重复包扎不耗耐');
chginf('b');
survival_check($inf==='' && $pdata['arb']===$noarb && !array_intersect(array('set_nurse','set_bandage'),$clbpara['skill']),'白衣破损后两项技能立即失效');
$p=survival_player($nurse); $p['inf']='f';
survival_check(!set_nurse_cure($p) && $p['weps']==2,'无异常时不耗针筒');
$p['inf']='fwuip'; $p['clbpara']['c25_poison_owner']=42; $p['clbpara']['phosphorus_burn']=2;
survival_check(set_nurse_cure($p) && $p['inf']==='fwui' && $p['weps']==1 && !isset($p['clbpara']['c25_poison_owner']),'优先解毒且只解一项');
survival_check(set_nurse_cure($p) && $p['inf']==='fwi' && !isset($p['clbpara']['phosphorus_burn']) && $p['wep']===$nowep && !in_array('set_nurse',$p['clbpara']['skill']),'其次治烧伤，针筒耗尽恢复空手并立即撤技');
reload_set_items($p);
survival_check(!set_nurse_cure($p) && $p['inf']==='fwi' && set_skill_equipped($p,'set_bandage'),'重载后仅保留衣帽效果，重复打针失败');
$pdata=survival_player($nurse);
$clbpara=&$pdata['clbpara']; $club=&$pdata['club']; $pdata['inf']='wie'; $pdata['itm0']='面包'; $pdata['itms0']=1;
upgclbskills('set_nurse');
survival_check($pdata['inf']==='we' && $pdata['weps']==1 && $pdata['itm0']==='面包' && $pdata['itms0']==1,'主动技能入口可用，待拾取物品保持原状');
upgclbskills('set_nurse'); upgclbskills('set_nurse');
survival_check($pdata['inf']==='w' && $pdata['wep']===$nowep,'主动技能重复提交不能透支已耗尽的针筒');
unset($nurse['arh']); $p=survival_player($nurse); $p['inf']='p';
survival_check(!set_nurse_cure($p) && !set_skill_equipped($p,'set_bandage') && $p['weps']==2,'针筒和白衣不能代替护士帽');
