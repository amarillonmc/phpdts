<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 临时站点执行真实 user_profile.php。每次请求独立启动，重试时传入上次写回的用户行。
$repo = dirname(__DIR__,2).DIRECTORY_SEPARATOR;
function album_check($ok,$msg) {
	if(!$ok) throw new Exception($msg);
	echo "PASS: $msg\n";
}
function album_request($user,$get=array(),$post=array(),$login='本人',$password='test',$style=1) {
	file_put_contents('request.json',json_encode(array($user,$get,$post,$login,$password,$style)));
	if(is_file('result.json')) unlink('result.json');
	exec(escapeshellarg(PHP_BINARY).' -d short_open_tag=1 user_profile.php 2>&1',$lines,$status);
	$html = implode("\n",$lines);
	if($status || !is_file('result.json')) throw new Exception('资料页请求失败 '.substr($html,-1500));
	$result = json_decode(file_get_contents('result.json'),true);
	$result['html'] = $html;
	return $result;
}

if(!defined('CURSCRIPT')) {
	$cwd = getcwd();
	$dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('phpdts-album-');
	if(!mkdir($dir) || !chdir($dir)) throw new Exception('无法创建临时站点');
	$dirs = array('include','include/game','gamedata','gamedata/cache','gamedata/templates','templates','templates/default','templates/nouveau','templates/mobile','img','img/ach');
	try {
		foreach($dirs as $d) mkdir($d);
		foreach(glob($repo.'img/ach/*') as $icon) if(is_file($icon)) touch('img/ach/'.basename($icon));
		copy($repo.'user_profile.php','user_profile.php');
		file_put_contents('include/common.inc.php',"<?php define('IN_GAME',true); require ".var_export(__FILE__,true).";");
		copy($repo.'include/template.func.php','include/template.func.php');
		copy($repo.'gamedata/showcase.php','gamedata/showcase.php');
		foreach(array('achievement','achievement_album','achievement_routes','showcase','showcase_achievement','wheelchair','daily_bingo','title_rewards') as $name)
			copy($repo."include/game/$name.func.php","include/game/$name.func.php");
		foreach(array('achievement_1','achievement_flavor_1','daily_bingo','setitems_1','titles_1','title_entry','title_rewards_1','talent_1',
			'talent_titles','fcg_titles','mianhuping','flash_titles','build_titles','laika_titles','raid_titles') as $name)
			copy($repo."gamedata/cache/$name.php","gamedata/cache/$name.php");
		foreach(array('default','nouveau','mobile') as $style) {
			foreach(array('header.htm','footer.htm','css.htm','templates.lang.php','user_profile.htm','achievement_symbols.htm') as $name) {
				$path = "templates/$style/$name";
				if(is_file($repo.$path)) copy($repo.$path,$path);
			}
		}

		if(!is_file('templates/default/achievement_symbols.htm')) throw new Exception('缺少每日挑战图标模板');
		$text = require 'gamedata/cache/achievement_flavor_1.php';
		$progress = array(0=>array('l'=>2,'v'=>6),630=>array('l'=>1,'v'=>1),649=>array('v'=>2),
			208=>array('l'=>1,'v'=>array('nurse','nurse','proto','无效套装')),
			659=>array('l'=>1),601=>array('l'=>1,'v'=>10),602=>array('l'=>1,'v'=>1),600=>array('l'=>1,'v'=>6));
		$user = array('uid'=>7,'username'=>'本人','password'=>'test','groupid'=>1,'gender'=>'f','icon'=>3,
			'nick'=>0,'validgames'=>0,'wingames'=>0,'credits'=>40,'credits2'=>10,'nicksrev'=>'','achievement'=>'',
			'achrev'=>json_encode($progress),'daily'=>json_encode(array('st'=>1,'ach'=>range(601,609))));
		$new_user = array('daily'=>'','achrev'=>'') + $user;
		$empty = album_request($new_user,array(),array(),'本人','test',3);
		album_check(!$empty['writes'] && strpos($empty['html'],'mobile-ui')!==false
			&& strpos($empty['html'],'领取九宫格')!==false && strpos($empty['html'],'class="ac-card ac-cell')===false
			&& preg_match('/name="token"\s+value="([a-f0-9]+)"/',$empty['html'],$first),
			'手机版首次访问只显示领取按钮，不自动领盘');
		$claim = album_request($new_user,array(),array('action'=>'refdaily','token'=>$first[1]));
		$mobile = album_request($claim['user'],array(),array(),'本人','test',3);
		album_check($claim['status']===303 && $claim['writes']===1 && !$mobile['writes']
			&& substr_count($mobile['html'],'class="ac-card ac-cell')===9 && $mobile['album']['unlocked']===0
			&& $mobile['user']['credits']===$user['credits'] && $mobile['user']['credits2']===$user['credits2'],
			'首次领取后重新加载手机版，九格持久化且不发奖励');
		$own = album_request($user,array('action'=>'refdaily'));
		$html = $own['html'];
		$cards = array();
		foreach($own['album']['pages'] as $page) foreach($page['cards'] as $c) $cards[$c['id']][$c['stage']] = $c;
		album_check($own['user']===$user && !$own['writes'] && preg_match('/name="token"\s+value="([a-f0-9]+)"/',$html,$match),
			'本人 GET 只显示刷新表单，旧链接不能触发换盘或发奖');
		$submit = array('action'=>'refdaily','token'=>$match[1]);
		album_check(strpos($html,'data-page="end"')!==false && strpos($html,'class="ac-card')!==false
			&& substr_count($html,'class="ac-face ac-back"')===$own['album']['unlocked']+2,'实际渲染成就分组，仅已解锁的卡片和已点亮的2格有背面');
		album_check(substr_count($html,'class="ac-card ac-cell')===9 && strpos($html,$text['flavor'][601])!==false
			&& strpos($html,$text['flavor'][603])===false && strpos($html,'可连 1 线')!==false,'九宫格仅为已完成的挑战显示背面，差一格提示连线');
		$three = album_request(array('daily'=>json_encode(array('st'=>1,'ach'=>array(601,602,610)))) + $user);
		album_check(substr_count($three['html'],'class="ac-card ac-cell')===3 && strpos($three['html'],'233 切糕')!==false
			&& !$three['writes'],'未换盘时保留旧三题和原唱歌奖励');
		album_check($cards[0][2]['done'] && isset($cards[0][2]['effects']['幻想']) && !$cards[0][3]['done']
			&& !$cards[0][3]['flavor'] && empty($cards[0][3]['effects']) && strpos($html,$text['flavor'][0])!==false,
			'编号0按阶段独立解锁，已获得的头衔有说明，后续卡不提前翻面');
		album_check(strpos($cards[630][1]['reward'],'天赋')!==false && !$cards[649][1]['done'] && $cards[649][1]['progress']==='1 / 2'
			&& isset($cards[659][1]['effects']['擦肩而过'],$cards[659][1]['effects']['憧憬的大人']),
			'天赋点、善恶双印单边进度与同阶段双头衔正确区分');
		album_check($cards[208][2]['progress']==='2 / 3' && count($cards[32])===1 && count($cards[49])===2,
			'套装去重并排除无效项，旧 LOOP 和四季赞歌不多出空阶段');
		album_check($cards[13][1]['reward']==='50 积分 · 75 切糕' && $cards[34][3]['reward']==='100 积分 · 200 切糕 · 头衔「脚底抹油」'
			&& strpos($cards[69][3]['desc'],'击杀1位')!==false,'旧成就的奖励及末档要求与实际结算相符');
		album_check(!isset($cards[501]) && strpos($html,'异世般的食材')===false && strpos($html,$text['flavor'][501])===false
			&& strpos($html,$text['flavor'][502])===false,'隐藏成就未解锁时不输出名称或背面');

		$other = array('uid'=>8,'username'=>'旅人<甲>',
			'achrev'=>json_encode(array(501=>array('l'=>1),505=>array('l'=>1,'v'=>3),631=>array('l'=>1,'v'=>7))),
			'showcase'=>json_encode(array('items'=>array(),'slots'=>array('a631','')))) + $user;
		$visit = album_request($other,array('playerID'=>$other['username']),$submit,'本人','test',2);
		album_check(!$visit['writes'] && strpos($visit['html'],'name="token"')===false && strpos($visit['html'],'旅人&lt;甲&gt;')!==false
			&& strpos($visit['html'],$text['flavor'][501])!==false && strpos($visit['html'],$text['flavor'][0])===false,
			'nouveau 回退显示被访者的已解锁隐藏卡，转义名字，访客不能换盘');
		preg_match('/id="showcase-data"[^>]*>(.*?)<\/script>/s',$visit['html'],$match);
		$public = json_decode($match[1] ?? '',true);
		album_check(!isset($public['owner']) && ($public['slots'] ?? null)===array('a631')
			&& array_keys($public['items'])===array('a631') && $public['items']['a631']['tier']===3,
			'访客只能看到摆出的成就展品和当前等级，不含空位、未展出藏品和管理凭证');
		$invalid = album_request($user,array('playerID'=>'本人'),$submit,'本人','错误');
		album_check(!$invalid['writes'] && strpos($invalid['html'],'name="token"')===false,'同名但凭证错误不能领取或看到令牌');
		$invalid = album_request($user,array(),array('action'=>'refdaily','token'=>array('错误')));
		album_check(!$invalid['writes'] && $invalid['user']===$user,'非字符串令牌不能换盘');

		$fresh = album_request($user,array(),$submit);
		$board = json_decode($fresh['user']['daily'],true);
		unset($progress[601],$progress[602]);
		album_check($fresh['writes']===1 && $fresh['status']===303 && count(array_unique($board['ach']))===9
			&& json_decode($fresh['user']['achrev'],true)===$progress && $fresh['user']['credits2']===$user['credits2'],
			'有效 POST 只换一次九宫格并重定向，清除日常进度，保留生涯与余额');
		$again = album_request($fresh['user'],array(),$submit);
		album_check(!$again['writes'] && $again['user']===$fresh['user'] && strpos($again['html'],'name="token"')===false,
			'换盘后未到时间不显示领取表单，重送旧表单不重复刷新');
		$board['st'] = 2;
		$stale = album_request(array('daily'=>json_encode($board)) + $fresh['user'],array(),$submit);
		album_check(!$stale['writes'] && strpos($stale['html'],'name="token"')!==false,'即使已到换盘时间，另一盘的旧令牌也失效');

		include 'gamedata/cache/achievement_1.php';
		$all = array();
		foreach(array_filter($ach_list) as $id=>$a) $all[$id] = array('l'=>$a['lvl']);
		$full = album_request(array('achrev'=>json_encode($all)) + $user);
		$complete = $full['album']['total']===$full['album']['unlocked'];
		foreach($full['album']['pages'] as $page) foreach($page['cards'] as $card) {
			if(!$card['done'] || !$card['flavor'] || in_array('',$card['effects'],true)) $complete = false;
		}
		$tasks = require 'gamedata/cache/daily_bingo.php';
		album_check($complete && !array_diff_key($all+$tasks,$text['flavor']),'全部成就、合成日记与每日挑战有卡背文案，头衔效果无空白');

		$legacy = array_fill(0,116,0);
		$legacy[0] = $legacy[32] = 999;
		$legacy[1] = 34; $legacy[33] = 1;
		$old = array('achrev'=>'','achievement'=>implode('/',$legacy).'/') + $user;
		$visit = album_request($old,array('playerID'=>'本人'),array(),'旁观者');
		album_check(!$visit['writes'] && strpos($visit['html'],$text['flavor'][0])!==false,'访客能查看旧档进度，不触发迁移');
		$converted = album_request($old);
		$restored = json_decode($converted['user']['achrev'],true);
		$reload = album_request($converted['user']);
		album_check($converted['writes']===1 && !$reload['writes'] && $restored[0]===array('l'=>3,'v'=>34)
			&& $restored[16]===array('l'=>1,'v'=>1),'本人旧档只迁移一次，普通满档与旧结局999分别转换');
	} finally {
		foreach(array_reverse($dirs) as $d) {
			foreach(glob($d.'/*') as $file) if(is_file($file)) unlink($file);
			rmdir($d);
		}
		foreach(glob('*') as $file) if(is_file($file)) unlink($file);
		chdir($cwd); rmdir($dir);
	}
	exit;
}

// 子请求只替换站点初始化、数据库与文件锁，使用实际的模板编译器和奖励配置。
define('GAME_ROOT',getcwd().DIRECTORY_SEPARATOR);
require $repo.'include/global.func.php';
require $repo.'include/resources.func.php';
require $repo.'include/game/titles.func.php';
set_error_handler(function($level,$message,$file,$line) {
	if(error_reporting() & $level) throw new ErrorException($message,0,$level,$file,$line);
});
list($row,$_GET,$_POST,$cuser,$cpass,$TEMPLATEID_OVERRIDE) = json_decode(file_get_contents('request.json'),true);
$_REQUEST = $_POST+$_GET;
$TPLDIR_OVERRIDE = array(1=>'templates/default',2=>'templates/nouveau',3=>'templates/mobile')[$TEMPLATEID_OVERRIDE];
$gamecfg = $tplrefresh = $allowcsscache = 1;
$gtablepre = 'test_'; $charset = 'UTF-8'; $plsinfo = array(); $homepage = $error = $gameversion = '';
$now = 30000; $reset_daily_cd = 21600;
function roommng_acquire_create_lock() { return true; }
function roommng_release_create_lock($lock) {}
$db = new class {
	public $user, $writes = 0;
	function query($sql) {
		$who = "username=X'".bin2hex($this->user['username'])."'";
		if($sql==="SELECT * FROM test_users WHERE $who" || $sql==="SELECT daily,achrev,nicksrev FROM test_users WHERE $who") return $this->user;
		if($sql==="SELECT COUNT(*) FROM test_elevator_results WHERE $who AND depth>=15 AND paid=1") return false;
		if(preg_match("/^UPDATE test_users SET daily=X'([a-f0-9]+)',achrev=X'([a-f0-9]+)' WHERE $who /",$sql,$m)) {
			$this->user['daily'] = hex2bin($m[1]); $this->user['achrev'] = hex2bin($m[2]);
			$this->writes++;
			return true;
		}
		if(preg_match("/^UPDATE test_users SET achrev=X'([a-f0-9]+)' WHERE uid=7 AND BINARY COALESCE\\(achrev,''\\)=X''$/",$sql,$m) && $this->user['achrev']==='') {
			$this->user['achrev'] = hex2bin($m[1]); $this->writes++;
			return true;
		}
		throw new Exception('意外的资料读写 '.$sql);
	}
	function num_rows($result) { return 1; }
	function fetch_array($result) { return $result; }
	function affected_rows() { return $this->writes; }
};
$db->user = $row;
register_shutdown_function(function() {
	global $db,$album;
	file_put_contents('result.json',json_encode(array('user'=>$db->user,'writes'=>$db->writes,'status'=>http_response_code(),'album'=>$album)));
});
