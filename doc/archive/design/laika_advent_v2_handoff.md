# LAIKAADVENT（莱卡的进击）2.0 机制扩展、数值校准与跨局成就头衔 HANDOFF

更新：2026-12-08。适用：常磐版 PHPDTS（当前基线分支：`nouveau`）。  
定位：`LAIKAADVENT` 模式第二版迭代规格（对齐 `YELLOWKNIFE` 数值基线，大幅扩展悖论祝福、重构星辰之代价三选一与积分计税、加入齿轮退火 Checkpoint 与组队修正、补充传统界面状态条及 5 项专属成就与跨模式头衔）。本阶段仅交付设计规格清单 `doc/archive/design/laika_advent_v2_handoff.md`，不直接修改运行代码。

---

## 1. 基线、范围与核心原则

### 1.1 玩家体验闭环与架构边界
- **数值与规则基线**：严格基于 **`YELLOWKNIFE`** 资源与数值（`$ending_routes_v2 = 0`，旧版三解禁路线 + 旧版英灵殿幻境解离路线；无四路线新结局、无账户天赋树与六种族加成）。
- **最小改动原则（无新表、无新增数据库列）**：
  - 局内模式状态继续全部保存在玩家 `clbpara['laika']` 中；跨模式头衔的局内临时状态保存在 `clbpara['laika_tl']` 中。
  - 专属成就（`665`–`669`）与头衔（`9381`–`9385`）全部复用 `{$gtablepre}users` 既有 `achrev`、`nicksrev`、`credits`、`credits2` 字段，与 `FLASH`（`658`–`660` / `9341`–`9344`）、`BUILD`（`661`–`664` / `9361`–`9364`）完全同构。
  - **零新增公共战斗钩子**：扩展后的 16 种悖论祝福全部复用引擎已有规则集钩子（`ruleset_attribute_value_hook`、`ruleset_attack_damage_hook`、`ruleset_force_player_initiative_hook`、`ruleset_damage_immunity_hook`、`ruleset_move_search_success_hook`、`ruleset_battle_finish_hook`、`ruleset_player_kill_hook`）及 `LAIKAADVENT` 现有的 `ruleset_command_prepare_hook` / `ruleset_command_end_hook` 前后快照差值实现。
  - **沿用传统大房间界面**：不新建独立前端页面，仅在传统角色面板顶部新增一行与 `club23_status.htm` 同构的紧凑状态条 `{template laika_status}`。

### 1.2 `YELLOWKNIFE` 缓存微差对齐
实测对比 `gamedata/ruleset/YELLOWKNIFE/cache/` 与 `gamedata/ruleset/LAIKAADVENT/cache/`，仅相差 23 号社团「崩坏心核（无主的补缀匣）」合入时的 5 处几行配置。实装时顺手从 `YELLOWKNIFE/cache/` 同步以下 5 个文件的 `club 23` 相关行，使 `LAIKAADVENT` 与 `help.htm` 所载 `YELLOWKNIFE` 基线（至 23 号社团）完全一致：
- `gamedata/ruleset/LAIKAADVENT/cache/clubskills_1.php`（补 `require config('club23skills',1);`）
- `gamedata/ruleset/LAIKAADVENT/cache/itmlist_1.php`（补 `无主的补缀匣`、`剥落的记忆`）
- `gamedata/ruleset/LAIKAADVENT/cache/resources_1.php`（补 `$clubinfo[23]` 与 `$iteminfo['WFq']`）
- `gamedata/ruleset/LAIKAADVENT/cache/shopitem_1.php`（补 18 类商店 `无主的补缀匣`）
- `gamedata/ruleset/LAIKAADVENT/cache/tooltip_1.php`（补上述两物与 `WFq` 悬浮说明）

### 1.3 虚构层与文案铁则
- **角色定位**：莱卡仅保留早期衍生角色的外壳（银亚麻长发、宽大白色圆帽、内衬冰冷星空的白披风与暗色蝠翼扣、毫无情绪波动的冰蓝眼瞳，以及唯一残留的少女口癖 `“哇呼～”`），内核已完全替换为**「一切前进都必须支付牺牲」这一宇宙公理的具象化**。
- **文案红线**：CRA（税务局）仅为机制层结构设计梗；**游戏内一切对话、日志、成就与头衔描述严禁出现“税务局、报税、纳税人、印花税、审计、清缴”等现代行政戏谑词汇**。所有文本统一使用 **“前进、增量、计价、天平、等价牺牲、公理、星轨、归零、封存”** 的冷冽神性措辞，与毫无感情起伏的棒读 `“哇呼～”` 形成反差。

---

## 2. 模块一：【星辰之代价（Astra Pretium）】重构规格

涉及文件：`gamedata/ruleset/LAIKAADVENT/laika_1.php`、`gamedata/ruleset/LAIKAADVENT/include/ruleset.func.php`。

### 2.1 怪物积分制计价（替代原“排除杂兵后固定杀 5 只”）
- **现状问题**：原 `excluded_npc_types = Array(90, 91, 92)` 排除小兵与种火后，`YELLOWKNIFE` 初始全图野生可计税 NPC 仅 14 只，常规刷兵局前半程几乎不触发；而 `type 93`（自律 AI 小兵）未排除又导致召唤流刷屏触发。
- **改法**：将 `$state['npc_tax_count']` 升级为积分制（键名可保留 `npc_tax_points` 并兼容旧存档 `npc_tax_count * 3`），每满 **`point_threshold = 15` 分** 触发 1 次 `ordinary`（`10%` 档）计价；触发时扣除 `15` 分保留余数，拒绝支付时恢复触发前积分并复活该 NPC。
- **NPC 类型积分表（`npc_type_points`）**：
  - **`0` 分（不计分）**：`type 91`、带 `!empty($pd['clbpara']['quest_id'])` 的任务怪、满足 `laika_npc_has_external_death_side_effects($pd)` 的特殊个体；
  - **`1` 分（基础生态）**：`type 90`（各路党派小兵）、`type 92`（种火）、`type 93`（自律 AI 小兵）；
  - **`3` 分（常规精英）**：`type 2`（全息幻象）、`type 5`（杏仁豆腐）、`type 11`（真职人）、`type 14`（数据碎片二形态）、`type 20`（英雄）、`type 25`（佣兵）；
  - **`5` 分（高阶强敌，默认兜底值）**：其余所有 NPC `type`（如 `1` 红暮、`6` 黑幕、`7` 幻影执行官、`9` 假蓝凝、`12` Dark Force、`13` 循环使者、`15` 抹杀使徒、`19` 参战者红蓝、`21` 武神、`22` 天神、`24` 巫师、`26` 歌神、`88`、`89` 残像回声）。

### 2.2 消除“击杀+拾取”双重计价与旧解离连环扒衣
1. **合并重要进度计价节点**：
   - 在 `ruleset_player_kill_hook`（`ruleset.func.php:441`）中，**取消 `important_npc` 独立即时征税分支**；携带关键道具的 NPC 死亡时统一按 `2.1` 计入击杀积分池（满 15 分才按普通 NPC 计价）。
   - **所有关键道具统一只在真正进入玩家背包（`itm1`–`itm6`）时触发 1 次 `important`（`15%` 档）计价**（拒付则直接从背包抹除本次入包的该关键道具）。这样既消除了“杀执行官收一次税、捡 ID 卡再收一次税”的双重惩罚，也避免了频繁复活带灵魂绑定装备的重要 BOSS。
2. **调整 `important_items` 与 `protected_items`**：
   - `protected_items` 保持原全集不变（含三块概念石，确保绝不会被抽作器物代价没收）。
   - `important_items` **补入 `'挑战者之印Ⅱ'`**；**移出 `'『T.E.R.R.A』'`、`'『A.Q.U.A』'`、`'『V.E.N.T.U.S』'`**（仅对合成/获得 `'『C.H.A.O.S』'` 与 `'『G.A.M.E.O.V.E.R』'` 计价，避免非元素大师使用 `『C.H.A.O.S』` 清空背包后连弹 3 次税强拆穿戴装备）。

### 2.3 对齐 `YELLOWKNIFE` 真实数值曲线的越档阈值（`stat_thresholds`）
校准 `laika_1.php` 中的 `stat_thresholds` 并新增防具总效监控 `armor_power`：

```php
'stat_thresholds' => Array(
    'lvl'          => Array(15, 30, 50),
    'mhp'          => Array(800, 2000, 5000),
    'msp'          => Array(600, 1200, 2500),
    'att'          => Array(250, 600, 1500),   // 裸攻（升级+强化药）
    'def'          => Array(250, 600, 1500),   // 裸防（升级+强化药）
    'mastery'      => Array(250, 600, 1500),   // 最高单系熟练度
    'weapon_power' => Array(400, 1200, 3500),  // 手持武器效果 wepe
    'armor_power'  => Array(600, 1800, 4000),  // 新增：arbe + arhe + arae + arfe 总和
    'money'        => Array(3000, 15000, 45000),
),
```

- **同属性连跨多档合并规则**：在 `laika_check_stat_thresholds()` 中，若某属性单步同时越过同一维度的多个未结算档位（典型如击杀三女主拾取 `50000`～`80000` 金钱一次跨过 `3000 / 15000 / 45000`），**仅对该维度本次越过的最高档位发起 1 次 `threshold`（`20%` 档）计价**：
  - 若玩家**支付代价**，将该维度 `<= 当前最高越过档位` 的低档一并写入 `$state['thresholds'][$key] = 1`；
  - 若玩家**拒绝支付**，数值回退至**本次越过的最低未登记档位**（如从 `1000` 捡到 `80000` 后拒付，退回 `3000`）。
- **`armor_power` 拒付回退逻辑**：若 `armor_power` 越过阈值 `T` 后拒付，按穿戴中的 `arb / arh / ara / arf` 当前效果从高到低依次削减超出部分（每件有穿戴防具最低保留 `1` 点效果），直至四件总和 `<= T`。

### 2.4 缴付方案升级为“三选一 + 拒绝支付”
- **改法**：`laika_generate_tax_demands($data, $severity)` 不再随机单抽 1 项，而是**同时生成最多 3 种不同维度的支付方案**存入 `$pending['demands']`（列表顺序固定为：数值献祭 ➔ 器物献祭 ➔ 公理契约），末尾固定追加 **`拒绝支付（抹除本次前进进度）`**：
  1. **方案一【数值献祭】**（若 `laika_get_tax_stat_candidates` 非空）：随机抽 1 项可扣减属性永久扣除 `severity_rate%`（文案：`交付数值：永久交出 X 点[属性名]`）；
  2. **方案二【器物献祭】**（若非保护物品非空）：**优先从背包 `itm1`–`itm6` 及 `wep2 / art` 中随机抽取 1 件**非 `protected_items` 物品；仅当背包与副槽无可选物时，才从穿戴中的 `wep / arb / arh / ara / arf` 抽取（文案：`交付器物：交出身上的 [物品名]`）；
  3. **方案三【公理契约】**（始终可用）：从 `blood_tithe`（流血公理：12 动每动 `-4% mhp`）、`star_tithe`（失重公理：15 动每动 `-8% msp`）、`double_tithe`（双星公理：10 动每动 `-3% mhp / -5% msp`）中随机抽 1 条（文案：`签下契约：[公理名]（N 次行动内持续流失…）`）。
- **对话分支校验**：`laika_parse_dialogue_choice` 对 `laika_tax` 允许 `0 .. count($pending['demands'])`（最后一项索引即为拒绝支付）。
- **统计与日志补全**：
  - 每次成功支付令 `$state['stats']['tax_paid']++`；每次拒绝支付（或所选方案因异常无法扣付自动转拒付）令 `$state['stats']['tax_refused']++`。
  - `laika_tick_tax_conditions()` 每步扣减 HP/SP 后，向 `$log` 输出一行汇总提示：`<span class="grey">星辰契约运转：你流失了 X 点生命 / Y 点体力。</span><br>`。

---

## 3. 模块二：【哇呼～悖论祝福（Paradoxical Blessing）】大幅扩张规格

涉及文件：`gamedata/ruleset/LAIKAADVENT/laika_1.php`、`gamedata/ruleset/LAIKAADVENT/include/ruleset.func.php`。

### 3.1 计算钩子化、正反随机拼装、限次重掷与消费放弃
1. **废除面板直接改写，改走动态钩子**：
   - 删除原 `laika_resolve_blessing` / `laika_tick_blessing` 直接增减 `$data[$field]` 的 `deltas` 逻辑。
   - 激活中的祝福存为：
     ```php
     $state['blessing'] = Array(
         'id' => $offer['id'],
         'name' => $offer['name'],
         'buff_desc' => $offer['buff_desc'],
         'debuff_id' => $offer['debuff_id'],
         'debuff_name' => $offer['debuff_name'],
         'debuff_desc' => $offer['debuff_desc'],
         'remaining' => intval($duration),
     );
     ```
   - 由此天然保证：**临时祝福绝不触发 `stat_thresholds` 越档税，也绝不放大百分比数值税基或截断玩家真实生命上限**。
2. **正面祈愿 × 随机反面池**：
   - `laika_generate_blessing_offers()` 从 16 种正面祈愿池抽取 `offer_count = 3` 项不重复正面祈愿；每项从其 `allowed_debuffs` 中随机抽取 1 项反面锁入该 `offer`（持久化于 `pending['offers']`，刷新页面不变）。
   - 选择页按钮仅显示正面：`{choice}（{buff_desc}）`；选定后 `$log` 揭晓反面并使 `$state['stats']['blessings_taken']++`。
3. **限次重掷（Reroll）与消费放弃（Skip）**：
   - `laika_init_state()` 初始化 `$state['rerolls_left'] = 2`（若玩家携带头衔技 `tl_laika_axiom` 入场，则初始化为 `3`）。
   - `$dialogue_branch['laika_blessing']` 动态结构：
     - `0 .. N-1`（通常 `0..2`）：候选祈愿；
     - 若 `$state['rerolls_left'] > 0`，追加分支 `重新观测星轨（重掷候选，本局剩余 X 次）`：点击后 `$state['rerolls_left']--`，优先从其余未展示的正面池重抽 3 项（不足时允许补齐）并重新随机时长，**不清除 `pending`、不计入有效行动、不推进齿轮**，立即重建动态对话继续选择；
     - 末尾固定追加分支 `放弃本次祈愿（消耗 60 点体力或 300 金钱）`：
       - 若 `$data['sp'] > 60`，扣除 `60` 点 `sp`，清除 `pending` 与对话，输出 `<span class="grey">你交出了一缕体力，让三道星光从身侧滑过。</span><br>`；
       - 否则若 `$data['money'] >= 300`，扣除 `300` `money`，清除 `pending` 与对话，输出 `<span class="grey">天平收下了零散的筹码，本次星轨观测作罢。</span><br>`；
       - **若两者均不足**：不清除 `pending`，保持不可跳过对话并提示 `<span class="red">你已无力支付空置星轨的代价，必须从三道星光中择一承受。</span><br>`。

### 3.2 扩展后的 16 种正面祈愿池（`blessing['pool']`）
持续时间默认 `12`–`20` 次有效行动（特殊注明者按其 `duration` 覆盖）：

| ID | 名称 | 祈愿选项词（`choice`） | 正面效果说明与钩子落点 | 允许抽选的反面池（`allowed_debuffs`） |
|---|---|---|---|---|
| `supernova` | 超新星祝福 | 让每一击都成为终结 | 造成的最终战斗伤害 **+75%**（`ruleset_attack_damage_hook`：`$pa` 持有时 `round($dmg * 1.75)`） | `armor_collapse`, `recoil_burn`, `blind_fire` |
| `roche_limit` | 洛希极限祝福 | 撕碎靠近我的一切 | 遭遇战必定己方先制（`ruleset_force_player_initiative_hook => true`），且含装备总攻击力 **+35%**（`attribute_value_hook 'att'`） | `no_escape`, `recoil_burn`, `armor_collapse` |
| `event_horizon` | 视界祝福 | 让任何冲击都无法穿透我 | 承受的一切战斗、陷阱与环境伤害降低 **55%**（`attack_damage_hook` `$pd` 侧 `×0.45` + `damage_immunity_hook` `×0.45`） | `thrust_decay`, `heavy_search`, `half_supply` |
| `pulsar` | 脉冲星祝福 | 让星光替我洞穿壁垒 | 每次攻击命中额外附加 **`lvl×22 + round(最高熟练×0.6)`（保底 60，上限 1200）** 点无视防御伤害（`attack_damage_hook` `$pa` 侧加算） | `blind_fire`, `recoil_burn`, `exposed_orbit` |
| `gravity_assist` | 引力弹弓祝福 | 借强敌的质量加速 | 对 `mhp > 自身mhp` 的目标最终伤害 **×1.9**；交战获得的经验与熟练增量翻倍（`prepare/end` 快照差值补发） | `bully_giant`, `no_escape`, `exposed_orbit` |
| `warp_drive` | 曲率航行祝福 | 让我一步跨越整片星海 | 【移动】成功后全额返还本次消耗的 SP，并额外恢复 **5% `mhp` 与 5% `msp`**（`ruleset_move_search_success_hook` `'move'`） | `heavy_search`, `half_supply`, `armor_collapse` |
| `deep_survey` | 深空巡天祝福 | 让隐匿之物尽数显现 | 每次【探索】成功有 **45%** 概率析出星尘：随机获得 `250~500` 金钱，或令当前穿戴武器/身体防具效果直接 **`+10~18`**（不占 `itm0`，零冲突） | `exposed_orbit`, `peace_pact`, `heavy_search` |
| `lagrange_point` | 拉格朗日祝福 | 给我一段绝对静默的喘息 | 免疫一切陷阱、毒补给、天气与异常移动伤害（`damage_immunity_hook => 0`）；睡眠/治疗/静养恢复量 **×2.5**；每步有效行动自动清除 1 项普通 `$inf` | `peace_pact`, `thrust_decay` |
| `zero_point` | 零点能祝福 | 让器物的磨损归于虚无 | 持续期间穿戴装备（`wep/arb/arh/ara/arf/art`）的有限耐久与电子设备（`EE/ER`）电量消耗在行动结束时自动还原（一次性消耗品/投掷爆破耗尽除外） | `half_supply`, `blind_fire`, `heavy_search` |
| `nebula_plenty` | 丰饶星云祝福 | 让星尘的馈赠向我汇聚 | 击败敌人获得的金钱增量 **×2.5**；使用磨刀石、钉、针线包及技能书（`V*`）获得的正面属性/效果增量 **+50%**（`prepare/end` 差值放大） | `wealth_reclaim`, `exposed_orbit`, `armor_collapse` |
| `nucleosynthesis` | 星核聚变祝福 | 让微弱的火光锻造锋芒 | 每次交战结束（`ruleset_battle_finish_hook`）当前武器系熟练度额外 **`+10`**；每击杀 1 只种火（`type 92`），手持武器与身体防具效果各 **`+12`** | `wealth_reclaim`, `half_supply`, `no_escape` |
| `blue_shift` | 蓝移祝福 | 让我理解所有武器的轨迹 | 交战命中率 **+25%**（`attribute_value_hook 'hit'`），且含装备总攻击力与总防御力同步 **+45%** | `heavy_search`, `half_supply`, `recoil_burn` |
| `musica_universalis` | 天球和声祝福 | 让群星共鸣我的旋律 | 使用【歌唱】（`song`）时返还 **50%** 消耗体力、歌魂（`ss`/`mss`）正面增长量 **×2**，并恢复 **12% `mhp`** | `coordinate_broadcast`, `peace_pact`, `armor_collapse` |
| `axiom_eclipse` | 公理食相祝福 | 让我暂时隐入天平的盲区 | 固定持续 **10 次行动**：期间**冻结一切【星辰之代价】触发**（击杀积分暂停累加，关键物品入包直接免税放行，越档阈值直接免税登记为已通过！） | `thrust_decay`, `armor_collapse`, `half_supply` |
| `retrograde_cog` | 逆行摆锤祝福 | 让咬合的齿轮暂缓片刻 | 选定瞬间若【宇宙公理之齿轮】已激活，立即**回拨 `12` 格齿轮刻度**（全队同步），且持续期间齿轮每 2 次有效行动才推进 1 格；若未激活则立即获得 `800` 金钱与 `120` 经验且总攻防 **+30%** | `recoil_burn`, `half_supply`, `exposed_orbit` |
| `quantum_superposition` | 量子叠加祝福 | 把观测结果交给坍缩瞬间 | 每次攻击造成的最终战斗伤害在 **`×0.50` ～ `×2.60`** 之间随机浮动（期望 `1.55x`） | `quantum_fragile`, `blind_fire`, `no_escape` |

### 3.3 配套 12 种悖论反面池（`blessing['debuff_pool']`）

| 反面 ID | 反面名称 | 揭晓文本（`debuff_desc`）与结算规则 |
|---|---|---|
| `armor_collapse` | 质量坍缩 | 含防具在内的总防御力降低 **45%**（`attribute_value_hook 'def'` `round($val * 0.55)`） |
| `recoil_burn` | 过热轨道 | 每次攻击造成伤害后，自身承受 **7% `mhp`** 的反冲灼烧（最低保留 1 点 HP），且手持有限耐久武器额外损耗 1 点耐久 |
| `no_escape` | 引力井锁定 | 遭遇战中无法选择逃跑（`prepare_hook` 拦截战斗态 `back` 指令），且承受的最终战斗伤害 **+20%** |
| `thrust_decay` | 推力衰减 | 你造成的最终战斗伤害降低 **35%**（`attack_damage_hook` `$pa` 侧 `round($dmg * 0.65)`） |
| `blind_fire` | 星差偏移 | 交战命中率降低 **22%**（`attribute_value_hook 'hit'`，修正后最低保留 `35%`） |
| `bully_giant` | 巨星偏执 | 对 `mhp <= 自身mhp` 的目标造成的最终战斗伤害降低 **45%** |
| `heavy_search` | 高重勘探 | 每次成功执行【探索】额外流失 **25 点体力**（体力不足部分转为扣减生命，最低保留 1 点 HP） |
| `exposed_orbit` | 星图暴露 | 承受的陷阱、毒物与环境伤害提高 **80%**（`damage_immunity_hook` `round($dmg * 1.8)`），且无法触发己方强制先制 |
| `peace_pact` | 静默戒律 | 持续期间一旦主动发起战斗攻击（`combat`/`revcombat` 非逃跑指令），该祝福在战后立即破碎并流失 **50% 当前体力** |
| `half_supply` | 熵增补给 | 使用生命/体力恢复补给（`HH`/`HS`/`HB`）时，本次实际获得的 HP/SP 恢复量减半（`prepare/end` 差值折半） |
| `wealth_reclaim` | 余烬回收 | 每次交战结束额外增加 **35 点报应（`rp`）**；祝福到期瞬间，群星收回你当时现存携带金钱的 **40%**（到期前花掉可规避） |
| `quantum_fragile` | 相位不稳 / 坐标广播 | `quantum_superposition` 抽中时为承受战斗伤害在 **`×0.70` ～ `×1.90`** 随机波动；`coordinate_broadcast`（专供 `musica_universalis`）为每次歌唱或击杀后在新闻广播当前所在地点 |

---

## 4. 模块三：【宇宙公理之齿轮】预算校准、退火回拨与组队修正

涉及文件：`gamedata/ruleset/LAIKAADVENT/laika_1.php`、`gamedata/ruleset/LAIKAADVENT/include/ruleset.func.php`。

### 4.1 路线触发物补漏与预算校准
1. **触发物与基准单人预算（`cog['trigger_items']`）**：
   - `'挑战者之印'` ➔ `route: 'executor'`, `name: '幻影执行官线'`, **`budget: 100`**（原 90）
   - `'挑战者之印Ⅱ'`（**新增补漏**） ➔ `route: 'executor'`, `name: '幻影执行官线'`, **`budget: 100`**
   - `'【我想要领略真正的红杀之力】'` ➔ `route: 'redblue'`, `name: '真红蓝线'`, **`budget: 120`**（维持 120）
   - `'黑色碎片'` ➔ `route: 'darkforce'`, `name: 'Dark Force线'`, **`budget: 100`**（原 210 过高，收紧至 100）
   - `'破灭之诗'` ➔ `route: 'dissociation'`, `name: '旧解离线'`, **`budget: 150`**（原 160，配合下方 4 个退火节点总计可回拨 80 格）
2. **修复 `破灭之诗` 覆盖启动对话问题**：
   - 现状：`item.npc.php:64` 在 `ruleset_itemuse_hook` 之后执行 `$clbpara['dialogue'] = 'thiphase'`，覆盖了 `laika_cog_start`。
   - 改法：`laika_activate_cog()` 登记 `$state['cog_announce_pending'] = 1`；在 `ruleset_command_end_hook` 末尾重建动态对话时，若 `!empty($state['cog_announce_pending'])`：
     - 若当前 `$data['clbpara']['dialogue'] === 'thiphase'`，清除 `cog_announce_pending` 并在 `laika_install_dynamic_dialogue()` 中将齿轮启动宣告追加为 `$dialogues['thiphase']` 的最后一页（同时在 `$log` 输出醒目红字路线与预算提示）；
     - 否则正常打开 `laika_cog_start`。

### 4.2 里程碑退火回拨（Checkpoint Annealing）
齿轮激活期间，每达成下列路线节点，共享刻度 `progress = max(0, $progress - $rebate)`，重新按比例计算 `stage`（若阶段下降则按下降后阶段结算后续行动；每项节点 ID 记入共享 `$cog['checkpoints']` 防全队重复触发），并输出 `<span class="lime">【公理退火】路线节点已确认，宇宙公理之齿轮回拨了 X 格刻度（当前 P / B）。</span><br>`：
- **`executor`（幻影执行官线）**：每次击杀 `type == 7`（幻影执行官），回拨 **`15` 格**（同一齿轮最多触发 **3 次**，键 `exec_1..3`）。
- **`redblue`（真红蓝线）**：首次击杀 `type == 19` 的 `红暮` 或 `蓝凝` 其中任意一人时，回拨 **`25` 格**（最多 **1 次**，键 `rb_half`）。
- **`darkforce`（Dark Force 线）**：在 `ruleset_battle_finish_hook($pa, $pd)` 中检测到对手为 `type == 12` 且已进入二形态（`$pd['name'] === 'Dark Force'`）时，首次触发回拨 **`20` 格**（最多 **1 次**，键 `df_evo`）。
- **`dissociation`（旧解离线）**：齿轮激活状态下，队伍成员首次新获得（入包）`十字发卡`、`琉璃血`、`武神之魂`、`『C.H.A.O.S』` 时，每项分别回拨 **`20` 格**（共 4 个独立键 `dis_hairpin` / `dis_blood` / `dis_soul` / `dis_chaos`，总计最多回拨 80 格；提前备齐再唱诗者因无新增入包不会白嫖回拨）。

### 4.3 组队预算扩容与“单步即时扣血、不连坐补扣”
1. **组队预算温和扩容**：
   - `laika_activate_cog()` 锁定的成员数 `$team_size = min(4, max(1, count($member_pids)))`。
   - 实际预算 `$budget = intval(round($trigger['budget'] * (1 + 0.5 * ($team_size - 1))))`（单人 `1.0x`、双人 `1.5x`、三人 `2.0x`、四人及以上封顶 `2.5x`）。
2. **取消待机队友一次性补扣连坐暴毙**：
   - 在 `ruleset_command_prepare_hook`（`ruleset.func.php:583`）中：
     - 若玩家当前带有 `retrograde_cog`（逆行摆锤祝福），奇数次齿轮行动跳过 `laika_advance_cog_progress`（每 2 动推进 1 格）；
     - 共享 `progress` 推进（或不推进）后，**当前行动玩家只对当前 `$new_progress` 对应的 `stage` 执行 1 次 `laika_apply_cog_effect()`**，并将 `$state['cog']['applied_progress'] = $new_progress`、`stage` 更新为最新阶段（同步调整 `laika_project_next_cog_effects` 只预测这 1 步）。
     - 这样全队依然共享同一条紧迫刻度与阶段升级压力，但原地休整的队友绝不会在点击下一步时一次性吃下队友跑图 80 步的累积扣血当场暴毙。

---

## 5. 模块四：传统界面【群星账簿】一行状态条与冷面台词轮换

### 5.1 传统面板状态条
- **新建 `templates/default/laika_status.htm`**（`nouveau` 与 `mobile` 自动回退复用）：
  ```html
  <!--{if !empty($clbpara['laika']) && $hp > 0}-->
  <!--{eval $lk = $clbpara['laika']; $lk_pts = (int)($lk['npc_tax_points'] ?? 0); $lk_bl = $lk['blessing'] ?? null; $lk_conds = $lk['tax_conditions'] ?? array(); $lk_cog = (!empty($lk['cog']['active'])) ? $lk['cog'] : null;}-->
  <div class="clan" style="padding:5px 8px;margin-bottom:4px;border:1px solid #3c526b;background:rgba(14,22,36,0.75);font-size:12px;line-height:1.5" role="status">
      <strong class="yellow">【群星账簿】</strong>
      <span>击杀计价：{$lk_pts}/15</span>
      <!--{if is_array($lk_bl)}-->
      <span> ｜ <span class="lime">{$lk_bl['name']}</span>（{$lk_bl['buff_desc']} / <span class="red">{$lk_bl['debuff_name']}</span>，余 {$lk_bl['remaining']} 动）</span>
      <!--{/if}-->
      <!--{if !empty($lk_conds)}-->
      <span> ｜ 契约：<!--{loop $lk_conds $lk_ci $lk_cv}--><!--{if $lk_ci > 0}-->、<!--{/if}--><span class="red">{$lk_cv['name']}({$lk_cv['actions']})</span><!--{/loop}--></span>
      <!--{/if}-->
      <!--{if is_array($lk_cog)}-->
      <span> ｜ <span class="ltcrimson b">公理齿轮·{$lk_cog['route_name']}</span>：阶段 {$lk_cog['stage']} [{$lk_cog['progress']}/{$lk_cog['budget']}]</span>
      <!--{/if}-->
  </div>
  <!--{/if}-->
  ```
- **接入点**：在 `templates/default/profile.htm`、`templates/nouveau/profile.htm`、`templates/mobile/profile.htm` 顶部的 `{template ending_routes_status}` 下一行各补一行 `{template laika_status}`。

### 5.2 冷面台词轮换池（`laika_1.php` `copy` 节）
将原本写死在 `laika_install_dynamic_dialogue` 与结算日志中的单一文本改为按场景从 `laika_1.php` 抽取（基于当前 `actions` 确定性取模选取，保证同一待处理事件刷新页面时台词不乱跳）：
- **计价开场（`tax_intro`，5 条）**：
  1. `白色披风的内侧掠过一片没有温度的星空。莱卡并未看向你，只是在衡量刚刚发生的“前进”。`
  2. `过大的白色圆帽垂下阴影。那双冰蓝色的眼瞳里没有谴责，也没有赞许，只有一架正在归零的天平。`
  3. `“哇呼～”毫无起伏的尾音散去后，星光在你面前凝成冷硬的刻度，“观测到新的增量。”`
  4. `她悬在任何武器都无法触及的轨道上，翻开并不存在纸页的群星账簿。`
  5. `“前进的重量已经测算完毕。请决定这笔增量的去向。”`
- **拒付归零（`tax_refuse_log`，4 条）**：
  1. `“牺牲未成立，增量予以抹除。”星光合拢，刚刚发生的前进像从未存在过一样退回原点。`
  2. `“哇呼～记录回退。”天平倾斜的瞬间，世界拒绝承认你刚才迈出的那一步。`
  3. `莱卡合上账页。被拒绝支付代价的结果，顺着因果原路折返。`
  4. `没有任何惩罚降下；仅仅是你所取得的进展被公理安静地擦去了。`
- **祈福开场（`blessing_intro`，5 条）**：
  1. `“哇呼～”只有这一声感叹还残留着旧日外壳的轻盈。紧接着，三道彼此矛盾的星光落到你面前。`
  2. `星空披风在无风的高处微微垂落。“请选择你所期待的最好结果。”她没有说明结果背面的内容。`
  3. `冰蓝色的视线穿过大气层落在你身上。“群星可以借给你一段偏离常规的轨道——连同它的反作用力一起。”`
  4. `“哇呼～星轨出现了分岔。”少女模样的公理伸出手心，三枚只露出正面光泽的星屑静静悬浮。`
  5. `“许愿也是前进的一种。在翻开背面之前，先挑出你最需要的那束光吧。”`

---

## 6. 模块五：专属成就（`665`–`669`）、跨模式头衔（`9381`–`9385`）与头衔奖励

### 6.1 成就分类与 5 项成就定义
在 **公共 `gamedata/cache/achievement_1.php`** 与 **模式本地 `gamedata/ruleset/LAIKAADVENT/cache/achievement_1.php`** 同步登记（避免房间内 `get_achlist()` 读本地缓存漏项）：

- **`$ach_type` 新增分类 `'laika'`**（排在 `'build'` 之后）：
  - `'name' => '群星计价'`
  - `'desc' => '前进、祈愿与加速咬合的齿轮。这里记录在 LAIKAADVENT 的公理之下成立的足迹。'`
  - `'ach' => Array(665, 666, 667, 668, 669)`

| 成就 ID | 成就名称 | 达成条件（仅限 `LAIKAADVENT` 房间） | 积分 / 切糕 | 解锁头衔 | 成就描述文案 |
|---|---|---|---|---|---|
| `665` | **足额的前进** | 单局累计完成 **`>= 5` 次**【星辰之代价】支付，并作为胜者（或有效同队胜者）达成 `end2` / `end3` / `end7` | `100` / `30` | `等价观测者` (`9381`) | 没有任何一步是无偿迈出的。当天平静止时，群星承认你交出的重量与终点等值。 |
| `666` | **背面的星光** | 单局累计**接受过 `>= 4` 次**【悖论祝福】（不含放弃跳过），且在达成 `end2`/`end3`/`end7` 获胜或亲手击破路线终局个体（`type 7/12/19/21`）时身上仍带有未消散的悖论祝福 | `150` / `45` | `悖论祈愿` (`9382`) | “哇呼～”她只把星光最明亮的一面递到你手心；至于背面的阴影，你已经学会了与之一同前进。 |
| `667` | **第一宇宙速度** | 单局在已激活【宇宙公理之齿轮】的前提下，于 **`progress < budget * 0.65`**（未踏入重度侵蚀前）达成 `end3`（锁定解除）或 `end7`（幻境解离）获胜 | `200` / `60` | `逃逸轨道` (`9383`) | 牺牲已被写入体系的核心；但你赶在齿轮合拢之前，先一步挣脱了引力井。 |
| `668` | **未登记的公理** | 在 `LAIKAADVENT` 中累计通过 **至少 2 条不同齿轮路线**（`executor` / `redblue` / `darkforce` / `dissociation`，以路线数组存于 `achrev[668]['v']`）达成 `end3` 或 `end7` 获胜 | `350` / `100` | `✦未登记公理✦` (`9384`) | 计价、祝福的反面与加速的齿轮都未能将你归零。群星翻遍账页，最终将你的名字记在公理之外。 |
| `669` | **被拒收的归零** | 单局累计选择 **「拒绝支付」回滚进度 `>= 3` 次**，最终依然达成 `end2` / `end3` / `end7` 获胜 | `200` / `66` | `✧哇呼～✧` (`9385`) | 哪怕被公理退回原点三次，你依然走到了终点。天幕之上只留下一声毫无波澜的“哇呼～”。 |

- **终局结算前持久化注意事项**：
  - 在 `YELLOWKNIFE`/`LAIKAADVENT`（`$ending_routes_v2 = 0`）下，`include/game/item.ending.php:38-60` 调用 `gameover()` 前**未调用 `player_save($data)`**，而 `gameover()` 会直接从 `{$tablepre}players` 重新 `SELECT` 胜者行。
  - 因此在 `LAIKAADVENT` 的 `ruleset_itemuse_hook` 中，当 `$item_name` 为 `'游戏解除钥匙'`、`'『G.A.M.E.O.V.E.R』'` 或 `'奇怪的按钮'` 时，须先调用 `player_save($data)` 将最后一步推进后的 `clbpara['laika']` 落库。
  - 在 `LAIKAADVENT/include/ruleset.func.php` 实现 `ruleset_end_achievement_hook($winner, $winmode, $pdata)`：对胜者本人及 `end3`/`end7` 同队存活且 IP 去重后的有效胜者（逐人查 `{$tablepre}players` 各自的 `clbpara['laika']`）核发 `665`–`669`（切糕统一走 `wheelchair_award_credits2`），最后 **`return false;`** 以便原生 `check_end_achievement_rev` 照常结算传承成就。

### 6.2 5 项跨模式头衔与无惩罚头衔奖励（`gamedata/cache/laika_titles.php` + `include/game/laika_skills.func.php`）
沿用 `flash_titles.php` / `build_titles.php` 架构：在 `title_system == 2` 的大房间、标准房、`YELLOWKNIFE`、`LAIKAADVENT`、`RAIDCAGEDBIRD` 均可佩戴生效（无任何轮椅惩罚）；在 `title_system < 2`（复古模式 / `ANOTHER`）及 `FLASH` 内部由 `common.inc.php` 与 `laika_skill_has()` 自动静默屏蔽。

1. **`9381` `等价观测者`**（对应成就 `665`）
   - **挂载头衔技 `tl_laika_scale`「星辰天平」**：
   - 每局最多 **2 次**，在无遭遇场外打开技能面板（`templates/default/fcg_skillpanel.htm` 新增「群星天平」小卡片，带 `lkskill_nonce` 防重放）：
     - 按钮 A `献祭生命上限（-10% 生命上限）`（要求 `mhp > 120`）；
     - 按钮 B `献祭背包首格器物`（要求 `itm1` 非空、非灵魂绑定 `'v'`、非诅咒 `'V'`）；
     - 任选其一支付后，立即**恢复全部体力（`sp = msp`）、获得 `400` 金钱，且当前最高单系熟练度 `+25`**。
2. **`9382` `悖论祈愿`**（对应成就 `666`）
   - **挂载头衔技 `tl_laika_watch`「双面星轨」**：
   - 入场（`laika_skills_initialize`）向空背包槽（满槽则推入 `$depot_items` 安全箱）发放灵魂绑定道具 **`「双面星轨怀表」`**（`itmk='Y', itme=1, itms=2, itmsk='v', itmpara={'laika_watch':1}`）。
   - 在 `item.main.php`（紧接 `flash_toy_button_use` 旁）拦截使用：消耗 1 点耐久，弹出通用 `dialogue` 选择框 `laika_watch_offer`（三选一，持续 **12 次移动/探索/交战**，不叠层，新开覆盖旧态）：
     - 选项 0 **「星刃微光」**：造成的最终战斗伤害 **+22%**，但承受的战斗伤害 **+12%**；
     - 选项 1 **「曲率滑行」**：跨图移动体力消耗归 **0**，但探索体力消耗 **+15**；
     - 选项 2 **「星尘坍缩」**：击败 NPC 获得金钱与经验 **+50%**，但使用补给品恢复量 **-25%**。
3. **`9383` `逃逸轨道`**（对应成就 `667`）
   - **挂载头衔技 `tl_laika_orbit`「轨道惯性」**：
   - 纯被动：每累计完成 **10 次**跨图移动或探索，自动充能 1 层「轨道惯性」（上限 1 层）：
     - 下一次跨图移动免除体力消耗；
     - 下一次主动发起交战时先制率 **`+15%`**，且该场战斗结束时恢复 **`12%` 最大体力**（触发后消耗该层惯性并重新计步）。
4. **`9384` `✦未登记公理✦`**（对应成就 `668`）
   - **专属姓名栏特效样式 `fcg-title-9384`**：深空冰蓝渐变字色 + 金白星芒缓慢呼吸光晕（写入 `include/fcg/titles.css`，并将 `9384, 9385` 加入三套 `profile.htm` 的 `$fcg_name_class` 白名单）。
   - **挂载头衔技 `tl_laika_axiom`「公理回响」**：
     - 纯被动：本局当角色等级首次达到 **`15 级`** 与 **`30 级`** 时（在 `lvlup_rev` 后检测），自动结算一次「公理回响」：恢复 **`40%` 最大生命与最大体力**、获得 **`500` 金钱**，并令当前手持武器（`wepe > 0`）与身体防具（`arbe > 0`）效果值各提升 **`15%`（单件单次保底 `+15`，上限 `+100`）**。
     - **本模式回流彩蛋**：佩戴此头衔进入 `LAIKAADVENT` 房间时，开局祈福重掷次数额外 **`+1`**（共 3 次）。
5. **`9385` `✧哇呼～✧`**（对应成就 `669`）
   - **专属姓名栏特效样式 `fcg-title-9385`**：冷淡冰蓝色星辉与轻微失重浮动阴影（支持 `prefers-reduced-motion`）。
   - **挂载头衔技 `tl_laika_wafuu`「余音观测」**：
     - 入场发放灵魂绑定小玩具 **`「没有温度的星屑披风扣」`**（`itmk='Y', itme=1, itms=3, itmsk='v', itmpara={'laika_brooch':1}`）。
     - 每次按下消耗 `10` 点体力（需 `sp > 10`），在日志输出一声毫无起伏的 `“哇呼～”` 与随机 1 条莱卡对玩家当前数值的冷面观测短评（共 6 条趣味评语，零致命风险），并随机赋予 **`+15~25` 点怒气** 或 **`+20~35` 点歌魂与歌魂上限**。

---

## 7. 涉及文件改动总览表

| 类别 | 文件路径 | 改动要点 |
|---|---|---|
| **模式核心配置** | `gamedata/ruleset/LAIKAADVENT/laika_1.php` | 积分计税表、校准后的 9 维 `stat_thresholds`（含 `armor_power`）、`important_items` 增删、16 正面 × 12 反面祈福池、重掷/放弃参数、校准后的 5 项齿轮触发预算与 Checkpoint 回拨额、冷面轮换文案库 `copy` |
| **模式核心逻辑** | `gamedata/ruleset/LAIKAADVENT/include/ruleset.func.php` | ① 怪物积分计税、连跨多档合并、三选一+拒付生成与结算；② 祈福改为钩子驱动（实现 `ruleset_attribute_value_hook` / `ruleset_attack_damage_hook` / `ruleset_force_player_initiative_hook` / `ruleset_damage_immunity_hook` / `ruleset_move_search_success_hook` / `ruleset_battle_finish_hook`），支持限次重掷与扣体/钱放弃；③ 齿轮组队扩容、单步扣血不连坐、4 路线 Checkpoint 回拨、`破灭之诗` 对话拼接；④ 结局道具落库保护与 `ruleset_end_achievement_hook` 结算 `665`–`669` |
| **YELLOWKNIFE 基线同步** | `gamedata/ruleset/LAIKAADVENT/cache/{clubskills_1,itmlist_1,resources_1,shopitem_1,tooltip_1}.php` | 同步 `YELLOWKNIFE/cache/` 中 23 号社团「崩坏心核」的几行差异 |
| **模式帮助文案** | `templates/default/help.htm` | 更新第 1456–1462 行 `LAIKAADVENT` 简介（反映积分计税、三选一缴付、祈福重掷/放弃与齿轮节点退火） |
| **模式状态栏** | `templates/default/laika_status.htm`（新建）<br>`templates/{default,nouveau,mobile}/profile.htm` | 新增单行【群星账簿】状态条；三套 `profile.htm` 引入 `{template laika_status}` 并将 `9384, 9385` 加入 `$fcg_name_class` |
| **成就与头衔配置** | `gamedata/cache/achievement_1.php`<br>`gamedata/ruleset/LAIKAADVENT/cache/achievement_1.php`<br>`gamedata/cache/laika_titles.php`（新建）<br>`gamedata/cache/titles_1.php` | 两份 `achievement_1.php` 登记 `'laika'` 分类与 `665`–`669`；新建 `laika_titles.php` 定义 `9381`–`9385` 与 `tl_laika_*` 描述并在 `titles_1.php` 引入 |
| **跨模式头衔挂载** | `include/common.inc.php`<br>`include/game/titles.func.php`<br>`include/fcg/titles.css` | 像 `flash_titles.php` / `build_titles.php` 一样确保加载 `laika_titles.php`、在 `title_system < 2` 时卸载 `$title_valid[9381..9385]` 与 `tl_laika_*`；补 `.fcg-title-9384` / `.fcg-title-9385` 样式 |
| **跨模式头衔技能实现** | `include/game/laika_skills.func.php`（新建）<br>`valid.php`、`command.php`、`include/game/item.main.php`、`templates/default/fcg_skillpanel.htm` 及对应战斗/移动/升级轻钩点 | 实现 `laika_skills_initialize`（发怀表/披风扣、初始化天平与惯性）、`laika_skill_command`（`lkskill_*` 星辰天平献祭）、怀表/披风扣使用处理、轨道惯性与 15/30 级公理回响 |
| **回归测试** | `gamedata/ruleset/LAIKAADVENT/tests/laika_ruleset_test.php` | 更新旧断言并新增 v2 全覆盖断言（详见第 8 节） |

---

## 8. 回归测试更新清单（`laika_ruleset_test.php`）

因本次涉及明确的玩法行为升级，实装时须同步更新 `gamedata/ruleset/LAIKAADVENT/tests/laika_ruleset_test.php` 中的以下旧断言并补充新用例：

1. **须替换的既有旧断言**：
   - 原 `$config['tax']['ordinary_npc_threshold'] === 5` 与连杀 5 只 `type 1` 触发普通税 ➔ 更新为**积分阈值 `15` 分**（测试杀 `type 90/92/93` 各 `+1` 分、杀 `type 20` `+3` 分、杀 `type 24` `+5` 分，累计满 15 分触发普通税，拒付回退至触发前积分）。
   - 原 `important_npc` 击杀即时触发征税断言 ➔ 更新为**击杀携带重要物品的 NPC 仅累加击杀积分，重要物品真正入包（`itm1..6`）时触发唯一一次 `important` 税**；验证 `『T.E.R.R.A/A.Q.U.A/V.E.N.T.U.S』` 入包不触发税但仍受 `protected_items` 保护不被抽为器物代价。
   - 原 `laika_resolve_blessing` 直接把面板 `att 100->200, def 100->40` 的断言 ➔ 更新为**面板基础值保持 `100` 不变（不误触 `stat_thresholds`），通过 `ruleset_attribute_value_hook` / `ruleset_attack_damage_hook` 返回修正后战斗值，到期后修正自动解除**。
   - 原 `laika_tax` 仅接受 `0 | 1` 两个选项 ➔ 更新为**支持 `0 .. count(demands)`（覆盖数值、器物、契约三选一支付及末尾拒付）**。
   - 原 `挑战者之印` `budget === 90` ➔ 更新为 `100`（并测试 `挑战者之印Ⅱ` 同样启动 `executor` 齿轮）。
2. **须新增的回归断言**：
   - **连跨多档合并**：单次金钱从 `1000` 增至 `50000` 时仅生成 1 次 `money:45000` 计价，支付后 `3000/15000/45000` 三档全部标记已完成；`armor_power` 越档与拒付削减四件防具总和验证。
   - **祈福重掷与消费放弃**：验证重掷扣减 `rerolls_left`、刷新候选且保持不可跳过状态；验证 `sp > 60` 或 `money >= 300` 可安全放弃，两者皆不足时拒绝关闭弹窗；验证 `axiom_eclipse`（公理食相）期间杀怪/捡关键道具/越档免税通过。
   - **齿轮组队与 Checkpoint 退火**：验证 2/3 人组队预算按 `1.5x / 2.0x` 扩容；验证队友 A 推进 30 步后，待机队友 B 行动 1 步仅承受当前阶段 **1 步**损耗而非补扣 31 步；验证四路线 Checkpoint 退火回拨且不重复触发；验证 `破灭之诗` 不丢失齿轮启动提示。
   - **成就与头衔跨模式回归**：模拟 `gameover` 验证 `665`–`669` 达成判定、重复结算幂等性与 `9381`–`9385` 头衔发放；验证 `tl_laika_scale` / `双面星轨怀表` / `tl_laika_orbit` / `tl_laika_axiom`（含回流 `LAIKAADVENT` `+1` 重掷）/ `星屑披风扣` 的正常操作、资源不足拦截与 `title_system = 0` 模式下的自动屏蔽。
   - *(旁支说明：`laika_ruleset_test.php` 第 146 行对 `templates/nouveau/game.htm` 内 `id="dialogue-container"` 顺序的既有静态断言在 `HEAD` 早先已失配，若不属本次修改范围按指引保持不动或单独核准后再修。)*

---

## 9. 实装交付记录约定

实装完成后，按 `AGENTS.md` 规范在 `doc/YYYYMMDD-HHMMSS-laika-advent-v2.txt` 留存简短改动与验证记录（中英摘要、实际 PHP 测试版本、回归脚本结果与未联调边界）。
