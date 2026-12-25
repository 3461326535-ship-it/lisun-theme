<?php

/**

 * Theme functions and definitions

 *

 *

 */



if ( ! defined( 'ABSPATH' ) ) {

	exit; // Exit if accessed directly.

}

// Shared Chinese/English theme UI labels and the backend language selector.
require_once get_template_directory() . '/includes/theme-language.php';

/*
 * 2026-10-12: Remove obsolete HTML MIME attributes without scanning or
 * modifying JSON-LD, template text, comments, or ordinary page content.
 * Keep one output buffer for both narrowly scoped transformations.
 */
add_action( 'template_redirect', function () {
	ob_start(
		function ( $buffer ) {
			$buffer = preg_replace_callback(
				'/<script\b[^>]*>/i',
				function ( $tag ) {
					return preg_replace( '/\s+type\s*=\s*(["\'])text\/javascript\1/i', '', $tag[0] );
				},
				$buffer
			);

			$buffer = preg_replace_callback(
				'/<link\b[^>]*>/i',
				function ( $tag ) {
					if ( ! preg_match( '/\brel\s*=\s*(["\'])stylesheet\1/i', $tag[0] ) ) {
						return $tag[0];
					}

					return preg_replace( '/\s+type\s*=\s*(["\'])text\/css\1/i', '', $tag[0] );
				},
				$buffer
			);

			return $buffer;
		}
	);
} );



//wordpress目录自动增加斜杠

function fix_cat_url_themepark($url, $type_of_url) {

if ( $type_of_url != 'single' && $type_of_url != 'page' )

$url = trailingslashit($url);

return $url;

}

add_filter('user_trailingslashit', 'fix_cat_url_themepark', 10, 2);

/**移除window._wpemojiSettings**/
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('embed_head','print_emoji_detection_script');
remove_filter('the_content_feed', 'wp_staticize_emoji');
remove_filter('comment_text_rss', 'wp_staticize_emoji');
remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
remove_action('wp_head', 'wp_resource_hints', 2 );

function remove_dns_prefetch( $hints, $relation_type ) {
if ( 'dns-prefetch' === $relation_type ) {
return array_diff( wp_dependencies_unique_hosts(), $hints );
}
return $hints;
}
add_filter( 'wp_resource_hints', 'remove_dns_prefetch', 10, 2 );

add_filter( 'rank_math/sitemap/enable_caching', '__return_false');

// Chinese templates already emit their authored ACF description before
// wp_head(). Suppress Rank Math's second meta-description tag while retaining
// its Open Graph/Twitter output and the staging robots policy.
add_filter( 'rank_math/frontend/description', function ( $description ) {
	return ( function_exists( 'lisun_theme_language' ) && 'zh' === lisun_theme_language() ) ? '' : $description;
} );

add_filter('xmlrpc_enabled', '__return_false');
require_once get_template_directory() . '/includes/class-optimised-page-speed.php';

// Shared helpers for detail (single) templates.
require_once get_template_directory() . '/includes/detail-helpers.php';

// 2026-10-12: Shared renderer for Products, Applications and Standards archive templates.
require_once get_template_directory() . '/includes/archive-helpers.php';

// Schema 结构化数据（验收第 9 项）：手写 JSON-LD + 禁用 Rank Math Schema
require_once get_template_directory() . '/includes/schema.php';

// Product category icons are managed as media attachments in Tools.
require_once get_template_directory() . '/includes/product-category-icons.php';

// 加载主题主样式表（含 .screen-reader-text 与无障碍焦点/高亮样式）
add_action( 'wp_enqueue_scripts', function () {
	// Both production sites use the navigation stylesheet. The Chinese site
	// historically emitted the same rules inline, while the English site links
	// nav.css; keeping one canonical asset makes the shared theme safe for both.
	$lisun_nav_css_path = get_theme_file_path( 'css/' . ( 'zh' === lisun_theme_language() ? 'nav.css' : 'en-nav.css' ) );
	$lisun_nav_css_ver  = file_exists( $lisun_nav_css_path ) ? filemtime( $lisun_nav_css_path ) : false;
	wp_enqueue_style(
		'lisun-nav',
		lisun_theme_css_url( 'nav.css' ),
		array(),
		$lisun_nav_css_ver,
		'all'
	);
} );

// Chinese templates use shared typography variables declared in base.css.
add_action( 'wp_enqueue_scripts', function () {
	if ( 'zh' !== lisun_theme_language() ) {
		return;
	}
	$path = get_theme_file_path( 'css/base.css' );
	wp_enqueue_style(
		'lisun-base-typography',
		get_theme_file_uri( 'css/base.css' ),
		array(),
		file_exists( $path ) ? filemtime( $path ) : false,
		'all'
	);
}, 5 );

if ( ! function_exists( 'lisun_is_adjusted_ui_page' ) ) {
	/** Return whether the current template is one of the explicitly redesigned page families. */
	function lisun_is_adjusted_ui_page() {
		return is_singular( array( 'cases', 'news', 'applications', 'standards' ) )
			|| is_post_type_archive( array( 'cases', 'news', 'applications', 'products', 'standards' ) )
			|| is_tax( array( 'application', 'product', 'standard', 'new' ) );
	}
}

// Shared form, captcha and detail-tab component contract. It must never load on
// unchanged templates (product detail, contact, catalog, search, etc.), whose
// frontend contract remains identical to production.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! lisun_is_adjusted_ui_page() ) {
		return;
	}
	$path = get_theme_file_path( 'css/forms-unify.css' );
	wp_enqueue_style(
		'lisun-components-unified',
		get_theme_file_uri( 'css/forms-unify.css' ),
		array(),
		file_exists( $path ) ? filemtime( $path ) : false,
		'all'
	);
}, 999 );

// Final shared allocation contract for narrow captcha rows. Kept separate from
// the legacy bridge above so future component work does not require adding more
// specificity to forms-unify.css.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! lisun_is_adjusted_ui_page() ) {
		return;
	}
	$path = get_theme_file_path( 'css/captcha-row-convergence.css' );
	$dependencies = array( 'lisun-components-unified' );
	wp_enqueue_style(
		'lisun-captcha-row-convergence',
		get_theme_file_uri( 'css/captcha-row-convergence.css' ),
		$dependencies,
		file_exists( $path ) ? filemtime( $path ) : false,
		'all'
	);
}, 1000 );

// Keep placeholder typography identical to the 13px product-detail baseline on
// every page that renders WPForms. This changes only ::placeholder text; each
// page family retains its existing field dimensions, padding and input value size.
add_action( 'wp_enqueue_scripts', function () {
	$path = get_theme_file_path( 'css/wpforms-placeholder-unify.css' );
	wp_enqueue_style(
		'lisun-wpforms-placeholder-unified',
		get_theme_file_uri( 'css/wpforms-placeholder-unify.css' ),
		array(),
		file_exists( $path ) ? filemtime( $path ) : false,
		'all'
	);
}, 1001 );

// Keep the four editorial detail families on the same desktop/tablet sidebar
// grid as Product detail. Mobile remains governed by each template's existing
// single-column rules.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( array( 'applications', 'standards', 'cases', 'news' ) ) ) {
		return;
	}

	$path = get_theme_file_path( 'css/detail-sidebar-convergence.css' );
	wp_enqueue_style(
		'lisun-detail-sidebar-convergence',
		get_theme_file_uri( 'css/detail-sidebar-convergence.css' ),
		array(),
		file_exists( $path ) ? filemtime( $path ) : false,
		'all'
	);
}, 1002 );

// Match captcha equation spacing and control widths to each language's live
// Product-detail baseline on the four sibling detail families.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( array( 'applications', 'standards', 'cases', 'news' ) ) ) {
		return;
	}

	$path = get_theme_file_path( 'css/detail-captcha-parity.css' );
	wp_enqueue_style(
		'lisun-detail-captcha-parity',
		get_theme_file_uri( 'css/detail-captcha-parity.css' ),
		array( 'lisun-detail-sidebar-convergence' ),
		file_exists( $path ) ? filemtime( $path ) : false,
		'all'
	);
}, 1003 );

// 2026-10-13: The homepage has no pagination or TOC, so avoid loading these
// plugin styles there while keeping them available on the pages that use them.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() && ! is_home() ) {
		return;
	}

	foreach ( array( 'wp-pagenavi-css', 'global-toc-new2-css-css' ) as $style_handle ) {
		wp_dequeue_style( $style_handle );
		wp_deregister_style( $style_handle );
	}
}, 100 );

// WPForms Layout 字段（First/Family Name）：关闭默认 600px 以下堆成单列的响应式规则，
// 布局完全交给主题 CSS 控制（桌面两列、移动端单列并对齐）。
add_filter( 'wpforms_frontend_enqueue_css_layout_field_viewport_breakpoint', function () {
	return 1;
} );

// tag 归档页与分页（page/2 之后）noindex，避免薄标签页截胡型号词、浪费抓取预算
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_tag() || is_paged() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );

// 禁用作者归档页（避免暴露 root 等账号名；author-sitemap 建议在 Rank Math 一并关闭）


// 归档/分类分页（用于 WP_Query 自定义查询）
function lisun_archive_pagination( $query = null ) {
	$query = $query ?: $GLOBALS['wp_query'];
	$paged = max( 1, get_query_var( 'paged' ) );
	$links = paginate_links( array(
		'total'     => $query->max_num_pages,
		'current'   => $paged,
		'prev_text' => lisun_theme_text( 'Prev' ),
		'next_text' => lisun_theme_text( 'Next' ),
	) );
	if ( $links ) {
		echo '<nav class="navigation pagination" aria-label="' . esc_attr__( 'Posts pagination', 'lisun' ) . '">';
		echo '<h2 class="screen-reader-text">' . esc_html__( 'Posts pagination', 'lisun' ) . '</h2>';
		echo '<div class="nav-links">' . $links . '</div>';
		echo '</nav>';
	}
}
// 表单提交后把邮箱/电话写入短时 Cookie（供 thank-you 页读取并给 GTM 抓取，读取后即失效）
add_action( 'wpforms_process_complete', function ( $fields, $entry_id, $form_data ) {
	if ( ! is_array( $fields ) ) {
		return;
	}
	$email = isset( $fields[5]['value'] ) ? trim( (string) $fields[5]['value'] ) : '';
	$phone = isset( $fields[6]['value'] ) ? trim( (string) $fields[6]['value'] ) : '';
	// 兜底：按字段类型扫描（应对字段 ID 变化）
	if ( ! $email || ! $phone ) {
		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) ) { continue; }
			$type  = isset( $field['type'] ) ? $field['type'] : '';
			$value = isset( $field['value'] ) ? trim( (string) $field['value'] ) : '';
			if ( ! $value ) { continue; }
			if ( ! $email && 'email' === $type ) { $email = $value; }
			if ( ! $phone && 'phone' === $type ) { $phone = $value; }
		}
	}
	if ( $email ) {
		setcookie( 'lisun_thank_email', $email, array(
			'expires'  => time() + 600,
			'path'     => COOKIEPATH,
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		) );
	}
	if ( $phone ) {
		setcookie( 'lisun_thank_phone', $phone, array(
			'expires'  => time() + 600,
			'path'     => COOKIEPATH,
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		) );
	}
}, 10, 3 );
add_action( 'template_redirect', function () {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );


// 2026-11-24 14:50 CST: tag 归档的查询参数收敛到一处。主查询（决定 page/N 是 200 还是
// 404，靠的是它的 max_num_pages）和 tag.php 的渲染查询必须是同一份 post_type 和每页数，
// 否则两套查询会算出不同的总页数：后台 posts_per_page 是 9、模板写死 12 时，23 篇文章的
// 主查询认为有 3 页、模板只渲染 2 页，page/3 就成了 200 + "No posts found" 的空页。
if ( ! function_exists( 'lisun_tag_post_types' ) ) {
	function lisun_tag_post_types() {
		return array( 'news', 'products', 'applications', 'standards', 'cases' );
	}
}
if ( ! function_exists( 'lisun_tag_posts_per_page' ) ) {
	function lisun_tag_posts_per_page() {
		return 12;
	}
}

// 2026-11-23 09:50 CST: Fix tag archive pagination 404. tag.php renders its own
// WP_Query across 5 post types, but the main tag query only looks for the default
// 'post' type. When a tag has no plain posts, page/2+ makes the main query empty
// and WordPress serves a 404 template even though the custom query has results.
// Align the main query post types with the template so paged tag URLs resolve.
add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_tag() ) {
		return;
	}
	$query->set( 'post_type', lisun_tag_post_types() );
	// 2026-11-24 14:50 CST: 每页数决定 max_num_pages，必须和模板一致；
	// 排序也一并锁死，避免后台改排序影响分页边界。
	$query->set( 'posts_per_page', lisun_tag_posts_per_page() );
	$query->set( 'orderby', 'date' );
	$query->set( 'order', 'DESC' );
} );

// Preload the icon font so breadcrumb glyphs do not swap in late and shift the page (CLS).
add_action( 'wp_head', function () {
	echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'fonts/fontawesome-webfont.woff2' ) ) . '?v=4.7.0" as="font" type="font/woff2" crossorigin>' . "\n";
}, 1 ); // lisun_font_preload
