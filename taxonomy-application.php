<?php
/**
 * Application taxonomy archive.
 *
 * @package Lisun
 */

$term         = get_queried_object();
$term_id      = isset( $term->term_id ) ? (int) $term->term_id : 0;
$description  = $term_id ? get_field( 'description', 'term_' . $term_id ) : '';
$archive_text = $term_id ? get_field( 'archieve_description', 'term_' . $term_id ) : '';
$raw_seo_title = $term_id ? get_field( 'title', 'term_' . $term_id ) : '';
$is_zh         = ( 'zh' === lisun_theme_language() );
$seo_title     = $is_zh
	? trim( ( $raw_seo_title ? $raw_seo_title : wp_title( '', false ) ) . ' - ' . get_bloginfo( 'name' ) )
	: ( $raw_seo_title ? $raw_seo_title : wp_title( '', false ) );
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
		'stylesheet'              => 'application.css?20261023-taxonomy-applications1',
		'script'                  => '/wp-content/themes/lisun/js/application.js',
		'wrapper_class'           => 'application_info',
		'post_type'               => 'applications',
		'order_meta'              => 'post_order_app',
		'posts_per_page'          => 9,
		'intro'                   => $archive_text,
		'intro_zh'                => $archive_text,
		'intro_above_layout'      => true,
		'breadcrumb_parent_label' => 'Applications',
		'breadcrumb_parent_url'   => home_url( '/applications/' ),
		'image'                   => array(
			'field'    => 'application-image',
			'size'     => 'large',
			'fallback' => '/wp-content/themes/lisun/img/default-180x110.jpg',
		),
	)
 );
