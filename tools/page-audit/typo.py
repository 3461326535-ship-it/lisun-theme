# 2026-11-25 14:50 CST：字体属性矩阵与差异清单（去噪：只比数值/权重）
import json, io, re, collections, sys

SRC = 'tools/page-audit/results.jsonl'
rows = [json.loads(l) for l in io.open(SRC, encoding='utf-8') if l.strip()]
rows = [r for r in rows if 'error' not in r]
TAGS = ['h1', 'h2', 'h3', 'h4', 'p', 'li', 'td', 'a', 'button', 'input', 'label']

def clean(s):
    return re.sub(r'\s+x[0-9]+$', '', s or '')

def num(s):
    m = re.match(r'^([0-9.]+)px', clean(s))
    return float(m.group(1)) if m else None

def wgt(s):
    return clean(s) or ''

data = {}   # (page, vp, site) -> typo
for r in rows:
    site = 'demo1' if 'demo1' in r['site'] else 'www'
    data[(r['page'], r['vp'], site)] = r.get('typo', {})

pages = sorted({k[0] for k in data})
vps = ['pc', 'tablet', 'mobile']

lines = ['# 字体属性差异（demo1 vs www）', '']
csv = ['page,vp,tag,site,fs,lh,fw,n']

for vp in vps:
    lines.append('## %s' % vp)
    lines.append('')
    for p in pages:
        a = data.get((p, vp, 'demo1'), {})
        b = data.get((p, vp, 'www'), {})
        for t in TAGS:
            for site, src in (('demo1', a), ('www', b)):
                if t in src:
                    csv.append('%s,%s,%s,%s,%s,%s,%s,%s' % (p, vp, t, site, num(src[t]['fs']), num(src[t]['lh']) if num(src[t]['lh']) else src[t]['lh'], wgt(src[t]['fw']), src[t]['n']))
            if t not in a or t not in b:
                continue
            d = []
            for k in ('fs', 'lh'):
                va, vb = num(a[t][k]), num(b[t][k])
                if va is None or vb is None:
                    if clean(a[t][k]) != clean(b[t][k]):
                        d.append('%s %s→%s' % (k, clean(a[t][k]), clean(b[t][k])))
                elif abs(va - vb) >= 1:
                    d.append('%s %s→%s' % (k, va, vb))
            if wgt(a[t]['fw']) != wgt(b[t]['fw']):
                d.append('fw %s→%s' % (wgt(a[t]['fw']), wgt(b[t]['fw'])))
            if d:
                lines.append('- %s `%s`: %s  (demo1 n=%s / www n=%s)' % (p, t, ', '.join(d), a[t]['n'], b[t]['n']))
    lines.append('')

# demo1 自身跨页一致性：同一标签出现多种字号
lines.append('## demo1 自身跨页不一致（同标签多字号）')
lines.append('')
for vp in vps:
    for t in TAGS:
        m = collections.defaultdict(list)
        for p in pages:
            src = data.get((p, vp, 'demo1'), {})
            if t in src:
                m[num(src[t]['fs'])].append(p)
        if len(m) > 1:
            lines.append('- %s `%s`: %s' % (vp, t, '; '.join('%spx×%d(%s)' % (k, len(v), ','.join(v[:3])) for k, v in sorted(m.items(), key=lambda x: -len(x[1])))))
    lines.append('')

io.open('tools/page-audit/typo_diff.md', 'w', encoding='utf-8').write('\n'.join(lines))
io.open('tools/page-audit/typo_matrix.csv', 'w', encoding='utf-8').write('\n'.join(csv))
print('\n'.join(lines[:70]))
print('...')
print('wrote typo_diff.md / typo_matrix.csv')
