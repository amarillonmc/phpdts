<?php
if(!defined('IN_GAME')) exit('Access Denied');
require_once GAME_ROOT.'./include/game/showcase.func.php';
require_once GAME_ROOT.'./include/game/wheelchair.func.php';

function showcase_item_id($name,$kind)
{
	static $items;
	if(!isset($items)) {
		$items = array();
		foreach(showcase_catalog() as $id=>$item) {
			if(isset($item['kind'])) $items[$item['name']][$item['kind']] = $id;
		}
	}
	// 宝石强化只给原名加上 [+n]，不改变种类。
	$name = preg_replace('/\[\+\d+\]$/D','',$name);
	return $items[$name][$kind] ?? '';
}

function showcase_award_winners($winner,$team,$gid,$mode,$time)
{
	global $db,$tablepre,$nosta,$gamevars;
	$players = array($winner);
	// 双控模式的优胜名单只写账号。物品要看实际留名的角色，不能取未胜出的主角色。
	$another = function_exists('another_read_players') && !empty($gamevars['another']['result']['winners']);
	if($another) {
		$players = array_intersect_key(another_read_players(),array_flip($gamevars['another']['result']['winners']));
	} elseif(count($team) > 1) {
		// 以优胜档案已经筛选的名单为准，队员只结算自己身上的物品。
		$names = array_diff($team,array($winner['name']));
		$sql = "X'".implode("',X'",array_map('bin2hex',$names))."'";
		$result = $db->query("SELECT * FROM {$tablepre}players WHERE type=0 AND name IN ($sql)");
		while($row = $db->fetch_array($result)) $players[] = $row;
	}

	$awards = array();
	$slots = array_merge(get_equip_list(),array('itm1','itm2','itm3','itm4','itm5','itm6')); // itm0 还没拾取
	foreach($players as $p) {
		if(!empty($p['type'])) continue;
		$account = $another ? another_owner($p) : race_account_name($p);
		if($account === '') continue;
		foreach($slots as $slot) {
			$item = wheelchair_item($p,$slot);
			if($item['itms'] !== $nosta && (int)$item['itms'] <= 0) continue;
			$id = showcase_item_id($item['itm'],$item['itmk']);
			if($id === '') continue;
			$para = get_itmpara($item['itmpara']);
			if(empty($para['showcase_renamed'])) $awards[$account][$id] = true;
		}
	}
	foreach($awards as $account=>$ids) showcase_collect((string)$account,array_keys($ids),$gid,$mode,$time);
}
