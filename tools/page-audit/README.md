# page-audit

页面版式与字体审计工具，用于对比 `demo1.lisungroup.com`（主题分支）与 `www.lisungroup.com`（生产站）在 PC / 平板 / 手机三端的落位与字体属性。

## 依赖

- Chrome（任意新版本，脚本通过 CDP 驱动）
- Node 22+（使用全局 `WebSocket`；Node 18 不满足要求）
- Python 3（只用于结果比对，无第三方库）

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

# 4. 组件级字体、关键位置、健康度和跨页一致性报告
python tools/page-audit/compare.py \
       tools/page-audit/results.jsonl \
       tools/page-audit/out
```

驱动会校验实际导航 URL；任何页面失败都会写入 `error` 记录并以非零状态退出，避免批量审计“假成功”。可通过 `CDP`、`CDP_TIMEOUT_MS` 和 `PAGES` 环境变量覆盖调试端点、命令超时和页面清单。中文站应使用 `PAGES=tools/page-audit/pages-zh.tsv`，其中产品与应用详情采用站点规范化数字路径。

`probe.js` 返回的是探针结果，`q.js` 用来做单点溯源（某个选择器命中了哪些规则、最终计算值是多少）：

```bash
cat > /tmp/spec.json <<'JSON'
[{"url":"https://demo1.lisungroup.com/standards/xxx.html","sel":"table td","props":["padding","line-height"]}]
JSON
node tools/page-audit/q.js /tmp/spec.json
```

## 指标含义

- `ovf`：页面级横向溢版（`scrollWidth - innerWidth`），>0 表示整页被撑破
- `offN`：文字元素超出视口左右边界（排除 `overflow-x:auto/scroll` 容器内的正常横向滚动）
- `clipN`：`scrollWidth > clientWidth` 且容器 `overflow:hidden`，文字被裁
- `escN`：子元素右边界超出父容器 6px 以上而父容器不裁剪
- `ovl`：两个可见文字字形两轴交叠都 >4px；会裁掉 line-clamp/overflow 隐藏的字形后再判定
- `typo`：指定标签的 font-family / font-size / font-weight / line-height / letter-spacing / color / text-align / text-transform 众数
- `marks`：header / nav / breadcrumb / h1 / 侧栏 / 主栏 / Tab / 表格 / 表单 / 验证码 / 按钮 / 关联内容 / footer 的坐标与尺寸
- `samples`：正文、表格单元格、Tab、卡片标题、表单等首个可见组件的精确字体属性与坐标
- `img0`：破图数量（`naturalWidth === 0` 且渲染宽度 >4px）

## 判读注意

1. **隐藏元素要排除**：`.wpforms-label-hide` 的必填星号、移出画布的移动端菜单都会制造假重叠/假裁切。
2. **不要用全页众数当基准**：同一页里可以同时存在 13px 正文与 14px 简介，众数只代表分布最多的那个。对比必须落到同一区块（同结构）的选择器上。
3. **结构不同的页面没有可比性**：生产站的 cases 归档按月分组、sitemap 是纯文本列表，字号差异属版式差异，不是缺陷。
4. `?cb=` 缓存绕参：demo1 有 Cache Enabler + Cloudflare，改完样式后必须带随机参数重开页面，否则读到旧 HTML 里的旧版本号。

## 输出

- `results.jsonl`：每行一个采样点（含原始探针 JSON）
- `report_raw.md`：版式健康度表 + 缺陷明细
- `typo_matrix.csv` / `typo_diff.md`：字体属性矩阵与差异清单
