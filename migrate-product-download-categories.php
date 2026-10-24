<?php
/**
 * One-time WP-CLI migration for product download categories.
 *
 * Usage (from the WordPress document root):
 *   wp eval-file wp-content/themes/lisun/migrate-product-download-categories.php
 *   wp eval-file wp-content/themes/lisun/migrate-product-download-categories.php execute
 *   wp eval-file wp-content/themes/lisun/migrate-product-download-categories.php execute force
 *
 * The default mode is a dry run. Existing valid manual categories are kept;
 * The `force` argument reclassifies every row from its title.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	wp_die( 'This migration must be run with WP-CLI.' );
}

if ( ! function_exists( 'get_field' ) || ! function_exists( 'update_sub_field' ) ) {
	WP_CLI::error( 'ACF is not loaded or update_sub_field() is unavailable. Run this after ACF has been activated.' );
}

if ( ! function_exists( 'lisun_migrate_download_category_from_title' ) ) {
	/**
	 * Classify English and Chinese download titles using the same precedence as
	 * the frontend: certificate, standards, test report, brochure, then other.
	 */
	function lisun_migrate_download_category_from_title( $title ) {
		$text = strtolower( wp_strip_all_tags( (string) $title ) );

		$certificate_keywords = array( 'calibrate certificate', 'certificate', '校准证书', '校准', '证书' );
		$standards_keywords   = array( 'free download', 'standards', 'standard', '免费下载', '免费 下载', '标准' );
		$test_report_keywords = array( 'test report', 'report', '测试报告', '检测报告', '报告' );
		$brochure_keywords    = array( 'brochure', '宣传册', '产品手册', '手册', '产品目录' );

		foreach ( $certificate_keywords as $keyword ) {
			if ( false !== strpos( $text, strtolower( $keyword ) ) ) {
				return 'calibrate_certificate';
			}
		}
		foreach ( $standards_keywords as $keyword ) {
			if ( false !== strpos( $text, strtolower( $keyword ) ) ) {
				return 'standards';
			}
		}
		foreach ( $test_report_keywords as $keyword ) {
			if ( false !== strpos( $text, strtolower( $keyword ) ) ) {
				return 'test_report';
			}
		}
		foreach ( $brochure_keywords as $keyword ) {
			if ( false !== strpos( $text, strtolower( $keyword ) ) ) {
				return 'brochure';
			}
		}

		return 'other';
	}
}

$cli_args = isset( $args ) && is_array( $args ) ? $args : array();
if ( empty( $cli_args ) && isset( $argv ) && is_array( $argv ) ) {
	$cli_args = $argv;
}
$cli_args = array_map(
	function ( $arg ) {
		return ltrim( (string) $arg, '-' );
	},
	$cli_args
);
$execute  = in_array( 'execute', $cli_args, true );
$force    = in_array( 'force', $cli_args, true );

$valid_categories = array( 'brochure', 'test_report', 'calibrate_certificate', 'standards', 'other' );
$sample_product_ids = get_posts(
	array(
		'post_type'      => 'products',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	)
);
$sample_product_id = ! empty( $sample_product_ids ) ? (int) $sample_product_ids[0] : 0;
$download_field    = get_field_object( 'product-download', $sample_product_id, false, false );
$category_exists  = false;

if ( is_array( $download_field ) && ! empty( $download_field['sub_fields'] ) ) {
	foreach ( $download_field['sub_fields'] as $sub_field ) {
		if ( isset( $sub_field['name'] ) && 'product-download-category' === $sub_field['name'] ) {
			$category_exists = true;
			break;
		}
	}
}

if ( ! $category_exists ) {
	WP_CLI::error( '未找到 ACF 子字段 product-download-category。请先在 product-download 重复器中创建该 Select 字段。' );
}

WP_CLI::log( $execute ? '执行模式：将写入分类。' : '预览模式：不会写入任何数据。需要追加 execute 才会写入。' );
WP_CLI::log( '安全版本 v3：仅更新 product-download-category，不会重写 product-download-item 文件字段。' );
if ( $force ) {
	WP_CLI::log( '--force：现有分类也会按标题重新识别。' );
}

$query_args = array(
	'post_type'      => 'products',
	'post_status'    => 'any',
	'posts_per_page' => 100,
	'paged'          => 1,
	'fields'         => 'ids',
	'orderby'        => 'ID',
	'order'          => 'ASC',
);

$changed_posts = 0;
$changed_rows  = 0;
$skipped_rows  = 0;

do {
	$query = new WP_Query( $query_args );

	foreach ( $query->posts as $post_id ) {
		// Read and update only the title/category subfields inside the ACF
		// repeater loop. Never load or write the file subfield here.
		if ( ! have_rows( 'product-download', $post_id ) ) {
			continue;
		}

		$post_changed = false;
		$row_number   = 0;
		while ( have_rows( 'product-download', $post_id ) ) {
			the_row();
			$row_number++;

			$current_category = sanitize_key( (string) get_sub_field( 'product-download-category', false ) );
			if ( ! $force && in_array( $current_category, $valid_categories, true ) ) {
				$skipped_rows++;
				continue;
			}

			$title    = get_sub_field( 'product-download-title', false );
			$category = lisun_migrate_download_category_from_title( $title );
			if ( $current_category === $category ) {
				$skipped_rows++;
				continue;
			}

			if ( ! $execute ) {
				$post_changed = true;
				$changed_rows++;
				WP_CLI::log( sprintf( '#%d row %d: %s => %s', $post_id, $row_number, trim( wp_strip_all_tags( (string) $title ) ), $category ) );
				continue;
			}

			$updated = update_sub_field( 'product-download-category', $category );
			if ( false === $updated ) {
				WP_CLI::warning( sprintf( '产品 #%d 第 %d 行分类写入失败，文件字段未被修改。', $post_id, $row_number ) );
				continue;
			}

			$post_changed = true;
			$changed_rows++;
			WP_CLI::log( sprintf( '#%d row %d: %s => %s', $post_id, $row_number, trim( wp_strip_all_tags( (string) $title ) ), $category ) );
		}

		if ( $post_changed ) {
			$changed_posts++;
		}
	}

	$query_args['paged']++;
	wp_reset_postdata();
} while ( $query->max_num_pages >= $query_args['paged'] );

WP_CLI::success( sprintf( '%s：%d 个产品，%d 条下载记录，跳过 %d 条。', $execute ? '迁移完成' : '预览完成', $changed_posts, $changed_rows, $skipped_rows ) );
