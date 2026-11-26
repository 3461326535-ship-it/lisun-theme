# page-audit

页面版式与字体审计工具，用于对比 `demo1.lisungroup.com`（英语站主题分支）与 `www.lisungroup.com`（生产站）在 PC / 平板 / 手机三端的落位与字体属性。

中文站（`demo.lisungroup.cn` vs `www.lisungroup.cn`）**不能**用 `driver.js`，必须用 `run-cn.sh`，原因见下面「中文站」一节。

## 依赖

- Chrome（任意新版本，脚本通过 CDP 驱动）
- Node 18+（使用内置 `WebSocket`）
- Python 3（只用于结果比对，无第三方库）
- 中文站额外需要 `agent-browser`（自带浏览器，能过阿里云 ESA 反爬）

## 用法

```bash
# 1. 启动一个带调试端口的 headless Chrome（保持运行）
chrome --headless=new --remote-debugging-port=9333 \
       --user-data-dir=/tmp/audit-profile --hide-scrollbars

# 2. 全量采集：两个站点 × 三端 × pages.tsv 里的页面
node tools/page-audit/driver.js \
     tools/page-audit/probe.js \
     tools/page-audit/results.jsonl \
     "https://demo1.lisungroup.com,https://www.lisungroup.com" \
     "pc:1280x900,tablet:768x1024,mobile:390x844"

# 3. 版式健康度 + 缺陷明细
python tools/page-audit/analyze.py tools/page-audit/results.jsonl

# 4. 字体属性矩阵与差异清单
python tools/page-audit/typo.py
```

`driver.js` 支持用环境变量覆盖默认值：`PAGES=<清单路径>`、`CDP=<调试地址>`、`LIMIT=<前 N 页>`。

`probe.js` 返回的是探针结果，`q.js` 用来做单点溯源（某个选择器命中了哪些规则、最终计算值是多少）：

```bash
cat > /tmp/spec.json <<'JSON'
[{"url":"https://demo1.lisungroup.com/standards/xxx.html","sel":"table td","props":["padding","line-height"]}]
JSON
node tools/page-audit/q.js /tmp/spec.json
```

## 中文站

```bash
PAGES=tools/page-audit/pages-cn.tsv OUT=tools/page-audit/results-cn-raw.tsv \
  bash tools/page-audit/run-cn.sh
```

三个必须知道的前提：

1. **用 agent-browser，不要用 driver.js**。`demo.lisungroup.cn` 前面是阿里云 ESA，自建 headless Chrome 一旦建立 CDP 会话就被注入挑战脚本：`Runtime.evaluate` 60s 超时、`Page.navigate` 45s 超时，`Emulation.setDeviceMetricsOverride` / `setUserAgentOverride` 还会加剧，整批必挂。agent-browser 的浏览器单页约 4s，126 个采样点 7–8 分钟跑完。
2. **每个 demo 站 URL 都要带 `?cb=<纳秒>`**。ESA 对 HTML 缓存 7200s（`Age` / `Ali-Swift-Global-Savetime` / `EagleId`），不带参数会量到两小时前的页面。`run-cn.sh` 已自动处理，生产站 www 不加。
3. **两站是独立安装**。`demo1.lisungroup.com`（源站 144.202.10.167，只有 FTP）与 `demo.lisungroup.cn`（源站 43.142.143.210，SSH）不是同一份主题目录，改动必须分别部署；也正因此，不要把规则直接追加在服务器文件上，否则与仓库副本漂移（已发生过一次）。

## 指标含义

- `ovf`：页面级横向溢版（`scrollWidth - innerWidth`），>0 表示整页被撑破
- `offN`：文字元素超出视口左右边界（包含滚动容器内的正常越界）
- `clipN`：`scrollWidth > clientWidth` 且容器 `overflow:hidden`，文字被裁
- `escN`：子元素右边界超出父容器 6px 以上而父容器不裁剪
- `ovl`：两个文字叶子元素两轴交叠都 >4px，即压字
- `typo`：指定标签的 font-size / line-height / font-weight / color 众数
- `marks`：header / h1 / 侧栏 / 主栏 / 表单 / 导航 / footer 的坐标与尺寸
- `img0`：破图数量（`naturalWidth === 0` 且渲染宽度 >4px）。**判定前必须先触发懒加载**：评论区等区块是 `loading="lazy"`，不滚动时 `src` 还是 1×1 的 `data:` 占位，会被误判成破图。`driver.js` 导航后会把所有 `img[loading=lazy]` 改成 `eager` 并滚到底再回顶部，探针本身也排除了 `data:` 占位。用 `run-cn.sh` 时没有预热步骤，单次报出破图要先复测三次再定性——批量采集偶尔会读到「浏览器中止请求、`complete=true` 但 `naturalWidth=0`」的瞬间状态。

## 判读注意

1. **隐藏元素要排除**：`.wpforms-label-hide` 的必填星号、移出画布的移动端菜单都会制造假重叠/假裁切。
2. **不要用全页众数当基准**：同一页里可以同时存在 13px 正文与 14px 简介，众数只代表分布最多的那个。对比必须落到同一区块（同结构）的选择器上。
3. **结构不同的页面没有可比性**：生产站的 cases 归档按月分组、sitemap 是纯文本列表，字号差异属版式差异，不是缺陷。
4. **两边不存在的元素不要比**：新主题新增的侧栏询价表单、表格工具栏按钮、移动端标签栏，生产站都没有对应元素，探针比出来的 `input`/`button`/`li` 差异是「两组不同元素比大小」，不是错位。要先确认生产站同位置有没有这个东西。
5. `?cb=` 缓存绕参：demo1 有 Cache Enabler + Cloudflare，中文站有 Cache Enabler + Redis + 阿里云 ESA，改完样式后必须带随机参数重开页面，否则读到旧 HTML 里的旧版本号。

## Tab 标签栏审计

详情页的 tab 与表单是同一类问题：五套模板共用一套标记，尺寸却各写一套。`tab-probe.js` 逐项量容器与标签：

```bash
# 线上现状
node tools/page-audit/tab-probe.js "<url>" 440 956
# 部署前预演：注入本地 forms-unify.css
node tools/page-audit/tab-probe.js "<url>" 1280 900 css/forms-unify.css
# 顺手截图（可选，截 .right_header_sticky 区域）
node tools/page-audit/tab-probe.js "<url>" 440 956 none out.png
```

中文站要过 ESA，用页面内版本配合 agent-browser：

```bash
agent-browser --session tab set viewport 440 956
agent-browser --session tab open "https://demo.lisungroup.cn/cases/12432.html?cb=$(date +%s%N)"
agent-browser --session tab eval --stdin < tools/page-audit/tab-probe-page.js
```

三条经验：

1. **`var()` 失效不报错，只默默退回继承值**。`--font-size-detail-control` 被引用 5 次没定义，产品详情继承到 13px、其他页 14px，量出来"每页都不一样"却找不到任何一条写 13px 的规则。先查变量有没有定义，再看规则。
2. **同一组尺寸写在 `li` 和写在 `li > a` 上是两种盒模型**。要统一就把 padding 收在一个元素上，另一个用 `::after` 绝对定位补点击区；负外边距会把两侧 padding 叠加回去，越算越乱。
3. **绝对定位的包含块可能是 `<a>` 而不是 `li`**。页面里给 `.tab_nav a` 加了定位后，`a::after{inset:0}` 只盖住文字盒，内边距区域点不到链接。要用等量负偏移撑回去，并用 `elementFromPoint` 在标签左右边缘各点一次验证。

## 表单组件审计

同一张询盘表单在各页面被不同的页面级 CSS 覆盖，会出现「同一端、不同页、按钮大小不一样」。这组工具专门查这类问题：

```bash
# 逐个控件量几何/字体/边框，输出每条字段一行
node tools/page-audit/form-probe.js            # 探针本体（由 driver.js 或 agent-browser 执行）

# 批量采集：两站 × 指定视口 × forms-pages.tsv / pages-cn.tsv
SITES=https://demo1.lisungroup.com OUT=_tmp/forms.tsv VIEWPORTS=mobile:440x956 \
  bash tools/page-audit/form-audit.sh

# 部署前预演：把本地 CSS 注入线上页面，量完顺手截图；css 传 none 则只量现状
node tools/page-audit/inject-test.js "https://demo1.lisungroup.com/e-catalog.html?cb=1" \
  css/forms-unify.css 440 956 _tmp/shot.png
```

排查用的四个小工具：

| 工具 | 什么时候用 |
| --- | --- |
| `why.js <url> <sel> <prop> [vw] [none]` | 某个属性最终值是谁写的。打印所有命中规则（文件、媒体查询、`!important`），按层叠顺序排列 |
| `dump-chain.js <url> <sel> [vw]` | 元素一路向上 8 层的宽度 / padding / overflow / box-sizing，查"右边框为什么被裁" |
| `sheet-check.js <url>` | 某个样式表在页面上有没有被完整解析（规则数、媒体查询、最后一条），查"规则写了却不生效" |
| `dump-inline.js <url> [vw]` | 导出页面内联 `<style>` 里与表单相关的片段，定位 wp-custom-css / 页面内容里的内联样式 |

三条经验：

1. **`overflow:hidden` + 宽度刚好 100% 会把 1px 边框裁掉**。`max-width:103%` 那类补偿性 hack 在 `box-sizing:border-box` 下必然溢出，先查有没有人写过 103%。
2. **ID 选择器赢过任何 class 选择器**。`#wpforms-9600 input` 压得住 `html body .wpforms-container-full .wpforms-form .wpforms-field input`，想统一必须让源文件本身的 ID 规则也改，或把统一层也写成 ID 级。
3. **改了 CSS 必须升 `?v=`**。内容变了 URL 不变，浏览器 / Cache Enabler / Cloudflare 都会给旧文件，量出来像是"没生效"。

## 验证码算式审计

同一张表单的算术题（"5 + 1 ="）字号能被写成 11 / 12 / 14 / 16px 四种，行高、字重也跟着乱，而输入框是统一的 38px，于是这一行怎么看都不齐。`captcha-probe.js` 把 `.wpforms-field-captcha` 内所有可见节点逐个列出，并直接量输入框与提交按钮的相交面积：

```bash
# 线上现状
node tools/page-audit/captcha-probe.js "<url>" 440 956
# 部署前预演（注入本地 forms-unify.css）
node tools/page-audit/captcha-probe.js "<url>" 1280 900 css/forms-unify.css
# 顺手截验证码这一小块，3 倍缩放
node tools/page-audit/captcha-probe.js "<url>" 440 956 none out.png
```

输出里出现 `** OVERLAP npx2 **` 就表示输入框被按钮压住了。中文站过 ESA，用页面内版本：

```bash
agent-browser --session cap set viewport 440 956
agent-browser --session cap open "https://demo.lisungroup.cn/products/1790.html?cb=$(date +%s%N)"
agent-browser --session cap eval --stdin < tools/page-audit/captcha-probe-page.js
```

三条经验：

1. **算式节点有三套类名**：老版 `.wpforms-captcha-equation` / `.wpforms-captcha-math > span`，新版 `.wpforms-captcha-eq`，还有包装 `.wpforms-captcha-question`。只写一种会在某些页面漏掉，探针不预设类名就是为了看清到底哪一层在生效。
2. **改算式字号必须同时验重叠**。字号从 11px 到 14px，算式宽度涨 30px，窄侧栏里足够把验证码输入框推到提交按钮下面（案例详情 440 曾叠了 89px）。只看字号会以为改好了。
3. **`.wpforms-container` 就是 `#wpforms-9600` 本身**，要提特异性写 `#wpforms-9600.wpforms-container`（同元素），写成后代选择器永不匹配。

## 几何对照与整行截图

`captcha-probe.js` 只看验证码字段内部，量不到「按钮其实放在字段外面的行容器里」这种结构（产品详情、中文站案例页都是这样）。这两个工具补上：

```bash
# 任意选择器逐个输出 [宽x高 @ 左..右 y 上..下] + display/flex/wrap/align/gap
node tools/page-audit/geo.js "<url>" 768 900 ".left_wrap.sidebar,.wpforms-field-captcha,.captcha-submit-row,.wpforms-submit"

# 注入本地 CSS 预演，再量（第 6 个参数是 css 路径，none 表示不注入）
node tools/page-audit/geo.js "<url>" 971 900 ".wpforms-captcha-math,.wpforms-submit-container" css/detail-shared.css

# 只截这一行，2 倍缩放、四周留 14px
node tools/page-audit/row-shot.js "<url>" 768 900 ".captcha-submit-row" out.png
```

`geo.js` 的判读口径就三句话：**三个元素的 `y` 上沿和 `y+h` 下沿一致 → 同一行且上下齐**；**`左..右` 区间互不相交 → 不重叠**；**`.wpforms-field-captcha` 的 `wrap=nowrap` → 没换行**。三样缺一条就是没做完。

`row-shot.js` 存在的理由：数字全绿但看起来还是歪的时候（差 1~2px 的视觉位移、占位文字被裁），几何量不出来，只能看图。截图坐标要加 `scrollX/scrollY`，否则长页面上截到的是错位置。

## 单行验证码这一行的几条硬结论

- 三项的物理下限是 **196px**（算式 82 + gap 2 + 输入框 56 + gap 2 + 按钮 54）。容器窄于 196px 就必然重叠或换行，只能改布局，不能靠调字号救。
- 768–970px 这段视口刚进入双栏，侧栏被 `min-width:256px` 卡住、内容宽只有 178–197px，是唯一真正放不下的区间 —— 处理方式是这一档改单栏堆叠（生产站同页 768 端本来就是单栏满宽 677px）。
- 算式容器的 `gap` 从 4px 收到 2px，正是 971px 档位从「重叠 3px」变成「刚好 196px」的那 2px。
- `clamp(60px,30%,98px)` 这类百分比写法在嵌套容器里会循环求值（百分比相对父容器，而父容器宽度又由这个元素决定），实测永远落在下限，不要用。
- webfont 加载前算式会宽 8px 左右，1024px 档位只剩 11px 余量时表现为偶发重叠（3 次里 1 次）。回归要同一档跑 3 次以上，或者直接把余量做到 15px 以上。


## 单条规则溯源

`rule-check.js` 回答"这条属性到底是谁写的、为什么是它赢"：

```bash
node tools/page-audit/rule-check.js "<url>" ".wpforms-field-captcha" flex-wrap 1280 [css]
```

输出每个命中规则的特异性 `[id,class,element]`、是否 `!important`、所在文件、媒体查询，按层叠顺序排列。比 `why.js` 多两件事：可以带注入样式表，以及能看出同文件里"后面的同特异性规则把前面那条盖掉"的情况 —— 这是最容易白改的一种。

## 输出

- `results.jsonl`：每行一个采样点（含原始探针 JSON）
- `report_raw.md`：版式健康度表 + 缺陷明细
- `typo_matrix.csv` / `typo_diff.md`：字体属性矩阵与差异清单
