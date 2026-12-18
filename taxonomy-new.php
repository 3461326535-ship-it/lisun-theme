<!doctype html>

<?php $taxonomy_news_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<html lang="<?php echo esc_attr( $taxonomy_news_is_zh ? 'zh-CN' : 'en' ); ?>">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="<?php echo esc_attr( $taxonomy_news_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">

    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">

    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">

    <?php
    $term      = get_queried_object();
    $seo_title = get_field( 'title', 'term_' . $term->term_id );
    if ( ! $seo_title ) {
        $seo_title = wp_title( '', false );
    }
    ?>
    <title><?php $display_title = 'zh' === lisun_theme_language() ? wp_title( '', false ) : ( get_field( 'title', 'term_' . $term->term_id ) ? $seo_title . ' - ' . get_bloginfo( 'name' ) : $seo_title ); echo esc_html( $display_title ); ?></title>

    <meta name="description" content="<?php echo esc_attr( get_field( 'description', 'term_' . $term->term_id ) . ( 'zh' === lisun_theme_language() ? ' ' . wp_title( '', false ) : $seo_title ) ); ?>">
    <meta name="keywords" content="<?php echo esc_attr( get_field( 'keywords', 'term_' . $term->term_id ) . ( 'zh' === lisun_theme_language() ? ' ' . wp_title( '', false ) : $seo_title ) ); ?>">

<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'news.css', '20261022-theme-parity1' ) ); ?>" type="text/css" media="all" />

    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>

	<?php echo wp_head();?>

</head>



<body>

    <?php require_once("nav.php"); ?>



    <div class="out_wrap breadcrumb_info">

        <div class="content_wrap">

            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>

            <h1><?php echo esc_html( lisun_theme_text( 'News' ) ); ?></h1>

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

                    // if(!isset($_COOKIE['views'.$post->ID.COOKIEHASH]) || $_COOKIE['views'.$post->ID.COOKIEHASH] != '1'){

                    //     setPostViews($post->ID);

                    //     setcookie('views'.$post->ID.COOKIEHASH,'1',time() + 99999999,COOKIEPATH,COOKIE_DOMAIN);

                    // } 
					
				// src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-

            ?>

                    <div class="list">

                        <a class="list_img" href="<?php the_permalink(); ?>" title="<?php echo esc_attr(get_the_title()); ?>">

                            <img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url($image['sizes']['medium']); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" />

                            <i class="light"></i>

                        </a>

                        <div class="detail">

                            <?php if ( $taxonomy_news_is_zh ) : ?>
                                <span class="time fa"><?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?></span>
                                <span class="bar_char fa"><?php echo esc_html( ' ' . getPostViews( get_the_ID() ) . ' 次' ); ?></span>
                            <?php else : ?>
                                <span class="time fa"><?php the_time(' d '); ?><?php echo date('M, ', get_the_time('U ')); ?><?php echo get_the_time('Y'); ?></span>
                                <span class="bar_char fa"><?php echo ' ' . getPostViews(get_the_ID());?></span>
                                <span class="fa" style="margin-left:10px;">Author: <?php the_author();?></span>
                            <?php endif; ?>

                            <h2><a href="<?php the_permalink(); ?>" title="<?php echo esc_attr(get_the_title()); ?>"><?php echo esc_html(get_the_title()); ?></a></h2>

                            <p><?php echo esc_html(substr(strip_tags(get_field('news-text', $post->ID)), 0, 400)); ?>...</p>

                        </div>

                        <a class="read_more" href="<?php the_permalink(); ?>" title="<?php echo esc_attr(get_the_title()); ?>"><?php echo esc_html( lisun_theme_text( 'Read More' ) ); ?></a>

                        <div class="clear"></div>

                    </div>

            <?php endwhile;

            endif; ?>

				<?php lisun_archive_pagination( $lisun_query ); ?>

            <div class="clearfix"></div>

        </div>

    </div>



    <script type="text/javascript">

        $(function() {

            $(".news_info .navigation").before($(".news_info .nav-links")).remove();

        });

    </script>



    <?php get_footer(); ?>
