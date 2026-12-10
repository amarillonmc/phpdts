# RAIDCAGEDBIRD（RAID：暴走笼中鸟）2.0 机制优化、数值校准与跨局成就头衔 HANDOFF

更新：2026-12-10。适用：常磐版 PHPDTS（当前基线分支：`nouveau`）。  
定位：`RAIDCAGEDBIRD` 模式第二版迭代规格（对齐 `YELLOWKNIFE` 数值基线，打磨容器直拾与四档掉落、校准战利品经济与 RP 可配置参数、补齐【代码源流】材料遥测提示与防死锁开关、按存活真人数动态分档笼中鸟步频并补全移动播报与同图警报条、收口 BOT／灵子视界／阳光圣域边界、将 `611` 升级为三段收纳袋头衔成就并新增 `670`–`674` 专属成就与 `9401`–`9408` 跨模式头衔）。本阶段仅交付设计规格清单 `doc/design/raid_cagedbird_v2_handoff.md` 供最终审核，不直接修改运行代码。

---

## 1. 基线、范围与核心原则

### 1.1 不变核心支柱与架构边界
- **三大不可动摇玩法支柱**：
  1. **搜打撤循环**：击破场上容器或强敌搜集宝藏 ➔ 收纳转入个人账本积分（阵亡者尸体可被后来者继承账本积分） ➔ 通过任务面板随时选择撤离落袋为安；
  2. **事件化追杀 BOSS「暴走笼中鸟」**：任一真人累计 10 次有效移动／探索后入场，沿 `route_graph` 追猎场上玩家，直接遭遇触发机制秒杀（`state 61`，尸骨无存、背包与装备全毁），并在地点驻留 3 回合充能抹消整张地图（`state 62`）；
  3. **PvE 合作封印路线**：持【源流折跃信标】进入隐藏地点【代码源流】（`pgroup 3, pls 121`）喂入本局指定材料积攒 `50,000` 校准数据 ➔ 芙蓉向 3 处不同安全地点投送带追踪与防丢重投保护的封印部件【笼架】【锁销】【校准核】 ➔ 在 3 处不同安全地点完成部署触发 `winmode 8` 队伍胜利与 `(个人基数 + 50000) × 2` 结算。
- **数值与规则基线**：严格对齐 **`YELLOWKNIFE`** 资源与数值（`$ending_routes_v2 = 0`，全图 `0` 禁初始地面掉落共 `6,338` 件、`35` 张常规地图 `0..34`；不含当前大房间四路线新结局、账户天赋树与六种族数值）。
- **最小改动原则（无新表、无新增数据库列、不造新框架）**：
  - 局内个人状态继续保存在 `clbpara['raid']`；全房共享状态继续保存在 `gamevars['raid']`；跨模式头衔的局内临时状态保存在 `clbpara['raid_tl']`。
  - 专属成就（`611` 三段升级 + `670`–`674`）与跨模式头衔（`9401`–`9408`）全部复用 `{$gtablepre}users` 既有 `achrev`、`nicksrev`、`credits`、`credits2` 字段，加载链路与 `laika_titles.php` / `laika_skills.func.php` 完全同构。
  - **沿用大房间传统界面**：不设计独立自定义页面，仅在传统角色状态栏顶部新增一行**仅当玩家与暴走笼中鸟处于同一张常规地图时才渲染**的紧凑遥测警报条 `{template raid_status}`。

### 1.2 `YELLOWKNIFE` 缓存微差对齐与死初始道具清理
对比 `gamedata/ruleset/YELLOWKNIFE/cache/` 与 `gamedata/ruleset/RAIDCAGEDBIRD/cache/`，实装时同步补齐 23 号社团「崩坏心核（无主的补缀匣）」合入时的微差，并剔除被本模式封禁的废初始道具：
1. 从 `YELLOWKNIFE/cache/` 同步 `club 23` 相关条目至 `RAIDCAGEDBIRD/cache/`：
   - `gamedata/ruleset/RAIDCAGEDBIRD/cache/clubskills_1.php`（补 `require config('club23skills', 1);`）
   - `gamedata/ruleset/RAIDCAGEDBIRD/cache/dialogue_1.php`（补 `club 23` 相关对话项）
   - `gamedata/ruleset/RAIDCAGEDBIRD/cache/itmlist_1.php`（补 `无主的补缀匣`、`剥落的记忆`）
   - `gamedata/ruleset/RAIDCAGEDBIRD/cache/resources_1.php`（补 `$clubinfo[23]` 与 `$iteminfo['WFq']`）
   - `gamedata/ruleset/RAIDCAGEDBIRD/cache/shopitem_1.php`（补 18 类商店 `无主的补缀匣`）
   - `gamedata/ruleset/RAIDCAGEDBIRD/cache/tooltip_1.php`（补对应悬浮说明）
2. 清理 `gamedata/ruleset/RAIDCAGEDBIRD/cache/stitem_1.php`：
   - 移除第 93 行 `✦【自律AI呼唤器】`（该物品在 `raid_1.php` `disabled_route_items` 中被禁用且无法收纳，开局随机抽到会直接白占 1 件初始道具）。

### 1.3 虚构层与文案红线（仅限表设定）
- 依据 `dts-creative-consultation` 设定层级铁则，本模式所有日志、新闻、进行状况、成就、头衔与专属挂坠文案**严格只使用表设定要素**：
  - 允许意象：芙蓉（应急接管遥测信道、数据校准、部件重投）、笼中鸟脱离韩如雪控制后的暴走外壳、吸收报应点数（RP）追踪信号、脚踝上崩裂的「大铁球／铁脚镣」意象、【代码源流】、三件封印装置部件（【笼架】【锁销】【校准核】）、四类封存容器与特殊回收物。
  - **绝对禁止触碰任何里设定／最高机密词汇**：严禁出现与个体身世机密、底层实验设施、隐藏派系历史或跨角色隐秘关联相关的任何暗示。

---

## 2. 模块一：容器直拾、四档掉落分化、宝藏明码价值与战利品经济校准

涉及文件：`gamedata/ruleset/RAIDCAGEDBIRD/cache/raid_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/cache/gamecfg_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/cache/npc_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/raid.container.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/raid.core.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/raid.routes.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/raid.event.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/ruleset.func.php`、`include/game/itemmain.func.php`、`include/state.func.php`。

### 2.1 容器击破后原位直拾与地图抹消清理
- **现状痛点**：当前 `raid_handle_container_kill()` 将战利品直接 `INSERT` 进 `mapitem` 并把容器移至 `pls = 254`；但 `rev_combat()` 战后固定切入 `corpse` 尸体拾取界面，导致玩家打爆箱子后看到一个拿着 `松脱的铰链/殴/1/9999` 的空尸体，点任何按钮都报错 `“对方跟你不在同一个地图！”`，还得退回地图盲摸刚才爆出的宝藏。
- **改法**：
  1. **战利品直接装入容器自身 `itm1`–`itm4`**：
     - `raid_handle_container_kill(&$attacker, &$container)` 生成 `1`～`4` 件掉落物后，不再写入 `mapitem`，而是依次写入 `$container['itm1']`～`$container['itm4']`（含 `itmk / itme / itms / itmsk / itmpara`）。
     - 清空容器占位武器 `$container['wep'] = ''; $container['wepk'] = ''; $container['wepe'] = 0; $container['weps'] = 0; $container['wepsk'] = '';`，并保持 `$container['hp'] = 0; $container['pls'] = intval($container['pls']);` 留在原地（由 `check_death_events` 后续常规落盘或即时保存）。
     - 战后原生 `findcorpse()` 界面直接列出箱内全部战利品供玩家挑拣；若背包满未拿完，点「返回」后引擎原生 `check_add_searchmemory()` 会将已开启的容器记入 `semo` 视野，玩家收纳腾出格子后可点回容器继续拿；一旦 `itm1`–`itm6` 与 `money` 全部拿空，引擎 `discover_corpse` 原生逻辑自动不再摸出空箱壳。
  2. **禁销毁容器残骸**：
     - 在 `gamedata/ruleset/RAIDCAGEDBIRD/cache/gamecfg_1.php` 中将 `$no_destory_corpse_type = Array(93, 94);`，避免玩家误点「销毁尸体」把未拿完的箱子连同战利品销毁或刷销毁 RP。
  3. **充能抹消对已开启空箱壳的清理**：
     - `raid_boss_map_wipe($pls)` 中保持 `hp > 0` 的**未开启容器**免受抹消（`container_immune_to_wipe => true`）；但对同地图 `type == 93 && hp <= 0` 的**已开启容器残骸**，与地面散落物一并清空其 `itm1`–`itm6` 并移至 `pls = 254`，体现区域抹消对已暴露物资的彻底清除。

### 2.2 四类容器（`sub 0..3`）掉落梯度与普通宝藏明码标价
1. **四档容器差异化配置**（写入 `raid_1.php` `containers['tiers']`，与 `npc_1.php` 已有的 `HP 180 / 260 / 340 / 460`、`DEF 15 / 35 / 55 / 75` 严格对齐）：

| `sub` | 容器名称 | `HP / DEF` | 掉落件数 `drop_count_range` | 特殊宝藏率 | 普通宝藏率 | 常规地图道具率 | 普通宝藏最低稀有度 `min_rarity` |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| `0` | `简易物资箱` | `180 / 15` | `1 ~ 2` | `3%` | `67%` | `30%` | `1` |
| `1` | `加固军需箱` | `260 / 35` | `2 ~ 3` | `6%` | `74%` | `20%` | `1` |
| `2` | `加密样本柜` | `340 / 55` | `2 ~ 3` | `12%` | `76%` | `12%` | `2` |
| `3` | `异常封存舱` | `460 / 75` | `3 ~ 4` | `20%` | `75%` | `5%` | `3` |

   - `raid_generate_container_drops($container)` 读取 `$container['sub']` 对应的 `tiers[$sub]`（缺省回退顶层默认配置）。48 个容器（每档约 12 个）全图总期望价值约 `56.4 万` 分（单箱期望：`简易 ~4,080` / `加固 ~8,950` / `加密 ~12,750` / `异常 ~21,250`），开出 `异常封存舱` 时有极强的正反馈。
2. **普通宝藏价值按稀有度分档，且将 `itme` 设为账面分值**：
   - 普通宝藏在 `raid_1.php` `treasure['normal']['rarity_value_ranges']` 中按稀有度绑定价值区间，消除“4 星稀有度只值 310 分”的倒挂：
     - `rarity 1`：`400 ~ 1,200`
     - `rarity 2`：`1,200 ~ 2,400`
     - `rarity 3`：`2,400 ~ 4,000`
     - `rarity 4`：`4,000 ~ 6,000`
   - `raid_create_normal_treasure()` 与 `raid_create_special_treasure()` 生成 `RAIDT` 物品时，将 **`'itme' => $value`**（代替原先恒定的 `'itme' => 1`）。`RAIDT` 不可装备也不可食用，把效果值直接写成积分面额后，玩家在尸体拾取页、背包栏、地面发现页无需点进任务面板即可一眼比对两件宝藏谁更值钱（`raid_calculate_item_score()` 仍以 `itmpara['raid_treasure']['value']` 为权威结算源）。

### 2.3 精英／BOSS 战利品保底估值、商店防套利与撤离自动收纳
1. **`YELLOWKNIFE` 强敌专属掉落保底估值表（`scoring['trophy_values']`）**：
   - 原非宝藏折算公式对低耐久／无限耐久的 BOSS 专属战利品估值极低（如 `火水木金土符『贤者之石』` 仅 `240` 分、`黑色发卡` 被封禁 `0` 分、红暮浑身灵魂绑定不掉可带走高分物），导致冒死攻坚 `YELLOWKNIFE` 强敌的收益远不如敲一个箱子。
   - 在 `raid_1.php` `scoring['trophy_values']` 中按物品名登记专属保底积分（仅对**非商店购买**的对应物品生效；`raid_calculate_item_score($item, true)` 取 `max(公式折算值, trophy_values[$itm])`）：
     ```php
     'trophy_values' => Array(
         // 红暮 / 蓝凝 / 守卫者静流 / 幻影执行官 / 英灵殿与高阶挑战掉落
         '执行层残余黑匣' => 28000,            // 新增配给红暮 itm2（RAIDT 特殊宝藏或专属战利品）
         '火水木金土符『贤者之石』' => 25000,
         '『C.H.A.O.S』' => 18000,
         '✦烈埋火' => 16000,
         '【KEY系催泪弹】' => 12000,
         '管理员ID卡' => 6000,
         '龙虎标记的ID卡' => 6000,
         '双月标记的ID卡' => 6000,
         '素雪标记的ID卡' => 6000,
         '数据碎片' => 5000,
         '杏仁豆腐的ID卡' => 4500,
     ),
     ```
   - 在 `gamedata/ruleset/RAIDCAGEDBIRD/cache/npc_1.php` 的 `type 1`（`红暮`）身上补充 1 件非灵魂绑定掉落 `'itm2' => '执行层残余黑匣', 'itmk2' => 'RAIDT', 'itme2' => 28000, 'itms2' => 1, 'itmsk2' => 'Z'`（附 `raid_treasure` `rarity 7, value 28000`），使讨伐红暮在 RAID 中拥有与其风险相称的高额回报。
2. **商店购买物防套利（`shop_item_score_multiplier`）**：
   - 审计发现商店 `14 元` 的 `死库水` 可收纳出 `32 分`（后期刷三女主拿 `80,000 元` 站在商店买空可无风险刷十几万分）。
   - 在 `include/game/itemmain.func.php` `itembuy()` 构造 `$itmpara0` 时，若当前规则集定义了 `ruleset_shop_buy_hook(&$data, &$iteminfo, $bnum)`（或在 `RAIDCAGEDBIRD` 中为购入物品写入 `itmpara['raid_shop'] = 1`），`raid_calculate_item_score($item, true)` 检测到 `!empty($para['raid_shop'])` 时乘以配置项 `'shop_item_score_multiplier' => 0.0`（默认商店货收纳计 `0` 分，或在 `raid_store_item` 中直接提示 `<span class="yellow">商店购入的物资不计入回收账本。</span>` 并拒绝无效收纳，避免玩家误吞自购补给与武器）。注：当 `apply_penalty == false`（即万一未来某配置用普通道具算基础值）不受影响，且合并叠加（`itemmerge`）时若任一侧带 `raid_shop` 保留该标记。
3. **撤离与 `end8` 终局前自动收纳背包内未收纳 `RAIDT` 宝藏**：
   - 在 `raid_extract_player(&$data)` 清空身体前，以及 `raid_finish_pve_victory()` 计算获胜小队成员 `personal_score` 前，自动遍历该玩家 `itm0`–`itm6`：凡满足 `raid_is_treasure_item($item)` 的纯宝藏物品，自动视同收纳计入 `$data['clbpara']['raid']['score']` 与 `stored_items`（输出一行汇总提示），彻底杜绝萌新“包里揣着 5 万分宝藏忘记点收纳就直接点撤离导致清零”的惨剧。（普通武器／补给因可能非宝藏，不在撤离时强制吞没，仍以手动收纳为准；撤离后照常清空实体。）

### 2.4 RP（报应点数）联动全部配置化
由于暴走笼中鸟有 `70%` 概率锁死追踪场上最高 RP 的真人玩家，令“越贪婪越招鸟”具备明确且可调的数值杠杆。在 `raid_1.php` 新增 `'rp'` 配置节（任意项设为 `0` 即关闭该项涨点）：

```php
'rp' => Array(
    // 击破 type 93 容器的最终 RP 增量（覆盖 state.func.php 默认杀 NPC +20 RP，避免开几个空箱就暴涨）
    'container_kill_rp' => 5,
    // 收纳物品入账：每满 1000 分增加的 RP（向下取整，单次收纳低于 1000 分不涨）
    'stash_rp_per_1000_score' => 5,
    // 收纳 rarity >= 5 特殊宝藏时的额外固定 RP 增量
    'special_treasure_bonus_rp' => 25,
    // 继承他人尸体账本积分：每满 1000 分增加的 RP
    'corpse_ledger_rp_per_1000_score' => 8,
),
```

- **容器击杀 RP 修正**：在 `include/state.func.php` `get_killer_rp()`（或在 `raid_handle_container_kill()` 中按差值回调 `$rp`）对 `raid_is_container($pd)` 应用 `container_kill_rp`（默认 `5` 点，取代固定 `20` 点）。
- **收纳与舔包涨 RP**：在 `raid_store_item()` 与 `raid_claim_corpse_score()` 成功后按上述配置增加 `$data['rp']`，当本次增加的 `RP >= 25` 时在 `$log` 附一句表设定提示：`<span class="yellow">高价值回收物的波动溢散开来，你感到遥测信道深处的某种视线正向你偏转……</span><br>`。

---

## 3. 模块二：PvE【代码源流】遥测地点提示、补量防死锁、可配置开关与贡献结算

涉及文件：`gamedata/ruleset/RAIDCAGEDBIRD/cache/raid_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/raid.routes.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/raid.event.php`。

### 3.1 保留 6,338 件物品大海捞针醍醐味 + 芙蓉遥测地点提示
- **设计原则**：不让容器强行保底掉指定材料，保留常磐传统的全图翻找指定物品体验；解决体验断层的方式是由芙蓉在任务面板给出**当前仍有该材料的 2～3 处安全地点遥测提示**。
- **实现位置**：
  - 在 `raid_sync_tasks(&$data)` 构建 `raid_pve` 任务文案时（仅当 `!$state['parts_released'] && $progress < $target`）：
    - 查询 `{$tablepre}mapitem` 中 `itm = 指定材料名`（若本局抽中的是 `RAIDT` 宝藏则额外匹配地面已有同名物；若地面暂无同名宝藏则提示 `封存容器`）且 `pls` 属于当前未禁区 `raid_routes_safe_locations()` 的地点集合（按数量降序或固定本轮哈希排序取前 `3` 个地点，避免每次刷新乱跳泄露实时玩家动向）。
    - 在任务描述中追加一行：`芙蓉遥测信号：目前在【地点A】、【地点B】、【地点C】一带仍探测到该样本反应。`（若仅剩 1～2 处则如实列出）。
- **可堆叠材料折算修复**：
  - 当前 `raid_calculate_item_score()` 把 `itms` 当作装备耐久参与 `(itme + itms) / 2` 计算，导致玩家捡到 2 个同类普通材料自动合并成 `itms = 2` 后一次性喂入，获得的数据量几乎只相当于单件的零头增量，远低于分开喂两次。
  - **改法**：在 `raid_convert_pve_item()` 计算喂入数据量时，若该物品为**可堆叠类别**（`preg_match('/^(WC|WD|WF|Y|B|C|TN|GB|H|V|M)/', $item['itmk'])` 且 `$item['itms'] !== $nosta && intval($item['itms']) > 1`）且不属于装备武器防具，按 **`单件基准数据量（itms=1 时的无惩罚分值） × intval($item['itms'])`** 计入 `progress`（若喂入部分已足以填满 `data_target`，也整组消耗或只消耗所需个数均可——为简洁起见，只扣除凑满 `data_target` 所需的最小件数 `ceil(($target - $progress) / $unit_value)`，剩余件数留在原槽位，既不亏堆叠也不浪费多余材料！）。

### 3.2 材料总量防死锁巡检（抹消／禁区吃掉材料后的芙蓉补投）
- **触发问题**：开局 `raid_ensure_material_supply()` 只在初始化时补足 `data_target * 1.25 = 62,500` 总量；若暴走笼中鸟充能抹消或禁区推进销毁了地面指定材料，可能令全图剩余材料总值跌破缺口导致 PvE 路线物理死锁。
- **改法**：在 `raid_reconcile_seal_parts()`（每次有效指令结束锁内都会跑的巡检函数）中，若 `!$state['parts_released'] && $state['progress'] < $target`：
  - 统计当前未禁区地面 `mapitem` + 存活真人玩家背包内的指定材料总数据量 `$remaining_supply`；
  - 若 `$remaining_supply < ($target - $state['progress']) * $supply_margin`（默认 `1.25`），调用 `raid_replenish_material_deficit($deficit)` 向当前安全地点补投缺口份数的指定材料，并发送一条简短 `systemputchat`：`芙蓉：部分校准样本随区域异常丢失，已向安全扇区补投备用样本。`

### 3.3 `raid_1.php` `pve` 新增可配置开关与 `end8` 贡献分结算
在 `raid_1.php` 的 `'pve'` 节新增以下开关与结算系数（全部遵守已敲定的默认值）：

```php
// 1. 是否允许将 RAIDT 宝藏按折算率喂给【代码源流】充当校准数据（默认关闭：仍仅允许指定材料）
'allow_treasure_conversion' => false,
'treasure_conversion_rate' => 0.6,

// 2. 携带封印装置部件时是否禁止使用【源流折跃信标】躲进【代码源流】（默认开启）
'forbid_warp_with_seal_parts' => true,

// 3. 暴走笼中鸟正在玩家当前所在地图充能时，是否禁止使用【源流折跃信标】原地折跃逃课（默认开启）
'forbid_warp_during_local_charge' => true,

// 4. end8（平息笼中鸟）胜利时，个人校准贡献与亲手部署部件计入结算基数的系数
'contribution_score_rate' => 1.0,
'part_deploy_bonus' => 10000,
```

各开关具体行为：
1. **`allow_treasure_conversion`（默认 `false`）**：
   - 为 `false` 时，与现行一致，只有 `raid_is_pve_material($item)` 能喂入【代码源流】。
   - 当房主／配置改为 `true` 时，玩家身处【代码源流】时，`raid_pve` 任务面板除列出包内指定材料（`100%` 转化）外，还为包内其他 `RAIDT` 宝藏生成 `折算转化「物品名」（+X 校准数据，60%）` 按钮。
2. **`forbid_warp_with_seal_parts`（默认 `true`）**：
   - 在 `raid_use_warp_beacon(&$data)` 准备从常规地图（`pgroup == 0`）折跃进入【代码源流】前，若该项为 `true` 且玩家 `itm0`–`itm6` 中携带有任意 `raid_part` 封印部件，拦截折跃并提示：`<span class="red">封印装置部件与源流信道产生强烈排斥，携带部件时无法折跃进入【代码源流】！</span><br>`（不消耗动作，杜绝拿了部件躲进安全屋挂机锁死全房 PvE）。
3. **`forbid_warp_during_local_charge`（默认 `true`）**：
   - 在 `raid_use_warp_beacon(&$data)` 准备从常规地图折跃进入【代码源流】前，若该项为 `true` 且暴走笼中鸟当前正处于充能状态（`!empty($event_state['charging'])`）且 `intval($event_state['boss_pls']) === intval($data['pls']) && intval($data['pgroup']) === 0`，拦截折跃并提示：`<span class="red">暴走笼中鸟的高能场已锁死本区域空间坐标，【源流折跃信标】无法启动！快从地面路线撤离！</span><br>`。
4. **`end8` 胜利将 `pve_contribution` 与部署部件奖励计入最终分**：
   - 在 `raid_deploy_seal_part(&$data, $slot)` 成功部署一件部件时，递增 `$data['clbpara']['raid']['parts_deployed'] = intval($data['clbpara']['raid']['parts_deployed'] ?? 0) + 1;`。
   - 在 `raid_finish_pve_victory(&$deployer)` 结算每名获胜者的最终积分时（先执行 `2.3` 的包内未收纳 `RAIDT` 自动入账）：
     $$\text{effective\_base} = \text{personal\_score} + \lfloor \text{pve\_contribution} \times \text{contribution\_score\_rate} \rfloor + \text{parts\_deployed} \times \text{part\_deploy\_bonus}$$
     $$\text{final\_score} = \lfloor (\text{effective\_base} + 50000) \times 2.0 \rfloor$$
   - 如此一来，把高价值样本全喂进【代码源流】并冒死跑图部署部件的主力队友，在 `end8` 胜利时能拿到实至名归的最高历史分（注：中途单独 `state 63` 撤离者不享受 `pve_contribution` 折算，防喂一点数据就跑路刷分）。

---

## 4. 模块三：暴走笼中鸟人数动态步频、全渠道播报、同图警报条、BOT 与阳光圣域边界

涉及文件：`gamedata/ruleset/RAIDCAGEDBIRD/cache/raid_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/cache/resources_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/raid.event.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/raid.routes.php`、`gamedata/ruleset/RAIDCAGEDBIRD/include/ruleset.func.php`、`include/system.func.php`、`include/game/search.func.php`、`include/game/song.inc.php`、`templates/default/raid_status.htm`（新建）、`templates/default/profile.htm`、`templates/nouveau/profile.htm`、`templates/mobile/profile.htm`。

### 4.1 `boss_action_threshold` 按当前存活真人数极简分档
- **现状痛点**：固定 `boss_action_threshold = 3` 在单人／双人局意味着玩家每走 `1.5`～`3` 步鸟就飞一次，压迫过密；而在 8 人混战局玩家每人只动 1 步鸟就连跳 2～3 图瞬间糊脸。
- **改法**：在 `raid_1.php` `action` 节新增 `boss_action_thresholds_by_humans`，由 `raid_get_boss_action_threshold()` 按当前场上**存活真人玩家数**（`type = 0 AND hp > 0 AND pass != 'bot'`）实时查表（无配置时回退 `boss_action_threshold = 3`）：

| 当前存活真人数 | `boss_action_threshold`（每累计多少次全局真人有效移动／探索，鸟行动 1 次） | 单人等效体感 |
| :---: | :---: | :--- |
| `1 ~ 2` 人 | **`2`** | 单人每走 2 步鸟动 1 次，双人每人 1 步鸟动 1 次，紧凑但可预判规避 |
| `3 ~ 4` 人 | **`3`** | 与原设计基准一致 |
| `5 ~ 6` 人 | **`4`** | 避免多人并发把鸟瞬间推过半张图 |
| `7+` 人 | **`5`** | 大混战局维持合理反应窗口 |

### 4.2 暴走笼中鸟全动作新闻（`addnews`）+ 聊天框（`systemputchat`）同步播报
核对源码发现：当前 `raid_boss_move` 只写了 `addnews` **未发 `systemputchat`**（玩家不切进行状况页就不知道鸟转场了），`raid_boss_spawn` 的 `resources_1.php` 新闻模板漏印了地点参数 `$a`，而 `spawn / charge_start / charge_countdown / wipe` 的聊天播报也未带地点名。实装时统一补齐：

| 事件节点 | 进行状况 `addnews`（含 `resources_1.php` 模板修正） | 左侧聊天栏 `systemputchat($now, ...)` |
| :--- | :--- | :--- |
| **入场 `raid_boss_spawn`** | `紧急警报：失控个体<span class="red b">暴走笼中鸟</span>已在<span class="yellow b">【{$a}】</span>显现，正在追踪高报应信号！` | `【遥测警报】暴走笼中鸟已在【{地点}】显现！` |
| **转场移动 `raid_boss_move`** | `遥测警告：<span class="red b">暴走笼中鸟</span>从【{$a}】转向了<span class="yellow b">【{$b}】</span>。` | `【遥测追踪】暴走笼中鸟飞离【{原地点}】，进入了【{新地点}】！` |
| **开始充能 `raid_boss_charge_start`** | `高能警报：<span class="red b">暴走笼中鸟</span>在<span class="red b">【{$a}】</span>展开高能场开始充能（剩余 {$b} 回合）！` | `【高能警报】暴走笼中鸟正在【{地点}】充能！3 回合后抹消该区域！` |
| **充能倒数 `raid_boss_charge_countdown`** | `高能警报：<span class="red b">暴走笼中鸟</span>在<span class="red b">【{$a}】</span>继续充能，距离区域抹消还剩 <span class="yellow b">{$b}</span> 回合！` | `【高能警报】暴走笼中鸟在【{地点}】充能倒计时：剩余 {N} 回合！` |
| **区域抹消 `raid_boss_wipe`** | `毁灭记录：<span class="red b">暴走笼中鸟</span>释放高能冲击，抹消了<span class="red b">【{$a}】</span>的一切暴露目标！` | `【区域抹消】暴走笼中鸟释放冲击，【{地点}】已被彻底抹消！` |

### 4.3 仅限同图触发的顶部遥测警报条 `{template raid_status}`
- **触发条件（严格限定同图）**：仅当满足以下全部条件时才输出 HTML，其余时刻**完全零渲染、不占任何版面**：
  1. 当前规则集为 `RAIDCAGEDBIRD` 且玩家存活（`$hp > 0`）；
  2. 玩家处于常规地图（`intval($pgroup) === 0`）；
  3. 暴走笼中鸟已入场（`!empty($gamevars['raid']['boss_spawned'])`）且 **`intval($pls) === intval($gamevars['raid']['boss_pls'])`**。
- **两种同图警报态**（样式复用与 `laika_status.htm` 同级的单行紧凑横条，不遮挡操作区）：
  - **同图潜伏／巡弋态**（鸟未充能）：深暗红底框，`⚠ 遥测近距警报：暴走笼中鸟正盘旋于【当前地点】！继续在此探索或停留将面临直接抹杀风险！`
  - **同图高能充能态**（鸟正在本地图充能）：高亮警示红框，`☢ 区域抹消警报：暴走笼中鸟正在【当前地点】充能（剩余 N 回合）！折跃信标已受干扰锁死，请立即移动撤出本区域！`
- **接入位置**：在 [profile.htm](file:///c:/Users/nemom/Documents/GitHub/phpdts/templates/default/profile.htm)、[profile.htm](file:///c:/Users/nemom/Documents/GitHub/phpdts/templates/nouveau/profile.htm)、[profile.htm](file:///c:/Users/nemom/Documents/GitHub/phpdts/templates/mobile/profile.htm) 中紧接 `{template laika_status}` 下方加入 `{template raid_status}`。

### 4.4 BOT 气氛组三项边界收口
`$rsgame_bots = 4` 的 BOT（`type = 0, pass = 'bot'`）保留作为搜刮与战斗气氛组，一次性修好三处越界行为：
1. **真人走光／死光立即终局（`end1`）**：
   - 新增辅助函数 `raid_count_living_humans()`：`SELECT COUNT(*) FROM {$tablepre}players WHERE type=0 AND hp>0 AND pass!='bot'`。
   - 在以下三个检查点统一改用 `raid_count_living_humans() <= 0` 触发 `gameover($now, 'end1')`：
     - `raid_extract_player()`（最后一名真人撤离后，即便场上还剩存活 BOT 也立即 `end1` 完结本局）；
     - `raid_boss_map_wipe()`（充能抹消炸死最后一名真人后立即终局）；
     - `ruleset_command_end_hook()` / `include/system.func.php` 的全灭判定分支（最后一名真人在常规战斗、陷阱或毒死后，不因场上还挂着 BOT 而卡死房间等待禁区）。
2. **暴走笼中鸟不追 BOT**：
   - `raid_event_fetch_living_players()` 查询追踪候选目标时增加 `AND pass != 'bot'`，确保 `70%` 最高 RP 锁定与 `30%` 随机游走始终只针对存活真人玩家（若同图碰巧有 BOT，鸟充能抹消时照常顺手炸死同图 BOT 留尸，维持战场真实感）。
3. **BOT 不拾取封印装置部件**：
   - 在 `ruleset_itemget_hook(&$data)`（或 `bot/revbot.func.php` 拾取分支对应的 `RAIDCAGEDBIRD` 钩子）中，若 `$data['type'] == 0 && ($data['pass'] ?? '') === 'bot'` 且 `raid_get_part_id_from_item(raid_get_item_from_slot($data, 0)) !== ''`：直接将该部件原样插回当前 `$data['pls']` 的 `{$tablepre}mapitem` 并清空 BOT 的 `itm0`，使封印部件绝不会被 BOT 揣走乱跑。

### 4.5 灵子视界（`horizon = 1`）与阳光圣域（`Sun Is Shining`）交互定案
1. **灵子视界（`horizon = 1`）——保留作为遭遇喘息，抹消无视视界**：
   - 维持现行设计：暴走笼中鸟的实体 `horizon = 0`，切入灵子视界不会在探索中直接撞上她（符合表设定中作为临时避险喘息的定位）；但 `raid_boss_map_wipe($pls)` **不按 `horizon` 过滤**，同地图任何视界（`horizon = 0` 或 `1`）的存活玩家在充能归零时一律被 `state 62` 区域抹消。在回归测试中显式锁死这两条断言。
2. **阳光圣域（`Sun Is Shining`）——凑齐圣域应得的安全区奖励**：
   - 玩家能在搜打撤高压下凑齐歌唱建成阳光圣域（`$gamevars['sunisshining'][$pls]`）是应得的高光奖励：
     - **鸟不踏入圣域**：`raid_pick_boss_spawn_location()` 与 `raid_shortest_path($from, $to)` 将处于 `$gamevars['sunisshining']` 激活态的地图视作不可通行节点（若目标玩家躲在圣域内，BFS 无法抵达目标节点时，鸟自动退化为在圣域外的邻接安全节点巡弋或随机转向其他在圣域外的真人目标，绝不踏入圣域半步）。
     - **圣域建立时不吹飞容器，且正确驱离同图笼中鸟**：
       - 在 [song.inc.php](file:///c:/Users/nemom/Documents/GitHub/phpdts/include/game/song.inc.php) 建立圣域驱散同图 NPC 时，跳过 `type == 93`（`raid_is_container`）静态容器；
       - 若同图恰好有 `type == 94`（`raid_is_boss`）暴走笼中鸟（哪怕正在充能），将其驱散至非圣域安全地图的同时，调用 `raid_handle_boss_dispersed($new_pls)`：同步更新 `$gamevars['raid']['boss_pls'] = $new_pls`、若处于充能态则立刻调用 `raid_event_finish_charging()` **打断并取消本次充能**、落盘 `raid_event_save_state()`，并发出新闻与聊天播报：`耀眼的阳光冲散了高能场，暴走笼中鸟被迫中断充能，退往了【{新地点}】！`（防止鸟的实体被吹去新地图而 `gamevars['raid']['boss_pls']` 留在旧图或无预警炸毁新图）。

---

## 5. 模块四：专属成就分类「樊笼遥测」（`611` 三段升级 + `670`–`674`）、图标规格与跨模式头衔（`9401`–`9408`）

涉及文件：`gamedata/cache/achievement_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/cache/achievement_1.php`、`gamedata/cache/raid_titles.php`（新建）、`gamedata/cache/titles_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/cache/titles_1.php`、`include/game/raid_skills.func.php`（新建）、`include/common.inc.php`、`include/init.func.php`、`include/state.func.php`、`include/game/titles.func.php`、`include/game/search.func.php`、`include/game/itemmain.func.php`、`include/game/revcombat.func.php`、`include/fcg/titles.css`、`templates/default/slidingpanel.htm`、`templates/default/corpse.htm`、`templates/default/profile.htm`、`templates/nouveau/profile.htm`、`templates/mobile/profile.htm`、`img/ach/`。

### 5.1 新增成就分类 `$ach_type['raid']` 与 `611` 迁移
在 `gamedata/cache/achievement_1.php` 与 `gamedata/ruleset/RAIDCAGEDBIRD/cache/achievement_1.php` 的 `$ach_type` 中，紧接 `'laika'` 之后新增 `'raid'` 分类，并将 `611` 从 `'lifetime'` 移入 `'raid'`（避免总完成度重复计数）：

```php
'raid' => Array(
    'name' => '樊笼遥测',
    'desc' => '搜刮、折跃与高能场落点前的倒计时。这里记录在 RAID：暴走笼中鸟 的行动中带回的账页与封印记录。',
    'ach' => Array(611, 670, 671, 672, 673, 674),
),
```

### 5.2 `611` 三段升级与 `670`–`674` 成就详细定义
1. **`611` 升级为三段成长成就（解除原 `7773 => 'Lv.3 鸟类学者'` QA 头衔撞车，每段解锁更高容量的收纳袋头衔）**：

| 成就 ID / 阶段 | 阶段名 `name` | 积分门槛 | 奖励 `c1 / c2` | 解锁头衔（ID / 名称） | 阶段描述 `desc` |
| :---: | :--- | :---: | :---: | :--- | :--- |
| **`611` 阶段 1** | **初载脱出** | 结算积分 `>= 1` | `100` 积分 / `30` 切糕 | `9401` **安全撤离点** | 在 RAID：暴走笼中鸟 中完成一次有效积分结算（撤离或平息胜利，结算分 > 0）。活着带出来的东西，才真正写进你的账页。 |
| **`611` 阶段 2** | **满载而归** | 结算积分 `>= 50,000` | `200` 积分 / `60` 切糕 | `9402` **战术安全箱** | 在 RAID：暴走笼中鸟 中单局结算积分达到 `50,000` 点。沉甸甸的封存物塞满了行囊，连遥测信道都在为你的胃口报警。 |
| **`611` 阶段 3** | **盆满钵满** | 结算积分 `>= 150,000` | `350` 积分 / `100` 切糕 | `9403` **搜刮之王** | 在 RAID：暴走笼中鸟 中单局结算积分达到 `150,000` 点。风暴过境的废墟里，每一件值得带走的奇珍都姓了你的名字。 |

   - **`ach_list[611]` 结构要点**：`'lvl' => 3`，`'name' => Array('初载脱出', '满载而归', '盆满钵满')`，`'request' => '最高RAID积分：[:request:]点'`，`'title' => Array('安全撤离点', '战术安全箱', '搜刮之王')`，`'c1' => Array(100, 200, 350)`，`'c2' => Array(30, 60, 100)`。
   - **老存档无缝兼容**：已达成旧版 1 段 `611` 的账号在 `achrev[611]` 中存有 `'l' => 1, 'v' => 旧最高分`。升级 `'lvl' => 3` 后，`check_achievement_rev(611, $who)` 自然返回 `1`（阶段 1 已完成，进行中）。在 `raid_award_score_achievement($username, $score)` 中：
     - 先若 `$best_score >= 1` 幂等补发一次 `get_title('安全撤离点', $username)`（使旧版只领过 `Lv.3 鸟类学者` 的老玩家下次结算自动补齐 `9401`，不重复发 `c1/c2`）；
     - 再按阈值数组 `Array(1, 50000, 150000)` 循环推进 `$alvl`（单局直接打出 `160,000` 分的新玩家可一次连跳 3 段并完整领齐三段积分、切糕与 `9401 / 9402 / 9403` 三个头衔；全满时写入 `done_achievement_rev(611, 999, $username)`）。

2. **新增 5 项单阶段机制与高光成就（`670`–`674`）**：

| 成就 ID | 成就名 | 奖励 `c1 / c2` | 解锁头衔（ID / 名称） | 判定条件（均需本局成功**撤离 `state 63`** 或作为 **`end8` 获胜成员**存活结算） | 成就文案（严守表设定） |
| :---: | :--- | :---: | :--- | :--- | :--- |
| **`670`** | **黑箱回收员** | `150` / `45` | `9404` **黑箱估价师** | 单局亲手收纳（含结算自动收纳）至少 **`2` 件特殊宝藏**（`rarity >= 5`）并成功结算 | 在 RAID：暴走笼中鸟 中单局收纳至少 2 件特殊宝藏（★5 及以上）并成功撤离或平息获胜。封存箱深处最烫手的异常样本，从来只留给识货的人。 |
| **`671`** | **秃鹫的账本** | `150` / `50` | `9405` **遗物清点人** | 单局通过「继承RAID积分」从他人尸体上累计接管至少 **`20,000` 点**账本积分并成功结算 | 在 RAID：暴走笼中鸟 中单局通过尸体「继承RAID积分」累计取得至少 20,000 点积分并成功撤离或平息获胜。战场上没有无主的遗产，只有没来得及合上的账本。 |
| **`672`** | **在风暴落点之前** | `200` / `60` | `9406` **越笼飞鸟** | 本局曾身处暴走笼中鸟**正在充能**的常规地图并活着走出该图（随后该图实际发生了充能抹消，或本局经历过至少 1 次充能抹消），且玩家当时的 `RP >= 150`（或结算时 `RP >= 150`），最终成功结算 | 在 RAID：暴走笼中鸟 中曾自暴走笼中鸟正在充能的区域全身而退，并在高报应锁定下（RP ≥ 150）成功撤离或平息获胜。警报红光在身后吞没了整片街区，而你比落下的樊笼更快一步。 |
| **`673`** | **白色数据链** | `350` / `100` | `9407` **✦封笼执行者✦** | 达成 **`end8`（平息笼中鸟）** 队伍胜利，且本人满足 `pve_contribution >= 15,000` **或** 亲手部署过至少 `1` 件封印装置部件（`parts_deployed >= 1`） | 在 RAID：暴走笼中鸟 中亲自参与校准或部署封印部件，协助芙蓉达成【平息笼中鸟】结局。散落的笼架、锁销与校准核重新咬合，失控的风暴终于安静下来。 |
| **`674`** | **未坠的铁球** | `300` / `88` | `9408` **⚡断裂脚镣⚡** | 本局全局已发生至少 **`2` 次区域充能抹消**（`gamevars['raid']['boss_wipes'] >= 2`）的高危残局下，本人结算最终积分 **`>= 100,000`**（撤离或 `end8` 均可） | 在 RAID：暴走笼中鸟 中历经至少 2 次区域充能抹消后，仍以 100,000 点以上最终积分完成结算。沉重的铁球早已崩裂，但你依然从摇摇欲坠的战场带走了全部战利品。 |

- **局内轻量追踪字段**（均存于 `clbpara['raid']` 与 `gamevars['raid']`，无无限增长历史）：
  - `clbpara['raid']['special_stashed']`：收纳 `rarity >= 5` 宝藏件数；
  - `clbpara['raid']['corpse_Inherited_score']`：累计继承尸体积分总额；
  - `clbpara['raid']['charging_maps_visited']`：最多存 5 个曾在本局充能期间踏足并离开过的 `pls` 编号数组（当 `raid_boss_map_wipe($pls)` 实际引爆该 `$pls` 时，或玩家曾在充能期间离开过 `$pls` 时用于核验 `672`），以及 `clbpara['raid']['peak_rp']` 记录本局达到过的最高 RP；
  - `clbpara['raid']['parts_deployed']`：亲手部署封印部件数；
  - `gamevars['raid']['boss_wipes']`：本局已发生的区域抹消次数。
- **结算时机**：统一封装 `raid_settle_achievements($data, $final_score, $is_pve_win)`，在 `raid_extract_player()`（单人撤离时立即对该玩家结算）与 `raid_finish_pve_victory()`（对所有 `end8` 获胜队员立即结算）两个出口调用，无需等到整房 `gameover` 才发奖。

### 5.3 成就图标资产清单与生成规范（`img/ach/`）
复用既有 `611_0.png`、`611_1.png`，新增 **8 张 `100×100` PNG** 像素／暗黑战术插画风格图标（生成铁则：**纯画面，严禁任何文字、字母、数字、印章或外框 UI**）：
1. `img/ach/raid_N.png`（分类未完成默认图）：幽暗电子网格背景下，一只半敞开的金属信号笼与微弱的青白色遥测波形。
2. `img/ach/611_2.png`（`611` 阶段 2 满载而归）：装满发光芯片、怀表与结晶样本的战术安全箱，箱扣泛着琥珀金光。
3. `img/ach/611_3.png`（`611` 阶段 3 盆满钵满）：敞开的重型合金回收舱，溢出的高纯度星尘结晶、黑匣与金色光粒照亮暗色背景。
4. `img/ach/670_1.png`（`670` 黑箱回收员）：一枚带有青白扫描光束与裂纹封印纹章的漆黑飞行记录黑匣。
5. `img/ach/671_1.png`（`671` 秃鹫的账本）：散落战场的便携式战术终端与发光数据账页，一只暗影飞鸟羽毛掠过屏幕。
6. `img/ach/672_1.png`（`672` 在风暴落点之前）：身后爆开刺目猩红高能光柱的废墟边缘，一道疾驰跃出警戒线的青色残影。
7. `img/ach/673_1.png`（`673` 白色数据链）：三枚悬浮咬合的金属封印环（笼架、锁销、发光校准核），由纯白数据流链条贯通。
8. `img/ach/674_1.png`（`674` 未坠的铁球）：崩裂成两半的沉重黑铁脚镣与断链，裂口处迸发出苍青与金色的电弧。

### 5.4 跨模式头衔与头衔奖励技能（`9401`–`9408`）
新建 `gamedata/cache/raid_titles.php` 与 `include/game/raid_skills.func.php`，接入方式与 `laika_titles.php` / `laika_skills.func.php` 完全一致（在 `gamedata/cache/titles_1.php`、`include/common.inc.php`、`include/game/titles.func.php` 载入；`title_system < 2` 或 `!empty($c['flash'])` 时禁用技能；`RAIDCAGEDBIRD/cache/titles_1.php` 保持 `$title_system = 1` 故头衔奖励不在 RAID 本模式内破坏平衡，而在大房间及其他启用跨模式头衔的规则集中生效）。

#### （1）`9401`–`9403` 三阶升级收纳袋头衔（由 `611` 三段依次解锁）
三者共用同一套折叠收纳夹机制（`raid_skills.func.php`），仅容量随头衔等级从 `1` 格扩充至 `2` 格、`3` 格（玩家佩戴哪个头衔就启用对应格数，代码零重复）：

| 头衔 ID | 头衔名 | 技能键 | 容量 | 跨模式效果说明 |
| :---: | :--- | :--- | :---: | :--- |
| **`9401`** | **安全撤离点** | `tl_raid_pouch_1` | **`1` 格** | **【折叠收纳夹·Ⅰ】** 随身携带 **1 格**折叠收纳夹：普通状态下可随时将背包 `itm1`–`itm6` 中的非保护／非灵魂绑定道具存入夹中，或从夹中取回空背包槽（存取**不消耗行动与时间**）；**阵亡时夹内物品照常掉落在死亡地点地面**（绝不跨局保留、绝不凭空吞没战利品）。 |
| **`9402`** | **战术安全箱** | `tl_raid_pouch_2` | **`2` 格** | **【折叠收纳夹·Ⅱ】** 随身携带 **2 格**折叠收纳夹（规则同上），附赠入场金钱 `+120` 元。 |
| **`9403`** | **搜刮之王**（金色流光 CSS） | `tl_raid_pouch_3` | **`3` 格** | **【折叠收纳夹·Ⅲ】** 随身携带 **3 格**折叠收纳夹（规则同上），附赠入场金钱 `+300` 元。相当于在六格背包外多出半个随身战术包，极大缓解大房间多线合成的卡包痛点。 |

- **折叠收纳夹 UI 与安全防线**：
  - **界面入口**：在传统界面技能／头衔折叠面板（`slidingpanel.htm` / `fcg_skillpanel.htm`，与既有主动头衔技同位）展示紧凑的一行收纳夹状态与按钮（点击存入／取出走 `mode=special&command=raid_pouch_put_{slot}` / `raid_pouch_take_{idx}`）。
  - **禁存名单**：禁止存入带 `'v'`（灵魂绑定）属性物品、`fcg_phantom` 幻影物品、`raid_is_protected_item` 路线保护物品（如封印部件、折跃信标）以及空槽位；战斗中（`$action` 非空）、对话中、尸体界面中不可存取。
  - **死亡爆出闭环**：在 [state.func.php](file:///c:/Users/nemom/Documents/GitHub/phpdts/include/state.func.php) `check_death_events(&$pa, &$pd, $active)` 中（紧接天然副武器 `wep2` 掉落地面逻辑之后），若 `!empty($pd['clbpara']['raid_tl']['pouch'])`，遍历其中所有非空物品 `INSERT INTO {$tablepre}mapitem (itm, itmk, itme, itms, itmsk, itmpara, pls)` 掉落在 `$pd['pls']` 并清空 `pouch`（若死于不可留尸的机制抹杀 `state == 61` 则随背包一同销毁），确保 PvP 击杀佩戴收纳夹的对手时战利品一件不少地爆在地上。

#### （2）`9404`–`9408` 其余五项跨模式头衔

| 头衔 ID | 头衔名 | 对应成就 | 技能键与跨模式效果（严格贴合 `YELLOWKNIFE` / 大房间通用数值尺度） |
| :---: | :--- | :---: | :--- |
| **`9404`** | **黑箱估价师** | `670` 黑箱回收员 | `tl_raid_appraise`：**【黑箱拆解】** 道具发现率 `+8%`；每次在探索中捡起地面物品（`itemget`）时额外获得 `25` 元回收估价补贴（每局上限触发 `30` 次，共 `750` 元），且入场随身携带 1 个 `武器师安雅的奖赏`。 |
| **`9405`** | **遗物清点人** | `671` 秃鹫的账本 | `tl_raid_ledger`：**【战场清点】** 从他人或 NPC 尸体上拾取物品／金钱（`getcorpse`）时，恢复 `8%` 最大体力（`msp`）并额外清点出 `40` 元零散经费（每具尸体限触发 1 次，记于 `clbpara['raid_tl']['looted_pids']` 上限 24 个 ID）；尸体发现率小幅提升 `+6%`。 |
| **`9406`** | **越笼飞鸟** | `672` 在风暴落点之前 | `tl_raid_evade`：**【越笼折跃】** 移动体力消耗 `-3`（最低 `1`），基础闪避率 `+8%`；当自身处于当前禁区警告地图（下一禁区列表内）时，受到的战斗最终伤害降低 `12%` 且必定可先制脱离遭遇。 |
| **`9407`** | **✦封笼执行者✦**（青白流光 CSS） | `673` 白色数据链 | `tl_raid_seal`：**【源流校准】** 全系熟练度入场 `+18`；主动战斗或反击命中 HP 高于自身的强敌（玩家或 NPC）时，最终伤害 `+10%` 并附加一层持续 1 场的校准压制（使其造成的最终伤害 `-6%`）。 |
| **`9408`** | **⚡断裂脚镣⚡**（苍青电弧 CSS） | `674` 未坠的铁球 | `tl_raid_shackle`：**【崩裂重锤】** 攻击力 `+10%`；当你的 `RP >= 100` 时，战斗最终伤害再额外 `+8%`（越背负报应越凶悍）；且**入场时背包自动获赠 1 件灵魂绑定纪念饰品 `「崩裂的铁脚镣挂坠」`**（`ART / 效 1 / 耐 1 / 属 vZ`）。 |

- **纪念饰品 `「崩裂的铁脚镣挂坠」` 交互规格**（与 `9385` 莱卡的 `「静止的星轨挂坠」` 同构）：
  - 装备于饰品槽（`ART`）不占数值膨胀，在背包中直接点击**使用**时**不消耗物品、不推进游戏回合**，弹出一段随机抽取的表设定短句对话（共 6 句，点击「收起挂坠」返回）：
    1. `断裂的乌黑铁环入手极沉，裂口处还残留着高能场烧灼后的焦痕。`
    2. `你晃了晃半截锁链，里面早已没有困住任何飞鸟——只剩一声沉闷的金属回响。`
    3. `挂坠内侧刻着一行极细的遥测编号，那是芙蓉在风暴平息前最后一次校准的坐标。`
    4. `越是背负沉重报应的人，越能听见铁环深处细微的蜂鸣。`
    5. `曾有人试图用更重的枷锁留住失控的羽翼，最终连锁链本身也被风暴扯碎。`
    6. `指尖拂过冰冷的断口，你想起撤离信标亮起前一秒，身后整片街区化作白光的轰鸣。`
- **特殊头衔 CSS 样式**（`9403`、`9407`、`9408`）：
  - 在 [titles.css](file:///c:/Users/nemom/Documents/GitHub/phpdts/include/fcg/titles.css) 中新增 `.fcg-title-9403`（琥珀金宝藏流光）、`.fcg-title-9407`（青白源流数据流光）、`.fcg-title-9408`（苍青暗铁电弧闪烁）；
  - 同步将 `9403, 9407, 9408` 加入 [init.func.php](file:///c:/Users/nemom/Documents/GitHub/phpdts/include/init.func.php) 头衔样式白名单与三套 `profile.htm` 的 `$fcg_name_class` 数组中。

---

## 6. 涉及文件改动总览表

| 类别 | 文件路径 | 改动性质 | 核心改动内容 |
| :--- | :--- | :---: | :--- |
| **RAID 配置与缓存** | `gamedata/ruleset/RAIDCAGEDBIRD/cache/raid_1.php` | 修改 | 四档容器 `tiers`、普通宝藏稀有度分段价值、`trophy_values`、`shop_item_score_multiplier`、`rp` 可配置节、`pve` 四项新配置开关与贡献系数、`boss_action_thresholds_by_humans` |
| | `gamedata/ruleset/RAIDCAGEDBIRD/cache/gamecfg_1.php` | 修改 | `$no_destory_corpse_type = Array(93, 94);` |
| | `gamedata/ruleset/RAIDCAGEDBIRD/cache/npc_1.php` | 修改 | 为 `type 1` 红暮补充 `itm2` 高价值回收物 `执行层残余黑匣` |
| | `gamedata/ruleset/RAIDCAGEDBIRD/cache/stitem_1.php` | 修改 | 移除被封禁的废初始道具 `✦【自律AI呼唤器】` |
| | `gamedata/ruleset/RAIDCAGEDBIRD/cache/resources_1.php` | 修改 | 同步 `YELLOWKNIFE` `club 23` 资源；修正 `raid_boss_spawn` 等新闻模板带出完整地点名 |
| | `gamedata/ruleset/RAIDCAGEDBIRD/cache/{clubskills_1,dialogue_1,itmlist_1,shopitem_1,tooltip_1}.php` | 修改 | 与 `YELLOWKNIFE/cache/` 对齐 `club 23` 条目 |
| **RAID 规则集逻辑** | `gamedata/ruleset/RAIDCAGEDBIRD/include/raid.container.php` | 修改 | 四档容器差异化掉落；`RAIDT` `'itme' => $value`；掉落写入容器自身 `itm1`–`itm4`、清占位武器并留原图供 `corpse` 直拾 |
| | `gamedata/ruleset/RAIDCAGEDBIRD/include/raid.core.php` | 修改 | `trophy_values` 保底估值、`raid_shop` 防套利、存活真人数统计辅助函数 |
| | `gamedata/ruleset/RAIDCAGEDBIRD/include/raid.routes.php` | 修改 | 撤离与 `end8` 自动收纳包内 `RAIDT`；收纳与舔包可配置涨 RP；PvE 材料遥测地点提示、可堆叠材料折算与防死锁补投；`allow_treasure_conversion` / `forbid_warp_with_seal_parts` / `forbid_warp_during_local_charge` 三个开关；`end8` 计入 `pve_contribution` 与部署奖励；`611` 三段与 `670`–`674` 结算 |
| | `gamedata/ruleset/RAIDCAGEDBIRD/include/raid.event.php` | 修改 | `boss_action_threshold` 真人数分档；全节点 `addnews` + `systemputchat` 带地点播报；抹消清理 `hp <= 0` 空箱壳；排除 BOT 追踪；`Sun Is Shining` 避障与被驱散时打断充能同步 `boss_pls` |
| | `gamedata/ruleset/RAIDCAGEDBIRD/include/ruleset.func.php` | 修改 | 真人归零立即 `end1`；BOT 摸到封印部件原位放回地面；容器击杀 RP 覆盖；商店购入标记钩子 |
| **公共引擎轻接点** | `include/game/itemmain.func.php` | 修改 | `itembuy()` 支持规则集商店标记钩子；`itemget()` / `getcorpse()` 接入 `tl_raid_appraise` 与 `tl_raid_ledger` |
| | `include/game/song.inc.php` | 修改 | `Sun Is Shining` 驱散 NPC 跳过 `type 93` 容器，驱散 `raid_is_boss` 时回调 `raid_handle_boss_dispersed()` |
| | `include/state.func.php` | 修改 | `check_death_events()` 玩家阵亡时将 `clbpara['raid_tl']['pouch']` 物品爆落地面；`get_killer_rp()` 支持容器 RP 配置 |
| | `include/system.func.php` | 修改 | `RAIDCAGEDBIRD` 全灭判定按非 BOT 真人存活数检查 |
| **成就、头衔与界面** | `gamedata/cache/achievement_1.php`、`gamedata/ruleset/RAIDCAGEDBIRD/cache/achievement_1.php` | 修改 | 新增 `'raid'`（樊笼遥测）分类，迁移并升级 `611` 为三段，新增 `670`–`674` |
| | `gamedata/cache/raid_titles.php`（新建）、`gamedata/cache/titles_1.php` | 新增/修改 | 注册 `9401`–`9408` 头衔与说明 |
| | `include/game/raid_skills.func.php`（新建）、`include/common.inc.php`、`include/game/titles.func.php`、`include/init.func.php`、`include/fcg/titles.css` | 新增/修改 | 实现 `9401`–`9408` 跨模式头衔效果、折叠收纳夹存取指令、铁脚镣挂坠对话及 `9403/9407/9408` CSS |
| | `templates/default/raid_status.htm`（新建）、`templates/{default,nouveau,mobile}/profile.htm`、`templates/default/slidingpanel.htm` | 新增/修改 | 仅限同图的暴走笼中鸟警报条；折叠收纳夹操作栏；头衔名特殊样式类 |
| | `img/ach/{raid_N,611_2,611_3,670_1,671_1,672_1,673_1,674_1}.png` | 新增 | 8 张 `100×100` 无字 PNG 成就图标 |
| **回归测试与文档** | `gamedata/ruleset/RAIDCAGEDBIRD/tests/raid_ruleset_test.php` | 修改 | 扩充全部 v2 新增机制与边界回归用例 |
| | `doc/YYYYMMDD-HHMMSS-raid-cagedbird-v2.txt` | 新增（实装时） | 改动说明、验证步骤与已知限制 |

---

## 7. 回归测试扩充清单（`raid_ruleset_test.php`）

实装阶段在现有 `gamedata/ruleset/RAIDCAGEDBIRD/tests/raid_ruleset_test.php` 基础上增补以下自动化行为断言（不另建测试框架）：
1. **容器直拾与四档分化**：击破 `sub 0..3` 容器后战利品位于容器 `itm1`–`itm4` 且 `pls` 留在原地、`wep` 已清空、`RAIDT` 的 `itme === value`；抹消地图后 `hp <= 0` 已开启容器被清至 `pls = 254` 而 `hp > 0` 未开启容器保留。
2. **经济防线与 RP 配置**：`trophy_values` 保底分生效；带 `raid_shop` 标记的商店购入品收纳为 `0` 分（或拒绝收纳）；撤离与 `end8` 前背包内未收纳 `RAIDT` 自动入账；`rp` 配置项准确增减玩家 RP，设为 `0` 时不涨。
3. **PvE 开关、遥测与贡献分**：`raid_pve` 任务描述列出当前安全地点提示；堆叠材料按件数正确折算；材料被抹消跌破 `1.25×` 缺口时自动补投；`allow_treasure_conversion` 开关切换验证；携带封印部件与本地图充能期间无法折跃进【代码源流】；`end8` 最终分正确计入 `pve_contribution` 与 `parts_deployed * 10000`。
4. **BOSS 动态步频、播报、BOT 与圣域**：`1/3/5/7` 名存活真人分别对应阈值 `2/3/4/5`；`spawn/move/charge/wipe` 均同时产生含地点名的 `news` 与 `chat`；场上仅剩 BOT 时立即 `end1`、鸟不追 BOT、BOT 摸到封印部件放回地面；`horizon = 1` 不触发直接遭遇但仍被充能抹消；`Sun Is Shining` 圣域地图不被鸟踏入，在充能图唱出圣域时鸟转移 `boss_pls` 并取消充能。
5. **成就与头衔闭环**：`611` 老存档 `l = 1` 升级 `lvl = 3` 后幂等补发 `9401` 且跨 `50,000 / 150,000` 正确推进至阶段 2/3；`670`–`674` 在撤离与 `end8` 下各自触发且不重复发奖；`9401`–`9403` 折叠收纳夹存取不耗回合且阵亡时全部爆落地面。
