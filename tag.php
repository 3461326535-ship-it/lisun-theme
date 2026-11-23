<!doctype html>
<?php $tag_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<html lang="<?php echo esc_attr( $tag_is_zh ? 'zh-CN' : 'en' ); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="<?php echo esc_attr( $tag_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title><?php $term = get_queried_object();
		
        $title = get_field('title', 'term_' . $term->term_id);
        if ($title) echo esc_html($title);
        else wp_title('');
        //echo " - " . get_bloginfo('name'); ?></title>
	<?php 
	$desc=get_field('description', 'term_' . $term->term_id);
	$keyw=get_field('keywords', 'term_' . $term->term_id);
	?>
    <meta name="description" content="<?php if($desc){ echo esc_attr($desc); }else{ single_tag_title();} ?>">
<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'news.css', '20261022-theme-parity1' ) ); ?>" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php wp_head(); ?>
</head>
<body>
    <?php require_once("nav.php"); ?>
<div class="out_wrap breadcrumb_info">
        <div class="content_wrap">
            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
            <h1><?php single_tag_title(); ?></h1>
            <div class="clearfix"></div>
        </div>
    </div>	
	<div class="out_wrap news_info">
        <div class="content_wrap">
          
<?php
$paged = max(1, get_query_var('paged'));
$post_types = array('news', 'products', 'applications', 'standards', 'cases');
$tag_query = new WP_Query(array(
	'post_type'      => $post_types,
	'post_status'    => 'publish',
	'posts_per_page' => 12,
	'paged'          => $paged,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'tax_query'      => array(array(
		'taxonomy' => 'post_tag',
		'field'    => 'term_id',
		'terms'    => $term->term_id,
	)),
));

if ($tag_query->have_posts()) : while ($tag_query->have_posts()) : $tag_query->the_post();
	$img = function_exists('lisun_render_related_image')
		? lisun_render_related_image(get_the_ID())
		: '/wp-content/themes/lisun/img/default-450x300.png';

	// 摘要
	$excerpt = ('news' === $active_type) ? get_field('news-text', get_the_ID()) : get_the_excerpt();
	$excerpt = substr(strip_tags((string) $excerpt), 0, 400) . '...';
?>
    <div class="list">
        <a class="list_img" href="<?php the_permalink(); ?>" title="<?php echo esc_attr(get_the_title()); ?>">
            <img alt="<?php echo esc_attr(get_the_title()); ?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url($img); ?>" />
            <i class="light"></i>
        </a>
        <div class="detail">
            <span class="time fa"><?php the_time(' d '); ?><?php echo date('M, ', get_the_time('U ')); ?><?php echo get_the_time('Y'); ?></span>
            <span class="bar_char fa"><?php echo ' ' . getPostViews(get_the_ID()); ?></span>
            <!-- 2026-11-23 10:30 CST: Align tag archive item titles with production and other archives. -->
            <h3><a href="<?php the_permalink(); ?>" title="<?php echo esc_attr(get_the_title()); ?>"><?php echo esc_html(get_the_title()); ?></a></h3>
            <p><?php echo esc_html($excerpt); ?></p>
        </div>
        <a class="read_more" href="<?php the_permalink(); ?>" title="<?php echo esc_attr(get_the_title()); ?>"><?php echo esc_html( lisun_theme_text( 'Read More' ) ); ?></a>
        <div class="clear"></div>
    </div>
<?php endwhile; wp_reset_postdata(); else : ?>
    <p><?php esc_html_e('No posts found.', 'lisun'); ?></p>
<?php endif; ?>
			<?php lisun_archive_pagination($tag_query); ?>
            <div class="clearfix"></div>
        </div>
    </div>

<?php get_footer(); ?>
