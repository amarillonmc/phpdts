<?php

if (!defined('IN_GAME')) {
    exit('Access Denied');
}

/*
 * 莱卡的进击 2.0：集中平衡与文案配置
 * Laika Advent 2.0: centralized balance & copy configuration
 *
 * 数值基线严格对应 YELLOWKNIFE 资源层。
 * Numerical baseline strictly aligns with YELLOWKNIFE resources.
 */
global $laika_mode_config;
$laika_mode_config = Array(
    'version' => 2,

    // 星辰之代价 / Astra Pretium
    'tax' => Array(
        // 累计击杀积分达到此阈值时触发一次普通计价。
        // Trigger one ordinary levy whenever accumulated NPC kill points reach this threshold.
        'npc_point_threshold' => 15,
        'excluded_npc_types' => Array(91),
        'exclude_quest_npcs' => true,
        // 各 NPC type 对应的计价积分；未显式列出的有效 NPC 默认计 default_npc_points 分。
        'default_npc_points' => 5,
        'npc_type_points' => Array(
            91 => 0,
            90 => 1, // 各路党派小兵
            92 => 1, // 种火
            93 => 1, // 自律AI小兵
            2  => 3, // 全息幻象
            5  => 3, // 杏仁豆腐
            11 => 3, // 真职人
            14 => 3, // 数据碎片（二形态）
            20 => 3, // 英雄
            25 => 3, // 佣兵
        ),
        // 拒绝NPC计价时撤销的击杀衍生状态；仅快照相关键。
        'rollback_clbpara_keys' => Array('achvars', 'quest', 'skillpara'),
        'severity_rates' => Array(
            'ordinary'  => 10,
            'important' => 15,
            'threshold' => 20,
        ),
        'stat_pool' => Array(
            'mhp'   => Array('name' => '生命上限', 'floor' => 100),
            'msp'   => Array('name' => '体力上限', 'floor' => 100),
            'att'   => Array('name' => '基础攻击', 'floor' => 10),
            'def'   => Array('name' => '基础防御', 'floor' => 10),
            'money' => Array('name' => '金钱', 'floor' => 0),
            'rp'    => Array('name' => '报应', 'floor' => 0),
            'wp'    => Array('name' => '殴系熟练度', 'floor' => 0),
            'wk'    => Array('name' => '斩系熟练度', 'floor' => 0),
            'wg'    => Array('name' => '射系熟练度', 'floor' => 0),
            'wc'    => Array('name' => '投系熟练度', 'floor' => 0),
            'wd'    => Array('name' => '爆系熟练度', 'floor' => 0),
            'wf'    => Array('name' => '灵系熟练度', 'floor' => 0),
        ),
        // 对齐 YELLOWKNIFE 实际成长曲线；同维度单步连跨多档时合并为最高档计价一次。
        'stat_thresholds' => Array(
            'lvl'          => Array(15, 30, 50),
            'mhp'          => Array(800, 2000, 5000),
            'msp'          => Array(600, 1200, 2500),
            'att'          => Array(250, 600, 1500),
            'def'          => Array(250, 600, 1500),
            'mastery'      => Array(250, 600, 1500),
            'weapon_power' => Array(400, 1200, 3500),
            'armor_power'  => Array(600, 1800, 4000),
            'money'        => Array(3000, 15000, 45000),
        ),
        'stat_labels' => Array(
            'lvl'          => '等级',
            'mhp'          => '生命上限',
            'msp'          => '体力上限',
            'att'          => '基础攻击',
            'def'          => '基础防御',
            'mastery'      => '最高武器熟练度',
            'weapon_power' => '手持武器效果',
            'armor_power'  => '全身防具总效',
            'money'        => '金钱',
        ),
        // 不会被抽作器物代价夺走；三块概念石保留在此保护列表中。
        'protected_items' => Array(
            '移动PC', '挑战者之印', '挑战者之印Ⅱ', '黑色碎片',
            '【我想要领略真正的红杀之力】', '破灭之诗',
            '社员专用的ID卡', '冰炎钥匙·炎', '冰炎钥匙·冰', '游戏解除钥匙',
            '十字发卡', '黑色发卡', '武神之魂', '琉璃血',
            '歌词卡片【海洋】', '歌词卡片【星空】', '歌词卡片【大地】',
            '『C.H.A.O.S』', '『T.E.R.R.A』', '『A.Q.U.A』', '『V.E.N.T.U.S』', '『G.A.M.E.O.V.E.R』',
            '双面星轨怀表', '没有温度的星屑披风扣',
        ),
        // 真正进入背包时触发一次重要进度计价（移出三块概念石，避免 CHAOS 清包后连环强拆穿戴装备）。
        'important_items' => Array(
            '移动PC', '挑战者之印', '挑战者之印Ⅱ', '黑色碎片',
            '【我想要领略真正的红杀之力】', '破灭之诗',
            '社员专用的ID卡', '冰炎钥匙·炎', '冰炎钥匙·冰', '游戏解除钥匙',
            '十字发卡', '黑色发卡', '武神之魂', '琉璃血',
            '歌词卡片【海洋】', '歌词卡片【星空】', '歌词卡片【大地】',
            '『C.H.A.O.S』', '『G.A.M.E.O.V.E.R』',
        ),
        'conditions' => Array(
            'blood_tithe' => Array(
                'name' => '流血公理',
                'actions' => 12,
                'hp_loss_percent' => 4,
                'sp_loss_percent' => 0,
            ),
            'star_tithe' => Array(
                'name' => '失重公理',
                'actions' => 15,
                'hp_loss_percent' => 0,
                'sp_loss_percent' => 8,
            ),
            'double_tithe' => Array(
                'name' => '双星公理',
                'actions' => 10,
                'hp_loss_percent' => 3,
                'sp_loss_percent' => 5,
            ),
        ),
    ),

    // 哇呼~悖论祝福 / Wafuu~ Paradoxical Blessing
    'blessing' => Array(
        'first_offer_min_actions' => 10,
        'first_offer_max_actions' => 16,
        'offer_min_actions'       => 15,
        'offer_max_actions'       => 24,
        'duration_min_actions'    => 12,
        'duration_max_actions'    => 18,
        'offer_count'             => 3,
        'initial_rerolls'         => 2,
        'axiom_title_bonus_rerolls' => 1,
        'skip_sp_cost'            => 60,
        'skip_money_cost'         => 300,
        // 16 种正面祈愿池（计算钩子驱动，不改写落库基础面板）
        'pool' => Array(
            // Ⅰ. 恒星·战斗乘区系
            'supernova' => Array(
                'name' => '超新星祝福',
                'choice' => '让每一击都成为终结',
                'buff_desc' => '造成的最终战斗伤害提高75%',
                'allowed_debuffs' => Array('armor_collapse', 'recoil_burn', 'blind_fire'),
            ),
            'roche_limit' => Array(
                'name' => '洛希极限祝福',
                'choice' => '撕碎靠近我的一切',
                'buff_desc' => '遭遇战必定己方先制，且总攻击力提高35%',
                'allowed_debuffs' => Array('no_escape', 'recoil_burn', 'armor_collapse'),
            ),
            'event_horizon' => Array(
                'name' => '视界祝福',
                'choice' => '让任何冲击都无法穿透我',
                'buff_desc' => '承受的一切战斗、陷阱与环境伤害降低55%',
                'allowed_debuffs' => Array('thrust_decay', 'heavy_search', 'half_supply'),
            ),
            'pulsar' => Array(
                'name' => '脉冲星祝福',
                'choice' => '让星光替我洞穿壁垒',
                'buff_desc' => '攻击命中额外附加无视防御的星辰固定伤害',
                'allowed_debuffs' => Array('blind_fire', 'recoil_burn', 'exposed_orbit'),
            ),
            'gravity_assist' => Array(
                'name' => '引力弹弓祝福',
                'choice' => '借强敌的质量加速',
                'buff_desc' => '对生命上限高于自身的目标终伤提高90%，且交战经验与熟练增量翻倍',
                'allowed_debuffs' => Array('bully_giant', 'no_escape', 'exposed_orbit'),
            ),
            // Ⅱ. 轨道·探索与节奏系
            'warp_drive' => Array(
                'name' => '曲率航行祝福',
                'choice' => '让我一步跨越整片星海',
                'buff_desc' => '跨图移动返还全部消耗体力，并恢复5%最大生命与体力',
                'allowed_debuffs' => Array('heavy_search', 'half_supply', 'armor_collapse'),
            ),
            'deep_survey' => Array(
                'name' => '深空巡天祝福',
                'choice' => '让隐匿之物尽数显现',
                'buff_desc' => '探索时有45%概率额外析出星尘金钱或直接强化穿戴武防',
                'allowed_debuffs' => Array('exposed_orbit', 'peace_pact', 'heavy_search'),
            ),
            'lagrange_point' => Array(
                'name' => '拉格朗日祝福',
                'choice' => '给我一段绝对静默的喘息',
                'buff_desc' => '免疫陷阱与环境伤害，休整恢复量×2.5，且每次行动自动清除1项普通受伤',
                'allowed_debuffs' => Array('peace_pact', 'thrust_decay'),
            ),
            'zero_point' => Array(
                'name' => '零点能祝福',
                'choice' => '让器物的磨损归于虚无',
                'buff_desc' => '穿戴装备的有限耐久与电子设备电量在行动后自动还原',
                'allowed_debuffs' => Array('half_supply', 'blind_fire', 'heavy_search'),
            ),
            // Ⅲ. 炼金·成长与特化系
            'nebula_plenty' => Array(
                'name' => '丰饶星云祝福',
                'choice' => '让星尘的馈赠向我汇聚',
                'buff_desc' => '击败敌人获得金钱×2.5，且磨刀石、钉、针线包与技能书收益提高50%',
                'allowed_debuffs' => Array('wealth_reclaim', 'exposed_orbit', 'armor_collapse'),
            ),
            'nucleosynthesis' => Array(
                'name' => '星核聚变祝福',
                'choice' => '让微弱的火光锻造锋芒',
                'buff_desc' => '每次交战当前武器熟练度+10；击破种火时主武器与身体防具效果各+12',
                'allowed_debuffs' => Array('wealth_reclaim', 'half_supply', 'no_escape'),
            ),
            'blue_shift' => Array(
                'name' => '蓝移祝福',
                'choice' => '让我理解所有武器的轨迹',
                'buff_desc' => '交战命中率提高25%，且总攻击力与总防御力各提高45%',
                'allowed_debuffs' => Array('heavy_search', 'half_supply', 'recoil_burn'),
            ),
            'musica_universalis' => Array(
                'name' => '天球和声祝福',
                'choice' => '让群星共鸣我的旋律',
                'buff_desc' => '歌唱返还50%消耗体力、歌魂增长翻倍并恢复12%最大生命',
                'allowed_debuffs' => Array('coordinate_broadcast', 'peace_pact', 'armor_collapse'),
            ),
            // Ⅳ. 奇点·跨系统与混沌系
            'axiom_eclipse' => Array(
                'name' => '公理食相祝福',
                'choice' => '让我暂时隐入天平的盲区',
                'buff_desc' => '接下来10次行动内冻结一切星辰之代价计价（关键物品与越档直接免代价成立）',
                'duration' => 10,
                'allowed_debuffs' => Array('thrust_decay', 'armor_collapse', 'half_supply'),
            ),
            'retrograde_cog' => Array(
                'name' => '逆行摆锤祝福',
                'choice' => '让咬合的齿轮暂缓片刻',
                'buff_desc' => '若齿轮已启动则立即回拨12格刻度且推进减半；若未启动则获800金钱、120经验且总攻防+30%',
                'allowed_debuffs' => Array('recoil_burn', 'half_supply', 'exposed_orbit'),
            ),
            'quantum_superposition' => Array(
                'name' => '量子叠加祝福',
                'choice' => '把观测结果交给坍缩瞬间',
                'buff_desc' => '攻击造成的最终战斗伤害在50%至260%之间随机坍缩',
                'allowed_debuffs' => Array('quantum_fragile', 'blind_fire', 'no_escape'),
            ),
        ),
        // 13 项反面定义（含坐标广播与冷面天平揭晓评语）
        'debuff_pool' => Array(
            'armor_collapse' => Array(
                'name' => '质量坍缩',
                'desc' => '含防具在内的总防御力降低45%',
                'comment' => '“哇呼～把质量借给锋芒的话，外壳自然会像薄冰一样变脆。”',
            ),
            'recoil_burn' => Array(
                'name' => '过热轨道',
                'desc' => '每次攻击造成伤害后流失7%最大生命（最低留1血），且有限耐久武器额外磨损1点',
                'comment' => '“超出常规的推力会顺着握柄烧回自身。天平不会替你冷却。”',
            ),
            'no_escape' => Array(
                'name' => '引力井锁定',
                'desc' => '遭遇战中无法逃跑，且承受的战斗伤害提高20%',
                'comment' => '“哇呼～落入视界内侧的星体，本来就不存在折返的轨道。”',
            ),
            'thrust_decay' => Array(
                'name' => '推力衰减',
                'desc' => '造成的最终战斗伤害降低35%',
                'comment' => '“既然把星光拿去加固壁垒，投向外界的动能便理应衰减。”',
            ),
            'blind_fire' => Array(
                'name' => '星差偏移',
                'desc' => '交战命中率降低22%（最低保留35%）',
                'comment' => '“哇呼～光速被拉偏了一点点。你瞄准的只是上一瞬间的残影。”',
            ),
            'bully_giant' => Array(
                'name' => '巨星偏执',
                'desc' => '对生命上限不高于自身的目标最终伤害降低45%',
                'comment' => '“借巨星引力加速的航线，在微小的尘埃面前反而无从借力。”',
            ),
            'heavy_search' => Array(
                'name' => '高重勘探',
                'desc' => '每次探索额外流失25点体力（不足时扣减生命，最低留1血）',
                'comment' => '“哇呼～脚下的重力调高了。每翻找一寸地面，都要多付一份喘息。”',
            ),
            'exposed_orbit' => Array(
                'name' => '星图暴露',
                'desc' => '承受的陷阱、毒物与环境伤害提高80%，且失去强制先制优势',
                'comment' => '“过亮的星轨无法藏身暗处。周遭的陷阱与视线都会先一步找到你。”',
            ),
            'peace_pact' => Array(
                'name' => '静默戒律',
                'desc' => '一旦主动发起攻击，当前祝福将在战后破碎并流失50%当前体力',
                'comment' => '“哇呼～这是只属于静默者的停泊点。拔出武器的瞬间，许可就会作废。”',
            ),
            'half_supply' => Array(
                'name' => '熵增补给',
                'desc' => '使用生命与体力补给品时实际恢复量降低50%',
                'comment' => '“封闭系统的耗散不可逆转。你吞下的补给，有一半已经归还了虚空。”',
            ),
            'wealth_reclaim' => Array(
                'name' => '余烬回收',
                'desc' => '每场交战后增加35点报应；祝福消散瞬间群星将收回当时现存金钱的40%',
                'comment' => '“哇呼～暂借的星尘总要连同因果一起归还。账期结束时我会来取。”',
            ),
            'quantum_fragile' => Array(
                'name' => '相位不稳',
                'desc' => '承受的战斗伤害在70%至190%之间随机坍缩',
                'comment' => '“把命运交给坍缩的人，自己也会变成不确定的波纹。”',
            ),
            'coordinate_broadcast' => Array(
                'name' => '星标显影',
                'desc' => '每次歌唱或击杀目标时，你的当前所在位置将被群星广播至全场',
                'comment' => '“哇呼～共鸣声传得很远。夜空已经替你把坐标标给所有人了。”',
            ),
        ),
    ),

    // 宇宙公理之齿轮 / Cog of Cosmic Axiom
    'cog' => Array(
        'warning_item' => '移动PC',
        'team_scale_per_extra_member' => 0.5,
        'team_scale_max_members' => 4,
        'trigger_items' => Array(
            '挑战者之印'                   => Array('route' => 'executor',     'name' => '幻影执行官线', 'budget' => 100),
            '挑战者之印Ⅱ'                 => Array('route' => 'executor',     'name' => '幻影执行官线', 'budget' => 100),
            '【我想要领略真正的红杀之力】' => Array('route' => 'redblue',      'name' => '真红蓝线',     'budget' => 120),
            '黑色碎片'                     => Array('route' => 'darkforce',    'name' => 'Dark Force线', 'budget' => 100),
            '破灭之诗'                     => Array('route' => 'dissociation', 'name' => '旧解离线',     'budget' => 150),
        ),
        'checkpoints' => Array(
            'executor_kill_rebate' => 15,
            'executor_max_kills'   => 3,
            'redblue_half_rebate'  => 25,
            'darkforce_evo_rebate' => 20,
            'dissociation_items'   => Array(
                '十字发卡'       => Array('key' => 'dis_hairpin', 'rebate' => 20),
                '琉璃血'         => Array('key' => 'dis_blood',   'rebate' => 20),
                '武神之魂'       => Array('key' => 'dis_soul',    'rebate' => 20),
                '『C.H.A.O.S』' => Array('key' => 'dis_chaos',   'rebate' => 20),
            ),
        ),
        'stage_percentages' => Array(1 => 1, 2 => 40, 3 => 70, 4 => 100),
        'effects' => Array(
            1 => Array('hp_loss_percent' => 0,  'sp_loss_percent' => 3,   'att_decay_percent' => 0, 'def_decay_percent' => 0, 'max_decay_percent' => 0),
            2 => Array('hp_loss_percent' => 0,  'sp_loss_percent' => 5,   'att_decay_percent' => 0, 'def_decay_percent' => 1, 'max_decay_percent' => 0),
            3 => Array('hp_loss_percent' => 3,  'sp_loss_percent' => 8,   'att_decay_percent' => 1, 'def_decay_percent' => 1, 'max_decay_percent' => 0),
            4 => Array('hp_loss_percent' => 10, 'sp_loss_percent' => 100, 'att_decay_percent' => 3, 'def_decay_percent' => 3, 'max_decay_percent' => 2),
        ),
        'stage_text' => Array(
            1 => '第一枚齿轮咬合。你的体力开始被世界抽走。',
            2 => '第二枚齿轮咬合。防御法则正在磨损。',
            3 => '第三枚齿轮咬合。生命、攻击与防御一同被牺牲。',
            4 => '宇宙公理完成闭环。继续行动将迅速烧尽你的存在。',
        ),
        'route_verdicts' => Array(
            'executor'     => '“向虚拟秩序的代行者举起叛旗——哇呼～那就用你自己的存续，去丈量管理员的权限吧。”',
            'redblue'      => '“渴望领略双星并立的极境锋芒？越炽烈的战意，在天平另一端就越需要等重的燃烧。”',
            'darkforce'    => '“敲碎漆黑碎片、主动呼唤深渊之影的人，理应先一步承受被虚无蚕食的重量。”',
            'dissociation' => '“哇呼～唱响了拆解幻境的旋律呢。在触及世界外侧之前，先证明你的存在不会随之一同散架吧。”',
        ),
        'anneal_verdicts' => Array(
            'executor'     => '“代行者的投影崩落了一角，压在你身上的秩序刻度随之松动。”',
            'redblue'      => '“双星的攻势被你折断其一，沸腾的公理齿轮暂时退去了部分热量。”',
            'darkforce'    => '“深渊幼壳褪去、真身显露，因果张力在蜕变间隙出现了短暂的回落。”',
            'dissociation' => '“解离的楔子已钉入坐标，坍缩的世界为你让出了片刻喘息的余地。”',
        ),
    ),

    // 冷面公理轮换文案池 / Cold cosmic-axiom rotating copy
    'copy' => Array(
        'tax_intro' => Array(
            '白色披风的内侧掠过一片没有温度的星空。<br>莱卡并未看向你，只是在衡量刚刚发生的“前进”。',
            '过大的白色圆帽垂下阴影。<br>那双冰蓝色的眼瞳里没有谴责，也没有赞许，只有一架正在归零的天平。',
            '“哇呼～”<br>毫无起伏的尾音散去后，星光在你面前凝成冷硬的刻度：“观测到新的增量。”',
            '她悬在任何武器都无法触及的轨道上，翻开并不存在纸页的群星账簿。',
            '“前进的重量已经测算完毕。请决定这笔增量的去向。”',
        ),
        'tax_refuse_log' => Array(
            '“牺牲未成立，增量予以抹除。”刚刚发生的前进像从未存在过一样退回原点。',
            '“哇呼～记录回退。”天平倾斜的瞬间，世界拒绝承认你刚才迈出的那一步。',
            '莱卡合上账页。被拒绝支付代价的结果，顺着因果原路折返。',
            '没有任何惩罚降下；仅仅是你所取得的进展被公理安静地擦去了。',
        ),
        'blessing_intro' => Array(
            '<span class="lime b">“哇呼～”</span><br><br>只有这一声感叹还残留着旧日外壳的轻盈。紧接着，三道彼此矛盾的星光落到你面前。',
            '星空披风在无风的高处微微垂落。<br><br>“群星可以借给你一段偏离常规的轨道——连同它的反作用力一起。”',
            '<span class="lime b">“哇呼～星轨出现了分岔。”</span><br><br>少女模样的公理伸出手心，三枚只露出正面光泽的星屑静静悬浮。',
            '冰蓝色的视线穿过夜空落在你身上。<br><br>“许愿也是前进的一种。在翻开背面之前，先挑出你最需要的那束光吧。”',
        ),
    ),
);

?>
