<?php


define('CURSCRIPT', 'index');

require './include/common.inc.php';


$timing = 0;
if($gamestate > 10) {
	$timing = $now - $starttime;
} else {
	if($starttime > $now) {
		$timing = $starttime - $now;
	} else {
		$timing = 0;
	}
}

$adminmsg = file_get_contents('./gamedata/adminmsg.htm') ;
$systemmsg = file_get_contents('./gamedata/systemmsg.htm') ;


if(!empty($roomact))
{
	$rindex = Array();
	if(!$cuser||!$cpass) {$rerror = 'no_login'; goto roommng_flag; }
	if(!$udata) {$rerror = 'login_check'; goto roommng_flag;}
	if($udata['password'] != $cpass) {$rerror = 'wrong_pw'; goto roommng_flag;}
	if($udata['groupid'] <= 0) {$rerror = 'user_ban'; goto roommng_flag;}

	if($roomact == 'create')
	{
		$ruleset_id = isset($ruleset) ? $ruleset : '';
		roommng_create_new_room($udata, $ruleset_id);
	}
	elseif($roomact == 'create_ruleset')
	{
		$ruleset_id = isset($ruleset) ? $ruleset : '';
		if (empty($ruleset_id)) {
			$rerror = 'invalid_ruleset';
			goto roommng_flag;
		}
		roommng_create_new_room($udata, $ruleset_id);
	}
	elseif(strpos($roomact,'join') !== false)
	{
		$join_id = (int)str_replace("join","",$roomact);
		roommng_join_room($join_id,$udata);
	}
	elseif($roomact == 'exit')
	{
		roommng_exit_room($udata);
	}
	elseif($roomact == 'close')
	{
		roommng_close_own_room($udata);
	}
	unset($roomact);
	roommng_flag:
	if(!empty($rerror) && isset($_ERROR[$rerror])) $rindex['innerHTML']['roomerror'] = $_ERROR[$rerror];
	else {
		$rindex['url'] = 'index.php';
		$fcg_room=$db->fetch_array($db->query("SELECT g.gruleset FROM {$gtablepre}users u JOIN {$gtablepre}game g ON g.groomid=u.roomid WHERE u.uid=".(int)$udata['uid']));
		if(($fcg_room['gruleset'] ?? '')==='FCG') $rindex['url']='fcg.php';
		elseif(($fcg_room['gruleset'] ?? '')==='BUILD') $rindex['url']='build.php';
	}
	ob_clean();
	echo compatible_json_encode($rindex);
	ob_end_flush();	
	exit();
}
else 
{
  if (isset($_GET['is_new'])) {
    $now_rooms = !empty($roomlist) ? count($roomlist) : 0;
    $rooms = array();

    // 加载RuleSet配置
    include_once GAME_ROOT.'./gamedata/ruleset/ruleset_config.php';
    $available_rulesets = array();
    if (get_ruleset_config()) {
      foreach (get_ruleset_config() as $ruleset_id => $config) {
        if (!empty($cuser) && !empty($cpass) && can_create_ruleset_room($ruleset_id, $udata)) {
          $available_rulesets[] = array(
            'id' => $ruleset_id,
            'name' => $config['name'],
            'description' => $config['description'],
            'category' => in_array($ruleset_id,array('FCG','BUILD','LAIKAADVENT','RAIDCAGEDBIRD','ANOTHER'),true) ? 'special' : 'history',
            'cost' => $config['credits_cost'],
            'admin_free' => $config['admin_free'] && $udata['groupid'] >= 2
          );
        }
      }
    }

    foreach ($roomlist as $rkey => $rinfo) {
      $room = array();
      $room['id'] = $rkey;
      $room['status'] = $gstate[$rinfo['gamestate']];
      $room['owner'] = $rinfo['groomownid'];
      $room['nums'] = $rinfo['groomnums'];

      // 添加RuleSet信息
      if (!empty($rinfo['gruleset'])) {
        $room_ruleset_config = get_ruleset_config($rinfo['gruleset']);
        $room['ruleset'] = $room_ruleset_config ? $room_ruleset_config['name'] : $rinfo['gruleset'];
      } else {
        $room['ruleset'] = '';
      }

      $action = array();
      if (!empty($cuser) && !empty($cpass)) {
        if (!empty($groomid)) {
          if ($groomid == $rkey) {
            $action[] = '退出';
            if (!empty($rinfo['groomownid']) && $rinfo['groomownid'] == $cuser) {
              $action[] = '解散';
            }
          } else {
            $action[] = '-';
          }
        } else {
          $action[] = '加入';
        }
      } else {
        $action[] = '-';
      }
      $room['action'] = $action;
      $rooms[] = $room;
    }
    echo json_encode(array(
      // 当前回合数
      "num" => $gamenum,
      // 当前游戏状态
      "state" => $gstate[$gamestate],
      // 当前游戏时间
      "timing" => $timing,
      // 显示当前游戏时间
      "showNowTime" => $gamestate > 10,
      // 显示下局游戏时间
      "showNextTime" => $starttime > $now,
      // 最高伤害玩家
      "maxDamagePlayer" => $hplayer,
      // 最高伤害值
      "maxDamage" => $hdamage,
      // 上局结果
      "lastResult" => $gwin[$winmode],
      // 上局优胜者
      "lastWinner" => $winner,
      // 禁区
      "areaHour" => $areahour,
	  "areaLimit" => $arealimit,
	  "areaAdd" => $areaadd,
	  "areaNum" => $areanum,
	  // 自动逃避禁区
	  "areaAutoHide" => $areaesc && $gamestate < 40,
	  // 人数
	  "validNum" => $validnum,
	  "aliveNum" => $alivenum,
	  "deathNum" => $deathnum,
	  // 当前房间号：
	  "roomID" => $groomid,
    // 最大房间数
    "maxRooms" => $max_rooms,
    // 是否可创建房间
    "canCreateRoom" => $now_rooms < $max_rooms && !$groomid && (!empty($cuser) && !empty($cpass)),
    // 房间
    "rooms" => $rooms,
    // 可用的RuleSet
    "availableRulesets" => $available_rulesets,
    // RuleSet系统是否启用
    "rulesetEnabled" => get_ruleset_config() !== false,
	  // 站长留言
	  "news" => $adminmsg,
	  // 用户名
	  "username" => $cuser,
	  // 用户切糕数量
	  "credits2" => !empty($udata) ? $udata['credits2'] : 0,
    ));
    return;
  } else {
    include template('index');
  }
}

?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.1//EN" "http://www.w3.org/TR/xhtml11/DTD/xhtml11.dtd">
<html>
 <head>
<script type="text/javascript">
var gaJsHost = (("https:" == document.location.protocol) ? "https://ssl." : "http://www.");
document.write(unescape("%3Cscript src='" + gaJsHost + "google-analytics.com/ga.js' type='text/javascript'%3E%3C/script%3E"));
</script>
<script type="text/javascript">
try {
var pageTracker = _gat._getTracker("UA-9744745-2");
pageTracker._trackPageview();
} catch(err) {}</script>
 </head>
</html>
