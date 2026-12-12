<?php

if(!defined('IN_GAME')) {
	exit('Access Denied');
}

include_once GAME_ROOT.'./include/game/itemmain.func.php';
require_once GAME_ROOT.'./include/game/title_rewards.func.php';
require_once GAME_ROOT.'./gamedata/cache/title_entry.php';

$mix_type = Array('normal' => '通常','sync' => '同调', 'overlay' => '超量');

// 合成功能
function itemmix_rev($mlist, $itemselect=-1, &$data=NULL)
{
	global $log,$mode,$cmd,$main,$itemcmd;
	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	# 合成队列合法性检查
	if(!itemmix_place_check($mlist,$data)) return;
	# 合成结果检查
	$mix_res = itemmix_get_result($mlist,$data);
	# 尝试进行合成操作时 合成操作计数+1
	if(empty($clbpara['achvars']['immix'])) $clbpara['achvars']['immix'] = 1;

	$mixitemname = array();
	foreach($mlist as $val) $mixitemname[] = ${'itm'.$val};
	$itmstr = implode(' ', $mixitemname);
	$mixmask = calc_mixmask($mlist);
	//没有合成选项
	if(!$mix_res) {
		$log .= "<span class=\"yellow\">{$itmstr}</span>不能合成！<br>";
		$mode = 'itemmix'; $itemcmd = 'itemmix';
	} elseif(count($mix_res) > 1) {//合成选项2个以上
		if($itemselect >= 0) {//有选择则合成
			itemmix_proc($mlist, $mix_res[$itemselect], $itmstr, $data);
		}else{//否则显示合成选项
			$cmd.=itemmix_option_show($mix_res,$mixmask);
		}
	} else {//只有1个合成选项则直接合成
		itemmix_proc($mlist, $mix_res[0], $itmstr, $data);
		// 晶莹剔透合成成功时 -30rp
		if($club == 19)
		{
			$rpup = -30;
			include_once GAME_ROOT.'./include/state.func.php';
			rpup_rev($data,$rpup);
		}
	}
	return;
}
function itemmix_get_result($mlist,&$data=NULL)
{
	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	$mixitem = array();
	foreach($mlist as $val){
		$mixitem[$val] = array(
			'itm' => ${'itm'.$val},
			'itmk' => ${'itmk'.$val},
			'itme' => ${'itme'.$val},
			'itms' => ${'itms'.$val},
			'itmsk' => ${'itmsk'.$val},
			'itmpara' => ${'itmpara'.$val},
		);
	}
    //常规合成
    $mixresult = itemmix_recipe_check($mixitem);
    //同调合成
    $chc_res = itemmix_sync_check($mlist);
    if($chc_res){
        foreach($chc_res as $cv) {
            foreach($cv as $v){
                $mixresult[] = $v;
            }
        }
    }
    //超量合成
   $chc_res = itemmix_overlay_check($mlist);
    if($chc_res){
        foreach($chc_res as $cv) {
            foreach($cv as $v){
                $mixresult[] = $v;
            }
        }
    }
	return $mixresult;
}
//用户界面暂存的合成素材列表
function calc_mixmask($mlist)
{
    $mask=0;
        foreach($mlist as $k)
            if ($k>=1 && $k<=6)
                $mask|=(1<<((int)$k-1));
    return $mask;
}
function itemmix_option_show($mix_res,$mixmask)
{
    global $mix_type;
    ob_start();
    include template('itemmix_result');
    $res = ob_get_contents();
    ob_end_clean();
    return $res;
}
function itemmix_place_check($mlist,&$data=NULL)
{
	global $mode,$log,$main,$itemcmd;
	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);
	if($club == 20){
		$log .= "<span class=\"yellow\">无法使用合成功能！</span><br>";
		$mode = 'command'; $main = '';
		return false;
	}
	$main = 'itemmix_tips';
	$mlist2 = array_unique($mlist);
	if(count($mlist) != count($mlist2)) {
		$log .= '相同道具不能进行合成！<br>';
		$mode = 'itemmix'; 	$itemcmd = 'itemmix';
		return false;
	}
	if(count($mlist) < 2){
		$log .= '至少需要2个道具才能进行合成！';
		$mode = 'itemmix'; 	$itemcmd = 'itemmix';
		return false;
	}
	foreach($mlist as $val){
		if(!$data['itm'.$val]){
			$log .= '所选择的道具'.$val.'不存在！';
			$mode = 'itemmix'; 	$itemcmd = 'itemmix';
			return false;
		}
	}
	return true;
}
//查看哪些合成公式符合要求
//$mi已改为道具数组
function itemmix_recipe_check($mixitem)
{
	$mixinfo = get_mixinfo();
	$res = array();
	if(count($mixitem) >= 2){
		$mi_names = array();
		foreach($mixitem as $i) $mi_names[] = itemmix_name_proc($i['itm']);
		sort($mi_names);
		foreach($mixinfo as $minfo){
			$ms = $minfo['stuff'];
			sort($ms);
			if(count($mi_names)==count($ms) && $mi_names == $ms) {
				$minfo['type'] = 'normal';
				$res[] = $minfo;
			}
		}
	}
	return $res;
}

//查看是否符合同调要求
function itemmix_sync_check($mlist)
{
    if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);
    //判断是否存在调整，并计算总星数
    $star = $star2 = 0;
    $tunner = $stuff = array();
    foreach($mlist as $mval){
        $stuff[] = ${'itm'.$mval};
        list($mstar, $mtunner) = itemmix_star_culc_sync($mval);
        if($mstar == 0){
            $star = 0;
            break;
        }else{
            $star += $mstar;
        }
        if($mtunner){
            $tunner[] = $mval;
        }
        /*if(in_array('^002',get_itmsk_array(${'itmsk'.$mval})))//生命肌瘤龙变星效果
        {
            $streamstar = $mstar;
        }*/
    }
    $chc_res = array();
    if($star && count($tunner) == 1){
        if(!empty($streamstar)){//生命肌瘤龙的变星实际上提供两个星数分支
            $star2 = $streamstar + count($mlist) - 1;
        }
        //然后判断是否存在对应的同调成果
        $prp_res = get_syncmixinfo();
        foreach($prp_res as $pra){
            $pstar = $pra[5];
            $preq = $pra[6];
            $preqflag = true;
            if($preq){//检查是不是有特殊需求
                $req=explode('+',$preq);
                $mname = array();
                foreach($mlist as $mi){
                    $mname[] = itemmix_name_proc(${'itm'.$mi});
                }
                //如果素材没有满足则认为无法合成
                foreach($req as $rv){
                    if('st'==$rv){//调整要求是同调
                        $tunnersk = ${'itmsk'.$tunner[0]};
                        if(!in_array('s',get_itmsk_array($tunnersk))) $preqflag = false;
                    }elseif(strpos($rv,'sm')===0){//调整以外要求是同调
                        $smnum = (int)substr($rv,2);
                        foreach($mlist as $mi){
                            if(!in_array($mi, $tunner)){
                                $misk = ${'itmsk'.$mi};
                                if(!in_array('s',get_itmsk_array($misk))) {
                                    $preqflag = false;
                                    break;
                                }
                            }
                        }
                        if(count($mlist) <= $smnum) $preqflag = false;//素材数目不足
                    }else{//其他，认为是名字要求
                        if(!in_array($rv, $mname)) $preqflag = false;
                    }
                }
            }
            if(($pstar == $star || $pstar == $star2) && $preqflag){
                if($pstar == $star2) list($star, $star2) = array($star2, $star);
                if(empty($chc_res[$star])) $chc_res[$star] = array();
                //用键名记录星数和素材数方便提示
                $chc_res[$star][] = array('stuff' => $stuff, 'list' => $mlist, 'result' => $pra, 'type' => 'sync');
            }
        }
    }
    return $chc_res;
}
function itemmix_star_culc_sync($itmn)
{
	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);
    $star=0;
    $tunner=false;
    if(${'itms'.$itmn}){
        $star = itemmix_get_star(${'itmk'.$itmn});
        if(strpos(${'itmsk'.$itmn},'s')!==false) $tunner = true;
    }
    return array($star, $tunner);
}
function itemmix_get_star($z){
    $star = 0;
    for ($i=0; $i<strlen($z); $i++)
        if ('0'<=$z[$i] && $z[$i]<='9')
            $star=$star*10+(int)$z[$i];
    return $star;
}
function itemmix_overlay_check($mlist)
{
    if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);
    //先判断是否是同星素材2张以上
    $star = $num = 0;
    $stuff = array();
    foreach($mlist as $mval){
        $stuff[] = ${'itm'.$mval};
        $mstar = itemmix_star_culc_overlay($mval);
        if(($star && $mstar != $star) || $mstar == 0){
            $star = 0;break;
        }else{
            $star = $mstar;
            $num ++;
        }
    }
    $chc_res = array();
    if($star && $num > 1){
        //然后判断是否存在对应的超量成果
        $prp_res = get_overlaymixinfo();
        foreach($prp_res as $pra){
            $pstar = $pra[5];
            $pnum = $pra[6];
            if($star == $pstar && $num == $pnum){
                if(empty($chc_res[$star.'-'.$num])) $chc_res[$star.'-'.$num] = array();
                //用键名记录星数和素材数方便提示
                $chc_res[$star.'-'.$num][] = array('stuff' => $stuff, 'list' => $mlist, 'result' => $pra, 'type' => 'overlay');
            }
        }
    }
    return $chc_res;
}
function itemmix_star_culc_overlay($itmn)
{
    if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);
    $star=0;
    if(${'itms'.$itmn}){
        $star = itemmix_get_star(${'itmk'.$itmn});
        if(!check_valid_overlay_material(${'itm'.$itmn}, ${'itmsk'.$itmn}, $star)){
            $star = 0;
        }
    }
    return $star;
}
//有效的超量素材：带有“超量素材”属性，或者是真卡（名称里有★数字，数字与星数一致，并且没有“-仮”字样）
function check_valid_overlay_material($itm, $itmsk, $star)
{
    if(strpos($itmsk,'J')!==false) return true;
    preg_match('/★(\d+)/s', $itm, $matches);
    //gwrite_var('a.txt',$matches);
    if(!empty($matches) && $star == $matches[1] && strpos($itm,'-仮')===false) return true;
    return false;
}
function itemmix_name_proc($n){
	$n = trim($n);
	if(strpos($n,'★幻影·')===0) $n=substr($n,strlen('★幻影·'));
	$itmname_ignore = Array('/贪食的/si','/锋利的/si','/电气/si','/毒性/si','/-改/si');
	foreach(Array($itmname_ignore) as $value){
		$n = preg_replace($value,'',$n);
	}
	if(strpos($n, '小黄的')!==false) $n = preg_replace('/\[\+[0-9]+?\]/si','',$n);//小黄强化特判可以合成
	$n = str_replace('钉棍棒','棍棒',$n);
	return $n;
}
//执行合成
function itemmix_proc($mlist, $minfo, $itmstr, &$data=NULL)
{
	global $log,$main,$now,$mix_type;
	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	$fcg_material=false;
	foreach($mlist as $val){
		if(fcg_phantom(${'itmpara'.$val})) $fcg_material=true;
		itemreduce('itm'.$val);
	}
	$itm0 = $minfo['result'][0];
	$itmk0 = $minfo['result'][1];
	$itme0 = $minfo['result'][2];
	$itms0 = $minfo['result'][3];
	if (isset($minfo['result'][4]))
		$itmsk0 = $minfo['result'][4];
	else{
		$itmsk0 = '';
	}
	// Handle itmpara field
	if (isset($minfo['result'][5]))
		$itmpara0 = $minfo['result'][5];
	else{
		$itmpara0 = '';
	}
	$uip['mixcls'] = !empty($minfo['class']) ? $minfo['class'] : '';
	$uip['mixtp'] = $minfo['type'];
	// 认证发生在新闻和成就之前，只记录一张真卡。仮卡的同调星级不写进成品参数。
	if($minfo['type'] === 'sync' && $itm0 === '流星龙 ★10 -仮' && empty($clbpara['tr_36']) && title_reward_has($data,36)) {
		$itm0 = '流星龙 ★10'; $itmk0 = 'WC10'; $itme0 = 700; $itms0 = '∞'; $itmsk0 = 'crj'; $itmpara0 = '';
		$clbpara['tr_36'] = 1;
		$wc += 60;
		$log .= '<span class="lime">聚集的祈愿让流星龙通过了十星认证！投系熟练度提高了60点。</span><br>';
	}
	//合成成功
	$main = '';
	//“通常”合成当动词实在是太奇怪了
	$tpstr = $mix_type[$uip['mixtp']] == '通常' ? '' : $mix_type[$uip['mixtp']];

	$log .= "<span class=\"yellow\">$itmstr</span>{$tpstr}合成了<span class=\"yellow\">{$itm0}</span>。<br>";
	addnews($now,'itemmix',$name,$itm0,$tpstr,$nick);

	//执行合成合成成功时会触发的额外事件
	itemmix_events($data);
	if(function_exists('build_on_itemmix')) build_on_itemmix($data);
	itemmix_title_reward($data,$fcg_material);

	//检查成就
	include_once GAME_ROOT.'./include/game/achievement.func.php';
	check_mixitem_achievement_rev($name,$itm0,$data);
	// 幻影材料可以正常使用，产物继承绑定，不能通过合成转交给其他玩家。
	if($fcg_material) {
		$itm0='★幻影·'.$itm0;
		$itmpara0=get_itmpara($itmpara0); $itmpara0['fcg_phantom']=1;
		if(strpos($itmsk0,'v')===false) $itmsk0.='v';
	}

	unset($clbpara['c24_pickup']);
	itemget($data,'mix');
}

// 社团加成结算后再加固定效耐。附送的成品不触发第二次合成或成就。
function itemmix_title_reward(&$data,$fcg_material)
{
	global $log,$now,$starttime;
	$id = (int)($data['nick'] ?? 0);
	if(!in_array($id,array(25,27,28,32,39,42,106),true) || !empty($data['clbpara']['tr_'.$id]) || !title_reward_has($data,$id)) return;
	$result = $data['itm0'];
	if($id == 25 && $result === 'Azurewrath') {
		$data['itme0'] += 30;
		$log .= '<span class="lime">苍蓝之光照亮了剑身，Azurewrath的效果提高了30点。</span><br>';
	} elseif(($id == 27 || $id == 28) && ($result === '『Oathkeeper』' || $result === '『Oblivion』')) {
		$other = $result === '『Oathkeeper』' ? '『Oblivion』' : '『Oathkeeper』';
		if($id == 27) {
			$data['wk'] += 25;
			$log .= "斩系熟练度提高了25点。找到冰封的{$other}，用火把或解冻药水就能取出另一把钥刃！<br>";
		} else {
			$extra = array($other,'WK',300,10,$other === '『Oblivion』' ? 'i' : 'u');
		}
	} elseif($id == 32 && $result === '☆金色闪光☆') {
		$data['itms0'] = 3;
		$log .= '<span class="lime">余光尚未消散，☆金色闪光☆的耐久变为3。</span><br>';
	} elseif($id == 39 && $result === '莫洛托夫鸡尾酒') {
		$data['itms0'] += 20;
		$log .= '这瓶莫洛托夫鸡尾酒的耐久增加了20。<br>';
	} elseif($id == 42 && $result === '★BIUBIUBIU★') {
		$data['wd'] += 60;
		$log .= '<span class="lime">三响齐发！爆系熟练度提高了60点。</span><br>';
	} elseif($id == 106 && $now >= $starttime && $now - $starttime <= 900) {
		$cards = title_element_cards();
		$index = array_search($result,array_column($cards,0),true);
		if($index === false) return;
		unset($cards[$index]);
		$extra = $cards[array_rand($cards)];
	} else return;

	if(isset($extra)) {
		if($fcg_material) {
			$extra[0] = '★幻影·'.$extra[0];
			$extra[4] .= 'v';
			$extra[5] = array('fcg_phantom'=>1);
		}
		if(!title_reward_give($data,$extra)) {
			$log .= '包裹放不下额外的成品，留到下次合成时再试吧。<br>';
			return;
		}
		$log .= "额外获得了<span class=\"yellow\">{$extra[0]}</span>！<br>";
	}
	$data['clbpara']['tr_'.$id] = 1;
}

//合成成功时会触发的额外事件
function itemmix_events(&$data=NULL)
{
	global $log,$gamevars,$nosta;
	if(!isset($data))
	{
		global $pdata;
		$data = &$pdata;
	}
	extract($data,EXTR_REFS);

	// RuleSet钩子：合成物品前处理
	if(function_exists('ruleset_itemmix_hook')) {
		ruleset_itemmix_hook($data);
		extract($data,EXTR_REFS); // 重新提取可能被修改的变量
	}

	# 合成成功时爆熟+1
	$wd+=1;

	# 全能兄贵在合成补给品时，获得数量x2
	// 16 is in the past...
	if((strpos($itmk0,'H') === 0)&&($club == 12)&&($itms0 !== $nosta)){ $itms0 = ceil($itms0*2); }

	# 拆弹专家合成爆炸物耐久*1.5
	if(($itmk0 == 'WD' || $itmk0 == 'WDG') && ($club == 5)){ $itms0 = ceil($itms0*1.5); }

	# 锡安合成电子仪器时，耐久x2
	if(($itmk0 == 'EE' || $itmk0 == 'ER') && ($club == 7)){ $itme0 *= 5; }

	# 合成皇家蔷薇时，获得进一步合成的线索
	if($itm0 == '「皇家蔷薇」')
	{
		if(empty($gamevars['random_mixlist']['royal_rose']))
		{
			# 可能出现的随机素材列表
			$slip_list = Array('红石榴汁','红色的发圈','粉红雏菊','红豆面包',
				'☆红楼梦精装本☆','红色方块','红宝石方块','院长红酒','冴月麟的生日蛋糕-红',
				'鲜红的生血','真-红色的发圈','『红石电路』','【烈焰红唇】','红宝石方块','红莲魔龙 ★8');
			$royal_rose_stuff = $slip_list[array_rand($slip_list)];
			$royal_rose = Array(
				'class' => 'hidden',
				'stuff' => array('「皇家蔷薇」','龙虎旗帜',$royal_rose_stuff),
				'result' => array('「猩红蔷薇」','WK',179310,'∞','BNnrfcV'),
			);
			$gamevars['random_mixlist']['royal_rose'] = $royal_rose;
			save_gameinfo();
		}
		else
		{
			$royal_rose = $gamevars['random_mixlist']['royal_rose'];
			$royal_rose_stuff = $royal_rose['stuff'][2];
		}
		# 混淆
		$royal_rose_stuff = preg_replace('/[^红]/u', '＊', $royal_rose_stuff);
		# 获得提示
		$log .= "然后，你收到了来自某人的私聊——<br>
		<br>
		<span class='redseed'>“……嗯嗯嗯嗯，你在搜集这个东西啊……<br>
		如果你还打算进一步合成的话，<br>
		接下来就得去找‘{$royal_rose_stuff}’了。<br>
		……你问‘＊’是什么……？<br>
		‘＊’就是连在一起被和谐了，打不出来……你也是在网上冲浪的，应该能明白吧！<br>
		嘛，总之你先对着字数找找吧！”</span><br>
		<br>
		啊……？<br>";
	}

	# If one attempts to mix 我头四, check if they have used all 4 我太XX item, if they do, replace the result with the miracle mine, if not, then it's just a normal mine.
	if($itm0 =='「我头四」'){
		# Check if all 4 「我太XX」 have been used.
		if($clbpara['iAmHandsome'] > 0 && $clbpara['iAmGreat'] > 0 && $clbpara['iAmRich'] > 0 && $clbpara['iAmStrong'] > 0){
			$log .= "<span class='minirainbow'>很帅，很强，很棒，很牛的你拿起了你刚刚合成的这个名为「我头四」的陷阱。<br>
			你手上的东西响应着你的灵魂，竟然产生了变化！</span><br>";

			$itm0 = '破则战术「我头四」';
			$itme0 = 1;
			$itmk0 = 'TNd';
			$itmsk0 = 'xX';

			$log .= "但是你的预感告诉你，要再做一个这样的东西，<br><span class='minirainbow'>恐怕需要重新将你之前做过的某些事情做一遍了……</span><br>";
			# Clear the 4「我太XX」 $clbpara values to prevent abuse of this trap.
			$clbpara['iAmHandsome'] = 0;
			$clbpara['iAmGreat'] = 0;
			$clbpara['iAmRich'] = 0;
			$clbpara['iAmStrong'] = 0;
		}else{
			# Output a hint about the above trap.
			$log .= "<span class='lime'>你捧着这个刚刚合成出来的陷阱……<br>你有一种预感，它可以在特定条件下变成一个更强的东西，但那条件是什么呢？</span><br>";
		}
	}

	# If one attempts to mix Untainted Glory - clear their bag.
	if($itm0 == 'Untainted Glory'){
		if($art == 'Untainted Glory'){
			$log .= "<span class='minirainbow'>一道强光闪过——<br>
				你身上佩戴的无毁荣光与之共鸣，背包中的物品完好无损！</span><br>";
		}else{
			$log .= "<span class='minirainbow'>一道强光闪过——<br>
				你背包中的物品一瞬间全部消失了！<br>这是获得无毁荣光的必要代价！</span><br>";
			$itm1 = $itmk1 = $itmsk1 = $itm2 = $itmk2 = $itmsk2 = $itm3 = $itmk3 = $itmsk3 = $itm4 = $itmk4 = $itmsk4 = $itm5 = $itmk5 = $itmsk5 = $itm6 = $itmk6 = $itmsk6 = '';
			$itmpara1 = $itmpara2 = $itmpara3 = $itmpara4 = $itmpara5 = $itmpara6 = '';
			$itme1 = $itms1 = $itme2 = $itms2 = $itme3 = $itms3 = $itme4 = $itms4 = $itme5 = $itms5 = $itme6 = $itms6 = 0;
		}
	}

	if($itm0 == '☢核子核心☢'){
		$log .= "<span class='lime'>这是何等强大的力量——<br>
			核子核心的能量融化了你背包里面全部的东西！</span><br>";
		$itm1 = $itmk1 = $itmsk1 = $itm2 = $itmk2 = $itmsk2 = $itm3 = $itmk3 = $itmsk3 = $itm4 = $itmk4 = $itmsk4 = $itm5 = $itmk5 = $itmsk5 = $itm6 = $itmk6 = $itmsk6 = '';
		$itmpara1 = $itmpara2 = $itmpara3 = $itmpara4 = $itmpara5 = $itmpara6 = '';
		$itme1 = $itms1 = $itme2 = $itms2 = $itme3 = $itms3 = $itme4 = $itms4 = $itme5 = $itms5 = $itme6 = $itms6 = 0;
	}

	if($itm0 == '「X」印·魅魔的心核匣'){
		$log .= "<span class='spitem2'>折翼金属膜与噬魔虹彩漆将悲叹之种层层包裹，在你掌心蜷缩成一枚砰砰搏动的暗紫铁匣！<br>"
			. "不知何处传来一声轻佻的口哨：「哟，居然真有人把这两件烧钱货捏一块儿了？想穿神衣的话，准备好交出一半身家性命吧～」</span><br>";
	}
	return;
}

?>
