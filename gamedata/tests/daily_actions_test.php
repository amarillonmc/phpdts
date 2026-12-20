<?php
if(!defined('IN_GAME')) exit('Access Denied');
define('GAME_ROOT',dirname(__DIR__,2).DIRECTORY_SEPARATOR);
define('C24_FIXTURES_ONLY',true);

// itemuse 会载入两个依赖相对路径 common.inc.php 的骰子模块，隔离站点和部署数据库。
$cwd=getcwd();
$temp=sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('phpdts-daily-');
mkdir($temp); mkdir($temp.'/include');
file_put_contents($temp.'/include/common.inc.php','<?php');
try {
	if(!chdir($temp)) throw new RuntimeException('无法进入临时目录');
	require GAME_ROOT.'include/game/dice.func.php';
	require GAME_ROOT.'include/game/fortune.func.php';
} finally {
	chdir($cwd); unlink($temp.'/include/common.inc.php'); rmdir($temp.'/include'); rmdir($temp);
}
require GAME_ROOT.'include/game.func.php';
require __DIR__.'/club24_test.php';
require __DIR__.'/daily_bingo_db.php';
require_once GAME_ROOT.'include/game/item.main.php';
require_once GAME_ROOT.'include/game/song.inc.php';

function openfile($file) { return file($file,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES); }
function systemputchat(...$args) {}
function storyputchat(...$args) {}

class DailyActionDb extends DailyBingoDb
{
	public $corpses=0, $maptrap=Array();
	function query($sql) {
		if(strpos($sql,'UPDATE test_players SET weps=') === 0) {
			$this->affected = $this->corpses;
			$this->corpses = 0;
			return true;
		}
		if(strpos($sql,'SELECT type,pls FROM test_players') === 0)
			return new C24Result(Array(Array('type'=>0,'pls'=>$GLOBALS['pls'])));
		if($sql === 'SELECT * FROM test_players WHERE type=98 LIMIT 1')
			return new C24Result(Array($this->players[98]));
		return parent::query($sql);
	}
}
function action_item(&$p,$name,$kind,$effect=1,$count=1,$key='') {
	c24_item($p,1,$name,$kind,$effect,$count,$key);
	itemuse(1,$p);
}
function action_done($p) {
	return fetch_achievement_rev(600,$p['name']);
}

$db = new DailyActionDb();
$p = c24_player(1);
$p['ss']=$p['mss']=1000;
$p['clbpara']['quest']['cooldown']['assign']=2000;
$p['clbpara']['showcase']=1;
c24_bind($p);
$groomid=0; $gamenum=1; $starttime=900;
$arealist=range(0,34); $areanum=$weather=$hack=0;
$event_obbs=$trap_max_obbs=$item_obbs=-1; $pose_find_modifier[1]=-200; $upexp=10000;
$mode='command'; $cmd='';

$db->board($p['name'],Array(604,607,608,610,703,717,605,606,609));
$gamestate=50;
action_item($p,'杏仁豆腐的ID卡','Y');
c24_assert($p['itms1']==1 && !action_done($p),'已在死斗中用卡不消耗、不点亮');
$gamestate=30; itemuse(1,$p);
c24_assert($gamestate==50 && !$p['itms1'] && action_done($p)==1,'实际开启死斗才计入');
$gamestate=20; $db->corpses=19;
action_item($p,'凸眼鱼','Y',1,4,99);
$db->corpses=1; itemuse(1,$p);
c24_assert(action_done($p)==1,'实际清掉19具与另一次1具不相加，也不看道具属性');
$db->corpses=20; itemuse(1,$p);
c24_assert(action_done($p)==2,'凸眼鱼一次清掉20具达标');

$p['clbpara']['achvars']['hack']=1; $p['clbpara']['achvars']['sing']=1;
check_misc_achievement_rev($p);
c24_assert(action_done($p)==2,'只保存旧入侵、歌唱记录不补发');
$p['club']=7; $hack_obbs=100;
action_item($p,'移动PC','EE',0);
c24_assert(action_done($p)==2,'没有电力的移动PC不计');
action_item($p,'移动PC','EE');
c24_assert($hack && action_done($p)==3,'入侵成功计入');
$p['club']=0; $p['ss']=0;
$p['clbpara']['randver1']=32; $p['clbpara']['randver2']=60;
move(20,$p); sing('一剪梅'); move(20,$p);
c24_assert(action_done($p)==3,'歌魂不足与重复到访同镇不计');
$p['ss']=1000; sing('一剪梅'); sing('一剪梅');
c24_assert(action_done($p)==4,'同镇连唱两首只完成一次唱歌');
$groomid=2;
move(12,$p); sing('一剪梅');
c24_assert(action_done($p)==5,'跨房到访两镇有效，跨房演唱两镇无效');
move(18,$p); sing('一剪梅');
c24_assert(action_done($p)==6,'同一房间同一局在两镇演唱有效');

$p=c24_player(2); c24_bind($p);
$db->board($p['name'],Array(701,702,705,706,707,708,709,710,711));
$weather=14; mt_srand(1);
action_item($p,'生命探测器','ER');
c24_assert(!action_done($p) && !$p['itme1'],'离子风暴让扫描失败，耗电也不计');
$weather=0; $p['club']=7; mt_srand(0);
ob_start(); action_item($p,'广域生命探测器','ER',1,1,2); ob_end_clean();
c24_assert(action_done($p)==1 && $p['itme1']==1,'显示扫描结果并省电仍计入');
$p['club']=0;
action_item($p,'解毒剂','Cp');
c24_assert(action_done($p)==1,'没有异常时空服药无效');
$p['inf']='apu'; action_item($p,'全恢复药剂','Ca');
c24_assert(action_done($p)==2 && $p['inf']==='a','一次用药解除两种异常只计一次，普通伤口仍保留');
action_item($p,'磨刀石','Y',4);
c24_assert(action_done($p)==2,'装备不匹配不算强化');
$p['wepk']='WK'; mt_srand(1);
action_item($p,'磨刀石','Y',4);
c24_assert(action_done($p)==3 && $p['wepe']==84,'实际磨刀成功才计入');
c24_item($p,2,'生命探测器','ER',$elec_cap,1,'');
action_item($p,'探测器电池','BR',2);
c24_assert(action_done($p)==3 && $p['itms1']==1,'满电不能充电');
$p['itme2']=0; itemuse(1,$p);
c24_assert(action_done($p)==4 && $p['itme2']==2,'真实充入电力');
$db->shopitem[1]=Array('sid'=>1,'kind'=>1,'num'=>1,'price'=>100,'area'=>0,'item'=>'电池','itmk'=>'BE','itme'=>1,'itms'=>1,'itmsk'=>'','itmpara'=>'');
$p['money']=99; itembuy(1,1,1,$p);
c24_assert(action_done($p)==4 && $db->shopitem[1]['num']==1,'钱不足不计购买');
$p['money']=100; itembuy(1,1,1,$p);
c24_assert(action_done($p)==5 && $p['itm1']==='电池' && !$db->shopitem[1]['num'],'购买成功、扣钱扣库存且得到商品');
$p['wp']=400; action_item($p,'《殴系指南》','VP',25);
c24_assert(action_done($p)==5 && $p['wp']<=400,'阅读无收益或倒扣熟练度不点亮');
$p['wp']=50; action_item($p,'《殴系指南》','VP',25);
c24_assert(action_done($p)==6 && $p['wp']==75,'实际读书提高熟练度');
action_item($p,'游戏王卡包','ygo');
c24_assert(action_done($p)==7 && $p['itmk1']==='X' && $p['itms1'],'打开游戏王卡包获得卡片');
$p['clbpara']['achvars']['wthchange']=0;
$weather=1; action_item($p,'驱云弹','EW',1,1,1);
$weather=14; action_item($p,'驱云弹','EW',1,1,1);
c24_assert(action_done($p)==7 && $weather==14,'天气相同或锁定不算改变');
$weather=2; action_item($p,'驱云弹','EW',1,1,1);
c24_assert(action_done($p)==8 && $weather==1,'天气实际改变');
action_item($p,'★阔剑地雷★','TN',100);
c24_assert(action_done($p)==9 && !$p['itms1'],'设置陷阱即可完成，无须造成伤害');

$p=c24_player(3); c24_bind($p);
$db->board($p['name'],Array(713,711,705,702,608,610,717,703,701));
action_item($p,'好人卡13连击','WC',15,13,'gr');
action_item($p,'白衣','DB',10,20); action_item($p,'护士帽','DH',3,8);
c24_assert(!action_done($p),'单件套装与只穿齐部分部位都不计');
action_item($p,'针筒','WK',10,2);
c24_assert(action_done($p)==1 && set_skill_equipped($p,'set_nurse'),'主动穿齐三件见习护士套装');
$p['club']=25; action_item($p,'★阔剑地雷★','TN',100);
c24_assert(action_done($p)==2 && count($db->maptrap)>=1,'可怜猫布雷及附带副雷只计一次');
$p['club']=0; action_item($p,'针线包','Y',6);
c24_assert(action_done($p)==3 && $p['arbe']>10,'缝补提高防御也计入强化');
$p['inf']='p'; action_item($p,'解毒剂','Cp');
c24_assert(action_done($p)==4 && !$p['inf'],'单独解除一种异常有效');

$db->board($p['name'],Array(713,711,705,702,608,610,717,703,701),$now);
process_set_item_effects($p); check_misc_achievement_rev($p);
c24_assert(!action_done($p),'换盘后重读已有套装不补发');
action_item($p,'测试武器','WG',80,30);
itemuse(1,$p);
c24_assert(action_done($p)==1,'曾经收集过的套装重新穿齐仍有效');
$p['wep']='木棍棒'; $p['wepk']='WP'; $p['wepe']=30; $p['wepsk']='';
mt_srand(1); action_item($p,'钉','Y',5);
c24_assert(action_done($p)==2 && $p['wepe']==35,'安装钉子提高攻击也计入强化');
require_once GAME_ROOT.'include/game/revclubskills_extra.func.php';
$p['rage']=100;
upgclbskills_events('tl_turnabout','tl_turnabout',$p);
c24_assert(action_done($p)==3 && !$p['rage'],'逆转布雷一次设置多枚只点一格');

// 夹层行商与解限读书均绕开普通商店及技能书处理。
require_once GAME_ROOT.'include/game/elevator.func.php';
require_once GAME_ROOT.'gamedata/ruleset/ELEVATOR/include/randrecipe.func.php';
require_once GAME_ROOT.'gamedata/ruleset/ELEVATOR/include/elevator.trade.php';
require_once GAME_ROOT.'gamedata/ruleset/ELEVATOR/include/elevator.skills.php';
$p=c24_player(4); c24_bind($p);
$db->board($p['name'],Array(707,708,713,711,605,606,607,717,703));
$p['clbpara']['elevator']=Array('on'=>true,'in'=>true);
$p['clbpara']['skill']=Array('el_710');
$p['pls']=9000; $p['money']=50; $p['wp']=400;
$book=Array('itm'=>'《殴系指南》','itmk'=>'VP','itme'=>25,'itms'=>1,'itmsk'=>'','itmpara'=>'');
$npc=c24_player(98); $npc['type']=98;
$npc['clbpara']=Array('stock_until'=>$now+10,'stock_id'=>'abc','stock'=>Array(Array('item'=>$book,'price'=>50,'count'=>1)));
player_save($npc);
elevator_buy($p,0,'abc',elevator_room($now),$now);
c24_assert(action_done($p)==1 && !$p['money'] && $p['itmk1']==='VP','向夹层行商购得手册也有效');
elevator_skill_itemuse($p,1,elevator_slot($p,1));
c24_assert(action_done($p)==2 && $p['wp']==425,'夹层「解限」使高熟练度读书仍有实际收益');

// 真实解离发放的强效急救剂走普通 HB 分派。
require_once GAME_ROOT.'include/game/ending_routes.func.php';
require_once GAME_ROOT.'include/game/quest_sendo.func.php';
require_once GAME_ROOT.'include/game/dissociation.func.php';
$cure_board=Array(713,711,705,702,608,610,717,703,701);
$p=c24_player(5); c24_bind($p);
$db->board($p['name'],$cure_board);
$p['hp']=1000; $p['sp']=500; $p['mhp']=1800;
severe_apply($p,'bleeding'); severe_apply($p,'rupture'); severe_apply($p,'lower');
$p['clbpara']['bleeding_mhp']=200;
action_item($p,'普通双补','HB',5000);
c24_assert($p['hp']==1280 && $p['sp']==675 && severe_has($p,'bleeding') && severe_has($p,'rupture'),'普通双补仍受内脏破裂影响且不治疗内伤');
c24_assert(!action_done($p),'单纯恢复生命体力不计对症下药');
action_item($p,'强效急救剂','HB',5000,5);
c24_assert(action_done($p)==1,'强效急救剂一次治愈两项内伤只计一次对症下药');
c24_assert($p['hp']==2000 && $p['mhp']==2000 && $p['sp']==1000 && $p['itms1']==4
	&& !severe_has($p,'bleeding') && !severe_has($p,'rupture') && !isset($p['clbpara']['bleeding_mhp']) && severe_has($p,'lower'),
	'强效急救剂先治愈两种内伤并归还上限，再恢复生命体力，保留其他伤势');
player_save($p);
$p=$db->players[5]; $p['clbpara']=get_clbpara($p['clbpara']); c24_bind($p);
itemuse(1,$p);
c24_assert($p['itms1']==4 && $p['mhp']==2000,'重读后无内伤且双满时重复使用不会扣药或重复归还上限');
severe_apply($p,'rupture'); itemuse(1,$p);
c24_assert(!severe_has($p,'rupture') && $p['itms1']==3,'双满但仍有内脏破裂时可以治疗');
severe_apply($p,'bleeding'); severe_apply($p,'upper'); itemuse(1,$p);
c24_assert(severe_has($p,'bleeding') && $p['itms1']==3,'上肢破坏禁止使用时不治疗也不消耗');
severe_cure($p,array('upper')); itemuse(1,$p);
c24_assert(!severe_has($p,'bleeding') && $p['itms1']==2,'双满但仅有内出血时仍可治疗');
severe_apply($p,'rupture'); $ending_routes_v2=0; itemuse(1,$p);
c24_assert(!empty($p['clbpara']['severe_inf']['rupture']) && $p['itms1']==2,'未开启重伤玩法时残留伤势不触发急救剂');
$ending_routes_v2=1;

// 清醒药剂共用一次扣药和一次每日结算。四种组合均从未完成的任务盘开始。
foreach(Array('无异常','混乱','噩梦','混乱和噩梦') as $symptoms=>$label) {
	$p=c24_player(6); c24_bind($p);
	$db->board($p['name'],$cure_board);
	if($symptoms & 1) $p['inf']='w';
	if($symptoms & 2) severe_apply($p,'nightmare');
	$log='';
	action_item($p,'清醒药剂','Cw',1,2);
	c24_assert($p['itms1']==1 && !$p['inf'] && !severe_has($p,'nightmare')
		&& (strpos($log,'混乱')!==false)===(bool)($symptoms & 1)
		&& (strpos($log,'噩梦')!==false)===(bool)($symptoms & 2)
		&& (strpos($log,'但是什么效果也没有')!==false)===(!$symptoms)
		&& action_done($p)==($symptoms ? 1 : 0),"清醒药剂只报告实际解除的状态，消耗一份并按效果计数（{$label}）");
}
player_save($p);
$p=$db->players[6]; $p['clbpara']=get_clbpara($p['clbpara']); c24_bind($p);
$log=''; itemuse(1,$p);
c24_assert(!$p['itms1'] && strpos($log,'但是什么效果也没有')!==false && action_done($p)==1,'重读后异常没有复现，再服用不重复计数');

$p=c24_player(7); c24_bind($p);
$db->board($p['name'],$cure_board);
$p['hp']=1500; action_item($p,'防水急救包','Y',1,3);
c24_assert(!action_done($p) && $p['hp']==2000 && $p['itms1']==2,'防水急救包仅回血不计');
severe_apply($p,'bleeding'); severe_apply($p,'rupture'); itemuse(1,$p);
c24_assert(action_done($p)==1 && !severe_has($p,'bleeding') && !severe_has($p,'rupture') && $p['itms1']==1,'防水急救包治疗两项内伤只扣一份、计一次');
itemuse(1,$p);
c24_assert($p['itms1']==1 && action_done($p)==1,'满血无内伤再用急救包不消耗、不重复计数');

$p=c24_player(8); c24_bind($p);
$db->board($p['name'],$cure_board);
$log=''; action_item($p,'净灵水','Y');
c24_assert(!action_done($p) && strpos($log,'没有解除任何异常')!==false,'空服净灵水不报告治疗成功，也不计数');
severe_apply_curse($p,'beast'); $log='';
action_item($p,'镇静药剂','Y',1,2);
c24_assert(!action_done($p) && $p['itms1']==1 && severe_has($p,'frenzy') && strpos($log,'野兽诅咒')!==false,'野兽诅咒阻止镇静时说明原因，不计治疗');
action_item($p,'净灵水','Y');
c24_assert(action_done($p)==1 && !severe_curse($p,'beast') && !severe_has($p,'frenzy'),'净灵水同时解除诅咒和狂热计一次');
$db->board($p['name'],$cure_board);
severe_apply_curse($p,'darkness'); action_item($p,'除厄御守','Y');
c24_assert(action_done($p)==1 && !severe_curse($p,'darkness'),'除厄御守仅解除诅咒也有效');
$db->board($p['name'],$cure_board);
severe_apply($p,'frenzy'); action_item($p,'镇静药剂','Y');
c24_assert(action_done($p)==1 && !severe_has($p,'frenzy'),'镇静药剂实际解除狂热才计入');

// 梦值歌曲不泄露梦值且随机化；Philosophyz 属性与武装增益具有边际递减与次数上限。
$singer=c24_player(9); $singer['ss']=$singer['mss']=3000;
$singer['clbpara']['songbook']=array('大空ドリーマー'=>1,'水手'=>1,'だんご大家族'=>1,'Philosophyz'=>1);
$singer['clbpara']['randver1']=60; $singer['clbpara']['randver2']=100; $singer['clbpara']['randver3']=200;
c24_bind($singer);
$log=''; sing('大空ドリーマー');
c24_assert(strpos($log,'第一梦值')===false && $singer['clbpara']['randver1']>=1 && $singer['clbpara']['randver1']<=160 && $singer['clbpara']['charge1']===101,'大空ドリーマー不输出梦值且保持梦值范围合法');
$log=''; sing('水手');
c24_assert(strpos($log,'第一梦值')===false && $singer['clbpara']['randver1']>=1 && $singer['clbpara']['randver1']<=128 && $singer['clbpara']['randver2']>=1 && $singer['clbpara']['randver2']<=256 && $singer['clbpara']['randver3']>=1 && $singer['clbpara']['randver3']<=1024,'水手随机流转三项梦值且不输出梦值总和');
$singer['clbpara']['randver1']=80;
for($i=0;$i<10;$i++) {
	$singer['itms0']=0; $singer['itm0']='';
	sing('だんご大家族');
	if($singer['itm0']==='爱做梦的赏月团子') {
		c24_assert($singer['itme0']>=10 && $singer['itme0']<=80,'赏月团子效果在10到第一梦值之间随机');
	}
}
$singer['mhp']=10000; $singer['wepe']=2000; $singer['arbe']=2000;
$gains=array();
for($cast=1;$cast<=6;$cast++) {
	$singer['hp']=1; $singer['inf']='pu'; $singer['rp']=100;
	$before_mhp=$singer['mhp']; $before_wepe=$singer['wepe'];
	sing('Philosophyz');
	$gains[$cast]=array('mhp'=>$singer['mhp']-$before_mhp,'wepe'=>$singer['wepe']-$before_wepe);
	c24_assert($singer['hp']===$singer['mhp'] && $singer['inf']==='' && (int)$singer['rp']===70 && !empty($singer['clbpara']['rewrite_kagari_shield']),'Philosophyz 第'.$cast.'次仍保留全回复、清异常、降正RP与改写护盾');
}
c24_assert($gains[1]['mhp']>$gains[2]['mhp'] && $gains[2]['mhp']>$gains[3]['mhp'] && $gains[6]['mhp']===0 && $gains[6]['wepe']===0,'Philosophyz 永久生命上限与武装强化逐次递减并在第6次起归零');

// 换装迷宫（club 98，真实 game.func.php 入口）：避开被抵抗属性，保留候选池与物品参数，并生成换装日志。
mt_srand(42);
$swapped_res=false;
for($try=0;$try<30;$try++) {
	$npc98=c24_player(10); $npc98['type']=19; $npc98['club']=98; $npc98['wep']='初始重剑'; $npc98['wepk']='WK'; $npc98['wepe']=500; $npc98['weps']=100; $npc98['wepsk']='u';
	c24_item($npc98,1,'赤炎火铳','WG',600,100,'u');
	c24_item($npc98,2,'霜寒冰铳','WG',600,100,'i'); $npc98['itmpara2']=array('keep_tag'=>'ice');
	$foe=c24_player(11); $foe['arb']='防火护甲'; $foe['arbk']='DB'; $foe['arbe']=100; $foe['arbs']=50; $foe['arbsk']='U';
	npc_changewep_rev($npc98,$foe,1);
	if($npc98['wep']!=='初始重剑') {
		$swapped_res=true;
		c24_assert($npc98['wep']==='霜寒冰铳' && get_itmpara($npc98['weppara'])['keep_tag']==='ice' && !empty($npc98['change_wep_log']),'换装迷宫筛掉被火焰抗性克制的武器并切换到未克制武器且保留para');
	}
}
c24_assert($swapped_res,'换装迷宫在对手有火焰抗性时实际触发换装');
$swapped_nores=false;
for($try=0;$try<30;$try++) {
	$npc98=c24_player(12); $npc98['type']=19; $npc98['club']=98; $npc98['wep']='初始重剑'; $npc98['wepk']='WK'; $npc98['wepe']=500; $npc98['weps']=100; $npc98['wepsk']='u';
	c24_item($npc98,1,'赤炎火铳','WG',600,100,'u');
	c24_item($npc98,2,'纯铁重铳','WG',600,100,'');
	$foe_nores=c24_player(13);
	npc_changewep_rev($npc98,$foe_nores,1);
	if($npc98['wep']!=='初始重剑') { $swapped_nores=true; break; }
}
c24_assert($swapped_nores && !empty($npc98['change_wep_log']),'对手无属性抗性时混合元素与无属性武器的换装候选池不会被误清空');

echo "All daily action tests passed.\n";
