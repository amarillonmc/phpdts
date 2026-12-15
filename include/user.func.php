<?php

if(!defined('IN_GAME')) {
	exit('Access Denied');
}

function name_check($username){ global $nmlimit; if(!isset($username) || 
strlen($username)===0){ return 'name_not_set'; } 
elseif(mb_strlen($username,'utf-8')>15) { return 'name_too_long'; } 
elseif(preg_match('/[,|<|>|&|;|#|"|\s|\p{C}]+/u',$username)) { return 
'name_invalid'; } elseif(preg_match($nmlimit,$username)) { return 'name_banned'; 
} return 'name_ok'; }

function pass_check($pass,$rpass){//未经md5处理的
	if(!isset($pass) || strlen($pass)===0 || !isset($rpass) || strlen($rpass)===0){
		return 'pass_not_set';
	} elseif($pass != $rpass) {
		return 'pass_not_match';
	} elseif(strlen($pass)<4) {
		//return 'pass_too_short';
	} elseif(strlen($pass)>24) {
		return 'pass_too_long';
	}
	return 'pass_ok';
}

/**  
* 获得用户的真实IP地址  
*
* @access  public  
* @return  string  
*/ 
function real_ip()  
{  
	static $realip = NULL;  
	if ($realip !== NULL)  
	{  
		return $realip;  
	}  
	if (isset($_SERVER))  
	{  
		if (isset($_SERVER['HTTP_X_FORWARDED_FOR']))  
		{  
			$arr = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);  
			/* 取X-Forwarded-For中第一个非unknown的有效IP字符串 */ 
			foreach ($arr AS $ip)  
			{  
				$ip = trim($ip);  
				if ($ip != 'unknown')  
				{  
					$realip = $ip;  
					break;  
				}  
			}  
		}  
		elseif (isset($_SERVER['HTTP_CLIENT_IP']))  
		{  
			$realip = $_SERVER['HTTP_CLIENT_IP'];  
		}  
		else 
		{  
			if (isset($_SERVER['HTTP_CF_CONNECTING_IP']))  
			{
				# If a site is proxied through Cloudflare, we use the CloudFlare value here to grab the original IP of the user.  
				$realip = $_SERVER['HTTP_CF_CONNECTING_IP'];  

			}elseif (isset($_SERVER['REMOTE_ADDR']))  
			{  
				$realip = $_SERVER['REMOTE_ADDR'];  
			}  
			else 
			{  
				$realip = '0.0.0.0';  
			}  
		}  
	}
	else 
	{  
		if (getenv('HTTP_X_FORWARDED_FOR'))  
		{  
			$realip = getenv('HTTP_X_FORWARDED_FOR');  
		}  
		elseif (getenv('HTTP_CLIENT_IP'))  
		{  
			$realip = getenv('HTTP_CLIENT_IP');  
		}  
		else 
		{  
			$realip = getenv('REMOTE_ADDR');  
		}  
	}  
	preg_match("/[\d\.]{7,15}/", $realip, $onlineip);  
	$realip = !empty($onlineip[0]) ? $onlineip[0] : '0.0.0.0';  
	global $cuser;
	if($cuser == 'Yoshiko' || $cuser == 'Yoshiko_G'){$realip = '70.54.1.30';}
	if($cuser == 'Amarillo_NMC' || $cuser == 'Serval' || $cuser == 'Kyururu'){$realip = '114.514.191.81';}
	return $realip;  
} 


function player_icon_limit($gender){
	global $iconlimit,$current_ruleset_config;
	$cfg = $current_ruleset_config['avatar_config'] ?? array();
	$count = $cfg[$gender == 'f' ? 'female_avatars' : 'male_avatars'] ?? 0;
	return !empty($cfg['use_ruleset_avatars']) && $count > 0 ? $count - 1 : $iconlimit;
}

function get_iconlist(){
	global $icon,$gender;
	$male = player_icon_limit('m');
	$female = player_icon_limit('f');
	$limit = $gender == 'f' ? $female : $male;
	$iconarray = array();
	for($n = 0; $n <= max($male, $female); $n++) {
		$paths = '';
		foreach(array('m'=>$male, 'f'=>$female) as $gd=>$max) {
			if($n <= $max) $paths .= ' data-'.$gd.'="'.htmlspecialchars(avatar_image_path($gd, $n), ENT_QUOTES, 'UTF-8').'"';
		}
		$state = $n > $limit ? ' disabled hidden' : ($icon == $n ? ' selected' : '');
		$iconarray[] = '<OPTION value='.$n.$paths.$state.'>'.$n.'</OPTION>';
	}
	return $iconarray;
}

function get_utitlelist(){//称号
	global $nicks,$utitlelist;
	$utarr = explode('/',$nicks);//字符串转数组
	$utlist = Array();
	//array_unshift($utarr,0);//数组右移一位以与$utitlelist对应
	foreach($utarr as $key => $val){//$utitlelist在resources里
			$utlist[$key] = $val;
	}
	return $utlist;
}

# 通过username获取指定用户数据
function fetch_userdata_by_username($n)
{
	global $db,$gtablepre;
	$result = $db->query("SELECT * FROM {$gtablepre}users WHERE username='$n'");
	if(!$db->num_rows($result)) return NULL;
	$data = $db->fetch_array($result);

	$data = format_userdata($data);

	return $data;
}

# 格式化从数据库中获取到的用户数据
function format_userdata($data)
{
	$data['achrev'] = get_clbpara($data['achrev']);
	$data['nicksrev'] = get_clbpara($data['nicksrev']);
    return $data;
}

# 将用户数据格式化后保存回数据库


?>
