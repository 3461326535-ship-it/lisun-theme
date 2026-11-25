# 2026-11-25 14:40 CST：审计结果比对器。
# 读 results.jsonl，按 (page, vp) 对齐 demo1 与 www，输出：版式健康度 + 字体属性差异 + 关键区块坐标差。
import json, io, sys, re, collections

SRC = sys.argv[1] if len(sys.argv) > 1 else 'tools/page-audit/results.jsonl'
rows = [json.loads(l) for l in io.open(SRC, encoding='utf-8') if l.strip()]

def short(site):
    return 'demo1' if 'demo1' in site else ('www' if 'www.' in site else site)

idx = {}
for r in rows:
    if 'error' in r:
        idx[(r['page'], r['vp'], short(r['site']))] = r
        continue
    idx[(r['page'], r['vp'], short(r['site']))] = r

pages = sorted({p for (p, v, s) in idx})
vps = ['pc', 'tablet', 'mobile']
TAGS = ['h1', 'h2', 'h3', 'h4', 'p', 'li', 'td', 'a', 'button', 'input', 'label']

lines = []
def w(s=''):
    lines.append(s)

w('# 页面审计：demo1 vs www')
w()
for vp in vps:
    w('## %s' % {'pc': 'PC 1280x900', 'tablet': '平板 768x1024', 'mobile': '手机 390x844'}[vp])
    w()
    w('| 页面 | 横向溢版 | 越界元素 | 文字裁切 | 溢出父级 | 重叠 | 破图 | 字体差异 |')
    w('|---|---|---|---|---|---|---|---|')
    for p in pages:
        d = idx.get((p, vp, 'demo1')); t = idx.get((p, vp, 'www'))
        if not d or 'error' in d:
            w('| %s | 采集失败 | - | - | - | - | - | %s |' % (p, (d or {}).get('error', 'missing')))
            continue
        diff = []
        if t and 'error' not in t:
            for tag in TAGS:
                a = d.get('typo', {}).get(tag); b = t.get('typo', {}).get(tag)
                if not a or not b:
                    continue
                def val(x):
                    m = re.match(r'^([0-9.]+)px', x or '')
                    return float(m.group(1)) if m else None
                same = True
                for k in ('fs', 'lh'):
                    va, vb = val(a[k]), val(b[k])
                    if va is None or vb is None:
                        same = same and (a[k] or '') == (b[k] or '')
                    elif abs(va - vb) >= 1:
                        same = False
                if a['fw'].split(' ')[0] != b['fw'].split(' ')[0]:
                    same = False
                if not same:
                    diff.append('%s(%s/%s vs %s/%s)' % (tag, a['fs'].split(' ')[0], a['lh'].split(' ')[0], b['fs'].split(' ')[0], b['lh'].split(' ')[0]))
        w('| %s | %s | %s | %s | %s | %s | %s | %s |' % (
            p, d.get('ovf'), d.get('offN'), d.get('clipN'), d.get('escN'),
            len(d.get('ovl', [])), d.get('img0'),
            '; '.join(diff) if diff else '一致' if t else '缺 www 数据'))
    w()

# 缺陷明细
w('## 缺陷明细（demo1）')
w()
for vp in vps:
    for p in pages:
        d = idx.get((p, vp, 'demo1'))
        if not d or 'error' in d:
            continue
        bits = []
        if d.get('ovf', 0) > 0: bits.append('横向溢版 %spx（scrollWidth %s vs vw %s）' % (d['ovf'], d['sh'], d['vw']))
        for o in d.get('off', [])[:3]: bits.append('越界 %s left=%s right=%s 「%s」' % (o['s'], o['l'], o['r'], o['t']))
        for c in d.get('clip', [])[:3]: bits.append('裁切 %s %s/%s 「%s」' % (c['s'], c['sw'], c['cw'], c['t']))
        for e in d.get('esc', [])[:3]: bits.append('溢出父级 %spx %s 「%s」' % (e['over'], e['s'], e['t']))
        for o in d.get('ovl', [])[:3]: bits.append('重叠 %s × %s (%sx%s) 「%s」' % (o['a'], o['b'], o['ox'], o['oy'], o['at']))
        if d.get('img0'): bits.append('破图 %s 张' % d['img0'])
        if bits:
            w('**%s / %s**' % (p, vp))
            for b in bits: w('- ' + b)
            w()

io.open('tools/page-audit/report_raw.md', 'w', encoding='utf-8').write('\n'.join(lines))
print('\n'.join(lines[:80]))
print('...')
print('written tools/page-audit/report_raw.md', len(lines), 'lines')
