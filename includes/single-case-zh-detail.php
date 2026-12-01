<?php
/**
 * 2026-11-17 11:21 CST: Chinese case detail two-column renderer. This file is
 * loaded only by the Chinese branch in single-cases.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$case_id      = get_the_ID();
// 2026-11-17 15:35 CST: Canonical Chinese Installation related-tab labels and order.
$case_targets = array(
	'products'     => '相关产品',
	'applications' => '行业应用',
	'standards'    => '相关标准',
	'news'         => '技术文章',
);
$case_fields = function_exists( 'get_field_objects' ) ? (array) get_field_objects( $case_id ) : array();
$case_tabs   = array();

// 2026-11-17 11:21 CST: Merge manually selected relations with common-tag matches, while excluding the case post type itself.
foreach ( $case_targets as $case_target => $case_label ) {
	$manual_ids = array();
	foreach ( $case_fields as $case_field ) {
		$field_name  = isset( $case_field['name'] ) ? $case_field['name'] : '';
		$field_label = isset( $case_field['label'] ) ? $case_field['label'] : '';
		if ( $case_target !== lisun_infer_related_post_type( $field_name . ' ' . $field_label ) ) {
			continue;
		}
		$manual_ids = array_merge( $manual_ids, lisun_normalize_related_ids( $case_field['value'] ) );
	}

	$related_ids = array_values(
		array_unique(
			array_merge( $manual_ids, lisun_get_same_tag_related_ids( $case_target ) )
		)
	);
	if ( $related_ids ) {
		$case_tabs[] = array(
			'name'  => 'related-' . $case_target,
			'label' => $case_label,
			'value' => $related_ids,
		);
	}
}

if ( ! isset( $_COOKIE[ 'views' . $case_id . COOKIEHASH ] ) || '1' !== $_COOKIE[ 'views' . $case_id . COOKIEHASH ] ) {
	setPostViews( $case_id );
	setcookie( 'views' . $case_id . COOKIEHASH, '1', time() + 99999999, COOKIEPATH, COOKIE_DOMAIN );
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
	<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'cases-s.css', '20261117-zh-case-detail1' ) ); ?>" media="all">
	<script src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php lisun_detail_assets(); ?>
	<?php wp_head(); ?>
	<link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/case-detail-tabs.css' ) ); ?>?20261126-detail-h1-unify1" media="all">
</head>
<body>
	<?php require get_template_directory() . '/nav.php'; ?>

	<div class="out_wrap breadcrumb_info">
		<div class="content_wrap">
			<a class="fa" href="/">首页</a>
			<a class="fa" href="/cases/">成功案例</a>
			<span><?php the_title(); ?></span>
			<div class="clearfix"></div>
		</div>
	</div>

	<div class="out_wrap left_right_wrap case_info">
		<div class="content_wrap">
			<?php
			lisun_detail_sidebar(
				array(
					'wrapper_class'     => 'left_col_sticky left_wrap sidebar',
					'product_inner_wrap' => true,
					'image_field'    => 'cases-image',
					'fallback_image' => '/wp-content/themes/lisun/img/default-450x300.png',
					'form_style'     => 'product',
					'form_title'     => '留言询盘',
				)
			);
			?>

			<div class="right_col_scroll right_wrap detail_tabs case_detail_tabs">
				<div class="case_title_info">
					<div class="case_meta">
						<span class="time fa"><?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?></span>
						<span class="bar_char fa"><?php echo esc_html( getPostViews( $case_id ) ); ?> 次</span>
					</div>
					<h1><?php the_title(); ?></h1>
				</div>

				<div class="right_header_sticky">
					<ul class="tab_nav">
						<li class="active"><a href="javascript:void(0)" data-tab="tab-content"><?php echo lisun_render_tab_icon( 'article' ); ?>案例详情</a></li><?php // 2026-11-17 15:35 CST: Canonical Chinese Installation self-tab label. ?>
						<?php foreach ( $case_tabs as $case_tab ) : ?>
							<?php $case_related_type = lisun_infer_related_post_type( $case_tab['name'] ); ?>
							<li><a href="javascript:void(0)" data-tab="tab-<?php echo esc_attr( sanitize_title( $case_tab['name'] ) ); ?>"><?php echo lisun_render_tab_icon( $case_related_type ); ?><?php echo esc_html( $case_tab['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="tab_panels">
					<div class="tab_panel active" id="tab-content">
						<div class="rich_text">
							<?php echo apply_filters( 'the_content', lisun_lazy_content( get_field( 'cases-text', $case_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<div class="detail_tags"><?php the_tags( '标签：', ' , ', '' ); ?></div>
						</div>
					</div>
					<?php foreach ( $case_tabs as $case_tab ) : ?>
						<?php lisun_render_related_tab_panel( $case_tab ); ?>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="clearfix"></div>
		</div>
	</div>

	<?php get_footer(); ?>
</body>
</html>
