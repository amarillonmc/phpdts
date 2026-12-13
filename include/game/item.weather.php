<?php

if (! defined ( 'IN_GAME' )) {
	exit ( 'Access Denied' );
}

// Handle weather control items
function item_weather($itmn, &$data) {
	global $log, $nosta, $weather;
	extract($data, EXTR_REFS);
	
	$itm = & ${'itm' . $itmn};
	$itmk = & ${'itmk' . $itmn};
	$itme = & ${'itme' . $itmn};
	$itms = & ${'itms' . $itmn};
	$itmsk = & ${'itmsk' . $itmn};
	
	include_once GAME_ROOT . './include/game/item2.func.php';
	$before = $weather;
	wthchange($itm, $itmsk, 1, $data);
	if($weather != $before && function_exists('daily_bingo_event')) daily_bingo_event($data,710);
	if ($itms != $nosta) {
		$itms--;
		if ($itms <= 0) {
			$log .= "<span class=\"red\">$itm</span>用光了。<br>";
			$itm = $itmk = $itmsk = '';
			$itme = $itms = 0;
		}
	}
}
