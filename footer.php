<style>
 .video { cursor: pointer; text-align: center; margin-top: 20px; margin-bottom: 20px; clear: both;}
 .video_play { position: absolute; z-index: 66; left: 50%; margin-left: -30px; top: 50%; margin-top: -13px; background: #fff; height: 20px; }
 .video_play:before { content: "\f16a"; font-size: 60px; margin-top: -20px; filter: progid:DXImageTransform.Microsoft.Alpha(Opacity=80); opacity: 0.8; }
 .video:hover .vedio_play:before { color: #f00; }
 .video img{ max-width: 100%; height: auto; }
/* Keep the ICP registration badge and label together across page stylesheets. */
.footer_info .content_wrap .sns a.footer-beian {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: auto !important;
    max-width: 100% !important;
    height: 36px !important;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 0 !important;
    background: transparent !important;
    color: #fff !important;
    line-height: 1 !important;
    white-space: nowrap !important;
}
.footer_info .content_wrap .sns a.footer-beian img {
    display: block !important;
    flex: 0 0 20px !important;
    width: 20px !important;
    height: 20px !important;
    margin: 0 6px 0 0 !important;
    vertical-align: middle !important;
}
.footer_info .content_wrap .sns a.footer-beian span {
    color: #fff !important;
}
 </style>

<div class="out_wrap footer_info">
    <div class="content_wrap">
        <?php
        $footer_is_zh = function_exists( 'lisun_theme_language' ) && 'zh' === lisun_theme_language();
        if ( has_nav_menu( 'footer' ) ) {
            wp_nav_menu( array( 'theme_location' => 'footer' ) );
        } elseif ( $footer_is_zh ) {
            // Keep the Chinese test site visually identical when its footer menu
            // has not yet been assigned in Appearance > Menus.
            ?>
            <div class="menu-footer-menu-container">
                <ul>
                    <li><a href="<?php echo esc_url( home_url( '/about-us.html' ) ); ?>">关于力汕</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/contact-us.html' ) ); ?>">联系我们</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/products/2037.html' ) ); ?>">积分球</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/products/1824.html' ) ); ?>">分布光度计</a></li>
                </ul>
            </div>
            <?php
        } else {
            // 2026-11-16 11:22 CST: Match the production English quick links when no Footer menu is assigned.
            ?>
            <div class="menu-footer-menu-container">
                <ul>
                    <li><a href="<?php echo esc_url( home_url( '/products/goniophotometer/' ) ); ?>">Goniophotometer</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/products/integrating-sphere/integrating-spheres.html' ) ); ?>">Integrating Sphere</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/products/emi-and-emc-test-system/surge-generator.html' ) ); ?>">Surge Generator</a></li>
                </ul>
            </div>
            <?php
        }
        ?>
        <?php $sns = get_field('sns', 425); ?>
        <?php $sns_has_links = is_array( $sns ) && ( ! empty( $sns['facebook'] ) || ! empty( $sns['twitter'] ) || ! empty( $sns['youtube'] ) || ! empty( $sns['skype'] ) || ! empty( $sns['linkedin'] ) ); ?>
        <?php if ($sns_has_links) : ?>
            <div class="sns">
                <!-- 2026-10-13: Add accessible names without changing the existing icon styling. -->
                <?php if ( ! empty( $sns['facebook'] ) ) : ?><a href="<?php echo esc_url( $sns['facebook'] ); ?>" rel="nofollow" class="fa fa-facebook" aria-label="Facebook"></a><?php endif; ?>
                <?php if ( ! empty( $sns['twitter'] ) ) : ?><a href="<?php echo esc_url( $sns['twitter'] ); ?>" rel="nofollow" class="fa fa-twitter" aria-label="Twitter"></a><?php endif; ?>
                <?php if ( ! empty( $sns['youtube'] ) ) : ?><a href="<?php echo esc_url( $sns['youtube'] ); ?>" rel="nofollow" class="fa fa-youtube" aria-label="YouTube"></a><?php endif; ?>
                <?php if ( ! empty( $sns['skype'] ) ) : ?><a href="<?php echo esc_url( $sns['skype'] ); ?>" rel="nofollow" class="fa fa-skype" aria-label="Skype"></a><?php endif; ?>
                <?php if ( ! empty( $sns['linkedin'] ) ) : ?><a href="<?php echo esc_url( $sns['linkedin'] ); ?>" rel="nofollow" class="fa fa-linkedin" aria-label="LinkedIn"></a><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ( $footer_is_zh && ! $sns_has_links ) : ?>
            <div class="sns">
                <a class="footer-beian" href="https://beian.miit.gov.cn" rel="nofollow" target="_blank"><img src="/wp-content/themes/lisun/img/huizhang.png" alt=""> <span>沪ICP备12017902号-2</span></a>
            </div>
        <?php endif; ?>
        <p class="copyright"><?php if ( $footer_is_zh ) : ?>© 2003-2022 上海力汕 版权所有 <?php else : ?>&copy; 2003-<?php echo date('Y'); ?>&nbspLISUN&nbsp;&nbsp;|&nbsp;&nbsp;<a style="color: #ffffff;" href="https://blog.lisungroup.com/" target="_blank">&nbsp;Blog&nbsp;</a> | <a style="color: #ffffff;" href="/privacy-policy.html" target="_blank">&nbsp;&nbsp;Privacy</a><?php endif; ?></p>
        <div class="clearfix"></div>
    </div>
</div>

<div class="clearfix"></div>
<!-- 2026-10-13: Defer non-critical footer scripts so they do not compete with the first render. -->
<script type="text/javascript" src="/wp-content/themes/lisun/js/base.js?20261023-langshare1"></script>
<!-- 广告归因：仅在 Zaraz 广告同意后写入 Cookie，并通知 GCLID 回注脚本 -->
<script>window.dataLayer = window.dataLayer || [];</script>
<script src="/wp-content/themes/lisun/js/lisun-attribution-consent.js?v=1"></script>
<?php if ( $footer_is_zh ) : ?>
<!-- 2026-11-16 17:28 CST: The shared GTM container can inject English Tawk on Chinese pages; block only that script before GTM runs, without disabling other GTM tags. -->
<script>
(function() {
  function isEnglishTawkScript(node) {
    return node && node.tagName === 'SCRIPT' && String(node.src || '').indexOf('https://embed.tawk.to/') === 0;
  }
  var nativeInsertBefore = Node.prototype.insertBefore;
  var nativeAppendChild = Node.prototype.appendChild;
  Node.prototype.insertBefore = function(node, referenceNode) {
    return isEnglishTawkScript(node) ? node : nativeInsertBefore.call(this, node, referenceNode);
  };
  Node.prototype.appendChild = function(node) {
    return isEnglishTawkScript(node) ? node : nativeAppendChild.call(this, node);
  };
})();
</script>
<?php endif; ?>
<!-- Google Tag Manager (GTM-KN5GCNW) -->
<script>
(function(w,d,s,l,i){
  function loadGtm(){
    if (w.__lisunGtmLoaded) return;
    w.__lisunGtmLoaded = true;
    w[l]=w[l]||[];
    w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});
    var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';
    j.async=true;
    j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;
    f.parentNode.insertBefore(j,f);
  }
  function scheduleGtm(){ setTimeout(loadGtm, 1500); }
  if (d.readyState === 'complete') scheduleGtm();
  else w.addEventListener('load', scheduleGtm, {once:true});
})(window,document,'script','dataLayer','GTM-KN5GCNW');
</script>
<noscript><iframe src="//www.googletagmanager.com/ns.html?id=GTM-KN5GCNW" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager -->

<!-- 广告归因：GCLID 回注 WPForms _wpfuj 隐藏字段 -->
<script src="/wp-content/themes/lisun/js/lisun-gclid-preserver.js?v=2"></script>

<!-- 转化行为埋点：PDF 下载 / 视频播放 / 产品点击 / 咨询（第 11 项） -->
<script src="/wp-content/themes/lisun/js/lisun-conversion-tracking.js" defer></script>

<?php if ( ! $footer_is_zh ) : ?>
<!-- 2026-11-16 17:06 CST: Tawk belongs to the English site only; the Chinese production Baidu customer-service loader is in the language branch below. -->
<!-- Tawk.to 在线客服 + 转化事件上报 dataLayer -->
<script>
window.addEventListener('load', function(){
  setTimeout(function(){
  var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
  (function(){
    var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
    s1.async=true;
    s1.src='https://embed.tawk.to/5c3c4311361b3372892ff518/default';
    s1.charset='UTF-8';
    s1.setAttribute('crossorigin','*');
    s0.parentNode.insertBefore(s1,s0);
  })();
  },3000);
}, {once:true});
</script>
<script>
window.Tawk_API = window.Tawk_API || {};
window.Tawk_API.onOfflineSubmit = function(data){
  dataLayer.push({"event":"onOfflineSubmit","email":data.email});
};
window.Tawk_API.onChatStarted = function(){
  dataLayer.push({"event":"onChatStarted"});
};
</script>
<?php else : ?>
<!-- 2026-11-16 17:23 CST: GTM can inject the English Tawk widget after page load and the consent helper can inject an English cookie-settings link; suppress both on Chinese while retaining GTM and Baidu support. -->
<style>
.lisun-cookie-settings,
#tawkchat-container,
iframe[src*="tawk.to"],
iframe[title*="chat widget" i],
[id*="tawk"] {
  display: none !important;
  visibility: hidden !important;
}
</style>
<script>
(function() {
  function removeEnglishWidgets() {
    document.querySelectorAll('.lisun-cookie-settings, #tawkchat-container, iframe[src*="tawk.to"], iframe[title*="chat widget" i], [id*="tawk"]').forEach(function(element) {
      element.remove();
    });
    if (window.Tawk_API && typeof window.Tawk_API.hideWidget === 'function') {
      try { window.Tawk_API.hideWidget(); } catch (error) {}
    }
  }
  removeEnglishWidgets();
  new MutationObserver(removeEnglishWidgets).observe(document.documentElement, { childList: true, subtree: true });
})();
</script>
<!-- 2026-11-16 17:06 CST: Match the Chinese production site's Baidu customer-service/analytics loader instead of the English Tawk widget. -->
<script>
var _hmt = window._hmt || [];
(function() {
  var hm = document.createElement("script");
  hm.src = "https://hm.baidu.com/hm.js?cba09e0f6e30fc47569672817de14c61";
  var s = document.getElementsByTagName("script")[0];
  s.parentNode.insertBefore(hm, s);
})();
</script>
<?php endif; ?>
<?php wp_footer(); ?>
 </body>
</html>
