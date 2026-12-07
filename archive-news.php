<!doctype html>

<?php $archive_news_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<html lang="<?php echo esc_attr( $archive_news_is_zh ? 'zh-CN' : 'en' ); ?>">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="<?php echo esc_attr( $archive_news_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">

    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">

    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">

    <title><?php if ( $archive_news_is_zh ) : ?><?php wp_title(''); ?> - <?php echo esc_html( get_bloginfo( 'name' ) ); ?><?php else : ?>LED Lighting and Electrical Testing <?php wp_title(''); ?><?php endif; ?></title>

    <meta name="keywords" content="led testing news, lighting testing news, electrical testing news, automative testing news, mobile testing news<?php if ( $archive_news_is_zh ) : ?>. <?php wp_title(''); ?><?php endif; ?>">
    <meta name="description" content="LISUN is the Leader in Lighting and Electrical Test Instruments. Our main products are Goniophotometer, Integrating Sphere, Surge Genrator, Environmental Chambers. LISUN publishes the Lighting and Electrical Testing technology news<?php if ( $archive_news_is_zh ) : ?>. <?php wp_title(''); ?><?php endif; ?>">
    
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'news.css', '20261023-news-base1' ) ); ?>" type="text/css" media="all" />

    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>

	<?php echo wp_head();?>

</head>



<body>

    <?php require_once("nav.php"); ?>



    <div class="out_wrap breadcrumb_info">

        <div class="content_wrap">

            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>

            <?php // 2026-11-11 11:55 CST: Match the English production breadcrumb while retaining the Chinese translation. ?>
            <h1><?php echo esc_html( $archive_news_is_zh ? lisun_theme_text( 'News Updates' ) : 'News' ); ?></h1>

            <div class="clearfix"></div>

        </div>

    </div>



    <div class="out_wrap news_info">

        <div class="content_wrap">

            <?php

            $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

            $args = array('posts_per_page' => 9,);

            $arms = array_merge($args, $wp_query->query);

            $lisun_query = new WP_Query($arms);

            if ($lisun_query->have_posts()) : while ($lisun_query->have_posts()) : $lisun_query->the_post();

                    $image = get_field('news-image', $post->ID);

                    if (empty($image['sizes']['medium'])) $image['sizes']['medium'] = '/wp-content/themes/lisun/img/default-450x300.png';

                    // if(!isset($_COOKIE['views'.$post->ID.COOKIEHASH]) || $_COOKIE['views'.$post->ID.COOKIEHASH] !='1'){

                    //     setPostViews($post->ID);

                    //     setcookie('views'.$post->ID.COOKIEHASH,'1',time() + 99999999,COOKIEPATH,COOKIE_DOMAIN);

                    // } 

// src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-
            ?>

                    <div class="list">

                        <a class="list_img" href="<?php the_permalink(); ?>" title="<?php the_title(); ?>">

                            <?php if ( 0 === $lisun_query->current_post ) : ?><img alt="<?php the_title(); ?>" src="<?php echo esc_url($image['sizes']['medium']); ?>" loading="eager" fetchpriority="high" decoding="async" /><?php else : ?><img alt="<?php the_title(); ?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url($image['sizes']['medium']); ?>" /><?php endif; ?>

                            <i class="light"></i>

                        </a>

                        <div class="detail">

                            <?php if ( $archive_news_is_zh ) : ?>
                                <span class="time fa"><?php echo esc_html( ' ' . get_the_date( 'Y-m-d' ) ); ?></span>
                                <span class="bar_char fa"><?php echo esc_html( ' ' . getPostViews( get_the_ID() ) . ' 次' ); ?></span>
                            <?php else : ?>
                                <span class="time fa"><?php the_time(' d '); ?><?php echo date('M, ', get_the_time('U ')); ?><?php echo get_the_time('Y'); ?></span>
                                <span class="bar_char fa"><?php echo ' ' . getPostViews(get_the_ID()); ?></span>
                                <span class="fa" style="margin-left:10px;">Author: <?php the_author();?></span>
                            <?php endif; ?>

                            <h3><a href="<?php the_permalink(); ?>" title="<?php the_title(); ?>"><?php the_title(); ?></a></h3>

                            <p><?php echo mb_strcut(strip_tags(get_field('news-text', $post->ID)), 0, 400, 'UTF-8') . '...'; ?></p>

                        </div>

                        <a class="read_more" href="<?php the_permalink(); ?>" title="<?php the_title(); ?>"><?php echo esc_html( lisun_theme_text( 'Read More' ) ); ?></a>

                        <div class="clear"></div>

                    </div>

                <?php endwhile; ?>

            <?Php endif; ?>

				<?php lisun_archive_pagination( $lisun_query ); ?>

            <div class="clearfix"></div>

        </div>

    </div>



    <?php get_footer(); ?>
