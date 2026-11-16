<?php $single_product_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<!doctype html>
<html lang="<?php echo esc_attr( $single_product_is_zh ? 'zh-CN' : 'en' ); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="<?php echo esc_attr( $single_product_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title><?php if ( ! $single_product_is_zh && get_field('product-no') ) { echo esc_html(get_field('product-no')) . ' - '; } if (get_field('title')) { echo esc_html(get_field('title')); } else { wp_title(''); } echo " - " . esc_html(get_bloginfo('name')); ?></title>
    <meta name="description" content="<?php echo esc_attr(get_field('description')); ?>">
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'products-s.css', '20261022-2' ) ); ?>" type="text/css" media="all" />
    <?php // 2026-11-11 14:57 CST: Bust the product-detail stylesheet cache for captcha/submit top alignment. ?>
    <link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/products-detail.css' ) ); ?>?20261113-en-tablet-sns1" type="text/css" media="all" /> <?php // 2026-11-13 11:24 CST: Refresh English product-detail tablet SNS wrapping. ?>
    <?php if ( $single_product_is_zh ) : // 2026-11-12 10:47 CST: Keep the Chinese mobile stylesheet exclusive to Chinese output. ?>
        <link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/products-detail-cn-mobile.css' ) ); ?>?20261112-zh-only" type="text/css" media="all" />
    <?php else : // 2026-11-12 10:47 CST: Load the isolated English mobile parity layer only on English product details. ?>
        <link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/products-detail-en-mobile.css' ) ); ?>?20261112-1111" type="text/css" media="all" /> <?php // 2026-11-12 11:11 CST: Refresh mobile product-table scrolling. ?>
    <?php endif; ?>
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
    <?php wp_head();?>
</head>
<body>
    <?php require_once("nav.php"); ?>

    <div class="out_wrap breadcrumb_info">
        <div class="content_wrap">
            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
            <a class="fa" href="/products/"><?php echo esc_html( lisun_theme_text( 'Products' ) ); ?></a>
            <span><?php echo esc_html(get_the_title()); ?></span>
            <div class="clearfix"></div>
        </div>
    </div>

    <div class="out_wrap left_right_wrap product_info">
        <div class="content_wrap">

            <!-- 左侧栏（大图 + 缩略图 + 询盘表单 + 分享） -->
            <?php lisun_detail_sidebar(array(
                'wrapper_class'      => 'left_col_sticky',
                'gallery_field'      => 'product-image',
                'gallery_item_field' => 'product-image-item',
                'form_style'         => 'product',
                'form_title'         => lisun_theme_text( 'REQUEST A QUOTE' ),
                'form_id'            => lisun_theme_form_id( 'quote' ),
            )); ?><div class="right_col_scroll">
                <div class="clearfix"></div>

                <div class="title_info">
                    <h1><?php echo esc_html(get_the_title()); ?></h1>
                    <p class="desc"><?php echo esc_html( lisun_theme_text( 'Product No:' ) ); ?> <?php echo esc_html(get_field('product-no')); ?></p>
                </div>

                <div class="right_header_sticky">
                    <ul class="tab_nav" style="display:inline-flex;width:auto;">
                        <?php if (get_field('product-description')) : ?>
                        <li data-tab="specifications" data-anim="bounce">
                            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            <?php echo esc_html( lisun_theme_text( 'Specifications' ) ); ?>
                        </li>
                        <?php endif; ?>
                        <?php if (get_field('product-video')) : ?>
                        <li data-tab="video" data-anim="zoom">
                            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                            <?php echo esc_html( lisun_theme_text( 'Videos' ) ); ?>
                        </li>
                        <?php endif; ?>
                        <?php if (get_field('product-download')) : ?>
                        <li data-tab="download" data-anim="bounce">
                            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <?php echo esc_html( lisun_theme_text( 'Downloads' ) ); ?>
                        </li>
                        <?php endif; ?>
                        <?php
                        $standards = array();
                        $product_tags = get_the_tags($post->ID);
                        if ($product_tags && !is_wp_error($product_tags)) {
                            $tag_slugs = wp_list_pluck($product_tags, 'slug');
                            $standards = get_posts(array(
                                'post_type'      => array('standards', 'standard', 'post'),
                                'posts_per_page' => 10,
                                'meta_key'       => 'views',
                                'orderby'        => 'meta_value_num',
                                'order'          => 'DESC',
                                'post__not_in'   => array($post->ID),
                                'tax_query'      => array(array(
                                    'taxonomy' => 'post_tag',
                                    'field'    => 'slug',
                                    'terms'    => $tag_slugs,
                                    'operator' => 'IN',
                                )),
                            ));
                            if (empty($standards)) {
                                $standards = get_posts(array(
                                    'post_type'      => array('standards', 'standard', 'post'),
                                    'posts_per_page' => 10,
                                    'orderby'        => 'date',
                                    'order'          => 'DESC',
                                    'post__not_in'   => array($post->ID),
                                    'tax_query'      => array(array(
                                        'taxonomy' => 'post_tag',
                                        'field'    => 'slug',
                                        'terms'    => $tag_slugs,
                                        'operator' => 'IN',
                                    )),
                                ));
                            }
                        }
                        if (empty($standards)) {
                            $acf_standards = get_field('related-standards');
                            if (!empty($acf_standards) && is_array($acf_standards)) {
                                $standards = $acf_standards;
                            }
                        }
                        ?>
                        <?php
                        $applications = array();
                        if ($product_tags && !is_wp_error($product_tags)) {
                            $applications = get_posts(array(
                                'post_type'      => array('applications', 'application', 'post'),
                                'posts_per_page' => 10,
                                'meta_key'       => 'views',
                                'orderby'        => 'meta_value_num',
                                'order'          => 'DESC',
                                'post__not_in'   => array($post->ID),
                                'tax_query'      => array(array(
                                    'taxonomy' => 'post_tag',
                                    'field'    => 'slug',
                                    'terms'    => $tag_slugs,
                                    'operator' => 'IN',
                                )),
                            ));
                            if (empty($applications)) {
                                $applications = get_posts(array(
                                    'post_type'      => array('applications', 'application', 'post'),
                                    'posts_per_page' => 10,
                                    'orderby'        => 'date',
                                    'order'          => 'DESC',
                                    'post__not_in'   => array($post->ID),
                                    'tax_query'      => array(array(
                                        'taxonomy' => 'post_tag',
                                        'field'    => 'slug',
                                        'terms'    => $tag_slugs,
                                        'operator' => 'IN',
                                    )),
                                ));
                            }
                        }
                        if (empty($applications)) {
                            $acf_applications = get_field('related-applications');
                            if (!empty($acf_applications) && is_array($acf_applications)) {
                                $applications = $acf_applications;
                            }
                        }
                        $applications_valid = array();
                        if (!empty($applications) && is_array($applications)) {
                            foreach ($applications as $app_item) {
                                $app_check = is_numeric($app_item) ? get_post($app_item) : $app_item;
                                if ($app_check && !is_wp_error($app_check)) {
                                    $applications_valid[] = $app_check;
                                }
                            }
                        }
                        $applications = $applications_valid;
                        ?>
                        <?php if (is_array($applications) && count($applications) > 0) : ?>
                        <li data-tab="applications" data-anim="spin">
                            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                            <?php echo esc_html( lisun_theme_text( 'Applications' ) ); ?>
                        </li>
                        <?php endif; ?>
                        <?php if (is_array($standards) && count($standards) > 0) : ?>
                        <li data-tab="standards" data-anim="swing">
                            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <?php echo esc_html( lisun_theme_text( 'Standards' ) ); ?>
                        </li>
                        <?php endif; ?>
                        <?php
                        $portfolio = array();
                        if ($product_tags && !is_wp_error($product_tags)) {
                            $portfolio = get_posts(array(
                                'post_type'      => array('cases', 'case', 'portfolio', 'post'),
                                'posts_per_page' => 10,
                                'post__not_in'   => array($post->ID),
                                'meta_key'       => 'views',
                                'orderby'        => 'meta_value_num',
                                'order'          => 'DESC',
                                'tax_query'      => array(array(
                                    'taxonomy' => 'post_tag',
                                    'field'    => 'slug',
                                    'terms'    => $tag_slugs,
                                    'operator' => 'IN',
                                )),
                            ));
                            if (empty($portfolio)) {
                                $portfolio = get_posts(array(
                                    'post_type'      => array('cases', 'case', 'portfolio', 'post'),
                                    'posts_per_page' => 10,
                                    'orderby'        => 'date',
                                    'order'          => 'DESC',
                                    'post__not_in'   => array($post->ID),
                                    'tax_query'      => array(array(
                                        'taxonomy' => 'post_tag',
                                        'field'    => 'slug',
                                        'terms'    => $tag_slugs,
                                        'operator' => 'IN',
                                    )),
                                ));
                            }
                        }
                        if (empty($portfolio)) {
                            $acf_portfolio = get_field('related-cases');
                            if (!empty($acf_portfolio) && is_array($acf_portfolio)) {
                                $portfolio = $acf_portfolio;
                            }
                        }
                        $portfolio_valid = array();
                        if (!empty($portfolio) && is_array($portfolio)) {
                            foreach ($portfolio as $port_item) {
                                $port_check = is_numeric($port_item) ? get_post($port_item) : $port_item;
                                if ($port_check && !is_wp_error($port_check)) {
                                    $portfolio_valid[] = $port_check;
                                }
                            }
                        }
                        $portfolio = $portfolio_valid;
                        ?>
                        <?php if (is_array($portfolio) && count($portfolio) > 0) : ?>
                        <li data-tab="portfolio" data-anim="zoom">
                            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <?php echo esc_html( lisun_theme_text( 'Installations' ) ); ?>
                        </li>
                        <?php endif; ?>
                        <?php $support = get_field('product-support'); if (!empty($support)) : ?>
                        <li data-tab="support" data-anim="swing">
                            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 18.86a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z"/><path d="M6 18.86a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z"/><path d="M18 13.86v-3a6 6 0 0 0-6-6 6 6 0 0 0-6 6v3"/><path d="M12 4.86v-2"/></svg>
                            Support
                        </li>
                        <?php endif; ?>
                        <?php
                        $technology = array();
                        if ($product_tags && !is_wp_error($product_tags)) {
                            $technology = get_posts(array(
                                'post_type'      => array('post', 'article', 'news', 'technology'),
                                'posts_per_page' => 10,
                                'post__not_in'   => array($post->ID),
                                'meta_key'       => 'views',
                                'orderby'        => 'meta_value_num',
                                'order'          => 'DESC',
                                'tax_query'      => array(array(
                                    'taxonomy' => 'post_tag',
                                    'field'    => 'slug',
                                    'terms'    => $tag_slugs,
                                    'operator' => 'IN',
                                )),
                            ));
                            if (empty($technology)) {
                                $technology = get_posts(array(
                                    'post_type'      => array('post', 'article', 'news', 'technology'),
                                    'posts_per_page' => 10,
                                    'orderby'        => 'date',
                                    'order'          => 'DESC',
                                    'post__not_in'   => array($post->ID),
                                    'tax_query'      => array(array(
                                        'taxonomy' => 'post_tag',
                                        'field'    => 'slug',
                                        'terms'    => $tag_slugs,
                                        'operator' => 'IN',
                                    )),
                                ));
                            }
                        }
                        if (empty($technology)) {
                            $acf_technology = get_field('related-articles');
                            if (!empty($acf_technology) && is_array($acf_technology)) {
                                $technology = $acf_technology;
                            }
                        }
                        $technology_valid = array();
                        if (!empty($technology) && is_array($technology)) {
                            foreach ($technology as $tech_item) {
                                $tech_check = is_numeric($tech_item) ? get_post($tech_item) : $tech_item;
                                if ($tech_check && !is_wp_error($tech_check)) {
                                    $technology_valid[] = $tech_check;
                                }
                            }
                        }
                        $technology = $technology_valid;
                        ?>
                        <?php if (is_array($technology) && count($technology) > 0) : ?>
                        <li data-tab="technology" data-anim="spin">
                            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2" ry="2"/><rect x="9" y="9" width="6" height="6"/><line x1="9" y1="1" x2="9" y2="4"/><line x1="15" y1="1" x2="15" y2="4"/><line x1="9" y1="20" x2="9" y2="23"/><line x1="15" y1="20" x2="15" y2="23"/><line x1="20" y1="9" x2="23" y2="9"/><line x1="20" y1="14" x2="23" y2="14"/><line x1="1" y1="9" x2="4" y2="9"/><line x1="1" y1="14" x2="4" y2="14"/></svg>
                            <?php echo esc_html( lisun_theme_text( 'Tech Articles' ) ); ?>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="tab_content_wrap">
                    <ul class="tab_content">
                        <?php $first_tab = true; ?>
                        <?php if (get_field('product-description')) : ?>
                            <li id="tab-specifications" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <?php 
                                $desc_content = get_field('product-description');
                                $desc_content = lisun_lazy_content($desc_content);
                                echo wp_kses_post($desc_content);
                            ?>
                                <?php the_tags( $single_product_is_zh ? '标签：' : 'Tags：', ' , ' , '' ); ?>
                            </li>
                        <?php endif; ?>

                        <?php if (get_field('product-video')) : ?>
                            <li id="tab-video" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <?php while (have_rows('product-video')) : the_row();
                                    $video = get_sub_field('product-video-item');
                                    $video_text = get_sub_field('product-video-text');
                                    $display_title = $video_text ? $video_text : get_the_title();
                                    $thumb_src = 'https://i.ytimg.com/vi/' . esc_attr($video) . '/sddefault.jpg';
                                    // 2026-11-16 12:01 CST: Chinese ACF values are Bilibili aid IDs; preserve the existing YouTube URLs for English only.
                                    if ( $single_product_is_zh ) {
                                        $video_url = 'https://www.bilibili.com/video/av' . rawurlencode( (string) $video );
                                        $embed_src = '//player.bilibili.com/player.html?aid=' . rawurlencode( (string) $video ) . '&page=1&autoplay=0';
                                    } else {
                                        $video_url = 'https://www.youtube.com/watch?v=' . rawurlencode( (string) $video );
                                        // iframe src 不带 autoplay，由用户在 iframe 内点击播放（真机兼容）
                                        $embed_src = 'https://www.youtube.com/embed/' . rawurlencode( (string) $video ) . '?rel=0&playsinline=1&enablejsapi=1';
                                    }
                                    ?>
                                    <div style="margin:0 0 20px 0;">
                                        <h2 style="margin:0 0 8px 0;font-size:var(--font-size-video-title);line-height:1.5;">
                                            <a href="<?php echo esc_url( $video_url ); ?>" target="_blank" rel="noopener">
                                                <?php echo esc_html($display_title); ?>
                                            </a>
                                        </h2>
                                        <!-- 直接渲染 iframe，无需 JS 点击替换，真机原生播放 -->
                                        <div style="position:relative;width:100%;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:4px;background:#000;">
                                            <iframe
                                                src="<?php echo esc_url($embed_src); ?>"
                                                style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;"
                                                <?php if ( $single_product_is_zh ) : // 2026-11-16 14:10 CST: Match the Chinese production Bilibili iframe so its unopened poster and touch playback stay identical. ?>
                                                scrolling="no"
                                                <?php else : ?>
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                <?php endif; ?>
                                                allowfullscreen
                                                loading="lazy"
                                                title="<?php echo esc_attr($display_title); ?>"
                                            ></iframe>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </li>
                        <?php endif; ?>

                        <?php if (get_field('product-download')) : ?>
                            <li id="tab-download" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <?php
                                /* Download category split update (2026-09-30): report files use Test Report Sample, not Brochure. */
                                $download_groups = array(
                                    'product_info'          => array( 'label' => $single_product_is_zh ? '产品资料' : 'Product Information', 'items' => array() ),
                                    'calibrate_certificate' => array( 'label' => $single_product_is_zh ? '校准证书' : 'Calibrate Certificate', 'items' => array() ),
                                    'standards'             => array( 'label' => lisun_theme_text( 'Standards' ), 'items' => array() ),
                                    'other'                 => array( 'label' => lisun_theme_text( 'Other Downloads' ), 'items' => array() ),
                                );
                                $classify_download = function ( $title, $pdf ) {
                                    $title = strtolower( wp_strip_all_tags( (string) $title . ' ' . (string) $pdf ) );
                                    if ( false !== strpos( $title, 'certificate' ) ) {
                                        return 'calibrate_certificate';
                                    }
                                    if ( false !== strpos( $title, 'free download' ) || false !== strpos( $title, 'standards' ) ) {
                                        return 'standards';
                                    }
                                    if ( false !== strpos( $title, 'report' ) ) {
                                        return 'product_info';
                                    }
                                    if ( false !== strpos( $title, '产品说明手册' ) || false !== strpos( $title, 'manual' ) || false !== strpos( $title, 'brochure' ) || false !== strpos( $title, 'yi-dong-tan-tou' ) ) {
                                        return 'product_info';
                                    }
                                    return 'other';
                                };
                                while ( have_rows( 'product-download' ) ) : the_row();
                                    $pdf = get_sub_field('product-download-item');
                                    $title = get_sub_field('product-download-title');
                                    $category = $classify_download( $title, $pdf );
                                    $download_groups[ $category ]['items'][] = array(
                                        'url'   => $pdf,
                                        'title' => $title,
                                    );
                                endwhile;
                                ?>
                                <style>
                                    #tab-download .download-category { display:block !important; width:100% !important; clear:both !important; margin:0 0 24px; box-sizing:border-box; }
                                    #tab-download .download-category:last-child { margin-bottom:0; }
                                    #tab-download .download-category-title { display:flex !important; align-items:center; gap:9px; width:100% !important; float:none !important; margin:0 0 6px; padding:9px 12px !important; border-left:3px solid #0088cc; border-bottom:1px solid #dce8f1; border-radius:4px 4px 0 0; background:linear-gradient(90deg,#f2f8fc 0%,#fff 76%); color:#21445f; font-size:15px; font-weight:600; line-height:1.4; box-sizing:border-box; }
                                    #tab-download .download-category-title:before { content:""; width:6px; height:6px; flex:0 0 6px; border-radius:50%; background:#0088cc; box-shadow:0 0 0 3px rgba(0,136,204,.12); }
                                    #tab-download .download-category-items { display:block !important; width:100% !important; clear:both !important; }
                                    #tab-download .download-category-items .product_details_right_pdf { position:relative; display:block !important; width:100% !important; max-width:none !important; float:none !important; clear:both !important; margin:0 !important; padding:10px 12px !important; border-bottom:1px solid #edf2f6; border-radius:4px; color:#007ac3; font-size:14px; line-height:1.45; box-sizing:border-box; transition:background-color .18s ease,color .18s ease; }
                                    #tab-download .download-category-items .product_details_right_pdf:last-child { border-bottom:0; }
                                    #tab-download .download-category-items .product_details_right_pdf:before { content:"\f019" !important; display:inline-block !important; position:static !important; width:auto !important; height:auto !important; margin:0 10px 0 0 !important; color:#0088cc !important; font-family:"FontAwesome" !important; font-size:14px !important; line-height:1 !important; transform:none !important; vertical-align:middle; }
                                    #tab-download .download-category-items .product_details_right_pdf:hover { background:#f3faff; color:#005f99; }
                                    @media (max-width:767px) {
                                        #tab-download .download-category-title { font-size:14px; }
                                        #tab-download .download-category-items .product_details_right_pdf { padding-top:9px !important; padding-bottom:9px !important; font-size:13px; }
                                    }
                                </style>
                                <?php foreach ( $download_groups as $group ) :
                                    if ( empty( $group['items'] ) ) {
                                        continue;
                                    }
                                ?>
                                    <section class="download-category">
                                        <h3 class="download-category-title"><?php echo esc_html( $group['label'] ); ?></h3>
                                        <div class="download-category-items">
                                            <?php foreach ( $group['items'] as $download ) : ?>
                                                <a href="<?php echo esc_url( $download['url'] ); ?>" class="fa product_details_right_pdf" target="_blank" rel="noopener"><?php echo esc_html( $download['title'] ); ?></a>
                                            <?php endforeach; ?>
                                        </div>
                                    </section>
                                <?php endforeach; ?>
                            </li>
                        <?php endif; ?>

                        <?php if (is_array($applications) && count($applications) > 0) : ?>
                            <li id="tab-applications" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <div class="related_cards related_applications">
                                <?php foreach ($applications as $app_post) :
                                    $app_id    = $app_post->ID;
                                    $app_title = get_the_title($app_id);
                                    $app_url   = get_permalink($app_id);
                                    $app_text  = get_post_meta($app_id, 'application-text', true);
                                    $app_desc  = $app_text ? lisun_truncate_text($app_text, 100) : lisun_truncate_text($app_post->post_content, 100);
                                    $app_img = '';
                                    $app_img_id = get_post_meta($app_id, 'application-image', true);
                                    if ($app_img_id) {
                                        $img_data = wp_get_attachment_image_src($app_img_id, 'thumbnail');
                                        if ($img_data) { $app_img = $img_data[0]; }
                                    }
                                    if (empty($app_img)) {
                                        $app_img = get_the_post_thumbnail_url($app_id, 'thumbnail');
                                    }
                                ?>
                                <article class="related_card related_card_with_image application_item">
                                    <div class="related_card_thumb">
                                        <?php if ($app_img) : ?>
                                            <a href="<?php echo esc_url($app_url); ?>">
                                                <img src="<?php echo esc_url($app_img); ?>" alt="<?php echo esc_attr($app_title); ?>"/>
                                            </a>
                                        <?php else : ?>
                                            <div class="related_card_no_image">No Image</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="related_card_body">
                                        <h3>
                                            <a href="<?php echo esc_url($app_url); ?>" class="app-title-link"><?php echo esc_html($app_title); ?></a>
                                        </h3>
                                        <?php if ($app_desc) : ?>
                                            <p><?php echo esc_html($app_desc); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </article>
                                <?php endforeach; ?>
                                </div>
                            </li>
                        <?php endif; ?>

                        <?php if (is_array($standards) && count($standards) > 0) : ?>
                            <li id="tab-standards" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <div class="related_cards related_standards">
                                <?php foreach ($standards as $std_post) :
                                    $std_post = is_numeric($std_post) ? get_post($std_post) : $std_post;
                                    if (!$std_post) continue;
                                    $std_id    = $std_post->ID;
                                    $std_title = get_the_title($std_id);
                                    $std_desc  = lisun_truncate_text($std_post->post_content, 200);
                                ?>
                                <article class="related_card standard_item">
                                    <h3>
                                        <a href="<?php echo esc_url(get_permalink($std_id)); ?>" class="std-title-link"><?php echo esc_html($std_title); ?></a>
                                    </h3>
                                    <?php if ($std_desc) : ?>
                                    <p><?php echo esc_html($std_desc); ?></p>
                                    <?php endif; ?>
                                </article>
                                <?php endforeach; ?>
                                </div>
                            </li>
                        <?php endif; ?>

                        <?php if (is_array($portfolio) && count($portfolio) > 0) : ?>
                            <li id="tab-portfolio" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <div class="related_cards related_installations">
                                <?php foreach ($portfolio as $case_post) :
                                    $case_post = is_numeric($case_post) ? get_post($case_post) : $case_post;
                                    if (!$case_post) continue;
                                    $case_id    = $case_post->ID;
                                    $case_title = get_the_title($case_id);
                                    $case_url   = get_permalink($case_id);
                                    $case_date  = get_the_date('d M, Y', $case_id);
                                    $case_img = '';
                                    $case_img_id = get_post_meta($case_id, 'cases-image', true);
                                    if ($case_img_id) {
                                        $img_data = wp_get_attachment_image_src($case_img_id, 'medium_large');
                                        if ($img_data) { $case_img = $img_data[0]; }
                                    }
                                    if (empty($case_img)) {
                                        $case_img = get_the_post_thumbnail_url($case_id, 'medium_large');
                                    }
                                ?>
                                <article class="related_card related_card_with_image installation_item">
                                    <div class="related_card_thumb">
                                        <?php if ($case_img) : ?>
                                            <a href="<?php echo esc_url($case_url); ?>">
                                                <img src="<?php echo esc_url($case_img); ?>" alt="<?php echo esc_attr($case_title); ?>"/>
                                            </a>
                                        <?php else : ?>
                                            <div class="related_card_no_image">No Image</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="related_card_body">
                                        <h3>
                                            <a href="<?php echo esc_url($case_url); ?>" class="portfolio-title-link"><?php echo esc_html($case_title); ?></a>
                                        </h3>
                                        <time datetime="<?php echo esc_attr(get_the_date('Y-m-d', $case_id)); ?>"><?php echo esc_html($case_date); ?></time>
                                        <?php $case_excerpt = lisun_truncate_text($case_post->post_content, 120); if ($case_excerpt) : ?>
                                        <p><?php echo esc_html($case_excerpt); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </article>
                                <?php endforeach; ?>
                                </div>
                            </li>
                        <?php endif; ?>

                        <?php
                        $support = get_field('product-support');
                        if (!empty($support) && !is_array($support)) : ?>
                            <li id="tab-support" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <?php echo wp_kses_post($support); ?>
                            </li>
                        <?php elseif (!empty($support) && is_array($support)) : ?>
                            <li id="tab-support" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <?php foreach ($support as $item) { echo esc_html($item) . '<br>'; } ?>
                            </li>
                        <?php endif; ?>

                        <?php if (is_array($technology) && count($technology) > 0) : ?>
                            <li id="tab-technology" class="rich_text<?php if ($first_tab) { echo ' active'; $first_tab = false; } ?>">
                                <div class="related_cards related_articles">
                                <?php foreach ($technology as $news_post) :
                                    $news_post = is_numeric($news_post) ? get_post($news_post) : $news_post;
                                    if (!$news_post) continue;
                                    $news_id    = $news_post->ID;
                                    $news_title = get_the_title($news_id);
                                    $news_url   = get_permalink($news_id);
                                    $news_date  = get_the_date('d M, Y', $news_id);
                                ?>
                                <article class="related_card article_item">
                                    <h3>
                                        <a href="<?php echo esc_url($news_url); ?>" class="tech-title-link"><?php echo esc_html($news_title); ?></a>
                                    </h3>
                                    <time datetime="<?php echo esc_attr(get_the_date('Y-m-d', $news_id)); ?>"><?php echo esc_html($news_date); ?></time>
                                    <?php $news_excerpt = lisun_truncate_text($news_post->post_content, 100); if ($news_excerpt) : ?>
                                    <p><?php echo esc_html($news_excerpt); ?></p>
                                    <?php endif; ?>
                                </article>
                                <?php endforeach; ?>
                                </div>
                            </li>
                        <?php endif; ?>
                    </ul>

                    <?php
                    $related_posts = get_field('product-related');
                    if (!empty($related_posts)) :
                        $default_related_img = '/wp-content/themes/lisun/img/default-230x230.jpg';
                    ?>
                        <div class="relate_info">
                            <h2><?php echo esc_html( lisun_theme_text( 'Related Products' ) ); ?></h2>
                            <div class="switch_wrap">
                                <?php
                                if (is_array($related_posts)) {
                                    foreach ($related_posts as $related_id) {
                                        if (!is_numeric($related_id)) {
                                            echo wp_kses_post($related_id);
                                            continue;
                                        }
                                        $related_id = (int) $related_id;
                                        if (!get_post($related_id)) continue;

                                        $related_img = '';
                                        if (have_rows('product-image', $related_id)) {
                                            while (have_rows('product-image', $related_id)) {
                                                the_row();
                                                $image = get_sub_field('product-image-item', $related_id);
                                                $is_video = false;
                                                if (!empty($image['url'])) {
                                                    $url_lower = strtolower($image['url']);
                                                    if (strpos($url_lower, 'youtube') !== false || strpos($url_lower, 'youtu.be') !== false) {
                                                        $is_video = true;
                                                    }
                                                }
                                                if ($is_video) continue;
                                                if (!empty($image['sizes']['medium_large'])) {
                                                    $related_img = $image['sizes']['medium_large'];
                                                    break;
                                                }
                                                if (!empty($image['sizes']['medium'])) {
                                                    $related_img = $image['sizes']['medium'];
                                                    break;
                                                }
                                                if (!empty($image['url'])) {
                                                    $related_img = $image['url'];
                                                    break;
                                                }
                                            }
                                        }
                                        if (empty($related_img)) {
                                            $acf_images = get_field('product-image', $related_id);
                                            if (!empty($acf_images[0]['product-image-item']['sizes']['medium_large'])) {
                                                $related_img = $acf_images[0]['product-image-item']['sizes']['medium_large'];
                                            }
                                        }
                                        if (empty($related_img)) {
                                            $related_img = get_the_post_thumbnail_url($related_id, 'medium_large');
                                        }
                                        if (empty($related_img)) {
                                            $related_img = $default_related_img;
                                        }
                                ?>
                                <div class="switch_item">
                                    <a href="<?php echo esc_url(get_permalink($related_id)); ?>">
                                        <img src="<?php echo esc_url($related_img); ?>" alt="<?php echo esc_attr(get_the_title($related_id)); ?>" />
                                    </a>
                                    <h3>
                                        <a href="<?php echo esc_url(get_permalink($related_id)); ?>">
                                            <?php echo esc_html(get_field('product-no', $related_id)); ?>
                                            <?php echo esc_html(get_the_title($related_id)); ?>
                                        </a>
                                    </h3>
                                </div>
                                <?php
                                    }
                                } else {
                                    echo wp_kses_post($related_posts);
                                }
                                ?>
                                <div class="switch_nav">
                                    <!-- 2026-10-13: Add accessible names without changing the existing carousel styling. -->
                                    <a href="javascript:void(0)" class="prev fa" role="button" aria-label="Previous related product"></a>
                                    <a href="javascript:void(0)" class="next fa" role="button" aria-label="Next related product"></a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div><div class="clearfix"></div>
        </div>
    </div>

    <script type="text/javascript" src="/wp-content/themes/lisun/js/products-s.js?20220213"></script>

<script src="/wp-content/themes/lisun/js/products-detail.js?20261028-cn-detail-form3"></script>

    <?php get_footer(); ?>
