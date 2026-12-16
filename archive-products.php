<?php
/**
 * Products archive entry point.
 *
 * Shared archive rendering: includes/archive-helpers.php.
 * Archive-specific SEO, assets, query and ACF fields remain configured here.
 *
 * @package Lisun
 * @since   2026-10-12
 */

lisun_render_archive_page(
	array(
		'heading'          => 'Products',
		'document_title'   => 'zh' === lisun_theme_language() ? 'LISUN is the Leader in Lighting and Electrical Test Instruments.' : 'LISUN is the Leader in Lighting and Electrical Test Instruments',
		'description'      => "LISUN's main products are LED Test Instruments, Goniophotometer, Integrating Sphere, Surge Generator, EMI Receiver, Environmental Chamber, IP Waterproof Tester, Dustproof Test Chamber, Temperature Chamber.",
		'append_description_context' => 'zh' === lisun_theme_language(),
		'keywords'         => 'zh' === lisun_theme_language() ? 'Goniophotometer, Integrating Sphere, Surge Generator, EMI Receiver, Environmental Chamber.' : 'Goniophotometer, Integrating Sphere, Surge Generator, EMI Receiver, Environmental Chamber',
		'append_keywords_context' => 'zh' === lisun_theme_language(),
		// Keep the archive stylesheet cache-busted after the shared theme split;
		// otherwise browsers can retain the pre-split 3.7KB archive-only CSS and
		// render the navigation/logo without the production base rules.
		'stylesheet'       => 'products.css?' . ( 'zh' === lisun_theme_language() ? '20261216-zh-archive-form2' : '20261023-archive-css2' ),
		// The shared sidebar helper renders the enquiry form on this archive;
		// load its parity rules explicitly so the form and flex card grid do not
		// fall back to unstyled browser defaults.
		'base_stylesheet'  => get_theme_file_uri( 'css/detail-shared.css' ) . '?20261126-convergence1',
		// 2026-11-11 11:56 CST: Load English-scoped archive alignment fixes; Chinese selectors remain untouched.
		// 2026-11-11 15:13 CST: Bust the archive layout cache for the English single-column mobile grid.
		'post_stylesheet'  => get_theme_file_uri( 'css/archive-layout.css' ) . ( 'zh' === lisun_theme_language() ? '?20261116-zh-mobile-cards1' : '?20261130-font-parity1' ), // 2026-11-16 12:01 CST: Refresh Chinese only; preserve the established English asset URL.
		'script'           => '/wp-content/themes/lisun/js/products.js',
		'wrapper_class'    => 'product_info',
		'post_type'       => 'products',
		'order_meta'      => 'post_order',
		'posts_per_page'   => 9,
		'intro'            => 'LISUN is the Leader in Lighting and Electrical Test Instruments. Our main products are LED Test Instruments, Goniophotometer, Integrating Sphere, Surge Generator, EMI Receiver, Environmental Chamber, IP Waterproof Tester, Dustproof Test Chamber, Temperature Chamber. LISUN supply the Test Instruments and Solutions for LED lighting, Mobile and Network, Automotive Electronics, Household Applicances, Plug & Switch.',
		// The Chinese production archive has no intro block; keep the English
		// authored paragraph only on the English site.
		'intro_zh'         => '',
		'intro_above_layout' => true,
		'link_class'      => 'heightauto',
		'title_meta_field' => 'product-no',
		'image'           => array(
			'field'    => 'product-image',
			'subfield' => 'product-image-item',
			'size'     => 'medium',
			'fallback' => '/wp-content/themes/lisun/img/default-180x110.jpg',
		),
	)
);
