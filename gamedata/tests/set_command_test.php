<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 每次用独立进程执行真实的 command.php，下一次请求读上次 player_save 的结果。
$repo = dirname(__DIR__,2).DIRECTORY_SEPARATOR;
function set_command_check($ok,$msg) {
	if(!$ok) throw new Exception($msg);
	echo "PASS: $msg\n";
}
function set_command_request($player,$skill='nurse',$tpldir='') {
	$post = is_array($skill) ? $skill : array('mode'=>'revskpts','command'=>'upgskill_set_'.$skill);
	file_put_contents('request.json',json_encode(array($player,$post,$tpldir)));
	if(is_file('player.json')) unlink('player.json');
	exec(escapeshellarg(PHP_BINARY).' -d short_open_tag=1 command.php',$lines,$status);
	$reply=json_decode(implode("\n",$lines),true);
	if($status || !isset($reply['innerHTML']['cmd']) || !is_file('player.json')) throw new Exception('指令未保存或响应不是有效的游戏 JSON');
	return array(json_decode(file_get_contents('player.json'),true),$reply['innerHTML'],$reply);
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
		file_put_contents('include/game/search.func.php','<?php function search() { $GLOBALS["log"].="search-ok"; }');
		file_put_contents('include/game/revbattle.func.php','<?php namespace revbattle; function findenemy_rev($p) { $GLOBALS["cmd"]="enemy:".$p["pid"]; }');
		file_put_contents('include/game/battle.func.php','<?php function findcorpse($p) { $GLOBALS["cmd"]="corpse:".$p["pid"]; }');
		foreach(array('revclubskills_extra.func','special.func','song.inc','setitems.func','clubslct.func','club23.func','club24.func','club25.func',
			'club25.items','aievent_minion.func','race.func','mianhuping.func','flash_skills.func','build_skills.func','laika_skills.func','raid_skills.func',
			'vanity_skills.func','title_rewards.func','title_search.func','itemmain.func','fcg_skills.func') as $file)
			copy($repo.'include/game/'.$file.'.php','include/game/'.$file.'.php');
		copy($repo.'include/talent.func.php','include/talent.func.php');

		$base=array('pid'=>1,'name'=>'测试','pass'=>'test','type'=>0,'club'=>1,'hp'=>100,'inf'=>'pu','state'=>0,'cmdnum'=>0,
			'clbpara'=>array('skill'=>array()),'action'=>'','bid'=>0,'pls'=>1,'pgroup'=>0,'teamID'=>'','itms0'=>0,
			'wep'=>'针筒','wepk'=>'WK','wepe'=>10,'weps'=>1,'wepsk'=>'','weppara'=>array('used'=>1),
			'arb'=>'白衣','arbk'=>'DB','arbs'=>20,'arbe'=>10,'arbsk'=>'','arh'=>'护士帽','arhs'=>8);
		$item=array('itm0'=>'面包','itmk0'=>'HH','itme0'=>30,'itms0'=>2,'itmsk0'=>'','itmpara0'=>array('marker'=>42));
		$enter=$base;
		$enter['clbpara']['noskip_dialogue']='opening';
		list($p,$html)=set_command_request($enter,array('mode'=>'command','command'=>'search'),'./templates/nouveau');
		set_command_check($p['clbpara']['noskip_dialogue']==='opening' && strpos($html['log'],'>opening</span>')!==false,'开场未结束时搜寻仍提示阅读开场');
		list($p,$html,$reply)=set_command_request($p,array('mode'=>'command','command'=>'end_dialogue'),'./templates/nouveau');
		set_command_check(empty($p['clbpara']['noskip_dialogue']) && $html['cmd']==='command','点击进入战场后解除开场并保存');
		set_command_check($html['anum']===2 && $reply['dangerAreas']===array(0,5) && $reply['warnAreas']===array(14,21),'nouveau 回传存活人数、禁区及预警地点');
		$nv='./templates/nouveau';
		$hall=array('pls'=>34,'art'=>'Untainted Glory','arts'=>1)+$base;
		list($in,$view,$map)=set_command_request($hall,array('mode'=>'command','command'=>'legacy_hall'),$nv);
		set_command_check($map['mapGroup']===4 && $map['mapPlaces']===array(134=>'英灵殿') && !$map['dangerAreas'] && !$map['warnAreas'],'进入英灵殿，指令只返回当前分组');
		list($out,$view,$map)=set_command_request($in,array('mode'=>'command','command'=>'legacy_leave'),$nv);
		set_command_check($map['mapGroup']===0 && $map['mapPlaces'][34]==='代码洪流' && !isset($map['mapPlaces'][134]) && $map['dangerAreas']===array(0,5),'离开英灵殿，恢复标准地图与禁区');
		list($bay,$view,$map)=set_command_request(array('pgroup'=>3,'pls'=>121)+$base,array('mode'=>'command','command'=>'search'),$nv);
		set_command_check($map['mapGroup']===3 && array_keys($map['mapPlaces'])===range(120,129) && $view['pls']===$map['mapPlaces'][121],'湾城搜寻，回传十个湾城地点');
		$settings = array('pose'=>1,'tactic'=>3,'horizon'=>0)+$base;
		foreach(array('pose5'=>'pose','tac4'=>'tactic','hor1'=>'horizon') as $choice=>$field) {
			list($settings)=set_command_request($settings,array('mode'=>'special','command'=>$choice),$nv);
			set_command_check((int)$settings[$field]===(int)substr($choice,-1),'Nouveau 设置保存并重读 '.$choice);
		}
		$settings['clbpara']['ex_lock']=1;
		list($settings,$view)=set_command_request($settings,array('mode'=>'special','command'=>'hor0'),$nv);
		set_command_check((int)$settings['horizon']===1 && strpos($view['log'],'无法切换视界')!==false,'视界锁定时服务端拒绝修改');
		list($joined)=set_command_request(array('club'=>0,'wp'=>0)+$base,array('mode'=>'special','command'=>'clubsel1'),$nv);
		list($same)=set_command_request($joined,array('mode'=>'special','command'=>'clubsel2'),$nv);
		set_command_check($same['club']===1 && $same['wp']===50,'无称号可加入，已选择后不能再次加入或更换');
		list($p,$html)=set_command_request($p,array('mode'=>'command','command'=>'search'),'./templates/nouveau');
		set_command_check(strpos($html['log'],'search-ok')!==false,'重读角色后首次搜寻可进入搜索分支');
		$enter['clbpara']['ruleset_opening_story']='ACBRA_2009';
		list($p,$html)=set_command_request($enter,array('mode'=>'command','command'=>'end_dialogue'),'./templates/nouveau');
		set_command_check(empty($p['clbpara']['noskip_dialogue']) && !empty($p['clbpara']['ruleset_story_shown']),'模式专属开场在确认进入战场时标为已读');
		list($p,$html,$reply)=set_command_request($item+$base);
		set_command_check($html['anum']===2 && !isset($reply['dangerAreas']) && !isset($reply['warnAreas']),'其他界面沿用原有存活人数回包');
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

		$vanity_p = array('rage'=>80,'clbpara'=>array('skill'=>array('tl_confess','tl_fakedeath','tl_sponsor'),'skillpara'=>array('tl_confess'=>array('active'=>1),'tl_fakedeath'=>array('times'=>2))),
			'itm1'=>'美工刀','itmk1'=>'WK','itme1'=>32,'itms1'=>10,'itmsk1'=>'','itmpara1'=>'')+$item+$base;
		list($vp,$vhtml)=set_command_request($vanity_p,array('mode'=>'revskpts','command'=>'upgskill_tl_sponsor','tl_sp_slot'=>'1'));
		set_command_check($vhtml['cmd']==='itemfind' && $vp['rage']===60 && strpos((string)$vp['itmpara1'],'测试')!==false && array_intersect_key($vp,$item)===$item,'发现物品页发动冠名后保留待拾取物品并写入冠名水印');
		list($vp_en,$vhtml_en)=set_command_request(array('action'=>'enemy','bid'=>2)+$vanity_p,array('mode'=>'revskpts','command'=>'upgskill_tl_confess'));
		set_command_check($vhtml_en['cmd']==='enemy:2' && empty($vp_en['clbpara']['skillpara']['tl_confess']['active']),'遇敌页面可正常切换问心开关');
		list($vp_fd,$vhtml_fd)=set_command_request(array('action'=>'enemy','bid'=>2)+$vanity_p,array('mode'=>'revskpts','command'=>'upgskill_tl_fakedeath'));
		set_command_check($vhtml_fd['cmd']==='enemy:2' && $vp_fd['rage']===80 && strpos($vhtml_fd['log'],'请先处理当前遭遇')!==false,'遇敌页面拒绝发动碰瓷装死且不消耗怒气');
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
require $repo.'include/game/severe_status.func.php';
list($fixture,$_POST,$TPLDIR_OVERRIDE)=json_decode(file_get_contents('request.json'),true);
$ending_routes_v2 = ($TPLDIR_OVERRIDE === './templates/nouveau');
$current_ruleset_config = array();
require config('clubskills');
require config('resources');
$arealist=array(0,5,14,21,22); $areanum=1; $areaadd=2; $weather=0;
extract($_POST);
$cuser='测试'; $cpass='test'; $gamestate=20; $tablepre='test_'; $gamecfg=1; $gamevars=array();
$now=100; $noisetime=$noiselimit=$noisemode=0; $coldtimeon=false; $alivenum=2; $chatinfo=array('公聊','队聊');
$gtablepre='test_'; $udata=array('uid'=>1,'roomid'=>0); $clubavl=array();
$db=new class {
	function query($sql) {
		if(strpos($sql,'SELECT lid,time,log FROM test_log ')===0) return array();
		if(strpos($sql,'SELECT gid FROM test_winners ')===0) return array('gid'=>1);
		if(strpos($sql,'SELECT gamenum FROM test_game ')===0) return array('gamenum'=>3);
		throw new Exception($sql);
	}
	function fetch_array($rows) { return $rows ?: false; }
};
function dissociation_tick(&$data) {}
function lost_searchmemory($key,&$data) { unset($data['clbpara']['smeo']); }
function config($file,$version=1) { return $GLOBALS['repo'].'gamedata/cache/'.$file.'_'.$version.'.php'; }
function get_clbpara($v) { return is_array($v) ? $v : (json_decode($v,true) ?: array()); }
function get_itmpara($v) { return get_clbpara($v); }
function get_itmsk_array($v) { return str_split($v); }
function openfile($file) { return file($file); }
function fetch_playerdata_by_name($name) { $data=$GLOBALS['fixture']; reload_set_items($data); return $data; }
function fetch_playerdata_by_pid($pid) { return array('pid'=>$pid,'hp'=>$GLOBALS['fixture']['action']==='enemy' ? 100 : 0,'pls'=>1,'pgroup'=>0); }
function player_save($data) { file_put_contents('player.json',json_encode($data)); }
function save_gameinfo() { file_put_contents('echoes.json',json_encode($GLOBALS['gamevars']['songecho'])."\n",FILE_APPEND); }
function init_playerdata() {}
function init_profile() {}
function init_bgm() { return ''; }
function location_scene($data) { return ''; }
function wheelchair_entry_notice(&$data) {}
function wheelchair_has($data,$skill,$active=true) { return false; }
function wheelchair_review_after(&$data,$before,$command) {}
function wheelchair_panel($data) { return ''; }
function wheelchair_penalty_count($data) { return 0; }
function template($name) { $GLOBALS['view']=$name; return GAME_ROOT.'view.php'; }
function compatible_json_encode($data) { return json_encode($data,JSON_UNESCAPED_UNICODE); }
