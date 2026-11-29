<?php
if (!defined('IN_GAME')) exit('Access Denied');
require GAME_ROOT.'gamedata/cache/gamecfg_1.php';
$validlimit = 1;
$rsgame_bots = $gamblingon = $npcchaton = $coldtimeon = 0;
$combolimit = $deathlimit = $chase_obbs = $dfight_obbs = 0;
$corpseprotect = 0;
// 恢复大房间正常地图物资、合成与解禁节奏；每 3 次死亡推进 1 禁物资/商店档位，不运行时间禁区。
$flash_config = array(
    'seconds' => 3600,
    'revivals' => 11,
    'ban_steps' => array(1, 1, 2, 2, 3, 3, 4, 4, 4, 4, 4, 4),
    'deaths_per_tier' => 3,
    'boundary_revives' => 7,
    'sweep_hp' => .3,
    'battle_batch' => 5,
    'sweep_batch' => 6,
    'scout_sp' => 15,
    'rush_sp' => 30,
    'return_sp' => 30,
    'erosion_hp' => .10,
    'erosion_max' => 2,
    'clue_searches' => 3,
    'mine_places' => array(3, 25, 26), // 雪之镇、妖精驿站、键刃墓场；只在开局种植。
    'idle_seconds' => 10,
    'idle_hp' => 2,
    'idle_sp' => 3,
    'credits_win' => array('normal' => 5, 'true' => 12, 'easter' => 8),
);
