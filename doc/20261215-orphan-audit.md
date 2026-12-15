# PHPDTS 孤儿文件审计

2026-12-15 · `nouveau` · `f039b35` · [逐文件清单（CSV）](20261215-orphan-files.csv) · [玩家体验审计](20261215-player-gaps.md)

**当前仓库有 223 个文件未发现有效运行引用，合计 3,945,356 字节，约 3.76 MiB。** 在临时副本一起去掉这批文件后，所选回归没有新增失败。另有 102 个文件仍有组内引用、动态入口、历史数据或手工使用的可能，单列复核，建议保留。

CSV 每行一个实际路径。只看可清理候选时筛选 **A01–A14**。其中 **218 个**连其他跟踪文本中的完整路径也没有命中。另 5 个有文字提及，分别是旧文档里的 `include/game.js`、`include/gameencrypt.php`、`include/weibolog.func.php`、`gamedata/resources_1.php`，以及 `login.php:49` 已注释的 `gamedata/resources.php`。如连这些提及也要排除，再筛末列「未见」。末列只记录完整相对路径的字面命中，不能单独用来判定能否删除。

范围限于这一提交的 3,564 个跟踪文件。没有查正式服访问日志、数据库里保存的旧路径、站外直链或运维脚本。**本次未删除任何仓库文件。正式服按文件覆盖时，服务器上已有的旧文件会继续留在原处。** 此处不安排线上删除，也未编制覆盖表。

## A　未发现运行引用

以下两个模式组只为缩短表格。四套怀旧模式指 `ACBRA_2009`、`ACDTS_2011`、`ACDTS_298SP4`、`ACDTS_298SP4_AR`。三套含独立缓存的模式指 `LAIKAADVENT`、`RAIDCAGEDBIRD`、`YELLOWKNIFE`。路径以 CSV 为准，不按目录通删。

| 组 | 数量 | 文件范围 | 核对依据 |
|---|---:|---|---|
| A01 | 1 | `gamedata/.systemmsg.htm.swp` | 编辑器交换文件。保留公告正文 `systemmsg.htm`。 |
| A02 | 4 | 公共及上述三套模式的 `cache/achievement_1.bak.php` | `include/resources.func.php:122–133` 按配置名和版本取成就表，卡册另读公共正式表。 |
| A03 | 21 | `templates/default/backup_old_ach/` 下 20 个模板及 `achievement_3.htm2` | `include/global.func.php:90–117` 以模板名加 `.htm`，未找到带备份子目录的调用。 |
| A04 | 22 | `img/ach/backup/` 内旧图 | `include/game/achievement_album.func.php:36–45` 在 `img/ach/` 直接按编号、阶段和分类选图。旧模板也指向上级目录。 |
| A05 | 71 | `map/00.gif` 至 `49.gif`、`99.gif`、旧地形及警示图、`998.txt` | `map.php:25,46` 和 `include/game.func.php:275,291` 只取 `neomap.jpg` 与 `blank.gif`。另保留目录入口 `index.htm`。 |
| A06 | 5 | `include/` 下的 `game.js`、`gameencrypt.php`、`weibolog.func.php`、`game/revclubskills.inc.php`、`admin/validlimitmng.php` | 三套 `header.htm` 引入 `game20130526.js`。两组旧函数未发现外部调用，死亡页读的是变量。技能文件只有访问保护。后台白名单见 `admin.php:10–29`。 |
| A07 | 8 | `gamedata/` 根目录的 `resources.php` 及 `mapitem`、`mixitem`、`overlay`、`resources`、`shopitem`、`synitem`、`wepchange` 七份 `_1.php` | `include/global.func.php:217–246` 只在模式与公共 `cache/` 解析这些配置。后台 `include/admin/resourcemng.php:178–193` 也选缓存目录。保留根目录任务文件。 |
| A08 | 3 | 公共 `gamedata/cache/style_2.css`、`style_20130726.css`、`style_20190718.css` | 经典页的缓存与内联样式入口都选用 `style_20240120.css`。 |
| A09 | 8 | 四套怀旧模式各自的 `cache/style_1.css` 和 `include/game/event.func.php` | 三套页面均未加载该模式样式。实际调用覆盖加载器后再加载搜索事件，四次均解析到公共 `include/game/event.func.php`。 |
| A10 | 21 | 上述三套独立缓存各 7 份 CSS | 经典样式和站内信样式指向公共目录，另外两套界面从各自模板目录取样式。模式内 CSS 引用的 `typed.scss` 另列 B02。 |
| A11 | 9 | 上述三套独立缓存各自的 `club22cfg.php`、`fishing.php`、`itmpara_tooltip.php` | `include/game/` 下 `club22.func.php:5`、`fishing.func.php:20`、`itmpara_tooltip.func.php:43` 及 `include/global.func.php:736` 均直接指定公共目录。 |
| A12 | 31 | `BRLOGO.jpg`、旧横幅、状态小图、剧情散图等 | 核对了页面、CSS、脚本和资源配置。例如旧结局页使用 `miracle_campfire.jpg`，本组为另一文件 `MiracleCampfire.jpg`。伤口显示取 `hurt.gif`。具体文件逐行列在 CSV。 |
| A13 | 3 | `img/Xmas/` 的两份文件及 `img/assets/font/fusion-pixel-12px-monospaced-zh_hans.woff2` | 未找到节日样式入口。该 CSS 的相对路径指向公共 `img/STAR.gif`。字号相同的 proportional 版字体仍在使用。 |
| A14 | 16 | `ACBRA_2009/img/` 下 12 张 `i_*.gif` 及 `br.gif`、`gpO3.gif`、`misaki.gif`、`n_1_.gif` | 对照 `gamedata/ruleset/ruleset_config.php:215–244,676–711` 实际枚举了 106 个头像映射，全部存在，均未选中这 16 张。 |

## B　以下 102 个保留复核

| 组 | 数量 | 仍需保留的理由 |
|---|---:|---|
| B01 | 5 | 旧后台 `gamemng.php` 仍调用 `infomng`、`mapitemmng`、`sttimemng`、`wthmng`。现行 `admin.php:42–52` 无这组入口。名称相近的 `gameinfomng` 有入口。 |
| B02 | 3 | 模式内 `typed.scss` 仍被同目录旧 CSS 导入。公共同名文件由现行经典样式导入，必须保留。 |
| B03 | 47 | 46 个数字成就模板及 `achievement_temp.htm`。旧函数 `init_achtabledata()` 仍能拼名，未见现行调用。卡册由 `user_profile.php:63–66` 和 `templates/default/user_profile.htm` 输出，仍使用 `achievement_symbols.htm`。 |
| B04 | 11 | `bra`、`end`、`fireseedpage`、`headlink`、`itemhelp`、`mixhelp`、`report`、`user_profile_basicdata`、`usercrdtsdata`、`lastnews`、`newsinfo` 未找到当前页面入口。现在 `end.php:62` 取 `ending`，`itemhelp.php:106` 取 `itemhelpmain`，合成帮助在 `help.php:41,269–271` 按模式生成。 |
| B05 | 5 | `itemoff`、`sp_inf`、`sp_pose`、`sp_pswd`、`sp_tac`。当前按钮直接提交参数，但 `command.php:1244–1245` 仍会检查同名模板。B03–B05 都要考虑旧客户端。 |
| B06 | 4 | 公共和三套模式的 `queue_vnmixitem_1.php`。现行投稿走 `include/vnworld/vnmix.func.php` 的数据库队列。历史投稿内容需确认是否归档。 |
| B07 | 1 | `include/game/item.func.old` 已无加载，`include/game/fortune.func.php:511` 的占卜台词仍点名该文件。 |
| B08 | 2 | 公共 `img/STAR.gif` 与 2009 的 `bru.gif` 在旧样式里仍有同名引用，复核时要区分 CSS 相对路径。 |
| B09 | 9 | `n_104old.gif` 及 `avatar_kh/` 的部分旧图。头像可来自已保存的路径，仓库不能排除旧角色或回放引用。 |
| B10 | 4 | 四套怀旧模式目录里的 `valid.php` 均为旧入口，可能被外链访问。它们调用 `notice.htm`，因此该模板也保留。 |
| B11 | 11 | 旧 SQL 快照、分表脚本。部分仍被 B01 读到，另有手工使用可能。安装读取 `install/bra.sql`，日常初始化也用到 `gamedata/sql/` 下多份文件。 |

## 复核范围与结果

- 先用 `git ls-files -z` 定目录边界，检查文件名、相对路径、模板名和配置名，再核对 PHP 包含、模板回退、目录枚举、变量拼接和 CSS 相对路径。CSV 字节数取自本次工作树。独立入口、脚本、测试、设计文档、历史档案、许可证、运维配置和运行状态均有独立用途，不能只按游戏内来链判断。例外如 `install.php:1179,1278–1285` 会动态创建 `gamedata/newsinfo.php`，历史页面 `pastlogs/changelog2011.HTML:8` 仍写有公共 `style_1.css` 的链接。
- PHP 7.4.33 开短标签，假房间表设 `groomid=0`。对无模式和 12 个 RuleSet 分别解析七种配置的版本 1 与 10。182 次中 88 次选模式缓存、94 次选公共缓存，无一次选 A07。三种任务文件另测 39 次，27 次取根目录、12 次取模式目录。四套事件加载另用反射核对，AR 的 `ruleset_functions.php` 有加载。
- 保留了按编号和后缀选择的立绘、表情、成就图、地点背景、技能模板，以及仍有调用的旧战斗模块。470 张 FCG 卡图在 `gamedata/ruleset/FCG/cards.php` 均有路径。五组专用头像配置合计 356 次路径解析，文件均存在。页面预览取错目录的问题列在[体验审计](20261215-player-gaps.md)。
- 临时建立两份回归用副本，包含相同的代码、模板和所需资源，隔离站点配置、运行数据及无关大图。第一份含 A 组全部 223 个文件，第二份不含这 223 个。两边均通过成就卡册、每日盘、每日动作、社团 24、钓鱼、移动模板、结局 UI、结局隔离、任务 Q6、RAID、LAIKA 和地点背景／天气共 12 组。JavaScript 使用 Node 26.5.0。
- 两边的 `club22_test.php`、`club25_command_test.php`、`set_command_test.php` 均在 `command.php:1283` 中断。三个脚本分别在第 42、33、28 行生成空的 `include/game.func.php`。仅在临时副本把现有 `location_scene()` 放进测试桩后，两边三组分别通过 26、6、12 项。**原仓库这三组仍会中断。**
- 两边都有相同类型的 PHP Notice，包括结局隔离的重复常量、钓鱼与 RAID 的缺失键、LAIKA 的引用传参、社团 22 测试桩中的未定义变量。通过按脚本退出状态判定。对照只验证所测路径，不覆盖真实多人整局和服务器外部调用。
