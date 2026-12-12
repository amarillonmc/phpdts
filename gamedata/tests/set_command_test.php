<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 每次用独立进程执行真实的 command.php，下一次请求读上次 player_save 的结果。
$repo = dirname(__DIR__,2).DIRECTORY_SEPARATOR;
function set_command_check($ok,$msg) {
	if(!$ok) throw new Exception($msg);
	echo "PASS: $msg\n";
}
function set_command_request($player,$skill='nurse') {
	$post = is_array($skill) ? $skill : array('mode'=>'revskpts','command'=>'upgskill_set_'.$skill);
	file_put_contents('request.json',json_encode(array($player,$post)));
	if(is_file('player.json')) unlink('player.json');
	exec(escapeshellarg(PHP_BINARY).' -d short_open_tag=1 command.php',$lines,$status);
	$reply=json_decode(implode("\n",$lines),true);
	if($status || !isset($reply['innerHTML']['cmd']) || !is_file('player.json')) throw new Exception('指令未保存或响应不是有效的游戏 JSON');
	return array(json_decode(file_get_contents('player.json'),true),$reply['innerHTML']);
}

if(!defined('CURSCRIPT')) {
	$cwd=getcwd();
	$dir=sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('phpdts-set-command-');
	if(!mkdir($dir) || !chdir($dir)) throw new Exception('无法创建临时站点');
	try {
		mkdir('include'); mkdir('include/game');
		copy($repo.'command.php','command.php');
		file_put_contents('include/common.inc.php',"<?php define('IN_GAME',true); require ".var_export(__FILE__,true).";");
		file_put_contents('include/game.func.php','<?php');
		file_put_contents('view.php','<?php echo $GLOBALS["view"];');
		file_put_contents('include/game/revbattle.func.php','<?php namespace revbattle; function findenemy_rev($p) { $GLOBALS["cmd"]="enemy:".$p["pid"]; }');
		file_put_contents('include/game/battle.func.php','<?php function findcorpse($p) { $GLOBALS["cmd"]="corpse:".$p["pid"]; }');
		foreach(array('revclubskills_extra.func','special.func','song.inc','setitems.func','club23.func','club24.func','club25.func',
			'club25.items','aievent_minion.func','race.func','mianhuping.func','flash_skills.func','build_skills.func','laika_skills.func','raid_skills.func',
			'title_rewards.func','title_search.func','itemmain.func','fcg_skills.func') as $file)
			copy($repo.'include/game/'.$file.'.php','include/game/'.$file.'.php');
		copy($repo.'include/talent.func.php','include/talent.func.php');

		$base=array('pid'=>1,'name'=>'测试','pass'=>'test','type'=>0,'club'=>1,'hp'=>100,'inf'=>'pu','state'=>0,'cmdnum'=>0,
			'clbpara'=>array('skill'=>array()),'action'=>'','bid'=>0,'pls'=>1,'pgroup'=>0,'teamID'=>'','itms0'=>0,
			'wep'=>'针筒','wepk'=>'WK','wepe'=>10,'weps'=>1,'wepsk'=>'','weppara'=>array('used'=>1),
			'arb'=>'白衣','arbk'=>'DB','arbs'=>20,'arbe'=>10,'arbsk'=>'','arh'=>'护士帽','arhs'=>8);
		$item=array('itm0'=>'面包','itmk0'=>'HH','itme0'=>30,'itms0'=>2,'itmsk0'=>'','itmpara0'=>array('marker'=>42));
		list($p,$html)=set_command_request($item+$base);
		set_command_check($html['cmd']==='itemfind' && array_intersect_key($p,$item)===$item,'发现页打针后仍显示并保留待拾取物品');
		set_command_check($p['inf']==='u' && $p['wep']==='拳头' && !$p['weppara'] && !in_array('set_nurse',$p['clbpara']['skill'])
			&& in_array('set_bandage',$p['clbpara']['skill']),'最后一针解毒，保存空手与衣帽技能');
		list($p,$html)=set_command_request($p);
		set_command_check($p['inf']==='u' && $html['cmd']==='itemfind' && strpos($html['log'],'没有穿齐')!==false,'重发同一请求不能再治疗烧伤');
		$corpse=array('action'=>'corpse','bid'=>2,'wep'=>'四季流转的咏叹调','wepk'=>'WP','weps'=>2,'arb'=>'【春雨夏海，秋叶冬雪】')+$base;
		list($p,$html)=set_command_request($corpse,'season');
		set_command_check($html['cmd']==='corpse:2' && $p['action']==='corpse' && $p['bid']===2 && $p['wep']==='拳头'
			&& count(file('echoes.json'))===1 && count(json_decode(file_get_contents('echoes.json'),true))===4,'尸体页巡演保留搜尸目标，乐器消耗并一次写入四镇残响');
		list($p,$html)=set_command_request($p,'season');
		set_command_check($html['cmd']==='corpse:2' && count(file('echoes.json'))===1 && strpos($html['log'],'没有穿齐')!==false,'重发巡演不重复留下残响');
		list($p,$html)=set_command_request(array('action'=>'enemy','bid'=>2)+$base);
		set_command_check($html['cmd']==='enemy:2' && $p['action']==='enemy' && $p['bid']===2 && $p['weps']===1 && $p['inf']==='pu'
			&& strpos($html['log'],'请先处理当前遭遇')!==false,'敌人面前拒绝打针，保留遭遇且不消耗');

		$use = array('mode'=>'revskpts','command'=>'title_use_nurse_wep_0','title_turn'=>'0');
		$wardrobe = array('nick'=>112,'clbpara'=>array('skill'=>array('tl_reward_112')),'wep'=>'拳头','wepk'=>'WN','action'=>'corpse','bid'=>2)+$base;
		list($p,$html)=set_command_request($wardrobe,$use);
		set_command_check($html['cmd']==='corpse:2' && $p['itm1']==='针筒' && $p['itms1']===1 && $p['clbpara']['tr_112']===1,'尸体页领取更衣室缺件并保存');
		list($p,$html)=set_command_request($p,array('title_turn'=>'1')+$use);
		set_command_check(empty($p['itms2']) && $p['itms1']===1 && strpos($html['log'],'无法使用')!==false,'重读后即使更新指令次数也不能再次领取');
		$erase = array('nick'=>85,'clbpara'=>array('skill'=>array('tl_reward_85')),'sp'=>1,'msp'=>100,
			'itm1'=>'废纸','itmk1'=>'X','itme1'=>3,'itms1'=>2,'itmsk1'=>'','itmpara1'=>array('old'=>1))+$item+$base;
		$delete = array('command'=>'title_use_erase_1')+$use;
		list($p,$html)=set_command_request($erase,$delete);
		set_command_check($html['cmd']==='itemfind' && array_intersect_key($p,$item)===$item && $p['sp']===29 && !$p['itms1'] && !$p['itmpara1'],'退格键删除整格、保留手中物品和发现页');
		list($p,$html)=set_command_request(array('cmdnum'=>1)+$erase,$delete);
		set_command_check($p['itms1']===2 && $p['sp']===1,'过期的删除指令不能删除新物品');
		list($p,$html)=set_command_request(array('itmsk1'=>'V')+$erase,$delete);
		set_command_check($p['itms1']===2 && empty($p['clbpara']['tr_85']),'不可丢弃物不能被删除');
		list($p,$html)=set_command_request(array('action'=>'enemy','bid'=>2)+$wardrobe,$use);
		set_command_check($html['cmd']==='enemy:2' && empty($p['itms1']) && empty($p['clbpara']['tr_112']),'遭遇时不能领缺件或绕过战斗');
	} finally {
		foreach(array_merge(glob('include/game/*'),glob('include/*.php'),glob('*.php'),glob('*.json')) as $file) unlink($file);
		rmdir('include/game'); rmdir('include'); chdir($cwd); rmdir($dir);
	}
	exit;
}

// 临时站点仅替代数据库、外围初始化和渲染，按正常流程载入技能与套装。
define('GAME_ROOT',getcwd().DIRECTORY_SEPARATOR);
define('TPLDIR','templates');
ob_start();
require $repo.'include/resources.func.php';
require $repo.'include/game/revclubskills.func.php';
require GAME_ROOT.'include/game/itemmain.func.php';
require GAME_ROOT.'include/game/fcg_skills.func.php';
require GAME_ROOT.'include/game/title_search.func.php';
require $repo.'include/game/ending_routes.func.php';
require config('clubskills');
require config('resources');
list($fixture,$_POST)=json_decode(file_get_contents('request.json'),true);
extract($_POST);
$cuser='测试'; $cpass='test'; $gamestate=20; $tablepre='test_'; $gamecfg=1; $gamevars=array();
$now=100; $noisetime=$noiselimit=$noisemode=0; $coldtimeon=false; $alivenum=2; $chatinfo=array('公聊','队聊');
$db=new class {
	function query($sql) {
		if(strpos($sql,'SELECT lid,time,log FROM test_log ')===0) return array();
		throw new Exception($sql);
	}
	function fetch_array($rows) { return false; }
};
function config($file,$version=1) { return $GLOBALS['repo'].'gamedata/cache/'.$file.'_'.$version.'.php'; }
function get_clbpara($v) { return is_array($v) ? $v : (json_decode($v,true) ?: array()); }
function get_itmsk_array($v) { return str_split($v); }
function openfile($file) { return file($file); }
function fetch_playerdata_by_name($name) { $data=$GLOBALS['fixture']; reload_set_items($data); return $data; }
function fetch_playerdata_by_pid($pid) { return array('pid'=>$pid,'hp'=>$GLOBALS['fixture']['action']==='enemy' ? 100 : 0,'pls'=>1,'pgroup'=>0); }
function player_save($data) { file_put_contents('player.json',json_encode($data)); }
function save_gameinfo() { file_put_contents('echoes.json',json_encode($GLOBALS['gamevars']['songecho'])."\n",FILE_APPEND); }
function init_playerdata() {}
function init_profile() {}
function init_bgm() { return ''; }
function wheelchair_entry_notice(&$data) {}
function wheelchair_has($data,$skill,$active=true) { return false; }
function wheelchair_review_after(&$data,$before,$command) {}
function wheelchair_panel($data) { return ''; }
function wheelchair_penalty_count($data) { return 0; }
function template($name) { $GLOBALS['view']=$name; return GAME_ROOT.'view.php'; }
function compatible_json_encode($data) { return json_encode($data,JSON_UNESCAPED_UNICODE); }
