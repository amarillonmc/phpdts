<?php

if (!defined('IN_GAME')) {
    exit('Access Denied');
}

define('GAME_ROOT', dirname(__DIR__, 4).DIRECTORY_SEPARATOR);

function raid_test_assert($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
}

function get_clbpara($value)
{
    if (is_array($value)) return $value;
    if (empty($value)) return Array();
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : Array();
}

function get_itmsk_array($value)
{
    return $value === '' ? Array() : preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
}

function config($file, $cfg = 1)
{
    return GAME_ROOT.'gamedata/ruleset/RAIDCAGEDBIRD/cache/'.$file.'_1.php';
}

function diceroll($max)
{
    return isset($GLOBALS['raid_test_dice']) ? intval($GLOBALS['raid_test_dice']) : 0;
}

function addnpc($type, $sub, $num, $time = 0, $custom = null)
{
    $GLOBALS['raid_test_spawn'] = Array($type, $sub, $num, $custom);
    return Array(940);
}

function raid_test_player()
{
    $data = Array(
        'pid' => 1,
        'type' => 0,
        'name' => 'Tester',
        'nick' => '',
        'teamID' => '',
        'pls' => 1,
        'pgroup' => 0,
        'horizon' => 0,
        'club' => 1,
        'inf' => '',
        'hp' => 1000,
        'mhp' => 1000,
        'sp' => 1000,
        'msp' => 1000,
        'att' => 100,
        'def' => 100,
        'lvl' => 1,
        'money' => 0,
        'rp' => 100,
        'state' => 0,
        'clbpara' => Array(),
    );
    foreach (Array('wep', 'wep2', 'arb', 'arh', 'ara', 'arf', 'art') as $slot) {
        $data[$slot] = '';
        $data[$slot.'k'] = '';
        $data[$slot.'e'] = 0;
        $data[$slot.'s'] = 0;
        $data[$slot.'sk'] = '';
        $data[$slot.'para'] = '';
    }
    for ($i = 0; $i <= 6; $i++) {
        $data['itm'.$i] = '';
        $data['itmk'.$i] = '';
        $data['itme'.$i] = 0;
        $data['itms'.$i] = 0;
        $data['itmsk'.$i] = '';
        $data['itmpara'.$i] = '';
    }
    return $data;
}

$log = '';
$gamecfg = 1;
$nosta = 999;
$mode = 'command';
$action = '';
$bid = 0;
$moveto = 2;
$plsinfo = Array(0 => '入口', 1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D');
$hplsinfo = Array(3 => Array(121 => '代码源流'));
$arealist = Array(0, 4);
$areanum = 0;
$hack = 1;
$movesp = 10;
$movehp = 1;
$inf_move_sp = Array();
$gamevars = Array();

require_once GAME_ROOT.'gamedata/ruleset/RAIDCAGEDBIRD/include/ruleset.func.php';

$cfg = raid_get_config();
raid_test_assert(raid_mysql_string_literal("队'伍") === "X'e9989f27e4bc8d'", '账号与队名使用不可注入的MySQL十六进制字面量');
raid_test_assert($cfg['action']['boss_action_threshold'] === 3, '暴走鸟默认每三次全局行动执行一回合');
raid_test_assert($cfg['boss']['charge_start_rate'] === 30, '暴走鸟默认充能概率为30%');
raid_test_assert($cfg['boss']['charge_turns'] === 3, '暴走鸟默认充能三回合');
raid_test_assert($cfg['boss']['charging_icon'] === 203, '充能状态使用独立头像ID并保留a后缀大立绘约定');
raid_test_assert($cfg['boss']['leave_player_corpses_on_wipe'] === true, '地图消灭默认保留玩家尸体');
raid_test_assert($cfg['boss']['leave_npc_corpses_on_wipe'] === true, '地图消灭默认保留NPC尸体');
raid_test_assert($cfg['boss']['destroy_seal_parts_on_wipe'] === false, '地图消灭默认不摧毁封印部件');

$path = raid_shortest_path(1, 4, Array(
    1 => Array(2, 3),
    2 => Array(1, 4),
    3 => Array(1),
    4 => Array(2),
));
raid_test_assert($path === Array(1, 2, 4), 'BFS会沿邻接路线选择最短路径');
raid_test_assert(raid_next_route_step(1, 4, Array(1 => Array(2), 2 => Array(1, 4), 4 => Array(2))) === 2, '暴走鸟每回合只沿路径前进一步');

$player = raid_test_player();
raid_init_player_state($player);
raid_test_assert($player['clbpara']['raid']['trigger_actions'] === 0, '玩家RAID行动计数可以初始化');
raid_test_assert(raid_can_start_move_search('search', $player, 99), '合法原地探索会计入行动');
raid_test_assert(raid_can_start_move_search('move', $player, 2), '合法普通移动会计入行动');
raid_test_assert(!raid_can_start_move_search('move', $player, 1), '原地移动不会计入行动');

$action_player = raid_test_player();
ruleset_command_prepare_hook($action_player, 'search');
raid_test_assert(empty($action_player['clbpara']['raid']['completed_action']), '动作入口只登记资格，不会把失败探索当作成功');
ruleset_move_search_success_hook($action_player, 'search');
raid_test_assert($action_player['clbpara']['raid']['completed_action'] === 'search', '真实探索成功出口会登记完成标记');
ruleset_command_prepare_hook($action_player, 'tpmove');
ruleset_move_search_success_hook($action_player, 'search');
raid_test_assert(empty($action_player['clbpara']['raid']['completed_action']), '强制传送后的搜索不会取得普通行动资格');
$action_player['pass'] = 'bot';
ruleset_command_prepare_hook($action_player, 'move');
ruleset_move_search_success_hook($action_player, 'move');
raid_test_assert(empty($action_player['clbpara']['raid']['completed_action']), '机器人移动不会取得普通行动资格');

$forced_player = raid_test_player();
ruleset_command_prepare_hook($forced_player, 'search');
ruleset_move_search_success_hook($forced_player, 'search', true);
raid_test_assert(empty($forced_player['clbpara']['raid']['completed_action']), '龙卷风等强制传送不会被登记为移动或探索行动');
raid_test_assert(!empty($GLOBALS['raid_command_lock_handle']) && is_resource($GLOBALS['raid_command_lock_handle']),
    'RAID指令在共享状态改写期间持有进程锁');
raid_release_command_lock();
raid_test_assert(ruleset_command_request_begin_hook() && raid_command_lock_is_held(),
    'RAID请求可在读取玩家行之前取得整条指令锁');
ruleset_command_request_end_hook();
raid_test_assert(!raid_command_lock_is_held(), 'RAID请求结束钩子会释放指令锁');

$ruleset_source = file_get_contents(GAME_ROOT.'gamedata/ruleset/RAIDCAGEDBIRD/include/ruleset.func.php');
raid_test_assert(strpos($ruleset_source, 'if ($had_lock) raid_reconcile_seal_parts($data);') !== false
    && strpos($ruleset_source, 'else raid_reconcile_seal_parts();') !== false,
    '非指令页面的玩家初始化以锁内DB行而非旧data核对部件');

$legacy_bot_source = file_get_contents(GAME_ROOT.'botservice.php');
$legacy_bot_lock_pos = strpos($legacy_bot_source, 'ruleset_command_request_begin_hook()');
$legacy_bot_read_pos = strpos($legacy_bot_source, 'SELECT * FROM {$tablepre}players WHERE name');
$legacy_bot_save_pos = strrpos($legacy_bot_source, 'player_save($pdata)');
$legacy_bot_unlock_pos = strrpos($legacy_bot_source, 'ruleset_command_request_end_hook()');
raid_test_assert($legacy_bot_lock_pos !== false && $legacy_bot_read_pos !== false
    && $legacy_bot_save_pos !== false && $legacy_bot_unlock_pos !== false
    && $legacy_bot_lock_pos < $legacy_bot_read_pos && $legacy_bot_save_pos < $legacy_bot_unlock_pos,
    '旧botservice从读取玩家前到最终保存后持有RAID指令锁');

$revbot_source = file_get_contents(GAME_ROOT.'bot/revbotservice.php');
$revbot_generic_lock_pos = strpos($revbot_source, 'if (!revbot_acquire_action_lock()) return false;');
$revbot_ruleset_lock_pos = strpos($revbot_source, "function_exists('ruleset_command_request_begin_hook')");
$revbot_generic_unlock_pos = strpos($revbot_source, 'revbot_release_action_lock();', $revbot_ruleset_lock_pos);
raid_test_assert($revbot_generic_lock_pos !== false && $revbot_ruleset_lock_pos !== false
    && $revbot_generic_unlock_pos !== false && $revbot_generic_lock_pos < $revbot_ruleset_lock_pos,
    'revbotservice在RuleSet锁外层持有跨worker的通用BOT行动锁');
$revbot_loop_pos = strpos($revbot_source, 'bot_act_flag:');
$revbot_loop_source = $revbot_loop_pos === false ? '' : substr($revbot_source, $revbot_loop_pos);
$revbot_lock_pos = strpos($revbot_loop_source, 'revbot_ruleset_action_begin()');
$revbot_load_pos = strpos($revbot_loop_source, 'load_gameinfo()');
$revbot_action_pos = strpos($revbot_loop_source, 'bot_acts($id)');
$revbot_unlock_pos = $revbot_action_pos === false ? false
    : strpos($revbot_loop_source, 'revbot_ruleset_action_end();', $revbot_action_pos);
$revbot_sleep_pos = $revbot_action_pos === false ? false
    : strpos($revbot_loop_source, 'sleep(1);', $revbot_action_pos);
raid_test_assert($revbot_lock_pos !== false && $revbot_load_pos !== false && $revbot_action_pos !== false
    && $revbot_unlock_pos !== false && $revbot_sleep_pos !== false
    && $revbot_lock_pos < $revbot_load_pos && $revbot_load_pos < $revbot_action_pos
    && $revbot_action_pos < $revbot_unlock_pos && $revbot_unlock_pos < $revbot_sleep_pos
    && substr_count($revbot_loop_source, 'revbot_ruleset_action_end();') >= 4,
    'revbotservice每次行动锁住gameinfo与玩家保存，并在sleep前释放');

$search_source = file_get_contents(GAME_ROOT.'include/game/search.func.php');
$extra_loot_pos = strpos($search_source, '$ruleset_extra_loot =');
$combo_filter_pos = strpos($search_source, 'if($gamestate>=40 && !$ruleset_extra_loot)');
raid_test_assert($extra_loot_pos !== false && $combo_filter_pos !== false && $extra_loot_pos < $combo_filter_pos,
    '连斗尸体过滤前会先保留仅含RAID账本的尸体');
raid_test_assert(strpos($search_source, "'weather_hail'") !== false
    && strpos($search_source, "'status_'.\$inf_ky") !== false
    && strpos($search_source, "'event', \$event_damage") !== false,
    '可分配暴走外壳技能覆盖冰雹、异常状态与地图事件伤害');

$command_source = file_get_contents(GAME_ROOT.'command.php');
$request_lock_pos = strpos($command_source, 'ruleset_command_request_begin_hook()');
$player_read_pos = strpos($command_source, 'fetch_playerdata_by_name($cuser)');
raid_test_assert($request_lock_pos !== false && $player_read_pos !== false && $request_lock_pos < $player_read_pos,
    '指令锁在读取玩家背包和积分前取得，避免同一玩家并发覆盖');

$route_source = file_get_contents(GAME_ROOT.'gamedata/ruleset/RAIDCAGEDBIRD/include/raid.routes.php');
$ledger_update_pos = strpos($route_source, 'UPDATE {$tablepre}players AS corpse');
$ledger_affected_pos = strpos($route_source, '$affected_rows = intval($db->affected_rows());');
$ledger_gate_pos = strpos($route_source, 'if ($affected_rows !== 2)');
$ledger_memory_pos = strpos($route_source, '$data[\'clbpara\'] = $finder_clbpara_new;');
raid_test_assert($ledger_update_pos !== false
    && strpos($route_source, 'INNER JOIN {$tablepre}players AS finder') !== false
    && strpos($route_source, 'corpse.clbpara={$corpse_new_para_sql}') !== false
    && strpos($route_source, 'finder.clbpara={$finder_new_para_sql}') !== false
    && strpos($route_source, 'BINARY COALESCE(corpse.clbpara,\'\')={$corpse_old_para_sql}') !== false
    && strpos($route_source, 'BINARY COALESCE(finder.clbpara,\'\')={$finder_old_para_sql}') !== false
    && $ledger_affected_pos !== false && $ledger_gate_pos !== false && $ledger_memory_pos !== false
    && $ledger_update_pos < $ledger_affected_pos && $ledger_affected_pos < $ledger_gate_pos
    && $ledger_gate_pos < $ledger_memory_pos,
	'尸体与领取者账本在同一条双条件CAS语句中更新，成功后才更新内存');

$ordinary = Array('itm' => '测试武器', 'itmk' => 'WP', 'itme' => 100, 'itms' => 100, 'itmsk' => '', 'itmpara' => '');
$ordinary_score = raid_calculate_item_score($ordinary);
raid_test_assert($ordinary_score === 24, '非宝藏按元素估值后应用0.3惩罚倍率');
$rounding_item = Array('itm' => '取整测试', 'itmk' => 'WP', 'itme' => 10, 'itms' => 3, 'itmsk' => '', 'itmpara' => '');
raid_test_assert(raid_calculate_item_score($rounding_item) === 2, '非宝藏积分使用配置的round取整与最低分');

$treasure = Array(
    'itm' => '失落样本', 'itmk' => 'RAID', 'itme' => 1, 'itms' => 1, 'itmsk' => '',
    'itmpara' => Array('raid_treasure' => Array('rarity' => 5, 'value' => 12345)),
);
raid_test_assert(raid_calculate_item_score($treasure) === 12345, '纯宝藏直接采用配置价值');
raid_test_assert(raid_calculate_pve_reward(2500) === 105000, 'PvE奖励公式为(个人积分+50000)乘2');

$bird = raid_test_player();
$bird['pid'] = 94;
$bird['type'] = 94;
$bird['name'] = '暴走笼中鸟';
$bird['clbpara']['skill'] = Array('raid_cagedbird');
$victim = raid_test_player();
$victim['pid'] = 2;
$victim['hp'] = 500;
$victim['mhp'] = 500;
raid_test_assert(ruleset_get_fix_damage_hook($bird, $victim, 1) > $victim['hp'], '暴走鸟命中玩家时返回机制杀伤害');
raid_test_assert(!empty($victim['clbpara']['raid']['bird_direct_hit']), '暴走鸟命中会登记无尸体标记');
$victim['fireseed4_flag'] = 1;
raid_test_assert(ruleset_final_damage_fix_hook($bird, $victim, 1, 0) > $victim['hp'],
    '暴走鸟机制杀的最终伤害可越过种火式归零保护');
require_once GAME_ROOT.'include/game/revattr.func.php';
raid_test_assert(\revattr\get_final_dmg_fix($bird, $victim, 1, 100) > $victim['hp'],
    '真实最终伤害管线会在种火IV之前执行RAID机制杀裁决');

$attacker = raid_test_player();
raid_test_assert(ruleset_get_fix_damage_hook($attacker, $bird, 1) === 0, '暴走鸟技能会抹消固定伤害');
raid_test_assert(ruleset_final_damage_fix_hook($attacker, $bird, 1, 999999) === 0, '暴走鸟技能会抹消普通最终伤害');
$bird['hp'] = 0;
raid_test_assert(ruleset_revive_process_hook($attacker, $bird, 1) === 1 && $bird['hp'] === $bird['mhp'], '暴走鸟理论死亡时取消死亡并回满生命');
$victim['hp'] = 0;
raid_test_assert(ruleset_revive_process_hook($bird, $victim, 1) === 0, '暴走鸟直接命中禁止玩家复活');

$deathnum = 10;
$alivenum = 2;
$wipe_npc = raid_test_player();
$wipe_npc['pid'] = 55;
$wipe_npc['type'] = 5;
$wipe_npc['hp'] = 100;
raid_event_kill_wipe_victim($bird, $wipe_npc, true);
raid_test_assert($deathnum === 10 && !empty($wipe_npc['clbpara']['raid']['exclude_deathnum']),
    '暴走鸟地图消灭NPC不会增加全局deathnum，并登记重算排除标记');

$GLOBALS['raid_test_dice'] = 0;
$targets = Array(
    Array('pid' => 1, 'rp' => 100, 'pls' => 1, 'pgroup' => 0),
    Array('pid' => 2, 'rp' => 500, 'pls' => 2, 'pgroup' => 0),
    Array('pid' => 3, 'rp' => 999, 'pls' => 121, 'pgroup' => 3),
);
$target = raid_choose_boss_target($targets, 70);
raid_test_assert($target['pid'] === 2, '高RP追击会忽略隐藏地图玩家');

$skill_shell = raid_test_player();
$skill_shell['type'] = 5;
$skill_shell['clbpara']['skill'] = Array('raid_cagedbird');
raid_test_assert(raid_is_boss($skill_shell), '暴走外壳机制由技能承载而非写死type94');
$skill_shell['hp'] = 0;
raid_test_assert(ruleset_revive_process_hook($attacker, $skill_shell, 1) === 1
    && $skill_shell['hp'] === $skill_shell['mhp'], '其他单位分配暴走外壳技能后同样会取消死亡并回满');
$skill_shell['hp'] = 1;
raid_test_assert(ruleset_damage_immunity_hook($skill_shell, 'poison', 9999) === 0,
    '其他单位分配暴走外壳技能后同样免疫毒物与陷阱等非战斗伤害');
$skill_shell['hp'] = 0;
raid_test_assert(ruleset_natural_death_hook($skill_shell, 'event') === true
    && $skill_shell['hp'] === $skill_shell['mhp'], '绕过常规复活的事件死亡同样被取消并回满');
$skill_victim = raid_test_player();
$skill_victim['itm1'] = '应被抹除的物品';
$skill_victim['itmk1'] = 'Y';
$skill_victim['itms1'] = 1;
raid_test_assert(raid_handle_boss_direct_kill($skill_shell, $skill_victim, 1)
    && $skill_victim['state'] === 61 && $skill_victim['itm1'] === '' && $skill_victim['pls'] === 254,
    '其他单位分配暴走外壳技能后同样复用直击无尸清除机制');

$container_enemy = raid_test_player();
$container_enemy['type'] = 93;
raid_test_assert(ruleset_force_player_initiative_hook($container_enemy, $player) === true,
    'passive配置使容器遭遇时只允许玩家先制，不会主动攻击');
raid_test_assert(ruleset_force_player_initiative_hook($attacker, $player) === NULL,
    '被动遭遇钩子不会改变普通敌人的先攻逻辑');
$revbattle_source = file_get_contents(GAME_ROOT.'include/game/revbattle.func.php');
$focus_start = strpos($revbattle_source, "if (\$command == 'focus')");
$focus_end = $focus_start === false ? false : strpos($revbattle_source, '# 由协战对象攻击敌人', $focus_start);
$focus_source = $focus_start === false || $focus_end === false
    ? '' : substr($revbattle_source, $focus_start, $focus_end - $focus_start);
raid_test_assert(strpos($focus_source, 'ruleset_force_player_initiative_hook($edata,$data)') !== false
    && strpos($focus_source, '$force_player_initiative ? ($active_r - 1) : diceroll(99)') !== false,
    '视野重遇同样消费被动容器先制钩子，普通敌人仍走原始掷骰');

$help_npcs = Array(93 => Array('asub' => range(0, 24)));
$help_descriptions = Array(93 => Array('sub' => Array(0 => Array('count' => 12), 1 => Array(), 2 => Array(), 3 => Array())));
ruleset_npc_help_filter_hook($help_npcs, $help_descriptions);
raid_test_assert(count($help_npcs[93]['asub']) === 4 && isset($help_descriptions[93]['asub'][0]['count']),
    'NPC图鉴将兼容用25子类收束为四种容器并显示数量说明');
raid_test_assert(array_sum(array_column($help_descriptions[93]['asub'], 'count')) === intval($cfg['containers']['count']),
    'NPC图鉴中的四类容器数量随中央count配置分配');

$extract_copy = ruleset_death_page_copy_hook(63);
raid_test_assert($extract_copy['status'] === '你已撤离。' && $extract_copy['time_label'] === '撤离时间',
    '主动撤离页面显示撤离结算而非死亡文案');

$normal_treasure = raid_generate_treasure_item('normal');
raid_test_assert(raid_is_treasure_item($normal_treasure), '容器可以从可配置前后缀池生成纯宝藏');
raid_test_assert(raid_calculate_item_score($normal_treasure) > 0, '生成宝藏携带可直接结算的价值');
$GLOBALS['raid_test_dice'] = 95;
$ordinary_drop = raid_generate_container_drop();
raid_test_assert($ordinary_drop['itmk'] === 'HH', '容器普通物品掉落权重读取ordinary_item_rate配置');
$GLOBALS['raid_test_dice'] = 0;

$trigger_player = raid_test_player();
for ($step = 1; $step <= 9; $step++) {
    raid_test_assert(raid_record_valid_action($trigger_player, $step % 2 ? 'move' : 'search') === 'counted', '刷鸟前第'.$step.'次有效行动只累计个人步数');
}
raid_test_assert(raid_record_valid_action($trigger_player, 'search') === 'spawned', '第10次移动或探索刷出暴走笼中鸟');
raid_test_assert(!empty($gamevars['raid']['boss_spawned']) && $gamevars['raid']['boss_action_counter'] === 0,
    '触发刷新的第10步不计入刷出后的全局行动槽');

$gamevars['raid']['material'] = Array('itm' => '测试武器', 'itmk' => 'WP');
$gamevars['raid']['progress'] = 123;
raid_sync_tasks($player, false);
raid_test_assert(isset($player['clbpara']['raid']['tasks']['raid_bird'])
    && isset($player['clbpara']['raid']['tasks']['raid_pvp'])
    && isset($player['clbpara']['raid']['tasks']['raid_pve']), 'slidingpanel任务视图同时包含鸟、PvP与PvE路线');

require_once GAME_ROOT.'gamedata/ruleset/ruleset_config.php';
$ruleset_registration = get_ruleset_config('RAIDCAGEDBIRD');
raid_test_assert(!empty($ruleset_registration['story_config']['opening_story']), 'RAID注册会实际触发芙蓉开场故事');
$bird_avatar = get_ruleset_avatar_path('RAIDCAGEDBIRD', 'npc', 201);
raid_test_assert($bird_avatar === 'gamedata/ruleset/RAIDCAGEDBIRD/img/n_201.png'
    && file_exists(GAME_ROOT.$bird_avatar)
    && file_exists(GAME_ROOT.str_replace('.', 'a.', $bird_avatar)),
    '暴走笼中鸟的规则集头像与大立绘路径均可解析');
require_once GAME_ROOT.'gamedata/ruleset/story_config.php';
$opening_pages = get_ruleset_story_pages('RAIDCAGEDBIRD', 'opening', 100, 0, 0);
$ending_pages = get_ruleset_story_pages('RAIDCAGEDBIRD', 'ending', 100, 0, 8);
raid_test_assert(strpos(implode('', $opening_pages), '芙蓉') !== false, '开场故事由芙蓉列出异常与专属路线');
raid_test_assert(strpos(implode('', $ending_pages), 'RAID COMPLETE') !== false, 'winmode 8拥有可实际路由到的封印结局页');

include config('npc', 1);
raid_test_assert(intval($npcinfo[93]['num']) === intval($cfg['containers']['count']), '开局容器数量读取RAID中央配置');
include config('resources', 1);
raid_test_assert(isset($iteminfo['RAIDT']) && $iteminfo['RAIDT'] === 'RAID宝藏', 'RAIDT宝藏类别在通用陷阱T之前完成注册');
$raid_shop_text = file_get_contents(config('shopitem', 1));
raid_test_assert(strpos($raid_shop_text, "12,99,500,0,【源流折跃信标】") !== false,
    '源流折跃信标位于玩家可进入的杂物货架');
$shop_template = file_get_contents(GAME_ROOT.'templates/default/sp_shop.htm');
raid_test_assert(strpos($shop_template, '$raid_cagedbird_shop && $sid == 16') !== false,
    'RAID商店隐藏已经清空的NPC解锁钥匙货架');
$npc_help_template = file_get_contents(GAME_ROOT.'templates/default/npcinfohelp.htm');
raid_test_assert(strpos($npc_help_template, "get_ruleset_avatar_path(\$help_ruleset_id,'npc',\$npc_icon_id)") !== false,
    'NPC图鉴使用当前规则集的容器与暴走鸟图像');
include config('addnpc', 1);
raid_test_assert(intval($anpcinfo[93]['num']) === intval($cfg['containers']['count']), '追加容器数量读取RAID中央配置');

// ============================================================================
// v2 扩充回归测试：容器直拾与四档分化、经济与RP、PvE开关、动态步频、播报、BOT、圣域、成就与头衔
// ============================================================================

class RaidTestFakeDb
{
    public $players = Array();
    public $mapitems = Array();
    public $maptraps = Array();
    public $users = Array();
    public $game_rows = Array(0 => Array('groomid' => 0, 'gamevars' => '{}'));
    private $next_iid = 1;
    private $last_affected = 0;

    public function query($sql)
    {
        $sql_trim = trim($sql);
        if (stripos($sql_trim, 'SELECT achrev FROM ') === 0) {
            if (preg_match("/WHERE username = '([^']*)'/", $sql_trim, $m)) {
                $u = $m[1];
                $val = isset($this->users[$u]['achrev']) ? $this->users[$u]['achrev'] : '';
                return Array(Array('achrev' => $val));
            }
            return Array();
        }
        if (stripos($sql_trim, 'UPDATE ') === 0 && stripos($sql_trim, " SET achrev='") !== false) {
            if (preg_match("/SET achrev='(.*)' WHERE username='([^']*)'/s", $sql_trim, $m)) {
                $u = $m[2];
                if (!isset($this->users[$u])) $this->users[$u] = Array('username' => $u, 'credits' => 0, 'credits2' => 0, 'achrev' => '', 'nicksrev' => '');
                $this->users[$u]['achrev'] = $m[1];
                $this->last_affected = 1;
            }
            return true;
        }
        if (stripos($sql_trim, 'UPDATE ') === 0 && stripos($sql_trim, 'SET credits=credits+') !== false) {
            if (preg_match("/SET credits=credits\+(\d+) WHERE username=X'([0-9a-fA-F]+)'/", $sql_trim, $m)) {
                $u = pack('H*', $m[2]);
                if (!isset($this->users[$u])) $this->users[$u] = Array('username' => $u, 'credits' => 0, 'credits2' => 0, 'achrev' => '', 'nicksrev' => '');
                $this->users[$u]['credits'] += intval($m[1]);
            }
            return true;
        }
        if (stripos($sql_trim, 'UPDATE ') === 0 && stripos($sql_trim, 'SET credits2=credits2+') !== false) {
            if (preg_match("/SET credits2=credits2\+(\d+) WHERE username='([^']*)'/", $sql_trim, $m)) {
                $u = $m[2];
                if (!isset($this->users[$u])) $this->users[$u] = Array('username' => $u, 'credits' => 0, 'credits2' => 0, 'achrev' => '', 'nicksrev' => '');
                $this->users[$u]['credits2'] += intval($m[1]);
            }
            return true;
        }
        if (stripos($sql_trim, 'UPDATE ') === 0 && stripos($sql_trim, "SET nicksrev='") !== false) {
            if (preg_match("/SET nicksrev='(.*)' WHERE username='([^']*)'/s", $sql_trim, $m)) {
                $u = $m[2];
                if (!isset($this->users[$u])) $this->users[$u] = Array('username' => $u, 'credits' => 0, 'credits2' => 0, 'achrev' => '', 'nicksrev' => '');
                $this->users[$u]['nicksrev'] = $m[1];
            }
            return true;
        }
        if (stripos($sql_trim, 'SELECT * FROM ') === 0 && stripos($sql_trim, 'mapitem') !== false) {
            $rows = Array();
            $only_pls = null;
            if (preg_match("/pls='(\d+)'/", $sql_trim, $m)) $only_pls = intval($m[1]);
            $want_part = stripos($sql_trim, 'raid_part') !== false;
            $not_part = stripos($sql_trim, 'NOT LIKE') !== false;
            foreach ($this->mapitems as $it) {
                if ($only_pls !== null && intval($it['pls']) !== $only_pls) continue;
                if (stripos($sql_trim, "itms<>'0'") !== false && (string)$it['itms'] === '0') continue;
                if ($not_part && ($it['itmk'] === 'RAIDT' || strpos((string)$it['itmpara'], 'raid_part') !== false)) continue;
                if ($want_part && !$not_part && strpos((string)$it['itmpara'], 'raid_part') === false) continue;
                $rows[] = $it;
            }
            if (stripos($sql_trim, 'LIMIT 1') !== false && !empty($rows)) return Array($rows[0]);
            return $rows;
        }
        if (stripos($sql_trim, 'DELETE FROM ') === 0 && stripos($sql_trim, 'mapitem') !== false) {
            if (preg_match("/iid='(\d+)'/", $sql_trim, $m)) {
                unset($this->mapitems[intval($m[1])]);
            } elseif (preg_match("/pls='(\d+)'/", $sql_trim, $m)) {
                $p = intval($m[1]);
                foreach ($this->mapitems as $k => $v) if (intval($v['pls']) === $p) unset($this->mapitems[$k]);
            }
            return true;
        }
        if (stripos($sql_trim, 'DELETE FROM ') === 0 && stripos($sql_trim, 'maptrap') !== false) {
            return true;
        }
        if (stripos($sql_trim, 'SELECT ') === 0 && stripos($sql_trim, 'players') !== false) {
            $rows = Array();
            $want_pid = preg_match("/pid='(\d+)'/", $sql_trim, $mp) ? intval($mp[1]) : null;
            $want_pls = preg_match("/pls='(\d+)'/", $sql_trim, $ml) ? intval($ml[1]) : null;
            $want_type = preg_match("/type='?(\d+)'?/", $sql_trim, $mt) ? intval($mt[1]) : null;
            $want_alive = stripos($sql_trim, 'hp>0') !== false;
            $want_dead = stripos($sql_trim, 'hp<=0') !== false;
            foreach ($this->players as $p) {
                if ($want_pid !== null && intval($p['pid']) !== $want_pid) continue;
                if ($want_pls !== null && intval($p['pls']) !== $want_pls) continue;
                if ($want_type !== null && intval($p['type']) !== $want_type) continue;
                if ($want_alive && intval($p['hp']) <= 0) continue;
                if ($want_dead && intval($p['hp']) > 0) continue;
                $rows[] = $p;
            }
            if (stripos($sql_trim, 'ORDER BY pid DESC') !== false) $rows = array_reverse($rows);
            if (stripos($sql_trim, 'LIMIT 1') !== false && !empty($rows)) return Array($rows[0]);
            return $rows;
        }
        return Array();
    }

    public function num_rows($res) { return is_array($res) ? count($res) : 0; }
    public function fetch_array(&$res) { return is_array($res) && !empty($res) ? array_shift($res) : false; }
    public function result($res, $idx = 0)
    {
        if (!is_array($res) || empty($res[0])) return '';
        $vals = array_values($res[0]);
        return isset($vals[$idx]) ? $vals[$idx] : '';
    }
    public function affected_rows() { return $this->last_affected; }
    public function array_insert($table, $row)
    {
        if (strpos($table, 'mapitem') !== false) {
            $iid = $this->next_iid++;
            $row['iid'] = $iid;
            $this->mapitems[$iid] = $row;
            return $iid;
        }
        return 0;
    }
    public function array_update($table, $updates, $where)
    {
        if (strpos($table, 'players') !== false && preg_match("/pid='(\d+)'/", $where, $m)) {
            $pid = intval($m[1]);
            if (isset($this->players[$pid])) $this->players[$pid] = array_merge($this->players[$pid], $updates);
        }
        return true;
    }
}

$GLOBALS['raid_test_news'] = Array();
$GLOBALS['raid_test_chats'] = Array();
$GLOBALS['raid_test_gameovers'] = Array();
function addnews($t = 0, $n = '', $a = '', $b = '', $c = '', $d = '', $e = '')
{
    $GLOBALS['raid_test_news'][] = Array('news' => $n, 'a' => $a, 'b' => $b, 'c' => $c);
}
function systemputchat($t = 0, $type = '', $msg = '')
{
    $GLOBALS['raid_test_chats'][] = Array('type' => $type, 'msg' => $msg);
}
function player_save($data)
{
    global $db;
    if (isset($db) && $db instanceof RaidTestFakeDb && !empty($data['pid'])) {
        $db->players[intval($data['pid'])] = $data;
    }
}
function save_gameinfo() {}
function gameover($t = 0, $gmode = '', $winname = '')
{
    $GLOBALS['raid_test_gameovers'][] = Array('mode' => $gmode, 'winner' => $winname);
}
function fetch_userdata_by_username($u)
{
    global $db;
    if (!isset($db->users[$u])) {
        $db->users[$u] = Array('username' => $u, 'credits' => 0, 'credits2' => 0, 'achrev' => '', 'nicksrev' => '');
    }
    return $db->users[$u];
}
function get_itmpara($v)
{
    if (is_array($v)) return $v;
    if ($v === '' || $v === null) return Array();
    $d = json_decode((string)$v, true);
    return is_array($d) ? $d : Array();
}

$db = new RaidTestFakeDb();
$tablepre = 'bra_';
$gtablepre = 'bra_';
$groomid = 0;
$now = 1700000000;
$gamestate = 20;

// 1. 四档容器原位直拾、明码标价与清图销毁空箱壳测试
$c_sub3 = raid_test_player();
$c_sub3['pid'] = 301;
$c_sub3['type'] = 93;
$c_sub3['sub'] = 3;
$c_sub3['pls'] = 2;
$c_sub3['hp'] = 460;
$c_sub3['wep'] = '松脱的铰链';
$c_sub3['wepk'] = 'WP';
$c_sub3['wepe'] = 1;
$c_sub3['weps'] = 9999;
raid_test_assert(raid_handle_container_kill($player, $c_sub3, 1) === true, '异常封存舱击破处理成功');
raid_test_assert($c_sub3['pls'] === 2 && $c_sub3['hp'] === 0 && $c_sub3['wep'] === '' && empty($db->mapitems),
    '容器击破后留在原地图供尸体界面直拾、清空松脱的铰链且不再把掉落抛入盲摸地面');
$sub3_drop_cnt = 0;
for ($si = 1; $si <= 6; $si++) {
    if ($c_sub3['itm'.$si] !== '') {
        $sub3_drop_cnt++;
        if ($c_sub3['itmk'.$si] === 'RAIDT') {
            $d_score = raid_calculate_item_score(raid_get_item_from_slot($c_sub3, $si));
            $d_rarity = raid_get_treasure_rarity(raid_get_item_from_slot($c_sub3, $si));
            raid_test_assert(intval($c_sub3['itme'.$si]) === $d_score && $d_rarity >= 3,
                '异常封存舱宝藏itme直接等于账面价值且稀有度保底>=3');
        }
    }
}
raid_test_assert($sub3_drop_cnt >= 3 && $sub3_drop_cnt <= 4, '异常封存舱固定产出3~4件掉落');
raid_test_assert(ruleset_killer_rp_hook($player, $c_sub3, 1) === 5 && ruleset_killer_rp_hook($player, $attacker, 1) === NULL,
    '容器击杀RP读取container_kill_rp配置且不影响普通NPC');

// 未开启容器免疫清图，已开启容器空壳在清图时被抹除
$c_unopened = $c_sub3;
$c_unopened['pid'] = 302;
$c_unopened['hp'] = 260;
$c_unopened['clbpara'] = Array();
$bird['pls'] = 2;
$db->players[94] = $bird;
$db->players[301] = $c_sub3;
$db->players[302] = $c_unopened;
// 同图灵子视界(horizon=1)玩家同样会被清图抹消
$h1_victim = raid_test_player();
$h1_victim['pid'] = 11;
$h1_victim['name'] = 'HorizonHider';
$h1_victim['pls'] = 2;
$h1_victim['horizon'] = 1;
$db->players[11] = $h1_victim;
$GLOBALS['raid_test_news'] = Array();
$GLOBALS['raid_test_chats'] = Array();
raid_boss_map_wipe(2, $h1_victim, $bird);
raid_test_assert($db->players[302]['pls'] === 2 && $db->players[302]['hp'] === 260
    && $db->players[301]['pls'] === 254 && $db->players[301]['itm1'] === '',
    '区域抹消保留未开启容器，但会彻底抹消已开启的容器空壳与内部残余物');
raid_test_assert($h1_victim['hp'] === 0 && $h1_victim['state'] === 62,
    '灵子视界(horizon=1)只能规避直接遭遇，不能免疫区域充能抹消');
$last_wipe_chat = !empty($GLOBALS['raid_test_chats']) ? end($GLOBALS['raid_test_chats']) : Array('msg' => '');
raid_test_assert(strpos($last_wipe_chat['msg'], '【'.$plsinfo[2].'】') !== false,
    '区域抹消同时在聊天栏播报明确地点名');

// 2. 强敌战利品保底分、红暮掉落、商店防套利、自动收纳与可配置RP测试
include config('npc', 1);
raid_test_assert($npcinfo[1]['itm2'] === '执行层残余黑匣' && $npcinfo[1]['itmk2'] === 'RAIDT' && intval($npcinfo[1]['itme2']) === 28000,
    '红暮携带高价值RAID回收物「执行层残余黑匣」');
$stone = Array('itm' => '火水木金土符『贤者之石』', 'itmk' => 'Y', 'itme' => 1, 'itms' => 1, 'itmsk' => '', 'itmpara' => '');
raid_test_assert(raid_calculate_item_score($stone, true) === 25000, 'YELLOWKNIFE高阶战利品享有trophy_values保底估值');

$shop_buyer = raid_test_player();
$shop_buyer['itm0'] = '死库水';
$shop_buyer['itmk0'] = 'DB';
$shop_buyer['itme0'] = 1;
$shop_buyer['itms0'] = 75;
$shop_buyer['itmsk0'] = 'z';
$shop_buyer['itmpara0'] = '';
$dummy_shopinfo = Array('item' => '死库水');
ruleset_shop_buy_hook($shop_buyer, $dummy_shopinfo, 1);
raid_test_assert(raid_calculate_item_score(raid_get_item_from_slot($shop_buyer, 0), true) === 0
    && raid_store_item($shop_buyer, 0) === false && $shop_buyer['itm0'] === '死库水',
    '商店购入物品携带raid_shop标记，估值归零且拒绝误吞收纳');

$rich_evac = raid_test_player();
$rich_evac['pid'] = 21;
$rich_evac['name'] = 'EvacHero';
$rich_evac['rp'] = 10;
$sp_t1 = raid_generate_treasure_item('special');
$sp_t2 = raid_generate_treasure_item('special');
$rich_evac['itm1'] = $sp_t1['itm']; $rich_evac['itmk1'] = $sp_t1['itmk']; $rich_evac['itme1'] = $sp_t1['itme'];
$rich_evac['itms1'] = 1; $rich_evac['itmsk1'] = 'Z'; $rich_evac['itmpara1'] = $sp_t1['itmpara'];
raid_test_assert(raid_store_item($rich_evac, 1) === true, '正常收纳特殊宝藏成功');
$expected_rp = 10 + intval(floor($sp_t1['itme'] / 1000)) * 5 + 25;
raid_test_assert(intval($rich_evac['rp']) === $expected_rp, '收纳特殊宝藏按配置增加千分比RP与特殊宝藏额外RP');

// 3. PvE材料遥测提示、堆叠材料折算、补量防死锁、折跃限制开关与end8贡献结算测试
$db->players = Array();
$db->mapitems = Array();
$pve_actor = raid_test_player();
$pve_actor['pid'] = 31;
$pve_actor['name'] = 'Sealer';
$pve_actor['pls'] = 1;
$db->players[31] = $pve_actor;
$gamevars['raid'] = Array();
raid_event_initialize_round();
$db->array_insert('bra_mapitem', Array('itm' => '测试校准芯片', 'itmk' => 'Y', 'itme' => 100, 'itms' => 1, 'itmsk' => '', 'itmpara' => '', 'pls' => 3));
$mat = raid_initialize_pve_route();
raid_test_assert(!empty($mat['itm']) && count($db->mapitems) > 1, '开局抽取PvE指定材料并自动补投安全区备用样本');
$db->mapitems = Array();
$db->array_insert('bra_mapitem', Array('itm' => '测试校准芯片', 'itmk' => 'Y', 'itme' => 100, 'itms' => 1, 'itmsk' => '', 'itmpara' => '', 'pls' => 3));
$gamevars['raid']['material'] = Array('itm' => '测试校准芯片', 'itmk' => 'Y', 'itme' => 100, 'itms' => 1, 'itmsk' => '', 'itmpara' => '', 'name' => '测试校准芯片');
raid_ensure_pve_material_supply($pve_actor, false);
raid_sync_tasks($pve_actor, false);
raid_test_assert(strpos($pve_actor['clbpara']['raid']['tasks']['raid_pve']['step_desc'], '芙蓉遥测信号：目前在【') !== false,
    'PvE面板展示芙蓉探测到的安全区材料地点提示');

// 清空地面样本模拟清图损耗，巡检应自动补投
$db->mapitems = Array();
$GLOBALS['raid_test_chats'] = Array();
raid_reconcile_seal_parts($pve_actor);
raid_test_assert(!empty($db->mapitems) && !empty($GLOBALS['raid_test_chats']),
    '当可达材料总值跌破缺口阈值时，巡检自动向安全地点补投并发送芙蓉提示');

// 携带封印部件禁止折跃 + 暴走笼中鸟本地图充能期间禁止折跃
$beacon = Array('itm' => '【源流折跃信标】', 'itmk' => 'Y', 'itme' => 1, 'itms' => 999, 'itmsk' => 'Z', 'itmpara' => '');
$pve_actor['itm1'] = $beacon['itm']; $pve_actor['itmk1'] = $beacon['itmk']; $pve_actor['itme1'] = 1; $pve_actor['itms1'] = 999; $pve_actor['itmsk1'] = 'Z';
$pve_actor['itm2'] = '封印装置部件【笼架】'; $pve_actor['itmk2'] = 'Y'; $pve_actor['itme2'] = 1; $pve_actor['itms2'] = 1; $pve_actor['itmsk2'] = 'Z';
$pve_actor['itmpara2'] = raid_encode_itempara(Array('raid_part' => Array('id' => 'cage_frame'), 'raid_protected' => 1));
raid_use_warp_beacon($pve_actor, 1, $beacon);
raid_test_assert($pve_actor['pls'] === 1 && $pve_actor['pgroup'] === 0, '默认配置禁止携带封印部件折跃躲入【代码源流】');
raid_clear_item_slot($pve_actor, 2);
$gamevars['raid']['boss_spawned'] = 1;
$gamevars['raid']['boss_pls'] = 1;
$gamevars['raid']['boss_charging'] = 1;
$gamevars['raid']['boss_charge_remaining'] = 2;
raid_use_warp_beacon($pve_actor, 1, $beacon);
raid_test_assert($pve_actor['pls'] === 1 && $pve_actor['pgroup'] === 0, '暴走笼中鸟正在本地图充能时禁止使用折跃信标原地逃课');

// 堆叠材料折算与默认禁喂普通宝藏测试
$gamevars['raid']['boss_charging'] = 0;
raid_use_warp_beacon($pve_actor, 1, $beacon);
raid_test_assert($pve_actor['pls'] === 121 && $pve_actor['pgroup'] === 3, '解除限制后可正常折跃进入【代码源流】');
$pve_actor['itm2'] = $sp_t1['itm']; $pve_actor['itmk2'] = 'RAIDT'; $pve_actor['itme2'] = $sp_t1['itme']; $pve_actor['itms2'] = 1; $pve_actor['itmsk2'] = 'Z'; $pve_actor['itmpara2'] = $sp_t1['itmpara'];
raid_test_assert(raid_convert_material_slot($pve_actor, 2) === false, '默认allow_treasure_conversion=false时仅允许喂入指定材料');
$pve_actor['itm3'] = '测试校准芯片'; $pve_actor['itmk3'] = 'Y'; $pve_actor['itme3'] = 100; $pve_actor['itms3'] = 4; $pve_actor['itmsk3'] = '';
$pve_actor['itmpara3'] = raid_encode_itempara(Array('raid_pve_supply_value' => 5000));
raid_test_assert(raid_convert_material_slot($pve_actor, 3) === true
    && intval($gamevars['raid']['progress']) === 20000
    && intval($pve_actor['clbpara']['raid']['pve_contribution']) === 20000,
    '可堆叠补量材料合并后按实际件数乘算校准数据，不会吞没堆叠层数');
raid_test_assert(raid_calculate_pve_reward(10000, 20000, 2) === 200000,
    'end8胜利公式将个人校准贡献(1.0x)与部署部件奖励(10000/件)计入结算基数');

// 4. 按存活真人数动态分档步频、全动作播报、BOT三项边界与阳光圣域测试
$db->players = Array();
$h_p1 = raid_test_player(); $h_p1['pid'] = 1; $h_p1['name'] = 'Human1'; $h_p1['pls'] = 1; $h_p1['rp'] = 50;
$bot1 = raid_test_player(); $bot1['pid'] = 2; $bot1['name'] = 'BotA'; $bot1['pass'] = 'bot'; $bot1['pls'] = 3; $bot1['rp'] = 9999;
$bot2 = raid_test_player(); $bot2['pid'] = 3; $bot2['name'] = 'BotB'; $bot2['pass'] = 'bot'; $bot2['pls'] = 3; $bot2['rp'] = 9999;
$db->players[1] = $h_p1;
$db->players[2] = $bot1;
$db->players[3] = $bot2;
raid_test_assert(raid_get_boss_action_threshold() === 2, '1名真人+2名BOT时按1~2名真人分档步频为2（不把BOT计入真人数）');
for ($hi = 10; $hi <= 12; $hi++) { $hp_tmp = raid_test_player(); $hp_tmp['pid'] = $hi; $db->players[$hi] = $hp_tmp; }
raid_test_assert(raid_get_boss_action_threshold() === 3, '4名存活真人分档步频为3');
for ($hi = 13; $hi <= 14; $hi++) { $hp_tmp = raid_test_player(); $hp_tmp['pid'] = $hi; $db->players[$hi] = $hp_tmp; }
raid_test_assert(raid_get_boss_action_threshold() === 4, '6名存活真人分档步频为4');
$hp_tmp = raid_test_player(); $hp_tmp['pid'] = 15; $db->players[15] = $hp_tmp;
raid_test_assert(raid_get_boss_action_threshold() === 5, '7名及以上存活真人分档步频为5');

// BOT不入鸟追踪候选 + BOT摸到封印部件立即退回地面 + 真人归零立即end1
$picked_target = raid_choose_boss_target(array($h_p1, $bot1, $bot2), 100);
raid_test_assert(intval($picked_target['pid']) === 1, '暴走笼中鸟选敌完全排除高RP气氛组BOT');

$db->mapitems = Array();
$bot1['itm0'] = '封印装置部件【锁销】'; $bot1['itmk0'] = 'Y'; $bot1['itme0'] = 1; $bot1['itms0'] = 1; $bot1['itmsk0'] = 'Z';
$bot1['itmpara0'] = raid_encode_itempara(Array('raid_part' => Array('id' => 'lock_bolt'), 'raid_protected' => 1));
ruleset_itemget_hook($bot1);
raid_test_assert($bot1['itm0'] === '' && count($db->mapitems) === 1, 'BOT摸到封印部件时自动放回原地mapitem，不会揣走锁死流程');

$db->players = Array(1 => $h_p1, 2 => $bot1, 3 => $bot2);
raid_test_assert(raid_should_end_for_no_humans() === false, '仍有真人存活时不会提前终局');
$db->players[1]['hp'] = 0;
raid_test_assert(raid_should_end_for_no_humans() === true && ruleset_auto_gameover_mode_hook() === 'end1',
    '真人全部撤离或阵亡后即便场上仍有BOT存活也立即按end1完结');

// 阳光圣域避障 + 圣域驱散暴走笼中鸟打断充能 + 移动聊天播报测试
$gamevars['sunisshining'] = Array(2 => Array('extra' => 0, 'singer' => 'Human1', 'time' => $now));
$sis_graph = Array(1 => Array(2, 3), 2 => Array(1, 4), 3 => Array(1, 4), 4 => Array(2, 3));
raid_test_assert(raid_shortest_path(1, 4, $sis_graph) === Array(1, 3, 4)
    && raid_shortest_path(1, 2, $sis_graph) === Array(),
    '暴走笼中鸟BFS寻路将阳光圣域视为不可踏入节点并自动绕行');

$bird_sis = $bird;
$bird_sis['pid'] = 94;
$bird_sis['pls'] = 3;
$bird_sis['icon'] = 203;
$bird_sis['clbpara']['raid']['charging'] = 1;
$gamevars['raid']['boss_spawned'] = 1;
$gamevars['raid']['boss_pid'] = 94;
$gamevars['raid']['boss_pls'] = 1;
$gamevars['raid']['boss_charging'] = 1;
$gamevars['raid']['boss_charge_remaining'] = 2;
$GLOBALS['raid_test_news'] = Array();
$GLOBALS['raid_test_chats'] = Array();
raid_handle_boss_dispersed($bird_sis, 1);
raid_test_assert(intval($gamevars['raid']['boss_pls']) === 3 && empty($gamevars['raid']['boss_charging'])
    && intval($bird_sis['icon']) === 201 && !empty($GLOBALS['raid_test_chats']),
    '在充能地图唱出阳光圣域驱散笼中鸟时，同步更新boss_pls并立即中断充能与播报');
$gamevars['sunisshining'] = Array();

// 鸟移动时同时发出带地点名的addnews与systemputchat
$db->players = Array(1 => $h_p1, 94 => $bird_sis);
$db->players[1]['hp'] = 500; $db->players[1]['pls'] = 3;
$db->players[94]['pls'] = 1;
$gamevars['raid']['boss_pls'] = 1;
$GLOBALS['raid_test_news'] = Array();
$GLOBALS['raid_test_chats'] = Array();
$GLOBALS['raid_test_dice'] = 99; // move后不立刻充能
raid_boss_take_turn($db->players[1]);
$last_move_chat = !empty($GLOBALS['raid_test_chats']) ? end($GLOBALS['raid_test_chats']) : Array('msg' => '');
raid_test_assert(!empty($GLOBALS['raid_test_news']) && $GLOBALS['raid_test_news'][0]['news'] === 'raid_boss_move'
    && strpos($last_move_chat['msg'], '【'.$plsinfo[3].'】') !== false,
    '暴走笼中鸟每次跨图移动均同步发送带地点名的进行状况与聊天框播报');

// 5. 成就页顺序、255占位符清理、8张图标、611三段老存档兼容、670-674结算及9401-9408跨模式头衔测试
include GAME_ROOT.'gamedata/cache/achievement_1.php';
$ach_cat_keys = array_keys($ach_type);
$idx_daily = array_search('daily', $ach_cat_keys, true);
$idx_end = array_search('end', $ach_cat_keys, true);
$idx_flash = array_search('flash', $ach_cat_keys, true);
$idx_elev = array_search('elevator', $ach_cat_keys, true);
$idx_build = array_search('build', $ach_cat_keys, true);
$idx_laika = array_search('laika', $ach_cat_keys, true);
$idx_raid = array_search('raid', $ach_cat_keys, true);
$idx_life = array_search('lifetime', $ach_cat_keys, true);
raid_test_assert($idx_daily === 0 && $idx_end === 1
    && $idx_flash < $idx_elev && $idx_elev < $idx_build && $idx_build < $idx_laika && $idx_laika < $idx_raid
    && $idx_raid === $idx_life - 1,
    '成就页分类顺序：每日挑战与结局成就置顶，Ruleset成就按ruleset_config顺序紧邻生涯成就之前');
$has_255 = false;
foreach ($ach_type as $cat_def) {
    if (in_array(255, $cat_def['ach'], true)) $has_255 = true;
}
raid_test_assert(!$has_255 && !in_array(611, $ach_type['lifetime']['ach'], true)
    && $ach_type['raid']['ach'] === Array(611, 670, 671, 672, 673, 674),
    'YELLOWKNIFE 255号占位符已全部移除，且611已迁入樊笼遥测分类');

foreach (Array('raid_N.png', '611_2.png', '611_3.png', '670_1.png', '671_1.png', '672_1.png', '673_1.png', '674_1.png') as $icon_file) {
    $icon_path = GAME_ROOT.'img/ach/'.$icon_file;
    $img_sz = file_exists($icon_path) ? @getimagesize($icon_path) : false;
    raid_test_assert(is_array($img_sz) && $img_sz[0] === 100 && $img_sz[1] === 100 && $img_sz['mime'] === 'image/png',
        '成就图标 '.$icon_file.' 为100x100 PNG');
}

require_once GAME_ROOT.'include/resources.func.php';
require_once GAME_ROOT.'include/game/titles.func.php';
require GAME_ROOT.'gamedata/cache/titles_1.php';
require_once GAME_ROOT.'include/game/raid_skills.func.php';
raid_test_assert(isset($titles_list[9401], $titles_list[9403], $titles_list[9407], $titles_list[9408])
    && isset($cskills['tl_raid_pouch_3'], $cskills['tl_raid_shackle']),
    'raid_titles.php 正确注册 9401-9408 头衔与 8 项跨模式头衔技');

// 模拟旧版已达成1段611(l=1, v=12000)老账号在新版打出160000分并满足670..674全部条件
$db->users['VetTester'] = Array(
    'username' => 'VetTester', 'credits' => 0, 'credits2' => 0,
    'achrev' => json_encode(Array(611 => Array('l' => 1, 'v' => 12000))),
    'nicksrev' => json_encode(Array('nicks' => Array(0))),
);
$vet_player = raid_test_player();
$vet_player['name'] = 'VetTester';
$vet_player['rp'] = 180;
$vet_player['clbpara']['raid']['special_stashed'] = 2;
$vet_player['clbpara']['raid']['corpse_inherited_score'] = 25000;
$vet_player['clbpara']['raid']['escaped_charging_map'] = 1;
$vet_player['clbpara']['raid']['peak_rp'] = 180;
$vet_player['clbpara']['raid']['pve_contribution'] = 18000;
$vet_player['clbpara']['raid']['parts_deployed'] = 1;
$gamevars['raid']['boss_wipes'] = 2;
raid_settle_achievements($vet_player, 160000, true);
$vet_nicks = json_decode($db->users['VetTester']['nicksrev'], true);
foreach (range(9401, 9408) as $tid_expect) {
    raid_test_assert(in_array($tid_expect, $vet_nicks['nicks']), '结算解锁并幂等补齐头衔 '.$tid_expect);
}
$credits_after_first = $db->users['VetTester']['credits'];
$credits2_after_first = $db->users['VetTester']['credits2'];
// 阶段1是老存档已领过，不应重复发阶段1的100/30；应精确发放611阶段2+3(200+350=550, 60+100=160)与670..674(150+150+200+350+300=1150, 45+50+60+100+88=343)
raid_test_assert($credits_after_first === (550 + 1150) && $credits2_after_first === (160 + 343),
    '611老存档l=1升级3段时不重复发1段货币且精确发放2/3段及670-674奖励');
raid_settle_achievements($vet_player, 200000, true);
raid_test_assert($db->users['VetTester']['credits'] === $credits_after_first
    && $db->users['VetTester']['credits2'] === $credits2_after_first,
    '重复完成结算只刷新最高分，不重复发放积分与切糕');

// 跨模式头衔技实机行为：折叠收纳夹3格存取、撤离自动清点夹内宝藏、阵亡爆出地面与铁脚镣挂坠对话佩戴
$sk_p = raid_test_player();
$sk_p['name'] = 'PouchMaster';
$sk_p['pls'] = 2;
$sk_p['money'] = 20;
$sk_p['clbpara'] = Array('skill' => Array('tl_raid_pouch_3', 'tl_raid_appraise', 'tl_raid_ledger', 'tl_raid_evade', 'tl_raid_seal', 'tl_raid_shackle'));
$depot_overflow = Array();
raid_skills_initialize($sk_p, Array('uid' => 88), $depot_overflow);
raid_test_assert($sk_p['money'] === 320 && $sk_p['wp'] === 18 && $sk_p['itm6'] === '武器师安雅的奖赏' && $sk_p['itm5'] === '崩裂的铁脚镣挂坠',
    'raid_skills_initialize 正确发放300入场金、+18全系熟练、安雅奖赏与崩裂的铁脚镣挂坠');

// 点击挂坠触发不耗耐久对话，选0佩戴至art
raid_test_assert(raid_special_item_use(5, $sk_p) === true && $sk_p['clbpara']['dialogue'] === 'raid_shackle_pendant' && $sk_p['itms5'] === 1,
    '使用崩裂的铁脚镣挂坠弹出表设定纪念对话且不消耗耐久');
raid_shackle_apply_choice($sk_p, 0);
raid_test_assert($sk_p['art'] === '崩裂的铁脚镣挂坠' && $sk_p['itm5'] === '', '对话选择佩戴可将挂坠装备至饰品栏');

// 折叠收纳夹禁存灵魂绑定物、允许存普通物并在普通阵亡时爆落地面
$sk_p['itm1'] = '灵魂绑定测试刀'; $sk_p['itmk1'] = 'WK'; $sk_p['itme1'] = 50; $sk_p['itms1'] = 10; $sk_p['itmsk1'] = 'v';
raid_skill_command($sk_p, 'rdskill_pouch_put_1', Array('rdskill_nonce' => '0'), false);
raid_test_assert(empty($sk_p['clbpara']['raid_tl']['pouch']) && $sk_p['itm1'] === '灵魂绑定测试刀',
    '折叠收纳夹拒绝存入灵魂绑定或受保护物品');
$sk_p['itm2'] = '备用磨刀石'; $sk_p['itmk2'] = 'Y'; $sk_p['itme2'] = 30; $sk_p['itms2'] = 2; $sk_p['itmsk2'] = '';
raid_skill_command($sk_p, 'rdskill_pouch_put_2', Array('rdskill_nonce' => '1'), false);
raid_test_assert(count($sk_p['clbpara']['raid_tl']['pouch']) === 1 && $sk_p['itm2'] === '',
    '折叠收纳夹可将普通背包物品折入夹中腾出格子');
raid_skill_command($sk_p, 'rdskill_pouch_take_0', Array('rdskill_nonce' => '2'), false);
raid_test_assert(empty($sk_p['clbpara']['raid_tl']['pouch']) && $sk_p['itm2'] === '备用磨刀石',
    '折叠收纳夹可将物品无损取回空背包槽');
raid_skill_command($sk_p, 'rdskill_pouch_put_2', Array('rdskill_nonce' => '3'), false);
$db->mapitems = Array();
raid_skill_drop_pouch_on_death($sk_p);
raid_test_assert(empty($sk_p['clbpara']['raid_tl']['pouch']) && count($db->mapitems) === 1,
    '玩家普通阵亡时折叠收纳夹内物品全部照常掉落在死亡地点mapitem');

echo "All RAIDCAGEDBIRD tests passed.\n";

?>
