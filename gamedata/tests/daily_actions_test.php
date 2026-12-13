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
echo "All daily action tests passed.\n";
