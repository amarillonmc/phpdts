<?php
if(!defined('IN_GAME')) exit('Access Denied');
define('C24_FIXTURES_ONLY',true);
require __DIR__.'/club24_test.php';
require __DIR__.'/daily_bingo_db.php';
require_once GAME_ROOT.'include/roommng.func.php';
require_once GAME_ROOT.'include/game/elementmix.func.php';

// 使用现有请求锁的替身，避免测试触碰部署目录中的 process.lock。
$plock = tmpfile();
$db = new DailyBingoDb();
$p = c24_player(1);
$cuser = $p['name'];
$groomid = 0; $gamenum = 42; $now = 30000; $starttime = 29800;
$sample = array(701,601,603,712,610,703,702,607,713);
$pool = daily_bingo_tasks();
c24_assert(count($pool)===30 && array_count_values(array_column($pool,'tier')) == array('轻松'=>12,'常规'=>10,'挑战'=>8),'题池 12 轻、10 常、8 难');
for($i=0;$i<100;$i++) {
	$draw = daily_bingo_draw();
	$visible = daily_bingo_view(array('daily'=>array('ach'=>$draw)));
	$tiers = array_column($visible['cells'],'tier');
	if(count(array_unique($draw))!==9 || $tiers[4]!=='轻松' || array_count_values($tiers)!=array('轻松'=>4,'常规'=>3,'挑战'=>2)) throw new Exception('抽题份额错误');
	$plain = 0;
	foreach($visible['lines'] as $line) {
		$hard = 0;
		foreach($line['cells'] as $idx) if($tiers[$idx]==='挑战') $hard++;
		if(!$hard) $plain++;
		if($hard>1) throw new Exception('出现双挑战线');
	}
	if($plain!==3) throw new Exception('出现不合规路线');
}
c24_assert(true,'百次出盘均无重复，中心是轻松题，恰有三条线不需要做挑战');

$db->board($cuser,array());
$row = &$db->users[$cuser];
c24_assert(!daily_bingo_view($row)['cells'] && !daily_bingo_event($p,610) && $row['achrev']==='','未领取时无进度、不发奖');
$db->board($cuser,array(610,610,610));
c24_assert(!daily_bingo_event($p,610) && !$row['credits'] && !$row['achrev'],'损坏的重复题盘不重复发奖');
$db->board($cuser,array());
c24_assert(!reset_daily_achievement('旁人') && reset_daily_achievement($cuser) && strlen($row['daily'])<255,'本人领取九格，仍适配现有 daily 容量');
$first = $row['daily'];
$now += 21599;
c24_assert(!reset_daily_achievement($cuser) && $row['daily']===$first && daily_bingo_view($row)['reset_time']===$now+1,'未满六小时重试不换盘');
$now++;
c24_assert(!daily_bingo_view($row)['reset_time'] && $row['daily']===$first,'冷却到点查看资料不自动换盘');
$row['achrev'] = json_encode(array(601=>array('v'=>8),600=>array('v'=>20,'l'=>2),611=>array('v'=>123)));
c24_assert(reset_daily_achievement($cuser) && !reset_daily_achievement($cuser) && $row['daily']!==$first
	&& !fetch_achievement_rev(601,$cuser) && fetch_achievement_rev(600,$cuser)===20 && fetch_achievement_rev(611,$cuser)===123,'换盘只清除任务进度，不清除生涯，重复提交无效');

$db->board($cuser,array(607,608,610));
$row['achrev']=json_encode(array(600=>array('v'=>20,'l'=>2)));
$view = daily_bingo_view($row);
c24_assert($view['legacy'] && !$view['lines'] && $view['cells'][2]['c2']===233,'已领三项在主动刷新前保留原奖励');
daily_bingo_event($p,610);
daily_bingo_event($p,607,19); daily_bingo_event($p,607,19);
c24_assert($row['credits2']===233 && !fetch_achievement_rev(607,$cuser),'单次 19 具不能叠加');
daily_bingo_event($p,607,20); daily_bingo_event($p,608);
c24_assert($row['credits']===155 && $row['credits2']===388 && fetch_achievement_rev(600,$cuser)===23,'旧三项不发连线奖');
c24_assert(reset_daily_achievement($cuser) && count(daily_bingo_view($row)['cells'])===9 && !fetch_achievement_rev(610,$cuser),'旧三项手动换盘后使用九格');

$db->board($cuser,$sample);
$row['achrev']=json_encode(array(600=>array('v'=>20,'l'=>2)));
daily_bingo_event($p,array(701,712,713));
daily_bingo_event($p,703,20); daily_bingo_event($p,703,20);
c24_assert(fetch_achievement_rev(703,$cuser)===1,'同一小镇只计一次');
$groomid++;
daily_bingo_event($p,703,3);
$view = daily_bingo_view($row);
c24_assert($view['cells'][4]['near']===2 && !$view['line_count'],'跨房累计到访小镇，补中心前提示两线');
daily_bingo_event($p,610);
c24_assert($row['credits']===210 && $row['credits2']===125 && daily_bingo_view($row)['line_count']===2
	&& fetch_achievement_rev(600,$cuser)===25,'样盘一首歌同时补两线，首线只发一次、只计一格');
$before=$row;
daily_bingo_view($row); daily_bingo_event($p,610);
c24_assert($before===$row,'重复完成和查看均不发奖');
for($i=0;$i<10;$i++) daily_bingo_event($p,601);
daily_bingo_event($p,702);
c24_assert($row['credits']===280 && $row['credits2']===150 && daily_bingo_view($row)['line_count']===3,'七个非难题得到三线');
daily_bingo_event($p,607,20); daily_bingo_event($p,603);
c24_assert($row['credits']===450 && $row['credits2']===250 && daily_bingo_view($row)['line_count']===8
	&& fetch_achievement_rev(600,$cuser)===29,'满盘只发九格八线和一次首线奖励');

$db->board($cuser,$sample);
$row['achrev']=json_encode(array(600=>array('v'=>20,'l'=>2)));
daily_bingo_event($p,array(701,712,702));
c24_assert($row['credits']===140 && $row['credits2']===100,'两轻一常首线合计 140 积分和 100 切糕');
$db->board($cuser,$sample);
$p['clbpara']['skill']=array('wc_appraise','wc_hunt');
daily_bingo_event($p,array(701,712,702));
c24_assert($row['credits']===141 && $row['credits2']===25,'轮椅按本次格线合计折算，生涯奖励独立折算');
$p['clbpara']['skill']=array('tl_reward_119'); $p['nick']=119;
foreach(array(99=>array(2,118,101),1000=>array(3,119,1001)) as $old=>$tier) {
	$db->board($cuser,$sample);
	$row['nicksrev']=json_encode(array('nicks'=>array(0,77)));
	$row['achrev']=json_encode(array(600=>array('v'=>$old,'l'=>$tier[0])));
	daily_bingo_event($p,array(701,712,702));
	c24_assert($row['credits']===140+$tier[2] && $row['credits2']===100+$tier[2]
		&& json_decode($row['nicksrev'],true)['nicks']===array(0,77,$tier[1]),'越过里程碑保留已有头衔并发放 '.$tier[1]);
}
c24_assert($p['wp']===190 && $p['clbpara']['tr_119']===3,'换盘不重置本局 119 上限');

$p=c24_player(1);
$db->board($cuser,$sample);
$db->beforeWrite=function() use (&$p) { daily_bingo_event($p,610); };
daily_bingo_event($p,610);
c24_assert(fetch_achievement_rev(600,$cuser)===1 && $row['credits2']===6,'并发点亮同一格只发一次');
$db->beforeWrite=function() use (&$p) { daily_bingo_event($p,701); };
daily_bingo_event($p,702);
c24_assert(fetch_achievement_rev(600,$cuser)===3 && $row['credits2']===16,'并发点亮其他格时保留两个结果');
$db->beforeWrite=function($db) use ($cuser,$sample) { $db->board($cuser,$sample,1234); };
daily_bingo_event($p,703,20);
c24_assert(!fetch_achievement_rev(703,$cuser),'旧请求不得写入新盘同名任务');
$udata=$row;
$db->board($cuser,$sample,2345);
daily_bingo_event($p,701);
c24_assert(!$row['credits'],'锁前已读旧盘的本人请求不能串盘');
$other=c24_player(2);
$owner=$other['name'];
$db->board($owner,array(601,605,603));
$db->users[$owner]['achrev']=json_encode(array(601=>array('v'=>9)));
$other['nick']=118; $other['clbpara']['skill']=array('tl_reward_118');
$log='战斗记录';
daily_bingo_event($other,601);
c24_assert($log==='战斗记录' && strpos($other['logsave'],'每日练习')!==false && fetch_achievement_rev(600,$owner)===1
	&& !$row['credits'],'被动方查本人盘，奖励和提示仅给本人');
unset($udata);

$db->board($cuser,array(601,605,714,718,602,606,717,610,703));
$enemy = c24_player(2); $enemy['type']=92;
$row['achrev']=json_encode(array(601=>array('v'=>9),605=>array('v'=>9)));
check_battle_achievement_rev($p,$enemy);
c24_assert(fetch_achievement_rev(600,$cuser)===2 && !fetch_achievement_rev(714,$cuser),'种火同时计入 NPC 和种火，无攻击系别的击杀不算六系');
foreach(array('N','P','B','C') as $kind) {
	$p['tr_weapon_kind']=$kind;
	check_battle_achievement_rev($p,$enemy);
}
c24_assert(fetch_achievement_rev(714,$cuser)===2,'同系武器按熟练度归类去重');
$gamenum++;
c24_assert(daily_bingo_view($row)['cells'][2]['progress']===0,'新一局查看同局题时不显示上一局进度');
foreach(array('K','G') as $kind) {
	$p['tr_weapon_kind']=$kind;
	check_battle_achievement_rev($p,$enemy);
}
c24_assert(fetch_achievement_rev(714,$cuser)===2,'新一局不沿用旧局攻击系别');
foreach(array('P','C','F','D') as $kind) {
	$p['tr_weapon_kind']=$kind;
	check_battle_achievement_rev($p,$enemy);
}
c24_assert(fetch_achievement_rev(600,$cuser)===4 && fetch_achievement_rev(718,$cuser)===6,'三系和六系各计一格');
$enemy['type']=0; $enemy['state']=27; $enemy['ip']='127.0.0.2';
check_battle_achievement_rev($p,$enemy);
c24_assert(fetch_achievement_rev(600,$cuser)===6 && fetch_achievement_rev(606,$cuser)===1,'不同 IP 玩家陷阱击杀同时完成两项');
daily_bingo_event($p,array(610,717),20);
$groomid++;
daily_bingo_event($p,array(610,717),12);
c24_assert(fetch_achievement_rev(717,$cuser)===1,'同局演出不能跨房间拼凑');
daily_bingo_event($p,array(610,717),3);
c24_assert(fetch_achievement_rev(600,$cuser)===8,'两镇演出只完成一次，普通歌唱不重复');

$db->board($cuser,array(704,712,715,716,719,720,609,608,604));
$p=c24_player(1); $p['club']=20; $p['clbstatusa']=0; $p['element0']=$p['element4']=20;
$elements_info=range(0,5);
$gamevars['rand_emixfixres']=array(array('stuff'=>array()));
c24_bind($p);
elements_mix_prepare('0+4','21+20',100,55);
c24_assert(!fetch_achievement_rev(704,$cuser),'元素不足不算成功合成');
elements_mix_prepare('0+4','20+20',100,55);
c24_assert(fetch_achievement_rev(704,$cuser)===1 && $p['itm1']==='移动PC','真实元素合成成功也完成开工');
foreach(array('广域生命探测器','『Oathkeeper』','法式面包棍棒','破灭之诗','火水木金土符『贤者之石』','【KEY系催泪弹】') as $item) {
	check_mixitem_achievement_rev($cuser,$item,$p);
}
c24_assert(fetch_achievement_rev(600,$cuser)===7,'六种指定合成分别完成，开工不重复');
$gamestate=50;
check_item_achievement_rev($cuser,'杏仁豆腐的ID卡',1,1,'Y','',$p);
c24_assert(!fetch_achievement_rev(604,$cuser),'已经处于死斗时使用未生效的 ID 卡不发日常');
fclose($plock);
