<?php
if (!defined('IN_GAME')) {
    exit('Access Denied');
}

// QUEST NPC definitions (default ruleset)
// 任务NPC定义（默认规则）
// 仅追加sub，不覆盖原有类型定义 / Append subs only, keep base type settings

$quest_anpcinfo = array(
    93 => array(
        'sub' => array(
            // Q1: intruder hunter target
            'quest1_intruder' => array(
                'name' => '乱入的影子',
                'description' => '顺着踏雪测试端口溜进幻境夹层的越界残影，动作迅捷而充满敌意。',
                'icon' => 'quest_npc/quest1_intruder.jpg',
                'gd' => 'm',
                'wep' => '越界刺刃',
                'wepk' => 'WK',
                'wepe' => 180,
                'weps' => 80,
                'mhp' => 800,
                'msp' => 300,
                'att' => 220,
                'def' => 160,
                'lvl' => 18,
                'skill' => 120,
                'money' => 200,
                'pls' => 99,
            ),
            // Q2: protected NPC
            'quest2_protect' => array(
                'name' => '脆弱的来访者',
                'description' => '误入模拟战场的迷途访客，胸前挂着枚闪烁微光的踏雪遥测护航信标。',
                'icon' => 'quest_npc/quest2_protect.jpg',
                'gd' => 'f',
                'wep' => '防身电击棒',
                'wepk' => 'WP',
                'wepe' => 60,
                'weps' => 50,
                'mhp' => 500,
                'msp' => 200,
                'att' => 120,
                'def' => 100,
                'lvl' => 10,
                'skill' => 80,
                'money' => 50,
                'pls' => 99,
            ),
            // Q4: phantom NPC (non-hostile interaction)
            'quest4_phantom' => array(
                'name' => '逝去的幻影',
                'description' => '依附在旧照片折痕里的昔日残像，只是安静地伫立在风中等待一场告别。',
                'icon' => 'quest_npc/quest4_phantom.jpg',
                'gd' => 'f',
                'wep' => '无形回忆',
                'wepk' => 'WP',
                'wepe' => 1,
                'weps' => 1,
                'mhp' => 300,
                'msp' => 200,
                'att' => 1,
                'def' => 1,
                'lvl' => 1,
                'skill' => 1,
                'money' => 0,
                'pls' => 99,
            ),
            // Q5: experimental subject (purify)
            'quest5_subject' => array(
                'name' => '暴走的实验体',
                'description' => '过载失控的电掣测试壳体，唯有先压制其出力才能安全注入净化药剂。',
                'icon' => 'quest_npc/quest5_subject.jpg',
                'gd' => 'm',
                'wep' => '破坏冲动',
                'wepk' => 'WG',
                'wepe' => 140,
                'weps' => 70,
                'mhp' => 1200,
                'msp' => 400,
                'att' => 260,
                'def' => 180,
                'lvl' => 20,
                'skill' => 140,
                'money' => 150,
                'pls' => 99,
            ),
            // Q6: hide-and-seek
            'quest6_hide' => array(
                'name' => '捣蛋鬼',
                'description' => '披着涂鸦外罩四处乱窜的恶作剧测试外壳，口袋里揣着亮晶晶的糖果。',
                'icon' => 'quest_npc/quest6_hide.jpg',
                'gd' => 'r',
                'wep' => '无害恶作剧',
                'wepk' => 'WP',
                'wepe' => 1,
                'weps' => 1,
                'mhp' => 200,
                'msp' => 200,
                'att' => 1,
                'def' => 1,
                'lvl' => 1,
                'skill' => 1,
                'money' => 0,
                'pls' => 99,
            ),
            // Q7: idol encounter
            'quest7_idol' => array(
                'name' => '流浪偶像',
                'description' => '在废墟间独自排练台词与舞步的虚拟偶像投影，正等待台下亮起应援微光。',
                'icon' => 'quest_npc/quest7_idol.jpg',
                'gd' => 'f',
                'wep' => '舞台光芒',
                'wepk' => 'WC',
                'wepe' => 80,
                'weps' => 60,
                'mhp' => 700,
                'msp' => 300,
                'att' => 160,
                'def' => 120,
                'lvl' => 16,
                'skill' => 120,
                'money' => 80,
                'pls' => 99,
            ),
        ),
    ),
);

if(function_exists('ending_routes_enabled') && ending_routes_enabled()) {
$quest_anpcinfo[38]=array('num'=>0,'mhp'=>5000,'msp'=>5000,'att'=>650,'def'=>400,'lvl'=>50,'skill'=>500,'club'=>0,'money'=>200,'pls'=>99,'sub'=>array(
0=>array('name'=>'迁徙的加拿大鹅','gd'=>'m','icon'=>'ending_routes/type38_0.jpg','wep'=>'强健羽翼','wepk'=>'WP','wepe'=>500,'weps'=>999,'clbpara'=>array('er_sub'=>0)),
1=>array('name'=>'大排档袭击者','gd'=>'m','icon'=>'ending_routes/type38_1.jpg','wep'=>'改装砍刀','wepk'=>'WK','wepe'=>500,'weps'=>999,'clbpara'=>array('er_sub'=>1)),
2=>array('name'=>'失控的恶霸','gd'=>'m','icon'=>'ending_routes/type38_2.jpg','wep'=>'缠布重拳','wepk'=>'WP','wepe'=>500,'weps'=>999,'clbpara'=>array('er_sub'=>2)),
3=>array('name'=>'高隐猎手','gd'=>'m','icon'=>'ending_routes/type38_3.jpg','wep'=>'消音狙击步枪','wepk'=>'WG','wepe'=>500,'weps'=>999,'clbpara'=>array('er_sub'=>3)),
4=>array('name'=>'雾影','gd'=>'m','icon'=>'ending_routes/type38_4.jpg','wep'=>'蚀雾凝块','wepk'=>'WF','wepe'=>500,'weps'=>999,'clbpara'=>array('er_sub'=>4)),
));
}
