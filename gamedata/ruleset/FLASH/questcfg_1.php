<?php
if (!defined('IN_GAME')) exit('Access Denied');
// 精简任务结构：仅保留死亡遗失物找回、开局固定排雷支援，以及报告册/边角线索记录。
$questcfg_global = array('max_active' => 20, 'assign_obbs' => 0);
$questcfg = array(
    'FL_disarm' => array('title' => '给后来者留条路', 'floor_board' => true),
);
foreach (array('first' => '第一页', 'horou' => '七色反弹', 'orihime' => '野生解放', 'saya' => '结界与锁血', 'final' => '门后的剪影', 'button' => '危险，勿触') as $key => $title) {
    $questcfg['FL_report_'.$key] = array('title' => '死亡报告册 · '.$title, 'floor_board' => true);
}
