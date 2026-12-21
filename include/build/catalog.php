<?php
if(!defined('IN_GAME')) exit('Access Denied');

function build_colors()
{
	return array('W', 'R', 'Y', 'G', 'B');
}

function build_color_labels()
{
	return array(
		'W' => '⚪ 白·器物',
		'R' => '🔴 红·冲动',
		'Y' => '🟡 黄·谋算',
		'G' => '🟢 绿·生机',
		'B' => '🔵 蓝·秘仪',
	);
}

function build_version_label($grid_size)
{
	$map = array(
		3 => 'Build 0.09',
		4 => 'Build 0.16',
		5 => 'Build 0.25',
		6 => 'Build 0.36',
		7 => 'Build 1.04b6',
	);
	return $map[(int)$grid_size] ?? 'Build 0.09';
}

function build_talents()
{
	return array(
		'early_shift'   => array('name' => '早班先锋', 'desc' => '干劲 +25%，但驻留建筑离线储量上限缩短 20%。'),
		'night_watch'   => array('name' => '夜班值守', 'desc' => '驻留建筑离线储量上限翻倍。'),
		'perfectionist' => array('name' => '完美主义', 'desc' => '产速 -15%，但产出赐福升档为高罕贵度的概率 +35%。'),
		'neighborly'    => array('name' => '街坊热心肠', 'desc' => '十字相邻建筑共享自身 25% 的干劲与巧思。'),
		'multicolor'    => array('name' => '异色搭档', 'desc' => '多工位建筑内每有 1 只异色同伴，自身三维全 +20%。'),
		'mannequin'     => array('name' => '橱窗模特', 'desc' => '入驻商业街区时，玩家纸娃娃限定部件掉率翻倍。'),
		'abacus'        => array('name' => '账房小算盘', 'desc' => '每次收取该建筑额外垫高真切糕收益（受全城每日低保封顶约束）。'),
		'quartermaster' => array('name' => '仓管强迫症', 'desc' => '入驻战备仓储中心时，赐福仓库容量额外 +4 格。'),
		'foreman'       => array('name' => '工地监工', 'desc' => '入驻建筑执行同格升密时，区块算力消耗降低 20%。'),
		'resonance'     => array('name' => '幻境共鸣', 'desc' => 'SSR 固有：同时激活本色与自选副色的建筑变异倾向。'),
	);
}

function build_building_families()
{
	return array(
		'core_council' => array(
			'name' => '湾城理事基准桩',
			'category' => 'core',
			'w' => 1, 'h' => 1, 'slots' => 1, 'max_level' => 5,
			'base_budget_ph' => array(1 => 18, 2 => 30, 3 => 45, 4 => 65, 5 => 90),
			'sprites' => array(1 => array('core_1'), 2 => array('core_2'), 3 => array('core_3'), 4 => array('core_4'), 5 => array('core_5')),
			'flavor' => '刻着旧市政纹章的银灰测绘桩，小种火们总是围着它校准每一条街道的朝向。',
			'desc' => '锚定未分配区块的市政基准核心，随地块扩圈自动升级，提供保底真切糕与基础算力。',
		),
		'func_warehouse' => array(
			'name' => '战备仓储中心',
			'category' => 'warehouse',
			'w' => 1, 'h' => 1, 'slots' => 1, 'max_level' => 4,
			'base_budget_ph' => array(1 => 8, 2 => 14, 3 => 24, 4 => 40),
			'boon_cap' => array(1 => 4, 2 => 8, 3 => 16, 4 => 30),
			'sprites' => array(1 => array('ware_1'), 2 => array('ware_2'), 3 => array('ware_3'), 4 => array('ware_4')),
			'flavor' => '挂着防潮卷帘门的钢架货仓，小家伙们把舍不得乱塞的物资整整齐齐码在货架上。',
			'desc' => '暂存城内产出的跨局赐福，支持自由挑选下局装填顺序或拆解回收；入驻种火按统筹延长全城离线满仓上限。',
		),
		'shop' => array(
			'name' => '商业街区',
			'category' => 'prod',
			'w' => 1, 'h' => 1, 'slots' => 1, 'max_level' => 4,
			'base_budget_ph' => array(1 => 22, 2 => 40, 3 => 70, 4 => 115),
			'qiegao_ph' => array(1 => 0.12, 2 => 0.20, 3 => 0.30, 4 => 0.45),
			'boon_hours' => 8.0,
			'sprites' => array(
				1 => array('shop_1a', 'shop_1b'),
				2 => array('shop_2a', 'shop_2b'),
				3 => array('shop_3a', 'shop_3b'),
				4 => array('shop_4a', 'shop_4b'),
			),
			'flavor' => '卷帘门拉开的脆响混着关东煮的热气，霓虹灯牌把整条夜巷照得暖洋洋的。',
			'desc' => '提供区块算力并垫高真切糕低保产速，副产玩家限定纸娃娃部件与补给资金类赐福。',
			'mutations' => array(
				'W' => '老字号百货（上下装纸娃娃 · 防具强化赐福）',
				'R' => '通宵大排档（高恢复热食 · 初始怒气赐福）',
				'Y' => '暗巷折价铺（切糕低保效率翻倍 · 资金折扣赐福）',
				'G' => '街角药妆店（急救解毒补给 · 生命上限赐福）',
				'B' => '霓虹精品屋（发型与特效配饰纸娃娃）',
			),
		),
		'edu' => array(
			'name' => '文教院所',
			'category' => 'prod',
			'w' => 1, 'h' => 1, 'slots' => 1, 'max_level' => 4,
			'base_budget_ph' => array(1 => 16, 2 => 30, 3 => 52, 4 => 86),
			'boon_hours' => 6.5,
			'sprites' => array(1 => array('edu_1'), 2 => array('edu_2'), 3 => array('edu_3'), 4 => array('edu_4')),
			'flavor' => '午后粉笔灰在阳光里轻轻浮动，天台与走廊间总回荡着切磋武艺或合奏的声响。',
			'desc' => '六系武器熟练度与单局技艺词条赐福的核心产源。',
			'mutations' => array(
				'W' => '理工实训楼（投/爆熟 · 合成增幅词条）',
				'R' => '武道体育馆（殴/斩熟 · 攻击强化词条）',
				'Y' => '战术电算室（射熟 · 开局探测器配给）',
				'G' => '音乐社团楼（体力上限 · 开局随机习得歌曲）',
				'B' => '寂山分院讲堂（灵熟 · 异常免疫/灵力词条）',
			),
		),
		'res' => array(
			'name' => '居住社区',
			'category' => 'prod',
			'w' => 1, 'h' => 1, 'slots' => 1, 'max_level' => 4,
			'base_budget_ph' => array(1 => 20, 2 => 36, 3 => 62, 4 => 102),
			'boon_hours' => 7.5,
			'sprites' => array(1 => array('res_1'), 2 => array('res_2'), 3 => array('res_3'), 4 => array('res_4')),
			'flavor' => '阳台上晾着五颜六色的衣物，傍晚亮起的万家窗灯是整座箱庭最安稳的底色。',
			'desc' => '稳定产出算力与生存防护类赐福，提升街角日常小事件刷新率。',
			'mutations' => array(
				'W' => '安保公寓（防御力 · 防护装备赐福）',
				'R' => '青年合宿寮（十字相邻建筑产速 +10%）',
				'Y' => '隐秘安全屋（危急保命替身类赐福）',
				'G' => '温泉旅馆（高额命体上限 · 日常事件翻倍）',
				'B' => '午夜梦境公寓（收菜极小概率吸引野生小种火来投）',
			),
		),
		'office' => array(
			'name' => '办公与通信',
			'category' => 'prod',
			'w' => 1, 'h' => 1, 'slots' => 1, 'max_level' => 4,
			'base_budget_ph' => array(1 => 30, 2 => 56, 3 => 98, 4 => 162),
			'boon_hours' => 9.0,
			'sprites' => array(1 => array('office_1'), 2 => array('office_2'), 3 => array('office_3'), 4 => array('office_4')),
			'flavor' => '玻璃幕墙映着彻夜不熄的机房指示灯，高耸天线正把细碎口哨转译成整齐的算力流。',
			'desc' => '全城单位面积区块算力最高的高密引擎，副产电子情报类赐福。',
			'mutations' => array(
				'W' => '硬件研发楼（高算力 · 电池/电子配件赐福）',
				'R' => '金龙演播塔（高算力 · 初始经验与怒气赐福）',
				'Y' => '量化金融塔（十字相邻商业街算力 +20%）',
				'G' => '垂直生态大厦（算力 · 全属性均衡赐福）',
				'B' => '深层信号基站（雷达感知与异常抵御赐福）',
			),
		),
		'civic' => array(
			'name' => '市政与交通',
			'category' => 'prod',
			'w' => 1, 'h' => 1, 'slots' => 1, 'max_level' => 4,
			'base_budget_ph' => array(1 => 18, 2 => 34, 3 => 58, 4 => 95),
			'boon_hours' => 7.0,
			'sprites' => array(1 => array('civic_1'), 2 => array('civic_2'), 3 => array('civic_3'), 4 => array('civic_4')),
			'flavor' => '红绿灯在十字路口规律跳动，巡逻哨与末班电车的铃声替冒失的小火苗守住了秩序。',
			'desc' => '提供十字邻接秩序支援，产出制式防具、急救与机动类赐福。',
			'mutations' => array(
				'W' => '重装警备署（制式防具与实用工具赐福）',
				'R' => '特勤消防站（攻防强化与高额生命赐福）',
				'Y' => '轨道交通枢纽（十字相邻建筑离线仓容 +50%）',
				'G' => '湾城综合医院（生命上限 · 免费包扎伤口词条）',
				'B' => '异常灾害对策科（高额防御与异常免疫赐福）',
			),
		),
		'park' => array(
			'name' => '生态与文体',
			'category' => 'prod',
			'w' => 1, 'h' => 1, 'slots' => 1, 'max_level' => 4,
			'base_budget_ph' => array(1 => 15, 2 => 28, 3 => 48, 4 => 80),
			'boon_hours' => 7.0,
			'sprites' => array(1 => array('park_1'), 2 => array('park_2'), 3 => array('park_3'), 4 => array('park_4')),
			'flavor' => '江风拂过修剪齐整的树冠与球场草坪，连最急躁的火苗路过长椅都会放慢脚步。',
			'desc' => '提高十字相邻建筑的巧思罕贵判定，产出全系均衡与神签宿命赐福。',
			'mutations' => array(
				'W' => '市民竞技场（六系全熟均衡赐福）',
				'R' => '热血棒球场（攻击与投殴熟练赐福）',
				'Y' => '街心游园会（开局惊喜补给与启动资金赐福）',
				'G' => '岚江生态农园（高恢复天然食材赐福）',
				'B' => '湖畔古社（全城巧思 +10% · 御神签高阶赐福）',
			),
		),
	);
}

function build_wonders_catalog()
{
	return array(
		'wonder_underlink' => array(
			'name' => '「下层」地下商业街',
			'w' => 2, 'h' => 2, 'slots' => 2, 'min_grid' => 4, 'edge' => '',
			'recipe' => array('shop' => 3, 'civic' => 3),
			'cost_budget' => 2000,
			'base_budget_ph' => 210, 'qiegao_ph' => 0.55, 'boon_hours' => 5.5,
			'sprite' => 'wonder_underlink',
			'flavor' => '顺着旧地铁通风井一路向下延伸的不夜街市，交错的霓虹招牌下藏着老客人才懂的暗门柜台。',
			'desc' => '2×2 商业奇观（可驻 2 只种火）：玩家限定纸娃娃掉率翻倍；入驻含黄+蓝种火时，赐福品质大幅跃升。',
		),
		'wonder_azure_bridge' => array(
			'name' => '天青大桥枢纽',
			'w' => 2, 'h' => 2, 'slots' => 2, 'min_grid' => 5, 'edge' => 'water',
			'recipe' => array('civic' => 3, 'office' => 3),
			'cost_budget' => 3500,
			'base_budget_ph' => 240, 'qiegao_ph' => 0.25, 'boon_hours' => 5.5,
			'sprite' => 'wonder_azure_bridge',
			'flavor' => '横跨岚江波涛的钢铁斜拉巨桥，桥塔航标灯一亮，两岸街区的车流与算力便彻夜贯通。',
			'desc' => '2×2 临水奇观（需 5×5 河岸，可驻 2 只种火）：全城所有建筑产速 +15%，解锁机动与雷达系 SSR 赐福。',
		),
		'wonder_estuary' => array(
			'name' => '岚江口生态再造区',
			'w' => 2, 'h' => 2, 'slots' => 2, 'min_grid' => 5, 'edge' => 'water',
			'recipe' => array('park' => 3, 'res' => 3),
			'cost_budget' => 3500,
			'base_budget_ph' => 195, 'qiegao_ph' => 0.20, 'boon_hours' => 5.5,
			'sprite' => 'wonder_estuary',
			'flavor' => '芦苇荡与净水潮汐梯田在入海口交汇，温润的水汽最适合孕育新生的伴生火苗。',
			'desc' => '2×2 临水奇观（需 5×5 河岸，可驻 2 只种火）：种火遗传合成三维保底取双亲最高值并 +2，解锁生机系 SSR 赐福。',
		),
		'wonder_xuanwu' => array(
			'name' => '玄武数据公园',
			'w' => 3, 'h' => 3, 'slots' => 3, 'min_grid' => 6, 'edge' => '',
			'recipe' => array('park' => 3, 'office' => 3, 'shop' => 3),
			'cost_budget' => 10000,
			'base_budget_ph' => 420, 'qiegao_ph' => 0.40, 'boon_hours' => 4.8,
			'sprite' => 'wonder_xuanwu',
			'flavor' => '澄澈人工湖底沉睡着巨型液冷机阵，水面倒映着树影与星辉，水下奔涌着整座湾城的心跳。',
			'desc' => '3×3 顶级奇观（需 6×6，可驻 3 只种火）：湖底沉浸算力中心，全城区块算力总产率 +30%，三异色共鸣高概率凝结 SSR 规则赐福；扩建至 7×7 并在城内落成本奇观（或寂山书院总院）可解锁头衔【天青造城师】。',
		),
		'wonder_jishan' => array(
			'name' => '寂山书院总院',
			'w' => 3, 'h' => 3, 'slots' => 3, 'min_grid' => 7, 'edge' => 'hill',
			'recipe' => array('edu' => 3, 'park' => 3, 'res' => 3),
			'cost_budget' => 15000,
			'base_budget_ph' => 380, 'qiegao_ph' => 0.30, 'boon_hours' => 4.8,
			'sprite' => 'wonder_jishan',
			'flavor' => '依西山层林而筑的青瓦讲堂群，檐角风铃与翻书声穿过薄雾，守望着湾城最高的学府灯火。',
			'desc' => '3×3 终极奇观（需 7×7 靠山，可驻 3 只种火）：全城巧思大幅提升，稳定孕育首席大师级 SSR 赐福；在 7×7 城内落成本奇观（或玄武数据公园）可解锁头衔【天青造城师】。',
		),
	);
}

function build_expand_milestone_dialogue($grid_size)
{
	$map = array(
		4 => array(
			'title' => '🏗 街区扩圈 · 4×4（Build 0.16）',
			'snow'  => '「哇，第一圈施工围挡往外推开啦！小家伙们正抱着新路牌到处找十字路口呢！」',
			'ruby'  => '「总算不像巴掌大的违章报亭了。行了，趁地皮宽敞起来，赶紧把商业街和战备仓库理顺，【「下层」地下商业街】现在也能筹备合筑了。」',
		),
		5 => array(
			'title' => '🌊 岚江显露 · 5×5 临江街区（Build 0.25）',
			'snow'  => '「快看东边！哗啦啦的江水露出来啦——是岚江的河岸线耶，连晚风里都带着一点渡轮汽笛声呢！」',
			'ruby'  => '「数据库里的旧水系图居然真对上了……咳，别光顾着趴栏杆吹江风，东岸临水格现在可以合筑【天青大桥枢纽】和【岚江口生态再造区】了。」',
		),
		6 => array(
			'title' => '⛰ 西山入画 · 6×6 靠山街区（Build 0.36）',
			'snow'  => '「北边的雾散开以后，连西山青翠的护坡和山脚石阶都显出来啦！刚才还有几只小火苗捡到半页从帧间电梯飘下来的种火语字典残页，正蹲在坡下比划着破译自己的名字呢！」',
			'ruby'  => '「那群单细胞小豆丁能认全二十九个字母才怪……不过地基总算稳到了 6×6，现在能腾出 3×3 大街区合筑【玄武数据公园】了。」',
		),
		7 => array(
			'title' => '🏙 终局定格 · 7×7 完整湾城（Build 1.04b6）',
			'snow'  => '「四十九格街区全部点亮——版本号跳成 Build 1.04b6 啦！东边是波光粼粼的岚江，北边是安安静静的西山坡，整座湾城的万家灯火好像真的在幻境深处活过来了一样呢……」',
			'ruby'  => '「……哼，从一堆把煤气罐叠在便利店顶上的烂摊子，居然真让你一格格拼出了旧记忆里那座湾城的轮廓。北面靠山位已经留好了，去把最后的 3×3 地标也立起来吧，大监理。」',
		),
	);
	return $map[(int)$grid_size] ?? null;
}

function build_wonder_milestone_dialogue($wonder_type)
{
	$map = array(
		'wonder_underlink' => array(
			'title' => '🏛 奇观合筑 · 【「下层」地下商业街】',
			'snow'  => '「旧地铁阶梯底下的霓虹招牌全亮起来啦！好多小火苗正排着队在橱窗前试新衣服呢！」',
			'ruby'  => '「连『下层』那种鱼龙混杂的夜市暗巷都复原出来了……记得派一黄一蓝两只小家伙进去看柜台，好货全藏在后头。」',
		),
		'wonder_azure_bridge' => array(
			'title' => '🏛 奇观合筑 · 【天青大桥枢纽】',
			'snow'  => '「好高好气派的斜拉桥呀！桥塔顶上的航标灯一闪，整条岚江的水面都跟着亮晶晶的！」',
			'ruby'  => '「天青大桥一架起来，全城的物流和算力总算不堵车了。听见桥面上那串欢快的口哨没？小家伙们正忙着过江送货呢。」',
		),
		'wonder_estuary' => array(
			'title' => '🏛 奇观合筑 · 【岚江口生态再造区】',
			'snow'  => '「入海口的芦苇荡里飞起好多亮晶晶的光点！小火苗们在水边捉迷藏，看起来精神百倍呢！」',
			'ruby'  => '「水土养好了就是不一样——把这座生态区摆上河岸后，以后在培育室合成新小家伙，三维底子都能比以前壮实一截。」',
		),
		'wonder_xuanwu' => array(
			'title' => '🏛 奇观合筑 · 【玄武数据公园】',
			'snow'  => '「哇啊——湖水底下像星空一样在发光耶！小家伙们趴在玻璃栈道上，连手里那半页种火语字典残页映在水影里都没发现！」',
			'ruby'  => '「把高热算力阵列沉进玄武湖底做液冷，总算有点现代大都会的气派了。凑齐三只不同颜色的种火进去值班，等着收高阶赐福吧。」',
		),
		'wonder_jishan' => array(
			'title' => '🏛 奇观合筑 · 【寂山书院总院】',
			'snow'  => '「西山脚下的钟声敲响啦……青瓦白墙映着暮色，就像旧相册里放学时的黄昏一样温柔呢。」',
			'ruby'  => '「寂山书院总院一立，这座箱庭湾城才算真正有了书卷气与主心骨。干得漂亮，监理——赶紧在北侧山麓腾出 3×3 街区让它落座吧！」',
		),
	);
	return $map[(string)$wonder_type] ?? null;
}

function build_paperdoll_pool()
{
	return array(
		'hair17' => '岚江双环长辫',
		'hair18' => '下层挑染狼尾',
		'hair19' => '寂山书院高马尾',
		'top17' => '湾城风纪水手服',
		'top18' => '下层机能夹克',
		'top19' => '理事会双排扣礼装',
		'bottom17' => '学园格纹百褶裙',
		'bottom18' => '下层战术绑带裤',
		'bottom19' => '理事会修身长摆裤',
		'accessory17' => '玄武全息单镜',
		'accessory18' => '筑城监理安全帽',
		'accessory19' => '肩头伴生小火苗',
	);
}

function build_daily_events_pool()
{
	return array(
		array('title' => '便利店临期大扫荡', 'speaker' => '斯诺', 'text' => '「哇，街角小种火把烤焦的饭团全堆在门口搞促销，居然被路过的黑影抢购一空啦！」', 'budget' => 95),
		array('title' => '路灯线路接反事故', 'speaker' => '露比', 'text' => '「有个小笨蛋把斑马线接上了霓虹灯频闪器……算了，省下来的备用电容折成算力归你。」', 'budget' => 120),
		array('title' => '岚江退潮拾遗', 'speaker' => '斯诺', 'text' => '「河滩边冲上来几块亮晶晶的旧内存条！擦干之后还能跑出不少算力呢！」', 'budget' => 140),
		array('title' => '校舍天台午睡团', 'speaker' => '露比', 'text' => '「三只小火苗在教学楼顶晒太阳打呼噜，顺便把周围区块的噪波全抚平了。拿去吧，监理补贴。」', 'budget' => 110),
		array('title' => '自动贩卖机卡币', 'speaker' => '斯诺', 'text' => '「小家伙学着某位前辈对着饮料机来了一记720度回旋踢——哗啦啦掉出来一堆零钱！」', 'budget' => 135),
		array('title' => '深夜信号塔回音', 'speaker' => '露比', 'text' => '「基站截获了一串没人听得懂的口哨广播，解码出来全是菜谱。顺手帮你转成建设预算了。」', 'budget' => 150),
	);
}

function build_roll_boon($source_type, $colors, $rarity)
{
	$primary = !empty($colors[0]) ? $colors[0] : build_colors()[random_int(0, 4)];
	if($rarity === 'SSR') {
		$ssr_pool = array(
			array(
				'rarity' => 'SSR',
				'name' => '安全屋应急预案',
				'stats' => array('mhp' => 60, 'msp' => 60, 'def' => 25),
				'perk' => 'escape_doll_1',
			),
			array(
				'rarity' => 'SSR',
				'name' => '寂山首席讲席',
				'stats' => array('wp' => 45, 'wk' => 45, 'wg' => 45, 'wc' => 45, 'wd' => 45, 'wf' => 45),
				'perk' => 'skillpts_3',
			),
			array(
				'rarity' => 'SSR',
				'name' => '天青桥全域雷达',
				'stats' => array('msp' => 80, 'att' => 25, 'money' => 800),
				'perk' => 'radar_3',
			),
			array(
				'rarity' => 'SSR',
				'name' => '特使遗落物资箱',
				'stats' => array('mhp' => 50, 'money' => 600),
				'item' => array('itm' => '★湾城特制强化套件', 'itmk' => 'Y', 'itme' => 1, 'itms' => 1, 'itmsk' => '', 'soulbound' => true),
				'perk' => 'mix_boost_3',
			),
		);
		if($source_type === 'wonder_jishan') return $ssr_pool[1];
		if($source_type === 'wonder_azure_bridge') return $ssr_pool[2];
		if($source_type === 'wonder_estuary') return $ssr_pool[0];
		return $ssr_pool[random_int(0, count($ssr_pool) - 1)];
	}

	if($rarity === 'SR') {
		$sr_by_color = array(
			'W' => array('rarity' => 'SR', 'name' => '巧匠实训手记', 'stats' => array('wd' => 30, 'wc' => 30, 'def' => 20), 'perk' => 'mix_boost_3'),
			'R' => array('rarity' => 'SR', 'name' => '演武堂特训章', 'stats' => array('att' => 35, 'wp' => 35, 'wk' => 35), 'item' => array('itm' => '磨刀石', 'itmk' => 'Y', 'itme' => 12, 'itms' => 2, 'itmsk' => '', 'soulbound' => true)),
			'Y' => array('rarity' => 'SR', 'name' => '下层黑市贵宾函', 'stats' => array('money' => 1200, 'wg' => 30), 'perk' => 'shop_discount_85'),
			'G' => array('rarity' => 'SR', 'name' => '音乐部纪念乐谱', 'stats' => array('mhp' => 70, 'msp' => 80), 'perk' => 'rand_song'),
			'B' => array('rarity' => 'SR', 'name' => '深层净波护符', 'stats' => array('wf' => 40, 'def' => 25), 'perk' => 'immune_inf_1'),
		);
		if($source_type === 'civic' && $primary === 'G') {
			return array('rarity' => 'SR', 'name' => '综合院急诊绿卡', 'stats' => array('mhp' => 85), 'perk' => 'free_bandage_2');
		}
		return $sr_by_color[$primary] ?? $sr_by_color['W'];
	}

	if($rarity === 'R') {
		$r_by_color = array(
			'W' => array('rarity' => 'R', 'name' => '警备处配给包', 'stats' => array('def' => 20, 'wd' => 22), 'item' => array('itm' => '针线包', 'itmk' => 'Y', 'itme' => 10, 'itms' => 2, 'itmsk' => '', 'soulbound' => true)),
			'R' => array('rarity' => 'R', 'name' => '通宵排档霸王餐', 'stats' => array('mhp' => 45, 'att' => 20, 'wp' => 22)),
			'Y' => array('rarity' => 'R', 'name' => '电算室侦测终端', 'stats' => array('wg' => 25, 'money' => 650), 'item' => array('itm' => '生命探测器', 'itmk' => 'ER', 'itme' => 5, 'itms' => 1, 'itmsk' => '', 'soulbound' => true)),
			'G' => array('rarity' => 'R', 'name' => '温泉旅馆疗养券', 'stats' => array('mhp' => 60, 'msp' => 70), 'item' => array('itm' => '急救箱', 'itmk' => 'HH', 'itme' => 220, 'itms' => 2, 'itmsk' => '', 'soulbound' => true)),
			'B' => array('rarity' => 'R', 'name' => '分院冥想讲义', 'stats' => array('wf' => 30, 'msp' => 50, 'def' => 15)),
		);
		return $r_by_color[$primary] ?? $r_by_color['W'];
	}

	// N 档街角微礼
	$n_by_color = array(
		'W' => array('rarity' => 'N', 'name' => '百货赠品护垫', 'stats' => array('def' => 12, 'wc' => 15)),
		'R' => array('rarity' => 'N', 'name' => '晨练热身操', 'stats' => array('att' => 12, 'wk' => 15)),
		'Y' => array('rarity' => 'N', 'name' => '街角零钱罐', 'stats' => array('money' => 350)),
		'G' => array('rarity' => 'N', 'name' => '便利店热早点', 'stats' => array('mhp' => 35, 'msp' => 50)),
		'B' => array('rarity' => 'N', 'name' => '古社平安签', 'stats' => array('wf' => 18, 'mhp' => 20)),
	);
	return $n_by_color[$primary] ?? $n_by_color['G'];
}
