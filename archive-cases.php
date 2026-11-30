<?php
$archive_html_lang = ( function_exists( 'lisun_theme_language' ) && 'zh' === lisun_theme_language() ) ? 'zh-cmn-Hans' : 'en';
?>
<!doctype html>
<html lang="<?php echo esc_attr( $archive_html_lang ); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="<?php echo esc_attr( 'zh' === lisun_theme_language() ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <?php
    // cases 归档为 post-type 归档（无 term），SEO 标题直接使用 wp_title()
    $seo_title = '';
    ?>
    <title><?php if ( $archive_html_lang === 'zh-cmn-Hans' ) : ?><?php wp_title(''); ?> - <?php echo esc_html( get_bloginfo( 'name' ) ); ?><?php else : ?>LISUN supplied test instruments over 150 countries and regions <?php if ($seo_title) echo esc_html($seo_title); else wp_title(''); ?><?php endif; ?></title>
    <meta name="description" content=" LISUN all products are based on ISO9001:2015 and passed CE certificate. LISUN is the CIE membership, the customers includes many world famous companies such as UL, SGS, NIST, NIM, UNDP, Philips and OSRAM<?php if ( $archive_html_lang === 'zh-cmn-Hans' ) : ?>. <?php if ($seo_title) echo esc_attr($seo_title); else wp_title(''); ?><?php endif; ?>">
    <meta name="keywords" content="India goniophotometer, India integrating sphere, Turkey surge generator, Russia Temperature Chamber, Italy EMI Receiver, Mexico LED tester<?php if ( $archive_html_lang === 'zh-cmn-Hans' ) : ?>. <?php if ($seo_title) echo esc_attr($seo_title); else wp_title(''); ?><?php endif; ?>">
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'case.css', '20261023-case-base1' ) ); ?>" type="text/css" media="all" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
        <!-- Preconnect to Google domains to reduce GA blocking time -->
    <link rel="preconnect" href="https://www.googletagmanager.com" crossorigin>
    <link rel="dns-prefetch" href="https://www.googletagmanager.com">
    <link rel="preconnect" href="https://www.google-analytics.com" crossorigin>
    <link rel="dns-prefetch" href="https://www.google-analytics.com">
    <?php wp_head(); ?>
<?php flush(); // Send head immediately, don't wait for body queries ?>
    <!-- 2026-11-16 10:59 CST: Refresh the English tablet search/sidebar alignment CSS; rules are lang-scoped. -->
    <!-- 2026-11-24 10:58 CST: Bump version so the restored search magnifier (z-index fix) is picked up. -->
    <link rel="stylesheet" href="/wp-content/themes/lisun/css/case-archive.css?20261126-card-flow1">

<?php
/**
 * Extract country and clean title from case post title.
 * Expected format: "Country – Title" or "Country - Title"
 */
function lisun_extract_case_country(string $title): array {
    $decoded = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (preg_match('/^(.+?)(?:\s*[\x{2013}\x{2014}]\s*|\s+-\s+)(.+)$/u', $decoded, $m)) {
        $country = trim($m[1]);
        if (mb_strlen($country) <= 40 && !preg_match('/\d/', $country)) {
            return ['country' => $country, 'title' => trim($m[2])];
        }
    }
    return ['country' => '', 'title' => $decoded];
}
?>
</head>
<body>
<?php if (function_exists('ob_implicit_flush')) ob_implicit_flush(1); // Enable progressive output ?>
    <?php require_once __DIR__ . '/nav.php'; ?>

    <div class="out_wrap breadcrumb_info">
        <div class="content_wrap">
            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
            <h1><?php echo esc_html( lisun_theme_text( 'Successful Case' ) ); ?></h1>
        </div>
    </div>

    <!-- Hero Section -->
    <div class="out_wrap case-hero">
        <div class="content_wrap">
            <div class="hero-inner">

                <!-- Left: Title + Description + Feature Icons -->
                <div class="hero-left">
                    <h1><?php echo esc_html( lisun_theme_text( 'Global Projects, Proven Success' ) ); ?></h1>
                    <p><?php echo esc_html( lisun_theme_text( 'LISUN GROUP provides reliable test and measurement solutions with professional installation and training services worldwide.' ) ); ?></p>
                    <div class="hero-features">
                        <div class="feature-item">
                            <div class="feature-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="2" y1="12" x2="22" y2="12"/>
                                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                                </svg>
                            </div>
                            <div class="feature-text">
                                <strong><?php echo esc_html( lisun_theme_text( 'Global Reach' ) ); ?></strong>
                                <span><?php echo esc_html( lisun_theme_text( '150+ Countries' ) ); ?></span>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </div>
                            <div class="feature-text">
                                <strong><?php echo esc_html( lisun_theme_text( 'Expert Engineers' ) ); ?></strong>
                                <span><?php echo esc_html( lisun_theme_text( 'Professional Team' ) ); ?></span>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                </svg>
                            </div>
                            <div class="feature-text">
                                <strong><?php echo esc_html( lisun_theme_text( 'Reliable Service' ) ); ?></strong>
                                <span><?php echo esc_html( lisun_theme_text( 'Installation & Training' ) ); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Global office map image - get from contact page by slug -->
                <div class="hero-right">
                    <div class="world-map-wrap">
                        <?php
                        $contact_page = get_page_by_path('contact-us');
                        if (!$contact_page) $contact_page = get_page_by_path('contact');
                        $map_img = $contact_page ? get_field('contact-image', $contact_page->ID) : '';
                        if ($map_img) :
                        ?>
                            <img alt="LISUN GROUP Global Office" src="<?php echo esc_url($map_img); ?>">
                        <?php else : ?>
                            <?php
                            // fallback: find first page with contact-image via meta_query (single query, O(1) vs O(n))
                            $pages = get_posts(array(
                                'post_type'      => 'page',
                                'posts_per_page' => 1,
                                'meta_query'     => array(array(
                                    'key'     => 'contact-image',
                                    'compare' => 'EXISTS',
                                )),
                                'fields' => 'ids',
                            ));
                            if ($pages) {
                                $val = get_field('contact-image', $pages[0]);
                                if ($val) { echo '<img alt="LISUN GROUP Global Office" src="' . esc_url($val) . '">'; }
                            }
                            ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <?php
            // ── Build country list from ALL post titles (cached via transient, direct SQL)
            $country_list = get_transient('lisun_case_countries');
            if ($country_list === false) {
                global $wpdb;
                $titles = $wpdb->get_col("
                    SELECT post_title
                    FROM {$wpdb->posts}
                    WHERE post_type = 'cases'
                      AND post_status = 'publish'
                    ORDER BY post_title ASC
                ");
                $country_list = array();
                foreach ($titles as $title) {
                    $parsed = lisun_extract_case_country($title);
                    if ($parsed['country']) {
                        $country_list[$parsed['country']] = true;
                    }
                }
                // Already fetched alphabetically, but ksort for dedup key ordering
                ksort($country_list);
                set_transient('lisun_case_countries', $country_list, DAY_IN_SECONDS);
            }

            // ── Build tag list from all cases posts (cached via transient)
            $case_tags = get_transient('lisun_case_tags');
            if ($case_tags === false) {
                $case_ids = get_posts(array(
                    'post_type'      => 'cases',
                    'posts_per_page' => -1,
                    'fields'         => 'ids',
                    'no_found_rows'  => true,
                ));
                $case_tags = get_terms(array(
                    'taxonomy'   => 'post_tag',
                    'hide_empty' => true,
                    'object_ids' => $case_ids,
                    'orderby'    => 'name',
                    'order'      => 'ASC',
                ));
                if (is_wp_error($case_tags)) $case_tags = array();
                set_transient('lisun_case_tags', $case_tags, DAY_IN_SECONDS);
            }

            // ── Read current filter values from URL
            $filter_country = isset($_GET['country']) ? sanitize_text_field($_GET['country']) : '';
            $filter_tag     = isset($_GET['tag'])     ? sanitize_text_field($_GET['tag'])     : '';
            $filter_search  = isset($_GET['search'])  ? sanitize_text_field($_GET['search'])  : '';
            $filter_view    = isset($_GET['view'])    ? sanitize_text_field($_GET['view'])    : 'grid';
            ?>

            <!-- Toolbar: Search + Filters + View Toggle -->
            <div class="case-toolbar">
                <div class="toolbar-search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="caseSearch" placeholder="<?php echo esc_attr( lisun_theme_text( 'Search projects...' ) ); ?>" aria-label="<?php echo esc_attr( lisun_theme_text( 'Search projects' ) ); ?>" value="<?php echo esc_attr($filter_search); ?>">
                </div>
                <div class="toolbar-filters">
                    <select id="filterCountry">
                        <option value=""><?php echo esc_html( lisun_theme_text( 'All Regions' ) ); ?></option>
                        <?php foreach (array_keys($country_list) as $c) : ?>
                            <option value="<?php echo esc_attr($c); ?>" <?php selected($filter_country, $c); ?>>
                                <?php echo esc_html($c); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="filterTag">
                        <option value=""><?php echo esc_html( lisun_theme_text( 'All Products' ) ); ?></option>
                        <?php if (!is_wp_error($case_tags)) foreach ($case_tags as $tag) : ?>
                            <option value="<?php echo esc_attr($tag->slug); ?>" <?php selected($filter_tag, $tag->slug); ?>>
                                <?php echo esc_html($tag->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="toolbar-view">
                    <button class="view-btn <?php echo $filter_view === 'grid' ? 'active' : ''; ?>" data-view="grid" title="<?php echo esc_attr( lisun_theme_text( 'Grid view' ) ); ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                    </button>
                    <button class="view-btn <?php echo $filter_view === 'list' ? 'active' : ''; ?>" data-view="list" title="<?php echo esc_attr( lisun_theme_text( 'List view' ) ); ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="8" y1="6" x2="21" y2="6"></line>
                            <line x1="8" y1="12" x2="21" y2="12"></line>
                            <line x1="8" y1="18" x2="21" y2="18"></line>
                            <line x1="3" y1="6" x2="3.01" y2="6"></line>
                            <line x1="3" y1="12" x2="3.01" y2="12"></line>
                            <line x1="3" y1="18" x2="3.01" y2="18"></line>
                        </svg>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- Cases Grid -->
    <div class="out_wrap case-grid">
        <div class="content_wrap case-layout">

            <!-- Sidebar: 表单 + Trust Card 垂直布局 -->
            <div class="sidebar-column">
                <div class="message_form case-sticky-sidebar">
                    <?php
                    // Match the existing Chinese production archive form variant.
                    $message_variant = 'quote';
                    require __DIR__ . '/message.php';
                    unset( $message_variant );
                    ?>
                </div>

                <div class="trust-card">
                <div class="trust-title"><?php echo esc_html( lisun_theme_text( 'Why Choose LISUN GROUP' ) ); ?></div>
                <div class="trust-grid">
                    <div class="trust-item">
                        <div class="trust-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#1a6fd4" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                        </div>
                        <div class="trust-text">
                            <div class="trust-label"><?php echo esc_html( lisun_theme_text( '20+ Years Experience' ) ); ?></div>
                            <div class="trust-desc"><?php echo esc_html( lisun_theme_text( 'Focused on test & measurement' ) ); ?></div>
                        </div>
                    </div>
                    <div class="trust-item">
                        <div class="trust-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#1a6fd4" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="8.5" cy="7" r="4"/>
                                <path d="M20 8v6"/><path d="M23 11h-6"/>
                            </svg>
                        </div>
                        <div class="trust-text">
                            <div class="trust-label"><?php echo esc_html( lisun_theme_text( 'End-to-End Service' ) ); ?></div>
                            <div class="trust-desc"><?php echo esc_html( lisun_theme_text( 'Solution, installation & training' ) ); ?></div>
                        </div>
                    </div>
                    <div class="trust-item">
                        <div class="trust-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#1a6fd4" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </div>
                        <div class="trust-text">
                            <div class="trust-label"><?php echo esc_html( lisun_theme_text( 'Professional Team' ) ); ?></div>
                            <div class="trust-desc"><?php echo esc_html( lisun_theme_text( 'Experienced engineers worldwide' ) ); ?></div>
                        </div>
                    </div>
                    <div class="trust-item">
                        <div class="trust-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#1a6fd4" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            </svg>
                        </div>
                        <div class="trust-text">
                            <div class="trust-label"><?php echo esc_html( lisun_theme_text( 'Quality Assurance' ) ); ?></div>
                            <div class="trust-desc"><?php echo esc_html( lisun_theme_text( 'Reliable products & global support' ) ); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            </div><!-- .sidebar-column -->

            <!-- Main: Cases + Pagination -->
            <div class="case-main">
            <!-- Timeline Divider: dots aligned to card centers -->
            <div class="timeline-divider" id="timelineDivider">
                <div class="timeline-track" id="timelineTrack"></div>
            </div>
            <?php
            $paged = isset($_GET['result_page']) ? max(1, intval($_GET['result_page'])) : 1;

            $query_args = array(
                'post_type'      => 'cases',
                'posts_per_page' => 12,
                'paged'          => $paged,
            );

            // Tag filter via tax_query
            if (!empty($filter_tag)) {
                $query_args['tax_query'] = array(
                    array(
                        'taxonomy' => 'post_tag',
                        'field'    => 'slug',
                        'terms'    => $filter_tag,
                    ),
                );
            }

            // Country filter: match "Country – " or "Country - " at the start of post_title
            if (!empty($filter_country)) {
                $country_where = function($where) use ($filter_country) {
                    global $wpdb;
                    $base      = $wpdb->esc_like($filter_country);
                    $like_em1  = $base . " \xe2\x80\x93 %";  // "Country – title"
                    $like_em2  = $base . "\xe2\x80\x93%";     // "Country–title" (no spaces)
                    $like_hyp1 = $base . ' - %';              // "Country - title" (spaces around hyphen)
                    // No $like_hyp2: "Country-title" without spaces risks false matches
                    $where .= $wpdb->prepare(
                        " AND ({$wpdb->posts}.post_title LIKE %s
                            OR {$wpdb->posts}.post_title LIKE %s
                            OR {$wpdb->posts}.post_title LIKE %s)",
                        $like_em1, $like_em2, $like_hyp1
                    );
                    return $where;
                };
                add_filter('posts_where', $country_where, 10);
            }

            // Keyword search
            if (!empty($filter_search)) {
                $query_args['s'] = $filter_search;
            }

            $query = new WP_Query($query_args);

            if (!empty($filter_country)) {
                remove_filter('posts_where', $country_where, 10);
            }

            if ($query->have_posts()) :
            ?>
                <div class="cases-container" id="casesContainer">
                    <?php while ($query->have_posts()) : $query->the_post(); ?>
                        <?php
                        $post_id = get_the_ID();
                        $url = get_the_permalink();
                        // get_the_title() runs through filters and may encode – as &#8211;
                        // lisun_extract_case_country() decodes internally, so pass raw post_title
                        $title_display = get_the_title();
                        $parsed = lisun_extract_case_country(get_post_field('post_title', $post_id));
                        $image = get_field('cases-image', $post_id);
                        $img_url = $image ? $image['sizes']['medium_large'] : '';

                        $country = get_field('country', $post_id);
                        $flag = get_field('flag', $post_id);
                        $description = get_field('description', $post_id);

                        // Country: ACF field first, then parsed from title — never fall back to full title
                        if (empty($country) && $parsed['country']) {
                            $country = $parsed['country'];
                        }
                        // Description: ACF > excerpt > trimmed post_content
                        if (empty($description)) {
                            $description = get_the_excerpt($post_id);
                            if (empty($description)) {
                                $description = wp_trim_words(get_post_field('post_content', $post_id), 18, '...');
                            }
                        }
                        $date = get_the_time('Y-m-d', $post_id);
                        $author_name = get_the_author_meta('display_name', get_post_field('post_author', $post_id));
                        $view_count = function_exists('getPostViews') ? getPostViews($post_id) : 0;
                        // Clean title: use parsed result from lisun_extract_case_country(), fallback to WP-filtered title
                        $display_title = $parsed['title'] ?: $title_display;
                        ?>
                        <div class="case-card" data-country="<?php echo esc_attr($country); ?>">
                            <a href="<?php echo esc_url($url); ?>" class="card-link">
                                <div class="card-image">
                                    <img alt="<?php echo esc_attr($display_title ?: $title_display); ?> image" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url($img_url); ?>" />
                                </div>
                                <div class="card-body">
                                    <h3 class="card-title">
                                        <?php if ($country) : ?><span class="card-country-label"><?php echo esc_html($country); ?></span> <?php endif; ?><?php echo esc_html($display_title); ?>
                                    </h3>
                                    <p class="card-desc"><?php echo esc_html($description); ?></p>
                                    <div class="card-date">
                                        <span class="fa time"><?php echo esc_html($date); ?></span>
                                        <?php if ($view_count) : ?>
                                        <span class="bar_char fa card-date-views"><?php echo (int) $view_count; ?> Views</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>

                <?php
                // Build base URL with current filters for pagination
                // Use archive link (not get_permalink which returns the last post after the loop)
                $archive_link = get_post_type_archive_link('cases');
                // view preference stored in localStorage, no longer needed in URL
                $base_url = add_query_arg(array_filter(array(
                    'country' => $filter_country,
                    'tag'     => $filter_tag,
                    'search'  => $filter_search,
                )), $archive_link);

                // Ensure valid URL format: ?result_page=3 if no query params, &result_page=3 if has params
                if (strpos($base_url, '?') !== false) {
                    $base = $base_url . '&result_page=%#%';
                } else {
                    $base = $base_url . '?result_page=%#%';
                }

                echo paginate_links(array(
                    'base'      => $base,
                    'format'    => '',
                    'total'     => $query->max_num_pages,
                    'current'   => $paged,
                    'prev_text' => lisun_theme_text( 'Prev' ),
                    'next_text' => lisun_theme_text( 'Next' ),
                ));
                ?>
            <?php else : ?>
                <div class="cases-container" id="casesContainer">
                    <p><?php esc_html_e('No cases found.', 'lisun'); ?></p>
                </div>
            <?php endif; ?>
            <?php wp_reset_postdata(); // Always reset after custom WP_Query ?>
            </div><!-- .case-main -->
        </div><!-- .case-layout -->
    </div>

    <?php flush(); // Force send all buffered output before footer loads ?>
<script src="/wp-content/themes/lisun/js/case-archive.js?20261021-cases-cn1"></script>
<?php get_footer(); ?>
