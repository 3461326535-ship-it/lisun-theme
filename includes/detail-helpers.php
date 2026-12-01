<?php
/**
 * Shared helpers for the detail (single) templates.
 *
 * Extracted from single-products.php / single-cases.php / single-applications.php /
 * single-news.php to remove duplicated functions and the duplicated left/right
 * sidebar markup (image [+ thumbnails] + enquiry form + share buttons).
 *
 * @package lisun
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/* --------------------------------------------------------------------------
 * 1. Content / text helpers
 * ------------------------------------------------------------------------ */

if ( ! function_exists( 'lisun_lazy_content' ) ) {
	/**
	 * Rewrite `src=` attributes into a 1px placeholder + `data-src=`,
	 * keeping YouTube iframe src attributes intact.
	 *
	 * @param string $content Raw HTML content.
	 * @return string
	 */
	function lisun_lazy_content( $content ) {
		return preg_replace_callback(
			'/<img\b([^>]*?)\s+src=(["\'])(?!data:)(.*?)\2([^>]*)>/i',
			function ( $matches ) {
				// Match production's lazy markup: keep the intrinsic image ratio
				// available through srcset even while src is a 1px placeholder.
				$attrs = $matches[1] . ' src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" data-src="' . esc_url( $matches[3] ) . '"' . $matches[4];
				if ( false === stripos( $attrs, ' srcset=' ) && preg_match( '/\swidth=["\'](\d+)["\']/i', $attrs, $width_match ) ) {
					$attrs .= ' srcset="' . esc_url( $matches[3] ) . ' ' . absint( $width_match[1] ) . 'w"';
				}
				return '<img' . $attrs . '>';
			},
			(string) $content
		);
	}
}

if ( ! function_exists( 'lisun_truncate_text' ) ) {
	/**
	 * Trim a text block to $length characters, breaking on a word boundary.
	 *
	 * @param string $text   Text to truncate.
	 * @param int    $length Maximum characters.
	 * @return string
	 */
	function lisun_truncate_text( $text, $length = 120 ) {
		$text = wp_strip_all_tags( $text );
		$text = trim( $text );
		if ( mb_strlen( $text ) <= $length ) {
			return $text;
		}
		$truncated  = mb_substr( $text, 0, $length );
		$last_space = mb_strrpos( $truncated, ' ' );
		if ( $last_space !== false ) {
			$truncated = mb_substr( $truncated, 0, $last_space );
		}
		return $truncated . '...';
	}
}

/* --------------------------------------------------------------------------
 * 2. Sidebar enquiry form (WPForms)
 * ------------------------------------------------------------------------ */

if ( ! function_exists( 'lisun_sidebar_wpforms' ) ) {
	/**
	 * Render the sidebar WPForms form, moving the submit container into the
	 * captcha field so captcha + submit button share one row.
	 *
	 * Kept as a server-side DOM transform so the layout is correct without
	 * relying on JavaScript.
	 *
	 * @param int $form_id WPForms form ID.
	 * @return string
	 */
	function lisun_sidebar_wpforms( $form_id = 0 ) {
		$form_id = $form_id ? absint( $form_id ) : lisun_theme_form_id( 'message' );
		$html = do_shortcode( '[wpforms id="' . intval( $form_id ) . '"]' );
		if ( ! $html || ! class_exists( 'DOMDocument' ) ) {
			return $html;
		}

		$previous = libxml_use_internal_errors( true );
		$dom      = new DOMDocument( '1.0', 'UTF-8' );
		$dom->loadHTML( '<?xml encoding="UTF-8"><div id="lisun-wpforms-wrap">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$xpath        = new DOMXPath( $dom );
		$captcha_nodes = $xpath->query( "//*[contains(concat(' ', normalize-space(@class), ' '), ' wpforms-field-captcha ')]" );
		$submit_nodes  = $xpath->query( "//*[contains(concat(' ', normalize-space(@class), ' '), ' wpforms-submit-container ')]" );
		if ( $captcha_nodes->length && $submit_nodes->length ) {
			$captcha = $captcha_nodes->item( $captcha_nodes->length - 1 );
			$submit  = $submit_nodes->item( 0 );
			if ( $submit->parentNode !== $captcha ) {
				$captcha->appendChild( $submit );
			}
		}

		$wrap = $dom->getElementById( 'lisun-wpforms-wrap' );
		if ( ! $wrap ) {
			return $html;
		}
		$output = '';
		foreach ( $wrap->childNodes as $child ) {
			$output .= $dom->saveHTML( $child );
		}
		return $output;
	}
}

/* --------------------------------------------------------------------------
 * 3. Related-content tab helpers
 * ------------------------------------------------------------------------ */

if ( ! function_exists( 'lisun_infer_related_post_type' ) ) {
	/**
	 * Infer the related post type from a field/label string.
	 *
	 * @param string $text Field name + label.
	 * @return string
	 */
	function lisun_infer_related_post_type( $text ) {
		$text = strtolower( (string) $text );
		if ( strpos( $text, 'product' ) !== false ) {
			return 'products';
		}
		if ( strpos( $text, 'standard' ) !== false ) {
			return 'standards';
		}
		if ( strpos( $text, 'case' ) !== false || strpos( $text, 'installation' ) !== false ) {
			return 'cases';
		}
		if ( strpos( $text, 'application' ) !== false ) {
			return 'applications';
		}
		if ( strpos( $text, 'news' ) !== false || strpos( $text, 'article' ) !== false || strpos( $text, 'technical' ) !== false ) {
			return 'news';
		}
		return '';
	}
}

if ( ! function_exists( 'lisun_normalize_related_ids' ) ) {
	/**
	 * Normalize an ACF related-field value (objects, IDs, or a single value)
	 * into an array of unique integer IDs.
	 *
	 * @param mixed $items ACF field value.
	 * @return int[]
	 */
	function lisun_normalize_related_ids( $items ) {
		$ids = array();
		if ( empty( $items ) ) {
			return $ids;
		}
		if ( ! is_array( $items ) ) {
			$items = array( $items );
		}
		foreach ( $items as $item ) {
			$id = 0;
			if ( is_object( $item ) && ! empty( $item->ID ) ) {
				$id = intval( $item->ID );
			} elseif ( is_numeric( $item ) ) {
				$id = intval( $item );
			}
			if ( $id && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}
}

if ( ! function_exists( 'lisun_get_same_tag_related_ids' ) ) {
	/**
	 * Return IDs of $post_type posts sharing a term slug with the current post.
	 *
	 * @param string $post_type Target post type.
	 * @return int[]
	 */
	function lisun_get_same_tag_related_ids( $post_type ) {
		$post_type = sanitize_key( $post_type );
		if ( ! $post_type ) {
			return array();
		}

		$current_id         = get_the_ID();
		$current_taxonomies = get_object_taxonomies( get_post_type( $current_id ) );
		$current_term_slugs = array();
		foreach ( (array) $current_taxonomies as $taxonomy ) {
			$terms = wp_get_post_terms( $current_id, $taxonomy, array( 'fields' => 'slugs' ) );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				$current_term_slugs = array_merge( $current_term_slugs, $terms );
			}
		}
		$current_term_slugs = array_values( array_unique( array_filter( $current_term_slugs ) ) );
		if ( empty( $current_term_slugs ) ) {
			return array();
		}

		$target_taxonomies = get_object_taxonomies( $post_type );
		if ( empty( $target_taxonomies ) ) {
			return array();
		}

		$tax_query = array( 'relation' => 'OR' );
		foreach ( (array) $target_taxonomies as $taxonomy ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $current_term_slugs,
				'operator' => 'IN',
			);
		}

		$exclude = ( $post_type === get_post_type( $current_id ) ) ? array( $current_id ) : array();
		return get_posts(
			array(
				'posts_per_page' => -1,
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'post__not_in'   => $exclude,
				'tax_query'      => $tax_query,
			)
		);
	}
}

if ( ! function_exists( 'lisun_build_related_tabs' ) ) {
	/**
	 * Build the ordered list of related-content tabs from ACF `related_*` fields.
	 *
	 * @param int|null $post_id Post ID (defaults to current).
	 * @return array[] Each entry: name, label, value (IDs).
	 */
	function lisun_build_related_tabs( $post_id = null ) {
		$post_id = $post_id ? intval( $post_id ) : get_the_ID();

		$acf_objects = function_exists( 'get_field_objects' ) ? get_field_objects( $post_id ) : array();
		$related_tabs = array();
		if ( ! empty( $acf_objects ) && is_array( $acf_objects ) ) {
			foreach ( $acf_objects as $field ) {
				$field_name  = isset( $field['name'] ) ? $field['name'] : '';
				$field_value = isset( $field['value'] ) ? $field['value'] : null;
				if ( ! $field_name || ! preg_match( '/^related[-_]/i', $field_name ) ) {
					continue;
				}
				$base_label = ! empty( $field['label'] ) ? $field['label'] : $field_name;
				$base_label = preg_replace( '/^related[-_\s]*/i', '', $base_label );
				$base_label = ucwords( strtolower( str_replace( array( '-', '_' ), ' ', $base_label ) ) );
				if ( $base_label === '' ) {
					$base_label = 'Related';
				}
				$related_post_type = lisun_infer_related_post_type( $field_name . ' ' . $base_label );
				$manual_ids        = lisun_normalize_related_ids( $field_value );
				$same_tag_ids      = $related_post_type ? lisun_get_same_tag_related_ids( $related_post_type ) : array();
				$merged_ids        = array_values( array_unique( array_merge( $manual_ids, $same_tag_ids ) ) );
				if ( empty( $merged_ids ) ) {
					continue;
				}
				$related_tabs[] = array(
					'name'  => $field_name,
					'label' => $base_label,
					'value' => $merged_ids,
				);
			}
		}

		usort(
			$related_tabs,
			function ( $a, $b ) {
				$priority_map = array(
					'products'     => 0,
					'product'      => 0,
					'applications' => 1,
					'application'  => 1,
					'standards'    => 2,
					'standard'     => 2,
				);
				$a_key = strtolower( isset( $a['label'] ) ? $a['label'] : ( isset( $a['name'] ) ? $a['name'] : '' ) );
				$b_key = strtolower( isset( $b['label'] ) ? $b['label'] : ( isset( $b['name'] ) ? $b['name'] : '' ) );
				$a_priority = isset( $priority_map[ $a_key ] ) ? $priority_map[ $a_key ] : 3;
				$b_priority = isset( $priority_map[ $b_key ] ) ? $priority_map[ $b_key ] : 3;
				if ( $a_priority === $b_priority ) {
					return strcmp( $a_key, $b_key );
				}
				return ( $a_priority < $b_priority ) ? -1 : 1;
			}
		);

		return $related_tabs;
	}
}

if ( ! function_exists( 'lisun_normalize_detail_related_tabs' ) ) {
	/**
	 * Keep a detail page's related tabs within its canonical type whitelist and order.
	 *
	 * @param array $tabs          Related tabs produced by lisun_build_related_tabs().
	 * @param array $allowed_types Ordered related post-type keys allowed on this page.
	 * @return array
	 */
	function lisun_normalize_detail_related_tabs( $tabs, $allowed_types ) {
		// 2026-11-17 15:35 CST: Standardize all detail tab components and prevent a page's own content type leaking back in through generic ACF fields.
		$grouped = array();
		foreach ( (array) $tabs as $tab ) {
			$type = lisun_infer_related_post_type( ( isset( $tab['name'] ) ? $tab['name'] : '' ) . ' ' . ( isset( $tab['label'] ) ? $tab['label'] : '' ) );
			if ( ! $type || ! in_array( $type, $allowed_types, true ) ) {
				continue;
			}
			if ( ! isset( $grouped[ $type ] ) ) {
				$grouped[ $type ] = array();
			}
			$grouped[ $type ] = array_merge( $grouped[ $type ], lisun_normalize_related_ids( isset( $tab['value'] ) ? $tab['value'] : array() ) );
		}

		$normalized = array();
		foreach ( $allowed_types as $type ) {
			$ids = isset( $grouped[ $type ] ) ? array_values( array_unique( $grouped[ $type ] ) ) : array();
			if ( ! $ids ) {
				continue;
			}
			$normalized[] = array(
				'name'  => 'related-' . $type,
				'label' => $type,
				'value' => $ids,
			);
		}

		return $normalized;
	}
}

if ( ! function_exists( 'lisun_render_related_image' ) ) {
	/**
	 * Resolve the thumbnail URL for a related post of any supported type.
	 *
	 * @param int $post_id Related post ID.
	 * @return string
	 */
	function lisun_render_related_image( $post_id ) {
		$post_type = get_post_type( $post_id );
		$image     = '';

		// First image of the ACF image field keyed by post type.
		$image_field = '';
		if ( $post_type === 'products' ) {
			$image_field = 'product-image';
		} elseif ( $post_type === 'standards' ) {
			$image_field = 'standards-image';
		} elseif ( $post_type === 'applications' ) {
			$image_field = 'application-image';
		} elseif ( $post_type === 'cases' ) {
			$image_field = 'cases-image';
		} elseif ( $post_type === 'news' ) {
			$image_field = 'news-image';
		}

		if ( $image_field ) {
			$image_data = get_field( $image_field, $post_id );
			// Products store a repeater (array of rows); others store a single image array.
			if ( $post_type === 'products' && ! empty( $image_data[0]['product-image-item'] ) ) {
				$image_data = $image_data[0]['product-image-item'];
			}
			if ( ! empty( $image_data['sizes']['medium'] ) ) {
				$image = $image_data['sizes']['medium'];
			} elseif ( ! empty( $image_data['sizes']['medium_large'] ) ) {
				$image = $image_data['sizes']['medium_large'];
			} elseif ( ! empty( $image_data['url'] ) ) {
				$image = $image_data['url'];
			}
		}

		if ( empty( $image ) ) {
			$image = '/wp-content/themes/lisun/img/default-100x100.jpg';
		}
		return $image;
	}
}

if ( ! function_exists( 'lisun_render_tab_icon' ) ) {
	/**
	 * Return the SVG icon markup for a related tab by name.
	 *
	 * @param string $name Tab name / label.
	 * @return string
	 */
	function lisun_render_tab_icon( $name ) {
		$name = strtolower( $name );
		if ( strpos( $name, 'standard' ) !== false ) {
			return '<svg class="tab-icon" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
		}
		if ( strpos( $name, 'application' ) !== false ) {
			return '<svg class="tab-icon" viewBox="0 0 24 24"><path d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>';
		}
		if ( strpos( $name, 'product' ) !== false ) {
			return '<svg class="tab-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
		}
		if ( strpos( $name, 'case' ) !== false || strpos( $name, 'installation' ) !== false ) {
			return '<svg class="tab-icon" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>';
		}
		return '<svg class="tab-icon" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>';
	}
}

if ( ! function_exists( 'lisun_get_related_excerpt' ) ) {
	/**
	 * Return a trimmed excerpt for a related post.
	 *
	 * @param int $post_id Related post ID.
	 * @return string
	 */
	function lisun_get_related_excerpt( $post_id ) {
		$excerpt = get_the_excerpt( $post_id );
		if ( ! $excerpt ) {
			$excerpt = wp_strip_all_tags( get_post_field( 'post_content', $post_id ) );
		}
		return wp_trim_words( $excerpt, 26, '...' );
	}
}

if ( ! function_exists( 'lisun_render_related_tab_panel' ) ) {
	/**
	 * Render the panel markup for a single related-content tab.
	 *
	 * @param array $tab Tab entry from lisun_build_related_tabs().
	 * @return void
	 */
	function lisun_render_related_tab_panel( $tab ) {
		$items   = isset( $tab['value'] ) ? $tab['value'] : array();
		if ( ! is_array( $items ) ) {
			$items = array();
		}
		$tab_key = strtolower( $tab['name'] . ' ' . $tab['label'] );
		?>
		<div class="tab_panel" id="<?php echo esc_attr( 'tab-' . sanitize_title( $tab['name'] ) ); ?>">
			<?php if ( strpos( $tab_key, 'standard' ) !== false ) : ?>
				<div class="related_standards">
					<?php
					foreach ( $items as $item ) :
						$item_id = is_object( $item ) ? intval( $item->ID ) : intval( $item );
						if ( ! $item_id ) {
							continue;
						}
						?>
						<div class="standard_item">
							<div><a href="<?php echo esc_url( get_permalink( $item_id ) ); ?>" class="std-title-link"><?php echo esc_html( get_the_title( $item_id ) ); ?></a></div>
							<div class="standard_excerpt"><?php echo esc_html( lisun_get_related_excerpt( $item_id ) ); ?></div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php elseif ( strpos( $tab_key, 'application' ) !== false ) : ?>
				<div class="related_applications">
					<?php
					foreach ( $items as $item ) :
						$item_id = is_object( $item ) ? intval( $item->ID ) : intval( $item );
						if ( ! $item_id ) {
							continue;
						}
						?>
						<div class="application_item">
							<div class="application_thumb">
								<a href="<?php echo esc_url( get_permalink( $item_id ) ); ?>"><img alt="<?php echo esc_attr( get_the_title( $item_id ) ); ?>" src="<?php echo esc_url( lisun_render_related_image( $item_id ) ); ?>" width="400" height="300" loading="lazy" decoding="async"></a>
							</div>
							<div class="application_body">
								<h2><a href="<?php echo esc_url( get_permalink( $item_id ) ); ?>" class="app-title-link"><?php echo esc_html( get_the_title( $item_id ) ); ?></a></h2>
								<p><?php echo esc_html( lisun_get_related_excerpt( $item_id ) ); ?></p>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php elseif ( strpos( $tab_key, 'article' ) !== false || strpos( $tab_key, 'news' ) !== false || strpos( $tab_key, 'technical' ) !== false ) : ?>
				<?php // 2026-11-17 11:58 CST: All bilingual Tech Articles tabs use the product-detail title/date/excerpt card; decorative thumbnails are intentionally omitted. ?>
				<div class="related_cards related_articles related_articles_text">
					<?php
					foreach ( $items as $item ) :
						$item_id = is_object( $item ) ? intval( $item->ID ) : intval( $item );
						if ( ! $item_id ) {
							continue;
						}
						?>
						<article class="related_card article_item">
							<h3><a href="<?php echo esc_url( get_permalink( $item_id ) ); ?>" class="tech-title-link"><?php echo esc_html( get_the_title( $item_id ) ); ?></a></h3>
							<time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d', $item_id ) ); ?>"><?php echo esc_html( get_the_date( 'd M, Y', $item_id ) ); ?></time>
							<p><?php echo esc_html( lisun_get_related_excerpt( $item_id ) ); ?></p>
						</article>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="related_grid">
					<?php
					foreach ( $items as $item ) :
						$item_id = is_object( $item ) ? intval( $item->ID ) : intval( $item );
						if ( ! $item_id ) {
							continue;
						}
						?>
						<div class="related_item">
							<a href="<?php echo esc_url( get_permalink( $item_id ) ); ?>">
								<img alt="<?php echo esc_attr( get_the_title( $item_id ) ); ?>" src="<?php echo esc_url( lisun_render_related_image( $item_id ) ); ?>" width="400" height="400" loading="lazy" decoding="async">
								<h2><?php echo esc_html( get_the_title( $item_id ) ); ?></h2>
							</a>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}

if ( ! function_exists( 'lisun_render_inline_related_products' ) ) {
	/** Render a module's selected products directly after that module's body. */
	function lisun_render_inline_related_products( $product_ids ) {
		$product_ids = lisun_normalize_related_ids( $product_ids );
		if ( ! $product_ids ) {
			return;
		}
		?>
		<div class="inline-related-products">
			<div class="inline-related-products-grid">
				<?php foreach ( $product_ids as $product_id ) : ?>
					<a class="inline-related-product" href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
						<img src="<?php echo esc_url( lisun_render_related_image( $product_id ) ); ?>" alt="<?php echo esc_attr( get_the_title( $product_id ) ); ?>" width="400" height="400" loading="lazy" decoding="async">
						<span><?php echo esc_html( trim( get_field( 'product-no', $product_id ) . ' ' . get_the_title( $product_id ) ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}

/* --------------------------------------------------------------------------
 * 4. Left sidebar (image [+ thumbnails] + form + share)
 * ------------------------------------------------------------------------ */

if ( ! function_exists( 'lisun_resolve_sidebar_image' ) ) {
	/**
	 * Resolve an ACF image value (array or string) into a URL.
	 *
	 * @param mixed  $value   ACF field value.
	 * @param string $fallback Fallback URL.
	 * @return string
	 */
	function lisun_resolve_sidebar_image( $value, $fallback ) {
		$url = '';
		if ( is_array( $value ) ) {
			if ( ! empty( $value['sizes']['large'] ) ) {
				$url = $value['sizes']['large'];
			} elseif ( ! empty( $value['url'] ) ) {
				$url = $value['url'];
			}
		} elseif ( is_string( $value ) && $value ) {
			$url = $value;
		}
		return $url ? $url : $fallback;
	}
}

if ( ! function_exists( 'lisun_detail_sidebar' ) ) {
	/**
	 * Render the shared left sidebar for a detail page:
	 * a big image (optionally with thumbnails) + an enquiry form + share buttons.
	 *
	 * @param array $args {
	 *     Optional arguments.
	 *     @type string $wrapper_class      Outer wrapper class. Default 'left_wrap sidebar'.
	 *     @type string $image_field        ACF field name for a single sidebar image.
	 *     @type string $fallback_image     Fallback image URL.
	 *     @type string $gallery_field      ACF repeater name (product gallery). When set, a
	 *                                      gallery + thumbnail nav is rendered instead of a
	 *                                      single image.
	 *     @type string $gallery_item_field Sub field name inside the gallery repeater.
	 *     @type string $form_style         'sidebar' (formwrap + neon title) or 'product'
	 *                                      (leave_form + plain title).
	 *     @type string $form_title         Heading shown above the form.
	 *     @type int    $form_id            WPForms form ID.
	 * }
	 * @return void
	 */
	function lisun_detail_sidebar( $args = array() ) {
		$defaults = array(
			'wrapper_class'      => 'left_wrap sidebar',
			'image_field'        => '',
			'fallback_image'     => '/wp-content/themes/lisun/img/default-450x300.png',
			'gallery_field'      => '',
			'gallery_item_field' => 'product-image-item',
			'show_image'         => true,
			'form_style'         => 'sidebar',
			'product_inner_wrap' => false,
			'form_title'         => lisun_theme_text( 'Leave a Message' ),
			'form_id'            => lisun_theme_form_id( 'message' ),
		);
		$args = wp_parse_args( $args, $defaults );

		$is_gallery           = ( '' !== $args['gallery_field'] );
		$has_product_inner_wrap = $is_gallery || ! empty( $args['product_inner_wrap'] );
		?>
		<div class="<?php echo esc_attr( $args['wrapper_class'] ); ?>">
			<?php if ( $has_product_inner_wrap ) : ?>
				<div class="right_wrap">
			<?php endif; ?>

			<?php if ( $args['show_image'] ) : ?><?php if ( $is_gallery ) : ?>
				<?php
				// Fix: have_rows pointer ends at the end after the first loop, so build an
				// array once and reuse it for both the big image and the thumbnail nav.
				$product_images = array();
				if ( have_rows( $args['gallery_field'] ) ) {
					while ( have_rows( $args['gallery_field'] ) ) {
						the_row();
						$img = get_sub_field( $args['gallery_item_field'] );
						if ( empty( $img ) ) {
							continue;
						}
						$url_lower = strtolower( isset( $img['url'] ) ? $img['url'] : '' );
						$is_video  = false;
						if ( strpos( $url_lower, 'youtube' ) !== false || strpos( $url_lower, 'youtu.be' ) !== false ) {
							$is_video = true;
						}
						if ( ! $is_video && empty( $img['sizes'] ) ) {
							$ext = pathinfo( parse_url( $img['url'], PHP_URL_PATH ), PATHINFO_EXTENSION );
							if ( in_array( strtolower( $ext ), array( 'mp4', 'webm', 'mov', 'avi' ), true ) ) {
								$is_video = true;
							}
						}
						if ( ! $is_video ) {
							if ( empty( $img['sizes']['medium'] ) ) {
								$img['sizes']['medium'] = $img['url'];
							}
							$product_images[] = $img;
						}
					}
				}
				?>
				<?php if ( ! empty( $product_images ) ) : $num = 0; ?>
					<div class="img_info">
						<div class="swiper-wrapper">
							<?php
							foreach ( $product_images as $image ) :
								$num++;
								if ( empty( $image['sizes']['large'] ) ) {
									$image['sizes']['large'] = $image['url'];
								}
								if ( empty( $image['sizes']['medium_large'] ) ) {
									$image['sizes']['medium_large'] = $image['url'];
								}
								$gal_w = ! empty( $image['sizes']['medium_large-width'] ) ? $image['sizes']['medium_large-width'] : ( isset( $image['width'] ) ? $image['width'] : '' );
								$gal_h = ! empty( $image['sizes']['medium_large-height'] ) ? $image['sizes']['medium_large-height'] : ( isset( $image['height'] ) ? $image['height'] : '' );
								if ( $num == 1 ) :
									?>
									<a class="switch_item imglist heightauto active" href="javascript:void(0)" data-src="<?php echo esc_url( $image['sizes']['large'] ); ?>">
									<img src="<?php echo esc_url( $image['sizes']['medium_large'] ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" width="<?php echo esc_attr( $gal_w ); ?>" height="<?php echo esc_attr( $gal_h ); ?>" />
								<?php else : ?>
									<a class="switch_item imglist heightauto" href="javascript:void(0)" data-src="<?php echo esc_url( $image['sizes']['large'] ); ?>">
									<img src="<?php echo esc_url( $image['sizes']['medium_large'] ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" width="<?php echo esc_attr( $gal_w ); ?>" height="<?php echo esc_attr( $gal_h ); ?>" />
								<?php endif; ?>
								<i class="fa fa-search zoom"></i>
								</a>
							<?php endforeach; ?>
						</div>

						<div class="img_nav" style="display:flex;">
							<?php
							foreach ( $product_images as $image ) :
								if ( empty( $image['sizes']['thumbnail'] ) ) {
									$image['sizes']['thumbnail'] = $image['url'];
								}
								?>
								<a href="javascript:void(0)">
									<img src="<?php echo esc_url( $image['sizes']['thumbnail'] ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" width="60" height="60" />
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			<?php else : ?>
				<?php
				// 2026-10-12: Reserve the sidebar image box before the image request completes.
				$sidebar_image_value = get_field( $args['image_field'], get_the_ID() );
				$sidebar_image_url   = lisun_resolve_sidebar_image( $sidebar_image_value, $args['fallback_image'] );
				$sidebar_image_width = 0;
				$sidebar_image_height = 0;
				if ( is_array( $sidebar_image_value ) ) {
					$sidebar_image_width  = ! empty( $sidebar_image_value['width'] ) ? intval( $sidebar_image_value['width'] ) : 0;
					$sidebar_image_height = ! empty( $sidebar_image_value['height'] ) ? intval( $sidebar_image_value['height'] ) : 0;
					if ( ! $sidebar_image_width && ! empty( $sidebar_image_value['sizes']['large-width'] ) ) {
						$sidebar_image_width = intval( $sidebar_image_value['sizes']['large-width'] );
					}
					if ( ! $sidebar_image_height && ! empty( $sidebar_image_value['sizes']['large-height'] ) ) {
						$sidebar_image_height = intval( $sidebar_image_value['sizes']['large-height'] );
					}
				}
				$sidebar_image_dimensions = ( $sidebar_image_width > 0 && $sidebar_image_height > 0 )
					? ' width="' . esc_attr( $sidebar_image_width ) . '" height="' . esc_attr( $sidebar_image_height ) . '"'
					: '';
				?>
				<div class="img_info">
					<img alt="<?php echo esc_attr( get_the_title() ); ?>"<?php echo $sidebar_image_dimensions; ?> src="<?php echo esc_url( $sidebar_image_url ); ?>" />
				</div>
			<?php endif; ?><?php endif; ?>

			<?php if ( ! $args['show_image'] && ! $is_gallery ) : ?>
				<div class="right_wrap archive_form_wrap">
			<?php endif; ?>

			<div class="message_form">
				<?php if ( 'product' === $args['form_style'] ) : ?>
					<div class="leave_form">
						<h3><?php echo esc_html( $args['form_title'] ); ?></h3>
						<?php
						// Sibling detail pages opt into Product's visual wrapper but use a
						// server-side DOM transform so captcha + Submit are correct before
						// first paint. Product detail itself keeps its unchanged shortcode.
						echo ! empty( $args['product_inner_wrap'] )
							? lisun_sidebar_wpforms( $args['form_id'] )
							: do_shortcode( '[wpforms id="' . intval( $args['form_id'] ) . '"]' );
						?>
					</div>
				<?php else : ?>
					<div class="formwrap">
						<h3><?php echo esc_html( $args['form_title'] ); ?></h3>
						<?php echo lisun_sidebar_wpforms( $args['form_id'] ); ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="sns_share_wrap">
				<div class="sharethis-inline-share-buttons"></div>
			</div>

			<?php if ( ! $args['show_image'] && ! $is_gallery ) : ?>
				</div>
			<?php endif; ?>

			<?php if ( $has_product_inner_wrap ) : ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}

/* --------------------------------------------------------------------------
 * 5. Shared CSS / JS assets for the simple detail templates
 * ------------------------------------------------------------------------ */

if ( ! function_exists( 'lisun_detail_assets' ) ) {
	/**
	 * Print the <link>/<script> tags for the shared detail-page CSS and JS.
	 *
	 * Used by single-cases.php / single-applications.php / single-news.php.
	 * single-products.php keeps its own enhanced assets.
	 *
	 * @return void
	 */
	function lisun_detail_assets() {
		$base = get_template_directory_uri();
		// 2026-10-12: Bump the CSS key so the image/CLS rules cannot reuse the old v16 response.
		// 2026-10-13: Bump after restoring production detail typography (13px body text / 22px H1 line box).
		// 2026-11-17 11:58 CST: Bust the shared stylesheet cache for the bilingual product-style Tech Articles cards.
		// 2026-11-17 15:18 CST: Bust cache for the 25px English mobile SNS-to-title spacing.
		// 2026-11-25 12:05 CST: Bust cache for the standards/applications table line-height (production uses normal).
		// 2026-11-25 14:12 CST: Bust cache for the standards/applications table cell padding (12px 0 10px like production).
		echo '<link rel="stylesheet" href="' . esc_url( $base . '/css/detail-shared.css?v=20261127-font-parity1' ) . '" media="all" />' . "\n";
		// 2026-11-12 11:22 CST: Refresh the English-news legacy video click handler; its selector is news-only.
		echo '<script src="' . esc_url( $base . '/js/detail-shared.js?v=20' ) . '"></script>' . "\n";
		echo '<script src="' . esc_url( $base . '/js/application-standard-tabs.js?v=1' ) . '" defer></script>' . "\n";
	}
}
