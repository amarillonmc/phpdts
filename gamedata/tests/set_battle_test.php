<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 复用已有的战斗外围桩、可控骰子、存档和读档，穿戴真实地图投放的装备。
define('C24_FIXTURES_ONLY',true);
require __DIR__.'/club24_test.php';
function set_battle_player($pid,$names)
{
	$p = c24_player($pid);
	$slots = get_equip_list(1);
	foreach(file(config('mapitem')) as $line) {
		$fields = explode(',',trim($line));
		if(count($fields)<8 || !in_array($fields[3],$names,true)) continue;
		list(,,,$name,$kind,$effect,$uses,$attrs) = $fields;
		$slot = $slots[$kind[0]] ?? $slots[$kind] ?? '';
		if(!$slot) continue;
		$p[$slot]=$name; $p[$slot.'k']=$kind; $p[$slot.'e']=(int)$effect;
		$p[$slot.'s']=(int)$uses; $p[$slot.'sk']=$attrs; $p[$slot.'para']=array('test'=>$name);
	}
	reload_set_items($p);
	return $p;
}

$test_dice=99; $test_fixed_damage=100; $test_revival=false; $gamevars=array(); $log='';
$a=set_battle_player(701,array('幻之使魔','幻之甲','幻之盔','幻之手镯','幻之靴')); $b=c24_player(702);
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['wk']===101 && $a['wd']===101 && $b['hp']===2000 && substr_count($log,'「假如」')===1,'假如两次落空也只追加一次攻击');
$a=fetch_playerdata_by_pid(701); $test_dice=72; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===1900 && $a['wep']==='幻之使魔' && $a['weps']===38 && $a['weppara']['test']==='幻之使魔','幻之使魔落空后幻之刃按斩熟命中，保留实物及耗损');
$test_dice=1; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert(strpos($log,'「假如」')===false && $b['hp']===1800,'普通攻击已命中不追加');
$test_fixed_damage=0; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert(strpos($log,'「假如」')===false && $b['hp']===1800,'命中被免伤不触发假如');

$test_fixed_damage=100;
$xhl=array('新华里的西服','新华里的领带','新华里的手表','新华里的皮鞋','新华里的增员','新华里的手势');
$a=set_battle_player(701,$xhl); $b=c24_player(702); $b['tactic']=1; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'bskill_set_xhl',0);
$a=fetch_playerdata_by_pid(701);
c24_assert($b['hp']===1400 && $a['hp']===1900 && $a['wk']===101 && $a['wf']===101 && $a['wc']===101 && $a['wg']===101 && $a['wd']===101 && $a['wp']===101,'年度总结六系各一击，读完后才反击一次');
c24_assert(empty($a['art']) && !in_array('set_xhl',$a['clbpara']['skill']) && $a['wep']==='新华里的手势' && $a['weps']===80 && $a['weppara']['test']===$a['wep'],'年度总结仅消耗整件增员，读档保留真实武器');
$a['clbpara']['skill'][]='set_xhl';
\revcombat\rev_combat_prepare($a,$b,1,'bskill_set_xhl',0);
c24_assert($b['hp']===1400,'伪造已消耗的年度总结不能再攻击');
$a=set_battle_player(701,$xhl); $b=c24_player(702); $b['hp']=90; $test_revival=true; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'bskill_set_xhl',0);
c24_assert($b['hp']===25 && $a['wk']===100 && strpos($log,'最后，他带给了你新华里的震撼')!==false && substr_count($log,'感谢各位领导的聆听')===1,'首段触发死亡与复活后只念完剩余总结');
$a=set_battle_player(701,$xhl); $b=c24_player(702); $b['hp']=$b['mhp']=1000000; $test_fixed_damage=NULL; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'bskill_set_xhl',0);
c24_assert($b['hp']<1000000 && $a['sp']==970 && $a['wepk']==='WK' && $a['weps']===80 && $a['wep_kind']==='K' && substr_count($log,'使用新华里的')===6,'年度总结走真实战斗公式，眼神按120效支付体力，结束恢复原武器');

$a=set_battle_player(701,array('好人卡13连击')); $b=c24_player(702); $test_dice=45; $test_fixed_damage=100; $test_revival=false; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'bskill_set_card',0);
c24_assert($a['hitrate_max_times']===13 && $a['hitrate_times']===4 && $b['hp']===1900,'好人卡十三段命中逐段衰减，整招只结算一次');
$a=fetch_playerdata_by_pid(701);
c24_assert($a['wepk']==='WN' && !in_array('set_card',$a['clbpara']['skill']),'正好十三张用尽，读档不再拥有技能');
$a=set_battle_player(701,array('好人卡13连击')); $a['weps']=15; $test_dice=99; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'bskill_set_card',0);
c24_assert($a['weps']===2 && strpos($log,'命中了0次！看来你们确实不太合适。')!==false,'全落空也要消耗十三张，保留多余的卡');
$test_dice=1;
\revcombat\rev_combat_prepare($a,$b,1,'bskill_set_card',0);
c24_assert($a['weps']===2 && $b['hp']===1900,'剩余不足十三张拒绝再次提交');

$a=c24_player(701); $b=set_battle_player(702,array('纸铠甲','电子马克笔')); $log='';
c24_assert(strpos(parse_skilldesc('set_paper',$b),'空白')!==false,'刚穿齐时技能页显示白纸');
\revcombat\rev_combat_prepare($a,$b,1,'',0);
$b=fetch_playerdata_by_pid(702);
c24_assert(strpos(parse_skilldesc('set_paper',$b),'纸上写着「防弹」')!==false,'读档后技能页可见当前纸面属性');
c24_assert(get_skillpara('set_paper','choice',$b['clbpara'])==='G' && strpos($log,'「防弹」')!==false,'纸上谈兵受击后记下防弹');
$a['wepk']='WK';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert(in_array('G',$b['ex_keys']) && get_skillpara('set_paper','choice',$b['clbpara'])==='K','下一击开始生效，再受伤后只留下防斩');
$test_fixed_damage=0; $a['wepk']='WC';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert(!in_array('G',$b['ex_keys']) && in_array('K',$b['ex_keys']) && get_skillpara('set_paper','choice',$b['clbpara'])==='K','零伤不改写防御属性');
$test_fixed_damage=100; $a['weps']=1;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['wepk']==='WN' && get_skillpara('set_paper','choice',$b['clbpara'])==='C','对方投完最后一件武器仍写防投');
armor_hurt($b,'ara',80);
c24_assert(!isset($b['clbpara']['skillpara']['set_paper']) && empty($b['arbsk']),'马克笔损坏后清除记录，纸铠甲本身未改写');

$proto=array('原型武器P','实验装甲B','实验装甲H','实验装甲A','实验装甲F','实验饰品A');
$a=c24_player(701); $b=set_battle_player(702,$proto); $b['hp']=1; $b['tactic']=1; $log='';
$test_fixed_damage=NULL; $infobbs['G']=100; $test_revival=true;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
$b=fetch_playerdata_by_pid(702);
c24_assert($b['hp']===1 && $a['hp']===2000 && strpos($log,'受损过重')!==false && strpos($log,'驾驶员生还')!==false,'致命一击同时打坏装甲仍按受击前的齐套状态脱出，立即停止战斗');
c24_assert($b['wepk']==='WN' && $b['arbk']==='DN' && !$b['arhs'] && !$b['aras'] && !$b['arfs'] && !$b['arts'] && !in_array('set_proto',$b['clbpara']['skill']),'脱出后六件全毁，读档不再拥有紧急脱出');
$a=c24_player(701); $b=set_battle_player(702,$proto); $a['type']=15; $test_fixed_damage=3000;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===25 && $b['arts']===1,'抹杀使徒的致命攻击不触发脱出，仍走原复活流程');
$a=set_battle_player(701,$proto); $b=c24_player(702); $a['hp']=90; $b['tactic']=1; $test_fixed_damage=100;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['hp']===25 && $a['arts']===1 && $a['wepk']==='WN','主动攻击打坏原型武器后，反击前已不齐套，不能脱出');
$a=set_battle_player(701,$proto); $b=c24_player(702); $a['hp']=90; $b['tactic']=1; $b['wepk']='WP'; $test_dice=20;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===1900 && $a['hp']===1 && !$a['arts'],'主动出击受到致命反击也可紧急脱出');

// 走遇敌按钮对应的指令入口，确认剩余数量和当前遭遇都在服务端复核。
require_once GAME_ROOT.'include/game/revbattle.func.php';
function fetch_playerdata_by_name($name) {
	foreach($GLOBALS['db']->players as $p) if($p['name']===$name) return fetch_playerdata_by_pid($p['pid']);
}
$db=new class extends C24Db {
	function query($sql) {
		if($sql==="SELECT * FROM test_players WHERE pid='702'") return new C24Result(array($this->players[702]));
		return parent::query($sql);
	}
};
$a=set_battle_player(701,array('好人卡13连击')); $a['action']='enemy'; $a['bid']=702; $a['weps']=12;
$b=c24_player(702); player_save($b); c24_bind($a);
ob_start(); \revbattle\revbattle_prepare('bskill_set_card'); ob_end_clean();
c24_assert($a['weps']===12 && $db->players[702]['hp']===2000 && !empty($battle_skills[0][0]),'卡数不足的战斗指令被拒绝，刷新后的战斗按钮也不可用');
$a['weps']=13;
ob_start(); \revbattle\revbattle_prepare('bskill_set_card'); ob_end_clean();
c24_assert($db->players[701]['wepk']==='WN' && $db->players[702]['hp']===1900,'战斗按钮对应的实际指令扣卡并保存双方状态');
\revbattle\revbattle_prepare('bskill_set_card');
c24_assert($db->players[702]['hp']===1900,'战斗指令重放不再扣血');
echo "All set battle tests passed.\n";
