<?php
if(!defined('IN_GAME')) exit('Access Denied');

$build_title_defs = array(
    9361 => array('下层地头蛇', 'turf', '学会头衔技「街巷熟路」：在常磐市室内与街巷区域探索物品发现率提升8%，踩中非即死普通陷阱时有35%概率顺手拆解免伤并回收80～180元零件费。'),
    9362 => array('街角小卖部', 'kiosk', '学会头衔技「街角补给站」：每局最多2次，在场外消耗20怒气呼叫一份灵魂绑定的「湾城特制热便当」（生命恢复随湾城商业设施最高等级提升至180～300，耐久2）。'),
    9363 => array('伴生火苗', 'companion', '唤醒湾城首席伴生小种火随行（可在屏幕角落拖拽互动并直达纸娃娃工坊）：每行动12次自动修补手持武器与身体防具3点有限耐久；前4次合成有30%概率令有限耐久提升20%。'),
    9364 => array('天青造城师', 'anchor', '学会头衔技「天青锚点」：场外常规区域最多架设2次天青路标，身处锚点区域时交战攻防提升10%；每局1次可在场外折返锚点区域（若已成禁区则回到无月之影）并恢复30%最大体力。'),
);
foreach($build_title_defs as $bd_id => $bd_def) {
    $titles_list[$bd_id] = $bd_def[0];
    $title_desc[$bd_id] = array('class' => 'fcg-title fcg-title-'.$bd_id, 'title' => $bd_def[2]);
    $title_valid[$bd_id] = array('clbpara' => array('skill' => array('tl_build_'.$bd_def[1])));
}

$build_skill_defs = array(
    'turf' => array('街巷熟路', '在常磐市室内与街巷区域探索物品发现率提升8%；触发非即死普通陷阱时有35%概率拆解引信免除本次伤害，并回收80～180元零件费。'),
    'kiosk' => array('街角补给站', '每局最多2次，可在无遭遇场外消耗20怒气从技能面板呼叫一份灵魂绑定的「湾城特制热便当」（耐久2，生命恢复随湾城商业设施最高等级提升至180～300）。'),
    'companion' => array('伴生随行', '湾城首席伴生小种火随行（无任何轮椅惩罚）：可在左下角气泡互动；每移动或探索12次，自动修补手持武器与身体防具各3点有限耐久；每局前4次合成成功时有30%概率令产物有限耐久提升20%。'),
    'anchor' => array('天青锚点', '场外常规区域（非特殊视界、非英灵殿）最多架设2次天青路标；身处锚点所在区域时交战基础攻防提升10%。每局1次可在场外折返锚点区域（若已成禁区则回到无月之影）并恢复30%最大体力。'),
);
foreach($build_skill_defs as $bd_sk => $bd_sdef) {
    $cskills['tl_build_'.$bd_sk] = array('name' => $bd_sdef[0], 'tags' => array('passive'), 'desc' => $bd_sdef[1]);
}
unset($build_title_defs, $build_skill_defs, $bd_id, $bd_def, $bd_sk, $bd_sdef);
