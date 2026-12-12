<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 入场、补齐五行和借阅证共用正符，名称与贤者之石的合成素材一致。
function title_element_cards()
{
	return array(
		array('火符「Agni Shine」','WF',40,'∞','uU'),
		array('水符「Princess Undine」','WF',30,'∞','iI'),
		array('木符『Sylphy Horn』','WF',50,'∞','wWc'),
		array('金符「Metal Fatigue」','WF',130,'∞','eE'),
		array('土符「Lazy Trilithon」','WF',100,'∞','c'),
	);
}

// 只在实际入场时抽取，浏览头衔不会改变随机结果。
const TITLE_RANDOM_ENTRIES = array(41,42,45,90,91,97,121);

function title_reward_entry($id)
{
	$entry = $items = array();
	switch($id) {
		case 23:
			return array('ara'=>'实验装甲A','arak'=>'DA','arae'=>60,'aras'=>1,'arask'=>'','arapara'=>'','rage'=>'[:+=:]20');
		case 25:
			return array('wep'=>'『风魔激光刃』','wepk'=>'WK','wepe'=>70,'weps'=>128,'wepsk'=>'u','weppara'=>'');
		case 27:
			$items[] = array('火把','WP',40,3,'u');
			$items[] = array('火把','WP',40,3,'u');
			break;
		case 29:
			$entry['wg'] = '[:+=:]20';
			$items[] = array('鲨鱼鳍','HB',120,1,'');
			break;
		case 31:
			$items[] = array('『高性能黑洞激光』','WG',300,64,'No');
			break;
		case 32:
			return array('wg'=>'[:+=:]50');
		case 33:
			$items[] = array('救世龙 ★1','WC01',100,50,'Ms');
			$items[] = array('游戏王卡包','ygo',1,1,'');
			break;
		case 34:
			$entry['wc'] = '[:+=:]40';
			$items[] = array('星尘龙 ★8','WC08',170,100,'wMc');
			break;
		case 35:
			$items[] = array('☆十星认证☆','X',10,1,'');
			break;
		case 37:
			$items[] = array('《小黄的收服特训》','X',1,1,'');
			break;
		case 39:
			$items[] = array('深水炸弹『depth charge』','WD',133,45,'d');
			break;
		case 41:
		case 42:
			$items = array(
				array('寒冰炸弹','WD',260,45,'i'),
				array('奥术飞弹','WD',400,300,'Nnr'),
				array('烈焰风暴','WD',92,300,'urdZ'),
			);
			shuffle($items);
			$items = array_slice($items,0,$id == 41 ? 1 : 2);
			break;
		case 43:
			$entry['wf'] = '[:+=:]20';
			$items[] = array('日符「Royal Flare」-劣','WF',80,'∞','dc');
			break;
		case 45:
			$entry['wf'] = '[:+=:]30';
			$cards = title_element_cards();
			$items[] = $cards[array_rand($cards)];
			break;
		case 47:
			$items[] = array('生命探测器','ER',1,1,'');
			$items[] = array('探测器电池','BR',2,1,'');
			break;
		case 48:
			$items[] = array('广域生命探测器','ER',1,1,'2');
			break;
		case 49:
			$items[] = array('☆法式长棍面包☆','HB',100,3,'');
			$items[] = array('水','HS',60,1,'');
			break;
		case 50:
			$items[] = array('法式面包棍棒','WP',120,25,'NRz');
			break;
		case 62:
		case 119:
			return array('exp'=>'[:+=:]150');
		case 65:
			return array_fill_keys(array('wp','wk','wg','wc','wd','wf'),'[:+=:]50');
		case 67:
		case 68:
			return array('art'=>'Untainted Glory','artk'=>'A','arte'=>1,'arts'=>1,'artsk'=>'Z','artpara'=>'');
		case 71:
			$entry['exp'] = '[:+=:]150';
			$items[] = array('挑战者之印','Y',1,1,'');
			break;
		case 74:
			$items[] = array('「元素大师」称号卡','ZB',20,1,'');
			break;
		case 110:
			return array('ss'=>'[:+=:]150','mss'=>'[:+=:]150');
		case 125:
			return array('ss'=>'[:+=:]100','mss'=>'[:+=:]100');
		case 81:
			$items[] = array('毒药','Y',1,2,'');
			$items[] = array('面包','HH',120,1,'');
			break;
		case 82:
			$items[] = array('毒药','Y',1,3,'');
			break;
		case 83:
		case 84:
			$items[] = array('★阔剑地雷★','TN',800,1,'');
			break;
		case 86:
			$items[] = array('生命探测器','ER',1,1,'');
			break;
		case 87:
			$items[] = array('广域生命探测器','ER',1,1,'2');
			break;
		case 88:
		case 89:
			$items[] = array('驱云弹','EW',1,1,'1');
			break;
		case 90:
		case 91:
			$cards = array('海洋','大地','星空');
			shuffle($cards);
			$items[] = array('歌词卡片【'.$cards[0].'】','Y',1,1,'');
			if($id == 91) $items[] = array('歌词卡片【'.$cards[1].'】','Y',1,1,'');
			break;
		case 122:
			$items[] = array('退信','Y',1,1,'');
			break;
		case 95:
			$entry['mss'] = '[:+=:]98';
			$items[] = array('【恋歌】','ss',98,98,'Z');
			break;
		case 97:
			$cards = array(
				array('日＆月符『Royal Diamond Ring』','WF',432,'∞','riud'),
				array('梦幻『幻月』','WF',900,'∞','rdcm'),
				array('神枪『Spear The Gungnir』','WF',5500,1,'c'),
				array('紫奥义『弹幕结界』','WF',320,'∞','rd'),
			);
			$items[] = $cards[array_rand($cards)];
			break;
		case 101:
			return array('wep'=>'翼人的羽毛','wepk'=>'WK','wepe'=>125,'weps'=>1250,'wepsk'=>'i','weppara'=>'','wk'=>'[:+=:]50');
		case 104:
			$items[] = array('■秋刀鱼罐头■','HH',104,1,'');
			break;
		case 107:
			return array('arh'=>'赶工安全帽','arhk'=>'DH','arhe'=>70,'arhs'=>7,'arhsk'=>'','arhpara'=>'');
		case 111:
			return array(
				'arb'=>'白衣','arbk'=>'DB','arbe'=>10,'arbs'=>20,'arbsk'=>'','arbpara'=>'',
				'arh'=>'护士帽','arhk'=>'DH','arhe'=>3,'arhs'=>8,'arhsk'=>'','arhpara'=>'',
			);
		case 121:
			$cards = array('「奥西里斯之天空龙」-仮','「欧贝利斯克之巨神兵」-仮','「太阳神之翼神龙」-仮');
			$items[] = array('★神卡认证★','X',12,1,'');
			$items[] = array($cards[array_rand($cards)],'WC',100,1,'');
			break;
	}
	foreach($items as $index=>$item) {
		$i = 6 - $index;
		list($entry['itm'.$i],$entry['itmk'.$i],$entry['itme'.$i],$entry['itms'.$i],$entry['itmsk'.$i]) = $item;
		$entry['itmpara'.$i] = '';
	}
	return $entry;
}
