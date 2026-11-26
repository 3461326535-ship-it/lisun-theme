// 2026-11-26 09:45 CST：打印某个元素的祖先链几何（宽、padding、overflow、box-sizing），
// 用于定位"输入框右边框被裁/与容器不对齐"这类问题。
// 用法：node dump-chain.js <url> <selector> [vw] [vh]
const http = require('http');
const URL_ = process.argv[2];
const SEL = process.argv[3];
const VW = Number(process.argv[4] || 440), VH = Number(process.argv[5] || 956);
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
(function(sel){
  var el = document.querySelector(sel);
  if (!el) return JSON.stringify({err:'not found'});
  var chain = [], e = el;
  for (var i=0;i<8 && e && e.nodeType===1;i++){
    var cs = getComputedStyle(e), r = e.getBoundingClientRect();
    chain.push({
      tag: e.tagName.toLowerCase(),
      cls: (typeof e.className==='string'?e.className:'').trim().slice(0,60),
      id: e.id||'',
      left: Math.round(r.left), right: Math.round(r.right), w: Math.round(r.width), h: Math.round(r.height),
      cssW: cs.width, pad: cs.padding, mar: cs.margin, box: cs.boxSizing,
      overflow: cs.overflow, maxW: cs.maxWidth, disp: cs.display, pos: cs.position
    });
    e = e.parentElement;
  }
  return JSON.stringify({vw: window.innerWidth, chain: chain});
})(SEL)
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
  await sleep(900);
  const r = await S('Runtime.evaluate', { expression: JS.replace('SEL', JSON.stringify(SEL)), returnByValue: true });
  const d = JSON.parse(r.result.value);
  console.log('vw', d.vw);
  (d.chain || []).forEach(c => console.log(
    `${c.tag}${c.id ? '#' + c.id : ''}.${c.cls.replace(/\s+/g, '.')} [${c.left},${c.right}] w=${c.w} h=${c.h} cssW=${c.cssW} pad=${c.pad} mar=${c.mar} box=${c.box} ovf=${c.overflow} maxW=${c.maxW} pos=${c.pos}`
  ));
  process.exit(0);
})();
