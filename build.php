<?php
define('CURSCRIPT', 'build');
require './include/common.inc.php';
require_once GAME_ROOT.'./include/build/account.php';

// 城市全景图静态读取与容器重建自动补绘入口（支持访问他人展柜全景）
if(isset($_GET['city_img'])) {
	ob_clean();
	$target_uid = isset($_GET['uid']) ? (int)$_GET['uid'] : (int)($udata['uid'] ?? 0);
	if($target_uid <= 0) {
		http_response_code(404);
		exit;
	}
	build_ensure_storage();
	$file = build_city_cache_file($target_uid);
	if(!is_file($file)) {
		$row = $db->fetch_array($db->query("SELECT uid,citydata FROM {$gtablepre}users WHERE uid=".$target_uid));
		if(!$row) { http_response_code(404); exit; }
		$st = build_load_account($row['citydata'] ?? '', $now);
		$png = build_render_city_png($st, $target_uid, true);
		header('Content-Type: image/png');
		header('Cache-Control: public, max-age=3600');
		echo $png;
		exit;
	}
	header('Content-Type: image/png');
	header('Cache-Control: public, max-age=86400');
	readfile($file);
	exit;
}

if(!$cuser || !$cpass || !$udata || !hash_equals((string)$udata['password'], (string)$cpass)) {
	if(($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
		ob_clean();
		http_response_code(401);
		header('Content-Type: application/json; charset=utf-8');
		echo build_json(array('error' => '请先登录账号。'));
		exit;
	}
	gexit($_ERROR['no_login'], __FILE__, __LINE__);
}

$build_csrf = hash_hmac('sha256', 'build:'.$udata['uid'], (string)$cpass);

if(($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
	header('Content-Type: application/json; charset=utf-8');
	header('Cache-Control: no-store');
	ob_clean();
	try {
		$raw = file_get_contents('php://input', false, null, 0, 32769);
		if(strlen($raw) > 32768) throw new InvalidArgumentException('请求内容过长。');
		$input = json_decode($raw, true);
		if(!is_array($input) || !isset($input['csrf']) || !is_string($input['csrf']) || !hash_equals($build_csrf, $input['csrf'])) {
			throw new InvalidArgumentException('页面校验已失效，请刷新页面。');
		}
		build_ensure_storage();
		echo build_json(array('state' => build_request($input, $now)));
	} catch(InvalidArgumentException $e) {
		http_response_code(409);
		echo build_json(array('error' => $e->getMessage()));
	} catch(Throwable $e) {
		error_log('BUILD: '.$e->getMessage());
		http_response_code(503);
		echo build_json(array('error' => '湾城终端暂时繁忙，请稍后重试。'));
	}
	exit;
}

build_ensure_storage();
$build_state = build_request(array('action' => 'status'), $now);
$build_boot = build_bootstrap($build_state, $build_csrf);
include template('build');
ob_end_flush();
