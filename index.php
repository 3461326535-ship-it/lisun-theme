<!doctype html>

<?php $home_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<?php $home_subheading_tag = $home_is_zh ? 'h2' : 'h3'; ?>
<?php $home_trim_zh = static function ( $text, $bytes ) { $chars = preg_split( '//u', (string) $text, -1, PREG_SPLIT_NO_EMPTY ); $result = ''; $used = 0; foreach ( $chars as $char ) { $char_bytes = strlen( $char ); if ( $used + $char_bytes > $bytes ) { break; } $result .= $char; $used += $char_bytes; } return $result . '...'; }; ?>
<html lang="<?php echo esc_attr( $home_is_zh ? 'zh-CN' : 'en' ); ?>">



<head>

    <meta charset="utf-8">

	<meta name="viewport" content="<?php echo esc_attr( $home_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">

    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">

    <title><?php if ( $home_is_zh ) : ?><?php $home_title = get_field('title', 425); echo esc_html($home_title ? $home_title : get_bloginfo('name')); ?>-<?php echo esc_html(get_bloginfo('name')); ?><?php else : ?><?php echo esc_html( get_field( 'title', 425 ) ); ?> - <?php echo esc_html( get_bloginfo( 'name' ) ); ?><?php endif; ?></title>

    <meta name="description" content="<?php echo esc_attr(get_field('description',425));?>">

    <meta name="keywords" content="<?php $home_keywords = get_field( 'keywords', 425 ); echo esc_attr( $home_keywords ? $home_keywords : ( $home_is_zh ? '分布光度计, 积分球, 雷击浪涌发生器, 光谱辐射度计, LED测试仪器, 传导辐射测试系统, 静电发生器, 环境试验设备, 防水测试仪, 防尘试验箱, 高低温湿热交变箱, 安规测试仪, 开关插座测试仪, 交直流电源' : '' ) ); ?>">

    <?php
    // 2026-10-13: Preload the first homepage banner so it can become the LCP resource immediately.
    $home_banner_rows = get_field('home-banner');
    $home_first_banner = (is_array($home_banner_rows) && !empty($home_banner_rows[0]) && is_array($home_banner_rows[0]))
        ? $home_banner_rows[0]
        : array();
    $home_first_image = $home_first_banner['home-banner-item'] ?? array();
    $home_first_banner_url = is_array($home_first_image)
        ? ($home_first_image['url'] ?? '')
        : (is_string($home_first_image) ? $home_first_image : '');
    $home_first_banner_srcset = '';
    if (is_array($home_first_image) && !empty($home_first_image['ID'])) {
        $home_first_banner_srcset = wp_get_attachment_image_srcset((int) $home_first_image['ID'], 'full') ?: '';
    }
    ?>
    <?php if ($home_first_banner_url): ?>
    <link rel="preload" as="image" href="<?php echo esc_url($home_first_banner_url); ?>" fetchpriority="high"<?php if ($home_first_banner_srcset): ?> imagesrcset="<?php echo esc_attr($home_first_banner_srcset); ?>" imagesizes="100vw"<?php endif; ?>>
    <?php endif; ?>

    <!-- 2026-11-11 11:55 CST: Bust English homepage CSS after restoring the production two-column tablet grid; Chinese key is unchanged. -->
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'index.css', $home_is_zh ? '20261023-home-parity1' : '20261111-en-home-product-grid2' ) ); ?>" type="text/css" media="all" />

    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>

	<style>
.m-show{display:none;}
.p-show{display:block;}
img.p-show { width:100%}
@media screen and (max-width: 965px) {
    .p-show{display:none;}
    .m-show{display:block;}

    img.m-show { width:100%}
    
.nav_info .content_wrap .navigation {

    height: 390px;

}

}

</style>
<?php echo wp_head();?>
</head>



<body>

    <?php require_once("nav.php");?>

    <div class="out_wrap home_title_info">
        <div class="content_wrap">
            <h1 class="screen-reader-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?> - Lighting & Electrical Test Instrument Manufacturer</h1>
        </div>
    </div>



    <?php if(have_rows('home-banner')):$lisun_first_banner=true;?>

    <!-- 2026-10-12: Reserve the first banner slot and lazy-load later slides to prevent CLS. -->
    <div class="out_wrap banner_info switch_wrap<?php echo $home_is_zh ? '' : ' heightauto'; ?>">

        <?php while(have_rows('home-banner')):the_row();$image=get_sub_field('home-banner-item');$mimage=get_sub_field('home-mbanner-item');
        $home_banner_url = is_array($image)
            ? ($image['url'] ?? '/wp-content/themes/lisun/img/default-450x300.png')
            : (is_string($image) ? $image : '/wp-content/themes/lisun/img/default-450x300.png');
        $home_mobile_banner_url = is_array($mimage)
            ? ($mimage['url'] ?? $home_banner_url)
            : ($mimage ?: $home_banner_url);
        ?>

        <?php if($lisun_first_banner):$lisun_first_banner=false;?>

        <div class="switch_item active">
            <img class="p-show" src="<?php echo esc_url($home_banner_url); ?>"<?php if ($home_first_banner_srcset): ?> srcset="<?php echo esc_attr($home_first_banner_srcset); ?>" sizes="100vw"<?php endif; ?> alt="LISUN Lighting and Electrical Test Instruments" loading="eager" fetchpriority="high" decoding="async" />
            <img class="m-show" src="<?php echo esc_url($home_mobile_banner_url); ?>" alt="LISUN Lighting and Electrical Test Instruments" loading="eager" fetchpriority="high" decoding="async" />
        </div>

        <?php else:?>

        <div class="switch_item">
            <img class="p-show" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url($home_banner_url);?>" loading="lazy" decoding="async" alt="LISUN Lighting and Electrical Test Instruments" />
            <img class="m-show" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url($home_mobile_banner_url);?>" loading="lazy" decoding="async" alt="LISUN Lighting and Electrical Test Instruments" />
        </div>

        <?php endif;?>

        <?php endwhile;?>

        <div class="switch_nav">

            <a class="prev fa" href="javascript:;" role="button" aria-label="Previous banner"></a>

            <a class="next fa" href="javascript:;" role="button" aria-label="Next banner"></a>

        </div>

        <div class="clearfix"></div>

    </div>

    <?php endif;?>



    <?php $posts=get_field('home-product');?>

    <?php if($posts):?>

    <div class="out_wrap product_info">

        <div class="content_wrap">
            <h2<?php echo $home_is_zh ? '' : ' class="h1"'; ?>><img src="/wp-content/themes/lisun/img/hot.png" alt="<?php echo esc_attr( lisun_theme_text( 'Hot Products' ) ); ?>" /><?php echo esc_html( lisun_theme_text( 'Hot Products' ) ); ?></h2>

            <?php foreach($posts as $id):$images=get_field('product-image',$id);$image=$images[0]['product-image-item'] ?? array();if(empty($image))$image['url']='/wp-content/themes/lisun/img/default-300x300.jpg';$product_img_src=$image['sizes']['medium'] ?? $image['url'];?>

            <div class="list">

                <a href="<?php echo esc_url(get_permalink($id));?>" title="<?php echo esc_attr(get_the_title($id));?>">

                    <!-- 2026-10-13: Keep the real lazy image URL in src so PageSpeed and no-input browsers do not display a 1x1 blank placeholder. -->
                    <img src="<?php echo esc_url($product_img_src);?>" width="400" height="400" style="height:auto"

                        data-src="<?php echo esc_url($product_img_src);?>" loading="lazy" decoding="async" alt="<?php echo esc_attr(get_the_title($id));?>" />

                    <i class="light"></i>

                </a>

                <h3>

                    <a href="<?php echo esc_url(get_permalink($id));?>" title="<?php echo esc_attr(get_the_title($id));?>">

                        <?php echo esc_html(get_the_title($id))?>

                    </a>

                </h3>

            </div>

            <?php endforeach;?>

            <div class="clearfix"></div>

        </div>

    </div>

    <?php endif;?>



    <div class="out_wrap application_info">

        <div class="content_wrap">

      <?php
$application = get_field('home-application');
?>

<div class="left_wrap">
    <h2>
        <img class="img_wrap" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="/wp-content/themes/lisun/img/application.png" alt="<?php echo esc_attr( lisun_theme_text( 'Applications' ) ); ?>" />
        <?php echo esc_html( lisun_theme_text( 'Applications' ) ); ?>
    </h2>

    <?php
    $application_images = get_field('home-application-image');
    if ($application_images) {
        foreach ($application_images as $image_item) {
            $image = $image_item['home-application-image'];
            $link = $image_item['home-application-image-link'];
            $title = $image_item['home-application-image-title'];
            $application_image_url = is_array($image)
                ? ($image['sizes']['medium'] ?? $image['url'] ?? '/wp-content/themes/lisun/img/default-180x110.jpg')
                : (is_string($image) ? $image : '/wp-content/themes/lisun/img/default-180x110.jpg');
            $application_image_srcset = (is_array($image) && !empty($image['ID']))
                ? (wp_get_attachment_image_srcset((int) $image['ID'], 'medium') ?: '')
                : '';
    ?>
        <div class="list"><!-- Start of list div -->
            <a href="<?php echo esc_url($link); ?>">
                <img src="<?php echo esc_url($application_image_url); ?>"<?php if ($application_image_srcset): ?> srcset="<?php echo esc_attr($application_image_srcset); ?>" sizes="(max-width: 1000px) 30vw, 180px"<?php endif; ?> loading="lazy" decoding="async" alt="<?php echo esc_attr($title); ?>" />
            </a>
            <h3> <a class="fa" href="<?php echo esc_url($link); ?>"><?php echo esc_html($title); ?></a> </h3>
        </div><!-- End of list div -->
    <?php
        }
    }
    ?>

    <p><?php echo wp_kses_post(get_field('home-application-t')); ?></p>
    <a class="more" href="/applications/"><?php echo esc_html( lisun_theme_text( 'View more' ) ); ?></a>
</div>



            <?php $standards=get_field('home-standards');?>

            <?php if($standards):?>

            <div class="right_wrap">

                <h2><img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                        data-src="/wp-content/themes/lisun/img/standard.png" alt="<?php echo esc_attr( lisun_theme_text( 'Standards' ) ); ?>" /><?php echo esc_html( lisun_theme_text( 'Standards' ) ); ?></h2>

                <?php if(have_rows('home-standards-image',425)):?>

                <div class="list">

                    <?php while(have_rows('home-standards-image',425)):the_row();$image=get_sub_field('home-standards-image');$link=get_sub_field('home-standards-image-link');?>

                    <a href="<?php echo esc_url($link);?>">

                        <img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                            data-src="<?php echo esc_url($image['sizes']['thumbnail'] ?? '/wp-content/themes/lisun/img/default-100x100.jpg');?>" loading="lazy" decoding="async" alt="LISUN Test Standards" /></a>

                    <?php endwhile;?>

                </div>

                <?php endif;?>

                <p><?php echo wp_kses_post($standards['home-standards-text'] ?? '');?></p>

                <a class="more" href="/standards/"><?php echo esc_html( lisun_theme_text( 'View more' ) ); ?></a>

            </div>

            <?php endif;?>



            <div class="clearfix"></div>

        </div>

    </div>



    <div class="out_wrap about_info">

        <div class="content_wrap">

            <?php $about=get_field('home-about');?>

            <?php if($about):?>

            <div class="left_wrap">

                <h2><img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                        data-src="/wp-content/themes/lisun/img/about.png" /><?php echo esc_html( lisun_theme_text( 'About Us' ) ); ?></h2>

                <?php if ( $home_is_zh ) : ?>
                <div class="vedio">
                    <iframe src="//player.bilibili.com/player.html?aid=<?php echo esc_attr($about['home-about-video'] ?? '');?>&amp;page=1&amp;autoplay=0" scrolling="no" border="0" frameborder="no" framespacing="0" allowfullscreen="true" autoplay="false" preload="none"></iframe>
                </div>
                <?php else : ?>
                <div class="vedio" data-href="https://www.youtube-nocookie.com/embed/<?php echo esc_attr($about['home-about-video'] ?? '');?>?autoplay=1">
                    <i class="vedio_play fa"></i>
                    <img alt="LISUN Group Company Video" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="/wp-content/themes/lisun/img/vedio.jpg" loading="lazy" decoding="async" />
                </div>
                <?php endif; ?>

                <?php echo wp_kses_post($about['home-about-text'] ?? '');?>

            </div>

            <?php endif;?>



            <?php $ids=get_field('home_news',false,false);$posts_array=get_posts(array('posts_per_page'=>8,'post_type'=>'news','post__in'=>$ids,'post_status'=>'publish'));//,'orderby'=>'post__in',?>

            <?php if($posts_array):$i=1;?>

            <div class="right_wrap">

                <<?php echo $home_subheading_tag; ?>><img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                        data-src="/wp-content/themes/lisun/img/news.png" alt="<?php echo esc_attr( lisun_theme_text( 'Latest News' ) ); ?>" /><?php echo esc_html( lisun_theme_text( 'Latest News' ) ); ?></<?php echo $home_subheading_tag; ?>>

                <div class="switch_wrap">

                    <div class="switch_item">

                        <?php foreach($posts_array as $post):$image=get_field('news-image',$post->ID);if(empty($image))$image['sizes']['medium']='/wp-content/themes/lisun/img/default-180x110.jpg';if(count($posts_array)> 3 &&($i % 5==0))echo '<div class="clearfix"></div></div><div class="switch_item">';$i++;?>

                        <div class="list">

                            <a class="left_img" href="<?php the_permalink();?>" title="<?php echo esc_attr(get_the_title());?>">

                                <img alt="<?php echo esc_attr(get_the_title());?>"

                                    src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                                    data-src="<?php echo esc_url($image['sizes']['medium']);?>" loading="lazy" decoding="async" />

                            </a>

                            <div class="right_detail">

                                <?php if ( $home_is_zh ) : ?>
                                <span class="time fa"> <?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?> <span class="bar_char fa" style="float: none; margin-left: 10px;"> <?php echo getPostViews( get_the_ID() ); ?> 次</span></span>
                                <?php else : ?>
                                <span class="time fa"><?php the_time(' d ');?><?php echo date('M, ',get_the_time('U '));?><?php the_time('Y ');?></span>
                                <span class="bar_char fa"><?php echo ' '.getPostViews(get_the_ID());?> Views</span>
                                <?php endif; ?>

                                <h3>

                                    <a href="<?php the_permalink();?>" title="<?php echo esc_attr(get_the_title());?>">

                                        <?php echo esc_html( $home_is_zh ? $home_trim_zh( get_the_title(), 48 ) : substr( get_the_title(), 0, 48 ) . '...' );?>

                                    </a>

                                </h3>

                                <?php $home_news_text = strip_tags( (string) get_field( 'news-text', $post->ID ) ); if ( $home_is_zh && '' === trim( $home_news_text ) ) { $home_news_text = get_the_excerpt( $post ); } ?>
                                <p><?php echo esc_html( $home_is_zh ? $home_trim_zh( $home_news_text, 120 ) : substr( $home_news_text, 0, 120 ) . '...' );?></p>

                            </div>

                        </div>

                        <?php endforeach;?>

                        <div class="clearfix"></div>

                    </div>

                    <div class="switch_nav">

                        <a href="javascript:;" class="next fa" role="button" aria-label="Next news"></a>

                        <a href="javascript:;" class="prev fa" role="button" aria-label="Previous news"></a>

                        <div class="clearfix"></div>

                    </div>

                </div>

            </div>

            <?php endif;?>

            <div class="clearfix"></div>

        </div>

    </div>



    <?php wp_reset_postdata();$images=get_field('home-customers');?>

    <?php if($images):?>

    <div class="out_wrap customer_info">

        <div class="content_wrap">

            <<?php echo $home_subheading_tag; ?>><img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                        data-src="/wp-content/themes/lisun/img/customer.png" alt="<?php echo esc_attr( lisun_theme_text( 'Our Customers' ) ); ?>" /><?php echo esc_html( lisun_theme_text( 'Our Customers' ) ); ?></<?php echo $home_subheading_tag; ?>>

            <div class="switch_wrap">

                <?php foreach($images as $image):?>

                <div class="switch_item">

                    <img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                        data-src="<?php echo esc_url($image['sizes']['medium'] ?? '/wp-content/themes/lisun/img/default-180x110.jpg');?>" loading="lazy" decoding="async" alt="LISUN Customers" />

                </div>

                <?php endforeach;?>

                <div class="switch_nav">

                    <a href="javascript:;" class="prev fa" role="button" aria-label="Previous customer"></a>

                    <a href="javascript:;" class="next fa" role="button" aria-label="Next customer"></a>

                </div>

            </div>

            <div class="clearfix"></div>

        </div>

    </div>

    <?php endif;?>



    <script src="/wp-content/themes/lisun/js/index.js?20261024-hero-nav-pause3"></script>



    <?php require_once("footer.php");?>
