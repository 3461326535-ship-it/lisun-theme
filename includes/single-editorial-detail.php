<?php
/**
 * 2026-11-11 11:58 CST: English news/case detail layout shared by the two
 * editorial post types; Chinese templates never enter this renderer.
 *
 * Expected $lisun_editorial_detail keys: post_type, wrapper_class,
 * tabs_class, image_field, content_field, archive_url, archive_label,
 * legacy_css.
 */

if ( ! defined( 'ABSPATH' ) || empty( $lisun_editorial_detail ) ) {
	exit;
}

$editorial_id      = get_the_ID();
$editorial_type    = sanitize_key( $lisun_editorial_detail['post_type'] );
// 2026-11-11 11:59 CST: Match product-detail semantics: merge manual related
// fields with common-tag results, omit the current post type, and render only
// non-empty cross-content tabs in a stable order.
$editorial_tabs    = array();
$editorial_targets = ( 'news' === $editorial_type )
	? array( 'products', 'applications', 'standards', 'cases' )
	: array( 'products', 'applications', 'standards', 'news' );
$editorial_fields  = function_exists( 'get_field_objects' ) ? (array) get_field_objects( $editorial_id ) : array();

foreach ( $editorial_targets as $editorial_target ) {
	$manual_ids = array();
	foreach ( $editorial_fields as $editorial_field ) {
		$field_name = isset( $editorial_field['name'] ) ? $editorial_field['name'] : '';
		$field_label = isset( $editorial_field['label'] ) ? $editorial_field['label'] : '';
		if ( $editorial_target !== lisun_infer_related_post_type( $field_name . ' ' . $field_label ) ) {
			continue;
		}
		$manual_ids = array_merge( $manual_ids, lisun_normalize_related_ids( $editorial_field['value'] ) );
	}

	$related_ids = array_values(
		array_unique(
			array_merge( $manual_ids, lisun_get_same_tag_related_ids( $editorial_target ) )
		)
	);
	if ( $related_ids ) {
		$editorial_tabs[] = array(
			'name'  => 'related-' . $editorial_target,
			'label' => $editorial_target,
			'value' => $related_ids,
		);
	}
}

$editorial_labels = array(
	'products'     => 'Products',
	'applications' => 'Applications',
	'standards'    => 'Standards',
	'cases'        => 'Installations',
	'news'         => 'Tech Articles',
);
$editorial_overview_label = 'Overview'; // 2026-11-17 15:35 CST: Use the canonical self-tab label for English Installation and Tech Article details.

if ( ! isset( $_COOKIE[ 'views' . $editorial_id . COOKIEHASH ] ) || '1' !== $_COOKIE[ 'views' . $editorial_id . COOKIEHASH ] ) {
	setPostViews( $editorial_id );
	setcookie( 'views' . $editorial_id . COOKIEHASH, '1', time() + 99999999, COOKIEPATH, COOKIE_DOMAIN );
}
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
	<meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
	<link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
	<title><?php if ( get_field( 'title' ) ) { the_field( 'title' ); } else { wp_title( '' ); } ?> - <?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<meta name="description" content="<?php echo esc_attr( get_field( 'description' ) ); ?>">
	<meta name="keywords" content="<?php echo esc_attr( get_field( 'keywords' ) ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( $lisun_editorial_detail['legacy_css'], '20261111-en-editorial-detail1' ) ); ?>" media="all">
	<link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/editorial-detail.css' ) ); ?>?20261202-meta-icon-gap1" media="all">
	<script src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php lisun_detail_assets(); ?>
	<?php wp_head(); ?>
</head>
<body>
	<?php require get_template_directory() . '/nav.php'; ?>

	<div class="out_wrap breadcrumb_info">
		<div class="content_wrap">
			<a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
			<a class="fa" href="<?php echo esc_url( $lisun_editorial_detail['archive_url'] ); ?>"><?php echo esc_html( $lisun_editorial_detail['archive_label'] ); ?></a>
			<span><?php the_title(); ?></span>
			<div class="clearfix"></div>
		</div>
	</div>

	<div class="out_wrap left_right_wrap <?php echo esc_attr( $lisun_editorial_detail['wrapper_class'] ); ?>">
		<div class="content_wrap">
			<?php
			lisun_detail_sidebar(
				array(
					'image_field'    => $lisun_editorial_detail['image_field'],
					'fallback_image' => '/wp-content/themes/lisun/img/default-450x300.png',
					'form_style'     => 'sidebar',
					'form_title'     => lisun_theme_text( 'Leave a Message' ),
				)
			);
			?>

			<div class="right_wrap detail_tabs editorial_detail_tabs <?php echo esc_attr( $lisun_editorial_detail['tabs_class'] ); ?>">
				<div class="<?php echo esc_attr( $editorial_type === 'news' ? 'news_title_info' : 'case_title_info' ); ?>">
					<div class="editorial_meta">
						<span class="time fa"><?php echo esc_html( get_the_date( 'd M, Y' ) ); ?></span>
						<span class="bar_char fa"><?php echo esc_html( getPostViews( $editorial_id ) ); ?> Views</span>
						<span class="editorial_author fa">Author: <?php echo esc_html( get_the_author() ); ?></span>
					</div>
					<h1><?php the_title(); ?></h1>
				</div>

				<div class="right_header_sticky">
					<ul class="tab_nav">
						<li class="active"><a href="javascript:void(0)" data-tab="tab-content"><?php echo lisun_render_tab_icon( 'article' ); ?><?php echo esc_html( $editorial_overview_label ); ?></a></li>
						<?php foreach ( $editorial_tabs as $editorial_tab ) : ?>
							<?php
							$related_type = lisun_infer_related_post_type( $editorial_tab['name'] . ' ' . $editorial_tab['label'] );
							$tab_label    = isset( $editorial_labels[ $related_type ] ) ? $editorial_labels[ $related_type ] : $editorial_tab['label'];
							?>
							<li><a href="javascript:void(0)" data-tab="tab-<?php echo esc_attr( sanitize_title( $editorial_tab['name'] ) ); ?>"><?php echo lisun_render_tab_icon( $related_type ? $related_type : $editorial_tab['name'] ); ?><?php echo esc_html( $tab_label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="tab_panels">
					<div class="tab_panel active" id="tab-content">
						<div class="rich_text">
							<?php
							// Preserve the production news/case lazy-image markup exactly. In
							// particular, do not URL-encode editor whitespace inside data-src:
							// browsers trim it when loading, while %20 changes the resource and
							// makes valid YouTube thumbnails return 404.
							$editorial_content = get_field( $lisun_editorial_detail['content_field'], $editorial_id );
							$editorial_content = str_replace( 'src="https://www.youtube.com', 'srcc="https://www.youtube.com', $editorial_content );
							$editorial_content = str_replace( 'src=', 'src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src=', $editorial_content );
							$editorial_content = str_replace( 'srcc=', 'src=', $editorial_content );
							// The production news template passes ACF content through the_content;
							// Easy TOC uses that filter to inject its Table of Contents. Historical
							// case details output the field directly, so preserve that distinction.
							if ( 'news' === $editorial_type ) {
								echo apply_filters( 'the_content', $editorial_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							} else {
								echo $editorial_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
							<div class="detail_tags"><?php the_tags( 'Tags: ', ' , ', '' ); ?></div>
						</div>
					</div>
					<?php foreach ( $editorial_tabs as $editorial_tab ) : ?>
						<?php lisun_render_related_tab_panel( $editorial_tab ); ?>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="clearfix"></div>
		</div>
	</div>

	<?php get_footer(); ?>
</body>
</html>
