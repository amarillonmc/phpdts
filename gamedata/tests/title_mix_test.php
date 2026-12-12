<?php
if(!defined('IN_GAME')) exit('Access Denied');
if(!defined('GAME_ROOT')) define('GAME_ROOT',dirname(__DIR__,2).DIRECTORY_SEPARATOR);
if(!defined('CURSCRIPT')) define('CURSCRIPT','command');

// 真实配方、同调、成就、道具和演唱。用内存账号保留成就进度，骰点只控制福袋档位。
function mix_assert($ok,$msg) {
	if(!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); }
	echo "PASS: $msg\n";
}
function config($file,$version=1) { return GAME_ROOT."gamedata/cache/{$file}_{$version}.php"; }
function get_clbpara($v) { return is_array($v) ? $v : (json_decode($v,true) ?: array()); }
function get_itmpara($v) { return get_clbpara($v); }
function get_itmsk_array($v) { return preg_split('//u',$v,-1,PREG_SPLIT_NO_EMPTY); }
function openfile($file) { return file($file,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES); }
function addnews(...$args) { global $news; $news[] = $args; }
function addnoise(...$args) {}
function save_gameinfo() {}
function diceroll($max) { global $roll; return $roll; }
class TitleMixDb {
	public $ach = '';
	function array_insert($table,$row) { if($table !== 'test_chat') throw new Exception($table); }
	function result($row,$index) { return $row; }
	function query($sql) {
		if(strpos($sql,'SELECT achrev ') === 0) return $this->ach;
		if(preg_match("/^UPDATE test_users SET achrev='(.*)' WHERE username='Mixer'$/",$sql,$m)) $this->ach = $m[1];
		elseif(strpos($sql,'UPDATE test_users SET credits') !== 0 && strpos($sql,'INSERT INTO test_') !== 0) throw new Exception($sql);
	}
}
function mix_player($id) {
	$p = array('pid'=>1,'name'=>'Mixer','nick'=>$id,'type'=>0,'club'=>0,'clbstatusa'=>0,'hp'=>500,'sp'=>300,
		'mhp'=>1000,'msp'=>1000,'inf'=>'','money'=>0,'art'=>'','arts'=>0,'wep'=>'拳头','wk'=>0,'wc'=>0,'wd'=>0,
		'clbpara'=>array('skill'=>array('tl_reward_'.$id),'BGMBrand'=>'','achvars'=>array('gacha_sr'=>0,'gacha_ssr'=>0)));
	for($i=0;$i<=6;$i++) {
		foreach(array('itm','itmk','itmsk','itmpara') as $k) $p[$k.$i] = '';
		$p['itme'.$i] = $p['itms'.$i] = 0;
		if($i < 6) $p['element'.$i] = 0;
	}
	return $p;
}
function mix_slot(&$p,$i,$name,$kind,$effect=1,$uses=1,$attr='') {
	$p['itm'.$i] = $name; $p['itmk'.$i] = $kind; $p['itme'.$i] = $effect;
	$p['itms'.$i] = $uses; $p['itmsk'.$i] = $attr; $p['itmpara'.$i] = '';
}
function mix_globals() {
	global $pdata;
	// command.php 的物品栏与 $pdata 是同一份引用，itemreduce、poison 直接读全局槽位。
	foreach($pdata as $k=>&$value) $GLOBALS[$k] = &$value;
}
$db = new TitleMixDb;
$gamecfg = 1; $gtablepre = $tablepre = 'test_'; $log = ''; $starttime = 1000; $now = 1900; $nosta = '∞';
$gamevars = $news = $ex_wep_dmg = array(); $elements_info = range(0,5);
require GAME_ROOT.'include/resources.func.php';
require GAME_ROOT.'include/game/fcg_skills.func.php';
require GAME_ROOT.'include/game/itemmix.func.php';
require GAME_ROOT.'include/game/clubslct.func.php';
require GAME_ROOT.'include/game/item.club_card.php';
require GAME_ROOT.'include/game/item.giftbox.php';
require GAME_ROOT.'include/game/item.tool.php';
require GAME_ROOT.'include/game/item2.func.php';
require GAME_ROOT.'include/game/item.recovery.php';
require GAME_ROOT.'include/game/item.poison.php';
require GAME_ROOT.'include/game/song.inc.php';

$pdata = mix_player(36);
for($i=1;$i<=2;$i++) {
	mix_slot($pdata,1,'救世龙 ★1','WC01',100,50,'Ms');
	mix_slot($pdata,2,'阿尔法大日 ★9','WC09',33,99,'ebrj');
	mix_globals();
	itemmix_rev(array(1,2),0);
	if($i == 1) mix_assert($pdata['itm1'] === '流星龙 ★10' && $pdata['itmk1'] === 'WC10' && $pdata['itme1'] == 700
		&& $pdata['itms1'] === '∞' && $pdata['itmsk1'] === 'crj' && $pdata['itmpara1'] === '' && $news[0][3] === $pdata['itm1'],'首次十星同调只生成、广播真卡');
	$pdata = json_decode(json_encode($pdata),true);
}
mix_assert($pdata['itm1'] === '流星龙 ★10 -仮' && $pdata['wc'] == 60 && fetch_achievement_rev(41,'Mixer') == 1,'重读后同调不重复认证，成就只计一次');

$pdata = mix_player(28);
mix_slot($pdata,1,'冰封的『Oathkeeper』','WK');
mix_slot($pdata,2,'火把','WP');
mix_globals();
itemmix_rev(array(1,1));
mix_assert(empty($pdata['clbpara']['tr_28']) && $pdata['itm2'] === '火把','无效合成不消费机会');
itemmix_rev(array(1,2));
mix_assert($pdata['itm1'] === '『Oblivion』' && $pdata['itmsk1'] === 'i' && $pdata['itm2'] === '『Oathkeeper』','解冻首把后送另一把');
itemmix_rev(array(1,2));
mix_assert($pdata['itm1'] === '『Two Become One』' && !$pdata['itms2'],'两把可以直接合二为一');
$p = mix_player(25);
mix_slot($p,0,'Azurewrath','WK',50,9999,'Nrci');
$current_ruleset_config = array('title_system'=>1);
itemmix_title_reward($p,false);
$current_ruleset_config = array('title_system'=>2);
$p['clbpara']['skill'] = array();
itemmix_title_reward($p,false);
mix_assert($p['itme0'] == 50 && empty($p['clbpara']['tr_25']),'禁用头衔或仅有头衔编号都不能触发加成');
foreach(array(25=>array('Azurewrath','itme0',30),27=>array('『Oblivion』','wk',25),
	32=>array('☆金色闪光☆','itms0',2),39=>array('莫洛托夫鸡尾酒','itms0',20),42=>array('★BIUBIUBIU★','wd',60)) as $id=>$row) {
	$p = mix_player($id);
	mix_slot($p,0,$row[0],'WK');
	$before = $p[$row[1]];
	itemmix_title_reward($p,false);
	$p = json_decode(json_encode($p),true);
	itemmix_title_reward($p,false);
	mix_assert($p[$row[1]] === $before+$row[2],'指定合成只加成一次 '.$row[0]);
}
$p = mix_player(106);
mix_slot($p,0,'火符「Agni Shine」','WF');
$now++;
itemmix_title_reward($p,false);
mix_assert(!$p['itms1'],'十五分钟后不能借阅');
$now--;
itemmix_title_reward($p,true);
itemmix_title_reward($p,true);
mix_assert($p['itms1'] === '∞' && fcg_phantom($p['itmpara1']) && !empty($p['clbpara']['tr_106'])
	&& strpos($p['itm1'],'Agni Shine') === false && !$p['itms2'],'第900秒附送不同正符，幻影素材仍绑定，无重复发放');

$p = mix_player(74);
mix_slot($p,1,'「元素大师」称号卡','ZB',20);
item_club_card(1,$p);
$notes = array_keys($p['clbpara']['elements']['info']['sd']);
mix_assert($p['club'] == 20 && $p['clbpara']['elements']['info']['d']['d1'] && count($notes) == 2
	&& !array_diff($notes,array('sd3','sd4','sd5','sd6','sd7','sd8'))
	&& min($p['element0'],$p['element1'],$p['element2'],$p['element3'],$p['element4'],$p['element5']) == 100,
	'元素口袋保留初始配方和随机元素，另送六色各100与两条随机次要组合');
$p = json_decode(json_encode($p),true);
$p['club'] = 0;
mix_slot($p,1,'「元素大师」称号卡','ZB',20);
item_club_card(1,$p);
$total = 0;
for($i=0;$i<6;$i++) $total += $p['element'.$i];
mix_assert($total >= 1600 && $total <= 1610 && substr_count($log,'失而复得的口袋') == 1,'重读后二次入社只有原来的初始元素');

$pdata = mix_player(82); $itmp = 1;
mix_slot($pdata,1,'毒药','Y',1,7);
mix_slot($pdata,2,'面包','HH');
mix_globals();
$pdata['art'] = '妖精的羽翼'; poison(2);
mix_assert(!$pdata['itms3'],'净化不触发留样');
$pdata['art'] = ''; poison(2); poison(2);
mix_assert($pdata['itmk2'] === 'PH' && $pdata['itmk3'] === 'HH' && $pdata['itme3'] === 100
	&& $pdata['itms3'] === 1 && !$pdata['itms4'],'毒补给和无毒留样分开，再次下毒不发');
for($i=0;$i<3;$i++) {
	mix_slot($pdata,2,'水','HS');
	poison(2);
}
mix_assert($pdata['clbpara']['tr_82'] === 3 && $pdata['itmk5'] === 'HS' && !$pdata['itms6'],'留样上限三次');
$pdata = mix_player(82);
mix_slot($pdata,1,'毒药','Y',1,3);
for($i=2;$i<=6;$i++) mix_slot($pdata,$i,'面包','HH');
mix_globals();
poison(2); poison(3);
mix_assert($pdata['itm0'] === '安全口粮' && $pdata['clbpara']['tr_82'] == 1,'满包时放入空手，手中已有物品就保留机会');
poison(4);
mix_assert($pdata['itm1'] === '安全口粮' && $pdata['clbpara']['tr_82'] == 2,'毒药用完腾出的格子可以收取留样');

foreach(array('p0P'=>array(93,550,300),'p0G'=>array(93,551,0),'p0D'=>array(94,550,600),'p0F'=>array(94,888,300),
	'p0K'=>array(94,889,0),'p0C'=>array(94,550,0)) as $kind=>$case) {
	list($id,$roll,$expected) = $case;
	$p = mix_player($id);
	if($kind === 'p0C') $p['clbpara']['opened_pack'] = '前一袋';
	mix_slot($p,1,'测试福袋',$kind);
	item_giftbox(1,$p);
	mix_assert($p['money'] == $expected && $p['itm1'] && ($kind !== 'p0C' || $p['itm1'] === '乌黑的脸'),'福袋保留原物及补款 '.$kind);
}

$p = mix_player(100);
$p['sp'] = $p['msp'];
mix_slot($p,1,'桔黄色的果酱','HS',150);
item_recovery_stamina(1,$p);
mix_assert(empty($p['clbpara']['tr_100']) && $p['itms1'] == 1,'满体时不能吃果酱，不消耗奖励');
$p['sp'] = 300;
mix_slot($p,1,'像围棋子一样的饼干','HB',10,2);
item_recovery_both(1,$p); item_recovery_both(1,$p);
mix_assert($p['hp'] == 720 && $p['sp'] == 520,'连续吃饼干只奖励一次');
mix_slot($p,1,'桔黄色的果酱','PS',50);
item_poison(1,$p);
mix_assert($p['hp'] == 870 && $p['sp'] == 720 && substr_count($log,'完食') == 1,'毒果酱存活后恢复，第二种盖章');
$p = mix_player(122);
mix_slot($p,1,'退信','Y');
item_tool(1,$p);
item_recovery_health(1,$p);
mix_assert($p['hp'] == 605 && !$p['itms1'],'退信原地拆成可用一次的纸巾');

$pdata = mix_player(125);
$pdata += array('ss'=>232,'mss'=>500,'rp'=>0,'pls'=>12);
$pdata['clbpara']['showcase'] = 1;
$plsinfo = array(20=>'春之镇',12=>'夏之镇',18=>'秋之镇',3=>'雪之镇',1=>'其他地点');
sing('一剪梅');
mix_assert(empty($pdata['clbpara']['tr_125']),'歌魂不足不触发返场');
$pdata['ss'] = 500; $pdata['pls'] = 1;
sing('一剪梅');
mix_assert(empty($pdata['clbpara']['tr_125']) && $pdata['ss'] == 267,'其他地点唱歌不返还');
$pdata['pls'] = 12; $pdata['pgroup'] = 1;
sing('一剪梅');
mix_assert(empty($pdata['clbpara']['tr_125']) && $pdata['ss'] == 34,'隐藏地图同编号不算四镇');
$pdata['pgroup'] = 0; $pdata['ss'] = 267;
sing('一剪梅'); sing('一剪梅');
mix_assert($pdata['ss'] == 34 && substr_count($log,'春之镇、秋之镇、雪之镇传来和声') == 1,'四镇只返还首唱的实际歌魂');
