// 2026-11-25 15:00 CST：规则溯源查询器。读 spec.json：[{url, sel, props:[...]}]，输出每个选择器命中的
// 样式规则（按层叠顺序，含来源文件与优先级），用于定位"谁把这个属性写成这样"。
const fs = require('fs');
const http = require('http');
const SPEC = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));

const sleep = ms => new Promise(r => setTimeout(r, ms));
const getJSON = url => new Promise((res, rej) => http.get(url, r => { let d = ''; r.on('data', c => d += c); r.on('end', () => { try { res(JSON.parse(d)); } catch (e) { rej(e); } }); }).on('error', rej));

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

const RULE_JS = `
(function(sel, props){
  var el = document.querySelector(sel);
  if (!el) return JSON.stringify({err:'not found', sel:sel});
  var hits = [];
  function walk(rules, media, href){
    for (var i=0;i<rules.length;i++){
      var r = rules[i];
      if (r.cssRules && r.type !== 1) { walk(r.cssRules, (r.conditionText||''), href); continue; }
      if (!r.selectorText) continue;
      var ok=false; try { ok = el.matches(r.selectorText); } catch(e){ continue; }
      if (!ok) continue;
      var d=[]; props.forEach(function(p){ var v=r.style.getPropertyValue(p); if(v) d.push(p+':'+v+(r.style.getPropertyPriority(p)?' !important':'')); });
      if (d.length) hits.push({f:href, m:media, s:r.selectorText.slice(0,110), d:d.join('; ')});
    }
  }
  for (var s=0;s<document.styleSheets.length;s++){
    var sh=document.styleSheets[s];
    try { if (sh.cssRules) walk(sh.cssRules, '', (sh.href||'inline').split('/').pop()); } catch(e){}
  }
  var cs = getComputedStyle(el);
  var computed = {}; props.forEach(function(p){ computed[p]=cs.getPropertyValue(p); });
  return JSON.stringify({sel:sel, computed:computed, hits:hits});
})(SEL, PROPS)
`;

(async () => {
  const ver = await getJSON('http://127.0.0.1:9333/json/version');
  const cdp = await CDP.connect(ver.webSocketDebuggerUrl);
  const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
  const S = (m, p) => cdp.send(m, p, sessionId);
  await S('Page.enable'); await S('Runtime.enable');
  await S('Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false });

  for (const item of SPEC) {
    // 2026-11-26 09:35 CST：允许每条 spec 自带 vp（如 "440x956"），默认仍是 PC 1280。
    // 表单差异主要由媒体查询决定，必须在目标视口下取规则才准。
    const vpDim = (item.vp || '1280x900').split('x').map(Number);
    await S('Emulation.setDeviceMetricsOverride', { width: vpDim[0], height: vpDim[1], deviceScaleFactor: 1, mobile: vpDim[0] < 700 });
    await S('Page.navigate', { url: item.url });
    for (let i = 0; i < 40; i++) { await sleep(300); const r = await S('Runtime.evaluate', { expression: 'document.readyState', returnByValue: true }); if (r.result && r.result.value === 'complete') break; }
    await sleep(700);
    const expr = RULE_JS.replace('SEL', JSON.stringify(item.sel)).replace('PROPS', JSON.stringify(item.props || ['font-size', 'line-height', 'font-weight']));
    const r = await S('Runtime.evaluate', { expression: expr, returnByValue: true });
    console.log('\n### ' + item.url + '  <<' + item.sel + '>>');
    console.log(r.result && r.result.value ? r.result.value : JSON.stringify(r));
  }
  process.exit(0);
})();
