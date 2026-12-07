<?php
/**
 * Navigation Mega Menu - LISUN GROUP
 * Version: 3.1 - Fixed hybrid device (iPad) tap to expand without navigation.
 *
 * Changelog 2026-06-08:
 * - For touch devices with width > 965px (tablets, touch laptops), tap on top-level menu
 *   expands mega menu and does NOT navigate to overview page.
 * - Mouse hover behavior unchanged for non-touch devices.
 * - Mobile (<=965px) uses hamburger panel with separate link and expand button.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Lisun_Nav
 */
class Lisun_Nav
{
    private static ?Lisun_Nav $instance = null;

    private array $product_categories = [];
    private array $product_info_map = [];
    private array $solutions = [];
    private array $all_solutions_list = [];
    private array $standards_organizations = [];
    private array $standards_groups = [];
    private string $default_product_icon;
    private array $custom_product_icons = [];

    private const CACHE_DURATION = 43200;
    private const CACHE_MIN_CATEGORIES = 3;
    private const CACHE_MIN_PRODUCTS = 5;

    private function get_cache_version(): string
    {
        $version = get_option('lisun_cache_version', 'v1');
        return $version;
    }

    private function cache_key(string $type): string
    {
        return "lisun_{$type}_" . $this->get_cache_version();
    }

    public static function invalidate_cache(): void
    {
        $current_version = get_option('lisun_cache_version', 'v1');
        $version_num = (int)str_replace('v', '', $current_version);
        $new_version = 'v' . ($version_num + 1);
        update_option('lisun_cache_version', $new_version);
        
        global $wpdb;
        $transients = $wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '_transient_lisun_%'");
        foreach ($transients as $transient) {
            $key = str_replace('_transient_', '', $transient);
            delete_transient($key);
        }
    }

    private function is_valid_menu(array $menu): bool
    {
        if (empty($menu) || count($menu) < self::CACHE_MIN_CATEGORIES) {
            return false;
        }
        $total_products = 0;
        foreach ($menu as $cat) {
            if (!isset($cat['children']) || empty($cat['children'])) {
                continue;
            }
            foreach ($cat['children'] as $sub) {
                if (isset($sub['products'])) {
                    $total_products += count($sub['products']);
                }
            }
        }
        return $total_products >= self::CACHE_MIN_PRODUCTS;
    }

    private function is_valid_info_map(array $map): bool
    {
        return !empty($map) && count($map) >= self::CACHE_MIN_PRODUCTS;
    }

    public static function get_instance(): Lisun_Nav
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->default_product_icon = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>';
        $this->load_custom_icons();

        $this->product_categories = $this->get_dynamic_product_menu();
        $this->product_info_map = $this->fetch_product_info_map();
        $this->init_solutions();
        $this->init_standards();
    }

    private function __clone() {}
    public function __wakeup()
    {
        throw new Exception('Cannot unserialize singleton');
    }

    private function get_dynamic_product_menu(): array
    {
        $cached = get_transient($this->cache_key('menu'));
        if (false !== $cached && is_array($cached) && $this->is_valid_menu($cached)) {
            // Older transient payloads did not include the category identity.
            // Rebuild those once so a later label rename cannot lose its icon.
            $has_stable_ids = true;
            foreach ($cached as $cached_category) {
                if (!array_key_exists('id', $cached_category)) {
                    $has_stable_ids = false;
                    break;
                }
            }
            if ($has_stable_ids) {
                return $cached;
            }
            delete_transient($this->cache_key('menu'));
        }

        global $wpdb;
        $table_cats = $wpdb->prefix . 'lisun_product_cats';
        $table_subcats = $wpdb->prefix . 'lisun_product_subcats';
        $table_items = $wpdb->prefix . 'lisun_product_items';
        $table_meta = $wpdb->prefix . 'lisun_product_meta';

        $table_check = $wpdb->get_var(
            $wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table_cats))
        );

        if ($table_check !== $table_cats) {
            return $this->get_default_menu();
        }

        // The attachment column is added by the backend migration. Keep the
        // front end compatible while a site is being upgraded.
        $icon_attachment_column = $wpdb->get_var(
            $wpdb->prepare("SHOW COLUMNS FROM {$table_cats} LIKE %s", 'icon_attachment_id')
        );
        $icon_attachment_select = '0 as cat_icon_attachment_id';
        if ('icon_attachment_id' === $icon_attachment_column) {
            $icon_attachment_select = 'c.icon_attachment_id as cat_icon_attachment_id';
        }

        $sql = $wpdb->prepare(
            "SELECT 
                c.id as cat_id, c.name as cat_name, c.icon as cat_icon, {$icon_attachment_select}, c.link as cat_link, c.sort_order as cat_order,
                s.id as subcat_id, s.name as sub_name, s.link as sub_link, s.sort_order as sub_order,
                i.product_id, m.image_url, m.model, m.description, i.sort_order as item_order
            FROM {$table_cats} c
            LEFT JOIN {$table_subcats} s ON s.cat_id = c.id
            LEFT JOIN {$table_items} i ON i.subcat_id = s.id
            LEFT JOIN {$table_meta} m ON m.product_id = i.product_id
            ORDER BY c.sort_order ASC, c.id ASC, s.sort_order ASC, s.id ASC, i.sort_order ASC, i.id ASC"
        );

        $rows = $wpdb->get_results($sql);
        if (empty($rows)) {
            delete_transient($this->cache_key('menu'));
            return $this->get_default_menu();
        }

        $menu = [];
        $cat_map = [];
        $subcat_map = [];

        foreach ($rows as $row) {
            if (!isset($cat_map[$row->cat_id])) {
                $cat_map[$row->cat_id] = count($menu);
                $menu[] = [
                    'id' => (int) $row->cat_id,
                    'label' => $row->cat_name,
                    'icon' => $row->cat_icon ?: '',
                    'icon_attachment_id' => (int) $row->cat_icon_attachment_id,
                    'link' => $row->cat_link ?: '#',
                    'children' => [],
                ];
                $subcat_map[$row->cat_id] = [];
            }

            if (null === $row->subcat_id) continue;
            $cat_idx = $cat_map[$row->cat_id];

            $sub_key = $row->cat_id . '_' . $row->subcat_id;
            if (!isset($subcat_map[$row->cat_id][$sub_key])) {
                $subcat_map[$row->cat_id][$sub_key] = count($menu[$cat_idx]['children']);
                $menu[$cat_idx]['children'][] = [
                    'name' => $row->sub_name,
                    'link' => $row->sub_link ?: '#',
                    'products' => [],
                ];
            }

            if (null === $row->product_id) continue;
            $sub_idx = $subcat_map[$row->cat_id][$sub_key];
            $permalink = get_permalink($row->product_id);
            $menu[$cat_idx]['children'][$sub_idx]['products'][] = [
                'link' => $permalink ?: '#',
                'image' => $row->image_url ?: '',
                'model' => $row->model ?: '',
                'desc' => $row->description ?: '',
            ];
        }

        if (empty($menu)) {
            $menu = $this->get_default_menu();
        }

        if ($this->is_valid_menu($menu)) {
            set_transient($this->cache_key('menu'), $menu, self::CACHE_DURATION);
        } else {
            delete_transient($this->cache_key('menu'));
        }
        return $menu;
    }

    private function load_custom_icons(): void
    {
        $svg_base = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 164 200" class="icon"><path d="M94.6 45.5c-.3.9-.6 3.8-.6 6.5 0 5.1 1.8 7.7 4.5 6.6 1.3-.5 1.5-1.9 1.3-7.3-.3-6.1-.5-6.8-2.4-7.1-1.3-.2-2.4.4-2.8 1.3m-27.2 8c-.9 2.1 5.5 11.7 7.5 11.3 2.6-.5 2.3-3-.9-8.1-3-4.7-5.6-6-6.6-3.2m53.1 3.2c-2.9 5.2-2.9 7.8-.1 7.8 2.1 0 8.2-9.8 7.1-11.5-1.5-2.4-4.4-.9-7 3.7M92 66.1C77.9 68.3 66.1 79.4 62.4 94c-2.9 11.6-.2 21.9 8.7 32.5 6.7 8 7.9 11.4 7.9 23.7v10.7l4.1 4.8c6.7 8 8.8 9.3 14.4 9.3 4.7 0 5.1-.2 11.2-6.4l6.3-6.5v-9.4c0-12.1 1.7-17.7 7.8-25.2 8.2-10.1 10.4-15.8 10.3-26.2-.3-21.4-20.2-38.5-41.1-35.2m15.7 7.1c8.1 3 16.5 11.5 18.7 18.8 3.3 11.1 1.3 19.3-7.5 30.9-5.7 7.6-8.9 14.2-8.9 18.2 0 1.8-.9 1.9-12.5 1.9-9.2 0-12.7-.3-12.9-1.3-.2-.6-.9-3.2-1.6-5.7-.6-2.6-3.6-7.9-7-12.5-6.6-9-9-15.3-8.9-23.4.1-12.8 8-22.8 21.7-27.7 5.5-1.9 12.4-1.7 18.9.8m2.8 76.8c0 1.3-2.1 1.5-13 1.5-11.6 0-13-.2-13.3-1.8s.6-1.7 13-1.5c11 .3 13.3.6 13.3 1.8m-.7 9.2c.3 1.6-.8 1.8-11.7 1.8-6.9 0-12.2-.4-12.6-1-1.5-2.5 1.1-3.1 12.3-2.8 10.2.3 11.7.5 12 2m-6.8 7.7c0 3.4-10.2 4.2-10.8.8-.3-1.4.5-1.7 5.2-1.7 3.1 0 5.6.4 5.6.9"/><path d="M94.4 78.5c-.9 2.2 1.4 4.5 4.5 4.5 3.9.1 10.4 3.3 13.3 6.8 1.5 1.9 3.1 5.5 3.8 8.8 1.2 5.5 3.1 7.7 5.2 5.6 1.8-1.8-.9-11.5-4.6-16.9-2.2-3.2-5.1-5.7-8.6-7.5-5.9-3.1-12.7-3.8-13.6-1.3m-47-5c-.8 2 0 3 5.3 6 5 2.8 7.3 2.7 7.3-.3 0-1.2-1.7-2.8-4.9-4.5-5.6-3.1-6.9-3.3-7.7-1.2m91.4 1.5c-8.1 5.1-5.3 9.2 2.9 4.4 5.4-3.1 6.3-4.1 5.6-6.1-.8-2-3.4-1.5-8.5 1.7m-99.5 25.6c-.9 2.5 2.4 4.4 7.6 4.4 5.5 0 7.4-1.1 6.9-3.6-.3-1.6-1.4-1.9-7.1-2.2-5.6-.2-6.8 0-7.4 1.4m101 0c-.9 2.4 2.4 4.4 7.2 4.4s8.1-2 7.2-4.4-13.5-2.4-14.4 0m-88.5 24.2c-4.8 2.7-6.2 5.7-3.3 6.8 2.3.9 12-4.8 12-7.1 0-3-3.3-2.9-8.7.3m82.4-.6c.4 3.2 10.2 8.5 12.3 6.8 2.3-1.9 1.8-2.8-3.2-6-5.9-3.7-9.6-4-9.1-.8"/></svg>';

        $svg_emc = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 104 115" class="icon"><path d="M62 20.4c0 .9.8 1.6 1.8 1.6 4.1 0 12.2 3.2 16.6 6.5 5.4 4.2 9.5 11.4 10.3 18.6.4 3.2 1.1 4.9 1.9 4.9 2.3 0 1.7-7.9-1-13.7-4.9-10.5-14.1-17.4-25.1-19-3.8-.5-4.5-.3-4.5 1.1"/><path d="M62 28.8c0 1.1 1.2 1.6 6.9 2.7 5.5 1.1 11.6 8.1 13.2 14.9 1.4 6.4 3.6 7.1 3.1 1-.5-6.2-4.3-12.5-9.5-15.8C71 28.7 62 26.8 62 28.8"/><path d="M62 37.5c0 .9.9 1.5 2.1 1.5 4.9 0 9 4.1 10.3 10.2.9 3.8 2.6 3.5 2.6-.3 0-4.4-3.6-9.9-7.6-11.5-4.4-1.8-7.4-1.8-7.4.1m-31.9 3.3c-6.7 9.5-6.7 24.9.1 34.5l2 2.8-5.1 11.3c-2.8 6.2-5.1 11.8-5.1 12.4 0 .9 4.2 1.2 15 1.2 8.3 0 15-.4 15-.9s-.9-2.8-1.9-5.2c-3.9-9-4.3-8.4 6.2-8.4 8.7 0 9.7-.2 14.3-3 6.6-4.1 6.9-6.9 1.5-15-6.2-9.4-8.9-12.1-10.2-10.8-.8.8.1 2.5 3.5 6.7 6.5 8 9.2 13.6 6.5 13.6-1.5 0-12.5-7.7-16.7-11.6l-3.5-3.3 4.2-5c3.3-3.9 4.9-5.1 7.1-5.1 3.2 0 6-2.3 6-4.9 0-2.2-3.1-5.1-5.3-5.1-2.5 0-5.9 3.8-5.3 5.8.4 1.2-1 3.3-4.5 6.7l-5.1 5-3.8-4.3C40.4 53.1 34 43.6 34 42c0-2.4 9.8 2.9 16.3 8.8 2.2 2.1 3 2.3 4 1.3s.5-1.8-2.3-4.2c-6.1-5.1-12.7-9-16.3-9.6-3-.4-3.7-.1-5.6 2.5m17.3 24c5 5.2 11.9 11.2 15.3 13.4s6 4.4 5.7 4.9c-.8 1.3-7.5 2.9-12.5 2.9-6.8 0-13.1-2.6-18.2-7.5-7-6.6-9.1-11.5-9.1-20.5 0-4.1.5-8.8 1.2-10.4l1.3-2.9 3.6 5.4c2 2.9 7.7 9.6 12.7 14.7m-8.7 18.8c2.9 1.9 4.5 4.1 6.5 9.2 1.5 3.6 2.6 6.7 2.4 6.9s-5.1.2-10.9.1l-10.6-.3 4.1-9.3c2.3-5 4.2-9.2 4.4-9.2s2 1.2 4.1 2.6"/></svg>';

        $svg_env = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 108 102" class="icon"><path d="M76.5 12.1c-1.5.5-3.7 1.7-4.9 2.7-1.1 1.1-3.7 2.2-5.6 2.6-1.9.3-4.8 1.9-6.5 3.5-1.6 1.6-4.2 4.1-5.7 5.5-3.4 3-3.7 7.7-.8 10.6 1.9 1.9 3.3 2 22 2 20 0 20.1 0 22.5-2.5 4.6-4.5 2.2-13.3-4-14.9-1.4-.4-2.5-1.3-2.5-2 0-2.3-5.7-7.3-8.8-7.8-1.6-.2-4.1-.1-5.7.3m6.3 3c3.1 1.1 6.2 4.7 6.2 7.3 0 .8 1.1 1.6 2.7 1.8 1.4.2 3.5 1.5 4.5 2.9 1.6 2.1 1.7 3 .8 5.1-2.1 4.4-4.7 4.9-23.3 4.3-10.1-.4-17.7-1.1-18.5-1.7-.7-.6-1.2-2.3-1-3.7.2-2 1.1-2.8 3.6-3.6 2-.6 3.2-1.5 3.2-2.7 0-2.5 4.5-5.2 7.4-4.4 1.8.4 2.8 0 4-2 1.5-2.1 4.5-4.1 6.7-4.3.3-.1 2 .4 3.7 1M37.3 32.3c-2.8 1.6-6 5.7-7.9 10.3-1.2 2.9-1.4 5.5-.9 11 .4 4.9.3 7.4-.5 7.9-1.7 1.1-3.9-1.3-4.2-4.7-.5-5.3-2.3-4.2-6.1 4-5.7 12.1-5 19.9 2.7 28 6 6.5 16 9.4 10.6 3.2-1.2-1.4-2-3.7-2-6 0-3.7.1-3.7 3.8-3.6l3.7.1.1-5c0-2.8.1-5.6.2-6.3.3-1.6 2.2-1.6 2.2.1 0 .7 1.8 3.6 4 6.6 4.5 6 5 9.5 2 13.4-2.2 2.8-2.6 4.7-1 4.7 2.6 0 9.1-4.3 12.4-8.2 6.7-7.7 7.1-15.7 1.6-27.4-2.3-5-3.1-7.7-2.7-10.1.3-1.8.1-3.5-.4-3.9-1.3-.7-6.9 4.4-6.9 6.3 0 2.2-1.4 1.4-3.8-2.1-4.1-6-4.7-10.6-2.6-17.9.6-2-1.1-2.2-4.3-.4m5.9 22.1c2.4 3.5 4.8 6.4 5.3 6.2.6-.1 1.1-1.6 1.3-3.2.6-5.3 1.7-4.5 5.5 4 4 9.2 4.5 13.7 2.1 19.4-1.4 3.4-6 9.2-7.3 9.2-.3 0-.6-1.8-.6-3.9-.1-2.9-1.2-5.5-4.3-10.1-3.3-4.9-4-6.8-3.5-9.1.7-3.7-1.4-3.9-4.8-.3-1.7 1.8-2.5 4.1-3 8.2-.5 5.4-.6 5.6-1.7 3-.6-1.6-1.4-2.8-1.7-2.8-1.6 0-4.5 7-4.5 10.9v4.5l-3-2.9c-6.2-6-7.8-15-3.9-22.7 1.8-3.5 2.3-4 3.3-2.6 1.7 2.3 5 3 7.2 1.4 1.6-1.3 1.9-2.7 1.9-10.8 0-8.4.3-9.8 2.5-13.1l2.5-3.6 1.1 5.9c.8 3.8 2.7 8.1 5.6 12.4m18.4-9.6c-2 3.8-2 5.2-.2 5.2s4-6 2.7-7.3c-.6-.6-1.5.3-2.5 2.1m12 .3c-1.4 3.3-.8 5.7 1.2 4.5 1.5-.9 2.4-5.8 1.3-6.9-.7-.7-1.5 0-2.5 2.4m12.4-.2c-1.4 2.7-1.3 5.4.2 4.9.7-.3 1.8-1.9 2.5-3.6 1.1-2.7 1.1-3.2-.2-3.2-.8 0-1.9.9-2.5 1.9M65.5 55.2c-.8 2.1-1 3.7-.4 4.2 1.3 1.4 2.7-.3 3.5-4.2.9-4.3-1.2-4.3-3.1 0m12.5-.1c-1 2.2-1 3.3-.2 4.1.9.9 1.5.3 2.6-2.3.8-1.8 1.2-3.7 1-4.1-1-1.6-2.2-.7-3.4 2.3"/></svg>';

        $svg_elec = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 104 107" class="icon"><path d="M47.1 15.6c-7.3 5.6-15.9 8.6-27.6 9.6l-3 .3-.3 14.9c-.3 16.2.7 22.4 5.4 32.2 3.7 7.8 13.9 17.5 23 22.1l7.4 3.6 7.4-3.6c8.9-4.5 18-13.1 22.3-21.4 5.2-9.9 6.4-16.9 6.1-33.3l-.3-14.5-7.2-.7c-8.1-.8-18.1-4.5-23.3-8.6-5.3-4.2-5.2-4.2-9.9-.6m9.5 3.5c6.5 4.5 12.8 7 20.8 8.3l7.1 1.2.3 11c.4 13.9-1.1 23-4.8 30.4-4.3 8.5-12.7 17-20.9 21.4l-7 3.7-6.3-3.2c-3.4-1.7-9.1-5.9-12.5-9.2C22.5 72.4 19.1 62.3 19 40.9V28.3l5.9-.6c7.5-.8 15.8-3.9 21.8-8.2 2.7-1.9 4.9-3.4 5.1-3.4.2-.1 2.3 1.3 4.8 3"/><path d="M43.9 26.1c-4.2 2.1-10.5 4.5-14 5.2l-6.4 1.3-.3 7.9c-.6 15 2.3 26.1 9.1 35.2C35.7 80.3 49 90 51.9 90s13.3-7.3 18.3-12.9c7.3-8.1 9.1-13.9 9.6-30.9l.4-14.2h-2.6c-3.5 0-15.8-4.4-21.2-7.5-2.3-1.4-4.4-2.5-4.6-2.4-.2 0-3.7 1.8-7.9 4m13.8 2.3c4.2 2.4 7.4 3.6 15.1 5.6l4.4 1.1-.4 12.7c-.3 11.4-.6 13.3-3.1 18.3-3.6 7.5-9.2 13.6-16 17.7l-5.6 3.4-3.6-1.8c-6.6-3.1-14.2-11-18.1-18.8-3.3-6.7-3.6-8.2-4.1-18.8-.7-13.1-1-12.5 8.2-14.7 2.8-.7 7.5-2.5 10.5-4.1 6.7-3.5 7.4-3.6 12.7-.6"/><path d="M52.7 37.2c-2.9 3.9-12.6 19.4-13.4 21.4-.4 1.1.6 1.4 4.7 1.4h5.3l-.7 3.7C47 72.9 46.7 77 47.8 77c1.9 0 17.7-25.2 16.5-26.3-.3-.4-2.6-.7-5-.7-4.9 0-5-.2-3.3-9.1 1.3-6.7 0-8.2-3.3-3.7M51.5 49l-.7 4h4.6c2.5 0 4.6.2 4.6.5 0 .2-1.8 3.3-4.1 6.7l-4 6.3.3-4.5.3-4.5-4.2.2c-2.4.1-4.3-.3-4.3-.8 0-1.1 7-11.9 7.7-11.9.3 0 .2 1.8-.2 4"/></svg>';

        $svg_mech = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 110 111" class="icon"><path d="M75.6 16.6c-.9.8-1.6 2.1-1.6 2.9 0 2-2.3 2.4-5.1 1-2.2-1.2-2.7-1.1-5.1 1.3-2.8 2.6-3.6 5.6-1.8 6.7s1 3.5-1.5 4.1c-3.6.9-4.8 2.9-4.1 6.9.5 2.4 1.2 3.5 2.4 3.5 3.7 0 4.6 1.6 3.2 5-1.2 3-1.1 3.3 1.8 6.3 2.5 2.5 3.4 2.9 4.4 1.9 2.2-2.2 4.9-1.4 6.1 1.8 1.1 2.9 1.5 3.1 5.7 2.8 3.8-.3 4.5-.6 4.8-2.6.4-3 2.7-3.8 5.8-2.1 2.3 1.2 2.7 1 5.5-1.8 2.6-2.6 2.9-3.4 2-5.1-1.8-3.3-1.3-4.9 1.9-6.1 2.4-.8 3-1.6 3-4 0-4.2-.9-6.1-3-6.1-3 0-4.2-2.3-2.4-4.8 1.7-2.5.8-5.1-2.8-7.6-1.9-1.4-2.5-1.4-4.4-.1-2.7 1.8-5.4 1-5.4-1.6 0-3.6-6.6-5.2-9.4-2.3m6.4 4.8c0 3.4 5.1 5.2 8.4 3.1 2-1.4 2.5-1.4 3.5-.1 1 1.2.9 2-.3 3.8-1.9 3-.2 6.9 3.3 7.8 3.6.8 3.7 2.9.2 4.3-3.8 1.4-5.6 5.6-3.5 8.5 1.2 1.7 1.2 2.2 0 3.2-1.1.8-1.9.8-3.5-.2-2.9-1.8-7.3 0-8.1 3.2-.8 3.3-4.2 3.4-5 .1-.7-3.1-5.5-4.9-8.3-3.2-2.8 1.8-4.6-.2-2.8-3 1.7-2.9-.3-7.7-3.5-8.5-3.1-.8-3.2-4.1-.2-4.6 3.1-.4 5.3-5 3.8-7.9-1.6-3 .2-4.9 3-3.1 2.7 1.6 8-.9 8-3.8 0-1.5.7-2 2.5-2 2 0 2.5.5 2.5 2.4"/><path d="M73.3 31.4c-2.2 1.9-2.8 3.2-2.8 6.6 0 5.4 3.8 9 9.3 9 6.1-.1 9.9-4.6 8.8-10.6-1.3-6.9-9.8-9.7-15.3-5m9.5 2.2c4.1 2.8 1.8 10.4-3.1 10.4-5.1 0-7.4-6.3-3.7-10 2.4-2.4 3.8-2.5 6.8-.4M38.5 51.9c-1 4.6-2.7 5.5-6.4 3.4-3.5-2-5.2-1.4-8.4 2.9-1.9 2.5-1.9 2.7-.1 5.6 2.1 3.7 1 5.6-3.6 6.6-2.9.5-3 .8-3 5.6s.1 5.1 3 5.6c4.6 1 5.7 2.9 3.6 6.5-1.8 3-1.6 3.7 1.8 7.6 2.3 2.7 4.3 2.9 7.3.8 2.9-2 4.8-1.1 6 2.8.8 3 1.2 3.2 5.6 3.5 4.6.3 4.8.2 6.2-3.2 1.9-4.5 3.1-5.1 6-3.2 3.3 2.2 4.4 2 7.7-1.1 3.2-3 3.5-4.9 1.2-7.4-2.4-2.7-1-5.7 2.9-6.1 3.1-.3 3.2-.4 3.5-5.6.3-5.1.2-5.2-2.7-5.8-4.5-.9-5.7-2.8-3.7-5.9 2.2-3.3 2-4.2-1.1-7.6-3.2-3.3-4.9-3.6-8.1-1.3-2.8 1.9-4.7.7-5.6-3.6-.5-2.9-.8-3-6-3s-5.5.1-6.1 2.9m9.3 3.3c1 4.1 5.8 5.9 9.8 3.8 2.1-1.2 2.7-1.1 4.1.3 1.5 1.4 1.5 1.8.1 3.9-2.3 3.5 0 8.6 4.2 9.5 2.6.5 3.1 1 2.8 3.1-.2 1.9-1.1 2.8-3.3 3.4-4.2 1-6.1 5.9-3.8 9.5 1.5 2.2 1.5 2.6 0 4-1.4 1.4-2 1.5-4.1.3-4-2.1-9-.2-9.6 3.5-.4 2.3-1.1 3.1-3 3.3-2.1.2-2.7-.3-3.5-3s-1.7-3.5-4.7-4.2c-3-.8-4.1-.6-5.6.7-1.8 1.6-2 1.6-3.7-.3-1.6-1.8-1.6-2.1-.2-4.4 2.4-3.6.6-8.3-3.6-9.4-2.5-.6-3.2-1.4-3.2-3.2s.7-2.6 3-3.2c3.9-1 6.3-6.3 4-8.8-1.9-2.1-1.9-2.9.2-5.2 1.5-1.7 1.7-1.7 3.5-.1 1.5 1.3 2.6 1.5 5.6.7 3-.7 3.9-1.5 4.7-4.2 1.3-4.5 5.1-4.5 6.3 0"/><path d="M38.8 66.7c-1.5 1-3.4 3.4-4.3 5.5-4.3 10.8 9.6 19.4 17.9 11.2 3.4-3.5 4.1-7.5 2-11.9-2.8-6.1-10-8.2-15.6-4.8m11.5 4.4c.9 1.2 1.7 3.4 1.7 5 0 6.6-8.8 9.5-12.9 4.3-2.8-3.6-2.6-7 .5-10.1 2-2 3.1-2.4 5.7-1.9 1.8.3 4 1.6 5 2.7"/></svg>';

        $svg_mat = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 95 117" class="icon"><path d="M63.2 8.2c-.7.7-1.2 2.4-1.2 3.8 0 3.1-2.4 5.7-5.8 6.2-1.4.2-5.5 4.2-11 10.7-4.8 5.7-9.6 10.5-10.6 10.7-2.6.4-3.6 2.2-3.5 6.9 0 2.2-.1 5.1-.3 6.4-.2 1.6.5 3 2.3 4.3 2.3 1.7 3 1.8 5 .7 1.3-.7 3.8-1.2 5.5-1.1 3.1.2 6.8-2.5 6.2-4.6-.2-.5.7-2.3 1.8-3.9 1.9-2.5 2.7-2.8 6.2-2.5 3.7.4 4.3.8 6.3 4.9 4.1 8.5.8 18.5-6.3 19.1-2 .2-4.4 1.2-5.3 2.3-2.1 2.2-5.7 2.4-10 .4l-3-1.3 3.8-.1 3.8-.1-.3-4.3-.3-4.2h-31l-.3 4.2-.3 4.3h6c3.4 0 6.1.4 6.1.8s1.7 2.5 3.8 4.6c4.2 4.4 10.3 7.5 14.5 7.6 1.8 0 2.7.4 2.5 1.2-.3.9-4 1.4-12.9 1.5-6.8.2-13.4.5-14.5.8-2.3.5-5 5.7-3.9 7.4.4.7 10.4 1.1 30.1 1.1 25.8 0 29.5-.2 30.1-1.6.8-2.1-1.4-6.5-3.6-7.1-1-.2-2.7-2.3-3.8-4.6l-2-4.1 3.3-4.3c4.3-5.6 5.8-11.2 5.1-19.1-.4-5.2-1.1-7.2-4.3-11.9-6.5-9.4-6.7-9.9-4.9-12.7.9-1.4 1.4-3 1-3.5-1-1.7 2.5-6.1 4.9-6.1 2.6 0 4.6-1.8 4.6-4 0-1.9-9.1-10-11.2-10-.8 0-1.9.5-2.6 1.2m7 5.7c1.8 1.6 3 3.2 2.6 3.6-.3.4-2.4-.9-4.5-2.9-4.5-4.2-2.8-4.9 1.9-.7m-3.3 6.2c-1.4 2.6-2.8 3.2-4.4 1.9-1.2-1-1.2-1.5.1-3.5s1.9-2.2 3.4-1.3c1.4.9 1.6 1.6.9 2.9m-6.1 4.8c4.3 3.7 3.5 6.1-1.9 6.1-5.3 0-8.2 3.1-7.7 8.3.3 2.7-.2 4.5-1.8 6.4l-2.1 2.7-4.2-3.3c-4.7-3.8-5.4-1.9 5.9-15.4 3.5-4.2 6.9-7.7 7.5-7.7.5.1 2.5 1.3 4.3 2.9m1 10.3c1.7 1.7 1.5 5.3-.3 6.8-2 1.7-6.2.5-7-2-1.4-4.4 4.1-8 7.3-4.8M70.3 48c3.5 7 3.6 13.3.2 20-2.7 5.3-4.2 6.7-5.6 5.3-.5-.5.2-2.9 1.6-5.7 3.3-6.5 3.3-13.6.2-19.1-2.4-4.1-2.5-6.9-.3-6.3.6.2 2.3 2.8 3.9 5.8m-30.5-1.3c2.5 2.1 5 4.1 5.6 4.5.7.5.7 1.1.1 1.7-1 1-11.5-7.2-11.5-9 0-1.6 1.2-1 5.8 2.8m-1.9 5.7c.9 1 .9 1.6.1 2.1-1.6 1-4-.2-4-2 0-1.9 2.4-2 3.9-.1m4.9 13.5c.6.1 1.2.5 1.2 1.1s-5 1-13 1c-7.6 0-13-.4-13-1 0-.9 12.5-1.7 20-1.3 1.9.1 4.1.2 4.8.2M35.5 72c1 1.7 8.2 5 10.8 5 1.3 0 2.6.3 3 .6 1.2 1.2-.6 3.4-2.7 3.4-4.5-.1-15.6-6.6-15.6-9.2 0-1.2 3.8-1 4.5.2m28.7 7c1.5 3 2.7 6.1 2.7 6.7.1 1-2.1 1.3-7.9 1.3-8.8 0-8.7.1-6.8-6.4 2.7-9.6 7.8-10.2 12-1.6m8.6 12.7c.3 1-5.3 1.3-25.7 1.3-23.6 0-28.3-.4-26.4-2.4.4-.3 12.1-.5 26-.4 14.4.1 26.1.7 26.1 1.5"/></svg>';

        $this->custom_product_icons = [
            'Lighting & Photometry' => $svg_base,
            'EMC Test System' => $svg_emc,
            'Environmental Chamber' => $svg_env,
            'Electrical Safety Test' => $svg_elec,
            'Mechanics & Gauges' => $svg_mech,
            'Material & Optical Analysis' => $svg_mat,
        ];
    }


    private function get_default_menu(): array
    {
        return [
            [
                'label' => lisun_theme_text( 'Products' ),
                'id' => 0,
                'icon' => '',
                'link' => '#',
                'children' => [
                    [
                        'name' => lisun_theme_text( 'Please add categories in Tools → Product Management' ),
                        'link' => '#',
                        'products' => [],
                    ]
                ]
            ]
        ];
    }

    private function fetch_product_info_map(): array
    {
        $cached = get_transient($this->cache_key('info'));
        if (false !== $cached && is_array($cached) && $this->is_valid_info_map($cached)) {
            return $cached;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'lisun_product_meta';

        $table_check = $wpdb->get_var(
            $wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table_name))
        );

        if ($table_check !== $table_name) {
            delete_transient($this->cache_key('info'));
            return [];
        }

        $results = $wpdb->get_results(
            "SELECT product_id, image_url, model, description FROM {$table_name}",
            ARRAY_A
        );

        $map = [];
        if ($results) {
            foreach ($results as $row) {
                $map[$row['product_id']] = [
                    'image' => $row['image_url'],
                    'model' => $row['model'],
                    'desc' => $row['description'],
                ];
            }
        }

        if ($this->is_valid_info_map($map)) {
            set_transient($this->cache_key('info'), $map, self::CACHE_DURATION);
        } else {
            delete_transient($this->cache_key('info'));
        }
        return $map;
    }

    private function icon_uploads_base(): string
    {
        $up  = wp_upload_dir();
        $dir = $up['basedir'] . '/2026/05/';
        if (is_dir($dir)) {
            return $up['baseurl'] . '/2026/05/';
        }
        return 'https://www.lisungroup.com/wp-content/uploads/2026/05/';
    }

    private function init_solutions(): void
    {
        $this->solutions = [
            'featured' => [
                ['slug' => 'leds-luminaire', 'name' => 'LEDs and Luminaire Test Solutions', 'link' => home_url('/applications/leds-and-luminaire-test-solutions.html'), 'zh_link' => '/applications/2382.html'],
                ['slug' => 'lm79-lm80', 'name' => 'LM-79 and LM-80 Test Solutions', 'link' => home_url('/applications/lm-79-and-lm-80-test-solutions.html'), 'zh_link' => '/applications/2394.html'],
                ['slug' => 'led-driver', 'name' => 'LED Driver Test Solutions', 'link' => home_url('/applications/led-driver-test-solutions.html'), 'zh_link' => '/applications/2397.html']
            ],
            'popular' => [
                ['slug' => 'household-appliances', 'name' => 'Household Appliances Test Solutions', 'link' => home_url('/applications/household-applicances-test-solutions.html'), 'zh_link' => '/applications/2417.html'],
                ['slug' => 'mobile-network', 'name' => 'Mobile and Network Test Solutions', 'link' => home_url('/applications/mobile-and-network-test-solutions.html'), 'zh_link' => '/applications/2391.html'],
                ['slug' => 'automotive-electronics', 'name' => 'Automotive Electronics Test Solutions', 'link' => home_url('/applications/automotive-electronics-test-solutions.html'), 'zh_link' => '/applications/3163.html'],
                ['slug' => 'audio-video-it', 'name' => 'Audio-Video and IT Test Solutions', 'link' => home_url('/applications/audio-video-information-communication-test-solution.html'), 'zh_link' => '/applications/12475.html'],
                ['slug' => 'cable-wire', 'name' => 'Cable and Wire Test Solutions', 'link' => home_url('/applications/cable-and-wire-test-solutions.html'), 'zh_link' => '/applications/2418.html'],
                ['slug' => 'plugs-sockets', 'name' => 'Plugs and Sockets Test Solutions', 'link' => home_url('/applications/plugs-and-sockets-test-solutions.html'), 'zh_link' => '/applications/2416.html'],
                ['slug' => 'power-switch', 'name' => 'Power Switch Test Solutions', 'link' => home_url('/applications/switches-for-household-and-similar-fixed-electrical-test-solution.html'), 'zh_link' => '/applications/12294.html'],
                ['slug' => 'transformer', 'name' => 'Transformer Test Solutions', 'link' => home_url('/applications/transformer-test-solutions.html'), 'zh_link' => '/applications/12700.html'],
                ['slug' => 'electric-toys', 'name' => 'Electric Toys Test Solutions', 'link' => home_url('/applications/electric-toys-test-solution.html'), 'zh_link' => '/applications/12803.html'],
                ['slug' => 'energy-meter', 'name' => 'Energy Meter Test Solutions', 'link' => home_url('/applications/energy-meter-test-solutions.html'), 'zh_link' => '/applications/12481.html'],
                ['slug' => 'motor-tool', 'name' => 'Motor-Operated Tool Test Solutions', 'link' => home_url('/applications/motor-operated-tool-test-solution.html'), 'zh_link' => '/applications/12893.html']
            ]
        ];

        $this->all_solutions_list = array_merge($this->solutions['featured'], $this->solutions['popular']);
    }

    private function init_standards(): void
    {
                        // 优先从数据库读取标准数据
        if (function_exists('lisun_get_standards_from_db')) {
            $db_data = lisun_get_standards_from_db();
            if ($db_data !== null && !empty($db_data['organizations'])) {
                $this->standards_organizations = $db_data['organizations'];
                $this->standards_groups = $db_data['groups'];
                return;
            }
        }

        // 数据库无数据时使用默认硬编码数据
        $uploads_base = 'https://www.lisungroup.com/wp-content/uploads/2026/05/';

        $this->standards_organizations = [
            'IEC' => [
                'name' => 'IEC International Electrotechnical Commission',
                'link' => home_url('/standards/iec-international-electrotechnical-commission/'),
                'icon' => $uploads_base . 'IEC-100x100-1.jpg',
                'standards' => [
                    ['name' => 'IEC 60335-1', 'link' => home_url('/standards/iec-60335-1-household-and-similar-electrical-appliances-safety-part-1-general-requirements.html')],
                    ['name' => 'IEC 62368-1', 'link' => home_url('/standards/iec-62368-1-audio-video-information-and-communication-technology-equipment-part-1-safety-requirements.html')],
                    ['name' => 'IEC 60598-1', 'link' => home_url('/standards/iec-60598-1-edition-9-luminaires-part-1-general-requirements-and-tests.html')],
                    ['name' => 'IEC 61058-1', 'link' => home_url('/standards/iec-61058-1-switches-for-appliances-part-1-general-requirements.html')],
                    ['name' => 'IEC 60669-1', 'link' => home_url('/standards/iec-60669-1-edition-4-0-switches-for-household-and-similar-fixed-electrical-installations-part-1-general-requirements.html')],
                    ['name' => 'IEC 60227-1', 'link' => home_url('/standards/iec-60227-1-polyvinyl-chloride-insulated-cables-of-rated-voltages.html')],
                    ['name' => 'IEC 60670-1', 'link' => home_url('/standards/iec-60670-1-boxes-enclosures-for-electrical-accessories-for-household-and-similar-fixed-electrical-installations.html')],
                    ['name' => 'IEC 60884-1', 'link' => home_url('/standards/iec-60884-1-plugs-and-socket-outlets.html')],
                    ['name' => 'IEC 60529', 'link' => home_url('/standards/iec-60529-degrees-of-protection-provided-by-enclosures-ip-code.html')],
                    ['name' => 'IEC 60238', 'link' => home_url('/standards/iec-60238-edison-screw-lampholders.html')],
                    ['name' => 'IEC 60950-1', 'link' => home_url('/standards/iec-60950-1-information-technology-equipment-safety-part-1-general-requirements.html')],
                    ['name' => 'IEC 61010-1', 'link' => home_url('/standards/iec-61010-1-safety-requirements-for-electrical-equipment-for-measurement-control-and-laboratory.html')],
                    ['name' => 'IEC 61032', 'link' => home_url('/standards/iec-61032-protection-of-persons-and-equipment-by-enclosures-probes-for-verification.html')],
                    ['name' => 'IEC 60809', 'link' => home_url('/standards/iec-608092023-lamps-for-road-vehicles-dimensional-electrical-and-luminous-requirements.html')]
                ]
            ],
            'ISO' => [
                'name' => 'ISO International Organization for Standardization',
                'link' => home_url('/standards/iso-international-organization-for-standardization/'),
                'icon' => $uploads_base . 'ISO-100x100-1.jpg',
                'standards' => [
                    ['name' => 'ISO 4064-2', 'link' => home_url('/standards/iso4064-2-water-meters-for-cold-potable-water-and-hot-water-part-2-test-methods.html')],
                    ['name' => 'ISO 2678', 'link' => home_url('/standards/iso-2678.html')],
                    ['name' => 'ISO 7137', 'link' => home_url('/standards/iso-7137.html')],
                    ['name' => 'ISO/DIS 12346', 'link' => home_url('/standards/iso-dis-12346.html')],
                    ['name' => 'ISO 8995 CIE S 008', 'link' => home_url('/standards/iso-8995-cie-s-008.html')]
                ]
            ],
            'CIE' => [
                'name' => 'CIE International Commission on Illumination',
                'link' => home_url('/standards/cie-international-commission-on-illumination/'),
                'icon' => $uploads_base . 'cie-international-ommission-on-illumination-aspect-ratio-90x90-100x100-1.png',
                'standards' => [
                    ['name' => 'CIE S 025/E', 'link' => home_url('/standards/cie-s-025-e-2015.html')],
                    ['name' => 'CIE 70', 'link' => home_url('/standards/cie-70-1987.html')],
                    ['name' => 'CIE 084', 'link' => home_url('/standards/cie-084-1989.html')],
                    ['name' => 'CIE 088', 'link' => home_url('/standards/cie-088-2004.html')],
                    ['name' => 'CIE 121', 'link' => home_url('/standards/cie-121-1996.html')],
                    ['name' => 'CIE 127', 'link' => home_url('/standards/cie-127-2007.html')]
                ]
            ],
            'EN' => [
                'name' => 'EN European Standard',
                'link' => home_url('/standards/en-european-standard/'),
                'icon' => $uploads_base . 'EN-100x100-1.jpg',
                'standards' => [
                    ['name' => 'EN 61032', 'link' => home_url('/standards/en-61032-protection-of-persons-and-equipment-by-enclosures-probes-for-verification.html')],
                    ['name' => 'EN 50075', 'link' => home_url('/standards/en-50075-flat-non-wirable-two-pole-plugs-25-a-250-v.html')],
                    ['name' => 'EN/BS 1363-2', 'link' => home_url('/standards/bs1363-2-2023-13-a-plugs-socket-outlets-adaptors-and-connection.html')],
                    ['name' => 'EN/BS 12464-1', 'link' => home_url('/standards/bs-en-12464-1.html')],
                    ['name' => 'VDE 0470-1', 'link' => home_url('/standards/vde0470-1-2017-plugs-and-sockets-for-household-and-similar-purposes.html')]
                ]
            ],
            'UL' => [
                'name' => 'UL Underwriters Laboratories',
                'link' => home_url('/standards/ul-underwrites-laboratories-inc/'),
                'icon' => $uploads_base . 'UL-100x100-1.jpg',
                'standards' => [
                    ['name' => 'UL 498', 'link' => home_url('/standards/ul-498-standard-for-safety-attachment-plugs-and-receptacles.html')],
                    ['name' => 'UL 499', 'link' => home_url('/standards/ul-499-standard-for-safety-electric-heating-appliances.html')],
                    ['name' => 'UL 507', 'link' => home_url('/standards/ul-507-standard-for-safety-electric-fans.html')],
                    ['name' => 'UL 639', 'link' => home_url('/standards/ul-639-standard-for-safety-intrusion-detection-units.html')],
                    ['name' => 'UL 749', 'link' => home_url('/standards/ul-749-standard-for-safety-household-dishwashers.html')],
                    ['name' => 'UL 1082', 'link' => home_url('/standards/ul-1082-standard-for-safety-household-electric-coffee-makers-and-brewing-type-appliances.html')],
                    ['name' => 'UL 1989', 'link' => home_url('/standards/ul-1989-standard-for-safety-standby-batteries.html')],
                    ['name' => 'UL 2200', 'link' => home_url('/standards/ul-2200-standard-for-safety-stationary-engine-generator-assemblies.html')],
                    ['name' => 'UL 60065', 'link' => home_url('/standards/ul-60065-standard-for-safety-audio-video-and-similar-electronic-apparatus%e4%b8%80-safety-requirements.html')],
                    ['name' => 'UL 60950-1', 'link' => home_url('/standards/ul-60950-general-requirements.html')]
                ]
            ],
            'SASO' => [
                'name' => 'SASO Saudi Standards',
                'link' => home_url('/standards/saso-saudi-arabian-standards-organization/'),
                'icon' => $uploads_base . 'saso-saudi-arabian-standards-organization-aspect-ratio-90x90-100x100-1.png',
                'standards' => [
                    ['name' => 'SASO 2902', 'link' => home_url('/standards/saso-2902.html')],
                    ['name' => 'SASO 2870', 'link' => home_url('/standards/saso-2870-energy-efficiency-functionality-and-labeling-requirements-for-general-light-sources.html')],
                    ['name' => 'SASO 2927', 'link' => home_url('/standards/saso-2927-energy-efficiency-functionality-and-labeling-requirements.html')]
                ]
            ],
            'BIS' => [
                'name' => 'BIS Bureau of Indian Standards',
                'link' => home_url('/standards/bis-bureau-of-indian-standards/'),
                'icon' => $uploads_base . 'bis-bureau-of-indian-standards1-aspect-ratio-90x90-100x100-1.png',
                'standards' => [
                    ['name' => 'IS 16103-1', 'link' => home_url('/standards/is-16103-1-led-modules-for-general-lighting.html')],
                    ['name' => 'IS 16102-1', 'link' => home_url('/standards/is-16102-1-self-ballasted-led-lamps-for-general-lighting-services-part-1-safety-requirements.html')],
                    ['name' => 'IS 16102-2', 'link' => home_url('/standards/is-16102part-2-2017-self-ballasted-led-lamps-for-general-lighting-services-part-2-performance-requirements.html')],
                    ['name' => 'IS 15885-1', 'link' => home_url('/standards/is-15885-part-1-2011-safety-of-lamp-controlgear-part-1-general-requirements.html')],
                    ['name' => 'IS 15885-2', 'link' => home_url('/standards/is-15885-part-2-sec-13-2012-safety-of-lamp-controlgear-part-1-particular-requirements-section-13-d-c-or-a-c-supplied-electronic-controlgear-for-led-modules.html')],
                    ['name' => 'IS 16101', 'link' => home_url('/standards/is-16101-general-lighting-leds-and-led-modules-terms-and-definitions.html')],
                    ['name' => 'IS 15644', 'link' => home_url('/standards/is-156442006-safety-of-electric-toys.html')],
                    ['name' => 'IS 16107-2-1', 'link' => home_url('/standards/is-16107-2-12012-luminaires-performance-part-2-particular-requirements-section-1-led-luminaire.html')],
                    ['name' => 'IS 3854', 'link' => home_url('/standards/is-38542023-switches-for-domestic-and-similar-purposes%e4%b8%80-specification.html')],
                    ['name' => 'IS 1293', 'link' => home_url('/standards/is-12932019-plugs-and-socket-outlets-for-household-and-similar-purposes-of-rated-voltage-up-to-and-including-250-v-and-rated-current-up-to-and-including-16-a-specification.html')],
                    ['name' => 'IS 302-1', 'link' => home_url('/standards/afety-of-household-and-similar-electrical-appliances.html')]
                ]
            ]
        ];

        $this->standards_groups = [
            'Global' => ['IEC', 'ISO', 'CIE'],
            'European Union' => ['EN'],
            'North America' => ['UL'],
            'Other regions' => ['SASO', 'BIS']
        ];
    }

    public function get_product_categories(): array { return $this->product_categories; }
    public function get_product_info_map(): array { return $this->product_info_map; }
    public function get_all_solutions_list(): array { return $this->all_solutions_list; }
    public function get_solution_link( array $solution ): string {
        if ( 'zh' === lisun_theme_language() && ! empty( $solution['zh_link'] ) ) {
            return home_url( $solution['zh_link'] );
        }
        return (string) ( $solution['link'] ?? home_url( '/applications/' ) );
    }
    public function get_standards_organizations(): array { return $this->standards_organizations; }
    public function get_standards_groups(): array { return $this->standards_groups; }
    public function get_default_product_icon(): string { return $this->default_product_icon; }

    /**
     * Resolve a product category icon.
     *
     * Priority: media-library attachment, then the icon stored on the category
     * row (inline SVG or image URL - written by the admin snippet), then the
     * bundled per-category fallback set.
     */
    public function get_category_icon_html( string $label, string $icon, int $attachment_id = 0 ): string {
        if ( $attachment_id > 0 ) {
            $icon_url = wp_get_attachment_image_url( $attachment_id, 'full' );
            if ( $icon_url ) {
                return '<img class="icon" src="' . esc_url( $icon_url ) . '" alt="" aria-hidden="true">';
            }
        }

        $icon = trim( $icon );
        if ( '' !== $icon ) {
            if ( 0 === stripos( $icon, '<svg' ) ) {
                if ( ! preg_match( '/^<svg[^>]*class=/i', $icon ) ) {
                    $icon = preg_replace( '/^<svg/i', '<svg class="icon"', $icon, 1 );
                }
                // wp_kses lowercases attribute names on save; restore viewBox so
                // the icon keeps its intrinsic scale.
                $icon = preg_replace( '/\\bviewbox\\b/i', 'viewBox', $icon );
                return $icon;
            }
            if ( preg_match( '~^https?://~i', $icon ) ) {
                return '<img src="' . esc_url( $icon ) . '" alt="" class="icon" width="28" height="28" loading="lazy">';
            }
        }

        return $this->custom_product_icons[ $label ] ?? $this->default_product_icon;
    }


    public function get_custom_product_icons(): array { return $this->custom_product_icons; }

    public function get_solution_icons(): array
    {
        $uploads_base = 'https://www.lisungroup.com/wp-content/uploads/2026/05/';
        return [
            'leds-luminaire' => $uploads_base . 'leds-and-luminaries-test-solutions-400x400-1.png',
            'lm79-lm80' => $uploads_base . 'lm-79-19-100x100-1.jpg',
            'led-driver' => $uploads_base . 'LED-Driver-1-100x100-1.jpg',
            'household-appliances' => $uploads_base . 'Home-Appliances-1-100x100-1.jpg',
            'mobile-network' => $uploads_base . 'mobile-and-network-test-solutions-100x100-1.png',
            'automotive-electronics' => $uploads_base . 'automotive-electronics-test-solutions-100x100-1.png',
            'audio-video-it' => $uploads_base . 'audio-video-it-100x100-1.png',
            'cable-wire' => $uploads_base . 'wires-cables-100x100-1.jpg',
            'plugs-sockets' => $uploads_base . 'plug-socket-100x100-1.jpg',
            'power-switch' => $uploads_base . 'switch-100x100-1.jpg',
            'transformer' => $uploads_base . 'transformer-test-solution-100x100-1.jpg',
            'electric-toys' => $uploads_base . 'electr-toy-test-solution.jpg',
            'energy-meter' => $uploads_base . 'energy-meter-100x100-1.jpg',
            'motor-tool' => $uploads_base . 'Power-Tool-Test-Plan1-100x100-1.png',
        ];
    }

    public static function clear_cache(): void
    {
        $nav = self::get_instance();
        delete_transient($nav->cache_key('menu'));
        delete_transient($nav->cache_key('info'));
    }

    public static function clear_all_legacy_cache(): void
    {
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_lisun_%' OR option_name LIKE '_transient_timeout_lisun_%'");
    }
}

$lisun_nav = Lisun_Nav::get_instance();
$product_categories = $lisun_nav->get_product_categories();
$product_info_map = $lisun_nav->get_product_info_map();

add_action('lisun_product_data_updated', [Lisun_Nav::class, 'clear_cache']);
?>
<!-- ==================== Consent / GEO script ==================== -->
<script>
(function () {
  var consentMemoryKey = 'lisun_consent_choice_saved';

  function log() {
    var args = Array.prototype.slice.call(arguments);
    args.unshift('[LISUN GEO]');
    console.log.apply(console, args);
  }

  function getCookie(name) {
    var value = '; ' + document.cookie;
    var parts = value.split('; ' + name + '=');

    return parts.length === 2
      ? parts.pop().split(';').shift()
      : null;
  }

  // Share the cookie reader with the consent synchronisation block below.
  // Keeping one implementation avoids subtle parsing differences between
  // the GEO and Zaraz consent flows.
  window.LisunGetCookie = getCookie;

  function hasSavedConsentChoice() {
    var cfConsent = getCookie('cf_consent');
    var zarazConsent = getCookie('zaraz-consent');

    log('cf_consent cookie:', cfConsent ? 'EXISTS' : 'NOT FOUND');
    log('zaraz-consent cookie:', zarazConsent ? 'EXISTS' : 'NOT FOUND');

    if (cfConsent || zarazConsent) {
      log('Saved consent detected from consent cookie.');
      return true;
    }

    try {
      var saved =
        localStorage.getItem(consentMemoryKey) === '1';

      log(
        'localStorage ' + consentMemoryKey + ':',
        saved ? '1 / SAVED' : 'NOT SAVED'
      );

      return saved;
    } catch (error) {
      console.warn(
        '[LISUN GEO] Cannot read localStorage:',
        error
      );

      return false;
    }
  }

  // Reuse the same persisted-choice check in the Zaraz synchronisation block.
  window.LisunHasSavedConsentChoice = hasSavedConsentChoice;

  function rememberConsentChoice() {
    try {
      localStorage.setItem(consentMemoryKey, '1');

      log('Consent choice saved to localStorage.');
    } catch (error) {
      console.warn(
        '[LISUN GEO] Cannot write localStorage:',
        error
      );
    }
  }

  document.addEventListener(
    'zarazConsentChoicesUpdated',
    function () {
      log('EVENT: zarazConsentChoicesUpdated fired.');
      rememberConsentChoice();
    }
  );

  function applyGeoConsent() {
    log('--------------------------------');
    log('applyGeoConsent() START');

    log(
      'Zaraz available:',
      !!window.zaraz
    );

    log(
      'Consent API available:',
      !!(
        window.zaraz &&
        zaraz.consent
      )
    );

    log(
      'Consent APIReady:',
      !!(
        window.zaraz &&
        zaraz.consent &&
        zaraz.consent.APIReady
      )
    );

    if (hasSavedConsentChoice()) {
      log(
        'STOP: User already has a saved consent choice.'
      );
      log('applyGeoConsent() END');
      log('--------------------------------');
      return;
    }

    /*
     * Read the visitor country at runtime instead of embedding
     * CF-IPCountry in cacheable HTML. This keeps the decision
     * visitor-specific even when the page itself is cached.
     */
    fetch('/cdn-cgi/trace', {
      cache: 'no-store',
      credentials: 'same-origin'
    })
      .then(function (response) {
        return response.text();
      })
      .then(function (trace) {
        var countryMatch = trace.match(/^loc=([A-Z]{2})$/m);
        var country = countryMatch ? countryMatch[1] : '';

        log('Runtime country:', country || 'UNKNOWN');

        var countryKnown =
          /^[A-Z]{2}$/.test(country) &&
          country !== 'XX';

        var consentRequiredCountries = [
          /* EU / EEA */
          'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK',
          'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE',
          'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL',
          'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
          'IS', 'LI', 'NO',

          /* UK / Switzerland */
          'GB', 'CH'
        ];

        var requiresConsent =
          !countryKnown ||
          consentRequiredCountries.indexOf(country) !== -1;

        log('Country known:', countryKnown);
        log('requiresConsent:', requiresConsent);

        if (requiresConsent) {
          log('REGION RESULT: Consent-required region.');
          zaraz.consent.modal = true;
        } else {
          log('REGION RESULT: Non-consent-required region.');
          zaraz.consent.setAll(true);
          zaraz.consent.sendQueuedEvents();
          rememberConsentChoice();
        }
      })
      .catch(function (error) {
        /* Fail closed if the country lookup is unavailable. */
        console.warn('[LISUN GEO] Country lookup failed:', error);
        zaraz.consent.modal = true;
      });

    log('applyGeoConsent() END');
    log('--------------------------------');
  }

  /*
   * 检查脚本运行时 Zaraz 是否已经 Ready。
   */
  log('Script loaded.');

  if (
    window.zaraz &&
    zaraz.consent &&
    zaraz.consent.APIReady
  ) {
    log(
      'Consent API was already ready when script loaded.'
    );

    applyGeoConsent();
  } else {
    log(
      'Consent API not ready yet. Waiting for zarazConsentAPIReady...'
    );

    document.addEventListener(
      'zarazConsentAPIReady',
      function () {
        log('EVENT: zarazConsentAPIReady fired.');
        applyGeoConsent();
      }
    );
  }
})();
</script>

<script>
(function () {
  var initialSyncDone = false;

  var getCookie = window.LisunGetCookie;
  var hasSavedConsentChoice = window.LisunHasSavedConsentChoice;

  function getConsentState() {
    var choices = zaraz.consent.getAll() || {};

    var analyticsGranted =
      choices.LOsg === true;

    var advertisingGranted =
      choices.mQIy === true &&
      choices['tcf-purposes-1'] === true;

    var measurementGranted =
      advertisingGranted &&
      choices['tcf-purposes-7'] === true;

    var personalizationGranted =
      advertisingGranted &&
      choices['tcf-purposes-3'] === true &&
      choices['tcf-purposes-4'] === true;

    return {
      analytics_storage:
        analyticsGranted ? 'granted' : 'denied',

      ad_storage:
        advertisingGranted ? 'granted' : 'denied',

      ad_user_data:
        measurementGranted ? 'granted' : 'denied',

      ad_personalization:
        personalizationGranted ? 'granted' : 'denied'
    };
  }

  function pushConsentUpdate() {
    if (
      !window.zaraz ||
      !zaraz.consent ||
      !zaraz.consent.APIReady
    ) {
      return;
    }

    var consentState = getConsentState();

    if (typeof zaraz.set === 'function') {
      zaraz.set(
        'google_consent_update',
        consentState
      );
    }

    window.dataLayer = window.dataLayer || [];

    window.dataLayer.push({
      event: 'lisun_zaraz_consent_update',

      lisun_analytics_storage:
        consentState.analytics_storage,

      lisun_ad_storage:
        consentState.ad_storage,

      lisun_ad_user_data:
        consentState.ad_user_data,

      lisun_ad_personalization:
        consentState.ad_personalization
    });
  }

  /*
   * 页面初始化时：
   * 只有用户之前已经保存过选择，
   * 才恢复 granted 或 denied。
   */
  function syncInitialConsent() {
    if (initialSyncDone) {
      return;
    }

    if (
      !window.zaraz ||
      !zaraz.consent ||
      !zaraz.consent.APIReady
    ) {
      return;
    }

    initialSyncDone = true;

    /*
     * 用户还没有点击时不发送 denied update。
     * GTM 的 default denied 已经负责初始化。
     */
    if (!hasSavedConsentChoice()) {
      return;
    }

    pushConsentUpdate();
  }

  /*
   * 用户点击 Accept、Reject 或 Confirm 后同步。
   */
  function syncUserChoice() {
    if (
      !window.zaraz ||
      !zaraz.consent ||
      !zaraz.consent.APIReady
    ) {
      return;
    }

    try {
      localStorage.setItem(
        'lisun_consent_choice_saved',
        '1'
      );
    } catch (error) {
      /* 忽略本地存储错误 */
    }

    pushConsentUpdate();
  }

  /*
   * Zaraz Consent API 准备完成后，
   * 恢复之前保存的 Consent 状态。
   */
  document.addEventListener(
    'zarazConsentAPIReady',
    syncInitialConsent
  );

  /*
   * 用户作出新的 Consent 选择后同步。
   */
  document.addEventListener(
    'zarazConsentChoicesUpdated',
    syncUserChoice
  );

  /*
   * 如果 API 已经准备完成，则立即执行一次初始化检查。
   */
  if (
    window.zaraz &&
    zaraz.consent &&
    zaraz.consent.APIReady
  ) {
    syncInitialConsent();
  }
})();
</script>

<script>
(function () {
  var attempts = 0;
  var maxAttempts = 30;

  function updateConsentTitle() {
    var container =
      document.querySelector('.cf_modal_container');

    var root =
      container && container.shadowRoot;

    var title =
      root && root.querySelector('#cf_modal_title');

    if (title) {
      title.textContent = 'We value your privacy';
      return true;
    }

    return false;
  }

  if (!updateConsentTitle()) {
    var timer = setInterval(function () {
      attempts++;

      if (
        updateConsentTitle() ||
        attempts >= maxAttempts
      ) {
        clearInterval(timer);
      }
    }, 200);
  }

  document.addEventListener(
    'zarazConsentAPIReady',
    updateConsentTitle
  );
})();
</script>


<!-- ==================== BLUE TOP BAR (100% legacy shell) ==================== -->
<div class="out_wrap top_info">
    <div class="content_wrap">
        <?php $is_zh = ( 'zh' === lisun_theme_language() ); $top_contacts = lisun_theme_top_contacts(); ?>
        <?php if ( $is_zh ) : ?>
            <a class="<?php echo esc_attr( $top_contacts['email']['class'] ); ?>" href="<?php echo esc_url( $top_contacts['email']['href'] ); ?>" target="_bank"<?php echo ! empty( $top_contacts['email']['style'] ) ? ' style="' . esc_attr( $top_contacts['email']['style'] ) . '"' : ''; ?>>
                <?php echo esc_html( $top_contacts['email']['label'] ); ?>
            </a>
            <a class="<?php echo esc_attr( $top_contacts['wechat']['class'] ); ?>" href="<?php echo esc_url( $top_contacts['wechat']['href'] ); ?>" rel="nofollow" target="_bank" style="<?php echo esc_attr( $top_contacts['wechat']['style'] ); ?>">
                <?php echo esc_html( $top_contacts['wechat']['label'] ); ?>                <img class="ewmimg" src="<?php echo esc_url( $top_contacts['wechat']['image'] ); ?>" alt="wechat" style="display:none">
            </a>
            <a class="<?php echo esc_attr( $top_contacts['phone']['class'] ); ?>" href="<?php echo esc_url( $top_contacts['phone']['href'] ); ?>" rel="nofollow" target="_bank"<?php echo ! empty( $top_contacts['phone']['style'] ) ? ' style="' . esc_attr( $top_contacts['phone']['style'] ) . '"' : ''; ?>>
                <?php echo esc_html( $top_contacts['phone']['label'] ); ?>                <img class="ewmimg" src="<?php echo esc_url( $top_contacts['phone']['image'] ); ?>" alt="wechat" style="display:none">
            </a>
        <?php else : ?>
            <a class="<?php echo esc_attr( $top_contacts['email']['class'] ); ?>" href="<?php echo esc_url( $top_contacts['email']['href'] ); ?>"<?php echo ! empty( $top_contacts['email']['style'] ) ? ' style="' . esc_attr( $top_contacts['email']['style'] ) . '"' : ''; ?>><?php echo esc_html( $top_contacts['email']['label'] ); ?></a>
            <?php if ( isset( $top_contacts['wechat'] ) ) : ?>
                <a class="<?php echo esc_attr( $top_contacts['wechat']['class'] ); ?>" href="<?php echo esc_url( $top_contacts['wechat']['href'] ); ?>" rel="nofollow" target="_blank" style="<?php echo esc_attr( $top_contacts['wechat']['style'] ); ?>"><?php echo esc_html( $top_contacts['wechat']['label'] ); ?><span><img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url( $top_contacts['wechat']['image'] ); ?>" alt="wechat" width="150"></span></a>
            <?php endif; ?>
            <a class="<?php echo esc_attr( $top_contacts['phone']['class'] ); ?>" href="<?php echo esc_url( $top_contacts['phone']['href'] ); ?>"<?php echo ! empty( $top_contacts['phone']['style'] ) ? ' style="' . esc_attr( $top_contacts['phone']['style'] ) . '"' : ''; ?>><?php echo esc_html( $top_contacts['phone']['label'] ); ?><?php if ( ! empty( $top_contacts['phone']['image'] ) ) : ?><span><img src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo esc_url( $top_contacts['phone']['image'] ); ?>" alt="wechat" width="150"></span><?php endif; ?></a>
        <?php endif; ?>

        <div class="language">
            <a class="cur_language fa" href="javascript:;" aria-label="<?php esc_attr_e('Choose language', 'lisun'); ?>">
                <?php /* 2026-11-16 16:58 CST: Render the production Chinese flag directly because the demo hostname cannot be matched by the legacy language-switcher script; keep the English branch unchanged. */ echo $is_zh ? '<img src="/wp-content/uploads/2023/02/cn.jpg" height="11" width="14" alt="中文简体" style="position:absolute;top:0;bottom:0;left:0;margin:auto;background-color:#0088cc;"> 中文简体' : '<img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/en.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/en.png" height="16" width="16" alt="en" style="position:absolute;top:0;bottom:0;left:0;margin:auto;background-color:#0088cc;"> English'; ?>
            </a>
            <div class="list_language">
                <a href="//www.lisungroup.cn"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/zh-CN.png" alt="" aria-hidden="true" /> 中文简体</a>
                <a href="https://www.lisungroup.com" onclick="doGTranslate('en|en');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="English" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/en.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/en.png" height="16" width="16" alt="" aria-hidden="true" /> English</a>
                <a href="https://ru.lisungroup.com" onclick="doGTranslate('en|ru');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Русский" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/ru.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/ru.png" height="16" width="16" alt="" aria-hidden="true" /> Русский</a>
                <a href="https://es.lisungroup.com" onclick="doGTranslate('en|es');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Español" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/es.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/es.png" height="16" width="16" alt="" aria-hidden="true" /> Español</a>
                <a href="https://pt.lisungroup.com" onclick="doGTranslate('en|pt');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Português" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/pt.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/pt.png" height="16" width="16" alt="" aria-hidden="true" /> Português</a>
                <a href="https://tr.lisungroup.com" onclick="doGTranslate('en|tr');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Türkçe" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/tr.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/tr.png" height="16" width="16" alt="" aria-hidden="true" /> Türkçe</a>
                <a href="https://ar.lisungroup.com" onclick="doGTranslate('en|ar');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="العربية" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/ar.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/ar.png" height="16" width="16" alt="" aria-hidden="true" /> العربية</a>
                <a href="https://de.lisungroup.com" onclick="doGTranslate('en|de');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Deutsch" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/de.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/de.png" height="16" width="16" alt="" aria-hidden="true" /> Deutsch</a>
                <a href="https://pl.lisungroup.com" onclick="doGTranslate('en|pl');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Polski" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/pl.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/pl.png" height="16" width="16" alt="" aria-hidden="true" /> Polski</a>
                <a href="https://it.lisungroup.com" onclick="doGTranslate('en|it');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Italiano" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/it.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/it.png" height="16" width="16" alt="" aria-hidden="true" /> Italiano</a>
                <a href="https://fr.lisungroup.com" onclick="doGTranslate('en|fr');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Français" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/fr.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/fr.png" height="16" width="16" alt="" aria-hidden="true" /> Français</a>
                <a href="https://ko.lisungroup.com" onclick="doGTranslate('en|ko');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="한국어" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/ko.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/ko.png" height="16" width="16" alt="" aria-hidden="true" /> 한국어</a>
                <a href="https://th.lisungroup.com" onclick="doGTranslate('en|th');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="ไทย" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/th.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/th.png" height="16" width="16" alt="" aria-hidden="true" /> ไทย</a>
                <a href="https://vi.lisungroup.com" onclick="doGTranslate('en|vi');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="Tiếng Việt" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/vi.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/vi.png" height="16" width="16" alt="" aria-hidden="true" /> Tiếng Việt</a>
                <a href="https://ja.lisungroup.com" onclick="doGTranslate('en|ja');jQuery('div.switcher div.selected a').html(jQuery(this).html());return false;" title="日本語" class="nturl"><img src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/ja.png" data-gt-lazy-src="//www.lisungroup.com/wp-content/plugins/gtranslate/flags/16/ja.png" height="16" width="16" alt="" aria-hidden="true" /> 日本語</a>

                <script type="text/javascript">
                    jQuery('.language .cur_language').click(function() {
                        jQuery('.language img').each(function() {
                            if(!jQuery(this)[0].hasAttribute('src')) jQuery(this).attr('src', jQuery(this).attr('data-gt-lazy-src'))
                        });
                        if(!(jQuery('.language .list_language').is(':visible'))) {
                            jQuery('.language .list_language').stop(true,true).delay(100).slideDown(500);
                            jQuery('.language .cur_language a').toggleClass('open')
                        }
                    });
                    jQuery('.language .cur_language').click(function(){
                        if(jQuery('.language .list_language').css("display") == "block"){
                            jQuery('.language .list_language').show();
                        } else {
                            jQuery('.language .list_language').hide();
                        }
                    });
                    jQuery('.language').mouseleave(function(){
                        jQuery('.language .list_language').hide();
                    });
                    function doGTranslate(lang_pair) {
                        if(lang_pair.value) lang_pair=lang_pair.value;
                        if(lang_pair=='') return;
                        var lang=lang_pair.split('|')[1];
                        if(typeof _gaq!='undefined'){
                            _gaq.push(['_trackEvent', 'GTranslate', lang, location.hostname+location.pathname+location.search]);
                        } else {
                            if(typeof ga!='undefined') ga('send', 'event', 'GTranslate', lang, location.hostname+location.pathname+location.search);
                        }
                        var plang=location.hostname.split('.')[0];
                        if(plang.length !=2 && plang.toLowerCase() != 'zh-cn' && plang.toLowerCase() != 'zh-tw' && plang != 'hmn' && plang != 'haw' && plang != 'ceb') plang='en';
                        location.href=location.protocol+'//'+(lang == 'en' ? '' : lang+'.')+location.hostname.replace('www.', '').replace(RegExp('^' + plang + '[.]'), '')+gt_request_uri;
                    }
                </script>		 
            </div>
        </div>

        <form class="search" method="get" action="/" style="border: 1px solid #c8d8e8; border-radius: 20px; display: inline-flex; background: #fff; overflow: hidden;">
            <input class="htc" type="text" name="s" id="s" maxlength="34" value="" placeholder="<?php echo esc_attr__( 'Search...', 'lisun' ); ?>" aria-label="<?php echo esc_attr__( 'Search', 'lisun' ); ?>" style="border: none !important; outline: none;" />
            <button type="submit" value="" class="search-btn fa fa-search" aria-label="Submit search" style="background: transparent !important; border: none;"></button>
        </form>
    </div>
    <div class="clearfix"></div>
</div>

<!-- ==================== MAIN NAVIGATION (100% legacy shell + new logic) ==================== -->
<div class="out_wrap nav_info">
    <div class="content_wrap">
        <a class="m_nav fa" href="javascript:;" role="button" aria-label="Open navigation menu"></a>
        <a class="logo" href="/"><img src="<?php echo esc_url( get_theme_file_uri( $is_zh ? 'img/logo-zh.png' : 'img/logo.png' ) ); ?>" alt="<?php echo esc_attr( $is_zh ? '上海力汕' : 'LISUN' ); ?>"></a>

        <!-- New navigation content inside legacy .navigation.dropdown shell -->
        <nav class="lisun-nav-menu navigation dropdown" role="navigation" aria-label="<?php esc_attr_e('Main Navigation', 'lisun'); ?>">
            <div class="lisun-nav-item" data-menu="products">
                <a href="<?php echo esc_url(home_url('/products/')); ?>" class="lisun-nav-link" data-trigger="products">
                    <span><?php esc_html_e('Products', 'lisun'); ?></span>
                    <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </a>
            </div>
            <div class="lisun-nav-item" data-menu="solutions">
                <a href="<?php echo esc_url(home_url('/applications/')); ?>" class="lisun-nav-link" data-trigger="solutions">
                    <span><?php esc_html_e('Applications', 'lisun'); ?></span>
                    <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </a>
            </div>
            <div class="lisun-nav-item" data-menu="standards">
                <a href="<?php echo esc_url(home_url('/standards/')); ?>" class="lisun-nav-link" data-trigger="standards">
                    <span><?php esc_html_e('Standards', 'lisun'); ?></span>
                    <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </a>
            </div>
            <div class="lisun-nav-item">
                <a href="<?php echo esc_url(home_url('/cases/')); ?>" class="lisun-nav-link">
                    <span><?php esc_html_e('Installations', 'lisun'); ?></span>
                </a>
            </div>
            <div class="lisun-nav-item" data-menu="company">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="lisun-nav-link" data-trigger="company">
                    <span><?php esc_html_e('Company', 'lisun'); ?></span>
                    <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </a>
            </div>
            <div class="lisun-nav-item">
                <a href="<?php echo esc_url(home_url('/contact-us.html')); ?>" class="lisun-nav-link">
                    <span><?php esc_html_e('Contact Us', 'lisun'); ?></span>
                </a>
            </div>
        </nav>

        <!-- Hidden hooks for new JS logic (legacy .m_nav / .m_search proxy to these) -->
        <button class="lisun-mobile-menu-btn" style="display:none;" aria-label="<?php esc_attr_e('Open navigation menu', 'lisun'); ?>" aria-expanded="false">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
        <button class="lisun-search-btn" style="display:none;" aria-label="<?php esc_attr_e('Open search', 'lisun'); ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
            </svg>
        </button>

        <a class="m_search fa" href="javascript:;" role="button" aria-label="Open search"></a>
        <div class="clearfix"></div>
    </div>

    <!-- Mobile search expand (new logic) -->
    <div class="lisun-mobile-search-expand" id="mobileSearchExpand">
        <form class="lisun-mobile-search-expand-inner" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <label for="lisun-mobile-expand-input" class="lisun-sr-only"><?php esc_html_e('Search', 'lisun'); ?></label>
            <input type="text" id="lisun-mobile-expand-input" name="s" class="lisun-mobile-search-expand-input"
                   placeholder="<?php esc_attr_e('Search...', 'lisun'); ?>" />
            <button type="submit" class="lisun-mobile-search-expand-btn" aria-label="<?php esc_attr_e('Search', 'lisun'); ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                </svg>
            </button>
        </form>
    </div>
<!-- ========== MOBILE MENU PANEL (SPLIT LINK + BUTTON) ========== -->
    <div class="lisun-mobile-panel" id="mobilePanel" aria-hidden="true" role="dialog" aria-label="<?php esc_attr_e('Mobile navigation', 'lisun'); ?>">
        <div class="lisun-mobile-panel-inner">
            <div class="lisun-mobile-menu-list">
                <!-- Products: link to overview + expand button -->
                <div class="lisun-mobile-section">
                    <div class="lisun-mobile-section-row">
                        <a href="<?php echo esc_url(home_url('/products/')); ?>" class="lisun-mobile-section-link">
                            <?php esc_html_e('Products', 'lisun'); ?>
                        </a>
                        <button class="lisun-mobile-section-btn" aria-expanded="false" aria-controls="mobile-products-list">
                            <svg class="lisun-mobile-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                        </button>
                    </div>
                    <div class="lisun-mobile-section-content" id="mobile-products-list">
                        <?php foreach ($product_categories as $cat_idx => $category): ?>
                            <div class="lisun-mobile-subsection">
                                <button class="lisun-mobile-subsection-trigger" aria-expanded="false">
                                    <span><?php echo esc_html($category['label']); ?></span>
                                    <svg class="lisun-mobile-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                                    </svg>
                                </button>
                                <div class="lisun-mobile-subsection-content">
                                    <?php foreach ($category['children'] as $child): ?>
                                        <a href="<?php echo esc_url($child['link']); ?>" class="lisun-mobile-link">
                                            <?php echo esc_html($child['name']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <!-- Solutions -->
                <div class="lisun-mobile-section">
                    <div class="lisun-mobile-section-row">
                        <a href="<?php echo esc_url(home_url('/applications/')); ?>" class="lisun-mobile-section-link">
                            <?php esc_html_e('Applications', 'lisun'); ?>
                        </a>
                        <button class="lisun-mobile-section-btn" aria-expanded="false" aria-controls="mobile-solutions-list">
                            <svg class="lisun-mobile-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                        </button>
                    </div>
                    <div class="lisun-mobile-section-content" id="mobile-solutions-list">
                        <?php foreach ($lisun_nav->get_all_solutions_list() as $solution): ?>
                            <a href="<?php echo esc_url($lisun_nav->get_solution_link($solution)); ?>" class="lisun-mobile-link">
                                <?php echo esc_html( lisun_theme_text( $solution['name'] ) ); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <!-- Standards -->
                <div class="lisun-mobile-section">
                    <div class="lisun-mobile-section-row">
                        <a href="<?php echo esc_url(home_url('/standards/')); ?>" class="lisun-mobile-section-link">
                            <?php esc_html_e('Standards', 'lisun'); ?>
                        </a>
                        <button class="lisun-mobile-section-btn" aria-expanded="false" aria-controls="mobile-standards-list">
                            <svg class="lisun-mobile-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                        </button>
                    </div>
                    <div class="lisun-mobile-section-content" id="mobile-standards-list">
                        <?php foreach ($lisun_nav->get_standards_organizations() as $org_key => $org): ?>
                            <a href="<?php echo esc_url($org['link']); ?>" class="lisun-mobile-link">
                                <?php echo esc_html($org['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <!-- Successful Cases (no expand) -->
                <div class="lisun-mobile-section">
                    <a href="<?php echo esc_url(home_url('/cases/')); ?>" class="lisun-mobile-section-link">
                        <?php esc_html_e('Installations', 'lisun'); ?>
                    </a>
                </div>
                <!-- Company -->
                <div class="lisun-mobile-section">
                    <div class="lisun-mobile-section-row">
                        <a href="<?php echo esc_url(home_url('/')); ?>" class="lisun-mobile-section-link">
                            <?php esc_html_e('Company', 'lisun'); ?>
                        </a>
                        <button class="lisun-mobile-section-btn" aria-expanded="false" aria-controls="mobile-company-list">
                            <svg class="lisun-mobile-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                        </button>
                    </div>
                    <div class="lisun-mobile-section-content" id="mobile-company-list">
                        <a href="<?php echo esc_url(home_url('/e-catalog.html')); ?>" class="lisun-mobile-link">
                            <?php esc_html_e('E-Catalog', 'lisun'); ?>
                        </a>
                        <a href="<?php echo esc_url(home_url('/news/')); ?>" class="lisun-mobile-link">
                            <?php esc_html_e('News', 'lisun'); ?>
                        </a>
                        <a href="<?php echo esc_url(home_url('/about-us.html')); ?>" class="lisun-mobile-link">
                            <?php echo esc_html( 'zh' === lisun_theme_language() ? '关于我们' : __( 'About Us', 'lisun' ) ); ?>
                        </a>
                    </div>
                </div>
                <!-- Contact Us (no expand) -->
                <div class="lisun-mobile-section">
                    <a href="<?php echo esc_url(home_url('/contact-us.html')); ?>" class="lisun-mobile-section-link">
                        <?php esc_html_e('Contact Us', 'lisun'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="lisun-mobile-overlay" id="mobileOverlay"></div>

    <div class="lisun-mega-overlay" id="megaOverlay"></div>

    <!-- ========== SHARED MEGA MENU ========== -->
    <div class="lisun-mega-menu" id="megaMenu" role="region" aria-label="<?php esc_attr_e('Navigation menu', 'lisun'); ?>" data-active-menu="">
        <div class="lisun-mega-content" id="megaMenuContent">
            <!-- Products -->
            <div class="lisun-mega-panel lisun-products-mega" id="megaProducts" data-menu-panel="products" aria-label="<?php esc_attr_e('Products menu', 'lisun'); ?>">
                <div class="lisun-accordion" id="productAccordion" role="tablist" aria-label="<?php esc_attr_e('Product categories', 'lisun'); ?>">
                    <?php
                    $first_cat = true;
                    foreach ($product_categories as $cat_idx => $category):
                        $icon_html = $lisun_nav->get_category_icon_html( (string) $category['label'], (string) ( $category['icon'] ?? '' ), (int) ( $category['icon_attachment_id'] ?? 0 ) );
                        $trigger_id = 'accordion-trigger-' . esc_attr($cat_idx);
                        $content_id = 'accordion-content-' . esc_attr($cat_idx);
                    ?>
                        <div class="lisun-accordion-item <?php echo $first_cat ? 'active' : ''; ?>" data-category="<?php echo esc_attr($cat_idx); ?>">
                            <button class="lisun-accordion-trigger <?php echo $first_cat ? 'active' : ''; ?>"
                                    data-trigger="<?php echo esc_attr($cat_idx); ?>"
                                    id="<?php echo esc_attr($trigger_id); ?>"
                                    aria-expanded="<?php echo $first_cat ? 'true' : 'false'; ?>"
                                    aria-controls="<?php echo esc_attr($content_id); ?>"
                                    role="tab">
                                <?php echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted SVG icon ?>
                                <span><?php echo esc_html($category['label']); ?></span>
                                <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <div class="lisun-accordion-content <?php echo $first_cat ? 'active' : ''; ?>"
                                 data-content="<?php echo esc_attr($cat_idx); ?>"
                                 id="<?php echo esc_attr($content_id); ?>"
                                 role="tabpanel"
                                 aria-labelledby="<?php echo esc_attr($trigger_id); ?>">
                                <div class="lisun-accordion-inner">
                                    <?php
                                    $first_child = true;
                                    foreach ($category['children'] as $child):
                                    ?>
                                        <a href="<?php echo esc_url($child['link']); ?>"
                                           class="lisun-category-link <?php echo $first_cat && $first_child ? 'active' : ''; ?>"
                                           data-parent="<?php echo esc_attr($cat_idx); ?>"
                                           data-child="<?php echo esc_attr($child['name']); ?>">
                                            <span style="color: inherit;"><?php echo esc_html($child['name']); ?></span>
                                        </a>
                                        <?php $first_child = false; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php $first_cat = false; ?>
                    <?php endforeach; ?>
                </div>

                <div class="lisun-product-grid">
                    <div class="lisun-product-header">
                        <h3 class="lisun-product-title" id="currentProductCategory">
                            <?php echo isset($product_categories[0]['children'][0]['name']) ? esc_html($product_categories[0]['children'][0]['name']) : esc_html__('Products', 'lisun'); ?>
                        </h3>
                        <a href="<?php echo esc_url(home_url('/products/')); ?>" class="lisun-product-viewmore" id="viewMoreLink">
                            <?php esc_html_e('View more', 'lisun'); ?>
                        </a>
                    </div>
                    <div class="lisun-products-grid" id="productGrid">
                        <?php
                        $first_products = isset($product_categories[0]['children'][0]['products']) ? $product_categories[0]['children'][0]['products'] : [];
                        foreach ($first_products as $product):
                            $link = $product['link'];
                            $info = isset($product_info_map[$link]) ? $product_info_map[$link] : null;
                            $model = $info ? ($info['model'] ?? '') : ($product['model'] ?? lisun_theme_text( 'Product' ));
                            $desc = $info ? ($info['desc'] ?? '') : ($product['desc'] ?? '');
                            $image = $info ? ($info['image'] ?? '') : ($product['image'] ?? '');
                            $img_alt = trim(($desc ? $desc . ' ' : '') . ($model && 'Product' !== $model ? $model : ''));
                            if ('' === $img_alt) { $img_alt = lisun_theme_text( 'Product' ); }
                        ?>
                            <a href="<?php echo esc_url($link); ?>" class="lisun-product-card">
                                <div class="lisun-product-img">
                                    <?php if ($image): ?>
                                        <img src="<?php echo esc_url($image); ?>"
                                             alt="<?php echo esc_attr($img_alt); ?>"
                                             width="64" height="64"
                                             style="width:100%; height:100%; object-fit:cover;"
                                             loading="lazy">
                                    <?php else: ?>
                                        <span class="placeholder">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5" width="24" height="24" aria-hidden="true">
                                                <rect x="2" y="7" width="20" height="14" rx="2"/>
                                                <path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>
                                            </svg>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="lisun-product-info">
                                    <p class="lisun-product-name"><?php echo esc_html($desc); ?></p>
                                    <p class="lisun-product-model"><?php echo esc_html($model); ?></p>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Solutions -->
            <div class="lisun-mega-panel lisun-solutions-mega-new" id="megaSolutions" data-menu-panel="solutions" aria-label="<?php esc_attr_e('Solutions menu', 'lisun'); ?>">
                <div class="lisun-solutions-header">
                    <h3 class="lisun-solutions-title"><?php esc_html_e('Popular Applications', 'lisun'); ?></h3>
                    <a href="<?php echo esc_url(home_url('/applications/')); ?>" class="lisun-solutions-viewmore">
                        <?php esc_html_e('View more', 'lisun'); ?> &rarr;
                    </a>
                </div>
                <div class="lisun-solutions-list">
                    <?php
                    $all_solutions = $lisun_nav->get_all_solutions_list();
                    $solution_icons = $lisun_nav->get_solution_icons();
                    $default_icon = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='44' height='44' viewBox='0 0 44 44'%3E%3Crect width='44' height='44' fill='%23cccccc' rx='6'/%3E%3C/svg%3E";
                    foreach ($all_solutions as $solution):
                        $solution_name = $solution['name'];
                        $solution_key = isset( $solution['slug'] ) ? $solution['slug'] : $solution_name;
                        $icon_url = isset($solution_icons[$solution_key]) ? $solution_icons[$solution_key] : $default_icon;
                    ?>
                        <a href="<?php echo esc_url($lisun_nav->get_solution_link($solution)); ?>" class="lisun-solution-item">
                            <img class="lisun-solution-icon"
                                 src="<?php echo esc_url($icon_url); ?>"
                                 alt="<?php echo esc_attr( lisun_theme_text( $solution_name ) ); ?>"
                                 width="44" height="44"
                                 loading="lazy">
                            <span class="lisun-solution-name"><?php echo esc_html( lisun_theme_text( $solution_name ) ); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Standards -->
            <div class="lisun-mega-panel lisun-standards-mega" id="megaStandards" data-menu-panel="standards" aria-label="<?php esc_attr_e('Standards menu', 'lisun'); ?>">
                <div class="lisun-standards-search">
                    <div class="lisun-standards-search-box">
                        <svg class="lisun-standards-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                        </svg>
                        <label for="lisun-standards-search" class="lisun-sr-only"><?php echo esc_attr( lisun_theme_text( 'Search standards by keyword' ) ); ?></label>
                        <input type="text" id="lisun-standards-search" class="lisun-standards-search-input"
                               placeholder="<?php esc_attr_e('Search IEC / ISO / EN...', 'lisun'); ?>" />
                    </div>
                    <div class="lisun-standards-featured">
                        <div class="lisun-standards-featured-tags">
                            <a href="<?php echo esc_url(home_url('/standards/iec-60598-1-edition-9-luminaires-part-1-general-requirements-and-tests.html')); ?>" class="lisun-standards-featured-tag">IEC 60598</a>
                            <a href="<?php echo esc_url(home_url('/standards/iso-international-organization-for-standardization/')); ?>" class="lisun-standards-featured-tag">ISO 17025</a>
                            <a href="<?php echo esc_url(home_url('/standards/en-european-standard/')); ?>" class="lisun-standards-featured-tag">EN 62471</a>
                            <a href="<?php echo esc_url(home_url('/standards/saso-saudi-arabian-standards-organization/')); ?>" class="lisun-standards-featured-tag">SASO 2863</a>
                            <a href="<?php echo esc_url(home_url('/standards/is-16102-1-self-ballasted-led-lamps-for-general-lighting-services-part-1-safety-requirements.html')); ?>" class="lisun-standards-featured-tag">BIS IS 16102</a>
                        </div>
                    </div>
                </div>

                <div class="lisun-standards-content">
                    <div class="lisun-standards-orgs" id="standardsOrgs" role="tablist" aria-label="<?php esc_attr_e('Standards organizations', 'lisun'); ?>">
                        <?php foreach ($lisun_nav->get_standards_groups() as $group_name => $org_keys): ?>
                            <div class="lisun-standards-region">
                                <h3 class="lisun-standards-region-title"><?php echo esc_html($group_name); ?></h3>
                                <div class="lisun-standards-org-list">
                                    <?php foreach ($org_keys as $org_key):
                                        $org = $lisun_nav->get_standards_organizations()[$org_key] ?? null;
                                        if (!$org) continue;
                                    ?>
                                        <a href="<?php echo esc_url($org['link']); ?>" class="lisun-standards-org-item"
                                             data-org="<?php echo esc_attr($org_key); ?>"
                                             role="tab"
                                             tabindex="0">
                                            <img src="<?php echo esc_url($org['icon']); ?>"
                                                 alt="<?php echo esc_attr($org['name']); ?>"
                                                 class="lisun-standards-org-icon"
                                                 width="28" height="28"
                                                 loading="lazy">
                                            <span class="lisun-standards-org-name"><?php echo esc_html($org['name']); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="lisun-standards-details" id="standardsDetails">
                        <div class="lisun-standards-search-results" id="standardsSearchResults">
                            <ul class="lisun-standards-result-list" id="standardsResultList"></ul>
                            <div class="lisun-standards-no-results" id="standardsNoResults" style="display: none;">
                                <?php esc_html_e('No matching standards found', 'lisun'); ?>
                            </div>
                        </div>
                        <?php foreach ($lisun_nav->get_standards_organizations() as $org_key => $org): ?>
                            <div class="lisun-standards-detail-panel"
                                 data-panel="<?php echo esc_attr($org_key); ?>"
                                 role="tabpanel"
                                 style="display: none;">
                                <div class="lisun-standards-detail-list">
                                    <?php foreach ($org['standards'] as $standard): ?>
                                        <a href="<?php echo esc_url($standard['link']); ?>"
                                           class="lisun-standards-detail-item"
                                           data-standard="<?php echo esc_attr(strtolower($standard['name'])); ?>">
                                            <?php echo esc_html($standard['name']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="lisun-standards-placeholder" id="standardsPlaceholder">
                            <div class="lisun-standards-placeholder-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                                </svg>
                            </div>
                            <p class="lisun-standards-placeholder-text">
                                <?php echo esc_html( 'zh' === lisun_theme_language() ? '选择一个组织' : __( 'Select an organization', 'lisun' ) ); ?><br/>
                                <?php echo esc_html( 'zh' === lisun_theme_language() ? '浏览标准' : __( 'to browse standards', 'lisun' ) ); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Company -->
            <div class="lisun-mega-panel lisun-company-mega" id="megaCompany" data-menu-panel="company" aria-label="<?php esc_attr_e('Company menu', 'lisun'); ?>">
                <div class="lisun-company-links">
                    <a href="<?php echo esc_url(home_url('/e-catalog.html')); ?>" class="lisun-company-link">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                        </svg>
                        <span><?php esc_html_e('E-Catalog', 'lisun'); ?></span>
                    </a>
                    <a href="<?php echo esc_url(home_url('/news/')); ?>" class="lisun-company-link">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/>
                            <path d="M18 14h-8M15 18h-5M10 6h8v4h-8z"/>
                        </svg>
                        <span><?php esc_html_e('News', 'lisun'); ?></span>
                    </a>
                    <a href="<?php echo esc_url(home_url('/about-us.html')); ?>" class="lisun-company-link">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                        <span><?php echo esc_html( 'zh' === lisun_theme_language() ? '关于我们' : __( 'About Us', 'lisun' ) ); ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="out_wrap nav_bottom"></div>

<!-- ==================== Inline JS ==================== -->
<script>
window.LISUN_DATA = window.LISUN_DATA || {};
window.LISUN_DATA.productCategories = <?php echo wp_json_encode($product_categories); ?>;
window.LISUN_DATA.productInfoMap = <?php echo wp_json_encode($product_info_map); ?>;
</script>
<?php
$lisun_nav_js_path = get_theme_file_path( 'js/nav.js' );
$lisun_nav_js_ver  = file_exists( $lisun_nav_js_path ) ? filemtime( $lisun_nav_js_path ) : false;
?>
<script src="<?php echo esc_url( get_theme_file_uri( 'js/nav.js' ) . ( $lisun_nav_js_ver ? '?ver=' . $lisun_nav_js_ver : '' ) ); ?>"></script>
