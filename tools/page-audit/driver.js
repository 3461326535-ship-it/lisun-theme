// 2026-11-25 14:35 CST：CDP 批量审计驱动。启动器另行拉起 headless Chrome（127.0.0.1:9333）。
// 用法：node driver.js <probe.js> <out.jsonl> [sites] [viewports]
const fs = require('fs');
const http = require('http');

const PROBE = fs.readFileSync(process.argv[2] || '_tmp/audit/probe.js', 'utf8');
const OUT = process.argv[3] || 'tools/page-audit/results.jsonl';
const SITES = (process.argv[4] || 'https://demo1.lisungroup.com,https://www.lisungroup.com').split(',');
const VPS = (process.argv[5] || 'pc:1280x900,tablet:768x1024,mobile:390x844').split(',').map(s => {
  const [name, dim] = s.split(':'); const [w, h] = dim.split('x').map(Number); return { name, w, h };
});

// 2026-11-25 16:55 CST：页面清单可用 PAGES 环境变量指定，便于中英文站点分别跑。
const PAGES = fs.readFileSync(process.env.PAGES || 'tools/page-audit/pages.tsv', 'utf8').trim().split('\n').map(l => {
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
      setTimeout(() => { if (this.pending.has(id)) { this.pending.delete(id); rej(new Error('timeout ' + method)); } }, 45000);
    });
  }
}

(async () => {
  const ver = await getJSON((process.env.CDP || 'http://127.0.0.1:9333') + '/json/version');
  const cdp = await CDP.connect(ver.webSocketDebuggerUrl);
  const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
  const sess = {
    send: (m, p) => cdp.send(m, Object.assign({}, p)).catch(() => {}),
    raw: (m, p) => new Promise((res, rej) => {
      const id = ++cdp.id; cdp.pending.set(id, { res, rej });
      cdp.ws.send(JSON.stringify({ id, method: m, params: p || {}, sessionId }));
      // 2026-11-25 17:10 CST：单条 CDP 请求最多 45s，卡住就抛错记一笔，不拖死整批。
      setTimeout(() => {
        if (cdp.pending.has(id)) { cdp.pending.delete(id); rej(new Error('timeout ' + m)); }
      }, 45000);
    })
  };
  const S = (m, p) => sess.raw(m, p);
  await S('Page.enable'); await S('Runtime.enable');
  // 2026-11-25 17:30 CST：中文站首页嵌了 bilibili 播放器 iframe，第三方一直不返回会把 CDP 会话拖死
  // （Runtime.evaluate 直接超时 60s）。两站统一屏蔽播放器和统计脚本，保证取数一致。
  await S('Network.enable');
  await S('Network.setBlockedURLs', { urls: ['*bilibili.com*', '*bilibili*', '*googletagmanager*', '*google-analytics*', '*doubleclick*'] });

  const out = fs.createWriteStream(OUT, { flags: 'w' });
  let n = 0, fails = 0;
  for (const vp of VPS) {
    await S('Emulation.setDeviceMetricsOverride', { width: vp.w, height: vp.h, deviceScaleFactor: 1, mobile: vp.name === 'mobile' });
    for (const site of SITES) {
      for (const page of PAGES) {
        // 2026-11-25 17:35 CST：只有英文站 demo1 由本驱动负责取数，加时间戳绕过 Cache Enabler。
        // 2026-11-25 19:40 CST 更正：中文站 demo.lisungroup.cn 走阿里云 ESA 边缘缓存（HTML 7200s），
        // 本驱动（自建 headless Chrome + CDP）会被 ESA 反爬注入挑战脚本拖死，实测不可用；
        // 中文站改由 tools/page-audit/run-cn.sh 调 agent-browser 串行取，并对每个 URL 追加 ?cb=<纳秒> 绕边缘缓存。
        // 见 docs/page-audit-20261125.md 的「中文站采集」一节。
        const url = site + page.path + (site.includes('demo1') ? (page.path.includes('?') ? '&' : '?') + 'cb=' + Date.now() : '');
        const t0 = Date.now();
        try {
          await S('Page.navigate', { url });
          // 等文档 readyState 完成，最多 15s
          // 2026-11-25 17:05 CST：中文站首页嵌了 bilibili 播放器 iframe，第三方一直不返回，
          // readyState 永远到不了 complete。最多等 12s，3s 后 interactive 也放行，否则整批会挂死。
          for (let i = 0; i < 40; i++) {
            await sleep(300);
            const r = await S('Runtime.evaluate', { expression: 'document.readyState', returnByValue: true });
            const st = r && r.result && r.result.value;
            if (st === 'complete') break;
            if (i >= 10 && st === 'interactive') break;
          }
          await sleep(900); // 让懒加载 / 字体 / 脚本落位
          // 2026-11-25 16:20 CST：评论区等区块是 loading=lazy，未滚动时 src 还是 1x1 data: 占位，
          // 会被当成破图。先全部改成 eager 并滚一遍到底，再回顶部执行探针，避免这种假阳性。
          await S('Runtime.evaluate', { expression: 'document.querySelectorAll(\'img[loading="lazy"]\').forEach(function(i){i.loading="eager";});window.scrollTo(0,document.documentElement.scrollHeight);"ok"', returnByValue: true });
          await sleep(1500);
          await S('Runtime.evaluate', { expression: 'window.scrollTo(0,0);"ok"', returnByValue: true });
          await sleep(300);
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
  // 2026-11-25 17:10 CST：等文件流真正写完再退出，否则小批量（1-2 页）的记录会滞留在缓冲里被 process.exit 丢掉。
  out.end(() => {
    console.log(`FINISHED ${n} records, fails ${fails}`);
    process.exit(0);
  });
})();
