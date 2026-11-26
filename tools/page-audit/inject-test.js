// 2026-11-26 10:15 CST：把本地 forms-unify.css 注入线上页面，量表单几何并截图。
// 用于在部署前验证"统一层"是否真的压住各页分叉，以及按钮/验证码是否还对得齐。
// 用法：node inject-test.js <url> <css> [vw] [vh] [outPng]
const fs = require('fs');
const http = require('http');
const URL_ = process.argv[2];
const CSS = process.argv[3] === 'none' ? 'none' : fs.readFileSync(process.argv[3], 'utf8');
const VW = Number(process.argv[4] || 440), VH = Number(process.argv[5] || 956);
const OUT = process.argv[6] || '';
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

const MEASURE = `
(function(){
  function R(el){ var r=el.getBoundingClientRect(); return {l:Math.round(r.left), r:Math.round(r.right), t:Math.round(r.top+scrollY), w:Math.round(r.width), h:Math.round(r.height)}; }
  var f = document.querySelector('form.wpforms-form');
  if (!f) return JSON.stringify({err:'no form'});
  var out = {form: R(f), items: []};
  [].slice.call(f.querySelectorAll('input,textarea,select,button')).forEach(function(el){
    var t=(el.type||'').toLowerCase();
    if (t==='hidden') return;
    var cs=getComputedStyle(el);
    if (cs.display==='none') return;
    out.items.push({tag:el.tagName.toLowerCase(), type:t, name:el.name||'', R:R(el),
      fs:cs.fontSize, lh:cs.lineHeight, pad:cs.padding, h:cs.height, w:cs.width,
      br:cs.borderRadius, bd:cs.borderWidth+' '+cs.borderColor, bg:cs.backgroundColor});
  });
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
  await S('Emulation.setDeviceMetricsOverride', { width: VW, height: VH, deviceScaleFactor: 2, mobile: VW < 700 });
  await S('Page.navigate', { url: URL_ });
  for (let i = 0; i < 40; i++) { await sleep(300); const r = await S('Runtime.evaluate', { expression: 'document.readyState', returnByValue: true }); if (r.result && r.result.value === 'complete') break; }
  await sleep(1000);
  // 2026-11-26 12:00 CST：css 参数传 none 时跳过注入，用于量线上真实状态。
  if (CSS.trim() !== 'none') {
    await S('Runtime.evaluate', {
      expression: `(function(){var s=document.createElement('style');s.id='unify-test';s.textContent=${JSON.stringify(CSS)};(document.head||document.documentElement).appendChild(s);return 'ok';})()`,
      returnByValue: true
    });
    await sleep(500);
  }
  const r = await S('Runtime.evaluate', { expression: MEASURE, returnByValue: true });
  const d = JSON.parse(r.result.value);
  console.log(URL_, 'vw=' + VW);
  if (d.err) { console.log(d.err); process.exit(1); }
  console.log('FORM', JSON.stringify(d.form));
  d.items.forEach(i => console.log(
    `  ${i.tag}/${i.type} ${i.name.slice(0, 24).padEnd(24)} x=${i.R.l}..${i.R.r} y=${i.R.t} ${i.R.w}x${i.R.h} fs=${i.fs} lh=${i.lh} pad=${i.pad} br=${i.br} bg=${i.bg}`
  ));

  if (OUT) {
    const shot = await S('Page.captureScreenshot', {
      format: 'png',
      captureBeyondViewport: true,
      clip: { x: 0, y: Math.max(0, d.form.t - 40), width: VW, height: Math.min(d.form.h + 90, 1400), scale: 1 }
    });
    fs.writeFileSync(OUT, Buffer.from(shot.data, 'base64'));
    console.log('shot ->', OUT);
  }
  process.exit(0);
})();
