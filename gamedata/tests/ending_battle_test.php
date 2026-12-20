<?php
if(!defined('IN_GAME')) exit('Access Denied');
function get_safe_plslist($mode=0) { return array(1,2,3); }
function player_format_with_db_structure($row) { unset($row['sub'],$row['clubskill'],$row['clubskillpara']); $row['clbpara']=json_encode(get_clbpara($row['clbpara'])); return $row; }
function fetch_playerdata_by_name($name) {
	foreach($GLOBALS['db']->players as $p) if(!$p['type'] && $p['name']===$name) return fetch_playerdata_by_pid($p['pid']);
	return null;
}
// 复用现有真实战斗回归的假数据库、角色工厂与外围桩；不连接部署数据库。
require __DIR__.'/club24_test.php';
$ending_routes_v2=1; $club_skills=1;
$test_dice=1; $test_revival=false; $gamevars=array(); $now=2000;
$test_fixed_damage=50000;
$a=c24_player(101); $b=c24_player(102); $b['type']=19; $b['name']='红暮'; $b['hp']=$b['mhp']=100000;
$a['wepsk']='H';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===90000,'新路线真实战斗中的固定伤害被红暮截断为一万');
c24_assert(isset($db->players[102]) && $db->players[102]['hp']===90000,'截断后的生命实际保存');

$test_fixed_damage=100;
$a=c24_player(101); $b=c24_player(102); $b['type']=34; $b['clbpara']['skill']=array('npc_talisman');
for($i=0;$i<4;$i++) {
	\revcombat\rev_combat_prepare($a,$b,1,'',0);
	c24_assert($b['hp']===2000,'真实战斗跨请求逐层破符 '.$i);
	$b=fetch_playerdata_by_pid(102);
}
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===1900,'第五次真实交战穿过破碎符盾');

$a=c24_player(101); $b=c24_player(102); $b['type']=34; $b['clbpara']['skill']=array('npc_rook_chase');
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['action']==='pchase' && $a['bid']===102,'全局追击率零仍被铁城锁定追击');

$a=c24_player(101); $b=c24_player(102); $a['horizon']=$b['horizon']=2;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===1850,'EX真实固定伤害链为一百五十');

$a=c24_player(101); $a['type']=34; $a['clbpara']['skill']=array('npc_headshot'); $b=c24_player(102); $b['race']=0;
$test_fixed_damage=1800; $test_revival=true; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===25 && $b['mhp']===2000,'头部破坏经过真实复活链且保留上限');
$test_revival=false;

$a=c24_player(101); $a['type']=34; $a['clbpara']['skill']=array('npc_headshot'); $b=c24_player(102); $b['race']=2;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===200,'妖精免疫爆头处决但仍承受高额伤害');

$test_fixed_damage=100;
$a=c24_player(101); $a['att']=200000; $a['wepe']=90000; $a['clbpara']['skill']=array('npc_rook_chase'); $b=c24_player(102); $b['type']=40; $b['clbpara']['skill']=array('npc_retro_barrier');
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['att']===200000 && $a['wepe']===90000 && in_array('npc_rook_chase',get_clbpara($a['clbpara'])['skill']),'时光战后恢复真实面板与原技能');
c24_assert($a['action']!=='chase' && $a['action']!=='pchase','时光锚定期间玩家追击技能暂时失效');

$test_fixed_damage=100; $test_dice=50;
$a=c24_player(101); $a['wepk']='WD'; $b=c24_player(102); $b['type']=41; $b['clbpara']['skill']=array('npc_prefetch');
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===1900,'OMICRON预取骰失败时真实攻击可以命中');
$test_dice=1; $a=c24_player(101); $a['wepk']='WD'; $b=c24_player(102); $b['type']=41; $b['clbpara']['skill']=array('npc_prefetch');
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===2000 && ($b['clbpara']['prefetch_damage'] ?? 0)===100,'OMICRON预取骰成功保存被截取的实际伤害');

$a=c24_player(101); $a['wepk']='WD'; $b=c24_player(102); $b['type']=34; $b['hp']=1050; $b['clbpara']['skill']=array('npc_stage_mine','npc_pawn_evolve');
$db->maptrap=array();
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['mhp']===32000 && !empty($b['clbpara']['pawn_evolved']) && count($db->maptrap)>0,'银锤在真实受击入口进化并布雷');

$a=c24_player(101); $a['wepk']='WD'; $b=c24_player(102); $b['type']=39; $b['clbpara']['skill']=array('npc_sequence');
for($i=0;$i<3;$i++) { \revcombat\rev_combat_prepare($a,$b,1,'',0); $b=fetch_playerdata_by_pid(102); }
c24_assert($b['hp']===1850,'断序在真实跨请求战斗中依次承受100、50、0伤害');

$a=c24_player(101); $a['wepk']='WD'; $b=c24_player(102); $b['type']=39; $b['clbpara']['skill']=array('npc_white_phosphorus');
$db->maptrap=array(); \revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert(count($db->maptrap)>=1 && !empty(get_itmpara($db->maptrap[0]['itmpara'])['phosphorus']),'烬锤实际受击产生带灼伤参数的高热雷');

$a=c24_player(101); $a['wepk']='WD'; $b=c24_player(102); $b['type']=39; $b['clbpara']['skill']=array('npc_afterimage'); $b['clbpara']['afterimage']=1; $before=$a['weps'];
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===2000 && $a['weps']===$before-1,'残影使真实攻击落空且照常消耗弹药');
$b['clbpara']=get_clbpara($b['clbpara']); $b['clbpara']['afterimage']=0;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===1900,'原地未出手的瞬刃耗尽残影后，下一次真实交锋不凭空再生残影');
$b['clbpara']=get_clbpara($b['clbpara']); $b['clbpara']['afterimage']=0; $b['pls']++;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']===1900,'瞬刃实际移动地点后重新获得一层残影');

$a=c24_player(101); $a['sp']=500; $a['clbpara']['animal_debuff'][1]=5;
c24_item($a,1,'体力补给','HS',1000,1,''); item_recovery_stamina(1,$a);
c24_assert($a['sp']===800 && strpos($log,'300</span>点体力')!==false,'实际补给遵守熬战有效上限且日志显示实际恢复量');

$test_dice=99; $a=c24_player(101); $a['type']=34; $a['club']=98; $a['clbpara']['skill']=array('npc_arsenal');
c24_item($a,1,'燃烧弹','WF',100,10,'u'); c24_item($a,2,'穿甲弹','WG',100,10,'n'); $a['itmpara2']=array('payload'=>'keep');
$b=c24_player(102); $b['arb']='防火衣'; $b['arbk']='DB'; $b['arbs']=100; $b['arbsk']='U';
erc_arsenal_swap($a,$b);
c24_assert($a['wep']==='穿甲弹' && $a['wep_range']>=9 && get_itmpara($a['weppara'])['payload']==='keep','灵翼换装根据抗性选择弹种、维持射程且保留物品参数');

$a=c24_player(101); $a['sp']=800; $a['horizon']=1; $a['clbpara']['skill']=array('npc_flying','npc_shadow_step'); severe_apply($a,'lower');
$before=$a['hp']; $paid=calc_move_search_sp_cost($a,'move');
c24_assert($paid==='sp' && $a['sp']===0 && $a['hp']===$before,'下肢破坏恰八成体力可移动，灵子视界与飞行不能改扣血或打折');
$a['sp']=799; $before=$a; $paid=calc_move_search_sp_cost($a,'move');
c24_assert(!$paid && $a['sp']===799 && $a['hp']===$before['hp'],'下肢破坏不足八成体力不能借血移动');
$a['arf']='义肢战靴'; $a['arfs']=100; $before=$a['sp']; $paid=calc_move_search_sp_cost($a,'move');
c24_assert($paid==='sp' && $a['sp']===$before,'穿上义肢后原有飞行移动恢复');

$test_fixed_damage=NULL; $test_dice=1;
$a=c24_player(101); $a['wepk']='WD'; $a['clbpara']['skill']=array('npc_weak_analysis','npc_weak_break'); $a['clbpara']['analysis']=array('target'=>102,'stacks'=>4);
$b=c24_player(102); $b['hp']=$b['mhp']=100000000; $b['def']=100000;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']<100000000 && $b['base_def']>0 && $b['base_def']<=.01,'满层破绽经过真实普通物理公式，穿防且不会除零');

$a=c24_player(101); getclubskill('npc_weak_analysis',$a['clbpara']);
upgclbskills_events('active|npc_weak_analysis','npc_weak_analysis',$a);
c24_assert(!erc_has($a,'npc_weak_analysis'),'玩家通过现役开关技能入口关闭解析及承伤代价');
upgclbskills_events('active|npc_weak_analysis','npc_weak_analysis',$a);
c24_assert(erc_has($a,'npc_weak_analysis'),'玩家可重新开启解析');

class EndingBattleDb extends C24Db {
	public $nextid=9000;
	function array_insert($table,$row) {
		if($table==='test_players') { $row['pid']=++$this->nextid; $this->players[$row['pid']]=$row; }
		else parent::array_insert($table,$row);
	}
	function insert_id() { return $this->nextid; }
	function query($sql) {
		if($sql==="SELECT name,hp,pgroup,pls FROM test_players WHERE type=34 AND name<>'白凰的符灵幻象' ORDER BY pid") {
			$rows=array_filter($this->players,function($p) { return $p['type']==34 && $p['name']!=='白凰的符灵幻象'; });
			ksort($rows,SORT_NUMERIC);
			return new C24Result($rows);
		}
		if(preg_match("/^SELECT pid FROM test_players WHERE type=34 AND name='绯刹' AND hp>0 AND pgroup=0 AND horizon=(\d+) LIMIT 1$/",$sql,$m)) {
			foreach($this->players as $p) if($p['type']==34 && $p['name']==='绯刹' && $p['hp']>0 && $p['pgroup']==0 && $p['horizon']==$m[1]) return new C24Result(array(array('pid'=>$p['pid'])));
			return new C24Result(array());
		}
		if(preg_match("/^SELECT \* FROM test_players WHERE pls='(\d+)' AND pid!='(\d+)'$/",$sql,$m)) {
			return new C24Result(array_filter($this->players,function($p) use($m) { return $p['pls']==$m[1] && $p['pid']!=$m[2]; }));
		}
		if(preg_match('/^SELECT \* FROM test_players WHERE hp>0 AND pls=(\d+) AND pgroup=(\d+) AND type IN \(34,39\)$/',$sql,$m)) {
			return new C24Result(array_filter($this->players,function($p) use($m) {
				return $p['hp']>0 && $p['pls']==$m[1] && $p['pgroup']==$m[2] && in_array($p['type'],array(34,39));
			}));
		}
		if(preg_match("/^SELECT \* FROM test_players WHERE pid='(\d+)'$/",$sql,$m)) return new C24Result(isset($this->players[$m[1]]) ? array($this->players[$m[1]]) : array());
		if(strpos($sql,'SELECT COUNT(*) FROM test_players WHERE type=34')===0) {
			$rows=array_filter($this->players,function($row) use($sql) {
				if((int)$row['type']!==34 || $row['hp']<=0) return false;
				if(strpos($sql,"name='白凰的符灵幻象'")!==false && $row['name']!=='白凰的符灵幻象') return false;
				if(strpos($sql,"name<>'白凰的符灵幻象'")!==false && $row['name']==='白凰的符灵幻象') return false;
				if(preg_match('/pid<>(\d+)/',$sql,$m) && (int)$row['pid']===(int)$m[1]) return false;
				return true;
			});
			return new C24Result(array(array(count($rows))));
		}
		if(strpos($sql,"DELETE FROM test_players WHERE type=34 AND name='白凰的符灵幻象'")===0) { foreach($this->players as $id=>$row) if((int)$row['type']===34 && $row['name']==='白凰的符灵幻象') unset($this->players[$id]); return true; }
		return parent::query($sql);
	}
}
$db=new EndingBattleDb(); $anpcinfo=array(); require config('ending_npc');
require GAME_ROOT.'include/game/ending_routes.func.php';
$current_ruleset_config=array(); include config('resources');
$test_fixed_damage=100; $test_dice=1;
$a=c24_player(101); $a['wepk']='WD'; $b=c24_player(102); $b['type']=34; $b['name']='白凰'; $b['clbpara']['er_sub']=6; $b['hp']=$b['mhp']=10000;
for($i=0;$i<5;$i++) \revcombat\rev_combat_prepare($a,$b,1,'',0);
$phantoms=array_filter($db->players,function($row) { return $row['name']==='白凰的符灵幻象' && $row['hp']>0; });
c24_assert(count($phantoms)===3,'白凰真实受击召唤符灵，反复交战仍最多三只');
$current_ruleset_config=array(); $gamevars=array('jiaotou_challenge'=>1); $b['hp']=0;
ending_routes_npc_dead($b,$a);
$phantoms=array_filter($db->players,function($row) { return $row['name']==='白凰的符灵幻象'; });
$finals=array_filter($db->players,function($row) { return (int)$row['type']===19; });
c24_assert(!$phantoms && count($finals)===2 && !empty($gamevars['jiaotou_final']),'白凰死亡清除附属符灵，符灵不妨碍八教头清场召唤红蓝');

$historical=get_addnpcinfo()[40]['sub'][1];
c24_assert($historical['mhp']===303303 && $historical['msp']===200 && $historical['att']===200 && $historical['def']===303303 && $historical['lvl']===1303 && $historical['skill']===100,'神奈原版面板经正式 NPC 资源读取');
$summoned=addnpc(40,1,1); $kanna=$db->players[$summoned[0]]; $kanna_para=get_clbpara($kanna['clbpara']);
c24_assert($kanna['hp']===303303 && $kanna['sp']===200 && $kanna['money']===55000 && $kanna['rage']===0 && $kanna['pose']===0 && $kanna['tactic']===0 && $kanna['gd']==='f' && $kanna['wk']===100,'神奈经真实 addnpc 保留原版体力、金钱、战术及六系熟练');
c24_assert($kanna['wep']==='翼人的羽毛' && $kanna['wepk']==='WK' && $kanna['wepe']===500 && $kanna['weps']===500 && $kanna['wepsk']==='' && $kanna['arbe']===50 && $kanna['arbs']===100 && $kanna['arhe']===25 && $kanna['arhs']===100 && $kanna['arae']===25 && $kanna['aras']===100 && $kanna['arfe']===25 && $kanna['arfs']===100 && $kanna['artk']==='AD' && $kanna['arte']===20 && $kanna['arts']===10,'神奈经真实 addnpc 保留原版全身装备和空武器属性');
c24_assert($kanna['pgroup']===3 && $kanna['horizon']===2 && $kanna_para['er_sub']===1 && in_array('npc_retro_barrier',$kanna_para['skill'],true) && $kanna['icon']==='ending_routes/type40_1.jpg' && $kanna['itm1']==='贯穿型长枪','神奈更换原版数值后保留新路线位置、时光锚定、头像与阶段掉落');
$kanna['clbpara']=$kanna_para; $target=c24_player(120); $target['pgroup']=3; $target['horizon']=2;
$test_fixed_damage=100; $test_dice=1;
\revcombat\rev_combat_prepare($kanna,$target,1,'',0);
c24_assert($kanna['lvl']===1303 && (int)$db->players[$kanna['pid']]['lvl']===1303,'神奈1303级经过真实攻击经验结算和保存后不降回255');
$capped=c24_player(121); $capped['lvl']=255; $capped['exp']=99999;
lvlup_rev($capped,$target,1);
c24_assert($capped['lvl']===255,'保留神奈原版等级不提高玩家255级上限');

// 反弹死亡后仍可能结算升级；升级保留属性收益，但不能给死者回血。
foreach(array(0,12) as $level_club) foreach(array(0,1,50) as $start_hp) {
	$levelled=c24_player(122,$level_club); $levelled['nm']='你'; $levelled['hp']=$start_hp;
	$levelled['state']=$start_hp>0 ? 0 : 50; $levelled['deathtime']=$start_hp>0 ? 0 : $now;
	$levelled['exp']=(2*$levelled['lvl']+1)*$baseexp+2*$baseexp; $before_level=$levelled; $log='';
	lvlup_rev($levelled,$target,1);
	$hp_gain=$levelled['mhp']-$before_level['mhp'];
	c24_assert($levelled['lvl']==$before_level['lvl']+2 && $hp_gain>0 && $levelled['skillpoint']==$before_level['skillpoint']+2,'连续升级保留等级、生命上限和技能点：称号'.$level_club.'，HP='.$start_hp);
	c24_assert($start_hp>0 ? $levelled['hp']===$start_hp+$hp_gain : $levelled['hp']===0,'升级只为存活角色恢复新增生命：称号'.$level_club.'，HP='.$start_hp);
	c24_assert((strpos($log,'等级可以追授，复活不在升级套餐里。')!==false)===($start_hp===0),'死亡升级才显示追授提示');
	player_save($levelled); $levelled=fetch_playerdata_by_pid(122);
	c24_assert($levelled['state']===$before_level['state'] && $levelled['deathtime']===$before_level['deathtime'] && ($start_hp>0 || $levelled['hp']===0),'升级保存重读不改变死亡登记');
}

// 天赋小节点：沿用真实入场、行动、恢复、攻击和尸体结算函数。
$gamevars=array(); $current_ruleset_config=array(); $ending_routes_v2=1; $club_skills=1;
$talent=talent_load(''); $talent['bought_points']=80;
foreach(talent_catalog() as $tree=>$definition) for($node=0;$node<4;$node++) talent_change($talent,'learn',$tree,$node);
$a=c24_player(201); c24_item($a,1,'面包','HH',120,15,''); c24_item($a,2,'矿泉水','HS',140,15,'');
$a['itmpara1']=array('entry_marker'=>1);
talent_entry($a,array('talentdata'=>$talent),0);
c24_assert(talent_cost($talent)===80 && talent_bonus($a,'action_sp')===3 && talent_bonus($a,'weapon_care')===30 && talent_bonus($a,'kill_sp')===9 && talent_bonus($a,'corpse_money')===20 && talent_bonus($a,'rest_recovery')===30,'16 树中段按原成本投入，各类小天赋加法叠加且不要求佩戴头衔');
c24_assert($a['itms1']===30 && $a['itms2']===30 && $a['itme1']===120 && $a['itmpara1']===array('entry_marker'=>1),'备粮叠加入场食物与饮料各15份，不改效果或参数');
player_save($a); $a=fetch_playerdata_by_pid(201);
c24_assert(talent_bonus($a,'rest_recovery')===30 && $a['itms1']===30,'补给数量和当前天赋快照保存、重读后保留');
$b=c24_player(202); talent_entry($b,array('talentdata'=>$talent),0);
c24_assert($b['itm1']==='面包' && $b['itms1']===15 && $b['itm2']==='矿泉水' && $b['itms2']===15,'特殊入场没有原补给时补普通面包与水');
$c=c24_player(203); for($i=1;$i<=6;$i++) c24_item($c,$i);
$db->mapitem=array(); talent_entry($c,array('talentdata'=>$talent),0);
c24_assert(count($db->mapitem)===2 && $c['itm1']==='测试装备' && $db->mapitem[0]['itms']===15,'特殊满包入场按已有给物规则放脚下，不覆盖其他物品');
$unlimited=c24_player(204); c24_item($unlimited,1,'面包','HH',120,$nosta,''); c24_item($unlimited,2,'矿泉水','HS',140,$nosta,'');
talent_entry($unlimited,array('talentdata'=>$talent),0);
c24_assert($unlimited['itms1']===$nosta && $unlimited['itms2']===$nosta,'无限数量补给保持无限，不转换为整数');
talent_change($talent,'reset'); $b=c24_player(202); talent_entry($b,array('talentdata'=>$talent),0);
c24_assert(talent_bonus($b,'rest_recovery')===0 && !$b['itms1'] && count($talent['unlocked_skills'])===16,'洗点后的入场不再发小节点收益，永久技能照常保留');

$movesp=15; $movehp=2; $inf_move_sp=array();
foreach(array('move','search') as $act) {
	$a=c24_player(201); $a['clbpara']['talent_bonus']=array('action_sp'=>1);
	calc_move_search_sp_cost($a,$act);
	c24_assert($a['sp']===986,'轻装单节点使实际'.$act.'从15体力降为14');
	$a=c24_player(201); $a['clbpara']['talent_bonus']=array('action_sp'=>3); calc_move_search_sp_cost($a,$act);
	c24_assert($a['sp']===988,'轻装三树叠加后实际'.$act.'消耗12体力');
}
$a=c24_player(201,6); $a['lvl']=20; $a['clbpara']['talent_bonus']=array('action_sp'=>3); calc_move_search_sp_cost($a,'search');
c24_assert($a['sp']===999,'轻装与宛如疾风叠加仍至少消耗1体力');
$a=c24_player(201); $a['clbpara']['talent_bonus']=array('action_sp'=>3); severe_apply($a,'lower'); calc_move_search_sp_cost($a,'move');
c24_assert($a['sp']===200,'轻装不能降低下肢破坏的八成固定体力支出');

$heal_time=6; $sleep_time=3; $rage_time=6;
$a=c24_player(201); $a['pose']=0; $a['clbpara']['talent_bonus']=array('rest_recovery'=>15);
c24_assert(calculate_rest_uphp(60,$a)===230.0 && calculate_rest_upsp(60,$a)===230.0 && $heal_time===6 && $sleep_time===3,'调息每时间单位恢复量增加15%，不改两个恢复周期');
$a['clbpara']['talent_bonus']['rest_recovery']=30;
c24_assert(calculate_rest_uphp(60,$a)===260.0 && calculate_rest_upsp(60,$a)===260.0,'两棵调息加法叠加为30%');
$heal_time=$sleep_time=1;
c24_assert(calculate_rest_uphp(1,$a)===26.0 && calculate_rest_upsp(1,$a)===13.0,'恢复周期已是1秒时调息仍增加实际恢复量');
c24_assert(talent_rest_required($a,180)===180,'调息不改变恶伤、诅咒的自然静养时限');
$a['hp']=100; $a['sp']=100; $a['state']=3; $a['endtime']=$now-10;
rest('rest',$a); c24_assert($a['hp']===360.0 && $a['sp']===230.0,'静养实际恢复生命、体力且使用当前投入快照');
$before_rest=array($a['hp'],$a['sp']); rest('rest',$a);
c24_assert(array($a['hp'],$a['sp'])===$before_rest,'同一时间重复刷新静养不重复恢复');
$a['hp']=$a['mhp']-1; $a['sp']=$a['msp']-1; $a['endtime']=$now-10; rest('rest',$a);
c24_assert($a['hp']===$a['mhp'] && $a['sp']===$a['msp'],'调息结算仍受生命、体力上限约束');

$test_fixed_damage=100;
foreach(array(9=>30,10=>29) as $roll=>$ammo) {
	$test_dice=$roll; $a=c24_player(201); $a['clbpara']['talent_bonus']=array('weapon_care'=>10); $b=c24_player(202); $b['type']=38;
	\revcombat\rev_combat_prepare($a,$b,1,'',0);
	c24_assert($a['weps']===$ammo,'养护真实普通攻击在骰值'.$roll.'时'.($roll===9 ? '节省' : '正常消耗').'一发弹药');
}
$test_dice=9; $a=c24_player(201); $a['clbpara']['talent_bonus']=array('weapon_care'=>30); $a['wepk']='WK'; $a['weps']=$nosta; $b=c24_player(202); $b['type']=38;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['wepe']<80,'无限耐久武器照常损耗攻击力，不受养护减免');
$a=c24_player(201); $a['wep_kind']='G'; $a['clbpara']['talent_bonus']=array('weapon_care'=>30); weapon_loss($a,2);
c24_assert($a['weps']===28,'直接损坏武器的效果不走普通攻击养护');

$test_dice=1; $a=c24_player(201); $a['sp']=500; $a['clbpara']['talent_bonus']=array('kill_sp'=>3); $b=c24_player(202); $b['type']=38; $b['hp']=50;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']<=0 && $a['sp']===530,'真实击破NPC后续战恢复3%体力上限');
player_save($a); $a=fetch_playerdata_by_pid(201); $b=fetch_playerdata_by_pid(202); erc_final_death($a,$b);
c24_assert($a['sp']===530,'保存重读后重复死亡回调不重复触发续战');
$a=c24_player(201); $a['sp']=500; $a['clbpara']['talent_bonus']=array('kill_sp'=>9); $b=c24_player(202); $b['type']=38; $b['hp']=0; erc_final_death($a,$b);
c24_assert($a['sp']===590,'续战三树叠加恢复9%体力上限');
$a['sp']=990; $b=c24_player(202); $b['type']=38; $b['hp']=0; erc_final_death($a,$b);
c24_assert($a['sp']===1000,'续战不能超过体力上限');
$a['sp']=950; $a['clbpara']['animal_debuff'][1]=2; $b=c24_player(202); $b['type']=38; $b['hp']=0; erc_final_death($a,$b);
c24_assert($a['sp']===920,'续战保留熬战的有效体力上限');
$a=c24_player(201); $a['sp']=500; $a['clbpara']['talent_bonus']=array('kill_sp'=>3); $b=c24_player(202); $b['hp']=0; erc_final_death($a,$b);
c24_assert($a['sp']===500,'击破玩家不触发续战');
$a['hp']=0; $b=c24_player(202); $b['type']=38; $b['hp']=0; erc_final_death($a,$b);
c24_assert($a['sp']===500,'击杀者已经死亡时不触发续战');
$a=c24_player(201); $a['sp']=500; $a['clbpara']['talent_bonus']=array('kill_sp'=>3); $b=c24_player(202); $b['type']=38; $b['hp']=50; $test_revival=true;
\revcombat\rev_combat_prepare($a,$b,1,'',0); $test_revival=false;
c24_assert($b['hp']>0 && $a['sp']===500,'NPC复活成功不能触发续战');

$a=c24_player(201); $a['money']=0; $a['action']='corpse'; $a['bid']=202; $a['clbpara']['talent_bonus']=array('corpse_money'=>10);
$b=c24_player(202); $b['hp']=0; $b['type']=38; $b['money']=99; player_save($b); getcorpse('money',$a); player_save($a);
c24_assert($a['money']===108 && fetch_playerdata_by_pid(202)['money']===0,'盘缠在实际NPC尸体拾钱时额外获得10%，小数向下取整并清空尸体金钱');
$a=fetch_playerdata_by_pid(201); $a['action']='corpse'; $a['bid']=202; getcorpse('money',$a);
c24_assert($a['money']===108,'重读后再次搜同一尸体不重复获得盘缠');
$a['action']='corpse'; $a['bid']=202; $a['clbpara']['talent_bonus']['corpse_money']=20; $b['money']=100; player_save($b); getcorpse('money',$a);
c24_assert($a['money']===228,'两树盘缠叠加为20%');
$a['action']='corpse'; $a['bid']=202; $b['type']=0; $b['money']=100; player_save($b); getcorpse('money',$a);
c24_assert($a['money']===328,'玩家尸体只获得原有金钱');

$ending_routes_v2=0; $a=c24_player(201); $a['clbpara']['talent_bonus']=array('rest_recovery'=>30,'action_sp'=>3,'weapon_care'=>30,'corpse_money'=>20,'kill_sp'=>9); $a['pose']=0;
c24_assert(calculate_rest_uphp(1,$a)===20.0 && calculate_rest_upsp(1,$a)===10.0,'功能关闭后旧快照不改变恢复量');
calc_move_search_sp_cost($a,'search'); c24_assert($a['sp']===985,'功能关闭后旧快照不改变探索消耗');
$a['action']='corpse'; $a['bid']=202; $a['money']=0; $b['type']=38; $b['money']=100; player_save($b); getcorpse('money',$a);
c24_assert($a['money']===100,'功能关闭后旧快照不增加尸体金钱');
$a=c24_player(201); $a['clbpara']['talent_bonus']=array('weapon_care'=>30,'kill_sp'=>9); $a['sp']=500; $b=c24_player(202); $b['type']=38; $b['hp']=50;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['weps']===29 && $a['sp']===500,'功能关闭后旧快照不触发养护与续战');
$ending_routes_v2=1; $a['type']=38;
c24_assert(talent_bonus($a,'weapon_care')===0 && talent_bonus($a,'kill_sp')===0,'NPC不享受玩家小天赋');

$a=c24_player(101); $b=c24_player(102); $a['pls']=$b['pls']=34; $b['type']=36;
c24_assert(!ending_routes_encounter_allowed($a,$b),'代码洪流探索不能遇到普通动物团');
$before_a=$a; $before_b=$b;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
\revcombat\rev_combat_prepare($b,$a,1,'',0);
c24_assert($a===$before_a && $b===$before_b,'直接进入战斗也不能让普通动物团攻击或受击');
$b['type']=37;
c24_assert(ending_routes_encounter_allowed($a,$b),'战斗版动物团仍可正常遇敌');
$ending_routes_v2=0; $b['type']=36;
c24_assert(ending_routes_encounter_allowed($a,$b),'关闭新路线时不增加动物团遇敌限制');
$ending_routes_v2=1;

// 搜索者先记下对手编号。一次没有追击的交手结束时，只清理存活 AI 机体自己的编号。
$test_fixed_damage=100; $test_dice=1;
foreach(array(0,1) as $initiative) {
	$body=c24_player(301); $body['race']=5; $body['bid']=302;
	$other=c24_player(302); $other['race']=0; $other['bid']=301;
	if($initiative) \revcombat\rev_combat_prepare($body,$other,1,'',0);
	else \revcombat\rev_combat_prepare($other,$body,0,'',0);
	$body=fetch_playerdata_by_pid(301); $other=fetch_playerdata_by_pid(302);
	c24_assert($body['hp']>0 && $body['action']==='' && $body['bid']===0 && $other['bid']===301,'普通交手只清理 AI 机体，保存重读后仍正确，先制='.$initiative);
}
$body=c24_player(301); $body['race']=5; $npc=c24_player(302); $npc['type']=34; $npc['clbpara']['skill']=array('npc_rook_chase');
\revcombat\rev_combat_prepare($npc,$body,0,'',0);
c24_assert($db->players[301]['action']==='pchase' && $db->players[301]['bid']===302,'AI 机体真正被追击时保留对手');
$body=c24_player(301); $body['race']=5; $body['clbpara']['ai_master']='待机测试'; $body['tactic']=0;
$other=c24_player(302); $other['hp']=5;
\revcombat\rev_combat_prepare($other,$body,1,'',0);
c24_assert($db->players[301]['action']==='pacorpse' && $db->players[301]['bid']===302 && $db->players[302]['hp']===0 && $db->players[302]['bid']===301,'待机 AI 反杀保留尸体编号及死者的击杀来源');
$body=c24_player(301); $body['race']=5; $body['hp']=5; $other=c24_player(302);
\revcombat\rev_combat_prepare($other,$body,1,'',0);
c24_assert($db->players[301]['hp']===0 && $db->players[301]['bid']===302 && $db->players[302]['action']==='corpse' && $db->players[302]['bid']===301,'AI 机体死亡保留击杀者，普通玩家仍获得尸体');
$ending_routes_v2=0;
$body=c24_player(301); $body['race']=5; $body['bid']=302;
$other=c24_player(302); $other['type']=1; $other['bid']=301;
\revcombat\rev_combat_prepare($other,$body,0,'',0);
c24_assert($db->players[301]['bid']===302 && $db->players[302]['bid']===301,'关闭种族玩法的旧模式保留玩家和 NPC 原有战后编号');

// 普通探索先查不到隐身的绯刹。三步处于冷却，固定随机种子 5 使本次伏击骰为 12。
$db=new EndingBattleDb(); $ending_routes_v2=1; $now=5000; $gamestate=20;
$gamevars=array('jiaotou_challenge'=>1,'sanbu_next'=>$now+1000);
$actor=c24_player(401); c24_bind($actor); $enemy_obbs=70; $event_obbs=-1; $trap_max_obbs=0;
$test_dice=1; $test_fixed_damage=100;
$spawn=addnpc(34,7,1,0,array('pls'=>1)); $hunter_id=$spawn[0];
$scout=c24_player(402); $scout['clbpara']['talent_skills']['npc_snow_sight']=1;
c24_assert($enemy_obbs-\revbattle\calc_hide_rate($scout,fetch_playerdata_by_pid($hunter_id))===15,'携带雪原视线时，绯刹隐身期间仍有15%的普通发现率');
mt_srand(0); $log=''; discover(100,$actor);
c24_assert(strpos($log,'似乎有人隐藏着')!==false && $actor['hp']===2000,'普通玩家在绯刹所在地点搜索，伏击未触发时仍看不破隐匿');

$actor['pls']=2;
foreach(array('pgroup'=>3,'horizon'=>1,'type'=>2,'hp'=>0) as $field=>$value) {
	$before=$actor[$field]; $actor[$field]=$value; mt_srand(5); discover(100,$actor); $actor[$field]=$before;
	c24_assert(fetch_playerdata_by_pid($hunter_id)['pls']==1 && !$aidata,'绯刹不会追踪不符合条件的角色：'.$field);
}
$actor['clbpara']['afterimage']=1; mt_srand(5); ob_start(); discover(100,$actor); ob_end_clean();
$hunter=fetch_playerdata_by_pid($hunter_id);
c24_assert($battle_title==='遭遇突袭' && $hunter['pls']==2 && !$actor['clbpara']['afterimage'] && empty($hunter['clbpara']['stealth_reveal']),'绯刹先手追到另一处，攻击打在残影上时保持隐身');
c24_assert(ending_routes_jiaotou_tracking()===array('绯刹'=>$plsinfo[2]),'隐身的绯刹跨地伏击后，追踪显示刚刚保存的新地点');
c24_assert($hunter['clbpara']['ambush_next']===$now+45,'即使打空，伏击间隔也随绯刹保存');
$actor['pls']=1; $now+=44; mt_srand(5); discover(100,$actor);
c24_assert(!$aidata && fetch_playerdata_by_pid($hunter_id)['pls']==2,'伏击间隔内不能反复追击');
$now++; mt_srand(5); ob_start(); discover(100,$actor); ob_end_clean();
$hunter=fetch_playerdata_by_pid($hunter_id);
c24_assert($hunter['pls']==1 && $actor['hp']<2000 && strpos($actor['inf'],'p')!==false && $hunter['clbpara']['stealth_reveal']===$now+120,'冷却到期可再次追上普通玩家，淬毒命中并保存两分钟现形窗口');
$actor['pls']=2; $now+=119; mt_srand(5); discover(100,$actor);
c24_assert(!$aidata && fetch_playerdata_by_pid($hunter_id)['pls']==1,'现形期间即使伏击冷却到期，也留在交战地点供玩家反打');
$actor['pls']=1; mt_srand(5); ob_start(); discover(100,$actor); ob_end_clean();
c24_assert($actor['action']==='enemy' && $actor['bid']===$hunter_id,'玩家能在现形窗口通过原地普通搜索找到绯刹');
ob_start(); \revbattle\revbattle_prepare('G','',$actor); ob_end_clean();
c24_assert(fetch_playerdata_by_pid($hunter_id)['hp']<$hunter['hp'],'从遇敌页发出攻击可对现形的绯刹造成伤害');
$now=fetch_playerdata_by_pid($hunter_id)['clbpara']['stealth_reveal']; mt_srand(0); $log=''; discover(100,$actor);
c24_assert(strpos($log,'似乎有人隐藏着')!==false,'现形窗口到期后普通搜索再次受隐匿限制');

mt_srand(5); ob_start(); discover(100,$actor); discover(100,$actor); ob_end_clean();
c24_assert($actor['action']==='enemy' && $actor['bid']===$hunter_id,'再次遭袭后可以在新窗口选择攻击绯刹');
$test_fixed_damage=20000;
ob_start(); \revbattle\revbattle_prepare('G','',$actor); ob_end_clean();
$finals=array_filter($db->players,function($p) { return $p['type']==19 && $p['hp']>0; });
c24_assert(fetch_playerdata_by_pid($hunter_id)['hp']===0 && !empty($gamevars['jiaotou_final']) && array_count_values(array_column($finals,'name'))==array('红暮'=>1,'蓝凝'=>1),'在遇敌页击破最后一位绯刹，实际登记死亡并各生成一名红暮、蓝凝');
$actor['pls']=2; $now+=120; mt_srand(5); discover(0,$actor);
c24_assert(!$aidata && fetch_playerdata_by_pid($hunter_id)['hp']===0,'终局开启后绯刹不再追击');
c24_assert(ending_routes_jiaotou_tracking()===array(),'最后一位教头阵亡、红暮蓝凝登场后收起追踪');

$db=new EndingBattleDb(); $gamevars=array('ibis_challenge'=>1);
$actor=c24_player(403); c24_item($actor,1,'红杀教头挑战状','Y',1,1,'');
ending_routes_summon($actor,1);
addnpc(34,8,1);
$tracking=ending_routes_jiaotou_tracking();
c24_assert(array_keys($tracking)===array('铁城','灵翼','破石','银锤','电反','三步','白凰','绯刹'),'使用挑战状后按召唤顺序列出八位本体，排除白凰幻象和蒸汽羊');
foreach($db->players as $p) {
	if($p['name']==='铁城') { $p=fetch_playerdata_by_pid($p['pid']); $p['hp']=0; player_save($p); }
	if($p['name']==='三步') { $p=fetch_playerdata_by_pid($p['pid']); $p['pgroup']=4; $p['pls']=134; player_save($p); }
}
$tracking=ending_routes_jiaotou_tracking();
c24_assert(array_key_exists('铁城',$tracking) && $tracking['铁城']===null && $tracking['三步']===$hplsinfo[4][134],'重新读取后，阵亡教头没有位置，存活教头按自身地图组显示地名');
$current_ruleset_config=array('ending_routes_v2'=>0,'club_skills'=>1);
c24_assert(ending_routes_jiaotou_tracking()===array(),'关闭新路线的规则集不显示教头位置');
$current_ruleset_config=array(); unset($gamevars['jiaotou_challenge']);
c24_assert(ending_routes_jiaotou_tracking()===array(),'只有朱鹮挑战而未开启红杀挑战时不显示教头位置');

// 战斗会把隐藏地点并入普通地名表，按新请求重读资源，走实际搜索入口。
include config('resources'); include config('gamecfg');
$db=new EndingBattleDb(); $gamevars=array(); $gamestate=40; $weather=17;
$event_obbs=-1; $trap_max_obbs=0;
$blood_id=dissociation_spawn(39,7,'true',127)[0];
$phantom=c24_player(406); $phantom['pgroup']=3; $phantom['pls']=127;
$test_dice=1; erc_action($phantom);
c24_assert($phantom['hp']===$phantom['mhp'] && empty(fetch_playerdata_by_pid($blood_id)['clbpara']['stealth_reveal']),'伪解离玩家在同一地点不会触发另一视界的袖箭或现形');

$actor=c24_player(404,20); $actor['race']=5; $actor['pose']=6; $actor['tactic']=2; $actor['wg']=264;
$actor['clbpara']['skill'][]='tl_fcg_attune'; $actor['clbpara']['fcg_color']='G'; $actor['clbpara']['fcg_charge']=5;
$actor['clbpara']['quest']['cooldown']['assign']=$now+500;
dissociation_strip($actor,'true',$now+2897); $actor['pls']=127; c24_bind($actor);
$test_dice=25; $log=''; search($actor);
c24_assert(strpos($log,'似乎有人隐藏着')!==false && empty(fetch_playerdata_by_pid($blood_id)['clbpara']['stealth_reveal']),'极光下狂飙搜索，未触发袖箭时血翎仍在潜行');
$test_dice=1; $log=''; ob_start(); search($actor); ob_end_clean();
c24_assert(strpos($log,'袖箭')!==false && strpos($log,'绿火将毒素转化为生机')!==false && $actor['action']==='enemy' && $actor['bid']===$blood_id,'绿火解毒不妨碍玩家在袖箭触发的同一次搜索中发现血翎');
$blood=fetch_playerdata_by_pid($blood_id);
c24_assert($blood['clbpara']['stealth_reveal']===$now+45 && $blood['clbpara']['dissociation_route']==='true','血翎重读后保留45秒现形及真解离路线');
$test_fixed_damage=100;
ob_start(); \revbattle\revbattle_prepare('G','',$actor); ob_end_clean();
c24_assert(fetch_playerdata_by_pid($blood_id)['hp']<$blood['hp'],'从遇敌页攻击现形的血翎可以造成伤害');

$db->players[$actor['pid']]['pls']=126; // 让第一名玩家离开，避免下一人随机遇到他。
$now+=44; $test_dice=25;
$other=c24_player(405); $other['pgroup']=3; $other['horizon']=2; $other['pls']=127; c24_bind($other);
ob_start(); discover(100,$other); ob_end_clean();
c24_assert($other['action']==='enemy' && $other['bid']===$blood_id,'同视界的其他玩家也能在现形期间发现血翎');
$now++; $other['action']=''; $other['bid']=0; $log=''; discover(100,$other);
c24_assert(!$other['bid'] && strpos($log,'似乎有人隐藏着')!==false,'45秒到期后血翎恢复潜行');

// 破虹：对真红暮单次反伤上限30000（三段）并吐槽撤离；致死时正确击杀攻击者并走完整路线回调。
include config('resources');
$ending_routes_v2=1; $club_skills=1; $current_ruleset_config=array();
c24_assert(in_array(19,$sentinel_typelist,true),'真红蓝（type 19）登记入禁区守卫名单，不因禁区推进离开无月之影');
$db=new EndingBattleDb(); $gamevars=array(); $weather=0; $test_fixed_damage=1000; $test_dice=1;
$hongmu=c24_player(420); $hongmu['type']=19; $hongmu['name']='红暮'; $hongmu['hp']=$hongmu['mhp']=99999; $hongmu['pls']=0; $hongmu['wepsk']='H';
$horou=c24_player(421); $horou['hp']=$horou['mhp']=20000; $horou['clbpara']['skill']=array('npc_overrainbow');
$log=''; \revcombat\rev_combat_prepare($hongmu,$horou,0,'',0);
c24_assert((int)$hongmu['hp']>=60000 && (int)$hongmu['hp']<=69999 && $hongmu['pls']!==0 && strpos($log,'朱鹮幻影')!==false && strpos($log,'受到了30000点伤害')!==false,'破虹对真红暮单次反伤上限30000并触发吐槽与存活撤离');
$hongmu['hp']=25000; $horou['hp']=20000; $horou['pls']=$hongmu['pls'];
$log=''; \revcombat\rev_combat_prepare($hongmu,$horou,0,'',0);
c24_assert((int)$hongmu['hp']===0 && (int)$hongmu['state']===50 && $horou['hp']>0 && (int)$horou['state']===0 && $horou['action']==='corpse' && (int)$horou['bid']===420,'破虹反死真红暮时按state 50结算红暮死亡，不误杀防守方玩家');

$db=new EndingBattleDb(); $gamevars=array('jiaotou_challenge'=>1); $test_fixed_damage=1000; $test_dice=1;
$last_jt=c24_player(430); $last_jt['type']=34; $last_jt['name']='铁城'; $last_jt['hp']=$last_jt['mhp']=5000; $last_jt['pls']=1; $last_jt['wepsk']='H';
$defender=c24_player(431); $defender['hp']=$defender['mhp']=20000; $defender['pls']=1; $defender['clbpara']['skill']=array('npc_overrainbow');
\revcombat\rev_combat_prepare($last_jt,$defender,0,'',0);
$spawned_19=array_filter($db->players,function($row) { return (int)$row['type']===19 && $row['hp']>0; });
c24_assert($last_jt['hp']===0 && !empty($gamevars['jiaotou_final']) && count($spawned_19)===2,'玩家以破虹反死最后一位八教头时正常触发终局红蓝登场回调');

echo "All ending battle integration tests passed.\n";
