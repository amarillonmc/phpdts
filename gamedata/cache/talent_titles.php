<?php
if(!defined('IN_GAME')) exit('Access Denied');
include GAME_ROOT.'./gamedata/cache/talent_1.php';
$talent_quotes = array(
	'blasty'  => '别管迎面吹来的是风雪还是子弹，亮出拳头冲过去就完事了！',
	'dante'   => '只要我还站在这里半步未退，身后的门槛就绝不会让人跨过去。',
	'akane'   => '武艺不是为了夺走性命而练的——锁住失控的锋芒，胜负便已分晓。',
	'holly'   => '风雪再大也盖不住心跳与呼吸，我已经看见你的破绽落在哪儿了。',
	'sandy'   => '跟着狐火的拍子走吧，至于前面是捷径还是恶作剧……猜猜看呀？',
	'albert'  => '再精密的装甲也有螺丝松动的地方，拧下来刚好拿去补我的广播台！',
	'kiko'    => '咦，刚才那边是不是有什么危险飞过去了？算啦，反正没砸到头上！',
	'rook'    => '剑留在背上就够了。正面撞过来的对手，我用这双铁拳接下。',
	'bishop'  => '呼吸放平，风速校准完毕。在准星合拢的尽头，没有侥幸可言。',
	'knight'  => '每一层护甲都有应力集中的死穴，拆解它们和清理岩层没什么两样。',
	'pawn'    => '一步步顶着硝烟走到终线的小兵，可比站在原地的大人物绚烂多了！',
	'king'    => '信道已由一号与二号接管。在满屏噪波里，试着找找真正的坐标吧。',
	'queen'   => '一步踏入暗影，两步扣住咽喉，第三步落下时——提灯连火苗都不会晃。',
	'cannon'  => '灵符列阵，幻火听令——敢踏进这片视界，就别怪我连你的梦一块儿烧掉！',
	'guard'   => '等你察觉到伤口发冷的时候，我早就收刀走到下一条街口了。',
	'electro' => '从火花、走地羊到振翅的飞鸟，每一行稚嫩的逻辑都在自己学着发光。',
);
foreach($talent_trees as $talent_key => $talent_tree) {
	$talent_title_id = $talent_tree['title_id'];
	$titles_list[$talent_title_id] = $talent_tree['title'];
	$talent_q = isset($talent_quotes[$talent_key]) ? '“'.$talent_quotes[$talent_key]."”\n      - " : '';
	$title_desc[$talent_title_id] = array('class'=>'tclan','title'=>$talent_q.'在支持天赋的大房间或标准房，佩戴入场即可使用'.$talent_tree['name'].'树已永久收集的专属技能。');
	// 白值和入场福利由账户当前投入决定，头衔本身不重复发放数值。
	$title_valid[$talent_title_id] = array();
}
unset($talent_trees,$talent_key,$talent_tree,$talent_title_id,$talent_quotes,$talent_q,$talent_race_rules);
