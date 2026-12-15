# 界面、账户外观与场景表现

这里按使用场景合并 2026 年 5 月 26 日至 12 月 14 日的 13 份开发记录。文中的检查结果对应各次改动当时的代码。12 月 15 日另有开场、地图同步和英灵殿的后续修复，见文末。

## 怎样选界面

| 入口 | 选择及保存范围 |
| --- | --- |
| 账户资料 | 11 月 5 日起，`user.php` 移除原 `groupid < 9` 限制，注册玩家可选 NOUVEAU（模板 2）。11 月 19 日增加 MOBILE（模板 3）。 |
| 手机版与原版界面互切 | `dtsSwitchUiMode()` 通过 `?ui_mode=mobile` 或 `?ui_mode=desktop` 设置 `dts_ui_mode` Cookie。回原版恢复账号的桌面选择，账号原选移动专版时回经典。临时切换不覆盖账号设置。`?ui_mode=auto` 清除指定模式。 |
| 自动进入手机版 | `include/global.func.php` 的 `dts_is_mobile_client()` 和 `dts_resolve_ui_template()` 在请求初始化选模板。含未登录游客、Android、iOS、iPadOS、HarmonyOS 与 `Sec-CH-UA-Mobile: ?1`。iPadOS 13 以后用桌面 UA 的触屏设备可在首次访问由前端切入，`sessionStorage` 防止循环。 |
| 配色、字体和动效 | 配色与经典字体保存在当前浏览器。12 月 14 日加入的天气动效档位在两个桌面界面共用。账号头像、纸娃娃另按账号保存。 |

## NOUVEAU 从首次加载到连续操作

**5 月 26 日 00:28 和 00:42。** 新样式缺少 `opening.htm` 使用的旧分镜规则，开场可能每次指令都重新出现。先在 `templates/nouveau/` 补 `.shootings` 分页隐藏、可见按钮与弹窗样式，并在 `game.htm` 恢复 `#main`。旧 AJAX 会整体替换这块内容，首次加载注册的拖动和最小化事件会随旧窗口一起消失。第二次改动在本模板包装 `showData()`，每次更新重新绑定状态、纸娃娃、背包和战斗窗口、面板及图片回退。单独返回的战斗模板也能作为窗口出现。

地点恢复 `#pls` 锚点，所有可见地点名同步更新，背景切换指向桌面背景层。日志为空时不再显示占位，窗口大小可调，本机保存尺寸。两次修复均限定在 NOUVEAU，记录未附实机验收结果。

**11 月 5 日，Dark Aero / Frutiger Ego。** 首页移除最小化和底栏隐藏，改为固定双栏。对齐经典的状态、计时、禁区、激活／生存／死亡人数、登录与进退、站长留言及房间列表。游戏页仍保留拖动、缩放、最小化，重置窗口会立即清除行内坐标与最小化状态。调整默认坐标和双列装备格以减少遮挡。标题居中放大，幻想世界菜单悬浮，不撑高顶栏。配色面板提供 6 套预设及主色、副光晕、面板底色自定。

- 旧 `slidingpanel.htm` 曾在 `5b391af` 加入、`d6cd4c9` 删除，覆盖文件的站点或编译缓存可能残留无样式的 SYSTEM PANEL。新同名模板明确覆盖，使用经典的任务、充能 1～4、种火管理、电梯及闪光同伴功能，右侧从 −520 px 收放至 0。
- 地图由静态名单改为按钮，`NouveauPanels.moveTo(plsId)` 发移动指令。此版已有读取 `window.shwData` 同步位置与区域标记的前端逻辑，实际指令回传缺口在 12 月 15 日补齐。
- 人物页补六系熟练度、技能点、伤口包扎 `infh/infb/infa/inff`、16 号社团异常状态处理、装备与背包词条、副武器悬停提示。补全 `tooltip`、`tooltip2`、稀有度、特效与缺失语言键。
- 去掉 CSS 注释里的模板自包含标记，避免编译后递归引入自身而报 503。修复 `eval` 内花括号截断、坐标方括号被模板正则吞掉的问题。BGM 由 `sp_terminal` 承载，去掉不存在的独立模板引用。

当次对 `user.php`、语言文件、14 份真实编译模板和 5 个脚本做语法检查。没有连库验证连续操作或拖窗手感。

## 经典字体和配色

**11 月 6 日 15:08、15:20。** 初版页脚放可展开的「经典界面 · 字体与配色」，随后移到分隔线下方右侧、版本信息上方，改用紧凑按钮。原生 `details` 支持鼠标和 Enter／Space，通常向上展开，短页空间不足时向下展开并限制高度。12 月 14 日入口改名「字体、配色与动效」。

- 原版 Fusion Pixel、HZK Pixel 12px 和微软雅黑可选。HZK 用 12 px 适配正文、彩色物品和提示框，标题保留特殊字号。缺少微软雅黑时用系统无衬线。只提取提供字体包中的 12 px WOFF2。[原版权说明](../../templates/default/assets/fonts/HZK-README.md) 未给出开放许可，保留其字模来源与版权风险说明。
- 原电波、深海蓝、夜松绿、琥珀棕、雾紫、石墨灰共六套。可改页面背景、面板底色、正文、强调色、链接色。场景图随背景色调和，物品、伤害和禁区保留语义色。表头用面板色与强调色混合的深色，使灰色熟练度仍可读。
- `templates/default/assets/classic.js` 与 `classic.css` 由本皮肤页头和页脚引入，校验本机设置并写根元素属性与 CSS 变量，AJAX 换入的内容直接继承。设置区拦截 `keyup` 冒泡，避免触发局内快捷键。补齐原为空的 `default/css.htm`，关闭 CSS 缓存时仍有基础样式。

PHP 7.4.33 检查 15 个临时编译产物。Edge 157／Playwright 测字体加载、六套预设、重置、损坏数据和禁用存储回退、窄屏、键盘与短页定位。实际 `postCmd` 和 XHR 序列化确认设置不进入指令，`showData` 用模拟响应验证物品和地点样式。NOUVEAU 对照页未加载经典资源。

## 账户头像与纸娃娃

**10 月 27 日头像列表。** FCG、ELEVATOR 等有 `avatar_config` 却没启用玩家专属头像时，`get_iconlist()` 曾获得 −1 上限，列表为空。`get_ruleset_avatar_limits()` 在未启用或仅有 NPC 专属头像时返回 `false`，回退站点范围。测试站为 0～20，保留当前预选。ACBRA 2009 等有玩家头像的模式沿用专属范围。PHP 和 Edge 覆盖男女、普通房、FCG、ELEVATOR、ANOTHER、RAID 与旧模式，在两套编译模板验证 21 项、预览、提交参数和模拟保存后预选。

**11 月 6 日 01:07 纸娃娃。** 发型、上身、下身、饰品各 16 款，每件 8 种预设色，主色可自选。下身连鞋袜。眼镜、帽子与头饰、颈、背、腰、下身六处各限一件饰品。帽子挡上部头发，长发与背包按固定图层叠放。仅一副底模、一种站姿，无身高调整与多区域独立染色。

首次实际改变默认形象免费，此后按本次变化每件 **20 切糕**。同部件同时换款和换色算一次，同位置更换或摘下饰品算一次。原样保存、仅切换经典显示均免费且不消耗首次机会。改回默认不恢复免费资格。生效范围为自己正在玩的角色，独立于局内装备，不替换 NPC、对手和历史赢家。

NOUVEAU 显示 200 px 高全彩形象。经典默认人形线框，可勾选纸娃娃，左半黄色表示体力，右半红色表示生命，由脚底向上填充，耗尽部分变暗，伤口沿用包扎指令。`include/paperdoll.js` 和 `paperdoll.css` 负责分层、保留明暗的换色与 `showData` 重绘。赢家详情复用人物模板，仅 `CURSCRIPT=game` 使用当前账号装扮。

**保存与重试。** `include/paperdoll.func.php` 和 `user.php` 按 `gamedata/paperdoll/catalog.json` 验部件与颜色。`users.paperdoll` 为可空 TEXT，保存形象、显示偏好、免费标记和计数，防止形象从 A 改 B 再改 A 后旧页面仍能提交。现有站首次进入账号编辑时在 `process.lock` 内二次检查并补列，需 ALTER 权限。失败只关闭编辑器。新安装 SQL 含此列，局内只读。服务端检查 CSRF、旧状态和余额，扣款和形象一次条件更新。普通资料保存不再回写旧 `credits/credits2`，以免覆盖并发扣费。

**制作与原始条目。** `img/paperdoll/` 下 1 张底模和 64 张透明图均为 110×160。用 image_gen 生成正面正交、四头身成人、中立站姿的像素底模与四张 4×4 图集，深色阶梯描边，透明背景，不带文字和投影。头发和衣物用灰度供染色，可替换衣层不画皮肤。切图后对齐头、腰和袖口再缩放。RJ01006818 仅作部件分类和轮廓参考。造型参考还包括 GA 的林苍月、林仙凤、林天星，善德恶德与动物团的 Blasty、Holly、Albert，EA-772 与默晚、掣之断章组。部件使用通用名。以下保留原图集顺序，供重制时核对。

| 图集 | 每组四项，依次排列 |
| --- | --- |
| 发型 | short tousled / neat side part / blunt fringe bob / asymmetric swept fringe · short spikes / slicked back / curtain part / rounded bob · straight shoulder length / wavy shoulder length / high ponytail / twin low ponytails · twin buns / side braid / long straight / swept undercut |
| 上身 | collared shirt / ribbon school jacket / sailor blouse / business blazer · shirt waistcoat / padded vest / tracksuit / hoodie over turtleneck · open hooded windbreaker / biker jacket / fitted athletic hoodie / utility jacket · turtleneck sweater / bomber jacket / asymmetric high collar jacket / crewneck sweatshirt |
| 下身 | straight trousers / cargo pants / slim jeans / wide legs · joggers / checked turn-up cuffs / casual shorts / utility shorts · calf-length pants / pleated mini skirt / knee-length straight skirt / A-line skirt · tiered ruffles / patch-pocket long skirt / star-patterned skirt / side-slit overskirt trousers |
| 饰品 | round eyeglasses / narrow sunglasses / tactical visor / baseball cap · beanie / compact witch hat / hair ribbon / forehead goggles · scarf / choker / ribbon tie / daily backpack · tool backpack / hip satchel / talisman belt / knee pad |

`paperdoll_test.php` 在 PHP 7.4.33 通过 41 项，含重试、旧页面、并发余额、首次资格、非法输入、部件和图像。浏览器实测真实模板与素材、模拟保存、失败恢复、窄屏重绘和包扎，目视 16 套覆盖全部部件。本站 MySQL 认证错误 1045，未在该库执行建列或写入。

## 帮助与多模式图鉴

**11 月 18 日。** `help.php`、`itemhelp.php` 和 `templates/default/` 下的帮助页面从 TORONTO～YELLOWKNIFE 时期资料更新到当时大房间的四条路线。伪·解禁、真·解禁「冰炎合璧」、伪·解离「沙盘一梦」、真·解离「真实解离」及轮椅辅助分流说明入口、关键物品与枢纽 NPC。隐藏合成、解谜答案、湾城投影敌人面板和后台设定不公开。

- 机制说明含体力灼烧、50 体力包扎、10 人队、3 格视野记忆、安全箱与副面板、标准／灵子／模式 EX 视界、恶性受伤和九种诅咒。社团写到崩坏心核、神骰叛军、可怜猫。另含 16 棵天赋树与六种族、歌簿与阳光圣域、周期任务、光玉雨、头衔、轮椅、饼来、种火商店、激活码与赐福、纸娃娃、幻影造物、万象投影和单机安装向导。
- 第 23 节按当时的六种异色房间 FCG、AN:OTHER、FLASH、ELEVATOR、莱卡的进击、RAID 暴走笼中鸟，以及五种时光重现 YELLOWKNIFE、ACBRA 2009、ACDTS 2011、ACDTS 298SP4、ACDTS298 ALL RANDOM 分述。原直召、初代三执行官、表侧英灵殿归入历史模式。
- 合成表和掉落表分模式缓存在 `gamedata/templates/mixhelp_*.htm`、`itemhelp_*.htm`，停止覆盖受版本控制的同名静态源模板。`get_item_npcdrop()` 按当前 `gamecfg` 读取并按模式缓存。帮助设置 `no_skill_input=1`，按开关和现有社团过滤技能，避免出现局内升级按钮。旧合成分类、属性和天气修正缺失时判空，ACBRA 2009、ACDTS 2011 两份 `mixitem_1.php` 为裸字面量 `∞`、`d` 加引号以兼容 PHP 8。
- NPC 先合并追加项再合并进化形态，保留外层属性。拆初代与朱鹮执行官，增新红杀八教头（排除白凰的符灵幻象）和代码洪流动物大排档，恢复电掣第二形态。新路线下旧英灵殿 NPC 显示「英灵殿」。修正立绘后缀替换损坏 `./`、模式 EX 标记、箭矢弹药分类，以及 NOUVEAU 的悬浮图、颜色和对话框层级。

PHP 7.4.33 检查 7 份编译模板，用桩数据库渲染两种桌面皮肤的大房间及 11 个规则集，核对两种帮助页面和缓存隔离。Q6、RAID 通过，当时 LAIKA 的 NOUVEAU `dialogue-container` 顺序断言仍失败。未做实库浏览器联调。

## 触屏界面

**11 月 19 日。** `templates/mobile/` 延续 Dark Aero 风格。悬浮导航提供快捷进场、配色和返回原版。抽屉含首页、游戏、邮件、资料、账号、地图、战况、幸存、优胜、排行、帮助、种火商店、幻想世界三入口、录像与后台。支持六套预设和自定义配色，适配邮件、成就、帮助、开场和结局等回退模板。

- 顶部常驻地点、禁区／预警／特殊区域、天气、幸存数、生命、体力、怒气、歌魂进度、包扎和技能／任务／战术终端入口。宽度不足 900 px 用底部「行动」「状态·装备」「地图」「通讯」。遭遇、尸体拾取和生命雷达在行动顶部展开。900 px 起改为双栏。
- 覆盖开局称号、姿态／策略／视界、主副切换、卸下、背包使用／合成／元素口袋／整理／丢弃。地图可点按移动，组 3 湾城投影和组 4 英灵殿按状态同步。中枢控制台、七日送行、任务副面板、对白分支和弹窗关闭适配触屏。

当次在 PHP 7.4.33 编译并严格渲染 15 份模板。Node VM 核对模式切换、配色、背包和移动。`mobile_template`、`ending_routes_ui`、`account_rewards_ui`、Q6、RAID 和纸娃娃通过。手机模板的对话容器在日志之前，NOUVEAU 当时仍有上节所述断言失败。未连实库用实体手机或平板通局。

## 大头像动画与静态回退

**12 月 5 日。** 战斗、录像回放与 NPC 图鉴按浏览器动态 WebP 支持和减少动态偏好选图。解码失败或 404 回原画。禁用脚本时战斗直接静态显示，图鉴仍能点开大图。图鉴也可悬停、键盘聚焦或触屏展开。大房间和其他房间都读取实际加载的规则集配置。轻量手机版战斗保留 72×46 横头像。

130 个路径对应 129 幅画面，`n_xilinn_a.gif` 和 `n_xilinna.gif` 共用 `n_xilinna.webp`。每幅原尺寸，50 帧，每帧 60 毫秒，循环 3 秒。58 幅为代码雨或水面倒影，保留背景，另 71 幅按角色处理眼睑、发梢、尾梢、衣摆等，徽标、旗徽、袖章与固定图案不动。旧 `n_128a.gif` 保留，动画 429,038 字节，单帧静态 `n_128a.png` 取旧 GIF 首帧，30,342 字节。

58 幅共 30,845,802 字节，71 幅共 66,385,730 字节，WebP 合计 **97,231,532 字节**。加单帧 PNG 后 97,261,874 字节。单幅动画中位 536,808，最大 2,316,996，静态回退中位 71,108，逐角色增量中位 510,173 字节。首选格式可用时每人只请求一种大图，本地循环。[制作图册](../portrait-animation-review/index.html) 约 93 MB，含原图、成片、SVG、活动范围和局部补画参考，游戏不请求该目录。

实解 6,450 帧，核尺寸、时长、透明、固定区和循环接点。103 幅首帧可见 RGBA 与原画相同，26 幅结局角色采用有损编码，平均通道误差为 2.28～5.10／255。Edge 播放三圈，本地 HTTP 冷缓存核全部动画和回退，另测损坏、404、无脚本、减少动态、局部刷新、异设备录像、同编号模式和深浅底。手机及 RAID 回归通过。未实测公网首屏和实体手机解码，未纳入 FCG 卡图。

## 地点与天气

**12 月 14 日 14:59，循环背景。** 伪解离和真解离共用湾城十景。大房间「代码洪流」与 RAID「代码源流」同空间和机位，只有大房间有动物大排档。`include/game.func.php` 的 `location_scene()` 结合路线和玩家状态区分湾城 121 与 RAID 121。首屏和 `command.php` 共用判断，`include/game20130526.js` 处理指令返回。

经典先显示静帧，停留半秒后加载静音短片。原地操作不重播，湾城内往返复用，离开释放。切后台暂停，减少动态、下载失败或无法播放时保留静帧。NOUVEAU 和手机版地图栏只用静帧。`img/location/bay/`、`img/location/source/` 共 12 对 Blender 预渲染 JPG 与 MP4，14,985,347 字节。每段 1280×720，24 帧／秒，8 秒。已比对工程第 1 和第 193 帧物体变换及形态键。

**12 月 14 日 15:22，天气。** 经典底部和 NOUVEAU 顶部分别有动效入口，标准、轻微、关闭三档，默认标准。共用 `weather_effects.htm` 和 `include/weather.js` 展现 19 种天气。晴天保留原背景，其他效果在面板后，NOUVEAU 地区小图也显示。画布不接收点击与触摸，雾不模糊文字，雷光局限天空。后台暂停，减少动态时只画静帧。手机界面未加入此效果。

`command.php` 随原指令回传天气编号与名称，切换渐变 1 秒，同天气不重播。其他人改变天气后，随下次返回天气的指令或整页刷新同步，无额外轮询。更新时需同步静态资源、脚本、样式及模板，按站点设置刷新编译缓存。

两次用 PHP 7.4.33 开短标签及 Node 26.5.0，运行结局 UI、手机、地点背景、轮椅交互。地点另测路线隔离、RAID 和 FLASH。脚本通过，有既有重复常量与缺键提示。真实编译模板配样例玩家和模拟指令在本地浏览器检查全部短片、快速移动、折返、19 种天气、连续搜索、拖窗、战斗、快捷键、设置重载、禁用存储与减少动态。未连实库，未做多人、流量和并发实测。

## 模板缓存故障与后续补正

**10 月 27 日 07:11，基于 `cbf6a29`。** 清理目录后 `gamedata/templates/` 不可用，旧编译器写入失败会经 `gexit` 反复编译错误页，表现为请求挂起、内存增长。`include/template.func.php` 的 `parse_template()` 缺目录时仅补这一层，请求权限 0755，受进程 umask 影响。清状态缓存后复查，接受其他请求已建成功的情况。保留现有权限、替换规则和加锁写入流程。`stream_get_contents` 只把 `false` 视为读取失败，空模板也可编译。

编译器内打不开源模板、加载语言包或打开缓存失败，`dts_template_error` 写一条带 `[PHPDTS template]` 的错误日志，丢弃未发送缓冲，能改响应头时发 HTTP 500 与固定纯文本并退出。父目录不可写、路径被文件占用时仍会失败。`tplrefresh=1` 缺缓存会进入编译器，`tplrefresh=0` 保留旧行为。`template()` 在进入编译器前处理缺源文件的逻辑不变。

PHP 7.4.33 隔离目录实测首页及页脚自动重建、旧 0700 目录与无关文件保留、输出与旧编译器一致、空 CSS、文件占目录、目录占文件、缺源与语言包，故障时没有递归渲染错误页。此记录没有线上部署结论。

**[12 月 15 日后续](../20261215-033851-player-fixes-and-legacy-hall.txt)**　NOUVEAU 在通用对话容器后补入 `opening` 开场模板。模式专属分镜也由这个对话框显示，确认进入才保存已读状态。指令后同步禁区、预警和存活人数，覆盖拾取和战斗。组 4 的地点 134 新增[英灵殿背景](../../img/location/134.jpg)（1672×941）。经典界面铺满静帧，手机和 NOUVEAU 使用地图栏。地点 34 与原视频保留。

**来源**　归并原 `doc/` 根目录 2026 年 5 月 26 日两份 NOUVEAU、10 月 27 日两份模板与头像、11 月 5～19 日六份界面和帮助、12 月 5、14 日三份头像与场景记录。末段仅对照 12 月 15 日玩家修复记录，未并入其余玩法改动。
