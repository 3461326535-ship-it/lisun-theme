// 2026-11-26 12:40 CST：详情页 / 归档页 tab 标签栏探针。
// 目的：查"同一套 tab 组件在不同页面是否被写成不同尺寸/字号/padding"，
// 输出容器几何 + 每个标签项的字号、行高、padding、圆角、颜色、间距，便于跨页 diff。
// 用法：node tab-probe.js <url> [vw] [vh] [cssPath|none]
//   cssPath 传入本地样式表时，先注入再量，用于部署前预演统一层效果。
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
  function R(el){ var r=el.getBoundingClientRect(); return {l:Math.round(r.left), r:Math.round(r.right), w:Math.round(r.width), h:Math.round(r.height)}; }
  var navs = [].slice.call(document.querySelectorAll('.tab_nav'));
  if (!navs.length) return JSON.stringify({err:'no .tab_nav'});
  var boxes = navs.map(function(nav){
    var cs = getComputedStyle(nav);
    var sticky = nav.closest('.right_header_sticky');
    var out = {
      nav: R(nav),
      sticky: sticky ? R(sticky) : null,
      gap: cs.gap, pad: cs.padding, bg: cs.backgroundColor, br: cs.borderRadius,
      wrap: cs.flexWrap, overflowX: sticky ? getComputedStyle(sticky).overflowX : '',
      scrollW: sticky ? sticky.scrollWidth : nav.scrollWidth,
      clientW: sticky ? sticky.clientWidth : nav.clientWidth,
      items: []
    };
    [].slice.call(nav.children).slice(0, 12).forEach(function(li){
      var c = getComputedStyle(li), a = li.querySelector('a'), ac = a ? getComputedStyle(a) : null;
      out.items.push({
        t: (li.textContent || '').trim().slice(0, 14),
        R: R(li), fs: c.fontSize, lh: c.lineHeight, fw: c.fontWeight,
        pad: c.padding, br: c.borderRadius, col: c.color, bg: c.backgroundColor,
        icon: !!li.querySelector('.tab-icon, svg'),
        hasA: !!a,
        aR: a ? R(a) : null, aPad: ac ? ac.padding : '', aMar: ac ? ac.margin : '',
        direct: a ? (a.parentElement === li) : null
      });
    });
    return out;
  });
  return JSON.stringify({boxes: boxes});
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
  if (CSS.trim() !== 'none') {
    await S('Runtime.evaluate', {
      expression: `(function(){var s=document.createElement('style');s.id='tab-unify-test';s.textContent=${JSON.stringify(CSS)};(document.head||document.documentElement).appendChild(s);return 'ok';})()`,
      returnByValue: true
    });
    await sleep(400);
  }
  const r = await S('Runtime.evaluate', { expression: MEASURE, returnByValue: true });
  const raw = r.result && r.result.value;
  if (!raw) { console.log('ERR', JSON.stringify(r).slice(0, 300)); process.exit(1); }
  const d = JSON.parse(raw);
  console.log('URL', URL_, 'vw=' + VW);
  if (process.argv[6]) {
    const st = await S('Runtime.evaluate', { expression: "(function(){var e=document.querySelector('.right_header_sticky');if(!e)return null;var r=e.getBoundingClientRect();return JSON.stringify({x:Math.round(r.left),y:Math.round(r.top+scrollY),w:Math.round(r.width),h:Math.round(r.height)});})()", returnByValue: true });
    const box = st.result && st.result.value ? JSON.parse(st.result.value) : null;
    if (box) {
      const shot = await S('Page.captureScreenshot', {
        format: 'png', captureBeyondViewport: true,
        clip: { x: Math.max(0, box.x - 8), y: Math.max(0, box.y - 8), width: box.w + 16, height: box.h + 16, scale: 2 }
      });
      fs.writeFileSync(process.argv[6], Buffer.from(shot.data, 'base64'));
      console.log('shot ->', process.argv[6]);
    } else { console.log('no .right_header_sticky for shot'); }
  }
  if (d.err) { console.log(d.err); process.exit(0); }
  d.boxes.forEach((b, bi) => {
    console.log(`  nav#${bi} x=${b.nav.l}..${b.nav.r} w=${b.nav.w} h=${b.nav.h} gap=${b.gap} pad=${b.pad} br=${b.br} bg=${b.bg}`);
    console.log(`        sticky w=${b.sticky ? b.sticky.w : '-'} h=${b.sticky ? b.sticky.h : '-'} scrollW=${b.scrollW} clientW=${b.clientW} ovf=${b.scrollW - b.clientW}`);
    b.items.forEach(i => console.log(`        [${i.R.w}x${i.R.h}] ${i.t.padEnd(14)} fs=${i.fs} lh=${i.lh} fw=${i.fw} pad=${i.pad} br=${i.br} icon=${i.icon ? 1 : 0} a=${i.hasA ? 1 : 0}`
      + (i.aR ? ` aR=${i.aR.w}x${i.aR.h}@${i.aR.l}..${i.aR.r} aPad=${i.aPad} aMar=${i.aMar} direct=${i.direct ? 1 : 0}` : '')));
  });
  process.exit(0);
})();
