<?php
if(!defined('IN_GAME')) exit('Access Denied');

# 套装相关配置文件

# 套装部件登记：（部位 → 装备名 → 对应套装编号）
$set_items = Array
(
	'wep' => Array
	(
		'节操炸弹' => 'jc',
		'寂寞' => 'jm',
		'幻之刃' => 'fan',
		'幻之使魔' => 'fan',
		'永恒之桶' => 'ete',
		'新华里的投入' => 'xhl',
		'新华里的震撼' => 'xhl',
		'新华里的乱舞' => 'xhl',
		'新华里的手势' => 'xhl',
		'新华里的呐喊' => 'xhl',
		'新华里的眼神' => 'xhl',
		'原型武器P' => 'proto',
		'原型武器K' => 'proto',
		'原型武器G' => 'proto',
		'原型武器C' => 'proto',
		'原型武器D' => 'proto',
		'原型武器F' => 'proto',
		'针筒' => 'nurse',
		'好人卡13连击' => 'card',
		'四季流转的咏叹调' => 'season',
	),

	'arb' => Array
	(
		'节操' => 'jc',
		'幻之甲' => 'fan',
		'永恒之甲' => 'ete',
		'新华里的西服' => 'xhl',
		'实验装甲B' => 'proto',
		'纸铠甲' => 'paper',
		'白衣' => 'nurse',
		'【春雨夏海，秋叶冬雪】' => 'season',
		'✦✦✦烈篝火' => 'fs2',
		'★华篝火★' => 'fs3',
		'☾真篝火☽' => 'fs4',
		'☼篝火☼' => 'fs5',
	),

	'arh' => Array
	(
		'节操' => 'jc',
		'寂寞' => 'jm',
		'幻之盔' => 'fan',
		'永恒之盔' => 'ete',
		'新华里的领带' => 'xhl',
		'实验装甲H' => 'proto',
		'护士帽' => 'nurse',
		'✦✦✦烈埋火' => 'fs2',
		'★华埋火★' => 'fs3',
		'☾真埋火☽' => 'fs4',
		'☼埋火☼' => 'fs5',
	),

	'ara' => Array
	(
		'节操' => 'jc',
		'寂寞' => 'jm',
		'幻之手镯' => 'fan',
		'永恒之手镯' => 'ete',
		'新华里的手表' => 'xhl',
		'实验装甲A' => 'proto',
		'电子马克笔' => 'paper',
		'✦✦✦烈残火' => 'fs2',
		'★华残火★' => 'fs3',
		'☾真残火☽' => 'fs4',
		'☼残火☼' => 'fs5',
	),

	'arf' => Array
	(
		'节操' => 'jc',
		'寂寞' => 'jm',
		'幻之靴' => 'fan',
		'永恒之靴' => 'ete',
		'新华里的皮鞋' => 'xhl',
		'实验装甲F' => 'proto',
		'✦✦✦烈永火' => 'fs2',
		'★华永火★' => 'fs3',
		'☾真永火☽' => 'fs4',
		'☼永火☼' => 'fs5',
	),

	'art' => Array
	(
		'节操' => 'jc',
		'新华里的增员' => 'xhl',
		'实验饰品A' => 'proto',
	),
);

# 套装登记：
$set_items_info = Array
(
	'jc' => Array
	(
		// 套装名：
		'name' => '有节操！',
		// 套装组件上下限
		'active' => Array(1,6),
		'skill' => 'set_jc',
	),
	'jm' => Array
	(
		'name' => '是寂寞...',
		'active' => Array(1,4),
		'skill' => 'set_jm',
	),
	'xhl' => Array
	(
		'name' => '业务员',
		'active' => Array(1,6),
		'skill' => 'set_xhl',
	),
	'fan' => Array
	(
		'name' => '幻想之遗',
		'active' => Array(1,5),
		'skill' => 'set_fan',
	),
	'ete' => Array
	(
		'name' => '永恒之物',
		'active' => Array(1,5),
		'skill' => 'set_ete',
	),
	'proto' => Array
	(
		'name' => '试作一号机',
		'active' => Array(1,6),
		'skill' => 'set_proto',
	),
	'paper' => Array
	(
		'name' => '纸上谈兵',
		'active' => Array(1,2),
		'skill' => 'set_paper',
	),
	'nurse' => Array
	(
		'name' => '见习护士',
		'active' => Array(2,3),
		'skill' => 'set_nurse',
	),
	'card' => Array
	(
		'name' => '好人卡13连击',
		'active' => Array(1,1),
		'skill' => 'set_card',
	),
	'season' => Array
	(
		'name' => '四季巡演',
		'active' => Array(1,2),
		'skill' => 'set_season',
	),
	'fs2' => Array
	(
		'name' => '种火Ⅰ',
		'active' => Array(1,4),
	),
	'fs3' => Array
	(
		'name' => '种火Ⅱ',
		'active' => Array(1,4),
	),
	'fs4' => Array
	(
		'name' => '种火Ⅲ',
		'active' => Array(1,4),
	),
	'fs5' => Array
	(
		'name' => '种火Ⅳ',
		'active' => Array(1,4),
	),
);


?>
