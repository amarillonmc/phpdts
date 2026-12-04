<?php
define('CURSCRIPT', 'build_avatar');
require './include/common.inc.php';
require_once GAME_ROOT.'./include/build/selfy.php';

ob_clean();

$raw_code = isset($_GET['code']) && is_string($_GET['code']) ? $_GET['code'] : '';
try {
	$items = build_selfy_decode($raw_code);
	unset($items['bg']);
	$canonical = build_selfy_encode($items);
} catch(Throwable $e) {
	http_response_code(400);
	header('Content-Type: text/plain; charset=utf-8');
	echo 'Invalid SF1 code';
	exit;
}

$etag = '"sf1-'.substr(sha1($canonical), 0, 20).'"';
if(isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
	http_response_code(304);
	exit;
}

$cfg = build_config();
$selfy_url = $cfg['selfy_url'] ?? '';

// 1. 优先命中本地已落盘的静态图像缓存
foreach(array('webp' => 'image/webp', 'png' => 'image/png') as $ext => $mime) {
	$cached = build_selfy_cache_path($canonical, $ext);
	if(is_file($cached)) {
		@touch($cached);
		header('Content-Type: '.$mime);
		header('Cache-Control: public, max-age=31536000, immutable');
		header('ETag: '.$etag);
		readfile($cached);
		exit;
	}
}

// 2. 若配置了可用纸娃娃服务 URL，走两槽位排队锁拉取渲染图并压缩缓存
if($selfy_url !== '' && preg_match('/\Ahttps?:\/\//i', $selfy_url) && empty($GLOBALS['BUILD_TEST_OFFLINE'])) {
	$cache_root = GAME_ROOT.'./gamedata/selfy_cache';
	if(!is_dir($cache_root)) @mkdir($cache_root, 0777, true);

	$slot_fp = null;
	$slot_idx = abs(crc32($canonical)) % 2;
	foreach(array($slot_idx, 1 - $slot_idx) as $try_idx) {
		$fp = @fopen($cache_root.'/render_slot_'.$try_idx.'.lock', 'c+');
		if($fp && @flock($fp, LOCK_EX | LOCK_NB)) {
			$slot_fp = $fp;
			break;
		}
		if($fp) @fclose($fp);
	}
	if(!$slot_fp) {
		$fp = @fopen($cache_root.'/render_slot_'.$slot_idx.'.lock', 'c+');
		if($fp && @flock($fp, LOCK_EX)) $slot_fp = $fp;
		elseif($fp) @fclose($fp);
	}

	$png_bytes = false;
	try {
		// 等待锁期间可能已被并发请求写入缓存
		foreach(array('webp' => 'image/webp', 'png' => 'image/png') as $ext => $mime) {
			$cached = build_selfy_cache_path($canonical, $ext);
			if(is_file($cached)) {
				header('Content-Type: '.$mime);
				header('Cache-Control: public, max-age=31536000, immutable');
				header('ETag: '.$etag);
				readfile($cached);
				exit;
			}
		}

		$headers = "Accept: image/png\r\n";
		if(!empty($cfg['selfy_token'])) {
			$headers .= 'X-Selfy-Token: '.str_replace(array("\r", "\n"), '', $cfg['selfy_token'])."\r\n";
		}
		$url = $selfy_url.'/api/v1/render?code='.rawurlencode($canonical);
		for($attempt = 0; $attempt < 2; $attempt++) {
			$ctx = stream_context_create(array(
				'http' => array(
					'method' => 'GET',
					'header' => $headers,
					'timeout' => max(2, min(15, (int)($cfg['selfy_timeout'] ?? 4) * 2)),
					'ignore_errors' => true,
				),
			));
			$resp = @file_get_contents($url, false, $ctx);
			if(is_string($resp) && strlen($resp) > 64 && substr($resp, 0, 8) === "\x89PNG\r\n\x1a\n") {
				$png_bytes = $resp;
				break;
			}
			if($attempt === 0) usleep(400000);
		}
	} finally {
		if($slot_fp) {
			@flock($slot_fp, LOCK_UN);
			@fclose($slot_fp);
		}
	}

	if($png_bytes !== false) {
		$save_ext = 'png';
		$save_mime = 'image/png';
		$save_bytes = $png_bytes;

		// 若 PHP 启用了 GD，将 520x760 缩略至 260x380 以节省 90% 远端磁盘体积
		if(function_exists('imagecreatefromstring') && function_exists('imagescale')) {
			$src_im = @imagecreatefromstring($png_bytes);
			if($src_im) {
				$dst_im = @imagecreatetruecolor(260, 380);
				if($dst_im) {
					imagealphablending($dst_im, false);
					imagesavealpha($dst_im, true);
					$trans = imagecolorallocatealpha($dst_im, 0, 0, 0, 127);
					imagefilledrectangle($dst_im, 0, 0, 260, 380, $trans);
					imagecopyresampled($dst_im, $src_im, 0, 0, 0, 0, 260, 380, imagesx($src_im), imagesy($src_im));
					ob_start();
					if(function_exists('imagewebp')) {
						imagewebp($dst_im, null, 86);
						$save_ext = 'webp';
						$save_mime = 'image/webp';
					} else {
						imagepng($dst_im, null, 7);
					}
					$scaled = ob_get_clean();
					if(is_string($scaled) && strlen($scaled) > 64) $save_bytes = $scaled;
					imagedestroy($dst_im);
				}
				imagedestroy($src_im);
			}
		}

		$dest = build_selfy_cache_path($canonical, $save_ext);
		$dest_dir = dirname($dest);
		if(!is_dir($dest_dir)) @mkdir($dest_dir, 0777, true);
		$tmp = $dest.'.'.getmypid().'.tmp';
		if(@file_put_contents($tmp, $save_bytes) !== false) {
			@rename($tmp, $dest);
		}

		// 1% 概率执行缓存目录软上限淘汰（即使删掉旧缓存，未来访问仍可按 SF1 无损重绘）
		if(random_int(1, 100) === 1) {
			$max_bytes = max(33554432, (int)($cfg['selfy_cache_max_bytes'] ?? 314572800));
			$files = glob($cache_root.'/*/*.{webp,png}', GLOB_BRACE);
			if(is_array($files) && count($files) > 200) {
				$total = 0;
				$entries = array();
				foreach($files as $f) {
					$sz = (int)@filesize($f);
					$total += $sz;
					$entries[] = array('path' => $f, 'size' => $sz, 'atime' => (int)@fileatime($f));
				}
				if($total > $max_bytes) {
					usort($entries, function($a, $b) { return $a['atime'] <=> $b['atime']; });
					foreach($entries as $ent) {
						@unlink($ent['path']);
						$total -= $ent['size'];
						if($total <= (int)($max_bytes * 0.8)) break;
					}
				}
			}
		}

		header('Content-Type: '.$save_mime);
		header('Cache-Control: public, max-age=31536000, immutable');
		header('ETag: '.$etag);
		echo $save_bytes;
		exit;
	}
}

// 3. 未配置纸娃娃服务或远端暂不可达时，输出确定性全槽位唯一兜底形象
$svg = build_selfy_fallback_svg($items, $canonical);
header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: '.($selfy_url === '' ? 'public, max-age=86400' : 'no-cache'));
if($selfy_url === '') header('ETag: '.$etag);
echo $svg;
exit;
