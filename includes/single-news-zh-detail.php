<?php
/**
 * 2026-11-16 17:49 CST: Reconstructed Chinese news detail layout from the
 * surviving 2026-10-30 stylesheet/script and the verified pre-sync DOM.
 * This file is loaded only by the Chinese branch in single-news.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$news_id      = get_the_ID();
// 2026-11-17 15:35 CST: News links only to the canonical related types, labels and order; never list news itself.
$news_targets = array(
	'products'     => '相关产品',
	'applications' => '行业应用',
	'standards'    => '相关标准',
	'cases'        => '成功案例',
);
$news_fields  = function_exists( 'get_field_objects' ) ? (array) get_field_objects( $news_id ) : array();
$news_tabs    = array();

foreach ( $news_targets as $news_target => $news_label ) {
	$manual_ids = array();
	foreach ( $news_fields as $news_field ) {
		$field_name  = isset( $news_field['name'] ) ? $news_field['name'] : '';
		$field_label = isset( $news_field['label'] ) ? $news_field['label'] : '';
		if ( $news_target !== lisun_infer_related_post_type( $field_name . ' ' . $field_label ) ) {
			continue;
		}
		$manual_ids = array_merge( $manual_ids, lisun_normalize_related_ids( $news_field['value'] ) );
	}

	$related_ids = array_values(
		array_unique(
			array_merge( $manual_ids, lisun_get_same_tag_related_ids( $news_target ) )
		)
	);
	if ( $related_ids ) {
		$news_tabs[] = array(
			'name'  => 'related-' . $news_target,
			'label' => $news_label,
			'value' => $related_ids,
		);
	}
}

if ( ! isset( $_COOKIE[ 'views' . $news_id . COOKIEHASH ] ) || '1' !== $_COOKIE[ 'views' . $news_id . COOKIEHASH ] ) {
	setPostViews( $news_id );
	setcookie( 'views' . $news_id . COOKIEHASH, '1', time() + 99999999, COOKIEPATH, COOKIE_DOMAIN );
}
?>
<!doctype html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
	<meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
	<link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
	<title><?php if ( get_field( 'title' ) ) { the_field( 'title' ); } else { wp_title( '' ); } ?> - <?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<meta name="description" content="<?php echo esc_attr( get_field( 'description' ) ); ?>">
	<meta name="keywords" content="<?php echo esc_attr( get_field( 'keywords' ) ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'news-s.css', '20261116-zh-news-detail-restore1' ) ); ?>" media="all">
	<script src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php lisun_detail_assets(); ?>
	<?php wp_head(); ?>
	<link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/news-detail-tabs.css' ) ); ?>?20261126-detail-h1-unify1" media="all">
	<script src="<?php echo esc_url( get_theme_file_uri( 'js/news-detail-tabs.js' ) ); ?>?20261116-zh-news-detail-restore1" defer></script>
</head>
<body>
	<?php require get_template_directory() . '/nav.php'; ?>

	<div class="out_wrap breadcrumb_info">
		<div class="content_wrap">
			<a class="fa" href="/">首页</a>
			<a class="fa" href="/news/">新闻动态</a>
			<span><?php the_title(); ?></span>
			<div class="clearfix"></div>
		</div>
	</div>

	<div class="out_wrap left_right_wrap news_info">
		<div class="content_wrap">
			<?php
			lisun_detail_sidebar(
				array(
					'wrapper_class'     => 'left_col_sticky left_wrap sidebar',
					'product_inner_wrap' => true,
					'image_field'    => 'news-image',
					'fallback_image' => '/wp-content/themes/lisun/img/default-450x300.png',
					'form_style'     => 'product',
					'form_title'     => '留言询盘',
				)
			);
			?>

			<div class="right_col_scroll right_wrap detail_tabs news_detail_tabs">
				<div class="news_title_info">
					<div class="news_meta">
						<span class="time fa"><?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?></span>
						<span class="bar_char fa"><?php echo esc_html( getPostViews( $news_id ) ); ?> 次</span>
					</div>
					<h1><?php the_title(); ?></h1>
				</div>

				<div class="right_header_sticky">
					<ul class="tab_nav">
						<li class="active"><a href="javascript:void(0)" data-tab="tab-content"><?php echo lisun_render_tab_icon( 'article' ); ?>文章详情</a></li><?php // 2026-11-17 15:35 CST: Canonical Chinese Tech Article self-tab label. ?>
						<?php foreach ( $news_tabs as $news_tab ) : ?>
							<?php $news_related_type = lisun_infer_related_post_type( $news_tab['name'] ); ?>
							<li><a href="javascript:void(0)" data-tab="tab-<?php echo esc_attr( sanitize_title( $news_tab['name'] ) ); ?>"><?php echo lisun_render_tab_icon( $news_related_type ); ?><?php echo esc_html( $news_tab['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="tab_panels">
					<div class="tab_panel active" id="tab-content">
						<div class="rich_text">
							<?php echo apply_filters( 'the_content', lisun_lazy_content( get_field( 'news-text', $news_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<div class="detail_tags"><?php the_tags( '标签：', ' , ', '' ); ?></div>
						</div>
					</div>
					<?php foreach ( $news_tabs as $news_tab ) : ?>
						<?php lisun_render_related_tab_panel( $news_tab ); ?>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="clearfix"></div>
		</div>
	</div>

	<?php get_footer(); ?>
</body>
</html>
