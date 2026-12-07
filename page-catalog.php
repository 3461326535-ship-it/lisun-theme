<?php
/**
 * Template Name: Catalog
 */
?>
<!doctype html>
<?php $catalog_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<html lang="<?php echo esc_attr( $catalog_is_zh ? 'zh-CN' : 'en' ); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="<?php echo esc_attr( $catalog_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title><?php if(get_field('title')){echo esc_html(get_field('title'));}else{wp_title('');}echo " - " . get_bloginfo('name');?></title>
    <meta name="description" content="<?php echo esc_attr(get_field('description'));?>">
    <meta name="keywords" content="<?php echo esc_attr(get_field('keywords')); ?>">
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'base.css', '20261023-base-font1' ) ); ?>" type="text/css" media="all" />
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'catalog.css', '20261023-catalog-footer3' ) ); ?>" type="text/css" media="all" />
    <?php $lisun_catalog_captcha_css = get_theme_file_path( 'css/' . ( 'zh' === lisun_theme_language() ? '' : 'en-' ) . 'catalog-captcha-row.css' ); ?>
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'catalog-captcha-row.css', file_exists( $lisun_catalog_captcha_css ) ? filemtime( $lisun_catalog_captcha_css ) : '20261207' ) ); ?>" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php echo wp_head();?>
</head>

<body>
    <?php require_once("nav.php");?>

    <div class="out_wrap breadcrumb_info">
        <div class="content_wrap">
            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
            <h1><?php echo esc_html( lisun_theme_text( 'E-catalog' ) ); ?></h1>
            <div class="clearfix"></div>
        </div>
    </div>

    <div class="out_wrap left_right_wrap catalog_info">
        <div class="content_wrap">
            <div class="right_wrap">
                <div class="rich_text">
                    <?php echo wp_kses_post(get_field('e-catalog-text')); ?>
                </div>
                <h4><?php echo esc_html( lisun_theme_text( 'Click the PDF icon to view the catalog' ) ); ?></h4>
                <?php if( have_rows('e_catalog_add_pdf') ): ?>
                <ul class="slides">
                    <?php while( have_rows('e_catalog_add_pdf') ): the_row(); 
                        $file = get_sub_field('pdf_file');
                        $name = get_sub_field('pdf_name');
                        ?>
                    <li class="slide">
                        <?php if( $file ): ?>
                        <a class="catalog_pdf fa" href="<?php echo esc_url($file); ?>">
                            <?php endif; ?>
                            <?php echo esc_html($name); ?>
                            <?php if( $file ): ?>
                        </a>
                        <?php endif; ?>
                    </li>
                    <?php endwhile; ?>
                </ul>
                <?php endif;?>
                <h4 class="catalog_email">
                    <?php echo esc_html( lisun_theme_text( 'Welcome to ask for the hard copy catalog from our sales dept via' ) ); ?>
                    <a href="mailto:sales@lisungroup.com">Sales@Lisungroup.com</a>
                </h4>
                <div class="sharethis-inline-share-buttons" style="text-align:right;z-index:-1;padding: 0 0 10px 0;"></div> 
                <?php require_once("message.php");?>
            </div>

            <div class="left_wrap sidebar">
                <?php $posts=get_field('related-applications');?>
                <?php if($posts):?>
                <h2><?php echo esc_html( lisun_theme_text( 'Related Applications' ) ); ?></h2>
                <?php foreach($posts as $id):$image=get_field('application-image',$id);if(empty($image))$image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>
                <div class="list">
                    <a href="<?php echo get_the_permalink($id);?>">
                        <img alt="<?php echo get_the_title($id);?>" 
                            src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" 
                            data-src="<?php echo esc_url($image['sizes']['thumbnail']);?>" />
                    </a>
                    <h3>
                        <a href="<?php echo get_the_permalink($id);?>">
                            <?php echo get_the_title($id);?>
                        </a>
                    </h3>
                </div>
                <?php endforeach;?>
                <?php endif;?>

                <?php $posts=get_field('related-standards');?>
                <?php if($posts):?>
                <h2><?php echo esc_html( lisun_theme_text( 'Related Standards' ) ); ?></h2>
                <?php foreach($posts as $id):$image=get_field('standards-image',$id);if(empty($image))$image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>
                <div class="list">
                    <a href="<?php echo get_the_permalink($id);?>">
                        <img alt="<?php the_title();?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" 
                            data-src="<?php echo esc_url($image['sizes']['thumbnail']);?>" />
                    </a>
                    <h3>
                        <a href="<?php echo get_the_permalink($id);?>">
                            <?php echo get_the_title($id);?>
                        </a>
                    </h3>
                </div>
                <?php endforeach;?>
                <?php endif;?>

                <?php $posts=get_field('related-cases');?>
                <?php if($posts):?>
                <h2><?php echo esc_html( lisun_theme_text( 'Related Case' ) ); ?></h2>
                <?php foreach($posts as $id):?>
                <div class="list title">
                    <h3>
                        <a href="<?php echo get_the_permalink($id);?>">
                            <?php echo get_the_title($id);?>
                        </a>
                    </h3>
                </div>
                <?php endforeach;?>
                <?php endif;?>

                <?php $posts=get_field('related-articles');?>
                <?php if($posts):?>
                <h2><?php echo esc_html( lisun_theme_text( 'Related Articles' ) ); ?></h2>
                <?php foreach($posts as $id):?>
                <div class="list title">
                    <h3>
                        <a href="<?php echo get_the_permalink($id);?>">
                            <?php echo get_the_title($id);?>
                        </a>
                    </h3>
                </div>
                <?php endforeach;?>
                <?php endif;?>
            </div>
            <div class="clearfix"></div>
        </div>
    </div>

    <script defer src="/wp-content/themes/lisun/js/catalog-captcha-row.js?<?php echo esc_attr( filemtime( get_theme_file_path( 'js/catalog-captcha-row.js' ) ) ); ?>"></script>
    <?php get_footer();?>
