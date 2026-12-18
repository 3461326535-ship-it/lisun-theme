<?php
/**
 * Template Name: Rank Math HTML Sitemap
 */
?>
<!doctype html>
<?php $sitemap_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<html lang="<?php echo esc_attr( $sitemap_is_zh ? 'zh-CN' : 'en' ); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="<?php echo esc_attr( $sitemap_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title><?php if(get_field('title')){echo esc_html(get_field('title'));}else{wp_title('');}echo " - ".get_bloginfo('name');?></title>
    <meta name="description" content="<?php echo esc_attr(get_field('description'));?>">
    <meta name="keywords" content="<?php echo esc_attr(get_field('keywords')); ?>">
    <link rel="stylesheet" href="<?php echo get_template_directory_uri() ?>/css/sidemap-page-new.css?20261022-theme-parity1" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php wp_head();?>
	
</head>

<body>
    <?php require_once "nav.php";?>

    <div class="out_wrap breadcrumb_info">
        <div class="content_wrap">
            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
            <h1><?php the_title(); ?></h1>
            <div class="clearfix"></div>
        </div>
    </div>

    <div class="out_wrap">
        <div class="content_wrap sitdemap_wrap">
            
            <div class="whole_wrap">
              

	<?php echo do_shortcode("[rank_math_html_sitemap]"); ?>
            </div>
            <div class="clearfix"></div>
        </div>
    </div>

  

    <?php get_footer();?>
