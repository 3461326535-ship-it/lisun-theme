// 2026-11-26 12:20 CST：检查 forms-unify.css 在页面上是否被完整解析（规则数、媒体查询、最后一条规则）。
// 用法：node sheet-check.js <url> [vw]
const http = require('http');
const URL_ = process.argv[2], VW = Number(process.argv[3] || 440);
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
const JS = `
(function(){
  var out = {sheets: [], target: null};
  for (var i=0;i<document.styleSheets.length;i++){
    var sh = document.styleSheets[i];
    var name = (sh.href||'inline').split('/').pop();
    if (name.indexOf('forms-unify') >= 0) {
      var info = {href: name, n: 0, media: [], last: ''};
      try {
        info.n = sh.cssRules.length;
        for (var j=0;j<sh.cssRules.length;j++){
          var r = sh.cssRules[j];
          if (r.type === 4) info.media.push(r.conditionText + ' (' + r.cssRules.length + ' rules)');
          info.last = (r.selectorText || r.conditionText || r.cssText).slice(0,80);
        }
      } catch(e){ info.err = String(e); }
      out.target = info;
    }
    out.sheets.push(name);
  }
  // 同时把目标列元素的最终样式读出来
  var col = document.querySelector('.wpforms-layout-column');
  var f = document.querySelector('form.wpforms-form');
  out.col = col ? {w: Math.round(col.getBoundingClientRect().width), flex: getComputedStyle(col).flex, disp: getComputedStyle(col).display} : null;
  out.parent = col ? {disp: getComputedStyle(col.parentElement).display, w: Math.round(col.parentElement.getBoundingClientRect().width)} : null;
  out.formW = f ? Math.round(f.getBoundingClientRect().width) : null;
  return JSON.stringify(out);
})()
`;
(async () => {
  const ver = await getJSON('http://127.0.0.1:9333/json/version');
  const cdp = await CDP.connect(ver.webSocketDebuggerUrl);
  const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
  const S = (m, p) => cdp.send(m, p, sessionId);
  await S('Page.enable'); await S('Runtime.enable');
  await S('Emulation.setDeviceMetricsOverride', { width: VW, height: 956, deviceScaleFactor: 1, mobile: VW < 700 });
  await S('Page.navigate', { url: URL_ });
  for (let i = 0; i < 40; i++) { await sleep(300); const r = await S('Runtime.evaluate', { expression: 'document.readyState', returnByValue: true }); if (r.result && r.result.value === 'complete') break; }
  await sleep(1200);
  const r = await S('Runtime.evaluate', { expression: JS, returnByValue: true });
  console.log(r.result.value);
  process.exit(0);
})();
