// 2026-11-26 11:05 CST：验证码（算术题）字号探针。
// 目的：同一张 WPForms 询盘表单的算式文字在不同页面被写成不同字号
// （用户反馈"一下子 11 一下子 16"），需要逐节点量出真实计算值。
// WPForms 的算式节点有两套标记并存：老版 .wpforms-captcha-equation /
// .wpforms-captcha-math，新版 .wpforms-captcha-eq / #…-field_N_question。
// 探针把 .wpforms-field-captcha 里所有可见节点都列出来，不预设类名。
// 用法：node captcha-probe.js <url> [vw] [vh] [cssPath|none] [shotPath]
const fs = require('fs');
const http = require('http');
const URL_ = process.argv[2];
const VW = Number(process.argv[3] || 440), VH = Number(process.argv[4] || 956);
const CSS_ARG = process.argv[5] || 'none';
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
    return new Promise((res, rej) => { this.pending.set(id, { res, rej }); this.ws.send(JSON.stringify({ id, method, params, sessionId })); setTimeout(() => { if (this.pending.has(id)) { this.pending.delete(id); rej(new Error('timeout')); } }, 45000); });
  }
}

const MEASURE = `
(function(){
  function px(v){ return Math.round(parseFloat(v) * 10) / 10; }
  function R(el){ var r=el.getBoundingClientRect(); return {l:Math.round(r.left), r:Math.round(r.right), w:Math.round(r.width), h:Math.round(r.height)}; }
  function sig(el){
    var s = el.tagName.toLowerCase();
    if (el.id) s += '#' + el.id;
    var c = (typeof el.className === 'string' ? el.className : '').trim().split(/\\s+/).filter(Boolean);
    if (c.length) s += '.' + c.join('.');
    return s;
  }
  var fields = [].slice.call(document.querySelectorAll('.wpforms-field-captcha'));
  if (!fields.length) return JSON.stringify({err:'no .wpforms-field-captcha'});
  var out = fields.map(function(f){
    var fr = f.getBoundingClientRect();
    var fcs = getComputedStyle(f);
    var rec = { field: sig(f), R: R(f), wrap: fcs.flexWrap, disp: fcs.display, nodes: [] };
    [].slice.call(f.querySelectorAll('*')).forEach(function(el){
      var r = el.getBoundingClientRect();
      var cs = getComputedStyle(el);
      if (cs.display === 'none' || (r.width < 1 && r.height < 1)) return;
      var own = '';
      [].slice.call(el.childNodes).forEach(function(n){ if (n.nodeType === 3) own += n.nodeValue; });
      rec.nodes.push({
        sel: sig(el),
        text: own.trim().slice(0, 24),
        R: R(el),
        fs: cs.fontSize, lh: cs.lineHeight, fw: cs.fontWeight, ff: cs.fontFamily.split(',')[0].replace(/["']/g,''),
        col: cs.color, disp: cs.display, gap: cs.gap, pad: cs.padding, mar: cs.margin, w: px(cs.width), h: px(cs.height)
      });
    });
    // 2026-11-26 11:38 CST：算式变宽后曾把验证码输入框挤到按钮下面压住 21px，
    // 这里直接量相交面积，输出 overlap，跨页 diff 时一眼能看出回归。
    var form = f.closest('form');
    var btn = form ? form.querySelector('.wpforms-submit') : null;
    var inp = f.querySelector('input');
    rec.overlap = 0;
    if (btn && inp) {
      var a = inp.getBoundingClientRect(), b = btn.getBoundingClientRect();
      var ox = Math.min(a.right, b.right) - Math.max(a.left, b.left);
      var oy = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
      if (ox > 0 && oy > 0) rec.overlap = Math.round(ox * oy);
      rec.btn = R(btn);
    }
    return rec;
  });
  return JSON.stringify({fields: out, vw: window.innerWidth});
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
  await sleep(900);
  if (CSS.trim() !== 'none') {
    await S('Runtime.evaluate', {
      expression: `(function(){var s=document.createElement('style');s.id='captcha-unify-test';s.textContent=${JSON.stringify(CSS)};(document.head||document.documentElement).appendChild(s);return 'ok';})()`,
      returnByValue: true
    });
    await sleep(400);
  }
  const r = await S('Runtime.evaluate', { expression: MEASURE, returnByValue: true });
  const raw = r.result && r.result.value;
  if (!raw) { console.log('ERR', JSON.stringify(r).slice(0, 300)); process.exit(1); }
  const d = JSON.parse(raw);
  const tag = URL_.replace(/^https?:\/\//, '').split('/').slice(0, 3).join('/');
  console.log(`URL ${tag} vw=${d.vw}`);
  if (d.err) { console.log(d.err); process.exit(0); }
  d.fields.forEach((f, i) => {
    console.log(`  field#${i} ${f.field} w=${f.R.w} h=${f.R.h} disp=${f.disp} wrap=${f.wrap}${f.overlap ? '  ** OVERLAP ' + f.overlap + 'px2 **' : ''}`);
    f.nodes.forEach(n => console.log(
      `     [${String(n.R.w).padStart(4)}x${String(n.R.h).padStart(3)}@${String(n.R.l).padStart(4)}..${String(n.R.r).padStart(4)}] ${n.sel.slice(0, 92).padEnd(92)} fs=${String(n.fs).padEnd(6)} lh=${String(n.lh).padEnd(7)} fw=${n.fw} d=${n.disp.slice(0,10).padEnd(10)} gap=${String(n.gap).padEnd(7)} pad=${n.pad.replace(/ /g,'')}"${n.text}"`
    ));
  });
  if (process.argv[6]) {
    const st = await S('Runtime.evaluate', { expression: "(function(){var e=document.querySelector('.wpforms-field-captcha');if(!e)return null;var r=e.getBoundingClientRect();return JSON.stringify({x:Math.round(r.left),y:Math.round(r.top+scrollY),w:Math.round(r.width),h:Math.round(r.height)});})()", returnByValue: true });
    const box = st.result && st.result.value ? JSON.parse(st.result.value) : null;
    if (box) {
      const shot = await S('Page.captureScreenshot', {
        format: 'png', captureBeyondViewport: true,
        clip: { x: Math.max(0, box.x - 12), y: Math.max(0, box.y - 12), width: box.w + 24, height: box.h + 24, scale: 3 }
      });
      fs.writeFileSync(process.argv[6], Buffer.from(shot.data, 'base64'));
      console.log('shot ->', process.argv[6]);
    }
  }
  process.exit(0);
})();
