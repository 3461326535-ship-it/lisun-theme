<?php
/**
 * Applications archive entry point.
 *
 * Shared archive rendering: includes/archive-helpers.php.
 * Archive-specific SEO, assets, query and ACF fields remain configured here.
 *
 * @package Lisun
 * @since   2026-10-12
 */

lisun_render_archive_page(
	array(
		'heading'         => 'Applications',
		'document_title'  => 'zh' === lisun_theme_language() ? 'LISUN supply LED lighting tester, automative testing and mobile tester.' : 'LISUN supply LED lighting tester, automative testing and mobile tester',
		'description'     => 'LISUN supply the Test Instruments and Solutions for LED lighting, Mobile and Network, Automotive Electronics, Household Applicances, Plug & Switch.',
		'append_description_context' => 'zh' === lisun_theme_language(),
		'keywords'        => 'zh' === lisun_theme_language() ? 'LED lighting tester, automative testing, mobile tester, home application tester.' : 'LED lighting tester, automative testing, mobile tester, home application tester',
		'append_keywords_context' => 'zh' === lisun_theme_language(),
		'base_stylesheet' => get_theme_file_uri( 'css/detail-shared.css' ) . '?20261126-convergence1',
		// 2026-11-11 11:56 CST: Load English-scoped archive alignment fixes; Chinese selectors remain untouched.
		// 2026-11-11 15:13 CST: Bust the archive layout cache for the English single-column mobile grid.
		'post_stylesheet' => get_theme_file_uri( 'css/archive-layout.css' ) . ( 'zh' === lisun_theme_language() ? '?20261116-zh-mobile-cards1' : '?20261124-en-card-rhythm2' ), // 2026-11-16 12:01 CST: Refresh Chinese only; preserve the established English asset URL.
		'stylesheet'      => 'application.css',
		'script'          => '/wp-content/themes/lisun/js/application.js',
		'wrapper_class'   => 'application_info',
		'post_type'       => 'applications',
		'order_meta'      => 'post_order_app',
		'posts_per_page'  => 9,
		'image'           => array(
			'field'    => 'application-image',
			'size'     => 'large',
			'fallback' => '/wp-content/themes/lisun/img/default-180x110.jpg',
		),
	)
);
