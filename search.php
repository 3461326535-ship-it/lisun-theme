<?php
/**
 * Search Results - globally paginated, grouped by content type.
 *
 * The query deliberately searches a small allowlist of relevant ACF fields
 * instead of every postmeta row. Counts and page IDs are queried in SQL, so
 * a public search never builds an unbounded list of matching posts in PHP.
 */
?>
<!doctype html>
<?php $search_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<html lang="<?php echo esc_attr( $search_is_zh ? 'zh-CN' : 'en' ); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="<?php echo esc_attr( $search_is_zh ? 'width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no' : 'width=device-width, initial-scale=1' ); ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title><?php echo esc_html( lisun_theme_text( 'Search Results' ) ); ?></title>
    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'search.css', '20261029-search-form-align1' ) ); ?>" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
    <?php wp_head(); ?>
</head>
<body>
    <?php require_once __DIR__ . '/nav.php'; ?>

    <div class="out_wrap breadcrumb_info">
        <div class="content_wrap">
            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>
            <?php $search_heading_prefix = lisun_theme_text( 'Search results for:' ); ?>
            <h1><?php echo esc_html( $search_heading_prefix . ( 'zh' === lisun_theme_language() ? '' : ' ' ) . '"' . get_search_query(false) . '"' ); ?></h1>
            <div class="clearfix"></div>
        </div>
    </div>

    <div class="out_wrap search_info">
        <div class="content_wrap">
            <?php
            $search_query = sanitize_text_field(get_search_query(false));
            if ('' === $search_query && isset($_GET['s'])) {
                $search_query = sanitize_text_field(wp_unslash($_GET['s']));
            }

            $per_page = 50;
            $result_page = isset($_GET['result_page']) ? max(1, absint($_GET['result_page'])) : 1;
            $search_groups = array(
                'Products'         => 'products',
                'Applications'     => 'applications',
                'Standards'        => 'standards',
                'Successful Cases' => 'cases',
                'News'             => 'news',
            );
            $post_types = array_values($search_groups);
            $meta_keys = array(
                'product-no', 'product-description',
                'application-title', 'application-text',
                'standards-title', 'standards-text',
                'cases-text', 'country',
                'news-text', 'description',
            );
            $group_totals = array_fill_keys(array_keys($search_groups), 0);
            $page_ids = array();

            if ('' !== $search_query) {
                global $wpdb;
                $like = '%' . $wpdb->esc_like($search_query) . '%';
                $post_type_placeholders = implode(',', array_fill(0, count($post_types), '%s'));
                $meta_key_placeholders = implode(',', array_fill(0, count($meta_keys), '%s'));
                $where = "
                    p.post_status = 'publish'
                    AND p.post_type IN ({$post_type_placeholders})
                    AND NOT (p.post_type = 'news' AND p.ID = 9)
                    AND (
                        p.post_title LIKE %s
                        OR p.post_content LIKE %s
                        OR EXISTS (
                            SELECT 1
                            FROM {$wpdb->postmeta} pm
                            WHERE pm.post_id = p.ID
                              AND pm.meta_key IN ({$meta_key_placeholders})
                              AND pm.meta_value LIKE %s
                        )
                    )";
                $where_args = array_merge($post_types, array($like, $like), $meta_keys, array($like));

                $count_sql = $wpdb->prepare(
                    "SELECT p.post_type, COUNT(*) AS total
                    FROM {$wpdb->posts} p
                    WHERE {$where}
                    GROUP BY p.post_type",
                    $where_args
                );
                $count_rows = $wpdb->get_results($count_sql, ARRAY_A);
                foreach ((array) $count_rows as $row) {
                    $label = array_search($row['post_type'], $search_groups, true);
                    if (false !== $label) {
                        $group_totals[$label] = (int) $row['total'];
                    }
                }

                $global_total = array_sum($group_totals);
                $max_pages = $global_total ? (int) ceil($global_total / $per_page) : 0;
                $result_page = min($result_page, max(1, $max_pages));
                $offset = ($result_page - 1) * $per_page;
                $order_types = implode(',', array_map(function ($type) use ($wpdb) {
                    return "'" . esc_sql($type) . "'";
                }, $post_types));

                $ids_sql = $wpdb->prepare(
                    "SELECT p.ID
                    FROM {$wpdb->posts} p
                    WHERE {$where}
                    ORDER BY FIELD(p.post_type, {$order_types}), p.post_date DESC
                    LIMIT %d OFFSET %d",
                    array_merge($where_args, array($per_page, $offset))
                );
                $page_ids = array_map('intval', (array) $wpdb->get_col($ids_sql));
            } else {
                $global_total = 0;
                $max_pages = 0;
            }

            $ids_by_group = array();
            if ($page_ids) {
                foreach ($page_ids as $id) {
                    $type = get_post_type($id);
                    $label = array_search($type, $search_groups, true);
                    if (false !== $label) {
                        $ids_by_group[$label][] = $id;
                    }
                }
            }

            if ($page_ids) :
                foreach ($search_groups as $group_name => $post_type) :
                    if (empty($ids_by_group[$group_name])) {
                        continue;
                    }
                    $query = new WP_Query(array(
                        'post_type'      => $post_type,
                        'post_status'    => 'publish',
                        'post__in'       => $ids_by_group[$group_name],
                        'orderby'        => 'post__in',
                        'posts_per_page' => count($ids_by_group[$group_name]),
                        'no_found_rows'  => true,
                    ));
                    $search_group_label = $group_name;
                    if ( 'zh' === lisun_theme_language() ) {
                        $search_group_label = array(
                            'Products'         => '产品',
                            'Applications'     => '应用',
                            'Standards'        => '标准',
                            'Successful Cases' => '成功案例',
                            'News'             => '新闻',
                        )[ $group_name ] ?? $group_name;
                    }
                    ?>
                    <div class="search-group">
                        <h2><?php echo esc_html($search_group_label); ?> (<?php echo (int) $group_totals[$group_name]; ?>)</h2>
                        <div class="group-list">
                            <?php while ($query->have_posts()) : $query->the_post(); ?>
                                <a href="<?php echo esc_url(get_permalink()); ?>" class="list">
                                    <?php
                                    $display_title = get_the_title();
                                    if ('products' === $post_type) {
                                        $product_no = get_post_meta(get_the_ID(), 'product-no', true);
                                        if ($product_no) {
                                            $display_title = $product_no . ' ' . $display_title;
                                        }
                                    }
                                    echo esc_html($display_title);
                                    ?>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php wp_reset_postdata(); ?>
                <?php endforeach; ?>

                <?php if ($max_pages > 1) :
                    $base_url = get_search_link($search_query);
                    $pagination = paginate_links(array(
                        'base'      => add_query_arg('result_page', '%#%', $base_url),
                        'format'    => '',
                        'current'   => $result_page,
                        'total'     => $max_pages,
                        'type'      => 'plain',
                        'prev_text' => '« ' . lisun_theme_text( 'Previous' ),
                        'next_text' => lisun_theme_text( 'Next' ) . ' »',
                    ));
                    if ($pagination) : ?>
                        <div class="search-pagination"><?php echo wp_kses_post($pagination); ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php else : ?>
                <p class="list"><?php esc_html_e('Sorry, no results found for your search.', 'lisun'); ?></p>
            <?php endif; ?>

            <div class="sharethis-inline-share-buttons" style="z-index:-1;padding: 10px 0 10px 0px;"></div>
            <div class="leave_form">
                <h3><?php echo esc_html( lisun_theme_text( 'Leave a Message' ) ); ?></h3>
                <p><?php echo esc_html( 'zh' === lisun_theme_language() ? '您的电子邮件地址不会被公开。必填字段已标记 *' : 'Your email address will not be published. Required fields are marked *' ); ?></p>
                <?php echo do_shortcode( '[wpforms id="' . absint( lisun_theme_form_id( 'message' ) ) . '"]' ); ?>
            </div>
            <script>
            (function () {
                function alignSearchEnquiryForms() {
                    document.querySelectorAll('.search_info .leave_form .wpforms-form').forEach(function (form) {
                        var captcha = form.querySelector('.wpforms-field-captcha');
                        var submit = form.querySelector('.wpforms-submit-container');
                        if (!captcha || !submit || captcha.closest('.search-captcha-submit-row')) return;

                        var row = document.createElement('div');
                        row.className = 'search-captcha-submit-row';
                        captcha.parentNode.insertBefore(row, captcha);
                        row.appendChild(captcha);
                        row.appendChild(submit);
                    });
                }

                alignSearchEnquiryForms();
                window.setTimeout(alignSearchEnquiryForms, 300);
                window.setTimeout(alignSearchEnquiryForms, 1000);
            }());
            </script>
            <div class="clearfix"></div>
        </div>
    </div>

    <?php get_footer(); ?>
