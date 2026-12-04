<?php
if(!defined('IN_GAME')) exit('Access Denied');

/**
 * 纯 PHP 等距像素城市全景合成器（零 gd 扩展依赖，仅使用标准库与 zlib）。
 * 从受访问保护的 tiles.pack.php 读取已裁切图块，在不透明地面与道路水系底图上组合 >=20 个部件，
 * 输出单张合规静态 PNG 至 gamedata/city_cache/city_{uid}.png，并返回前端交互菱形网格坐标。
 */
function build_city_layout_metrics($grid_size)
{
	$n = max(3, min(7, (int)$grid_size));
	$tile_w = 104;
	$tile_h = 52;
	$half_w = 52;
	$half_h = 26;
	$pad_x = 84;
	$pad_top = 122;
	$pad_bot = 46;
	$width = 2 * $pad_x + 2 * $n * $half_w;
	$height = $pad_top + 2 * $n * $half_h + $pad_bot;
	$origin_x = (int)($width / 2);
	$origin_y = $pad_top;

	$cells = array();
	for($r = 0; $r < $n; $r++) {
		for($c = 0; $c < $n; $c++) {
			$cx = $origin_x + ($c - $r) * $half_w;
			$cy = $origin_y + ($c + $r + 1) * $half_h;
			$cells[$r.','.$c] = array(
				'r' => $r, 'c' => $c,
				'cx' => $cx, 'cy' => $cy,
				'top_y' => $cy - $half_h,
				'bot_y' => $cy + $half_h,
				'left_x' => $cx - $half_w,
				'right_x' => $cx + $half_w,
				'water' => ($n >= 5 && $c === $n - 1),
				'hill' => ($n >= 6 && $r === 0),
			);
		}
	}
	return array(
		'grid_size' => $n,
		'width' => $width,
		'height' => $height,
		'tile_w' => $tile_w,
		'tile_h' => $tile_h,
		'half_w' => $half_w,
		'half_h' => $half_h,
		'origin_x' => $origin_x,
		'origin_y' => $origin_y,
		'cells' => $cells,
	);
}

function build_city_fill_span(&$rows, $w, $h, $y, $x0, $x1, $rgb3)
{
	if($y < 0 || $y >= $h) return;
	if($x0 < 0) $x0 = 0;
	if($x1 >= $w) $x1 = $w - 1;
	if($x0 > $x1) return;
	$cnt = $x1 - $x0 + 1;
	$rows[$y] = substr_replace($rows[$y], str_repeat($rgb3, $cnt), $x0 * 3, $cnt * 3);
}

function build_city_fill_diamond(&$rows, $w, $h, $cx, $cy, $hw, $hh, $rgb3)
{
	for($dy = -$hh; $dy <= $hh; $dy++) {
		$span = (int)floor($hw * (1.0 - abs($dy) / max(1, $hh)));
		build_city_fill_span($rows, $w, $h, $cy + $dy, $cx - $span, $cx + $span, $rgb3);
	}
}

function build_city_blit_rle(&$rows, $w, $h, $fp, $meta, $dest_x, $dest_y)
{
	if(!$fp || !$meta || $meta['len'] <= 0) return;
	fseek($fp, $meta['off']);
	$buf = fread($fp, $meta['len']);
	$len = strlen($buf);
	$pos = 0;
	while($pos + 7 <= $len) {
		$hdr = unpack('n3v/Cm', substr($buf, $pos, 7));
		$pos += 7;
		$sy = $hdr['v1'];
		$sx = $hdr['v2'];
		$cnt = $hdr['v3'];
		$mode = $hdr['m'];
		$py = $dest_y + $sy;
		$px = $dest_x + $sx;

		if($mode === 1) {
			$byte_len = $cnt * 3;
			if($pos + $byte_len > $len) break;
			if($py >= 0 && $py < $h && $px + $cnt > 0 && $px < $w) {
				$clip_l = $px < 0 ? -$px : 0;
				$clip_r = ($px + $cnt > $w) ? ($px + $cnt - $w) : 0;
				$use_cnt = $cnt - $clip_l - $clip_r;
				if($use_cnt > 0) {
					$slice = substr($buf, $pos + $clip_l * 3, $use_cnt * 3);
					$rows[$py] = substr_replace($rows[$py], $slice, ($px + $clip_l) * 3, $use_cnt * 3);
				}
			}
			$pos += $byte_len;
		} else {
			$byte_len = $cnt * 4;
			if($pos + $byte_len > $len) break;
			if($py >= 0 && $py < $h) {
				$row = $rows[$py];
				for($k = 0; $k < $cnt; $k++) {
					$tx = $px + $k;
					if($tx < 0 || $tx >= $w) continue;
					$boff = $pos + $k * 4;
					$sr = ord($buf[$boff]);
					$sg = ord($buf[$boff + 1]);
					$sb = ord($buf[$boff + 2]);
					$sa = ord($buf[$boff + 3]);
					$roff = $tx * 3;
					$dr = ord($row[$roff]);
					$dg = ord($row[$roff + 1]);
					$db = ord($row[$roff + 2]);
					$inv = 255 - $sa;
					$row[$roff]     = chr((int)(($sr * $sa + $dr * $inv) / 255));
					$row[$roff + 1] = chr((int)(($sg * $sa + $dg * $inv) / 255));
					$row[$roff + 2] = chr((int)(($sb * $sa + $db * $inv) / 255));
				}
				$rows[$py] = $row;
			}
			$pos += $byte_len;
		}
	}
}

function build_city_encode_png($rows, $w, $h)
{
	$raw = '';
	for($y = 0; $y < $h; $y++) {
		$raw .= "\x00".$rows[$y];
	}
	$idat = gzcompress($raw, 6);
	$chunk = function($tag, $body) {
		$crc = crc32($tag.$body);
		if($crc < 0) $crc += 4294967296;
		return pack('N', strlen($body)).$tag.$body.pack('N', $crc);
	};
	$ihdr = pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0);
	return "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IDAT', $idat).$chunk('IEND', '');
}

function build_city_cache_file($uid)
{
	return GAME_ROOT.'./gamedata/city_cache/city_'.(int)$uid.'.png';
}

function build_render_city_png($state, $uid = 0, $write_disk = true)
{
	static $manifest = null;
	if($manifest === null) {
		$mfile = GAME_ROOT.'./gamedata/build_assets/manifest.php';
		$manifest = is_file($mfile) ? include $mfile : array();
	}
	$pack_file = GAME_ROOT.'./gamedata/build_assets/tiles.pack.php';
	$fp = is_file($pack_file) ? @fopen($pack_file, 'rb') : false;

	$metrics = build_city_layout_metrics($state['grid_size'] ?? 3);
	$w = $metrics['width'];
	$h = $metrics['height'];
	$hw = $metrics['half_w'];
	$hh = $metrics['half_h'];
	$n = $metrics['grid_size'];

	// 1. 不透明暮色湾城天际与大地渐变底板（严守非透明背景规约）
	$rows = array();
	for($y = 0; $y < $h; $y++) {
		$t = $y / max(1, $h - 1);
		if($t < 0.28) {
			$k = $t / 0.28;
			$r = (int)(32 + 34 * $k);
			$g = (int)(44 + 46 * $k);
			$b = (int)(66 + 48 * $k);
		} else {
			$k = ($t - 0.28) / 0.72;
			$r = (int)(98 - 22 * $k);
			$g = (int)(116 - 24 * $k);
			$b = (int)(96 - 20 * $k);
		}
		$rows[$y] = str_repeat(chr($r).chr($g).chr($b), $w);
	}

	// 2. 西部山脉远景护坡（6x6 及以上显露）与岚江水系（5x5 及以上显露）
	$asphalt  = "\x44\x49\x54";
	$sidewalk = "\x9a\x9e\xa6";
	$lot_turf = "\x78\x96\x6e";
	$lot_paved= "\xb2\xb5\xbc";
	$river_c1 = "\x3c\x78\x9e";
	$river_c2 = "\x52\x92\xb8";
	$hill_c   = "\x5d\x75\x58";
	$wall_c   = "\x7c\x7f\x87";
	$lane_mark= "\xe6\xe8\xec";

	// 先铺整座城市台基外扩柏油路框，确保道路自动连通
	build_city_fill_diamond(
		$rows, $w, $h,
		$metrics['origin_x'],
		$metrics['origin_y'] + $n * $hh,
		$n * $hw + 16,
		$n * $hh + 8,
		$sidewalk
	);
	build_city_fill_diamond(
		$rows, $w, $h,
		$metrics['origin_x'],
		$metrics['origin_y'] + $n * $hh,
		$n * $hw + 10,
		$n * $hh + 5,
		$asphalt
	);

	// 岚江外侧连贯河道带 (grid >= 5)
	if($n >= 5) {
		$c_start = $metrics['cells']['0,'.($n - 1)];
		$c_end = $metrics['cells'][($n - 1).','.($n - 1)];
		$steps = $n * 6;
		for($s = -2; $s <= $steps + 2; $s++) {
			$u = $s / max(1, $steps);
			$rcx = (int)round($c_start['cx'] + ($c_end['cx'] - $c_start['cx']) * $u + 42);
			$rcy = (int)round($c_start['cy'] + ($c_end['cy'] - $c_start['cy']) * $u + 21);
			build_city_fill_diamond($rows, $w, $h, $rcx - 3, $rcy - 2, 24, 12, $wall_c);
			build_city_fill_diamond($rows, $w, $h, $rcx, $rcy, 22, 11, (($s % 3) === 0) ? $river_c2 : $river_c1);
		}
	}
	// 西部山坡挡土墙带 (grid >= 6)
	if($n >= 6) {
		for($c = 0; $c < $n; $c++) {
			$hc = $metrics['cells']['0,'.$c];
			build_city_fill_diamond($rows, $w, $h, $hc['cx'] - 28, $hc['cy'] - 16, 30, 14, $hill_c);
			build_city_fill_span($rows, $w, $h, $hc['cy'] - 10, $hc['cx'] - 38, $hc['cx'] - 8, $wall_c);
		}
	}

	// 3. 绘制每个街区格的路沿、人行道与空地草坪（道路包围每格，零手动修路负担）
	$occupied = array();
	$placed_by_anchor = array();
	foreach(($state['buildings'] ?? array()) as $bid => $b) {
		if($b['row'] === null || $b['col'] === null) continue;
		$bw = (int)($b['w'] ?? 1);
		$bh = (int)($b['h'] ?? 1);
		for($dr = 0; $dr < $bh; $dr++) {
			for($dc = 0; $dc < $bw; $dc++) {
				$occupied[($b['row'] + $dr).','.($b['col'] + $dc)] = $bid;
			}
		}
		// 多格建筑取最前排底角 (row+bh-1, col+bw-1) 作为等距画家算法基准
		$front_r = $b['row'] + $bh - 1;
		$front_c = $b['col'] + $bw - 1;
		$placed_by_anchor[$front_r.','.$front_c] = $b;
	}

	foreach($metrics['cells'] as $key => $cell) {
		$cx = $cell['cx'];
		$cy = $cell['cy'];
		// 外圈柏油马路（每格四周自然留出 8px 双车道路网）
		build_city_fill_diamond($rows, $w, $h, $cx, $cy, $hw, $hh, $asphalt);
		// 白色车道虚线点缀
		if((($cell['r'] + $cell['c']) % 2) === 0) {
			build_city_fill_span($rows, $w, $h, $cy - $hh + 3, $cx - 3, $cx + 3, $lane_mark);
		}
		// 街区人行道台基
		build_city_fill_diamond($rows, $w, $h, $cx, $cy, $hw - 6, $hh - 3, $sidewalk);
		// 街区内部地皮（已建铺设平整混凝土底，未建保留绿茵待开发地块）
		$inner = isset($occupied[$key]) ? $lot_paved : ($cell['water'] ? "\x72\x9c\x8c" : $lot_turf);
		build_city_fill_diamond($rows, $w, $h, $cx, $cy, $hw - 9, $hh - 5, $inner);
	}

	// 4. 按等距深度 (r + c 从小到大) 依次绘制街景树木、路灯、汽车与全部建筑主图块
	if($fp) {
		for($depth = 0; $depth <= 2 * ($n - 1); $depth++) {
			for($r = 0; $r < $n; $r++) {
				$c = $depth - $r;
				if($c < 0 || $c >= $n) continue;
				$key = $r.','.$c;
				$cell = $metrics['cells'][$key];

				// 空闲地块自动点缀小树林或街灯汽车，保证开局 3x3 也拥有 20+ 丰富像素构件
				if(!isset($occupied[$key])) {
					$hash = ($r * 7 + $c * 13 + $n) % 5;
					if($hash <= 1 && isset($manifest['prop_tree2'])) {
						$pm = $manifest['prop_tree2'];
						build_city_blit_rle($rows, $w, $h, $fp, $pm, $cell['cx'] - $pm['ax'] - 8, $cell['cy'] - $pm['ay'] + 2);
					} elseif($hash === 2 && isset($manifest['prop_cherry'])) {
						$pm = $manifest['prop_cherry'];
						build_city_blit_rle($rows, $w, $h, $fp, $pm, $cell['cx'] - $pm['ax'] + 6, $cell['cy'] - $pm['ay'] + 3);
					}
					if(isset($manifest['prop_lamp'])) {
						$lm = $manifest['prop_lamp'];
						build_city_blit_rle($rows, $w, $h, $fp, $lm, $cell['cx'] - $hw + 10, $cell['cy'] - $lm['ay']);
					}
					continue;
				}

				if(isset($placed_by_anchor[$key])) {
					$b = $placed_by_anchor[$key];
					$bw = (int)($b['w'] ?? 1);
					$bh = (int)($b['h'] ?? 1);
					// 计算多格占地在等距空间中的底边几何中心
					$top_cell = $metrics['cells'][$b['row'].','.$b['col']];
					$bot_cell = $cell;
					$center_x = (int)(($top_cell['cx'] + $bot_cell['cx']) / 2);
					$foot_y = $bot_cell['bot_y'] - 6;

					// 多格奇观先铺连片园区广场底板，消除内部马路割裂
					if($bw > 1 || $bh > 1) {
						$mid_y = (int)(($top_cell['top_y'] + $bot_cell['bot_y']) / 2);
						build_city_fill_diamond($rows, $w, $h, $center_x, $mid_y, $bw * $hw - 6, $bh * $hh - 3, $lot_paved);
					}

					$sp_id = $b['sprite'] ?? 'shop_1a';
					if(isset($manifest[$sp_id])) {
						$sm = $manifest[$sp_id];
						build_city_blit_rle($rows, $w, $h, $fp, $sm, $center_x - $sm['ax'], $foot_y - $sm['ay']);
					}

					// 随建筑星级在街角自动增添路灯、行道树与停靠车辆，体现升密繁荣感
					$lvl = (int)($b['level'] ?? 1);
					if(isset($manifest['prop_lamp'])) {
						$lm = $manifest['prop_lamp'];
						build_city_blit_rle($rows, $w, $h, $fp, $lm, $bot_cell['left_x'] + 9, $bot_cell['cy'] + 2 - $lm['ay']);
					}
					if($lvl >= 2 && isset($manifest['prop_car1'])) {
						$cm = $manifest[(($r + $c) % 2 === 0) ? 'prop_car1' : 'prop_car2'];
						build_city_blit_rle($rows, $w, $h, $fp, $cm, $bot_cell['right_x'] - 16 - $cm['ax'], $bot_cell['cy'] + 8 - $cm['ay']);
					}
					if($lvl >= 3 && isset($manifest['prop_cherry'])) {
						$tm = $manifest[(($b['type'] ?? '') === 'edu' || ($b['type'] ?? '') === 'park') ? 'prop_cherry' : 'prop_tree2'];
						build_city_blit_rle($rows, $w, $h, $fp, $tm, $bot_cell['left_x'] + 18 - $tm['ax'], $bot_cell['cy'] - 4 - $tm['ay']);
					}
				}
			}
		}
		fclose($fp);
	}

	$png = build_city_encode_png($rows, $w, $h);
	if($write_disk && $uid > 0) {
		$dest = build_city_cache_file($uid);
		$dir = dirname($dest);
		if(!is_dir($dir)) @mkdir($dir, 0777, true);
		$tmp = $dest.'.'.getmypid().'.tmp';
		if(@file_put_contents($tmp, $png) !== false) {
			@rename($tmp, $dest);
		}
	}
	return $png;
}
