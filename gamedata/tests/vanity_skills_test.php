<?php
if (!defined('IN_GAME')) exit('Access Denied');
if (!defined('GAME_ROOT')) define('GAME_ROOT', dirname(__DIR__, 2).DIRECTORY_SEPARATOR);
if (!defined('CURSCRIPT')) define('CURSCRIPT', 'game');
error_reporting(E_ALL);

function vanity_assert($ok, $msg)
{
	if (!$ok) {
		fwrite(STDERR, "FAIL: {$msg}\n");
		exit(1);
	}
	echo "PASS: {$msg}\n";
}

set_error_handler(function ($level, $message, $file, $line) {
	if ($level === E_NOTICE && basename($file) !== 'vanity_skills.func.php') return true;
	throw new ErrorException($message, 0, $level, $file, $line);
});

function config($file, $version = 1) { return GAME_ROOT.'gamedata/cache/'.$file.'_'.$version.'.php'; }
function get_clbpara($value) { return is_array($value) ? $value : (json_decode((string)$value, true) ?: Array()); }
function &get_itmpara($value) { $arr = get_clbpara($value); return $arr; }
function get_itmsk_array($value) { return is_array($value) ? $value : preg_split('//u', (string)$value, -1, PREG_SPLIT_NO_EMPTY); }

$test_dice = 0;
function diceroll($max) { global $test_dice; return min((int)$max, (int)$test_dice); }

$recorded_news = Array();
$recorded_logs = Array();
$recorded_noises = Array();
$saved_gameinfo_count = 0;

function addnews(...$args) { global $recorded_news; $recorded_news[] = $args; }
function logsave($pid, $time, $log = '', $type = 's') { global $recorded_logs; $recorded_logs[] = Array('pid' => $pid, 'log' => $log, 'type' => $type); }
function addnoise(...$args) { global $recorded_noises; $recorded_noises[] = $args; }
function save_gameinfo() { global $saved_gameinfo_count; $saved_gameinfo_count++; }
function save_combatinfo() {}
function titles_get_desc($nick, $mode = 0) { return '测试头衔'; }
function parse_nameinfo_desc($name, $horizon = 0) { return $name; }
function parse_kinfo_desc($kind, $attrs = '') { return $kind; }
function parse_skinfo_desc($attrs, $kind = '', $short = 0) { return $attrs; }

class VanityFakeResult
{
	public $rows;
	public $idx = 0;
	public function __construct($rows) { $this->rows = array_values($rows); }
}

class VanityFakeDB
{
	public $chats = Array();
	public $mapitems = Array();
	public $maptraps = Array();
	public $players = Array();
	public $users = Array();
	public $last_affected = 0;

	public function array_insert($table, $data)
	{
		if (strpos($table, 'chat') !== false) {
			$this->chats[] = $data;
		} elseif (strpos($table, 'mapitem') !== false) {
			$this->mapitems[] = $data;
		} elseif (strpos($table, 'maptrap') !== false) {
			$data['tid'] = count($this->maptraps) + 1;
			$this->maptraps[] = $data;
		}
		$this->last_affected = 1;
	}

	public function array_update($table, $data, $where)
	{
		if (strpos($table, 'players') !== false && preg_match("/pid='?(\d+)'?/", $where, $m)) {
			$pid = (int)$m[1];
			if (!isset($this->players[$pid])) $this->players[$pid] = Array('pid' => $pid);
			$this->players[$pid] = array_merge($this->players[$pid], $data);
			$this->last_affected = 1;
		}
	}

	public function query($sql)
	{
		if (preg_match("/SELECT lastword FROM .*users WHERE username\s*=\s*'([^']*)'/", $sql, $m)) {
			$u = $m[1];
			$rows = isset($this->users[$u]) ? Array(Array('lastword' => $this->users[$u])) : Array();
			return new VanityFakeResult($rows);
		}
		if (preg_match("/SELECT \* FROM .*players WHERE pid\s*=\s*'?(\d+)'?/", $sql, $m)) {
			$pid = (int)$m[1];
			$rows = isset($this->players[$pid]) ? Array($this->players[$pid]) : Array();
			return new VanityFakeResult($rows);
		}
		if (preg_match("/INSERT INTO .*maptrap \(itm, itmk, itme, itms, itmsk, pls\) VALUES \('([^']*)', '([^']*)', '([^']*)', '([^']*)', '([^']*)', '([^']*)'\)/", $sql, $m)) {
			$this->maptraps[] = Array('tid' => count($this->maptraps) + 1, 'itm' => $m[1], 'itmk' => $m[2], 'itme' => (int)$m[3], 'itms' => (int)$m[4], 'itmsk' => $m[5], 'pls' => (int)$m[6], 'itmpara' => '');
			$this->last_affected = 1;
			return new VanityFakeResult(Array());
		}
		return new VanityFakeResult(Array());
	}

	public function num_rows($res) { return ($res instanceof VanityFakeResult) ? count($res->rows) : 0; }
	public function fetch_array($res)
	{
		if (!($res instanceof VanityFakeResult) || !isset($res->rows[$res->idx])) return false;
		return $res->rows[$res->idx++];
	}
	public function result($res, $row = 0)
	{
		return ($res instanceof VanityFakeResult && isset($res->rows[$row]['lastword'])) ? $res->rows[$row]['lastword'] : '';
	}
	public function affected_rows() { return $this->last_affected; }
}

function player_save($data)
{
	global $db;
	$copy = $data;
	if (isset($copy['clbpara']) && is_array($copy['clbpara'])) {
		$copy['clbpara'] = json_encode($copy['clbpara'], JSON_UNESCAPED_UNICODE);
	}
	$db->players[(int)$data['pid']] = $copy;
}

$db = new VanityFakeDB();
$tablepre = 'bra_';
$gtablepre = 'bra_';
$now = 1700000000;
$nosta = '∞';
$upexp = 9999;
$gamecfg = 1;
$log = '';
$gamevars = Array();

require config('resources', 1);
require config('clubskills', 1);
require config('tooltip', 1);
require GAME_ROOT.'include/game/itmpara_tooltip.func.php';
require GAME_ROOT.'include/game/fcg_skills.func.php';
require GAME_ROOT.'include/game/revclubskills.func.php';
require GAME_ROOT.'include/game/revclubskills_extra.func.php';
require GAME_ROOT.'include/game/item.skillbook.php';
require GAME_ROOT.'include/game/item.recovery.php';
require GAME_ROOT.'include/game/item.trap.php';
require GAME_ROOT.'include/game/item.poison.php';
require GAME_ROOT.'include/state.func.php';

# 1. 核对商店配置与阅读7本技能书
$expected_books = Array(
	'《物理读心术·敲击问心之卷》' => Array('tl_confess', 233),
	'《湾城戏剧学院·碰瓷与假死讲义》' => Array('tl_fakedeath', 250),
	'《岳城十三弄·街头涂鸦暗语集》' => Array('tl_graffiti', 303),
	'《BASSLINE废土口技大全》' => Array('tl_ventrilo', 365),
	'《林氏软件·未清理的尸体碰撞箱》' => Array('tl_corpsebox', 404),
	'《动物团礼仪部·体面送行手册》' => Array('tl_epitaph', 444),
	'《模因工厂·品牌植入营销学》' => Array('tl_sponsor', 518),
);
$shop_lines = file(config('shopitem', 1), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$found_books = Array();
foreach ($shop_lines as $line) {
	$cols = explode(',', $line);
	if (count($cols) >= 9 && isset($expected_books[$cols[4]])) {
		$found_books[$cols[4]] = Array($cols[5], (int)$cols[2], $cols[8]);
	}
}
vanity_assert(count($found_books) === 7, '商店配置包含全部7本趣味技能书');
foreach ($expected_books as $bname => $spec) {
	list($sk_id, $price) = $spec;
	vanity_assert(
		$found_books[$bname][0] === 'VS' && $found_books[$bname][1] === $price && $found_books[$bname][1] < 777 && $found_books[$bname][2] === $sk_id,
		"{$bname} 商店价格({$price}<777)与技能ID({$sk_id})正确"
	);
	vanity_assert(isset($cskills[$sk_id]) && isset($tps_name[$bname]), "{$bname} 已登记技能定义与悬停说明");
}
vanity_assert(isset($noiseinfo['birdsong']), 'resources_1.php 已登记种火鸟鸣声源词条');

$pdata = Array(
	'pid' => 1, 'name' => '测试员甲', 'type' => 0, 'club' => 1, 'nick' => 0,
	'lvl' => 8, 'exp' => 100, 'killnum' => 3, 'money' => 1200,
	'hp' => 100, 'mhp' => 300, 'sp' => 50, 'msp' => 200, 'ss' => 50, 'mss' => 100,
	'rage' => 200, 'rp' => 0, 'inf' => '', 'pose' => 2, 'tactic' => 0,
	'pls' => 5, 'pgroup' => 0, 'skillpoint' => 5, 'action' => '', 'bid' => 0,
	'wep' => '桌球拍', 'wepk' => 'WP', 'wepe' => 20, 'weps' => 15, 'wepsk' => '', 'weppara' => '',
	'arb' => '校服', 'arbk' => 'DB', 'arbe' => 10, 'arbs' => 10, 'arbsk' => '',
	'clbpara' => Array('skill' => Array()),
);
for ($i = 0; $i <= 6; $i++) {
	$pdata['itm'.$i] = ''; $pdata['itmk'.$i] = ''; $pdata['itme'.$i] = 0; $pdata['itms'.$i] = 0; $pdata['itmsk'.$i] = ''; $pdata['itmpara'.$i] = '';
}

foreach ($expected_books as $bname => $spec) {
	$pdata['itm1'] = $bname; $pdata['itmk1'] = 'VS'; $pdata['itme1'] = 1; $pdata['itms1'] = 1; $pdata['itmsk1'] = $spec[0];
	item_skillbook(1, $pdata);
	vanity_assert(in_array($spec[0], $pdata['clbpara']['skill'], true) && $pdata['itms1'] === 0, "阅读 {$bname} 习得 {$spec[0]} 并消耗书本");
}

# 2. 验证「问心」：命中玩家与NPC触发type=3聊天暴露位置、单轮防重与开关停用
$test_dice = 0;
$pa = $pdata;
$pa['nm'] = '你';
$pa['askill_tl_confess'] = 1;
$pa['hitrate_times'] = 1;
$target_pc = Array(
	'pid' => 2, 'name' => '老六乙', 'nm' => '老六乙', 'type' => 0, 'pls' => 14,
	'hp' => 50, 'mhp' => 300, 'sp' => 20, 'rage' => 120, 'money' => 8888, 'killnum' => 0,
	'wep' => '光束刀', 'wepk' => 'WK', 'weps' => 10, 'arbs' => 0, 'pose' => 4, 'inf' => 'b',
	'itm1' => '毒药', 'itmk1' => 'Y', 'itms1' => 1, 'logsave' => '',
);
vanity_confess_hit($pa, $target_pc, 1);
vanity_confess_hit($pa, $target_pc, 1); // 同次攻击重入不重复刷屏
vanity_assert(count($db->chats) === 1 && $db->chats[0]['type'] === '3' && $db->chats[0]['recv'] === '14', '问心命中玩家发送1条带位置的type=3聊天且单轮不重发');
vanity_assert(strpos($target_pc['logsave'], '问心') !== false, '受击玩家收到被敲开嘴的日志提示');

# 未命中时不触发
$pa_miss = $pa;
unset($pa_miss['tl_confess_done']);
$pa_miss['hitrate_times'] = 0;
vanity_confess_hit($pa_miss, $target_pc, 1);
vanity_assert(count($db->chats) === 1, '攻击未命中时不触发问心');

# 命中种火NPC可触发且带NPC类型头衔
$pa_npc = $pa;
unset($pa_npc['tl_confess_done']);
$fireseed_npc = Array('pid' => 99, 'name' => '安静的篝火', 'nm' => '安静的篝火', 'type' => 92, 'pls' => 21, 'hp' => 500, 'mhp' => 500, 'money' => 100);
vanity_confess_hit($pa_npc, $fireseed_npc, 1);
vanity_assert(count($db->chats) === 2 && $db->chats[1]['recv'] === '21' && strpos($db->chats[1]['send'], '种火') !== false, '问心命中NPC同样发送带位置喊话');

# 切换关闭问心
$club = $pdata['club']; $clbpara = &$pdata['clbpara']; $skillpoint = &$pdata['skillpoint'];
upgclbskills('tl_confess');
vanity_assert(empty($pdata['clbpara']['skillpara']['tl_confess']['active']), '问心可通过技能面板事件正常关闭');
unset($clbpara, $skillpoint);
$clbpara = &$pdata['clbpara']; $skillpoint = &$pdata['skillpoint'];

# 3. 验证「碰瓷」：伪造死讯+遗言、限次2次与怒气校验
$db->users['测试员甲'] = '先走一步，其实没死！';
$recorded_news = Array();
$chat_before = count($db->chats);
$rage_before = $pdata['rage'];
upgclbskills('tl_fakedeath');
vanity_assert(
	$pdata['rage'] === $rage_before - 25
	&& $pdata['clbpara']['skillpara']['tl_fakedeath']['times'] === 1
	&& count($recorded_news) === 1
	&& strpos($recorded_news[0][1], 'death') === 0
	&& count($db->chats) === $chat_before + 1
	&& $db->chats[$chat_before]['msg'] === '先走一步，其实没死！',
	'碰瓷扣除怒气并同步伪造阵亡新闻与聊天栏遗言'
);
upgclbskills('tl_fakedeath');
$rage_after_two = $pdata['rage'];
upgclbskills('tl_fakedeath'); // 第3次应拒绝
vanity_assert($pdata['clbpara']['skillpara']['tl_fakedeath']['times'] === 0 && $pdata['rage'] === $rage_after_two && count($recorded_news) === 2, '碰瓷超过2次上限后拒绝发动且不扣怒气');

# 4. 验证「涂鸦」：写入gamevars、安全转义与分组隔离展示
$_POST['tl_g_head'] = '1';
$_POST['tl_g_tail'] = '6';
$pdata['name'] = '涂鸦客<script>';
upgclbskills('tl_graffiti');
$log = '';
vanity_show_graffiti(5, 0);
vanity_assert(strpos($log, '小心陷阱，千万别吃地上的东西！') !== false && strpos($log, '<script>') === false && strpos($log, '&lt;script&gt;') !== false, '涂鸦正确显示暗语并转义玩家名HTML');
$log = '';
vanity_show_graffiti(5, 3);
vanity_assert($log === '', '不同地图组(pgroup)同编号地点不会串涂鸦');
$pdata['name'] = '测试员甲';
unset($_POST['tl_g_head'], $_POST['tl_g_tail']);

# 5. 验证「腹语」：向非禁区异地投射声源及全禁区保护
$arealist = range(0, count($plsinfo) - 1);
$areanum = 2;
$hack = 0;
$_POST['tl_v_sound'] = 'D';
$recorded_noises = Array();
upgclbskills('tl_ventrilo');
vanity_assert(count($recorded_noises) === 1 && (int)$recorded_noises[0][3] !== (int)$pdata['pls'] && (int)$recorded_noises[0][3] > $areanum, '腹语向非当前且非禁区地点投射声源');
$areanum = count($plsinfo) + 5; // 全部封禁
$rage_pre_lock = $pdata['rage'];
upgclbskills('tl_ventrilo');
vanity_assert($pdata['rage'] === $rage_pre_lock && count($recorded_noises) === 1, '无其他非禁区地点时腹语拒绝发动且不扣怒气');
$areanum = 2;
unset($_POST['tl_v_sound']);

# 6. 验证「诈尸」：布置惊吓盒、自动塞保活纸条、本人不触发、他人中招一次性清除
$corpse = Array(
	'pid' => 3, 'name' => '倒霉路人', 'type' => 0, 'hp' => 0, 'pls' => 5, 'pgroup' => 0,
	'clbpara' => Array(), 'itms1' => 0, 'itms2' => 0, 'itms3' => 0, 'itms4' => 0, 'itms5' => 0, 'itms6' => 0,
);
$pdata['rage'] = 100;
skill_tl_corpsebox_act($corpse);
vanity_assert(!empty($corpse['clbpara']['corpse_prank']) && $corpse['itm1'] === '『写着“看什么看”的纸条』' && $pdata['rage'] === 75, '诈尸成功布置惊吓盒并塞入保活纸条');
skill_tl_corpsebox_act($corpse);
vanity_assert($pdata['rage'] === 75, '同一尸体不可重复布置惊吓盒');

$chat_cnt = count($db->chats);
vanity_corpsebox_check($corpse, $pdata, false);
vanity_assert(!empty($corpse['clbpara']['corpse_prank']) && count($db->chats) === $chat_cnt, '布置者自己翻看尸体不会误触惊吓盒');

$looter = Array('pid' => 4, 'name' => '舔包侠', 'type' => 0, 'hp' => 88, 'pls' => 5);
$recorded_logs = Array();
vanity_corpsebox_check($corpse, $looter, false);
$saved_corpse_para = get_clbpara($db->players[3]['clbpara']);
vanity_assert(
	$looter['hp'] === 88
	&& empty($saved_corpse_para['corpse_prank'])
	&& count($db->chats) === $chat_cnt + 1
	&& $db->chats[$chat_cnt]['type'] === '3'
	&& $db->chats[$chat_cnt]['recv'] === '5'
	&& count($recorded_logs) === 1
	&& $recorded_logs[0]['pid'] === 1,
	'他人翻看尸体触发零伤害惊吓、红字暴露位置、通知布置者并一次性清除机关'
);
vanity_corpsebox_check($corpse, $looter, false);
vanity_assert(count($db->chats) === $chat_cnt + 1, '惊吓盒清除后再次翻看不会重复触发');

# 7. 验证「冠名」：贴牌不改名、Tooltip无裸span、埋雷/吃毒/易手武器击杀均播报赞助广告
$pdata['itm1'] = '★阔剑地雷★'; $pdata['itmk1'] = 'TN'; $pdata['itme1'] = 800; $pdata['itms1'] = 1; $pdata['itmsk1'] = ''; $pdata['itmpara1'] = '';
$pdata['itm2'] = '毒面包'; $pdata['itmk2'] = 'PH'; $pdata['itme2'] = 50; $pdata['itms2'] = 1; $pdata['itmsk2'] = ''; $pdata['itmpara2'] = '';
$pdata['itm3'] = '美工刀'; $pdata['itmk3'] = 'WK'; $pdata['itme3'] = 32; $pdata['itms3'] = 10; $pdata['itmsk3'] = ''; $pdata['itmpara3'] = '';
$pdata['rage'] = 100;

foreach (Array(1, 2, 3) as $slot_idx) {
	$_POST['tl_sp_slot'] = (string)$slot_idx;
	upgclbskills('tl_sponsor');
}
unset($_POST['tl_sp_slot']);
vanity_assert($pdata['itm1'] === '★阔剑地雷★' && $pdata['rage'] === 40, '冠名不改变物品原名并正确扣除怒气');

$tip_text = parse_itmpara_tooltip($pdata['itmpara3'], 'W');
vanity_assert(strpos($tip_text, '荣誉冠名: 由「测试员甲」独家赞助出品') !== false && strpos($tip_text, '<span') === false, '冠名Tooltip正常格式化且无未解析HTML标签');

# 埋设冠名地雷保留itmpara
item_trap(1, $pdata);
vanity_assert(count($db->maptraps) === 1 && !empty($db->maptraps[0]['itmpara']), '埋设冠名地雷时maptrap保留itmpara');
$chat_cnt = count($db->chats);
vanity_broadcast_sponsor($db->maptraps[0]['itm'], $db->maptraps[0]['itmpara'], '测试员甲', true);
vanity_assert(count($db->chats) === $chat_cnt + 1 && $db->chats[$chat_cnt]['send'] === '【模因植入广告】', '冠名陷阱触发时插播模因赞助广告');

# 食用冠名毒补给触发赞助广告
unset($clbpara, $skillpoint);
$victim = $pdata;
$victim['pid'] = 5; $victim['name'] = '试毒员'; $victim['hp'] = 200; $victim['clbpara'] = Array('skill' => Array());
$chat_cnt = count($db->chats);
item_poison(2, $victim);
vanity_assert(count($db->chats) === $chat_cnt + 1 && strpos($db->chats[$chat_cnt]['msg'], '毒面包') !== false, '食用冠名毒物时插播赞助广告');

# 他人使用冠名武器完成击杀必播广告
$killer = Array('pid' => 6, 'name' => '拾荒者', 'type' => 0, 'nick' => 0, 'wep_name' => '美工刀', 'weppara' => $pdata['itmpara3']);
$dead_npc = Array('pid' => 70, 'name' => '路边杂兵', 'type' => 90, 'pls' => 5, 'state' => 0);
$chat_cnt = count($db->chats);
pre_kill_events($killer, $dead_npc, 1, 'K');
$last_chat = end($db->chats);
vanity_assert($last_chat['send'] === '【模因植入广告】' && strpos($last_chat['msg'], '测试员甲') !== false, '他人持冠名遗物击杀NPC时必插播原冠名者广告');

# 8. 验证「墓志铭」：吃补给与扑空统计、阵亡发讣告与落墓碑、防重复触发
$pdata['hp'] = 100; $pdata['mhp'] = 300; $pdata['sp'] = 50; $pdata['msp'] = 200;
$pdata['itm4'] = '面包'; $pdata['itmk4'] = 'HH'; $pdata['itme4'] = 50; $pdata['itms4'] = 2;
$pdata['itm5'] = '矿泉水'; $pdata['itmk5'] = 'HS'; $pdata['itme5'] = 50; $pdata['itms5'] = 1;
item_recovery_health(4, $pdata);
item_recovery_stamina(5, $pdata);
$pdata['clbpara']['vanity_empty_sch'] = 17;
$pdata['money'] = 4321;

$chat_cnt = count($db->chats);
$item_cnt = count($db->mapitems);
$dummy_killer = Array('pid' => 0, 'name' => '', 'type' => 1, 'clbpara' => Array());
check_death_events($dummy_killer, $pdata, 0);
vanity_trigger_epitaph($pdata); // 重入防重验证
vanity_assert(
	count($db->chats) === $chat_cnt + 1
	&& $db->chats[$chat_cnt]['send'] === '【礼仪部讣告】'
	&& strpos($db->chats[$chat_cnt]['msg'], '17 次') !== false
	&& strpos($db->chats[$chat_cnt]['msg'], '2 口') !== false
	&& strpos($db->chats[$chat_cnt]['msg'], '4321 元') !== false,
	'墓志铭在真实阵亡时播报准确的扑空/进食/遗产统计且不重复播报'
);
vanity_assert(
	count($db->mapitems) === $item_cnt + 1
	&& $db->mapitems[$item_cnt]['itm'] === '『测试员甲的纪念墓碑』'
	&& (int)$db->mapitems[$item_cnt]['pls'] === 5
	&& strpos($db->mapitems[$item_cnt]['itmpara'], '碑文：') !== false,
	'墓志铭在阵亡地点生成带碑文lore的纪念墓碑'
);

echo "All vanity skillbooks tests passed!\n";
?>
