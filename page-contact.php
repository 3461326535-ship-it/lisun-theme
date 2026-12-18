<?php
/** 
* Template Name: 联系我们 
*/?>
<?php
$is_zh_contact = function_exists( 'lisun_theme_language' ) && 'zh' === lisun_theme_language();
$contact_weixin = get_field( 'weixin', 425 );
$contact_weixin = is_array( $contact_weixin ) ? $contact_weixin : array();
$contact_qq = (string) get_field( 'qq', 425 );

// Match the Chinese production contact block when legacy ACF fields are empty.
if ( empty( $contact_weixin['wechat_text2'] ) ) {
    $contact_weixin['wechat_text2'] = $is_zh_contact ? '18917996096' : '+8618117273997';
}
if ( empty( $contact_weixin['wechat2'] ) ) {
    $contact_weixin['wechat2'] = '/wp-content/uploads/2026/04/国内业务员微信二维码-Rachel.jpg';
}
if ( $is_zh_contact && '' === $contact_qq ) {
    $contact_qq = '3403366755';
}
?>
<!doctype html>
<html lang="<?php echo $is_zh_contact ? 'zh-cmn-Hans' : 'en'; ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title>
        <?php if(get_field('title')){echo the_field('title');}else{wp_title('');}echo " - ".get_bloginfo('name');?>
    </title>
    <meta name="description" content="<?php echo get_field('description');?>">
    <meta name="keywords" content="<?php echo get_field('keywords');?>">
	<?php // 2026-11-16 12:01 CST: Refresh only the Chinese contact CSS URL; retain the established English cache key and output. ?>
	<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'contact.css', $is_zh_contact ? '20261116-zh-tablet-messaging1' : '20261127-mobile-submit-row1' ) ); ?>" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php echo wp_head();?>
	<style>

	   *, *:before, *:after {
  box-sizing: border-box;
} 
	 .formwrap{	
		padding: 14px 18px;
		border: 1px solid #eaeaea;
		border-radius: 4px;
		border-top: 4px solid #08c
	 }
	  .formwrap .wpforms-field{
		  padding: 4px 0px !important;
	  }
	 .formwrap input, textarea{	
		font-size:13px !important;
	 }
	 .formwrap button[type="submit"]{	
		padding: 0 !important;
		width: 98px !important;
		height: 34px !important;
		border-radius: 34px !important;
		line-height: 34px !important;
		margin-top: 30px !important;
		background: #08c !important;
		border: none !important;
		color: #fff !important;
		cursor: pointer !important;
		    margin-top: 0 !important;
	 }
	 .formwrap h3 {
		width: 100%;
		font-size: 14px;
		font-weight: 800;
     }
	 .formwrap p {
		width: 100%;
		color: #666;
		padding: 14px 0 10px;
    }
	.formwrap .wpforms-container{
		margin-top:0
	}
	
	.wpforms-captcha-equation{
		position:relative !important;
        top: -9px;
	}
	
	div.wpforms-container-full .wpforms-form .wpforms-captcha-math input {

      width: 90px !important
  
}
.wpforms-submit-container{
	text-align:right;

}
.wpforms-submit-container button{
		top:-22px;
		position:relative !important;

}


.wpforms-captcha-math{
	    position: relative !important;
    top: 28px;
}
.wpforms-captcha-math{
	width:50%;
	z-index:999
}

div.wpforms-container-full .wpforms-form .wpforms-submit-container {
    padding: 10px 0 0 0;
    clear: both;
    position: relative;
    width: 50%;
    float: right;
    z-index: 9999;
}
div.wpforms-container-full .wpforms-form .wpforms-field-captcha .wpforms-error{
	position:absolute
}

.formwrap .wpforms-container {
    padding-bottom: 10px;
}
@media only screen and (max-width: 768px) {
 
    div.wpforms-container-full .wpforms-form .wpforms-field>* {
       max-width: 103% !important;
    }

	
	 .wpforms-submit-container button{
		top:-22px;
		position:unset !important;

}


.wpforms-captcha-math{
	    position: unset !important;
    top: 28px;
}
.wpforms-captcha-math{
	width:100%;
	z-index:999
}

div.wpforms-container-full .wpforms-form .wpforms-submit-container {
  
    width: 100%;
   
}
	.wpforms-submit-container{
	text-align:left;

}

div.wpforms-container-full .wpforms-form .wpforms-field-captcha .wpforms-error{
	position:unset
}
  
  }
	
	.smicode{width:124px;}
	</style>
	<?php if ( ! $is_zh_contact ) : ?>
	<style>
	@media only screen and (max-width: 480px) {
		html body .formwrap div.wpforms-container-full .wpforms-form .wpforms-field-layout-columns {
			display: block !important;
			width: 100% !important;
			margin-left: 0 !important;
			margin-right: 0 !important;
		}
		html body .formwrap div.wpforms-container-full .wpforms-form .wpforms-field-layout-columns > .wpforms-layout-column-50 {
			display: block !important;
			width: 100% !important;
			max-width: 100% !important;
			margin: 0 !important;
			padding-left: 0 !important;
			padding-right: 0 !important;
		}
		html body .formwrap div.wpforms-container-full .wpforms-form .wpforms-layout-column-50 input { width: 100% !important; max-width: 100% !important; }
		/* WPForms renders Submit after the field container. Anchor it beside the
		   final captcha row instead of letting it drop onto a second line. */
		html body .formwrap div.wpforms-container-full .wpforms-form { position: relative !important; }
		html body .formwrap div.wpforms-container-full .wpforms-form .wpforms-field-captcha { padding-right: 110px !important; }
		html body .formwrap div.wpforms-container-full .wpforms-form > .wpforms-submit-container {
			position: absolute !important;
			right: 0 !important;
			bottom: 4px !important;
			width: 98px !important;
			height: 38px !important;
			margin: 0 !important;
			padding: 0 !important;
			text-align: right !important;
		}
		html body .formwrap div.wpforms-container-full .wpforms-form > .wpforms-submit-container button.wpforms-submit {
			position: static !important;
			width: 98px !important;
			height: 34px !important;
			margin: 0 !important;
		}
	}
	</style>
	<?php endif; ?>
	<?php if ( $is_zh_contact ) : ?>
	<style>
	/* Match the Chinese production contact form dimensions and two-column fields. */
	.wpforms-field-medium { height:45px !important; font-size:14px !important; }
	div.wpforms-container-full .wpforms-form textarea.wpforms-field-medium { height:120px !important; }
	div.wpforms-container-full .wpforms-form .wpforms-field { padding:5px 0 !important; clear:both; }
	div.wpforms-container-full .wpforms-form button[type=submit] { padding:0 !important; width:98px !important; height:34px !important; border-radius:34px !important; line-height:34px !important; margin-top:0 !important; background:#08c !important; border:none !important; color:#fff !important; cursor:pointer !important; }
	.wpforms-field-layout-columns { display:flex !important; justify-content:space-between !important; flex-wrap:wrap !important; }
	.wpforms-layout-column-50 { width:calc(50% - 10px) !important; }
	.wpforms-field { display:flex !important; flex-direction:column !important; }
	.wpforms-field-hidden { display:none !important; }
	.wpforms-layout-column > .wpforms-field-text > input, .leave_form input { width:100% !important; }
	@media only screen and (max-width:480px) { .wpforms-layout-column-50 { width:100% !important; } }
	</style>
	<?php endif; ?>
</head>

<body>
    <?php require_once "nav.php";?>

    <div class="out_wrap breadcrumb_info">
        <div class="content_wrap">
            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
            <h1><?php echo esc_html( lisun_theme_text( 'Contact Us' ) ); ?></h1>
            <div class="clearfix"></div>
        </div>
    </div>

    <div class="out_wrap contact_info">
        <div class="content_wrap">
            <div class="left_wrap">
                <h3><?php echo $is_zh_contact ? '力汕电子科技（上海）有限公司' : 'LISUN GROUP Global Office'; ?></h3>
                <img alt="LISUN GROUP Global Office" src="<?php the_field('contact-image');?>">
            </div>
            <div class="right_wrap">
                <!--?php require_once("message.php");?-->
				<div class="<?php echo $is_zh_contact ? 'leave_form' : 'formwrap'; ?>">
				<h3><?php echo esc_html( $is_zh_contact ? '在线提交需求' : lisun_theme_text( 'Leave a Message' ) ); ?></h3>

    <p><?php echo esc_html( $is_zh_contact ? '您的电子邮件地址不会被公开。 必需的地方已做标记 *' : 'Your email address will not be published. Required fields are marked *' ); ?></p>
	
	
	<?php echo do_shortcode( '[wpforms id="' . absint( lisun_theme_form_id( 'message' ) ) . '"]' ); ?>
	</div>
            </div>
            <div class="clearfix"></div>
        </div>
    </div>

    <?php if (have_rows('contact-info')): ?>
    <div class="out_wrap address_info">
        <div class="content_wrap">
            <?php 
			    $i=0;
                while (have_rows('contact-info')): the_row();
                $title = get_sub_field('contact-title');
                $add = get_sub_field('contact-add');
                $tel = get_sub_field('contact-tel');
                $email = get_sub_field('contact-email');
                $weixin = $contact_weixin;
                // 2026-11-11 11:55 CST: English QQ/WeChat belong to Shanghai; retain the Chinese first-office rule.
                $show_messaging_contacts = $is_zh_contact
                    ? ( 0 === $i )
                    : ( false !== stripos( (string) $title, 'SHANGHAI' ) );
            ?>
            <div class="list">
                <h4><?=$title?></h4>
                <?php if ($add): ?><p class="fa address"><?=$add?></p><?php endif;?>
				<?php if ($tel): ?><p class="fa tel"<?php if ( $is_zh_contact ) : ?> style="width: 60%;"<?php endif; ?>><a href="tel:<?=$tel?>"><?=$tel?></a></p><?php endif;?>
                <?php if ( $show_messaging_contacts ) {
				?>
				<?php if ( ! empty( $weixin['wechat2'] ) ) : ?>

                            <p class="fa wechat"<?php if ( $is_zh_contact ) : ?> style="width: 40%;"<?php endif; ?>>

                                <svg t="1583390107365" class="icon" viewBox="0 0 1024 1024" version="1.1" xmlns="//www.w3.org/2000/svg" p-id="16533" width="22" height="22">

                                    <path d="M544.059897 959.266898h-64.949141c-228.633593 0-415.697442-187.063849-415.697442-415.697442v-64.949141c0-228.633593 187.063849-415.697442 415.697442-415.697442h64.949141c228.633593 0 415.697442 187.063849 415.697442 415.697442v64.949141C959.756315 772.203049 772.692466 959.266898 544.059897 959.266898z" fill="#2DC100" p-id="16534"></path>

                                    <path d="M618.871102 424.812069c-52.6789 2.760395-98.49572 18.754507-135.696546 54.89766-37.587854 36.50356-54.743053 81.262707-50.047514 136.728622-20.586238-2.580191-39.34177-5.366183-58.19969-6.965492-6.552866-0.516038-14.292415 0.258019-19.786584 3.353224-18.316285 10.318716-35.858512 22.030941-56.703793 35.085479 3.818068-17.284208 6.294847-32.505287 10.680148-47.029101 3.173021-10.732366 1.702721-16.691379-8.152175-23.65687-63.256659-44.73355-89.905323-111.652647-69.963108-180.584703 18.470891-63.720479 63.798295-102.417201 125.376806-122.539619 84.100917-27.500536 178.52055 0.567232 229.651335 67.409538 18.733006 24.012159 30.112467 52.935895 32.763306 83.275665L618.871102 424.812069zM737.231222 753.7854c-16.691379-7.429312-31.989249-18.574304-48.241381-20.302622-16.252132-1.702721-33.330539 7.687331-50.305534 9.416673-51.724639 5.288368-98.0319-9.132033-136.263778-44.526725-72.646712-67.331723-62.275777-170.522981 21.799542-225.730878 74.736462-49.015438 184.324956-32.659894 237.003856 35.342474 45.971427 59.386373 40.55405 138.198922-15.55589 188.066232-16.252132 14.447022-22.108756 26.313853-11.686627 45.32638 1.909546 3.508855 2.140944 7.94535 3.250836 12.382869L737.231222 753.7854zM376.397651 403.348361c0.516038-12.640888-10.422129-23.991681-23.373254-24.353112-13.025869-0.533444-24.017278 9.593805-24.550722 22.619674-0.003072 0.078839-0.006143 0.158702-0.008191 0.237542-0.512967 12.869215 9.503704 23.719327 22.372918 24.232294 0.238565 0.009215 0.477131 0.015358 0.715696 0.017406C364.663926 426.584415 375.730078 416.448974 376.397651 403.348361zM502.909946 378.995249c-13.00232 0.258019-23.991681 11.350793-23.733662 23.99168 0.280545 13.104708 11.131681 23.50124 24.23639 23.220696 0.038908-0.001024 0.077815-0.002048 0.116723-0.003072 12.865119 0.104436 23.379398-10.239877 23.483834-23.104996 0.002048-0.278497 0-0.556994-0.008192-0.835491-0.109556-12.96546-10.708817-23.386565-23.673252-23.277009C503.191515 378.989105 503.050218 378.991153 502.909946 378.995249zM547.334283 569.640648c10.628954 0 19.348361-8.332379 19.760986-18.832323 0.384981-10.920761-8.15627-20.086582-19.077031-20.471563-0.176108-0.006143-0.352217-0.010239-0.529349-0.011262-11.041579 0.069624-19.937095 9.076743-19.867471 20.118322 0.001024 0.08703 0.002048 0.175084 0.003072 0.262115C528.092406 561.263219 536.764714 569.595597 547.334283 569.640648zM669.743869 530.351097c-10.452845 0.086006-19.011503 8.337498-19.477371 18.781128-0.570304 10.670933 7.617707 19.782488 18.28864 20.352793 0.310237 0.016382 0.620475 0.025597 0.930712 0.027645 10.654551 0 19.090342-8.07436 19.47737-18.703314 0.528325-10.772298-7.776409-19.934023-18.548706-20.462348-0.223207-0.011263-0.447438-0.01843-0.670645-0.021501V530.351097z" fill="#FFFFFF" p-id="16535"></path>

                                </svg>

                                <a class="wechat2" href="tel:<?= "+86".str_replace("+86","",$weixin['wechat_text2']) ?>" target="_bank">

                                    <?= esc_html( ( $is_zh_contact ? '' : '+86' ) . str_replace( '+86', '', $weixin['wechat_text2'] ) ) ?>

                                    <img src="<?= $weixin['wechat2'] ?>" class="smicode" alt="wechat" >

                                </a>

                            </p><br />

                        <?php endif; ?>
				<?php }?>				<?php if ($email): ?><p class="fa email"<?php if ( ! $show_messaging_contacts || empty($weixin['wechat2']) ) : ?> style="width:100%"<?php elseif ( $is_zh_contact ) : ?> style="width: 60%;"<?php endif; ?>><a href="mailto:<?php echo $email;?>"><?=$email?></a></p><?php endif;?>
                <?php if ( $show_messaging_contacts ) {
			
				?>
				<?php if ( $contact_qq ) : ?>

                           <p class="fa qq"<?php if ( $is_zh_contact ) : ?> style="width: 40%;"<?php endif; ?>>

                                <svg t="1583387675750" class="icon" viewBox="0 0 1024 1024" version="1.1" xmlns="//www.w3.org/2000/svg" p-id="1192" width="20" height="20">

                                    <path d="M511.09761 957.257c-80.159 0-153.737-25.019-201.11-62.386-24.057 6.702-54.831 17.489-74.252 30.864-16.617 11.439-14.546 23.106-11.55 27.816 13.15 20.689 225.583 13.211 286.912 6.767v-3.061z" fill="#FAAD08" p-id="1193"></path>

                                    <path d="M496.65061 957.257c80.157 0 153.737-25.019 201.11-62.386 24.057 6.702 54.83 17.489 74.253 30.864 16.616 11.439 14.543 23.106 11.55 27.816-13.15 20.689-225.584 13.211-286.914 6.767v-3.061z" fill="#FAAD08" p-id="1194"></path>

                                    <path d="M497.12861 474.524c131.934-0.876 237.669-25.783 273.497-35.34 8.541-2.28 13.11-6.364 13.11-6.364 0.03-1.172 0.542-20.952 0.542-31.155C784.27761 229.833 701.12561 57.173 496.64061 57.162 292.15661 57.173 209.00061 229.832 209.00061 401.665c0 10.203 0.516 29.983 0.547 31.155 0 0 3.717 3.821 10.529 5.67 33.078 8.98 140.803 35.139 276.08 36.034h0.972z" fill="#000000" p-id="1195"></path>

                                    <path d="M860.28261 619.782c-8.12-26.086-19.204-56.506-30.427-85.72 0 0-6.456-0.795-9.718 0.148-100.71 29.205-222.773 47.818-315.792 46.695h-0.962C410.88561 582.017 289.65061 563.617 189.27961 534.698 185.44461 533.595 177.87261 534.063 177.87261 534.063 166.64961 563.276 155.56661 593.696 147.44761 619.782 108.72961 744.168 121.27261 795.644 130.82461 796.798c20.496 2.474 79.78-93.637 79.78-93.637 0 97.66 88.324 247.617 290.576 248.996a718.01 718.01 0 0 1 5.367 0C708.80161 950.778 797.12261 800.822 797.12261 703.162c0 0 59.284 96.111 79.783 93.637 9.55-1.154 22.093-52.63-16.623-177.017" fill="#000000" p-id="1196"></path>

                                    <path d="M434.38261 316.917c-27.9 1.24-51.745-30.106-53.24-69.956-1.518-39.877 19.858-73.207 47.764-74.454 27.875-1.224 51.703 30.109 53.218 69.974 1.527 39.877-19.853 73.2-47.742 74.436m206.67-69.956c-1.494 39.85-25.34 71.194-53.24 69.956-27.888-1.238-49.269-34.559-47.742-74.435 1.513-39.868 25.341-71.201 53.216-69.974 27.909 1.247 49.285 34.576 47.767 74.453" fill="#FFFFFF" p-id="1197"></path>

                                    <path d="M683.94261 368.627c-7.323-17.609-81.062-37.227-172.353-37.227h-0.98c-91.29 0-165.031 19.618-172.352 37.227a6.244 6.244 0 0 0-0.535 2.505c0 1.269 0.393 2.414 1.006 3.386 6.168 9.765 88.054 58.018 171.882 58.018h0.98c83.827 0 165.71-48.25 171.881-58.016a6.352 6.352 0 0 0 1.002-3.395c0-0.897-0.2-1.736-0.531-2.498" fill="#FAAD08" p-id="1198"></path>

                                    <path d="M467.63161 256.377c1.26 15.886-7.377 30-19.266 31.542-11.907 1.544-22.569-10.083-23.836-25.978-1.243-15.895 7.381-30.008 19.25-31.538 11.927-1.549 22.607 10.088 23.852 25.974m73.097 7.935c2.533-4.118 19.827-25.77 55.62-17.886 9.401 2.07 13.75 5.116 14.668 6.316 1.355 1.77 1.726 4.29 0.352 7.684-2.722 6.725-8.338 6.542-11.454 5.226-2.01-0.85-26.94-15.889-49.905 6.553-1.579 1.545-4.405 2.074-7.085 0.242-2.678-1.834-3.786-5.553-2.196-8.135" fill="#000000" p-id="1199"></path>

                                    <path d="M504.33261 584.495h-0.967c-63.568 0.752-140.646-7.504-215.286-21.92-6.391 36.262-10.25 81.838-6.936 136.196 8.37 137.384 91.62 223.736 220.118 224.996H506.48461c128.498-1.26 211.748-87.612 220.12-224.996 3.314-54.362-0.547-99.938-6.94-136.203-74.654 14.423-151.745 22.684-215.332 21.927" fill="#FFFFFF" p-id="1200"></path>

                                    <path d="M323.27461 577.016v137.468s64.957 12.705 130.031 3.91V591.59c-41.225-2.262-85.688-7.304-130.031-14.574" fill="#EB1C26" p-id="1201"></path>

                                    <path d="M788.09761 432.536s-121.98 40.387-283.743 41.539h-0.962c-161.497-1.147-283.328-41.401-283.744-41.539l-40.854 106.952c102.186 32.31 228.837 53.135 324.598 51.926l0.96-0.002c95.768 1.216 222.4-19.61 324.6-51.924l-40.855-106.952z" fill="#EB1C26" p-id="1202"></path>

                                </svg>

                                <a class="qq1" href="//wpa.qq.com/msgrd?v=3&uin=<?= esc_attr( $contact_qq ) ?>&site=qq&menu=yes" target="_bank">

                                    <?= esc_html( $contact_qq ) ?>

                                </a>

                            </p>
                        <?php endif; ?>
				<?php }?>
            </div>
            <?php $i++; endwhile;?>
            <div class="clearfix"></div>
        </div>
    </div>
    <?php endif;?>

    <?php get_footer();?>
