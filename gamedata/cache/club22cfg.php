<?php

if(!defined('IN_GAME')) exit('Access Denied');

// 枫火歌者社团配置文件

// 收为随从的成功率（默认100%）
$fireseed_recruit_rate = 100;

// 跟随时强化玩家倍率（默认每个1%）
$fireseed_follow_bonus_rate = 1;

// 每一次探物检定成功率（默认60%）
$fireseed_search_rate = 60;

// 每一次削减NPC HP检定成功率（默认50%）
$fireseed_drain_rate = 50;

// 强化倍率（默认1x、8x、32x、64x、128x）
$fireseed_enhance_multipliers = array(
    '◆焰火' => 1,
    '✦烈焰火' => 8,
    '★华焰火★' => 32,
    '☾真焰火☽' => 64,
    '☼焰火☼' => 128
);

// 种火部署状态
$fireseed_deploy_modes = array(
    0 => '跟随', // 在战斗时增加玩家攻击/防御
    1 => '探物', // 部署在地图上，为玩家收集该地的掉落物品
    2 => '索敌', // 部署后稳定按照比率削减该地图NPC生命至最低1点
    3 => '隐藏'  // 没有额外效果
);

// 播火槽位解锁等级（共6槽：初始解锁2槽，升级依次解锁其余4槽）
$fireseed_ember_slots = array(
    1 => 0,
    2 => 0,
    3 => 5,
    4 => 9,
    5 => 13,
    6 => 17
);

// 播火五种种火配置
$fireseed_ember_types = array(
    'refrain' => array(
        'name' => '覆唱',
        'cost' => 1,
        'levels' => 3,
        'msp' => 25,
        'ss' => 20,
        'summary' => '体力上限+25、歌魂及上限+20 + ◆焰火',
        'item' => array('itm' => '◆焰火', 'itmk' => 'A', 'itme' => 1, 'itms' => 1, 'itmsk' => '')
    ),
    'love' => array(
        'name' => '爱恋',
        'cost' => 1,
        'levels' => 3,
        'all_prof' => 8,
        'summary' => '全系熟练度+8 + ◆焰火',
        'item' => array('itm' => '◆焰火', 'itmk' => 'A', 'itme' => 1, 'itms' => 1, 'itmsk' => '')
    ),
    'compassion' => array(
        'name' => '怜悯',
        'cost' => 1,
        'levels' => 4,
        'mhp' => 15,
        'summary' => '生命上限+15 + ◆焰火',
        'item' => array('itm' => '◆焰火', 'itmk' => 'A', 'itme' => 1, 'itms' => 1, 'itmsk' => '')
    ),
    'obsession' => array(
        'name' => '执念',
        'cost' => 1,
        'levels' => 4,
        'att' => 10,
        'def' => 15,
        'summary' => '基础攻+10、基础防+15 + ◆火之碎片',
        'item' => array('itm' => '◆火之碎片', 'itmk' => 'HB', 'itme' => 13337, 'itms' => 1, 'itmsk' => '')
    ),
    'hope' => array(
        'name' => '希望',
        'cost' => 2,
        'levels' => 6,
        'mhp' => 15,
        'msp' => 25,
        'all_prof' => 8,
        'ss' => 20,
        'summary' => '命+15、体+25、全熟+8、歌魂+20 + ✦烈焰火',
        'item' => array('itm' => '✦烈焰火', 'itmk' => 'A', 'itme' => 50, 'itms' => 50, 'itmsk' => 'H')
    )
);

?>
