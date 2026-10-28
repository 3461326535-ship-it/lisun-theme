<!doctype html>
<?php $not_found_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<html lang="<?php echo esc_attr( $not_found_is_zh ? 'zh-CN' : 'en' ); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="<?php echo esc_attr( $not_found_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title>No Found <?php echo " - " . get_bloginfo('name');?> </title>
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( '404.css', '20261028-zh-footer-parity1' ) ); ?>" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
<?php wp_head(); ?>
</head>

<body>
    <?php require_once("nav.php");?>

    <div class="out_wrap main_info">
        <div class="content_wrap">
            <h1>404</h1>
            <p><?php echo esc_html( lisun_theme_text( 'Oopps ! The page you are looking for can’t be found.' ) ); ?><span><?php echo esc_html( lisun_theme_text( 'Try the search below to find matching pages:' ) ); ?></span></p>
            <form method="get" action="/">
                <input type="text" name="s" id="s" maxlength="34" value="" placeholder="<?php echo esc_attr( lisun_theme_text( 'Search...' ) ); ?>" />
                <button type="submit"><span class="fa fa-search"></span></button>
            </form>
            <a href="/"><?php echo esc_html( lisun_theme_text( 'Back to home page' ) ); ?></a>
            <div class="clearfix"></div>
        </div>
    </div>

    <?php get_footer();?>
