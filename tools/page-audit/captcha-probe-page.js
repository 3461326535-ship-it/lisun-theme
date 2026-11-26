// 2026-11-26 12:05 CST：captcha 探针的页面内版本，供 agent-browser eval --stdin 使用（中文站过 ESA）。
// 含 overlap 检测：验证码输入框与提交按钮的相交面积。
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
