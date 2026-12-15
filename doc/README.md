# PHPDTS 文档

[改造说明书](modding_260707/README.md)介绍项目入口与常见改法。[BUFFALO 公告草稿](buffalo/BUFFALO.md)面向玩家，内容截至 2026 年 12 月 10 日。查某项功能后来改过什么，按下表进入对应主题。

## 上线前的工作

| 需要查什么 | 从这里读 |
| --- | --- |
| 本轮已经改了什么 | [首轮修复与英灵殿背景](20261215-033851-player-fixes-and-legacy-hall.txt)覆盖 01～05、07、14、18。[交互修复与 NOUVEAU 地图重绘](20261215-043745-player-gaps-followup.txt)覆盖 06、08～11、13～17、19、20、23，其中 14 复测，23 只禁用普通账号的 LULUXIA 选项。 |
| 还有哪些问题 | [玩法、呈现与交互审计](20261215-player-gaps.md)保留修复前的复现步骤。尚未处理 12 的成就上限、21 的 RAID 帮助和 22 的钓鱼引导。 |
| 旧 TODO 和头衔 | [旧 TODO 复核](20261212-legacy-todo-audit.md) · [头衔奖励逐项盘点](20261212-title-rewards-audit.md)。盘点中的 71 项已有[实装记录](changes/clubs-rewards.md#titles)。 |
| 哪些文件需要复核 | [孤儿文件审计](20261215-orphan-audit.md) · [原始清单](20261215-orphan-files.csv)。清单记录的是整理前的基线，引用路径可用[旧文件名索引](archive/records.md)回查。 |
| 环境与未定方案 | [PHP 7.4 与 8.6 兼容性审计](20261122-031838-php74-php86-compatibility-audit.md) · [自定义房间讨论稿](design/20261106-195118-custom-room-design.md) |

## 2026 年更新与修复

| 主题 | 内容 |
| --- | --- |
| [任务、四条结局与天赋种族](changes/quests-endings.md) | 普通任务、教头、七日送行、结算、天赋、AI 机体和联调结果 |
| [社团、头衔与账号奖励](changes/clubs-rewards.md) | 社团 22～25、轮椅、套装技能、激活码、头衔、成就卡册与每日 Bingo |
| [探索、物品和钓鱼](changes/field.md) | 投射平台、占卜、道具拆分、高级小兵、静养和鱼篓、公测前修复 |
| [规则集与异色模式](changes/rulesets.md) | YELLOWKNIFE、莱卡、暴走笼中鸟、AN:OTHER、电梯、闪回、重构湾城 |
| [种火集换牌 FCG](changes/fcg.md) | 五卷卡池、构筑、对战、轮抽远征、商店和牌桌 |
| [歌唱与幻想世界](changes/songs-creation.md) | 歌曲、歌簿、隐藏演出、歌词纸条、幻影造物和万象投影 |
| [三套界面与美术](changes/interface.md) | 经典、NOUVEAU、手机、纸娃娃、大头像、地图背景与天气 |

汇总保留了各版的调整顺序与验证范围。旧记录里的数值可能已被后续版本覆盖。需要判断当前行为时，请核对代码和房间配置。

## 设计、资源与历史

- [已使用的设计与交接稿](archive/design/README.md)按项目配对原案与实装记录。旧版公告另见 [BUFFALO Pre7](archive/20261101-buffalo-pre7-update-announcement.txt)。
- [FCG 美术任务](fcg/)和[头像动画审阅页](portrait-animation-review/index.html)保留原目录，生成脚本、遮罩和分层母版仍依赖其相对位置。
- [早期更新与专题分析](etc/README.md) · [2025 年 6 月技术文档](nouveau_250609/文档索引.md) · [按旧文件名回查原文](archive/records.md)。
- 单次玩法改动仍按[开发指引](../AGENTS.md)在本目录留下带时间戳的记录。同一主题后续整合时，把仍然有效的规则和已被替代的方案分开写。
