/* 2026-11-26 09:15 CST：表单组件一致性探针。
   目标：同一套表单组件（WPForms / 原生 form）在不同页面、不同端上的
   几何（宽高、左右边框是否对齐容器）、字体（size/line-height/weight）、
   边框、圆角、内边距是否一致。
   返回每条字段一行，便于跨页 diff。 */
(function () {
  var vw = window.innerWidth;
  function px(v) { return Math.round(parseFloat(v) * 10) / 10; }
  function rect(el) { var r = el.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.top + window.scrollY), Math.round(r.width), Math.round(r.height)]; }
  function cls(el) {
    if (!el || el.nodeType !== 1) return '';
    var s = el.tagName.toLowerCase();
    if (el.id) s += '#' + el.id;
    var c = (typeof el.className === 'string' ? el.className : '').trim().split(/\s+/).filter(Boolean).slice(0, 2);
    if (c.length) s += '.' + c.join('.');
    return s;
  }

  var recs = [], forms = [];
  [].slice.call(document.querySelectorAll('form')).forEach(function (f, fi) {
    var fr = f.getBoundingClientRect();
    if (fr.width < 40) return;
    var fc = getComputedStyle(f);
    forms.push({
      i: fi, sel: cls(f), id: f.id || '', cls: typeof f.className === 'string' ? f.className : '',
      rect: rect(f), pad: fc.padding, w: px(fc.width), bs: fc.boxSizing
    });

    // 容器参照：最内层有 padding 的祖先（.wpforms-container / 侧栏卡片）
    var host = f.parentElement;
    var hrect = host ? host.getBoundingClientRect() : fr;
    var hcs = host ? getComputedStyle(host) : null;

    var fields = [].slice.call(f.querySelectorAll('input, textarea, select, button'));
    fields.forEach(function (el) {
      var t = (el.type || '').toLowerCase();
      if (t === 'hidden') return;
      var r = el.getBoundingClientRect();
      if (r.width < 2 && r.height < 2) return;
      if (getComputedStyle(el).display === 'none') return;
      var cs = getComputedStyle(el);
      var par = el.closest('.wpforms-field, p, div');
      var prec = par ? par.getBoundingClientRect() : r;
      recs.push({
        f: fi,
        tag: el.tagName.toLowerCase(),
        type: t || '',
        name: el.name || '',
        sel: cls(el),
        // 输入框自身矩形
        r: rect(el),
        // 与最近字段容器右边界的差（正数=右侧溢出容器）
        dRight: Math.round(r.right - prec.right),
        dLeft: Math.round(r.left - prec.left),
        // 与表单宿主容器（有 padding 的那层）的差
        hRight: Math.round(r.right - hrect.right),
        box: cs.boxSizing,
        w: px(cs.width), h: px(cs.height),
        pad: cs.padding, mar: cs.margin,
        bd: cs.border, br: cs.borderRadius,
        fs: cs.fontSize, lh: cs.lineHeight, fw: cs.fontWeight,
        fam: cs.fontFamily.split(',')[0].replace(/["']/g, ''),
        bg: cs.backgroundColor, col: cs.color,
        ta: cs.textAlign,
        disp: cs.display, fl: cs.float,
        ph: el.getAttribute('placeholder') || ''
      });
    });
  });

  return JSON.stringify({
    u: location.pathname + location.search, vw: vw, sh: document.documentElement.scrollWidth,
    forms: forms, n: recs.length, recs: recs
  });
})()
