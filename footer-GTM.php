<style>
 .video { cursor: pointer; text-align: center; margin-top: 20px; margin-bottom: 20px; clear: both;}
 .video_play { position: absolute; z-index: 66; left: 50%; margin-left: -30px; top: 50%; margin-top: -13px; background: #fff; height: 20px; }
 .video_play:before { content: "\f16a"; font-size: 60px; margin-top: -20px; filter: progid:DXImageTransform.Microsoft.Alpha(Opacity=80); opacity: 0.8; }
 .video:hover .vedio_play:before { color: #f00; }
 .video img{ max-width: 100%; height: auto; }
 </style>
 
<div class="out_wrap footer_info" style="visibility:hidden;">

    <div class="content_wrap">

        <?php if (has_nav_menu('footer')) wp_nav_menu(array('theme_location' => 'footer')); ?>

        <?php $sns = get_field('sns', 425); ?>

        <?php if ($sns) : ?>

            <div class="sns">

                <a href="<?= $sns['facebook'] ?>" rel="nofollow" class="fa fa-facebook"></a>

                <a href="<?= $sns['twitter'] ?>" rel="nofollow" class="fa fa-twitter"></a>

                <a href="<?= $sns['youtube'] ?>" rel="nofollow" class="fa fa-youtube"></a>

                <a href="<?= $sns['skype'] ?>" rel="nofollow" class="fa fa-skype"></a>

                <a href="<?= $sns['linkedin'] ?>" rel="nofollow" class="fa fa-linkedin"></a>

            </div>

        <?php endif; ?>

        <p class="copyright">&copy; Copyright 2003&nbsp;&nbsp;|&nbsp;&nbsp;<a style="color: #ffffff;" href="https://blog.lisungroup.com/" target="_blank">&nbsp;Blog&nbsp;</a> | <a style="color: #ffffff;" href="/privacy-policy.html" target="_blank">&nbsp;&nbsp;Privacy</a><?php //echo get_field('copyright', 425); ?></p>

        <div class="clearfix"></div>

		<p style="font-size: 10px; color:#0169ab; color:#ffffff;padding-left:2px;margin-top: 10px;text-transform: capitalize;">

		<a style="font-size: 10px; color:#ffffff;" href="https://www.lisungroup.com/products/emi-and-emc-test-system/surge-generator.html">surge generator</a> | 

		<a style="font-size: 10px; color:#ffffff;" href="https://www.lisungroup.com/products/emi-and-emc-test-system/">emc test system</a> | 

		<a style="font-size: 10px; color:#ffffff;" href="https://www.lisungroup.com/products/emi-and-emc-test-system/emi-test-receiver.html">emi receiver</a> | 

		<a style="font-size: 10px; color:#ffffff;" href="https://www.lisungroup.com/products/electrical-safety-tester/">electrical safety tester</a> | 

		<a style="font-size: 10px; color:#ffffff;" href="https://www.lisungroup.com/products/environmental-test-chamber/high-and-low-temperature-humidity-chamber.html">temperature chamber</a> | 

		<a style="font-size: 10px; color:#ffffff;" href="https://www.lisungroup.com/products/environmental-test-chamber/salt-spray-test-machine.html">salt spray test</a> | 

		<a style="font-size: 10px; color:#ffffff;" href="https://www.lisungroup.com/products/environmental-test-chamber/">environmental chamber</a> | 

		<a style="font-size: 10px; color:#ffffff;" title="Sitemap" href="https://www.lisungroup.com/sitemap.html">Sitemap</a>

		</p>

    

	</div>

	

</div>



<div class="clearfix"></div>

<script type="text/javascript" src="/wp-content/themes/lisun/js/base.js?20220918"></script>

<script type="text/javascript" src="/wp-content/themes/lisun/js/google.js" defer="true"></script>

<noscript><iframe src="//www.googletagmanager.com/ns.html?id=GTM-KN5GCNW" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>

<!--Start of Tawk.to Script -->
<script type="text/javascript">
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
  },1000); 
</script>
<!--End of Tawk.to Script -->

<script>
window.Tawk_API = window.Tawk_API || {};
window.Tawk_API.onOfflineSubmit = function(data){
    dataLayer.push({
       "event": "onOfflineSubmit",
       "email": data.email
   })
};
</script>

<script>
window.Tawk_API = window.Tawk_API || {};
window.Tawk_API.onChatStarted = function(){ 
    dataLayer.push({
       "event": "onChatStarted"})
  };
</script>


<?php wp_footer();?>

 </body>



</html>
