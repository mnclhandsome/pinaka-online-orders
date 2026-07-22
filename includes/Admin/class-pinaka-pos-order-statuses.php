<?php
/**
 * Custom WooCommerce Order Statuses + Author Column + Author Search
 */

if (!defined('WPINC')) {
    die;
}

class Pinaka_POS_Order_Statuses {

    private $plugin_name;
    private $version;

    public function __construct($plugin_name = '', $version = '') {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;

        /* ================= ORDER STATUS ================= */
        add_action('init', [$this, 'register_custom_statuses']);
        add_filter('wc_order_statuses', [$this, 'add_custom_statuses_to_wc']);

        /* ================= AUTHOR COLUMN ================= */

        // HPOS
        add_filter('manage_woocommerce_page_wc-orders_columns', [$this, 'add_author_column']);
        add_action('manage_woocommerce_page_wc-orders_custom_column', [$this, 'render_author_column_hpos'], 10, 2);

        // NON-HPOS
        add_filter('manage_edit-shop_order_columns', [$this, 'add_author_column']);
        add_action('manage_shop_order_posts_custom_column', [$this, 'render_author_column'], 10, 2);

        /* ================= AUTHOR SEARCH ================= */
        add_filter('woocommerce_order_data_store_cpt_get_orders_query', [$this, 'search_orders_by_author'], 10, 2);
    }

    /* ================= ORDER STATUS ================= */
    public function register_custom_statuses() {

        register_post_status('wc-partial-refund', [
            'label'                     => _x('Partially Refunded', 'Order status', 'pinaka-pos'),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop(
                "Partially Refunded <span class='count'>(%s)</span>",
                "Partially Refunded <span class='count'>(%s)</span>",
                'pinaka-pos'
            ),
        ]);
    }

    public function add_custom_statuses_to_wc($statuses) {

        $new_statuses = [];

        foreach ($statuses as $key => $label) {
            $new_statuses[$key] = $label;

            if ($key === 'wc-refunded') {
                $new_statuses['wc-partial-refund'] = __('Partially Refunded', 'pinaka-pos');
            }
        }

        return $new_statuses;
    }

    /* ================= ADD COLUMN ================= */
    public function add_author_column($columns) {

        $new_columns = [];

        foreach ($columns as $key => $column) {
            $new_columns[$key] = $column;

            if ($key === 'order_status') {
                $new_columns['order_author'] = __('Author', 'pinaka-pos');
            }
        }

        return $new_columns;
    }

    /* ================= RENDER COLUMN (NON-HPOS) ================= */
    public function render_author_column($column, $post_id) {

        if ($column === 'order_author') {
            $this->display_author($post_id);
        }
    }

    /* ================= RENDER COLUMN (HPOS) ================= */
    public function render_author_column_hpos($column, $order) {

        if ($column === 'order_author') {
            $this->display_author($order->get_id());
        }
    }

    /* ================= AUTHOR SEARCH ================= */
    public function search_orders_by_author($query, $query_vars) {

        if (empty($query_vars['search'])) {
            return $query;
        }

        global $wpdb;

        $search_term = str_replace('*', '', $query_vars['search']);

        // Find users
        $users = get_users([
            'search' => '*' . esc_attr($search_term) . '*',
            'search_columns' => ['user_login', 'user_email', 'display_name']
        ]);

        if (empty($users)) {
            return $query;
        }

        $user_ids = wp_list_pluck($users, 'ID');

        // HPOS meta table
        $order_ids = $wpdb->get_col("
            SELECT order_id 
            FROM {$wpdb->prefix}wc_orders_meta
            WHERE meta_key = '_wc_order_created_by'
            AND meta_value IN (" . implode(',', array_map('intval', $user_ids)) . ")
        ");

        $query['include'] = !empty($order_ids) ? $order_ids : [0];

        return $query;
    }

    /* ================= COMMON AUTHOR DISPLAY ================= */
    private function display_author($order_id) {

        // Priority 1: POS author
        $user_id = get_post_meta($order_id, '_wc_order_created_by', true);

        // Priority 2: Customer
        if (empty($user_id)) {
            $order = wc_get_order($order_id);
            if ($order) {
                $user_id = $order->get_customer_id();
            }
        }

        // Priority 3: Post author (🔥 FIX for your issue)
        if (empty($user_id)) {
            $post = get_post($order_id);
            if ($post && $post->post_author) {
                $user_id = $post->post_author;
            }
        }

        // Display
        if ($user_id) {
            $user = get_user_by('id', $user_id);
            echo $user ? esc_html($user->display_name) : '-';
        } else {
            echo 'Guest';
        }
    }
}