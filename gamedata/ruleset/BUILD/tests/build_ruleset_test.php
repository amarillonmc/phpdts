<?php
if (!defined('IN_GAME')) exit('Access Denied');
if (!defined('GAME_ROOT')) define('GAME_ROOT', dirname(__DIR__, 4).DIRECTORY_SEPARATOR);
if (!defined('CURSCRIPT')) define('CURSCRIPT', 'build');

class BuildTestResult {
	public $rows = array();
	public $pos = 0;
	public function __construct($rows = array()) { $this->rows = array_values($rows); }
}

class BuildTestDb {
	public $users = array();
	public $players = array();
	public $affected = 0;
	public $has_citydata = false;
	public $has_boons = true;

	public function query($sql, $silent = '') {
		$this->affected = 0;
		$sql = trim($sql);
		if (strpos($sql, "SHOW COLUMNS FROM test_users LIKE 'citydata'") === 0) {
			return new BuildTestResult($this->has_citydata ? array(array('Field' => 'citydata')) : array());
		}
		if (strpos($sql, "ALTER TABLE test_users ADD citydata MEDIUMTEXT NULL") === 0) {
			$this->has_citydata = true;
			$this->affected = 1;
			return true;
		}
		if (strpos($sql, "SHOW COLUMNS FROM test_users LIKE 'boons'") === 0) {
			return new BuildTestResult($this->has_boons ? array(array('Field' => 'boons')) : array());
		}
		if (strpos($sql, "SHOW COLUMNS FROM test_users LIKE 'paperdoll'") === 0) {
			return new BuildTestResult(array(array('Field' => 'paperdoll')));
		}
		if (strpos($sql, 'LOCK TABLES') === 0 || strpos($sql, 'UNLOCK TABLES') === 0) {
			return true;
		}
		if (preg_match('/^SELECT .* FROM test_users WHERE uid=(\d+)$/', $sql, $m)) {
			$uid = (int)$m[1];
			return new BuildTestResult(isset($this->users[$uid]) ? array($this->users[$uid]) : array());
		}
		if (preg_match('/^SELECT \* FROM test_players WHERE pid=(\d+)$/', $sql, $m)) {
			$pid = (int)$m[1];
			return new BuildTestResult(isset($this->players[$pid]) ? array($this->players[$pid]) : array());
		}
		if (preg_match('/^SELECT name,type,pls,lvl FROM test_players WHERE hp>0 AND pid!=(\d+) AND pgroup=0/', $sql, $m)) {
			$self = (int)$m[1];
			$out = array();
			foreach ($this->players as $pr) {
				if ((int)$pr['hp'] > 0 && (int)$pr['pid'] !== $self && (int)($pr['pgroup'] ?? 0) === 0) $out[] = $pr;
			}
			return new BuildTestResult($out);
		}
		if (preg_match("/^UPDATE test_users SET citydata=X'([0-9a-fA-F]*)',credits=(\d+),credits2=credits2([+-]\d+),achrev=X'([0-9a-fA-F]*)',nicksrev=X'([0-9a-fA-F]*)',boons=X'([0-9a-fA-F]*)',paperdoll=X'([0-9a-fA-F]*)' WHERE uid=(\d+) AND password=X'([0-9a-fA-F]*)' AND groupid>0 AND BINARY COALESCE\(citydata,''\)=X'([0-9a-fA-F]*)' AND credits2>=(\d+)$/", $sql, $m)) {
			$uid = (int)$m[8];
			if (!isset($this->users[$uid])) return true;
			$u = &$this->users[$uid];
			$expect_pw = pack('H*', $m[9]);
			$expect_old = pack('H*', $m[10]);
			$min_qg = (int)$m[11];
			if ((string)$u['password'] === $expect_pw && (int)$u['groupid'] > 0 && (string)($u['citydata'] ?? '') === $expect_old && (int)$u['credits2'] >= $min_qg) {
				$u['citydata'] = pack('H*', $m[1]);
				$u['credits'] = (int)$m[2];
				$u['credits2'] = (int)$u['credits2'] + (int)$m[3];
				$u['achrev'] = pack('H*', $m[4]);
				$u['nicksrev'] = pack('H*', $m[5]);
				$u['boons'] = pack('H*', $m[6]);
				$u['paperdoll'] = pack('H*', $m[7]);
				$this->affected = 1;
			}
			return true;
		}
		if (preg_match('/^UPDATE test_users, test_players SET (.*) WHERE test_users\.uid=(\d+) AND test_players\.pid=(\d+)$/s', $sql, $m)) {
			$sets = $m[1];
			$uid = (int)$m[2];
			$pid = (int)$m[3];
			if (!isset($this->users[$uid], $this->players[$pid])) return false;
			$parts = explode(',', $sets);
			foreach ($parts as $part) {
				if (preg_match("/^test_players\.`(\w+)`=(.+)$/", trim($part), $pm)) {
					$col = $pm[1];
					$rawv = trim($pm[2]);
					$val = (strpos($rawv, "X'") === 0) ? pack('H*', substr($rawv, 2, -1)) : (int)$rawv;
					$this->players[$pid][$col] = $val;
				} elseif (preg_match("/^test_users\.boons=X'([0-9a-fA-F]*)'$/", trim($part), $um)) {
					$this->users[$uid]['boons'] = pack('H*', $um[1]);
				}
			}
			$this->affected = 1;
			return true;
		}
		throw new RuntimeException('Unhandled SQL in BuildTestDb: '.$sql);
	}

	public function num_rows($res) { return ($res instanceof BuildTestResult) ? count($res->rows) : 0; }
	public function fetch_array($res) {
		if (!($res instanceof BuildTestResult) || $res->pos >= count($res->rows)) return false;
		return $res->rows[$res->pos++];
	}
	public function affected_rows() { return $this->affected; }
}

if (!function_exists('roommng_acquire_create_lock')) {
	function roommng_acquire_create_lock() { return 'lock-token'; }
	function roommng_release_create_lock($lock) { return true; }
}
if (!function_exists('config')) {
	function config($file, $cfg = 1) { return GAME_ROOT."gamedata/cache/{$file}_{$cfg}.php"; }
}
if (!function_exists('get_clbpara')) {
	function get_clbpara($raw) {
		if (is_array($raw)) return $raw;
		$d = json_decode((string)$raw, true);
		return is_array($d) ? $d : array();
	}
}
if (!function_exists('get_itmpara')) {
	function get_itmpara($raw) {
		if (is_array($raw)) return $raw;
		$d = json_decode((string)$raw, true);
		return is_array($d) ? $d : array();
	}
}

$gtablepre = 'test_';
$tablepre = 'test_';
$groomid = 0;
$nosta = '∞';
$gamecfg = 1;
$now = 1796342400;
$log = '';
$arealist = range(0, 33);
$areanum = 0;
require GAME_ROOT.'gamedata/cache/resources_1.php';
require_once GAME_ROOT.'include/build/account.php';
require_once GAME_ROOT.'include/game/build_skills.func.php';

$build_checks = 0;
function build_assert($cond, $msg) {
	global $build_checks;
	if (!$cond) {
		fwrite(STDERR, "FAIL: {$msg}\n");
		exit(1);
	}
	$build_checks++;
}

// 1. SF1 编码往返、CRC 防篡改与纸娃娃工坊 URL / 无外部工坊本地兜底测试
$code_a = build_selfy_random_code('R', 1001);
$code_b = build_selfy_random_code('B', 2002);
build_assert($code_a !== $code_b, '不同种子生成的伴生小种火 SF1 外观码互不相同');
$dec_a = build_selfy_decode($code_a);
build_assert(build_selfy_encode($dec_a) === $code_a, 'SF1 外观分享码编解码无损一致');

$tampered = substr($code_a, 0, -2).'AA';
$bad_caught = false;
try { build_selfy_decode($tampered); } catch (InvalidArgumentException $e) { $bad_caught = true; }
build_assert($bad_caught, '篡改 SF1 分享码触发 CRC32 校验拦截');

$GLOBALS['build_selfy_url'] = 'https://selfy.dianbo.me';
$GLOBALS['build_selfy_public_url'] = 'https://selfy.dianbo.me';
build_config(true);
$studio = build_selfy_studio_url($code_a);
build_assert(strpos($studio, 'https://selfy.dianbo.me/#look=SF1-') === 0, '配置纸娃娃工坊地址时正确生成 #look=SF1 跳转链接');

// 测试未配置纸娃娃工坊时的纯本地独立基因兜底
$GLOBALS['build_selfy_url'] = '';
$GLOBALS['build_selfy_public_url'] = '';
build_config(true);
build_assert(build_selfy_studio_url($code_a) === '', '未配置纸娃娃工坊时自动隐藏外部跳转链接');
$svg_a = build_selfy_fallback_svg($code_a);
$svg_b = build_selfy_fallback_svg($code_b);
$svg_a_again = build_selfy_fallback_svg($code_a);
build_assert(strpos($svg_a, '<svg') === 0 && $svg_a === $svg_a_again && $svg_a !== $svg_b, '无外部纸娃娃工坊时本地 SVG 兜底仍保持确定性与个体独一无二性');

// 恢复默认测试配置
unset($GLOBALS['build_selfy_url'], $GLOBALS['build_selfy_public_url']);
build_config(true);

// 2. 孟德尔槽位锁定遗传测试
$child_locked = build_selfy_breed_codes($code_a, $code_b, array('hair', 'top'));
$dec_child = build_selfy_decode($child_locked);
build_assert($dec_child['hair'] === $dec_a['hair'] && $dec_child['top'] === $dec_a['top'], '遗传合成锁定的外观槽位 100% 继承自亲代 A');

// 3. 账户初始化、钻探、被动切糕封顶、扩建、升密、奇观与战备仓库全链路测试
$db = new BuildTestDb();
$udata = array(
	'uid' => 99901,
	'username' => 'build_tester',
	'password' => md5('secret'),
	'groupid' => 1,
	'credits' => 0,
	'credits2' => 800,
	'achrev' => '{}',
	'nicksrev' => '{"nicks":[0]}',
	'boons' => '[]',
	'paperdoll' => '',
	'citydata' => '',
);
$db->users[99901] = $udata;
$cuser = 'build_tester';
$cpass = $udata['password'];

build_ensure_storage();
build_assert($db->has_citydata, '自动检查并补齐 users.citydata 字段');

$st0 = build_request(array('action' => 'status'), $now);
build_assert($st0['grid_size'] === 3 && $st0['version'] === 'Build 0.09', '新账户默认初始化为 3×3 (Build 0.09)');
build_assert(isset($st0['rates']['budget_ph'], $st0['rates']['qiegao_ph'], $st0['rates']['budget_per_hour'], $st0['rates']['qiegao_per_hour']) && $st0['rates']['budget_ph'] > 0 && $st0['rates']['qiegao_ph'] > 0, '实时效率字段前后端键名对齐且非空');
build_assert(count($st0['buildings']) === 2 && count($st0['fireseeds']) === 1, '新账户默认含市政基准桩、1座便利店与1只初始伴生小种火');
$city_png_path = build_city_cache_file(99901);
build_assert(is_file($city_png_path) && substr(file_get_contents($city_png_path), 0, 8) === "\x89PNG\r\n\x1a\n", '纯 PHP 城市全景合成器成功生成合法静态 PNG');

// 免费单抽 + 深层十连精钻
$st1 = build_request(array('action' => 'gacha', 'pool' => 'normal', 'count' => 1), $now);
build_assert($st1['free_pulls_left'] === 0 && $st1['credits2'] === 800 && count($st1['pulled']) === 1, '每日首次常规钻探免费且产出1建筑+1种火');

$st2 = build_request(array('action' => 'gacha', 'pool' => 'deep', 'count' => 10), $now);
$ach_after_pull = json_decode($db->users[99901]['achrev'], true);
$expect_qg_after_10 = !empty($ach_after_pull[663]['l']) ? 610 : 560;
build_assert($st2['credits2'] === $expect_qg_after_10 && count($st2['pulled']) === 10, '深层十连精钻享受八折（240切糕，若首抽即出SSR则同步发放成就663奖励）并产出10组');
$has_sr_plus = false;
foreach ($st2['fireseeds'] as $fs) {
	if ($fs['rarity'] === 'SR' || $fs['rarity'] === 'SSR') $has_sr_plus = true;
}
build_assert($has_sr_plus, '深层十连精钻必定触发 SR+ 伴生小种火保底');

// 验证被动切糕硬顶（推进 36 小时不超过 24 小时封顶，且单日领取不超过 28 切糕）
$raw_city = json_decode($db->users[99901]['citydata'], true);
// 确保商业建筑入驻黄色种火以触发最高切糕速率
$shop_bid = null;
foreach ($raw_city['buildings'] as $bid => $b) {
	if ($b['type'] === 'shop' && $b['row'] !== null) { $shop_bid = $bid; break; }
}
$y_fid = $raw_city['secretary_fid'];
$raw_city['fireseeds'][$y_fid]['color'] = 'Y';
$raw_city['fireseeds'][$y_fid]['output'] = 55;
$raw_city['fireseeds'][$y_fid]['talents'] = array('merchant');
$raw_city['buildings'][$shop_bid]['level'] = 4;
$raw_city['buildings'][$shop_bid]['fireseeds'] = array($y_fid);
// 放置一座教育建筑 + 蓝色种火产出赐福，一座商业/办公 + 白色种火产出限定纸娃娃部件
$edu_b = build_create_building($raw_city, 'edu', 3, false);
$raw_city['buildings'][$edu_b['id']]['row'] = 0;
$raw_city['buildings'][$edu_b['id']]['col'] = 0;
$b_fs = build_create_fireseed($raw_city, 'SR', 'B');
$raw_city['buildings'][$edu_b['id']]['fireseeds'] = array($b_fs['id']);
$raw_city['fireseeds'][$b_fs['id']]['building_id'] = $edu_b['id'];

$off_b = build_create_building($raw_city, 'shop', 4, false);
$raw_city['buildings'][$off_b['id']]['row'] = 0;
$raw_city['buildings'][$off_b['id']]['col'] = 2;
$w_fs = build_create_fireseed($raw_city, 'SR', 'W');
$raw_city['fireseeds'][$w_fs['id']]['craft'] = 50;
$raw_city['fireseeds'][$w_fs['id']]['talents'] = array('mannequin', 'night_watch');
$raw_city['buildings'][$off_b['id']]['fireseeds'] = array($w_fs['id']);
$raw_city['fireseeds'][$w_fs['id']]['building_id'] = $off_b['id'];

$raw_city['budget'] = 120000;
$db->users[99901]['citydata'] = build_json($raw_city);

$later = $now + 36 * 3600;
$st_claim = build_request(array('action' => 'claim'), $later);
build_assert($st_claim['qiegao_claimed_today'] <= $st_claim['qiegao_daily_cap'] && $st_claim['qiegao_daily_cap'] === 28, '单日被动切糕领取严格受每日低保上限(28)封顶保护');
build_assert(count($st_claim['armed_boons']) >= 1, '未建造战备仓储中心时，收取的赐福直接装填进账号待用队列');
build_assert(count($st_claim['unlocked_paperdoll']) >= 1, '白色器物种火长期研发成功解锁湾城限定角色纸娃娃部件');

// 扩建 3×3 -> 4×4 -> 5×5 -> 6×6 -> 7×7 并验证成就 661
$st_exp = build_request(array('action' => 'expand'), $later);
build_assert($st_exp['grid_size'] === 4 && $st_exp['version'] === 'Build 0.16', '成功扩建至 4×4 (Build 0.16)');
$ach_after_4 = json_decode($db->users[99901]['achrev'], true);
$nicks_after_4 = json_decode($db->users[99901]['nicksrev'], true);
$exp_notice_str = implode(' | ', $st_exp['notices'] ?? array());
build_assert(!empty($ach_after_4[661]['l']) && in_array(9361, $nicks_after_4['nicks'], true) && strpos($exp_notice_str, '下层地头蛇') !== false && strpos($exp_notice_str, '+20 切糕') !== false, '扩建至 4×4 按正式成就表授予成就 661【破土动工】(+20切糕)与头衔 9361【下层地头蛇】');

build_request(array('action' => 'expand'), $later);
build_request(array('action' => 'expand'), $later);
$st_7 = build_request(array('action' => 'expand'), $later);
build_assert($st_7['grid_size'] === 7 && $st_7['version'] === 'Build 1.04b6', '成功逐圈扩建至终局规模 7×7 (Build 1.04b6)');

// 测试奇观合筑（2×2 商业街 + 3×3 寂山书院总院靠北山麓约束）与成就 662 / 664
$raw_city = json_decode($db->users[99901]['citydata'], true);
$m1 = build_create_building($raw_city, 'shop', 3, false);
$m2 = build_create_building($raw_city, 'civic', 3, false);
$a1 = build_create_building($raw_city, 'edu', 3, false);
$a2 = build_create_building($raw_city, 'park', 3, false);
$a3 = build_create_building($raw_city, 'res', 3, false);
$wh_b = build_create_building($raw_city, 'func_warehouse', 2, false);
$raw_city['buildings'][$wh_b['id']]['row'] = 5;
$raw_city['buildings'][$wh_b['id']]['col'] = 0;
$db->users[99901]['citydata'] = build_json($raw_city);

$st_w2 = build_request(array('action' => 'fuse_wonder', 'wonder_type' => 'wonder_underlink', 'row' => 3, 'col' => 3), $later);
$ach_after_w2 = json_decode($db->users[99901]['achrev'], true);
build_assert(!empty($ach_after_w2[662]['l']), '合筑并落成 2×2 奇观自动授予成就 662【万家灯火】与头衔 9362');

// 验证寂山书院总院不靠北山麓(row != 0)被拒绝，靠北山麓(row == 0)成功落成并授予成就 664
$edge_blocked = false;
try {
	build_request(array('action' => 'fuse_wonder', 'wonder_type' => 'wonder_jishan', 'row' => 2, 'col' => 2), $later);
} catch (InvalidArgumentException $e) {
	$edge_blocked = true;
}
build_assert($edge_blocked, '寂山书院总院未贴靠北侧西山山麓时正确拦截');

$st_w3 = build_request(array('action' => 'fuse_wonder', 'wonder_type' => 'wonder_jishan', 'row' => 0, 'col' => 3), $later);
$ach_after_w3 = json_decode($db->users[99901]['achrev'], true);
build_assert(!empty($ach_after_w3[664]['l']), '7×7 规模落成 3×3 奇观自动授予成就 664【重构湾城】与头衔 9364');

// 测试 2 合 1 伴生种火遗传合成至 3 代并解锁成就 663【薪火相传】
$raw_city = json_decode($db->users[99901]['citydata'], true);
$pa_fs = build_create_fireseed($raw_city, 'R', 'G');
$pb_fs = build_create_fireseed($raw_city, 'R', 'B');
$raw_city['fireseeds'][$pa_fs['id']]['gen'] = 2;
$raw_city['fireseeds'][$pb_fs['id']]['gen'] = 2;
$db->users[99901]['citydata'] = build_json($raw_city);
$st_breed = build_request(array(
	'action' => 'breed_fireseeds',
	'parent_a' => $pa_fs['id'],
	'parent_b' => $pb_fs['id'],
	'locks' => array('hair'),
), $later);
$ach_after_breed = json_decode($db->users[99901]['achrev'], true);
build_assert(!empty($st_breed['child_id']) && !empty($ach_after_breed[663]['l']), '培育出 3 代伴生小种火自动授予成就 663【薪火相传】与头衔 9363');

// 测试战备仓储中心的撤回、装填队首与拆解
$st_unarm = build_request(array('action' => 'unarm_boon', 'index' => 0), $later);
build_assert(count($st_unarm['warehouse_boons']) === 1, '已建造战备仓储中心时可将待用赐福撤回城内仓库');
$st_arm = build_request(array('action' => 'arm_boon', 'index' => 0), $later);
build_assert(count($st_arm['warehouse_boons']) === 0 && count($st_arm['armed_boons']) >= 1, '可将仓库赐福重新装填至下局队首');

// 4. 大房间一次性赐福入场结算（仅消耗 1 份，测试携带绑定强化套件 + rand_song）
$test_boons = array(
	array(
		'name' => '寂山总院御赐讲义',
		'rarity' => 'SSR',
		'stats' => array('mhp' => 45, 'wp' => 15),
		'item' => array('itm' => '★湾城特制强化套件', 'itmk' => 'Y', 'itme' => 1, 'itms' => 2, 'itmsk' => 'v', 'soulbound' => 1),
		'perk' => 'rand_song',
	),
	array(
		'name' => '备用便当',
		'rarity' => 'N',
		'stats' => array('money' => 200),
	),
);
$db->users[99901]['boons'] = build_json($test_boons);
$player = array(
	'pid' => 501, 'name' => 'build_tester', 'type' => 0, 'pgroup' => 0, 'pls' => 2,
	'hp' => 400, 'mhp' => 400, 'sp' => 400, 'msp' => 400, 'ss' => 0, 'mss' => 0,
	'att' => 100, 'def' => 100, 'lvl' => 5, 'money' => 100, 'rage' => 60, 'skillpoint' => 0,
	'wp' => 20, 'wk' => 20, 'wg' => 20, 'wc' => 20, 'wd' => 20, 'wf' => 20,
	'inf' => 'hb',
	'wep' => '铁管', 'wepk' => 'WP', 'wepe' => 40, 'weps' => 12, 'wepsk' => '',
	'arb' => '校服', 'arbk' => 'DB', 'arbe' => 20, 'arbs' => 10, 'arbsk' => '',
	'itm0' => '', 'itmk0' => '', 'itme0' => 0, 'itms0' => 0, 'itmsk0' => '', 'itmpara0' => '',
	'clbpara' => array(
		'skill' => array('tl_build_turf', 'tl_build_kiosk', 'tl_build_companion', 'tl_build_anchor'),
		'boon_bandage_left' => 1,
		'boon_immune_inf' => 1,
		'boon_escape_doll' => 1,
		'boon_mix_left' => 1,
	),
);
for ($s = 1; $s <= 6; $s++) {
	$player['itm'.$s] = ''; $player['itmk'.$s] = ''; $player['itme'.$s] = 0;
	$player['itms'.$s] = 0; $player['itmsk'.$s] = ''; $player['itmpara'.$s] = '';
}
$db->players[501] = $player;
$db->players[502] = array('pid' => 502, 'name' => 'rival', 'type' => 0, 'pgroup' => 0, 'pls' => 14, 'hp' => 300, 'lvl' => 7);

$boon_notice = account_boon_enter(99901, $player);
build_assert($boon_notice !== '' && $player['mhp'] === 445 && $player['wp'] === 35 && $player['mss'] === 60, '大房间入场正确结算 SSR 赐福属性与歌魂加成');
build_assert($player['itm6'] === '★湾城特制强化套件' && strpos($player['itmsk6'], 'v') !== false, '赐福携带道具自动打上灵魂绑定标记放入背包');
$rem_boons = account_boons_load($db->users[99901]['boons']);
build_assert(count($rem_boons) === 1 && $rem_boons[0]['name'] === '备用便当', '单局入场严格只消耗 1 份赐福，剩余赐福保留给下一局');
build_assert(account_boon_enter(99901, $player) === '', '同一角色重复调用入场结算不会二次消耗下一份赐福');

// 测试 ★湾城特制强化套件 使用
$used_kit = build_up_kit_use(6, $player);
build_assert($used_kit && $player['wepe'] === 65 && $player['weps'] === 22 && $player['itms6'] === 1, '使用湾城特制强化套件提升手持武器效果与耐久');

// 5. 测试四大机制头衔技能 (9361-9364) 与赐福特技
$udata_latest = $db->users[99901];
build_skills_initialize($player, $udata_latest);
build_assert(build_find_rate($player, 60) === 68, '【下层地头蛇】在高校/街巷区域提升 8% 探索发现率');

// 【伴生火苗】12步自动修补装备 + 大房间左下角随行挂件渲染
for ($step = 1; $step <= 12; $step++) build_on_action($player);
build_assert($player['weps'] === 25 && $player['arbs'] === 13, '【伴生火苗】每行动 12 次自动修补武器与身体防具各 3 点有限耐久');
$widget_html = build_bigroom_companion($player);
build_assert(strpos($widget_html, 'build_avatar.php?code=') !== false && strpos($widget_html, '纸娃娃工坊') !== false, '大房间伴生小种火随行挂件正确渲染头像与纸娃娃工坊入口');

// 【街角小卖部】呼叫热便当
$nonce0 = (int)($player['clbpara']['bdskill_nonce'] ?? 0);
build_skill_command($player, 'bdskill_kiosk', array('bdskill_nonce' => $nonce0), false);
build_assert($player['itm1'] === '湾城特制热便当' && $player['rage'] === 40, '【街角小卖部】消耗 20 怒气发放灵魂绑定湾城特制热便当');

// 【天青造城师】锚点架设、攻防 +10% 与跨区折返
$nonce1 = (int)$player['clbpara']['bdskill_nonce'];
build_skill_command($player, 'bdskill_anchor_set', array('bdskill_nonce' => $nonce1), false);
build_assert(build_anchor_att_def($player, 200) === 220, '【天青造城师】身处锚点区域时交战攻防提升 10%');
$player['pls'] = 19;
$player['sp'] = 100;
$nonce2 = (int)$player['clbpara']['bdskill_nonce'];
build_skill_command($player, 'bdskill_anchor_jump', array('bdskill_nonce' => $nonce2), false);
build_assert($player['pls'] === 2 && $player['sp'] > 100, '【天青造城师】成功折返锚点区域并恢复体力');

// 测试异常免疫与替身木偶防死脱身
build_assert(build_boon_immune_inf($player) === 1 && build_boon_immune_inf($player) === 0, '清淤滤毒赐福抵御首次异常后消耗完毕');
$player['hp'] = 0;
build_assert(build_escape_doll_guard($player) === true && $player['hp'] === 1, '替身木偶赐福成功挡下致命伤害保留 1 点生命');

// 清理测试生成的临时城市图片缓存
@unlink($city_png_path);

echo "BUILD mode regression suite passed ({$build_checks} checks).\n";
