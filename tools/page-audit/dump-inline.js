// 2026-11-26 09:40 CST：打印页面内联 <style> 中与表单相关的片段，定位 wp-custom-css / 主题内联源。
// 用法：node dump-inline.js <url> [vw] [vh]
const http = require('http');
const URL_ = process.argv[2];
const VW = Number(process.argv[3] || 440), VH = Number(process.argv[4] || 956);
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
  var out=[];
  [].slice.call(document.querySelectorAll('style')).forEach(function(s,i){
    var t=s.textContent||'';
    if(/wpforms|leave_form|formwrap/.test(t)){
      var keep=[];
      t.split('}').forEach(function(chunk){
        if(/wpforms|leave_form|formwrap/.test(chunk)) keep.push(chunk.slice(-260)+'}');
      });
      out.push({i:i, len:t.length, clip:keep.join('\\n')});
    }
  });
  return JSON.stringify({n:out.length, styles:out});
})()
`;

(async () => {
  const ver = await getJSON('http://127.0.0.1:9333/json/version');
  const cdp = await CDP.connect(ver.webSocketDebuggerUrl);
  const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
  const S = (m, p) => cdp.send(m, p, sessionId);
  await S('Page.enable'); await S('Runtime.enable');
  await S('Emulation.setDeviceMetricsOverride', { width: VW, height: VH, deviceScaleFactor: 1, mobile: VW < 700 });
  await S('Page.navigate', { url: URL_ });
  for (let i = 0; i < 40; i++) { await sleep(300); const r = await S('Runtime.evaluate', { expression: 'document.readyState', returnByValue: true }); if (r.result && r.result.value === 'complete') break; }
  await sleep(800);
  const r = await S('Runtime.evaluate', { expression: JS, returnByValue: true });
  const v = r.result && r.result.value;
  const d = JSON.parse(v);
  console.log('inline styles with form rules:', d.n);
  d.styles.forEach(s => console.log('\n--- style#' + s.i + ' len=' + s.len + '\n' + s.clip));
  process.exit(0);
})();
