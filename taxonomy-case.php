<?php
/**
 * Case taxonomy archive entry point.
 *
 * The current /cases/ URL is a separately upgraded post-type archive. This
 * template is only used when a case taxonomy term is queried, so term pages
 * get the same shared archive layout without changing the upgraded archive.
 *
 * @package Lisun
 */

$term        = get_queried_object();
$term_id     = isset( $term->term_id ) ? (int) $term->term_id : 0;
$description = $term_id ? get_field( 'description', 'term_' . $term_id ) : '';

lisun_render_archive_page(
	array(
		'heading'                 => isset( $term->name ) ? $term->name : single_cat_title( '', false ),
		'document_title'          => 'LISUN Successful Cases',
		'description'             => $description,
		'base_stylesheet'         => get_theme_file_uri( 'css/detail-shared.css' ) . '?20261023-taxonomy-shared1',
		'post_stylesheet'         => get_theme_file_uri( 'css/archive-layout.css' ) . '?20261028-pagination-production5',
		'stylesheet'              => 'case.css?20261023-taxonomy-cases1',
		'wrapper_class'           => 'case_info',
		'post_type'               => 'cases',
		'order_meta'              => 'post_order',
		'posts_per_page'          => 9,
		'intro'                   => $description,
		'intro_zh'                => $description,
		'breadcrumb_parent_label' => 'Successful Case',
		'breadcrumb_parent_url'   => home_url( '/cases/' ),
		'image'                   => array(
			'field'    => 'cases-image',
			'size'     => 'medium',
			'fallback' => '/wp-content/themes/lisun/img/default-180x110.jpg',
		),
	)
 );
