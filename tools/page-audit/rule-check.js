// 2026-11-26 11:45 CST：单元素属性溯源（含注入），用于确认某条规则到底有没有命中。
// 用法：node rule-check.js <url> <selector> <prop> [vw] [cssPath|none]
const fs = require('fs');
const http = require('http');
const URL_ = process.argv[2], SEL = process.argv[3], PROP = process.argv[4];
const VW = Number(process.argv[5] || 1280);
const CSS_ARG = process.argv[6] || 'none';
const CSS = CSS_ARG === 'none' ? 'none' : fs.readFileSync(CSS_ARG, 'utf8');
const sleep = ms => new Promise(r => setTimeout(r, ms));
const getJSON = u => new Promise((res, rej) => http.get(u, r => { let d = ''; r.on('data', c => d += c); r.on('end', () => { try { res(JSON.parse(d)); } catch (e) { rej(e); } }); }).on('error', rej));
class CDP {
  constructor(ws) { this.ws = ws; this.id = 0; this.pending = new Map(); }
  static async connect(u) {
    const ws = new WebSocket(u); await new Promise((r, j) => { ws.onopen = r; ws.onerror = j; });
    const c = new CDP(ws);
    ws.onmessage = ev => { const m = JSON.parse(ev.data); if (m.id && c.pending.has(m.id)) { const p = c.pending.get(m.id); c.pending.delete(m.id); m.error ? p.rej(new Error(m.error.message)) : p.res(m.result); } };
    return c;
  }
  send(method, params = {}, sessionId) {
    const id = ++this.id;
    return new Promise((res, rej) => { this.pending.set(id, { res, rej }); this.ws.send(JSON.stringify({ id, method, params, sessionId })); setTimeout(() => { if (this.pending.has(id)) { this.pending.delete(id); rej(new Error('timeout')); } }, 40000); });
  }
}
const SPEC = (sel) => {
  const ids = (sel.match(/#[\w-]+/g) || []).length;
  const cls = (sel.match(/\.[\w-]+|\[[^\]]+\]|:[\w-]+(\([^)]*\))?/g) || []).length;
  const el = (sel.replace(/#[\w-]+|\.[\w-]+|\[[^\]]+\]|::?[\w-]+(\([^)]*\))?|\*/g, '').match(/\b[a-zA-Z][\w-]*\b/g) || []).length;
  return `${ids},${cls},${el}`;
};
const CHECK = (sel, prop) => `
(function(){
  var el = document.querySelector(${JSON.stringify(sel)});
  if (!el) return JSON.stringify({ err: 'no element' });
  var matches = el.matches(${JSON.stringify(sel)});
  var hits = [];
  for (var i = 0; i < document.styleSheets.length; i++) {
    var sh = document.styleSheets[i], href = sh.href ? sh.href.split('/').pop() : 'inline';
    var rules;
    try { rules = sh.cssRules; } catch (e) { continue; }
    if (!rules) continue;
    (function walk(list, media) {
      for (var j = 0; j < list.length; j++) {
        var r = list[j];
        if (r.type === 4 && r.cssRules) { walk(r.cssRules, r.conditionText || 'media'); continue; }
        if (r.type !== 1 || !r.style) continue;
        for (var k = 0; k < r.selectorText.split(',').length; k++) {
          var one = r.selectorText.split(',')[k].trim();
          var m = false;
          try { m = el.matches(one); } catch (e) { m = false; }
          if (!m) continue;
          var v = r.style.getPropertyValue(${JSON.stringify(prop)});
          if (!v) continue;
          hits.push({ file: href, sel: one.slice(0, 120), val: v, imp: r.style.getPropertyPriority(${JSON.stringify(prop)}), media: media || '' });
        }
      }
    })(rules, '');
  }
  return JSON.stringify({ matches: matches, computed: getComputedStyle(el).getPropertyValue(${JSON.stringify(prop)}), hits: hits });
})()`;
(async () => {
  const ver = await getJSON('http://127.0.0.1:9333/json/version');
  const cdp = await CDP.connect(ver.webSocketDebuggerUrl);
  const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
  const S = (m, p) => cdp.send(m, p, sessionId);
  await S('Page.enable'); await S('Runtime.enable');
  await S('Emulation.setDeviceMetricsOverride', { width: VW, height: 900, deviceScaleFactor: 1, mobile: VW < 700 });
  await S('Page.navigate', { url: URL_ });
  for (let i = 0; i < 40; i++) { await sleep(300); const r = await S('Runtime.evaluate', { expression: 'document.readyState', returnByValue: true }); if (r.result && r.result.value === 'complete') break; }
  await sleep(700);
  if (CSS !== 'none') {
    await S('Runtime.evaluate', { expression: `(function(){var s=document.createElement('style');s.textContent=${JSON.stringify(CSS)};(document.head||document.documentElement).appendChild(s);return 1})()`, returnByValue: true });
    await sleep(300);
  }
  const r = await S('Runtime.evaluate', { expression: CHECK(SEL, PROP), returnByValue: true });
  const d = JSON.parse(r.result.value);
  if (d.err) { console.log(d.err); process.exit(0); }
  console.log('matches:', d.matches, '| computed:', d.computed);
  d.hits.sort((a, b) => (b.imp ? 1 : 0) - (a.imp ? 1 : 0));
  d.hits.forEach(h => {
    console.log(`  [${SPEC(h.sel).padEnd(6)}] ${h.imp ? '!' : ' '} ${h.val.padEnd(12)} ${h.file.padEnd(26)} ${h.media.slice(0, 34).padEnd(34)} ${h.sel}`);
  });
  process.exit(0);
})();
