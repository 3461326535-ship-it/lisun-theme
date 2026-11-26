// 2026-11-26 12:45 CST：通用几何探针。
// 用途：验证码那一行有几种不同的 DOM 组织（有的把提交按钮放进 captcha 字段，
// 有的放在 .captcha-submit-row 外层行），captcha-probe.js 只看字段内部，
// 量不到外层行里的按钮。这个工具按选择器列表逐个输出几何 + flex 关键属性，
// 直接看"是不是同一行、上沿下沿是否齐"。
// 用法：node geo.js <url> <vw> <vh> "<sel1,sel2,...>" [cssPath|none] [shotPath]
const fs = require('fs');
const http = require('http');
const URL_ = process.argv[2];
const VW = Number(process.argv[3] || 1280), VH = Number(process.argv[4] || 900);
const SELS = (process.argv[5] || '').split(',').map(s => s.trim()).filter(Boolean);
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
    return new Promise((res, rej) => { this.pending.set(id, { res, rej }); this.ws.send(JSON.stringify({ id, method, params, sessionId })); setTimeout(() => { if (this.pending.has(id)) { this.pending.delete(id); rej(new Error('timeout')); } }, 45000); });
  }
}

const EXPR = `
(function(sels){
  function R(el){ var r=el.getBoundingClientRect(); return {l:Math.round(r.left), r:Math.round(r.right), t:Math.round(r.top+scrollY), b:Math.round(r.bottom+scrollY), w:Math.round(r.width), h:Math.round(r.height)}; }
  function sig(el){ var s=el.tagName.toLowerCase(); if(el.id) s+='#'+el.id; var c=(typeof el.className==='string'?el.className:'').trim().split(/\\s+/).filter(Boolean); if(c.length) s+='.'+c.join('.'); return s; }
  var out=[];
  sels.forEach(function(sel){
    var list=document.querySelectorAll(sel);
    out.push({sel:sel, count:list.length, items:[]});
    for(var i=0;i<list.length && i<8;i++){
      var el=list[i], st=getComputedStyle(el), r=R(el);
      out[i] && 0;
      out[out.length-1].items.push({
        sig:sig(el), R:r,
        disp:st.display, wrap:st.flexWrap, align:st.alignItems, just:st.justifyContent,
        fs:st.fontSize, lh:st.lineHeight, h:st.height, minh:st.minHeight,
        flex:st.flexGrow+' '+st.flexShrink+' '+st.flexBasis, w:st.width, pad:st.padding
      });
    }
  });
  return JSON.stringify({vw:innerWidth, out:out});
})(` + JSON.stringify(SELS) + `);
`;

(async () => {
  const ver = await getJSON('http://127.0.0.1:9333/json/version');
  const c = await CDP.connect(ver.webSocketDebuggerUrl);
  const { targetId } = await c.send('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await c.send('Target.attachToTarget', { targetId, flatten: true });
  const S = (m, p) => c.send(m, p, sessionId);
  await S('Page.enable');
  await S('Runtime.enable');
  await S('Emulation.setDeviceMetricsOverride', { width: VW, height: VH, deviceScaleFactor: 1, mobile: VW < 768 });
  await S('Page.navigate', { url: URL_ });
  for (let i = 0; i < 40; i++) { await sleep(300); const r = await S('Runtime.evaluate', { expression: 'document.readyState', returnByValue: true }); if (r.result && r.result.value === 'complete') break; }
  await sleep(600);
  if (CSS !== 'none') {
    await S('Runtime.evaluate', { expression: `(function(){var s=document.createElement('style');s.id='__geo';s.textContent=${JSON.stringify(CSS)};document.head.appendChild(s);})()` });
    await sleep(400);
  }
  const r = await S('Runtime.evaluate', { expression: EXPR, returnByValue: true });
  const raw = r.result && r.result.value;
  if (!raw) { console.log('ERR', JSON.stringify(r).slice(0, 300)); process.exit(1); }
  const d = JSON.parse(raw);
  console.log('vw=' + d.vw);
  d.out.forEach(g => {
    console.log('\n' + g.sel + '  (' + g.count + ')');
    g.items.forEach(it => console.log(
      `  [${String(it.R.w).padStart(4)}x${String(it.R.h).padStart(3)}] x ${String(it.R.l).padStart(4)}..${String(it.R.r).padStart(4)}  y ${String(it.R.t).padStart(5)}..${String(it.R.b).padStart(5)}  ${it.sig.slice(0, 66).padEnd(66)} d=${it.disp.slice(0, 9).padEnd(9)} wrap=${String(it.wrap).padEnd(7)} align=${String(it.align).padEnd(9)} h=${it.h} minh=${it.minh} flex=${it.flex}`
    ));
  });
  process.exit(0);
})();
