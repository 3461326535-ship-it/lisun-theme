# 测试站冻结基线（2026-11-26）

## 冻结快照

快照保存在工作区外：`D:\20261126-lisuntheme-snapshots\20261126-1705`。

- 英文测试站：329 个文件，5,907,633 bytes；通过 FTP 逐文件下载并生成 SHA-256 清单。
- 中文测试站：1,097 个文件，28,883,972 bytes；服务器打包后下载，归档 SHA-256：`7f94861e5ccd8b9fa0215ea9b5bb475c07b0bf7d89b574b0c5c9af78c10ee321`，并在本地解包生成逐文件 SHA-256 清单。
- 未改动或回退两个测试站。

## Git 状态

- 本地 Master：`565e93a`
- PR #2：`1298aa8`
- 英文测试站 `.git/refs/heads/master`：`a1c906e4dbcf67edee76d04fb70014ad521da800`
- 中文测试站 HEAD：`565e93a`，但工作目录存在大量部署差异和历史备份。

服务器 Git HEAD 不能代表实际部署内容，因此后续以冻结快照文件哈希为准。

## PR 生产文件分类

比较 PR #2 涉及的 36 个生产文件（排除 `docs/`、`tools/`）：

### 中文测试站

- 32 个与 PR #2 完全一致。
- 4 个被判为服务器额外版本；其中两个 PHP 文件没有文本差异，实际有内容差异的是：
  - `css/en-search.css`：删除 PR 中会被统一层覆盖的 45px 搜索控件死规则。
  - `css/products-detail-en-mobile.css`：产品详情验证码字段恢复 `height:auto; min-height:38px`。

### 英文测试站

- 30 个与 PR #2 完全一致。
- `css/products-detail-cn-mobile.css` 保持 Master 版本，符合语言分支用途。
- `css/case-detail-tabs.css`、`css/news-detail-tabs.css` 未部署，属于中文详情页资源。
- `css/en-search.css` 含与中文站相同的服务器后续修正。
- 两个详情 PHP 文件哈希不同但无文本差异。

## 两站一致性

在上述 36 个生产文件中，31 个完全一致；5 个差异均为语言专属资源或语言分支选择：

- `css/case-detail-tabs.css`
- `css/news-detail-tabs.css`
- `css/products-detail-cn-mobile.css`
- `css/products-detail-en-mobile.css`
- `css/en-search.css`

未发现公共 PHP 模板在两个测试站之间发生实质性漂移。

## 初步结论

当前部署版整体接近 PR #2，并包含至少两项 PR 之后的修正。因此不能直接回退 Master，也不能把 PR #2 原样作为最终版本。下一步应以干净 Master 分支为基础，逐项引入已验证修复，并把服务器后续修正一并纳入。
