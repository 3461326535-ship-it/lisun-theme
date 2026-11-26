/* 2026-11-25 14:30 CST：页面版式审计探针。
   返回紧凑 JSON：横向溢版、文字裁切、越界元素、重叠对、按标签聚合的字体属性、关键区块坐标。 */
(function () {
  var vw = window.innerWidth, doc = document.documentElement;
  var out = { u: location.pathname + location.search, vw: vw, sh: doc.scrollWidth, H: doc.scrollHeight, ovf: Math.max(0, doc.scrollWidth - vw) };
  var bodyCS = getComputedStyle(document.body);

  function txt(el) { return (el.textContent || '').replace(/\s+/g, ' ').trim(); }
  function vis(el) {
    if (el.closest('[aria-hidden="true"], .screen-reader-text, .wpforms-label-hide, .wpforms-hidden, .lisun-cookie-settings, .embed-icon, .embed-hot-issue')) return false;
    var cs = getComputedStyle(el);
    if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) === 0) return false;
    var r = el.getBoundingClientRect();
    if (r.width <= 0 || r.height <= 0) return false;
    var p = el.parentElement;
    while (p && p !== document.body) {
      var pcs = getComputedStyle(p);
      if (pcs.display === 'none' || pcs.visibility === 'hidden' || parseFloat(pcs.opacity) === 0) return false;
      if (pcs.overflow === 'hidden' || pcs.overflowX === 'hidden' || pcs.overflowY === 'hidden' || pcs.overflow === 'clip') {
        var pr = p.getBoundingClientRect();
        var iw = Math.min(r.right, pr.right) - Math.max(r.left, pr.left);
        var ih = Math.min(r.bottom, pr.bottom) - Math.max(r.top, pr.top);
        if (iw <= 1 || ih <= 1) return false;
      }
      p = p.parentElement;
    }
    return true;
  }
  function visibleGlyphRect(rect, el) {
    var left = rect.left, right = rect.right, top = rect.top, bottom = rect.bottom;
    var p = el;
    while (p && p !== document.body) {
      var cs = getComputedStyle(p);
      var clipX = cs.overflow === 'hidden' || cs.overflow === 'clip' || cs.overflowX === 'hidden' || cs.overflowX === 'clip' || cs.overflowX === 'auto' || cs.overflowX === 'scroll';
      var clipY = cs.overflow === 'hidden' || cs.overflow === 'clip' || cs.overflowY === 'hidden' || cs.overflowY === 'clip' || cs.overflowY === 'auto' || cs.overflowY === 'scroll';
      if (clipX || clipY) {
        var pr = p.getBoundingClientRect();
        if (clipX) { left = Math.max(left, pr.left); right = Math.min(right, pr.right); }
        if (clipY) { top = Math.max(top, pr.top); bottom = Math.min(bottom, pr.bottom); }
      }
      p = p.parentElement;
    }
    return right - left > 0.5 && bottom - top > 0.5 ? { left: left, right: right, top: top, bottom: bottom, width: right - left, height: bottom - top } : null;
  }
  function glyphRects(el) {
    var rs = [], walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    var node;
    while ((node = walker.nextNode())) {
      if (!node.nodeValue || !node.nodeValue.trim()) continue;
      var range = document.createRange();
      range.selectNodeContents(node);
      [].slice.call(range.getClientRects()).forEach(function (r) {
        var visible = visibleGlyphRect(r, el);
        if (visible) rs.push(visible);
      });
    }
    return rs.length ? rs : [].slice.call(el.getClientRects());
  }
  function insideHorizontalScroller(el) {
    var p = el.parentElement;
    while (p && p !== document.body) {
      var cs = getComputedStyle(p);
      if ((cs.overflowX === 'auto' || cs.overflowX === 'scroll') && p.scrollWidth > p.clientWidth + 2) return true;
      p = p.parentElement;
    }
    return false;
  }
  function path(el) {
    var p = [], e = el, i = 0;
    while (e && e.nodeType === 1 && i < 4) {
      var s = e.tagName.toLowerCase();
      if (e.id) s += '#' + e.id;
      else if (e.className && typeof e.className === 'string') {
        var c = e.className.trim().split(/\s+/).slice(0, 2).join('.');
        if (c) s += '.' + c;
      }
      p.unshift(s); e = e.parentElement; i++;
    }
    return p.join('>');
  }

  function mode(map) {
    var best = null, n = 0;
    for (var k in map) { if (map[k] > n) { n = map[k]; best = k; } }
    return best ? best + ' x' + n : null;
  }

  // 1) 字体属性聚合：同一标签只取可见且有文字的元素的众数
  var tags = ['h1', 'h2', 'h3', 'h4', 'p', 'li', 'td', 'a', 'button', 'input', 'label'];
  var typo = {};
  tags.forEach(function (t) {
    var els = [].slice.call(document.querySelectorAll(t));
    var m = {}, lh = {}, fw = {}, col = {}, ff = {}, ls = {}, ta = {}, tt = {}, count = 0;
    els.forEach(function (el) {
      if (!vis(el)) return;
      if (t !== 'input' && txt(el).length === 0) return;
      var cs = getComputedStyle(el);
      count++;
      m[cs.fontSize] = (m[cs.fontSize] || 0) + 1;
      lh[cs.lineHeight] = (lh[cs.lineHeight] || 0) + 1;
      fw[cs.fontWeight] = (fw[cs.fontWeight] || 0) + 1;
      col[cs.color] = (col[cs.color] || 0) + 1;
      ff[cs.fontFamily] = (ff[cs.fontFamily] || 0) + 1;
      ls[cs.letterSpacing] = (ls[cs.letterSpacing] || 0) + 1;
      ta[cs.textAlign] = (ta[cs.textAlign] || 0) + 1;
      tt[cs.textTransform] = (tt[cs.textTransform] || 0) + 1;
    });
    if (count) typo[t] = {
      n: count, fs: mode(m), lh: mode(lh), fw: mode(fw), c: mode(col),
      ff: mode(ff), ls: mode(ls), ta: mode(ta), tt: mode(tt)
    };
  });
  out.typo = typo;

  // 2) 越界 / 裁切 / 溢出父级：只看有文字的叶子元素
  var leaves = [].slice.call(document.querySelectorAll('body *')).filter(function (el) {
    if (!vis(el)) return false;
    if (el.children.length) {
      for (var i = 0; i < el.children.length; i++) {
        if (txt(el.children[i]).length) return false;
      }
    }
    return txt(el).length > 0;
  });
  var off = [], clip = [], esc = [], rects = [];
  leaves.forEach(function (el) {
    var r = el.getBoundingClientRect(), cs = getComputedStyle(el);
    rects.push({ el: el, r: r, rs: glyphRects(el) });
    if ((r.right > vw + 2 || r.left < -2) && !insideHorizontalScroller(el)) off.push({ s: path(el), l: Math.round(r.left), r: Math.round(r.right), t: txt(el).slice(0, 24) });
    if (el.scrollWidth > el.clientWidth + 2 && (cs.overflowX === 'hidden' || cs.overflow === 'hidden'))
      clip.push({ s: path(el), sw: el.scrollWidth, cw: el.clientWidth, t: txt(el).slice(0, 24) });
    var p = el.parentElement;
    if (p) {
      var pr = p.getBoundingClientRect(), pcs = getComputedStyle(p);
      if (pcs.overflowX === 'visible' && r.right > pr.right + 6 && pr.width > 40)
        esc.push({ s: path(el), over: Math.round(r.right - pr.right), t: txt(el).slice(0, 24) });
    }
  });
  out.off = off.slice(0, 8); out.offN = off.length;
  out.clip = clip.slice(0, 8); out.clipN = clip.length;
  out.esc = esc.slice(0, 8); out.escN = esc.length;

  // 3) 重叠：文字叶子之间互相压字（两轴都交叠 >4px 才算）
  var ovl = [];
  for (var i = 0; i < rects.length && ovl.length < 8; i++) {
    for (var j = i + 1; j < rects.length; j++) {
      if (rects[i].el.contains(rects[j].el) || rects[j].el.contains(rects[i].el)) continue;
      var hit = null;
      for (var ai = 0; ai < rects[i].rs.length && !hit; ai++) {
        for (var bi = 0; bi < rects[j].rs.length; bi++) {
          var a = rects[i].rs[ai], b = rects[j].rs[bi];
          var ox = Math.min(a.right, b.right) - Math.max(a.left, b.left);
          var oy = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
          if (ox > 4 && oy > 4) { hit = { ox: ox, oy: oy }; break; }
        }
      }
      if (hit) {
        ovl.push({ a: path(rects[i].el), b: path(rects[j].el), ox: Math.round(hit.ox), oy: Math.round(hit.oy), at: txt(rects[i].el).slice(0, 18), bt: txt(rects[j].el).slice(0, 18) });
        break;
      }
    }
  }
  out.ovl = ovl;

  // 4) 关键区块坐标（用于跨站版式比对）
  var marks = {};
  [
    ['header', '.top_info, header, .head_wrap'],
    ['nav', '.nav_wrap, .lisun-nav-menu, nav'],
    ['breadcrumb', '.breadcrumb_info, .breadcrumb'],
    ['h1', 'h1'],
    ['side', '.left_col_sticky, .left_wrap.sidebar, .case-sticky-sidebar, .left_wrap, .sidebar'],
    ['main', '.right_col_scroll, .right_wrap.detail_tabs, .right_wrap, .main_wrap, main'],
    ['tabs', '.tab_nav'],
    ['table', '.table-scroll-container table, .rich_text table'],
    ['archiveIntro', '.archive_intro'],
    ['form', '.message_form, .leave_form, form'],
    ['captcha', '.wpforms-field-captcha'],
    ['submit', '.wpforms-submit'],
    ['related', '#related-products, .related-products, .related_products'],
    ['footer', '.footer_info, footer, .foot_wrap, .footer']
  ].forEach(function (m) {
    var el = document.querySelector(m[1]);
    if (!el) { marks[m[0]] = null; return; }
    var r = el.getBoundingClientRect();
    marks[m[0]] = [Math.round(r.left), Math.round(r.top + window.scrollY), Math.round(r.width), Math.round(r.height)];
  });
  out.marks = marks;

  // 5) 组件级样本：避免用全页标签众数掩盖正文/表格/Tab等局部差异。
  var samples = {};
  [
    ['pageH1', 'h1'],
    ['bodyCopy', '.rich_text p, .archive_intro p, .archive_intro'],
    ['tableCell', '.rich_text table td, .table-scroll-container table td'],
    ['tabItem', '.tab_nav > li'],
    ['cardTitle', '.list h3, .list .title, .item h3'],
    ['formInput', '.wpforms-form input:not([type="hidden"])'],
    ['captchaText', '.wpforms-captcha-math'],
    ['submitButton', '.wpforms-submit'],
    ['breadcrumbText', '.breadcrumb_info a, .breadcrumb_info span, .breadcrumb a']
  ].forEach(function (item) {
    var el = document.querySelector(item[1]);
    if (!el || !vis(el)) { samples[item[0]] = null; return; }
    var cs = getComputedStyle(el), r = el.getBoundingClientRect();
    samples[item[0]] = {
      s: path(el), text: txt(el).slice(0, 48),
      x: Math.round(r.left), y: Math.round(r.top + window.scrollY),
      w: Math.round(r.width), h: Math.round(r.height),
      ff: cs.fontFamily, fs: cs.fontSize, fw: cs.fontWeight, lh: cs.lineHeight,
      ls: cs.letterSpacing, c: cs.color, ta: cs.textAlign, tt: cs.textTransform
    };
  });
  out.samples = samples;

  out.img0 = [].slice.call(document.images).filter(function (im) {
    return !/^data:/i.test(im.currentSrc || im.src || '') && im.complete && im.naturalWidth === 0 && im.getBoundingClientRect().width > 4;
  }).length;
  out.ff = bodyCS.fontFamily.split(',')[0];
  return JSON.stringify(out);
})()
