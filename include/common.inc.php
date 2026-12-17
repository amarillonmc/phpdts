<?php

//set_magic_quotes_runtime(0);

define('IN_GAME', TRUE);
define('GAME_ROOT', substr(dirname(__FILE__), 0, -7));
define('GAMENAME', 'bra');

if(version_compare(PHP_VERSION, '4.3.0', '<')) {
	exit('PHP version must >= 4.3.0!');
}
require GAME_ROOT.'./include/global.func.php';
require GAME_ROOT.'./include/user.func.php';
error_reporting(E_ALL);
set_error_handler('gameerrorhandler');
$magic_quotes_gpc = false;
extract(gstrfilter($_COOKIE));
extract(gstrfilter($_POST));
extract(gstrfilter($_GET));
//$_GET = gstrfilter($_GET);
$_REQUEST = gstrfilter($_REQUEST);
$_FILES = gstrfilter($_FILES);

require GAME_ROOT.'./config.inc.php';



//$errorinfo ? error_reporting(E_ALL) : error_reporting(0);
date_default_timezone_set('Etc/GMT');
//$now = time() + $moveutmin*60;
$now = time() + $moveut*3600 + $moveutmin*60;   
list($sec,$min,$hour,$day,$month,$year,$wday) = explode(',',date("s,i,H,j,n,Y,w",$now));


//if($attackevasive) {
//	include_once GAME_ROOT.'./include/security.inc.php';
//}

require GAME_ROOT.'./include/db_'.$database.'.class.php';
$db = new dbstuff;

// 检查是否直接使用主数据库 (slave_level = 3)
if(isset($slave_level) && $slave_level == 3 && !empty($master_dbhost) && !empty($master_dbuser) && !empty($master_dbname)) {
	$db->connect($master_dbhost, $master_dbuser, $master_dbpw, $master_dbname, $pconnect);
	$gtablepre = $master_tablepre;
} else {
	$db->connect($dbhost, $dbuser, $dbpw, $dbname, $pconnect);
	$gtablepre = $tablepre;
}
//$db->select_db($dbname);
unset($dbhost, $dbuser, $dbpw, $dbname, $pconnect);

require GAME_ROOT.'./gamedata/system.php';
require GAME_ROOT.'./include/init.func.php';
require GAME_ROOT.'./include/news.func.php';
require GAME_ROOT.'./include/resources.func.php';
require GAME_ROOT.'./include/roommng.func.php';
require GAME_ROOT.'./include/game/revclubskills.func.php';
require GAME_ROOT.'./include/game/dice.func.php';
require GAME_ROOT.'./include/game/titles.func.php';
require_once GAME_ROOT.'./include/game/title_rewards.func.php';
require_once GAME_ROOT.'./include/game/title_search.func.php';
require_once GAME_ROOT.'./include/game/daily_bingo.func.php';
require_once GAME_ROOT.'./include/game/fcg_skills.func.php';
require_once GAME_ROOT.'./include/game/flash_skills.func.php';
require_once GAME_ROOT.'./include/game/build_skills.func.php';
require_once GAME_ROOT.'./include/game/laika_skills.func.php';

// $gtablepre 已在数据库连接时设置，这里不再重新赋值
if(!isset($gtablepre)) {
	$gtablepre = $tablepre;
}

// RuleSet字段必须先于房间列表读取和残留房间修复存在，也因此早于第一次config()查询。
// The RuleSet column must exist before room reads and stale-room repair, and therefore before config() too.
roommng_ensure_ruleset_game_structure();

ob_start();

$cuser = & ${$gtablepre.'user'};
$cpass = & ${$gtablepre.'pass'};

$roomlist = Array();
$result = $db->query("SELECT * FROM {$gtablepre}game WHERE groomid>0");
while($roominfo = $db->fetch_array($result))
{
	$roomlist[$roominfo['groomid']] = $roominfo;
}

if($cuser) $udata = fetch_userdata_by_username($cuser);

// 根据移动设备识别、手机版/原版切换Cookie及用户设置解析当前模板
global $TEMPLATEID_OVERRIDE, $TPLDIR_OVERRIDE;
list($TEMPLATEID_OVERRIDE, $TPLDIR_OVERRIDE) = dts_resolve_ui_template(isset($udata) ? $udata : null);

$groomid = isset($udata['roomid']) ? $udata['roomid'] : 0;

// 电梯时钟只允许CLI显式指定已经存在的ELEVATOR房间。
if(PHP_SAPI === 'cli' && CURSCRIPT === 'elevator_tick') {
	$groomid = ELEVATOR_TICK_ROOM;
	$elevator_tick_room = $db->query("SELECT gruleset FROM {$gtablepre}game WHERE groomid=".(int)$groomid);
	$elevator_tick_room = $db->fetch_array($elevator_tick_room);
	if(!$elevator_tick_room || $elevator_tick_room['gruleset'] !== 'ELEVATOR') exit("Not an ELEVATOR room.\n");
}

if(!empty($groomid))
{
	$result = $db->query("SELECT * FROM {$gtablepre}game WHERE groomid='$groomid'");
	if(!$db->num_rows($result))
	{
		roommng_create_new_room($udata);
		/*$gr = $db->query("SELECT gamenum FROM {$gtablepre}game WHERE groomid=0");
		$gnums = $db->result($result, 0) + $groomid;
		$starttime = $now + $startmin*5;
		$db->query("INSERT INTO {$gtablepre}game (gamenum,groomid,groomnums,gamestate,starttime) VALUES ('$gnums','$groomid','1','0','$starttime')");*/
	}
}

$tablepre = !empty($groomid) ? $tablepre.'s'.$groomid.'_' : $tablepre;

// 现在$groomid已经设置，可以正确加载RuleSet资源文件
require config('gamecfg',$gamecfg);
// 资源中的新路线登记需要先取得当前房间的开关，重读资源时也沿用同一判断。
include_once GAME_ROOT.'./include/ruleset_override.func.php';
init_ruleset_override();
require_once GAME_ROOT.'./include/game/ending_routes.func.php';
require config('resources',$gamecfg);
// 幻想世界定制NPC独立使用95号，避免触发已有剧情NPC的专属行为。
if((int)$groomid === 0) {
	$typeinfo[95] = '幻影造物';
	$killmsginfo[95] = '这也是幻想的一种可能。';
	$lwinfo[95] = '下次再在梦中相见吧。';
}
require config('combatcfg',$gamecfg);
require config('clubskills',$gamecfg);
require config('dialogue',$gamecfg);
require config('audio',$gamecfg);
require config('tooltip',$gamecfg);
require config('titles',$gamecfg);
// 共用商城须能识别全部种火纪念品；是否发放入场技能仍由 RuleSet 的头衔开关决定。
if(!isset($titles_list[9101])) require GAME_ROOT.'./gamedata/cache/fcg_titles.php';
if(!isset($cskills['tl_fcg_attune'])) require GAME_ROOT.'./gamedata/cache/fcgskills_1.php';
require GAME_ROOT.'./gamedata/cache/wheelchair.php';
if(!isset($titles_list[9302])) require GAME_ROOT.'./gamedata/cache/mianhuping.php';
if(!isset($titles_list[9341])) require GAME_ROOT.'./gamedata/cache/flash_titles.php';
if(!isset($titles_list[9361])) require GAME_ROOT.'./gamedata/cache/build_titles.php';
if(!isset($titles_list[9381])) require GAME_ROOT.'./gamedata/cache/laika_titles.php';
if(!isset($titles_list[9401])) require GAME_ROOT.'./gamedata/cache/raid_titles.php';
require_once GAME_ROOT.'./include/game/wheelchair.func.php';

// 旧模式与 AN:OTHER 的关闭设置不因共用商城登记而重新启用种火能力。
if($current_ruleset_config && ($current_ruleset_config['title_system'] ?? 2)<2) {
	foreach(array(9101,9102,9103,9104,9105,9106,9341,9342,9343,9344,9361,9362,9363,9364,9381,9382,9383,9384,9385,9401,9402,9403,9404,9405,9406,9407,9408) as $fcg_disabled_title) unset($title_valid[$fcg_disabled_title]);
	foreach(array('attune','thorns','evade','chain','imprint','mimic') as $fcg_disabled_skill) unset($cskills['tl_fcg_'.$fcg_disabled_skill]);
	foreach(array('jojo','bookmark','jojo_swim','glitch') as $fl_disabled_skill) unset($cskills['tl_flash_'.$fl_disabled_skill]);
	foreach(array('turf','kiosk','companion','anchor') as $bd_disabled_skill) unset($cskills['tl_build_'.$bd_disabled_skill]);
	foreach(array('scale','watch','orbit','axiom','wafuu') as $lk_disabled_skill) unset($cskills['tl_laika_'.$lk_disabled_skill]);
	foreach(array('pouch_1','pouch_2','pouch_3','appraise','ledger','evade','seal','shackle') as $rd_disabled_skill) unset($cskills['tl_raid_'.$rd_disabled_skill]);
	unset($fcg_disabled_title,$fcg_disabled_skill,$fl_disabled_skill,$bd_disabled_skill,$lk_disabled_skill,$rd_disabled_skill);
}

// 加载RuleSet覆盖函数
load_ruleset_override_functions();

require_once GAME_ROOT.'./include/game/ending_combat.func.php';
require_once GAME_ROOT.'./include/game/dissociation.func.php';
require_once GAME_ROOT.'./include/game/quest_sendo.func.php';
require_once GAME_ROOT.'./include/talent.func.php';
require_once GAME_ROOT.'./include/game/race.func.php';

// 现在加载system.func.php
require GAME_ROOT.'./include/system.func.php';

// 检查数据库结构更新（在配置文件加载后执行）
if(isset($need_update_db_structrue) && $need_update_db_structrue) {
	roommng_verify_db_game_structure();
}

if(CURSCRIPT !== 'chat')
{
	$plock=fopen(GAME_ROOT.'./gamedata/process.lock','ab');
	flock($plock,LOCK_EX);
	load_gameinfo();
	$lostfocus = false;
	$ginfochange = false;
	//判定游戏准备
	if(!$gamestate)
	{ 
		if(($starttime)&&($now > $starttime - $startmin*60)) {
			$gamenum++;
			$gamestate = 10;
			$hdamage = 0;
			$hplayer = '';
			$noisemode = '';
			//save_gameinfo();
			//include_once GAME_ROOT.'./include/system.func.php';
			rs_game(1+2+4+8+16+32);
			//save_gameinfo();
			$ginfochange = true;
		}
	}
	//判定游戏开始
	if($gamestate == 10) 
	{
		if($now >= $starttime) {
			$gamestate = 20;
			
			# 小房间开始游戏
			if(!empty($groomid))
			{
				addnews($starttime,'newroomgame',$gamenum,$groomid);
			}
			# 大房间开始游戏
			else 
			{
				addnews($starttime,'newgame',$gamenum);
				# 是否部署BOT -> 数量;  只有大房间会部署bot
				$gamevars['botplayer'] = $rsgame_bots;
			}

			systemputchat($starttime,'newgame');
			$ginfochange = true;
		}
	}
	// 模式自行推进固定时序时，保留准备／开局流程，跳过公共禁区和连斗。
	$ruleset_owns_round_clock = function_exists('ruleset_round_clock_hook') && ruleset_round_clock_hook() === true;
	if (!$ruleset_owns_round_clock) {
	//判定增加禁区
	if (($gamestate > 10)&&($now > $areatime)) {
		//include_once GAME_ROOT.'./include/system.func.php';
		while($now>$areatime){
			$o_areatime = $areatime;
			$areatime += $areahour*60;
			add_once_area($o_areatime);
			$areawarn = 0;
			$ginfochange = true;
		}
	//判定警告增加禁区	
	}elseif(($gamestate > 10)&&($now > $areatime - $areawarntime)&&(!$areawarn)){
		//include_once GAME_ROOT.'./include/system.func.php';
		areawarn();
		$ginfochange = true;
	}

	if($gamestate == 20) {
		$arealimit = $arealimit > 0 ? $arealimit : 1; 
		if(($validnum <= 0)&&($areanum >= $arealimit*$areaadd)) {//判定无人参加并结束游戏
			gameover($areatime-3599,'end4');
		} elseif(($areanum >= $arealimit*$areaadd) || ($validnum >= $validlimit)) {//判定游戏停止激活
			$gamestate = 30;
			$ginfochange = true;
		}
	}
	
	if($gamestate < 40 && $gamestate > 20 && $alivenum <= $combolimit) {//判定进入连斗条件1：停止激活时玩家数少于特定值
		$gamestate = 40;
		addnews($now,'combo');
		systemputchat($now,'combo');
		$ginfochange = true;
	}elseif($gamestate < 40 && $gamestate >= 20 && $combonum && $deathnum >= $combonum){//判定进入连斗条件2：死亡人数超过特定公式计算出的值
		$real_combonum = $deathlimit + ceil($validnum/$deathdeno) * $deathnume;
		if($deathnum >= $real_combonum){
			$gamestate = 40;
			addnews($now,'combo');
			systemputchat($now,'combo');
		}else{
			$combonum = $real_combonum;
			addnews($now,'comboupdate',$combonum,$deathnum);
			systemputchat($now,'comboupdate',$combonum);
		}		
		$ginfochange = true;
	}
	
	if (($gamestate >= 40)&&($now > $afktime + $antiAFKertime * 60)) {//判定自动反挂机
		//include_once GAME_ROOT.'./include/system.func.php';
		antiAFK();
		$afktime = $now;
		$ginfochange = true;
	}
	
	if($gamestate >= 40) {
		$alivenum = race_alive_accounts();
		save_gameinfo();
		$should_auto_gameover = $alivenum <= 1;
		# RuleSet钩子：允许规则集覆盖连斗阶段的自动结局判断。
		# RuleSet hook: allow rulesets to override combo-stage automatic game over.
		if(function_exists('ruleset_should_auto_gameover'))
		{
			$ruleset_auto_gameover = ruleset_should_auto_gameover($alivenum,'common_combo');
			if($ruleset_auto_gameover !== NULL) $should_auto_gameover = (bool)$ruleset_auto_gameover;
		}
		# 无人存活时始终结束游戏，不允许规则集覆盖。
		# Always end the game when nobody survives; rulesets cannot override this case.
		if($alivenum <= 0) $should_auto_gameover = true;
		if($should_auto_gameover) {
			//include_once GAME_ROOT.'./include/system.func.php';
			gameover();
		}
	}
	
	}
	if($ginfochange || $lostfocus){
		save_gameinfo();
	}
	
	//除拉取聊天以外的访问都判定一下是否有新的站内信。
	include_once GAME_ROOT.'./include/messages.func.php';
	$new_messages = message_check_new($cuser);
	
	// 游戏指令及页面还会读取、保存玩家。保留初始化锁至请求结束，避免受击的
	// subliminal/技能次数被并发探索或旧页面数据覆盖；进程退出自动释放。
	// RAID/LAIKA 的请求钩子会自行取得同一把锁，沿用其原有释放与重取流程。
	// 开展位与结算、下注等旧的余额整额回写互斥。普通资料页仍在此释放锁。
	$spending_credits2 = (CURSCRIPT === 'user_profile' && ($_POST['action'] ?? '') === 'showcase_buy')
		|| (CURSCRIPT === 'alive' && in_array($gbmode ?? '',array('gsponsor','gamble'),true))
		|| (CURSCRIPT === 'vn_postitem' && ($vnmode ?? '') === 'postmode');
	if(!$spending_credits2 && (CURSCRIPT !== 'game' || function_exists('ruleset_command_request_begin_hook'))
		&& !(CURSCRIPT === 'valid' && ($mode ?? '') === 'enter' && !function_exists('ruleset_valid_page_hook'))) fclose($plock);
}
?>
