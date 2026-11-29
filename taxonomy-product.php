<?php
/**
 * Product taxonomy archive.
 *
 * Term archives use the same two-column/three-card renderer as the product
 * archive; the queried taxonomy is retained by the shared query builder.
 *
 * @package Lisun
 */

$term        = get_queried_object();
$term_id     = isset( $term->term_id ) ? (int) $term->term_id : 0;
$description   = $term_id ? get_field( 'description', 'term_' . $term_id ) : '';
$raw_seo_title = $term_id ? get_field( 'title', 'term_' . $term_id ) : '';
$is_zh         = ( 'zh' === lisun_theme_language() );
$seo_title     = $is_zh
	? trim( ( $raw_seo_title ? $raw_seo_title : wp_title( '', false ) ) . ' - ' . get_bloginfo( 'name' ) )
	: wp_title( '', false );
$keywords      = $term_id ? get_field( 'keywords', 'term_' . $term_id ) : '';

lisun_render_archive_page(
	array(
		'heading'                 => isset( $term->name ) ? $term->name : single_cat_title( '', false ),
		'document_title'          => $seo_title,
		'document_title_exact'    => (bool) $seo_title,
		'description'             => $description,
		'description_suffix'      => $seo_title,
		'append_description_context' => ! $is_zh,
		'keywords'                => $keywords,
		'keywords_suffix'         => $seo_title,
		'append_keywords_context' => ! $is_zh,
		'base_stylesheet'         => get_theme_file_uri( 'css/detail-shared.css' ) . '?20261126-convergence1',
		// 2026-11-11 11:56 CST: Load English-scoped taxonomy alignment fixes; Chinese selectors remain untouched.
		// 2026-11-11 15:13 CST: Bust the archive layout cache for the English single-column mobile grid.
		'post_stylesheet'         => get_theme_file_uri( 'css/archive-layout.css' ) . '?20261113-en-tablet-sns8', // 2026-11-13 10:47 CST: Refresh the tighter five-column tablet SNS layout.
		'stylesheet'              => 'products.css?20261023-taxonomy-products1',
		'script'                  => '/wp-content/themes/lisun/js/products.js',
		'wrapper_class'           => 'product_info',
		'post_type'               => 'products',
		'order_meta'              => 'post_order',
		'posts_per_page'          => 9,
		'intro'                   => $description,
		'intro_zh'                => $description,
		'intro_above_layout'      => true,
		'breadcrumb_parent_label' => 'Products',
		'breadcrumb_parent_url'   => home_url( '/products/' ),
		'link_class'              => 'heightauto',
		'title_meta_field'        => 'product-no',
		'image'                   => array(
			'field'    => 'product-image',
			'subfield' => 'product-image-item',
			'size'     => 'medium',
			'fallback' => '/wp-content/themes/lisun/img/default-180x110.jpg',
		),
	)
);
