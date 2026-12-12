<?php
if(!defined('IN_GAME')) exit('Access Denied');
if(!defined('GAME_ROOT')) define('GAME_ROOT',dirname(__DIR__,2).DIRECTORY_SEPARATOR);
if(!defined('CURSCRIPT')) define('CURSCRIPT','game');

// 真实套装、残响、成就及头衔函数。房间及账号仅保存在内存中。
function season_assert($ok,$msg) {
	if(!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); }
	echo "PASS: $msg\n";
}
function config($file,$version=1) {
	global $legacy;
	$path = GAME_ROOT."gamedata/ruleset/YELLOWKNIFE/cache/{$file}_{$version}.php";
	return $legacy && is_file($path) ? $path : GAME_ROOT."gamedata/cache/{$file}_{$version}.php";
}
function get_clbpara($v) { return is_array($v) ? $v : (json_decode($v,true) ?: Array()); }
function get_itmsk_array($v) { return preg_split('//u',$v,-1,PREG_SPLIT_NO_EMPTY); }
function save_gameinfo() { global $saves,$saved,$gamevars; $saves++; $saved = json_encode($gamevars); }
function fetch_userdata_by_username($name) { global $db; return $db->user; }
class SeasonTestDb {
	public $user = Array('achrev'=>'','nicksrev'=>'','daily'=>'','credits2'=>0);
	function result($result,$row) { return $result; }
	function query($sql) {
		if(preg_match("/^SELECT (achrev|daily) FROM test_users WHERE username = 'Singer'$/",$sql,$m)) return $this->user[$m[1]];
		if(preg_match("/^UPDATE test_users SET (achrev|nicksrev)='(.*)' WHERE username='Singer'$/",$sql,$m)) $this->user[$m[1]] = $m[2];
		elseif(preg_match("/^UPDATE test_users SET credits2=credits2\+(\d+) WHERE username='Singer'$/",$sql,$m)) $this->user['credits2'] += (int)$m[1];
		else throw new Exception($sql);
	}
}

$db = new SeasonTestDb;
$gtablepre = 'test_'; $gamecfg = 1; $now = 1000; $nosta = '∞'; $nowep = '拳头'; $log = ''; $saves = 0; $gamevars = Array();
require GAME_ROOT.'include/resources.func.php';
require GAME_ROOT.'include/game/achievement.func.php';
require GAME_ROOT.'include/game/titles.func.php';
require GAME_ROOT.'include/game/itemmain.func.php';
require GAME_ROOT.'include/game/revclubskills.func.php';
require GAME_ROOT.'include/game/song.inc.php';
require config('clubskills');
require config('titles');

$pdata = Array('name'=>'Singer','type'=>0,'hp'=>1,'ss'=>0,'mss'=>0,'club'=>0,'clbpara'=>Array(),
	'wep'=>'好人卡13连击','wepk'=>'WC','weps'=>13,'wepe'=>13,'wepsk'=>'','weppara'=>'',
	'arb'=>'【春雨夏海，秋叶冬雪】','arbk'=>'DB','arbs'=>600,'arbe'=>600,'arbsk'=>'ZBb');
reload_set_items($pdata);
$pdata['clbpara']['setitems']['season'] = 2;
check_misc_achievement_rev($pdata);
season_assert(!fetch_achievement_rev(208,'Singer') && !set_season_perform($pdata) && !$saves,'单件装备、过期件数不能刷收集或发动巡演');
season_assert(achievement_set_names(Array('card','old','season','season',Array())) === Array('season'=>'四季巡演'),'旧收藏过滤坏索引、单件和重复编号');

$pdata['wep'] = '四季流转的咏叹调'; $pdata['wepk'] = 'WP'; $pdata['wepe'] = 750;
$pdata['weps'] = 2; $pdata['wepsk'] = 'N'; $pdata['weppara'] = Array('test'=>1);
reload_set_items($pdata);
check_misc_achievement_rev($pdata);
check_misc_achievement_rev($pdata);
season_assert(fetch_achievement_rev(208,'Singer') === Array('season') && $db->user['credits2'] === 233 && !check_achievement_rev(506,'Singer'),'穿齐只计一次收集，未巡演不解锁隐藏成就');

$world = song_echo_place('一剪梅',233,1,true);
$other = song_echo_place('Crow Song',90,7);
song_echo_place('恋歌',98,20);
song_echo_place('Alicemagic',30,12);
$saves = 0; $log = ''; $clbpara = &$pdata['clbpara']; $club = &$pdata['club'];
upgclbskills('set_season');
season_assert($saves === 1 && strpos($log,'四个季节同时到来了') !== false,'通过主动技能无歌魂也能巡演，四镇一起保存');
$gamevars = json_decode($saved,true);
season_assert($gamevars['worldecho'] === $world && $gamevars['songecho'][7] === $other && $gamevars['songecho'][20]['resonance'] === 1 && !$gamevars['songecho'][12]['resonance'],'同曲共鸣、异曲覆盖，保留其余地点与全岛残响');
season_assert($pdata['wep'] === '拳头' && $pdata['weps'] === $nosta && !$pdata['wepe'] && !$pdata['wepsk'] && !$pdata['weppara'] && $pdata['arbs'] === 600
	&& !in_array('set_season',$pdata['clbpara']['skill']) && !$pdata['ss'] && empty($pdata['clbpara']['songbook']),'整件消耗、技能收回，不触发恋歌收益或学歌');
check_misc_achievement_rev($pdata);
$pdata = json_decode(json_encode($pdata),true);
season_assert(!set_season_perform($pdata) && $saves === 1,'重载后不能重复演出');
check_misc_achievement_rev($pdata);
season_assert(get_hidden_achtype()[506] === 'explore' && check_achievement_rev(506,'Singer') === 999 && fetch_achievement_rev(506,'Singer') === 1
	&& json_decode($db->user['nicksrev'],true)['nicks'] === Array(0,125) && $db->user['credits2'] === 233,'隐藏成就记录一次，头衔随账号保存');

$listener = Array('hp'=>1,'ss'=>0,'mss'=>0,'type'=>0,'clbpara'=>Array('echo_claimed'=>Array('world'=>$world['serial'])));
foreach(Array(20=>'花瓣',12=>'潮声',18=>'脚步声',3=>'雪地') as $place=>$word) {
	$log = ''; $before = $listener['ss'];
	song_echo_claim($listener,$place);
	$listener['clbpara'] = json_encode($listener['clbpara']);
	song_echo_claim($listener,$place);
	season_assert($listener['ss'] === $before + ($place == 20 ? 15 : 10) && substr_count($log,$word) === 1 && strpos($log,'《恋歌》') !== false,$word.'只出现一次，重载不重复领取');
}
$now += 450;
song_echo_claim($listener,20);
season_assert(empty($gamevars['songecho']),'四镇残响按各自的共鸣期限消失');

$legacy = true;
update_achievement_rev(208,'Singer',Array('season','card','old'));
foreach(Array('wep','arb','arh','ara','arf','art') as $slot) {
	$pdata[$slot] = $slot == 'wep' ? '节操炸弹' : '节操';
	$pdata[$slot.'s'] = 5;
}
reload_set_items($pdata);
check_misc_achievement_rev($pdata);
$collected = fetch_achievement_rev(208,'Singer');
season_assert($collected === Array('season','card','old','jc') && count(achievement_set_names($collected)) === 2 && check_achievement_rev(208,'Singer') === 1,'旧模式收集保留新版和旧编号，不把单件或未知记录计入奖励');

$legacy = false;
foreach(Array('fs2','fs3','fs4','fs5') as $sid) {
	foreach(get_set_items() as $slot=>$parts) {
		$piece = array_search($sid,$parts,true);
		if($piece !== false) $pdata[$slot] = $piece;
	}
	reload_set_items($pdata);
	check_misc_achievement_rev($pdata);
}
season_assert(check_achievement_rev(208,'Singer') === 999 && count(achievement_set_names(fetch_achievement_rev(208,'Singer'))) === 6
	&& $db->user['credits2'] === 233+234+235,'集齐3种、5种的奖励各发一次，达成后继续记录不同套装');
