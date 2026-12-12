<?php
if(!defined('IN_GAME')) exit('Access Denied');

# 成就大类列表：
$ach_type = Array
(
	'daily' => Array(
		'name' => '每日挑战',
		'desc' => '<font color="olive">这里是用来为日常游玩调味的佐餐成就。<br>
		虽然叫做每日挑战，但其实每六个小时就能刷新一次。</font>',
		'ach' => Array(601,602,603,604,605,606,607,608,609,610),
	),
	'end' => Array(
		'name' => '结局成就',
		'desc' => '<font color="olive">这里是与游戏结局相关的成就。<br>
		虽说有些看起来帮助中没提到，但找寻它们也正是这游戏的醍醐味之一。<br></font>',
		'ach' => Array(16,17,34,630,631,632,633),
	),
	'hunt' => Array(
		'name' => '猎人成就',
		'desc' => '<font color="olive">这里是与其他玩家战斗相关的成就。<br>
		专注，战斗，取得胜利！<br></font>',
		'ach' => Array(2,60,61,62,63,64,65,66,67,68,69,210),
	),
	'battle' => Array(
		'name' => '战斗成就',
		'desc' => '<font color="olive">这里是与击破特定NPC相关的成就。<br>
		打倒他们来证明自己吧！<br></font>',
		'ach' => Array(3,56,57,4,13,634,635,636,637,638,639,640,641,642,643,644,645,646,647,648,649,650,651,652,653,654,655,656,657),
	),
	'mixitem' => Array(
		'name' => '合成成就',
		'desc' => '<font color="olive">这里是与合成某些特殊物品相关的成就。<br>
		物是人的延展，这些物品背后或许有些值得一听的故事。<br></font>',
		'ach' => Array(0,14,15,49,51,52,50),
	),
	'explore' => Array(
		'name' => '探索成就',
		'desc' => '<font color="olive">这里是与你在游戏中会遇到的惊奇发现相关的成就。<br>
		今天又会遇到些什么呢？<br></font>',
		'ach' => Array(33,31,32),
	),
	'flash' => Array(
		'name' => '闪回旅程',
		'desc' => '十一次呼吸与一只不肯松开衣角的小手。这里记录 FLASH：闪回 中带回的记忆。',
		'ach' => Array(658,659,660),
	),
	'elevator' => Array(
		'name' => '电梯行程',
		'desc' => '门开时探索，门关时同行。这里记录 ELEVATOR 行程中留下的足迹。',
		'ach' => Array(620,621,622,623,624,625,626,627,628,629),
	),
	'build' => Array(
		'name' => '湾城营造',
		'desc' => '在幻境地基上搭起街巷、桥梁与书院。这里记录 BUILD：重构湾城 中留下的灯火。',
		'ach' => Array(661,662,663,664),
	),
	'laika' => Array(
		'name' => '群星计价',
		'desc' => '前进、祈愿与加速咬合的齿轮。这里记录在 LAIKAADVENT 的公理之下成立的足迹。',
		'ach' => Array(665,666,667,668,669),
	),
	'raid' => Array(
		'name' => '樊笼遥测',
		'desc' => '搜刮、折跃与高能场落点前的倒计时。这里记录在 RAID：暴走笼中鸟 的行动中带回的账页与封印记录。',
		'ach' => Array(611,670,671,672,673,674),
	),
	'lifetime' => Array(
		'name' => '生涯成就',
		'desc' => '<font color="olive">这里是记录了你在这个游戏中的积累相关的成就。<br>
		呜呼——玩家们出发了……<br></font>',
		'ach' => Array(29,30,53,54,55,208,600),
	),
	'challenge' => Array(
		'name' => '挑战成就',
		'desc' => '<font color="olive">这里是与特定游戏中挑战相关的成就。<br>
		虽然颇为浮云，但毕竟山就在那里。<br></font>',
		'ach' => Array(1,200,201,28,204,205),
	),
	'legacy' => Array(
		'name' => '传承成就',
		'desc' => '<font color="olive">旧日的战场已经远去，留下的足迹仍属于你。<br>这里收录旧结局、英灵殿与武神、天神相关的成就。已获得的进度与奖励永久保留；部分仍可在历史规则集或隐藏的旧路线中续写。</font>',
		'ach' => Array(18,19,100,101,102,20,21,22,23,24,25,26,27,202,203,206,207),
	),
);

# 日记大类列表：
$diary_type = Array
(
	'mixdiary' => Array
	(
		'name' => '合成日记',
		'desc' => '<font color="olive">这里记载着你在游戏中合成过的道具的记录。<br>
		这些内容不会被统计在总成就完成度内。<br></font>',
		'ach' => Array(35,36,37,38,39,40,41,42,43,44,45,46,47,48),
	),
);

# 隐藏成就列表：（隐藏成就ID → 完成后会显示在哪个大类）只在完成时显示
$hidden_ach_type = Array
(
	209 => 'explore', // 神骰叛军：完成前隐藏
	//KEY系隐藏成就：吃下【像围棋子一样的饼干】【桔黄色的果酱】并且活下来
	501 => 'explore',
	//KEY系隐藏成就：使用【翼人的羽毛】打出7230点以上伤害
	502 => 'explore',
	//KEY系隐藏成就：穿着【智代专用熊装】连续攻击同一个玩家/NPC64次以上
	503 => 'explore',
	//KEY系隐藏成就：在【RF高校】使用每一种系的武器各杀死一个目标
	504 => 'explore',
	//KEY系隐藏成就：一击秒杀【守卫者 静流】
	505 => 'explore',
	//KEY系隐藏成就：让四座小镇同时响起《恋歌》
	506 => 'explore',

	//元素大师隐藏成就：通过元素合成获得G.A.M.E.O.V.E.R
	103 => 'legacy',
);

# 成就登记列表：
$ach_list = Array
(
	630 => Array('lvl'=>1,'name'=>Array('锁外的第一束光'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次完成伪·解禁。集齐三位朱鹮执行官的ID卡，让熟悉的钥匙重新转动。')),
	631 => Array('lvl'=>1,'name'=>Array('冰炎合璧'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次完成真·解禁。跨过八位教头的考验，将冰与炎合为通往明日的钥匙。')),
	632 => Array('lvl'=>1,'name'=>Array('沙盘一梦'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次完成伪·解离。在湾城的暮色消散前，取得善与恶共同认可的凭证。')),
	633 => Array('lvl'=>1,'name'=>Array('真实解离'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次完成真·解离。走过旧日的残响与终局两柱，将真实从幻境深处剥离。')),
	634 => Array('lvl'=>1,'name'=>Array('越过铁城'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破教头·铁城。拳锋可以锁住退路，却锁不住前行的意志。')),
	635 => Array('lvl'=>1,'name'=>Array('折翼之刻'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破教头·灵翼。穿过交错的火线，在准星合拢前抵达答案。')),
	636 => Array('lvl'=>1,'name'=>Array('无隙可乘'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破教头·破石。看破弱点的人，也终于露出了一线破绽。')),
	637 => Array('lvl'=>1,'name'=>Array('踏过火花'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破教头·银锤。雷光与进化都未能阻止你的下一步。')),
	638 => Array('lvl'=>1,'name'=>Array('静电归零'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破教头·电反。蒸汽散尽，嘈杂的干扰终于归于安静。')),
	639 => Array('lvl'=>1,'name'=>Array('影前一步'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破教头·三步。在第三道影子落下之前，追上提灯的身影。')),
	640 => Array('lvl'=>1,'name'=>Array('符尽天明'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破教头·白凰。穿过符盾与弹幕，等到噩梦之外的晨光。')),
	641 => Array('lvl'=>1,'name'=>Array('识破绯影'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破教头·绯刹。让潜伏在暗处的毒刃，第一次无处藏身。')),
	642 => Array('lvl'=>1,'name'=>Array('拳下有风'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破湾城的 Blasty。接住荣誉的一拳，也赢得坦荡的敬意。')),
	643 => Array('lvl'=>1,'name'=>Array('长战终歇'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破湾城的 Dante。与坚守者熬过长战，让沉重的臂盾落下。')),
	644 => Array('lvl'=>1,'name'=>Array('解结之手'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破湾城的 Akane。在关节与呼吸都被锁住时，找到挣脱的余地。')),
	645 => Array('lvl'=>1,'name'=>Array('雪中余火'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破湾城的 Holly。风雪可以磨去战意，最后的火星仍未熄灭。')),
	646 => Array('lvl'=>1,'name'=>Array('狐灯照归途'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破湾城的 Sandy。拨开摇曳的狐火，看清灯影之后的道路。')),
	647 => Array('lvl'=>1,'name'=>Array('齿轮仍转'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破湾城的 Albert。装备留下了齿痕，你的脚步却没有停下。')),
	648 => Array('lvl'=>1,'name'=>Array('好运有尽时'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破湾城的 Kiko。追上一次次幸运的跃步，在偶然之外赢得胜利。')),
	649 => Array('lvl'=>1,'name'=>Array('善恶同印'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('分别首次击破善德与恶德的湾城投影。拳与剑收起时，两枚印记给出了同一个答案。'),'request'=>Array('两位投影均已击破即可完成。')),
	650 => Array('lvl'=>1,'name'=>Array('裂堡崩落'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破旧教头·裂堡。在液压与钢铁的重压下，凿开旧堡的城墙。')),
	651 => Array('lvl'=>1,'name'=>Array('弑翼坠地'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破旧教头·弑翼。枪口沉寂，破裂的滑翔翼终于落向地面。')),
	652 => Array('lvl'=>1,'name'=>Array('黑岩断焰'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破旧教头·黑岩。在燃烧的刀锋前站稳，接下旧将军的一礼。')),
	653 => Array('lvl'=>1,'name'=>Array('烬锤熄火'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破旧教头·烬锤。踏过高温的余烬，让锻炉停止轰鸣。')),
	654 => Array('lvl'=>1,'name'=>Array('断序重连'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破旧教头·断序。无面的屏幕暗下去，错乱的讯号重归寂静。')),
	655 => Array('lvl'=>1,'name'=>Array('瞬刃停锋'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破旧教头·瞬刃。在钢丝划出的狭缝里，截住一瞬即逝的刀光。')),
	656 => Array('lvl'=>1,'name'=>Array('魇凰梦醒'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破旧教头·魇凰。锁链与咒怨散落，噩梦再也无法替你决定结局。')),
	657 => Array('lvl'=>1,'name'=>Array('血翎归尘'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(0),'talent'=>1,'desc'=>Array('首次击破旧教头·血翎。红羽落尽之后，暗藏的毒锋终于无所遁形。')),
	210 => Array(
		'lvl'=>1, 'name'=>Array('请勿投喂'), 'title'=>Array('请勿投喂'),
		'c1'=>Array(0), 'c2'=>Array(0),
		'desc'=>Array('同一局中，自己布置的地雷与食用机关（毒补给或捉迷藏）分别实际伤害过敌对玩家，并活着取得胜利。不要求使用可怜猫社团。'),
	),
	209 => Array(
		'lvl'=>1, 'name'=>Array('神骰叛军'), 'title'=>Array('神骰叛军'),
		'c1'=>Array(233), 'c2'=>Array(100),
		'desc'=>Array('死亡或游戏结束时，仍在【歌单】瑞克·拉玛尔的影响下。'),
	),
	620 => Array('lvl'=>1,'name'=>Array('电梯首乘'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(10),'desc'=>Array('完成第一次电梯行程结算。')),
	621 => Array('lvl'=>1,'name'=>Array('阁楼来信'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(20),'desc'=>Array('首次在 +7 阁楼层下车。')),
	622 => Array('lvl'=>1,'name'=>Array('留灯的人'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(20),'desc'=>Array('首次到达 −8 灰色会客厅。')),
	623 => Array('lvl'=>1,'name'=>Array('再走一程'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(30),'desc'=>Array('首次选择并进入无尽行程。')),
	624 => Array('lvl'=>1,'name'=>Array('十五层之外'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(50),'desc'=>Array('单局有效探索深度达到15层。')),
	625 => Array('lvl'=>1,'name'=>Array('旧梦的三个问题'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(77),'desc'=>Array('答对大种火的三个问题。')),
	626 => Array('lvl'=>1,'name'=>Array('把口哨接成一句话'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(30),'desc'=>Array('在一局内收集三句不同的种火语片段。')),
	627 => Array('lvl'=>1,'name'=>Array('门又开了'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(100),'desc'=>Array('累计搭乘电梯100次。')),
	628 => Array('lvl'=>1,'name'=>Array('猫之友'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(30),'desc'=>Array('累计进行10次猫粮交换。')),
	629 => Array('lvl'=>1,'name'=>Array('拒绝离开'),'title'=>Array(''),'c1'=>Array(0),'c2'=>Array(50),'desc'=>Array('在大种火层选择并进入下行无尽。')),
	658 => Array('lvl'=>1,'name'=>Array('新的一天'),'title'=>Array('大人同盟'),'c1'=>Array(100),'c2'=>Array(30),'desc'=>Array('首次在 FLASH：闪回 中推开出口，达成普通结局【FL1 · 新的一天】。')),
	659 => Array('lvl'=>1,'name'=>Array('擦肩而过'),'title'=>Array('擦肩而过 / 憧憬的大人'),'c1'=>Array(300),'c2'=>Array(80),'desc'=>Array('首次在 FLASH：闪回 中跨越三柱执行官与完整监考者，达成真结局【FL2 · 擦肩而过】。同时解锁头衔【擦肩而过】与【憧憬的大人】。')),
	660 => Array('lvl'=>1,'name'=>Array('剧本之外'),'title'=>Array('▓剧本之外▓'),'c1'=>Array(200),'c2'=>Array(77),'desc'=>Array('首次在 FLASH：闪回 中用终局合成物或奇怪的按钮掀翻布景，达成彩蛋结局【FL4 · 剧本之外】。')),
	661 => Array('lvl'=>1,'name'=>Array('破土动工'),'title'=>Array('下层地头蛇'),'c1'=>Array(100),'c2'=>Array(20),'desc'=>Array('首次在 BUILD：重构湾城 中将街区地基扩建至 4×4（Build 0.16）。')),
	662 => Array('lvl'=>1,'name'=>Array('万家灯火'),'title'=>Array('街角小卖部'),'c1'=>Array(150),'c2'=>Array(40),'desc'=>Array('首次在 BUILD：重构湾城 中合筑任意一座 2×2 湾城地标建筑。')),
	663 => Array('lvl'=>1,'name'=>Array('薪火相传'),'title'=>Array('伴生火苗'),'c1'=>Array(200),'c2'=>Array(50),'desc'=>Array('首次在 BUILD：重构湾城 中培育出 3 代及以上或 SSR 罕贵度的伴生小种火。')),
	664 => Array('lvl'=>1,'name'=>Array('重构湾城'),'title'=>Array('天青造城师'),'c1'=>Array(350),'c2'=>Array(100),'desc'=>Array('在 BUILD：重构湾城 中将街区扩建至 7×7（Build 1.04b6）并落成任意一座 3×3 湾城奇观。')),
	665 => Array('lvl'=>1,'name'=>Array('足额的前进'),'title'=>Array('等价观测者'),'c1'=>Array(100),'c2'=>Array(30),'desc'=>Array('在 LAIKAADVENT 中单局累计完成至少 5 次【星辰之代价】支付并获胜。没有任何一步是无偿迈出的；当天平静止时，群星承认你交出的重量与终点等值。')),
	666 => Array('lvl'=>1,'name'=>Array('背面的星光'),'title'=>Array('悖论祈愿'),'c1'=>Array(150),'c2'=>Array(45),'desc'=>Array('在 LAIKAADVENT 中单局累计接受至少 4 次【悖论祝福】（不含放弃跳过），并在带着悖论祝福的状态下获胜或亲手击破路线终局个体。“哇呼～”至于星光背面的阴影，你已经学会了与之一同前进。')),
	667 => Array('lvl'=>1,'name'=>Array('第一宇宙速度'),'title'=>Array('逃逸轨道'),'c1'=>Array(200),'c2'=>Array(60),'desc'=>Array('在 LAIKAADVENT 中启动【宇宙公理之齿轮】后，赶在齿轮刻度踏入 65% 重度侵蚀前达成锁定解除或幻境解离获胜。牺牲已被写入体系的核心，但你先一步挣脱了引力井。')),
	668 => Array('lvl'=>1,'name'=>Array('未登记的公理'),'title'=>Array('✦未登记公理✦'),'c1'=>Array(350),'c2'=>Array(100),'request'=>'已登记不同齿轮路线：[:request:] / 2','desc'=>Array('在 LAIKAADVENT 中累计通过至少 2 条不同齿轮路线达成锁定解除或幻境解离获胜。群星翻遍账页，最终将你的名字记在公理之外。')),
	669 => Array('lvl'=>1,'name'=>Array('被拒收的归零'),'title'=>Array('✧哇呼～✧'),'c1'=>Array(200),'c2'=>Array(66),'desc'=>Array('在 LAIKAADVENT 中单局累计选择「拒绝支付」被回退进度至少 3 次，最终依然获胜。天幕之上只留下一声毫无波澜的“哇呼～”。')),
	670 => Array('lvl'=>1,'name'=>Array('黑箱回收员'),'request'=>'单局最多收纳特殊宝藏：[:request:]件','title'=>Array('黑箱估价师'),'c1'=>Array(150),'c2'=>Array(45),'desc'=>Array('在 RAID：暴走笼中鸟 中单局收纳至少 2 件特殊宝藏（★5 及以上）并成功撤离或平息获胜。封存箱深处最烫手的异常样本，从来只留给识货的人。')),
	671 => Array('lvl'=>1,'name'=>Array('秃鹫的账本'),'request'=>'单局最高继承账本积分：[:request:]点','title'=>Array('遗物清点人'),'c1'=>Array(150),'c2'=>Array(50),'desc'=>Array('在 RAID：暴走笼中鸟 中单局通过尸体「继承RAID积分」累计取得至少 20,000 点积分并成功撤离或平息获胜。战场上没有无主的遗产，只有没来得及合上的账本。')),
	672 => Array('lvl'=>1,'name'=>Array('在风暴落点之前'),'title'=>Array('越笼飞鸟'),'c1'=>Array(200),'c2'=>Array(60),'desc'=>Array('在 RAID：暴走笼中鸟 中曾自暴走笼中鸟正在充能的区域全身而退，并在高报应锁定下（RP ≥ 150）成功撤离或平息获胜。警报红光在身后吞没了整片街区，而你比落下的樊笼更快一步。')),
	673 => Array('lvl'=>1,'name'=>Array('白色数据链'),'title'=>Array('✦封笼执行者✦'),'c1'=>Array(350),'c2'=>Array(100),'desc'=>Array('在 RAID：暴走笼中鸟 中亲自参与校准或部署封印部件，协助芙蓉达成【平息笼中鸟】结局。散落的笼架、锁销与校准核重新咬合，失控的风暴终于安静下来。')),
	674 => Array('lvl'=>1,'name'=>Array('未坠的铁球'),'request'=>'高危残局最高结算积分：[:request:]点','title'=>Array('⚡断裂脚镣⚡'),'c1'=>Array(300),'c2'=>Array(88),'desc'=>Array('在 RAID：暴走笼中鸟 中历经至少 2 次区域充能抹消后，仍以 100,000 点以上最终积分完成结算。沉重的铁球早已崩裂，但你依然从摇摇欲坠的战场带走了全部战利品。')),
	/*'example' => Array(
		//成就完成时所处阶段（必填）
		'lvl' => 3, 
		//各阶段成就名（必填）（PS：完成阶段名可填可不填，填了会显示，不填会显示前一个阶段的名字）
		'name' => Array('阶段0名','阶段1名','阶段2名','阶段完成'), 
		//各阶段状态名（选填，不填此项会应用默认状态名）
		'lvlname' => Array('<span class="red">[未完成]</span>','<span class="clan">[进行中]</span>','<span class="clan">[进行中]</span>','<span class="lime">[完成]</span>'),
		//各阶段用来显示完成情况的描述文本（选填，不填此项会应用默认完成情况描述）
		'request' => Array('目前进度：[:request:]点','目前进度：[:request:]点','目前进度：[:request:]点','完成次数：[:request:]次',),
		//各阶段头衔奖励（必填，无头衔奖励使用''占位）
		'title' => Array('完成阶段0头衔奖励','完成阶段1头衔奖励','完成阶段2头衔奖励'),
		//各阶段积分奖励（必填，无积分奖励使用''占位）
        'c1' => Array(1,100,250,250),
		//各阶段切糕奖励（必填，无切糕奖励使用''占位）
        'c2' => Array(10,0,0,0),
		//各阶段成就简介（必填）
		'desc' => Array( 
			'这是模板成就的阶段0',
			'这是模板成就的阶段1',
			'这是模板成就的阶段2',
		),
	),*/
	0 => Array(
		'lvl' => 3,
		'name' => Array('永恒世界的住人','幻想世界的往人','永恒的覆唱'),
		'title' => Array('','幻想','流星'),
		'c1' => Array(0,200,700),
		'c2' => Array(10,0,0),
		'desc' => Array( 
			'合成物品【KEY系催泪弹】1次',
			'合成物品【KEY系催泪弹】5次',
			'合成物品【KEY系催泪弹】30次',
		),
	),
	3 => Array(
		'lvl' => 3,
		'name' => Array('脚本小子','黑客','幻境解离者？'),
		'title' => Array('','黑客','最后一步'),
		'c1' => Array(0,200,500),
		'c2' => Array(5,0,15),
		),
	4 => Array(
		'lvl' => 2,
		'name' => Array('冒烟突火','红杀将军'),
        'title' => Array('','越红者'),
        'c1' => Array(50,0),
        'c2' => Array(75,0),
	),
	5 => Array(
		//'name' => Array('自作孽不可活'),
        //'title' => Array(''),
        //'c1' => Array(10),
        //'c2' => Array(5),
	),
	6 => Array(
		//'name' => Array('野生君的邂逅'),
        //'title' => Array(''),
        //'c1' => Array(10),
        //'c2' => Array(15),
	),
	7 => Array(
		//'name' => Array('野生君的暗恋'),
        //'title' => Array(''),
        //'c1' => Array(50),
        //'c2' => Array(120),
	),
	8 => Array(
		//'name' => Array('这么死也值了！'),
        //'title' => Array(''),
        //'c1' => Array(10),
        //'c2' => Array(10),
	),
	9 => Array(
		//'name' => Array('对下雷者的“大打击”'),
        //'title' => Array(''),
        //'c1' => Array(30),
        //'c2' => Array(15),
	),
	10 => Array(
		//'name' => Array('救命的迎击'),
        //'title' => Array(''),
        //'c1' => Array(15),
        //'c2' => Array(15),
	),
	11 => Array(
		//'name' => Array('真·地雷磁铁'),
        //'title' => Array('')
        //'c1' => Array(100),
        //'c2' => Array(100),
	),
	12 => Array(
		//'name' => Array('DeathNoter'),
        //'title' => Array(''),
        //'c1' => Array(30),
        //'c2' => Array(30),
	),
	13 => Array(
		'lvl' => 2,
		'name' => Array('深度冻结','跨过彩虹'),
        'title' => Array('','跨过彩虹'),
        'c1' => Array(150,0),
        'c2' => Array(250,0),
	),
	14 => Array(
		'lvl' => 3,
		'name' => Array('篝火的引导','世界的树形图','地=月'),
        'title' => Array('','树形图','TERRA'),
        'c1' => Array(0,200,700),
        'c2' => Array(10,0,0),
	),
	15 => Array(
		'lvl' => 3,
		'name' => Array('不屈的生命','那种话最讨厌了','明亮的未来'),
        'title' => Array('','素描本','未来战士'),
        'c1' => Array(0,200,700),
        'c2' => Array(10,0,0),
	),
	20 => Array(
		'lvl' => 1,
		'name' => Array('寻星急袭'),
        'title' => Array('寻星者'),
        'c1' => Array(268),
        'c2' => Array(263),
	),
	21 => Array(
		'lvl' => 1,
		'name' => Array('权限【哔】的最期'),
        'title' => Array('寂静洪流'),
        'c1' => Array(233),
        'c2' => Array(233),
	),
	22 => Array(
		'lvl' => 1,
		'name' => Array('233MAX'),
        'title' => Array('l33t'),
        'c1' => Array(2333),
        'c2' => Array(0),
	),
	23 => Array(
		'lvl' => 1,
		'name' => Array('真名解放'),
        'title' => Array('赌玉狂魔'),
        'c1' => Array(0),
        'c2' => Array(888),
	),
	24 => Array(
		'lvl' => 1,
		'name' => Array('逆推'),
        'title' => Array('时代眼泪'),
        'c1' => Array(211),
        'c2' => Array(299),
	),
	25 => Array(
		'lvl' => 1,
		'name' => Array('一尸两命'),
        'title' => Array('卸腿者'),
        'c1' => Array(111),
        'c2' => Array(333),
	),
	26 => Array(
		'lvl' => 1,
		'name' => Array('正直者之死'),
        'title' => Array('吉祥物'),
        'c1' => Array(1),
        'c2' => Array(111),
	),
	27 => Array(
		'lvl' => 3,
		'name' => Array('秋后算账','报仇雪恨','血洗英灵殿'),
        'title' => Array('','','替天行道'),
        'c1' => Array(0,300,500),
        'c2' => Array(10,0,0),
	),
	29 => Array(
		'lvl' => 3,
		'name' => Array('及时补给','衣食无忧','奥义很爽'),
        'title' => Array('','美食家','补给掠夺者'),
        'c1' => Array(0,0,0),
        'c2' => Array(5,50,200),
		'desc' => Array(
			'使用无毒补给的总效果达到32767点',
			'使用无毒补给的总效果达到142857点',
			'使用无毒补给的总效果达到999983点',
		),
	),
	30 => Array(
		'lvl' => 3,
		'name' => Array('饥不择食','尝百草','吞食天地'),
        'title' => Array('','神农','贝爷'),
        'c1' => Array(0,0,0),
        'c2' => Array(5,50,200),
		'desc' => Array(
			'食用30效以上的有毒补给5次',
			'食用30效以上的有毒补给133次',
			'食用30效以上的有毒补给365次',
		),
	),
	35 => Array(
		'lvl' => 3,
		'name' => Array('试试看殴系吧！','热血的机师','殴系爱好者'),
        'title' => Array('','热血机师','殴系爱好者'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	36 => Array(
		'lvl' => 3,
		'name' => Array('试试看斩系吧！','苍蓝之光','斩系爱好者'),
        'title' => Array('','苍蓝之光','斩系爱好者'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	37 => Array(
		'lvl' => 3,
		'name' => Array('来精进斩系吧！','合二为一','钥刃大师'),
        'title' => Array('','合二为一','钥刃大师'),
		'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	38 => Array(
		'lvl' => 3,
		'name' => Array('试试看射系吧！','勇闯仙境','射系爱好者'),
        'title' => Array('','勇闯仙境','射系爱好者'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	39 => Array(
		'lvl' => 3,
		'name' => Array('试试看重枪吧！','黑洞边缘','重枪爱好者'),
        'title' => Array('','黑洞边缘','重枪爱好者'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	40 => Array(
		'lvl' => 3,
		'name' => Array('试试看游戏王吧！','光的道路','决斗者'),
        'title' => Array('','光的道路','决斗者'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	41 => Array(
		'lvl' => 3,
		'name' => Array('进行加速同调吧！','加速同调','聚集的祈愿'),
        'title' => Array('','加速同调','聚集的祈愿'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	42 => Array(
		'lvl' => 3,
		'name' => Array('试试看投系吧！','平和之心','投系爱好者'),
        'title' => Array('','平和之心','投系爱好者'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	43 => Array(
		'lvl' => 3,
		'name' => Array('试试看爆系吧！','红烧天堂','爆系爱好者'),
        'title' => Array('','红烧天堂','爆系爱好者'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	44 => Array(
		'lvl' => 3,
		'name' => Array('来精进爆系吧！','★刷刷刷★','★啪啪啪★'),
        'title' => Array('','★刷刷刷★','★啪啪啪★'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	45 => Array(
		'lvl' => 3,
		'name' => Array('试试看灵系吧！','皇家烈焰','灵系爱好者'),
        'title' => Array('','皇家烈焰','灵系爱好者'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	46 => Array(
		'lvl' => 3,
		'name' => Array('来精进灵系吧！','五行大师','贤者之石'),
        'title' => Array('','五行大师','贤者之石'),
        'c1' => Array(0,100,350),
        'c2' => Array(10),
	),
	47 => Array(
		'lvl' => 3,
		'name' => Array('知己知彼！','知地利','知人和'),
        'title' => Array('','知地利','知人和'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	48 => Array(
		'lvl' => 3,
		'name' => Array('感受一下混沌吧！','混沌爱好者','混沌的深渊'),
        'title' => Array('','混沌爱好者','混沌的深渊'),
        'c1' => Array(0,100,350),
        'c2' => Array(10,0,0),
	),
	53 => Array(
		'lvl' => 3,
		'name' => Array('来打钉子吧！','棍棒爱好者','无情打钉者'),
        'title' => Array('','棍棒爱好者','无情打钉者'),
        'c1' => Array(0,0,0),
        'c2' => Array(5,50,200),
	),
	54 => Array(
		'lvl' => 3,
		'name' => Array('来磨刀吧！','磨刀爱好者','无情磨刀者'),
        'title' => Array('','磨刀爱好者','无情磨刀者'),
        'c1' => Array(0,0,0),
        'c2' => Array(5,50,200),
	),
	55 => Array(
		'lvl' => 3,
		'name' => Array('来打补丁吧！','补丁爱好者','无情补丁'),
        'title' => Array('','补丁爱好者','无情补丁'),
        'c1' => Array(0,0,0),
        'c2' => Array(5,50,200),
	),
	56 => Array(
		'lvl' => 3,
		'name' => Array('种火？那是啥？','是都市传说。','除错大师'),
        'title' => Array('','都市传说','除错大师'),
        'c1' => Array(0,100,250),
        'c2' => Array(10,0,0),
	),
	57 => Array(
		'lvl' => 3,
		'name' => Array('外来的神秘','风驰电掣','暴雷骤雨'),
        'title' => Array('','风驰电掣','暴雷骤雨'),
        'c1' => Array(0,100,250),
        'c2' => Array(10,0,0),
	),
	# 结局成就:

	# 最后幸存
	16 => Array(
		'lvl' => 3,
		'name' => Array('最后幸存','只是运气好而已','不止是运气好而已？','不止是运气好而已！'),
        'title' => Array('','生存者','生存大师'),
		'c1' => Array(0,0,0),
        'c2' => Array(77,777,2777),
		'desc' => Array( 
			'达成结局：最后幸存 1次',
			'达成结局：最后幸存 17次',
			'达成结局：最后幸存 177次',
		),
	),
	# 独自逃脱
	34 => Array(
		'lvl' => 3,
		'name' => Array('逃避可耻？','但它有用！','直面现实','逃脱大师'),
		'title' => Array('实用主义者','现实主义者','脚底抹油'),
		'c1' => Array(0,0,0),
		'c2' => Array(15,70,300),
		'desc' => Array( 
			'独自逃离幻境1次。',
			'独自逃离幻境36次。',
			'独自逃离幻境101次。',
		),
	),
	# 核爆全灭
	17 => Array(
		'lvl' => 2,
		'name' => Array('核爆全灭','麻烦制造机？','麻烦制造机'),
        'title' => Array('','叶子钦定！'),
		'c1' => Array(0,0,0),
        'c2' => Array(100,500),
		'desc' => Array( 
			'达成结局：核爆全灭 1次',
			'达成结局：核爆全灭 7次',
		),
	),
	# 锁定解除
	18 => Array(
		'lvl' => 3,
		'name' => Array('锁定解除','最后的荣光','执念的残火','执念的焰火'),
        'title' => Array('','最后的荣光','执念的焰火'),
        'c1' => Array(0,0,0),
        'c2' => Array(300,1312,1777),
		'desc' => Array( 
			'<span tooltip="独自完成、或与团队共同达成结局时，均可达成此成就">参与达成结局：锁定解除 1次</span>',
			'<span tooltip="独自完成、或与团队共同达成结局时，均可达成此成就">参与达成结局：锁定解除 17次</span>',
			'<span tooltip="独自完成、或与团队共同达成结局时，均可达成此成就">参与达成结局：锁定解除 77次</span>',
		),
	),
	# 幻境解离
	19 => Array(
		'lvl' => 3,
		'name' => Array('幻境解离','奇迹的篝火','■■的■火','开路的明火'),
		'title' => Array('奇迹的篝火','','开路的明火'),
		'c1' => Array(1000,0,0),
		'c2' => Array(1000,3000,76531),
		'desc' => Array( 
			"<span tooltip=\"独自完成、或与团队共同达成结局时，均可达成此成就\">参与达成结局：幻境解离 1次</span>",
			"<span tooltip=\"独自完成、或与团队共同达成结局时，均可达成此成就\">参与达成结局：幻境解离 17次</span>",
			"<span tooltip=\"独自完成、或与团队共同达成结局时，均可达成此成就\">参与达成结局：幻境解离 77次</span>",
		),
	),
	# 执行官解禁
	100 => Array(
		'lvl' => 1, 
		'name' => Array('结束了？','未完待续'), 
		'title' => Array('挑战者'),
        'c1' => Array(0),
        'c2' => Array(450),
		'desc' => Array( 
			'使用 <span class="sienna">幻影执行官</span> 掉落的道具达成结局：锁定解除'
		),
	),
	# 真红蓝解禁
	101 => Array(
		'lvl' => 1, 
		'name' => Array('势如水火','合纵连横'), 
		'title' => Array('超越自我'),
		'c1' => Array(0),
		'c2' => Array(950),
		'desc' => Array( 
			'使用 <span class="sienna">参战者 红暮&蓝凝</span> 掉落的道具达成结局：锁定解除',
		),
	),
	# DF解禁
	102 => Array(
		'lvl' => 1, 
		'name' => Array('不可能的伟业','超越人类'), 
		'title' => Array('超越人类'),
		'c1' => Array(0),
		'c2' => Array(1730),
		'desc' => Array( 
			'使用 <span class="sienna">未名存在 Dark Force</span> 掉落的道具达成结局：锁定解除',
		),
	),
	# 元素大师达成幻境解离结局
	103 => Array(
		'lvl' => 1, 
		'name' => Array('我的口袋呢？'), 
		'title' => Array('元素大师'),
		'c1' => Array(0),
		'c2' => Array(0),
		'desc' => Array( 
			'以<span class="sienna">追本溯源</span>的方式达成结局：幻境解离',
		),
	),

	# 猎人成就：
	# 击杀玩家：
	2 => Array(
		'lvl' => 3,
		'name' => Array('Run With Wolves','Day Game','Thousand Enemies'),
		'title' => Array('','二度打','G.D.M'),
		'c1' => Array(10,500,0),
		'c2' => Array(0,0,200),
		'desc' => Array( 
			'累计击杀10名玩家',
			'累计击杀100名玩家',
			'累计击杀1000名玩家',
		),
	),
	# 击杀存在击杀数的玩家：
	60 => Array(
		'lvl' => 3, 
		'name' => Array('螳螂在前','黄雀在后','猫咪在哪？','猫咪在这儿！'), 
		'title' => Array('','黄雀在此','猫咪在这！'),
		'c1' => Array(100,200,500),
		'c2' => Array(0,200,500),
		'desc' => Array( 
			'击杀1名<span class="sienna">击杀过其他玩家</span>的玩家',
			'击杀10名<span class="sienna">击杀过其他玩家</span>的玩家',
			'击杀100名<span class="sienna">击杀过其他玩家</span>的玩家',
		),
	),
	# 在死斗模式下击杀玩家
	61 => Array(
		'lvl' => 3, 
		'name' => Array('惺惺相惜','罕逢敌手','无可匹敌？','无可匹敌！'), 
		'title' => Array('','大侠无名','极轻很轻'),
		'c1' => Array(155,455,755),
		'c2' => Array(0,0,0),
		'desc' => Array( 
			'在<span class="sienna">死斗模式</span>下击杀1名玩家',
			'在<span class="sienna">死斗模式</span>下击杀10名玩家',
			'在<span class="sienna">死斗模式</span>下击杀100名玩家',
		),
	),
	# 使用毒补给杀死玩家
	62 => Array(
		'lvl' => 3, 
		'name' => Array('好味！','呸呸呸！','呕呕呕呕！'), 
		'title' => Array('','下毒党的希望','下毒党的荣光'),
		'c1' => Array(233,466,1791),
		'c2' => Array(0,0,0),
		'desc' => Array( 
			'使用<span class="sienna">毒性补给</span>毒杀1名玩家（不包括自己）',
			'使用<span class="sienna">毒性补给</span>毒杀10名玩家（不包括自己）',
			'使用<span class="sienna">毒性补给</span>毒杀100名玩家（不包括自己）',
		),
	),
	# 使用陷阱杀死玩家
	63 => Array(
		'lvl' => 3, 
		'name' => Array('小心脚下','此面向敌','荆棘丛生'), 
		'title' => Array('','下雷党的希望','下雷党的荣光'),
		'c1' => Array(213,409,1234),
		'c2' => Array(0,0,0),
		'desc' => Array( 
			'通过<span class="sienna">埋设陷阱</span>杀死1名玩家（不包括自己）',
			'通过<span class="sienna">埋设陷阱</span>杀死10名玩家（不包括自己）',
			'通过<span class="sienna">埋设陷阱</span>杀死100名玩家（不包括自己）',
		),
	),
	# 使用■DeathNote■杀死玩家
	64 => Array(
		'lvl' => 1, 
		'name' => Array('DeathNoter','K.I.R.A'), 
		'title' => Array('删除！'),
		'c1' => Array(77),
		'c2' => Array(0),
		'desc' => Array( 
			'使用<span class="sienna">■DeathNote■</span>杀死1名玩家',
		),
	),
	# 击杀1名使用过移动PC的玩家
	65 => Array(
		'lvl' => 3, 
		'name' => Array('遵纪守法','绳之以法','私法制裁'), 
		'title' => Array('','风纪委员','风卷的象征'),
		'c1' => Array(110,310,911),
		'c2' => Array(0,0,0),
		'desc' => Array( 
			'击杀1名使用过<span class="sienna">移动PC</span>的玩家',
			'击杀10名使用过<span class="sienna">移动PC</span>的玩家',
			'击杀100名使用过<span class="sienna">移动PC</span>的玩家',
		),
	),
	# 击杀1名改变过天气的玩家
	66 => Array(
		'lvl' => 3, 
		'name' => Array('听风是雨','年轻稚嫩','一切未曾改变'), 
		'title' => Array('','勤奋好学','提高水平'),
		'c1' => Array(110,310,911),
		'c2' => Array(0,0,0),
		'desc' => Array( 
			'击杀1名<span class="sienna">改变过天气状况</span>的玩家',
			'击杀10名<span class="sienna">改变过天气状况</span>的玩家',
			'击杀100名<span class="sienna">改变过天气状况</span>的玩家',
		),
	),
	# 击杀1名使用了破灭之诗的活跃玩家
	67 => Array(
		'lvl' => 3, 
		'name' => Array('幻境防火墙','幻境防火墙？','幻境千年虫'), 
		'title' => Array('','复仇者','裁决者'),
		'c1' => Array(334,667,1919),
		'c2' => Array(0,0,0),
		'desc' => Array( 
			'击杀1名使用过<span class="sienna">破灭之诗</span>的活跃玩家',
			'在入场时间更晚的情况下，击杀1名使用过<span class="sienna">破灭之诗</span>的活跃玩家',
			'在入场时间更晚的情况下，击杀13名使用过<span class="sienna">破灭之诗</span>的活跃玩家',
		),
	),
	# 击杀数据碎片后，击杀1名发现过数据碎片尸体的玩家
	68 => Array(
		'lvl' => 1, 
		'name' => Array('正当防卫','防卫过当'), 
		'title' => Array('城堡'),
		'c1' => Array(233),
		'c2' => Array(0),
		'desc' => Array( 
			'击杀任一数据碎片后，击杀1名<span class="sienna">发现数据碎片尸体</span>的活跃玩家',
		),
	),
	# 击杀从福袋中开出稀有道具的玩家
	69 => Array(
		'lvl' => 3, 
		'name' => Array('汪？','海豹？','欧鳇？'), 
		'title' => Array('','海豹杀手','上帝之鞭'),
		'c1' => Array(233,234,235),
		'c2' => Array(0,0,0),
		'desc' => Array( 
			'击杀1位<span class="sienna">从福袋中开出SR物品</span>的活跃玩家',
			'击杀1位<span class="sienna">从福袋中开出SSR物品</span>的活跃玩家',
			'在入场时间更晚的情况下，击杀13位<span class="sienna">从福袋中开出SSR物品</span>的活跃玩家',
		),
	),

	# 合成成就
	# 合成春雨夏海 > 这个应该挪到合成成就里
	49 => Array(
		'lvl' => 3,
		'name' => Array('超级ＫＥＹ爱好者','键·四季赞歌'),
		'title' => Array('','键·四季赞歌'),
		'c1' => Array(0,700),
		'c2' => Array(100,0),
		'desc' => Array( 
			'合成物品【春雨夏海，秋叶冬雪】1次',
			'合成物品【春雨夏海，秋叶冬雪】7次',
		),
	),
	# 合成一发逆转神话 > 同上
	50 => Array(
		'lvl' => 2,
		'name' => Array('人，能够挑战神吗？','★一发逆转！★'),
		'title' => Array('','★一发逆转！★'),
		'c1' => Array(0,700),
		'c2' => Array(100,0),
		'desc' => Array( 
			'合成物品★一发逆转神话★1次',
			'合成物品★一发逆转神话★7次',
		),
	),
	# 合成EX 你们都挤在挑战里干什么？？
	51 => Array(
		'lvl' => 2,
		'name' => Array('究极的灵魂','『ＥＸ』'),
		'title' => Array('','『ＥＸ』'),
		'c1' => Array(0,700),
		'c2' => Array(100,0),
		'desc' => Array( 
			'合成物品模式『EX』1次',
			'合成物品模式『EX』7次',
		),
	),
	# 合成光之创造神 ……
	52 => Array(
		'lvl' => 2,
		'name' => Array('真正的决斗者','◎胜利之光◎'),
		'title' => Array('','◎胜利之光◎'),
		'c1' => Array(0,700),
		'c2' => Array(100,0),
		'desc' => Array( 
			'合成物品◎光之创造神◎1次',
			'合成物品◎光之创造神◎7次',
		),
	),

	# 探索成就
	# 剑圣：这是一个存在固定模板的成就
	33 => Array(
		'lvl' => 1,
		'name' => Array('诅咒之刃'),
        'title' => Array('剑圣'),
        'c1' => Array(0),
        'c2' => Array(522),
	),
	# RTS：这是一个存在固定模板的成就
	31 => Array(
		'lvl' => 1,
		'name' => Array('Return to Sender'),
		'title' => Array('R.T.S'),
		'c1' => Array(0),
		'c2' => Array(0),
	),
	# KEY系隐藏成就：吃下【像围棋子一样的饼干】【桔黄色的果酱】并且活下来
	501 => Array(
		'lvl' => 1,
		'name' => Array('异世般的食材'),
		'request' => '幸存次数：[:request:]次',
		'title' => Array('✦约定的铁胃✦'),
		'c1' => Array(0),
		'c2' => Array(0),
		'desc' => Array( 
			'亲身体验了来自<span class="sienna">水濑秋子及月宫亚由</span>的无敌料理。',
		),
	),
	# KEY系隐藏成就：使用【翼人的羽毛】打出7230点以上伤害
	502 => Array(
		'lvl' => 1,
		'name' => Array('空真理之威力'),
		'request' => '最高造成伤害：[:request:]点',
		'title' => Array('✦空真理✦'),
		'c1' => Array(0),
		'c2' => Array(0),
		'desc' => Array( 
			'亲身获得了匹敌与<span class="sienna">翼人</span>的力量。',
		),
	),
	# 穿着【智代专用熊装】连续攻击同一个玩家/NPC64次以上
	503 => Array(
		'lvl' => 1,
		'name' => Array('受难的马桶圈'),
		'request' => '最高连击次数：[:request:]次',
		'title' => Array('✦光坂最强✦'),
		'c1' => Array(0),
		'c2' => Array(0),
		'desc' => Array( 
			'亲身重现了<span class="sienna">坂上智代</span>的伟业。',
		),
	),
	# 在【RF高校】使用每一种系的武器各杀死一个目标
	504 => Array(
		'lvl' => 1,
		'name' => Array('那就是Little Busters！'),
		'request' => '完成击杀的系别：[:request:]种',
		'title' => Array('✦ＬＢ的羁绊✦'),
		'c1' => Array(0),
		'c2' => Array(0),
		'desc' => Array( 
			'亲身再现了<span class="sienna">Little Busters</span>的日常。',
		),
	),
	# 一击秒杀【守卫者 静流】
	505 => Array(
		'lvl' => 1,
		'name' => Array('可爱，温柔，强大，但……'),
		'title' => Array('✦莫非无敌✦'),
		'c1' => Array(0),
		'c2' => Array(0),
		'desc' => Array( 
			'亲身让<span class="sienna">守卫者的尖兵 中津静流</span>了解到何为无奈。',
		),
	),
	506 => Array(
		'lvl' => 1,
		'name' => Array('四季巡演'),
		'request' => '巡演次数：[:request:]次',
		'title' => Array('✦四季同歌✦'),
		'c1' => Array(0),
		'c2' => Array(0),
		'desc' => Array('消耗<span class="sienna">四季流转的咏叹调</span>完成巡演，让《恋歌》同时响彻春之镇、夏之镇、秋之镇与雪之镇。'),
	),

	# 挑战成就
	# key男
	1 => Array(
		'lvl' => 1,
		'name' => Array('清水池之王','清水池之王'),
		'request' => Array('最快速度：[:request:]秒'),
		'title' => Array('KEY男'),
		'c1' => Array(30),
		'c2' => Array(16),
		'desc' => Array( 
			'在开局<span class="sienna">5分钟内</span>合成【KEY系催泪弹】',
		),
	),
	# 开局15分钟内合成贤者之石
	200 => Array(
		'lvl' => 1,
		'name' => Array('不动的大图书馆'),
		'request' => Array('最快速度：[:request:]秒'),
		'title' => Array('哲学家'),
		'c1' => Array(0),
		'c2' => Array(666),
		'desc' => Array( 
			'在开局<span class="sienna">15分钟内</span>合成火水木金土符『贤者之石』',
		),
	),
	# 开局7分钟内合成✦烈埋火
	201 => Array(
		'lvl' => 1,
		'name' => Array('星星之火','滴水石穿'),
		'request' => Array('最快速度：[:request:]秒'),
		'title' => Array('铁头'),
		'c1' => Array(0),
		'c2' => Array(666),
		'desc' => Array( 
			'在开局<span class="sienna">7分钟内</span>合成✦烈埋火',
		),
	),
	# 神触
	28 => Array(
		'lvl' => 1,
		'name' => Array('烈火疾风',),
		'request' => Array('最快速度：[:request:]秒'),
		'title' => Array('神触'),
		'c1' => Array(250),
		'c2' => Array(0),
		'desc' => Array( 
			'在开局<span class="sienna">30分钟内</span>开启死斗模式',
		),
	),
	# 开局25分钟内达成锁定解除
	202 => Array(
		'lvl' => 1,
		'name' => Array('锁孔','穿越无钥之门'),
		'request' => Array('最快速度：[:request:]秒'),
		'title' => Array('银之键'),
		'c1' => Array(0),
		'c2' => Array(1024),
		'desc' => Array( 
			'在开局<span class="sienna">25分钟内</span>达成结局：锁定解除',
		),
	),
	# 开局55分钟内达成幻境解离
	203 => Array(
		'lvl' => 1,
		'name' => Array('宛如梦幻','幻境旅者'),
		'request' => Array('最快速度：[:request:]秒'),
		'title' => Array('前向星'),
		'c1' => Array(0),
		'c2' => Array(4096),
		'desc' => Array( 
			'在开局<span class="sienna">55分钟内</span>达成结局：幻境解离',
		),
	),
	# 套装收集挑战（这是一个存在固定模板的成就）
	208 => Array(
		'lvl' => 3,
		'name' => Array('新绿的故事','百变魔法使','换装迷宫'),
		'title' => Array('','百变魔法使','换装迷宫'),
		'c1' => Array(0,0,0),
		'c2' => Array(233,234,235),
		'desc' => Array( 
			'集齐过任1种<span class="sienna">套装</span>（单件装备不计）',
			'集齐过3种不同<span class="sienna">套装</span>（单件装备不计）',
			'集齐过5种不同<span class="sienna">套装</span>（单件装备不计）',
		),
	),
	# 使用混沌武器打满伤害
	204 => Array(
		'lvl' => 1,
		'name' => Array('混沌的宠儿','随机数之神的庇佑'),
		'title' => Array('四面骰'),
		'c1' => Array(0),
		'c2' => Array(444),
		'desc' => Array( 
			'使用带有<span class="sienna">混沌属性</span>的武器攻击时，造成1次满额伤害',
		),
	),
	# 一击承受超过一百万伤害
	205 => Array(
		'lvl' => 1,
		'name' => Array('磁场高手','磁场颠佬'),
		'request' => Array('承受最多伤害：[:request:]点'),
		'title' => Array('大只佬'),
		'c1' => Array(0),
		'c2' => Array(1919),
		'desc' => Array( 
			'在战斗中一次性受到超过<span class="sienna">1000000</span>点伤害',
		),
	),
	# 不使用合成/元素合成达成锁定解除/幻境解离结局
	206 => Array(
		'lvl' => 1,
		'name' => Array('你是怎么做到的？'),
		'title' => Array('草木飞花'),
		'c1' => Array(7777),
		'c2' => Array(0),
		'desc' => Array( 
			'不使用<span class="sienna">合成/元素合成/队伍</span>功能<br>达成结局：锁定解除 或 幻境解离',
		),
	),
	# 不击杀小兵/种火达成锁定解除结局
	207 => Array(
		'lvl' => 1,
		'name' => Array('这是人能做到的吗？'),
		'title' => Array('手下留情'),
		'c1' => Array(0),
		'c2' => Array(7777),
		'desc' => Array( 
			'不击杀<span class="sienna">各路党派与种火</span>达成结局：锁定解除',
		),
	),
	# LOOP > TODO：修改为一个版本成就
	32 => Array(
		'lvl' => 2,
		'name' => Array('0xFFFFFFFFFFFFFFFF','kernel on chessboard'),
        'title' => Array('LOOP'),
        'c1' => Array(0),
        'c2' => Array(0),
	),
	
	# 日常任务
	# 混进来一个生涯成就：累计完成每日任务1/10/100/1001次
	600 => Array(
		'lvl' => 4,
		'name' => Array('新篇','十日谈','百言诗','一千零一夜','尾声？'),
        'title' => Array('','','虚拟体','Daemon'),
		'request' => '累计完成次数：[:request:]次',
        'c1' => Array(1,10,101,1001),
        'c2' => Array(1,10,101,1001),
		'desc' => Array( 
			'累计完成1次<span class="sienna">每日挑战</span>',
			'累计完成10次<span class="sienna">每日挑战</span>',
			'累计完成100次<span class="sienna">每日挑战</span>',
			'累计完成1001次<span class="sienna">每日挑战</span>',
		),
	),
	# 日常任务1：击杀10名NPC
	601 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('蜂群挑战者'),
        'title' => Array(''),
        'c1' => Array(150),
        'c2' => Array(0),
		'desc' => Array( 
			'击杀10名NPC',
		),
	),
	# 日常任务2：击杀1名活跃玩家
	602 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('触手挑战者'),
		'title' => Array(''),
		'c1' => Array(0),
		'c2' => Array(150),
		'desc' => Array( 
			"击杀1名<span class=\"sienna\" tooltip=\"什么是活跃玩家？\r总之小号是不行的！\">活跃玩家</span>",
		),
	),
	# 日常任务3：达成一次解禁/解离结局
	603 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('尖兵挑战者'),
		'title' => Array(''),
		'c1' => Array(250),
		'c2' => Array(0),
		'desc' => Array( 
			'达成结局：<span class="sienna">锁定解除</span>或<span class="sienna">幻境解离</span>',
		),
	),
	# 日常任务4：开启一次死斗模式
	604 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('荣耀挑战者'),
		'title' => Array(''),
		'c1' => Array(250),
		'c2' => Array(0),
		'desc' => Array( 
			'开启1次<span class="sienna">死斗模式</span>',
		),
	),
	# 日常任务5：击杀10名种火
	605 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('循环挑战者'),
		'title' => Array(''),
		'c1' => Array(177),
		'c2' => Array(0),
		'desc' => Array( 
			'击杀10名<span class="sienna">种火</span>',
		),
	),
	# 日常任务6：以毒药/陷阱的方式击杀1名活跃玩家
	606 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('偏门挑战者'),
		'title' => Array(''),
		'c1' => Array(0),
		'c2' => Array(188),
		'desc' => Array( 
			'使用<span class="sienna">毒性补给</span>或<span class="sienna">陷阱</span>杀死1名活跃玩家',
		),
	),
	# 日常任务7：使用凸眼鱼一次吸收20具尸体
	607 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('暴食挑战者'),
		'title' => Array(''),
		'c1' => Array(0),
		'c2' => Array(155),
		'desc' => Array( 
			'使用道具<span class="sienna">凸眼鱼</span>一次性吸收20具尸体',
		),
	),
	# 日常任务8：使用移动PC解除一次禁区
	608 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('无月挑战者'),
		'title' => Array(''),
		'c1' => Array(155),
		'c2' => Array(0),
		'desc' => Array( 
			'使用道具<span class="sienna">移动PC</span>解除1次禁区',
		),
	),
	# 日常任务9：合成一次KEY系催泪弹
	609 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('雕像挑战者'),
		'title' => Array(''),
		'c1' => Array(233),
		'c2' => Array(0),
		'desc' => Array( 
			'合成道具<span class="sienna">【KEY系催泪弹】</span>1次',
		),
	),
	# 日常任务10：使用一次歌唱功能
	610 => Array(
		'lvl' => 1,
		'daily' => 1,
		'name' => Array('摇滚挑战者'),
		'title' => Array(''),
		'c1' => Array(0),
		'c2' => Array(233),
		'desc' => Array( 
			'使用一次<span class="sienna">歌唱</span>功能',
		),
	),
	# RAID生涯与成长记录：保存个人曾结算过的最高积分，分三段解锁折叠收纳夹头衔
	# RAID lifetime & progression record: stores personal best score and unlocks 3-tier pouch titles.
	611 => Array(
		'lvl' => 3,
		'name' => Array('初载脱出','满载而归','盆满钵满'),
		'request' => '最高RAID积分：[:request:]点',
		'title' => Array('安全撤离点','战术安全箱','搜刮之王'),
		'c1' => Array(100,200,350),
		'c2' => Array(30,60,100),
		'desc' => Array(
			'在 RAID：暴走笼中鸟 中完成一次有效积分结算（结算分 > 0）。活着带出来的东西，才真正写进你的账页。',
			'在 RAID：暴走笼中鸟 中单局结算积分达到 <span class="sienna">50,000</span> 点。沉甸甸的封存物塞满了行囊，连遥测信道都在为你的胃口报警。',
			'在 RAID：暴走笼中鸟 中单局结算积分达到 <span class="sienna">150,000</span> 点。风暴过境的废墟里，每一件值得带走的奇珍都姓了你的名字。',
		),
	),
);

?>
