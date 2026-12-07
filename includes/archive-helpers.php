<?php
/**
 * Shared renderer for the Products, Applications and Standards archives.
 *
 * Each archive keeps a dedicated WordPress template entry point and passes
 * its SEO, asset, query and ACF image differences into this renderer.
 *
 * @package Lisun
 * @since   2026-10-12
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lisun_archive_image_url' ) ) {
	/**
	 * Resolve the configured ACF archive image into a URL.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $config  Image field configuration.
	 * @return string
	 */
	function lisun_archive_image_url( $post_id, $config ) {
		$config = wp_parse_args(
			$config,
			array(
				'field'    => '',
				'subfield' => '',
				'size'     => 'medium',
				'fallback' => '/wp-content/themes/lisun/img/default-180x110.jpg',
			)
		);

		$value = $config['field'] ? get_field( $config['field'], $post_id ) : null;
		if ( $config['subfield'] ) {
			$value = is_array( $value ) && ! empty( $value[0][ $config['subfield'] ] )
				? $value[0][ $config['subfield'] ]
				: null;
		}

		$url = '';
		if ( is_array( $value ) ) {
			if ( ! empty( $value['sizes'][ $config['size'] ] ) ) {
				$url = $value['sizes'][ $config['size'] ];
			} elseif ( ! empty( $value['url'] ) ) {
				$url = $value['url'];
			} elseif ( ! empty( $value['ID'] ) ) {
				$url = wp_get_attachment_image_url( (int) $value['ID'], $config['size'] );
			}
		} elseif ( is_numeric( $value ) ) {
			$url = wp_get_attachment_image_url( (int) $value, $config['size'] );
		} elseif ( is_string( $value ) ) {
			$url = $value;
		}

		return $url ? $url : $config['fallback'];
	}
}

if ( ! function_exists( 'lisun_render_archive_page' ) ) {
	/**
	 * Render a configured post-type archive without changing its public URL.
	 *
	 * @param array $args Archive-specific settings.
	 * @return void
	 */
function lisun_render_archive_page( $args ) {
	// Archive headings are theme-owned labels; content and SEO descriptions stay as authored.
	if ( isset( $args['heading'] ) ) {
		$args['heading'] = lisun_theme_text( $args['heading'] );
	}
		global $wp_query;

		$args = wp_parse_args(
			$args,
			array(
				'heading'          => '',
				'document_title'   => '',
				'document_title_exact' => false,
				'description'      => '',
				'description_suffix' => '',
				'append_description_context' => true,
				'keywords'         => '',
				'keywords_suffix'  => '',
				'append_keywords_context' => true,
				'base_stylesheet'  => '',
				'stylesheet'       => '',
				'post_stylesheet'  => '',
				'script'           => '',
				'wrapper_class'    => '',
				'post_type'        => '',
				'order_meta'       => '',
				'posts_per_page'   => null,
				'intro'            => '',
				'intro_zh'         => null,
				'intro_above_layout' => false,
				'breadcrumb_parent_label' => '',
				'breadcrumb_parent_url'   => '',
				'link_class'       => '',
				'title_meta_field' => '',
				'image'            => array(),
			)
		);

		$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		$query_args = array(
			'meta_key' => $args['order_meta'],
			'orderby'  => 'meta_value_num',
			'order'    => 'ASC',
			'post_type' => $args['post_type'],
			'paged'    => $paged,
		);
		if ( null !== $args['posts_per_page'] ) {
			$query_args['posts_per_page'] = (int) $args['posts_per_page'];
		}
		if ( isset( $wp_query->query ) && is_array( $wp_query->query ) ) {
			$query_args = array_merge( $query_args, $wp_query->query );
		}

		$archive_query = new WP_Query( $query_args );
		$archive_intro = ( 'zh' === lisun_theme_language() && null !== $args['intro_zh'] )
			? $args['intro_zh']
			: $args['intro'];
		$is_zh               = ( 'zh' === lisun_theme_language() );
		$html_lang           = $is_zh ? 'zh-cmn-Hans' : 'en';
		$description_content = trim( $args['description'] . ( $args['append_description_context'] ? ' ' . ( $args['description_suffix'] ? $args['description_suffix'] : wp_title( '', false ) ) : '' ) );
		$keywords_content    = trim( $args['keywords'] . ( $args['append_keywords_context'] ? ' ' . ( $args['keywords_suffix'] ? $args['keywords_suffix'] : wp_title( '', false ) ) : '' ) );
		if ( $args['document_title_exact'] && $args['document_title'] ) {
			$document_title = $args['document_title'];
		} elseif ( $is_zh ) {
			$document_title = trim( wp_title( '', false ) . ' - ' . get_bloginfo( 'name' ) );
		} else {
			$document_title = trim( $args['document_title'] . ' ' . wp_title( '', false ) );
		}

		$archive_stylesheet_url = '';
		if ( $args['stylesheet'] ) {
			$archive_stylesheet_path  = (string) $args['stylesheet'];
			$archive_stylesheet_name  = basename( (string) parse_url( $archive_stylesheet_path, PHP_URL_PATH ) );
			$archive_stylesheet_query = (string) parse_url( $archive_stylesheet_path, PHP_URL_QUERY );
			// When no explicit query is supplied, use the active theme file mtime.
			if ( '' === $archive_stylesheet_query ) {
				$archive_asset_name      = $is_zh ? $archive_stylesheet_name : 'en-' . $archive_stylesheet_name;
				$archive_asset_path      = get_theme_file_path( 'css/' . $archive_asset_name );
				$archive_stylesheet_query = file_exists( $archive_asset_path ) ? 'v' . filemtime( $archive_asset_path ) : '20261023-archive-css1';
			}
			$archive_stylesheet_url = lisun_theme_css_url( $archive_stylesheet_name, $archive_stylesheet_query );
		}
		?>
<!doctype html>

<html lang="<?php echo esc_attr( $html_lang ); ?>">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">

    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">

    <title><?php echo esc_html( $document_title ); ?></title>

<?php if ( ! $is_zh && $args['keywords'] ) : ?>
    <meta name="keywords" content="<?php echo esc_attr( $keywords_content ); ?>">
<?php endif; ?>
    <meta name="description" content="<?php echo esc_attr( $description_content ); ?>">
<?php if ( $is_zh && $args['keywords'] ) : ?>
    <meta name="keywords" content="<?php echo esc_attr( $keywords_content ); ?>">
<?php endif; ?>
<?php if ( $args['base_stylesheet'] ) : ?>
    <link rel="stylesheet" href="<?php echo esc_url( $args['base_stylesheet'] ); ?>" media="all">
<?php endif; ?>
<?php if ( $archive_stylesheet_url ) : ?>
    <link rel="stylesheet" href="<?php echo esc_url( $archive_stylesheet_url ); ?>" media="all">
<?php endif; ?>
<?php if ( $args['post_stylesheet'] ) : ?>
    <link rel="stylesheet" href="<?php echo esc_url( $args['post_stylesheet'] ); ?>" media="all">
<?php endif; ?>
    <script src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>

<?php wp_head(); ?>
</head>
<body>
	<?php require get_template_directory() . '/nav.php'; ?>

	<div class="out_wrap breadcrumb_info">
		<div class="content_wrap">
			<a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
			<?php if ( $args['breadcrumb_parent_label'] ) : ?>
				<a class="fa" href="<?php echo esc_url( $args['breadcrumb_parent_url'] ? $args['breadcrumb_parent_url'] : '#' ); ?>"><?php echo esc_html( lisun_theme_text( $args['breadcrumb_parent_label'] ) ); ?></a>
			<?php endif; ?>
			<h1><?php echo esc_html( $args['heading'] ); ?></h1>
			<div class="clearfix"></div>
		</div>
	</div>

	<div class="out_wrap left_right_wrap <?php echo esc_attr( $args['wrapper_class'] ); ?>">
		<div class="content_wrap">
			<?php if ( $args['intro_above_layout'] && $archive_intro ) : ?>
				<div class="archive_intro"><?php echo wp_kses_post( $archive_intro ); ?></div>
			<?php endif; ?>
			<div class="right_wrap">
				<?php if ( ! $args['intro_above_layout'] && $archive_intro ) : ?>
					<div class="archive_intro"><?php echo wp_kses_post( $archive_intro ); ?></div>
				<?php endif; ?>
				<?php if ( $archive_query->have_posts() ) : ?>
					<?php while ( $archive_query->have_posts() ) : $archive_query->the_post(); ?>
						<?php
						$image_url = lisun_archive_image_url( get_the_ID(), $args['image'] );
						$title_prefix = $args['title_meta_field'] ? get_field( $args['title_meta_field'], get_the_ID() ) : '';
						?>
						<div class="list">
							<a<?php echo $args['link_class'] ? ' class="' . esc_attr( $args['link_class'] ) . '"' : ''; ?> href="<?php the_permalink(); ?>">
								<?php if ( 0 === $archive_query->current_post ) : ?><img alt="<?php echo esc_attr( get_the_title() ); ?>" src="<?php echo esc_url( $image_url ); ?>" loading="eager" fetchpriority="high" decoding="async"><?php else : ?><img alt="<?php echo esc_attr( get_the_title() ); ?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url( $image_url ); ?>"><?php endif; ?>
							</a>
						<h3>
								<a href="<?php the_permalink(); ?>">
									<?php if ( $title_prefix ) : ?><?php echo esc_html( $title_prefix ); ?> <?php endif; ?><?php the_title(); ?>
								</a>
						</h3>
						</div>
					<?php endwhile; ?>
				<?php endif; ?>
				<?php wp_reset_postdata(); ?>
				<?php lisun_archive_pagination( $archive_query ); ?>
			</div>

			<?php lisun_detail_sidebar( array( 'show_image' => false ) ); ?>
			<div class="clearfix"></div>
		</div>
	</div>

	<?php if ( $args['script'] ) : ?>
		<script src="<?php echo esc_url( $args['script'] ); ?>"></script>
	<?php endif; ?>
	<?php get_footer(); ?>
	<?php
	}
}
