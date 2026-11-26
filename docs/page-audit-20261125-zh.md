# 中文站主要页面版式与字体审计报告（demo.lisungroup.cn vs www.lisungroup.cn）

- 日期：2026-11-25
- 对象：`demo.lisungroup.cn`（主题 `lisun`，中文分支）对照生产站 `www.lisungroup.cn`
- 覆盖：21 个模板/页面 × 3 个断点（PC 1280×900 / 平板 768×1024 / 手机 390×844）× 2 个站点 = **126 个采样点**
- 工具：`tools/page-audit/`（`probe.js` 探针 + `run-cn.sh` 中文站采集脚本 + `analyze` 比对）
- 页面清单：`tools/page-audit/pages-cn.tsv`（与英语站同口径，路径换成本地化 URL）

## 1. 中文站独有的三个坑（下次直接照做）

### 1.1 采集：不能用自建 headless Chrome，要用 agent-browser

`demo.lisungroup.cn` 前面是阿里云 ESA 边缘节点。自建 headless Chrome 一旦连上 CDP，ESA 会注入挑战脚本把会话拖死：`Runtime.evaluate` 卡到 60s 超时、`Page.navigate` 卡到 45s，加 `Emulation.setDeviceMetricsOverride` / `setUserAgentOverride` 还会更糟。同一套 `driver.js` 在英语站 demo1 上 3–4s/页，在中文站一页都取不出来。

改成 `agent-browser` 自带的浏览器串行跑就好了：单页约 4s，126 个采样点 7–8 分钟。见 `tools/page-audit/run-cn.sh`。

### 1.2 取数必须带 `?cb=`，否则量到两小时前的页面

ESA 对 HTML 缓存 7200s（响应头 `Age` / `Ali-Swift-Global-Savetime` / `EagleId`），改完 CSS/PHP 直接访问，量到的还是旧页面，很容易得出「改动没生效」的错误结论。每个 URL 追加 `?cb=<纳秒时间戳>` 就能绕过边缘缓存直取源站。`run-cn.sh` 已对中国站自动加，生产站 www 不加。

没有阿里云 AK，无法调 API 刷新，只能等 TTL 或控制台手动刷——所以审计一律带 `?cb=` 最省事。

### 1.3 两个站是两份独立安装，改动必须分别部署

`demo1.lisungroup.com`（源站 144.202.10.167，只能走 FTP）和 `demo.lisungroup.cn`（源站 43.142.143.210，走 SSH）**不是同一个主题目录**。传到一边另一边不会有任何变化。曾出现「functions.php 传了但探测文件证实传错站」的情况，判断办法：丢一个 `_probe.css` 进去，看哪个域名能访问到。

另外：中文站的 `css/detail-shared.css` 曾被直接在服务器上追加过规则，和本地副本漂移过一次（本地 44901B / 线上 41757B）。本轮已把那段规则并回源文件，两站重新共用同一份。

## 2. 版式健康度（126 个采样点）

- **页面级横向溢版：三端全部 0**，包括 1280 / 768 / 390 三个宽度。
- **文字裁切：只有首页 3 处**，都是 `h1.screen-reader-text`（读屏器专用的视觉隐藏标题，容器 1px 宽，`scrollWidth` 必然大于 `clientWidth`），生产站用了别的隐藏写法所以没命中——与英语站同款误报，排除后正文区零裁切。
- **越界元素**：全部落在两类可滚动容器内——`ul.tab_nav`（移动端横向滑动的标签栏）和 `.table-scroll-container`（宽表格）。容器自身 `overflow-x:auto`，页面 `scrollWidth == clientWidth`，属设计内滚动，不是截断。手机端应用详情 99 个越界元素全部是宽表格的 `td`。
- **重叠**：全部来自第三方在线咨询插件 `.embed-hot-issue` 的热点浮层和移出画布的移动菜单，两站同源，非正文压字。
- **破图：0 处**。`/e-catalog.html` 在一次批量采集里报过 22 张，单独复测三次都是 0，最后一轮全量也没有再出现（同页 docH 一致、平板/手机也是 0），判定为采集瞬间的加载中断（`complete=true` 但 `naturalWidth=0` 是浏览器中止请求的特征），不是真破图。
- **字体属性：22 个页面 × 三端共 63 个采样点里，改完后仍有 30 个点报差异，全部属于第 4 节列出的「结构不同 / 新组件无对照 / 隐藏元素」三类**，没有一例是正文、表格或标题字号错位。

## 3. 本轮修的五个问题

改动前先按「同一结构区块」逐值对比，不拿全页众数当基准（英语站已经踩过一次众数误导的坑）。

| # | 问题 | 改前 | 改后（=生产站） | 影响范围 |
| --- | --- | --- | --- | --- |
| 1 | `base.css` 从未被中文站任何模板加载 | 隐私页整页 16px、详情表格 14px/21px | 隐私页正文 13/23、`body` 14、表格 13/normal | 中文站全站 |
| 2 | 详情表格盒模型被 `#tab-content` 接管 | 每行 36px、边线 `#e8e8e8` | 42px、`padding:12px 0 10px`、边线 `#eaeaea` | 标准/应用/新闻/案例详情 |
| 3 | 新闻、案例详情 H1 | 20px / 27px / 500 | 20px / **22px** / **400** | `/news/{slug}.html`、`/cases/{slug}.html` |
| 4 | 侧栏询价表单 | 13px / 16.9px，按钮 13/34 | 14px / **18.2px**，按钮 **14/34** | 详情页与归档页侧栏 |
| 5 | 归档/分类页顶部简介块 | 14px / 28px（手机 normal） | **13px / 23px** | 6 个归档/分类页，中英文同步 |
| 6 | 产品详情规格表（手机端） | 13px / 18.2px | **12px / 16.8px** | 产品详情，中英文同步 |

### 3.1 `base.css` 没被加载（问题 1 的根因）

中文站的 `*-base.css`、`privacy.css`、`detail-shared.css` 里大量写着 `font-size:var(--font-size-content)`、`var(--size-*)`，而定义这些变量的 `base.css`（1.6KB，只有 `:root` + `body`/`h1` 规则）**没有被任何中文模板引用**。`var()` 在 computed-value time 失效、整条声明被丢弃、回退到继承值，于是：

- 隐私页 `p` 全部退回浏览器默认 16px（生产站 13px）
- 详情页表格 `td` 退回 14px / 1.5 行高（生产站 13px / normal）

修法：`functions.php` 里加一个只在 `zh` 生效的 `wp_enqueue_style('lisun-base-typography', css/base.css)`。英语站走 `en-*.css` 的字面值版本，不需要它，所以按语言分流。

**副作用也一并处理了**：变量一旦有了值，那些原本「静默失效」的声明就活了，带出两处回退——

- `.left_wrap.sidebar .message_form` 的表单控件从「继承 14px」变成 13px（生产站 14px）
- 表单标题 `.form-title-neon-target` 从 14px 变成 15px

表单控件已在 `detail-shared.css` 里改成字面值 `14px`（英语站本来就算出 14px，行为不变）；表单标题保持 15px，因为**生产站案例页用的是同一个 neon 组件，也是 15px / 600**，属于组件自身设计值；详情页那边生产站用的是旧表单（14px），是组件差异不是错位。

### 3.2 新闻/案例详情 H1（问题 3）

`news-detail-tabs.css`、`case-detail-tabs.css` 是中文专属文件，把标题锁在 `font-weight:500 !important; line-height:1.35 !important`。英语站走的是 `editorial-detail.css`，那边早就锁在 20px/22px/400，所以英语站没问题、中文站漏了。改成 `400 / 22px` 后与生产站一致（生产站中英文同类详情页 H1 都是 400 / 20px / 22px）。

### 3.3 侧栏表单（问题 4）

全站共用同一个 wpforms 表单（`#wpforms-8855`）。生产站按容器给了两套值，我们之前统一成了 13px：

| 位置 | 生产站 | 改前 | 现在 |
| --- | --- | --- | --- |
| 详情页侧栏 `.left_wrap.sidebar .message_form` | 14 / 18.2，按钮 14 / 34 | 13 / 16.9，按钮 13 / 34 | **14 / 18.2，按钮 14 / 34** |
| 案例页报价 `.leave_form--quote` | 12 / 15.6，按钮 12 / 24 | 13 / 16.9，按钮 13 / 24 | **12 / 15.6，按钮 12 / 24** |

案例页那条用 `html:lang(zh)` 限定在中文站：英语站生产站案例页没有这张表单，保持之前定的 13px。14px 换上去后实测三端都没有溢版（1280 侧栏 316px 宽，输入框 129px、提交按钮 70×34 仍在栏内；768/390 表单宽度 722 / 363px，`ovf` 均为 0）。

### 3.4 归档/分类页顶部简介块（问题 5）

`.archive_intro` 桌面端是继承 14px + `line-height:2`（=28px），手机端没有行高覆盖（normal）；生产站同一段文字在 `.rich_text` 里是 13px/23px。中英文站都有这个问题（英语站 demo1 也是 14/28），所以这条不加语言限定，两个分支一起改。

### 3.5 产品详情规格表手机端（问题 6）

生产站手机端把规格表压到 12px/16.8px，新主题沿用桌面的 13px/18.2px。改在 `products-detail.css`（中英文共用的产品详情样式）里加一条 `@media (max-width:767px)`。

这条踩了两个坑，都记下来了：

1. **一开始写进了 `detail-shared.css`，完全没生效**——产品详情页根本不加载这个文件，它用的是 `products-detail.css` + `products-detail-cn-mobile.css`。写规则前先确认目标页面的 `<link>` 列表。
2. **改了权重更高的选择器才生效**。该文件里有 `.product_info .right_col_scroll .rich_text table tr td { font-size: var(--product-detail-content-size) !important }`（3 个类），我最初用的 `.rich_text .table-scroll-container table tr td`（2 个类）权重不够，加 `html body` 前缀也没用（多出来的是类型选择器，比不过类）。最后用与它同权重、排在文件最后的 `.product_info .right_col_scroll .rich_text table tr td` 才压住。
   排查手法：在页面里逐条 `deleteRule()` 再读 `getComputedStyle`，看删掉哪一条数值会变——比读源码猜权重快得多。另外那个 `--product-detail-content-size` 变量在 `:root` 上是空的、只在 `.product_info` 作用域里有值，**只看 `:root` 会误判成「变量没定义、这条规则不生效」**。

表格单元格上还有 JS 写的内联样式 `font-size:12px; line-height:1.4`（响应式列宽用），正常内联样式会被作者样式表里的 `!important` 压掉，这也是为什么「内联已经写了 12px，显示还是 13px」。

## 4. 逐项对比后判定「不用改」的差异

| 差异 | 为什么不动 |
| --- | --- |
| 归档页 `input 14/18.2 vs 14/28` | **假差异**。生产站归档页没有侧栏表单，那个 14/28 是顶部搜索框 `.htc`；我们新增的询价表单没有对照对象 |
| `label 14/18.2 vs 16/20.8` | `.wpforms-label-hide` 里的隐藏 label，不可见；英语站同款判定 |
| `button 14/19.6 vs 14/34` | 探针取到的是表格工具栏的复制/下载/全屏按钮（新功能，生产站没有），真正的提交按钮已经是 14/34 |
| 手机端 `li 11px/13.2` | 移动端标签栏（详情/相关产品/行业应用…），新组件，生产站手机端没有这排标签 |
| 详情页 `h3 15 vs 14` | 见 3.1：neon 表单标题，生产站案例页同组件也是 15px |
| `a 14/90px`、`p 14/36` | 页头/页脚图标链与 sitemap 列表，结构不同的区段，不能逐值比 |

## 5. 上线与验证

改动用「打包 → scp/FTP 上传 → 服务器上 `php -l` → `md5sum` 与本地逐文件比对 → 清 Cache Enabler」的固定流程，中文站走 SSH（`43.142.143.210`），英语站走 FTP（`144.202.10.167`）。上传前把线上原文件备份到 `/tmp/cn_backup_20261125_2015`（中文站）和 `_tmp/en_backup_20261125/`（英语站）。

CSS 版本号同步更新，避免浏览器与边缘节点拿旧文件：`detail-shared.css?v=20261125b`、`case-archive.css?20261125-form12-zh`、`news-detail-tabs.css?20261125-zh-news-h1-22px`、`case-detail-tabs.css?20261125-zh-case-h1-22px`、`archive-layout.css?20261125-intro1323`、`products-detail.css?20261125-mobile-table12b`。

> **版本号必须跟着内容走**。中途出现过一次「CSS 改了但版本号没变」，浏览器直接用缓存副本，实测怎么看都是旧值——排查了半小时才发现文件里根本没加载新规则。改 CSS 一律同时改版本号。

实测（带 `?cb=`，1280 宽）：

| 检查项 | demo 中文站 | www 中文站 | 结论 |
| --- | --- | --- | --- |
| 标准详情 H1 | 20 / 22 / 400 | 20 / 22 / 400 | 一致 |
| 新闻详情 H1 | 20 / 22 / 400 | 20 / 22 / 400 | 一致 |
| 案例详情 H1 | 20 / 22 / 400 | 20 / 22 / 400 | 一致 |
| 隐私页正文 | 13 / 23 | 13 / 23 | 一致 |
| 详情表格单元格 | 13 / normal，padding 12/10，`#eaeaea` | 同 | 一致 |
| 侧栏表单输入框 | 14 / 18.2 | 14 / 18.2 | 一致 |
| 侧栏提交按钮 | 14 / 34 | 14 / 34 | 一致 |
| 案例报价字段 | 12 / 15.6，按钮 12/24 | 12 / 15.6，按钮 12/24 | 一致 |
| 归档简介块 | 13 / 23 | 13 / 23 | 一致 |
| 产品规格表（手机） | 12 / 16.8 | 12 / 16.8 | 一致 |

## 6. 还剩下的、需要你拍板的一处

**手机端标签栏字号 11px**（详情页的「标准详情 / 相关产品 / 行业应用 / 技术文章」）。这是新设计新增的组件，生产站手机端没有对应元素，没有基准可比。11px 在 390 宽下能塞下四个标签，但偏小；如果按移动端最小可读性提到 12px，四个标签会挤到换行或需要横向滚动。**建议保持 11px，或者改成三个标签 + 更多菜单**——这条我没动。
