<?php 
/**
 * The admin-shifts functionality of the plugin.
 *
 * @link       https://www.pinaka.com/
 * @since      1.0.0
 *
 * @package    Pinaka_Pos
 * @subpackage Pinaka_Pos/admin
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

class Pinaka_POS_Shifts {

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param    string    $name        The name of this plugin.
     * @param    string    $version    The version of this plugin.
     */

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $version    The current version of this plugin.
     */
    private $version;
    private $printed_dates = [];

    private $loader;
    
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        $this->loader = new Pinaka_POS_Loader();
        $this->define_admin_hooks();

        add_action('add_meta_boxes', [$this, 'add_shift_meta_boxes']);
        add_action('save_post', [$this, 'save_shift_meta']);
        // add_filter('manage_shifts_posts_columns', [$this, 'set_custom_columns']);
        add_filter('views_edit-shifts', [$this, 'shift_views_with_summary']);
        add_action('admin_head', [$this, 'move_shift_status_to_header']);
        add_action('restrict_manage_posts', [$this, 'shifts_date_tabs_filter']);
        add_action('pre_get_posts', [$this, 'pre_get_posts_list']);
        add_filter( 'post_row_actions', [$this, 'remove_quick_edit_and_view_from_shift'], 10, 2 );
        add_filter( 'manage_edit-shifts_columns', [$this,'move_date_column_to_end'],10,1 );
        add_filter('default_hidden_meta_boxes', [$this, 'default_hide_meta_boxes'],10,2);
        add_action('admin_head-edit.php', [$this, 'hide_default_shift_filter_button']);
        add_action('admin_head-edit.php', [$this, 'render_shift_summary_styles']);
        add_filter('manage_shifts_posts_columns', [$this, 'set_custom_columns']);
        add_action('manage_shifts_posts_custom_column', [$this, 'custom_column_content'], 10, 2);
        add_filter('the_posts', [$this,'remove_duplicate_shift_dates'],10,2);
        add_action('admin_head-edit.php', [$this, 'hide_search_on_summary_screen']);
    }

    public function hide_search_on_summary_screen() {
    global $typenow;

    if ($typenow === 'shifts' && empty($_GET['shift_custom_date'])) {
        echo '<style>
            .search-box {
                display: none !important;
            }
        </style>';
    }
}
    public function render_shift_summary_styles() {
        global $typenow;
        if ($typenow !== 'shifts') {
            return;
        }

        echo '<style>
            .pinaka-shift-summary{
                margin:14px 0 18px;
                padding:14px 16px;
                border:1px solid #dcdcde;
                border-radius:10px;
                background:#ffffff;
                box-shadow:0 1px 2px rgba(0,0,0,.06);
            }

            /* Title */
            .pinaka-shift-summary__title{
                font-size:15px;
                font-weight:700;
                margin-bottom:10px;
                color:#1d2327;
            }

            /* Grid container */
            .pinaka-shift-summary__grid{
                display:flex;
                flex-wrap:wrap;
                gap:10px;
            }

            /* Summary item chip */
            .pinaka-shift-summary__item{
                display:inline-flex;
                align-items:center;
                gap:6px;
                padding:8px 12px;
                border-radius:999px;
                background:#f6f7f7;
                border:1px solid #e2e4e7;
                font-size:13px;
                line-height:1.4;
                white-space:nowrap;
            }

            /* Label */
            .pinaka-shift-summary__label{
                color:#6b7280;
                font-weight:600;
            }

            /* Value */
            .pinaka-shift-summary__value{
                color:#1d2327;
                font-weight:700;
            }

            /* Payment breakdown container */
            .pinaka-pay-breakdown{
                display:flex;
                flex-wrap:wrap;
                gap:6px;
                max-width:620px;
            }

            /* Payment chips */
            .pinaka-pay-chip{
                display:inline-flex;
                align-items:center;
                gap:6px;
                padding:4px 10px;
                border-radius:999px;
                background:#f8f9fa;
                border:1px solid #e2e4e7;
                font-size:12px;
                white-space:nowrap;
                font-weight: 700
            }

            /* Highlight value */
            .pinaka-pay-chip strong{
                font-weight:700;
                color:#1d2327;
            }
                /* ONLY table scroll */
            .wp-list-table {
                display:block !important;
                overflow-x:auto !important;
                white-space:nowrap;
                width:100%;
            }

            .wp-list-table th,
            .wp-list-table td{
                min-width:150px;
            }

            .wp-list-table th.check-column,
            .wp-list-table td.check-column {
                width: 35px !important;
                min-width: 35px !important;
                padding: 8px 5px !important;
            }

            .wp-list-table .check-column input[type="checkbox"]{
                margin:0 !important;
            }

            /* Mobile */
            @media (max-width:782px){

                .pinaka-shift-summary{
                    padding:12px;
                }

                .pinaka-shift-summary__grid{
                    gap:8px;
                }

                .pinaka-shift-summary__item{
                    font-size:12px;
                    padding:6px 10px;
                }

            }

            </style>';
    }
    function default_hide_meta_boxes($hidden, $screen)
    {
        if ($screen->post_type === 'shifts') {
            $hidden[] = 'shift_cash_denominations_meta';
            $hidden[] = 'shift_tube_denominations_meta';
            $hidden[] = 'shift_vendor_payments_meta';
        }
        return $hidden;
    }
    function move_date_column_to_end( $columns ) {
        if ( isset( $columns['date'] ) ) {
            $date = $columns['date'];
            unset( $columns['date'] );
            $columns['date'] = $date;
        }
        return $columns;
    }
    public function hide_default_shift_filter_button() {

        global $typenow;

        if ($typenow !== 'shifts') {
            return;
        }

        echo '<style>
            #posts-filter .tablenav.top .alignleft.actions input[name="filter_action"] {
                display: none !important;
            }
        </style>';
    }

    
    public function pre_get_posts_list($query)
    {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }

        if (
    (isset($_GET['action']) && $_GET['action'] !== '-1') ||
    (isset($_GET['action2']) && $_GET['action2'] !== '-1')
) {
    return;
}

        // Ensure this runs only for shifts CPT
        $post_type = $query->get('post_type') ?: ($_GET['post_type'] ?? '');
        if ($post_type !== 'shifts') {
            return;
        }

        $range = $_GET['shift_range'] ?? '';
        $custom_date = $_GET['shift_custom_date'] ?? '';

        // Daily summary collapses multiple shifts into one row per date in `the_posts`.
        // If WP paginates first (default 20), a full page with same-date shifts can
        // collapse to only one visible row. Load all rows for summary view first.
        if (empty($custom_date)) {
            $query->set('posts_per_page', -1);
        }

        if (!$range) {
            return;
        }

        $current_time = current_time('timestamp');

        // TODAY
        if ($range === 'today') {
            $query->set('date_query', [
                [
                    'after'     => date('Y-m-d 00:00:00', $current_time),
                    'before'    => date('Y-m-d 23:59:59', $current_time),
                    'inclusive' => true,
                ],
            ]);
        }

        // THIS WEEK
        elseif ($range === 'week') {

            $start_of_week = strtotime('monday this week', $current_time);
            $end_of_week   = strtotime('sunday this week 23:59:59', $current_time);

            $query->set('date_query', [
                [
                    'after'     => date('Y-m-d H:i:s', $start_of_week),
                    'before'    => date('Y-m-d H:i:s', $end_of_week),
                    'inclusive' => true,
                ],
            ]);
        }

        // THIS MONTH
        elseif ($range === 'month') {

            $start_of_month = date('Y-m-01 00:00:00', $current_time);
            $end_of_month   = date('Y-m-t 23:59:59', $current_time);

            $query->set('date_query', [
                [
                    'after'     => $start_of_month,
                    'before'    => $end_of_month,
                    'inclusive' => true,
                ],
            ]);
        }

        // CUSTOM DATE
        elseif ($range === 'custom' && !empty($_GET['shift_custom_date'])) {

            $date = sanitize_text_field($_GET['shift_custom_date']);

            $query->set('date_query', [
                [
                    'after'     => $date . ' 00:00:00',
                    'before'    => $date . ' 23:59:59',
                    'inclusive' => true,
                ],
            ]);
        }
    }
    public function remove_quick_edit_and_view_from_shift( $actions, $post ) {
        if ( $post->post_type === 'shifts' ) {
            // Remove Quick Edit
            unset( $actions['inline hide-if-no-js'] );
            // Remove View
            unset( $actions['view'] );
            $shift_range = $_GET['shift_range'] ?? '';
            $shift_date  = $_GET['shift_custom_date'] ?? '';

            // Remove Edit only if NOT custom range page
            if ( $shift_range !== 'custom' || empty($shift_date) ) {
                unset( $actions['edit'] );
                // unset( $actions['trash'] );
            }
        }
        return $actions;
    }

    public function remove_duplicate_shift_dates($posts, $query) {

    if (!is_admin()) return $posts;

    if ($query->get('post_type') !== 'shifts') {
        return $posts;
    }

    // Bulk actions skip
    if (
        (isset($_GET['action']) && $_GET['action'] !== '-1') ||
        (isset($_GET['action2']) && $_GET['action2'] !== '-1')
    ) {
        return $posts;
    }

    // Custom date details page -> show all shifts
    if (!empty($_GET['shift_custom_date'])) {
        return $posts;
    }

    // Today / Week / Month filters -> show all shifts
    if (!empty($_GET['shift_range'])) {
        return $posts;
    }

    // Daily Summary only -> remove duplicate dates
    $unique_dates = [];
    $filtered_posts = [];

    foreach ($posts as $post) {

        $date = date('Y-m-d', strtotime($post->post_date));

        if (!isset($unique_dates[$date])) {

            $unique_dates[$date] = true;
            $filtered_posts[] = $post;

        }
    }

    return $filtered_posts;
}
    private function get_daily_shift_summary() {

        $args = [
            'post_type' => 'shifts',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ];

        $shift_ids = get_posts($args);

        $days = [];

        foreach ($shift_ids as $shift_id) {

            $date = get_the_date('Y-m-d', $shift_id);

            if (!isset($days[$date])) {

                $days[$date] = [
                    'shifts'  => 0,
                    'sales'   => 0,
                    'opening' => 0,
                    'closing' => 0,
                    'safe'    => 0,
                    'safe_drop' => 0
                ];
            }

            $days[$date]['shifts']++;

            $days[$date]['sales'] += (float)get_post_meta($shift_id,'_shift_total_sales',true);
            $days[$date]['opening'] += (float)get_post_meta($shift_id,'_shift_opening_balance',true);
            $days[$date]['closing'] += (float)get_post_meta($shift_id,'_shift_closing_balance',true);

            $safe = $this->get_shift_safe_drops($shift_id);
            $days[$date]['safe'] += (float)($safe['total_safe_drop'] ?? 0);
        }

        return $days;
    }

    public function move_shift_status_to_header() {

        global $post, $typenow;

        if ($typenow !== 'shifts' || !isset($post) || !is_object($post)) {
            return;
        }

        $status = get_post_meta($post->ID, '_shift_status', true);
        $status = $status ? $status : 'open';
        ?>

        <style>
            #shift_details .postbox-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .shift-status-wrapper {
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .shift-status-wrapper select {
                min-width: 120px;
            }
        </style>

        <script>
            document.addEventListener("DOMContentLoaded", function() {

                const header = document.querySelector('#shift_details .postbox-header');
                if (!header) return;

                const wrapper = document.createElement('div');
                wrapper.className = 'shift-status-wrapper';

                wrapper.innerHTML = `
                    <label><strong>Status:</strong></label>
                    <select name="shift_status">
                        <option value="open" <?php selected($status, 'open'); ?>>Open</option>
                        <option value="closed" <?php selected($status, 'closed'); ?>>Closed</option>
                    </select>
                `;

                header.appendChild(wrapper);
            });
        </script>

        <?php
    }
    public function shift_views_with_summary( $views ) {

        global $typenow;

        if ( $typenow !== 'shifts' ) {
            return $views;
        }

        $range = $_GET['shift_range'] ?? '';

        $args = [
            'post_type'      => 'shifts',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ];

        $current_time = current_time('timestamp');

        if ($range === 'today') {

            $args['date_query'] = [
                [
                    'after'     => date('Y-m-d 00:00:00', $current_time),
                    'before'    => date('Y-m-d 23:59:59', $current_time),
                    'inclusive' => true,
                ],
            ];
        }

        elseif ($range === 'week') {

            $start_of_week = strtotime('monday this week', $current_time);
            $end_of_week   = strtotime('sunday this week 23:59:59', $current_time);

            $args['date_query'] = [
                [
                    'after'     => date('Y-m-d H:i:s', $start_of_week),
                    'before'    => date('Y-m-d H:i:s', $end_of_week),
                    'inclusive' => true,
                ],
            ];
        }

        elseif ($range === 'month') {

            $start_of_month = date('Y-m-01 00:00:00', $current_time);
            $end_of_month   = date('Y-m-t 23:59:59', $current_time);

            $args['date_query'] = [
                [
                    'after'     => $start_of_month,
                    'before'    => $end_of_month,
                    'inclusive' => true,
                ],
            ];
        }

        elseif ($range === 'custom' && !empty($_GET['shift_custom_date'])) {

            $custom_time = strtotime($_GET['shift_custom_date']);

            $args['date_query'] = [
                [
                    'after'     => date('Y-m-d 00:00:00', $custom_time),
                    'before'    => date('Y-m-d 23:59:59', $custom_time),
                    'inclusive' => true,
                ],
            ];
        }

        $shift_ids = get_posts($args);

        $total_opening = 0;
        $total_closing = 0;
        $total_safe    = 0;
        $total_shifts  = count($shift_ids);
        $total_orders  = 0; // change later if you have orders CPT
        $payment_mode_totals = $this->get_payments_totals_for_shift_ids( array_map('intval', $shift_ids) );
        $total_sales_all_modes = array_sum( $payment_mode_totals );
        $total_payouts_all = $this->get_vendor_payout_total_for_shift_ids( array_map('intval', $shift_ids) );
        $total_void_items = $this->get_void_items_count_for_shift_ids( array_map('intval', $shift_ids) );

        foreach ($shift_ids as $shift_id) {
            $total_opening += floatval(get_post_meta($shift_id, '_shift_opening_balance', true));
            $total_closing += floatval(get_post_meta($shift_id, '_shift_closing_balance', true));

            $safe_drops = $this->get_shift_safe_drops($shift_id);
            $total_safe += floatval($safe_drops['total_safe_drop'] ?? 0);
        }
        // ---------------------------------
        // COUNT ORDERS ATTACHED TO THESE SHIFTS (WooCommerce)
        // ---------------------------------
        $total_orders = 0;
        $total_voids  = 0;

        if (class_exists('\WC_Order_Query') && !empty($shift_ids)) {
            // Completed orders linked to these shifts via shift_id meta
            $orders_query = new \WC_Order_Query([
                'limit'      => -1,
                'status'     => ['wc-completed'],
                'return'     => 'ids',
                'meta_query' => [
                    [
                        'key'     => 'shift_id',
                        'value'   => array_map('strval', $shift_ids),
                        'compare' => 'IN',
                    ],
                ],
            ]);

            $order_ids = $orders_query->get_orders();
            $total_orders = is_array($order_ids) ? count($order_ids) : 0;

            // Cancelled orders linked to these shifts via shift_id meta
            $void_query = new \WC_Order_Query([
                'limit'      => -1,
                'status'     => ['wc-cancelled'],
                'return'     => 'ids',
                'meta_query' => [
                    [
                        'key'     => 'shift_id',
                        'value'   => array_map('strval', $shift_ids),
                        'compare' => 'IN',
                    ],
                ],
            ]);

            $void_ids = $void_query->get_orders();
            $total_voids = is_array($void_ids) ? count($void_ids) : 0;
        }

        $views = [];

        $total_sales_breakdown = $this->format_payment_mode_totals_inline( $payment_mode_totals );

        $views['shift_summary'] = sprintf(
            '<div class="pinaka-shift-summary">
                <div class="pinaka-shift-summary__title">Shift Summary</div>
        
                <div class="pinaka-shift-summary__grid">
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Total Shifts</span>
                        <span class="pinaka-shift-summary__value">%s</span>
                    </span>
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Total Sales</span>
                    </span>
        
                    <div class="pinaka-pay-breakdown">
                        %s
                    </div>
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Payouts</span>
                        <span class="pinaka-shift-summary__value">%s</span>
                    </span>
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Void Items</span>
                        <span class="pinaka-shift-summary__value">%s</span>
                    </span>
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Total Orders</span>
                        <span class="pinaka-shift-summary__value">%s</span>
                    </span>
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Cancelled Orders</span>
                        <span class="pinaka-shift-summary__value">%s</span>
                    </span>
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Opening Bal</span>
                        <span class="pinaka-shift-summary__value">$%s</span>
                    </span>
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Closing Bal</span>
                        <span class="pinaka-shift-summary__value">$%s</span>
                    </span>
        
                    <span class="pinaka-shift-summary__item">
                        <span class="pinaka-shift-summary__label">Safe Drop</span>
                        <span class="pinaka-shift-summary__value">$%s</span>
                    </span>
        
                </div>
            </div>',
        
            number_format($total_shifts),
        
            // Payment breakdown chips
            $this->format_payment_mode_totals_compact($payment_mode_totals)
                ?: '<span class="pinaka-pay-chip">$' . number_format($total_sales_all_modes, 2) . '</span>',
        
            '$' . number_format($total_payouts_all, 2),
            number_format($total_void_items),
            number_format($total_orders),
            number_format($total_voids),
            number_format($total_opening, 2),
            number_format($total_closing, 2),
            number_format($total_safe, 2)
        );
        return $views;
    }
    public function shifts_date_tabs_filter() {
        global $typenow;

        if ( $typenow !== 'shifts' ) {
            return;
        }

        // ✅ Preserve search filters in details screen
if (!empty($_GET['shift_custom_date'])) {
    echo '<input type="hidden" name="shift_range" value="custom">';
    echo '<input type="hidden" name="shift_custom_date" value="' . esc_attr($_GET['shift_custom_date']) . '">';
}
        if (!empty($_GET['shift_custom_date'])) {

            $url = admin_url('edit.php?post_type=shifts');

            echo '<a href="'.$url.'" class="button">← Back to Daily Summary</a>';

            return;

        }
        if (!empty($_GET['shift_custom_date'])) {

            $url = admin_url('admin.php?page=pinaka-daily-sales');

            echo '<a href="'.$url.'" class="button" style="margin-left:10px;">← Back to Daily Summary</a>';
        }

        $selected_range = $_GET['shift_range'] ?? '';
        $selected_date  = $_GET['shift_custom_date'] ?? '';

        ?>
        <div style="margin-bottom:10px; display:flex; gap:10px; align-items:center;">

            <!-- Tabs -->
            <a href="<?php echo admin_url('edit.php?post_type=shifts&shift_range=today'); ?>"
            class="button <?php echo ($selected_range=='today')?'button-primary':''; ?>">
            Today
            </a>

            <a href="<?php echo admin_url('edit.php?post_type=shifts&shift_range=week'); ?>"
            class="button <?php echo ($selected_range=='week')?'button-primary':''; ?>">
            This Week
            </a>

            <a href="<?php echo admin_url('edit.php?post_type=shifts&shift_range=month'); ?>"
            class="button <?php echo ($selected_range=='month')?'button-primary':''; ?>">
            This Month
            </a>

            <!-- Custom Date Picker -->
            <form method="get" style="display:flex; gap:5px; align-items:center;">
                <input type="hidden" name="post_type" value="shifts">
                <input type="hidden" name="shift_range" value="custom">

                <input type="date" name="shift_custom_date"
                    value="<?php echo esc_attr($selected_date); ?>">

                <button type="submit" class="button">Filter</button>
            </form>

        </div>

        <?php
    }

    public function register_shifts_post_type() {
        $labels = array(
            'name'                  => __('Shifts', 'pinaka-pos'),
            'singular_name'         => __('Shift', 'pinaka-pos'),
            'add_new'               => __('Add New Shift', 'pinaka-pos'),
            'add_new_item'          => __('Add New Shift', 'pinaka-pos'),
            'edit_item'             => __('Edit Shift', 'pinaka-pos'),
            'new_item'              => __('New Shift', 'pinaka-pos'),
            'view_item'             => __('View Shift', 'pinaka-pos'),
            'search_items'          => __('Search Shifts', 'pinaka-pos'),
            'not_found'             => __('No shifts found', 'pinaka-pos'),
            'not_found_in_trash'    => __('No shifts found in Trash', 'pinaka-pos'),
            'menu_name'             => __('Shifts', 'pinaka-pos'),
        );

        $args = array(
            'labels'        => $labels,
            'description'   => __('Shifts custom post type', 'pinaka-pos'),
            'public'        => true,
            'publicly_queryable' => true,
            'show_ui'       => true,
            'show_in_menu'  => false, // Hide from top menu, shown under Pinaka POS
            'query_var'     => true,
            'rewrite'       => array('slug' => 'shifts'),
            'capability_type' => 'post',
            'has_archive'   => true,
            'hierarchical'  => false,
            'menu_position' => null,
            'supports'      => array('title'),
        );

        register_post_type('shifts', $args);
    }

    /**
     * Define the admin Table columns.
     */

    public function set_custom_columns($columns) {

        // If More Details page
        if (isset($_GET['shift_custom_date'])) {

            return [
                'cb' => '<input type="checkbox" />',
                'title' => 'Title',
                'shift_start_time' => 'Start Time',
                'shift_total_sales' => 'Sales',
                'shift_payout_total' => 'Payouts',
                'shift_cashback' => 'Cashback',
                'shift_refund' => 'Refund',
                'shift_void_items' => 'Void Items',
                'shift_safe_drop_total' => 'Safe Drop Total',
                'shift_status' => 'Status',
                'shift_opening_balance' => 'Opening Bal',
                'shift_closing_balance' => 'Closing Bal',
                'shift_over_short' => 'Over/Short',
                'till_amount' => 'Till Amount',
                'shift_end_time' => 'Closing Time',
                'date' => 'Date'
            ];
        }

        // Daily summary columns
        $new_columns = [];

        if (isset($columns['cb'])) {
            $new_columns['cb'] = $columns['cb'];
        }

        $new_columns['shift_date'] = __('Date', 'pinaka-pos');
        $new_columns['shift_count'] = __('Total Shifts', 'pinaka-pos');
        $new_columns['shift_total_sales'] = __('Total Sales', 'pinaka-pos');
        $new_columns['shift_payout_total'] = __('Payouts', 'pinaka-pos');
        $new_columns['shift_cashback'] = __('Cashback', 'pinaka-pos');
        $new_columns['shift_refund'] = __('Refund', 'pinaka-pos');
        $new_columns['shift_void_items'] = __('Void Items', 'pinaka-pos');
        $new_columns['shift_total_orders'] = __('Total Orders', 'pinaka-pos');
        $new_columns['shift_cancel_orders'] = __('Cancelled Orders', 'pinaka-pos');
        $new_columns['shift_opening_balance'] = __('Opening Bal', 'pinaka-pos');
        $new_columns['shift_closing_balance'] = __('Closing Bal', 'pinaka-pos');
        $new_columns['shift_safe_drop_total'] = __('Safe Drop', 'pinaka-pos');
        $new_columns['shift_details'] = __('Details', 'pinaka-pos');

        return $new_columns;
    }

    /**
     * Render the column values.
     */

    public function custom_column_content($column, $post_id) {

        $date = get_the_date('Y-m-d', $post_id);
        if (!empty($_GET['shift_custom_date'])) {

            switch ($column) {

                case 'shift_start_time':
                    echo esc_html(get_post_meta($post_id, '_shift_start_time', true));
                break;

                case 'shift_total_sales':
                    $totals = $this->get_payments_totals_for_shift_ids([ (int) $post_id ]);
                    echo $this->format_payment_mode_totals_compacts($totals);
                break;

                case 'shift_payout_total':
                    $payout_total = $this->get_vendor_payout_total_for_shift_ids([ (int) $post_id ]);
                    echo function_exists('wc_price')
                        ? wp_kses_post( wc_price($payout_total) )
                        : '$' . number_format($payout_total, 2);
                break;

                case 'shift_void_items':
                    echo number_format_i18n( $this->get_void_items_count_for_shift_ids([ (int) $post_id ]) );
                break;

                case 'shift_cashback':

                    $cashback =
                    $this->shiftCashBackAmount($post_id);

                    $fee =
                    $this->getCashbackFeeAmount($post_id);

                    echo '$'.number_format($cashback,2);

                    if($fee > 0){

                        echo ' <small>('
                        .'$'
                        .number_format($fee,2)
                        .' Fee)</small>';

                    }

                break;

                case 'shift_refund':

                    $refund =
                    $this->shiftRefundAmount($post_id);

                    echo '$'.number_format($refund,2);

                break;

                case 'shift_safe_drop_total':
                    $safe = $this->get_shift_safe_drops($post_id);
                    $total = floatval($safe['total_safe_drop'] ?? 0);
                    echo '$' . number_format($total, 2);
                break;

                case 'shift_status':
                    $status = get_post_meta($post_id, '_shift_status', true);
                    $status = strtolower(trim($status));
                    if ($status == 'update') {
                        $status = 'open';
                    }
                    echo esc_html($status);
                break;

                case 'shift_opening_balance':
                    $value = floatval(get_post_meta($post_id, '_shift_opening_balance', true));
                    echo '$' . number_format($value, 2);
                break;

                case 'shift_closing_balance':
                    $value = floatval(get_post_meta($post_id, '_shift_closing_balance', true));
                    echo '$' . number_format($value, 2);
                break;

                case 'shift_over_short':
                    $value = floatval(get_post_meta($post_id, '_shift_over_short', true));

                    if ($value < 0) {
                        echo '<span style="color:red;">-$' . number_format(abs($value), 2) . '</span>';
                    } else {
                        echo '<span style="color:green;">$' . number_format($value, 2) . '</span>';
                    }
                break;
                case 'till_amount':
                    $partial_order_amounts = $this->get_partial_order_amounts( $post_id );
                    $cashback_amount = $this->shiftCashBackAmount($post_id);
            
                    $vendor_payouts_by_cash = $this->get_vendor_cash_payouts( $post_id);
                    $safe_drops = $this->get_shift_safe_drops( $post_id );
                    $total_till_amount_in_cash_drawer = $this->get_shift_sales_total( $post_id )-$cashback_amount-$vendor_payouts_by_cash-$partial_order_amounts['total_sale_amount']-(isset($safe_drops['total_safe_drop'])?$safe_drops['total_safe_drop']:0);

                    echo '$' . number_format($total_till_amount_in_cash_drawer, 2); 
                break;
                case 'shift_end_time':
                    echo esc_html(get_post_meta($post_id, '_shift_end_time', true));
                break;
            }

            return;
        }


        /**
         * ------------------------------------------------
         * DAILY SUMMARY PAGE (Group by date)
         * ------------------------------------------------
         */

        // Skip duplicate rows
        if (isset($this->printed_dates[$date]) && $column == 'shift_date') {
            echo '';
            return;
        }

        if (!isset($this->printed_dates[$date])) {

            $args = [
                'post_type' => 'shifts',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'date_query' => [
                    [
                        'after' => $date.' 00:00:00',
                        'before' => $date.' 23:59:59',
                        'inclusive' => true
                    ]
                ]
            ];

            $shifts = get_posts($args);

            $total_opening = 0;
            $total_closing = 0;
            $total_safe = 0;
            $shift_ids_for_day = [];

            foreach ($shifts as $shift) {

                $shift_ids_for_day[] = (int) $shift->ID;
                $total_opening += (float)get_post_meta($shift->ID,'_shift_opening_balance',true);
                $total_closing += (float)get_post_meta($shift->ID,'_shift_closing_balance',true);

                $safe = $this->get_shift_safe_drops($shift->ID);
                $total_safe += (float)($safe['total_safe_drop'] ?? 0);
            }

            $payment_mode_totals_day = $this->get_payments_totals_for_shift_ids( $shift_ids_for_day );
            $total_sales_day_all_modes = array_sum( $payment_mode_totals_day );
            $payout_total_day = $this->get_vendor_payout_total_for_shift_ids( $shift_ids_for_day );
            $void_items_count_day = $this->get_void_items_count_for_shift_ids( $shift_ids_for_day );

            // WooCommerce Orders
            $orders = get_posts([
                'post_type'=>'shop_order',
                'post_status'=>['wc-completed'],
                'posts_per_page'=>-1,
                'date_query'=>[
                    [
                        'after'=>$date.' 00:00:00',
                        'before'=>$date.' 23:59:59',
                        'inclusive'=>true
                    ]
                ]
            ]);

            $cancelled = get_posts([
                'post_type'=>'shop_order',
                'post_status'=>['wc-cancelled'],
                'posts_per_page'=>-1,
                'date_query'=>[
                    [
                        'after'=>$date.' 00:00:00',
                        'before'=>$date.' 23:59:59',
                        'inclusive'=>true
                    ]
                ]
            ]);

            $cashback_total_day = 0;
            $cashback_fee_total_day = 0;
            $refund_total_day = 0;

foreach($shift_ids_for_day as $shift_id){

    $query = new \WC_Order_Query([
        'limit'=>-1,
        'status'=>['wc-completed'],
        'meta_query'=>[
            [
                'key'=>'shift_id',
                'value'=>$shift_id,
                'compare'=>'='
            ]
        ]
    ]);

    $orders = $query->get_orders();

    foreach($orders as $order){

        foreach($order->get_items() as $item){

            if(
                strpos(
                    strtolower(
                        trim($item->get_name())
                    ),
                    'cashback'
                ) !== false
            ){

                $amount =
                (float)$item->get_total();

               $fee =
                $this->pinaka_pos_get_cashback_fee_for_amount(
                $amount
                );

                $cashback_total_day +=
                ($amount + $fee);

                $cashback_fee_total_day +=
                $fee;

            }

        }

    }

    // ADD THIS 🔥
    $refund_total_day +=
    $this->shiftRefundAmount(
        $shift_id
    );

}

$this->printed_dates[$date] = [
    'count' => count($shifts),
    'sales_by_mode' => $payment_mode_totals_day,
    'sales_total' => $total_sales_day_all_modes,
    'opening' => $total_opening,
    'closing' => $total_closing,
    'safe' => $total_safe,
    'orders' => count($orders),
    'cancelled' => count($cancelled),
    'payout_total' => $payout_total_day,
    'void_items' => $void_items_count_day,

    'cashback' => $cashback_total_day,
    'cashback_fee' => $cashback_fee_total_day,
    'refund' => $refund_total_day

];
        }

        $data = $this->printed_dates[$date];

        switch ($column) {

            case 'shift_date':
                echo $date;
            break;

            case 'shift_count':
                echo $data['count'];
            break;

            case 'shift_total_sales':
                $breakdown = $this->format_payment_mode_totals_compacts( $data['sales_by_mode'] ?? [] );
                echo $breakdown ?: ('$' . number_format(($data['sales_total'] ?? 0), 2));
            break;

            case 'shift_payout_total':
                $payout_total = (float) ($data['payout_total'] ?? 0);
                echo '$' . number_format($payout_total, 2);
            break;

            case 'shift_cashback':

            echo '$'
            .number_format(
            (float)($data['cashback'] ?? 0),
            2
            );

            if(
            !empty($data['cashback_fee'])
            ){

            echo ' <small>('
            .'$'
            .number_format(
            (float)$data['cashback_fee'],
            2
            )
            .' Fee)</small>';

            }

            break;

            case 'shift_refund':

                echo '$'.number_format(
                    (float)($data['refund'] ?? 0),
                    2
                );

            break;

            case 'shift_void_items':
                echo number_format_i18n( (int) ($data['void_items'] ?? 0) );
            break;

            case 'shift_total_orders':
                echo $data['orders'];
            break;

            case 'shift_cancel_orders':
                echo $data['cancelled'];
            break;

            case 'shift_opening_balance':
                echo '$'.number_format($data['opening'],2);
            break;

            case 'shift_closing_balance':
                echo '$'.number_format($data['closing'],2);
            break;

            case 'shift_safe_drop_total':
                echo '$'.number_format($data['safe'],2);
            break;

            case 'shift_details':

                $url = admin_url(
                    'edit.php?post_type=shifts&shift_range=custom&shift_custom_date='.$date
                );

                echo '<a class="button button-primary" href="'.$url.'">More</a>';

            break;
        }
    }

    /**
     * Sum POS payments grouped by payment mode for given shift IDs.
     *
     * Notes:
     * - Uses `payments` CPT with `_payment_shift_id`.
     * - Void payments (`_payment_void`) contribute 0.
     * - Change returned (`_pos_change_returned`) is subtracted from the tender amount.
     *
     * @param int[] $shift_ids
     * @return array<string,float> normalized payment mode => amount
     */
    private function get_payments_totals_for_shift_ids(array $shift_ids): array {
        $shift_ids = array_values(array_filter(array_map('absint', $shift_ids)));
        if (empty($shift_ids)) {
            return [];
        }
        $cash_refund_deduction_by_shift = [];
        foreach ($shift_ids as $shift_id) {
            $partial_order_amounts = $this->get_partial_order_amounts($shift_id);
            $refund_total = isset($partial_order_amounts['total_refunded_amount'])
                ? (float) $partial_order_amounts['total_refunded_amount']
                : (float) ($partial_order_amounts['total_remaining_after_refund'] ?? 0);
            $cash_refund_deduction_by_shift[$shift_id] = max(0, $refund_total);
        }
        $payments = get_posts([
            'post_type'   => 'payments',
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields'      => 'ids',
            'meta_query'  => [
                [
                    'key'     => '_payment_shift_id',
                    'value'   => array_map('strval', $shift_ids),
                    'compare' => 'IN',
                ],
            ],
        ]);

        $totals = [];
        foreach ($payments as $payment_id) {
            $is_void = get_post_meta($payment_id, '_payment_void', true);
            if ($is_void && $is_void !== 'false') {
                continue;
            }

            $amount = (float) get_post_meta($payment_id, '_payment_amount', true);
            $change = (float) get_post_meta($payment_id, '_pos_change_returned', true);
            $net = $amount - $change;
            if ($net < 0) {
                $net = 0;
            }
            $method_raw = (string) get_post_meta($payment_id, '_payment_method', true);
            $method = $this->normalize_payment_method_label($method_raw);
            if (!isset($totals[$method])) {
                $totals[$method] = 0.0;
            }
            $totals[$method] += $net;
        }
        if (isset($totals['Cash'])) {
            $totals['Cash'] = max(0, (float) $totals['Cash'] - array_sum($cash_refund_deduction_by_shift));
        }

        // stable ordering: Cash, Card, Ebt, Wallet, Other, Unknown, then alpha
        $preferred = ['Cash', 'Card', 'EBT', 'Wallet', 'Other', 'Unknown'];
        uksort($totals, function($a, $b) use ($preferred) {
            $ai = array_search($a, $preferred, true);
            $bi = array_search($b, $preferred, true);
            $ai = ($ai === false) ? 999 : $ai;
            $bi = ($bi === false) ? 999 : $bi;
            if ($ai === $bi) {
                return strcasecmp($a, $b);
            }
            return $ai <=> $bi;
        });

        foreach ($totals as $k => $v) {
            $totals[$k] = round((float) $v, 2);
        }

        return $totals;
    }
   private function shiftCashBackAmount($shift_id){

    if (!$shift_id) {
        return 0;
    }

    $query = new \WC_Order_Query([
        'limit' => -1,
        'status' => ['wc-completed'],
        'meta_query' => [
            [
                'key' => 'shift_id',
                'value' => $shift_id,
                'compare' => '=',
            ],
        ],
    ]);

    $orders = $query->get_orders();

    $cashback_total = 0;

    foreach ($orders as $order) {

        foreach ($order->get_items() as $item) {

            $item_name = strtolower(trim($item->get_name()));

            if (strpos($item_name,'cashback') !== false) {

                $amount = (float)$item->get_total();

                $cashback_total += $amount;

                $cashback_fee =
                    $this->pinaka_pos_get_cashback_fee_for_amount($amount);

                $cashback_total += $cashback_fee;
            }
        }
    }

    return round($cashback_total,2);
}
private function getCashbackFeeAmount($shift_id){

    if(!$shift_id){
        return 0;
    }

    $query = new \WC_Order_Query([
        'limit'=>-1,
        'status'=>['wc-completed'],
        'meta_query'=>[
            [
                'key'=>'shift_id',
                'value'=>$shift_id,
                'compare'=>'='
            ]
        ]
    ]);

    $orders =
    $query->get_orders();

    $fee = 0;

    foreach($orders as $order){

        foreach(
            $order->get_items()
            as $item
        ){

            if(
                strpos(
                strtolower(
                trim(
                $item->get_name()
                )),
                'cashback'
                ) !== false
            ){

                $fee +=
                $this
                ->pinaka_pos_get_cashback_fee_for_amount(
                (float)
                $item->get_total()
                );

            }

        }

    }

    return round($fee,2);

}


private function shiftRefundAmount($shift_id){

    if(!$shift_id){
        return 0;
    }

    $query = new \WC_Order_Query([
        'limit'=>-1,
        'meta_query'=>[
            [
                'key'=>'shift_id',
                'value'=>$shift_id,
                'compare'=>'='
            ]
        ]
    ]);

    $orders = $query->get_orders();

    $refund_total = 0;

    foreach($orders as $order){

        foreach($order->get_refunds() as $refund){

            $refund_total +=
            abs(
                (float)
                $refund->get_amount()
            );

        }

    }

    return round(
        $refund_total,
        2
    );

}

	private function pinaka_pos_get_cashback_fee_for_amount( $amount ) {
		$settings = get_option( 'pinaka_pos_cashback_settings', [] );

		if ( empty( $settings['enabled'] ) ) {
			return 0;
		}

		$amount = floatval( $amount );
		$max    = isset( $settings['max_cashback'] ) ? floatval( $settings['max_cashback'] ) : 0;
		$tiers  = isset( $settings['tiers'] ) && is_array( $settings['tiers'] ) ? $settings['tiers'] : [];

		if ( $amount <= 0 ) {
			return 0;
		}

		if ( $max > 0 && $amount > $max ) {
			return 0; // Exceeds allowed cashback limit
		}

		foreach ( $tiers as $tier ) {
			$from = floatval( $tier['from'] ?? 0 );
			$to   = floatval( $tier['to'] ?? 0 );
			$fee  = floatval( $tier['fee'] ?? 0 );

			// Inclusive range match
			if ( $amount >= $from && $amount <= $to ) {
				return $fee;
			}
		}

		return 0;
	}
    public function get_shift_safe_drops( $shift_id ) {
		$safe_drops = get_posts([
			'post_type'   => 'safedrops',
			'post_status' => 'publish',
			'numberposts' => -1,
			'meta_query'  => [
				[
					'key'   => '_safedrops_shift_id',
					'value' => $shift_id,
				],
			],
		]);

		$results = [];
		$total_safe_drop = 0;
		foreach ( $safe_drops as $drop ) {
			$time = get_post($drop->ID, 'post_date', true);
			$total_safe_drop += floatval(get_post_meta($drop->ID, '_safedrops_total', true));
			// print_r($time->post_date);
			$results['safe_drops'][] = [
				'id'        => $drop->ID,
				'total'     => floatval(get_post_meta($drop->ID, '_safedrops_total', true)),
				'denominations' => json_decode(get_post_meta($drop->ID, '_safedrops_data', true), true),
				'note'      => get_post_meta($drop->ID, '_safe_drop_note', true),
				'time'      => $time->post_date,
			];
			$results['total_safe_drop'] = $total_safe_drop ?? 0;
		}
		
		return $results;
	}
    private function get_vendor_cash_payouts( $shift_id ) {
		$payouts = get_posts([
			'post_type'   => 'vendor_payments',
			'post_status' => 'publish',
			'numberposts' => -1,
			'meta_query'  => [
				[
					'key'   => '_vendor_payment_shift_id',
					'value' => $shift_id,
				],
				[
					'key'     => '_vendor_payment_method',
					'value'   => 'Cash',
					'compare' => '='
				],
			],
		]);

		$total = 0;
		foreach ( $payouts as $payout ) {
			$total += floatval( get_post_meta( $payout->ID, '_vendor_payment_amount', true ) );
		}

		return round( $total, 2 );
	}
    private function get_shift_sales_total( $shift_id ) {
		$payments = get_posts( [
			'post_type'   => 'payments',
			'post_status' => 'publish',
			'numberposts' => -1,
			'meta_query'  => [
				[
					'key'   => '_payment_shift_id',
					'value' => $shift_id,
				],
				[
					'key'     => '_payment_method',
					'value'   => 'Cash',
					'compare' => '='
				]
			],
		] );

		$total = 0;
		foreach ( $payments as $payment ) {
			$amount  = floatval( get_post_meta( $payment->ID, '_payment_amount', true ) );
			$change  = floatval( get_post_meta( $payment->ID, '_pos_change_returned', true ) );

			$total += ( $amount - $change );
		}


		return round( $total, 2 );
	}
    public function get_partial_order_amounts($shift_id)
	{
		global $wpdb;

		$total_sales = 0;
		$total_sale_amount = 0;
		$total_refunded_amount = 0;
		$wc_orders_table = $wpdb->prefix . 'wc_orders';
		$wc_orders_meta_table = $wpdb->prefix . 'wc_orders_meta';

		$partial_sql = $wpdb->prepare(
			"SELECT o.id
			FROM {$wc_orders_table} o
			INNER JOIN {$wc_orders_meta_table} om
			ON o.id = om.order_id
			WHERE o.type = 'shop_order'
			AND o.status IN ('partial-refund','wc-partial-refund','refunded','wc-refunded')
			AND om.meta_key = 'shift_id'
			AND om.meta_value = %s",
			(string)$shift_id
		);

		$args = [
			'post_type' => 'payments',
			'post_status' => 'publish',
			'posts_per_page' => -1,
			'fields' => 'ids',
			'meta_query' => [
				[
					'key' => '_payment_shift_id',
					'value' => $shift_id,
				],
				[
					'key' => '_payment_method',
					'value' => ['Cash','cash','CASH'],
					'compare' => 'IN'
				]
			],
		];

		$payment_ids = get_posts($args);

		$arr_order_ids = [];

		foreach ($payment_ids as $payment_id)
		{
			$order_id = get_post_meta($payment_id,'_payment_order_id',true);

			$payment_amount =
			(float)get_post_meta($payment_id,'_payment_amount',true);

			$change =
			(float)get_post_meta($payment_id,'_pos_change_returned',true);

			$payment_amount -= $change;

			$arr_order_ids[$order_id] =
			($arr_order_ids[$order_id] ?? 0) + $payment_amount;
		}

		$partial_order_ids = $wpdb->get_col($partial_sql);

		foreach ($partial_order_ids as $order_id)
		{
			if (!isset($arr_order_ids[$order_id]))
				continue;

			$order = wc_get_order($order_id);

			if (!$order)
				continue;

			$payment_amount =
			$arr_order_ids[$order_id];

			$remaining_after_refund =
			$order->get_total() -
			$order->get_total_refunded();
			$total_refunded_amount += (float) $order->get_total_refunded();
			$net_paid =
			min($payment_amount, $remaining_after_refund);

			$total_sale_amount += $net_paid;
		
			$total_sales++;
		}

		return [
			'total_sales' => $total_sales,
			'total_sale_amount' => $total_sale_amount,
			// Keep legacy key for compatibility with existing callers.
			'total_remaining_after_refund' => $total_refunded_amount,
			'total_refunded_amount' => $total_refunded_amount
		];
	}
    private function normalize_payment_method_label(string $method_raw): string {
        $m = trim($method_raw);
        if ($m === '') {
            return 'Unknown';
        }
        $m = strtolower($m);
        if ($m === 'ebt') {
            return 'EBT';
        }
        if ($m === 'cash') {
            return 'Cash';
        }
        if ($m === 'card') {
            return 'Card';
        }
        if ($m === 'wallet') {
            return 'Wallet';
        }
        if ($m === 'other') {
            return 'Other';
        }
        return ucfirst($m);
    }

    private function format_payment_mode_totals_inline(array $totals): string {
        if (empty($totals)) {
            return '';
        }
        $parts = [];
        foreach ($totals as $mode => $amount) {
            $parts[] = esc_html($mode) . ' $' . number_format((float)$amount, 2);
        }
        return implode(', ', $parts);
    }

    /**
     * Sum vendor payouts for given shift IDs.
     *
     * @param int[] $shift_ids
     * @return float
     */
    private function get_vendor_payout_total_for_shift_ids(array $shift_ids): float {
        $shift_ids = array_values(array_filter(array_map('absint', $shift_ids)));
        if (empty($shift_ids)) {
            return 0.0;
        }
        $payout_product_id = (int) get_option('pinaka_payout_product_id', 0);
        if ($payout_product_id > 0 && function_exists('wc_get_order')) {
            $order_query = new \WC_Order_Query([
                'limit'      => -1,
                'status'     => ['wc-completed'],
                'return'     => 'objects',
                'meta_query' => [
                    [
                        'key'     => 'shift_id',
                        'value'   => $shift_ids,
                        'compare' => 'IN',
                    ],
                ],
            ]);

            $orders = $order_query->get_orders();
            $payout_total = 0.0;
            foreach ($orders as $order) {
                if (! $order instanceof \WC_Order) {
                    continue;
                }
                foreach ($order->get_items() as $item) {
                    if (! $item instanceof \WC_Order_Item_Product) {
                        continue;
                    }
                    if ((int) $item->get_product_id() === $payout_product_id) {
                        
                        $payout_total += (float) $item->get_total();
                        
                    }
                }
            }
            
            return round($payout_total, 2);
        }
    }

    /**
     * Count void items for given shift IDs.
     *
     * @param int[] $shift_ids
     * @return int
     */
    private function get_void_items_count_for_shift_ids(array $shift_ids): int {
        $shift_ids = array_values(array_filter(array_map('absint', $shift_ids)));
        if (empty($shift_ids)) {
            return 0;
        }

        $void_item_ids = get_posts([
            'post_type'   => 'void_items',
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields'      => 'ids',
            'meta_query'  => [
                [
                    'key'     => 'shift_id',
                    'value'   => array_map('strval', $shift_ids),
                    'compare' => 'IN',
                ],
            ],
        ]);

        return count($void_item_ids);
    }

    /**
     * Define the admin hooks.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_admin_hooks() {
        // ✅ Ensure post type is registered before menu is built
        $this->loader->add_action('init', $this, 'register_shifts_post_type');
        $this->loader->add_action('admin_menu', $this, 'add_shifts_submenu_page');
    }

    /**
     * Add the shifts submenu page.
     *
     * @since    1.0.0
     * @access   private
     */
    public function add_shifts_submenu_page() {
        add_submenu_page(
            'pinaka-pos-dashboard',
            'Daily Sales',
            'Daily Sales',
            'manage_options',
            'pinaka-daily-sales',
            [$this,'render_daily_sales_page']
        );
    }

    /**
     * Render the shifts submenu page.
     *
     * @since    1.0.0
     * @access   public
     */
    public function shiftsRender() {
        wp_safe_redirect(admin_url('edit.php?post_type=shifts'));
        exit;
    }

    /**
     * Add meta boxes to Shift post type
     */
    public function add_shift_meta_boxes() {
        add_meta_box(
            'shift_details',
            'Shift Details',
            [$this, 'render_shift_details_meta_box'],
            'shifts',
            'normal',
            'high'
        );
        add_meta_box(
            'shift_cash_denominations_meta',
            __('Cash Denominations', 'pinaka-pos'),
            [$this, 'render_shift_cash_denominations_meta_box'],
            'shifts',
            'normal',
            'default'
        );
        add_meta_box(
            'shift_tube_denominations_meta',
            __('Tube Denominations', 'pinaka-pos'),
            [$this, 'render_shift_tube_denominations_meta_box'],
            'shifts',
            'normal',
            'default'
        );
        add_meta_box(
            'shift_vendor_payments_meta',
            __('Vendor Payments', 'pinaka-pos'),
            [$this, 'render_shift_vendor_payments_meta_box'],
            'shifts',
            'side',
            'default'
        );
         add_meta_box(
            'shift_details',
            __('Shift Details', 'pinaka-pos'),
            [$this, 'render_shift_details_meta_box'],
            'shifts',
            'normal',
            'high'
        );
    }
    /**
     * Render Shift Details Meta Box
     */
    public function render_shift_details_meta_box($post) {
        $start_time = get_post_meta($post->ID, '_shift_start_time', true);
        $end_time = get_post_meta($post->ID, '_shift_end_time', true);
        $assigned_staff = get_post_meta($post->ID, '_shift_assigned_staff', true);

        $staff_name = get_user_meta($assigned_staff, 'first_name', true).' '.get_user_meta($assigned_staff, 'last_name', true);

        $total_sales = get_post_meta($post->ID, '_shift_total_sales', true);
        $safe_float = function($v) {
			return is_numeric($v) ? floatval($v) : 0.0;
		};
        $safe_drops = $this->get_shift_safe_drops( $post->ID );
		$safe_drop_total = $safe_float( $safe_drops['total_safe_drop'] ?? 0 );
        $safe_drop_total = $safe_drop_total;
        $opening_balance = get_post_meta($post->ID, '_shift_opening_balance', true);
        $closing_balance = get_post_meta($post->ID, '_shift_closing_balance', true);
        $status = get_post_meta($post->ID, '_shift_status', true);
        $status = strtolower( trim( $status ) );
        $drawer_opening_denominations = get_post_meta($post->ID, '_shift_drawer_denominations', true);
        $drawer = json_decode($drawer_opening_denominations, true) ?: [];
        $tube_opening_denominations = get_post_meta($post->ID, '_shift_tube_denominations', true);

        $tubes = json_decode($tube_opening_denominations, true) ?: [];
        $vendor_payments = $this->get_shift_vendor_payouts_total($post->ID);
        $total_drawe_total = get_post_meta($post->ID,'_shift_drawer_total',true);
        $total_tube_total = get_post_meta($post->ID,'_shift_tube_total',true);
        ?>
        <style>
        .shift-meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .shift-meta-grid .full-width {
            grid-column: 1 / -1;
        }

        .shift-meta-grid label {
            font-weight: 600;
        }

        .shift-meta-grid input,
        .shift-meta-grid select {
            width: 100%;
        }

        .shift-meta-grid table {
            margin-top: 10px;
        }
        .drawer-table-scroll {
            max-height: 300px;   /* adjust height */
            overflow-y: auto;
            border: 1px solid #ddd;
        }

        .drawer-table thead th {
            position: sticky;
            top: 0;
            background: #f6f7f7;
            z-index: 2;
        }
         .currency-input {
            position: relative;
            width: 120px;
        }
        
        .currency-input span {
            position: absolute;
            left: 8px;
            top: 50%;
            transform: translateY(-50%);
            color: #555;
            font-weight: 500;
        }
        
        .currency-input input {
            padding-left: 18px !important;
            width: 100%;
        }
        .currency-dollar {
            padding-left: 18px !important;
            background: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='20' height='20'><text x='2' y='14' font-size='14'>$</text></svg>") no-repeat 5px center;
        }

        </style>
        <div class="shift-meta-grid">
               <p>
                <label for="shift_start_time">Start Time:</label><br>
                <input type="datetime-local" id="shift_start_time" name="shift_start_time" value="<?php echo esc_attr($start_time); ?>" style="width:100%;">
            </p>
            <p>
                <label for="shift_end_time">End Time:</label><br>
                <input type="datetime-local" id="shift_end_time" name="shift_end_time" value="<?php echo esc_attr($end_time); ?>" style="width:100%;">
            </p>
            <p>
                <label for="shift_assigned_staff">Assigned Staff:</label><br>
                <input type="text" value="<?php echo esc_attr($staff_name); ?>" style="width:100%;">
                <input type="hidden" id="shift_assigned_staff" name="shift_assigned_staff" value="<?php echo esc_attr($assigned_staff); ?>" style="width:100%;">
            </p>
           
            
            <p>
                <label for="shift_opening_balance">Opening Balance:</label><br>
                <input type="text"
                    id="shift_opening_balance"
                    name="shift_opening_balance"
                    value="<?php echo esc_attr(number_format((float)$opening_balance, 2)); ?>"
                    class="currency-dollar"
                    style="width:100%;"
                    oninput="this.value=this.value.replace(/[^0-9.]/g,'');">
            </p>
            <p>
                <label for="shift_closing_balance">Closing Balance:</label><br>
                <input type="text"
                    id="shift_closing_balance"
                    name="shift_closing_balance"
                    value="<?php echo esc_attr(number_format((float)$closing_balance, 2)); ?>"
                    class="currency-dollar"
                    style="width:100%;"
                    oninput="this.value=this.value.replace(/[^0-9.]/g,'');">
            </p>
                
            <p>
                <label for="total_tube_total">Safe:</label><br>
                <input type="text" id="total_tube_total" name="total_tube_total"
                    value="<?php echo esc_attr(number_format((float)$total_tube_total, 2)); ?>"
                    class="currency-dollar"
                    style="width:100%;">
            </p>
            <p>
                <label for="total_drawe_total">Till Amount:</label><br>
                <input type="text"
                    id="total_drawe_total"
                    name="total_drawe_total"
                    value="<?php echo esc_attr(number_format((float)$total_drawe_total, 2)); ?>"
                    class="currency-dollar"
                    style="width:100%;"
                    oninput="this.value=this.value.replace(/[^0-9.]/g,'');">
            </p>
        </div>    
        <?php
    }

    public function render_daily_sales_page(){

        $args = [
            'post_type'=>'shifts',
            'post_status'=>'publish',
            'posts_per_page'=>-1
        ];

        $posts = get_posts($args);

        $days = [];

        foreach($posts as $post){

            $date = date('Y-m-d',strtotime($post->post_date));

            if(!isset($days[$date])){
                $days[$date] = [
                    'shifts'=>0,
                    'shift_ids' => [],
                    'sales_by_mode' => [],
                    'sales_total' => 0,
                    'payout_total' => 0,
                    'void_items' => 0,
                    'opening'=>0,
                    'closing'=>0,
                    'safe'=>0
                ];
            }

            $days[$date]['shifts']++;
            $days[$date]['shift_ids'][] = (int) $post->ID;

            $days[$date]['opening'] += (float)get_post_meta($post->ID,'_shift_opening_balance',true);
            $days[$date]['closing'] += (float)get_post_meta($post->ID,'_shift_closing_balance',true);

            $safe = $this->get_shift_safe_drops($post->ID);
            $days[$date]['safe'] += (float)($safe['total_safe_drop'] ?? 0);
            krsort($days);
        }

        // Compute totals that require cross-shift aggregation per date
        foreach ($days as $d => $data) {
            $shift_ids = $data['shift_ids'] ?? [];
            $sales_by_mode = $this->get_payments_totals_for_shift_ids($shift_ids);
            $days[$d]['sales_by_mode'] = $sales_by_mode;
            $days[$d]['sales_total'] = array_sum($sales_by_mode);
            $days[$d]['payout_total'] = $this->get_vendor_payout_total_for_shift_ids($shift_ids);
            $days[$d]['void_items'] = $this->get_void_items_count_for_shift_ids($shift_ids);
        }


        echo '
        <table class="widefat striped pinaka-daily-sales-table">';
            echo '
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Total Shifts</th>
                    <th>Total Sales</th>
                    <th>Payouts</th>
                    <thCashback</th>
                    <th>Refund</th>
                    <th>Void Items</th>
                    <th>Opening</th>
                    <th>Closing</th>
                    <th>Safe Drop</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>';

            foreach($days as $date=>$data){

                $url = admin_url(
                    'edit.php?post_type=shifts&shift_range=custom&shift_custom_date='.$date
                );

                echo '<tr>';

                echo '<td>'.$date.'</td>';
                echo '<td>'.$data['shifts'].'</td>';
                $sales_breakdown = $this->format_payment_mode_totals_compact($data['sales_by_mode'] ?? []);
                if ($sales_breakdown) {
                    echo '<td>'.$sales_breakdown.'</td>';
                } else {
                    echo '<td>$'.number_format((float)($data['sales_total'] ?? 0),2).'</td>';
                }
                echo '<td>$'.number_format((float)($data['payout_total'] ?? 0),2).'</td>';
                echo '<td>'.number_format_i18n((int)($data['void_items'] ?? 0)).'</td>';
                echo '<td>$'.number_format($data['opening'],2).'</td>';
                echo '<td>$'.number_format($data['closing'],2).'</td>';
                echo '<td>$'.number_format($data['safe'],2).'</td>';

                echo '<td><a class="button button-primary" href="'.$url.'">More Details</a></td>';

                echo '</tr>';
            }

             echo '
            </tbody>
        </table>';
    }

    private function format_payment_mode_totals_compacts(array $totals): string {
        if (empty($totals)) {
            return '';
        }
        $chips = [];
        foreach ($totals as $mode => $amount) {
            $chips[] = '<strong>' . esc_html($mode) . '</strong> $' . number_format((float)$amount, 2) . '';
        }
        return '<div class="pinaka-pay-breakdown">' . implode('', $chips) . '</div>';
    }
    private function format_payment_mode_totals_compact($totals) {

        if (empty($totals)) {
            return '';
        }
    
        $chips = [];
    
        foreach ($totals as $mode => $amount) {
            $chips[] = '<span class="pinaka-pay-chip">'
                . esc_html($mode)
                . ' <strong>$' . number_format((float)$amount, 2) . '</strong></span>';
        }
    
        return implode('', $chips);
    }
    public function render_shift_cash_denominations_meta_box($post)
    {
        $drawer_opening_denominations = get_post_meta($post->ID, '_shift_drawer_denominations', true);
        $drawer = json_decode($drawer_opening_denominations, true) ?: [];
        ?>
        <p>
            <label for="safes_denomination"><b>Cash Denominations:</b></label><br>
        </p>
        <div class="drawer-table-scroll">
            <table class="widefat" style="width:100%; border:1px solid #ddd;">
                <thead>
                    <tr>
                        <th><?= __('Denomination', 'pinaka-pos') ?></th>
                        <th><?= __('Count', 'pinaka-pos') ?></th>
                        <th><?= __('Total', 'pinaka-pos') ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                    $sum_of_all_denomination = 0; // Important: reset to 0

                    foreach ($drawer as $entry): 
                        if ($entry['denomination'] > 0):

                            $total = $entry['denomination'] * $entry['denom_count'];
                            $sum_of_all_denomination += $total;
                ?>
                    <tr>
                <td>
                    <div class="currency-input">
                        <span>$</span>
                        <input type="number"
                            name="safes[denomination][]"
                            value="<?php echo esc_attr($entry['denomination']); ?>"
                            step="0.01">
                    </div>
                </td>


                        <td>
                            <input type="number" 
                                name="safes[tube_count][]" 
                                value="<?php echo esc_attr($entry['denom_count']); ?>">
                        </td>

                        <td>
                            <?php echo '$' . number_format($total, 2); ?>
                        </td>
                    </tr>

                <?php 
                        endif;
                    endforeach; 
                ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td></td>
                        <td></td>
                        <td>
                            <?php echo '$' . number_format($sum_of_all_denomination, 2); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php
    }

    public function render_shift_tube_denominations_meta_box($post)
    {
        $tube_opening_denominations = get_post_meta($post->ID, '_shift_tube_denominations', true);
        $tubes = json_decode($tube_opening_denominations, true) ?: [];

        if (!empty($tubes)) :
        ?>
        <p>
            <label><b>Opening Tube Denomination:</b></label><br>
        </p>

        <div class="drawer-table-scroll">
            <table class="widefat">
                <thead>
                    <tr>
                        <th><?php echo __('Tube Denomination', 'pinaka-pos'); ?></th>
                        <th><?php echo __('Tubes', 'pinaka-pos'); ?></th>
                        <th><?php echo __('Cells', 'pinaka-pos'); ?></th>
                        <th><?php echo __('Total', 'pinaka-pos'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $sum_of_all_denomination = 0;

                    foreach ($tubes as $entry) :

                        $denomination = isset($entry['denomination']) ? (float) $entry['denomination'] : 0;
                        $tube_count   = isset($entry['tube_count']) ? (int) $entry['tube_count'] : 0;
                        $cell_count   = isset($entry['cell_count']) ? (int) $entry['cell_count'] : 0;

                        if ($denomination > 0) :

                            $total = $denomination * $tube_count * $cell_count;
                            $sum_of_all_denomination += $total;
                            ?>
                            <tr>
                                <td>
                                    <div class="currency-input">
                                        <span>$</span>
                                        <input type="number" 
                                            name="safes[denomination][]" 
                                            value="<?php echo esc_attr($denomination); ?>" 
                                            step="0.01">
                                    </div>
                                </td>

                                <td>
                                    <input type="number" 
                                        name="safes[tube_count][]" 
                                        value="<?php echo esc_attr($tube_count); ?>" />
                                </td>

                                <td>
                                    <input type="number" 
                                        name="safes[cell_count][]" 
                                        value="<?php echo esc_attr($cell_count); ?>" />
                                </td>

                                <td>
                                    <?php echo '$' . number_format($total, 2); ?>
                                </td>
                            </tr>
                            <?php 
                        endif;
                    endforeach; 
                    ?>
                </tbody>

                <tfoot>
                    <tr>
                        <td></td>
                        <td></td>
                        <td><strong>Total:</strong></td>
                        <td><strong><?php echo '$' . number_format($sum_of_all_denomination, 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php
        endif;
    }

    public function render_shift_vendor_payments_meta_box($post)
    {
        $vendor_payments = $this->get_shift_vendor_payouts_total($post->ID);
        if(count($vendor_payments) > 0):
        ?>
        <p>
            <label for="shift_opening_balance"><b>Vendor Payments:</b></label><br>
        </p>
        <div class="drawer-table-scroll">
            <table class="widefat" style="width:100%; border:1px solid #ddd;">
                <thead>
                    <tr>
                        <th><?= __('Vendor Name', 'pinaka-pos') ?></th>
                        <th><?= __('Amount', 'pinaka-pos') ?></th>

                    </tr>
                </thead>
                <tbody>
                <?php 
                    $sum_of_all_vendorpayments= 0;
                    foreach ($vendor_payments['vendor_payments'] as $vendor_payment): ?>
                        <tr>
                            <td><?=$vendor_payment['vendor_name'];?></td>
                            <td><?=number_format($vendor_payment['amount'],2);?></td>
                            <?php 
                            $total = $vendor_payment['amount'];
                            number_format($total, 2); 
                            ?>

                        </tr>
                        <?php 
                        $sum_of_all_vendorpayments += $total;
                    endforeach; 
                ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td></td>
                        <td><?php echo number_format($sum_of_all_vendorpayments, 2);?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php
        endif;
    }
    /**
     * Save Shift Meta Fields
     */
    public function save_shift_meta($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        if (isset($_POST['shift_start_time'])) {
            update_post_meta($post_id, '_shift_start_time', sanitize_text_field($_POST['shift_start_time']));
        }

        if (isset($_POST['shift_end_time'])) {
            update_post_meta($post_id, '_shift_end_time', sanitize_text_field($_POST['shift_end_time']));
        }

        if (isset($_POST['shift_assigned_staff'])) {
            update_post_meta($post_id, '_shift_assigned_staff', sanitize_text_field($_POST['shift_assigned_staff']));
        }

        if (isset($_POST['shift_opening_balance'])) {
            update_post_meta($post_id, '_shift_opening_balance', floatval($_POST['shift_opening_balance']));
        }

        if (isset($_POST['shift_closing_balance'])) {
            update_post_meta($post_id, '_shift_closing_balance', floatval($_POST['shift_closing_balance']));
        }

        if (isset($_POST['shift_status'])) {
            update_post_meta($post_id, '_shift_status', sanitize_text_field($_POST['shift_status']));
        }
    }
    

    /**
	 * Get the total vendor payouts for a given shift.
	 *
	 * @param int $shift_id The ID of the shift.
	 * @return float The total vendor payouts amount.
	 */
	public function get_shift_vendor_payouts_total( $shift_id ) {
		$payouts = get_posts([
			'post_type'   => 'vendor_payments',
			'post_status' => 'publish',
			'numberposts' => -1,
			'meta_query'  => [
				[
					'key'   => '_vendor_payment_shift_id',
					'value' => $shift_id,
				]
			],
		]);

		$total_vendor_payouts = 0;
		$results = [];
		foreach ( $payouts as $payout ) {
			$total_vendor_payouts += floatval(get_post_meta($payout->ID, '_vendor_payment_amount', true));
            $vendor_info = get_post_meta($payout->ID, '_vendor_id', true);
			$results['vendor_payments'][] = [
				'id'        => $payout->ID,
				'amount'    => floatval(get_post_meta($payout->ID, '_vendor_payment_amount', true)),
				'note'      => get_post_meta($payout->ID, '_vendor_payment_note', true),
				'payment_method' => get_post_meta($payout->ID, '_vendor_payment_method', true),
				'time'      => get_post($payout->ID, 'post_date', true)->post_date,
				'vendor_name' => get_post($vendor_info, '_vendor_id', true)->post_title,
				'service_type'	 => get_post_meta($payout->ID, '_vendor_payment_service_type', true),
				'vendor_id' => get_post_meta($payout->ID, '_vendor_id', true),
			];
			$results['total_vendor_payments'] = $total_vendor_payouts;
		}
		return $results;
	}
}