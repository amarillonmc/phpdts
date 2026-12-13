<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 早期成就的门槛和说明散在各自的旧模板中。这里只补卡面所需的数值和缺失题面。
function achievement_card_goal($id,$stage,$desc)
{
	static $goals = array(
		0=>[1,5,30], 2=>[10,100,1000], 3=>[100,500,10000], 4=>[1,9], 13=>[1,3],
		14=>[1,5,30], 15=>[1,5,30], 16=>[1,17,177], 17=>[1,7], 18=>[1,17,77], 19=>[1,17,77],
		27=>[1,30,100], 29=>[32767,142857,999983], 30=>[5,133,365], 34=>[1,36,101],
		53=>[777,1777,17777], 54=>[777,1777,17777], 55=>[777,1777,17777],
		56=>[1,180,366], 57=>[1,52,103], 67=>[1,1,13], 208=>[1,3,5], 600=>[1,10,100,1001],
		611=>[1,50000,150000], 624=>[15], 626=>[3], 627=>[100], 628=>[10], 649=>[2],
		668=>[2], 670=>[2], 671=>[20000], 674=>[100000],
	);
	static $kills = array(3=>'NPC',4=>'红暮',13=>'蓝凝',20=>'虚子',21=>'水月',22=>'冴月麟MK-II',
		23=>'星莲船四面BOSS',24=>'北京推倒你',25=>'Yoshiko-G',26=>'便当盒',27=>'英灵',56=>'种火',57=>'残像回声');
	static $mix = array(14=>'【KEY系燃烧弹】',15=>'【KEY系生命弹】',33=>'影刀【秋岚】',35=>'『T-LINK念动冲拳』',
		'Azurewrath','『Two Become One』','『迷你鲨』','☆金色闪光☆','星尘龙 ★8','流星龙 ★10',
		'《小黄的超级球》','莫洛托夫鸡尾酒','★BIUBIUBIU★','日符「Royal Flare」','火水木金土符『贤者之石』',
		'广域生命探测器','法式面包棍棒');
	$target = $goals[$id][$stage] ?? 1;
	if($id >= 35 && $id <= 48) $target = [1,51,111][$stage];
	if($id >= 49 && $id <= 52) $target = [1,7][$stage];
	if(in_array($id,[60,61,62,63,65,66])) $target = [1,10,100][$stage];
	if(isset($kills[$id])) $desc = "累计击破{$kills[$id]} {$target} 次";
	if(isset($mix[$id])) $desc = "合成{$mix[$id]} {$target} 次";
	if($id >= 53 && $id <= 55) $desc = ['打钉','磨刀','打补丁'][$id-53]."累计强化 {$target} 点";
	if($id == 31) $desc = '用【KEY系催泪弹】击杀拥有「KEY男」头衔的玩家';
	if($id == 32) $desc = '玩家之间发生击杀，任一方拥有「LOOP」时双方解锁';
	// 新版配置把风味文字接在第一句要求后面，卡背另有独立文案。
	if($id == 611 || $id >= 630) $desc = explode('。',$desc,2)[0];
	return array($target,trim(strip_tags($desc)));
}

function achievement_card_icon($id,$stage,$category)
{
	static $files;
	if(!isset($files)) $files = array_flip(scandir(GAME_ROOT.'./img/ach'));
	foreach(array($id.'_'.($stage+1).'.png',$id.'_'.$stage.'.png',$id.'_1.gif',$id.'.gif',
		$category.'_D.png',$category.'_N.png','lifetime_D.png') as $file) {
		if(isset($files[$file])) return $file;
	}
	return 'D.gif';
}

function achievement_album($ach)
{
	// 账号跨房间共用，避免旧规则集的同名配置遮掉别的房间的成就与头衔。
	include GAME_ROOT.'./gamedata/cache/achievement_1.php';
	include GAME_ROOT.'./gamedata/cache/titles_1.php';
	$text = include GAME_ROOT.'./gamedata/cache/achievement_flavor_1.php';
	$total = $unlocked = 0;
	$pages = array();
	unset($ach_type['daily']);
	foreach($hidden_ach_type as $id=>$kind) {
		if(!empty($ach[$id]['l'])) $ach_type[$kind]['ach'][] = $id;
	}
	foreach($ach_type + $diary_type as $kind=>$type) {
		$cards = array();
		$done_count = 0;
		foreach($type['ach'] as $id) {
			$a = $ach_list[$id];
			$level = (int)($ach[$id]['l'] ?? 0);
			$v = $ach[$id]['v'] ?? 0;
			$sets = $id == 208 && $v ? achievement_set_names($v) : array();
			$value = $id == 208 ? count($sets) : (is_array($v) ? count($v) : (int)$v);
			if($id == 649) $value = (int)(bool)($value & 1) + (int)(bool)($value & 2);
			// LOOP 一次同时记满两级。四季赞歌的第二档直接记满三级，只有两份奖励。
			$stages = $id == 32 ? 1 : min($a['lvl'],count($a['name']));
			for($i=0;$i<$stages;$i++) {
				$stage = $i+1;
				$done = $level >= $stage;
				$name = $a['name'][$i];
				if($done && $stage == $stages && isset($a['name'][$stage])) $name = $a['name'][$stage];
				list($target,$desc) = achievement_card_goal($id,$i,$a['desc'][$i] ?? '');
				$current = $target == 1 ? (int)$done : $value;
				$progress = $done && $current < $target ? '已达成' : $current.' / '.$target;
				$request = $a['request'] ?? '';
				if(is_array($request)) $request = $request[$i] ?? '';
				if($target == 1 && strpos($request,'[:request:]') !== false) {
					$progress = $value ? str_replace('[:request:]',$value,$request) : ($done ? '已达成' : '暂无记录');
				}
				$percent = $done ? 100 : min(100,max(0,(int)($current*100/$target)));
				$reward = array();
				if(!empty($a['c1'][$i])) $reward[] = $a['c1'][$i].' 积分';
				if(!empty($a['c2'][$i])) $reward[] = $a['c2'][$i].' 切糕';
				if(!empty($a['talent'])) $reward[] = $a['talent'].' 天赋点';
				$title = $text['titles'][$id][$i] ?? $a['title'][$i] ?? '';
				if($title !== '') $reward[] = '头衔「'.$title.'」';
				$reward = $reward ? implode(' · ',$reward) : '纪念卡';
				$flavor = '';
				$effects = array();
				if($done) {
					$done_count++;
					$flavor = $text['flavor'][$id];
					foreach(explode(' / ',$title) as $t) {
						if($t === '') continue;
						$key = array_search($t,$titles_list,true);
						$effect = $text['effects'][$t] ?? ($key !== false ? ($title_desc[$key]['title'] ?? '') : '');
						$effect = preg_split('~[-\s]*获取方式[：:]~u',strip_tags($effect))[0];
						$effect = preg_replace('~^\s*“[^”]*”\s*-\s*~u','',$effect);
						$effects[$t] = htmlspecialchars(trim($effect),ENT_QUOTES,'UTF-8');
					}
				}
				$icon = achievement_card_icon($id,$i,$kind);
				$hidden = isset($hidden_ach_type[$id]);
				$stars = str_repeat('★',$stage);
				$detail = htmlspecialchars(implode('、',$sets),ENT_QUOTES,'UTF-8');
				$cards[] = compact('id','stage','name','stars','desc','reward','progress','percent','detail','icon','done','hidden','effects','flavor');
			}
		}
		$pages[$kind] = array('name'=>$type['name'],'desc'=>trim(strip_tags($type['desc'])),
			'cards'=>$cards,'done'=>$done_count,'count'=>count($cards));
		if(!isset($diary_type[$kind])) {
			$total += count($cards);
			$unlocked += $done_count;
		}
	}
	return compact('pages','unlocked','total') + array('flavor'=>$text['flavor']);
}
