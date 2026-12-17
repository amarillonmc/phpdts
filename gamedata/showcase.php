<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 每开一个公开展位所需切糕。正式服可在 config.inc.php 中定义 SHOWCASE_SLOT_PRICE 为 2333。
if(!defined('SHOWCASE_SLOT_PRICE')) define('SHOWCASE_SLOT_PRICE', 100);

function showcase_catalog()
{
	$items = array();
	foreach(array(
		'rook'=>array('车','铁城'), 'bishop'=>array('象','灵翼'), 'knight'=>array('马','破石'),
		'pawn'=>array('兵','银锤'), 'king'=>array('王','电反'), 'queen'=>array('后','三步'),
		'cannon'=>array('炮','白凰'), 'guard'=>array('士','绯刹')
	) as $id=>$p) {
		$items[$id] = array('name'=>$p[0].'之令牌','kind'=>'Z','source'=>'新红杀八教头 · '.$p[1]);
	}
	foreach(array(
		'chess'=>array('棋子徽章','A','新红杀八教头'),
		'antenna'=>array('中继天线','A','电反的蒸汽羊 · 一号、二号'),
		'paw'=>array('动物团徽章','A','湾城投影 · 动物团'),
		'seal'=>array('书院印章','A','善德、恶德'),
		'legacy'=>array('旧红杀徽章','A','旧红杀八教头'),
		'glass'=>array('双Z沙漏徽章','A','DIAMOND、OMICRON'),
		'charm'=>array('奇怪的挂件','AD','林无月'),
		'hank'=>array('我打败HANK了！','Z','真职人 · Hank'),
		'tdg'=>array('我成功TDGSGL了！','Z','真职人 · 爱情上甘岭'),
		'tea'=>array('荼荼丸的茶','Z','真职人 · 221'),
		'pilot'=>array('罗德不列颠号机师钥匙','Z','真职人 · Erul Tron'),
		'jackpot'=>array('点击量终于爆表了！','Z','真职人 · 【77-JACKPOT】'),
		'monkey'=>array('TDG压片猴','Y','Acg_Xilin'),
		'arcade'=>array('大往生什么的『黄流』什么的才没看到呢！','Y','本气（？） 叶留佳'),
		'dragon'=>array('龙虎标记','A','模板主角 · 红暮、蓝凝'),
		'button'=>array('红色按钮','A','【SANMA_TK】'),
		'echo'=>array('我打败残留的思念了！','Z','时光重现 · 残留的思念'),
		'ten'=>array('打倒10体思念之证','Z','时光重现 · Exocet'),
		'frost'=>array('触死霜火的证明','Z','时光重现 · 霜火协奏曲'),
		'dice'=>array('击破思念10体之色子','Z','时光重现 · 脸骑士-菜包')
	) as $id=>$p) {
		$items[$id] = array('name'=>$p[0],'kind'=>$p[1],'source'=>$p[2]);
	}
	// 次数是达成总数。只依赖实际成就进度，避免发奖和成就各存一份。
	foreach(array(
		506=>array('四季八音盒','四季巡演'),
		659=>array('双人票根','擦肩而过'),
		667=>array('星轨秒表','第一宇宙速度'),
		505=>array('变形的弹头','可爱，温柔，强大，但……'),
		660=>array('被划掉的最后一页','剧本之外'),
		669=>array('三次拒收的账单','被拒收的归零'),
		17=>array('熔在一起的表针','核爆全灭',array(7,17,37)),
		624=>array('第十五层按钮','十五层之外'),
		631=>array('冰炎双齿钥匙','冰炎合璧',array(1,3,7)),
		633=>array('两柱之间的棱镜','真实解离',array(1,3,7)),
		674=>array('断链铁球','未坠的铁球',array(1,3,7)),
		200=>array('五色书签','不动的大图书馆'),
		210=>array('猫爪警告牌','请勿投喂')
	) as $aid=>$p) {
		$items['a'.$aid] = array('name'=>$p[0],'source'=>'成就 · '.$p[1],'aid'=>$aid,'steps'=>$p[2] ?? array(3,7,17));
	}
	return $items;
}
