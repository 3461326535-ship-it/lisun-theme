<?php
$single_application_is_zh = ( 'zh' === lisun_theme_language() );
$application_id           = get_the_ID();
$application_sections      = get_field( 'add-application-content', $application_id );
$application_product_ids   = lisun_normalize_related_ids( get_field( 'res-products', $application_id ) );

foreach ( (array) $application_sections as $application_section ) {
	if ( ! empty( $application_section['res-products2'] ) ) {
		$application_product_ids = array_merge(
			$application_product_ids,
			lisun_normalize_related_ids( $application_section['res-products2'] )
		);
	}
}
$application_product_ids = array_values( array_unique( $application_product_ids ) );

$application_related_tabs = lisun_build_related_tabs( $application_id );
$application_product_tab  = false;
foreach ( $application_related_tabs as $tab_index => $application_related_tab ) {
	if ( 'products' === lisun_infer_related_post_type( $application_related_tab['name'] . ' ' . $application_related_tab['label'] ) ) {
		$application_related_tabs[ $tab_index ]['value'] = array_values(
			array_unique(
				array_merge(
					lisun_normalize_related_ids( $application_related_tab['value'] ),
					$application_product_ids
				)
			)
		);
		$application_product_tab = true;
	}
}
if ( $application_product_ids && ! $application_product_tab ) {
	array_unshift(
		$application_related_tabs,
		array(
			'name'  => 'related-products',
			'label' => 'Products',
			'value' => $application_product_ids,
		)
	);
}
// 2026-11-17 15:35 CST: Application details allow only Products, Standards, Installations and Tech Articles, in that order.
$application_related_tabs = lisun_normalize_detail_related_tabs(
	$application_related_tabs,
	array( 'products', 'standards', 'cases', 'news' )
);
// Products belong directly below the article, not in the sidebar or a separate tab.
$application_related_tabs = array_values(
	array_filter(
		$application_related_tabs,
		function ( $tab ) {
			return 'products' !== lisun_infer_related_post_type( $tab['name'] . ' ' . $tab['label'] );
		}
	)
);
?>
<!doctype html>
<html lang="<?php echo esc_attr( $single_application_is_zh ? 'zh-CN' : 'en' ); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
	<meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
	<link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
	<title><?php if ( get_field( 'title' ) ) { the_field( 'title' ); } else { wp_title( '' ); } ?> - <?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<meta name="description" content="<?php echo esc_attr( get_field( 'description' ) ); ?>">
	<meta name="keywords" content="<?php echo esc_attr( get_field( 'keywords' ) ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'applications-base.css' ) ); ?>" media="all">
	<link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'applications-s.css', '20261025-app-detail-parity1' ) ); ?>" media="all">
	<script src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	<?php lisun_detail_assets(); ?>
	<?php wp_head(); ?>
	<?php // 2026-11-11 14:18 CST: Bust application detail typography/card-flow fixes; product detail assets are independent. ?>
	<link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/application-standard-detail.css' ) ); ?>?20261127-inline-products2" media="all">
</head>
<body>
	<?php require_once 'nav.php'; ?>

	<div class="out_wrap breadcrumb_info">
		<div class="content_wrap">
			<a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
			<a class="fa" href="/applications/"><?php echo esc_html( lisun_theme_text( 'Applications' ) ); ?></a>
			<span><?php the_title(); ?></span>
			<div class="clearfix"></div>
		</div>
	</div>

	<div class="out_wrap left_right_wrap application_info">
		<div class="content_wrap">
			<?php
			lisun_detail_sidebar(
				array(
					'image_field'    => 'application-image',
					'fallback_image' => '/wp-content/themes/lisun/img/default-450x300.png',
					'form_style'     => 'product',
					'form_title'     => lisun_theme_text( 'Leave a Message' ),
				)
			);
			?>

			<div class="right_wrap detail_tabs application_detail_tabs">
				<div class="application_title_info">
					<h1><?php the_title(); ?></h1>
				</div>

				<div class="right_header_sticky">
					<ul class="tab_nav">
						<li class="active"><a href="javascript:void(0)" data-tab="tab-content"><?php echo lisun_render_tab_icon( 'article' ); ?><?php echo esc_html( $single_application_is_zh ? '应用概述' : 'Overview' ); ?></a></li>
						<?php foreach ( $application_related_tabs as $application_related_tab ) : ?>
							<?php
							$related_type = lisun_infer_related_post_type( $application_related_tab['name'] . ' ' . $application_related_tab['label'] );
							$related_key  = ( 'news' === $related_type ) ? 'articles' : $related_type;
							$related_labels = array(
								'products'     => $single_application_is_zh ? '相关产品' : 'Products',
								'standards'    => $single_application_is_zh ? '相关标准' : 'Standards',
								'cases'        => $single_application_is_zh ? '成功案例' : 'Installations',
								'articles'     => $single_application_is_zh ? '技术文章' : 'Tech Articles',
							);
							$related_label = isset( $related_labels[ $related_key ] ) ? $related_labels[ $related_key ] : $application_related_tab['label'];
							$related_target = 'tab-' . sanitize_title( $application_related_tab['name'] );
							?>
							<li><a href="javascript:void(0)" data-tab="<?php echo esc_attr( $related_target ); ?>"><?php echo lisun_render_tab_icon( $related_type ? $related_type : $application_related_tab['name'] ); ?><?php echo esc_html( $related_label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="tab_panels">
					<div class="tab_panel active" id="tab-content">
						<div class="rich_text">
							<?php $application_title = get_field( 'application-title', $application_id ); ?>
							<?php if ( $application_title ) : ?><h2><?php echo wp_kses_post( $application_title ); ?></h2><?php endif; ?>
							<?php echo lisun_lazy_content( get_field( 'application-text', $application_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

							<?php if ( have_rows( 'add-application-content', $application_id ) ) : ?>
								<?php while ( have_rows( 'add-application-content', $application_id ) ) : the_row(); ?>
									<?php $section_title = get_sub_field( 'application-title2' ); ?>
									<?php $section_content = get_sub_field( 'application-text2' ); ?>
									<?php if ( $section_title ) : ?><h2><?php echo wp_kses_post( $section_title ); ?></h2><?php endif; ?>
									<?php if ( $section_content ) : ?><?php echo lisun_lazy_content( $section_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php endif; ?>
								<?php endwhile; ?>
							<?php endif; ?>
							<div class="detail_tags"><?php the_tags( $single_application_is_zh ? '标签：' : 'Tags：', ' , ', '' ); ?></div>
						</div>
						<?php lisun_render_inline_related_products( $application_product_ids ); ?>
					</div>

					<?php foreach ( $application_related_tabs as $application_related_tab ) : ?>
						<?php lisun_render_related_tab_panel( $application_related_tab ); ?>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="clearfix"></div>
		</div>
	</div>

	<?php get_footer(); ?>
</body>
</html>
