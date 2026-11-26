#!/usr/bin/env node
/**
 * 2026-11-26 13:45 CST：截「验证码整行」——算式 + 输入框 + 提交按钮，
 * 带 16px 外边距、2 倍缩放。captcha-probe.js 的截图裁到字段本身，
 * 按钮在字段外层（产品详情结构）时会被切掉一半，看不清是否同一行。
 *
 * 用法: node row-shot.js <url> <vw> <vh> <out.png> [css|none]
 */
const fs = require('fs');
const PW = Number(process.env.PW_PORT || 9333);

async function getJSON(u) { const r = await fetch(u); return r.json(); }

async function main() {
  const [url, vw, vh, out, cssArg] = process.argv.slice(2);
  const ver = await getJSON(`http://127.0.0.1:${PW}/json/version`);
  const WS = globalThis.WebSocket;
  const c = await new Promise((res, rej) => {
    const w = new WS(ver.webSocketDebuggerUrl);
    w.onopen = () => res(w); w.onerror = rej;
  });
  let id = 0; const pend = new Map();
  c.onmessage = (e) => {
    const m = JSON.parse(e.data);
    if (m.id && pend.has(m.id)) { pend.get(m.id)(m); pend.delete(m.id); }
  };
  const send = (method, params, sid) => new Promise((res) => {
    const mid = ++id; pend.set(mid, res);
    c.send(JSON.stringify({ id: mid, method, params, sessionId: sid }));
  });

  const { result: { targetId } } = await send('Target.createTarget', { url: 'about:blank' });
  const { result: { sessionId } } = await send('Target.attachToTarget', { targetId, flatten: true });
  const S = (m, p) => send(m, p, sessionId);

  await S('Page.enable', {});
  await S('Emulation.setDeviceMetricsOverride', { width: +vw, height: +vh, deviceScaleFactor: 2, mobile: +vw < 768 });
  await S('Page.navigate', { url });
  await new Promise((r) => setTimeout(r, 3500));

  if (cssArg && cssArg !== 'none') {
    const css = fs.readFileSync(cssArg, 'utf8').replace(/^@charset.*$/gm, '');
    await S('Runtime.evaluate', {
      expression: `(()=>{const s=document.createElement('style');s.textContent=${JSON.stringify(css)};document.head.appendChild(s);return 1})()`,
      returnByValue: true,
    });
    await new Promise((r) => setTimeout(r, 400));
  }

  const { result: { result: box } } = await S('Runtime.evaluate', {
    expression: `(()=>{
      const r = document.querySelector('.captcha-submit-row') ||
                (document.querySelector('.wpforms-field-captcha') &&
                 document.querySelector('.wpforms-field-captcha').closest('.wpforms-field'));
      if (!r) return null;
      const b = r.getBoundingClientRect();
      const sy = scrollY, sx = scrollX;
      return { x: b.left + sx, y: b.top + sy, w: b.width, h: b.height };
    })()`,
    returnByValue: true,
  });
  if (!box) { console.error('row not found'); process.exit(1); }

  await S('Runtime.evaluate', { expression: `window.scrollTo(0, ${Math.max(0, box.y - 120)})` });
  await new Promise((r) => setTimeout(r, 500));
  const evalBox = await S('Runtime.evaluate', {
    expression: `(()=>{
      const row = document.querySelector('.captcha-submit-row');
      const fld = document.querySelector('.wpforms-field-captcha');
      const r = row || (fld && fld.closest('.wpforms-field'));
      if (!r) return null;
      const b = r.getBoundingClientRect();
      return { x: Math.round(b.left + scrollX), y: Math.round(b.top + scrollY),
               w: Math.round(b.width), h: Math.round(b.height) };
    })()`,
    returnByValue: true,
  });
  const b2 = evalBox.result && evalBox.result.result && evalBox.result.result.value;
  if (!b2) { console.error('box eval failed', JSON.stringify(evalBox).slice(0, 300)); process.exit(1); }

  const pad = 14;
  const shot = await S('Page.captureScreenshot', {
    format: 'png', captureBeyondViewport: true,
    clip: { x: Math.max(0, b2.x - pad), y: Math.max(0, b2.y - pad), width: b2.w + pad * 2, height: b2.h + pad * 2, scale: 2 },
  });
  if (!shot.result || !shot.result.data) { console.error('shot failed', JSON.stringify(shot).slice(0,300)); process.exit(1); }
  fs.writeFileSync(out, Buffer.from(shot.result.data, 'base64'));
  console.log('shot ->', out);
  await send('Target.closeTarget', { targetId });
  process.exit(0);
}
main().catch((e) => { console.error(e); process.exit(1); });
