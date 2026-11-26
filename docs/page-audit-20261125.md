# 主要页面版式与字体审计报告（英语站 demo1 vs 生产站 www）

- 日期：2026-11-25
- 对象：`demo1.lisungroup.com`（主题 `lisun-theme`，英语分支）对照 `www.lisungroup.com`
- 覆盖：23 个模板/页面 × 3 个断点（PC 1280×900 / 平板 768×1024 / 手机 390×844）× 2 个站点 = **138 个采样点，全部采集成功**
- 工具：`tools/page-audit/`（CDP 驱动 + 页面探针 + 比对脚本）

## 1. 方法与指标

探针在真实浏览器里跑，注入后读取布局结果，不依赖截图人眼判断。每个采样点输出：

| 指标 | 定义 |
|---|---|
| `ovf` | 页面级横向溢版：`documentElement.scrollWidth - innerWidth`，>0 即整页被撑破 |
| `offN` | 有文字的元素超出视口左右边界（含容器内可滚动内容） |
| `clipN` | 元素 `scrollWidth > clientWidth` 且 `overflow:hidden`，即文字被裁 |
| `escN` | 子元素右边界超出父容器 6px 以上而父容器不裁剪（视觉溢出） |
| `ovl` | 两个文字叶子元素两轴交叠都 >4px（压字） |
| `typo` | h1–h4/p/li/td/a/button/input/label 的 font-size、line-height、font-weight、color 众数 |
| `marks` | header / h1 / 侧栏 / 主栏 / 表单 / 导航 / footer 的坐标与尺寸 |
| `img0` | 已加载但 `naturalWidth === 0` 且宽度 >4px 的图片（破图）；取数前先触发懒加载，`data:` 占位不计 |

## 2. 版式健康度结论

- **页面级横向溢版：138 个采样点全部为 0**。三端都没有被内容撑破的页面。
- **文字裁切：两类，都是误报**。① 手机端每页 1 处 `416/390`，来源是 `#mobile-standards-list` 里移出画布的汉堡菜单项；② 首页 PC/平板 1 处，是 `h1.screen-reader-text`（读屏器用的视觉隐藏标题，容器只有 1px 宽，`scrollWidth` 必然大于 `clientWidth`），生产站同样内容用了别的隐藏写法所以没命中。排除后正文区**零裁切**。
- **重叠：全部来自两类非缺陷元素** —— `.wpforms-label-hide` 里的必填星号（视觉隐藏但仍有盒子）、以及移出画布的移动端菜单（`#mobile-products-list`）。排除这两类后正文区没有压字。
- **破图：0 处**（此处原写「1 处」，是探针误报，已更正并重测）。误报对象是产品详情页 testimonial 头像 `<img alt="Steve Gibbons">`：它是 Google 用户头像（`lh3.googleusercontent.com/...=s128`，128×128），和 www 用的是同一个 saswp 插件、同一条 `loading="lazy"` + `data:` 占位结构。误判原因是不滚动就执行探针，评论区块在首屏下方 3100px 处、懒加载未触发，读到的是 1×1 的 `data:image/gif` 占位。实测滚动后 `naturalWidth` 变 128、渲染 100×100，两站都正常。探针已修（导航后把所有 `img[loading=lazy]` 改成 `eager` 并滚到底预热、回顶部再取数，且排除 `data:` 占位），重跑 138 个采样点（23 页 × PC/平板/手机 × 两站）后两站全部为 0。
- **手机端详情页标签栏**：`ul.tab_nav` 内容 434px、容器 359px，容器 `overflow-x:auto`，可横向滑动看到最后的 Tech Articles，属于设计内的滚动标签栏，**不是截断**。表格同理，都在 `.table-scroll-container` 内横向滚动。

## 3. 字体属性对比

按标签聚合后，138 个采样点里共 **112 处差异**，集中在这几类：

| 类别 | 典型差异 | 结论 |
|---|---|---|
| 详情页表格 | 已对齐：13px / `line-height:normal` / `padding:12px 0 10px` / 边线 `#eaeaea` | 本轮之前两轮已修完，逐行高度 42/40/40 与生产站一致 |
| 表单输入框 | 详情侧栏 14/18.2 与 www 一致；contact 13/16.9 与 www 一致；**cases 侧栏 12/15.6、search 16/20.8 是站内离散值** | 站内不统一，但 contact 与详情各自都对得上生产站 |
| 隐藏 label | demo1 14 / www 16 | `.wpforms-label-hide` 不可见，肉眼无差，不建议动 |
| 正文 p | 多数页面 13/23 与 www 一致 | 差异只在结构不同的区块，见下节 |
| 标题字重 | h1 `500` vs www `400`；h3 `600` vs www `500` | 由新主题的 `h1..h6{font-weight:500}` 与富文本规则决定，是设计取舍，不是错位 |
| sitemap 整页 | 16px（www 14px） | 该模板目前是无样式的纯列表输出，本身还需要重做 |

## 4. 为什么没有直接照搬生产站数值

中途我按"全页众数"判断首页正文该从 14px 改成 13px，改完再逐个区块复核时发现：生产站首页 `.about_info p` 是 **14/28**、`.application_info p` 是 **14/23**，也就是英语站原本就与生产站一致，众数 13 来自同一页的新闻摘要。**三处基于众数的改动已全部回滚**（`en-index.css`、`archive-layout.css`、`case-archive.css` 及对应版本号已恢复线上原文件）。

结论：只有结构相同的区块可以逐值对比。生产站的 cases 归档是按月分组的列表、sitemap 是纯文本列表、news 列表结构也与新站不同，这些页面的字号差异属于版式重设计，不能用对方数值当基准。

## 5. 按你拍板执行的四项（2026-11-25 15:20 CST 已上线）

### 5.1 详情页 H1 字重 500 → 400

- 改在 `css/application-standard-detail.css` 的 `.application_info .application_title_info h1,
  .standards_info .standards_title_info h1`，把 `font-weight:500 !important` 改成 `400`。
  这条 `!important` 一直在压页面自己的 `.right_wrap h1{font-weight:normal}`，所以之前测出来是 500。
- 依据：www.lisungroup.com 与 www.lisungroup.cn 的同类详情页 H1 都是 **400 / 20px / 22px**（中英文生产站一致）。
- **影响页面**：`/applications/{slug}.html`（应用详情，全部 30+ 条）、`/standards/{slug}.html`（标准详情，全部 300+ 条），中英文两站同步；产品详情、案例详情、新闻详情本来各自是 400，不受影响。

### 5.2 h3 `600 → 500` 这一条撤回，属误报

复查发现 500/600 的差值是探针取样对象不同：demo1 取到的是**顶部大菜单的列标题**（`.lisun-product-header h3` 等，600）和侧栏表单标题（800），www 取到的是**侧栏列表里的 h3 a**（500）。两站的大菜单其实是同一套组件、同为 600。正文富文本里没有 h3。**不改**，改了反而会把大菜单标题和表单标题压细。

### 5.3 三处表单字号

| 位置 | 改前 | 改后 | 依据 | 影响页面 |
| --- | --- | --- | --- | --- |
| cases 侧栏报价表单 | 12px | **13px** | 站内联系/目录册表单都是 13px（`.formwrap input`）；生产站 cases 页没有这张表单，无法对标，只能按站内标准统一 | `/cases/`（中英文） |
| search 页表单 | 16px | **14px / 18.2px / 45px 高** | www 的 `.wpforms-field-medium` 是 14/18.2/45，www.lisungroup.cn 整张表单都是这套值 | `/search/{keyword}`（中英文） |
| 详情页侧栏表单 | 未动 | 未动 | 本来就是 14/18.2，与生产站同值 | — |

> 说明：`12px → 14px` 会撑破 300px 侧栏（提交按钮 77px + 验证码 67px 同行），实测 13px 在 1280/768/390 三个宽度都不溢出、提交按钮与验证码仍同行，所以 cases 定 13px 而不是 14px。
> 说明：www 的 search 页自己并不统一（medium 字段 14/45，large 字段 16/38），这里统一成 medium 那套，不复刻它的前后不一。

### 5.4 sitemap：与生产站不一致，已修

原来整页 16px，www 是 14px。根因不是设计，是 `css/sidemap-page-new.css` 全文件用 `var(--size-md)` / `var(--font-size-*)`，而中英文站都没有加载定义这些变量的 `base.css`（`en-*-base.css` 全部 404），var() 失效后整页回落到浏览器默认 16px。已把该文件的 10 处变量换成 `base.css` 里声明的字面值（14/14/13/18 + 字体栈），现在 sitemap 与 www 完全同值：LI/A/H2/H1 全部 14px。**影响页面**：`/sitemap.html`（中英文）。

### 5.5 产品详情头像：不是缺图，无需处理（原判断已撤回）

`https://demo1.lisungroup.com/products/goniophotometer/lm-79-moving-detector-goniophotometer.html`
页面底部 review 区头像（reviewer「Steve Gibbons」）**内容正常**，是 Google 账户头像 `lh3.googleusercontent.com/a/AATXAJ…=s128`，渲染 100×100。之前报告说它是「1×1 占位、渲染成 100×38」，是因为探针不滚动就取数，读到的是懒加载占位 `data:image/gif;base64,…`。www 同页是同一段 markup（`width="100%"` + `loading="lazy"` + `data-src` 指向同一张 Google 头像），所以「生产站同页没有这张图」也不成立。**不需要补图，也不需要隐藏**。

## 6. 过程记录

1. 先用 `agent-browser` 逐页 eval，单页 12–23 秒，138 个点要 40 分钟以上，不可行。
2. 改为启动 headless Chrome（`--remote-debugging-port=9333`）+ Node 直连 CDP，同一标签页里连续导航，单页降到 3–4 秒，全量 10 分钟跑完。
3. 第一版探针把隐藏表单 label、移出画布的移动端菜单都算作"重叠/裁切"，导致每页恒定 8 个重叠、1 个裁切；改为排除这两类后噪声清零。
4. 第一版比对脚本把众数计数（`14px x3`）也当值比较，产生大量假差异；改为剥离计数、按 px 数值比较（容差 1px）。
5. 因众数误导做的三处改动，已在核对区块级数值后全部回滚并重新上传线上原文件。
6. 本轮四项在改之前都先做了"同结构区块"实测：H1 用 `h3b.js` 分组统计（区分 nav / content）、表单用 `.wpforms-form` 控件级 computed style、sitemap 用变量探针，避免再次拿错基准。
7. 上线方式：FTP/SSH 均按"下载线上副本 → 在副本上改 → 上传 → 回读 md5 校验"，避免本地 CRLF 覆盖线上文件；英文站走 FTP（`144.202.10.167`），中文站走 SSH（`43.142.143.210`），两站各自清 Cache Enabler，英文站额外做 Cloudflare 全量 purge。
8. 第一版探针把懒加载占位图（`loading="lazy"` 未触发时 `src` 仍是 1×1 `data:`）判成破图，报出产品详情头像「缺图」并当成内容问题；补上滚动预热、排除 `data:` 占位后重跑全量，两站破图归零。**凡是依赖懒加载/异步渲染的元素，取数前必须先触发再读。**

## 7. 上线后实测（demo1 vs www，1280 宽）

| 检查项 | demo1 | www | 结论 |
| --- | --- | --- | --- |
| 标准详情 H1 | 400 / 20px / 22px | 400 / 20px / 22px | 一致 |
| 应用详情 H1 | 400 / 20px / 22px | 400 / 20px / 22px | 一致 |
| search 表单字段 | 14 / 18.2 / 45 | 14 / 18.2 / 45（medium 字段） | 一致 |
| cases 侧栏字段 | 13 / 16.9 / 37 | 无对应表单 | 站内统一 |
| sitemap LI / A / H2 / H1 | 14px | 14px | 一致 |

三端无横向溢版（`scrollWidth == clientWidth`，1280 / 768 / 390 全通过）。手机端 search 表单：demo1 的 First/Family 两列并排、Submit 与验证码同行右对齐；www 是全部单列、Submit 单独一行。这是版式重设计，不是本轮改动导致，字号已一致（截图 `_tmp/audit/m_search_d1.png` vs `m_search_www.png`）。

## 8. 待补

- 中文站已同步上线并复核（h1 400、sitemap 14、search 表单 14、cases 表单 13）。中文站边缘缓存（阿里云 ESA）约 2 小时，HTML 里的 `?v=` 参数可能还指向旧版本，但 CSS 文件本身已更新，样式即时生效。
- 详情页富文本 h2 13px vs www 14px、news 列表 li 16.8/700 等零散差异，需逐个确认是新设计还是沿用了旧值。
- 生产站 sitemap 单条 13px 面包屑与新站 13px 面包屑同值，未发现差异。

## 9. 后续（2026-11-25 20:00 CST 起，中英文站同步）

做完中文站审计后，又发现三处**两个语言分支都存在**的差异，已在两个站一起改掉：

| 项目 | 改前 | 改后 | 依据 |
| --- | --- | --- | --- |
| 归档/分类页顶部简介块 `.archive_intro` | 14px / 28px（手机 normal） | **13px / 23px** | 生产站中英文同一段文字在 `.rich_text` 里都是 13px / 23px（demo1 的 `standards/iec-international-electrotechnical-commission/` 与 www 同页逐字对照） |
| 产品详情规格表（手机端） | 13px / 18.2px | **12px / 16.8px** | www 中英文同页手机端都是 12 / 16.8；规则写在 `products-detail.css` 的 `@media (max-width:767px)`，中英文共用 |
| 侧栏询价表单控件 | 13px / 16.9px（中文站；英语站靠变量失效回退到 14px） | **14px / 18.2px**（字面值） | 生产站侧栏表单 14 / 18.2、按钮 14 / 34；改字面值后英语站计算值不变 |

上面第一项会改变英语站归档/分类页的简介块高度（14/28 → 13/23），属于主动对齐，不是回归。

中文站的详细结论见 `docs/page-audit-20261125-zh.md`。

