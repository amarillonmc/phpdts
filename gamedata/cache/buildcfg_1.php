<?php
if(!defined('IN_GAME')) exit('Access Denied');

/*
 * BUILD：重构湾城 模式参数与外部纸娃娃工坊配置
 *
 * - selfy_url: 服务端调用 Selfy Atelier 接口（/api/random-look 与 /api/v1/render）的基础地址。
 *   若部署环境没有可用的 Selfy 服务，将其设为空字符串 ''（或在 config.inc.php 中设 $build_selfy_url = '';），
 *   系统会自动启用本地确定性多层小种火形象兜底渲染器，并隐藏外跳按钮，完整保留每只小种火的唯一基因与遗传特性。
 * - selfy_public_url: 玩家浏览器点击「在纸娃娃工坊打开」按钮跳转的前台地址；留空时默认同 selfy_url。
 * - selfy_token: 若目标 Selfy 服务设置了 SELFY_API_TOKEN，在此填写对应令牌（或通过环境变量 DTS_SELFY_TOKEN 注入）。
 */
$buildcfg = array(
	'selfy_url' => 'https://selfy.dianbo.me',
	'selfy_public_url' => '',
	'selfy_token' => '',
	'selfy_timeout' => 4,
	'selfy_cache_max_bytes' => 314572800, // 300 MiB 头像缓存目录软上限

	// 经济与产率旋钮
	'base_qiegao_per_hour' => 0.25,       // 钻探基准桩基础真切糕产率（6/天）
	'max_qiegao_per_hour' => 1.20,        // 全城真切糕产率硬封顶（约 28.8/天）
	'max_qiegao_cap_hours' => 24,         // 真切糕未收取离线储量封顶小时数
	'base_storage_hours' => 12,           // 常规建筑基础离线满仓小时数
	'max_storage_hours' => 36,            // 计入统筹与交通光环后的离线满仓上限

	// 钻探与扩圈定价
	'daily_free_pulls' => 1,              // 浅层常规钻探每日免费次数
	'normal_pull_budget' => 200,          // 浅层常规钻探单抽算力消耗
	'deep_pull_qiegao' => 30,             // 深层定向精钻单抽真切糕价格（五连9折/十连8折）
	'expand_costs' => array(
		4 => 1200,                        // 3x3 -> 4x4 (Build 0.16)
		5 => 4500,                        // 4x4 -> 5x5 (Build 0.25)
		6 => 15000,                       // 5x5 -> 6x6 (Build 0.36)
		7 => 45000,                       // 6x6 -> 7x7 (Build 1.04b6)
	),
	'merge_building_costs' => array(
		1 => 120,                         // Lv.1 + Lv.1 -> Lv.2
		2 => 360,                         // Lv.2 + Lv.2 -> Lv.3
		3 => 1000,                        // Lv.3 + Lv.3 -> Lv.4
	),
	'breed_lock_second_cost' => 250,      // 种火遗传合成锁定第 2 个部位消耗算力（锁第 1 个免费）
);

return $buildcfg;
