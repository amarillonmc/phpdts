<?php

if(!defined('IN_GAME')) {
	exit('Access Denied');
}

include_once GAME_ROOT.'./include/state.func.php';
include_once GAME_ROOT.'./include/game/battle.func.php';
include_once GAME_ROOT.'./include/game/itemmain.func.php';
include_once GAME_ROOT.'./include/game/item.platform.php';
include_once GAME_ROOT.'./include/game/revbattle.func.php';
include_once GAME_ROOT.'./include/game/revbattle.calc.php';
include_once GAME_ROOT.'./include/game/revcombat.func.php';
include_once GAME_ROOT.'./include/game/revevent.func.php';
include_once GAME_ROOT.'./include/game/quest.func.php';
include_once GAME_ROOT.'./include/game/title_search.func.php';

function check_can_move($pls,$pgroup,$moveto)
{
	global $log,$plsinfo,$hplsinfo,$arealist,$areanum,$hack;

	if($pls == $moveto)
	{
		$log .= "不能重复移动。<br>";
		return 0;
	}
	$plsnum = sizeof($plsinfo);
	if(!isset($plsinfo[$pls]) && isset($hplsinfo[$pgroup]))
	{
		//玩家位于隐藏地点组内，不能通过常规移动方式回到标准地点，也不能移动到其他隐藏地点组
		if(!array_key_exists($moveto,$hplsinfo[$pgroup]))
		{
			$log .= "地图上没有{$hplsinfo[$pgroup][$moveto]}啊？<br>";
			return 0;
		}
	}
	else
	{
		//玩家位于标准地点组内
		if((!array_key_exists($moveto,$plsinfo))||($moveto == 'main')||($moveto < 0 )||($moveto >= $plsnum))
		{
			$log .= '请选择正确的移动地点。<br>';
			return 0;
		}
		elseif(array_search($moveto,$arealist) <= $areanum && !$hack)
		{
			$log .= $plsinfo[$moveto].'是禁区，还是离远点吧！<br>';
			return 0;
		}
	}
	return 1;
}

function move($moveto = 99,&$data=NULL)
{
	global $log,$weather,$plsinfo,$hplsinfo,$arealist,$areanum,$hack,$areainfo,$gamestate,$gamecfg;
	global $actlog,$club23_contacts;

	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	$plsnum = sizeof($plsinfo);
	if(function_exists('ruleset_move_allowed_hook') && !ruleset_move_allowed_hook($data,$moveto)) {
		$log .= '现在无法前往这个地点。<br>';
		return;
	}

	if($pls == $moveto)
	{
		$log .= '相同地点，不需要移动。<br>';
		return;
	}

	if(!isset($plsinfo[$pls]) && isset($hplsinfo[$pgroup]))
	{
		//玩家位于隐藏地点组内，不能通过常规移动方式回到标准地点，也不能移动到其他隐藏地点组
		if(!array_key_exists($moveto,$hplsinfo[$pgroup]))
		{
			$log .= "地图上没有{$hplsinfo[$pgroup][$moveto]}啊？<br>";
			return;
		}
		$hpls_flag = true;
	}
	else
	{
		//玩家位于标准地点组内
		if((!array_key_exists($moveto,$plsinfo))||($moveto == 'main')||($moveto < 0 )||($moveto >= $plsnum))
		{
			$log .= '请选择正确的移动地点。<br>';
			return;
		}
		elseif(array_search($moveto,$arealist) <= $areanum && !$hack)
		{
			$log .= $plsinfo[$moveto].'是禁区，还是离远点吧！<br>';
			return;
		}
		$hpls_flag = false;
	}

	# RuleSet钩子：随机化移动落点
	if(!$hpls_flag && function_exists('ruleset_should_randomize_move') && ruleset_should_randomize_move())
	{
		if(function_exists('ruleset_get_random_move_destination'))
		{
			$random_moveto = ruleset_get_random_move_destination($pls, $plsinfo, $arealist, $areanum, $hack);
			if($random_moveto != $pls)
			{
				if($random_moveto != $moveto)
				{
					$log .= "<span class=\"cyan\">【全随机模式】你的移动目标被随机数改写了！</span><br>";
				}
				$moveto = $random_moveto;
			}
		}
	}

	# 计算并扣除移动所需SP/HP
	$flag = calc_move_search_sp_cost($data,'move');
	if(!$flag) return;
	unset($club23_contacts[$data['pid']]);

	# 预移动、探索阶段事件结算
	$from = $pls;
	$moved = pre_move_search_events($data,'move');
	if($hp <= 0) return;

	if(!$type && !empty($clbpara['dance_step'])) {
		include_once GAME_ROOT.'./include/game/song.inc.php';
		$destination = $moved ? $pls : $moveto;
		$moveto = song_dance_drift($destination,$data);
		$steps = max(0,intval($clbpara['dance_step'])-1);
		if($steps) $clbpara['dance_step'] = $steps;
		else unset($clbpara['dance_step']);
		$dance_place = $hpls_flag ? $hplsinfo[$pgroup][$moveto] : $plsinfo[$moveto];
		$dance_msg = $moveto == $destination ? '这次没有偏离落点' : '舞步把你带向了'.$dance_place;
		$log .= "<span class=\"lime\">你随节拍扭腰踏出一步，{$dance_msg}……（剩余{$steps}次）</span><br>";
		if($moved) $pls = $moveto;
	}
	if($club == 24) {
		$destinations = club24_places($data,true);
		if($destinations) {
			$moveto = $destinations[array_rand($destinations)];
			$log .= '骰子把你丢到了别的地方！<br>';
			if($moved) $pls = $moveto;
		}
	}
	if(!$moved)
	{
		if(!$hpls_flag) $pgroup = 0;
		$pls = $moveto;
		$moveto_info = $hpls_flag ? $hplsinfo[$pgroup][$pls] : $plsinfo[$pls];
		$log .= "{$actlog}，移动到了<span class=\"yellow\">{$moveto_info}</span>。<br>";
	}

	$log .= $areainfo[$pls].'<br>';
	vanity_show_graffiti($pls,$pgroup);
	if(($nick ?? 0) == 110) title_search_sync($data);
	if($pls != $from) {
		unset($clbpara['fishing_spot']);
		if(function_exists('daily_bingo_visit')) daily_bingo_visit($data);
	}

	# 移动到指定地点，结算移动探索事件
	move_search_events($data,'move');
	if($hp <= 0) return;

	# 更新charge值
	process_charge_events($data);
	platform_tick($data,'move');

	// QUEST周期与分配 / QUEST tick and assignment
	quest_tick($data);

	# 如果是种火歌者，处理种火相关逻辑
	if($club == 22) {
		include_once GAME_ROOT.'./include/game/club22.func.php';
		// 移动跟随状态的种火
		FireseedFollow($pls);
		// 处理探物和索敌逻辑
		FireseedSearch($pls);
		FireseedDrainNPC($pls);
	}

	$enemyrate =  \revbattle\calc_meetman_rate($data);
	$catstep = club25_take_catstep($data);
	discover($enemyrate,$data,$catstep);
	quest_try_assign($data);
	club23_move_search($data);
	# RuleSet钩子：仅在普通移动完整执行成功后登记动作。
	# RuleSet hook: record an ordinary move only after it completed successfully.
	if(function_exists('ruleset_move_search_success_hook')) ruleset_move_search_success_hook($data,'move',!empty($moved));
	return;
}

function search(&$data=NULL)
{
	global $log,$weather,$arealist,$areanum,$hack,$plsinfo,$hplsinfo,$gamestate;
	global $actlog,$club23_contacts;

	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	if(!isset($plsinfo[$pls]) && isset($hplsinfo[$pgroup]))
	{
		$hpls_flag = true;
	}
	else
	{
		if(array_search($pls,$arealist) <= $areanum && !$hack)
		{
			$log .= $plsinfo[$pls].'是禁区，还是赶快逃跑吧！<br>';
			return;
		}
		$hpls_flag = false;
	}

	# 计算并扣除移动所需SP/HP
	$flag = calc_move_search_sp_cost($data,'search',$burnhp);
	if(!$flag) return;
	unset($club23_contacts[$data['pid']]);

	# 预移动、探索阶段事件结算
	$from = $pls;
	$moved = pre_move_search_events($data,'search');
	if($hp <= 0) return;
	if($pls != $from) {
		unset($clbpara['fishing_spot']);
		if(function_exists('daily_bingo_visit')) daily_bingo_visit($data);
	}

	$log .= "{$actlog}，你搜索着周围的一切。。。<br>";
	vanity_show_graffiti($pls,$pgroup);

	# 「幻想」头衔效果：增加的视野格每次探索刷新为当前地图的随机物品
	if(isset($nick) && $nick == 1) {
		global $db, $tablepre;
		if(!empty($clbpara['smeo']) && is_array($clbpara['smeo'])) {
			foreach($clbpara['smeo'] as $sid => $sm) {
				if(isset($sm[3]) && $sm[3] === 'fantasy') {
					unset($clbpara['smeo'][$sid]);
				}
			}
			$clbpara['smeo'] = array_values($clbpara['smeo']);
		}
		$f_res = $db->query("SELECT iid,itm FROM {$tablepre}mapitem WHERE pls = '$pls' AND itms > 0");
		$f_num = $db->num_rows($f_res);
		if($f_num > 0) {
			$db->data_seek($f_res, rand(0, $f_num - 1));
			$f_mi = $db->fetch_array($f_res);
			check_add_searchmemory($f_mi['iid'], 'itm', $f_mi['itm'], $data, 'fantasy');
		}
	}

	# 探索指定地点，结算探索事件
	move_search_events($data,'search');
	if($hp <= 0) return;

	# 更新charge值
	process_charge_events($data);
	platform_tick($data,'search');

	# 如果是种火歌者，处理种火相关逻辑
	if($club == 22) {
		include_once GAME_ROOT.'./include/game/club22.func.php';
		FireseedSearch($pls);
		FireseedDrainNPC($pls);
	}

	$enemyrate = \revbattle\calc_meetman_rate($data);
	$before_discover = strlen($log);
	$empty_search = discover($enemyrate,$data) === false;
	if($hp > 0) {
		if($empty_search && empty($clbpara['tr_117']) && title_reward_has($data,117)) {
			$clbpara['tr_117'] = 1;
			$log .= substr($log,$before_discover).'刚才是不是来过了？<br>';
		}
		if(!$empty_search) title_search_window($data,89);
	}
	if($empty_search && !$type) $clbpara['vanity_empty_sch'] = (int)($clbpara['vanity_empty_sch'] ?? 0) + 1;
	if($empty_search && !$moved && $burnhp > 0 && $hp > 0 && set_skill_equipped($data,'set_jm'))
	{
		$hp += $burnhp;
		$log .= "你搜了个寂寞。寂寞与你同在，生命恢复了<span class=\"lime\">{$burnhp}</span>点。<br>";
	}
	// QUEST周期与分配 / QUEST tick and assignment
	quest_tick($data);
	quest_try_assign($data);
	club23_move_search($data);
	# RuleSet钩子：仅在原地探索完整执行成功后登记动作。
	# RuleSet hook: record an in-place search only after it completed successfully.
	if(function_exists('ruleset_move_search_success_hook')) ruleset_move_search_success_hook($data,'search',!empty($moved));
	return;

}

# 计算移动 & 探索消耗的SP & HP
function calc_move_search_sp_cost(&$data,$act,&$burnhp=NULL)
{
	global $log,$movesp,$movehp,$inf_move_sp,$actlog,$now,$starttime,$weather;
	extract($data,EXTR_REFS);
	$burnhp = 0;
	if(function_exists('ending_routes_enabled') && ending_routes_enabled()) {
		if(dissociation_timeout($data) || !erc_can_action($data,$act==='move') || ($act==='move' && !severe_can_move($data))) return false;
	}

	$flag = 0;
	# 移动&探索的消耗基数
	$costsp = $movesp;
	if(function_exists('talent_bonus') && talent_bonus($data,'action_sp')) $costsp=max(1,$costsp-talent_bonus($data,'action_sp'));
	$move_base = $costsp;
	# 代偿移动&探索的消耗系数
	$costspr = $movehp;

	# 「飞行」技能判定：移动不消耗体力
	if($act == 'move' && !empty($clbpara['skill']) && in_array('npc_flying', $clbpara['skill']) && !(function_exists('severe_effective') && severe_effective($data,'lower')))
	{
		$actlog = "你展开双翼，飞向了目的地";
		return 'sp';
	}

	# 「解放」技能判定：探索时消耗的体力增加
	if(!empty($clbpara['skill']) && in_array('npc_wrelease', $clbpara['skill']) && !empty($clbpara['skillpara']['npc_wrelease']['active']))
	{
		$level = isset($clbpara['skillpara']['npc_wrelease']['level']) ? $clbpara['skillpara']['npc_wrelease']['level'] : 2;
		$costsp *= $level;
	}

	# 移动&探索要消耗的属性类型
	$actpoint = $horizon == 1 ? 'hp' : 'sp';
	# 代偿移动&探索要消耗的属性类型
	$subpoint = $horizon == 1 ? 'sp' : 'hp';
	if($horizon==2 && function_exists('ending_routes_enabled') && ending_routes_enabled() && erc_config('ex_reverse_cost',false)) { $actpoint='hp'; $subpoint='sp'; }

	# 受伤时消耗增加
	if($inf)
	{
		foreach($inf_move_sp as $inf_ky => $sp_down)
		{
			if(strpos($inf,$inf_ky)!==false)
			{
				$costsp+=$sp_down;
			}
		}
	}
	# 宛如疾风消耗减少
	if($club == 6) {
		$discount = $lvl>=20 ? 14 : 10+floor($lvl/5);
		$costsp -= $discount;
		$move_base -= $discount;
	}
	# 「流星」头衔效果：探索消耗体力-20%，在清水池探索消耗体力-40%
	if($act == 'search' && isset($nick) && $nick == 2) {
		$costsp = max(1, round($costsp * ($pls == 7 ? 0.6 : 0.8)));
	}
	if(function_exists('elevator_sp_cost')) $costsp=elevator_sp_cost($data,$costsp);
	if(function_exists('race_move_cost')) $costsp=race_move_cost($data,$costsp,$act);
	if(function_exists('severe_action_cost')) $costsp=severe_action_cost($data,$costsp,$act==='move');
	if(function_exists('erc_action_cost')) $costsp=erc_action_cost($data,$costsp,$act==='move');
	if(function_exists('laika_action_sp_cost')) $costsp=laika_action_sp_cost($data,$costsp,$act);
	if(function_exists('raid_action_sp_cost')) $costsp=raid_action_sp_cost($data,$costsp,$act);

	// 只抵扣本人通常支付的基础体耗，伤势、束缚等额外支出仍按原成本计算。
	$silver = $act === 'move' && !$horizon && $weather != 11 && $now >= $starttime && $now < $starttime+1500
		&& ($clbpara['tr_109'] ?? 0) < 25 && title_reward_has($data,109);
	if($silver) {
		if(function_exists('race_move_cost')) $move_base = race_move_cost($data,$move_base,$act);
		$costsp = max(0,$costsp-max(0,$move_base));
	}
	// 下肢破坏是固定体力支出，不能用视界反转、飞行或生命代偿绕过。
	if($act==='move' && function_exists('severe_effective') && severe_effective($data,'lower'))
	{
		$silver = false;
		$costsp=(int)ceil($msp*.8);
		if($sp<$costsp) { $log.='双腿受到严重损伤，需要至少八成体力才能移动。<br>'; return false; }
		$sp-=$costsp; $flag='sp';
	}
	elseif($$actpoint > $costsp || ($silver && !$costsp))
	{
		$$actpoint -= $costsp;
		$flag = $actpoint;
	}
	elseif($$subpoint > round($costsp * $costspr))
	{
		$$subpoint -= $costsp;
		$flag = $subpoint;
		// 只记录体力不足时用生命代付的部分，视界反转直接消耗生命不算。
		if($subpoint == 'hp') $burnhp = $costsp;
	}
	else
	{
		$log .= "再动下去要出人命了！<br>还是先睡会儿吧！<br>";
		return $flag;
	}

	$actlog = $flag == 'hp' ? "燃烧了<span class=\"red\">{$costsp}</span>点生命" : "消耗了<span class=\"yellow\">{$costsp}</span>点体力";
	if($silver) {
		$clbpara['tr_109'] = ($clbpara['tr_109'] ?? 0)+1;
		$actlog = '「抢先一步」免除基础体耗，'.$actlog;
	}
	return $flag;
}

# 预探索、移动阶段事件
function pre_move_search_events(&$data,$act)
{
	global $log,$inf_move_hp,$inf_move_sp,$infwords,$now,$elements_info;
	global $hpls_flag,$moveto,$hack,$areanum,$arealist,$plsinfo,$hplsinfo,$weather,$gamevars;

	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	$moved = 0;
	// 移动调用方的局部旗标不会自动传进来；传送必须从玩家当前地图组判定。
	$hpls_flag = !isset($plsinfo[$pls]) && isset($hplsinfo[$pgroup]);

	# 天气事件
	# 龙卷风
	if($weather == 11)
	{
		if($hpls_flag)
		{
			$pls = array_rand($hplsinfo[$pgroup]);
			$moveto_info = $hplsinfo[$pgroup][$pls];
		}
		else
		{
			$safepls = get_safe_plslist(0);
			$pls = $safepls[array_rand($safepls)];
			$moveto_info = $plsinfo[$pls];
		}
		$log = ($log . "龙卷风把你吹到了<span class=\"yellow\">$moveto_info</span>！<br>");
		$moved = true;
	}
	# 冰雹
	elseif($weather == 13)
	{
		$damage = round($mhp/12) + rand(0,20);
		if(function_exists('ruleset_damage_immunity_hook')) {
			$ruleset_damage = ruleset_damage_immunity_hook($data, 'weather_hail', $damage);
			if($ruleset_damage !== NULL) $damage = max(0, intval($ruleset_damage));
		}
		$hp -= $damage;
		$log .= "被<span class=\"blue\">冰雹</span>击中，生命减少了<span class=\"red\">$damage</span>点！<br>";
		if($hp <= 0 )
		{
			death('hsmove','',0,'',$data);
			return $moved;
		}
	}
	# 离子暴
	elseif($weather == 14)
	{
		$dice = rand(0,8);
		if($dice ==0 && strpos($inf,'e')===false){
			$log .= "空气中充斥着的<span class=\"linen\">狂暴电磁波</span>导致你<span class=\"yellow\">身体麻痹</span>了！<br>";
			$inf = str_replace('e','',$inf);
			$inf .= 'e';
		}elseif($dice ==1 && strpos($inf,'w')===false){
			$log .= "空气中充斥着的<span class=\"linen\">狂暴电磁波</span>导致你<span class=\"grey\">混乱</span>了！<br>";
			$inf = str_replace('w','',$inf);
			$inf .= 'w';
		}elseif($dice ==2 && (strpos($inf,'w')===false || strpos($inf,'e')===false)){
			if (strpos($inf,'w')===false)
			{
				$log .= "空气中充斥着的<span class=\"linen\">狂暴电磁波</span>导致你<span class=\"grey\">混乱</span>了！<br>";
				$inf = str_replace('w','',$inf);
				$inf .= 'w';
			}
			if (strpos($inf,'e')===false)
			{
				$log .= "空气中充斥着的<span class=\"linen\">狂暴电磁波</span>导致你<span class=\"yellow\">身体麻痹</span>了！<br>";
				$inf = str_replace('e','',$inf);
				$inf .= 'e';
			}
		}else{
			$log .= "空气中充斥着狂暴的电磁波……<br>";
		}
	}
	//辐射尘
	elseif($weather == 15)
	{
		$dice = rand(0,3);
		if($dice == 0){
			$mhpdown = rand(4,8);
			if($mhp > $mhpdown){
				$log .= "空气中弥漫着的<span class=\"green\">放射性尘埃</span>导致你的生命上限减少了<span class=\"red\">{$mhpdown}</span>点！<br>";
				$mhp -= $mhpdown;
				if($hp > $mhp){$hp = $mhp;}
			}
		}elseif ($dice==1 && strpos($inf,'p')===false){
			$log .= "空气中弥漫着的<span class=\"green\">放射性尘埃</span>导致你<span class=\"purple\">中毒</span>了！<br>";
			$inf = str_replace('p','',$inf);
			$inf .= 'p';
		}else{
			$log .= "空气中弥漫着放射性尘埃……<br>";
		}
	}
	//臭氧洞
	elseif($weather == 16)
	{
		$dice = rand(0,7);
		if($dice <= 3){
			$defdown = rand(4,8);
			if($def > $defdown){
				$log .= "高强度的<span class=\"purple\">紫外线照射</span>导致你的防御力减少了<span class=\"red\">{$defdown}</span>点！<br>";
				$def -= $defdown;
			}
		}elseif($dice <=5 && strpos($inf,'u')===false){
			$log .= "高强度的<span class=\"purple\">紫外线照射</span>导致你<span class=\"red\">烧伤</span>了！<br>";
			$inf = str_replace('u','',$inf);
			$inf .= 'u';
		}else{
			$log .= "高强度的紫外线灼烧着大地……<br>";
		}
	}

	# 「霉运」效果：移动/探索时有概率迷路到其他地图
	if(!$moved && !check_skill_unlock('inf_cursed',$data))
	{
		# 迷路概率13%
		$sk_obbs = 13;
		$sk_dice = diceroll(99);
		if($sk_dice <= $sk_obbs)
		{
			if($hpls_flag)
			{
				$pls = array_rand($hplsinfo[$pgroup]);
				$moveto_info = $hplsinfo[$pgroup][$pls];
			}
			else
			{
				$safepls = get_safe_plslist(0);
				$pls = $safepls[array_rand($safepls)];
				$moveto_info = $plsinfo[$pls];
			}
			$destination_name = $hpls_flag ? ($hplsinfo[$pgroup][$moveto] ?? $moveto_info) : ($plsinfo[$moveto] ?? $moveto_info);
			$meta_act = $act == 'move' ? "走在前往{$destination_name}的路上" : "在附近探索";
			$log .= "<span class='red'>你正哼着小曲{$meta_act}，忽然眼前一黑！<br>回过神来时，你发现自己竟然走到了<span class=\"yellow\">$moveto_info</span>！</span><br>……<br>";
			$moved = true;
		}
	}

	return $moved;
}

# 探索或移动行为会触发的事件
function move_search_events(&$data,$act)
{
	global $log,$inf_move_hp,$inf_move_sp,$infwords,$weather,$gamevars,$now,$elements_info;

	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	if(function_exists('ending_routes_enabled') && ending_routes_enabled()) {
		severe_action($data,$act==='move'); erc_action($data,$act==='move');
		if($data['hp']<=0) return;
		dissociation_growth($data);
		race_action($data,$act); sendo_action($data,$act);
	}
	extract($data,EXTR_REFS);
	if(is_array($clbpara) && strpos($inf,'p') === false) unset($clbpara['c25_poison_owner']);
	if(is_array($clbpara) && strpos($inf,'u') === false) unset($clbpara['phosphorus_burn']);

	if($act == 'move')
	{
		//移动后丢失探索视野
		lost_searchmemory('all',$data);
	}
	fcg_skills_on_action($data);
	if(function_exists('build_on_action')) build_on_action($data);
	if(function_exists('laika_on_move_search')) laika_on_move_search($data,$act);
	if(($act === 'move' || $act === 'search') && (isset($gamevars['songecho']) || isset($gamevars['worldecho']))) {
		include_once GAME_ROOT.'./include/game/song.inc.php';
		song_echo_claim($data,$pls);
	}

	# 《SETSUNA》无声余韵递减
	if (!empty($clbpara['setsuna_mute'])) {
		$clbpara['setsuna_mute'] = max(0, intval($clbpara['setsuna_mute']) - 1);
		if ($clbpara['setsuna_mute'] <= 0) {
			unset($clbpara['setsuna_mute']);
		}
	}

	# 《ローリンガール》移动翻滚加速
	if ($act == 'move' && !empty($clbpara['song_rolling'])) {
		$clbpara['song_rolling'] = intval($clbpara['song_rolling']) + 1;
		$roll = $clbpara['song_rolling'];
		$sp = min($msp, $sp + 5);
		$rg_gain = min(15, 4 + $roll);
		$att += $rg_gain;
		$def += $rg_gain;
		$rg_sks = array('wp', 'wk', 'wg', 'wc', 'wd', 'wf');
		$rg_sk = $rg_sks[array_rand($rg_sks)];
		$$rg_sk += 2;
		$log .= "<span class=\"lime\">「もう一回！」你在翻滚中获得了惯性（第<span class=\"yellow\">{$roll}</span>次翻滚），体力+5，基础攻防+<span class=\"yellow\">{$rg_gain}</span>！</span><br>";
		if ($roll % 7 == 0) {
			$exp += 20;
			if (empty($clbpara['kimi_no_ss'])) {
				$ss = min($mss, $ss + 15);
			}
			if (rand(1, 100) <= 30 && strpos($inf, 'w') === false) {
				$inf .= 'w';
				$log .= "<span class=\"yellow\">连续翻滚让你有些天旋地转（陷入混乱），但你获得了20点经验与15点歌魂！</span><br>";
			} else {
				$log .= "<span class=\"clan\">越滚越快的节奏让你获得了20点经验与15点歌魂！</span><br>";
			}
		}
	}

	# 《乗ってけ！ジャパリビート》加帕里铁道疾驰
	if ($act == 'move' && !empty($clbpara['japari_line'])) {
		global $db, $tablepre;
		$clbpara['japari_line'] = max(0, intval($clbpara['japari_line']) - 1);
		if (empty($clbpara['kimi_no_hp'])) {
			$hp = min($mhp, $hp + 50);
		}
		$sp = min($msp, $sp + 50);
		$db->query("DELETE FROM {$tablepre}maptrap WHERE pls='$pls' LIMIT 1");
		$crush_msg = $db->affected_rows() > 0 ? "，并直接碾碎了路途上的一处陷阱" : "";
		$log .= "<span class=\"lime\">【加帕里铁道】疾驰的列车恢复了你50点生命与体力{$crush_msg}（剩余<span class=\"yellow\">{$clbpara['japari_line']}</span>站）！</span><br>";
		if ($clbpara['japari_line'] <= 0) {
			unset($clbpara['japari_line']);
		}
	}

	# 《きみは帰る場所》：HP槽已废除时的探索随机充能与过载死亡判定
	if (!empty($clbpara['kimi_no_hp'])) {
		$hp = 1;
		$mhp = 1;
		$rv_max = max(1, intval(isset($clbpara['randver1']) ? $clbpara['randver1'] : 32));
		$add_charge = rand(0, $rv_max);
		$clbpara['kimi_charge'] = intval(isset($clbpara['kimi_charge']) ? $clbpara['kimi_charge'] : 0) + $add_charge;
		$limit_mss = max(1, intval(isset($clbpara['kimi_recorded_mss']) ? $clbpara['kimi_recorded_mss'] : 1));
		$log .= "<span class=\"clan\">【きみは帰る場所】归途的回响正在充能：+<span class=\"yellow\">{$add_charge}</span>（当前：<span class=\"yellow\">{$clbpara['kimi_charge']}</span> / <span class=\"yellow\">{$limit_mss}</span>）。</span><br>";
		if ($clbpara['kimi_charge'] > $limit_mss) {
			$clbpara['kimi_overloaded'] = 1;
			$log .= "<span class=\"red\">充能数值超越了昔日歌魂的界限……漫长的旅途终于抵达了终点，你回到了真正的归处。</span><br>";
			death('event', '', 0, '【きみは帰る場所】', $data);
			return;
		}
	}

	# 《Sun Is Shining》阳光圣域探索回复与净化
	if ($act == 'search' && empty($type) && !empty($gamevars['sunisshining'][$pls])) {
		$sis_extra = max(0, min(6, intval($gamevars['sunisshining'][$pls]['extra'] ?? 0)));
		$sis_rate = 0.15 + 0.05 * $sis_extra;
		$sis_min = 30 + 15 * $sis_extra;
		$hp_gain = max($sis_min, (int)round($mhp * $sis_rate));
		$sp_gain = max($sis_min, (int)round($msp * $sis_rate));
		if (empty($clbpara['kimi_no_hp'])) {
			if ($sis_extra >= 6) {
				$hp += $hp_gain;
			} elseif ($hp < $mhp) {
				$hp = min($mhp, $hp + $hp_gain);
			}
		}
		if ($sis_extra >= 6) {
			$sp += $sp_gain;
		} elseif ($sp < $msp) {
			$sp = min($msp, $sp + $sp_gain);
		}
		$sis_cleanse = '';
		if ($sis_extra >= 4) {
			if (!empty($inf)) {
				$inf = '';
				$sis_cleanse .= '，全异常状态得以净化';
			}
			if ($rp > 0) {
				$rp = max(0, $rp - 15);
				$sis_cleanse .= '，RP减轻了15点';
			}
		} elseif ($sis_extra >= 2 && !empty($inf)) {
			$inf_len = strlen($inf);
			$rm_idx = rand(0, $inf_len - 1);
			$rm_ch = $inf[$rm_idx];
			$inf = str_replace($rm_ch, '', $inf);
			$sis_cleanse .= '，身上的一处异常状态在阳光下消散了';
		}
		$over_tag = $sis_extra >= 6 ? '超量' : '';
		$log .= "<span class=\"lime\">【Sun Is Shining】温暖的阳光照耀着你，{$over_tag}恢复了<span class=\"yellow\">{$hp_gain}</span>点生命与<span class=\"yellow\">{$sp_gain}</span>点体力{$sis_cleanse}！</span><br>";
	}

	if($inf)
	{
		foreach ($inf_move_hp as $inf_ky => $o_dmg) {
			if(strpos($inf,$inf_ky)!==false)
			{
				$damage = round($mhp * $o_dmg) + rand(0,10);
				if($inf_ky==='u' && function_exists('severe_enabled') && severe_enabled()) $damage=round($damage*(1+0.25*min(5,(int)($clbpara['phosphorus_burn'] ?? 0))));
				# 「死疗」效果判定： TODO：之后要把异常状态扣血效果单独做一个函数
				if($inf_ky == 'p' && !check_skill_unlock('c8_deadheal',$data))
				{
					$sk_p = get_skillvars('c8_deadheal','exdmgr');
					$damage = min($mhp-$hp,ceil($damage*($sk_p/100)));
					$damage *= -1;
				}
				if($damage > 0 && function_exists('ruleset_damage_immunity_hook')) {
					$ruleset_damage = ruleset_damage_immunity_hook($data, 'status_'.$inf_ky, $damage);
					if($ruleset_damage !== NULL) $damage = max(0, intval($ruleset_damage));
				}
				$hp -= $damage;
				if($damage > 0) $log .= "{$infwords[$inf_ky]}减少了<span class=\"red\">$damage</span>点生命！<br>";
				elseif($damage < 0) $log .= "{$infwords[$inf_ky]}恢复了<span class=\"lime\">".abs($damage)."</span>点生命！<br>";
				if($hp <= 0 ){
					if($inf_ky === 'p' && !empty($clbpara['c25_poison_owner'])) {
						include_once GAME_ROOT.'./include/game/club25.items.php';
						$poison_owner = (int)$clbpara['c25_poison_owner'];
						$poison_data = fetch_playerdata_by_pid($poison_owner);
						if($poison_data) $poison_data['final_damage'] = $damage;
						club25_item_kill($data,$poison_owner,'毒物','pmove',$poison_data);
						if($poison_data && $poison_owner !== (int)$pid) player_save($poison_data);
					} else death($inf_ky.'move','',0,'',$data);
					return;
				}
			}
		}
	}

	# club21的移动烧血放在这里，对吗？
	if((!check_skill_unlock('c21_stormedge',$data)) && (get_skillpara('c21_discovery','count',$data['clbpara']) < 7)) {
		$burn_rate = get_skillvars('c21_stormedge','burn_rate');
		$consume_rate = get_skillvars('c21_stormedge','consume_rate');
		$gain_rate = get_skillvars('c21_stormedge','gain_rate');
		$sk = 'c21_stormedge';
		$ms = get_skillpara($sk,'ms',$data['clbpara']) + 1;
		$sp_down = round($msp * ($burn_rate * $ms - $consume_rate * sqrt($clbpara['consumpt']))/100);
		if ($sp <= $sp_down) $sp_down = max($sp - 1, 0);
		elseif ($sp_down < 0) $sp_down = 0;
		$sp = $sp - $sp_down;
		$msp = $msp + round($gain_rate * $sp_down);
		$log .= "因为体内<span class=\"glitchb\">数据风暴</span>肆虐减少了<span class=\"red\">$sp_down</span>点体力！<br>";
		if($act == 'move')
		{
			$damage = round($mhp * ($burn_rate * $ms - $consume_rate * sqrt($clbpara['consumpt']))/100);
			if ($hp <= $damage) $damage = $hp - 1;
			elseif ($damage <= 0) $damage = 1;
			$hp = $hp - $damage;
			$mhp = $mhp + round($gain_rate * $damage);
			$log .= "因为体内<span class=\"glitchb\">数据风暴</span>肆虐减少了<span class=\"red\">$damage</span>点生命！<br>";
		}
		set_skillpara($sk,'ms',$ms,$data['clbpara']);
		return;
	}

	# 光玉雨天气效果判定：
	if($weather == 18)
	{
		# 雨停了
		if($now > $gamevars['wth18etime'])
		{
			unset($gamevars['wth18stime']);
			unset($gamevars['wth18etime']);
			unset($gamevars['wth18pid']);
			$weather = 1;
			save_gameinfo();
			addnews($now, 'wth18end');
			if(!empty($clbpara['event_bgmbook'])) unset($clbpara['event_bgmbook']);
		}
		# 雨势
		else
		{
			if(empty($clbpara['event_bgmbook'])) $clbpara['event_bgmbook'] = Array('wth18');
			$wthlastime = $now - $gamevars['wth18stime'];
			# 雨势在前7分钟递增，后3分钟递减
			$wthlastime = $wthlastime <= 420 ? $wthlastime : 600 - $wthlastime;
			$wthpow = min(7,max(1,round($wthlastime / 60)));
			$hp_up = diceroll($wthpow) * diceroll($wthpow);
			$sp_up = diceroll($wthpow) * diceroll($wthpow);
			if($hp_up || $sp_up)
			{
				$log .= "<span class='minirainbow'>不知从哪飘来的光球落在了你的肩上……</span><br>超量恢复了";
				if($hp_up)
				{
					$hp += $hp_up;
					$log .= "<span class='minirainbow'>{$hp_up}</span>点生命！";
				}
				if($sp_up)
				{
					$hp += $sp_up;
					$log .= "<span class='minirainbow'>{$sp_up}</span>点体力！";
				}
				$log .= "<br>";
			}
		}
	}

	# 「理财」效果判定：
	if(!check_skill_unlock('c11_stock',$data))
	{
		$sk = 'c11_stock';
		$sk_mst = get_skillvars($sk,'mst');
		$ms = get_skillpara($sk,'ms',$data['clbpara']) + 1;
		# 赚钱！
		if($ms >= $sk_mst)
		{
			$sk_var = get_skillvars($sk,'earn');
			$earn = min(max(ceil($money*$sk_var/100),get_skillvars($sk,'minmoney')),get_skillvars($sk,'maxmoney'));
			$money += $earn;
			$log .= "<span class='yellow'>「理财」使你赚到了{$earn}元！</span><br>";
			$ms = 0;
		}
		set_skillpara($sk,'ms',$ms,$data['clbpara']);
	}
	# 「佣兵」效果判定：召唤过佣兵的情况下，每行动一次+1计数
	if(!empty(get_skillpara('c11_merc','id',$clbpara)))
	{
		include_once GAME_ROOT.'./include/game/revclubskills_extra.func.php';
		$sk = 'c11_merc';
		# 检查是否有需要付工资的佣兵
		$mids = get_skillpara($sk,'id',$clbpara);
		foreach($mids as $mkey => $mid)
		{
			$mdata = fetch_playerdata_by_pid($mid);
			skill_merc_paid($sk,$mkey,$mdata);
			# 每次探索/移动时都重新检查佣兵是否可协战
			$clbpara['skillpara'][$sk]['cancover'][$mkey] = $mdata['pls'] == $pls ? 1 : 0;
			# 移动到其他地图时，佣兵丢失追击焦点
			if(!empty($mdata['clbpara']['mercchase']) && $act == 'move') $mdata['clbpara']['mercchase'] = 0;
			player_save($mdata);
		}
	}

	# 「沃土」效果判定：
	if(!check_skill_unlock('c20_fertile',$data))
	{
		$sk = 'c20_fertile';
		$sk_lvl = get_skilllvl($sk,$data);
		$sk_mst = get_skillvars($sk,'mst',$sk_lvl);
		$ms = get_skillpara($sk,'ms',$data['clbpara']) + 1;
		# 赚钱！
		if($ms >= $sk_mst)
		{
			$temp_enums = 0; $temp_ekey = 0;
			foreach($elements_info as $key => $info)
			{
				if(!empty($data['element'.$key]))
				{
					if(empty($temp_enums) || $data['element'.$key] < $temp_enums)
					{
						$temp_enums = $data['element'.$key];
						$temp_ekey = $key;
					}
				}
			}
			if($temp_enums)
			{
				$sk_var = get_skillvars($sk,'minemsgain',$sk_lvl);
				$add_ev = $temp_enums * (1 + ($sk_var/100));
				$data['element'.$temp_ekey] = $add_ev;
				$ms = 0;
				$log .= "<span class='yellow'>你的口袋里冒出了新的元素！</span><br>";
			}
		}
		set_skillpara($sk,'ms',$ms,$data['clbpara']);
	}

	# 「决战」效果判定
	if(!check_skill_unlock('buff_duel',$data))
	{
		$sk_var = get_skillvars('buff_duel','wploss');
		if($data['wp'] >= $sk_var) $data['wp'] -= $sk_var;
	}

	return;
}

// 仅在本次探索落空时返回 false。没遇到人和对方成功隐藏同样处理。
function discover($schmode = 0,&$data=NULL,$catstep=false)
{
	//global $pdata;
	//global $art,$pls,$now,$log,$mode,$command,$cmd,$event_obbs,$weather,$pls,$club,$pose,$tactic,$inf,$item_obbs,$enemy_obbs,$trap_min_obbs,$trap_max_obbs,$bid,$db,$tablepre,$gamestate,$corpseprotect,$action,$skills,$rp,$aidata;
	//global $clbpara,$gamecfg;

	global $now,$log,$mode,$command,$cmd;
	global $db,$tablepre,$gamestate,$aidata,$pls_bgm,$weather;
	global $event_obbs,$item_obbs,$enemy_obbs,$trap_min_obbs,$trap_max_obbs,$corpse_obbs,$corpseprotect;

	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	# 判定移动、探索、事件后的BGM变化
	if(array_key_exists($pls,$pls_bgm))
	{
		$clbpara['pls_bgmbook'] = $pls_bgm[$pls];
	}
	else
	{
		if(isset($clbpara['pls_bgmbook']))
			unset($clbpara['pls_bgmbook']);
	}

	include_once GAME_ROOT. './include/game/aievent.func.php';//AI事件
	$aidata = false;//用于判断天然呆AI（冴冴这样的）是否已经来到你身后并且很生气
	if(!$catstep && empty($GLOBALS['gamevars']['sunisshining'][$pls])) aievent(ai93_enabled() ? ai93_cfg('event_rate') : 20,$data);//猫步与阳光圣域保护本次行动不招来AI追击
	if(is_array($aidata))
	{
		//触发了AI追击事件
		$edata = $aidata;
		goto battle_flag;
	}

	$event_dice = rand(0,99);
	if($data['pass'] == 'bot') $event_obbs = -1;
	if(($event_dice < $event_obbs)||(($art!="Untainted Glory")&&($pls==34)&&($gamestate != 50))){
		//echo "进入事件判定<br>";
		include_once GAME_ROOT.'./include/game/event.func.php';
		$event_hp_before = $hp;
		$event_flag = event();
		$event_damage = max(0, intval($event_hp_before) - intval($hp));
		if($event_damage>0 && function_exists('severe_negative_damage')) $hp=$event_hp_before-severe_negative_damage($data,$event_damage);
		if($event_damage > 0 && function_exists('ruleset_damage_immunity_hook')) {
			$ruleset_damage = ruleset_damage_immunity_hook($data, 'event', $event_damage);
			if($ruleset_damage !== NULL) {
				$hp = max(0, min(intval($mhp), intval($event_hp_before) - max(0, intval($ruleset_damage))));
			}
		}
		//触发了事件，中止探索推进
		if($event_flag)
		{
			$mode = 'command';
			return;
		}
	}

	$trap_dice=diceroll(99);
	// 计算陷阱“发现率”
	if(!$catstep && $trap_dice < $trap_max_obbs)
	{
		//echo "进入踩陷阱判定<br>";
		$trapresult = $db->query("SELECT * FROM {$tablepre}maptrap WHERE pls = '$pls' ORDER BY itmk DESC");
		$traprows = array();
		while($traprow = $db->fetch_array($trapresult)) $traprows[] = $traprow;
		$fstrp = club25_pick_trap($data,$traprows,$trap_dice,$trap_max_obbs);
		if($fstrp)
		{
			$tid = $fstrp['tid'];
			$db->query("DELETE FROM {$tablepre}maptrap WHERE tid='$tid'");
			$recover = $fstrp['itmk'] === 'TO' && $fstrp['itms'] > 0 && (string)$fstrp['itmsk'] === (string)$pid
				&& ($clbpara['tr_84'] ?? 0) < 2 && title_reward_has($data,84);
			if($recover && !$db->affected_rows()) {
				$log .= '陷阱已经被拆除了。<br>';
				$mode = 'command';
				return false;
			}
			$itm0=$fstrp['itm'];
			$itmk0=$fstrp['itmk'];
			$itme0=$fstrp['itme'];
			$itms0=$fstrp['itms'];
			$itmsk0=$fstrp['itmsk'];
			$itmpara0 = $fstrp['itmpara'];
			if($recover) {
				$clbpara['tr_84'] = ($clbpara['tr_84'] ?? 0)+1;
				$itmk0 = 'TN';
				$itmsk0 = '';
				$mode = 'itemfind';
				$log .= "「自己人」你安全拆回了自己布置的陷阱<span class=\"yellow\">{$itm0}</span>。<br>";
				return;
			}
			itemfind($data);
			return;
		}
	}
	$mode_dice = rand(0,99);
	if($mode_dice < $schmode)
	{
		global $fog,$gamestate;

		if($club == 24) {
			$c24_places = implode(',',club24_places($data));
			$c24_places = $c24_places === '' ? '-1' : $c24_places;
			$c24_group = (int)$pgroup;
			$result = $db->query("SELECT * FROM {$tablepre}players WHERE pid!='$pid' AND pgroup=$c24_group AND (pls='$pls' OR (type>0 AND hp>0 AND pls IN ($c24_places)))");
		} else $result = $db->query("SELECT * FROM {$tablepre}players WHERE pls='$pls' AND pid!='$pid'");
		if(!$db->num_rows($result)){
			$log .= '<span class="yellow">周围一个人都没有。</span><br>';
			if(CURSCRIPT == 'botservice') echo "noenemy=1\n";
			$mode = 'command';
			return false;
		}

		$enemynum = $db->num_rows($result);
		$enemyarray = range(0, $enemynum - 1);
		shuffle($enemyarray);

		//移除了重复调用discover()的设定，尝试用一种正常一点的办法确保敌人/尸体发现率符合基础设定值，不然现在的尸体确实太难摸了。
		//现在触发遇敌事件只会返回三种结果：1、发现尸体；2、发现敌人、3、敌人隐藏起来；所以实际的尸体发现率=$enemyrate*$corpse_obbs
		$meetman_flag = 0;
		foreach($enemyarray as $enum)
		{
			$db->data_seek($result, $enum);
			$edata = $db->fetch_array($result);
			if(function_exists('ruleset_encounter_allowed_hook') && !ruleset_encounter_allowed_hook($data,$edata)) continue;
			$eid = $edata['pid'];
			# 使用fetch_playerdata_by_pid重新获取敌人数据，以应用各种在载入玩家数据时进行的判定
			$edata = fetch_playerdata_by_pid($eid);
			if(function_exists('ending_routes_encounter_allowed') && !ending_routes_encounter_allowed($data,$edata)) continue;

			# 不管是活人还是死人，都只会在处于相同视界的情况下遭遇
			# 死斗模式无视视界限制
			if(($horizon == $edata['horizon'] && ($gamestate < 50 || (int)$pgroup===3)) || (!$edata['type'] && $gamestate >= 50) || club24_remote_npc($data,$edata))
			{
				if($edata['hp'] <= 0)
				{
					# RuleSet额外战利品需要先于连斗尸体过滤判定。
					# RuleSet extra loot must be checked before combo-stage corpse filtering.
					$ruleset_extra_loot = function_exists('ruleset_corpse_has_extra_loot')
						&& ruleset_corpse_has_extra_loot($edata,$data);
					//直接略过无效尸体
					if($gamestate>=40 && !$ruleset_extra_loot) continue;
					$ret = $ruleset_extra_loot ? true : false;
					# 略过无效尸体的条件是……全身装备/道具存在耐久不为0的部分
					# 但是空手和内衣又属于特例……这两个部位就只能判断效果不为0了
					foreach(array('wepe','wep2e','money','arhs','arbe','aras','arfs','arts','itms1','itms2','itms3','itms4','itms5','itms6') as $chkval)
					{
						if($edata[$chkval])
						{
							$ret = true;
							break;
						}
					}
					if(!$ret) continue;
					//计算尸体发现率
					$corpse_dice = rand(0,99);
					if(function_exists('raid_skill_corpse_dice_bonus')) $corpse_dice += raid_skill_corpse_dice_bonus($data);
					//击杀女主后，对女主尸体发现率大幅提升
					if($edata['type'] == 14 && isset($data['clbpara']['achvars']['kill_n14'])) $corpse_dice = 100;
					if($corpse_dice > $corpse_obbs)
					{
						$meetman_flag = 1;
						break;
					}
				}
				else
				{
					if($catstep) continue;
					if(!empty($GLOBALS['gamevars']['sunisshining'][$pls]) && !empty($edata['type'])) {
						if(function_exists('raid_is_container') && raid_is_container($edata)) {
							// 静态RAID容器保留在阳光圣域内，不因探索驱散
						} else {
							include_once GAME_ROOT.'./include/game/song.inc.php';
							$sis_dest = song_sis_non_sanctuary_places($pls);
							if($sis_dest) {
								$edata['pls'] = $sis_dest[array_rand($sis_dest)];
								$edata['bid'] = 0;
								$edata['action'] = '';
								player_save($edata);
								if(function_exists('raid_handle_boss_dispersed') && function_exists('raid_is_boss') && raid_is_boss($edata)) {
									raid_handle_boss_dispersed($edata, $pls);
								}
							}
							continue;
						}
					}
					# 略过决斗者
					if ((!$edata['type'])&&($artk=='XX')&&(($edata['artk']!='XX')||($edata['art']!=$name))&&($gamestate<50)) continue;
					if (($artk!='XX')&&($edata['artk']=='XX')&&($gamestate<50)) continue;
					# 暂时直接略过盟友单位
					if(!empty($edata['clbpara']['mate']) && in_array($pid,$edata['clbpara']['mate'])) continue;

					# 枫火歌者遇到自己配下的种火时的特殊处理
					if($club == 22 && $edata['type'] == 92) {
						// 确保 NPC 的 clbpara 是数组格式
						if(!is_array($edata['clbpara'])) {
							$edata['clbpara'] = get_clbpara($edata['clbpara']);
						}
						// 检查是否为自己配下的种火
						if(!empty($edata['clbpara']['owner']) && $edata['clbpara']['owner'] == $pid) {
							$log .= "<span class='yellow'>你遇到了自己配下的种火「{$edata['name']}」。</span><br>";
							$log .= "<span class='lime'>「{$edata['name']}」友好地看着你，你们没有发生冲突。</span><br>";
							continue; // 跳过战斗，继续寻找其他敌人
						}
					}

					# 「量心」技能效果判定（不会遭遇HP为1的敌人）：
					if(!check_skill_unlock('c19_dispel',$data) && !empty(get_skillpara('c19_dispel','active',$clbpara)) && $edata['hp'] == 1) continue;

					# 计算活人发现率
					$hide_r = \revbattle\calc_hide_rate($data,$edata);
					$enemy_dice = diceroll(99);
					# 把find_r杀了，现在技能都是用躲避率去判断的了，躲避率为负就等于发现率增幅了
					$meetman_flag = $enemy_dice < ($enemy_obbs - $hide_r) ? 1 : -1;
					break;
				}
			}
		}
		if($meetman_flag>0)
		{
			if($edata['hp'] > 0)
			{
				title_search_meet($data,$edata);
				//if(isset($edata['clbpara'])) $edata['clbpara']=get_clbpara($edata['clbpara']);
				//发现队友
				if($teamID&&(!$fog)&&($gamestate<40)&&($teamID == $edata['teamID']))
				{
					$bid = $edata['pid'];
					$action = 'team';
					findteam($edata);
					return;
				}
				//发现中立NPC或友军 TODO：把这里条件判断挪到一个函数里
				elseif(isset($edata['clbpara']['post']) && $edata['clbpara']['post'] == $pid)
				{
					$bid = $edata['pid'];
					$action = 'neut';
					\revbattle\findneut($edata,1);
					return;
				}
				//发现敌人
				else
				{
					battle_flag:
					//计算玩家对敌人的先攻概率
					$active_r = \revbattle\calc_active_rate($data,$edata);
					$bid = $edata['pid'];
					$force_player_initiative = function_exists('ruleset_force_player_initiative_hook')
						? ruleset_force_player_initiative_hook($edata,$data) : NULL;
					$active_dice = $force_player_initiative ? -1 : diceroll(99);
					//先制
					if(empty($edata['ai_first_strike']) && $active_dice < $active_r)
					{
						$action = 'enemy'; $bid = $edata['pid'];
						if($data['pass'] != 'bot')
						{

							\revbattle\findenemy_rev($edata);
						}
						else
						{
							echo "进入战斗！<br>";
							\revcombat\rev_combat_prepare($data,$edata,1,'',0);
						}
						return;
					}
					//挨打
					else
					{
						if($data['pass'] != 'bot')
						{

							\revcombat\rev_combat_prepare($edata,$data,0);
						}
						else
						{
							\revcombat\rev_combat_prepare($edata,$data,0,'',0);
						}
						return;
					}
				}
			}
			else
			{
				$action = 'corpse'; $bid = $edata['pid'];
				findcorpse($edata);
				return;
			}
		}
		elseif($meetman_flag < 0)
		{
			$log .= '似乎有人隐藏着……<br>';
		}
		else
		{
			if($horizon == 1) $log .= '<span class="yellow">周围没有同处于灵子视界中的对象。</span><br>';
			else $log .= '<span class="yellow">周围一个人都没有。</span><br>';
		}
		$mode = 'command';
		return false;
	}
	else
	{
		//echo "进入道具判定<br>";
		//$find_r = get_find_r($weather,$pls,$pose,$tactic,$club,$inf);
		$find_obbs = $item_obbs;
		if(function_exists('elevator_find_rate')) $find_obbs=elevator_find_rate($data,$find_obbs);
		if(function_exists('build_find_rate')) $find_obbs=build_find_rate($data,$find_obbs);
		if(function_exists('raid_skill_find_rate')) $find_obbs=raid_skill_find_rate($data,$find_obbs);
		$item_dice = rand(0,99);
		if($item_dice < $find_obbs)
		{
			$flag = focus_item($data);
			if(!$flag)
			{
				$log .= '<span class="yellow">周围找不到任何物品。</span><br>';
				$mode = 'command';
				return false;
			}
		}
		else
		{
			$log .= "但是什么都没有发现。<br>";
			$mode = 'command';
			return false;
		}
	}
	$mode = 'command';
	return;

}

function focus_item(&$data=NULL,$id=NULL,$any_pls=false)
{
	global $db,$tablepre,$log;
	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	if(isset($id))
	{
		$where_pls = $any_pls ? '' : "pls = '$pls' AND ";
		$result = $db->query("SELECT * FROM {$tablepre}mapitem WHERE {$where_pls}iid = '$id'");
		if(!$db->num_rows($result))
		{
			// 这是特性
			$log .= "但是你想找的东西已经不见了！<br>";
			return 0;
		}
		$mi=$db->fetch_array($result);
	}
	else
	{
		if($club == 24) {
			$c24_places = implode(',',club24_places($data));
			$c24_places = $c24_places === '' ? '-1' : $c24_places;
			$result = $db->query("SELECT * FROM {$tablepre}mapitem WHERE pls IN ($c24_places) AND itms <> '0'");
		} else $result = $db->query("SELECT * FROM {$tablepre}mapitem WHERE pls = '$pls'");
		$itemnum = $db->num_rows($result);
		if($itemnum <= 0) return 0;
		$mi = null;
		include_once GAME_ROOT.'./include/game/song.inc.php';
		if(song_sis_panel_visible($data) && rand(1,100) <= 35) {
			$slip_rows = Array();
			for($si=0;$si<$itemnum;$si++) {
				$db->data_seek($result,$si);
				$cand = $db->fetch_array($result);
				if(!empty($cand['itms']) && strpos((string)$cand['itmk'],'Y') === 0 && song_sis_can_use_slip($cand['itm'],$clbpara)) {
					$slip_rows[] = $cand;
				}
			}
			if($slip_rows) {
				$mi = $slip_rows[array_rand($slip_rows)];
				$log .= '<span class="yellow">金色阳光的指引让你在角落里注意到了一张纸条！</span><br>';
			}
		}
		if(!$mi && function_exists('race_is') && race_is($data,3)) $mi=race_dragon_pick_item($result,$itemnum);
		if(!$mi) {
			$itemno = rand(0,$itemnum-1);
			$db->data_seek($result,$itemno);
			$mi=$db->fetch_array($result);
		}
	}
	if(($data['pass'] ?? '') === 'bot' && function_exists('raid_get_part_id_from_item') && raid_get_part_id_from_item($mi) !== '') {
		return 0;
	}
	$itm0=$mi['itm'];
	unset($clbpara['c24_pickup']);
	$clbpara['raid_ground_find'] = 1;
	$itmk0=$mi['itmk'];
	$itme0=$mi['itme'];
	$itms0=$mi['itms'];
	$itmsk0=$mi['itmsk'];
	$itmpara0=$mi['itmpara'];
	$iid=$mi['iid'];
	$db->query("DELETE FROM {$tablepre}mapitem WHERE iid='$iid'");
	if($itms0)
	{
		if($data['pass'] == 'bot')
		{
			itemget($data);
			return 1;
		}
		else
		{
			itemfind($data);
			return 1;
		}
	}
	else
	{
		$log .= "但是什么都没有发现。可能是因为道具有天然呆属性。<br>";
	}
	return;
}



?>
