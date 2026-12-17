<?php

define('CURSCRIPT', 'user_profile');
require './include/common.inc.php';
require_once GAME_ROOT.'./include/game/achievement.func.php';
require_once GAME_ROOT.'./include/game/achievement_album.func.php';
require_once GAME_ROOT.'./include/game/showcase.func.php';

$self = empty($_REQUEST['playerID']);
if($self && (!$cuser || !$cpass)) gexit($_ERROR['no_login'],__file__,__line__);
$n = $self ? $cuser : $_REQUEST['playerID'];
if(!is_string($n)) gexit($_ERROR['user_not_exists'],__file__,__line__);
$result = $db->query("SELECT * FROM {$gtablepre}users WHERE username=X'".bin2hex($n)."'");
if(!$db->num_rows($result)) gexit($_ERROR[$self ? 'login_check' : 'user_not_exists'],__file__,__line__);
$udata = $db->fetch_array($result);
$n = $udata['username'];
$curuser = $n === $cuser && is_string($cpass) && $cpass !== '' && hash_equals($udata['password'],$cpass);
if($self && !$curuser) gexit($_ERROR['wrong_pw'],__file__,__line__);
if($udata['groupid'] <= 0) {
	if($self) gexit($_ERROR['user_ban'],__file__,__line__);
	$curuser = false;
}

$raw_ach = (string)$udata['achrev'];
$udata['achrev'] = json_decode($raw_ach,true) ?: array();
// 旧记录按 阶段/进度 成对保存。访客只读，原账号首次访问时才写回一次。
if(!empty($udata['achievement']) && empty($udata['achrev'])) {
	$parts = explode('/',$udata['achievement']);
	foreach(get_achlist() as $id=>$a) {
		if($id > 57) continue;
		$level = (int)($parts[2*$id] ?? 0);
		$value = (int)($parts[2*$id+1] ?? 0);
		if(!$level && !$value) continue;
		if($level == 999) $level = in_array($id,[16,17,18,19]) ? 1 : ($a['lvl'] ?? 999);
		$udata['achrev'][$id] = array('l'=>$level,'v'=>$value);
	}
	if($curuser && $udata['achrev']) {
		$db->query("UPDATE {$gtablepre}users SET achrev=X'".bin2hex(json_encode($udata['achrev']))."' WHERE uid=".(int)$udata['uid']." AND BINARY COALESCE(achrev,'')=X'".bin2hex($raw_ach)."'");
	}
}

$showcase_state = showcase_state($udata['showcase'] ?? null);
$showcase_error = '';
$showcase_json = '';
if($showcase_state === false) {
	if($curuser) $showcase_error = '展柜存档读取失败，原有存档已保留。';
} elseif($curuser || array_filter($showcase_state['slots'])) {
	$showcase = showcase_inventory($udata,$showcase_state,$curuser);
	if($curuser) {
		if(in_array($_POST['action'] ?? '', array('showcase_buy','showcase_save'),true)) {
			$showcase_error = showcase_edit($udata,$showcase_state,$showcase,$_POST);
			if($showcase_error === '') {
				header('Location: user_profile.php#'.($_POST['action'] === 'showcase_buy' ? 'arrange' : 'showcase'),true,303);
				exit;
			}
		}
		$showcase['owner'] = array('uid'=>(int)$udata['uid'],'token'=>showcase_token($udata),
			'price'=>(int)SHOWCASE_SLOT_PRICE,'balance'=>(int)$udata['credits2'],'max'=>count(showcase_catalog())+1);
	}
	if($curuser || $showcase['slots']) $showcase_json = json_encode($showcase,JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
}

$bingo = daily_bingo_view($udata);
$daily_token = $curuser ? hash_hmac('sha256','daily:'.$udata['uid'].':'.$bingo['st'],$cpass) : '';
$daily_error = false;
if(($_POST['action'] ?? '') === 'refdaily') {
	if($curuser && is_string($_POST['token'] ?? null) && hash_equals($daily_token,$_POST['token']) && reset_daily_achievement($n)) {
		header('Location: user_profile.php',true,303);
		exit;
	}
	$daily_error = true;
}

$username = htmlspecialchars($n,ENT_QUOTES,'UTF-8',false);
$avatar = ($udata['gender'] === 'f' ? 'f' : 'm').'_'.(int)$udata['icon'].'.gif';
$nickinfo = titles_get_desc($udata['nick']);
$validgames = (int)$udata['validgames'];
$wingames = (int)$udata['wingames'];
$winning_rate = $validgames ? round($wingames/$validgames*100).'%' : '0%';
$credits = (int)$udata['credits'];
$credits2 = (int)$udata['credits2'];
$reset_at = $bingo['reset_time'] ? date('m月d日 H:i',$bingo['reset_time']) : '';
$lit = count(array_filter(array_column($bingo['cells'],'done')));
$line_names = array('上横','中横','下横','左竖','中竖','右竖','左上斜','右上斜');
$album = achievement_album($udata['achrev']);
$daily_flavor = $album['flavor'];
$extrahead = ($TPLDIR_OVERRIDE === 'templates/default' ? '<meta name="viewport" content="width=device-width, initial-scale=1">' : '');
include template('user_profile');



