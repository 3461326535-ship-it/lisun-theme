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
        if ($title) echo esc_html( $title . ' - ' . get_bloginfo( 'name' ) );
        else wp_title('');
        //echo " - " . get_bloginfo('name'); ?></title>
	<?php 
	$desc=get_field('description', 'term_' . $term->term_id);
	$keyw=get_field('keywords', 'term_' . $term->term_id);
	?>
    <meta name="description" content="<?php if($desc){ echo esc_attr($desc); }else{ single_tag_title();} ?>">
    <meta name="keywords" content="<?php echo esc_attr( $keyw ? $keyw : single_tag_title( '', false ) ); ?>">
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
// 2026-11-24 14:50 CST: 与主查询共用同一份 post_type / 每页数（定义在 functions.php）。
// 主查询负责判定 page/N 是 200 还是 404，渲染查询负责实际列表；两处每页数不一致时，
// 后台 posts_per_page=9、模板固定 12 会让 23 篇文章的主查询算出 3 页、模板只渲染 2 页，
// page/3 就成了 200 + "No posts found" 的空页。function_exists 兜底防止两文件部署不同步时白屏。
$post_types = function_exists('lisun_tag_post_types')
	? lisun_tag_post_types()
	: array('news', 'products', 'applications', 'standards', 'cases');
$per_page = function_exists('lisun_tag_posts_per_page') ? lisun_tag_posts_per_page() : 12;
$tag_query = new WP_Query(array(
	'post_type'      => $post_types,
	'post_status'    => 'publish',
	'posts_per_page' => $per_page,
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
	// 2026-11-24 14:50 CST: $active_type 在本模板里从未定义过，条件恒为 false，
	// news 文章永远不会走 ACF 的 news-text 摘要分支（PHP 8 下还会报 undefined variable）。
	// 改为按当前文章类型判断。
	$excerpt = ( 'news' === get_post_type() ) ? get_field( 'news-text', get_the_ID() ) : get_the_excerpt();
	if ( ! $excerpt ) {
		$excerpt = get_the_excerpt();
	}
	// 2026-11-24 14:52 CST: news 的 post_content / post_excerpt 普遍为空，正文只存在
	// news-text 字段里；个别条目的该字段只有图片或链接，去掉标签后仍是空串，列表里会留
	// 一条空白摘要。为空时退回标题。截断改用 mb_strcut，原来的 substr 按字节切会切在
	// 汉字中间，尾部出现半个乱码字符。
	$excerpt = trim( wp_strip_all_tags( (string) $excerpt ) );
	if ( '' === $excerpt ) {
		$excerpt = get_the_title();
	}
	$excerpt = function_exists( 'mb_strcut' )
		? mb_strcut( $excerpt, 0, 400, 'UTF-8' )
		: substr( $excerpt, 0, 400 );
	$excerpt = $excerpt . '...';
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
