# 早期记录和专题分析

[文档首页](../README.md)收录后续玩法与界面更新。这里保留旧故障的原因、方案的先后变化，以及内容独立的原稿。旧资料中的函数、表结构和结论只对应当时版本。

## 连续修复记录

| 主题 | 从这里查 |
| --- | --- |
| [房间与界面](rooms-and-ui.md) | 建房权限、初始化、资源回退、ALL RANDOM、头像、模板和背景 |
| [物品与钓鱼](items-and-fishing.md) | 物品参数、无限耐久、骰子、拆分漏项、二级菜单和早期钓鱼 |
| [社团与战斗](combat-and-clubs.md) | 枫火歌者、随从、战斗特殊判定、NPC 技能和日志 |
| [账号与数据库](storage.md) | 主从同步、反向迁移、账号绑定、管理页和结构检查 |

## 保留的原稿

- [事件机制基础逻辑](20240712_revevent_implementation.txt) · [战斗流程分析](20250412_185958_revcombat_analysis.txt) · [对话选择系统](20250419_dialogue_choice_system.txt)
- [PR 227 评审修复](20260223-105500-pr227-review-fixes.txt) · [对话、鏖战和 NPC 追加复查](20260603-234704-dialogue-dfight-review.txt)
- [PHP 8.5 早期评估](20260615-104408-php85-upgrade-analysis.txt) · [后续兼容性审计](../20261122-031838-php74-php86-compatibility-audit.md) · [中英双语化评估](20260615-105753-i18n-analysis.txt)
- [历史调试资料](debug_archive/README.md)只供回看当时环境，部分脚本会改动数据或缓存。当前回归入口见[开发指引](../../AGENTS.md)。

## 旧日期怎么读

NOUVEAU DAY 1 对应 2025-04-08，即最初的钓鱼记录。日期与该日相差的天数加一就是 DAY 编号。2025 年 6 月整理旧档时曾批量订正文件名，正文、DAY 标记和文件日期偶有出入。要看原始措辞、旧路径或排错过程，可查[旧文件名索引](../archive/records.md)。
