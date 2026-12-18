<?php
/**
 * Standards archive entry point.
 *
 * Shared archive rendering: includes/archive-helpers.php.
 * Archive-specific SEO, assets, query and ACF fields remain configured here.
 *
 * @package Lisun
 * @since   2026-10-12
 */

lisun_render_archive_page(
	array(
		'heading'         => 'Standard',
		'document_title'  => 'zh' === lisun_theme_language() ? "LISUN's instruments fully meet IEC, EN, ANSI, GB, BIS and SASO." : "LISUN's instruments fully meet IEC, EN, ANSI, GB, BIS and SASO",
		'description'     => 'zh' === lisun_theme_language() ? 'LISUN goniophotometer and integrating sphere based on lm-79, lm-80,saso2902 and IS16106, surge generator is according to IEC61000-4-5 and temperature chamber fully meet IEC60529.' : 'LISUN goniophotometer and integrating sphere based on lm-79, lm-80,saso2902 and IS16106, surge generator is according to IEC61000-4-5 and temperature chamber fully meet IEC60529',
		'append_description_context' => 'zh' === lisun_theme_language(),
		'keywords'        => 'zh' === lisun_theme_language() ? 'IEC61000-4-5, IEC60529, lm-79, lm-80, saso2902, IS16106.' : 'IEC61000-4-5, IEC60529, lm-79, lm-80, saso2902, IS16106  ',
		'append_keywords_context' => 'zh' === lisun_theme_language(),
		'base_stylesheet' => get_theme_file_uri( 'css/detail-shared.css' ) . '?20261126-convergence1',
		// 2026-11-11 11:56 CST: Load English-scoped archive alignment fixes; Chinese selectors remain untouched.
		// 2026-11-11 15:13 CST: Bust the archive layout cache for the English single-column mobile grid.
		'post_stylesheet' => get_theme_file_uri( 'css/archive-layout.css' ) . ( 'zh' === lisun_theme_language() ? '?20261116-zh-mobile-cards1' : '?20261124-en-card-rhythm2' ), // 2026-11-16 12:01 CST: Refresh Chinese only; preserve the established English asset URL.
		'stylesheet'      => 'standards.css',
		'script'          => '/wp-content/themes/lisun/js/application.js',
		'wrapper_class'   => 'standards_info standards_archive_info',
		'post_type'      => 'standards',
		'order_meta'     => 'post_order_standards',
		'posts_per_page' => 9,
		'image'          => array(
			'field'    => 'standards-image',
			'size'     => 'medium',
			'fallback' => '/wp-content/themes/lisun/img/default-180x110.jpg',
		),
	)
);
