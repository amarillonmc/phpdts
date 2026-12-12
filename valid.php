<?php

define('CURSCRIPT', 'valid');

require './include/common.inc.php';
require_once GAME_ROOT.'./include/game.func.php';
require_once GAME_ROOT.'./include/talent.func.php';
require_once GAME_ROOT.'./include/game/race.func.php';
//require './include/user.func.php';

if(!$cuser||!$cpass) { gexit($_ERROR['no_login'],__file__,__line__); }
if($gamestate < 20 && $gruleset !== 'FCG') { gexit($_ERROR['no_start'],__file__,__line__); }
//if($gamestate >= 30) { gexit($_ERROR['valid_stop'],__file__,__line__); }

//$result = $db->query("SELECT * FROM {$gtablepre}users WHERE username='$cuser'");
if(!$udata) { gexit($_ERROR['login_check'],__file__,__line__); }
//$udata = $db->fetch_array($result);
$wingames = $udata['wingames'];
if($udata['password'] != $cpass) { gexit($_ERROR['wrong_pw'], __file__, __line__); }
if($udata['groupid'] <= 0) { gexit($_ERROR['user_ban'], __file__, __line__); }
// 显式、公开的 LLM 入场选项，沿用本页登录、房间、社团和重复入场检查。
$llm_assist = $mode === 'enter' && isset($_POST['llm_assist']);
if($llm_assist && ($_POST['llm_assist'] !== '1' || !wheelchair_supported())) {
	gexit('LLM 辅助入场参数无效，或当前规则不支持社团技能。',__file__,__line__);
}
if(function_exists('ruleset_valid_page_hook') && ruleset_valid_page_hook()) exit;

if($gamestate >= 30 && $udata['groupid'] < 6 && $cuser != $gamefounder) {
	gexit($_ERROR['valid_stop'],__file__,__line__);
}

# 入场时可选内定称号表 t1-随机选3 t2-固定出现
include_once GAME_ROOT.'./include/game/clubslct.func.php';
$t1_list = valid_getclublist_t1($udata);
$t2_list = valid_getclublist_t2($udata);

$entry_races = array(0=>'人类');
if(talent_enabled()) {
	talent_ensure_storage();
	$entry_talent_user = talent_current_user($udata['uid'],(string)$cpass);
	$udata['talentdata'] = $entry_talent_user['talentdata'];
	$entry_talent = talent_load($udata['talentdata']);
	foreach($entry_talent['unlocked_races'] as $entry_race) if(isset($raceinfo[$entry_race])) $entry_races[$entry_race] = $raceinfo[$entry_race];
}

if($mode == 'enter') {
	$selected_race = $_POST['race'] ?? '0';
	if(!is_scalar($selected_race) || !preg_match('/\A[0-5]\z/',(string)$selected_race) || !isset($entry_races[(int)$selected_race])) gexit('请选择已解锁的种族。',__file__,__line__);
	$selected_race = (int)$selected_race;
	if($iplimit) {
		$result = $db->query("SELECT * FROM {$gtablepre}users AS u, {$tablepre}players AS p WHERE u.ip='{$udata['ip']}' AND ( u.username=p.name AND p.type=0)");
		if($db->num_rows($result) > $iplimit) { gexit($_ERROR['ip_limit'],__file__,__line__); }
	}	

	// 加入游戏时，检查是否需要转化新版成就数据结构
	if(!empty($udata['achievement']) && empty($udata['achrev']))
	{
		include_once GAME_ROOT.'./include/game/achievement.func.php';
		$alist = get_achlist();
		$new_ach = Array();$cpl = Array(); $prc = Array();
		foreach($alist as $i => $iarr)
		{
			if($i <= 57)
			{
				$cpl[$i]=check_achievement($i,$n);
				$prc[$i]=fetch_achievement($i,$n);
				//新成就储存结构内，只会保存有进度的成就
				if(!empty($cpl[$i]) || !empty($prc[$i]))
				{
					// 到达999阶段的成就 替换为配置中预设的达成等级
					if($cpl[$i] == 999)
					{
						if($i == 16 || $i == 17 || $i == 18 || $i == 19) 
						{
							//特判：四个结局成就阶段会变更为1...就这样了！
							$cpl[$i] = 1;
						}
						else
						{
							$cpl[$i] = $iarr['lvl'] ?: count($iarr['name']);
						}
					}
					$new_ach[$i]['l'] = $cpl[$i] ?: 0;
					$new_ach[$i]['v'] = $prc[$i] ?: 0;
				}
			}
		}
		$new_ach = json_encode($new_ach);
		$db->query("UPDATE {$gtablepre}users SET achrev='$new_ach' WHERE username='".$udata['username']."'" );
		$cpl = Array(); $prc = Array();
	}

	//$ip = real_ip();
	$ip = $udata['ip'];
	$db->query("UPDATE {$gtablepre}users SET gender='$gender', nick='$nick', icon='$icon', motto='$motto', killmsg='$killmsg', lastword='$lastword' WHERE username='".$udata['username']."'" );
	if($validnum >= $validlimit) {
		gexit($_ERROR['player_limit'],__file__, __line__);
	}
	$result = $db->query("SELECT * FROM {$tablepre}players WHERE name = '$cuser' AND type = 0");
	if($db->num_rows($result)) {
		gexit($_ERROR['player_exist'], __file__, __line__);
	}
	if ($gender !== 'm' && $gender !== 'f'){
		$gender = 'm';
	}
	$validnum++;
	$alivenum++;
	$name = $cuser;
	$pass = $cpass;
	$gd = $gender;
	$type = 0;
	$endtime = $validtime = $now;
	$sNo = $validnum;
	$hp = $mhp = $hplimit;
	$sp = $msp = $splimit;
	$ss = $mss = 30;
	$rand = rand(0,15);
	$att = 95 + $rand;
	$def = 105 - $rand;
	$pls = 0;
	$killnum = 0;
	$lvl = 0;
	$exp = $areanum * 20;
	$money = 20;
	$rage = 0;
	$pose = 3;
	$tactic = 2;
	$icon = $icon ? $icon : rand(1,$iconlimit);

	# 入场内定称号合法性检查
	if($club && !in_array($club,$t1_list) && !in_array($club,$t2_list)) $club = 17;

	$wep2 = '拳头'; $wep2k = 'WN'; $wep2e = 0; $wep2s = $nosta; $wep2sk = '';
	$arb = $gd == 'm' ? '男生校服' : '女生校服';
	$arbk = 'DB'; $arbe = 5; $arbs = 15; $arbsk = '';
	$arh = $ara = $arf = $art = '';
	$arhk = $arak = $arfk = $artk = '';
	$arhsk = $arask = $arfsk = $artsk = '';
	$arhe = $arae = $arfe = $arte = 0;
	$arhs = $aras = $arfs = $arts = 0;
	
	for ($i=0; $i<=6; $i++){$itm[$i] = $itmk[$i] = $itmsk[$i] = $itmpara[$i] = ''; $itme[$i] = $itms[$i] = 0;}
	$weppara = '';
	$itm[1] = '面包'; $itmk[1] = 'HH'; $itme[1] = 120; $itms[1] = 15;
	$itm[2] = '矿泉水'; $itmk[2] = 'HS'; $itme[2] = 140; $itms[2] = 15;
	//$itm[6] = '银白盒子'; $itmk[6] = 'p'; $itme[6] = 1; $itms[6] = 1; $itmsk[6] = 'ps';
	$dice3 = rand(1,3);
	if($dice3 == 1){
		$itm[3] = '★Eska Sparking Water★';
	}elseif($dice3 == 2){
		$itm[3] = '★Canada Dry★';
	}else{
		$itm[3] = '★Monster Energy★';
	}
	$itmk[3] = 'HB'; $itme[3] = 70; $itms[3] = 15;
	//$itm[5] = 'GRAND OPENING 「开门大吉」'; $itmk[5] = 'p000'; $itme[5] = 1; $itms[5] = 1; # Move this to a title - also in weird fireseed box. 

	if ($wingames <=1){
	$itm[6] = '银白盒子'; $itmk[6] = 'ps'; $itme[6] = 1; $itms[6] = 1; $itmsk[6] = '';
	}
	
	$weplist = openfile(config('stwep',$gamecfg));
	do { 
		$index = rand(1,count($weplist)-1); 
		$wline = rtrim($weplist[$index]);
		$wline = preg_replace('/,\s*$/', '', $wline);
		list($wep,$wepk,$wepe,$weps,$wepsk,$weppara) = array_pad(explode(",", $wline, 6), 6, '');
	} while(!$wepk);

	$stitemlist = openfile(config('stitem',$gamecfg));
	/*do { 
		$index = rand(1,count($stitemlist)-1); 
		list($itm[3],$itmk[3],$itme[3],$itms[3],$itmsk[3]) = explode(",",$stitemlist[$index]);
	} while(!$itmk[3]);*/
	do { 
		$index = rand(1,count($stitemlist)-1); 
		$iline = rtrim($stitemlist[$index]);
		$iline = preg_replace('/,\s*$/', '', $iline);
		list($itm[4],$itmk[4],$itme[4],$itms[4],$itmsk[4],$itmpara[4]) = array_pad(explode(",", $iline, 6), 6, '');
	} while(!$itmk[4] || ($itmk[3] == $itmk[4]));

	if ($name == 'Amarillo_NMC') {
		$msp += 500;$mhp += 500;$hp += 500;$sp += 500;
		$att += 200;$def += 200;
		$exp += 3000;$money = 20000;$rage = 255;$pose = 1;$tactic = 3;
		$itm[1] = '死者苏生'; $itmk[1] = 'HB'; $itme[1] = 2000; $itms[1] = 400; $itmsk[1] = '';
		$itm[2] = '移动PC'; $itmk[2] = 'EE'; $itme[2] = 50; $itms[2] = 1;
		$itm[3] = '超光速快子雷达'; $itmk[3] = 'ER'; $itme[3] = 32; $itms[3] = 1;$itmsk[3] = 2;
		$itm[4] = '凸眼鱼'; $itmk[4] = 'Y'; $itme[4] = 1; $itms[4] = 30;$itmsk[4] = '';
		$itm[5] = '楠叶特制营养剂'; $itmk[5] = 'ME'; $itme[5] = 50; $itms[5] = 12;
		$itm[6] = '测试道具'; $itmk[6] = 'ME'; $itme[6] = 50; $itms[6] = 12;
		$wep = '神圣手榴弹';$wepk = 'WC';$wepe = 8765;$weps = 876;$wepsk = 'd';
		$arb = '守桥人的长袍';$arbk = 'DB'; $arbe = 3200; $arbs = 100; $arbsk = 'A';
		$arh = '千年积木';$arhk = 'DH'; $arhe = 1600; $arhs = 120; $arhsk = 'c';
		$ara = '皇家钻戒';$arak = 'DA'; $arae = 1600; $aras = 120; $arask = 'a';
		$arf = '火弩箭';$arfk = 'DF'; $arfe = 1600; $arfs = 120; $arfsk = 'M';
		$art = '贤者之石';$artk = 'A'; $arte = 9999; $arts = 999; $artsk = 'H';
		$wp=$wk=$wg=$wc=$wd=$wf=600;
	
	}elseif($name == '霜火协奏曲') {
		$art = '击败思念的纹章';$artk = 'A'; $arte = 1; $arts = 1; $artsk = 'zZ';
	}elseif($name == '时期') {
		$art = '击败鬼畜级思念的纹章';$artk = 'A'; $arte = 1; $arts = 1; $artsk = 'zZ';
	}elseif($name == '枪毙的某神' || $name == '精灵们的手指舞') {
		$art = 'TDG地雷的证明';$artk = 'A'; $arte = 1; $arts = 1; $artsk = 'zZ';
	}

	# 格式化道具数据
	if(!empty($itm))
	{
		foreach($itm as $i => $value)
		{
			${'itm'.$i} = $value; ${'itmk'.$i} = $itmk[$i]; ${'itme'.$i} = $itme[$i]; ${'itms'.$i} = $itms[$i];
			if(isset($itmsk[$i])) ${'itmsk'.$i} = $itmsk[$i];
			if(isset($itmpara[$i])) ${'itmpara'.$i} = $itmpara[$i];
		}
	}

	$state = 0;
	$bid = 0;
	$inf = $teamID = $teamPass = '';

	# 初始化曲集
	include_once config('audio',$gamecfg);
	$clbpara['valid_bgmbook'] = $regular_bgm;
	$clbpara['bgmbook'] = $clbpara['valid_bgmbook'];

	# 检查当前房间是否使用RuleSet
	$ruleset_id = '';
	if (isset($groomid)) {
		$room_id = intval($groomid);
		$result = $db->query("SELECT gruleset FROM {$gtablepre}game WHERE groomid = {$room_id}");
		if ($db->num_rows($result)) {
			$room_data = $db->fetch_array($result);
			$ruleset_id = $room_data['gruleset'];
		}
	}

	# 应用RuleSet初始化设置
	if (!empty($ruleset_id)) {
		include_once GAME_ROOT.'./gamedata/ruleset/ruleset_config.php';
		$active_ruleset_config = get_ruleset_config($ruleset_id);
		if ($active_ruleset_config && !empty($active_ruleset_config['initial_setup'])) {
			$setup = $active_ruleset_config['initial_setup'];

			# 应用初始属性设置
			if (isset($setup['hp_limit'])) $mhp = $hp = $setup['hp_limit'];
			if (isset($setup['sp_limit'])) $msp = $sp = $setup['sp_limit'];
			if (isset($setup['base_exp'])) $exp = $areanum * $setup['base_exp'];
			if (isset($setup['money'])) $money = $setup['money'];

			# 应用初始装备
			if (!empty($setup['initial_items'])) {
				foreach ($setup['initial_items'] as $slot => $item_data) {
					if (isset($item_data['name'])) $itm[$slot] = $item_data['name'];
					if (isset($item_data['type'])) $itmk[$slot] = $item_data['type'];
					if (isset($item_data['effect'])) $itme[$slot] = $item_data['effect'];
					if (isset($item_data['durability'])) $itms[$slot] = $item_data['durability'];
					if (isset($item_data['special'])) $itmsk[$slot] = $item_data['special'];
				}
			}

			if (!empty($setup['initial_equipment'])) {
				foreach ($setup['initial_equipment'] as $equip_slot => $equip_data) {
					if (isset($equip_data['name'])) $$equip_slot = $equip_data['name'];
					if (isset($equip_data['type'])) ${$equip_slot.'k'} = $equip_data['type'];
					if (isset($equip_data['effect'])) ${$equip_slot.'e'} = $equip_data['effect'];
					if (isset($equip_data['durability'])) ${$equip_slot.'s'} = $equip_data['durability'];
					if (isset($equip_data['special'])) ${$equip_slot.'sk'} = $equip_data['special'];
				}
			}

			# 应用clbpara标记
			if (!empty($setup['clbpara_flags'])) {
				foreach ($setup['clbpara_flags'] as $key => $value) {
					$clbpara[$key] = $value;
				}
			}

			# 设置开场剧情
			if (!empty($active_ruleset_config['story_config']['opening_story'])) {
				$clbpara['ruleset_opening_story'] = $active_ruleset_config['story_config']['opening_story'];
			}
		}
	}

	# 显示开场剧情模态框
	$clbpara['noskip_dialogue'] = 'opening';

	//$nick=$udata['nick'];
	/*$nicks=$udata['nicks'];
	if (($nicks=='')||($nick=='')){
		$nick='参展者';
		$nicks='参展者';
		$db->query("UPDATE {$gtablepre}users SET nick='$nick', nicks='$nicks' WHERE username='".$udata['username']."'" );
	}else{
		if (strpos($nicks,$nick)===false){
			$nick='弱子';
		}
	}*/

	$nicks = $udata['nicksrev']['nicks'];
	if(empty($nicks) || empty($nick))
	{
		titles_get_new($udata,0);
		$nick = 0;
		$db->query("UPDATE {$gtablepre}users SET nick='$nick',nicksrev='{$udata['nicksrev']}' WHERE username='".$username."'" );
	}
	$nick = in_array($nick,$nicks) ? $nick : 120; 

	# 初始化头衔tooltip
	$nickinfo = titles_get_desc($nick);

	# 初始化头衔的入场效果
	$nickarr =  get_title_valid($nick);
	// 新头衔占用第六格时，保留原本应发的新手盒子。
	$title_box = isset($title_rewards[$nick],$nickarr['itm6']) && $itm6 === '银白盒子'
		? Array('itm'=>$itm6,'itmk'=>$itmk6,'itme'=>$itme6,'itms'=>$itms6,'itmsk'=>$itmsk6,'itmpara'=>$itmpara6) : NULL;
	if(!empty($nickarr))
	{
		foreach($nickarr as $nkey => $nvue)
		{
			if($nkey == 'clbpara')
			{
				$$nkey = array_merge(get_clbpara($$nkey ?? ''),$nvue);
			}
			else 
			{
				if(strpos($nvue,'[:')!==false && strpos($nvue,':]')!==false)
				{
					if(!isset($$nkey)) $$nkey = 0;
					$$nkey = parse_title_valid_operators($$nkey,$nvue);
				}
				else 
				{
					$$nkey = $nvue;
				}
			}
		}
	}

	# Generate 3 random number and place it in $clbpara for future usage.
	# Let's call this 梦2记系统
	//Oh shoot, it probably should be randvar - but it's too late when I caught that so let's just keep them as-is.
	$clbpara['randver1'] = rand(1,128);
	$clbpara['randver2'] = rand(1,256);
	$clbpara['randver3'] = rand(1,1024);

	# 格式化插入player数据
	$ndata = update_db_player_structure(1);
	foreach($ndata as $key => $ntype)
	{
		if(isset($$key)) $ndata[$key] = $$key; 
		elseif(strpos($ntype,'int')!==false) $ndata[$key] = 0;
		else $ndata[$key] = '';
	}

	// 天赋备粮先加入入场物品，随后需要寄存的头衔将连同这部分补给一起寄存。
	talent_entry($ndata,$udata,$selected_race);
	# 初始化套装信息
	$wheelchair_depot_items = wheelchair_entry($ndata,$llm_assist);
	$wheelchair_entry_text = $ndata['clbpara']['wheelchair']['entry_notice'] ?? '';
	$title_box_notice = '';
	if($title_box && !title_reward_keep_box($ndata,$title_box,$wheelchair_depot_items)) {
		$title_box_notice = '背包已满，银白盒子已寄存安全箱，首次取出免费。';
		$wheelchair_entry_text .= $title_box_notice;
	}
	// 入场确认页展示替换后的背包，避免仍将已经寄存的物品显示为随身携带。
	for($i=1;$i<=6;$i++) $itm[$i] = $ndata['itm'.$i];
	include_once GAME_ROOT.'./include/game/itemmain.func.php';
	reload_set_items($ndata);

	# 初始化称号技能
	if($ndata['club']) updateskill($ndata);
	fcg_skills_initialize($ndata,$udata);
	flash_skills_initialize($ndata,$udata,$wheelchair_depot_items);
	build_skills_initialize($ndata,$udata,$wheelchair_depot_items);
	laika_skills_initialize($ndata,$udata,$wheelchair_depot_items);
	raid_skills_initialize($ndata,$udata,$wheelchair_depot_items);
	title_search_sync($ndata,true);
	for($i=1;$i<=6;$i++) $itm[$i] = $ndata['itm'.$i];

	$ndata = player_format_with_db_structure($ndata);
	if(!empty($ndata)) {
		$db->array_insert("{$tablepre}players", $ndata);
		$ndata['pid'] = (int)$db->insert_id();
	}
	if(talent_enabled() && $selected_race === 5) race_ai_create_body($ndata,true);
	$entry_boon_notice = '';
	try {
		$entry_boon_notice = account_boon_enter($udata['uid'], $ndata);
		foreach(array_merge(array_keys(account_boon_stats()), array('hp','sp','clbpara')) as $key) {
			if(isset($ndata[$key])) $$key = $key === 'clbpara' ? get_clbpara($ndata[$key]) : $ndata[$key];
		}
	} catch(Throwable $e) {
		$entry_boon_notice = '赐福暂未生效，已保留至下次入场。';
		error_log('Entry boon: '.$e->getMessage());
	}
	foreach($wheelchair_depot_items as $wheelchair_item) {
		$wheelchair_item['itmpara'] = json_encode($wheelchair_item['itmpara'],JSON_UNESCAPED_UNICODE);
		$wheelchair_item['itmowner'] = $name;
		$wheelchair_item['itmpw'] = 0;
		$db->array_insert("{$tablepre}itemdepot",$wheelchair_item);
	}
	
	//$db->query("INSERT INTO {$tablepre}players (name,pass,type,endtime,validtime,gd,sNo,icon,club,hp,mhp,sp,msp,att,def,pls,lvl,`exp`,money,bid,inf,rage,pose,tactic,killnum,state,wp,wk,wg,wc,wd,wf,teamID,teamPass,wep,wepk,wepe,weps,arb,arbk,arbe,arbs,arh,arhk,arhe,arhs,ara,arak,arae,aras,arf,arfk,arfe,arfs,art,artk,arte,arts,itm0,itmk0,itme0,itms0,itm1,itmk1,itme1,itms1,itm2,itmk2,itme2,itms2,itm3,itmk3,itme3,itms3,itm4,itmk4,itme4,itms4,itm5,itmk5,itme5,itms5,itm6,itmk6,itme6,itms6,wepsk,arbsk,arhsk,arask,arfsk,artsk,itmsk0,itmsk1,itmsk2,itmsk3,itmsk4,itmsk5,itmsk6,nick,nicks) VALUES ('$name','$pass','$type','$endtime','$validtime','$gd','$sNo','$icon','$club','$hp','$mhp','$sp','$msp','$att','$def','$pls','$lvl','$exp','$money','$bid','$inf','$rage','$pose','$tactic','$state','$killnum','$wp','$wk','$wg','$wc','$wd','$wf','$teamID','$teamPass','$wep','$wepk','$wepe','$weps','$arb','$arbk','$arbe','$arbs','$arh','$arhk','$arhe','$arhs','$ara','$arak','$arae','$aras','$arf','$arfk','$arfe','$arfs','$art','$artk','$arte','$arts','$itm[0]','$itmk[0]','$itme[0]','$itms[0]','$itm[1]','$itmk[1]','$itme[1]','$itms[1]','$itm[2]','$itmk[2]','$itme[2]','$itms[2]','$itm[3]','$itmk[3]','$itme[3]','$itms[3]','$itm[4]','$itmk[4]','$itme[4]','$itms[4]','$itm[5]','$itmk[5]','$itme[5]','$itms[5]','$itm[6]','$itmk[6]','$itme[6]','$itms[6]','$wepsk','$arbsk','$arhsk','$arask','$arfsk','$artsk','$itmsk[0]','$itmsk[1]','$itmsk[2]','$itmsk[3]','$itmsk[4]','$itmsk[5]','$itmsk[6]','$nick','$nicks')");
	$db->query("UPDATE {$gtablepre}users SET lastgame='$gamenum' WHERE username='$name'");

	if($udata['groupid'] >= 6 || $cuser == $gamefounder){
		addnews($now,'newgm',$name,"{$sexinfo[$gd]}{$sNo}号",$ip,$nick);
	}else{
		addnews($now,'newpc',$name,"{$sexinfo[$gd]}{$sNo}号",$ip,$nick);
	}
	
	if($validnum >= $validlimit && $gamestate == 20){
		$gamestate = 30;
	}
	//$gamestate = $validnum < $validlimit ? 20 : 30;
	save_gameinfo();
	

	if (isset($_GET['is_new'])) {
		echo json_encode(array(
			"page" => "validOver",
			"nick" => $nickinfo,
			"name" => $cuser,
			"sub" => $sexinfo[$gd].$sNo.'号',
			"avatar" => $gd.'_'.$icon.'.gif',
			"nowHp" => $hp,
			"maxHp" => $mhp,
			"nowMp" => $sp,
			"maxMp" => $msp,
			"attack" => $att,
			"defense" => $def,
			"gift" => $clubinfo[$club],
			"weapon" => $wep,
			"randomItem1" => $itm[3],
			"randomItem2" => $itm[4],
			"llmAssist" => $llm_assist,
			"assistSkills" => $llm_assist ? array_keys($wheelchair_skills) : array(),
			"assistNotice" => $wheelchair_entry_text,
			"boonNotice" => $entry_boon_notice,
		));
	} else {
		include template('validover');
	}
} elseif($mode == 'notice') {
	//include template('notice');
	header("Location: game.php");
} elseif($mode == 'tutorial') {
	if(!isset($tmode)){$tmode = 0;}
	$nexttmode = $tmode +1;
	include template('tutorial');
} else {
	extract($udata);
	$result = $db->query("SELECT * FROM {$tablepre}players WHERE name = '$cuser' AND type = 0");
	if($db->num_rows($result)) {
		header("Location: game.php");exit();
	}

	if($validnum >= $validlimit) {
		gexit($_ERROR['player_limit'],__file__,__line__);
	}
	$iconarray = get_iconlist($icon);
	$utlist = get_utitlelist();
	$select_icon = $icon;
	if (isset($_GET['is_new'])) {
		// 获取可选称号
		$nickList = array_map(function($val) use ($titles_list, $title_desc) {
			return array(
				'id' => $val,
				'title' => $titles_list[$val],
				'desc' => $title_desc[$val]['title'],
			);
		}, $nicksrev['nicks']);
		// 获取可选普通内定称号
		$normalGiftList = array_map(function($val) use ($clubinfo) {
			return array(
				'id' => $val,
				'title' => $clubinfo[$val]
			);
		}, $t2_list);
		// 获取可选特殊内定称号
		$specialGiftList = array_map(function($val) use ($clubinfo) {
			return array(
				'id' => $val,
				'title' => $clubinfo[$val]
			);
		}, $t1_list);
		echo json_encode(array(
			"page" => "valid",
			"name" => $username,  // 用户名
			"avatar" => $select_icon, // 头像
			"gender" => $gender,  // 性别
			"nick" => $udata['nick'], // 头衔
			"nickList" => $nickList,  // 可选头衔
			"raceList" => $entry_races,
			"normalGiftList" => $normalGiftList,  // 可选普通内定称号
			"specialGiftList" => $specialGiftList,  // 可选特殊内定称号
			"motto" => $motto,  // 口头禅
			"killMessage" => $killmsg,  // 杀人宣言
			"lastWord" => $lastword,  // 遗言
		));
	} else {
		include template('valid');
	}
}

function makeclub() {
	global $wp,$wk,$wg,$wc,$wd,$wf,$money,$mhp,$msp,$hp,$sp,$att,$def;
	$wp = $wk = $wg = $wc = $wd = $wf = 0;
	$dice = rand(0,105);
	if($dice < 10)		{$club = 1;$wp = 30;}//殴25
	elseif($dice < 20)	{$club = 2;$wk = 30;}//斩25
	elseif($dice < 30)	{$club = 3;$wc = 30;}//投25
	elseif($dice < 40)	{$club = 4;$wg = 30;}//射25
	elseif($dice < 50)	{$club = 5;$wd = 20;}//爆25
	elseif($dice < 55)	{$club = 6;}//移动、探索消耗减
	elseif($dice < 60)	{$club = 7;}//P(HACK)=1
	elseif($dice < 65)	{$club = 8;}//查毒可
	elseif($dice < 75)	{$club = 9;$wf = 20;}//能使用必杀，灵25
	elseif($dice < 80)	{$club = 10;}//攻击熟练+2
	elseif($dice < 85)	{$club = 11;$money = 500;}//出击钱数500
	elseif($dice < 90)	{$club = 16;$wp = $wk = $wg = $wc = $wd = $wf = 15;}//全熟练50
	elseif($dice < 95)	{$club = 13;$mhp = $mhp + 200;$hp = $mhp;}//生命上限提高200
	elseif($dice < 100)	{$club = 14;$att = $att + 200;$def = $def + 200;}//攻防+100
	elseif($dice <= 105) {$club = 18;}
	else				{$club = makeclub();}
	return $club;
}
?>


