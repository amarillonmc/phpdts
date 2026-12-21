<?php
if(!defined('IN_GAME')) exit('Access Denied');

/**
 * 种火语官方 29 字母单表替换密码（大小写通用，保留玩家破译乐趣，前端不下发明文底名）
 */
function build_encode_fireseed_cipher($plain)
{
	static $map = array(
		'a'=>'Α', 'b'=>'Η', 'c'=>'Λ', 'd'=>'Ρ', 'e'=>'Ψ', 'f'=>'Ω', 'g'=>'Μ',
		'h'=>'Д', 'i'=>'В', 'j'=>'Ξ', 'k'=>'Ё', 'l'=>'Й', 'm'=>'П', 'n'=>'Х',
		'o'=>'Ж', 'p'=>'Ы', 'q'=>'К', 'r'=>'Т', 's'=>'Ц', 't'=>'Щ', 'u'=>'И',
		'v'=>'Л', 'w'=>'О', 'x'=>'Ф', 'y'=>'Δ', 'z'=>'Θ',
		'é'=>'Ю', 'è'=>'Ъ', 'œ'=>'Э',
		'É'=>'Ю', 'È'=>'Ъ', 'Œ'=>'Э',
	);
	$s = trim((string)$plain);
	$chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
	$out = '';
	foreach($chars as $ch) {
		$lower = ($ch >= 'A' && $ch <= 'Z') ? chr(ord($ch) + 32) : $ch;
		if(isset($map[$lower])) $out .= $map[$lower];
		elseif(isset($map[$ch])) $out .= $map[$ch];
	}
	return $out !== '' ? $out : 'ЙИПΨ';
}

function build_plain_names_pool()
{
	return array(
		// 英语系 (40)
		'Alice','Clara','Eleanor','Hazel','Iris','Lucy','Mabel','Nora','Olive',' Ruby',
		'Violet','Willow','Amber','Chloe','Daisy','Eden','Flora','Grace','Holly','Ivy',
		'June','Lily','Maeve','Nina','Opal','Pearl','Quinn','Rose','Stella','Tessa',
		'Una','Vera','Wren','Zoe','April','Beryl','Cora','Dawn','Elsie','Fern',
		// 法语系（含 é è œ 重音）(40)
		'Chloé','Élodie','Amélie','Céline','Adèle','Hélène','Noémie','Zoé','Maëlle','Léonore',
		'Solène','irène','Aurélie','Camille','Claire','Colette','Delphine','Estelle','Fleur','Gisèle',
		'Inès','Juliette','Léa','Louise','Manon','Margaux','Nadine','Odette','Pauline','Renée',
		'Sabine','Sylvie','Thérèse','Valérie','Yvette','Cœur','Étoile','Neige','Lune','Brise',
		// 德语系（变音按惯例写作 ae/oe/ue）(36)
		'Freya','Liesel','Greta','Heidi','Klara','Lotte','Maja','Nadia','elsa','Anja',
		'Birgit','Erika','Frida','Gisela','Hanna','Ilse','Jutta','Katja','Lena','luise',
		'Marlene','Petra','Romy','Saskia','Tabea','Ute','Wanda','Inga','astrid','helga',
		'irmgard','karin','lorelei','minna','selma','theresia',
		// 日语罗马音 (44)
		'Koharu','Hotaru','Akari','Aoi','Chihiro','Fumiko','Haruka','Hinata','Honoka','Ichika',
		'Kaede','Kanna','Kasumi','Kohaku','Kotone','Madoka','Makoto','Mayu','Midori','Mio',
		'Misaki','Mitsuki','Momoka','Nagisa','Nanami','Natsumi','Nozomi','Rikka','Rin','Saki',
		'Sakura','Sayaka','Shiori','Sora','Sumire','Suzu','Tamaki','Tsubaki','Tsukiko','Wakaba',
		'Yui','Yuki','Yuna','Yuzu',
		// 希腊语拉丁转写 (36)
		'Eirene','Sophia','Daphne','Phoebe','Chloe','Calliope','Ariadne','Athena','Cassandra','Clio',
		'Corinna','Delia','Doris','Electra','Eleni','Evadne','Gaia','Helena','Hermione','Ianthe',
		'Ione','Kassia','Leda','Lyra','Maia','Melina','Nyx','Penelope','Rhea','Selene',
		'Thalia','Thea','Xanthe','Zoe','Asteria','agatha',
		// 中文拼音 (44)
		'Xing','Ming','Yue','Lin','Xue','Qing','Lan','Mei','Ying','Hua',
		'Yao','Ning','Rou','Wan','Zhen','Shu','Jing','Qian','Wei','Yan',
		'Xiang','Shan','Tong','Meng','Yun','Luo','Chu','ran',' Zhi','An',
		'Bai','Chen','Fei','He','Jie','Ke','Li','Mu','Nuan','Ping',
		'Rui','Su','Ting','Yu',
	);
}

/**
 * BUILD 专属 10 位 SSR 具名真火名册（严格采用 ✦[抽象心境]的[真实火态]，与 FCG 全部 26 位零重名）
 */
function build_ssr_fireseed_catalog()
{
	return array(
		'W' => array(
			array('name' => '✦栖居的烟火', 'talent' => 'mannequin', 'flavor' => '守在街角橱窗与万家屋檐下的柔和烟火。'),
			array('name' => '✦警醒的烽火', 'talent' => 'neighborly', 'flavor' => '伫立在岗亭与防波堤高处，彻夜不熄的警戒火苗。'),
		),
		'R' => array(
			array('name' => '✦奔忙的野火', 'talent' => 'early_shift', 'flavor' => '扛着扳手与安全帽在工地上横冲直撞的炽热火种。'),
			array('name' => '✦温存的炭火', 'talent' => 'multicolor', 'flavor' => '蜷在深夜大排档炉膛里，把热汤煨得咕嘟作响的红炭。'),
		),
		'Y' => array(
			array('name' => '✦贪欢的狐火', 'talent' => 'abacus', 'flavor' => '混迹地下商业街霓虹招牌间，最爱拨弄亮晶晶账本的狡黠火影。'),
			array('name' => '✦守夜的渔火', 'talent' => 'quartermaster', 'flavor' => '漂在岚江码头货轮桅杆上，默默清点每一箱物资的微光。'),
		),
		'G' => array(
			array('name' => '✦微明的烛火', 'talent' => 'perfectionist', 'flavor' => '静静映在书院窗纸上，陪着一行行笔记燃到天明的清烛。'),
			array('name' => '✦安眠的余火', 'talent' => 'night_watch', 'flavor' => '守在病房与温泉旅馆走廊尽头，令人安心阖眼的暖绿余温。'),
		),
		'B' => array(
			array('name' => '✦叩问的星火', 'talent' => 'foreman', 'flavor' => '顺着高塔天线向幻境深空一遍遍发送脉冲的冷蓝星芒。'),
			array('name' => '✦浮游的香火', 'talent' => 'perfectionist', 'flavor' => '萦绕在湖畔古社檐角与冷却水雾间的幽缈青烟。'),
		),
	);
}

function build_random_encoded_name()
{
	$pool = build_plain_names_pool();
	$picked = trim($pool[random_int(0, count($pool) - 1)]);
	return build_encode_fireseed_cipher($picked);
}
