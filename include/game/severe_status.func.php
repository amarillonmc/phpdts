<?php
if(!defined('IN_GAME')) exit('Access Denied');

function severe_enabled()
{
	return function_exists('ending_routes_enabled') ? ending_routes_enabled() : (!empty($GLOBALS['ending_routes_v2']) && !empty($GLOBALS['club_skills']));
}

function severe_para($data)
{
	return isset($data['clbpara']) ? get_clbpara($data['clbpara']) : array();
}

function severe_has($data,$key)
{
	if(!severe_enabled()) return false;
	$p = severe_para($data);
	return !empty($p['severe_inf'][$key]);
}

function severe_curse($data,$key)
{
	if(!severe_enabled()) return false;
	$p = severe_para($data);
	return !empty($p['curses'][$key]);
}

function severe_apply(&$data,$key)
{
	global $log;
	if(!severe_enabled()) return false;
	$race = (int)($data['race'] ?? 0);
	if($key == 'head' && in_array($race,array(2,5),true)) return false;
	if(in_array($key,array('upper','lower'),true) && $race == 4) return false;
	$data['clbpara'] = severe_para($data);
	$was_set = !empty($data['clbpara']['severe_inf'][$key]);
	unset($data['clbpara']['severe_rest_elapsed']);
	if($key == 'head') {
		// 只登记致死原因，交给原有复活链；不能把永久生命上限写成零。
		$data['clbpara']['severe_head'] = 1;
		$data['gg_flag'] = 61;
		if(empty($data['type'])) $log .= '<span class="red">【致命重创：头部破坏】视野瞬间被猩红吞没，颅部遭到了毁灭性打击！</span><br>';
		return true;
	}
	$data['clbpara']['severe_inf'][$key] = 1;
	if(!$was_set && empty($data['type'])) {
		if($key === 'bleeding') {
			// 现实中内出血难以凭普通感官察觉，仅精通生理暗伤的黑衣组织能立刻洞悉。
			if((int)($data['club'] ?? 0) === 8) {
				$log .= '<span class="red">【黑衣直觉·内出血】脏腑深处传来细微却危险的渗血温热——你敏锐地察觉自己陷入了内出血，每次行动都会蚕食生命上限！</span><br>';
			}
		} else {
			$inf_tips = array(
				'upper' => '<span class="red">【恶性重创：上肢破坏】剧痛顺着肩臂炸开，双臂骨骼重创，未装备义肢前将无法使用消耗道具！</span><br>',
				'lower' => '<span class="red">【恶性重创：下肢破坏】膝踝发出不堪重负的脆响，双腿重创，未装备义肢前移动将耗费至少八成体力！</span><br>',
				'rupture' => '<span class="red">【恶性重创：脏器破裂】胸腹如遭重锤击穿，行动体力消耗翻倍且普通治疗效果大幅衰减！</span><br>',
				'frenzy' => '<span class="red">【恶性状态：狂热】滚烫的血气冲垮了理智，攻防攀升的同时你已无法咽下常规回复补给！</span><br>',
				'nightmare' => '<span class="purple">【恶性状态：噩梦】粘稠的魇影糊住了感知边界，你暂时无法切换视界！</span><br>',
			);
			if(isset($inf_tips[$key])) $log .= $inf_tips[$key];
		}
	}
	return true;
}

function severe_apply_curse(&$data,$key)
{
	global $log;
	if(!severe_enabled()) return;
	$data['clbpara'] = severe_para($data);
	$was_set = !empty($data['clbpara']['curses'][$key]);
	unset($data['clbpara']['severe_rest_elapsed']);
	$data['clbpara']['curses'][$key] = 1;
	if(!$was_set && empty($data['type'])) {
		$curse_tips = array(
			'darkness' => '黑暗诅咒笼罩了视野，周遭景物变得晦暗不明。',
			'confusion' => '迷惑诅咒扰乱了方向感，出招的准星开始漂移。',
			'weakness' => '虚弱诅咒缠上了肌骨，挥出的力道像陷进了泥沼。',
			'revenge' => '怨毒的复仇诅咒烙在身上——谁取走性命，谁就要付出代价。',
			'betrayal' => '背德诅咒潜入心脉，蓄积的反噬正等待爆发的一刻。',
			'legbreak' => '断腿诅咒如影随形，恶意正瞄准击倒者的双足。',
			'beast' => '野兽诅咒撕开了克制，嗜血的躁动在血管里冲撞！',
			'trouble' => '麻烦诅咒粘上了衣角，每一步行动都在招惹额外的报应。',
			'illluck' => '运灭诅咒拨偏了气数，命中、输出与疗伤都在向坏处滑落。',
		);
		if(isset($curse_tips[$key])) $log .= '<span class="purple">【诅咒附着】'.$curse_tips[$key].'</span><br>';
	}
	if($key == 'beast') severe_apply($data,'frenzy');
}

function severe_effective($data,$key)
{
	if(!severe_has($data,$key)) return false;
	if($key == 'lower') {
		if(!empty($data['arfs']) && strpos($data['arf'] ?? '','义肢') !== false) return false;
		foreach(array('arf','ara') as $slot) {
			if(!empty($data[$slot.'s'])) {
				$spara = get_itmpara($data[$slot.'para'] ?? '');
				if(!empty($spara['IgnoreLowerBreak'])) return false;
			}
		}
	}
	if($key == 'upper') {
		if(!empty($data['arbs']) && strpos($data['arb'] ?? '','义肢') !== false) return false;
		foreach(array('ara','arf') as $slot) {
			if(!empty($data[$slot.'s'])) {
				$spara = get_itmpara($data[$slot.'para'] ?? '');
				if(!empty($spara['IgnoreUpperBreak'])) return false;
			}
		}
	}
	return true;
}

function severe_cure(&$data,$keys)
{
	$data['clbpara'] = severe_para($data);
	$cured = false;
	foreach((array)$keys as $key) {
		if($key == 'frenzy' && severe_curse($data,'beast')) continue;
		if(!empty($data['clbpara']['severe_inf'][$key])) $cured = true;
		if($key == 'bleeding' && !empty($data['clbpara']['bleeding_mhp'])) {
			$data['mhp'] += $data['clbpara']['bleeding_mhp'];
			unset($data['clbpara']['bleeding_mhp']);
		}
		unset($data['clbpara']['severe_inf'][$key]);
	}
	return $cured;
}

function severe_cleanse(&$data)
{
	if(!severe_enabled()) return false;
	$data['clbpara'] = severe_para($data);
	$had_curse = !empty($data['clbpara']['curses']);
	unset($data['clbpara']['curses'],$data['clbpara']['illluck']);
	$keys = array('bleeding','rupture','frenzy');
	if((int)($data['club'] ?? 0) == 8) $keys = array_merge($keys,array('upper','lower'));
	return severe_cure($data,$keys) || $had_curse;
}

function severe_rest(&$data,$elapsed)
{
	if(!severe_enabled()) return;
	$data['clbpara']=severe_para($data);
	$data['clbpara']['severe_rest_elapsed']=min(3600,($data['clbpara']['severe_rest_elapsed'] ?? 0)+max(0,$elapsed));
	severe_cure($data,array('frenzy'));
	$needed=((int)($data['club'] ?? 0) == 8 ? 60 : 180);
	if(function_exists('talent_rest_required')) $needed=talent_rest_required($data,$needed);
	else $needed*=max(.5,1-(float)($data['clbpara']['talent_bonus']['rest_time'] ?? 0)/100);
	if($data['clbpara']['severe_rest_elapsed'] >= $needed) {
		if(severe_cleanse($data) && empty($data['type'])) {
			$GLOBALS['log'] .= '<span class="lime">经过充分的静养调息，缠身的恶咒与深层暗伤终于平复消退了。</span><br>';
		}
	}
}

function severe_can_horizon($data)
{
	return !severe_has($data,'nightmare');
}

function severe_can_use_item($data,$itmk,$itm='')
{
	global $log;
	if(!severe_enabled()) return true;
	$equip = preg_match('/^(W|D|A)/',$itmk);
	if(severe_effective($data,'upper') && !$equip) {
		$log .= '双臂受到严重损伤，暂时无法使用道具；仍可以穿戴装备。<br>';
		return false;
	}
	if(severe_has($data,'frenzy') && preg_match('/^H[HSB]/',$itmk) && strpos($itm,'镇静') === false) {
		$log .= '狂热让你无法服用回复补给。<br>';
		return false;
	}
	return true;
}

function severe_heal_ratio($data)
{
	if(!severe_enabled()) return 1;
	$p = severe_para($data);
	$r = severe_has($data,'rupture') ? 0.35 : 1;
	if(!empty($p['hydraulic_mark']) || ($p['coagulate_until'] ?? 0) > ($GLOBALS['now'] ?? 0)) $r *= .5;
	if(severe_curse($data,'illluck')) $r *= $p['illluck'] ?? .75;
	return $r;
}

// 校验与实际行动分开：无效指令和刷新不得造成出血或累积报应。
function severe_can_move($data)
{
	global $log;
	if(severe_effective($data,'lower') && $data['sp'] < ceil($data['msp']*.8)) {
		$log .= '双腿受到严重损伤，需要至少八成体力才能移动。<br>';
		return false;
	}
	return true;
}

function severe_action_cost($data,$cost,$is_move=false)
{
	if(!severe_enabled()) return $cost;
	if(severe_has($data,'rupture')) $cost *= 2;
	if($is_move && severe_effective($data,'lower')) $cost = max($cost,ceil($data['msp']*.8));
	return (int)ceil($cost);
}

function severe_action(&$data,$is_move=false)
{
	if(!severe_enabled()) return;
	$data['clbpara'] = severe_para($data);
	unset($data['clbpara']['severe_rest_elapsed']);
	if(severe_has($data,'bleeding')) {
		$lost = (int)($data['clbpara']['bleeding_mhp'] ?? 0);
		$base = $data['mhp']+$lost;
		$reduce = min(max(0,(int)floor($base*.5)-$lost),(int)ceil($base*rand(1,3)/100));
		$data['mhp'] = max(1,$data['mhp']-$reduce);
		$data['clbpara']['bleeding_mhp'] = $lost+$reduce;
		$hp_loss = (int)ceil($base*rand(3,6)/100);
		$data['hp'] = max(1,min($data['mhp'],$data['hp']-$hp_loss));
		if(empty($data['type']) && (int)($data['club'] ?? 0) === 8 && ($reduce > 0 || $hp_loss > 0)) {
			$GLOBALS['log'] .= '<span class="red">【黑衣直觉】内出血仍在体内暗自渗流，本次行动折损了 '.($reduce > 0 ? "{$reduce} 点生命上限与 " : '')."部分气血。</span><br>";
		}
	}
	if(severe_curse($data,'trouble')) $data['rp'] += 2;
	if(severe_curse($data,'illluck')) $data['clbpara']['illluck'] = rand(60,90)/100;
	if(($data['clbpara']['rook_lock_until'] ?? 0) <= ($GLOBALS['now'] ?? 0)) {
		$data['inf'] = str_replace('l','',$data['inf'] ?? '');
		unset($data['clbpara']['rook_lock_until']);
	}
}

function severe_negative_damage(&$data,$damage)
{
	if(!severe_enabled()) return $damage;
	$data['clbpara'] = severe_para($data);
	$stacks = (int)($data['clbpara']['betrayal_stacks'] ?? 0);
	if($damage > 0 && $stacks > 0) {
		$damage = (int)ceil($damage*(1+.2*min(10,$stacks)));
		unset($data['clbpara']['betrayal_stacks']);
	}
	return $damage;
}

function severe_revival(&$data)
{
	global $log;
	$data['clbpara'] = severe_para($data);
	if(!empty($data['clbpara']['severe_head'])) {
		unset($data['clbpara']['severe_head'],$data['gg_flag']);
		$log .= '<span class="lime">致命的头部损伤被复苏的力量修复，你重新看见了眼前的世界。</span><br>';
	}
}

function severe_visible_status($data)
{
	if(!severe_enabled()) return array();
	$out = array();
	foreach(array('lower'=>'下肢破坏','upper'=>'上肢破坏','frenzy'=>'狂热','nightmare'=>'噩梦') as $k=>$v) if(severe_has($data,$k)) $out[]=$v;
	foreach(array('darkness'=>'黑暗','confusion'=>'迷惑','weakness'=>'虚弱','revenge'=>'复仇','betrayal'=>'背德','legbreak'=>'断腿','beast'=>'野兽','trouble'=>'麻烦','illluck'=>'运灭') as $k=>$v) if(severe_curse($data,$k)) $out[]=$v.'诅咒';
	return $out;
}
