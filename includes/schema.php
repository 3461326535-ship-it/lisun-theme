<?php
/**
 * LISUN Schema 结构化数据（验收第 9 项）
 * -------------------------------------------------------------
 * - 手写 JSON-LD，按页面类型自动分发。
 * - 禁用 Rank Math 自动 Schema，避免重复/冲突。
 * - 数据源：ACF 字段 + WordPress 原生 + Google Merchant Center 型号↔GTIN 映射。
 *
 * 字段口径（已与甲方确认）：
 *   公司名 = LISUN
 *   总部   = LISUN GROUP (HONG KONG) LIMITED（香港九龙观塘）
 *   产品   = 不放价格（offers 省略）
 *   认证   = hasCredential，证书全名见下方 lisun_schema_credentials 过滤器
 *   FAQ    = 35 个 FAQ 新闻页（产品页引用 / FAQ 页内联 Q&A）
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 产品型号 -> GTIN-14 映射（由 GMC Feed 生成）
require_once __DIR__ . '/product-gtin-map.php';

// 产品 → FAQ 页映射 + FAQ 页标题（faq_summary.csv / unique_faq_links.txt）
require_once __DIR__ . '/faq-links-map.php';

/* --------------------------------------------------------------------------
 * 1. 禁用 Rank Math 的自动 Schema 输出（保留其 TDK/站点地图/重定向）
 * ------------------------------------------------------------------------ */
add_filter( 'rank_math/json_ld', '__return_false' );

/* --------------------------------------------------------------------------
 * 2. 主入口：按页面类型自动分发并输出 JSON-LD
 * ------------------------------------------------------------------------ */
add_action( 'wp_head', 'lisun_output_schema', 5 );

if ( ! function_exists( 'lisun_output_schema' ) ) {
	function lisun_output_schema() {
		$schemas = array();

		// 全站通用
		$schemas[] = lisun_org_schema();
		$schemas[] = lisun_website_schema();

		// 面包屑：非首页
		if ( ! is_front_page() ) {
			$schemas[] = lisun_breadcrumb_schema();
		}

		// 产品详情页
		if ( is_singular( 'products' ) ) {
			$schemas[] = lisun_product_schema();
			$videos     = lisun_video_schema();
			foreach ( $videos as $v ) {
				$schemas[] = $v;
			}
		}

		// Editorial details: mirror the production Article coverage. News is a
		// NewsArticle; cases, applications and standards are technical articles.
		if ( is_singular( array( 'news', 'cases', 'applications', 'standards' ) ) ) {
			$schemas[] = lisun_article_schema();
		}

		// FAQ：产品页引用 FAQ 页；FAQ 新闻页内联 Q&A
		$faq_schemas = lisun_faq_schema();
		foreach ( $faq_schemas as $fs ) {
			$schemas[] = $fs;
		}

		// 产品归档 / 分类页：ItemList
		if ( is_post_type_archive( 'products' ) || is_tax( get_object_taxonomies( 'products' ) ) ) {
			$itemlist = lisun_itemlist_schema();
			if ( $itemlist ) {
				$schemas[] = $itemlist;
			}
		}

		$schemas = array_values( array_filter( $schemas ) );

		foreach ( $schemas as $schema ) {
			$schema = lisun_schema_context( $schema );
			// Hex-encode HTML-sensitive characters. JSON-LD still lives in a normal
			// <script> element, so an unescaped </script> in an editor-managed field
			// must never be able to terminate it early.
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
		}
	}
}

/* --------------------------------------------------------------------------
 * 3. 通用小工具
 * ------------------------------------------------------------------------ */

if ( ! function_exists( 'lisun_schema_context' ) ) {
	/** 确保每个 schema 都带 @context，且 @type 存在。 */
	function lisun_schema_context( $schema ) {
		if ( ! is_array( $schema ) ) {
			return $schema;
		}
		if ( empty( $schema['@context'] ) ) {
			$schema['@context'] = 'https://schema.org';
		}
		return $schema;
	}
}

if ( ! function_exists( 'lisun_schema_logo' ) ) {
	/** 站点 logo 绝对地址。 */
	function lisun_schema_logo() {
		return get_stylesheet_directory_uri() . '/img/logo.png';
	}
}

if ( ! function_exists( 'lisun_schema_image_url' ) ) {
	/**
	 * 解析 ACF 图片字段为 URL，兼容「数组 / ID / URL / repeater 首图」多种返回格式。
	 *
	 * @param int    $post_id 文章 ID。
	 * @param string $field   ACF 字段名。
	 * @param string $size    首选尺寸。
	 * @return string 图片 URL（无则空串）。
	 */
	function lisun_schema_image_url( $post_id, $field, $size = 'large' ) {
		$raw = get_field( $field, $post_id );
		if ( empty( $raw ) ) {
			return '';
		}

		// 产品图是 repeater：取第一行的子字段 product-image-item
		if ( 'product-image' === $field && is_array( $raw ) && ! empty( $raw[0]['product-image-item'] ) ) {
			$raw = $raw[0]['product-image-item'];
		}

		$url = '';
		if ( is_array( $raw ) ) {
			if ( ! empty( $raw['sizes'][ $size ] ) ) {
				$url = $raw['sizes'][ $size ];
			} elseif ( ! empty( $raw['sizes']['large'] ) ) {
				$url = $raw['sizes']['large'];
			} elseif ( ! empty( $raw['url'] ) ) {
				$url = $raw['url'];
			}
		} elseif ( is_numeric( $raw ) ) {
			$src = wp_get_attachment_image_src( (int) $raw, $size );
			$url = $src ? $src[0] : '';
		} elseif ( is_string( $raw ) && filter_var( $raw, FILTER_VALIDATE_URL ) ) {
			$url = $raw;
		}

		return $url ? $url : '';
	}
}

if ( ! function_exists( 'lisun_schema_plain_text' ) ) {
	/** 富文本转纯文本并裁剪到指定长度。 */
	function lisun_schema_plain_text( $content, $limit = 500 ) {
		$text = trim( wp_strip_all_tags( (string) $content ) );
		$text = preg_replace( '/\s+/u', ' ', $text );
		if ( mb_strlen( $text ) > $limit ) {
			$text = mb_substr( $text, 0, $limit ) . '…';
		}
		return $text;
	}
}

/* --------------------------------------------------------------------------
 * 4. Organization（全站，含香港总部、联系方式、社交、认证）
 * ------------------------------------------------------------------------ */
if ( ! function_exists( 'lisun_org_schema' ) ) {
	function lisun_org_schema() {
		// 社交链接：ACF sns 字段（保存在 ID 425）
		$sns    = get_field( 'sns', 425 );
		$sameAs = array();
		if ( is_array( $sns ) ) {
			foreach ( array( 'facebook', 'twitter', 'youtube', 'skype', 'linkedin' ) as $k ) {
				if ( ! empty( $sns[ $k ] ) ) {
					$sameAs[] = $sns[ $k ];
				}
			}
		}

		// 认证资质：证书全名 => 发证机构（可经过滤器调整）
		$credentials = apply_filters( 'lisun_schema_credentials', array(
			'CNAS Certification' => 'CNAS',
			'ISO 9001:2015'      => 'ISO',
			'CE Certificate'     => 'CE',
		) );
		$hasCredential = array();
		foreach ( $credentials as $category => $by ) {
			$cred = array(
				'@type'               => 'EducationalOccupationalCredential',
				'credentialCategory'  => $category,
			);
			if ( $by ) {
				$cred['recognizedBy'] = array(
					'@type' => 'Organization',
					'name'  => $by,
				);
			}
			$hasCredential[] = $cred;
		}

		$org = array(
			'@type'         => 'Organization',
			'@id'           => home_url( '/' ) . '#organization',
			'name'          => 'LISUN',
			'legalName'     => 'LISUN GROUP (HONG KONG) LIMITED',
			'url'           => home_url( '/' ),
			'logo'          => array(
				'@type' => 'ImageObject',
				'url'   => lisun_schema_logo(),
			),
			'address'       => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => 'Room 926, Sing Win Factory Building, 15-17 Shing Yip Street',
				'addressLocality' => 'Kwun Tong, Kowloon',
				'addressRegion'   => 'Hong Kong',
				'addressCountry'  => 'HK',
			),
			'contactPoint'  => array(
				'@type'       => 'ContactPoint',
				'contactType' => 'sales',
				'telephone'   => '+852-68852050',
				'email'       => 'SalesHK@Lisungroup.com',
				'areaServed'  => 'Worldwide',
			),
			'hasCredential' => $hasCredential,
		);

		if ( $sameAs ) {
			$org['sameAs'] = $sameAs;
		}

		// 公司简介：优先站点副标题（tagline），否则用固定简介
		$org_desc = trim( get_bloginfo( 'description' ) );
		if ( ! $org_desc ) {
			$org_desc = 'LISUN is a leading manufacturer of lighting and electrical test instruments.';
		}
		$org['description'] = $org_desc;

		return $org;
	}
}

/* --------------------------------------------------------------------------
 * 5. WebSite + SearchAction（首页站内搜索）
 * ------------------------------------------------------------------------ */
if ( ! function_exists( 'lisun_website_schema' ) ) {
	function lisun_website_schema() {
		return array(
			'@type'           => 'WebSite',
			'@id'             => home_url( '/' ) . '#website',
			'url'             => home_url( '/' ),
			'name'            => 'LISUN',
			'publisher'       => array( '@id' => home_url( '/' ) . '#organization' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}' ),
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}
}

/* --------------------------------------------------------------------------
 * 6. BreadcrumbList（所有非首页）
 * ------------------------------------------------------------------------ */
if ( ! function_exists( 'lisun_breadcrumb_schema' ) ) {
	function lisun_breadcrumb_schema() {
		$items   = array();
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => 'Home',
			'item'     => home_url( '/' ),
		);

		$pos = 2;

		if ( is_singular( 'products' ) ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => 'Products',
				'item'     => home_url( '/products/' ),
			);
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => get_the_title(),
			);
		} elseif ( is_singular( 'news' ) ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => 'News',
				'item'     => home_url( '/news/' ),
			);
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => get_the_title(),
			);
		} elseif ( is_singular() ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => get_the_title(),
			);
		} elseif ( is_tax() || is_category() ) {
			$term = get_queried_object();
			if ( $term && ! is_wp_error( $term ) && ! empty( $term->name ) ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $pos++,
					'name'     => $term->name,
				);
			}
		} elseif ( is_post_type_archive( 'products' ) ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => 'Products',
			);
		} elseif ( is_archive() || is_home() ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => wp_get_document_title(),
			);
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}
}

/* --------------------------------------------------------------------------
 * 7. Product（产品详情页；不放价格/库存/评分）
 * ------------------------------------------------------------------------ */
if ( ! function_exists( 'lisun_product_schema' ) ) {
	function lisun_product_schema() {
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return null;
		}

		$name = get_the_title( $post_id );
		$no   = get_field( 'product-no', $post_id );
		$sku  = $no ? trim( (string) $no ) : $name;

		$product = array(
			'@type' => 'Product',
			'@id'   => get_permalink( $post_id ) . '#product',
			'name'  => $name,
			'sku'   => $sku,
			'brand' => array(
				'@type' => 'Brand',
				'name'  => 'LISUN',
			),
			'url'   => get_permalink( $post_id ),
		);

		// 主图
		$image = lisun_schema_image_url( $post_id, 'product-image', 'large' );
		if ( $image ) {
			$product['image'] = $image;
		}

		// 描述：product-description（富文本转纯文本），回退 SEO description
		$desc = lisun_schema_plain_text( get_field( 'product-description', $post_id ), 500 );
		if ( ! $desc ) {
			$desc = lisun_schema_plain_text( get_field( 'description', $post_id ), 300 );
		}
		if ( $desc ) {
			$product['description'] = $desc;
		}

		// GTIN-14：按型号映射（GMC Feed）
		$gtin_map = function_exists( 'lisun_product_gtin_map' ) ? lisun_product_gtin_map() : array();
		if ( $no && isset( $gtin_map[ trim( (string) $no ) ] ) ) {
			$product['gtin14'] = $gtin_map[ trim( (string) $no ) ];
		}

		return $product;
	}
}

/* --------------------------------------------------------------------------
 * 8. VideoObject（产品页 YouTube 视频）
 * ------------------------------------------------------------------------ */
if ( ! function_exists( 'lisun_video_schema' ) ) {
	function lisun_video_schema() {
		$post_id = get_queried_object_id();
		$videos  = array();
		if ( have_rows( 'product-video', $post_id ) ) {
			while ( have_rows( 'product-video', $post_id ) ) {
				the_row();
				$vid  = get_sub_field( 'product-video-item' );
				$vtxt = get_sub_field( 'product-video-text' );
				if ( ! $vid ) {
					continue;
				}
				$videos[] = array(
					'@type'        => 'VideoObject',
					'name'         => $vtxt ? $vtxt : get_the_title( $post_id ),
					'embedUrl'     => 'https://www.youtube.com/embed/' . $vid,
					'thumbnailUrl' => 'https://i.ytimg.com/vi/' . $vid . '/sddefault.jpg',
				);
			}
		}
		return $videos;
	}
}

/* --------------------------------------------------------------------------
 * 9. FAQPage（仅 FAQ 新闻页内联 Q&A）
 * ------------------------------------------------------------------------ */
if ( ! function_exists( 'lisun_extract_faq_pairs' ) ) {
	/**
	 * 从 FAQ 新闻正文提取 Q&A 对（实测 35 个 FAQ 页为纯文本 Q1:/A1: 标记）。
	 * 两种格式：
	 *   A) 纯文本标记：Q1: 问题  A1: 答案  Q2: 问题  A2: 答案 …
	 *   B) 标题回退：h2/h3/h4 作为问题，标题之间文本为答案。
	 * 结果可通过 lisun_faq_pairs 过滤器覆盖。
	 *
	 * @param string $content HTML 正文。
	 * @return array 每项 array( 'q' => 问题, 'a' => 答案 )。
	 */
	function lisun_extract_faq_pairs( $content ) {
		$content = (string) $content;
		if ( ! $content ) {
			return array();
		}
		$pairs = array();

		// 格式 A：Q/A 文本标记
		$text = wp_strip_all_tags( $content );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '/\s+/u', ' ', $text );
		if ( preg_match_all( '/Q\s*\d+\s*[:.：]\s*(.+?)\s*A\s*\d+\s*[:.：]\s*(.*?)(?=\s*Q\s*\d+\s*[:.：]|$)/isu', $text, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $mm ) {
				$q = trim( $mm[1] );
				$a = trim( $mm[2] );
				if ( $q && $a ) {
					$pairs[] = array( 'q' => $q, 'a' => $a );
				}
			}
		}

		// 格式 B（回退）：h2/h3/h4 标题切分
		if ( ! $pairs ) {
			$parts = preg_split( '/(<h[234][^>]*>.*?<\/h[234]>)/is', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
			$q     = '';
			$buf   = '';
			foreach ( $parts as $part ) {
				if ( preg_match( '/^<h[234][^>]*>(.*?)<\/h[234]>$/is', $part, $m ) ) {
					if ( $q && '' !== trim( wp_strip_all_tags( $buf ) ) ) {
						$pairs[] = array( 'q' => $q, 'a' => trim( wp_strip_all_tags( $buf ) ) );
					}
					$q   = trim( wp_strip_all_tags( $m[1] ) );
					$buf = '';
				} else {
					$buf .= $part;
				}
			}
			if ( $q && '' !== trim( wp_strip_all_tags( $buf ) ) ) {
				$pairs[] = array( 'q' => $q, 'a' => trim( wp_strip_all_tags( $buf ) ) );
			}
		}

		return apply_filters( 'lisun_faq_pairs', $pairs );
	}
}

if ( ! function_exists( 'lisun_faq_schema' ) ) {
	function lisun_faq_schema() {
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return array();
		}

		$path = wp_parse_url( get_permalink( $post_id ), PHP_URL_PATH );
		$path = '/' . trim( (string) $path, '/' );

		$title_map = function_exists( 'lisun_faq_title_map' ) ? lisun_faq_title_map() : array();
		$schemas   = array();

		if ( is_singular( 'news' ) && isset( $title_map[ $path ] ) ) {
			// FAQ 新闻页本身：提取 Q&A 内联输出
			$content = get_field( 'news-text', $post_id );
			if ( ! $content ) {
				$content = get_the_content( null, false, $post_id );
			}
			$pairs = lisun_extract_faq_pairs( $content );
			if ( $pairs ) {
				$main = array();
				foreach ( $pairs as $p ) {
					$main[] = array(
						'@type'          => 'Question',
						'name'           => $p['q'],
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $p['a'],
						),
					);
				}
				$schemas[] = array(
					'@type'      => 'FAQPage',
					'mainEntity' => $main,
				);
			}
		}

		return $schemas;
	}
}

/* --------------------------------------------------------------------------
 * 10. Article / BlogPosting（News 文章详情页）
 * ------------------------------------------------------------------------ */
if ( ! function_exists( 'lisun_article_schema' ) ) {
	function lisun_article_schema() {
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return null;
		}

		$post_type = get_post_type( $post_id );
		$article = array(
			'@type'            => ( 'news' === $post_type ? 'NewsArticle' : 'TechArticle' ),
			'headline'         => get_the_title( $post_id ),
			'url'              => get_permalink( $post_id ),
			'mainEntityOfPage' => get_permalink( $post_id ),
			'datePublished'    => get_the_date( 'c', $post_id ),
			'dateModified'     => get_the_modified_date( 'c', $post_id ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', get_post_field( 'post_author', $post_id ) ),
			),
			'publisher'        => array(
				'@id' => home_url( '/' ) . '#organization',
			),
		);

		$image_fields = array(
			'news'         => 'news-image',
			'cases'        => 'cases-image',
			'applications' => 'application-image',
			'standards'    => 'standards-image',
		);
		$content_fields = array(
			'news'         => 'news-text',
			'cases'        => 'cases-text',
			'applications' => 'application-text',
			'standards'    => 'standards-text',
		);
		$image = isset( $image_fields[ $post_type ] ) ? lisun_schema_image_url( $post_id, $image_fields[ $post_type ], 'large' ) : '';
		if ( $image ) {
			$article['image'] = $image;
		}

		$desc = isset( $content_fields[ $post_type ] ) ? lisun_schema_plain_text( get_field( $content_fields[ $post_type ], $post_id ), 300 ) : '';
		if ( ! $desc ) {
			$desc = lisun_schema_plain_text( get_field( 'description', $post_id ), 300 );
		}
		if ( $desc ) {
			$article['description'] = $desc;
		}

		return $article;
	}
}

/* --------------------------------------------------------------------------
 * 11. ItemList（产品归档/分类页，最多 20 条）
 * ------------------------------------------------------------------------ */
if ( ! function_exists( 'lisun_itemlist_schema' ) ) {
	function lisun_itemlist_schema() {
		$args = array(
			'post_type'      => 'products',
			'posts_per_page' => 20,
			'post_status'    => 'publish',
			'no_found_rows'  => true,
		);

		// 分类/标签页：带上当前 term
		if ( is_tax() ) {
			$term = get_queried_object();
			if ( $term && ! is_wp_error( $term ) ) {
				$args['tax_query'] = array(
					array(
						'taxonomy' => $term->taxonomy,
						'field'    => 'term_id',
						'terms'    => $term->term_id,
					),
				);
			}
		}

		$q     = new WP_Query( $args );
		$items = array();
		$i     = 1;
		if ( $q->have_posts() ) {
			while ( $q->have_posts() ) {
				$q->the_post();
				$item = array(
					'@type'    => 'ListItem',
					'position' => $i++,
					'name'     => get_the_title(),
					'url'      => get_permalink(),
				);
				$img  = lisun_schema_image_url( get_the_ID(), 'product-image', 'medium_large' );
				if ( $img ) {
					$item['image'] = $img;
				}
				$items[] = $item;
			}
			wp_reset_postdata();
		}

		if ( ! $items ) {
			return null;
		}
		return array(
			'@type'           => 'ItemList',
			'itemListElement' => $items,
		);
	}
}
