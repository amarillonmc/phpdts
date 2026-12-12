<?php
if(!defined('IN_GAME')) exit('Access Denied');
define('C24_FIXTURES_ONLY',true);
require __DIR__.'/club24_test.php';

function openfile($file) { return file($file,FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES); }
function reward_player($id) {
	$p = c24_player(1);
	$p['nick'] = (string)$id;
	$p['ss'] = $p['mss'] = 30;
	$p['cmdnum'] = 0;
	$p['rage'] = 0;
	foreach(get_title_valid($id) as $key=>$v) {
		if($key === 'clbpara') $p[$key] = array_merge($p[$key],$v);
		else $p[$key] = parse_title_valid_operators($p[$key] ?? 0,$v);
	}
	reload_set_items($p);
	return $p;
}

$ids = Array(23,25,27,28,29,31,32,33,34,35,36,37,39,41,42,43,45,46,47,48,49,50,
	62,65,67,68,71,72,73,74,109,110,115,116,
	75,77,78,79,80,81,82,83,84,85,86,87,88,89,90,91,92,93,94,99,122,117,
	95,97,121,106,107,100,101,102,103,104,125,111,112,118,119);
$defs = require config('title_rewards');
c24_assert(array_keys($defs)===$ids && count($ids)===71,'仅四组指定头衔进入本批奖励');
$skills = 0;
foreach($ids as $id) {
	$p = reward_player($id);
	if(empty($title_desc[$id]['title']) || strpos($title_desc[$id]['title'],$defs[$id][1]) === false || !get_title_valid($id)) throw new Exception('缺少入场奖励或说明 '.$id);
	if($defs[$id][0]) {
		$sk = 'tl_reward_'.$id;
		if(!title_reward_has($p,$id) || !preg_match('/^[\x{4e00}-\x{9fff}]{2,4}$/u',$cskills[$sk]['name'])
			|| strpos(parse_skilldesc($sk,$p),$defs[$id][1])===false) throw new Exception('技能名或说明异常 '.$id);
		$skills++;
	}
	foreach(Array(5,6) as $i) if($p['itms'.$i] && (!$p['itm'.$i] || !$p['itmk'.$i] || !$p['itme'.$i])) throw new Exception('道具残缺 '.$id);
	if(!$defs[$id][0] && !$p['itms6'] && !$p['aras'] && !$p['arts'] && !$p['arhs']) throw new Exception('空奖励 '.$id);
}
c24_assert($skills===49,'49个技能名均为2至4个汉字，另22项只发入场奖励');
foreach(Array(12,21,51,56,6001,9111,9201) as $other) if(get_title_valid($other)) throw new Exception('范围外 '.$other);
c24_assert(reward_player(62)['exp']==150 && reward_player(65)['wf']==150 && reward_player(68)['artsk']==='Z' && reward_player(71)['itm6']==='挑战者之印','通关头衔初始经验、六熟、普通饰品和印章');
c24_assert(reward_player(95)['ss']==30 && reward_player(95)['mss']==128 && reward_player(110)['ss']==180 && reward_player(125)['mss']==130,'歌魂与上限分别生效');
c24_assert(in_array('set_bandage',reward_player(111)['clbpara']['skill'],true),'白衣和护士帽入场即获得撕布条');
foreach(Array(42,91) as $id) for($i=0;$i<30;$i++) {
	$p = reward_player($id);
	if(!$p['itms5'] || !$p['itms6'] || $p['itm5'] === $p['itm6']) throw new Exception('抽到重复物品 '.$id);
}
c24_assert(reward_player(81)['itms6']==2 && reward_player(82)['itms6']==3 && reward_player(87)['itmsk6']==='2','不同档毒药份数、随机双件互异、广域探测器属性');

$box = Array('itm'=>'银白盒子','itmk'=>'ps','itme'=>1,'itms'=>1,'itmsk'=>'','itmpara'=>'');
$depot = Array();
foreach(Array(29,33) as $id) {
	$p = reward_player($id);
	for($i=1;$i<=4;$i++) c24_item($p,$i);
	$kept = title_reward_keep_box($p,$box,$depot);
	if($id===29) c24_assert($kept && $p['itm5']==='银白盒子' && $p['itm6']==='鲨鱼鳍' && !$depot,'单件奖励给新手盒子留出第五格');
	else c24_assert(!$kept && $p['itm5']==='游戏王卡包' && $p['itm6']==='救世龙 ★1' && count($depot)===1 && $depot[0]['itm']==='银白盒子' && $depot[0]['itmpara']['wheelchair_free_depot'],'双件奖励满包时新手盒子免费寄存');
}

$p = reward_player(46);
$cards = title_element_cards();
for($i=0;$i<4;$i++) title_reward_give($p,$cards[$i]);
$bad = $p; $bad['itm4'] = $bad['itm2'];
title_reward_use($bad,'card_4',0);
c24_assert(empty($bad['itms5']) && empty($bad['clbpara']['tr_46']),'重复符卡不能凑齐四种');
$full = $p;
foreach(Array(0,5,6) as $i) c24_item($full,$i);
$before = $full; title_reward_use($full,'card_4',0);
c24_assert($full === $before,'双手和背包都满时不覆盖物品，不扣次数');
title_reward_use($p,'card_4',0);
player_save($p); $p = fetch_playerdata_by_pid(1);
$p['cmdnum'] = 0; // 复用的战斗存档桩不保存指令号，仍用有效指令号验证已领取标记。
destory_single_item($p,5); title_reward_use($p,'card_4',0);
c24_assert(!$p['itms5'] && $p['clbpara']['tr_46']===1,'补齐正符并读档后不能重复领取');
$p = reward_player(112);
$p['arb']='纸铠甲'; $p['arbs']=1;
title_reward_use($p,'paper_ara_0',0);
c24_assert($p['itm1']==='电子马克笔' && $p['itms1']===1 && $p['itmsk1']==='Z','更衣室按纸上谈兵缺件补齐原属性、1耐');
$p = reward_player(112);
foreach(Array('arb'=>'实验装甲B','arh'=>'实验装甲H','ara'=>'实验装甲A','arf'=>'实验装甲F','art'=>'实验饰品A') as $k=>$name) {
	$p[$k]=$name; $p[$k.'s']=1;
}
c24_assert(count(title_reward_choices($p))===6,'试作一号机缺武器时六种原型可选');
title_reward_use($p,'proto_wep_2',0);
c24_assert($p['itm1']==='原型武器G' && $p['itms1']===1,'补件只发所选原型');
$p = reward_player(115);
foreach(Array('原型武器K','原型武器K','原型武器C','原型武器D','原型武器G') as $i=>$name) {
	c24_item($p,1,$name,'W'.substr($name,-1),60,$i===2 ? $nosta : 1,'');
	item_weapon(1,$p);
	if($p['wepe'] !== (in_array($i,Array(1,4),true) ? 60 : 120) || ($i===2 && $p['weps']!==$nosta)) throw new Exception($name);
}
c24_assert(count($p['clbpara']['tr_115'])===3,'真实装备时按原名限三种，重复与无限耐久正确处理');
foreach(Array('team','immix') as $mark) {
	$p=reward_player(115); $p['clbpara']['achvars'][$mark]=1;
	c24_item($p,1,'原型武器G','WG',60,1,''); item_weapon(1,$p);
	c24_assert($p['wepe']===60 && $p['weps']===1,'留下'.$mark.'记录后不再强化');
}
foreach(Array(79=>40,80=>60) as $id=>$gain) {
	$p=reward_player($id); $p['sp']=1; $p['rage']=120;
	$gamestate=40; title_reward_duel($p); $gamestate=50; title_reward_duel($p);
	player_save($p); $p=fetch_playerdata_by_pid(1); $p['sp']--; title_reward_duel($p);
	c24_assert($p['sp']===$p['msp']-1 && $p['rage']===120+$gain,'死斗补给只结算一次 '.$id);
}
class TitleDailyDb extends C24Db {
	public $daily = Array(608,610,607);
	function query($sql) {
		if(strpos($sql,'SELECT daily FROM')===0) return new C24Result(Array(Array('daily'=>json_encode(Array('ach'=>$this->daily,'st'=>1)))));
		return parent::query($sql);
	}
}
foreach(Array(118,119) as $id) {
	$db = new TitleDailyDb;
	$p=reward_player($id); $p['sp']=1;
	$db->users[$p['name']]=Array('achrev'=>'','nicks'=>'','nicksrev'=>'','credits'=>0,'credits2'=>0);
	$p['clbpara']['achvars']=Array('hack'=>1,'sing'=>1);
	check_misc_achievement_rev($p);
	c24_assert($p['sp']===$p['msp'] && $p['exp']==($id===118 ? 100 : 150) && $p['wp']===($id===118 ? 100 : 160),'一次行动完成两项日常 '.$id);
	player_save($p); $p=fetch_playerdata_by_pid(1); $p['sp']=1;
	check_misc_achievement_rev($p);
	c24_assert($p['sp']===1 && fetch_achievement_rev(600,$p['name'])===2,'重新读取、重复保存无额外收益 '.$id);
	check_item_achievement_rev($p['name'],'凸眼鱼',1,1,'Y',20,$p);
	c24_assert($id===118 ? $p['sp']===1 : ($p['sp']===$p['msp'] && $p['wf']===190),'第三项由用道具达成 '.$id);
}
$db = new TitleDailyDb;
$db->daily = Array(603);
$p = reward_player(119);
$p['sp'] = 1;
$p['clbpara']['achvars']['team'] = 1;
$db->users[$p['name']] = Array('achrev'=>'','nicks'=>'','nicksrev'=>'','credits'=>0,'credits2'=>0);
$ending_routes_v2 = 0;
check_end_achievement_rev($p['name'],3,$p);
c24_assert($p['sp']===$p['msp'] && $p['wp']===130 && fetch_achievement_rev(600,$p['name'])===1,'结局日常归入优胜者本人累计，局内收益写回优胜资料');
$current_ruleset_config=Array('title_system'=>1);
include config('titles'); include config('clubskills');
foreach($ids as $id) if(get_title_valid($id) || isset($cskills['tl_reward_'.$id])) throw new Exception('房间未禁用 '.$id);
c24_assert(!title_reward_has($p,119),'关闭奖励后不发初始物品，旧技能不触发');
