// 2026-11-26 14:05 CST：tab 探针的页面内版本，供 agent-browser eval --stdin 使用（中文站过 ESA）。
// 逻辑与 tab-probe.js 的 MEASURE 一致，输出 JSON 字符串。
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
