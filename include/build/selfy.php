<?php
if(!defined('IN_GAME')) exit('Access Denied');

const BUILD_SELFY_SLOTS = array(
	'hair', 'face', 'top', 'bottom', 'coat', 'shoe', 'hat',
	'accef', 'accen', 'acceh', 'back', 'bg', 'fg', 'ffg', 'motion'
);

const BUILD_BREEDABLE_SLOTS = array(
	'hair', 'face', 'top', 'bottom', 'coat', 'shoe', 'hat',
	'accef', 'accen', 'acceh', 'back', 'motion'
);

function build_config($reset = false)
{
	static $cfg = null;
	if($cfg !== null && !$reset) return $cfg;
	$file = function_exists('config') ? config('buildcfg', 1) : GAME_ROOT.'./gamedata/cache/buildcfg_1.php';
	$loaded = is_file($file) ? include $file : array();
	$cfg = is_array($loaded) ? $loaded : array();

	// 允许部署环境在 config.inc.php 或环境变量中覆写（含显式设为空串 '' 强制走纯本地兜底）
	if(array_key_exists('build_selfy_url', $GLOBALS) && is_string($GLOBALS['build_selfy_url'])) {
		$cfg['selfy_url'] = $GLOBALS['build_selfy_url'];
	} elseif(($env_url = getenv('DTS_SELFY_URL')) !== false) {
		$cfg['selfy_url'] = (string)$env_url;
	}
	if(array_key_exists('build_selfy_public_url', $GLOBALS) && is_string($GLOBALS['build_selfy_public_url'])) {
		$cfg['selfy_public_url'] = $GLOBALS['build_selfy_public_url'];
	} elseif(($env_pub = getenv('DTS_SELFY_PUBLIC_URL')) !== false) {
		$cfg['selfy_public_url'] = (string)$env_pub;
	}
	if(array_key_exists('build_selfy_token', $GLOBALS) && is_string($GLOBALS['build_selfy_token'])) {
		$cfg['selfy_token'] = $GLOBALS['build_selfy_token'];
	} elseif(($env_tok = getenv('DTS_SELFY_TOKEN')) !== false) {
		$cfg['selfy_token'] = (string)$env_tok;
	}

	$cfg['selfy_url'] = rtrim(trim((string)($cfg['selfy_url'] ?? '')), '/');
	$pub = rtrim(trim((string)($cfg['selfy_public_url'] ?? '')), '/');
	$cfg['selfy_public_url'] = $pub !== '' ? $pub : $cfg['selfy_url'];
	if($cfg['selfy_url'] === '') $cfg['selfy_public_url'] = $pub; // 允许仅开本地渲染或完全无外部工坊
	return $cfg;
}

function build_selfy_studio_url($sf1_code)
{
	$cfg = build_config();
	$base = $cfg['selfy_public_url'] ?? '';
	if($base === '' || !preg_match('/\Ahttps?:\/\//i', $base)) return '';
	$items = build_selfy_decode($sf1_code);
	unset($items['bg']);
	$canonical = build_selfy_encode($items);
	return $base.'/#look='.rawurlencode($canonical);
}

function build_selfy_encode($items)
{
	if(!is_array($items)) throw new InvalidArgumentException('纸娃娃部件结构无效。');
	$unknown = array_diff(array_keys($items), BUILD_SELFY_SLOTS);
	if($unknown) throw new InvalidArgumentException('包含未知的纸娃娃槽位。');
	$mask = 0;
	$body = '';
	foreach(BUILD_SELFY_SLOTS as $idx => $slot) {
		if(isset($items[$slot]) && $items[$slot] !== null && $items[$slot] !== '') {
			$val = $items[$slot];
			if((!is_int($val) && !ctype_digit((string)$val))) throw new InvalidArgumentException('纸娃娃部件编号无效。');
			$id = (int)$val;
			$min = ($slot === 'motion') ? 0 : 1;
			if($id < $min || $id > 2147483647) throw new InvalidArgumentException('纸娃娃部件编号超出范围。');
			$mask |= (1 << $idx);
			$body .= pack('N', $id);
		}
	}
	$packet = pack('n', $mask).$body;
	$crc = crc32($packet);
	if($crc < 0) $crc += 4294967296;
	$raw = $packet.pack('N', $crc);
	return 'SF1-'.rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

function build_selfy_decode($code)
{
	if(!is_string($code)) throw new InvalidArgumentException('分享码格式无效。');
	$code = trim($code);
	if(strlen($code) > 92 || !preg_match('/\ASF([0-9]+)-([A-Za-z0-9_-]{8,})\z/i', $code, $m)) {
		throw new InvalidArgumentException('分享码格式无效。');
	}
	if($m[1] !== '1') throw new InvalidArgumentException('不支持的分享码版本。');
	$payload = $m[2];
	if(strlen($payload) % 4 === 1) throw new InvalidArgumentException('分享码长度已损坏。');
	$padded = strtr($payload, '-_', '+/').str_repeat('=', (4 - strlen($payload) % 4) % 4);
	$raw = base64_decode($padded, true);
	if($raw === false || strlen($raw) < 6) throw new InvalidArgumentException('分享码解码失败。');
	if(rtrim(strtr(base64_encode($raw), '+/', '-_'), '=') !== $payload) {
		throw new InvalidArgumentException('分享码编码不规范。');
	}
	$packet = substr($raw, 0, -4);
	$crc = crc32($packet);
	if($crc < 0) $crc += 4294967296;
	if(pack('N', $crc) !== substr($raw, -4)) throw new InvalidArgumentException('分享码校验和不匹配。');
	$mask = unpack('n', substr($packet, 0, 2))[1];
	if(($mask >> count(BUILD_SELFY_SLOTS)) !== 0) throw new InvalidArgumentException('分享码槽位掩码无效。');
	$bits = 0;
	for($i = 0; $i < count(BUILD_SELFY_SLOTS); $i++) if($mask & (1 << $i)) $bits++;
	if(strlen($packet) !== 2 + 4 * $bits) throw new InvalidArgumentException('分享码内容长度不匹配。');
	$items = array();
	$off = 2;
	foreach(BUILD_SELFY_SLOTS as $idx => $slot) {
		if($mask & (1 << $idx)) {
			$id = unpack('N', substr($packet, $off, 4))[1];
			$min = ($slot === 'motion') ? 0 : 1;
			if($id < $min || $id > 2147483647) throw new InvalidArgumentException('分享码部件值越界。');
			$items[$slot] = (int)$id;
			$off += 4;
		}
	}
	return $items;
}

function build_selfy_seeds()
{
	static $seeds = null;
	if($seeds === null) {
		$seeds = require GAME_ROOT.'./include/build/selfy_seeds.php';
	}
	return $seeds;
}

function build_selfy_local_random_items($color = '', $rarity = 'N')
{
	$seeds = build_selfy_seeds();
	$gen = $seeds['general'];
	$themed = ($color !== '' && isset($seeds['by_color'][$color])) ? $seeds['by_color'][$color] : array();
	$theme_chance = ($rarity === 'SSR') ? 85 : (($rarity === 'SR') ? 60 : 35);

	$chances = array(
		'hair' => 100, 'face' => 100, 'top' => 100, 'bottom' => 100, 'shoe' => 100,
		'hat' => ($rarity === 'SSR' ? 80 : 50),
		'coat' => ($rarity === 'SSR' ? 55 : 25),
		'back' => ($rarity === 'SSR' ? 75 : ($rarity === 'SR' ? 45 : 22)),
		'accef' => 20, 'accen' => 38, 'acceh' => 38, 'motion' => 45,
	);
	$items = array();
	foreach($chances as $slot => $pct) {
		if(random_int(1, 100) > $pct) continue;
		$pool = (!empty($themed[$slot]) && random_int(1, 100) <= $theme_chance) ? $themed[$slot] : ($gen[$slot] ?? array());
		if($pool) $items[$slot] = (int)$pool[random_int(0, count($pool) - 1)];
	}
	return $items;
}

function build_selfy_random_code($color = '', $rarity = 'N')
{
	$cfg = build_config();
	$base = $cfg['selfy_url'] ?? '';
	$local_seed = build_selfy_local_random_items($color, $rarity);

	// 当配置了远端 Selfy 服务时，优先调用其 /api/random-look（锁定空背景，SSR 锁定主题发色/上衣保神韵）
	if($base !== '' && preg_match('/\Ahttps?:\/\//i', $base) && empty($GLOBALS['BUILD_TEST_OFFLINE'])) {
		$req_items = array();
		$locked = array('bg');
		if($rarity === 'SSR' && isset($local_seed['hair'])) {
			$req_items['hair'] = $local_seed['hair'];
			$locked[] = 'hair';
		}
		$payload = json_encode(array('items' => (object)$req_items, 'locked' => $locked));
		$ctx = stream_context_create(array(
			'http' => array(
				'method' => 'POST',
				'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
				'content' => $payload,
				'timeout' => max(1, min(5, (int)($cfg['selfy_timeout'] ?? 3))),
				'ignore_errors' => true,
			),
		));
		$resp = @file_get_contents($base.'/api/random-look', false, $ctx);
		if(is_string($resp) && $resp !== '') {
			$json = json_decode($resp, true);
			if(is_array($json) && !empty($json['items']) && is_array($json['items'])) {
				$clean = array();
				foreach($json['items'] as $k => $v) {
					if($k !== 'bg' && in_array($k, BUILD_SELFY_SLOTS, true)) $clean[$k] = (int)$v;
				}
				if(!empty($clean['hair']) && !empty($clean['top'])) {
					return build_selfy_encode($clean);
				}
			}
		}
	}

	return build_selfy_encode($local_seed);
}

function build_selfy_breed_codes($code_a, $code_b, $locked_slots = array())
{
	$a = build_selfy_decode($code_a);
	$b = build_selfy_decode($code_b);
	unset($a['bg'], $b['bg']);
	$locked_map = array();
	foreach($locked_slots as $entry) {
		if(is_string($entry) && in_array($entry, BUILD_BREEDABLE_SLOTS, true)) {
			$locked_map[$entry] = 'a';
			continue;
		}
		if(!is_array($entry) || empty($entry['slot']) || !in_array($entry['slot'], BUILD_BREEDABLE_SLOTS, true)) {
			throw new InvalidArgumentException('锁定的遗传部位无效。');
		}
		$locked_map[$entry['slot']] = (($entry['from'] ?? 'a') === 'b') ? 'b' : 'a';
	}
	if(count($locked_map) > 2) throw new InvalidArgumentException('最多同时锁定 2 个遗传部位。');

	$child = array();
	$seeds = build_selfy_seeds()['general'];
	foreach(BUILD_BREEDABLE_SLOTS as $slot) {
		if(isset($locked_map[$slot])) {
			$src = ($locked_map[$slot] === 'b') ? $b : $a;
			if(isset($src[$slot])) $child[$slot] = $src[$slot];
			continue;
		}
		// 5% 微小概率在子代上发生良性外观新突变（仅针对饰品/动作，核心部位稳定遗传父母）
		if(in_array($slot, array('hat', 'accef', 'accen', 'acceh', 'back', 'motion'), true) && random_int(1, 100) <= 6 && !empty($seeds[$slot])) {
			$child[$slot] = (int)$seeds[$slot][random_int(0, count($seeds[$slot]) - 1)];
			continue;
		}
		$pick_a = (random_int(0, 1) === 0);
		$primary = $pick_a ? $a : $b;
		$secondary = $pick_a ? $b : $a;
		if(isset($primary[$slot])) {
			$child[$slot] = $primary[$slot];
		} elseif(isset($secondary[$slot]) && in_array($slot, array('hair', 'face', 'top', 'bottom', 'shoe'), true)) {
			$child[$slot] = $secondary[$slot];
		}
	}
	foreach(array('hair', 'face', 'top', 'bottom', 'shoe') as $req) {
		if(empty($child[$req]) && !empty($seeds[$req])) {
			$child[$req] = (int)$seeds[$req][0];
		}
	}
	return build_selfy_encode($child);
}

function build_selfy_cache_path($canonical_code, $ext = 'png')
{
	$hash = sha1($canonical_code);
	return GAME_ROOT.'./gamedata/selfy_cache/'.substr($hash, 0, 2).'/'.$hash.'.'.$ext;
}

function build_selfy_unlink_if_unused($code, $keep_codes = array())
{
	try {
		$items = build_selfy_decode($code);
		unset($items['bg']);
		$canonical = build_selfy_encode($items);
	} catch(Throwable $e) {
		return;
	}
	if(in_array($canonical, $keep_codes, true) || in_array($code, $keep_codes, true)) return;
	foreach(array('webp', 'png') as $ext) {
		$path = build_selfy_cache_path($canonical, $ext);
		if(is_file($path)) @unlink($path);
	}
}

/**
 * 本地零依赖唯一小种火形象生成器（Fallback SVG）。
 * 当未配置 selfy_url 或远端渲染器不可用时，严格按 SF1 各个槽位的整数 ID 确定性绘制：
 * 发型轮廓、刘海、发色、瞳型、瞳色、表情、上装、下装、外套、头饰、背饰、手持灵火与姿态倾角。
 * 保证无外部服务时依然千人千面，且遗传合成锁定部位在视觉上 100% 精确继承！
 */
function build_selfy_fallback_svg($items, $canonical_code = '')
{
	if(is_string($items)) {
		if($canonical_code === '') $canonical_code = $items;
		$items = build_selfy_decode($items);
	}
	$hair_id = (int)($items['hair'] ?? 1001);
	$face_id = (int)($items['face'] ?? 2001);
	$top_id = (int)($items['top'] ?? 3001);
	$bot_id = (int)($items['bottom'] ?? 4001);
	$shoe_id = (int)($items['shoe'] ?? 5001);
	$coat_id = (int)($items['coat'] ?? 0);
	$hat_id = (int)($items['hat'] ?? 0);
	$back_id = (int)($items['back'] ?? 0);
	$accef_id = (int)($items['accef'] ?? 0);
	$accen_id = (int)($items['accen'] ?? 0);
	$acceh_id = (int)($items['acceh'] ?? 0);
	$motion_id = (int)($items['motion'] ?? 0);

	$hair_palettes = array(
		array('#2e3346', '#464e68', '#707b9c'), array('#f2d7b6', '#d8b084', '#fff0db'),
		array('#6e473b', '#946251', '#bc8773'), array('#c94a5a', '#9c3040', '#f07b8a'),
		array('#4e7eb8', '#33598a', '#82b3eb'), array('#548c6e', '#38664e', '#84bfa0'),
		array('#8e6bb5', '#65468a', '#b898de'), array('#e0e4f0', '#b4bcd4', '#ffffff'),
		array('#e88b5a', '#ba6338', '#ffb68c'), array('#305966', '#1d3b45', '#588c9c'),
		array('#d9689a', '#a84472', '#ffa1c8'), array('#b59b52', '#877032', '#e3ca7d'),
		array('#45354f', '#2a1e33', '#735b82'), array('#5cb8b2', '#398a85', '#96e6e0'),
		array('#9e3b33', '#6e211b', '#cf635a'), array('#758299', '#505b70', '#a6b4cc'),
	);
	$eye_colors = array(
		'#d9485f', '#3b82c4', '#4ca66b', '#d99b26', '#8a56b5',
		'#36a3a8', '#cc5c8a', '#52658c', '#e06d3b', '#698f3f',
		'#993d4b', '#4763b8',
	);
	$cloth_palettes = array(
		array('#354259', '#232c3d', '#e8edf5'), array('#8c2d3b', '#5e1a24', '#f7e6e8'),
		array('#2e6b5e', '#1c473e', '#e3f5f0'), array('#5c467a', '#3c2b54', '#efebf7'),
		array('#b87d3b', '#825421', '#fcf3e6'), array('#3b6e9c', '#244869', '#e6f1fa'),
		array('#dedede', '#b0b5c2', '#384259'), array('#2b2d38', '#181921', '#d9b25f'),
		array('#a64d79', '#732e50', '#faebf2'), array('#4f6b3a', '#334723', '#eef5e6'),
		array('#c45a45', '#8c3827', '#fcf0ed'), array('#467385', '#2b4b59', '#e8f4f7'),
	);
	$skin_tones = array(
		array('#ffe5d4', '#f2c6ad'), array('#fff0e5', '#f5d3be'),
		array('#f7d7c1', '#e3b598'), array('#fce8dc', '#ebc5b0'),
	);

	$hp = $hair_palettes[abs($hair_id * 7 + intdiv($hair_id, 13)) % count($hair_palettes)];
	$ec = $eye_colors[abs($face_id * 5 + intdiv($face_id, 7)) % count($eye_colors)];
	$ec2 = (($face_id % 17) === 0) ? $eye_colors[($face_id + 5) % count($eye_colors)] : $ec; // 稀有异色瞳基因
	$tp = $cloth_palettes[abs($top_id * 3 + intdiv($top_id, 11)) % count($cloth_palettes)];
	$bp = $cloth_palettes[abs($bot_id * 5 + intdiv($bot_id, 9)) % count($cloth_palettes)];
	$cp = $coat_id ? $cloth_palettes[abs($coat_id * 11) % count($cloth_palettes)] : $tp;
	$hatp = $hat_id ? $cloth_palettes[abs($hat_id * 13) % count($cloth_palettes)] : $tp;
	$sk = $skin_tones[abs($face_id) % count($skin_tones)];

	$tilt = ($motion_id > 0) ? (($motion_id % 5) - 2) * 2.2 : 0;
	$bob_y = ($motion_id > 0) ? (($motion_id % 3) - 1) * 3 : 0;
	$hair_back_style = abs($hair_id) % 6;
	$bang_style = abs(intdiv($hair_id, 6)) % 5;
	$eye_style = abs($face_id) % 4;
	$mouth_style = abs(intdiv($face_id, 4)) % 4;
	$top_style = abs($top_id) % 5;
	$bot_style = abs($bot_id) % 4;
	$hat_style = $hat_id ? (abs($hat_id) % 5 + 1) : 0;
	$back_style = $back_id ? (abs($back_id) % 4 + 1) : 0;

	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 260 380" width="260" height="380">';
	$svg .= '<defs>';
	$svg .= '<radialGradient id="aura" cx="50%" cy="46%" r="48%"><stop offset="0%" stop-color="'.$hp[2].'" stop-opacity="0.30"/><stop offset="100%" stop-color="'.$tp[0].'" stop-opacity="0"/></radialGradient>';
	$svg .= '<linearGradient id="hairG" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="'.$hp[2].'"/><stop offset="35%" stop-color="'.$hp[0].'"/><stop offset="100%" stop-color="'.$hp[1].'"/></linearGradient>';
	$svg .= '</defs>';

	// 柔和地面投影与微光灵晕
	$svg .= '<ellipse cx="130" cy="350" rx="54" ry="12" fill="#0b0f19" opacity="0.32"/>';
	$svg .= '<circle cx="130" cy="180" r="112" fill="url(#aura)"/>';

	$svg .= '<g transform="translate(0,'.$bob_y.') rotate('.$tilt.',130,210)" stroke="#1a1d29" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round">';

	// 1. 背饰槽 (back)
	if($back_style === 1) { // 小恶魔/妖精光翼
		$svg .= '<path d="M98,195 C52,155 40,210 82,232 C62,248 76,272 104,242 Z" fill="'.$hp[2].'" fill-opacity="0.82"/>';
		$svg .= '<path d="M162,195 C208,155 220,210 178,232 C198,248 184,272 156,242 Z" fill="'.$hp[2].'" fill-opacity="0.82"/>';
	} elseif($back_style === 2) { // 大飘带披风
		$svg .= '<path d="M92,186 L68,312 L108,298 L130,315 L152,298 L192,312 L168,186 Z" fill="'.$tp[1].'"/>';
	} elseif($back_style === 3) { // 背后环绕火轮星环
		$svg .= '<circle cx="130" cy="175" r="76" fill="none" stroke="'.$hp[2].'" stroke-width="3.5" stroke-dasharray="10 6"/>';
	} elseif($back_style === 4) { // 书包/机械匣
		$svg .= '<rect x="82" y="188" width="96" height="68" rx="10" fill="'.$bp[0].'"/>';
	}

	// 2. 后发轮廓 (hair back)
	if($hair_back_style === 0) { // 短发波波
		$svg .= '<path d="M74,118 C68,162 78,196 92,202 L168,202 C182,196 192,162 186,118 Z" fill="url(#hairG)"/>';
	} elseif($hair_back_style === 1) { // 及腰直长发
		$svg .= '<path d="M72,115 C64,185 66,265 82,296 L105,284 L130,298 L155,284 L178,296 C194,265 196,185 188,115 Z" fill="url(#hairG)"/>';
	} elseif($hair_back_style === 2) { // 双马尾
		$svg .= '<path d="M78,112 C42,120 34,205 52,262 C64,254 74,235 78,196 Z" fill="url(#hairG)"/>';
		$svg .= '<path d="M182,112 C218,120 226,205 208,262 C196,254 186,235 182,196 Z" fill="url(#hairG)"/>';
		$svg .= '<path d="M78,118 C74,158 82,188 94,194 L166,194 C178,188 186,158 182,118 Z" fill="url(#hairG)"/>';
	} elseif($hair_back_style === 3) { // 蓬松卷发
		$svg .= '<path d="M68,120 C52,168 62,238 86,268 C104,282 156,282 174,268 C198,238 208,168 192,120 Z" fill="url(#hairG)"/>';
	} elseif($hair_back_style === 4) { // 高单马尾/侧马尾
		$svg .= '<path d="M164,88 C212,86 226,165 202,232 C188,218 182,185 174,148 Z" fill="url(#hairG)"/>';
		$svg .= '<path d="M76,118 C72,158 82,188 94,194 L166,194 C178,188 188,158 184,118 Z" fill="url(#hairG)"/>';
	} else { // 双团子头 + 披肩发
		$svg .= '<circle cx="76" cy="82" r="22" fill="url(#hairG)"/><circle cx="184" cy="82" r="22" fill="url(#hairG)"/>';
		$svg .= '<path d="M74,118 C68,175 74,232 90,252 L170,252 C186,232 192,175 186,118 Z" fill="url(#hairG)"/>';
	}

	// 3. 素体腿部与鞋袜 (shoe)
	$sock_col = ($shoe_id % 2 === 0) ? '#f5f6fa' : '#2b2f3d';
	$shoe_col = $cloth_palettes[abs($shoe_id) % count($cloth_palettes)][0];
	$svg .= '<rect x="105" y="266" width="17" height="68" rx="7" fill="'.$sk[0].'"/>';
	$svg .= '<rect x="138" y="266" width="17" height="68" rx="7" fill="'.$sk[0].'"/>';
	$sock_y = ($shoe_id % 3 === 0) ? 282 : 302;
	$svg .= '<rect x="104" y="'.$sock_y.'" width="19" height="'.(336 - $sock_y).'" rx="6" fill="'.$sock_col.'"/>';
	$svg .= '<rect x="137" y="'.$sock_y.'" width="19" height="'.(336 - $sock_y).'" rx="6" fill="'.$sock_col.'"/>';
	$svg .= '<ellipse cx="113" cy="340" rx="14" ry="9" fill="'.$shoe_col.'"/>';
	$svg .= '<ellipse cx="147" cy="340" rx="14" ry="9" fill="'.$shoe_col.'"/>';

	// 4. 下装槽 (bottom)
	if($bot_style === 0) { // 百褶短裙
		$svg .= '<path d="M96,242 L82,284 L178,284 L164,242 Z" fill="'.$bp[0].'"/>';
		$svg .= '<line x1="108" y1="246" x2="100" y2="283" stroke="'.$bp[1].'" stroke-width="2"/>';
		$svg .= '<line x1="130" y1="246" x2="130" y2="283" stroke="'.$bp[1].'" stroke-width="2"/>';
		$svg .= '<line x1="152" y1="246" x2="160" y2="283" stroke="'.$bp[1].'" stroke-width="2"/>';
	} elseif($bot_style === 1) { // 蓬松南瓜裤/灯笼裙
		$svg .= '<path d="M95,242 C76,258 82,288 112,288 L126,278 L134,278 L148,288 C178,288 184,258 165,242 Z" fill="'.$bp[0].'"/>';
	} elseif($bot_style === 2) { // 荷叶边双层长裙
		$svg .= '<path d="M96,240 L74,306 C105,316 155,316 186,306 L164,240 Z" fill="'.$bp[0].'"/>';
		$svg .= '<path d="M80,296 C108,306 152,306 180,296" fill="none" stroke="'.$bp[2].'" stroke-width="3"/>';
	} else { // 修身短裤配皮带
		$svg .= '<path d="M98,242 L96,278 L125,278 L130,264 L135,278 L164,278 L162,242 Z" fill="'.$bp[0].'"/>';
	}

	// 5. 手臂与上装槽 (top) + 外套槽 (coat)
	$svg .= '<path d="M96,190 L74,244 C72,250 80,255 85,249 L104,206 Z" fill="'.$sk[0].'"/>';
	$svg .= '<path d="M164,190 L186,244 C188,250 180,255 175,249 L156,206 Z" fill="'.$sk[0].'"/>';
	$svg .= '<path d="M98,184 L94,248 L166,248 L162,184 Q130,192 98,184 Z" fill="'.$tp[0].'"/>';
	if($top_style === 0) { // 水手领蝴蝶结
		$svg .= '<path d="M98,185 L130,214 L162,185 L150,182 L130,198 L110,182 Z" fill="'.$tp[2].'"/>';
		$svg .= '<polygon points="130,210 116,204 120,220 130,214 140,220 144,204" fill="#d9485f"/>';
	} elseif($top_style === 1) { // 连帽卫衣领与口袋
		$svg .= '<path d="M104,184 Q130,204 156,184" fill="none" stroke="'.$tp[2].'" stroke-width="5"/>';
		$svg .= '<rect x="108" y="220" width="44" height="20" rx="6" fill="'.$tp[1].'"/>';
	} elseif($top_style === 2) { // 哥特前襟系带
		$svg .= '<rect x="116" y="186" width="28" height="60" fill="'.$tp[2].'"/>';
		$svg .= '<line x1="122" y1="196" x2="138" y2="208" stroke="'.$tp[0].'" stroke-width="2"/>';
		$svg .= '<line x1="138" y1="196" x2="122" y2="208" stroke="'.$tp[0].'" stroke-width="2"/>';
	} elseif($top_style === 3) { // 巫女/书院交领
		$svg .= '<line x1="112" y1="184" x2="144" y2="246" stroke="'.$tp[2].'" stroke-width="4"/>';
		$svg .= '<rect x="96" y="236" width="68" height="12" fill="'.$bp[0].'"/>';
	} else { // 泡泡袖小礼服
		$svg .= '<circle cx="94" cy="198" r="13" fill="'.$tp[0].'"/><circle cx="166" cy="198" r="13" fill="'.$tp[0].'"/>';
		$svg .= '<circle cx="130" cy="204" r="4" fill="'.$tp[2].'"/><circle cx="130" cy="222" r="4" fill="'.$tp[2].'"/>';
	}

	if($coat_id > 0) { // 外套开衫/斗篷披肩
		$svg .= '<path d="M95,184 L74,242 L92,256 L108,256 L112,190 Z" fill="'.$cp[0].'"/>';
		$svg .= '<path d="M165,184 L186,242 L168,256 L152,256 L148,190 Z" fill="'.$cp[0].'"/>';
	}

	// 6. 颈饰槽 (accen)
	if($accen_id > 0) {
		$svg .= '<path d="M108,180 Q130,194 152,180 L146,198 Q130,206 114,198 Z" fill="'.$hatp[0].'"/>';
	}

	// 7. 颈部与头部脸型 + 五官 (face)
	$svg .= '<rect x="121" y="168" width="18" height="20" rx="5" fill="'.$sk[1].'"/>';
	$svg .= '<path d="M78,122 C78,78 182,78 182,122 C182,158 158,176 130,176 C102,176 78,158 78,122 Z" fill="'.$sk[0].'"/>';
	// 腮红
	$svg .= '<ellipse cx="98" cy="148" rx="9" ry="4.5" fill="#ff8da1" opacity="0.48" stroke="none"/>';
	$svg .= '<ellipse cx="162" cy="148" rx="9" ry="4.5" fill="#ff8da1" opacity="0.48" stroke="none"/>';

	// 眼睛
	if($eye_style === 3) { // 俏皮单眨眼
		$svg .= '<path d="M94,136 Q105,128 116,136" fill="none" stroke="#1a1d29" stroke-width="3.2"/>';
	} else {
		$ry = ($eye_style === 1) ? 10 : 13;
		$svg .= '<ellipse cx="105" cy="136" rx="10.5" ry="'.$ry.'" fill="#ffffff" stroke-width="2.2"/>';
		$svg .= '<ellipse cx="106" cy="137" rx="7.5" ry="'.($ry - 2).'" fill="'.$ec.'" stroke="none"/>';
		$svg .= '<circle cx="106" cy="138" r="3.5" fill="#1a1d29" stroke="none"/>';
		$svg .= '<circle cx="102" cy="132" r="3.0" fill="#ffffff" stroke="none"/>';
	}
	$ry2 = ($eye_style === 1) ? 10 : 13;
	$svg .= '<ellipse cx="155" cy="136" rx="10.5" ry="'.$ry2.'" fill="#ffffff" stroke-width="2.2"/>';
	$svg .= '<ellipse cx="154" cy="137" rx="7.5" ry="'.($ry2 - 2).'" fill="'.$ec2.'" stroke="none"/>';
	$svg .= '<circle cx="154" cy="138" r="3.5" fill="#1a1d29" stroke="none"/>';
	$svg .= '<circle cx="150" cy="132" r="3.0" fill="#ffffff" stroke="none"/>';

	// 嘴巴
	if($mouth_style === 0) {
		$svg .= '<path d="M124,157 Q130,163 136,157" fill="none" stroke="#a34b56" stroke-width="2.4"/>';
	} elseif($mouth_style === 1) { // 猫嘴 :3
		$svg .= '<path d="M122,157 Q126,162 130,157 Q134,162 138,157" fill="none" stroke="#a34b56" stroke-width="2.2"/>';
	} elseif($mouth_style === 2) { // 开心微张口
		$svg .= '<path d="M124,155 Q130,166 136,155 Z" fill="#e06c78" stroke="#8c3540" stroke-width="1.8"/>';
	} else { // 无口安静风
		$svg .= '<line x1="126" y1="158" x2="134" y2="158" stroke="#a34b56" stroke-width="2.2"/>';
	}

	// 8. 面饰槽 (accef: 眼镜/贴纸)
	if($accef_id > 0) {
		if(($accef_id % 2) === 0) {
			$svg .= '<circle cx="105" cy="136" r="14" fill="none" stroke="#42495c" stroke-width="2.2"/>';
			$svg .= '<circle cx="155" cy="136" r="14" fill="none" stroke="#42495c" stroke-width="2.2"/>';
			$svg .= '<line x1="119" y1="136" x2="141" y2="136" stroke="#42495c" stroke-width="2.2"/>';
		} else {
			$svg .= '<polygon points="168,146 171,151 176,151 172,154 174,159 168,156 162,159 164,154 160,151 165,151" fill="#ffd166" stroke="none"/>';
		}
	}

	// 9. 前刘海与鬓发 (hair front)
	if($bang_style === 0) { // 齐刘海姬发鬓
		$svg .= '<path d="M74,118 C76,72 184,72 186,118 L182,162 L170,158 L170,120 L90,120 L90,158 L78,162 Z" fill="url(#hairG)"/>';
	} elseif($bang_style === 1) { // 碎刘海 + 呆毛
		$svg .= '<path d="M130,72 C124,52 142,46 146,60" fill="none" stroke="'.$hp[0].'" stroke-width="4"/>';
		$svg .= '<path d="M74,118 C78,70 182,70 186,118 L176,150 L166,116 L150,128 L138,112 L126,128 L110,114 L94,126 L84,150 Z" fill="url(#hairG)"/>';
	} elseif($bang_style === 2) { // 斜分长刘海
		$svg .= '<path d="M74,120 C76,70 184,70 186,120 L176,156 L166,122 C142,126 114,116 92,102 L86,156 Z" fill="url(#hairG)"/>';
	} elseif($bang_style === 3) { // 中分空气刘海
		$svg .= '<path d="M74,120 C76,70 184,70 186,120 L178,158 C170,122 152,104 130,100 C108,104 90,122 82,158 Z" fill="url(#hairG)"/>';
	} else { // 精灵露额碎发
		$svg .= '<path d="M75,116 C78,68 182,68 185,116 L174,136 L158,108 L130,124 L102,108 L86,136 Z" fill="url(#hairG)"/>';
	}

	// 10. 头饰/帽子槽 (hat)
	if($hat_style === 1) { // 大蝴蝶结发箍
		$svg .= '<polygon points="130,74 100,56 106,86 130,78 154,86 160,56" fill="'.$hatp[0].'"/>';
	} elseif($hat_style === 2) { // 贝雷帽
		$svg .= '<ellipse cx="136" cy="76" rx="48" ry="18" transform="rotate(-10,136,76)" fill="'.$hatp[0].'"/>';
	} elseif($hat_style === 3) { // 小魔女尖帽
		$svg .= '<ellipse cx="130" cy="84" rx="58" ry="12" fill="'.$hatp[1].'"/>';
		$svg .= '<path d="M96,82 L134,26 L164,82 Z" fill="'.$hatp[0].'"/>';
	} elseif($hat_style === 4) { // 筑城小安全帽/猫耳帽
		$svg .= '<polygon points="88,84 96,54 116,74" fill="'.$hatp[0].'"/><polygon points="172,84 164,54 144,74" fill="'.$hatp[0].'"/>';
	} elseif($hat_style === 5) { // 发光小皇冠/发卡
		$svg .= '<polygon points="110,74 115,54 130,66 145,54 150,74" fill="#ffd166"/>';
	}

	// 11. 手持/伴生灵火球 (acceh + 种火本源标识)
	$wisp_col = ($acceh_id > 0) ? $eye_colors[abs($acceh_id) % count($eye_colors)] : $hp[2];
	$svg .= '<g transform="translate(204,218)" stroke="none">';
	$svg .= '<circle cx="0" cy="0" r="16" fill="'.$wisp_col.'" opacity="0.32"/>';
	$svg .= '<path d="M0,-16 C9,-6 12,6 0,13 C-12,6 -9,-6 0,-16 Z" fill="'.$wisp_col.'" stroke="#1a1d29" stroke-width="2"/>';
	$svg .= '<circle cx="0" cy="2" r="4.5" fill="#ffffff"/>';
	$svg .= '</g>';

	$svg .= '</g></svg>';
	return $svg;
}
