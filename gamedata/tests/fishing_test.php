<?php

if (PHP_SAPI !== 'cli') {
	exit('CLI only');
}
if (!defined('IN_GAME')) {
	define('IN_GAME', true);
}
if (!defined('CURSCRIPT')) {
	define('CURSCRIPT', 'game');
}
if (!defined('GAME_ROOT')) {
	define('GAME_ROOT', dirname(__DIR__, 2) . '/');
}
if (!defined('TEMPLATEID')) {
	define('TEMPLATEID', 1);
}
if (!defined('TPLDIR')) {
	define('TPLDIR', './templates/default');
}

$gamecfg = 1;
$ending_routes_v2 = 1;
$club_skills = 2;
$groomid = 0;
$tablepre = 'test_';
$gtablepre = 'test_';
$now = 10000;
$weather = 0;
$corpseprotect = 10;
$nosta = '∞';
$log = '';
$cmd = '';
$mode = 'command';
$command = '';
$gamevars = array();

include GAME_ROOT . 'gamedata/cache/resources_1.php';
include GAME_ROOT . 'gamedata/cache/gamecfg_1.php';
require_once GAME_ROOT . 'include/global.func.php';
require_once GAME_ROOT . 'include/template.func.php';
require_once GAME_ROOT . 'include/game/ending_routes.func.php';
require_once GAME_ROOT . 'include/game/severe_status.func.php';
require_once GAME_ROOT . 'include/talent.func.php';
require_once GAME_ROOT . 'include/game/race.func.php';
require_once GAME_ROOT . 'include/game/fishing.func.php';
require_once GAME_ROOT . 'include/game/item.nouveau_booster1.php';
require_once GAME_ROOT . 'include/game/item.recovery.php';

class FishingTestResult
{
	public $rows = array();
	public $idx = 0;
	public function __construct($rows = array())
	{
		$this->rows = array_values($rows);
	}
}

class FishingTestDb
{
	public $queries = array();
	public $fireseed_count = 0;
	public $corpses = array();
	public $updated_corpse_pls = array();
	public $mapitems = array();

	public function query($sql)
	{
		$this->queries[] = $sql;
		if (strpos($sql, 'type=92') !== false) {
			$rows = array();
			for ($i = 0; $i < $this->fireseed_count; $i++) {
				$rows[] = array('pid' => 900 + $i);
			}
			return new FishingTestResult($rows);
		}
		if (strpos($sql, 'SELECT pid,name FROM') !== false && strpos($sql, 'hp<=0') !== false) {
			return new FishingTestResult($this->corpses);
		}
		if (preg_match('/UPDATE .*players SET pls=(\d+) WHERE pid=(\d+)/', $sql, $m)) {
			$this->updated_corpse_pls[(int)$m[2]] = (int)$m[1];
			return true;
		}
		return new FishingTestResult();
	}

	public function num_rows($res)
	{
		return ($res instanceof FishingTestResult) ? count($res->rows) : 0;
	}

	public function fetch_array($res)
	{
		if (!($res instanceof FishingTestResult) || !isset($res->rows[$res->idx])) {
			return false;
		}
		return $res->rows[$res->idx++];
	}

	public function data_seek($res, $idx)
	{
		if ($res instanceof FishingTestResult) {
			$res->idx = $idx;
		}
	}

	public function array_insert($table, $data)
	{
		$this->mapitems[] = array('table' => $table, 'data' => $data);
		return true;
	}
}

$db = new FishingTestDb();

function fish_assert($cond, $msg)
{
	if (!$cond) {
		throw new RuntimeException('FAIL: ' . $msg);
	}
	echo 'PASS: ' . $msg . "\n";
}

function make_fisher($overrides = array())
{
	$base = array(
		'pid' => 1, 'name' => 'Fisher', 'type' => 0, 'race' => 0, 'club' => 0, 'nick' => 0,
		'pls' => 19, 'pgroup' => 0, 'horizon' => 0, 'state' => 3, 'pose' => 0, 'tactic' => 0,
		'hp' => 250, 'mhp' => 1000, 'sp' => 150, 'msp' => 600, 'ss' => 20, 'mss' => 100,
		'att' => 100, 'def' => 100, 'lvl' => 5, 'rage' => 10, 'rp' => 80, 'money' => 100, 'inf' => '',
		'wp' => 20, 'wk' => 20, 'wg' => 20, 'wc' => 20, 'wd' => 20, 'wf' => 20,
		'wep' => '拳头', 'wepk' => 'WN', 'wepe' => 0, 'weps' => '∞', 'wepsk' => '', 'weppara' => '',
		'arb' => '内衣', 'arbk' => 'DN', 'arbe' => 0, 'arbs' => '∞', 'arbsk' => '', 'arbpara' => '',
		'arh' => '', 'arhk' => '', 'arhe' => 0, 'arhs' => 0, 'arhsk' => '', 'arhpara' => '',
		'ara' => '', 'arak' => '', 'arae' => 0, 'aras' => 0, 'arask' => '', 'arapara' => '',
		'arf' => '', 'arfk' => '', 'arfe' => 0, 'arfs' => 0, 'arfsk' => '', 'arfpara' => '',
		'art' => '', 'artk' => '', 'arte' => 0, 'arts' => 0, 'artsk' => '', 'artpara' => '',
		'endtime' => 10000,
		'clbpara' => array('randver1' => 64, 'randver2' => 128, 'randver3' => 512),
	);
	for ($i = 0; $i <= 6; $i++) {
		$base['itm'.$i] = '';
		$base['itmk'.$i] = '';
		$base['itme'.$i] = 0;
		$base['itms'.$i] = 0;
		$base['itmsk'.$i] = '';
		$base['itmpara'.$i] = '';
	}
	return array_merge($base, $overrides);
}

// 1. 验证配置完整性与合法 itmk 类型前缀（彻底杜绝 XX/未定义类型占位符残留）
$cfg = fishing_cfg(true);
$valid_itmk_regex = '/^(HH|HS|HB|HR|HM|HT|PB|PH|PS|WP|WK|WG|WC|WD|WF|WB|WJ|WKP|WCP|WDG|WCF|WGK|WKF|WFK|WDF|DA|DB|DH|DF|A|AA|TN|GB|GBr|GBi|GBh|GBe|GA|BE|BR|B|Ca|Cp|Cu|Ci|Ce|Cw|C|MA|MD|ME|MS|MH|MV|VV|VP|VK|VG|VC|VD|VF|VS|X|Y|Z|p|ygo|ss|🎲|🎆H|🎆O|🎆V|🎆D|🎆B|🎆C)$/';
foreach ($cfg['fishing_items'] as $nm => $def) {
	fish_assert(preg_match($valid_itmk_regex, $def[0]) === 1, "物品 {$nm} 的类型码 {$def[0]} 合法有效");
	fish_assert($def[0] !== 'XX', "物品 {$nm} 不再误用结局道具码 XX");
	fish_assert($def[4] > 0, "物品 {$nm} 权重为正数");
}
foreach ($cfg['fishing_places'] as $plc => $pool) {
	foreach ($pool as $nm) {
		fish_assert(isset($cfg['fishing_items'][$nm]), "地图 {$plc} 奖池物品 {$nm} 已在主表定义");
	}
}
foreach ($cfg['fishing_bay_places'] as $plc => $pool) {
	foreach ($pool as $nm) {
		fish_assert(isset($cfg['fishing_items'][$nm]), "湾城水域 {$plc} 奖池物品 {$nm} 已在主表定义");
	}
}

// 2. 验证地图判定、静养医院覆盖、旧规则集英灵殿隔离与旱地强钓配置旋钮
$p = make_fisher();
foreach (array(11, 19, 32, 3, 4, 7, 12, 15, 16, 24, 29, 34) as $water_pls) {
	$p['pls'] = $water_pls;
	fish_assert(can_fishing($water_pls, $p), "标准水域与静养医院 pls={$water_pls} 可正常垂钓");
}
foreach (array(123, 124, 127, 129) as $bay_pls) {
	$p_bay = make_fisher(array('pgroup' => 3, 'pls' => $bay_pls));
	fish_assert(can_fishing($bay_pls, $p_bay), "湾城投影水域 pls={$bay_pls} 可正常垂钓");
}

// 关闭四路线时 pls=34（旧英灵殿）不作为代码洪流水域
$ending_routes_v2 = 0;
$p34 = make_fisher(array('pls' => 34));
fish_assert(!can_fishing(34, $p34), '旧规则集下 pls=34 英灵殿不误判为代码洪流水域');
$ending_routes_v2 = 1;

// 旱地（如 pls=1 端点）默认不可钓，装备『姜太公的直钩』可强钓，开启旋钮后按模式放行
$p_dry = make_fisher(array('pls' => 1));
fish_assert(!can_fishing(1, $p_dry), '默认配置下无水陆地 pls=1 不可徒手垂钓');
$p_dry_rod = make_fisher(array('pls' => 1, 'ara' => '《小黄的钓鱼竿》', 'arak' => 'DA', 'arae' => 50, 'aras' => 70));
fish_assert(!can_fishing(1, $p_dry_rod), '默认配置下普通钓竿不可在无水陆地旱地垂钓');
$p_straight = make_fisher(array('pls' => 1, 'ara' => '『姜太公的直钩』', 'arak' => 'DA', 'arae' => 180, 'aras' => 80, 'arask' => 'Z'));
fish_assert(can_fishing(1, $p_straight), '装备『姜太公的直钩』可在任意无水陆地强行垂钓');

$GLOBALS['fishing_dryland_mode'] = 1;
fish_assert(!can_fishing(1, $p_dry), 'dryland_mode=1 时徒手仍不可旱地垂钓');
fish_assert(can_fishing(1, $p_dry_rod), 'dryland_mode=1 时装备普通钓竿允许旱地强钓');
$GLOBALS['fishing_dryland_mode'] = 2;
fish_assert(can_fishing(1, $p_dry), 'dryland_mode=2 时徒手也允许旱地强钓');
unset($GLOBALS['fishing_dryland_mode']);

// 3. 验证 20 秒判定、静养推进恶伤诅咒调息、水窝枯竭曲线与 15 分钟挂机收益边界
mt_srand(42);
$p_rest = make_fisher(array('pls' => 19, 'state' => 3));
severe_apply_curse($p_rest, 'weakness');
start_fishing($p_rest);
fish_assert($mode === 'fishing' && !empty($p_rest['clbpara']['fishing']), '精灵中心静养成功进入钓鱼状态');

// 推进 60 秒（3 竿），关闭随机大动静以精确检验常规咬钩与调息推进
$GLOBALS['fishing_chaos_chance'] = 0;
$now += 60;
check_fishing($p_rest);
$first_batch = count($p_rest['clbpara']['fishing']['caught_items']);
fish_assert($first_batch >= 1, '60 秒（3 竿）在首竿保底加成下稳定获得渔获');
fish_assert(($p_rest['clbpara']['severe_rest_elapsed'] ?? 0) === $first_batch * 12, '静养中每次咬钩准确推进 +12 秒恶伤/诅咒调息进度');

// 原地结束再重开，水窝计数不重置；继续挂满 15 分钟（900s = 45 竿），验证水窝枯竭生效且总产出受控
end_fishing($p_rest);
$spot_before = $p_rest['clbpara']['fishing_spot']['count'];
fish_assert($spot_before >= 1, '收竿后保留当前地点水窝已钓计数');
fish_assert($p_rest['itm1'] === '鱼篓子' && $p_rest['itmk1'] === 'Z', '空背包收竿直接将鱼篓子放入包裹槽 1');

$p_rest['state'] = 3;
start_fishing($p_rest);
fish_assert($p_rest['clbpara']['fishing_spot']['count'] === $spot_before, '同地点重开钓鱼不会重置水窝枯竭计数');
$now += 900;
check_fishing($p_rest);
$afk_catches = count($p_rest['clbpara']['fishing']['caught_items']);
fish_assert(!empty($p_rest['clbpara']['fishing_spot']['warn_empty']), '连续挂机 15 分钟触发水窝彻底枯竭提示');
fish_assert($afk_catches < 22, "水窝枯竭有效压制 15 分钟纯挂机总产出（实测 {$afk_catches} 件，远低于主动探索）");
end_fishing($p_rest);
fish_assert($p_rest['itm1'] === '鱼篓子' && empty($p_rest['itm2']), '二次收竿自动归并进背包内已有鱼篓子而非新建第二个鱼篓');
unset($GLOBALS['fishing_chaos_chance']);

// 4. 验证灵子视界双层水面与存活种火啄漂口哨
mt_srand(77);
$GLOBALS['fishing_chaos_chance'] = 0;
$db->fireseed_count = 3;
$p_spirit = make_fisher(array('pls' => 7, 'horizon' => 1, 'state' => 1));
$log = '';
start_fishing($p_spirit);
$now += 160;
check_fishing($p_spirit);
$spirit_names = array_column($p_spirit['clbpara']['fishing']['caught_items'], 'name');
$has_ember_or_song = false;
foreach ($spirit_names as $snm) {
	if (strpos($snm, '◆') !== false || strpos($snm, '【') !== false || $snm === '灵子水母护盾' || $snm === '✦ЦВЙΨХЩΗЖФ✦') {
		$has_ember_or_song = true;
		break;
	}
}
fish_assert($has_ember_or_song, '灵子视界成功从暗流池捞出余烬/焰火/歌词卡/护盾');
fish_assert(strpos($log, '口哨') !== false || strpos($log, '哨音') !== false, '同地图存在存活种火时触发种火语啄漂口哨演出');
$db->fireseed_count = 0;
unset($GLOBALS['fishing_chaos_chance']);

// 5. 验证『姜太公的直钩』绝不出普通鱼鲜
mt_srand(123);
$GLOBALS['fishing_chaos_chance'] = 0;
$p_hook = make_fisher(array('pls' => 15, 'ara' => '『姜太公的直钩』', 'arak' => 'DA', 'arae' => 180, 'aras' => 80, 'arask' => 'Z'));
start_fishing($p_hook);
$now += 200;
check_fishing($p_hook);
foreach ($p_hook['clbpara']['fishing']['caught_items'] as $ci) {
	fish_assert(!fishing_is_cookable_fish($ci['name']), "『姜太公的直钩』绝不钓上普通鱼鲜（实出：{$ci['name']}）");
}
unset($GLOBALS['fishing_chaos_chance']);

// 6. 验证水下大动静：探雷/鱼人拆水雷 vs 无防护炸至 1 血不死，浮尸挂钩过滤 254 销毁区
$p_lowhp = make_fisher(array('pls' => 12, 'hp' => 50));
$p_lowhp['clbpara']['fishing'] = array('start_time' => $now, 'last_check_time' => $now, 'caught_items' => array());
$db->corpses = array(array('pid' => 55, 'name' => 'DeadGuy'));
for ($k = 0; $k < 40; $k++) {
	fishing_trigger_chaos_event($p_lowhp, $cfg, false);
}
fish_assert($p_lowhp['hp'] >= 1, '无防护残血触发沉底暗雷与恶鱼反咬时严格锁底保留至少 1 HP 不暴毙');
fish_assert(isset($db->updated_corpse_pls[55]) && $db->updated_corpse_pls[55] === 12, '浮尸挂钩事件成功将有效遗体拉至当前钓点');

$p_fishfolk = make_fisher(array('pls' => 12, 'race' => 4, 'hp' => 500));
$p_fishfolk['clbpara']['fishing'] = array('start_time' => $now, 'last_check_time' => $now, 'caught_items' => array());
$disarmed_mine = false;
for ($k = 0; $k < 40; $k++) {
	fishing_trigger_chaos_event($p_fishfolk, $cfg, true);
	foreach ($p_fishfolk['clbpara']['fishing']['caught_items'] as $ci) {
		if ($ci['name'] === '★深水感应水雷★') $disarmed_mine = true;
	}
}
fish_assert($disarmed_mine, '鱼人触发沉底暗雷时免伤并将 ★深水感应水雷★ 反拆入鱼篓');

// 7. 验证鱼篓堆叠、自烤虎河豚剧毒 vs 黑衣组织剔毒炼药、以及代码洪流大排档炖汤
$p_cook = make_fisher(array('pls' => 7, 'club' => 0));
create_fish_basket($p_cook, array(
	array('name' => '清甜溪鲫', 'type' => 'HH', 'effect' => 220, 'quantity' => 1, 'attribute' => ''),
	array('name' => '清甜溪鲫', 'type' => 'HH', 'effect' => 220, 'quantity' => 1, 'attribute' => ''),
	array('name' => '未处理的虎河豚', 'type' => 'PB', 'effect' => 1500, 'quantity' => 1, 'attribute' => ''),
	array('name' => '简易钓竿', 'type' => 'DA', 'effect' => 35, 'quantity' => 40, 'attribute' => ''),
	array('name' => '简易钓竿', 'type' => 'DA', 'effect' => 35, 'quantity' => 40, 'attribute' => ''),
));
$b_items = json_decode($p_cook['itmpara1'], true);
fish_assert(count($b_items) === 4 && (int)$b_items[0]['itms'] === 2, '鱼篓自动叠加同名可堆叠鱼鲜数量，且不会错误叠加两把钓竿耐久');

// 普通社团自烤含虎河豚 -> 剧毒 PB 烤串，保留两把钓竿在篓内
$command = '';
item_nouveau_booster1(1, $p_cook);
fish_assert($mode === 'fish_basket' && $p_cook['clbpara']['fish_basket']['cookable_portions'] === 3, '打开鱼篓正确统计 3 份可料理鱼鲜');
fish_assert(empty($p_cook['clbpara']['fish_basket']['can_stall_soup']), '非代码洪流地点不显示大排档炖汤入口');
$command = 'grill_fish';
item_nouveau_booster1(1, $p_cook);
fish_assert($p_cook['itm2'] === '香气扑鼻但可疑的烤鱼串' && $p_cook['itmk2'] === 'PB', '普通社团自烤混入虎河豚生成剧毒 PB 烤鱼串');
$remain_after_grill = json_decode($p_cook['itmpara1'], true);
fish_assert(count($remain_after_grill) === 2 && $remain_after_grill[0]['itm'] === '简易钓竿', '串烤鲜鱼仅消耗篓中鱼类，完好保留篓内非鱼装备');

// 黑衣组织（club==8）自烤含虎河豚 -> 无毒 HB 烤串 + 提炼出 1 份毒药回鱼篓
$p_black = make_fisher(array('pls' => 7, 'club' => 8));
create_fish_basket($p_black, array(
	array('name' => '清甜溪鲫', 'type' => 'HH', 'effect' => 220, 'quantity' => 1, 'attribute' => ''),
	array('name' => '未处理的虎河豚', 'type' => 'PB', 'effect' => 1500, 'quantity' => 1, 'attribute' => ''),
));
$command = '';
item_nouveau_booster1(1, $p_black);
$command = 'grill_fish';
item_nouveau_booster1(1, $p_black);
fish_assert($p_black['itm2'] === '热腾腾的炭烤鱼串' && $p_black['itmk2'] === 'HB', '黑衣组织自烤虎河豚完美剔毒产出无毒 HB 炭烤鱼串');
$black_basket = json_decode($p_black['itmpara1'], true);
fish_assert(count($black_basket) === 1 && $black_basket[0]['itm'] === '毒药' && $black_basket[0]['itmk'] === 'Y', '黑衣组织剔除虎河豚内脏顺手提炼出 1 份毒药留在鱼篓内');

// 代码洪流（pls==34）动物大排档炖汤：安全去毒 + 暖身清冻毒麻 + 回 50 歌魂
$p_stall = make_fisher(array('pls' => 34, 'pgroup' => 0, 'inf' => 'ipf', 'ss' => 10, 'mss' => 100));
create_fish_basket($p_stall, array(
	array('name' => '未处理的虎河豚', 'type' => 'PB', 'effect' => 1500, 'quantity' => 1, 'attribute' => ''),
));
$command = '';
item_nouveau_booster1(1, $p_stall);
fish_assert(!empty($p_stall['clbpara']['fish_basket']['can_stall_soup']), '代码洪流打开含鱼鱼篓出现动物大排档炖汤选项');
$command = 'soup_fish';
item_nouveau_booster1(1, $p_stall);
fish_assert($p_stall['itm1'] === '『大排档秘制鲜鱼浓汤』' && $p_stall['itmk1'] === 'HB' && (int)$p_stall['itms1'] === 3, '大排档将虎河豚安全炖成 3 碗无毒高恢复浓汤，且空篓自动清理后浓汤落入槽1');
fish_assert($p_stall['inf'] === 'f' && (int)$p_stall['ss'] === 60, '大排档出锅热气当场清除冻伤与中毒（保留普通足伤）并恢复 50 歌魂');

// 满背包下从仍有余物的鱼篓中取出或串烤物品时，不吞掉 itemget() 生成的 $cmd 丢弃/合并界面
$p_full = make_fisher(array(
	'pls' => 7,
	'itm1' => '黄金锦鲤', 'itmk1' => 'HB', 'itme1' => 500, 'itms1' => 1,
	'itm2' => '面包', 'itmk2' => 'HH', 'itme2' => 120, 'itms2' => 1,
	'itm3' => '矿泉水', 'itmk3' => 'HS', 'itme3' => 120, 'itms3' => 1,
	'itm4' => '解毒剂', 'itmk4' => 'Cp', 'itme4' => 1, 'itms4' => 1,
	'itm5' => '烧伤药剂', 'itmk5' => 'Cu', 'itme5' => 1, 'itms5' => 1,
	'itm6' => '麻痹药剂', 'itmk6' => 'Ce', 'itme6' => 1, 'itms6' => 1,
));
create_fish_basket($p_full, array(
	array('name' => '清甜溪鲫', 'type' => 'HH', 'effect' => 220, 'quantity' => 2, 'attribute' => ''),
	array('name' => '简易钓竿', 'type' => 'DA', 'effect' => 35, 'quantity' => 40, 'attribute' => ''),
));
$tplrefresh = 1;
$drop_tpl = GAME_ROOT . './gamedata/templates/1_itemdrop0.tpl.php';
$drop_tpl_existed = file_exists($drop_tpl);
$basket_json = $p_full['itmpara0'];
$before_use = serialize($p_full);
$p_full['clbpara']['fish_basket'] = array('position' => 0);
$command = 'itm0';
$log = '';
item_nouveau_booster1(0, $p_full);
fish_assert($mode === 'command' && $cmd === '' && strpos($log, '拾取') !== false && strpos($log, '置换') !== false
	&& $p_full['itm0'] === '鱼篓子' && serialize($p_full) === $before_use, '满包直接使用鱼篓子时提示拾取或置换，保留背包和手中渔获且不残留错误菜单');
ob_start();
itemget($p_full);
ob_end_clean();
fish_assert(strpos($cmd, 'swapitm1') !== false && $p_full['itmpara0'] === $basket_json, '继续拾取可进入满包置换界面，渔获保持完整');
$cmd = '';
item_recovery_both(1, $p_full);
itemadd($p_full);
$command = 'itm1';
item_nouveau_booster1(1, $p_full);
fish_assert(!$p_full['itms0'] && $p_full['itmpara1'] === $basket_json && $mode === 'fish_basket'
	&& $p_full['clbpara']['fish_basket']['position'] === 1, '腾出背包位置后可正常收下原鱼篓并打开');
ob_start();
$command = 'grill_fish';
item_nouveau_booster1(1, $p_full);
if (ob_get_level() > 0) ob_end_clean();
if (!$drop_tpl_existed && file_exists($drop_tpl)) @unlink($drop_tpl);
fish_assert($p_full['itm0'] === '热腾腾的炭烤鱼串' && !empty($cmd), '满背包串烤且鱼篓未空时保留 itemget 生成的满包置换界面 $cmd');
$cmd = '';

// 8. 验证鱼人食用鱼料理 +30% 回复加成，以及三件新功能道具行为
$p_eat_human = make_fisher(array('race' => 0, 'hp' => 100, 'mhp' => 2000, 'sp' => 100, 'msp' => 2000, 'itm1' => '黄金锦鲤', 'itmk1' => 'HB', 'itme1' => 500, 'itms1' => 1));
item_recovery_both(1, $p_eat_human);
$p_eat_fish = make_fisher(array('race' => 4, 'hp' => 100, 'mhp' => 2000, 'sp' => 100, 'msp' => 2000, 'itm1' => '黄金锦鲤', 'itmk1' => 'HB', 'itme1' => 500, 'itms1' => 1));
item_recovery_both(1, $p_eat_fish);
fish_assert($p_eat_human['hp'] === 600 && $p_eat_fish['hp'] === 750 && $p_eat_fish['sp'] === 750, '鱼人食用鱼类与鱼料理准确享受 +30% 生命体力恢复加成');

$p_items = make_fisher(array(
	'hp' => 200, 'mhp' => 1000, 'sp' => 100, 'msp' => 600, 'rp' => 120, 'money' => 50,
	'itm1' => '湿漉漉的许愿硬币袋', 'itmk1' => 'Y', 'itme1' => 1, 'itms1' => 1,
	'itm2' => '清冽的河水瓶', 'itmk2' => 'Y', 'itme2' => 1, 'itms2' => 1,
	'itm3' => '防水急救包', 'itmk3' => 'Y', 'itme3' => 1, 'itms3' => 1,
));
$command = 'itm1';
item_nouveau_booster1(1, $p_items);
fish_assert($p_items['money'] >= 300 && $p_items['rp'] === 138 && $p_items['itms1'] === 0, '许愿硬币袋正常发放金币、增加报应并消耗');

$command = 'itm2';
item_nouveau_booster1(2, $p_items);
fish_assert($p_items['sp'] === 400 && $p_items['rp'] < 138 && $p_items['itms2'] === 0, '清冽的河水瓶恢复 300 体力、洗涤报应并消耗');

severe_apply($p_items, 'bleeding');
severe_apply($p_items, 'rupture');
$p_items['mhp'] = 850;
$p_items['clbpara']['bleeding_mhp'] = 150;
$command = 'itm3';
item_nouveau_booster1(3, $p_items);
fish_assert(!severe_has($p_items, 'bleeding') && !severe_has($p_items, 'rupture') && $p_items['mhp'] === 1000 && $p_items['hp'] === 1000, '防水急救包治愈内出血与脏器破裂、归还损失生命上限并恢复 800 生命');

// 9. 验证修改过的三个模板编译产物无 PHP 语法错误，并在测后清理临时编译产物
foreach (array('rest', 'fishing', 'fish_basket') as $tpl_name) {
	$objfile = GAME_ROOT . "./gamedata/templates/1_{$tpl_name}.tpl.php";
	$existed = file_exists($objfile);
	parse_template($tpl_name, 1, './templates/default');
	fish_assert(file_exists($objfile), "模板 {$tpl_name}.htm 成功通过 parse_template 编译");
	$lint_out = array();
	$lint_code = 0;
	exec('php -d short_open_tag=1 -l ' . escapeshellarg($objfile) . ' 2>&1', $lint_out, $lint_code);
	if (!$existed && file_exists($objfile)) {
		@unlink($objfile);
	}
	fish_assert($lint_code === 0, "编译后模板 1_{$tpl_name}.tpl.php 通过 PHP 语法校验");
}

echo "All fishing system tests passed.\n";
