// 2026-11-26 10:30 CST：注入统一层后，回溯某个元素上某个属性到底被哪条规则写成最终值。
// 用法：node why.js <url> <selector> <prop> [vw]
const fs = require('fs');
const http = require('http');
const URL_ = process.argv[2], SEL = process.argv[3], PROP = process.argv[4] || 'height';
const VW = Number(process.argv[5] || 440);
const CSS = process.argv[6] === 'none' ? '' : fs.readFileSync('css/forms-unify.css', 'utf8');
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
    return new Promise((res, rej) => { this.pending.set(id, { res, rej }); this.ws.send(JSON.stringify({ id, method, params, sessionId })); setTimeout(() => { if (this.pending.has(id)) { this.pending.delete(id); rej(new Error('timeout')); } }, 45000); });
  }
}

const JS = `
(function(sel, prop){
  var el = document.querySelector(sel);
  if (!el) return JSON.stringify({err:'no el'});
  var hits = [];
  function walk(rules, media, href, idx){
    for (var i=0;i<rules.length;i++){
      var r = rules[i];
      if (r.type === 4) { walk(r.cssRules, (r.conditionText||''), href, idx); continue; }
      if (!r.selectorText) continue;
      var ok=false; try{ ok = el.matches(r.selectorText);}catch(e){continue;}
      if(!ok) continue;
      var v = r.style.getPropertyValue(prop);
      if (v) hits.push({sheet: href.slice(0,34), media: media, sel: r.selectorText.slice(0,120), v: v, imp: r.style.getPropertyPriority(prop)});
    }
  }
  var sheets = [];
  for (var s=0;s<document.styleSheets.length;s++){
    var sh = document.styleSheets[s];
    try { walk(sh.cssRules, '', (sh.href||'inline-style').split('/').pop().slice(0,34), s); } catch(e){}
    sheets.push((sh.href||'inline').split('/').pop().slice(0,30));
  }
  return JSON.stringify({final: getComputedStyle(el).getPropertyValue(prop), hits: hits, sheets: sheets});
})(SEL, PROP)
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
  await sleep(1000);
  if (CSS) {
    await S('Runtime.evaluate', { expression: `(function(){var s=document.createElement('style');s.id='unify-test';s.textContent=${JSON.stringify(CSS)};document.head.appendChild(s);return 1;})()`, returnByValue: true });
    await sleep(400);
  }
  const r = await S('Runtime.evaluate', { expression: JS.replace('SEL', JSON.stringify(SEL)).replace('PROP', JSON.stringify(PROP)), returnByValue: true });
  const d = JSON.parse(r.result.value);
  console.log('FINAL', d.final, '| sheets:', (d.sheets || []).length);
  (d.hits || []).forEach(h => console.log(` - [${h.imp ? '!' : ' '}] ${h.v}  <= ${h.sheet}  @${h.media || 'all'}  | ${h.sel}`));
  process.exit(0);
})();
