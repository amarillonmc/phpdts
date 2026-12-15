# BUILD：重构湾城 — 异色箱庭筑城模式、伴生小种火与跨局产出系统 HANDOFF

更新：2026-12-03。适用：常磐版 PHPDTS（当前基线分支：`nouveau`）。  
定位：与 `FCG`（种火收集游戏）同级的跨局持久化异色模式设计交接规格。本阶段仅交付 `doc/archive/design/build_baycity_handoff.md`，不改动任何线上运行代码。

---

## 1. 基线、范围与已拍板核心决议

### 1.1 玩家体验闭环与架构边界
- **模式名称与入口**：RuleSet 代号为 **`BUILD`**，展示名称 **`BUILD：重构湾城`**（终端加载彩蛋副标题：*Bay-city Unallocated Instance Layout Daemon*）。入口形态与 `FCG` 完全一致：
  1. 顶栏导航入口（`build.php`，覆盖 `default` / `nouveau` / `mobile` 三套模板）；
  2. `gamedata/ruleset/ruleset_config.php` 注册 `0` 切糕特殊模式 `'BUILD'`，创建或进入该模式房间时经钩子直接跳转 `build.php`。
- **数据库与持久化范围（遵循 `AGENTS.md` 最小改动原则，零新建业务表）**：
  - 仅在 `{$gtablepre}users` 表按需惰性补齐 **`citydata MEDIUMTEXT NULL`** 单列（与现有 `fcgdata`、`boons`、`paperdoll` 完全同构）。
  - 扣减 `credits2`（切糕）、发放真切糕低保与更新 `citydata` 均在同一条 `UPDATE {$gtablepre}users` 条件语句内原子提交，兼容现有 MyISAM 部署。
  - 无后台常驻守护进程或定时任务：城内所有被动产出均基于存档内的 `last_claim_ts` 与请求时间 `$now` 按时间差懒结算。
- **看板娘与伴生小种火分层**：
  - 模式引导与精钻柜台继续由 **埃尔文·露比**（`img/redaiphoto.jpg`）与 **保琳·斯诺**（`img/blueaiphoto.jpg`）主持。
  - 伴生小种火设定为比 `FCG` 牌手更微型的底层算力碎片：常规个体（`N / R / SR`）内置数据库仅容纳一个多语种人类名字词元，以 29 字母**种火语密码**编码显示（支持玩家自定义本地括号备注）；高罕贵个体（`SSR`）采用 `✦[抽象心境]的[真实火态]` 命名（与 `FCG` 既有 26 位种火牌手零重名）。
- **四大反哺主游戏产出**：
  1. **真切糕低保（`users.credits2`）**：全城共享每日与离线储量硬封顶，防止大额切糕存量复利印钞；高阶商业转产本模式专属预算 **`区块算力（budget）`**。
  2. **跨局赐福（`users.boons`）**：按 `N / R / SR / SSR` 四档产出属性、熟练、金钱、开局道具与单局一次性词条。**每次常规大房间（`groomid === 0`）入场仍严格最多消耗 1 份**；未建造城内【战备仓储中心】时直接推入 `users.boons` 队尾，建造升级仓库后可暂存城内、自由挑选装填顺序或拆解低阶赐福。
  3. **玩家纸娃娃限定部件（`users.paperdoll`）**：保持与 Selfy 美术隔离，为现有 `110×160` 纸娃娃系统新增默认锁定的湾城限定部件池，由商业建筑与奇观掉落解锁。
  4. **专属成就（`661`–`664`）与大房间无惩罚机制头衔（`9361`–`9364`）**：包含可将玩家设为看板秘书的独一无二 Selfy 小种火带入大房间角落随行修装备、省合成辅材的【伴生筑梦师】等 4 项头衔，并预留未来**账号展柜系统**只读快照字段（不做玩家间交易）。

---

## 2. 外部美术资源与渲染缓存架构规格

### 2.1 `ピクセル シティマップ` 离线切图与服务端 `GD` 全景压制
本机源素材位于 `D:\Downloads\ピクセル シティマップ`（共 46 套、`2:1` 等距微缩像素图块）。实测单张 PNG 多为同一建筑 4 朝向或多子件排布画布，且素材使用规约（`お読み下さい.txt:31-33`）禁止直接公开分发单件透明背景零件，要求**组合 10 个以上部件且背景不透明**方可视作合规作品展示。

1. **离线一次性预处理脚本（`tools/slice_city_assets.php` 或 Python 脚本，开发期执行一次）**：
   - 扫描源目录，按连通非透明像素簇裁切独立子件，计算等距底边中心锚点（`anchor_x, anchor_y`），输出至站点**非公开读取**或带 `.htaccess` / Nginx 禁直链保护的资源包目录 `gamedata/build_assets/`（附索引清单 `gamedata/build_assets/manifest.json`）。
   - 将图块按占地规格归一为三档标准街区菱形网格（单格基础菱形建议 `128×64` px）：
     - `1×1`：小商店、便利店、户建群、公寓、中密度写字楼、单栋校舍、派出所、消防署、小公园、初级仓库（`工場 A05/A04`）。
     - `1×2` / `2×2`：百货大楼（`デパートA/B`）、超高层写字楼、塔楼公寓、大型物流仓（`工場 A01`）、铁路/公交枢纽站、完整中小学。
     - `2×3` / `3×3`：完整大学校园、田径竞技场、大型河岸生态园区。
2. **服务端 `GD` 合成与单文件覆写（`include/build/city_render.php`）**：
   - 仅当玩家的网格扩圈、建筑摆放/升密/合体发生实际变更时，按画家算法（从后排 `(0,0)` 至前排 `(N-1,N-1)`）在**不透明底图画布**上依次绘制：远景山坡/草地底板 ➔ 岚江水系（`5×5` 起显露）➔ 自动生成的格间柏油道路、斑马线、路灯与行道树 ➔ 各建筑地皮、主楼与随星级递增的附属装饰件（遮阳棚、招牌、车辆、绿植，整图恒定 ≥15 个部件且无透明穿透）。
   - 输出并原地覆写至 `.gitignore` 忽略目录 `gamedata/city_cache/city_{uid}.png`（每名玩家恒定仅占 `1` 张约 `50~120 KB` 的 PNG，零历史废图堆积），同时记录布局哈希 `layout_rev` 供前端 `?v={layout_rev}` 刷新缓存。
   - **环境依赖提示**：仓库现有 `Dockerfile:3` 仅安装了 `mysqli`，部署容器镜像时须同步开启 `gd` 扩展（`docker-php-ext-install gd`）。

### 2.2 `Selfy Atelier` 对接、原生 PHP `SF1-` 遗传编码与两槽位缓存代理
核对 `D:\Dropbox\EmSelfy 1.0` 源码确认：
- `POST /api/random-look`（`catalog.py:488-530`）为内存 SQLite 毫秒级查询，自动过滤缺失 SWF 并做同色系协调；传入 `{"items":{}, "locked":["bg"]}` 即可保证背景槽留空（人物透明底）。
- `GET /api/v1/render?code=SF1-...`（`render_api.py:161-234`、`image_api.py:97-123`）未命中内存缓存（上限仅 96 张 / 24 MiB）时会冷启动无头 Chromium 跑 Ruffle 截图（耗时 2~5s），且 `SceneRenderer` 采用非阻塞 `BoundedSemaphore(2)`——**第 3 个并发请求立即返回 `HTTP 429`**。

为彻底消除十连抽卡顿、`429` 报错与远端硬盘废图堆积，采用以下三段式设计：

1. **存档只存 `SF1-` 文本码（唯一真源）**：
   - 每只伴生小种火在 `citydata` 中仅保存约 40~76 字符的 `SF1-...` 分享码与基因元数据。任何磁盘图片均为纯缓存，即使迁移服务器清空缓存目录也可无损按码重绘。
2. **抽卡与二合一遗传合成全程零渲染阻塞**：
   - **钻探抽卡时**：仅请求 `POST {SELFY_BASE_URL}/api/random-look`（超时设 3s；若远端 Selfy 服务瞬时不可达，回退使用 `include/build/selfy_seeds.php` 预置的 200 组已校验部件池在本地随机组合并编码 `SF1-`，保证抽卡永不中断）。
   - **种火二合一遗传合成时**：直接在 PHP 本地解码双亲 `SF1-`、按槽位遗传并编码子代 `SF1-`（`0ms`，无需请求远端）。与 `share_code.py:9-68` 完全字节兼容的 PHP 实现规格如下：

```php
const BUILD_SELFY_SLOTS = array(
    'hair','face','top','bottom','coat','shoe','hat',
    'accef','accen','acceh','back','bg','fg','ffg','motion'
);

function build_selfy_encode(array $items): string {
    $mask = 0;
    $body = '';
    foreach (BUILD_SELFY_SLOTS as $idx => $slot) {
        if (isset($items[$slot])) {
            $id = (int)$items[$slot];
            $min = ($slot === 'motion') ? 0 : 1;
            if ($id < $min || $id > 2147483647) throw new InvalidArgumentException('Invalid Selfy item: '.$slot);
            $mask |= (1 << $idx);
            $body .= pack('N', $id);
        }
    }
    $packet = pack('n', $mask) . $body;
    $raw = $packet . pack('N', crc32($packet));
    return 'SF1-' . rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

function build_selfy_decode(string $code): array {
    $code = trim($code);
    if (strlen($code) > 92 || !preg_match('/\ASF1-([A-Za-z0-9_-]{8,})\z/i', $code, $m) || strlen($m[1]) % 4 === 1) {
        throw new InvalidArgumentException('Invalid SF1 code');
    }
    $raw = base64_decode(strtr($m[1], '-_', '+/') . str_repeat('=', (4 - strlen($m[1]) % 4) % 4), true);
    if ($raw === false || strlen($raw) < 6) throw new InvalidArgumentException('Corrupted SF1 payload');
    $packet = substr($raw, 0, -4);
    if (pack('N', crc32($packet)) !== substr($raw, -4)) throw new InvalidArgumentException('SF1 checksum mismatch');
    $mask = unpack('n', substr($packet, 0, 2))[1];
    $count = substr_count(decbin($mask), '1');
    if (($mask >> 15) !== 0 || strlen($packet) !== 2 + 4 * $count) throw new InvalidArgumentException('Invalid SF1 mask');
    $items = array();
    $offset = 2;
    foreach (BUILD_SELFY_SLOTS as $idx => $slot) {
        if ($mask & (1 << $idx)) {
            $items[$slot] = unpack('N', substr($packet, $offset, 4))[1];
            $offset += 4;
        }
    }
    return $items;
}
```

3. **轻量图片代理与自动回收（`build_avatar.php?code=SF1-...`）**：
   - 校验 `build_selfy_decode($code)` 合法且不含 `bg`（若含则剥离规范化）；计算 `sha1($canonical_code)`，分片缓存路径为 `gamedata/selfy_cache/{前2位}/{sha1}.webp`（若环境 `GD` 不支持 WebP 则存 `.png`）。
   - 命中本地缓存时直接输出并附带 `Cache-Control: public, max-age=31536000, immutable`（支持 `ETag` `304`）。
   - 未命中时获取两槽位文件锁（`gamedata/selfy_cache/render_slot_0.lock` 或 `render_slot_1.lock`，阻塞等待上限 8s），携带可选 `X-Selfy-Token` 请求 `{SELFY_BASE_URL}/api/v1/render?code=...`（遇 `429` 休眠 `400ms` 重试 1 次），用 `GD` 等比缩放到 **`260×380`**（单张仅 `15~25 KB`）后原子写入缓存目录。
   - **即时垃圾回收**：当伴生小种火在二合一合成中被消耗或被主动遣散时，若该 `SF1-` 码未被当前账号其他存活种火或展柜引用，直接 `unlink()` 对应缓存文件；每次新写入缓存时以 `1%` 概率检查缓存总目录大小，若超过 `300 MB` 按 `fileatime` 淘汰最旧文件。

---

## 3. 玩法数据与数值框架规格

### 3.1 地块扩圈阶梯与货币参数
- **初始存档状态（`build_new_account()`）**：
  - `grid_size = 3`（`Build 0.09`），中心 `(1,1)` 预置唯一建筑【钻探基准桩】，赠送初始 `1×1` 小商店 1 座、伴生 `N` 级小种火 1 只、初始 `budget = 150`。
- **逐级扩圈配置**：
  - `3×3 (Build 0.09)` ➔ `4×4 (Build 0.16)`：消耗 `1,200 budget`
  - `4×4 (Build 0.16)` ➔ `5×5 (Build 0.25)`：消耗 `4,500 budget`（解锁东侧岚江水岸格）
  - `5×5 (Build 0.25)` ➔ `6×6 (Build 0.36)`：消耗 `15,000 budget`（解锁北侧山坡格）
  - `6×6 (Build 0.36)` ➔ `7×7 (Build 1.04b6)`：消耗 `45,000 budget`（满级 49 格，触发成就 `664` 前置条件）
- **真切糕低保封顶参数（写入配置文件 `gamedata/cache/buildcfg_1.php` 便于随时调频）**：
  - 【钻探基准桩】基础产率：`0.25` 切糕/小时（`6` 切糕/天）；每座入驻种火的商业建筑按星级提供 `+0.10 ~ +0.40` 切糕/小时。
  - **全城真切糕硬上限**：最高结算产率封顶 **`1.20` 切糕/小时（即每日封顶 `28` 切糕）**，未收取的真切糕储量池满 `24` 小时（即最多攒 `28` 切糕）暂停累加，收取时向下取整入账 `users.credits2` 并保留小数余数。
- **双钻探卡池定价（单抽均固定给 `1 建筑部件 + 1 伴生小种火`）**：
  - **浅层常规钻探**：每日首抽免费（按 `date('Y-m-d', $now)` 刷新），之后每次消耗 `200 budget`（随当日已抽次数温和递增或恒定可配）。建筑出 `Lv.1` 六大家族基础件；种火权重 `N 72% / R 24% / SR 4%`。
  - **深层定向精钻**：单抽 **`30` 切糕**（五连 9 折 `135` 切糕，十连 8 折 `240` 切糕，沿用 `fcg_buy` 折扣公式）。建筑出稀有配色 `Lv.1~Lv.2` 部件或【战备仓储中心】；种火权重 `R 62% / SR 32% / SSR 6%`（十连保底至少 1 只 `SR+`）。

### 3.2 核心模块、六大建筑家族 × 五色变异与五座地标奇观
- **唯一核心与功能模块**：
  - `core_council`【钻探基准桩 → 湾城理事厅】（`1×1`，不可拆除，随扩圈升至 Lv.5）：提供保底真切糕与全城基础算力（`15 ~ 80 budget/h`）。
  - `func_warehouse`【战备仓储中心】（`1×1`，Lv.1~Lv.4，Lv.4 可选扩为 `1×2`）：
    - 未建造时：收获 Boon 直接校验并追加至 `users.boons` 队尾（若 `users.boons` 已满 10 份则提示先入场消耗或建造仓库）。
    - 建造后：城内 Boon 暂存容量依次为 **`4 / 8 / 16 / 30` 格**；提供 `arm_boon`（将指定城内 Boon 移至 `users.boons` 队首供下局大房间使用）、`unarm_boon`（从 `users.boons` 撤回城内仓）与 `scrap_boon`（拆解不需要的 Boon 返还 `50 / 120 / 300 / 800 budget`）。入驻种火每点「统筹」延长全城建筑离线满仓上限 `+6` 分钟（默认基础离线满仓为 `12` 小时，最高延长至 `36` 小时）。
- **六大产出建筑家族与五色入驻变异规则**：
  - **同格升密**：同家族、同尺寸（`1×1`）、同等级（Lv.1~Lv.3）的任意两座建筑 + 少量 `budget` 即可二合一升至下一级（最高 Lv.4 高密度形态），基础算力与 Boon 充能速度按 `1.0x / 1.8x / 3.0x / 4.8x` 成长。多余建筑拆解返还 `60 budget × 等级`。
  - **五色入驻变异表**（⚪`W` / 🔴`R` / 🟡`Y` / 🟢`G` / 🔵`B`）：
    1. `shop` **商业街区**：主产 `budget` + 真切糕低保增速 + 纸娃娃解锁进度 + 经济补给 Boon（`W` 上下装纸娃娃与防具强化 Boon / `R` 高恢复料理与怒气 Boon / `Y` 切糕低保效率翻倍与启动资金折扣 Boon / `G` 急救解毒与生命 Boon / `B` 发型饰品纸娃娃）。
    2. `edu` **文教院所**：主产熟练与技艺 Boon（`W` 投爆熟与合成省材词条 / `R` 殴斩熟与攻击词条 / `Y` 射熟与开局探测器词条 / `G` 体力上限与开局习得随机歌曲词条 / `B` 灵熟与属性减伤词条）。
    3. `res` **居住社区**：主产稳定 `budget` + 生存防护 Boon + 提高日常小事件率（`W` 防御护甲 Boon / `R` 十字邻接建筑产速 `+10%` / `Y` 陷阱规避与致死保命 Boon / `G` 高额命体 Boon 且日常事件率翻倍 / `B` 收菜时 `2%` 概率诱发 1 只野生 `N/R` 小种火来投）。
    4. `office` **办公与通信**：最高单位面积 `budget` 产出 + 电子情报 Boon（`W` 电子配件道具 Boon / `R` 开局初始经验微增 Boon / `Y` 周围商业街 `budget` 产率 `+20%` / `G` 全属性均衡小幅 Boon / `B` 免疫一次异常状态特殊 Boon）。
    5. `civic` **市政与交通**：邻接加成 + 制式支援 Boon（`W` 制式防具器械 Boon / `R` 爆炸火焰抗性 Boon / `Y` 周围建筑离线仓容 `+50%` 及前 30 步移动省体力 Boon / `G` 首次包扎伤口免体力 Boon / `B` 对高危 NPC 一次性减伤护符 Boon）。
    6. `park` **生态与文体**：周围建筑「巧思」加成 + 气运全能 Boon（`W` 六系全熟均衡 Boon / `R` 暴击率微调 Boon / `Y` 随机礼袋道具 Boon / `G` 天然食材与移动微回血 Boon / `B` 全城巧思 `+10%` 光环与御神签随机高阶 Boon）。
- **五座湾城地标奇观（多格合体 · 多工位种火入驻）**：
  1. `wonder_underlink` **【「下层」地下商业街】**（占地 `2×2`，工位 `2`；配方：`Lv.3 shop + Lv.3 civic + 2,000 budget`）：纸娃娃限定件掉率 `×2`；入驻含 `Y+B` 双色时，每次凝结 Boon 生成 2 份供二选一入仓。
  2. `wonder_azure_bridge` **【天青大桥枢纽】**（占地 `2×2`，工位 `2`，需 `5×5` 临水格；配方：`Lv.3 civic + Lv.3 office + 3,500 budget`）：全城建筑产速 `+15%`，一键归集日常事件，解锁机动系 `SSR` Boon。
  3. `wonder_estuary` **【岚江口生态再造区】**（占地 `2×2`，工位 `2`，需 `5×5` 临水格；配方：`Lv.3 park + Lv.3 res + 3,500 budget`）：种火遗传合成时子代三维保底取双亲较高值并 `+2`，解锁生机系 `SSR` Boon。
  4. `wonder_xuanwu` **【玄武数据公园】**（占地 `3×3`，工位 `3`，需 `6×6`；配方：`Lv.3 park + Lv.3 office + Lv.3 shop + 10,000 budget`）：全城 `budget` 总产率 `+30%`，入驻 3 只异色种火时可周期性凝结 `SR / SSR` 规则型 Boon。
  5. `wonder_jishan` **【寂山书院总院】**（占地 `3×3`，工位 `3`，需 `7×7` 临坡格；配方：`Lv.3 edu + Lv.3 park + Lv.3 res + 15,000 budget`）：全城巧思判定大幅提升，可凝结大师级 `SSR` Boon，落成解锁成就 `664` 与头衔 `9364`。

### 3.3 伴生小种火：种火语命名库、三维属性与 10 条天赋词条
- **常规种火（`N / R / SR`）名字编码规则**：
  - 维护 `include/build/names_pool.php`（涵盖英/法/德/日罗马音/希腊拉丁转写/中文拼音共 240 个拉丁字母名字，仅使用 `a-z` 及 `é è œ`）。
  - 抽卡生成时随机取底名 `$plain`，经官方单表密码映射为展示真名（严禁在前端 JSON 直接下发明文 `$plain`，保留玩家自行破译乐趣）：
    `a→Α b→Η c→Λ d→Ρ e→Ψ f→Ω g→Μ h→Д i→В j→Ξ k→Ё l→Й m→П n→Х o→Ж p→Ы q→К r→Т s→Ц t→Щ u→И v→Л w→О x→Ф y→Δ z→Θ é→Ю è→Ъ œ→Э`
  - 玩家可为任意种火设置 1~12 字的本地备注昵称 `memo`。
- **`SSR` 具名级种火名册（共 10 位，每色 2 位）**：
  - `W`：`✦栖居的烟火`、`✦警醒的烽火`
  - `R`：`✦奔忙的野火`、`✦温存的炭火`
  - `Y`：`✦贪欢的狐火`、`✦守夜的渔火`
  - `G`：`✦微明的烛火`、`✦安眠的余火`
  - `B`：`✦叩问的星火`、`✦浮游的香火`
- **经营三维与遗传成长**：
  - `output`（干劲：每点提升驻留建筑产速 `+2%`）、`craft`（巧思：提升高罕贵 Boon 及纸娃娃触发权重）、`order`（统筹：提升离线仓容与邻接辐射）。
  - 初始区间：`N (4~8)`、`R (8~14)`、`SR (14~22)`、`SSR (24~32)`；同阶二合一合成升代数（`gen + 1`，上限 `5` 代），三维取双亲均值 `×1.25`（若有【岚江口生态再造区】则取双亲最大值 `+2`）；第 3 代及以上 `SR` 合成有 `15%` 概率跃迁觉醒为对应颜色的 `SSR` 具名真火。
- **10 条天赋词条键名与效果（`N` 带 0~1 条，`R` 带 1 条，`SR` 带 2 条，`SSR` 带 2 条 + 专属 `resonance`）**：
  - `early_shift`【早班先锋】：干劲 `+25%`，单建筑储量上限 `-20%`
  - `night_watch`【夜班值守】：单建筑离线储量上限 `×2`
  - `perfectionist`【完美主义】：产速 `-15%`，产出 Boon 升档概率 `+35%`
  - `neighborly`【街坊热心肠】：十字相邻建筑共享自身 `25%` 干劲与巧思
  - `multicolor`【异色搭档】：多工位建筑内每有 1 只异色同伴，自身三维 `+20%`
  - `mannequin`【橱窗模特】：入驻商业建筑时，玩家纸娃娃限定部件掉率 `×2`
  - `abacus`【账房小算盘】：每次收取该建筑额外产出 `1` 切糕（仍计入全城每日 `28` 切糕硬封顶）
  - `quartermaster`【仓管强迫症】：入驻【战备仓储中心】时，Boon 仓库容量额外 `+4`
  - `foreman`【工地监工】：入驻建筑执行「同格升密」时算力消耗 `-20%`
  - `resonance`【幻境共鸣】（`SSR` 固有）：入驻建筑同时获得本色变异与玩家自选第二种颜色的副产倾向

---

## 4. 逐文件现状与改法规格（含源码行号锚点）

### 4.1 跨局赐福扩展（`include/account_rewards.func.php` & 大房间钩子）
- **现状核对**：
  - `include/account_rewards.func.php:66-77` 的 `account_boon_validate($boon)` 目前仅接受 `array('name'=>string, 'stats'=>array(...))`，且要求 `stats` 非空；
  - `include/account_rewards.func.php:214-247` 的 `account_boon_enter($uid, &$player)` 在 `valid.php:379`（仅 `groomid === 0` 且无 `ruleset_valid_page_hook`）锁表弹出队首 1 份，将属性写入 `$player` 并记录 `$para['entry_boon'] = $boon`。
- **改法规格（100% 向后兼容旧邮件赐福与既有回归测试）**：
  1. 在 `account_boon_validate($boon)` 中保留原有 `name` 校验，允许 `stats`、`item`、`perk` **三者至少有一项非空**（原有仅传 `stats` 的调用完全不受影响）：
     - `rarity`（可选）：`'N'|'R'|'SR'|'SSR'`。
     - `item`（可选数组）：`array('itm'=>string, 'itmk'=>string, 'itme'=>int, 'itms'=>int|string, 'itmsk'=>string, 'soulbound'=>bool)`，仅允许白名单内的补给、工具、技能书与绑定半成品（严禁解除钥匙等结局道具）。
     - `perk`（可选字符串枚举）：
       - `'mix_boost_3'`：本局前 3 次合成成品效果与数字耐久 `+15%`（在 `include/game/itemmix.func.php:385` 成品生成处读取 `$clbpara['entry_boon_perk']` 递减计数）；
       - `'shop_discount_85'`：本局商店购物价格 `×0.85` 向上取整；
       - `'rand_song'`：入场从 `$songlist` 随机习得 1 首未掌握歌曲并 `+30` 歌魂上限；
       - `'free_bandage_2'`：本局前 2 次包扎伤口免消耗体力并清除全部普通异常；
       - `'immune_inf_1'`：本局首次受到异常状态附着时自动免疫抵消；
       - `'radar_3'`：本局提供 3 次场外模糊探知存活角色/高危 NPC 所在区域的指令次数；
       - `'skillpts_3'`：入场 `skillpoint + 3`；
       - `'escape_doll_1'`：本局首次在战斗中承受非抹杀（无 `gg_flag`）致死伤害时，强制保留 `1` 点生命并在战后紧急脱离至随机非禁区地点（在 `include/game/revcombat.func.php` 致死结算前判定，与 `flash_skills` 护主同层且不重复消耗）。
  2. 在 `account_boon_enter()`（`account_rewards.func.php:229-244`）中：
     - 若存在 `$boon['item']`，从背包槽 `itm6` 向 `itm1` 查找首个空槽（`empty($row['itms'.$s])`）放入该物品（若 `soulbound` 为真则写入 `itmpara{$s}` 灵魂绑定标记防丢弃转让；若 6 格全满则保留该赐福不弹出或存入安全提示，推荐从 `itm6` 空位注入，常规入场初始仅占 `itm1`、`itm2`，`itm3`~`itm6` 必有空位）。
     - 若存在 `$boon['perk']`，将其写入 `$para['entry_boon_perk']`（如 `rand_song` 与 `skillpts_3` 直接在入场变更数组 `$changes` 中生效）。
  3. 在 `account_boon_describe($boon)`（`account_rewards.func.php:179-184`）中同步拼接 `item` 与 `perk` 的中文简述，使 `user.php:253` 账号资料页的待用赐福队列展示自动兼容。

### 4.2 玩家纸娃娃限定解锁部件支持（`include/paperdoll.func.php` & `gamedata/paperdoll/catalog.json`）
- **现状核对**：`include/paperdoll.func.php:59-73,136-164` 当前校验 `users.paperdoll` JSON 结构为 `{free_used, revision, classic, hair, top, bottom, accessories}`，每次更换部位按 `changed * unit_price (20)` 扣切糕。
- **改法规格**：
  1. 在 `gamedata/paperdoll/catalog.json` 新增湾城三套限定部件（学园风、下层街头风、理事会纪念配饰，共 12 件），每件附加字段 `"unlock_only": true, "source_label": "重构湾城限定"`，并配齐 `110×160` 白模 PNG 至 `img/paperdoll/`。
  2. 在 `paperdoll_load()` 与 `paperdoll_default()` 中向后兼容保留可选数组字段 `'unlocked' => array()`（存已解锁部件 `id` 字符串列表，由 `BUILD` 掉落时通过同一条件更新追加至 `users.paperdoll`）。
  3. 在 `paperdoll_save()` 中：若玩家选用了带 `"unlock_only": true` 的部件，服务端校验 `in_array($part['id'], $old['unlocked'], true)`，未解锁则抛 `InvalidArgumentException('该限定部件需在「BUILD：重构湾城」中解锁。')`；且**切换至已解锁的 `unlock_only` 部件不计入 `$changed` 收费件数**（免费换穿战利品，同时完整保留 `unlocked` 数组写回数据库）。

### 4.3 专属成就（`661`–`664`）与 4 个大房间头衔技能（`9361`–`9364`）
1. **成就注册（`gamedata/cache/achievement_1.php:156` 之后）**：
   - `661` **【破土动工】**：首次在 `BUILD：重构湾城` 将地块扩建至 `4×4`（奖励：`100` 积分、`30` 切糕、解锁头衔 `9361`【区划监理】）。
   - `662` **【万家灯火】**：首次合体落成任意 `2×2` 湾城地标奇观（奖励：`200` 积分、`50` 切糕、解锁头衔 `9362`【霓虹造景师】）。
   - `663` **【薪火相传】**：培育出第 3 代及以上伴生小种火，或拥有任意 `SSR` 具名种火（奖励：`200` 积分、`60` 切糕、解锁头衔 `9363`【伴生筑梦师】）。
   - `664` **【重构湾城】**：地块满扩至 `7×7 (Build 1.04b6)` 且落成至少 1 座 `3×3` 奇观（奖励：`500` 积分、`120` 切糕、解锁头衔 `9364`【1.04b6 建筑师】）。
2. **头衔与大房间技能定义（新建 `gamedata/cache/build_titles.php` 与 `include/game/build_skills.func.php`，仿照 `flash_titles.php` 与 `flash_skills.func.php`）**：
   - 在 `include/account_rewards.func.php:11` 与 `include/game/titles.func.php:91` 同步引入 `build_titles.php`。
   - **`9361`【区划监理】（`tl_build_turf`）**：在 `search.func.php` 室内/街区地图列表（`pls` 属于 `array(1,2,5,6,11,14,17,19,21,25,27,28,30,31,32)`）探索时物品发现率小幅加成；遭遇非直死地图陷阱时有 `35%` 概率直接拆解免伤并获得 `80~180` 元。
   - **`9362`【霓虹造景师】（`tl_build_kiosk`）**：每局 2 次场外消耗 `20` 怒气呼叫空投，获得灵魂绑定的『湾城特制热便当』（`HH` 命体双回，效果值 `180 + 30 × 商业街最高等级`，上限 `300`，耐久 `2`）。
   - **`9363`【伴生筑梦师】（`tl_build_companion`）**：`valid.php:368` 入场初始化时读取玩家 `users.citydata` 中当前设定的看板秘书种火（快照其 `sf1_code`、种火语名字与备注名存入 `$clbpara['build_sec']`；若尚未设置则生成默认工火快照），前端在大房间左下角渲染其 `build_avatar.php?code=...` 小立绘挂件。每累计移动/探索 `12` 次（挂接 `search.func.php:533`），若手持武器或身着防具为有限数字耐久则自动修补 `+3` 点耐久（不超过初始上限或合理封顶）；在 `itemmix.func.php:385` 成功合成时，有 `30%` 概率令数字耐久成品额外 `+20%` 耐久（每局最多触发 4 次）。
   - **`9364`【1.04b6 建筑师】（`tl_build_anchor`）**：每局可在场外常规区域设立「区划锚点」（最多重设 1 次）；位于锚点所在 `pls` 交战时最终攻防 `+10%`；每局 1 次可在场外主动激发（或在该区域禁区化结算时自动触发）安全摆渡回锚点（若锚点已禁则回 `0` 号无月之影）并恢复 `30%` 最大体力。

### 4.4 `BUILD` 主入口、RuleSet 跳转与顶栏导航接入
1. **新增文件清单**：
   - `build.php`：与 `fcg.php:1-32` 完全同构（登录校验、基于 `uid + cpass` 的 HMAC CSRF、POST JSON 动作路由 `build_request($input, $now)`、GET 渲染 `template('build')`）。
   - `build_avatar.php`：第 2.2 节规格的 `SF1-` 图片两槽位限流缩放缓存代理。
   - `include/build/account.php`：`build_ensure_storage()`、原子保存、懒结算收菜、钻探、扩圈、升密、合体、种火遗传合成、仓库 Boon 装填、看板秘书设置、以及预留给未来账号展柜系统的 `build_export_showcase($citydata)` 纯函数接口。
   - `include/build/catalog.php`、`include/build/names_pool.php`、`include/build/selfy_seeds.php`、`include/build/city_render.php`、`gamedata/cache/buildcfg_1.php`。
   - `templates/default/build.htm`（`nouveau` 与 `mobile` 自动回退或自适应响应）、`include/build/build.js`、`include/build/build.css`：展示等距湾城全景图与网格交互层、露比&斯诺钻探柜台、种火排班与遗传合成室、战备仓库面板及四幕新手相声弹窗。
2. **既有入口挂载**：
   - `gamedata/ruleset/ruleset_config.php:47`：紧随 `'FCG'` 新增 `'BUILD'` 条目（`'name' => 'BUILD：重构湾城'`, `'credits_cost' => 0`, `'admin_free' => true`）。
   - `gamedata/ruleset/BUILD/include/ruleset.func.php`：复用 `FCG/include/ruleset.func.php:1-20` 的 4 个页面重定向钩子指向 `build.php`。
   - `index.php:65`：将 `if(($fcg_room['gruleset'] ?? '')==='FCG')` 扩展支持 `'BUILD' => 'build.php'`；`index.php:88` 将 `'BUILD'` 加入 `'special'` 分类数组。
   - `templates/default/header.htm:66`、`templates/nouveau/header.htm:59`、`templates/mobile/header.htm:100`：在「种火商店」旁并列增加「重构湾城」（`build.php`）导航链接，并在 `fcg.php` 商店视图顶栏提供互跳入口。

---

## 5. 回归测试与交付文档要求

1. **新增独立回归脚本 `gamedata/ruleset/BUILD/tests/build_ruleset_test.php`**：
   - 验证 `build_ensure_storage()` 幂等补列与锁释放；
   - 验证 `build_selfy_encode()` / `build_selfy_decode()` 与 Python `share_code.py` 标准测试向量的双向精确一致、CRC 篡改拦截、二合一遗传合成锁槽与 `bg` 剥离；
   - 验证时间差懒结算、全城真切糕 `28/天` 硬封顶与小数余数保留、离线储量上限及仓库统筹加成；
   - 验证 `3×3 → 7×7` 逐级扩圈、同家族异名建筑二合一升密、5 座多格地标奇观合体与复数种火异色共鸣；
   - 验证无仓库时 Boon 直入 `users.boons` vs 建仓库后暂存、挑序装填、撤回与拆解，以及大房间 `account_boon_enter()` 对新增 `item` / `perk` 的单份消耗幂等性；
   - 验证玩家纸娃娃 `unlock_only` 部件未解锁拦截、解锁后免费换穿且不丢失 `unlocked` 列表；
   - 验证成就 `661`–`664` 与头衔 `9361`–`9364`（主场拆雷、便当空投、随行工火修耐久与合成跳点、天青锚点摆渡）的正常与边界分支。
2. **既有回归脚本兼容检查**：
   - 实装后必须复跑并通过：`gamedata/tests/account_rewards_test.php`、`gamedata/tests/paperdoll_test.php`、`gamedata/tests/mobile_template_test.php`、`gamedata/ruleset/FLASH/tests/flash_ruleset_test.php`。
3. **变更记录交付**：
   - 实装提交前检查 `git diff --check`，确保 `.gitignore` 已加入 `gamedata/selfy_cache/` 与 `gamedata/city_cache/`，并在 `doc/YYYYMMDD-HHMMSS-build-baycity.txt` 留存简明变更与验证说明。
