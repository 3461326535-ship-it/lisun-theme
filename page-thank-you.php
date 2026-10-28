<!doctype html>
<?php $thank_you_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<html lang="<?php echo esc_attr( $thank_you_is_zh ? 'zh-CN' : 'en' ); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="<?php echo esc_attr( $thank_you_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title>Thank you <?php echo " - " . get_bloginfo('name'); ?> </title>
    <link rel="stylesheet" href="/wp-content/themes/lisun/css/404.css" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
    <style>
        .main_info {
            padding: 45px 0 35px;
        }

        /* 添加页脚迟加载逻辑：确保页脚可见 */
        .out_wrap.footer_info {
            visibility: visible !important;
        }
    </style>
	<?php wp_head(); ?>
</head>

<body>
    <?php require_once("nav.php"); ?>

    <div class="out_wrap main_info">
        <div class="content_wrap">
            <div><img class="thank-you-envelop-icon" src="<?php echo get_template_directory_uri() . '/img/thumb_envelop_new.jpeg'; ?>" alt="email"></div>
            <?php
            // 读取本次提交写入的短时 Cookie（仅提交者可见，GTM 抓取后即失效）
            $lisun_email = isset($_COOKIE['lisun_thank_email']) ? sanitize_email($_COOKIE['lisun_thank_email']) : '';
            $lisun_phone = isset($_COOKIE['lisun_thank_phone']) ? sanitize_text_field($_COOKIE['lisun_thank_phone']) : '';

            if ($lisun_email) {
                echo '<p>Thanks for your inquiry. LISUN will get back to you soon at: ' . esc_html($lisun_email);
                if ($lisun_phone) {
                    echo ' or via Cell/WhatsApp: ' . esc_html($lisun_phone);
                }
                echo '.</p>';
                // 读取后立即清除，避免直接访问/刷新看到他人信息
                setcookie('lisun_thank_email', '', array(
                    'expires'  => time() - 3600,
                    'path'     => COOKIEPATH,
                    'domain'   => COOKIE_DOMAIN,
                    'secure'   => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ));
                setcookie('lisun_thank_phone', '', array(
                    'expires'  => time() - 3600,
                    'path'     => COOKIEPATH,
                    'domain'   => COOKIE_DOMAIN,
                    'secure'   => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ));
            } else {
                // 直接访问（无本次提交）：只显示通用感谢语，不泄露任何访客信息
                echo '<p>Thanks for your inquiry. LISUN will get back to you soon.</p>';
            }
            ?>
            <form method="get" action="/">
                <input type="text" name="s" id="s" maxlength="34" value="" placeholder="<?php echo esc_attr( lisun_theme_text( 'Search...' ) ); ?>" />
                <button type="submit"><span class="fa fa-search"></span></button>
            </form>
            <a href="/"><?php echo esc_html( lisun_theme_text( 'Back to home page' ) ); ?></a>
            <div class="clearfix"></div>
        </div>
    </div>

    <script>
        (function() {
            var banner = document.getElementById('cmplz-cookiebanner-container');
            var manage = document.getElementById('cmplz-manage-consent');
            if (banner) banner.style.display = 'none';
            if (manage) manage.style.display = 'none';
        })();
    </script>
    <?php get_footer(); ?>
