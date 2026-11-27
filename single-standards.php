<?php
$single_standard_is_zh = ( 'zh' === lisun_theme_language() );
$standard_id           = get_the_ID();
$standard_product_ids   = lisun_normalize_related_ids( get_field( 'standards-res-products', $standard_id ) );
$standard_sections      = get_field( 'add-standards-content', $standard_id );

foreach ( (array) $standard_sections as $standard_section ) {
	if ( ! empty( $standard_section['standards-res-products2'] ) ) {
		$standard_product_ids = array_merge(
			$standard_product_ids,
			lisun_normalize_related_ids( $standard_section['standards-res-products2'] )
		);
	}
}
$standard_product_ids = array_values( array_unique( $standard_product_ids ) );

$standard_related_tabs = lisun_build_related_tabs( $standard_id );
$standard_product_tab  = false;
foreach ( $standard_related_tabs as $tab_index => $standard_related_tab ) {
	if ( 'products' === lisun_infer_related_post_type( $standard_related_tab['name'] . ' ' . $standard_related_tab['label'] ) ) {
		$standard_related_tabs[ $tab_index ]['value'] = array_values(
			array_unique(
				array_merge(
					lisun_normalize_related_ids( $standard_related_tab['value'] ),
					$standard_product_ids
				)
			)
		);
		$standard_product_tab = true;
	}
}
if ( $standard_product_ids && ! $standard_product_tab ) {
	array_unshift(
		$standard_related_tabs,
		array(
			'name'  => 'related-products',
			'label' => 'Products',
			'value' => $standard_product_ids,
		)
	);
}
// 2026-11-17 15:35 CST: Standard details allow only Products, Applications, Installations and Tech Articles, in that order.
$standard_related_tabs = lisun_normalize_detail_related_tabs(
	$standard_related_tabs,
	array( 'products', 'applications', 'cases', 'news' )
);
// Products belong directly below the article, not in the sidebar or a separate tab.
$standard_related_tabs = array_values(
	array_filter(
		$standard_related_tabs,
		function ( $tab ) {
			return 'products' !== lisun_infer_related_post_type( $tab['name'] . ' ' . $tab['label'] );
		}
	)
);
?>
<!doctype html>
<html lang="<?php echo esc_attr( $single_standard_is_zh ? 'zh-CN' : 'en' ); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
	<meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
	<link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
	<title><?php if ( get_field( 'title' ) ) { the_field( 'title' ); } else { wp_title( '' ); } ?> - <?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<meta name="description" content="<?php echo esc_attr( get_field( 'description' ) ); ?>">
	<meta name="keywords" content="<?php echo esc_attr( get_field( 'keywords' ) ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'standards-base.css' ) ); ?>" media="all">
	<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'standards-s.css', '20261025-standard-detail-parity2' ) ); ?>" media="all">
	<script src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php lisun_detail_assets(); ?>
	<?php wp_head(); ?>
	<?php // 2026-11-11 14:18 CST: Bust standard detail typography/card-flow fixes; product detail assets are independent. ?>
	<link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/application-standard-detail.css' ) ); ?>?20261127-inline-products2" media="all">
</head>
<body>
	<?php require_once 'nav.php'; ?>

	<div class="out_wrap breadcrumb_info">
		<div class="content_wrap">
			<a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
			<a class="fa" href="/standards/"><?php echo esc_html( lisun_theme_text( 'Standard' ) ); ?></a>
			<span><?php the_title(); ?></span>
			<div class="clearfix"></div>
		</div>
	</div>

	<div class="out_wrap left_right_wrap standards_info">
		<div class="content_wrap">
			<?php
			lisun_detail_sidebar(
				array(
					'image_field'    => 'standards-image',
					'fallback_image' => '/wp-content/themes/lisun/img/default-450x300.png',
					'form_style'     => 'sidebar',
					'form_title'     => lisun_theme_text( 'Leave a Message' ),
				)
			);
			?>

			<div class="right_wrap detail_tabs standards_detail_tabs">
				<div class="standards_title_info"><h1><?php the_title(); ?></h1></div>

				<div class="right_header_sticky">
					<ul class="tab_nav">
						<li class="active"><a href="javascript:void(0)" data-tab="tab-content"><?php echo lisun_render_tab_icon( 'article' ); ?><?php echo esc_html( $single_standard_is_zh ? '标准详情' : 'Overview' ); ?></a></li>
						<?php foreach ( $standard_related_tabs as $standard_related_tab ) : ?>
							<?php
							$related_type   = lisun_infer_related_post_type( $standard_related_tab['name'] . ' ' . $standard_related_tab['label'] );
							$related_key    = ( 'news' === $related_type ) ? 'articles' : $related_type;
							$related_labels = array(
								'products'     => $single_standard_is_zh ? '相关产品' : 'Products',
								'applications' => $single_standard_is_zh ? '行业应用' : 'Applications',
								'cases'        => $single_standard_is_zh ? '成功案例' : 'Installations',
								'articles'     => $single_standard_is_zh ? '技术文章' : 'Tech Articles',
							);
							$related_label  = isset( $related_labels[ $related_key ] ) ? $related_labels[ $related_key ] : $standard_related_tab['label'];
							$related_target = 'tab-' . sanitize_title( $standard_related_tab['name'] );
							?>
							<li><a href="javascript:void(0)" data-tab="<?php echo esc_attr( $related_target ); ?>"><?php echo lisun_render_tab_icon( $related_type ? $related_type : $standard_related_tab['name'] ); ?><?php echo esc_html( $related_label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="tab_panels">
					<div class="tab_panel active" id="tab-content">
						<div class="rich_text">
							<?php $standard_title = get_field( 'standards-title', $standard_id ); ?>
							<?php if ( $standard_title ) : ?><h2><?php echo wp_kses_post( $standard_title ); ?></h2><?php endif; ?>
							<?php echo lisun_lazy_content( get_field( 'standards-text', $standard_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

							<?php if ( have_rows( 'add-standards-content', $standard_id ) ) : ?>
								<?php while ( have_rows( 'add-standards-content', $standard_id ) ) : the_row(); ?>
									<?php $section_title = get_sub_field( 'standards-title2' ); ?>
									<?php $section_content = get_sub_field( 'standards-text2' ); ?>
									<?php if ( $section_title ) : ?><h2><?php echo wp_kses_post( $section_title ); ?></h2><?php endif; ?>
									<?php if ( $section_content ) : ?><?php echo lisun_lazy_content( $section_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php endif; ?>
								<?php endwhile; ?>
							<?php endif; ?>
							<div class="detail_tags"><?php the_tags( $single_standard_is_zh ? '标签：' : 'Tags：', ' , ', '' ); ?></div>
						</div>
						<?php lisun_render_inline_related_products( $standard_product_ids ); ?>
					</div>

					<?php foreach ( $standard_related_tabs as $standard_related_tab ) : ?>
						<?php lisun_render_related_tab_panel( $standard_related_tab ); ?>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="clearfix"></div>
		</div>
	</div>

	<?php get_footer(); ?>
</body>
</html>
