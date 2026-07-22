<?php
/**
 * The admin-safedrops functionality of the plugin.
 *
 * @package    SafeDrops
 */

if (!defined('WPINC')) {
    die;
}

class Pinaka_Void_Items {
    private $plugin_name;
    private $version;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        add_action('init', [$this, 'register_void_items_post_type']);
        add_filter('manage_void_items_posts_columns', [$this, 'set_void_items_columns']);
        add_action('manage_void_items_posts_custom_column', [$this, 'void_items_column_content'], 10, 2);
        add_filter( 'post_row_actions', [$this, 'remove_quick_edit_and_view_from_shift'], 10, 2 );
        add_action('add_meta_boxes', [$this, 'add_void_items_meta_box']);
        add_action('pre_get_posts', [$this, 'modify_void_items_search']);
        // add_action('save_post', [$this, 'save_void_items_meta']);
    }
    public function register_void_items_post_type() {

        $args = [
            'labels' => [
                'name'               => __('Void Items', 'pinaka-pos'),
                'singular_name'      => __('Void Item', 'pinaka-pos'),
                'add_new'            => __('Add New Void Item', 'pinaka-pos'),
                'add_new_item'       => __('Add New Void Item', 'pinaka-pos'),
                'edit_item'          => __('Edit Void Item', 'pinaka-pos'),
                'new_item'           => __('New Void Item', 'pinaka-pos'),
                'view_item'          => __('View Void Item', 'pinaka-pos'),
                'search_items'       => __('Search Void Items', 'pinaka-pos'),
                'not_found'          => __('No Void Items Found', 'pinaka-pos'),
                'not_found_in_trash' => __('No Void Items Found in Trash', 'pinaka-pos'),
            ],

            'public'        => true,
            'show_ui'       => true,
            'menu_position' => 22,
            'menu_icon'     => 'dashicons-dismiss',
            'supports'      => ['title'],
            'has_archive'   => true,
            'show_in_rest'  => true,
        ];

        register_post_type('void_items', $args);
    }

    public function modify_void_items_search($query) {

    if (!is_admin() || !$query->is_main_query()) {
        return;
    }

    global $pagenow;

    if ($pagenow !== 'edit.php') {
        return;
    }

    if (isset($_GET['post_type']) && $_GET['post_type'] === 'void_items') {

        if (!empty($query->query_vars['s'])) {

            $search_term = $query->query_vars['s'];

            // 🔹 Get users by name
            $users = get_users([
                'search' => '*' . esc_attr($search_term) . '*',
                'search_columns' => ['display_name']
            ]);

            $user_ids = wp_list_pluck($users, 'ID');

            // 🔹 Prepare meta query
            $meta_query = ['relation' => 'OR'];

            if (!empty($user_ids)) {
                $meta_query[] = [
                    'key'     => 'deletedby',
                    'value'   => $user_ids,
                    'compare' => 'IN',
                ];
            }

            $query->set('meta_query', $meta_query);

            // 🔥 IMPORTANT FIX
            $query->set('s', '');

            // 🔥 Custom search (title + deletedby)
            add_filter('posts_where', function($where) use ($search_term, $user_ids) {
                global $wpdb;

                $like = '%' . $wpdb->esc_like($search_term) . '%';

                $sql = $wpdb->prepare("{$wpdb->posts}.post_title LIKE %s", $like);

                if (!empty($user_ids)) {
                    $ids = implode(',', array_map('intval', $user_ids));

                    $sql .= " OR EXISTS (
                        SELECT 1 FROM {$wpdb->postmeta}
                        WHERE {$wpdb->postmeta}.post_id = {$wpdb->posts}.ID
                        AND {$wpdb->postmeta}.meta_key = 'deletedby'
                        AND {$wpdb->postmeta}.meta_value IN ($ids)
                    )";
                }

                return $where . " AND ( $sql )";
            });
        }
    }
}
    public function set_void_items_columns($columns) {

        $columns['offline_orderid'] = __('Offline Order ID', 'pinaka-pos');
        $columns['shift_id']        = __('Shift ID / Name', 'pinaka-pos');
        $columns['item_id']         = __('Item ID / Name', 'pinaka-pos');
        $columns['item_qty']        = __('Item Quantity', 'pinaka-pos');
        $columns['item_total']      = __('Item Total', 'pinaka-pos');
        $columns['del_by']          = __('Deleted By', 'pinaka-pos');
        $columns['timestamp']       = __('Date & Time', 'pinaka-pos');
        if (isset($columns['date'])) {
            unset($columns['date']);
        }
        return $columns;
    }
    public function remove_quick_edit_and_view_from_shift( $actions, $post ) {
        if ( $post->post_type === 'void_items' ) {
            unset( $actions['inline hide-if-no-js'] );
            unset( $actions['view'] );
        }
        return $actions;
    }
    public function void_items_column_content($column, $post_id) {

        switch ($column) {

            case 'offline_orderid':
                echo esc_html(get_post_meta($post_id, 'offline_orderid', true));
            break;

            case 'shift_id':

                $shift_id = get_post_meta($post_id, 'shift_id', true);
                echo '<strong>Shift ID:</strong> ' . esc_html($shift_id) . '<br>';
                if ($shift_id) {
                    $shift_post = get_post($shift_id);

                    if ($shift_post) {
                        $shift_name = $shift_post->post_title;
                    } 
                    else {
                        $shift_name = 'Shift not found';
                    }
                    echo '<strong>Shift Name:</strong> ' . esc_html($shift_name);
                }

            break;
            case 'item_id':

                $product_id = get_post_meta($post_id, 'item_id', true);

                if ($product_id) {
                    echo '<strong>Item ID:</strong> ' . esc_html($product_id) . '<br>';
                    $product = wc_get_product($product_id);

                    if ($product) {
                        if ($product->is_type('variation')) {
                            $parent = wc_get_product($product->get_parent_id());
                            $attributes = $product->get_attributes();
                            $attr_values = [];
                            foreach ($attributes as $taxonomy => $term_slug) {
                                if (taxonomy_exists($taxonomy)) {
                                    $term = get_term_by('slug', $term_slug, $taxonomy);
                                    if ($term) {
                                        $attr_values[] = $term->name;
                                    }
                                } else {
                                    $attr_values[] = $term_slug;
                                }
                            }
                            $product_name = esc_html($parent->get_name() . ' - ' . implode(' / ', $attr_values));
                        } else {
                            $product_name = esc_html($product->get_name());
                        }
                        echo '<strong>Product Name:</strong> ' . esc_html($product_name);
                    }
                    else
                    {
                        echo "Item Not Found";
                    }
                }

            break;

            case 'item_qty':
                echo esc_html(get_post_meta($post_id, 'item_qty', true));
            break;
            case 'item_total':
                echo esc_html(get_post_meta($post_id, 'item_total', true));
            break;
            case 'del_by':

                $del_by = get_post_meta($post_id, 'deletedby', true);

                if ($del_by) {

                    $user = get_user_by('id', $del_by);

                    if ($user) {
                        echo esc_html($user->display_name);
                    } else {
                        echo esc_html__('User Not Found', 'pinaka-pos');
                    }

                }

            break;

            case 'timestamp':
                echo esc_html(get_post_meta($post_id, 'timestamp', true));
            break;
        }
    }
    public function add_void_items_meta_box() {

        add_meta_box(
            'void_items_details',
            __('Void Item Details', 'pinaka-pos'),
            [$this, 'render_void_items_meta_box'],
            'void_items',
            'normal',
            'high'
        );
    }
    public function render_void_items_meta_box($post) {

        $offline_orderid = get_post_meta($post->ID, 'offline_orderid', true);
        $shift_id        = get_post_meta($post->ID, 'shift_id', true);
        $item_id         = get_post_meta($post->ID, 'item_id', true);
        $item_qty        = get_post_meta($post->ID, 'item_qty', true);
        $item_total        = get_post_meta($post->ID, 'item_total', true);
        $timestamp       = get_post_meta($post->ID, 'timestamp', true);
        $delby           = get_post_meta($post->ID, 'deletedby', true);
        // $delby = '';
        if ($delby) {
            $user = get_user_by('id', $delby);
            if ($user) {
                $delby = $user->display_name;
            }
            else
            {
                $delby = '';
            }
        }
        // Get Shift Name
        $shift_name = '';
        if ($shift_id) {
            $shift = get_post($shift_id);
            if ($shift) {
                $shift_name = $shift->post_title;
            }
        }

        $product_name = '';
        $unit_price   = 0;
        if ($item_id) {

            $product = wc_get_product($item_id);

            if ($product) {
                $unit_price = $product->get_price();
                if ($product->is_type('variation')) {

                    $parent = wc_get_product($product->get_parent_id());

                    $attributes = $product->get_attributes();
                    $attr_values = [];

                    foreach ($attributes as $taxonomy => $term_slug) {

                        if (taxonomy_exists($taxonomy)) {

                            $term = get_term_by('slug', $term_slug, $taxonomy);

                            if ($term) {
                                $attr_values[] = $term->name;
                            }

                        } else {

                            $attr_values[] = $term_slug;
                        }
                    }

                    $product_name = esc_html($parent->get_name() . ' - ' . implode(' / ', $attr_values));

                } else {

                    $product_name = $product->get_name();
                }
            }
        }
        ?>
        <table class="form-table">

            <tr>
                <th>Offline Order ID</th>
                <td>
                    <input type="text" name="offline_orderid"
                    value="<?php echo esc_attr($offline_orderid); ?>"
                    class="regular-text" readonly>
                </td>
            </tr>

            <tr>
                <th>Shift Name</th>
                <td>
                    <input type="text"
                    value="<?php echo esc_attr($shift_name); ?>"
                    class="regular-text" readonly>

                    <input type="hidden" name="shift_id"
                    value="<?php echo esc_attr($shift_id); ?>">
                </td>
            </tr>

            <tr>
                <th>Item Name</th>
                <td>
                    <input type="text"
                    value="<?php echo esc_attr($product_name); ?>"
                    class="regular-text" readonly>

                    <input type="hidden" name="item_id"
                    value="<?php echo esc_attr($item_id); ?>">
                </td>
            </tr>
            <tr>
                <th>Item Unit Price</th>
                <td>
                    <input type="text"
                    value="<?php echo esc_attr($unit_price); ?>"
                    class="regular-text" readonly>
                </td>
            </tr>
            <tr>
                <th>Item Quantity</th>
                <td>
                    <input type="number"
                    name="item_qty"
                    value="<?php echo esc_attr($item_qty); ?>"
                    class="small-text" readonly>
                </td>
            </tr>
            <tr>
                <th>Item Total</th>
                <td>
                    <input type="number"
                    name="item_total"
                    value="<?php echo esc_attr($item_total); ?>"
                    class="small-text" readonly>
                </td>
            </tr>
            <tr>
                <th>Timestamp</th>
                <td>
                    <input type="datetime-local"
                    name="timestamp"
                    value="<?php echo esc_attr(date('Y-m-d\TH:i:s', strtotime($timestamp))); ?>" readonly>
                </td>
            </tr>
            <tr>
                <th>Deleted By</th>
                <td>
                    <input type="text"
                    value="<?php echo esc_attr($delby); ?>"
                    class="regular-text" readonly>
                </td>
            </tr>
        </table>

        <?php
    }
    public function save_void_items_meta($post_id) {

        if (get_post_type($post_id) !== 'void_items') {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $fields = [
            // 'offline_orderid',
            'shift_id',
            'item_id',
            // 'item_qty',
            'timestamp'
        ];

        foreach ($fields as $field) {

            if (!isset($_POST[$field])) {
                continue;
            }

            $value = $_POST[$field];

            if ($field === 'item_qty') {
                $value = intval($value);
            } 
            else {
                $value = sanitize_text_field($value);
            }

            update_post_meta($post_id, $field, $value);
        }
    }
}
?>