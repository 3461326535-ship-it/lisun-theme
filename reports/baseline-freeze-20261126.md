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
- 4 个被判为服务器额外版本：
  - 两个 PHP 文件的规范化文本 diff 为空，但字节哈希不同；部署前仍须检查 BOM/CRLF，不能直接视为字节一致。
  - `css/en-search.css`：删除 PR 中的 45px 搜索控件页面例外，转而依赖最后加载的统一层 38px 规则；这是候选修正，必须通过搜索页多端实测后决定是否吸收。
  - `css/products-detail-en-mobile.css`：产品详情验证码字段改为 `height:auto; min-height:38px`，直接逆转 PR 的 34px 对齐设计；目前标记为未验证服务器实验/潜在回归。

### 英文测试站

- 30 个与 PR #2 完全一致。
- `css/products-detail-cn-mobile.css` 保持 Master 版本，符合语言分支用途。
- `css/case-detail-tabs.css`、`css/news-detail-tabs.css` 未部署，属于中文详情页资源。
- `css/en-search.css` 含与中文站相同的服务器后续修正。
- 两个详情 PHP 文件规范化文本 diff 为空，但字节哈希不同；仍需在部署前检查 BOM/CRLF。

## 两站一致性

在上述 36 个生产文件中，31 个字节一致，5 个路径存在差异：

- `css/case-detail-tabs.css`
- `css/news-detail-tabs.css`
- `css/products-detail-cn-mobile.css`
- `css/products-detail-en-mobile.css`
- `css/en-search.css`

前三项可由语言部署选择解释；后两项包含服务器后续 CSS 变体，必须单独验证，不能归因于语言分支。公共 PHP 模板的规范化文本未发现实质漂移，但仍保留字节级检查要求。

## 初步结论

当前部署版整体接近 PR #2，并包含至少两项 PR 之外的 CSS 变体；它们尚不能自动视为正确修复。因此不能直接回退 Master，也不能把 PR #2 或服务器变体原样作为最终版本。下一步以干净 Master 分支为基础，逐项引入已验证修复；服务器变体须通过对应页面和断点实测后再决定是否吸收。

## 可复现性说明

- CSV 中的 40 位 `current/master/pr` 值是 Git blob SHA-1，不是文件 SHA-256。
- `current` 来自冻结快照，不能仅凭 Git refs 重算；逐文件 SHA-256 见两个快照目录内的 `snapshot-manifest.json`。
- `master` 与 `origin/pr-2` 在生成时固定为本文记录的提交。
- `chinese-server-extra.patch` 使用 `git cat-file blob origin/pr-2:<path>` 提取精确 PR blob，并以 `core.autocrlf=false`、忽略行尾空白的方式生成语义 diff；文件头记录 PR blob 与提取文件 blob，便于审计换行差异。
