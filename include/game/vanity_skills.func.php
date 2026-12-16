<?php
if (!defined('IN_GAME')) {
	exit('Access Denied');
}

# 趣味技能书（Vanity Skillbooks）核心逻辑

function vanity_graffiti_words()
{
	return Array(
		'heads' => Array(
			0 => '前方绝景',
			1 => '小心陷阱',
			2 => '这里很安全',
			3 => '前方高能',
			4 => '渴望金钱',
			5 => '物资已搬空',
			6 => '小心老六',
			7 => '赞美骰子',
		),
		'tails' => Array(
			0 => '，建议原地睡觉！',
			1 => '，因此快逃！',
			2 => '，骗你的啦。',
			3 => '，有本事来单挑！',
			4 => '，但其实什么都没有。',
			5 => '，顺便救救孩子吧……',
			6 => '，千万别吃地上的东西！',
			7 => '，愿焰火指引你。',
		),
	);
}

function vanity_ventrilo_sounds()
{
	return Array(
		'G' => '密集的枪声',
		'D' => '剧烈的爆炸声',
		'F' => '诡异的灵气波动',
		'Crow Song' => '《Crow Song》摇滚残响',
		'恋歌' => '《恋歌》旋律残响',
		'birdsong' => '奇异的鸟鸣口哨回响',
	);
}

function vanity_sponsor_slots($uidata)
{
	$slots = Array();
	for ($i = 1; $i <= 6; $i++) {
		$has = !empty($uidata['itms'.$i]) && !empty($uidata['itm'.$i]);
		$label = $has ? htmlspecialchars($uidata['itm'.$i], ENT_QUOTES, 'UTF-8') : '（空槽位）';
		$slots[$i] = "包裹{$i}：{$label}";
	}
	return $slots;
}

# 1.「问心」：构造受击者第一人称自爆/忏悔台词
function vanity_build_confess_line($pd)
{
	global $poseinfo;

	# 第一层：实况老底自爆池（读取受击者当前真实字段，玩家与NPC通用）
	$live_pool = Array();
	$money = isset($pd['money']) ? (int)$pd['money'] : 0;
	if ($money >= 3000) {
		$live_pool[] = "我坦白！我鞋垫底下其实藏了 {$money} 块钱还没舍得花！";
	} elseif ($money === 0) {
		$live_pool[] = "别搜了！我忏悔我全身上下连 1 块钱都没有，连瓶矿泉水都买不起！";
	}

	$bag_items = Array();
	$hazard_items = Array();
	for ($i = 1; $i <= 6; $i++) {
		if (!empty($pd['itms'.$i]) && !empty($pd['itm'.$i])) {
			$iname = $pd['itm'.$i];
			$ikind = isset($pd['itmk'.$i]) ? (string)$pd['itmk'.$i] : '';
			$bag_items[] = $iname;
			if ($iname === '毒药' || strpos($ikind, 'P') === 0 || strpos($ikind, 'T') === 0) {
				$hazard_items[] = $iname;
			}
		}
	}
	if (!empty($hazard_items)) {
		$h_itm = $hazard_items[array_rand($hazard_items)];
		$live_pool[] = "我有罪……我包里揣着的【{$h_itm}】其实是我准备拿去阴人的……";
	}
	if (!empty($bag_items)) {
		$b_itm = $bag_items[array_rand($bag_items)];
		$live_pool[] = "我交代！我包里其实偷偷藏着【{$b_itm}】！";
		$live_pool[] = "其实我根本不知道包里这个【{$b_itm}】该怎么用，纯粹留着占格子的……";
	}

	if (!empty($pd['weps']) && !empty($pd['wep']) && (isset($pd['wepk']) ? $pd['wepk'] : '') !== 'WN') {
		$live_pool[] = "别看我拎着【{$pd['wep']}】很凶的样子，其实我手心全是汗！";
	}
	if (empty($pd['arbs']) || (isset($pd['arbk']) && $pd['arbk'] === 'DN')) {
		$live_pool[] = "呜哇！我其实连件像样的衣服都没穿，别往身上招呼啊！";
	} elseif (!empty($pd['arb'])) {
		$live_pool[] = "别看我穿着【{$pd['arb']}】，其实里面已经汗流浃背了！";
	}

	$hp = isset($pd['hp']) ? (int)$pd['hp'] : 0;
	$mhp = isset($pd['mhp']) ? (int)$pd['mhp'] : 1;
	if ($hp > 0 && $mhp > 0 && $hp <= $mhp * 0.3) {
		$live_pool[] = "救命！表面上我还稳得住，其实我就剩 {$hp} 点血了！";
	}
	if (empty($pd['type']) && isset($pd['sp']) && (int)$pd['sp'] < 50) {
		$live_pool[] = "呼……呼……我坦白，其实我已经累得快走不动道了……";
	}
	if (isset($pd['rage']) && (int)$pd['rage'] >= 100) {
		$live_pool[] = "你别逼我！我已经憋了一肚子火（怒气 {$pd['rage']}）还没舍得放呢！";
	}
	$kills = isset($pd['killnum']) ? (int)$pd['killnum'] : 0;
	if ($kills >= 5) {
		$live_pool[] = "我忏悔，这局已经有 {$kills} 条人命记在我账上了……";
	} elseif ($kills === 0 && empty($pd['type'])) {
		$live_pool[] = "我是良民啊！我进场到现在连只蚂蚁都没杀过！";
	}
	if (!empty($pd['pose']) && isset($poseinfo[$pd['pose']])) {
		$pose_clean = strip_tags($poseinfo[$pd['pose']]);
		$live_pool[] = "我承认，我摆出【{$pose_clean}】纯粹是为了装高手吓唬人的……";
	}
	if (!empty($pd['inf'])) {
		$live_pool[] = "嘶——别碰伤口，其实我身上带着伤一直没舍得包扎……";
	}

	# 第二层：大逃杀日常心虚告解池（泛用兜底）
	$generic_pool = Array(
		'我忏悔……我玩到现在还是背不全合成表，刚才还在偷偷翻帮助文档！',
		'刚才远处那声爆炸其实不是有人打架，是我走路没看脚下自己踩雷了……',
		'我承认，我曾经自己刚埋完地雷，下一步就自己一脚踩了上去……',
		'其实我刚才吃补给前根本没毒检，闭着眼睛硬咽下去赌命的！',
		'我忏悔，我刚才路过一具尸体没敢捡，是因为怕凶手还在旁边蹲我……',
		'其实我根本没看下回禁区是哪儿，我只是在瞎逛……',
		'每次聊天栏一响，我第一反应都是去翻进行状况看哪个倒霉蛋又死了……',
		'其实我刚才原地不动不是在埋伏，是切出去看别的网页忘了切回来……',
		'我承认，我在商店买东西从来不算性价比，全凭名字帅不帅！',
		'别看我走得这么果断，其实我已经连续扑空十几次什么都没摸到了！',
		'我忏悔，我曾经把关键合成素材当成垃圾随手丢在路边了……',
		'遇到打不过的人时，我其实在心里偷偷祈祷过他下一秒掉进禁区……',
	);

	# 第三层：NPC专属破防彩蛋池（仅表设定角色怪癖与职场吐槽）
	$npc_pool = Array();
	$ptype = isset($pd['type']) ? (int)$pd['type'] : 0;
	$pname = isset($pd['name']) ? (string)$pd['name'] : '';
	if ($ptype > 0) {
		if (in_array($ptype, Array(90, 91, 93), true)) {
			$npc_pool[] = '我忏悔！我在这儿站了半天，其实连自己到底是哪个党派的都没搞清楚！';
		}
		if ($ptype === 93) {
			$npc_pool[] = '我承认！地上那些奇奇怪怪的电子垃圾其实是我到处乱丢的！';
		}
		if ($ptype === 92) {
			$npc_pool[] = 'РЖХЩ ДВЩ ПΨ！（听起来像是一串委屈的清脆鸟鸣声）';
			$npc_pool[] = 'ЦЖТТΔ……（一阵急促又无辜的口哨声）';
		}
		if ($ptype === 7 || $ptype === 14) {
			$npc_pool[] = '我坦白……在这儿站岗等挑战者上门无聊得要命，我刚才差点站着睡着了……';
			$npc_pool[] = '其实我根本不想揣着关键道具上班，每次都要被你们满地图追着找……';
		}
		if (in_array($ptype, Array(20, 21, 22, 23, 24), true)) {
			$npc_pool[] = '我忏悔……英灵殿里连个无线网都没有，我们在里面除了大眼瞪小眼根本没别的事干！';
			$npc_pool[] = '其实在英灵殿关了这么久，我已经有点羡慕外面能逛商店买盒饭的人了……';
		}
		if ($ptype === 25) {
			$npc_pool[] = '我坦白！只要对面给的钱够多，我刚才其实闪过一秒钟跳槽的念头……';
		}
		if ($pname === '红暮') {
			$npc_pool[] = '……我承认，随身扛着六个煤气罐走来走去其实挺沉的。';
			$npc_pool[] = '啧，这笔加班费给得根本配不上现在的挨打强度……';
		} elseif ($pname === '蓝凝') {
			$npc_pool[] = '呜……其实我埋了一地雷之后，有时候自己也记不清埋在哪儿了……';
		} elseif ($pname === '静流' || strpos($pname, '静流') !== false) {
			$npc_pool[] = '…………（我坦白，就算是秋刀鱼罐头，过期了我也不会吃的。）';
		} elseif ($pname === '林无月') {
			$npc_pool[] = '咱坦白……这套幻境系统里有些底层老代码，其实当年咱自己也没写注释……';
		}
	}

	# 分桶抽取，确保专属彩蛋与真实状态不被泛用池稀释
	$roll = rand(1, 100);
	if (!empty($npc_pool) && $roll <= 40) {
		return $npc_pool[array_rand($npc_pool)];
	}
	if (!empty($live_pool) && $roll <= (!empty($npc_pool) ? 80 : 55)) {
		return $live_pool[array_rand($live_pool)];
	}
	return $generic_pool[array_rand($generic_pool)];
}

# 1b.「问心」战斗命中触发接点
function vanity_confess_hit(&$pa, &$pd, $active)
{
	global $db, $tablepre, $now, $log, $typeinfo;

	if (empty($pa['askill_tl_confess']) || empty($pa['hitrate_times']) || !empty($pa['tl_confess_done']) || $pd['hp'] <= 0) {
		return;
	}
	$obbs = empty($pd['type']) ? (int)get_skillvars('tl_confess', 'pc_obbs') : (int)get_skillvars('tl_confess', 'npc_obbs');
	if (diceroll(99) >= $obbs) {
		return;
	}
	$pa['tl_confess_done'] = 1;

	$line = vanity_build_confess_line($pd);
	$ptype = isset($pd['type']) ? (int)$pd['type'] : 0;
	$prefix = isset($typeinfo[$ptype]) && $typeinfo[$ptype] !== '' ? ($typeinfo[$ptype].' ') : '';
	$send_name = $prefix.$pd['name'];

	$db->array_insert("{$tablepre}chat", Array(
		'type' => '3',
		'time' => $now,
		'send' => $send_name,
		'recv' => (string)(int)$pd['pls'],
		'msg' => $line,
	));

	$safe_line = htmlspecialchars($line, ENT_QUOTES, 'UTF-8');
	$log .= "<span class=\"yellow\">「问心」生效！{$pd['nm']}挨揍后一时嘴快，不小心在公共频道喊出了心里话：「{$safe_line}」</span><br>";
	if (!$ptype && (isset($pd['nm']) ? $pd['nm'] : '') !== '你') {
		$pd['logsave'] = (isset($pd['logsave']) ? $pd['logsave'] : '')."<span class=\"yellow\">{$pa['name']}的「问心」敲开了你的嘴，你在公共频道大声喊出了心里话并暴露了位置！</span><br>";
	}
}

# 2.「碰瓷」：原地伪造阵亡新闻与遗言
function vanity_skill_fakedeath(&$data)
{
	global $log, $db, $tablepre, $gtablepre, $now, $typeinfo, $udata;

	$times = (int)get_skillpara('tl_fakedeath', 'times', $data['clbpara']);
	if ($times <= 0) {
		$log .= '<span class="red">你的演技已经被全场看穿了，本局无法继续装死！</span><br>';
		return 0;
	}
	$ragecost = (int)get_skillvars('tl_fakedeath', 'ragecost');
	if ($data['rage'] < $ragecost) {
		$log .= "怒气不足，需要<span class=\"yellow\">{$ragecost}</span>点怒气！<br>";
		return 0;
	}

	$data['rage'] -= $ragecost;
	$left = $times - 1;
	set_skillpara('tl_fakedeath', 'times', $left, $data['clbpara']);

	$lastword = '';
	if (!empty($udata) && isset($udata['username']) && $udata['username'] === $data['name'] && isset($udata['lastword'])) {
		$lastword = (string)$udata['lastword'];
	} else {
		$res = $db->query("SELECT lastword FROM {$gtablepre}users WHERE username = '{$data['name']}'");
		if ($res && $db->num_rows($res)) {
			$row = $db->fetch_array($res);
			$lastword = isset($row['lastword']) ? (string)$row['lastword'] : '';
		}
	}

	$nick = isset($data['nick']) ? $data['nick'] : '';
	$dname = (!empty($nick) || $nick === 0 || $nick === '0') ? ($nick.'|'.$data['name']) : $data['name'];
	$lwname = (isset($typeinfo[0]) ? $typeinfo[0].' ' : '').$data['name'];

	$db->array_insert("{$tablepre}chat", Array(
		'type' => '3',
		'time' => $now,
		'send' => $lwname,
		'recv' => (string)(int)$data['pls'],
		'msg' => $lastword,
	));

	$fake_cases = Array(
		Array('death12', ''),
		Array('death13', ''),
		Array('death18', ''),
		Array('death27', '★阔剑地雷★'),
	);
	$picked = $fake_cases[array_rand($fake_cases)];
	addnews($now, $picked[0], $dname, 0, '', $picked[1], $lastword);

	$log .= "你深吸一口气，往地上直挺挺地一躺，顺便挤碎嘴角的番茄酱包向全战场发出了凄厉的临终广播……<br><span class=\"lime\">全战场都收到了你的“死讯”！（本局剩余可装死次数：<span class=\"yellow\">{$left}</span>次）</span><br>";
	return 1;
}

# 3.「涂鸦」：当前地点留下魂系预设暗语喷漆
function vanity_skill_graffiti(&$data, $head_in = null, $tail_in = null)
{
	global $log, $gamevars;

	$ragecost = (int)get_skillvars('tl_graffiti', 'ragecost');
	if ($data['rage'] < $ragecost) {
		$log .= "怒气不足，需要<span class=\"yellow\">{$ragecost}</span>点怒气！<br>";
		return 0;
	}

	$words = vanity_graffiti_words();
	$h_idx = ($head_in !== null && isset($words['heads'][(int)$head_in])) ? (int)$head_in : 0;
	$t_idx = ($tail_in !== null && isset($words['tails'][(int)$tail_in])) ? (int)$tail_in : 0;

	$data['rage'] -= $ragecost;
	$pgroup = isset($data['pgroup']) ? (int)$data['pgroup'] : 0;
	$pls = (int)$data['pls'];
	$gkey = $pgroup ? ($pgroup.'_'.$pls) : (string)$pls;

	if (!is_array($gamevars)) {
		$gamevars = Array();
	}
	if (!isset($gamevars['graffiti']) || !is_array($gamevars['graffiti'])) {
		$gamevars['graffiti'] = Array();
	}
	$gamevars['graffiti'][$gkey] = Array(
		'by' => (string)$data['name'],
		'h' => $h_idx,
		't' => $t_idx,
	);
	save_gameinfo();

	$full_msg = $words['heads'][$h_idx].$words['tails'][$t_idx];
	$log .= "<span class=\"lime\">你摇晃荧光喷漆罐，在墙角刷下了一行醒目的街头暗语：「<span class=\"yellow\">{$full_msg}</span>」</span><br>";
	return 1;
}

# 3b.「涂鸦」：进入或探索地点时展示当地涂鸦
function vanity_show_graffiti($pls, $pgroup = 0)
{
	global $log, $gamevars;

	$gkey = $pgroup ? ((int)$pgroup.'_'.(int)$pls) : (string)(int)$pls;
	if (empty($gamevars['graffiti'][$gkey]) || !is_array($gamevars['graffiti'][$gkey])) {
		return;
	}
	$entry = $gamevars['graffiti'][$gkey];
	$words = vanity_graffiti_words();
	$h_idx = isset($entry['h']) ? (int)$entry['h'] : 0;
	$t_idx = isset($entry['t']) ? (int)$entry['t'] : 0;
	if (!isset($words['heads'][$h_idx]) || !isset($words['tails'][$t_idx])) {
		return;
	}
	$by = htmlspecialchars(isset($entry['by']) ? (string)$entry['by'] : '匿名涂鸦客', ENT_QUOTES, 'UTF-8');
	$msg = $words['heads'][$h_idx].$words['tails'][$t_idx];
	$log .= "<span class=\"clan\">【街头涂鸦】墙角留着 <span class=\"yellow\">{$by}</span> 歪歪扭扭的荧光喷漆：「{$msg}」</span><br>";
}

# 4.「腹语」：向另一处非禁区地点投射虚假声源
function vanity_skill_ventrilo(&$data, $sound_in = '')
{
	global $log, $now, $plsinfo, $hplsinfo, $arealist, $areanum, $hack;

	$ragecost = (int)get_skillvars('tl_ventrilo', 'ragecost');
	if ($data['rage'] < $ragecost) {
		$log .= "怒气不足，需要<span class=\"yellow\">{$ragecost}</span>点怒气！<br>";
		return 0;
	}

	$pls = (int)$data['pls'];
	$pgroup = isset($data['pgroup']) ? (int)$data['pgroup'] : 0;
	$candidates = Array();
	$place_names = $plsinfo;

	if (!isset($plsinfo[$pls]) && isset($hplsinfo[$pgroup]) && is_array($hplsinfo[$pgroup])) {
		$place_names = $hplsinfo[$pgroup];
		foreach ($hplsinfo[$pgroup] as $p_id => $p_name) {
			if ((int)$p_id !== $pls) {
				$candidates[] = (int)$p_id;
			}
		}
	} else {
		foreach ($plsinfo as $p_id => $p_name) {
			$p_id = (int)$p_id;
			if ($p_id === $pls) {
				continue;
			}
			$area_pos = is_array($arealist) ? array_search($p_id, $arealist) : false;
			if ($area_pos !== false && $area_pos <= $areanum && !$hack) {
				continue;
			}
			$candidates[] = $p_id;
		}
	}

	if (empty($candidates)) {
		$log .= '<span class="red">周围已经没有其他可投射回声的非禁区地点了！</span><br>';
		return 0;
	}

	$sounds = vanity_ventrilo_sounds();
	$glitch = rand(1, 100) <= 10;
	if ($glitch) {
		$nmode = 'birdsong';
	} elseif (is_string($sound_in) && isset($sounds[$sound_in])) {
		$nmode = $sound_in;
	} else {
		$skeys = array_keys($sounds);
		$nmode = $skeys[array_rand($skeys)];
	}

	$target_pls = $candidates[array_rand($candidates)];
	$target_name = isset($place_names[$target_pls]) ? $place_names[$target_pls] : '远方';

	$data['rage'] -= $ragecost;
	addnoise($nmode, '__', $now, $target_pls, 0, 0, $nmode);

	if ($glitch && $sound_in !== 'birdsong') {
		$log .= "<span class=\"lime\">你捏着嗓子把声波折向了【<span class=\"yellow\">{$target_name}</span>】——但幻境声道忽然串频，蹿出了一串清脆如鸟鸣口哨般的奇异回响！</span><br>";
	} else {
		$log .= "<span class=\"lime\">你施展废土口技，将一段逼真的「<span class=\"yellow\">{$sounds[$nmode]}</span>」远远折射到了【<span class=\"yellow\">{$target_name}</span>】！</span><br>";
	}
	return 1;
}

# 5.「诈尸」：在尸体上布置一次性零伤害惊吓盒
function skill_tl_corpsebox_act(&$edata)
{
	global $log, $pdata, $cskills;

	$lock = check_skill_unlock('tl_corpsebox', $pdata);
	if ($lock) {
		$log .= isset($cskills['tl_corpsebox']['lockdesc'][$lock]) ? $cskills['tl_corpsebox']['lockdesc'][$lock] : $lock;
		return;
	}
	if (empty($edata) || $edata['hp'] > 0) {
		$log .= '目标尸体已经不在现场了！<br>';
		return;
	}
	$ragecost = (int)get_skillvars('tl_corpsebox', 'ragecost');
	if ($pdata['rage'] < $ragecost) {
		$log .= "怒气不足，需要<span class=\"yellow\">{$ragecost}</span>点怒气！<br>";
		return;
	}

	$epara = get_clbpara($edata['clbpara']);
	if (!empty($epara['corpse_prank'])) {
		$log .= '这具尸体的关节里已经卡着一个惊吓盒了，没必要重复布置！<br>';
		return;
	}

	$pdata['rage'] -= $ragecost;
	$epara['corpse_prank'] = Array(
		'by' => (string)$pdata['name'],
		'pid' => (int)$pdata['pid'],
	);
	$edata['clbpara'] = $epara;

	# 若尸体背包有空槽，顺手塞一张不可使用的恶作剧纸条，既添风味也避免空尸体被探索直接跳过
	$note_added = false;
	for ($i = 1; $i <= 6; $i++) {
		if (empty($edata['itms'.$i])) {
			$edata['itm'.$i] = '『写着“看什么看”的纸条』';
			$edata['itmk'.$i] = 'X';
			$edata['itme'.$i] = 1;
			$edata['itms'.$i] = 1;
			$edata['itmsk'.$i] = '';
			$edata['itmpara'.$i] = '';
			$note_added = true;
			break;
		}
	}

	player_save($edata);
	$note_tip = $note_added ? '，并往尸体口袋里塞了一张挑衅小纸条' : '';
	$log .= "<span class=\"lime\">你消耗{$ragecost}点怒气，坏笑着微调了<span class=\"red\">{$edata['name']}</span>尸体的碰撞箱缓存{$note_tip}。<br>就等下一个来翻尸体的倒霉蛋被吓得魂飞魄散吧！</span><br>";
}

# 5b.「诈尸」：他人翻看尸体时触发惊吓盒
function vanity_corpsebox_check(&$w_pdata, &$finder, $redisplay = false)
{
	global $log, $db, $tablepre, $now, $typeinfo, $plsinfo, $hplsinfo;

	if ($redisplay || empty($finder) || !empty($finder['type'])) {
		return;
	}
	$wpara = get_clbpara(isset($w_pdata['clbpara']) ? $w_pdata['clbpara'] : '');
	if (empty($wpara['corpse_prank']) || !is_array($wpara['corpse_prank'])) {
		return;
	}
	$prank = $wpara['corpse_prank'];
	$pranker_pid = isset($prank['pid']) ? (int)$prank['pid'] : 0;
	$pranker_name = isset($prank['by']) ? (string)$prank['by'] : '某位好事者';
	if (($pranker_pid > 0 && $pranker_pid === (int)$finder['pid']) || $pranker_name === (string)$finder['name']) {
		return;
	}

	# 一次性触发后立即清除并落库
	unset($wpara['corpse_prank']);
	$w_pdata['clbpara'] = $wpara;
	player_save($w_pdata);

	$safe_pranker = htmlspecialchars($pranker_name, ENT_QUOTES, 'UTF-8');
	$log .= "<span class=\"red b\">【诈尸啦！】你刚弯腰伸手，躺在地上的{$w_pdata['name']}突然直挺挺地弹坐起来冲你歪头一笑：「你好呀！」随即又啪叽一声倒了回去！</span><br>";
	$log .= "<span class=\"yellow\">虽然毫发无伤，但你还是吓得魂飞魄散，不受控制地失声尖叫了出来！（这是 {$safe_pranker} 留下的恶作剧惊吓盒！）</span><br>";

	$scream = "哇啊啊啊！{$w_pdata['name']}的尸体突然坐起来啦！！";
	$send_name = (isset($typeinfo[0]) ? $typeinfo[0].' ' : '').$finder['name'];
	$db->array_insert("{$tablepre}chat", Array(
		'type' => '3',
		'time' => $now,
		'send' => $send_name,
		'recv' => (string)(int)$finder['pls'],
		'msg' => $scream,
	));

	if ($pranker_pid > 0) {
		$tpls = $plsinfo;
		if (is_array($hplsinfo)) {
			foreach ($hplsinfo as $hg => $hp) {
				$tpls += $hp;
			}
		}
		$p_name = isset($tpls[$finder['pls']]) ? $tpls[$finder['pls']] : '某处';
		$w_log = "<span class=\"lime\">噗嗤——{$finder['name']}在【{$p_name}】翻看{$w_pdata['name']}的尸体时触发了你的诈尸惊吓盒，当场吓得在公共频道尖叫出声！</span><br>";
		logsave($pranker_pid, $now, $w_log, 'c');
	}
}

# 6.「墓志铭」：玩家真正阵亡时播报迷惑行为统计并留下纪念墓碑
function vanity_trigger_epitaph(&$pd, $death_pls = null)
{
	global $db, $tablepre, $now;

	if (empty($pd) || !isset($pd['type']) || (int)$pd['type'] !== 0 || empty($pd['name'])) {
		return;
	}
	$para = get_clbpara(isset($pd['clbpara']) ? $pd['clbpara'] : '');
	if (!empty($para['ai_master']) || !empty($para['epitaph_done'])) {
		return;
	}
	if (empty($para['skill']) || !in_array('tl_epitaph', $para['skill'], true)) {
		return;
	}

	$para['epitaph_done'] = 1;
	if (isset($pd['clbpara']) && is_array($pd['clbpara'])) {
		$pd['clbpara']['epitaph_done'] = 1;
	} else {
		$pd['clbpara'] = json_encode($para, JSON_UNESCAPED_UNICODE);
	}
	if (!empty($pd['pid'])) {
		$db->array_update("{$tablepre}players", Array(
			'clbpara' => json_encode($para, JSON_UNESCAPED_UNICODE),
		), "pid='".(int)$pd['pid']."'");
	}

	$lvl = isset($pd['lvl']) ? (int)$pd['lvl'] : 1;
	$empty_cnt = isset($para['vanity_empty_sch']) ? (int)$para['vanity_empty_sch'] : 0;
	$food_cnt = isset($para['vanity_food_cnt']) ? (int)$para['vanity_food_cnt'] : 0;
	$kills = isset($pd['killnum']) ? (int)$pd['killnum'] : 0;
	$left_money = isset($pd['money']) ? (int)$pd['money'] : 0;
	$pls_id = $death_pls !== null ? (int)$death_pls : (isset($pd['pls']) ? (int)$pd['pls'] : 0);

	$msg = "兹纪念参战者 {$pd['name']}（享年 Lv.{$lvl}）：生前共扑空探索 {$empty_cnt} 次、胡吃海塞 {$food_cnt} 口补给、击破 {$kills} 名对手，临终兜里还揣着 {$left_money} 元遗产没来得及花完。";
	$db->array_insert("{$tablepre}chat", Array(
		'type' => '2',
		'time' => $now,
		'send' => '【礼仪部讣告】',
		'recv' => '',
		'msg' => $msg,
	));

	$tomb_lore = "碑文：参战者 {$pd['name']}（享年 Lv.{$lvl}）长眠于此——生前扑空 {$empty_cnt} 次，啃过 {$food_cnt} 口补给，留下 {$left_money} 元未花完的遗憾。";
	$db->array_insert("{$tablepre}mapitem", Array(
		'itm' => "『{$pd['name']}的纪念墓碑』",
		'itmk' => 'X',
		'itme' => 1,
		'itms' => 1,
		'itmsk' => '',
		'pls' => $pls_id,
		'itmpara' => json_encode(Array('lore' => $tomb_lore), JSON_UNESCAPED_UNICODE),
	));
}

# 7.「冠名」：为背包物品打上赞助商水印
function vanity_skill_sponsor(&$data, $slot_in = 0)
{
	global $log;

	$slot = (int)$slot_in;
	if ($slot < 1 || $slot > 6 || empty($data['itms'.$slot]) || empty($data['itm'.$slot])) {
		$log .= '<span class="red">请选择包裹中存在有效物品的槽位！</span><br>';
		return 0;
	}
	$ragecost = (int)get_skillvars('tl_sponsor', 'ragecost');
	if ($data['rage'] < $ragecost) {
		$log .= "怒气不足，需要<span class=\"yellow\">{$ragecost}</span>点怒气！<br>";
		return 0;
	}

	$raw_para = isset($data['itmpara'.$slot]) ? $data['itmpara'.$slot] : '';
	$para = get_itmpara($raw_para);
	if (isset($para['sponsor']) && (string)$para['sponsor'] === (string)$data['name']) {
		$log .= '这件物品已经盖过你的独家冠名钢印了！<br>';
		return 0;
	}

	$data['rage'] -= $ragecost;
	$para['sponsor'] = (string)$data['name'];
	$data['itmpara'.$slot] = is_array($raw_para) ? $para : json_encode($para, JSON_UNESCAPED_UNICODE);

	$safe_itm = htmlspecialchars($data['itm'.$slot], ENT_QUOTES, 'UTF-8');
	$log .= "<span class=\"lime\">你郑重地在<span class=\"yellow\">{$safe_itm}</span>上烙下了「<span class=\"gold\">{$data['name']}</span>」严选品牌冠名水印！</span><br>";
	return 1;
}

# 7b.「冠名」：冠名武器击杀或冠名机关触发时插播赞助广告
function vanity_broadcast_sponsor($item_name, $itmpara, $actor_name = '', $always = false)
{
	global $db, $tablepre, $now;

	if (empty($item_name) || empty($itmpara)) {
		return;
	}
	$para = get_itmpara($itmpara);
	if (empty($para['sponsor'])) {
		return;
	}
	$sponsor = (string)$para['sponsor'];
	# 本人拿自己的冠名武器刷普通NPC时仅25%概率播报以防刷屏；易手他人、击杀玩家或机关触发时必播
	if (!$always && $actor_name !== '' && $actor_name === $sponsor && diceroll(99) >= 25) {
		return;
	}

	$clean_item = strip_tags((string)$item_name);
	$ad_msg = "刚才由【{$clean_item}】带来的精彩演出，由「{$sponsor}」严选品牌独家冠名播出！";
	$db->array_insert("{$tablepre}chat", Array(
		'type' => '2',
		'time' => $now,
		'send' => '【模因植入广告】',
		'recv' => '',
		'msg' => $ad_msg,
	));
}
?>
