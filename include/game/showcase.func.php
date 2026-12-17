<?php
if(!defined('IN_GAME')) exit('Access Denied');
require_once GAME_ROOT.'./gamedata/showcase.php';

// 老站点第一次入藏或开槽时补列。看他人卡册不触发建表或写档。
function showcase_ensure_storage()
{
	global $db, $gtablepre;
	static $ready = false;
	if($ready) return true;
	$sql = "SHOW COLUMNS FROM {$gtablepre}users LIKE 'showcase'";
	$r = $db->query($sql,'SILENT');
	if(!$r) return false;
	if($db->num_rows($r)) return $ready = true;
	// 部分房间在结算时已持有 process.lock。若并发请求先建好列，再读一次即可。
	if($db->query("ALTER TABLE {$gtablepre}users ADD showcase TEXT NULL",'SILENT')) return $ready = true;
	$r = $db->query($sql,'SILENT');
	return $ready = $r && $db->num_rows($r);
}

function showcase_state($raw)
{
	if($raw === null || $raw === '') return array('items'=>array(),'slots'=>array());
	$s = json_decode($raw,true);
	if(!is_array($s['items'] ?? null) || !is_array($s['slots'] ?? null)) return false;
	return $s;
}

// 结算和布置可能同时发生。按读到的原值更新，扣款和展位一起生效（包括 MyISAM）。
function showcase_write($user,$state,$cost=0)
{
	global $db,$gtablepre;
	$raw = bin2hex($user['showcase'] ?? '');
	$data = bin2hex(json_encode($state,JSON_THROW_ON_ERROR));
	$charge = $cost ? ", credits2=credits2-".$cost : '';
	$guard = $cost ? " AND credits2>=".$cost : '';
	$db->query("UPDATE {$gtablepre}users SET showcase=X'$data'$charge WHERE uid=".(int)$user['uid'].
		" AND BINARY COALESCE(showcase,'')=X'$raw'$guard");
	return $db->affected_rows() == 1;
}

function showcase_collect($account,$ids,$gid,$mode,$time)
{
	global $db,$gtablepre;
	if(!$ids || $gid <= 0 || !showcase_ensure_storage()) return false;
	$catalog = showcase_catalog();
	for($attempt=0;$attempt<3;$attempt++) {
		$r = $db->query("SELECT uid,showcase FROM {$gtablepre}users WHERE username=X'".bin2hex($account)."'");
		$user = $db->fetch_array($r);
		if(!$user || !($state = showcase_state($user['showcase']))) return false;
		$changed = false;
		foreach(array_unique($ids) as $id) {
			if(!isset($catalog[$id]['kind'])) continue;
			$item = $state['items'][$id] ?? array('count'=>0,'first'=>(int)$gid,'mode'=>(int)$mode,'time'=>(int)$time);
			if(($item['last'] ?? 0) >= $gid) continue;
			$item['last'] = (int)$gid;
			$item['count']++;
			$state['items'][$id] = $item;
			$changed = true;
		}
		if(!$changed || showcase_write($user,$state)) return true;
	}
	return false;
}

function showcase_inventory($user,$state,$owner)
{
	global $gwin;
	$items = array();
	$slots = $state['slots'];
	$counts = array();
	foreach(showcase_catalog() as $id=>$item) {
		if(!$owner && !in_array($id,$slots,true)) continue;
		$record = $state['items'][$id] ?? array();
		if(isset($item['aid'])) {
			if(!$counts) {
				require_once GAME_ROOT.'./include/game/showcase_achievement.func.php';
				$counts = showcase_achievement_counts($user);
			}
			$n = (int)($counts[$item['aid']] ?? 0);
		} else {
			$n = (int)($record['count'] ?? 0);
			$item['steps'] = array(1,3,7);
		}
		list($first,$second,$third) = $item['steps'];
		if($n < $first) continue;
		$item['count'] = $n;
		$item['tier'] = $n >= $third ? 3 : ($n >= $second ? 2 : 1);
		if(!empty($record['first'])) {
			$item['history'] = '第 '.$record['first'].' 回 · '.($gwin[$record['mode']] ?? '留名').' · '.date('Y.m.d',$record['time']);
		}
		$items[$id] = $item;
	}

	// 只保存选定个体的编号。与 BUILD 现存档取交集，绝不导出备注或已被合成、遣散的种火。
	if(!empty($user['citydata'])) {
		$city = json_decode($user['citydata'],true);
		$seeds = $city['fireseeds'] ?? array();
		$ach = $user['achrev'] ?? array();
		if(!is_array($ach)) $ach = json_decode($ach,true);
		$flames = array('W'=>'#eee9fc','R'=>'#ff7862','Y'=>'#ffc052','G'=>'#7ae896','B'=>'#63cbff');
		$sec = $city['secretary_fid'] ?? 0;
		if(isset($seeds[$sec])) $seeds = array($sec=>$seeds[$sec]) + $seeds;
		foreach($seeds as $fid=>$s) {
			$id = 'seed'.(int)$fid;
			if(empty($s['sf1']) || (!$owner && !in_array($id,$slots,true))) continue;
			$items[$id] = array('name'=>$s['name'],'source'=>'BUILD · 伴生种火','seed'=>true,
				'detail'=>$s['serial'].' · '.$s['rarity'].' · 第 '.(int)$s['gen'].' 代',
				'image'=>'build_avatar.php?code='.rawurlencode($s['sf1']));
			if(!empty($ach[663]['l'])) $items[$id]['flame'] = $flames[$s['color'] ?? 'W'] ?? $flames['W'];
			if(!empty($ach[664]['l'])) $items[$id]['city'] = 'build.php?city_img=1&uid='.(int)$user['uid'].'&rev='.(int)($city['layout_rev'] ?? 1);
		}
	}
	foreach($slots as $i=>$id) if(!isset($items[$id])) $slots[$i] = '';
	return array('items'=>$items,'slots'=>$owner ? $slots : array_values(array_filter($slots)));
}

function showcase_token($user)
{
	return hash_hmac('sha256','showcase:'.$user['uid'].':'.SHOWCASE_SLOT_PRICE.':'.($user['showcase'] ?? ''),$user['password']);
}

function showcase_edit($user,$state,$inventory,$post)
{
	$stale = '展柜或余额已变化，请刷新后重试。';
	if(!is_string($post['token'] ?? null) || !hash_equals(showcase_token($user),$post['token'])) return $stale;
	$slots = is_string($post['layout'] ?? null) ? json_decode($post['layout'],true) : null;
	if(!is_array($slots) || count($slots) !== count($state['slots']) || array_values($slots) !== $slots) return $stale;
	$seen = array();
	foreach($slots as $id) {
		if($id === '') continue;
		if(!is_string($id) || !isset($inventory['items'][$id])) return '只能摆放自己已获得的展品。';
		$key = !empty($inventory['items'][$id]['seed']) ? 'seed' : $id;
		if(isset($seen[$key])) return '同一件展品只能摆一次，伴生种火也只能摆一位。';
		$seen[$key] = true;
	}
	$cost = 0;
	if($post['action'] === 'showcase_buy') {
		if(count($slots) >= count(showcase_catalog())+1) return '展位已全部解锁。';
		$cost = (int)SHOWCASE_SLOT_PRICE;
		if($cost < 0 || (string)$cost !== (string)SHOWCASE_SLOT_PRICE) return '暂时不能解锁展位。';
		if($cost > (int)$user['credits2']) return '切糕不足，未解锁展位。';
		$slots[] = '';
	} elseif($post['action'] !== 'showcase_save') return $stale;
	if($slots === $state['slots']) return '';
	$state['slots'] = $slots;
	if(!array_key_exists('showcase',$user) && !showcase_ensure_storage()) return '展柜暂时不可用，请稍后再试。';
	return showcase_write($user,$state,$cost) ? '' : $stale;
}
