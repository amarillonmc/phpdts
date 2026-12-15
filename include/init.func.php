<?php

if(!defined('IN_GAME')) {
	exit('Access Denied');
}

function large_avatar_path($icon)
{
	if(!preg_match('/\.(gif|png|jpe?g)$/i', $icon, $match)) return '';
	$stem = substr($icon, 0, -strlen($match[0]));
	if(preg_match('~^(?:\./)?img/avatar_kh/~', $stem)) $stem = preg_replace('/_fk$/', '', $stem);
	// 旧的 128 号大图是多帧 GIF，静态模式使用对应的单帧 PNG。
	if($stem === 'img/n_128' || $stem === './img/n_128') return is_file(GAME_ROOT.$stem.'a.png') ? $stem.'a.png' : '';
	foreach(array('a', '_a') as $suffix) {
		$portrait = $stem.$suffix.$match[0];
		if(is_file(GAME_ROOT.$portrait)) return $portrait;
	}
	return '';
}

function avatar_image_path($gd, $icon, $type=0)
{
	global $current_ruleset_config;
	if (!empty($current_ruleset_config['avatar_config']['use_ruleset_avatars'])) {
		$avatar_type = $type > 0 ? 'npc' : ($gd == 'f' ? 'female' : 'male');
		$path = get_configured_avatar_path($current_ruleset_config, $avatar_type, $icon);
		if ($path && is_file(GAME_ROOT.$path)) return $path;
	}
	if (is_file(GAME_ROOT.'img/'.$icon)) return 'img/'.$icon;
	$path = 'img/'.($type > 0 ? 'n' : $gd).'_'.$icon.'.gif';
	return is_file(GAME_ROOT.$path) ? $path : 'img/question.gif';
}

function init_icon_states(&$pa,$pd,$ismeet=0)
{
	global $sexinfo,$typeinfo,$fog,$current_ruleset_config;
	# 「天眼」技能判定
	if(!check_skill_unlock('c6_godeyes',$pd)) $ismeet = 1;
	//雾天显示？？？
	if($fog && !$ismeet)
	{
		$pa['typeinfo'] = '？？？';
		$pa['sNoinfo'] = '';
		$question = !empty($current_ruleset_config['avatar_config']['special_avatars']['question'])
			? get_configured_avatar_path($current_ruleset_config, 'special', 'question') : '';
		$pa['iconImg'] = $question && is_file(GAME_ROOT.$question) ? $question : 'img/question.gif';
		$pa['iconImgB'] = '';
		return;
	}
	//更新编号情报
	$pa['sNoinfo'] = "(".$sexinfo[$pa['gd']].$pa['sNo']."号)";
	$pa['typeinfo'] = $typeinfo[$pa['type']];
	
	$pa['iconImg'] = avatar_image_path($pa['gd'], $pa['icon'], $pa['type']);
	$pa['iconImgB'] = large_avatar_path($pa['iconImg']);
}

function init_single_hp_states($pa)
{
	global $hpinfo;
	if($pa['hp'] <= 0)
	{
		$hpstate = "<span class=\"red\">$hpinfo[3]</span>";
	}
	else
	{
		if($pa['hp'] < $pa['mhp']*0.2) 
		{
			$hpstate = "<span class=\"red\">$hpinfo[2]</span>";
		} 
		elseif($pa['hp'] < $pa['mhp']*0.5) 
		{
			$hpstate = "<span class=\"yellow\">$hpinfo[1]</span>";
		} 
		else 
		{
			$hpstate = "<span class=\"clan\">$hpinfo[0]</span>";
		}
	}
	return $hpstate;
}

function init_hp_states(&$pa,$pd,$ismeet=0)
{
	global $fog,$hpinfo,$spinfo,$rageinfo;
	# 「护盾」数值显示
	if(!check_skill_unlock('buff_shield',$pa))
	{
		$pa['shield_info'] = "<span class=\"blueseed\" tooltip2=\"【护盾】：可抵消等同于护盾值的伤害。护盾值只在抵消属性伤害时消耗，抵消电击伤害时双倍消耗。护盾存在时不会受到反噬伤害或陷入异常状态。\">(".get_skillpara('buff_shield','svar',$pa['clbpara']).")</span>";
	}
	# 「天眼」技能判定
	if(!check_skill_unlock('c6_godeyes',$pd))
	{
		$pa['hpstate'] = $pa['hp'].' / '.$pa['mhp'];
		$pa['spstate'] = $pa['sp'].' / '.$pa['msp'];
		$pa['ragestate'] = $pa['rage'];
		return;
	}
	if($fog && !$ismeet)
	{
		$pa['hpstate'] = '？？？';
		$pa['spstate'] = '？？？';
		$pa['ragestate'] = '？？？';
		return;
	}
	if($pa['hp'] <= 0)
	{
		$pa['hpstate'] = "<span class=\"red\">$hpinfo[3]</span>";
		$pa['spstate'] = "<span class=\"red\">$spinfo[3]</span>";
		$pa['ragestate'] = "<span class=\"red\">$rageinfo[3]</span>";
	}
	else
	{
		/*if($pa['hp'] < $pa['mhp']*0.2) 
		{
			$pa['hpstate'] = "<span class=\"red\">$hpinfo[2]</span>";
		} 
		elseif($pa['hp'] < $pa['mhp']*0.5) 
		{
			$pa['hpstate'] = "<span class=\"yellow\">$hpinfo[1]</span>";
		} 
		else 
		{
			$pa['hpstate'] = "<span class=\"clan\">$hpinfo[0]</span>";
		}*/

		$pa['hpstate'] = init_single_hp_states($pa);

		if($pa['sp'] < $pa['msp']*0.2) 
		{
			$pa['spstate'] = $spinfo[2];
		} 
		elseif($pa['sp'] < $pa['msp']*0.5) 
		{
			$pa['spstate'] = $spinfo[1];
		} 
		else 
		{
			$pa['spstate'] = $spinfo[0];
		}

		if($pa['rage'] >= 100) 
		{
			$pa['ragestate'] = "<span class=\"red\">$rageinfo[2]</span>";
		} 
		elseif($pa['rage'] >= 30) 
		{
			$pa['ragestate'] = "<span class=\"yellow\">$rageinfo[1]</span>";
		} 
		else 
		{
			$pa['ragestate'] = $rageinfo[0];
		}
	}
}

function init_wep_states(&$pa,$pd,$ismeet=0)
{
	global $wepeinfo,$fog;
	# 「天眼」技能判定
	if(!check_skill_unlock('c6_godeyes',$pd))
	{
		$pa['wepestate'] = $pa['wepe'];
		$pa['wep_words'] = parse_nameinfo_desc($pa['wep'],$pa['horizon']);
		$pa['wepk_words'] = parse_kinfo_desc($pa['wepk'],$pa['wepsk']);
		return;
	}
	if($fog && !$ismeet)
	{
		$pa['wepestate'] = '？？？';
		$pa['wep_words'] = '？？？';
		$pa['wepk_words'] = '？？？';
		return;
	}
	if($pa['wepe'] >= 400)
	{
		$pa['wepestate'] = $wepeinfo[3];
	}
	elseif($pa['wepe'] >= 200)
	{
		$pa['wepestate'] = $wepeinfo[2];
	}
	elseif($pa['wepe'] >= 60)
	{
		$pa['wepestate'] = $wepeinfo[1];
	}
	else 
	{
		$pa['wepestate'] = $wepeinfo[0];
	}

	//更新武器名、武器类别情报
	$pa['wep_words'] = parse_nameinfo_desc($pa['wep'],$pa['horizon']);
	$pa['wepk_words'] = parse_kinfo_desc($pa['wepk'],$pa['wepsk']);
}

function init_inf_states(&$pa,$pd,$ismeet=0)
{
	global $infinfo,$poseinfo,$tacinfo,$fog,$posetips,$tactips;;
	# 「天眼」技能判定
	if(!check_skill_unlock('c6_godeyes',$pd)) $ismeet = 1;
	if($fog && !$ismeet)
	{
		$pa['nameinfo'] = '？？？';
		$pa['lvlinfo'] = '？？？';
		$pa['poseinfo'] = '？？？';
		$pa['tacinfo'] = '？？？';
		$pa['infdata'] = '？？？';
		return;
	}
	$pa['nameinfo'] = $pa['name'];
	if(in_array((int)($pa['nick'] ?? 0),array(9111,9112,9113,9344,9384,9385,9403,9407,9408),true)) $pa['nameinfo']='<span class="fcg-title fcg-title-'.(int)$pa['nick'].'">'.htmlspecialchars($pa['name'],ENT_QUOTES,'UTF-8').'</span>';
	$pa['lvlinfo'] = 'Lv. '.$pa['lvl'];
	$pa['poseinfo'] = "<span tooltip=\"{$posetips[$pa['pose']]}\">".$poseinfo[$pa['pose']]."</span>";
	$pa['tacinfo'] = "<span tooltip=\"{$tactips[$pa['tactic']]}\">".$tacinfo[$pa['tactic']]."</span>";
	//更新受伤状态
	if($pa['inf']) 
	{
		$pa['infdata'] = '';
		foreach ($infinfo as $inf_ky => $inf_nm) 
		{
			if(strpos($pa['inf'],$inf_ky) !== false) $pa['infdata'] .= $inf_nm;	
		}
	}
	else 
	{
		$pa['infdata'] = '无';
	}
	if(function_exists('severe_visible_status')) {
		$severe=severe_visible_status($pa);
		if($severe) $pa['infdata']=($pa['infdata']=='无' ? '' : $pa['infdata'].' ').implode('、',$severe);
	}
	if(strpos($pa['inf'] ?? '','l')!==false) $pa['infdata'].=' 锁缚';
}

function init_friedship_states($pa,$sk,$mid)
{
	if(isset($pa['clbpara']['skillpara'][$sk]['coverp'][$mid]))
	{
		$fs = $pa['clbpara']['skillpara'][$sk]['coverp'][$mid];
		if($fs > 80)
		{
			$desc = "<span class='gold'>(崇拜)</span>";
		}
		elseif($fs > 65)
		{
			$desc = "<span class='redseed'>(尊敬)</span>";
		}
		elseif($fs > 50)
		{
			$desc = "<span class='lime'>(友善)</span>";
		}
		elseif($fs > 35)
		{
			$desc = "<span class='clan'>(友好)</span>";
		}
		elseif($fs > 20)
		{
			$desc = "<span>(普通)</span>";
		}
		else
		{
			$desc = "<span class='grey'>(冷淡)</span>";
		}
		return $desc;
	}
}


?>
