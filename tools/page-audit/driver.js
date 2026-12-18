// 2026-11-25 14:35 CST：CDP 批量审计驱动。启动器另行拉起 headless Chrome（127.0.0.1:9333）。
// 用法：node driver.js <probe.js> <out.jsonl> [sites] [viewports]
const fs = require('fs');
const http = require('http');

if (typeof WebSocket === 'undefined') {
  throw new Error('This audit driver requires Node 22+ with a global WebSocket implementation.');
}

const CDP_HTTP = process.env.CDP || 'http://127.0.0.1:9333';
const COMMAND_TIMEOUT_MS = Number(process.env.CDP_TIMEOUT_MS || 45000);
const PROBE = fs.readFileSync(process.argv[2] || '_tmp/audit/probe.js', 'utf8');
const OUT = process.argv[3] || 'tools/page-audit/results.jsonl';
const SITES = (process.argv[4] || 'https://demo1.lisungroup.com,https://www.lisungroup.com').split(',');
const VPS = (process.argv[5] || 'pc:1280x900,tablet:768x1024,mobile:390x844').split(',').map(s => {
  const [name, dim] = s.split(':'); const [w, h] = dim.split('x').map(Number); return { name, w, h };
});

const PAGES_FILE = process.env.PAGES || 'tools/page-audit/pages.tsv';
const PAGES = fs.readFileSync(PAGES_FILE, 'utf8').trim().split('\n').map(l => {
  const [name, p] = l.split('\t'); return { name, path: p };
}).slice(0, Number(process.env.LIMIT || 999));

const sleep = ms => new Promise(r => setTimeout(r, ms));

function getJSON(url) {
  return new Promise((resolve, reject) => {
    http.get(url, res => { let d = ''; res.on('data', c => d += c); res.on('end', () => { try { resolve(JSON.parse(d)); } catch (e) { reject(e); } }); }).on('error', reject);
  });
}

class CDP {
  constructor(ws) { this.ws = ws; this.id = 0; this.pending = new Map(); this.handlers = new Map(); }
  static async connect(wsUrl) {
    const ws = new WebSocket(wsUrl);
    await new Promise((res, rej) => { ws.onopen = res; ws.onerror = rej; });
    const c = new CDP(ws);
    ws.onmessage = ev => {
      const msg = JSON.parse(ev.data);
      if (msg.id && c.pending.has(msg.id)) {
        const { res, rej } = c.pending.get(msg.id); c.pending.delete(msg.id);
        msg.error ? rej(new Error(msg.error.message)) : res(msg.result);
      } else if (msg.method) {
        (c.handlers.get(msg.method) || []).forEach(fn => fn(msg.params));
      }
    };
    return c;
  }
  on(method, fn) { if (!this.handlers.has(method)) this.handlers.set(method, []); this.handlers.get(method).push(fn); }
  send(method, params = {}) {
    const id = ++this.id;
    return new Promise((res, rej) => {
      this.pending.set(id, { res, rej });
      this.ws.send(JSON.stringify({ id, method, params }));
      setTimeout(() => { if (this.pending.has(id)) { this.pending.delete(id); rej(new Error('timeout ' + method)); } }, COMMAND_TIMEOUT_MS);
    });
  }
}

(async () => {
  const ver = await getJSON(CDP_HTTP + '/json/version');
  const cdp = await CDP.connect(ver.webSocketDebuggerUrl);
  const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
  const sess = {
    send: (m, p) => cdp.send(m, Object.assign({}, p)).catch(() => {}),
    raw: (m, p) => new Promise((res, rej) => {
      const id = ++cdp.id;
      cdp.pending.set(id, { res, rej });
      cdp.ws.send(JSON.stringify({ id, method: m, params: p || {}, sessionId }));
      setTimeout(() => {
        if (cdp.pending.has(id)) {
          cdp.pending.delete(id);
          rej(new Error('timeout ' + m));
        }
      }, COMMAND_TIMEOUT_MS);
    })
  };
  const S = (m, p) => sess.raw(m, p);
  await S('Page.enable'); await S('Runtime.enable'); await S('Network.enable');
  await S('Network.setCacheDisabled', { cacheDisabled: true });

  const out = fs.createWriteStream(OUT, { flags: 'w' });
  let n = 0, fails = 0;
  for (const vp of VPS) {
    await S('Emulation.setDeviceMetricsOverride', { width: vp.w, height: vp.h, deviceScaleFactor: 1, mobile: vp.name === 'mobile' });
    for (const site of SITES) {
      for (const page of PAGES) {
        const url = site + page.path + (site.includes('demo1') ? (page.path.includes('?') ? '&' : '?') + 'cb=' + Date.now() : '');
        const t0 = Date.now();
        try {
          await S('Page.navigate', { url });
          // 等文档 readyState 完成，最多 15s
          for (let i = 0; i < 50; i++) {
            await sleep(300);
            const r = await S('Runtime.evaluate', { expression: 'document.readyState', returnByValue: true });
            if (r && r.result && r.result.value === 'complete') break;
          }
          await S('Runtime.evaluate', {
            expression: `(() => {
              document.querySelectorAll('img[loading="lazy"]').forEach(img => { img.loading = 'eager'; });
              window.scrollTo(0, document.documentElement.scrollHeight);
              return true;
            })()`,
            returnByValue: true
          });
          await sleep(900); // 让懒加载 / 字体 / 脚本落位
          await S('Runtime.evaluate', { expression: 'window.scrollTo(0, 0); true', returnByValue: true });
          await sleep(200);
          const actual = await S('Runtime.evaluate', { expression: 'location.href', returnByValue: true });
          const actualUrl = actual && actual.result && actual.result.value;
          const expectedUrl = new URL(url);
          const loadedUrl = new URL(actualUrl || 'about:blank');
          if (loadedUrl.origin !== expectedUrl.origin || loadedUrl.pathname !== expectedUrl.pathname) {
            throw new Error(`navigation mismatch expected=${expectedUrl.origin}${expectedUrl.pathname} actual=${actualUrl}`);
          }
          if (page.name !== '404') {
            const notFound = await S('Runtime.evaluate', {
              expression: `document.body.classList.contains('error404') || /^404(?:\\s|$)/i.test(document.title)`,
              returnByValue: true
            });
            if (notFound && notFound.result && notFound.result.value) {
              throw new Error(`unexpected 404 template at ${actualUrl}`);
            }
          }
          const r = await S('Runtime.evaluate', { expression: PROBE, returnByValue: true, awaitPromise: false });
          const val = r && r.result && r.result.value;
          if (val) {
            const rec = Object.assign({ site, page: page.name, vp: vp.name, ms: Date.now() - t0 }, JSON.parse(val));
            out.write(JSON.stringify(rec) + '\n');
          } else { fails++; out.write(JSON.stringify({ site, page: page.name, vp: vp.name, error: 'empty', ms: Date.now() - t0 }) + '\n'); }
        } catch (e) {
          fails++;
          out.write(JSON.stringify({ site, page: page.name, vp: vp.name, error: String(e.message || e), ms: Date.now() - t0 }) + '\n');
        }
        n++;
        if (n % 10 === 0) console.log(`done ${n} fails ${fails} last ${page.name}@${vp.name} ${Date.now() - t0}ms`);
      }
    }
  }
  await new Promise(resolve => out.end(resolve));
  await cdp.send('Target.closeTarget', { targetId }).catch(() => {});
  cdp.ws.close();
  console.log(`FINISHED ${n} records, fails ${fails}`);
  process.exitCode = fails ? 1 : 0;
})().catch(err => {
  console.error(err && err.stack ? err.stack : err);
  process.exitCode = 1;
});
