<?php
if(!defined('IN_GAME')) exit('Access Denied');
if(!defined('GAME_ROOT')) define('GAME_ROOT',dirname(__DIR__,2).DIRECTORY_SEPARATOR);
if(!defined('CURSCRIPT')) define('CURSCRIPT','command');
require GAME_ROOT.'include/global.func.php';
require_once GAME_ROOT.'include/resources.func.php';
require_once GAME_ROOT.'include/game/revclubskills.func.php';
require_once GAME_ROOT.'include/game/itemmain.func.php';
require_once GAME_ROOT.'include/game/item.weapon.php';
include config('resources'); include config('gamecfg'); include config('combatcfg');
include config('clubskills'); include config('tooltip'); include config('setitems');
function equipment_check($ok,$msg) {
	if(!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); }
	echo "PASS: $msg\n";
}
function set_test_wear(&$p,$name,$kind,$uses=5) {
	$p['itm1']=$name; $p['itmk1']=$kind; $p['itms1']=$uses; $p['itme1']=80; $p['itmsk1']='';
	$p['itmpara1']=json_encode(array('owner'=>$name));
	item_weapon(1,$p);
}

$kinds = array_flip(get_equip_list(1));
foreach($set_items as $slot=>$parts) foreach($parts as $name=>$sid) {
	$html = parse_nameinfo_desc($name,'','','','',$kinds[$slot]);
	$title = $sid==='card' ? '单件技能' : '套装·'.$set_items_info[$sid]['name'];
	if(strpos($html,$title)===false || strpos($html,'class="')===false) throw new Exception($name);
}
foreach($cskills as $id=>$skill) {
	if(strpos($id,'set_')===0 && !preg_match('/^[\x{4e00}-\x{9fff}]{2,4}$/u',$skill['name'])) throw new Exception($id);
}
foreach(array(array('寂寞','A'),array('寂寞','HB'),array('节操','PB'),array('永恒之桶','X'),array('幻之使魔','X'),array('锋利的幻之刃','WK')) as $wrong) {
	if(strpos(parse_nameinfo_desc($wrong[0],'','','','',$wrong[1]),'套装·')!==false) throw new Exception($wrong[0]);
}
echo "PASS: 技能名称长度、全套提示与样式、同名非部件和改名装备\n";

$base = array('type'=>0,'club'=>0,'name'=>'试穿','nm'=>'你','pass'=>'test','clbpara'=>array('skill'=>array()));
foreach(get_equip_list() as $key) {
	$base[$key]=$base[$key.'k']=$base[$key.'sk']=$base[$key.'para']='';
	$base[$key.'s']=$base[$key.'e']=0;
}
reload_equip_items($base);
$p=$base; $log='';
set_test_wear($p,'护士帽','DH');
equipment_check(strpos($log,'1/3')!==false && strpos($log,'身体「白衣」')!==false && strpos($log,'武器「针筒」')!==false
	&& strpos($log,'撕布条')!==false && strpos($log,'临床实习')!==false,'首件提示缺件和两档效果');
set_test_wear($p,'针筒','WK');
equipment_check(!$p['clbpara']['skill'],'针筒和帽子不能撕布条');
set_test_wear($p,'白衣','DB');
equipment_check($p['clbpara']['skill']===array('set_bandage','set_nurse'),'衣帽齐全加针筒同时生效');
$p['wepsk']='V'; set_test_wear($p,'好人卡13连击','WC',13);
equipment_check($p['wep']==='针筒' && $p['itm1']==='好人卡13连击' && count($p['clbpara']['skill'])===2,'换装失败不提前加减件数');
$p['wepsk']=''; item_weapon(1,$p);
equipment_check($p['itmpara1']['owner']==='针筒' && $p['weppara']['owner']==='好人卡13连击'
	&& array_values($p['clbpara']['skill'])===array('set_bandage','set_card'),'换装保留两件参数，当场撤销旧技能和授予单件技');
$p = json_decode(json_encode($p),true); $log=''; reload_set_items($p);
equipment_check(!$log && count($p['clbpara']['skill'])===2,'读档不刷屏、技能不叠加');
change_subwep(2,$p);
equipment_check(!in_array('set_card',$p['clbpara']['skill']) && $p['wep2']==='好人卡13连击','收进副手后不再提供技能');
change_subwep(2,$p);
equipment_check(in_array('set_card',$p['clbpara']['skill']) && $p['weppara']['owner']==='好人卡13连击','切回主手立即恢复技能和参数');
$other=$p; club25_consume_slot($other,'wep',13);
equipment_check($other['wep']===$nowep && !in_array('set_card',$other['clbpara']['skill']),'改装消耗主手后不残留技能');
$p['wep_kind']='C'; weapon_loss($p,13);
equipment_check($p['wep']===$nowep && !in_array('set_card',$p['clbpara']['skill']),'普通攻击耗尽卡片撤销单件技');

$p=$base; set_test_wear($p,'永恒之桶','WD');
foreach(array('DB'=>'甲','DH'=>'盔','DA'=>'手镯','DF'=>'靴') as $kind=>$part) set_test_wear($p,'永恒之'.$part,$kind);
$p['wep_kind']='D';
weapon_loss($p,5); armor_hurt($p,'arb',8); armor_hurt($p,'arb',1);
equipment_check($p['weps']===1 && $p['arbs']===1,'永恒整套保留最后一点耐久');
set_test_wear($p,'白衣','DB'); weapon_loss($p,1);
equipment_check($p['wep']===$nowep && !in_array('set_ete',$p['clbpara']['skill']),'拆套后恢复正常损耗');

$pdata=$base;
foreach($set_items as $slot=>$parts) {
	$piece = array_search('fs4',$parts,true);
	if($piece!==false) set_test_wear($pdata,$piece,$kinds[$slot]);
}
equipment_check(in_array('fireseed3',$pdata['clbpara']['skill']),'保留原种火套装');
foreach(range(0,6) as $i) foreach(array('itm','itmk','itme','itms','itmsk','itmpara') as $field) $pdata[$field.$i]='';
extract($pdata,EXTR_REFS); itemoff('arh');
equipment_check($pdata['itm1']==='☾真埋火☽' && $pdata['clbpara']['setitems']['fs4']===3
	&& !in_array('fireseed3',$pdata['clbpara']['skill']),'卸下后物品回包且技能消失');
$p=$base; $p['type']=1; getclubskill('fireseed3',$p['clbpara']); reload_set_items($p);
equipment_check(in_array('fireseed3',$p['clbpara']['skill']),'无套装的 NPC 保留自带种火');
