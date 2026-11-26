#!/usr/bin/env python3
"""Compare test/production audit JSONL with component-level typography and geometry."""
import csv
import io
import json
import os
import pathlib
import sys
from collections import defaultdict

src = pathlib.Path(sys.argv[1] if len(sys.argv) > 1 else "tools/page-audit/results.jsonl")
out_dir = pathlib.Path(sys.argv[2] if len(sys.argv) > 2 else "tools/page-audit/out")
out_dir.mkdir(parents=True, exist_ok=True)
rows = [json.loads(line) for line in io.open(src, encoding="utf-8") if line.strip()]
sites = []
for row in rows:
    if row.get("site") not in sites:
        sites.append(row.get("site"))
if len(sites) != 2:
    raise SystemExit(f"expected exactly 2 sites, got {sites}")
test_site, reference_site = sites
idx = {(r["page"], r["vp"], r["site"]): r for r in rows}
pages = sorted({r["page"] for r in rows})
vps = [v for v in ("pc", "tablet", "mobile") if any(r["vp"] == v for r in rows)]
font_keys = ("ff", "fs", "fw", "lh", "ls", "c", "ta", "tt")


def style_diff(a, b):
    if not a or not b:
        return []
    return [f"{k}:{a.get(k)}→{b.get(k)}" for k in font_keys if a.get(k) != b.get(k)]


def mark_delta(a, b):
    if not a or not b:
        return None
    return [a[i] - b[i] for i in range(4)]


md = ["# 页面审计对比", "", f"- 测试站：`{test_site}`", f"- 参考站：`{reference_site}`", ""]
component_rows = []
anchor_rows = []
health_rows = []
for vp in vps:
    md += [f"## {vp}", "", "|页面|健康度|组件字体差异|关键位置差异|", "|---|---|---|---|"]
    for page in pages:
        test = idx.get((page, vp, test_site))
        ref = idx.get((page, vp, reference_site))
        if not test or not ref or "error" in test or "error" in ref:
            err = (test or {}).get("error") or (ref or {}).get("error") or "missing"
            md.append(f"|{page}|采集失败：{err}|-|-|")
            continue
        health = []
        metrics = (("ovf", "横向溢出"), ("offN", "越界"), ("clipN", "裁切"), ("escN", "溢出父级"), ("img0", "破图"))
        for key, label in metrics:
            tv, rv = test.get(key, 0), ref.get(key, 0)
            if tv:
                state = "共同基线" if tv == rv else "测试站新增" if tv > rv else "测试站较少"
                health.append(f"{label}{tv}({state},参考{rv})")
        tv, rv = len(test.get("ovl", [])), len(ref.get("ovl", []))
        if tv:
            state = "共同基线" if tv == rv else "测试站新增" if tv > rv else "测试站较少"
            health.append(f"重叠{tv}({state},参考{rv})")
        health_rows.append({"page": page, "vp": vp, "site": test_site, "ovf": test.get("ovf", 0), "off": test.get("offN", 0), "clip": test.get("clipN", 0), "escape": test.get("escN", 0), "overlap": len(test.get("ovl", [])), "broken_images": test.get("img0", 0)})

        comp_diffs = []
        names = sorted(set(test.get("samples", {})) | set(ref.get("samples", {})))
        for name in names:
            a, b = test.get("samples", {}).get(name), ref.get("samples", {}).get(name)
            diffs = style_diff(a, b)
            component_rows.append({"page": page, "vp": vp, "component": name, "test_present": bool(a), "reference_present": bool(b), "font_diff": " | ".join(diffs), "test_style": json.dumps({k: a.get(k) for k in font_keys}, ensure_ascii=False) if a else "", "reference_style": json.dumps({k: b.get(k) for k in font_keys}, ensure_ascii=False) if b else ""})
            if diffs:
                comp_diffs.append(f"{name}({','.join(diffs[:3])})")

        anchor_diffs = []
        names = sorted(set(test.get("marks", {})) | set(ref.get("marks", {})))
        for name in names:
            a, b = test.get("marks", {}).get(name), ref.get("marks", {}).get(name)
            delta = mark_delta(a, b)
            severity = "missing" if bool(a) != bool(b) else ""
            if delta:
                max_abs = max(abs(x) for x in delta)
                severity = "review" if max_abs >= 2 else "info" if max_abs == 1 else "same"
                if severity == "review":
                    anchor_diffs.append(f"{name} Δ{delta}")
            anchor_rows.append({"page": page, "vp": vp, "anchor": name, "test": json.dumps(a), "reference": json.dumps(b), "delta_xywh": json.dumps(delta), "severity": severity})
        md.append(f"|{page}|{'；'.join(health) or '通过'}|{'；'.join(comp_diffs) or '一致'}|{'；'.join(anchor_diffs) or '≤1px/一致'}|")
    md.append("")

# Cross-page consistency uses exact component font signatures on the test site.
md += ["## 测试站组件跨页一致性", ""]
for vp in vps:
    signatures = defaultdict(lambda: defaultdict(list))
    for page in pages:
        row = idx.get((page, vp, test_site), {})
        for name, sample in row.get("samples", {}).items():
            if sample:
                sig = tuple(sample.get(k) for k in font_keys)
                signatures[name][sig].append(page)
    for name, groups in sorted(signatures.items()):
        if len(groups) > 1:
            summary = "; ".join(f"{len(ps)}页[{','.join(ps[:4])}]={sig}" for sig, ps in groups.items())
            md.append(f"- {vp} `{name}`：{summary}")
md.append("")

(out_dir / "comparison.md").write_text("\n".join(md), encoding="utf-8")
for filename, records in (("components.csv", component_rows), ("anchors.csv", anchor_rows), ("health.csv", health_rows)):
    with (out_dir / filename).open("w", encoding="utf-8", newline="") as f:
        if records:
            writer = csv.DictWriter(f, fieldnames=list(records[0]))
            writer.writeheader(); writer.writerows(records)
print(f"wrote {out_dir} ({len(rows)} records, {len(component_rows)} component rows)")
