<?php

namespace revcombat
{
	if(!defined('IN_GAME')) {
		exit('Access Denied');
	}

	include_once GAME_ROOT.'./include/game/itemmain.func.php';
	include_once GAME_ROOT.'./include/game/revcombat.calc.php';
	include_once GAME_ROOT.'./include/game/revattr.func.php';
	include_once GAME_ROOT.'./include/game/revattr.calc.php';
	include_once GAME_ROOT.'./include/game/revattr_extra.func.php';
	include_once GAME_ROOT.'./include/game/quest.func.php';

	function can_use_set_attack($pa,$sk)
	{
		return in_array($sk,Array('set_card','set_xhl'),true) && $pa['hp'] > 0
			&& \set_skill_equipped($pa,$sk) && !check_skill_unlock($sk,$pa) && !check_skill_cost($sk,$pa);
	}

	# 两套借用武器的攻击都走普通命中、伤害和熟练结算。临时武器不进背包，也不消耗真武器。
	function attack_with_set(&$pa,&$pd,$active,$weapon=NULL)
	{
		global $log;
		if(!$weapon) {
			if(!isset($pa['skill_set_fan']) || !\set_skill_equipped($pa,'set_fan')) return rev_attack($pa,$pd,$active);
			$original = $pa['wep'];
			unset($pa['hitrate_times']);
			$damage = rev_attack($pa,$pd,$active);
			// 未能出手、命中但伤害归零，都不算落空。
			if($damage || ($pa['hitrate_times'] ?? NULL) !== 0 || !empty($pa['c24_self_damage']) || !empty($pa['c25_net_settled'])) return $damage;
			$weapon = $original === '幻之刃' ? Array('幻之使魔','WD',80,40,'d') : Array('幻之刃','WK',80,40,'');
			$log .= "<span class=\"yellow\">「假如」……假如当时{$pa['nm']}拿的是{$weapon[0]}呢？</span><br>";
		}

		// 角色的装备栏可能与全局变量互相引用，逐项按值保留。击杀判定仍需本次的武器名和系别。
		foreach(Array('wep','wepk','wepe','weps','wepsk','weppara') as $key) $real[$key] = $pa[$key];
		$pa['set_strike'] = Array($pa['wep_name'],$pa['wep_kind'],$pa['wep_range'],$pa['wep_skill'],isset($pa['is_wpg']));
		$skill = $pa['bskill'] ?? '';
		if($skill) {
			$used = $pa['bskill_'.$skill] ?? NULL;
			unset($pa['bskill_'.$skill],$pa['bskilllog'],$pa['bskilllog2']);
		}
		list($pa['wep'],$pa['wepk'],$pa['wepe'],$pa['weps'],$pa['wepsk']) = $weapon;
		$pa['weppara'] = Array();
		$pa['wep_name'] = $pa['wep'];
		\revattr\get_wep_kind($pa);
		$pa['wep_range'] = \revattr\get_wep_range($pa);
		$pa['wep_skill'] = \revattr\get_wep_skill($pa);
		unset($pd['armor_hurt'],$pd['inf_hurt'],$pd['phy_def_flag'],$pd['ex_def_flag'],$pa['charge_flag'],$pa['pierce_flag'],$pa['ex_pierce_flag']);
		$damage = rev_attack($pa,$pd,$active);
		foreach($real as $key=>$value) $pa[$key] = $value;
		if(isset($used)) $pa['bskill_'.$skill] = $used;
		return $damage;
	}

	function finish_set_strike(&$pa)
	{
		list($pa['wep_name'],$pa['wep_kind'],$pa['wep_range'],$pa['wep_skill'],$was_wpg) = $pa['set_strike'];
		if($was_wpg) $pa['is_wpg'] = 1;
		else unset($pa['is_wpg']);
		unset($pa['set_strike']);
	}

	# 在护盾吸收后按实际伤害结算。实验装甲只有一点耐久，挨打前就要确定是否齐套。
	function weapon_damage_result(&$pa,&$pd,$active,&$damage,$proto)
	{
		global $log,$now,$def_kind,$itemspkinfo;
		$damage = \binglai_absorb($pd,$damage);
		if(($pd['gg_flag'] ?? 0)==61 && $damage<$pd['hp']) unset($pd['gg_flag'],$pd['clbpara']['severe_head']);
		$before = $pd['hp'];
		$pd['hp'] = max(0,$pd['hp']-$damage);
		if($damage < 0 && !empty($pa['tr_chaos_heal'])) $pa['clbpara']['tr_50'] = 1;
		unset($pa['tr_chaos_heal']);
		if($proto && $pd['hp'] <= 0 && $damage > 0 && empty($pd['gg_flag']) && empty($pd['sp_death_flag']) && empty($pd['clbpara']['kimi_overloaded']) && $pa['type'] != 15) {
			$log .= '<span class="red">【警告】机体损伤超过设计极限！</span><br>';
			foreach(Array('H','A','F','B') as $part) $log .= "实验装甲{$part}……应答消失。<br>";
			$log .= '原型武器……脱落。<br>实验饰品A……紧急脱出程序启动。<br><span class="lime">试验结束。驾驶员生还。</span><br>';
			if(!$pd['type']) $pd['logsave'] = ($pd['logsave'] ?? '').'试作一号机全毁。你紧急脱出，保住了最后1点生命。<br>';
			$pd['hp'] = 1;
			foreach(Array('arh','ara','arf','arb','wep','art') as $slot) destory_single_equip($pd,$slot);
			reload_set_items($pd);
			unset($pa['coveratk_flag'],$pd['coveratk_flag']);
			addnews($now,'set_proto',$pd['name']);
			return 0;
		}
		if($damage > 0 && $pd['hp'] > 0 && isset($pd['paper_attack_kind']) && \set_skill_equipped($pd,'set_paper')) {
			$choice = $def_kind[$pd['paper_attack_kind']] ?? '';
			if($choice && $choice !== get_skillpara('set_paper','choice',$pd['clbpara'])) {
				set_skillpara('set_paper','choice',$choice,$pd['clbpara']);
				$log .= "{$pd['nm']}在纸铠甲上工工整整地写下了「{$itemspkinfo[$choice]}」两个字。获得了<span class=\"yellow\">{$itemspkinfo[$choice]}</span>属性。<br>";
				if(!$pd['type']) $pd['logsave'] = ($pd['logsave'] ?? '')."你在纸铠甲上写下了「{$itemspkinfo[$choice]}」。<br>";
			}
		}
		unset($pd['paper_attack_kind']);
		$result = rev_combat_result($pa,$pd,$active,$damage > 0);
		// 脉冲等技能在扣血后的 attack_result_events 里才追加异常。
		\title_reward_half_hp($pd,$before);
		unset($pa['tr_weapon_kind']);
		return $result;
	}

	function settle_overrainbow_damage(&$attacker,&$defender,$def_active)
	{
		global $now;
		if(empty($attacker['overrainbow_damage'])) return 1;
		$reflect = (int)$attacker['overrainbow_damage'];
		unset($attacker['overrainbow_damage']);
		if($reflect <= 0 || $attacker['hp'] <= 0) return $attacker['hp'] <= 0 ? 0 : 1;
		$before = $attacker['hp'];
		$attacker['hp'] = max(0,$attacker['hp']-$reflect);
		checkdmg($defender['name'],$attacker['name'],$reflect);
		if($attacker['hp'] <= 0) {
			$attacker['gg_flag'] = 50;
			if(!isset($defender['final_damage'])) $defender['final_damage'] = $reflect;
			$result = rev_combat_result($defender,$attacker,$def_active,false);
			unset($attacker['gg_flag']);
			\title_reward_half_hp($attacker,$before);
			return $result;
		}
		\title_reward_half_hp($attacker,$before);
		if(function_exists('severe_enabled') && \severe_enabled() && (int)($attacker['type'] ?? 0) === 19 && ($attacker['name'] ?? '') === '红暮') {
			$places = \get_safe_plslist();
			$places = array_values(array_diff($places,array($attacker['pls'])));
			if($places) {
				$attacker['pls'] = $places[array_rand($places)];
				$attacker['erc_retreat'] = 1;
				\addnews($now,'hongmu_retreat',$attacker['name'],$attacker['pls']);
				return 0;
			}
		}
		return 1;
	}

	# 初始化双方的攻击相关参数：
	# 依以下次序判定：
	# 1.防守方防守方式、防守方被动技能参数、武器射程、攻击熟练度、武器名； 
	# 2.进攻方攻击方式、进攻方主动技能参数、进攻方被动技能参数、武器射程、攻击熟练度、武器名；
	function get_attr_wepbase(&$pa,&$pd,$active,$wep_kind='')
	{
		# 初始化pd攻击方式参数
		\revattr\get_wep_kind($pd); 
		$pd['wep_range'] = \revattr\get_wep_range($pd);
		$pd['wep_name'] = $pd['wep'];

		# 初始化pa攻击方式参数
		\revattr\get_wep_kind($pa,$wep_kind,$pd['wep_range']); 
		\revattr\get_attr_bskills($pa,$pd,$active);
		$pa['wep_range'] = \revattr\get_wep_range($pa);
		$pa['wep_name'] = $pa['wep'];

		# 初始化pa、pd被动技能相关参数
		\revattr\get_attr_passive_skills($pd,$pa,$active);
		\revattr\get_attr_passive_skills($pa,$pd,$active);

		# 初始化pa、pd熟练度相关参数
		$pd['wep_skill'] = \revattr\get_wep_skill($pd);
		$pa['wep_skill'] = \revattr\get_wep_skill($pa);
		if(isset($pa['bskill_c25_net'])) {
			// 拨动现场机关按近距动作应对，不借手中远射武器规避反击。
			$pa['wep_kind'] = 'D';
			$pa['wep_range'] = 1;
			$pa['wep_skill'] = $pa['wd'];
			$pa['wep_name'] = '现场的机关';
		}
	}

	# 正式进入rev_combat战斗状态后，在判定伤害、反击流程前的事件执行阶段；
	# 即无论是否反击都只会触发1次的事件，返回值小于0时会直接中断战斗；
	function combat_prepare_events(&$pa,&$pd,$active)
	{
		# 百命猫 初始化事件： 每次初始化战斗时都会提升等级与怒气
		if (($pa['type'] == 89 && $pa['name']=='是TSEROF啦！') || ($pd['type'] == 89 && $pd['name']=='是TSEROF啦！'))
		{ 
			\revattr\attr_extra_89_100lifecat($pa,$pd,$active);
		}

		# 笼中鸟 初始化事件：喂养成功会跳过战斗
		if($pa['type'] == 89 && $pa['name'] =='笼中鸟')
		{
			$flag = \revattr\attr_extra_89_cagedbird($pa,$pd,$active);
			if($flag < 0) return $flag;
		}
		elseif($pd['type'] == 89 && $pd['name'] =='笼中鸟')
		{
			$flag = \revattr\attr_extra_89_cagedbird($pd,$pa,$active);
			if($flag < 0) return $flag;
		}

		# NPC换装判定：
		if($pa['type']) npc_changewep_rev($pa,$pd,$active);
					
		# 检查成就503
		if(!empty($pa['arbs']) && $pa['arb'] == '【智代专用熊装】') \revattr\attr_ach53_check($pa,$pd,$active);
		if(!empty($pd['arbs']) && $pd['arb'] == '【智代专用熊装】') \revattr\attr_ach53_check($pd,$pa,$active);

		# QUEST战斗前事件 / QUEST combat prepare events
		$quest_flag = \quest_combat_prepare_events($pa,$pd,$active);
		if($quest_flag < 0) return $quest_flag;

		return 1;
	}

	# 进入rev_combat战斗状态后，在判定伤害、反击流程前的喊话事件
	function combat_prepare_logs(&$pa,&$pd,$active)
	{
		global $log,$now;
		if(!empty($pa['message']))
		{
			$log.="<span class=\"lime\">{$pa['nm']}向{$pd['nm']}喊道：「{$pa['message']}」！</span><br>";
			if (!$pd['type']) 
			{
				$w_log = "<span class=\"lime\">{$pa['name']}对你大喊：「{$pa['message']}」！</span><br>";
				logsave ($pd['pid'],$now,$w_log,'c');
			}
		}
		if($active)
		{
			if(isset($pa['is_chase']))
			{
				$log .= "{$pa['nm']}再度向<span class=\"red\">{$pd['nm']}</span>发起攻击！<br>";
			}
			elseif(isset($pa['is_dfight']))
			{
				$log .= "{$pa['nm']}抓住机会抢先向<span class=\"red\">{$pd['nm']}</span>发起攻击！<br>";
			}
			elseif(isset($pa['is_coveratk']))
			{
				$log .= "<span class='yellow'>正当你们打的难解难分之际，{$pa['nm']}抓住机会，向<span class=\"red\">{$pd['nm']}</span>发起突袭！</span><br>";
			}
			else 
			{
				$log .= "{$pa['nm']}向<span class=\"red\">{$pd['nm']}</span>发起攻击！<br>";
			}
		}
		else
		{
			if(isset($pa['is_chase']))
			{
				$log .= "<span class=\"red\">{$pa['nm']}</span>再度向{$pd['nm']}袭来！<br>";
			}
			elseif(isset($pa['is_dfight']))
			{
				$log .= "但是<span class=\"red\">{$pa['nm']}</span>抢先对{$pd['nm']}发起攻击！<br>";
			}
			elseif(isset($pa['is_coveratk']))
			{
				$log .= "<span class='yellow'>正当你们打的难解难分之际，{$pa['nm']}抓住机会，向<span class=\"red\">{$pd['nm']}</span>发起突袭！</span><br>";
			}
			else
			{
				$log .= "<span class=\"red\">{$pa['nm']}</span>突然向{$pd['nm']}袭来！<br>";
			}
		}

		# NPC喊话判定
		if(!empty($pa['change_wep_log'])) { $log .= $pa['change_wep_log']; unset($pa['change_wep_log']); }
		if($pa['type']) $log .= npc_chat_rev ($pa,$pd,'attack');

		return;
	}

	# 单次打击结束后（即执行完rev_attack()，执行rev_combat_result()过程中检测到敌人未死亡时）需要判定的事件
	function attack_result_events(&$pa,&$pd,$active)
	{
		global $now,$log,$infinfo,$exdmginf,$plsinfo;

		# 真蓝凝防守事件：
		if($pd['type'] == 19 && $pd['name'] == '蓝凝')
		{
			\revattr\attr_extra_19_azure($pa,$pd,$active);
		}

		# 「灭气」技能效果
		if(isset($pa['skill_c1_burnsp']))
		{
			$pd['sp'] = max($pd['sp']-round($pa['final_damage']*2/3),1);
			//$log .= "<span class='yellow'>「灭气」使{$pd['nm']}的体力降低了！</span><br>";
		}

		# 「猛击」眩晕效果
		if(isset($pa['skill_c1_crit']))
		{
			$sk_lvl = get_skilllvl('c1_crit',$pa);
			$sk_lst = get_skillvars('c1_crit','stuntime',$sk_lvl);
			$flag = \revattr\get_skillinf_rev($pd,'inf_dizzy',$sk_lst);
			if($flag)
			{
				if(!$pd['type'] && $pd['nm']!='你') $pd['logsave'] .= "凶猛的一击直接将你打晕了过去！<br>";
				elseif(!$pa['type'] && $pa['nm']!='你') $pa['logsave'] .= "你凶猛的一击直接将<span class=\"yellow\">{$pd['name']}</span>打晕了过去！<br>";
			}
		}

		# 「磁暴」效果判定
		if(isset($pa['bskill_c7_electric']))
		{
			if(strpos($pd['inf'],'e')!==false)
			{
				$flag = \revattr\get_skillinf_rev($pd,'inf_dizzy',get_skillvars('c7_electric','lasttimes'));
				if($flag)
				{
					$log .= "<span class='yellow'>由于已经处于麻痹状态，狂暴的电流直接将{$pd['nm']}电晕了！</span><br>";
					if(!$pd['type'] && $pd['nm']!='你') $pd['logsave'] .= "狂暴的电流直接将你电晕！<br>";
					elseif(!$pa['type'] && $pa['nm']!='你') $pa['logsave'] .= "狂暴的电流直接将<span class=\"yellow\">{$pd['name']}</span>电晕！<br>";
				}
			}
			else 
			{
				$infr = get_skillvars('c7_electric','infr');
				$dice = diceroll(99);
				if($dice < $infr)
				{
					$flag = \revattr\get_inf_rev($pd,'e');
					$log .= "<span class='yellow'>「磁暴」使{$pd['nm']}{$exdmginf['e']}了！</span><br>";
				}
				else
				{
					$log .= "<span class='yellow'>{$pd['nm']}没有受到「磁暴」影响！</span><br>";
				}
			}
		}

		# 「脉冲」效果判定
		if(isset($pa['bskill_c7_emp']) && $pa['bskill_c7_emp'] > 1)
		{
			if(strpos($pd['inf'],'e')!==false)
			{
				$flag = \revattr\get_skillinf_rev($pd,'inf_dizzy',get_skillvars('c7_electric','lasttimes'));
				if($flag)
				{
					$log .= "<span class='yellow'>由于已经处于麻痹状态，狂暴的能量脉冲直接把{$pd['nm']}冲晕了过去！</span><br>";
					if(!$pd['type'] && $pd['nm']!='你') $pd['logsave'] .= "狂暴的能量脉冲把你冲晕了过去！<br>";
					elseif(!$pa['type'] && $pa['nm']!='你') $pa['logsave'] .= "狂暴的能量脉冲把<span class=\"yellow\">{$pd['name']}</span>冲晕了过去！<br>";
				}
			}
			else 
			{
				$flag = \revattr\get_inf_rev($pd,'e');
				$log .= "<span class='yellow'>「脉冲」使{$pd['nm']}{$exdmginf['e']}了！</span><br>";
			}
		}

		# 「渗透」效果判定
		if(isset($pa['skill_c8_infilt']))
		{
			$sk_lvl = get_skilllvl('c8_infilt',$pa);
			$infr = get_skillvars('c8_infilt','infr',$sk_lvl);
			$dice = diceroll(99);
			if($dice < $infr)
			{
				$flag = \revattr\get_inf_rev($pd,'p');
				include_once GAME_ROOT.'./include/game/itemmain.func.php';
				check_item_edit_event($pa,$pd,'c8_infilt');
				if($flag) $log .= "<span class='yellow'>「渗透」使{$pd['nm']}{$exdmginf['p']}了！</span><br>";
				else $log .= "<span class='yellow'>{$pd['nm']}没有受到「渗透」影响……大概吧？</span><br>";
			}
			else
			{
				$log .= "<span class='yellow'>{$pd['nm']}没有受到「渗透」影响！</span><br>";
			}
		}
		
		# 「延咒」效果判定
		if(isset($pa['skill_tl_cursetouch']))
		{
			$curse_obbs = get_skillvars('tl_cursetouch','curse_obbs');
			$curserate = get_skillvars('tl_cursetouch','curserate');
			$dice = diceroll(99);
			if (in_array('V',$pa['ex_keys'])) $curse_obbs *= $curserate;
			if($dice < $curse_obbs)
			{
				include_once GAME_ROOT.'./include/game/itemmain.func.php';
				$flag = check_item_edit_event($pa,$pd,'tl_cursetouch');
				if($flag) $log .= "<span class='yellow'>「延咒」使{$pd['nm']}受到了诅咒！</span><br>";
			}
		}

		# 「问心」强迫喊话判定
		\vanity_confess_hit($pa,$pd,$active);
	
		# 「妙手」效果判定
		if (isset($pa['bskill_tl_pickpocket']))
		{
			$picklimit = get_skillvars('tl_pickpocket','picklimit');
			//这叫earn合适吗？
			$earn = round($pd['money'] * rand(0, $picklimit) / 100);
			if ($earn == 0) $log .= "<span class='yellow'>{$pa['nm']}没有从{$pd['nm']}身上获得金钱！</span><br>";
			else
			{
				$pd['money'] -= $earn;
				$pa['money'] += $earn;				
				$log .= "<span class='yellow'>你从{$pd['nm']}身上获得了{$earn}元金钱！</span><br>";
				if(!$pd['type'] && $pd['nm']!='你') $pd['logsave'] .= "你被窃走了{$earn}元金钱！<br>";
				elseif(!$pa['type'] && $pa['nm']!='你') $pa['logsave'] .= "你从{$pd['name']}身上获得了{$earn}元金钱！<br>";
			}
		}
		
		# 「冰心」效果判定
		if (isset($pd['skill_c9_iceheart']) && !empty($pd['inf']))
		{
			$purify = get_skillvars('c9_iceheart','purify');
			# 获取当前异常队列
			$now_inf = str_split($pd['inf']);
			# 计算最多可净化异常数
			$purify = min($purify,count($now_inf));
			for($p=0;$p<$purify;$p++)
			{
				$heal_inf = $now_inf[$p];
				$flag = \revattr\heal_inf_rev($pd,$heal_inf);
				if($flag)
				{
					$log .= "<span class='yellow'>{$pd['nm']}敛神聚气，从{$exdmginf[$heal_inf]}中恢复了！</span><br>";
					$pd['rage'] = min(255,$pd['rage']+get_skillvars('c9_iceheart','ragegain'));
				}
			}
		}

		# 「天佑」技能判定
		if(isset($pd['skill_c6_godbless']) && empty($pd['skill_buff_godbless']) && !empty($pa['final_damage']))
		{
			$actmhp = get_skillvars('c6_godbless','actmhp');
			if($pa['final_damage'] >= $pd['mhp']*($actmhp/100) && $pd['hp'] > 0)
			{
				getclubskill('buff_godbless',$pd['clbpara']);
				$log .= "<span class=\"yellow\">{$pd['nm']}的技能「天佑」被触发，暂时进入了无敌状态！</span><br>";
			}
		}

		# 「火花」技能判定：触发后不会再触发协战流程
		if(isset($pa['askill_c20_sparkle']))
		{
			$sk = 'c20_sparkle';
			$dice = diceroll(99);
			$obbs = get_skillvars($sk,'tpr');
			if($dice < $obbs)
			{
				$pa['askill_c20_sparkle'] = 2;
				$plslist = \erc_teleport_places($pd);
				$sp_pls = $plslist[array_rand($plslist)];
				$sp_name = \erc_place_name($pd,$sp_pls);
				# 切换地图
				$pd['pls'] = $sp_pls;
				$pd['tp_by_sparkle'] = $sp_pls;
				# NPC敌人扣血，玩家在被送到新地图后强制探索一次
				if($pd['type'])
				{
					$pd['hp'] -= min($pd['hp']-1,rand(1,$sp_pls * 10));
				}
				else 
				{
					$pd['action'] = 'tpmove';
					$pd['logsave'] .= "<span class=\"grey\">{$pa['name']}点燃火花，将你传送到了{$sp_name}！</span><br>";
				}
				$log .= "<span class=\"yellow\">你点燃火花，将{$pd['nm']}送到了{$sp_name}！祝他好运吧……</span><br>";
				addnews($now,'sparklemove',$pa['name'],$pd['name'],$sp_name);
				return;
			}
		}

		# 「协战」判定
		# 拥有佣兵的情况下，主动攻击敌人/成功反击敌人，且敌人仍存活时，判定是否有佣兵协战
		if(!empty(get_skillpara('c11_merc','id',$pa['clbpara'])))
		{
			$sk = 'c11_merc';
			$cancovers = get_skillpara($sk,'cancover',$pa['clbpara']);
			shuffle($cancovers);
			$dice = diceroll(99);
			foreach($cancovers as $mkey => $mcan)
			{
				if($mcan)
				{
					$mcps = get_skillpara($sk,'coverp',$pa['clbpara'])[$mkey];
					if($dice < $mcps)
					{
						# 触发协战，将协战者ID记录在coopatk_flag内
						$pa['coveratk_flag'] = get_skillpara($sk,'id',$pa['clbpara'])[$mkey];
						//echo "触发了协战！协战对象ID：{$pa['coveratk_flag']}<br>";
						break;
					}
				}
			}
		}
		# 「灵俑」协战判定
		if(empty($pa['coveratk_flag']) && !empty($pa['clbpara']['zombieid']))
		{
			# 「灵俑」基础协战率：50
			$cover_obbs = 50; $cover_dice = diceroll(99);
			if($cover_dice < $cover_obbs)
			{
				$mate_list = $pa['clbpara']['mate']; shuffle($mate_list); 
				foreach($mate_list as $mid)
				{
					$mdata = fetch_playerdata_by_pid($mid);
					# 跳过不在同一地图的灵俑
					if($mdata['pls'] != $pd['pls'] || $mdata['hp'] < 1) continue;
					# 触发协战
					$pa['coveratk_flag'] = $mid;
					break;
				}
			}
		}

		# QUEST战斗结算事件 / QUEST attack result events
		$quest_flag = \quest_attack_result_events($pa,$pd,$active);
		if($quest_flag < 0) return $quest_flag;
		if(\ai93_hitrun($pa,$pd) || \ai93_react($pa,$pd)) return -1;
		return;
	}

	# 单次打击结束后，检查是否需要循环打击流程，返回值不为0则循环
	function attack_check_can_loop(&$pa,&$pd,$active)
	{
		global $log;
		if(!empty($pa['flash_tickled']) && !isset($pa['binglai_roll'])) return 0;
		$loop = 0;

		# 「饼来」每段重新判命中，末段打完才移除倍率，不借用武器连击总倍率。
		if(isset($pa['binglai_roll'])) {
			if(!empty($pa['binglai_hits'])) {
				$pa['binglai_hits']--;
				$log .= "<span class=\"lime\">{$pa['nm']}翻动平底锅，再度攻向{$pd['nm']}！</span><br>";
				$loop = 1;
			} else unset($pa['binglai_roll'],$pa['binglai_hits']);
		}

		# 「裁决」追加一次攻击；行动内的掷骰标记保留，不能连锁。
		if(!$loop && !empty($pa['c24_rapid'])) {
			unset($pa['c24_rapid']);
			$loop = 1;
		}

		# 「双响」效果判定
		if(!$loop && isset($pa['bskill_c5_double']))
		{
			unset($pa['bskill_c5_double']);unset($pa['bskilllog']);
			$log .= "<span class=\"yellow\">{$pa['nm']}引爆了预埋的另一组爆炸物！</span><br>";
			$loop = 1;
		}

		# 「海虎」效果判定
		if(!$loop && isset($pa['skill_c12_swell']))
		{
			$pa['skill_c12_swell'] --;
			if(empty($pa['skill_c12_swell'])) unset($pa['skill_c12_swell']);
			$log .= "<span class=\"lime\">{$pa['nm']}以雷霆万钧之势再度袭向{$pd['nm']}！</span><br>";
			$loop = 1;
		}

		# 「快拳」效果判定
		if(!$loop && isset($pa['skill_c13_quick']))
		{
			$sk_dice = diceroll(99);
			$sk_obbs = get_skillvars('c13_quick','rapidr',get_skilllvl('c13_quick',$pa));

			#「乱击」概率增幅
			if(isset($pa['bskill_c13_wingchun'])) $sk_obbs += get_skillvars('c13_wingchun','rapidr',get_skilllvl('c13_wingchun',$pa));
			#「决战」概率增幅
			if(isset($pa['skill_buff_duel'])) $sk_obbs += get_skillvars('buff_duel','rapidr');

			if($sk_dice <= $sk_obbs)
			{
				$pa['skill_c13_quick'] --;
				if(empty($pa['skill_c13_quick'])) unset($pa['skill_c13_quick']);
				$log .= "<span class=\"lime\">{$pa['nm']}身法灵动，再度出拳！</span><br>";
				$loop = 1;
			}
		}

		# 循环打击触发时，注销所有的主动技触发标记
		if($loop && !empty($pa['bskill']) && !empty($pa['bskill_'.$pa['bskill']]))
		{
			unset($pa['bskill_'.$pa['bskill']]);
			unset($pa['bskill']);
			if(!empty($pa['bskilllog'])) unset($pa['bskilllog']);
			if(!empty($pa['bskilllog2'])) unset($pa['bskilllog2']);
		}

		return $loop;
	}

	# 执行完rev_attack() rev_combat_result()后 检查防守方(pd)是否能进行反击
	function attack_check_can_counter(&$pa,&$pd,$active)
	{
		if(function_exists('elevator_has_skill') && elevator_has_skill($pd,803)) { $pd['cannot_counter_log']='铁壳纹丝不动，没有反击。'; return 0; }
		# 被协战攻击无法反击
		if(isset($pa['is_coveratk']))
		{
			$pd['cannot_counter_log'] = "{$pd['nm']}双拳难敌四手，逃跑了！";
			return 0;
		}
		# 被偷袭无法反击
		if(isset($pa['bskill_c1_stalk']))
		{
			$pd['cannot_counter_log'] = "{$pd['nm']}无法反击！";
			return 0;
		}
		# 被留手了应不应该反击……？暂时定不会反击，但是会反击也很合理，人心险恶嘛！
		if(isset($pa['askill_c19_dispel']) && $pa['askill_c19_dispel'] == 2)
		{
			$pd['cannot_counter_log'] = "被你放了一马的{$pd['nm']}一瘸一拐地逃开了。<br>希望你的决定是正确的……";
			return 0;
		}
		# 被火花传送走了不能反击
		if(isset($pd['tp_by_sparkle']))
		{
			$pd['cannot_counter_log'] = "{$pd['nm']}传送走了！<br>";
			return 0;
		}
		# 处于眩晕状态时，无法反击
		if(isset($pd['skill_inf_dizzy']))
		{
			$pd['cannot_counter_log'] = "{$pd['nm']}正处于眩晕状态，无法反击！";
			return 0;
		}
		# 治疗姿态、躲避策略不能反击
		if($pd['pose'] == 5 || $pd['tactic'] == 4)
		{
			$pd['cannot_counter_log'] = "{$pd['nm']}处于无法反击的状态！转身逃开了！";
			return 0;
		}
		# 哨戒姿态不会反击，但是会生气……
		# 生气后会变更为强袭姿态
		if($pd['pose'] == 7)
		{
			$pd['pose'] = 2;
			$pd['cannot_counter_log'] = "{$pd['nm']}看起来非常生气！这回你可摊上事啦！";
			return 0;
		}

		# 检查是否在pa是否在pd的反击射程内
		$range_flag = calc_counter_range($pa,$pd,$active);

		# pd的射程不足，无法反击
		if(!$range_flag)
		{
			$pd['cannot_counter'] = 'cannot';
			$pd['cannot_counter_log'] = "<span class=\"red\">{$pd['nm']}攻击范围不足，不能反击，逃跑了！</span><br>";
			return 0;
		}
		# pd的射程足够反击，计算反击率
		else 
		{
			# 计算反击率
			$counter = calc_counter_rate($pa,$pd,$active);
			# 掷骰
			$counter_dice = diceroll(99);
			if ($counter_dice < $counter) 
			{
				return 1;
			} 
			else 
			{
				$pd['cannot_counter'] = 'escape';
				$pd['cannot_counter_log'] = "<span class=\"red\">{$pd['nm']}没能抓住机会反击，逃跑了！</span><br>";
				return 0;
			}
		}
		return 1;
	}


}
?>
