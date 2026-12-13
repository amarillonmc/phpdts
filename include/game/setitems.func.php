<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 只认穿在对应部位的原名装备。背包、同名补给和副武器不参与。
function set_item_counts($pa,$parts)
{
	$counts = Array();
	foreach($parts as $slot => $names)
	{
		if(empty($pa[$slot.'s']) || empty($pa[$slot]) || !isset($names[$pa[$slot]])) continue;
		$sid = $names[$pa[$slot]];
		$counts[$sid] = ($counts[$sid] ?? 0) + 1;
	}
	return $counts;
}

function equipped_set_skills($pa,$counts,$info)
{
	// 种火在旧规则集也有独立的套装表。
	$fire = Array('fs2'=>'fireseed1','fs3'=>'fireseed2','fs4'=>'fireseed3','fs5'=>'fireseed4');
	$skills = Array();
	foreach($counts as $sid => $count)
	{
		if(empty($info[$sid])) continue;
		if($sid == 'nurse' && !empty($pa['arbs']) && ($pa['arb'] ?? '') === '白衣'
			&& !empty($pa['arhs']) && ($pa['arh'] ?? '') === '护士帽') $skills['set_bandage'] = $sid;
		$sk = $info[$sid]['skill'] ?? $fire[$sid] ?? '';
		if($sk && $count >= $info[$sid]['active'][1]) $skills[$sk] = $sid;
	}
	return $skills;
}

// 主动技支付代价和战斗触发时按当前实物复核，不能只信已存的件数。
function set_skill_equipped($pa,$skill)
{
	global $cskills;
	if(empty($cskills[$skill])) return false;
	include config('setitems',1);
	$skills = equipped_set_skills($pa,set_item_counts($pa,$set_items),$set_items_info);
	return isset($skills[$skill]);
}

function process_set_item_effects(&$pa,$notify=false)
{
	global $log,$cskills;
	include config('setitems',1);
	if(!is_array($pa['clbpara'] ?? NULL)) $pa['clbpara'] = get_clbpara($pa['clbpara'] ?? '');
	$old = $pa['clbpara']['setitems'] ?? Array();
	$counts = set_item_counts($pa,$set_items);
	if($counts || $old) $pa['clbpara']['setitems'] = $counts;
	// 只在主动穿上新部件时提示，读档、损耗和同套换武器不刷屏。
	if($notify) foreach($counts as $sid => $count)
	{
		$info = $set_items_info[$sid];
		$total = $info['active'][1];
		if($total > 1 && $count >= $total && ($old[$sid] ?? 0) < $total
			&& function_exists('daily_bingo_event')) daily_bingo_event($pa,713);
		if($count <= ($old[$sid] ?? 0) || $count >= $total) continue;
		$slots = Array('wep'=>'武器','arb'=>'身体','arh'=>'头部','ara'=>'腕部','arf'=>'足部','art'=>'饰品');
		$missing = Array();
		foreach($set_items as $slot => $names)
		{
			$choices = array_keys($names,$sid,true);
			if(!$choices || (!empty($pa[$slot.'s']) && in_array($pa[$slot] ?? '',$choices,true))) continue;
			$missing[] = $slots[$slot].'「'.implode('／',$choices).'」';
		}
		$log .= '<span class="yellow">「'.$info['name'].'」'.$count.'/'.$total.'</span>，还缺'.implode('、',$missing).'。<br>';
		if($count == 1 && isset($info['skill'],$cskills[$info['skill']])) {
			$skill = $cskills[$info['skill']];
			if($sid === 'nurse') $log .= '「撕布条」'.$cskills['set_bandage']['desc'].'<br>';
			$log .= '集齐获得「'.$skill['name'].'」。'.$skill['desc'].'<br>';
		}
	}
	$skills = equipped_set_skills($pa,$counts,$set_items_info);
	foreach($pa['clbpara']['skill'] ?? Array() as $sk)
	{
		if(isset($skills[$sk])) continue;
		// 只收回曾经穿齐的种火，保留 NPC 自带的种火技能。
		if(strpos($sk,'set_') !== 0)
		{
			if(!preg_match('/^fireseed([1-4])$/',$sk,$m) || ($old['fs'.($m[1]+1)] ?? 0) < 4) continue;
		}
		lostclubskill($sk,$pa['clbpara']);
		unset($pa['skill_'.$sk]);
		if($notify && isset($cskills[$sk])) $log .= '失去了套装技能「'.$cskills[$sk]['name'].'」。<br>';
	}
	foreach($skills as $sk => $sid)
	{
		if(getclubskill($sk,$pa['clbpara']) && $notify) {
			$label = $set_items_info[$sid]['active'][1] == 1 ? '单件技能' : '套装技能';
			$log .= '<span class="yellow">「'.$set_items_info[$sid]['name'].'」获得'.$label.'「'.$cskills[$sk]['name'].'」！</span><br>';
		}
	}
}
