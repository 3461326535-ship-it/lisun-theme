<?php



/**

 * Template Name: 关于我们

 */

?>

<?php $about_is_zh = ( 'zh' === lisun_theme_language() ); ?>

<!doctype html>

<html lang="<?php echo esc_attr( $about_is_zh ? 'zh-CN' : 'en' ); ?>">



<head>

    <meta charset="utf-8">

    <meta name="viewport" content="<?php echo esc_attr( $about_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">

    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">

    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">

    <title><?php if (get_field('title')) {echo esc_html(get_field('title'));} else {wp_title('');}echo " - " . get_bloginfo('name'); ?></title>

    <meta name="description" content="<?php echo esc_attr(get_field('description')) ?>">
    <meta name="keywords" content="<?php echo esc_attr(get_field('keywords')); ?>">


    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'about.css', '20261023-about-parity2' ) ); ?>" type="text/css" media="all" />

    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>

	<?php echo wp_head();?>

    <style type="text/css">
        .right_wrap p{text-align: left;}
    </style>
</head>



<body>

    <?php require_once("nav.php"); ?>



    <div class="out_wrap breadcrumb_info">

        <div class="content_wrap">

            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>

            <h1><?php echo esc_html( lisun_theme_text( 'About Us' ) ); ?></h1>

            <div class="clearfix"></div>

        </div>

    </div>



    <div class="out_wrap video_info">

        <div class="content_wrap">

            <?php // 2026-11-11 11:55 CST: Keep Bilibili for Chinese and restore the YouTube lazy-player markup for English. ?>
            <?php if ( $about_is_zh ) : ?>

                <div class="left_wrap">

                    <div class="vedio">

                        <iframe src="//player.bilibili.com/player.html?aid=<?php echo esc_attr(get_field('about-video')); ?>&amp;page=1&amp;autoplay=0" scrolling="no" border="0" frameborder="no" framespacing="0" allowfullscreen="true" autoplay=""> </iframe>

                    </div>

                </div>

            <?php else : ?>

                <div class="left_wrap vedio about-video" data-src="https://www.youtube.com/embed/<?php echo esc_attr(get_field('about-video')); ?>">

                    <i class="vedio_play fa"></i>

                    <img alt="LISUN Group Company Video" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="/wp-content/themes/lisun/img/vedio.jpg" loading="lazy" decoding="async" />

                </div>

            <?php endif; ?>

            <div class="right_wrap">

                <?php echo wp_kses_post(get_field('about-text')); ?>

            </div>

            <div class="clearfix"></div>

        </div>

    </div>



    <?php $about = get_field('about-data'); ?>

    <?php if ($about) : ?>

        <div class="out_wrap strength_info">

            <div class="content_wrap">

                <p class="fa lightbulb">

                    <?php echo esc_html($about['oversea-customers']); ?>

                    <span><?php echo esc_html( lisun_theme_text( 'Oversea Customers' ) ); ?></span>

                </p>

                <p class="fa thumbs">

                    <?php echo esc_html($about['technical-support']); ?>

                    <span><?php echo esc_html( lisun_theme_text( 'Technical Support' ) ); ?></span>

                </p>

                <p class="fa user">

                    <?php echo esc_html($about['team-members']); ?>

                    <span><?php echo esc_html( lisun_theme_text( 'Team Members' ) ); ?></span>

                </p>

                <p class="fa award">

                    <?php echo esc_html($about['awards-certificates']); ?>

                    <span><?php echo esc_html( lisun_theme_text( 'Awards & Certificates' ) ); ?></span>

                </p>

                <div class="clearfix"></div>

            </div>

        </div>

    <?php endif; ?>



    <?php $images = get_field('about-awards-certificates'); ?>

    <?php if ($images) : ?>

        <div class="out_wrap awards_info">

            <div class="content_wrap">

                <h2><?php echo esc_html( lisun_theme_text( 'Awards & Certificates' ) ); ?></h2>

                <?php $i = 0;

                foreach ($images as $image) : ?>

                    <div class="list list<?php echo esc_attr($i); ?>">

                        <img alt="<?php echo esc_attr($image['title']); ?>" src="<?php echo esc_url($image['sizes']['medium_large']); ?>" />

                        <p><?php echo esc_html($image['title']); ?></p>

                    </div>

                <?php $i++;

                endforeach; ?>

                <div class="clearfix"></div>

            </div>

        </div>

    <?php endif; ?>



    <?php // 2026-11-11 11:55 CST: Load the platform-specific player script without changing the Chinese asset. ?>
    <script type="text/javascript" src="/wp-content/themes/lisun/js/<?php echo $about_is_zh ? 'about.js?20261023-about-parity1' : 'en-about.js?20261111-about-video-platform1'; ?>"></script>



    <?php get_footer(); ?>
