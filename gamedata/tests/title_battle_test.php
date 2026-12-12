<?php
if(!defined('IN_GAME')) exit('Access Denied');
define('C24_FIXTURES_ONLY',true);
require __DIR__.'/club24_test.php';
require_once GAME_ROOT.'include/game/event.func.php';

// 复用战斗存读档桩。混沌的随机损耗不影响本次伤害，固定扣 1 耐。
function generate_ndnumbers($min,$max) { return Array(1); }
function title_test_fighter($pid,$title=0,$type=0)
{
	global $db,$lwinfo,$typeinfo;
	$p = c24_player($pid);
	$p['nick'] = $title;
	$p['type'] = $type;
	if($type) {
		$typeinfo[$type] = '测试对手';
		$lwinfo[$type] = Array($p['name']=>'测试遗言');
	}
	if($title) $p['clbpara']['skill'][] = 'tl_reward_'.$title;
	if(!$type) $db->users[$p['name']] = Array('achrev'=>'','nicks'=>'','nicksrev'=>'','credits'=>0,'credits2'=>0);
	return $p;
}

$a=title_test_fighter(1,50); $a['wepsk']='R';
foreach(Array(1,2,3,3,2,0) as $seed) {
	$b=title_test_fighter(2); $b['hp']=1900;
	mt_srand($seed);
	\revcombat\rev_combat_prepare($a,$b,1,'',0);
	$chaos[]=1900-$b['hp'];
	$a=fetch_playerdata_by_pid(1);
}
c24_assert($chaos[0]<0 && $chaos[1]<0 && $chaos[2]==$chaos[3]*2 && $chaos[4]<0 && $chaos[5]==80 && empty($a['clbpara']['tr_50']),'混沌回血不叠加，下一次正伤害翻倍、封顶并清空');

$test_fixed_damage=100; $alivenum=2; $test_revival=true;
$a=title_test_fighter(1); $b=title_test_fighter(2,62); $b['hp']=90; $b['tactic']=1;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']==25 && empty($b['clbpara']['tr_62']),'决赛原有复活优先');
$test_revival=false;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
$b=fetch_playerdata_by_pid(2);
c24_assert($b['hp']==1 && $b['clbpara']['tr_62']==1 && !$a['killnum'] && $a['hp']==2000 && $alivenum==2,'决赛保留一点生命，终止反击，不算击杀');
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert(!$b['hp'] && $a['killnum']==1 && $alivenum==1,'读档后不能再次保命');
$alivenum=3; $b=title_test_fighter(3,62); $b['hp']=90;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert(!$b['hp'] && empty($b['clbpara']['tr_62']),'战前还有三人时不保命');

$alivenum=10; $a=title_test_fighter(1,68);
foreach(Array(19,20,21,22,22) as $i=>$type) {
	$b=title_test_fighter(2+$i,0,$type); $b['hp']=100; $a['sp']=500;
	\revcombat\rev_combat_prepare($a,$b,1,'',0);
	$a=fetch_playerdata_by_pid(1);
	$recover[]=$a['sp'];
}
c24_assert($a['wf']==175 && $recover===Array(500,1000,1000,1000,500),'只奖励前三次英灵殿旧敌击杀');

$a=title_test_fighter(1); $a['ex_attack_keys']=Array('e','u','k','f','i'); $a['wep_kind']='G'; $a['wep_skill']=100; $a['ex_keys']=Array();
$b=title_test_fighter(2,72); $b['rage']=0; $b['ex_keys']=Array();
$normal=$b; $normal['nick']=0;
mt_srand(7); $full=\revattr\get_original_ex_dmg($a,$normal,1);
mt_srand(7); $cut=\revattr\get_original_ex_dmg($a,$b,1);
c24_assert($cut==Array($full[0],ceil($full[1]/2),ceil($full[2]/2),$full[3],$full[4]) && $b['rage']==60,'冰炎只削减前两项火冰伤害，各回30怒');

$a=title_test_fighter(1); $a['bskill_c7_emp']=2; $b=title_test_fighter(2,73); $b['hp']=1100; $b['inf']='iwu';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
$b=fetch_playerdata_by_pid(2);
c24_assert($b['hp']==1000 && $b['wf']==180 && $b['inf']==='u','落至半血时解除原有异常与本击脉冲追加的麻痹，并提高全熟');
unset($a['bskill_c7_emp']);
$b['hp']=1100; $b['inf']='i';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['wf']==180 && $b['inf']==='i','第二形态不能重复触发');
$a=title_test_fighter(1); $b=title_test_fighter(2,73); $a['ex_keys']=$b['ex_keys']=Array();
$b['hp']=1100; $b['inf']='euiw';
fcg_direct_hit($a,$b,100,1,'射线');
c24_assert($b['hp']==1000 && $b['inf']==='u' && $b['wf']==180,'独立伤害过半立即解除异常');
$b=title_test_fighter(2,73); $b['hp']=900; $b['inf']='iw';
title_battle_save_splash($b,1200);
$b=fetch_playerdata_by_pid(2);
c24_assert($b['hp']==900 && $b['inf']==='' && $b['wf']==180 && $b['clbpara']['tr_73']==1,'范围伤害旁观者的第二形态效果一并保存');

// 逐场与同骰、同熟练度、无头衔的普通攻击比较，确保加的是基础伤害。
$test_fixed_damage=NULL;
foreach(Array(75,102) as $title) {
	$a=title_test_fighter(1,$title);
	$extra=Array();
	for($i=0;$i<13;$i++) {
		$b=title_test_fighter($i ? 2 : 3,0,90);
		$base=$a; $base['nick']=0; $target=$b;
		mt_srand(42); \revcombat\rev_combat_prepare($base,$target,1,'',0);
		mt_srand(42); \revcombat\rev_combat_prepare($a,$b,1,'',0);
		$extra[]=$target['hp']-$b['hp'];
		$a=fetch_playerdata_by_pid(1);
	}
	if($title==75) c24_assert($extra==Array(0,0,100,0,100,0,100,0,100,0,100,0,0),'二度打换目标重算，同一目标隔次加100，最多五次');
	else c24_assert($extra==Array(0,0,64,128,192,256,320,384,448,0,64,128,192),'同一NPC第二至八次交战递增，换人及满八次重置');
}

$test_fixed_damage=100; $a=title_test_fighter(1); $b=title_test_fighter(2,78);
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']==1900 && empty($b['clbpara']['tr_78']),'没有击杀记录的玩家不消耗九条尾巴');
$a['killnum']=1;
for($i=0;$i<10;$i++) {
	\revcombat\rev_combat_prepare($a,$b,1,'',0);
	$b=fetch_playerdata_by_pid(2);
}
c24_assert($b['hp']==1080 && $b['clbpara']['tr_78']==9,'仅前九次先手减伤20%');
$b=title_test_fighter(2,77); $b['rage']=10; $log='';
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['rage']>=30 && strpos($b['logsave'],'螳螂在前')!==false && strpos($log,'螳螂在前')===false,'被动遭遇击杀者时提示只对本人可见');

$a=title_test_fighter(1,80); $a['hp']=200;
foreach(Array(20,50,50,50,50) as $i=>$gamestate) {
	$b=title_test_fighter($i+2); $b['hp']=100;
	\revcombat\rev_combat_prepare($a,$b,1,'',0);
	$a=fetch_playerdata_by_pid(1);
	$health[]=$a['hp'];
}
c24_assert($health==Array(200,700,1200,1700,1700),'死斗击杀玩家回四分之一生命，最多三次');
$gamestate=20;

$a=title_test_fighter(1,92); $b=title_test_fighter(2,0,14); $b['hp']=100;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
$a=fetch_playerdata_by_pid(1); $b=title_test_fighter(3);
\revcombat\rev_combat_prepare($b,$a,1,'',0);
\revcombat\rev_combat_prepare($b,$a,1,'',0);
c24_assert($a['hp']==1850 && $a['clbpara']['tr_92']==='used','击破数据碎片后仅在现场首击减半');
$a=title_test_fighter(1,92); $a['clbpara']['tr_92']=Array('pls'=>1,'pgroup'=>1);
\revcombat\rev_combat_prepare($b,$a,1,'',0);
c24_assert($a['hp']==1900 && empty($a['clbpara']['tr_92']),'地点编号相同但地图组改变时守住现场失效');

$a=title_test_fighter(1); $b=title_test_fighter(2,99); $b['tactic']=1;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
$b=fetch_playerdata_by_pid(2);
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['hp']==1775 && $b['hp']==1800 && $b['clbpara']['tr_99']==1,'第一次成功反击额外返还四分之一，之后普通反击');
$a=title_test_fighter(1); $b=title_test_fighter(2,99); $b['tactic']=1; $b['clbpara']['binglai_shield']=60;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($a['hp']==1890 && $b['hp']==1960,'反击只返还护盾吸收后实际扣血的四分之一');

$a=title_test_fighter(1,101); $a['wep']=$a['wep_name']='翼人的羽毛'; $a['ex_keys']=Array();
$b=title_test_fighter(2);
foreach(Array(7229,7230,8000) as $amount) {
	$a['final_damage']=$amount;
	\revattr\attack_finish_events($a,$b,1);
	$effect[]=$a['wepe'];
}
c24_assert($effect==Array(80,152,152),'翼人的羽毛达到7230最终伤害后只强化当前武器一次');

$a=title_test_fighter(1,103); $a['sp']=500;
foreach(Array('K','K','G','C','F','P','D') as $i=>$kind) {
	$a['wep']='测试武器'; $a['wepk']='W'.$kind; $a['weps']=1;
	$b=title_test_fighter(2+$i,0,90); $b['hp']=100;
	\revcombat\rev_combat_prepare($a,$b,1,'',0);
	$a=fetch_playerdata_by_pid(1);
	if($i==1) c24_assert($a['wf']==110 && $a['sp']==500,'同系重复击杀不加熟练度');
}
c24_assert(count($a['clbpara']['tr_103'])==6 && $a['sp']==1000 && $a['wk']>=160,'六系按击杀招式登记，最后一发也计入并回满体力');

$a=title_test_fighter(1,104); $a['hp']=500; $a['sp']=500;
foreach(Array(14,90,90,91) as $i=>$type) {
	$b=title_test_fighter(2+$i,0,$type); $b['hp']=100; $b['mhp']=$i==1 ? 101 : 100;
	\revcombat\rev_combat_prepare($a,$b,1,'',0);
	$a=fetch_playerdata_by_pid(1);
	$lunch[]=$a['hp'];
}
c24_assert($lunch==Array(500,500,1500,1500) && $a['sp']==1000,'普通杂兵收尾伤害达到最大生命才奖励午餐，限一次');

$p=title_test_fighter(1,107); $p['arh']='赶工安全帽'; $p['arhk']='DH'; $p['arhs']=2; $p['arhe']=70;
$p['pls']=2; $p['inf']='a'; c24_bind($p);
mt_srand(0); event();
c24_assert($p['arhs']==1 && $p['inf']==='a','安全帽抵消地图事件头伤并保留其他伤势');
c24_assert(!\revattr\get_inf_rev($p,'h') && !$p['arhs'] && \revattr\get_inf_rev($p,'h'),'耗尽最后一点耐久仍能防头伤，破损后正常受伤');
$p['arh']='赶工安全帽'; $p['arhk']='DH'; $p['arhs']=2; $p['itmk0']='TOe'; $p['inf']='';
c24_assert(calc_trap_damage($p)==300 && $p['inf']==='bafpuie' && $p['arhs']==1,'复合伤势陷阱只抵消头伤');

$a=title_test_fighter(1); $a['killnum']=1; $b=title_test_fighter(2,78); $b['clbpara']['skill']=Array();
\revcombat\rev_combat_prepare($a,$b,1,'',0);
$b['clbpara']['skill'][]='tl_reward_78'; $current_ruleset_config['title_system']=1;
\revcombat\rev_combat_prepare($a,$b,1,'',0);
c24_assert($b['hp']==1800 && empty($b['clbpara']['tr_78']),'没有学会技能或房间关闭头衔奖励时不触发');
echo "All title battle tests passed.\n";
