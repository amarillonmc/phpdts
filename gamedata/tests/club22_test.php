<?php
if(!defined('IN_GAME')) exit('Access Denied');
if(!defined('GAME_ROOT')) define('GAME_ROOT', dirname(__DIR__, 2).DIRECTORY_SEPARATOR);
error_reporting(E_ALL);
ini_set('display_errors', '1');

function club22_test_assert($ok, $message)
{
	if(!$ok) {
		fwrite(STDERR, "FAIL: {$message}\n");
		exit(1);
	}
	echo "PASS: {$message}\n";
}

// 一、独立 command.php 子进程端到端验证（含发现物页、尸体页保留与遇敌拦截）
if(!defined('CURSCRIPT')) {
	$repo = GAME_ROOT;
	$cwd = getcwd();
	$dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('phpdts-club22-cmd-');
	if(!mkdir($dir) || !chdir($dir)) {
		fwrite(STDERR, "FAIL: 无法创建临时测试目录\n");
		exit(1);
	}
	try {
		mkdir('include');
		mkdir('include/game');
		mkdir('gamedata');
		mkdir('gamedata/cache');
		copy($repo.'command.php', 'command.php');
		copy($repo.'gamedata/cache/club22cfg.php', 'gamedata/cache/club22cfg.php');
		foreach(array(
			'club22.func', 'revclubskills.func', 'revclubskills_extra.func', 'special.func', 'song.inc',
			'setitems.func', 'club23.func', 'club24.func', 'club25.func', 'club25.items', 'aievent_minion.func',
			'race.func', 'mianhuping.func', 'flash_skills.func', 'build_skills.func', 'laika_skills.func',
			'raid_skills.func', 'vanity_skills.func', 'title_rewards.func', 'title_search.func', 'itemmain.func', 'fcg_skills.func'
		) as $file) {
			copy($repo.'include/game/'.$file.'.php', 'include/game/'.$file.'.php');
		}
		copy($repo.'include/talent.func.php', 'include/talent.func.php');
		copy($repo.'include/game/ending_routes.func.php', 'include/game/ending_routes.func.php');
		file_put_contents('include/game.func.php', '<?php function location_scene($data) { return ""; }');
		file_put_contents('view.php', '<?php echo $GLOBALS["view"];');
		file_put_contents('include/game/revbattle.func.php', '<?php namespace revbattle; function findenemy_rev($p) { $GLOBALS["cmd"]="enemy:".$p["pid"]; }');
		file_put_contents('include/game/battle.func.php', '<?php function findcorpse($p) { $GLOBALS["cmd"]="corpse:".$p["pid"]; }');
		$stub = <<<'PHP'
<?php
define('IN_GAME', true);
define('GAME_ROOT', __DIR__.'/../');
define('TPLDIR', './templates/default');
list($pdata, $_POST) = json_decode(file_get_contents('request.json'), true);
foreach($_POST as $k => $v) $$k = $v;
$cuser = $pdata['name']; $cpass = $pdata['pass']; $gamestate = 20; $now = 1000; $gamecfg = 1;
$coldtimeon = $showcoldtimer = 0; $arealist = array(); $areanum = $areaadd = 0; $hack = 0;
$weather = 0; $wthinfo = array('晴');
$deepzones = array(3); $poseinfo = array(1=>'作战', 2=>'强袭', 3=>'探物', 4=>'偷袭');
$noisetime = 0; $noiselimit = 0; $noisemode = ''; $noiseid = $noiseid2 = 0; $plsinfo = array(1 => '无月之影');
$nosta = '∞'; $gamevars = array(); $tablepre = 'test_'; $gtablepre = 'test_'; $alivenum = 2; $chatinfo = array('公聊', '队聊');
require_once GAME_ROOT.'include/game/revclubskills.func.php';
require_once GAME_ROOT.'include/game/title_rewards.func.php';
require_once GAME_ROOT.'include/game/ending_routes.func.php';
$cskills = array(
	'c22_fireseed' => array('name' => '枫火', 'tags' => array('passive'), 'desc' => ''),
	'c22_ember' => array('name' => '播火', 'tags' => array('active'), 'desc' => '', 'events' => array('club22_ember'), 'log' => ''),
);
$cskills_blist = $cskills_wlist = array();
class C22CmdDb {
	function query($sql) {
		if(strpos($sql, "SELECT * FROM test_players WHERE pid='501'") === 0) {
			return array(array('pid'=>501, 'name'=>'测试随从', 'hp'=>10, 'mhp'=>10, 'sp'=>10, 'msp'=>10,
				'att'=>10, 'def'=>10, 'wepe'=>1, 'arbe'=>1, 'pls'=>1, 'clbpara'=>array()));
		}
		if(preg_match("/UPDATE test_players SET pls='(\d+)', pose='(\d+)' WHERE pid='501'/", $sql, $m)) {
			file_put_contents('seed.json', json_encode(array((int)$m[1],(int)$m[2])));
		}
		return array();
	}
	function array_update($table, $data, $where) {
		if(!is_array(json_decode($data['clbpara'], true))) throw new RuntimeException('种火物品池保存失败');
	}
	function fetch_array($res) { return reset($res); }
	function num_rows($res) { return count($res); }
	function result($res, $i = 0) { return ''; }
}
$db = new C22CmdDb();
function fetch_playerdata_by_name($n) { global $pdata; return $pdata; }
function fetch_playerdata_by_pid($id) {
	global $pdata;
	if($id == 2) return array('pid' => 2, 'hp' => $pdata['action'] === 'enemy' ? 50 : 0, 'pls' => $pdata['pls'], 'pgroup' => $pdata['pgroup']);
	return null;
}
function get_clbpara($v) { return is_array($v) ? $v : (json_decode($v, true) ?: array()); }
function get_itmpara($v) { return get_clbpara($v); }
require_once GAME_ROOT.'include/game/race.func.php';
function wheelchair_entry_notice(&$p) {}
function wheelchair_has($p, $k, $a = true) { return false; }
function wheelchair_review_after(&$p, $b, $c) {}
function wheelchair_panel($p) { return ''; }
function wheelchair_penalty_count($p) { return 0; }
function init_playerdata() {}
function init_profile() {}
function init_bgm() { return ''; }
function title_search_sync(&$p) {}
function player_save($p) { file_put_contents('player.json', json_encode($p, JSON_UNESCAPED_UNICODE)); }
function template($t) { $GLOBALS['view'] = $t; return 'view.php'; }
function compatible_json_encode($d) { return json_encode($d, JSON_UNESCAPED_UNICODE); }
ob_start();
PHP;
		file_put_contents('include/common.inc.php', $stub);

		$run_cmd = function($player, $post) {
			file_put_contents('request.json', json_encode(array($player, $post), JSON_UNESCAPED_UNICODE));
			if(is_file('player.json')) unlink('player.json');
			$lines = array();
			$status = 0;
			exec(escapeshellarg(PHP_BINARY).' -d short_open_tag=1 command.php', $lines, $status);
			$reply = json_decode(implode("\n", $lines), true);
			if($status || !is_array($reply) || !is_file('player.json')) {
				throw new RuntimeException('command.php 执行失败: '.implode("\n", $lines));
			}
			return array(json_decode(file_get_contents('player.json'), true), $reply);
		};

		$base_p = array(
			'pid' => 1, 'name' => '枫火测试员', 'pass' => 'pw', 'type' => 0, 'club' => 22,
			'hp' => 200, 'mhp' => 200, 'sp' => 100, 'msp' => 100, 'ss' => 30, 'mss' => 30,
			'att' => 50, 'def' => 50, 'lvl' => 2, 'skillpoint' => 3, 'state' => 0, 'inf' => '',
			'wp' => 10, 'wk' => 10, 'wg' => 10, 'wc' => 10, 'wd' => 10, 'wf' => 10,
			'pls' => 1, 'pgroup' => 0, 'action' => '', 'bid' => 0, 'cmdnum' => 0, 'nick' => 0, 'teamID' => '',
			'wep' => '拳头', 'wepk' => 'WN', 'wepe' => 0, 'weps' => '∞', 'wepsk' => '', 'weppara' => '',
			'arb' => '内衣', 'arbk' => 'DN', 'arbe' => 0, 'arbs' => '∞', 'arbsk' => '', 'arbpara' => '',
			'arh' => '', 'arhk' => '', 'arhe' => 0, 'arhs' => 0, 'arhsk' => '', 'arhpara' => '',
			'ara' => '', 'arak' => '', 'arae' => 0, 'aras' => 0, 'arask' => '', 'arapara' => '',
			'arf' => '', 'arfk' => '', 'arfe' => 0, 'arfs' => 0, 'arfsk' => '', 'arfpara' => '',
			'art' => '', 'artk' => '', 'arte' => 0, 'arts' => 0, 'artsk' => '', 'artpara' => '',
			'clbpara' => array('skill' => array('c22_fireseed', 'c22_ember')),
		);
		for($i = 0; $i <= 6; $i++) {
			$base_p['itm'.$i] = $base_p['itmk'.$i] = $base_p['itmsk'.$i] = $base_p['itmpara'.$i] = '';
			$base_p['itme'.$i] = $base_p['itms'.$i] = 0;
		}

		// 1) 在尸体页面播火：扣技能点、保存槽位，且保留尸体现场不丢失
		$corpse_p = array('action' => 'corpse', 'bid' => 2) + $base_p;
		list($saved, $rep) = $run_cmd($corpse_p, array('mode' => 'revskpts', 'command' => 'upgskill_c22_ember', 'c22_slot' => '1', 'c22_act' => 'plant', 'c22_seed' => 'love'));
		club22_test_assert(
			$rep['innerHTML']['cmd'] === 'corpse:2'
			&& $saved['action'] === 'corpse' && $saved['bid'] === 2
			&& $saved['skillpoint'] === 2
			&& $saved['clbpara']['skillpara']['c22_ember']['slots'][1]['type'] === 'love'
			&& $saved['clbpara']['skillpara']['c22_ember']['slots'][1]['rem'] === 3,
			'尸体页播火成功落库并保留尸体交互现场'
		);

		// 2) 在发现物品页面采撷已凝结火种：直接进背包空槽，不覆盖手中的 itm0
		$item_p = $saved;
		$item_p['action'] = '';
		$item_p['bid'] = 0;
		$item_p['itm0'] = '◆火之碎片';
		$item_p['itmk0'] = 'HB';
		$item_p['itme0'] = 13337;
		$item_p['itms0'] = 1;
		$item_p['clbpara']['skillpara']['c22_ember']['slots'][1]['rem'] = 0;
		list($saved2, $rep2) = $run_cmd($item_p, array('mode' => 'revskpts', 'command' => 'upgskill_c22_ember', 'c22_slot' => '1', 'c22_act' => 'harvest'));
		club22_test_assert(
			$rep2['innerHTML']['cmd'] === 'itemfind'
			&& $saved2['itm0'] === '◆火之碎片' && $saved2['itms0'] === 1
			&& $saved2['itm1'] === '◆焰火' && $saved2['itmk1'] === 'A' && $saved2['itms1'] === 1
			&& $saved2['wp'] === 18 && $saved2['wf'] === 18
			&& empty($saved2['clbpara']['skillpara']['c22_ember']['slots'][1]),
			'物品发现页采撷直接入包且保留手中待拾取物品'
		);

		// 3) 重复提交同一采撷请求：防重复发奖
		list($saved3, $rep3) = $run_cmd($saved2, array('mode' => 'revskpts', 'command' => 'upgskill_c22_ember', 'c22_slot' => '1', 'c22_act' => 'harvest'));
		club22_test_assert(
			empty($saved3['itms2']) && $saved3['wp'] === 18,
			'重复提交采撷请求不会重复发放属性或焰火'
		);

		// 4) 活人遭遇面前拒绝播火/采撷且不绕过遭遇
		$enemy_p = $base_p;
		$enemy_p['action'] = 'enemy';
		$enemy_p['bid'] = 2;
		$enemy_p['clbpara']['skillpara']['c22_ember']['slots'][1] = array('type' => 'obsession', 'rem' => 0);
		list($saved4, $rep4) = $run_cmd($enemy_p, array('mode' => 'revskpts', 'command' => 'upgskill_c22_ember', 'c22_slot' => '1', 'c22_act' => 'harvest'));
		club22_test_assert(
			$rep4['innerHTML']['cmd'] === 'enemy:2'
			&& $saved4['action'] === 'enemy' && $saved4['bid'] === 2
			&& empty($saved4['itms1'])
			&& isset($saved4['clbpara']['skillpara']['c22_ember']['slots'][1]),
			'遭遇敌人时拒绝采撷并保留当前遭遇'
		);

		// 5) 从种火取回鱼篓。已有待拾物时保留两件物品，腾手后只转交一次。
		$basket = json_encode(array(array('itm'=>'清甜溪鲫','itmk'=>'HH','itme'=>220,'itms'=>2,'itmsk'=>'')), JSON_UNESCAPED_UNICODE);
		$item_p['clbpara']['fireseed'][501] = array('level'=>1, 'mode'=>0);
		$item_p['clbpara']['fireseed'][501]['items'][] = array('itm'=>'鱼篓子','itmk'=>'Z','itme'=>1,'itms'=>1,'itmsk'=>'Z','itmpara'=>$basket);
		$take = array('mode'=>'command','command'=>'special','sp_cmd'=>'sp_fireseed_getitem','fireseed_item_id'=>501,'item_id'=>0);
		list($held) = $run_cmd($item_p, $take);
		club22_test_assert($held['itm0'] === '◆火之碎片' && $held['clbpara']['fireseed'][501]['items'][0]['itmpara'] === $basket, '待拾物不被种火鱼篓覆盖');
		$held['itm0'] = $held['itmk0'] = '';
		$held['itms0'] = $held['itme0'] = 0;
		list($held) = $run_cmd($held, array('mode'=>'command','command'=>'special','sp_cmd'=>'sp_save_fireseed_select','select_type'=>'item','fireseed_id'=>501));
		club22_test_assert($held['clbpara']['fireseed_ui_state']['item'] == 501 && $held['clbpara']['fireseed'][501]['items'][0]['itmpara'] === $basket, '保存面板选择不破坏种火物品池');
		list($taken, $reply) = $run_cmd($held, $take);
		club22_test_assert($reply['innerHTML']['cmd'] === 'itemfind' && strpos($reply['innerHTML']['log'], '测试随从') !== false
			&& $taken['itm0'] === '鱼篓子' && $taken['itmpara0'] === $basket
			&& empty($taken['clbpara']['fireseed'][501]['items']), '腾手后取回完整鱼篓，种火物品池中移除该物品');

		// 6) 四种部署模式只改变随从姿态，拒绝的指令也有明确反馈。
		$held['pose'] = 5;
		$deploy = array('mode'=>'command','command'=>'special','sp_cmd'=>'sp_fireseed_deploy','fireseed_id'=>501,'deploy_pls'=>1);
		foreach(array(1,3,2,4) as $mode=>$pose) {
			list($p,$response) = $run_cmd($held, $deploy + array('deploy_mode'=>(string)$mode));
			club22_test_assert($p['pose'] === 5 && $p['clbpara']['fireseed'][501]['pose'] === $pose
				&& json_decode(file_get_contents('seed.json'),true) === array(1,$pose)
				&& strpos($response['innerHTML']['log'], 'DEBUG: 部署') === false, '部署模式'.$mode.'仅改变随从姿态');
		}
		list($p,$response) = $run_cmd($held, $deploy + array('deploy_mode'=>7));
		club22_test_assert($p['pose'] === 5 && !isset($p['clbpara']['fireseed'][501]['pose'])
			&& strpos($response['innerHTML']['log'], '无效的部署模式') !== false, '非法模式不改变姿态且显示拒绝原因');

		// 7) 同一次采撷回包提供强化材料。重复和降级时保留物品。
		$held['clbpara']['skillpara']['c22_ember']['slots'][1] = array('type'=>'hope','rem'=>0);
		list($p,$response) = $run_cmd($held, array('mode'=>'revskpts','command'=>'upgskill_c22_ember','c22_slot'=>'1','c22_act'=>'harvest'));
		club22_test_assert($response['clbpara']['fireseed_enhance_items'][1]['multiplier'] === 8
			&& !isset($p['clbpara']['fireseed_enhance_items']), '采撷后当次返回焰火列表，显示数据不入存档');
		$enhance = array('mode'=>'command','command'=>'special','sp_cmd'=>'sp_fireseed_enhance','enhance_fireseed_id'=>501,'enhance_item'=>'1');
		list($p,$response) = $run_cmd($p,$enhance);
		club22_test_assert($p['clbpara']['fireseed'][501]['level'] === 8 && $response['clbpara']['fireseed_enhance_items'][1]['count'] === 49
			&& strpos($response['innerHTML']['log'], '提升到了8倍') !== false && strpos($response['innerHTML']['log'], 'HsUipfcGhU') === false, '强化后数量与倍率刷新，不重载页面');
		list($p,$response) = $run_cmd($p,$enhance);
		club22_test_assert($p['itms1'] === 49 && strpos($response['innerHTML']['log'], '重复或降级') !== false, '同档强化保留材料并返回真实拒绝原因');
	} finally {
		foreach(array_merge(glob('gamedata/cache/*') ?: array(), glob('include/game/*') ?: array(), glob('include/*') ?: array(), glob('*.php') ?: array(), glob('*.json') ?: array()) as $f) {
			if(is_file($f)) unlink($f);
		}
		@rmdir('gamedata/cache');
		@rmdir('gamedata');
		@rmdir('include/game');
		@rmdir('include');
		chdir($cwd);
		@rmdir($dir);
	}
}

// 二、单元与集成验证：完整五种火种、六槽解锁、升级催熟、强化防降级、模板编译渲染
$test_ruleset = '';
function config($file, $version = 1)
{
	return GAME_ROOT.'gamedata/cache/'.$file.'_'.$version.'.php';
}
function get_clbpara($value) { return is_array($value) ? $value : (json_decode($value, true) ?: array()); }
function get_itmpara($value) { return get_clbpara($value); }
function get_itmsk_array($value) { return is_array($value) ? $value : preg_split('//u', (string)$value, -1, PREG_SPLIT_NO_EMPTY); }
function diceroll($max) { return 1; }
function addnews(...$args) {}
function logsave(...$args) {}
function save_combatinfo() {}
function save_gameinfo() {}
function language($file, $templateid = 0, $tpldir = '') { return GAME_ROOT.'templates/default/'.$file.'.lang.php'; }

class Club22TestDb
{
	public $rows = array();
	public $queries = array();
	public $mapitem = array();

	function array_update($table, $data, $where)
	{
		if($table === 'test_players' && preg_match("/^pid='(\d+)'$/", $where, $m)) $this->rows[$m[1]] = $data + $this->rows[$m[1]];
	}

	function query($sql)
	{
		$this->queries[] = $sql;
		if($sql === "SELECT * FROM test_mapitem WHERE pls='1' LIMIT 1") return $this->mapitem;
		if($sql === "DELETE FROM test_mapitem WHERE iid='7'") unset($this->mapitem[7]);
		if($sql === "SELECT * FROM test_players WHERE type>0 AND hp>1 AND pls='1'") return array($this->rows[503]);
		if(preg_match("/^UPDATE test_players SET hp='(\d+)' WHERE pid='503'$/", $sql, $m)) $this->rows[503]['hp'] = (int)$m[1];
		if(preg_match("/SELECT \* FROM .*players WHERE pid='(\d+)'/i", $sql, $m)) {
			$pid = (int)$m[1];
			return isset($this->rows[$pid]) ? array($this->rows[$pid]) : array();
		}
		if(preg_match("/UPDATE .*players SET\s+hp='(\d+)', mhp='(\d+)', sp='(\d+)', msp='(\d+)',\s+att='(\d+)', def='(\d+)', wepe='([^']*)', arbe='([^']*)'\s+WHERE pid='(\d+)'/is", $sql, $m)) {
			$pid = (int)$m[9];
			if(isset($this->rows[$pid])) {
				$this->rows[$pid]['hp'] = (int)$m[1];
				$this->rows[$pid]['mhp'] = (int)$m[2];
				$this->rows[$pid]['sp'] = (int)$m[3];
				$this->rows[$pid]['msp'] = (int)$m[4];
				$this->rows[$pid]['att'] = (int)$m[5];
				$this->rows[$pid]['def'] = (int)$m[6];
				$this->rows[$pid]['wepe'] = (int)$m[7];
				$this->rows[$pid]['arbe'] = (int)$m[8];
			}
		}
		return array();
	}

	function num_rows($res) { return is_array($res) ? count($res) : 0; }
	function fetch_array(&$res) { return is_array($res) ? array_shift($res) : false; }
	function result($res, $i = 0) { return ''; }
}

$db = new Club22TestDb();
$tablepre = 'test_';
$gtablepre = 'test_';
$now = 1000;
$log = '';
$gamecfg = 1;
$nosta = '∞';
$baseexp = 10;
$upexp = 10;

require_once GAME_ROOT.'include/template.func.php';
require_once GAME_ROOT.'include/game/revclubskills.func.php';
require_once GAME_ROOT.'include/game/title_rewards.func.php';
require_once GAME_ROOT.'include/game/ending_routes.func.php';
require_once GAME_ROOT.'include/game/clubslct.func.php';
require_once GAME_ROOT.'include/game/item.club_card.php';
// 与 move / search 一样，在函数作用域里首次载入。
(function() { require_once GAME_ROOT.'include/game/club22.func.php'; })();
club22_test_assert($fireseed_search_rate === 60 && $fireseed_drain_rate === 50, '在函数内首次载入后探物和索敌仍读到配置概率');
require_once GAME_ROOT.'include/state.func.php';
include config('resources');
include config('gamecfg');
include config('combatcfg');
include config('clubskills');

function club22_make_player($pid, $club = 0)
{
	$p = array(
		'pid' => $pid, 'name' => '歌者'.$pid, 'nm' => '你', 'pass' => 'pw', 'type' => 0, 'club' => $club,
		'hp' => 200, 'mhp' => 200, 'sp' => 100, 'msp' => 100, 'ss' => 30, 'mss' => 30,
		'att' => 40, 'def' => 50, 'lvl' => 0, 'exp' => 0, 'upexp' => 10, 'skillpoint' => 10,
		'wp' => 10, 'wk' => 10, 'wg' => 10, 'wc' => 10, 'wd' => 10, 'wf' => 10,
		'pls' => 1, 'pgroup' => 0, 'rage' => 0, 'rp' => 0, 'money' => 0, 'inf' => '', 'state' => 0,
		'action' => '', 'bid' => 0, 'killnum' => 0, 'nick' => 0, 'teamID' => '', 'teamPass' => '',
		'wep' => '拳头', 'wepk' => 'WN', 'wepe' => 0, 'weps' => '∞', 'wepsk' => '', 'weppara' => '',
		'clbpara' => array('skill' => array()),
	);
	foreach(array('wep2', 'arb', 'arh', 'ara', 'arf', 'art') as $eq) {
		$p[$eq] = $p[$eq.'k'] = $p[$eq.'sk'] = $p[$eq.'para'] = '';
		$p[$eq.'e'] = $p[$eq.'s'] = 0;
	}
	for($i = 0; $i <= 6; $i++) {
		$p['itm'.$i] = $p['itmk'.$i] = $p['itmsk'.$i] = $p['itmpara'.$i] = '';
		$p['itme'.$i] = $p['itms'.$i] = 0;
	}
	if($club) updateskill($p);
	return $p;
}

// 1. 使用「ПΑЫЙΨ」的记事本入社自动获得「枫火」与「播火」
$p = club22_make_player(1, 0);
$p['itm6'] = '「ПΑЫЙΨ」的记事本';
$p['itmk6'] = 'ZB';
$p['itme6'] = 22;
$p['itms6'] = 1;
item_club_card(6, $p);
club22_test_assert(
	$p['club'] === 22
	&& in_array('c22_fireseed', $p['clbpara']['skill'], true)
	&& in_array('c22_ember', $p['clbpara']['skill'], true)
	&& $p['itms6'] === 0,
	'使用记事本转入枫火歌者并获得枫火与播火技能'
);

// 2. 非本社玩家伪造调用拒绝
$outsider = club22_make_player(2, 1);
club22_test_assert(!club22_ember_skill($outsider, 1, 'plant', 'refrain'), '非枫火歌者无法调用播火');

// 3. 槽位解锁边界：0级可用1、2槽，3~6槽需5/9/13/17级；支持复数槽种同一种火种且不可反悔
club22_test_assert(club22_ember_skill($p, 1, 'plant', 'love') === 1 && $p['skillpoint'] === 9, '0级可在第1槽播下爱恋（扣1点）');
club22_test_assert(club22_ember_skill($p, 2, 'plant', 'love') === 1 && $p['skillpoint'] === 8, '0级可在第2槽重复播下同种火种爱恋');
club22_test_assert(club22_ember_skill($p, 3, 'plant', 'refrain') === 0 && $p['skillpoint'] === 8, '未满5级无法使用第3槽');
club22_test_assert(club22_ember_skill($p, 1, 'plant', 'refrain') === 0 && $p['skillpoint'] === 8, '已播下的火种温养期间不可反悔或覆盖');
club22_test_assert(club22_ember_skill($p, 1, 'harvest') === 0, '未凝结火种不可提前采撷');

// 4. 升级催熟：通过真实 lvlup_rev 连升5级（0->5级），1、2槽（需3级）全部凝结，且解锁第3槽
$dummy_enemy = club22_make_player(99, 0);
$p['exp'] = 9 * $baseexp;
$log = '';
lvlup_rev($p, $dummy_enemy, 1);
club22_test_assert(
	(int)$p['lvl'] === 5
	&& $p['clbpara']['skillpara']['c22_ember']['slots'][1]['rem'] === 0
	&& $p['clbpara']['skillpara']['c22_ember']['slots'][2]['rem'] === 0
	&& strpos($log, '已凝结成形') !== false,
	'lvlup_rev 升级自动推进所有已播下火种并输出凝结提示'
);

// 5. 背包满格保护：满6格时拒绝采撷且保留凝结状态，腾出空位后可连续采撷并重种
for($i = 1; $i <= 6; $i++) {
	$p['itm'.$i] = '占位物'.$i;
	$p['itmk'.$i] = 'Y';
	$p['itme'.$i] = 1;
	$p['itms'.$i] = 1;
}
club22_test_assert(
	club22_ember_skill($p, 1, 'harvest') === 0
	&& isset($p['clbpara']['skillpara']['c22_ember']['slots'][1]),
	'背包满6格时不吞火种奖励'
);
for($i = 1; $i <= 6; $i++) {
	$p['itm'.$i] = $p['itmk'.$i] = '';
	$p['itme'.$i] = $p['itms'.$i] = 0;
}
$wp_before = $p['wp'];
club22_test_assert(
	club22_ember_skill($p, 1, 'harvest') === 1
	&& club22_ember_skill($p, 2, 'harvest') === 1
	&& $p['wp'] === $wp_before + 16 && $p['wf'] === $wp_before + 16
	&& $p['itm1'] === '◆焰火' && $p['itm2'] === '◆焰火',
	'两槽爱恋采撷共+16全系熟练度并分槽获得2枚◆焰火'
);

// 6. 覆盖其余四种火种（覆唱 / 怜悯 / 执念 / 希望）与6槽全解锁
$p['lvl'] = 17;
$p['skillpoint'] = 5; // 1+1+1+2 = 5点刚好种满4种
club22_test_assert(
	club22_ember_skill($p, 1, 'plant', 'refrain') === 1
	&& club22_ember_skill($p, 3, 'plant', 'compassion') === 1
	&& club22_ember_skill($p, 4, 'plant', 'obsession') === 1
	&& club22_ember_skill($p, 6, 'plant', 'hope') === 1
	&& $p['skillpoint'] === 0,
	'17级解锁全部6槽，覆唱/怜悯/执念/希望按配置准确扣点'
);
club22_test_assert(club22_ember_skill($p, 5, 'plant', 'hope') === 0, '技能点为0时无法继续播火');

// 模拟被动挨打反击升级且 clbpara 为 JSON 字符串的场景（连升6级使全部槽位凝结）
$p['nm'] = '歌者1';
$p['clbpara'] = json_encode($p['clbpara'], JSON_UNESCAPED_UNICODE);
$lvl_log = '';
club22_on_level_up($p, 6, $lvl_log);
club22_test_assert(is_string($p['clbpara']) && strpos($lvl_log, '第6页「希望」') !== false, 'JSON形态clbpara升级催熟后保持JSON且记录日志');
$p['clbpara'] = get_clbpara($p['clbpara']);

$p['itm1'] = $p['itm2'] = $p['itmk1'] = $p['itmk2'] = '';
$p['itme1'] = $p['itms1'] = $p['itme2'] = $p['itms2'] = 0;
$snap = $p;
club22_test_assert(
	club22_ember_skill($p, 1, 'harvest') === 1
	&& club22_ember_skill($p, 3, 'harvest') === 1
	&& club22_ember_skill($p, 4, 'harvest') === 1
	&& club22_ember_skill($p, 6, 'harvest') === 1,
	'覆唱、怜悯、执念、希望全部采撷成功'
);
club22_test_assert(
	$p['mhp'] === $snap['mhp'] + 30 && $p['hp'] === $snap['hp'] + 30
	&& $p['msp'] === $snap['msp'] + 50 && $p['sp'] === $snap['sp'] + 50
	&& $p['mss'] === $snap['mss'] + 40 && $p['ss'] === $snap['ss'] + 40
	&& $p['att'] === $snap['att'] + 10 && $p['def'] === $snap['def'] + 15
	&& $p['wk'] === $snap['wk'] + 8
	&& $p['itm3'] === '◆火之碎片' && $p['itmk3'] === 'HB' && $p['itme3'] === 13337
	&& $p['itm4'] === '✦烈焰火' && $p['itmk4'] === 'A' && $p['itme4'] === 50 && $p['itms4'] === 50 && $p['itmsk4'] === 'H',
	'覆唱/怜悯/执念/希望的属性数值与凝结物品完全匹配规格'
);

// 7. kimi_no_hp / kimi_no_ss 封锁兼容性
$p['skillpoint'] = 2;
$p['clbpara']['kimi_no_hp'] = 1;
$p['clbpara']['kimi_no_ss'] = 1;
$p['hp'] = $p['mhp'] = 1;
$p['ss'] = $p['mss'] = 0;
club22_ember_skill($p, 2, 'plant', 'hope');
$dummy_log = '';
club22_on_level_up($p, 6, $dummy_log);
club22_ember_skill($p, 2, 'harvest');
club22_test_assert(
	$p['hp'] === 1 && $p['mhp'] === 1 && $p['ss'] === 0 && $p['mss'] === 0,
	'废除HP槽与歌魂槽状态下采撷不突破封锁'
);

// 8. FireseedEnhance 防降级保护测试
$pdata = club22_make_player(3, 22);
$db->rows[3] = $pdata;
$db->rows[501] = array(
	'pid' => 501, 'name' => '✦希望的焰火', 'type' => 92, 'pls' => 1,
	'hp' => 11, 'mhp' => 11, 'sp' => 600, 'msp' => 600,
	'att' => 19, 'def' => 99, 'wepe' => 1, 'arbe' => 1,
	'clbpara' => json_encode(array('owner' => 3), JSON_UNESCAPED_UNICODE),
);
$pdata['clbpara']['fireseed'][501] = array('level' => 1, 'mode' => 0, 'pls' => 1, 'pose' => 1, 'items' => array());
$pdata['itm1'] = '◆焰火'; $pdata['itmk1'] = 'A'; $pdata['itme1'] = 1; $pdata['itms1'] = 1;
$pdata['itm2'] = '✦烈焰火'; $pdata['itmk2'] = 'A'; $pdata['itme2'] = 50; $pdata['itms2'] = 1; $pdata['itmsk2'] = 'H';
$pdata['itm3'] = '★华焰火★'; $pdata['itmk3'] = 'A'; $pdata['itme3'] = 200; $pdata['itms3'] = 1; $pdata['itmsk3'] = 'HZ';

club22_test_assert(FireseedEnhance(501, 1) === false && $pdata['itms1'] === 1 && $pdata['clbpara']['fireseed'][501]['level'] === 1, '1倍种火喂1倍◆焰火拒绝空耗且不扣物品');
$pdata['itmpara2'] = '{"test":1}';
club22_test_assert(FireseedEnhance(501, 2) === true && $pdata['itms2'] === 0 && $pdata['itmpara2'] === '' && $pdata['clbpara']['fireseed'][501]['level'] === 8 && $db->rows[501]['mhp'] === 88, '1倍种火喂✦烈焰火正常升至8倍并清空已用完的材料槽');
club22_test_assert(FireseedEnhance(501, 1) === false && $pdata['itms1'] === 1 && $pdata['clbpara']['fireseed'][501]['level'] === 8 && $db->rows[501]['mhp'] === 88, '8倍种火误喂1倍◆焰火被拦截，不降级且不扣物品');
club22_test_assert(FireseedEnhance(501, 3) === true && $pdata['itms3'] === 0 && $pdata['clbpara']['fireseed'][501]['level'] === 32 && $db->rows[501]['mhp'] === 352, '8倍种火喂★华焰火★正常升至32倍');

// 9. skill_c22_ember.htm 模板编译与严格渲染（交互态 + 帮助只读态）
$tpl_tag = 'c22test_'.getmypid();
$compiled_tpl = GAME_ROOT.'gamedata/templates/'.$tpl_tag.'_skill_c22_ember.tpl.php';
try {
	parse_template('skill_c22_ember', $tpl_tag, './templates/default');
	token_get_all(file_get_contents($compiled_tpl), TOKEN_PARSE);

	set_error_handler(function($severity, $message, $file, $line) {
		throw new ErrorException($message, 0, $severity, $file, $line);
	});

	$uidata = club22_make_player(4, 22);
	$uidata['lvl'] = 10; // 已解锁1~4槽，5、6槽未解锁
	$uidata['clbpara']['skillpara']['c22_ember']['slots'][1] = array('type' => 'refrain', 'rem' => 2);
	$uidata['clbpara']['skillpara']['c22_ember']['slots'][2] = array('type' => 'obsession', 'rem' => 0);
	$no_skill_input = 0;
	ob_start();
	include $compiled_tpl;
	$html_active = ob_get_clean();
	club22_test_assert(
		strpos($html_active, '温养中（还需升 2 级）') !== false
		&& strpos($html_active, 'value="采撷"') !== false
		&& strpos($html_active, 'id="c22_seed_3"') !== false
		&& strpos($html_active, '角色达到 13 级时解锁') !== false,
		'skill_c22_ember 交互态准确渲染温养、采撷、空槽下拉与未解锁提示'
	);

	$no_skill_input = 1;
	ob_start();
	include $compiled_tpl;
	$html_help = ob_get_clean();
	club22_test_assert(
		strpos($html_help, '【覆唱】') !== false
		&& strpos($html_help, '【爱恋】') !== false
		&& strpos($html_help, 'value="播火"') === false,
		'skill_c22_ember 帮助预览态仅展示五种火种总表不渲染操作控件'
	);
	restore_error_handler();
} finally {
	if(is_file($compiled_tpl)) {
		unlink($compiled_tpl);
	}
}

// 10. 两方的跟随增益各算各的，上一击写入角色的 base_att / base_def 也不能带入下一击。
require_once GAME_ROOT.'include/game/revattr.func.php';
$weather = 0;
$singer = $pdata;
$singer['pose'] = $singer['tactic'] = 1;
$singer['base_att'] = $singer['base_def'] = 500;
$opponent = club22_make_player(5);
$no_seed = $singer;
unset($no_seed['clbpara']['fireseed']);
$base_def = \revattr\get_base_def_modifier($opponent, $no_seed, 1, 100);
$base_att = \revattr\get_base_att_modifier($no_seed, $opponent, 0, 100);
$pdata = $opponent;
club22_test_assert(\revattr\get_base_def_modifier($opponent, $singer, 1, 100) == $base_def + 32
	&& \revattr\get_base_att_modifier($singer, $opponent, 0, 100) == $base_att + 32, '无种火的对手发起战斗，歌者防守和反击均按自己32倍随从结算');
$pdata['club'] = 22;
$db->rows[502] = array('pid'=>502, 'clbpara'=>array('owner'=>5)) + $db->rows[501];
$pdata['clbpara']['fireseed'][502] = array('level'=>8, 'mode'=>0);
club22_test_assert(\revattr\get_base_def_modifier($pdata, $singer, 1, 100) == $base_def + 32
	&& \revattr\get_base_att_modifier($singer, $pdata, 0, 100) == $base_att + 32
	&& FireseedBuffBonus(100, 100)['def'] == 8, '另一歌者的8倍随从只增幅本人');
$db->rows[501]['pls'] = 2;
club22_test_assert(\revattr\get_base_def_modifier($pdata, $singer, 1, 100) == $base_def, '异地随从不再提供增益');

// 11. 一级种火检定边界，探物后重新读取保存的物品池，再拾取并开篓。
require_once GAME_ROOT.'include/game/item.nouveau_booster1.php';
$pdata = $singer;
$pdata['clbpara']['fireseed'][501]['level'] = 1;
$pdata['clbpara']['fireseed'][501]['pose'] = 2;
$db->rows[3] = $pdata;
$db->rows[501]['pls'] = 1;
$db->rows[503] = array('pid'=>503,'type'=>1,'name'=>'目标','def'=>1,'hp'=>100);
mt_srand(241); FireseedDrainNPC(1); // 53
club22_test_assert($db->rows[503]['hp'] === 100, '一级种火索敌掷出53失败');
mt_srand(82); FireseedDrainNPC(1); // 52
club22_test_assert($db->rows[503]['hp'] < 100, '一级种火索敌掷出52成功');
$pdata['clbpara']['fireseed'][501]['pose'] = 3;
$fish = array('itm'=>'清甜溪鲫','itmk'=>'HH','itme'=>220,'itms'=>2,'itmsk'=>'');
$bag = array('itm'=>'鱼篓子','itmk'=>'Z','itme'=>1,'itms'=>1,'itmsk'=>'Z','itmpara'=>json_encode(array($fish), JSON_UNESCAPED_UNICODE));
$db->mapitem[7] = array('iid'=>7,'pls'=>1) + $bag;
mt_srand(141); FireseedSearch(1); // 63
club22_test_assert(isset($db->mapitem[7]) && empty($pdata['clbpara']['fireseed'][501]['items']), '一级种火探物掷出63失败');
mt_srand(688); FireseedSearch(1); // 62
$pdata['clbpara'] = get_clbpara($db->rows[3]['clbpara']);
FireseedSearch(1);
$found = $pdata['clbpara']['fireseed'][501]['items'];
club22_test_assert(!$db->mapitem && $found === array($bag), '一级种火探物掷出62成功，重读再探不会重复拾取');
FireseedDeploy(501, 0, 1);
FireseedFollow(2);
$pdata['clbpara'] = get_clbpara($db->rows[3]['clbpara']);
$found = $pdata['clbpara']['fireseed'][501]['items'];
club22_test_assert($pdata['clbpara']['fireseed'][501]['pls'] == 2 && $found === array($bag), '改为跟随并移动后仍保留完整鱼篓');
foreach($found[0] as $field=>$value) $pdata[$field.'0'] = $value;
itemget($pdata);
$command = 'itm2';
item_nouveau_booster1(2, $pdata);
club22_test_assert($mode === 'fish_basket' && $pdata['clbpara']['fish_basket']['cookable_portions'] === 2, '从种火取回鱼篓仍能打开并料理两份鱼鲜');

echo "Club 22 regression suite complete.\n";
