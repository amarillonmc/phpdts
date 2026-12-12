<?php

if(!defined('IN_GAME')) {
	exit('Access Denied');
}

//----------------------------------------
//              底层机制函数
//----------------------------------------

function gameerrorhandler($code, $msg, $file, $line){
	global $errorinfo;
	if(!$errorinfo){return;}
	if($code == 2){$emessage = '<b style="color:#ff0">Warning</b> ';}
	elseif($code == 4){$emessage = '<b style="color:#f00">Parse</b> ';}
	elseif($code == 8){$emessage = '<b>Notice</b> ';}
	elseif($code == 256){$emessage = '<b>User Error</b> ';}
	elseif($code == 512){$emessage = '<b>User Warning</b> ';}
	elseif($code == 1024){$emessage = '<b>User Notice</b> ';}
	else{$emessage = '<b style="color:#f00>Fatal error</b> ';}
	$emessage .= "($code): $msg in $file on line $line";
	if(isset($GLOBALS['error'])){
		$GLOBALS['error'] .= '<br>'.$emessage;
	}else{
		$GLOBALS['error'] = $emessage;
	}
	return true;
}

function gexit($message = '',$file = '', $line = 0) {
	global $charset,$title,$extrahead,$allowcsscache,$errorinfo;
	global $gameversion,$cuser,$cpass;
	if (isset($_GET['is_new'])) {
		echo json_encode(array(
			"error" => $message,
		));
		exit();
	} else {
		include template('error');
		exit();
	}
}

function output($content = '') {
	//if(!$content){$content = ob_get_contents();}
	//ob_end_clean();
	//$GLOBALS['gzipcompress'] ? ob_start('ob_gzhandler') : ob_start();
	//echo $content;
	ob_end_flush();
}

//----------------------------------------
//              输入输出函数
//----------------------------------------

function gstrfilter($str) {
	if(is_array($str)) {
		foreach($str as $key => $val) {
			$str[$key] = gstrfilter($val);
		}
	} else {
		if($GLOBALS['magic_quotes_gpc']) {
			$str = stripslashes($str);
		}
		$str = str_replace("'","",$str);//屏蔽单引号'
		$str = str_replace("\\","",$str);//屏蔽反斜杠/
		$str = htmlspecialchars($str,ENT_COMPAT);//转义html特殊字符，即"<>&
	}
	return $str;
}

function language($file, $templateid = 0, $tpldir = '') {
	global $TEMPLATEID_OVERRIDE, $TPLDIR_OVERRIDE;

	// 使用覆盖变量（如果存在）
	$tpldir = $tpldir ? $tpldir : (isset($TPLDIR_OVERRIDE) && $TPLDIR_OVERRIDE ? $TPLDIR_OVERRIDE : TPLDIR);
	$templateid = $templateid ? $templateid : (isset($TEMPLATEID_OVERRIDE) && $TEMPLATEID_OVERRIDE ? $TEMPLATEID_OVERRIDE : TEMPLATEID);

	$languagepack = GAME_ROOT.'./'.$tpldir.'/'.$file.'.lang.php';
	if(file_exists($languagepack)) {
		return $languagepack;
	} elseif($tpldir != './templates/default') {
		// Fallback到默认模板的语言包
		return language($file, 1, './templates/default');
	} else {
		return FALSE;
	}
}

function template($file, $templateid = 0, $tpldir = '') {
	global $tplrefresh, $TEMPLATEID_OVERRIDE, $TPLDIR_OVERRIDE;

	// 使用覆盖变量（如果存在）
	$tpldir = $tpldir ? $tpldir : (isset($TPLDIR_OVERRIDE) && $TPLDIR_OVERRIDE ? $TPLDIR_OVERRIDE : TPLDIR);
	$templateid = $templateid ? $templateid : (isset($TEMPLATEID_OVERRIDE) && $TEMPLATEID_OVERRIDE ? $TEMPLATEID_OVERRIDE : TEMPLATEID);

	$tplfile = GAME_ROOT.'./'.$tpldir.'/'.$file.'.htm';
	$objfile = GAME_ROOT.'./gamedata/templates/'.$templateid.'_'.$file.'.tpl.php';

	// 改进的fallback机制，支持nouveau与mobile等扩展模板
	if(!file_exists($tplfile)) {
		// 如果当前模板文件不存在，尝试fallback到默认模板
		if($tpldir != './templates/default') {
			return template($file, 1, './templates/default');
		} else {
			// 如果默认模板也不存在，返回错误
			gexit("Template file '$file.htm' not found in any template directory!");
		}
	}

	if($tplrefresh == 1) {
		if(!file_exists($objfile) || filemtime($tplfile) > filemtime($objfile)) {
			require_once GAME_ROOT.'./include/template.func.php';
			parse_template($file, $templateid, $tpldir);
		}
	}
	return $objfile;
}

function dts_is_mobile_client($server = null) {
	if($server === null) $server = $_SERVER ?? array();
	if(isset($server['HTTP_SEC_CH_UA_MOBILE']) && $server['HTTP_SEC_CH_UA_MOBILE'] === '?1') {
		return true;
	}
	$ua = isset($server['HTTP_USER_AGENT']) ? (string)$server['HTTP_USER_AGENT'] : '';
	if($ua === '') return false;
	return (bool)preg_match('/Android|iPhone|iPad|iPod|Windows Phone|Mobile|Tablet|HarmonyOS|ArkWeb|Kindle|Silk\/|PlayBook|BB10|BlackBerry|Opera Mini|Opera Mobi|UCBrowser|MQQBrowser|MicroMessenger/i', $ua);
}

function dts_set_ui_mode_cookie($mode) {
	if(PHP_SAPI === 'cli' || headers_sent()) return;
	$secure = isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443;
	if($mode === 'mobile' || $mode === 'desktop') {
		setcookie('dts_ui_mode', $mode, time() + 86400 * 365, '/', '', $secure);
	} else {
		setcookie('dts_ui_mode', '', time() - 86400, '/', '', $secure);
	}
}

function dts_resolve_ui_template($udata = null, $server = null, $get = null, $cookie = null) {
	if($server === null) $server = $_SERVER ?? array();
	if($get === null) $get = $_GET ?? array();
	if($cookie === null) $cookie = $_COOKIE ?? array();

	$ui_mode = isset($cookie['dts_ui_mode']) ? (string)$cookie['dts_ui_mode'] : '';
	if(isset($get['ui_mode']) && is_string($get['ui_mode'])) {
		$req_mode = $get['ui_mode'];
		if($req_mode === 'mobile' || $req_mode === 'desktop') {
			$ui_mode = $req_mode;
			$_COOKIE['dts_ui_mode'] = $req_mode;
			dts_set_ui_mode_cookie($req_mode);
		} elseif($req_mode === 'auto') {
			$ui_mode = '';
			unset($_COOKIE['dts_ui_mode']);
			dts_set_ui_mode_cookie('auto');
		}
	}

	$user_templateid = (is_array($udata) && isset($udata['u_templateid'])) ? intval($udata['u_templateid']) : 0;

	if($ui_mode === 'mobile') {
		$target_id = 3;
	} elseif($ui_mode === 'desktop') {
		// 切换回原版界面时，若账户原先选的是移动专版则回退经典界面，否则保留账户选择的桌面模板。
		$target_id = ($user_templateid === 3) ? 0 : $user_templateid;
	} elseif(dts_is_mobile_client($server)) {
		$target_id = 3;
	} else {
		$target_id = $user_templateid;
	}

	switch($target_id) {
		case 1:
			if(file_exists(GAME_ROOT.'./templates/luluxia')) {
				return array(1, './templates/luluxia');
			}
			return array(1, './templates/default');
		case 2:
			if(file_exists(GAME_ROOT.'./templates/nouveau')) {
				return array(2, './templates/nouveau');
			}
			return array(1, './templates/default');
		case 3:
			if(file_exists(GAME_ROOT.'./templates/mobile')) {
				return array(3, './templates/mobile');
			}
			return array(1, './templates/default');
		default:
			return array(null, null);
	}
}

function content($file = '') {
	ob_clean();
	include template($file);
	$content = ob_get_contents();
	ob_end_clean();
	$GLOBALS['gzipcompress'] ? ob_start('ob_gzhandler') : ob_start();
	return $content;
}

function gsetcookie($var, $value, $life = 0, $prefix = 1) {
	global $gtablepre, $cookiedomain, $cookiepath, $now, $_SERVER;
	setcookie(($prefix ? $gtablepre : '').$var, $value,
		$life ? $now + $life : 0, $cookiepath,
		$cookiedomain, $_SERVER['SERVER_PORT'] == 443 ? 1 : 0);
}

function clearcookies() {
	global $cookiepath, $cookiedomain, $game_uid, $game_user, $game_pw, $game_secques, $adminid, $groupid, $credits;
	dsetcookie('auth', '', -86400 * 365);

	$game_uid = $adminid = $credits = 0;
	$game_user = $game_pw = $game_secques = '';
}

function config($file = '', $cfg = 1) {
	global $groomid, $db, $gtablepre;

	// 检查当前房间是否使用RuleSet
	$ruleset_id = '';
	if (isset($groomid) && isset($db) && isset($gtablepre)) {
		$room_id = intval($groomid);
		$result = $db->query("SELECT gruleset FROM {$gtablepre}game WHERE groomid = {$room_id}");
		if ($db->num_rows($result)) {
			$room_data = $db->fetch_array($result);
			$ruleset_id = $room_data['gruleset'];
		}
	}

	// 如果房间使用RuleSet，优先加载RuleSet资源文件
	if (!empty($ruleset_id)) {
		$ruleset_file = GAME_ROOT."./gamedata/ruleset/{$ruleset_id}/cache/{$file}_{$cfg}.php";
		if (file_exists($ruleset_file)) {
			return $ruleset_file;
		}
		// 如果RuleSet文件不存在，fallback到默认文件
		$ruleset_file = GAME_ROOT."./gamedata/ruleset/{$ruleset_id}/cache/{$file}_1.php";
		if (file_exists($ruleset_file)) {
			return $ruleset_file;
		}
	}

	// 默认加载逻辑
	$cfgfile = file_exists(GAME_ROOT."./gamedata/cache/{$file}_{$cfg}.php") ? GAME_ROOT."./gamedata/cache/{$file}_{$cfg}.php" : GAME_ROOT."./gamedata/cache/{$file}_1.php";
	return $cfgfile;
}

function tempfile($file = '') {
	$tempfile = file_exists(GAME_ROOT."./templates/default/{$file}.htm") ? GAME_ROOT."./templates/default/{$file}.htm" : 0;
	return $tempfile;
}

function dir_clear($dir) {
	$directory = dir($dir);
	while($entry = $directory->read()) {
		$filename = $dir.'/'.$entry;
		if(is_file($filename)) {
			unlink($filename);
		}
	}
	$directory->close();
}

//读取文件
function readover($filename,$method="rb"){
	strpos($filename,'..')!==false && exit('Forbidden');
	//$filedata=file_get_contents($filename);
	$handle=fopen($filename,$method);
	if(flock($handle,LOCK_SH)){
		$filedata='';
		while (!feof($handle)) {
   		$filedata .= fread($handle, 8192);
		}
		//$filedata.=fread($handle,filesize($filename));
		fclose($handle);
	} else {exit ('Read file error.');}
	return $filedata;
}

//写入文件
function writeover($filename,$data,$method="rb+",$iflock=1,$check=1,$chmod=1){
	$check && strpos($filename,'..')!==false && exit('Forbidden');
	touch($filename);
	$handle=fopen($filename,$method);
	if($iflock){
		if(flock($handle,LOCK_EX)){
			fwrite($handle,$data);
			if($method=="rb+") ftruncate($handle,strlen($data));
			fclose($handle);
		} else {var_dump($filename);exit ('Write file error.');}
	} else {
		fwrite($handle,$data);
		if($method=="rb+") ftruncate($handle,strlen($data));
		fclose($handle);
	}
	$chmod && chmod($filename,0777);
	return;
}

//打开文件，以数组形式返回
function openfile($filename){
	$filedata=readover($filename);
	$filedata=str_replace("\n","\n<:game:>",$filedata);
	$filedb=explode("<:game:>",$filedata);
	$count=count($filedb);
	if($filedb[$count-1]==''||$filedb[$count-1]=="\r"){unset($filedb[$count-1]);}
	if(empty($filedb)){$filedb[0]='';}
	return $filedb;
}

function compatible_json_encode($data){	//自动选择使用内置函数或者自定义函数，结合JSON.php可做到兼容低版本PHP
	if(version_compare(PHP_VERSION, '5.2.0', '<')) {
		require_once GAME_ROOT.'./include/JSON.php';
		$json = new Services_JSON();
		$jdata = $json->encode($data);
	} else{
		// 使用 JSON_UNESCAPED_UNICODE 标志以正确处理中文字符
		if(version_compare(PHP_VERSION, '5.4.0', '>=')) {
			$jdata = json_encode($data, JSON_UNESCAPED_UNICODE);
		} else {
			$jdata = json_encode($data);
		}
	}
	return $jdata;
}

//----------------------------------------
//              重要游戏函数
//----------------------------------------

function addnews($t = 0, $n = '',$a='',$b='',$c = '', $d = '', $e = '') {
	global $now,$db,$tablepre,$gtablepre;
	$t = $t ? $t : $now;
	/*$newsfile = GAME_ROOT.'./gamedata/newsinfo.php';
	touch($newsfile);*/
	if(is_array($a)){
		$a=implode('_',$a);
	}
	if(strpos($n,'death11') === 0  || strpos($n,'death32') === 0) {
		$result = $db->query("SELECT lastword FROM {$gtablepre}users WHERE username = '$a'");
		// AI 分体没有独立账户，死亡新闻仍以分体名发布，遗言留空。
		$e = $lastword = $db->fetch_array($result)['lastword'] ?? '';
		$db->query("INSERT INTO {$tablepre}chat (type,`time`,send,recv,msg) VALUES ('3','$t','$a','$c','$lastword')");
	}	elseif(strpos($n,'death15') === 0 || strpos($n,'death16') === 0) {
		$result = $db->query("SELECT lastword FROM {$gtablepre}users WHERE username = '$a'");
		$e = $lastword = $db->result($result, 0);
		$result = $db->query("SELECT pls FROM {$tablepre}players WHERE name = '$a' AND type = '0'");
		$place = $db->result($result, 0);
		$db->query("INSERT INTO {$tablepre}chat (type,`time`,send,recv,msg) VALUES ('3','$t','$a','$place','$lastword')");
	}
	$db->query("INSERT INTO {$tablepre}newsinfo (`time`,`news`,`a`,`b`,`c`,`d`,`e`) VALUES ('$t','$n','$a','$b','$c','$d','$e')");
}

function logsave($pid,$time,$log = '',$type = 's'){

	global $db,$tablepre;
	$ldata['toid']=$pid;
	$ldata['type']=$type;
	$ldata['prcsd']=0;
	$ldata['time']=$time;
	$ldata['log']=$log;
	//$db->query("INSERT INTO {$tablepre}log (toid,type,`time`,log) VALUES ('$pid','$type','$time','$log')");
	$db->array_insert("{$tablepre}log", $ldata);
	return;
}

function load_gameinfo() {
	global $now,$db,$gtablepre,$tablepre;
	global $groomid,$gamenum,$gamestate,$lastupdate,$starttime,$winmode,$winner,$arealist,$areanum,$areatime,$areawarn,$validnum,$alivenum,$deathnum,$afktime,$optime,$weather,$hack,$combonum,$gamevars;
	global $hdamage,$hplayer,$noisetime,$noisepls,$noiseid,$noiseid2,$noisemode;
	$result = $db->query("SELECT * FROM {$gtablepre}game WHERE groomid = {$groomid}");
	$gameinfo = $db->fetch_array($result);
	if(!empty($gameinfo)) extract($gameinfo);
	$arealist = explode(',',$gameinfo['arealist']);
	$gamevars = json_decode($gamevars,true);
	$noisevars = json_decode($noisevars,true);
	if(!empty($noisevars)) extract($noisevars);
	if(isset($gamevars['sanmaact']) && isset($gamevars['sanmadead'])) unset($gamevars['sanmaact']);
	return Array($gamestate,$gamevars);
}

function save_gameinfo()
{
	global $now,$db,$gtablepre,$tablepre;
	global $groomid,$gamenum,$gamestate,$lastupdate,$starttime,$winmode,$winner,$arealist,$areanum,$areatime,$areawarn,$validnum,$alivenum,$deathnum,$afktime,$optime,$weather,$hack,$combonum,$gamevars;
	if(!isset($gamenum)||!isset($gamestate)){return;}

	if($gamestate > 10)
	{
		if(function_exists('ending_routes_enabled') && ending_routes_enabled()) {
			// AI 分体是独立战斗单位，参战人数与存活人数仍按主账号计。
			$validnum = $alivenum = 0;
			$result = $db->query("SELECT hp,clbpara FROM {$tablepre}players WHERE type=0");
			while($row = $db->fetch_array($result)) {
				$para = get_clbpara($row['clbpara']);
				if(!empty($para['ai_master'])) continue;
				$validnum++;
				if($row['hp']>0) $alivenum++;
			}
		} else {
			$result = $db->query("SELECT pid FROM {$tablepre}players WHERE type=0");
			$validnum = $db->num_rows($result);
			$result = $db->query("SELECT pid FROM {$tablepre}players WHERE hp>0 AND type=0");
			$alivenum = $db->num_rows($result);
		}
		$result = $db->query("SELECT pid FROM {$tablepre}players WHERE hp<=0 OR state>=10");
		$deathnum = $db->num_rows($result);
		// RuleSet钩子：修正规则集专属单位是否计入全局死亡数。
		// RuleSet hook: adjust whether mode-specific units count toward the global death total.
		if(function_exists('ruleset_adjust_deathnum_hook'))
		{
			$ruleset_deathnum = ruleset_adjust_deathnum_hook($deathnum);
			if($ruleset_deathnum !== NULL) $deathnum = max(0,intval($ruleset_deathnum));
		}
	}
	else
	{
		$validnum = $alivenum = $deathnum = 0;
	}

	if(empty($afktime)){$afktime = $now;}
	if(empty($optime)){$optime = $now;}
	$gameinfo = Array();
	$gameinfo['gamenum'] = $gamenum;
	$gameinfo['gamestate'] = $gamestate;
	//$gameinfo['lastupdate'] = $now;//注意此处
	$gameinfo['starttime'] = $starttime;
	$gameinfo['winmode'] = $winmode;
	$gameinfo['winner'] = $winner;
	$gameinfo['arealist'] = implode(',',$arealist);
	$gameinfo['areanum'] = $areanum;
	$gameinfo['areatime'] = $areatime;
	$gameinfo['areawarn'] = $areawarn;
	$gameinfo['validnum'] = $validnum;
	$gameinfo['alivenum'] = $alivenum;
	$gameinfo['deathnum'] = $deathnum;
	$gameinfo['afktime'] = $afktime;
	$gameinfo['optime'] = $optime;
	$gameinfo['weather'] = $weather;
	if(function_exists('title_search_room_update')) title_search_room_update();
	//$gamevars0 = ($gamevars['sanmaact'] ? 1 : 0) + ($gamevars['sanmadead'] ? 2 : 0);
	$gameinfo['gamevars'] = json_encode($gamevars,JSON_UNESCAPED_UNICODE);
	$gameinfo['hack'] = $hack;
	$gameinfo['combonum'] = $combonum;

	$db->array_update("{$gtablepre}game",$gameinfo,"groomid = {$groomid}");
	return;
}



function save_combatinfo(){
	global $db,$gtablepre,$groomid,$gamenum,$hdamage,$hplayer,$noisevars,$noisetime,$noisepls,$noiseid,$noiseid2,$noisemode;
	if(!$hdamage){$hdamage = 0;}
	if(!$noisetime){$noisetime = 0;}
	if(!$noisepls){$noisepls = 0;}
	if(!$noiseid){$noiseid = 0;}
	if(!$noiseid2){$noiseid2 = 0;}
	if(!$noisemode){$noisemode = '';}
	$noisevars = Array();
	$noisevars['noisetime'] = $noisetime;
	$noisevars['noisepls'] = $noisepls;
	$noisevars['noiseid'] = $noiseid;
	$noisevars['noiseid2'] = $noiseid2;
	$noisevars['noisemode'] = $noisemode;
	$noisevars = json_encode($noisevars,JSON_UNESCAPED_UNICODE);
	$nginfo = array();
	foreach(array('hdamage','hplayer','noisevars') as $nval){
		$nginfo[$nval] = $$nval;
	}

	$db->array_update("{$gtablepre}game",$nginfo,"groomid = {$groomid}");
	return;
}

function getchat($last,$team='',$limit=0) {
	global $db,$tablepre,$chatlimit,$chatinfo,$plsinfo,$hplsinfo;
	$limit = $limit ? $limit : $chatlimit;
	$result = $db->query("SELECT * FROM {$tablepre}chat WHERE cid>'$last' AND (type!='1' OR (type='1' AND recv='$team')) ORDER BY cid desc LIMIT $limit");
	$chatdata = Array('lastcid' => $last, 'msg' => array());
	if(!$db->num_rows($result)){$chatdata = array('lastcid' => $last, 'msg' => '');return $chatdata;}

	//登记非功能性地点信息时合并隐藏地点
	$tplsinfo = $plsinfo;
	foreach($hplsinfo as $hgroup=>$hpls) $tplsinfo += $hpls;

	while($chat = $db->fetch_array($result)) {
		//if(!$chatdata['lastcid']){$chatdata['lastcid'] = $chat['cid'];}
		if($chatdata['lastcid'] < $chat['cid']){$chatdata['lastcid'] = $chat['cid'];}
		$chat['msg'] = htmlspecialchars($chat['msg']);
		$chat['msg'] = preg_replace('/\[(\w+)\]/', "<img src='img/emoticons/$1.png'>",$chat['msg']);
		if($chat['type'] == '0') {
			$msg = "【{$chatinfo[$chat['type']]}】{$chat['send']}：{$chat['msg']}".date("\(H:i:s\)",$chat['time']).'<br>';
		} elseif($chat['type'] == '1') {
			$msg = "<span class=\"clan\">【{$chatinfo[$chat['type']]}】{$chat['send']}：{$chat['msg']}".date("\(H:i:s\)",$chat['time']).'</span><br>';
		} elseif($chat['type'] == '2') {
			$msg = "<span class=\"lime\">【{$chatinfo[$chat['type']]}】{$chat['send']}：{$chat['msg']}".date("\(H:i:s\)",$chat['time']).'</span><br>';
		} elseif($chat['type'] == '3') {
			if ($chat['msg']){
				$msg = "<span class=\"red\">【{$tplsinfo[$chat['recv']]}】{$chat['send']}：{$chat['msg']} ".date("\(H:i:s\)",$chat['time']).'</span><br>';
			} else {
				$msg = "<span class=\"red\">【{$tplsinfo[$chat['recv']]}】{$chat['send']} 什么都没说就死去了 ".date("\(H:i:s\)",$chat['time']).'</span><br>';
			}
		} elseif($chat['type'] == '4') {
			$msg = "<span class=\"yellow\">【{$chatinfo[$chat['type']]}】{$chat['msg']}".date("\(H:i:s\)",$chat['time']).'</span><br>';
		} elseif($chat['type'] == '5') {
			$msg = "<span class=\"yellow\">【{$chatinfo[$chat['type']]}】{$chat['msg']}".date("\(H:i:s\)",$chat['time']).'</span><br>';
		}
		//表情
		//$msg = preg_replace('/\[(\w+)\]/', "<img src='img/emoticons/$1.png'>", $msg);
		$chatdata['msg'][$chat['cid']] = $msg;
	}
	return $chatdata;
}

//获取表情
function get_emdata()
{
	global $emdata;
	$emdir = 'img/emoticons/';
	$emfiles = glob($emdir . '*.png');
	$emdata = array();
	foreach ($emfiles as $emfile) {
		$name = basename($emfile, '.png');
		$emdata[] = "<img src='$emdir$name.png' alt='$name' onClick=\"insertEm('$name')\">";
  	}
	return $emdata;
}


function storyputchat($time,$type){
	global $db,$tablepre,$now,$syschatinfo,$gamestate,$rdown,$bdown,$ldown,$kdown;
	if(!$time){$time = $now;}
	if($type == 'areawarn'){
		if($gamestate == 20){
			$type = 'areawarn20';
		}else{
			$type = 'areawarn40';
		}
	}elseif($type == 'areaadd'){
		if($gamestate == 20){
			$type = 'areaadd20';
		}else{
			$type = 'areaadd40';
		}
	}
	$msgs = Array();
	$chat = $syschatinfo[$type];
	$list = Array('r' => 0, 'b' => 0, 'l' => 0, 'k'=> 0);
	if($rdown){$list['r'] = 1;}
	if($bdown){$list['b'] = 1;}
	if($ldown){$list['l'] = 1;}
	if($kdown){$list['k'] = 1;}
	foreach($chat as $val){
		$judge = $val[0];
		$flag = true;
		for($i=0;$i < strlen($judge);$i+=2){
			$judge0 = substr($judge,$i,1);
			$judge1 = substr($judge,$i+1,1);
			if($list[$judge0] != $judge1){
				$flag = false;
				break;
			}
		}
		if($flag){$msgs[] = $val;}
	}
	if(!empty($msgs)){
		shuffle($msgs);
		$msgs = $msgs[0];
		$send = $msgs[1];
		$msg = $msgs[2];
		$db->query("INSERT INTO {$tablepre}chat (type,`time`,send,msg) VALUES ('2','$time','$send','$msg')");
	}
	return;
}

function systemputchat($time,$type,$msg = ''){
	global $db,$tablepre,$now;
	if(!$time){$time = $now;}
	if($type == 'areaadd' || $type == 'areawarn'){
		$alist = $msg;
		$msg = '';
		global $plsinfo;
		foreach($alist as $ar) {
			$msg .= "$plsinfo[$ar] ";
		}
		if($type == 'areaadd'){
			$msg = '增加禁区：'.$msg;
		}elseif($type == 'areawarn'){
			$msg = '警告，以下区域即将成为禁区：'.$msg;
		}
	}elseif($type == 'combo'){
		$msg = '游戏进入连斗阶段！';
	}elseif($type == 'comboupdate'){
		$msg = '连斗死亡判断数修正为'.$msg.'人！';
	}elseif($type == 'duel'){
		$msg = '游戏进入死斗模式！';
	}elseif($type == 'newgame'){
		$msg = '游戏开始！';
	}elseif($type == 'gameover'){
		$msg = '游戏结束！';
	}
	$db->query("INSERT INTO {$tablepre}chat (type,`time`,send,msg) VALUES ('5','$time','','$msg')");
	return;
}

function getmicrotime(){
	list($usec, $sec) = explode(" ",microtime());
	return ((float)$usec + (float)$sec);
}

function putmicrotime($t_s,$t_e,$file,$info)
{
	$mtime = ($t_e - $t_s)*1000;
	writeover( $file.'.txt',"$info ；执行时间：$mtime 毫秒 \n",'ab');
}

//格式化储存player表 可能也是四面的遗产
function update_db_player_structure($type=0)
{
	global $db,$gtablepre,$tablepre,$checkstr;
	$db_player_structure = $db_player_structure_types = $tpldata = Array();

	$dps_need_update = 0;//判定是否需要更新玩家字段
	$dps_file = GAME_ROOT.'./gamedata/bak/db_player_structure.config.php';
	$sql_file = GAME_ROOT.'./gamedata/sql/players.sql';
	if(!file_exists($dps_file) || filemtime($sql_file) > filemtime($dps_file)){
		$dps_need_update = 1;
	}

	if($dps_need_update){//如果要更新，直接新建一个表，不需要依赖已有的players表
		$sql = file_get_contents($sql_file);
		$sql = str_replace("\r", "\n", str_replace(' bra_', ' '.$gtablepre.'tmp_', $sql));
		$db->queries($sql);
		$result = $db->query("DESCRIBE {$gtablepre}tmp_players");
		while ($sttdata = $db->fetch_array($result))
		{
			global ${$sttdata['Field']};
			$db_player_structure[] = $sttdata['Field'];
			$db_player_structure_types[$sttdata['Field']] = $sttdata['Type'];
			//array_push($db_player_structure,$pdata['Field']);
		}
		$dps_cont = str_replace('?>','',str_replace('<?','<?php',$checkstr));
		$dps_cont .= '$db_player_structure = ' . var_export($db_player_structure,1).";\r\n".'$db_player_structure_types = ' . var_export($db_player_structure_types,1).";\r\n?>";
		writeover($dps_file, $dps_cont);
		chmod($dps_file,0777);

	}else{//若不需要更新，则直接读文件就好
		include $dps_file ;
	}
	return $type ? $db_player_structure_types : $db_player_structure;
}
//返回一个只有数据库合法字段键名的pdata数组
function player_format_with_db_structure($data){
    $ndata=Array();
    $db_player_structure = update_db_player_structure();
    foreach ($db_player_structure as $key)
    {
        // 字段可能仍与全局变量引用绑定；只序列化输出行，不能改写调用方的运行状态。
		$ndata[$key]=isset($data[$key]) ? (is_array($data[$key]) ? json_encode($data[$key],JSON_UNESCAPED_UNICODE) : $data[$key]) : '';
    }
	include_once GAME_ROOT.'./include/game/itemmain.func.php';
	reload_equip_items($ndata);
    return $ndata;
}

// 公共初始化中的反挂机、禁区死亡与玩家指令共用这套保存逻辑。
function player_save($data){
	global $db,$gtablepre,$tablepre;
	$ndata = Array();
	if(isset($data['pid'])){
		$pid = $data['pid'];
		//检查杂项成就
		include_once GAME_ROOT.'./include/game/achievement.func.php';
		check_misc_achievement_rev($data);
		$ndata = player_format_with_db_structure($data);
		unset($data);
		$db->array_update("{$tablepre}players",$ndata,"pid='$pid'");
	}
	return;
}

# 处理道具名的显示信息
function parse_nameinfo_desc($info, $subinfo='', $short='', $tiptype='', $itmpara='', $itmk='')
{
	global $tps_name, $tps_names, $tps_name_lore, $noitm;
	global $horizon;

	if(empty($info)) return $noitm;

	$ttypes = $tiptype ? $tiptype : 'tooltip';
	$info_f = $info_tp = '';

	# 首先检查带前缀的道具名是否有特殊介绍
	# 如果没有，过滤掉前缀
	if(!isset($tps_name[$info]) && !isset($tps_names[$info]))
	{
		$tinfo = preg_replace('/贪食的|锋利的|电气|毒性|\[\+.*\]|-改/', '', $info);
	}
	else
	{
		$tinfo = $info;
	}

	if(isset($tps_name[$tinfo]) && !is_array($tps_name[$tinfo]) && isset($tps_names[$tps_name[$tinfo]]))
	{
		$ts = $tps_names[$tps_name[$tinfo]];
		$info_f = isset($ts['class']) ? $ts['class'] : '';
		$info_tp = isset($ts['title']) ? $ts['title'] : '';
	}
	elseif(isset($tps_name[$tinfo]))
	{
		$tip = $tps_name[$tinfo];
		$kind = $itmk ? substr($itmk,0,$itmk[0] === 'D' ? 2 : 1) : '';
		if(empty($tip['set_kinds']) || ($info === $tinfo && (!$kind || in_array($kind,$tip['set_kinds'],true)))) {
			$info_f = $tip['class'] ?? '';
			$info_tp = $tip['title'] ?? '';
		}
	}

	# 灵子视界内，可以看到特殊信息
	if($subinfo == 1 && isset($tps_name_lore[$tinfo]))
	{
		if(!empty($info_tp)) $info_tp .= "\r";
		$info_tp .= $tps_name_lore[$tinfo]['title'];
	}

	# 处理 itmpara 字段的 tooltip
	if(!empty($itmpara))
	{
		// 引入 itmpara_tooltip 函数
		if(!function_exists('parse_itmpara_tooltip'))
		{
			include_once GAME_ROOT.'./include/game/itmpara_tooltip.func.php';
			include_once GAME_ROOT.'./gamedata/cache/itmpara_tooltip.php';
		}

		// 解析 itmpara tooltip
		$tooltip_content = parse_itmpara_tooltip($itmpara, $itmk);

		// 如果有 itmpara tooltip，添加到现有 tooltip
		if(!empty($tooltip_content))
		{
			if(!empty($info_tp)) $info_tp .= "\r";
			$info_tp .= $tooltip_content;
		}
	}

	if(!empty($info_f)) $info_f = "class=\"{$info_f}\"";

	// 对 tooltip 内容进行 HTML 转义
	if(!empty($info_tp)) {
		// 使用 htmlspecialchars 进行 HTML 转义
		$escaped_tp = htmlspecialchars($info_tp, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$info_tp = "{$ttypes}=\"{$escaped_tp}\"";
	}

	$info = "<span {$info_f} {$info_tp}>{$info}</span>";
	return $info;
}

# 处理道具类别的显示信息
function parse_kinfo_desc($info,$subinfo='',$short='',$tiptype='')
{
	global $iteminfo,$tps_ik,$noitm;

	if(empty($info)) return $noitm;

	$ttypes = $tiptype ? $tiptype : 'tooltip';

	# 获取该道具的通用类别，保存在$v_info内
	# 如果该道具类别没有特殊介绍，则直接使用通用类别
	foreach($iteminfo as $info_key => $info_value)
	{
		if(strpos($info,$info_key)===0)
		{
			$v_info = $info_key;
			break;
		}
	}
	if(!isset($tps_ik[$info])) $info = $v_info;

	$info_f = isset($tps_ik[$info]['class']) ? $tps_ik[$info]['class'] : '';
	$info_tp = isset($tps_ik[$info]['title']) ? $tps_ik[$info]['title'] : '';

	# 传入了属性作为辅助参数时
	if($info == 'WJ')
	{
		$info_tp.= "需装填「重型弹药」";
	}
	elseif(!empty($subinfo))
	{
		if(!empty($info_tp)) $info_tp .= "\r";
		if(!is_array($subinfo)) $subinfo = get_itmsk_array($subinfo);
		if($info == 'WG' || $info == 'WGK' || $info == 'WDG')
		{
			if(in_array('e',$subinfo) || in_array('w',$subinfo)) $info_tp.= "需装填「能源弹药」";
			elseif(in_array('u',$subinfo) || in_array('i',$subinfo)) $info_tp.= "需装填「气体弹药」";
			elseif(in_array('r',$subinfo)) $info_tp.= "需装填「机枪子弹」";
		}
	}
	else
	{
		if($info == 'WG' || $info == 'WGK' || $info == 'WDG') $info_tp.= "需装填「手枪弹药」";
	}

	if(!empty($info_f)) $info_f = "class=\"{$info_f}\"";
	if(!empty($info_tp)) $info_tp = "{$ttypes}=\"{$info_tp}\"";

	# 道具类别里没有$info的介绍，使用通用类别$v_info
	if(!isset($iteminfo[$info])) $info = $v_info;

	return "<span {$info_tp} {$info_f}>{$iteminfo[$info]}</span>";
}

# 处理道具属性的显示信息
function parse_skinfo_desc($info,$subinfo='',$short='',$tiptype='')
{
	global $itemspkinfo,$cskills,$tps_isk,$nospk;

	# 属性为空时 返回 “--”
	$ret = $nospk;
	if(empty($info)) return $ret;

	$ttypes = $tiptype ? $tiptype : 'tooltip';

	# 处理该数量以上的属性时，将属性格式变为+...+的缩写
	$short_nums = 4;

	# 技能书特殊处理
	if($subinfo == 'VS')
	{
		if(!empty($info) && isset($cskills[$info]))
		{
			$sk = $cskills[$info];  $sknm = $cskills[$info]['name'];
			$ret = "<span {$ttypes}=\"使用后可习得技能「{$sknm}」\">知识</span>";
		}
		return $ret;
	}
	# 正常处理属性
	else
	{
		# 数组化
		if(!is_array($info)) $info = get_itmsk_array($info);
		# 计数
		$sk_max = count($info); $sk_nums = 0;
		$sk_info = ''; $sk_tp = '';
		# 属性中是否有奇迹属性？
		if(in_array('x',$info)) $xflag = 1;
		foreach($info as $sk)
		{
			$csk = $itemspkinfo[$sk];
			//键值为<:DUMMY:>的属性跳过（注意只是跳过了显示的处理）
			if($csk == '<:DUMMY:>') continue;
			# 如果不是第一个属性 显示一个 + 号
			if($sk_nums>0) $sk_info .= '+';
			# 检查属性有没有特殊样式
			if(isset($tps_isk[$sk]['class'])) $csk = "<span class=\"".$tps_isk[$sk]['class']."\">".$csk."</span>";
			# 将属性加入显示队列
			$sk_info .= $csk;

			# 检查属性有没有tooltip
			if(isset($tps_isk[$sk]['title']))
			{
				if($sk_max > 1)
				{
					# 奇迹属性隐藏tips
					if(!empty($xflag) && isset($tps_isk[$sk]['x-title'])) $sk_tp .= $tps_isk[$sk]['x-title'];
					# 标准tips
					else $sk_tp .= "【{$itemspkinfo[$sk]}】: ".$tps_isk[$sk]['title'];
					# 换行
					if($sk_nums<$sk_max-1) $sk_tp .= "\r";
				}
				else
				{
					$sk_tp = !empty($xflag) && isset($tps_isk[$sk]['x-title']) ? $tps_isk[$sk]['x-title'] : $tps_isk[$sk]['title'];
				}
			}
			$sk_nums++;
		}
		if(!empty($sk_info)) $ret = $sk_info;
		if($sk_max > $short_nums && $short) $ret = $itemspkinfo[$info[0]]."+...+".$itemspkinfo[end($info)];
		if(!empty($sk_tp))
		{
			$ret = "<span {$ttypes}=\"{$sk_tp}\">{$ret}</span>";
		}
	}
	return $ret;
}

/*
function parse_info_desc($info,$type,$vars='',$short=0,$tiptype=0)
{
	global $iteminfo,$itemspkinfo,$cskills;
	global $tps_name,$tps_names,$tps_ik,$tps_isk;

	$ttypes = $tiptype ? $tiptype : 'tooltip';
	# 处理名字
	if($type == 'm')
	{
		$tinfo = !isset($tps_name[$info]) && !isset($tps_names[$info]) ? preg_replace('/锋利的|电气|毒性|\[\+.*\]|-改/', '', $info) : $info;
		if(isset($tps_name[$tinfo]) && !is_array($tps_name[$tinfo]) && isset($tps_names[$tps_name[$tinfo]]))
		{
			$ts = $tps_names[$tps_name[$tinfo]];
			$tinfo_f = isset($ts['class']) ? "class=\"{$ts['class']}\"" : '';
			$tinfo_tp = isset($ts['title']) ? "{$ttypes}=\"{$ts['title']}\"" : '';
			return "<span {$tinfo_tp} {$tinfo_f}>{$info}</span>";
		}
		elseif(isset($tps_name[$tinfo]))
		{
			$tinfo_f = isset($tps_name[$tinfo]['class']) ? "class=\"{$tps_name[$tinfo]['class']}\"" : '';
			$tinfo_tp = isset($tps_name[$tinfo]['title']) ? "{$ttypes}=\"{$tps_name[$tinfo]['title']}\"" : '';
			return "<span {$tinfo_tp} {$tinfo_f}>{$info}</span>";
		}
		return $info;
	}
	# 处理类别
	if($type == 'k')
	{
		foreach($iteminfo as $info_key => $info_value)
		{
			if(strpos($info,$info_key)===0)
			{
				$v_info = $info_key;
				break;
			}
		}
		# 类别不存在样式或提示时，用大类尝试一下
		if(!isset($tps_ik[$info])) $info = $v_info;
		$info_f = isset($tps_ik[$info]['class']) ? $tps_ik[$info]['class'] : '';
		$info_tp = isset($tps_ik[$info]['title']) ? $tps_ik[$info]['title'] : '';
		# 输入了属性作为子参数
		if(!empty($vars))
		{
			if(!empty($info_tp)) $info_tp .= "\r";
			if(!is_array($vars)) $vars = get_itmsk_array($vars);
			if($v_info == 'WG' || $v_info == 'WGK' || $v_info == 'WDG')
			{
				if(in_array('e',$vars) || in_array('w',$vars)) $info_tp.= "需装填「能源弹药」";
				elseif(in_array('u',$vars) || in_array('i',$vars)) $info_tp.= "需装填「气体弹药」";
				elseif(in_array('r',$vars)) $info_tp.= "需装填「机枪子弹」";
			}
			if($v_info == 'WJ') $info_tp.= "需装填「重型弹药」";
		}
		else
		{
			if($v_info == 'WG' || $v_info == 'WGK' || $v_info == 'WDG') $info_tp.= "需装填「手枪弹药」";
			if($v_info == 'WJ') $info_tp.= "需装填「重型弹药」";
		}

		if(!empty($info_f)) $info_f = "class=\"{$info_f}\"";
		if(!empty($info_tp)) $info_tp = "{$ttypes}=\"{$info_tp}\"";
		if(!isset($iteminfo[$info])) $info = $v_info;
		return "<span {$info_tp} {$info_f}>{$iteminfo[$info]}</span>";
	}
	# 处理属性
	if($type == 'sk')
	{
		$ret = '--';
		# 处理该数量以上的属性时，将属性格式变为+...+的缩写
		$short_nums = 4;
		# 技能书特殊处理
		if($vars == 'VS')
		{
			if(!empty($info) && isset($cskills[$info]))
			{
				$sk = $cskills[$info];  $sknm = $cskills[$info]['name'];
				return "<span {$ttypes}=\"阅读后可习得技能「{$sknm}」\">知识</span>";
			}
			return "--";
		}
		# 正常处理属性
		else
		{
			# 数组化
			if(!is_array($info)) $info = get_itmsk_array($info);
			# 计数
			$sk_max = count($info); $sk_nums = 0;
			$sk_info = ''; $sk_tp = '';
			# 属性中是否有奇迹属性？
			if(in_array('x',$info)) $xflag = 1;
			foreach($info as $sk)
			{
				$csk = $itemspkinfo[$sk];
				# 检查属性有没有特殊样式
				if(isset($tps_isk[$sk]['class'])) $csk = "<span class=\"".$tps_isk[$sk]['class']."\">".$csk."</span>";
				# 将属性加入显示队列
				$sk_info .= $csk;
				# 如果不是最后一个属性 显示一个 + 号
				if($sk_nums<$sk_max-1) $sk_info .= '+';
				# 检查属性有没有tooltip
				if(isset($tps_isk[$sk]['title']))
				{
					if($sk_max > 1)
					{
						# 奇迹属性隐藏tips
						if(!empty($xflag) && isset($tps_isk[$sk]['x-title'])) $sk_tp .= $tps_isk[$sk]['x-title'];
						# 标准tips
						else $sk_tp .= "【{$itemspkinfo[$sk]}】: ".$tps_isk[$sk]['title'];
						# 换行
						if($sk_nums<$sk_max-1) $sk_tp .= "\r";
					}
					else
					{
						$sk_tp = !empty($xflag) && isset($tps_isk[$sk]['x-title']) ? $tps_isk[$sk]['x-title'] : $tps_isk[$sk]['title'];
					}
				}
				$sk_nums++;
			}
			if(!empty($sk_info)) $ret = $sk_info;
			if($sk_max > $short_nums && $short) $ret = $itemspkinfo[$info[0]]."+...+".$itemspkinfo[end($info)];
			if(!empty($sk_tp))
			{
				$ret = "<span {$ttypes}=\"{$sk_tp}\">{$ret}</span>";
			}
		}
		return $ret;
	}
	return $info;
}*/

//省略显示
//显示宽度20英文字符，假设汉字的显示宽度大约是英文字母的1.8倍
function parse_itmname_words($name_value, $elli = 0, $width=20, $end=1){
	if(!$elli) return $name_value;
	if($width<=6) $width = 6;
	$ilen=mb_strlen($name_value);
	$slen=0;
	for($i=0;$i<$ilen;$i++){
		$c=mb_substr($name_value,$i,1);
		if(strlen($c) > mb_strlen($c)) $slen+=1.8;//是汉字或别的UTF-8字符，显示宽度+1.8
		else $slen+=1;//是英文字母或其他ascii字符，显示宽度+1
		if($slen >= $width) break;
	}
	if($i==$ilen) return $name_value;
	else return middle_abbr($name_value,$i-1,$end);
}

//----------------------------------------
//              字符串处理
//----------------------------------------

//将sk转为数组格式 只会转换登记过的属性
function get_itmsk_array($sk_value)
{
	global $itemspkinfo;
	$ret = Array();
	$i = 0;
	while ($i < strlen($sk_value))
	{
		$sub = mb_substr($sk_value,$i,1,'utf-8');
		$i++;
		if(!empty($sub) && array_key_exists($sub,$itemspkinfo)) array_push($ret,$sub);
	}
	return $ret;
}

//还原itmsk为字符串 $max_length:字符串长度上限
function get_itmsk_strlen($sk_value,$max_length=30)
{
	global $itemspkinfo;
	$ret = ''; $sk_count = 0;
	foreach($sk_value as $sk)
	{
		if(array_key_exists($sk,$itemspkinfo))
		{
			$ret.=$sk;
			$sk_count+=strlen($sk);
		}
		if($sk_count>=$max_length) break;
	}
	return $ret;
}

//将clbpara转为数组
function get_clbpara($para)
{
	if(empty($para)) $para = Array();
	if(!is_array($para)) return json_decode($para,true);
	else return $para;
}
//获取clbpara中指定键
function get_single_clbpara($para,$key)
{
	if(!is_array($para)) $para = get_clbpara($para);
	if(isset($para[$key])) return $para[$key];
	return;
}
//删除clbpara中指定键
function del_single_clbpara($para,$key)
{
	if(!is_array($para)) $para = get_clbpara($para);
	if(isset($para[$key])) unset($para[$key]);
	return $para;
}
//修改clbpara中指定键
function set_clbpara($para,$key,$value)
{
	if(!is_array($para)) $para = get_clbpara($para);
	if(isset($para[$key])) $para[$key] = $value;
	return $para;
}

//let's just copy the above...
//将itmpara转为数组
function get_itmpara($para)
{
	// 记录调试信息
	$debug = "get_itmpara debug:\n";
	$debug .= "Input type: " . gettype($para) . "\n";
	$debug .= "Input value: " . (is_string($para) ? $para : (is_array($para) ? json_encode($para) : gettype($para))) . "\n";

	// 修复：正确处理空数组 - 空数组不应该被当作"空"处理
	if(empty($para) && !is_array($para)) {
		$debug .= "Empty input (not array), returning empty array\n";
		//error_log($debug);
		return Array();
	}

	if(!is_array($para)) {
		// 如果是字符串，尝试解析为 JSON
		if(is_string($para)) {
			$debug .= "Processing string input\n";

			// 去除空白字符
			$para = trim($para);
			$debug .= "After trim: " . $para . "\n";

			// 修复：检查是否是 JSON 格式（支持对象{}和数组[]）
			if((substr($para, 0, 1) == '{' && substr($para, -1) == '}') ||
			   (substr($para, 0, 1) == '[' && substr($para, -1) == ']')) {
				$debug .= "Detected JSON format\n";

				// 尝试修复可能的 JSON 格式问题
				// 有时候 JSON 字符串可能被截断或损坏

				// 尝试解析JSON
				$result = json_decode($para, true);
				$error = json_last_error();
				$debug .= "JSON decode attempt: " . ($error === JSON_ERROR_NONE ? "success" : "failed") . "\n";

				if($result !== null && $error === JSON_ERROR_NONE) {
					$debug .= "JSON parsing successful\n";
					//error_log($debug);
					return $result;
				} else {
					$debug .= "JSON parsing failed: " . json_last_error_msg() . "\n";
					$debug .= "Returning empty array\n";
					//error_log($debug);
					return array();
				}
			} else {
				$debug .= "Not a JSON string, returning as is\n";
				//error_log($debug);
				return $para;
			}
		} else {
			$debug .= "Not a string or array, returning empty array\n";
			//error_log($debug);
			return array();
		}
	} else {
		$debug .= "Already an array, returning as is\n";
		//error_log($debug);
		return $para;
	}
}
//获取itmpara中指定键
function get_single_itmpara($para,$key)
{
	if(!is_array($para)) $para = get_itmpara($para);
	if(isset($para[$key])) return $para[$key];
	return;
}
//删除itmpara中指定键
function del_single_itmpara($para,$key)
{
	if(!is_array($para)) $para = get_itmpara($para);
	if(isset($para[$key])) unset($para[$key]);
	return $para;
}
//修改itmpara中指定键
function set_itmpara($para,$key,$value)
{
	if(!is_array($para)) $para = get_itmpara($para);
	if(isset($para[$key])) $para[$key] = $value;
	return $para;
}

// 正态分布
function generate_ndnumbers($min, $max, $count = 10)
{
    $numbers = array();
    $mu = ($min + $max) / 2; // 计算区间均值
    $sigma = ($max - $min) / 6; // 计算区间标准差
    for ($i = 0; $i < $count; $i++)
	{
        $u1 = rand() / getrandmax();
        $u2 = rand() / getrandmax();
        $z = sqrt(-2 * log($u1)) * cos(2 * pi() * $u2);
        $x = $mu + $sigma * $z;
        if ($x < $min || $x > $max) {
            // 如果生成的随机数不在区间内，则舍弃并重新生成
            $i--;
            continue;
        }
        $numbers[] = ceil($x);
    }
    return $numbers;
}

function full_combination($a, $min) {
	$r = array();
	$n = count($a);
	if($n >= $min){
		for($i=$min;$i<=$n;$i++){
			$r = array_merge($r, combination($a, $i));
		}
	}
	return $r;
}

function combination($a, $m) {
	$r = array();
	$n = count($a);
	if ($m <= 0 || $m > $n) {
	  return $r;
	}
	for ($i=0; $i<$n; $i++) {
	  $t = array($a[$i]);
	  if ($m == 1) {
		$r[] = $t;
	  } else {
		$b = array_slice($a, $i+1);
		$c = combination($b, $m-1);
		foreach ($c as $v) {
		  $r[] = array_merge($t, $v);
		}
	  }
	}
	return $r;
  }

function mgzdecode($data)
{
	return gzinflate(substr($data,10,-8));
}

//数组压缩转化为纯字母数字
function gencode($para){
	return base64_encode(gzencode(json_encode($para)));
}

//gencode函数的逆运算
function gdecode($para, $assoc = false){
	$assoc = $assoc ? true : false;
	if (!$para) return array();
	else return json_decode(mgzdecode(base64_decode($para)),$assoc);
}

//字符串中段省略，取头部+尾部1字符
function middle_abbr($str,$len1,$len2=1,$elli='...') {
	$str = (string)$str;
	$len1 = (int)$len1; $len2 = (int)$len2;
	return mb_substr($str,0,$len1).$elli.mb_substr($str,-$len2,$len2);
}

//兼容5.3以下php的json_encode()
function json_encode_comp($par){
	if(version_compare(PHP_VERSION,'5.4.0')>=0){ //可以使用json_encode()的JSON_UNESCAPED_UNICODE常量
		return json_encode($par,JSON_UNESCAPED_UNICODE);
	}else{ //不可以使用JSON_UNESCAPED_UNICODE，用url_encode()处理
		return urldecode(json_encode(url_encode($par)));
	}
}
function url_encode($str) {
	if(is_array($str)) {
		foreach($str as $key=>$value) {
			$str[urlencode($key)] = url_encode($value);
		}
	} else {
		$str = urlencode($str);
	}

	return $str;
}

//mb_strlen()兼容替代函数，直接照抄的网络
if ( !function_exists('mb_strlen') ) {
	function mb_strlen ($text, $encode='UTF-8') {
		if ($encode=='UTF-8') {
			return preg_match_all('%(?:
			[\x09\x0A\x0D\x20-\x7E]           # ASCII
			| [\xC2-\xDF][\x80-\xBF]            # non-overlong 2-byte
			|  \xE0[\xA0-\xBF][\x80-\xBF]       # excluding overlongs
			| [\xE1-\xEC\xEE\xEF][\x80-\xBF]{2} # straight 3-byte
			|  \xED[\x80-\x9F][\x80-\xBF]       # excluding surrogates
			|  \xF0[\x90-\xBF][\x80-\xBF]{2}    # planes 1-3
			| [\xF1-\xF3][\x80-\xBF]{3}         # planes 4-15
			|  \xF4[\x80-\x8F][\x80-\xBF]{2}    # plane 16
			)%xs',$text,$out);
		}else{
			return strlen($text);
		}
	}
}

//mb_substr()兼容替代函数，直接照抄的网络
if (!function_exists('mb_substr')) {
	function mb_substr($str, $start, $len = '', $encoding='UTF-8'){
		$limit = strlen($str);

		for ($s = 0; $start > 0;--$start) {// found the real start
			if ($s >= $limit)
			break;

			if ($str[$s] <= "\x7F")
			++$s;
			else {
				++$s; // skip length

				while ($str[$s] >= "\x80" && $str[$s] <= "\xBF")
				++$s;
			}
		}

		if ($len == '')
		return substr($str, $s);
		else
		for ($e = $s; $len > 0; --$len) {//found the real end
			if ($e >= $limit)
			break;

			if ($str[$e] <= "\x7F")
			++$e;
			else {
				++$e;//skip length

				while ($str[$e] >= "\x80" && $str[$e] <= "\xBF" && $e < $limit)
				++$e;
			}
		}

		return substr($str, $s, $e - $s);
	}
}
?>
