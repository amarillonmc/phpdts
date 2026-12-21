<?php
if(!defined('IN_GAME')) exit('Access Denied');

// Initial catalog only. Once installed, the shopmng admin page owns prices and availability.
$fcg_shop_seed = array(
	array(46,'title','轮椅','入场获得六本灵魂绑定辅助技能书；复盘免费，其余五项学习后各使本局此后切糕减半。原入场补给寄存安全箱，首次取出免费。',1,'title',array('title'=>9301),0,1),
	array(1,'fcg_pack','每日试手包','斯诺：今天也来陪小家伙们玩吧！每包一张普通未升级卡。',0,'fcg_pack',array('upgraded'=>false,'rare'=>false),5,0),
	array(2,'fcg_pack','表象补充包','露比：先看清表面，再谈追根究底。非稀有未升级卡随机一张。',10,'fcg_pack',array('upgraded'=>false,'rare'=>false),0,0),
	array(3,'fcg_pack','白色倾向包','器物与锚点。白色全池随机一张。',30,'fcg_pack',array('color'=>'W'),0,0),
	array(4,'fcg_pack','红色倾向包','武技与冲动。红色全池随机一张。',30,'fcg_pack',array('color'=>'R'),0,0),
	array(5,'fcg_pack','黄色倾向包','谋略与机关。黄色全池随机一张。',30,'fcg_pack',array('color'=>'Y'),0,0),
	array(6,'fcg_pack','绿色倾向包','生机与侵蚀。绿色全池随机一张。',30,'fcg_pack',array('color'=>'G'),0,0),
	array(7,'fcg_pack','蓝色倾向包','灵子与秘仪。蓝色全池随机一张。',30,'fcg_pack',array('color'=>'B'),0,0),
	array(8,'fcg_pack','深潜重构包','露比：已经升级好的记忆，不提供反悔服务。非稀有已升级卡随机一张。',60,'fcg_pack',array('upgraded'=>true,'rare'=>false),0,0),
	array(9,'fcg_pack','核心残响包','斯诺：这里面的小涂鸦，好像特别认真呢。稀有全池随机一张。',150,'fcg_pack',array('rare'=>true),0,0),
	array(40,'fcg_pack','演武表象包（Vol.2）','斯诺：小家伙们照着红杀教头和通讯社职员画的新涂鸦，连扫地阿姨都有哦！红杀演武：40 张未升级记忆等概率抽取一张。',10,'fcg_pack',array('series'=>'vol2','upgraded'=>false),0,0),
	array(41,'fcg_pack','演武深潜包（Vol.2）','露比：表面上是正经传媒公司，翻开背面全是防暴盾和重拳——买定离手，概不退换。红杀演武：40 张已升级记忆等概率抽取一张。',60,'fcg_pack',array('series'=>'vol2','upgraded'=>true),0,0),
	array(42,'fcg_pack','教头残响包（Vol.2 稀有）','斯诺：棋盘上的大人物们全挤在这一袋里啦，拿的时候小心烫手呢！红杀演武：30 张稀有记忆等概率抽取一张，含传奇帮手。',150,'fcg_pack',array('series'=>'vol2','rare'=>true),0,0),
	array(43,'fcg_pack','万象表象包（Vol.3）','斯诺：有红按钮、烤鱼还有塞满松果的小仓鼠！这批记忆闻起来特别热闹呢。常磐万象与电波狂想：40 张未升级记忆等概率抽取一张。',10,'fcg_pack',array('series'=>'vol3','upgraded'=>false),0,0),
	array(44,'fcg_pack','万象深潜包（Vol.3）','露比：不是埋地雷就是把废牌当砖头抡，也不知它们跟哪路怪人学的坏毛病。常磐万象与电波狂想：40 张已升级记忆等概率抽取一张。',60,'fcg_pack',array('series'=>'vol3','upgraded'=>true),0,0),
	array(45,'fcg_pack','狂想残响包（Vol.3 稀有）','露比：丑话先说在前头，这包里混着八禁警报和妙妙箱，抽到怪东西别找我退钱。常磐万象与电波狂想：26 张稀有记忆等概率抽取一张。',150,'fcg_pack',array('series'=>'vol3','rare'=>true),0,0),
	array(47,'fcg_pack','百艺表象包（Vol.4）','斯诺：磨刀石、硬邦邦的长棍面包，还有分叉的小树枝……小家伙把兵器库搬空啦！兵装百艺：40 张未升级记忆等概率抽取一张。',10,'fcg_pack',array('series'=>'vol4','upgraded'=>false),0,0),
	array(48,'fcg_pack','百艺深潜包（Vol.4）','露比：刀枪棍棒配齐了双色接口，专治出牌不看能量表的莽夫。兵装百艺：40 张已升级记忆等概率抽取一张。',60,'fcg_pack',array('series'=>'vol4','upgraded'=>true),0,0),
	array(49,'fcg_pack','兵装残响包（Vol.4 稀有）','斯诺：喷火的大剑和会吃筹码的蓝鲸扭蛋机都在里面嗡嗡响呢！兵装百艺：20 张稀有记忆等概率抽取一张。',150,'fcg_pack',array('series'=>'vol4','rare'=>true),0,0),
	array(50,'fcg_pack','转接表象包（Vol.5）','斯诺：你看你看，卡包缝里还夹着帧间电梯飘来的种火语字典残页，和湾城街角的小路灯微光呢！异色转接：40 张未升级记忆等概率抽取一张。',10,'fcg_pack',array('series'=>'vol5','upgraded'=>false),0,0),
	array(51,'fcg_pack','转接深潜包（Vol.5）','露比：连便利店顶上的煤气罐都被它们印进跨色回路了……算了，接得上双色能量就是好牌。异色转接：40 张已升级记忆等概率抽取一张。',60,'fcg_pack',array('series'=>'vol5','upgraded'=>true),0,0),
	array(52,'fcg_pack','合流残响包（Vol.5 稀有）','露比：咳，谁把我和斯诺的涂鸦也塞进稀有池了？！想抽五色合流的压箱底货色就掏切糕吧。异色转接：20 张稀有记忆等概率抽取一张，含传奇帮手。',150,'fcg_pack',array('series'=>'vol5','rare'=>true),0,0),
	array(20,'title','五色余烬','装备后获得「调律」：切换五色姿态，探索充能后发动不同效果。',500,'title',array('title'=>9101),0,1),
	array(21,'title','因果断','装备后获得「苦味」：限次截断重创并反噬攻击者。',2000,'title',array('title'=>9102),0,1),
	array(22,'title','盲眼荷官','装备后获得「哑弹」：行动积蓄概率偏移，化解危急攻击。',4000,'title',array('title'=>9103),0,1),
	array(23,'title','记忆之链','装备后获得「抽牌／装填」：三张微缩手牌，场外使用或开幕倾泻。',6000,'title',array('title'=>9104),0,1),
	array(24,'title','「共犯」','装备后获得「模因拓印」：复现灵魂绑定的幻影器物，或覆唱上一记重击。',15000,'title',array('title'=>9105),0,1),
	array(35,'special','空白战术卡盒（空卡组槽位）','扩充 1 个空白卡组保存位置，可在卡册与构筑中切换，上限 10 个槽位。',500,'custom',array('kind'=>'deck_slot','count'=>1),0,9),
	array(30,'title','✧霓虹失眠✧','名字在霓虹色带中流动。只有视觉效果。',50,'title',array('title'=>9111),0,1),
	array(31,'title','★星屑过载★','名字闪烁着灿金星屑。只有视觉效果。',80,'title',array('title'=>9112),0,1),
	array(32,'title','≋量子掉帧≋','名字偶尔在青紫残影间错位。只有视觉效果。',100,'title',array('title'=>9113),0,1),
);
return $fcg_shop_seed;
