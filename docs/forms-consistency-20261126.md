# 表单与 Tab 组件一致性审计与修复（2026-11-26）

同一张询盘表单（英文站 `wpforms-form-9600`、中文站产品详情 `wpforms-8855`）在站点各页面被各自的页面级 CSS 反复覆盖，手机端呈现四种明显不同的外观。本轮把控件尺寸收敛成一份规范，两站同步上线。

## 一、问题

用户在 `demo1.lisungroup.com` 手机端（iPhone 16 Pro Max，440×956）截图对比：

| 页面 | 输入框高 | 内边距 | 字号 | 提交按钮 |
| --- | --- | --- | --- | --- |
| 详情页 / 归档页（最常见） | 37px | 5px 10px | 14px | **80×30** |
| `/cases/` 侧栏 | 37px | **3px 8px** | **13px** | **52×24（11px）** |
| `/e-catalog.html` | **45px** | 6px 10px | 14px | 98×34 |
| `/contact-us.html` | 38px | 6px 10px | **13px** | **98×38** |

同一屏里按钮从 52×24 到 98×38，字号从 11px 到 14px，肉眼可见。另外 `/e-catalog.html` 的输入框右边框整条消失——`contact-extra.css` / `search-extra.css` 在 `≤768px` 写了 `.wpforms-field > * { max-width: 103% !important }`，输入框比字段盒宽 3%，被 `.wpforms-field{overflow:hidden}` 裁掉，右边框正好落在裁切线外。

## 二、根因

1. **五份页面级 CSS 各自定义同一组件**：`detail-shared.css`（37/80×30）、`products-detail.css`（ID 级 `#wpforms-9600 …`，37/80×30）、`products-detail-en-mobile.css`（手机端 13px + 写死行高 49.484375px）、`case-archive.css`（3px 8px / 13px / 52×24）、`search-extra.css`（45px）。每条都带 `!important`，层层叠加，最后谁加载晚、谁 `#id` 多谁赢。
2. **同一文件里重复三套**：`products-detail.css` 的验证码区先后写过 70×26、77×34、80×30 三个版本，注释还留着「桌面默认 90px」但代码是 80px。
3. **`max-width:103%` 的补偿性 hack**：早期为了让老式 `.leave_form` 表单撑满有内边距的容器，写成 103%；换成 WPForms（`box-sizing:border-box`）后变成纯粹的溢出，直接把右边框推出裁切区。
4. **窄侧栏的局部适配写成了全局值**：产品详情 PC 侧栏只有 254px，`80×30 + 70×26` 勉强放下，于是这套小值被复制到所有断点，包括本该全宽的手机端。

## 三、做法

### 1. 新增 `css/forms-unify.css`（全站、双语、最后加载）

一份规范，覆盖所有分叉：

| 项 | 值 |
| --- | --- |
| 输入框 / select | 38px 高、`padding:6px 10px`、14px、`1px solid #ccc`、2px 圆角、`width:100%`、`border-box` |
| 文本域 | 120px 高，其余同上 |
| 提交按钮 | 98×34、14px、34px 胶囊圆角、`#08c` 底色 |
| 验证码输入框 | 90×38，与按钮同一行 |
| 字段宽度 | `max-width:100%`（修掉 103% 的裁切） |
| 两列姓名（≤766px） | 列容器改 `display:block` 单列堆叠，列内不再有 10px 左右内边距 |

选择器带 `html body`，并对 `#wpforms-9600`、`#wpforms-8855`（中文站产品详情）各写一套，保证特异性压过 `products-detail.css` 的 ID 规则与 `case-archive.css` 的 `.case-sticky-sidebar` 规则，不受加载顺序影响。在 `functions.php` 用 `wp_enqueue_scripts` 优先级 999 加载，版本号取 `filemtime`，改完即失效缓存。

### 2. 清理源文件里的分叉

| 文件 | 改动 |
| --- | --- |
| `css/detail-shared.css` | 37→38px、5px→6px 10px、105→120px、captcha 90×38、按钮 80×30→98×34 |
| `css/products-detail.css` | `:root` 变量 12px/37px/105px → 14px/38px/120px；重写 `captcha-submit-row` 整段（去掉 `min-height:31.765625px` 等写死值）；captcha 70×26→90×38；按钮 80×30→98×34；平板 68×54→98×90；两列布局整组限定 `@media (min-width:768px)` |
| `css/products-detail-en-mobile.css` | 13px→14px；删掉 `49.484375px` / `31.484375px` 写死行高 |
| `css/products-detail-cn-mobile.css` | 同上，`31.765625px` / 70×26 / 24px → auto / 90×38 |
| `css/case-archive.css` | 9 个规则块的 `3px 8px`→`6px 10px`、13px→14px、52×24/11px→98×34/14px、70×26→90×38 |
| `css/contact-extra.css`、`css/search-extra.css` | `max-width:103%` → `100%`；`45px` → `38px` |
| `single-products.php` 等 | CSS 版本号升到 `20261126-forms6`（内容变了 URL 不变会吃浏览器/CDN 缓存） |

### 3. 保留的两处差异（有容器约束，非疏漏）

- **PC 产品详情页的按钮单独一行**：侧栏只有 254px，`98px 按钮 + 90px 验证码` 放不进一行（实测会压住输入框 19px）。`≥768px` 时按钮换行到下一行右对齐；手机端侧栏全宽，仍同一行。控件尺寸三端一致，只有换行位置不同。
- **404 / thank-you 页的搜索框**（60px 高、60×60 圆形按钮）：这是搜索组件，不是询盘表单，保持原样。

## 四、验证

采集工具：`tools/page-audit/form-probe.js` + `form-audit.sh`（逐控件记录 rect / 边框 / 字号 / 内边距 / 是否超出字段盒），两站各 15 个含表单页面 × 手机 440 / 手机 390 / PC 1280。

### 修复前后（手机端 440px）

| 页面 | 修复前 | 修复后 |
| --- | --- | --- |
| 详情 / 归档（8 页） | 37px / 80×30 | 38px / 98×34 |
| `/cases/` | 37px / 52×24（11px） | 38px / 98×34 |
| `/e-catalog.html` | 45px / 98×34，右边框被裁 | 38px / 98×34，边框完整 |
| `/contact-us.html` | 38px / 98×38，两列姓名溢出到 x=790 | 38px / 98×34，单列对齐 |

### 收敛结果

- 英文站 15 个含表单页面 × 3 端、中文站 15 个页面 × 2 端：输入框全部 `38px / 14px / 6px 10px`，文本域 `120px`，按钮全部 `98×34 / 14px`。
- 表单内控件越界（右边界超出字段盒）0 处；整页横向溢版 `ovf` 两站三端全 0。
- 中文站手机端 `offN` 只出现在可横向滚动的表格与标签栏内部（single-applications 99、single-news 16、single-standards 13），与改动无关，属既有版式。

### 截图

- `_tmp/audit/live-catalog.png`、`live-cases.png`、`live-contact.png`、`m-product5.png`（英文站手机）
- `_tmp/audit/pc-product5.png`（英文站 PC，按钮换行后的样子）
- `_tmp/audit/zh-product.png`、`zh-catalog.png`（中文站手机/PC）

## 五、新增工具

| 工具 | 用途 |
| --- | --- |
| `form-probe.js` | 表单控件探针：几何、字体、边框、与字段盒/宿主容器的偏差 |
| `form-audit.sh` | 按站点 + 视口批量采集表单（agent-browser，可跑中文站） |
| `inject-test.js` | 部署前把本地 CSS 注入线上页面，量几何并截图；`css` 传 `none` 则只量线上真实状态 |
| `dump-chain.js` | 打印某元素的祖先链几何（宽、padding、overflow、box-sizing），定位"右边框被裁"这类问题 |
| `why.js` | 给定元素 + 属性，回溯所有命中的规则（含来源文件、媒体查询、`!important`），定位"到底谁把它写成这样" |
| `sheet-check.js` | 检查某个样式表在页面上是否被完整解析（规则数、媒体查询、最后一条规则） |
| `dump-inline.js` | 导出页面内联 `<style>` 中与表单相关的片段（定位 wp-custom-css / 页面内容里的内联样式） |
| `q.js` 改造 | 支持每条 spec 自带视口，移动端差异才能量准 |
| `tab-probe.js` | Tab 标签栏探针：容器与每个标签项的几何、字号、行高、字重、内边距、图标；可选注入本地 CSS 预演、可选截图 |
| `tab-probe-page.js` | 同逻辑的页面内版本，供 agent-browser `eval --stdin` 使用（中文站过 ESA 必须走这条路） |

## 六、部署

- 英文站：跳板机 `43.142.143.210` → FTP `144.202.10.167`，主题目录 `wp-content/themes/lisun`（本机到 21 端口被网络阻断，走跳板）
- 中文站：SSH `43.142.143.210`，`/www/wwwroot/demo.lisungroup.cn/wp-content/themes/lisun`
- 两站逐文件 md5 比对通过，`php -l` 通过，中文站 Cache Enabler 已清空，ESA 边缘缓存用 `?cb=<纳秒>` 绕过
- 线上备份：英文站 `/tmp/en_backup_20261126`、`/tmp/en_backup_20261126_tabs`，中文站 `/tmp/zh_backup_20261126`、`/tmp/cn_backup_20261126_tabs`
- 第二批（tab）改动 8 个文件：`css/forms-unify.css`、`css/base.css`、`css/products-detail.css`、`css/editorial-detail.css`、`css/products-detail-en-mobile.css`、`functions.php`、`single-products.php`、`includes/single-editorial-detail.php`，两站 md5 全部一致
- 版本号：`products-detail.css` / `products-detail-cn-mobile.css` / `products-detail-en-mobile.css` / `editorial-detail.css` → `?20261126-tabs1`；`base.css`（仅中文站加载）→ `20261126-cn-base2`；`forms-unify.css` 用 `filemtime` 自动升版

## 七、Tab 标签栏：同一类问题的第二个组件

表单修完之后按同一条标准过了一遍 tab —— 详情页的标签栏是五套模板共用的组件，实测同样各页一套。

### 修复前（英文站，同一套 `.tab_nav` 标记）

| 模板 | 1280 字号 | 1280 行高 | 1280 li 内边距 | li 高度 | 440 高度 |
| --- | --- | --- | --- | --- | --- |
| 产品详情 | 13px | normal | 8px 14px | 33px | 27px |
| 案例详情 | 14px | 16.8px | 0（padding 在 `<a>` 上） | 31px | 31px |
| 新闻详情 | 14px | 16.8px | 0（padding 在 `<a>` 上） | 31px | 31px |
| 应用详情 | 14px | 16.8px | 7px 14px | 31px | 29px |
| 标准详情 | 14px | 16.8px | 7px 14px | 31px | 29px |

同一句 "Overview"，案例页 110px 宽、应用页 98px 宽；标签高度在 27/29/31px 三档之间跳，桌面端产品详情比其他四页矮 2px 且字重是 500（选中态 600），其他页是 700。

### 三个根因

1. **`--font-size-detail-control` 被引用 5 处、从未定义**（`detail-shared.css` 的 tab 与表格工具栏、`products-detail.css` 3 处）。`var()` 在计算值阶段失效后 `font-size` 退回继承值，于是产品详情拿到 13px、其他页拿到 14px。已在 `base.css :root` 补上 `14px`。
2. **padding 写在了两个不同的元素上**。产品详情写在 `li`，案例/新闻为了让整块标签可点写在 `li > a`（`editorial-detail.css` 有明确注释），两套写法算出的盒模型不相等。
3. **产品详情有一组写死尺寸**（`.product_info .right_col_scroll … .tab_nav li{font-size:13px}`、图标 15px、选中态 600、平板 8px 12px、≤413 6px 8px、移动端容器 3px），四条规则分别在不同断点压住统一层。

### 做法

统一层 `css/forms-unify.css` 新增第 6 节，`html body` 前缀保证特异性：

- 容器：`gap 3px`、`padding 4px`、`border-radius 10px`、`background #f1f5f9`、`nowrap + max-content`
- 标签 `li`：桌面 `7px 10px / 14px / 1.2 / 700`，手机 `8px 8px / 11px / 1.2 / 700`
- 图标：桌面 14px、手机 13px
- 盒子（padding、圆角、背景、字重）只由 `li` 负责；`li > a` 不带 padding、`font: inherit`，再用绝对定位的 `a::after` 以负偏移铺满整个标签，**可点区域仍是完整标签**（`elementFromPoint` 实测标签左右边缘都命中 `<a>`）

同时把源文件里的分叉删掉：`editorial-detail.css` 的 `li{padding:0}` / `li>a{padding:7px 14px}`、`products-detail.css` 的 13px 组与 `8px 14px`/`8px 12px`/`6px 8px`/`font-weight:500|600`、`products-detail-en-mobile.css` 的容器 `3px` 与 li 尺寸。

试过但没采用的写法：`li > a` 用等量负外边距撑满。实测应用页 29px、案例页 31px、产品页 25px —— 负外边距把 `<a>` 的 border box 又算回 `li` 的 padding 里，差异没消掉，还多一层耦合。

### 修复后实测（线上，无注入）

| 站点 | 1280 标签高度 | 1280 字号/行高 | 440 标签高度 | 440 字号/行高 |
| --- | --- | --- | --- | --- |
| 英文站 5 个详情模板 | 全部 31px | 14px / 16.8px / 700 | 全部 29px | 11px / 13.2px / 700 |
| 中文站 5 个详情模板 | 全部 31px | 14px / 16.8px / 700 | 全部 29px | 11px / 13.2px / 700 |

容器：两站两端 `gap 3px / padding 4px / 1280 高 39px / 440 高 37px` 完全一致。截图：`_tmp/audit/tab-en-case-440.png`、`tab-en-case-1280.png`、`tab-cn-case-440.png`。

### 保留的差异

产品详情在 ≤1200px 的窄内容列里，7 个标签放不下一行（1024 溢出 199px、1200 溢出 63px），沿用原有 `overflow-x:auto` 横向滚动，不换行、不缩小字号 —— 这是列宽约束，不是组件尺寸差异。

横向内边距用 `10px` 而不是 `14px` 就是为这件事：14px 时整条 916px，1280 的列只有 877px，最后一个标签被切在词中间（`Tech Article|s`）；10px 时 860px 正好放下，1280 及以上不再出现半个标签，五页仍是同一个值。

### 顺带修掉的一处

中文站表格工具栏按钮用的也是 `--font-size-detail-control`，变量补上定义后从继承值变为 14px，与详情正文控件同档。

## 八、验证码算式：组件里最后一块没统一的地方

表单的框和按钮统一之后，算式（"5 + 1 ="）还是各页一套 —— 用户截图里同一张询盘表单，一页 16px、一页 11px。

### 修复前实测（英文站，节点 `#…-field_12-question`）

| 页面 | 440 | 1280 | 行高 | 字重 |
| --- | --- | --- | --- | --- |
| `/e-catalog.html` | 16px | 16px | normal（盒高 21） | 400 |
| `/contact-us.html` | 16px | 16px | normal（盒高 21） | 400 |
| `/?s=` 搜索页 | 16px | 16px | normal（盒高 21） | 400 |
| 产品详情 | 14px | 14px | 30px（盒高 31） | 500 |
| 案例 / 新闻详情 | 14px | 14px | 30px（盒高 30） | 500 |
| `/cases/` 归档 | **11px** | 14px | 28px / 14px | 400 |
| 中文站产品详情 | **12px** | 12px | 26px | 500 |

三套来源：WPForms 内置样式给 16px；详情页写 14px/30px/500（`detail-shared.css`）；归档页窄侧栏为省空间写 11px，中文站产品详情写 12px。同一句话在三个页面三种大小，行高和字重也跟着乱，和 38px 输入框对不齐。

### 做法

`forms-unify.css` 新增 3b 节，统一到 **14px / 行高 38px / 字重 400**（与输入框文字同档，行盒与输入框等高）：

- 选择器写成 `html body #wpforms-9600.wpforms-container .wpforms-field-captcha.wpforms-field …`（特异性 1,4,x），因为 `detail-shared.css` 有 `.left_wrap.sidebar .message_form #wpforms-9600 …`（1,4,1）—— 只写 class 会被它压住。中文站表单是 `#wpforms-8855`，同样写一条。
- `.wpforms-captcha-math` 的 `gap` 统一为 0，间距只由 span 的 `padding: 0 2px` 决定。之前三个页面分别是 block（靠空格）、flex+2px、flex+3px+padding 2px，看到的字间距差三倍。
- 同时把 `detail-shared.css` 里 500/30px 的源头改掉，不只靠统一层覆盖。

### 修完才发现的一个回归

算式从 11px 变 14px 后宽度从 46px 涨到 76px，窄侧栏里把验证码输入框挤到了提交按钮下面：

| 页面 | 输入框 | 按钮 | 重叠 |
| --- | --- | --- | --- |
| `/cases/` 归档 1280 | 166..256 | 243..341 | 13px |
| 案例详情 1280 | 133..223 | 219..317 | 4px |
| 新闻详情 1280 | 137..227 | 219..317 | 8px |
| 中文站产品详情 1280 | 150..240 | 219..317 | 21px |
| 案例详情 440（侧栏只有 256px） | 129..219 | 130..228 | **89px** |

第一版处理是让按钮落到下一行右对齐（与产品详情原本的做法一致），**被否了**：产品详情生产站一直是「算式 / 输入框 / 提交按钮」同一行，纵向断成两行在 1280 宽的侧栏里白放着半行空白，观感比重叠更差。要求改成同一行。

第二版改成同一行，靠「按可用空间弹性收缩」：算式不可缩（82px），输入框从 90px 收缩到下限 56px，按钮容器从 98px 收缩到下限 54px，余量先补输入框再补按钮。按钮宽度随侧栏变，与生产站一致（生产站走 `flex:0 0 65px` 一类的档位，宽度本来就会变）。

两处结构性障碍单独处理：

- **产品详情**：`.captcha-submit-row` 1024 端只有 195px，需求 66+2+56+2+58=184，余量 11px。webfont 加载前算式按 74px 排，偶发压住按钮 3px（3 次里 1 次，116px²）。该分支输入框下限单独放到 48px，留 19px 余量。
- **案例 / 新闻 / 应用 / 标准详情**：768–970px 这段视口刚进入双栏 flex 行，侧栏被 `min-width:256px` 卡住，内容宽只有 178–197px，而三项最少要 196px —— 物理放不下，必然重叠。生产站同页 768 端是单栏满宽（表单 677px），所以这一段改成单栏堆叠：正文在上，侧栏（图 / 表单 / 分享）落到下方占满宽度，971px 起恢复双栏。堆叠后表单 635px，验证码行里算式容器改 `flex:1 1 auto`、输入框放到 420px 上限，三个元素铺满整行，不再被 `space-between` 拉开 300px 空白。

### 修复后实测（线上，无注入）

英文站 5 个页面 × 1280/1024/971/970/768/440/390 共 35 点、中文站 6 个页面 × 1024/970/768/390 共 24 点：

- 算式一律 `14px / 34px 行高 / 400`，与输入框、按钮上下沿齐
- 输入框与按钮相交面积 0（`captcha-probe.js` 直接量交集，有重叠会打印 `** OVERLAP npx2 **`）
- 全部 `flex-wrap:nowrap`，没有一处换行

截图：`_tmp/audit/dm-768-stack.png`、`crop768.png`、`r-en-product-1024.png`、`r-zh-product-1024.png`。

### 这一轮踩到的三个坑（已写进工具）

1. `#wpforms-9600` 本身就是 `.wpforms-container`，写成 `#wpforms-9600 .wpforms-container` 是后代选择器，永远不匹配；要提高特异性得写 `#wpforms-9600.wpforms-container`。
2. 同一份文件里后出现的同特异性规则会赢。`detail-shared.css` 的 `flex-wrap:nowrap` 在 363 行，把新规则插在 331 行等于白写 —— 必须放在它后面。
3. 算式变大不只是字号问题，它会挤压同行控件。所以字号和"是否换行"要一起验，只看字号会漏掉重叠。
