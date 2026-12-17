<?php
if(!defined('IN_GAME')) exit('Access Denied');
if(!defined('GAME_ROOT')) define('GAME_ROOT',dirname(__DIR__,2).DIRECTORY_SEPARATOR);
require_once GAME_ROOT.'include/global.func.php';
require_once GAME_ROOT.'include/resources.func.php';
require_once GAME_ROOT.'include/system.func.php';
require_once GAME_ROOT.'include/game/item2.func.php';
require_once GAME_ROOT.'include/game/item.weapon.php';

function award_check($test,$label) {
	if(!$test) throw new RuntimeException($label);
	echo "PASS: $label\n";
}

// 走实际优胜归档，跳过无关成就，并在新闻和积分处理前停下。
function ruleset_end_achievement_hook() { return true; }
function ruleset_get_team_winners_hook() { return $GLOBALS['db']->team; }
class ShowcaseArchiveStop extends RuntimeException {}
class ShowcaseAwardDb {
	public $players = array(), $team = null, $saved = array(), $affected = 0;
	function query($sql,$type='') {
		$this->affected = 0;
		if(strpos($sql,'SELECT gid FROM') === 0) return array();
		if(strpos($sql,'SELECT name,type,clbpara FROM') === 0) throw new ShowcaseArchiveStop();
		if($sql === 'SELECT * FROM room_players') return array_values($this->players);
		if(strpos($sql,'SELECT name,ip FROM room_players') === 0) return array_values($this->players);
		if(strpos($sql,'SELECT achrev FROM site_users') === 0) return array();
		if(preg_match("/^SELECT \\* FROM room_players WHERE name='([^']+)'/",$sql,$m)) return array($this->players[$m[1]]);
		if(strpos($sql,'SELECT * FROM room_players WHERE type=0 AND name IN') === 0) {
			preg_match_all("/X'([0-9a-f]+)'/",$sql,$m);
			$rows = array();
			foreach($m[1] as $hex) $rows[] = $this->players[hex2bin($hex)];
			return $rows;
		}
		if(strpos($sql,'SELECT motto FROM') === 0) return array('');
		if(strpos($sql,'SELECT name,killnum FROM') === 0) return array(array('name'=>'路人','killnum'=>3));
		if(strpos($sql,'INSERT INTO site_winners ') === 0) { $this->affected = 1; return true; }
		if(strpos($sql,'SHOW COLUMNS FROM site_users') === 0) return array('showcase');
		if(preg_match("/^SELECT uid,showcase FROM site_users WHERE username=X'([0-9a-f]+)'/",$sql,$m)) {
			$uid = $this->players[hex2bin($m[1])]['pid'];
			return array(array('uid'=>$uid,'showcase'=>$this->saved[$uid] ?? null));
		}
		if(preg_match("/^UPDATE site_users SET showcase=X'([0-9a-f]+)' WHERE uid=(\\d+)/",$sql,$m)) {
			$this->saved[$m[2]] = hex2bin($m[1]);
			$this->affected = 1;
			return true;
		}
		throw new RuntimeException($sql);
	}
	function affected_rows() { return $this->affected; }
	function fetch_array(&$rows) { return array_shift($rows); }
	function result($rows,$i) { return $rows[$i]; }
	function num_rows($rows) { return count($rows); }
}

$db = new ShowcaseAwardDb();
$tablepre = 'room_'; $gtablepre = 'site_'; $nosta = '∞'; $log = ''; $gamecfg = 1;
$gamestate = 40; $validnum = 3; $now = 2000; $starttime = 1000; $gamenum = 989898123;
if(is_dir('./records/'.$gamenum)) throw new RuntimeException('测试局号与实际录像目录冲突');
$empty = array_fill_keys(explode(' ','nick endtime sNo pass gd icon club hp mhp sp msp ss mss att def pls lvl exp money bid inf rage pose tactic killnum state wp wk wg wc wd wf teamID teamPass teamIcon clbpara'),'');
foreach(array_merge(get_equip_list(),array('itm0','itm1','itm2','itm3','itm4','itm5','itm6')) as $slot) wheelchair_set_item($empty,$slot,array());
$player = array('pid'=>1,'name'=>'甲','type'=>0) + $empty;
$mate = array('pid'=>2,'name'=>'乙','type'=>0) + $empty;
$db->players['路人'] = array('pid'=>3,'name'=>'路人','type'=>0,'art'=>'书院印章','artk'=>'A','arts'=>1) + $empty;
wheelchair_set_item($player,'art',array('itm'=>'龙虎标记[+3]','itmk'=>'A','itms'=>$nosta,'itmsk'=>'Z'));
wheelchair_set_item($player,'itm0',array('itm'=>'红色按钮','itmk'=>'A','itms'=>1));
wheelchair_set_item($player,'itm1',array('itm'=>'龙虎标记','itmk'=>'A','itms'=>5));
wheelchair_set_item($player,'itm2',array('itm'=>'书院印章','itmk'=>'AD','itms'=>1));
wheelchair_set_item($player,'itm3',array('itm'=>'棋子徽章','itmk'=>'A','itms'=>0));
wheelchair_set_item($player,'itm6',array('itm'=>'车之令牌','itmk'=>'Z','itms'=>1));
wheelchair_set_item($mate,'itm1',array('itm'=>'触死霜火的证明','itmk'=>'Z','itms'=>1));
$db->players['甲'] = $player;
$db->players['乙'] = $mate;
$db->team = array('甲','乙');
try { gameover($now,'end7','甲'); } catch(ShowcaseArchiveStop $e) {}
$items = showcase_state($db->saved[1])['items'];
award_check(showcase_item_id('龙虎标记[+3]','A') === 'dragon' && showcase_item_id('奇怪的挂件','A') === '', '宝石强化后缀与原类别精确匹配');
award_check(count($items) === 2 && $items['dragon']['count'] === 1 && $items['rook']['first'] === $gamenum
	&& $items['rook']['time'] === $now && $items['rook']['mode'] === 7,'只认原名原类别、有效耐久的装备和背包，强化与重复持有合并，待拾取不计');
award_check(array_keys(showcase_state($db->saved[2])['items']) === array('frost') && !isset($db->saved[3]),'队员各自留名，时光重现纪念品不要求亲杀，路人无奖');
$before = $db->saved;
try { gameover($now,'end1'); } catch(ShowcaseArchiveStop $e) {}
award_check($before === $db->saved,'无优胜者时无人领取');
$db->team = null;
$db->players['甲']['teamID'] = '一队';
$db->players['甲']['ip'] = $db->players['路人']['ip'] = 'ip1';
$db->players['乙']['ip'] = 'ip2';
$ending_routes_v2 = 1;
$gamevars['ending_subroute'] = 'jieli_true';
try { gameover($now,'end7','甲'); } catch(ShowcaseArchiveStop $e) {}
award_check($before === $db->saved,'普通队伍沿用同 IP 筛选，重复处理同局不增加件数');
$body = array('name'=>'甲#AI1','clbpara'=>'{"ai_master":"甲"}') + $mate;
showcase_award_winners($body,array(),$gamenum+1,3,$now);
award_check(showcase_state($db->saved[1])['items']['frost']['count'] === 1,'分体携带物品归属主账号');

// 与 command.php 一样把玩家字段绑定到全局引用，再实际改名并交换装备。
$p = array('name'=>'甲','type'=>0,'itm1'=>'普通挂件','itmk1'=>'A','itme1'=>1,'itms1'=>1,'itmpara1'=>'{"old":1}',
	'art'=>'奇怪的挂件','artk'=>'AD','arte'=>20,'arts'=>10,'itm2'=>'超臆想时空','itmk2'=>'Y','itms2'=>3) + $empty;
extract($p,EXTR_REFS);
$ntitm = 2; $rename = '奇怪的挂件'; supernametag('art');
award_check($p['artpara'] === '','同名改写保留原物');
$rename = '龙虎标记[+1]'; supernametag('itm1');
item_weapon(1,$p);
award_check($p['art'] === '龙虎标记[+1]' && $p['artpara']['old'] === 1 && $p['itm1'] === '奇怪的挂件','同类改名后实际装备，保留原参数');
showcase_award_winners($p,array(),$gamenum+2,2,$now);
$after = showcase_state($db->saved[1])['items'];
award_check($after['dragon']['count'] === 1 && $after['charm']['count'] === 1,'同类改名的仿品不计，换回包内的真品仍入藏');
$rename = '红色按钮'; supernametag('art');
showcase_award_winners($p,array(),$gamenum+3,2,$now);
award_check($p['art'] === '红色按钮' && !isset(showcase_state($db->saved[1])['items']['button']),'已装备的同类饰品直接改名也不能冒充');

require_once GAME_ROOT.'gamedata/ruleset/ANOTHER/include/another.core.php';
$db->players['甲']['clbpara'] = array('another'=>array('owner'=>'甲'));
$db->players['甲②'] = array('name'=>'甲②','pid'=>4,'clbpara'=>array('another'=>array('owner'=>'甲'))) + $mate;
$gamevars['another']['result']['winners'] = array(4);
showcase_award_winners($db->players['甲'],array('甲'),$gamenum+4,2,$now);
$after = showcase_state($db->saved[1])['items'];
award_check($after['dragon']['count'] === 1 && $after['frost']['count'] === 2,'双控只有获胜角色随身物入藏，记回主账号');
