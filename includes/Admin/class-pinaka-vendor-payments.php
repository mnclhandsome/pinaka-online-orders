<?php
/**
 * The admin vendor payments functionality of the plugin.
 *
 * @link       https://www.pinaka.com/
 * @since      1.0.0
 *
 * @package    Pinaka_Pos
 * @subpackage Pinaka_Pos/admin
 */

if (!defined('WPINC')) {
    die;
}

class Pinaka_Vendor_Payments {
    private $plugin_name;
    private $version;
    private $loader;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        $this->loader = new Pinaka_POS_Loader();
        $this->define_admin_hooks();

        add_action('add_meta_boxes', [$this, 'add_vendor_payment_meta_boxes']);
        add_action('save_post', [$this, 'save_vendor_payment_meta']);
        add_filter('manage_vendor_payments_posts_columns', [$this, 'set_custom_columns']);
        add_action('manage_vendor_payments_posts_custom_column', [$this, 'custom_column_content'], 10, 2);
        add_filter( 'post_row_actions', [$this, 'remove_quick_edit_and_view_from_shift'], 10, 2 );
        add_filter( 'manage_edit-vendor_payments_columns', [$this,'move_date_column_to_end'],10,1 );
        add_action( 'admin_head-edit.php',[$this, 'navigate_to_vendors']);
        // add_filter( 'disable_months_dropdown',[$this, 'disable_months_dropdown'], 10, 2);
        add_action( 'restrict_manage_posts',[$this,'restcrict_posts']);
        add_action( 'pre_get_posts',[$this,'pre_get_posts_list']);
        add_action( 'admin_post_pinaka_vendor_payments_export', [$this, 'handle_vendor_payments_export'] );
        add_action( 'admin_post_pinaka_vendor_payments_print', [$this, 'handle_vendor_payments_print'] );
    }
    public function restcrict_posts()
    {
        global $typenow;
        if ( $typenow !== 'vendor_payments' ) {
            return;
        }

        $selected = $_GET['vendor_payment_date_filter'] ?? 'all';
        ?>
        <select name="vendor_payment_date_filter">
            <option value="today" <?php selected( $selected, 'today' ); ?>>Today</option>
            <option value="all" <?php selected( $selected, 'all' ); ?>>All</option>
        </select>
        <?php
    }
    public function pre_get_posts_list($query)
    {
        if (
        ! is_admin() ||
        ! $query->is_main_query()
        ) {
            return;
        }

        global $typenow;

        if ( $typenow !== 'vendor_payments' ) {
            return;
        }

        $filter = $_GET['vendor_payment_date_filter'] ?? 'all';

        if ( $filter === 'all' ) {
            return;
        }
        $today = current_time( 'Y-m-d' );
        $query->set( 'date_query', [
            [
                'after'     => $today . ' 00:00:00',
                'before'    => $today . ' 23:59:59',
                'inclusive' => true,
            ],
        ] );
    }
    // public function disable_months_dropdown( $disable, $post_type ) {
    //     return $post_type === 'vendor_payments';
    // }
    public function navigate_to_vendors()
    {
        global $typenow;
        if ( $typenow !== 'vendor_payments' ) {
            return;
        }
        ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const titleAction = document.querySelector('.wrap h1');
                if (!titleAction) return;
                const btn = document.createElement('a');
                btn.href = "<?php echo admin_url( 'edit.php?post_type=vendor' ); ?>";
                btn.className = 'page-title-action';
                btn.innerText = 'View Vendors';
                titleAction.appendChild(btn);

                const exportBtn = document.createElement('a');
                exportBtn.href = <?php echo wp_json_encode( $this->get_vendor_payments_action_url( 'pinaka_vendor_payments_export', 'pinaka_vendor_payments_export' ) ); ?>;
                exportBtn.className = 'page-title-action';
                exportBtn.innerText = 'Export CSV';
                titleAction.appendChild(exportBtn);

                const printBtn = document.createElement('a');
                printBtn.href = <?php echo wp_json_encode( $this->get_vendor_payments_action_url( 'pinaka_vendor_payments_print', 'pinaka_vendor_payments_print' ) ); ?>;
                printBtn.className = 'page-title-action';
                printBtn.innerText = 'Print';
                titleAction.appendChild(printBtn);
            });
        </script>
        <?php
    }

    private function get_vendor_payments_action_url( $action, $nonce_action ) {
        $args = [
            'action' => $action,
            '_wpnonce' => wp_create_nonce( $nonce_action ),
        ];

        if ( isset( $_GET['vendor_payment_date_filter'] ) ) {
            $args['vendor_payment_date_filter'] = sanitize_text_field( wp_unslash( $_GET['vendor_payment_date_filter'] ) );
        }
        if ( isset( $_GET['s'] ) ) {
            $args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
        }

        return add_query_arg( $args, admin_url( 'admin-post.php' ) );
    }

    private function build_vendor_payments_query_args_from_request() {
        $args = [
            'post_type'      => 'vendor_payments',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        if ( isset( $_GET['s'] ) && $_GET['s'] !== '' ) {
            $args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
        }

        $filter = $_GET['vendor_payment_date_filter'] ?? 'all';
        $filter = sanitize_text_field( wp_unslash( $filter ) );
        if ( $filter === 'today' ) {
            $today = current_time( 'Y-m-d' );
            $args['date_query'] = [
                [
                    'after'     => $today . ' 00:00:00',
                    'before'    => $today . ' 23:59:59',
                    'inclusive' => true,
                ],
            ];
        }

        return $args;
    }

    public function handle_vendor_payments_export() {
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to export vendor payments.', 'pinaka-pos' ), 403 );
        }
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'pinaka_vendor_payments_export' ) ) {
            wp_die( esc_html__( 'Invalid request.', 'pinaka-pos' ), 403 );
        }

        $posts = get_posts( $this->build_vendor_payments_query_args_from_request() );

        $filename = 'vendor-payments-' . current_time( 'Y-m-d_H-i-s' ) . '.csv';
        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=' . $filename );

        $out = fopen( 'php://output', 'w' );
        if ( $out === false ) {
            wp_die( esc_html__( 'Unable to export.', 'pinaka-pos' ), 500 );
        }

        fputcsv( $out, [ 'Payment ID', 'Date', 'Vendor', 'Purpose', 'Method', 'Amount', 'Notes' ] );

        foreach ( $posts as $post ) {
            $vendor_id = get_post_meta( $post->ID, '_vendor_id', true );
            $vendor = $vendor_id ? get_post( $vendor_id ) : null;

            $purpose = get_post_meta( $post->ID, '_vendor_payment_service_type', true );
            $method  = get_post_meta( $post->ID, '_vendor_payment_method', true );
            $amount  = get_post_meta( $post->ID, '_vendor_payment_amount', true );
            $notes   = get_post_meta( $post->ID, '_vendor_payment_notes', true );

            $amount_number = is_numeric( $amount ) ? (float) $amount : 0.0;

            fputcsv( $out, [
                (string) $post->ID,
                get_the_date( 'Y-m-d H:i:s', $post ),
                $vendor ? $vendor->post_title : 'N/A',
                (string) $purpose,
                (string) $method,
                number_format( $amount_number, 2, '.', '' ),
                (string) $notes,
            ] );
        }

        fclose( $out );
        exit;
    }

    public function handle_vendor_payments_print() {
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to print vendor payments.', 'pinaka-pos' ), 403 );
        }
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'pinaka_vendor_payments_print' ) ) {
            wp_die( esc_html__( 'Invalid request.', 'pinaka-pos' ), 403 );
        }

        $posts = get_posts( $this->build_vendor_payments_query_args_from_request() );

        nocache_headers();
        header( 'Content-Type: text/html; charset=utf-8' );

        $title = __( 'Vendor Payments', 'pinaka-pos' );
        echo '<!doctype html><html><head><meta charset="utf-8">';
        echo '<title>' . esc_html( $title ) . '</title>';
        echo '<style>
            body{font-family:Arial, sans-serif; font-size:12px; color:#111; margin:24px;}
            h1{font-size:18px; margin:0 0 12px;}
            table{border-collapse:collapse; width:100%;}
            th,td{border:1px solid #ccc; padding:6px 8px; vertical-align:top;}
            th{text-align:left; background:#f6f6f6;}
            .meta{margin:0 0 12px; color:#444; font-size:12px;}
            @media print{a{display:none}}
        </style></head><body>';
        echo '<h1>' . esc_html( $title ) . '</h1>';

        $filter = isset( $_GET['vendor_payment_date_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['vendor_payment_date_filter'] ) ) : 'all';
        $search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        echo '<div class="meta">';
        echo esc_html__( 'Filter:', 'pinaka-pos' ) . ' ' . esc_html( $filter );
        if ( $search !== '' ) {
            echo ' | ' . esc_html__( 'Search:', 'pinaka-pos' ) . ' ' . esc_html( $search );
        }
        echo ' | ' . esc_html__( 'Generated:', 'pinaka-pos' ) . ' ' . esc_html( current_time( 'Y-m-d H:i:s' ) );
        echo '</div>';

        echo '<table><thead><tr>';
        echo '<th>' . esc_html__( 'Payment ID', 'pinaka-pos' ) . '</th>';
        echo '<th>' . esc_html__( 'Date', 'pinaka-pos' ) . '</th>';
        echo '<th>' . esc_html__( 'Vendor', 'pinaka-pos' ) . '</th>';
        echo '<th>' . esc_html__( 'Purpose', 'pinaka-pos' ) . '</th>';
        echo '<th>' . esc_html__( 'Method', 'pinaka-pos' ) . '</th>';
        echo '<th>' . esc_html__( 'Amount', 'pinaka-pos' ) . '</th>';
        echo '</tr></thead><tbody>';

        foreach ( $posts as $post ) {
            $vendor_id = get_post_meta( $post->ID, '_vendor_id', true );
            $vendor = $vendor_id ? get_post( $vendor_id ) : null;

            $purpose = get_post_meta( $post->ID, '_vendor_payment_service_type', true );
            $method  = get_post_meta( $post->ID, '_vendor_payment_method', true );
            $amount  = get_post_meta( $post->ID, '_vendor_payment_amount', true );
            $amount_number = is_numeric( $amount ) ? (float) $amount : 0.0;

            echo '<tr>';
            echo '<td>' . esc_html( (string) $post->ID ) . '</td>';
            echo '<td>' . esc_html( get_the_date( 'Y-m-d H:i:s', $post ) ) . '</td>';
            echo '<td>' . esc_html( $vendor ? $vendor->post_title : __( 'N/A', 'pinaka-pos' ) ) . '</td>';
            echo '<td>' . esc_html( (string) $purpose ) . '</td>';
            echo '<td>' . esc_html( (string) $method ) . '</td>';
            echo '<td>' . esc_html( '$ ' . number_format( $amount_number, 2 ) ) . '</td>';
            echo '</tr>';
        }

        if ( empty( $posts ) ) {
            echo '<tr><td colspan="6">' . esc_html__( 'No vendor payments found.', 'pinaka-pos' ) . '</td></tr>';
        }

        echo '</tbody></table>';
        echo '<script>window.addEventListener("load",function(){window.print();});</script>';
        echo '</body></html>';
        exit;
    }
    function move_date_column_to_end( $columns ) {
        if ( isset( $columns['date'] ) ) {
            $date = $columns['date'];
            unset( $columns['date'] );
            $columns['date'] = $date;
        }
        return $columns;
    }
    public function remove_quick_edit_and_view_from_shift( $actions, $post ) {
        if ( $post->post_type === 'vendor_payments' ) {
            unset( $actions['inline hide-if-no-js'] );
            unset( $actions['view'] );
        }
        return $actions;
    }
    public function register_vendor_payments_post_type() {
        $labels = array(
            'name'                  => __('Vendor Payments', 'pinaka-pos'),
            'singular_name'         => __('Vendor Payment', 'pinaka-pos'),
            'add_new'               => __('Add New Vendor Payment', 'pinaka-pos'),
            'add_new_item'          => __('Add New Vendor Payment', 'pinaka-pos'),
            'edit_item'             => __('Edit Vendor Payment', 'pinaka-pos'),
            'new_item'              => __('New Vendor Payment', 'pinaka-pos'),
            'view_item'             => __('View Vendor Payment', 'pinaka-pos'),
            'search_items'          => __('Search Vendor Payments', 'pinaka-pos'),
            'not_found'             => __('No vendor payments found', 'pinaka-pos'),
            'not_found_in_trash'    => __('No vendor payments found in Trash', 'pinaka-pos'),
            'menu_name'             => __('Vendor Payments', 'pinaka-pos'),
        );

        $args = array(
            'labels'        => $labels,
            'description'   => __('Vendor Payments custom post type', 'pinaka-pos'),
            'public'        => true,
            'publicly_queryable' => true,
            'show_ui'       => true,
            'show_in_menu'  => false,
            'query_var'     => true,
            'rewrite'       => array('slug' => 'vendor-payments'),
            'capability_type' => 'post',
            'has_archive'   => true,
            'hierarchical'  => false,
            'menu_position' => null,
            'supports'      => array('title'),
        );

        register_post_type('vendor_payments', $args);
    }

    private function define_admin_hooks() {
        $this->loader->add_action('init', $this, 'register_vendor_payments_post_type');
    }

    public function set_custom_columns($columns) {
        $columns['vendor_name'] = __('Vendor Name', 'pinaka-pos');
        $columns['payment_purpose'] = __('Payment Purpose', 'pinaka-pos');
        $columns['payment_method'] = __('Payment Method', 'pinaka-pos');
        $columns['payment_amount'] = __('Payment Amount', 'pinaka-pos');
        return $columns;
    }

    public function custom_column_content($column, $post_id) {
        switch ($column) {
            case 'vendor_name':
                $vendor_id = get_post_meta($post_id, '_vendor_id', true);
                $vendor = get_post($vendor_id);
                echo $vendor ? esc_html($vendor->post_title) : __('N/A', 'pinaka-pos');
                break;
            case 'payment_purpose':
                echo esc_html(get_post_meta($post_id, '_vendor_payment_service_type', true));
                break;
            case 'payment_amount':
            $amount = get_post_meta($post_id, '_vendor_payment_amount', true);
            if ($amount !== '') {
                echo '$ ' . number_format((float)$amount, 2);
            } else {
                echo '$ 0.00';
            }
            break;
            case 'payment_method':
                echo esc_html(get_post_meta($post_id, '_vendor_payment_method', true));
                break;
        }
    }

    public function add_vendor_payment_meta_boxes() {
        add_meta_box(
            'vendor_payment_details',
            'Vendor Payment Details',
            [$this, 'render_vendor_payment_details_meta_box'],
            'vendor_payments',
            'normal',
            'high'
        );
    }

    public function render_vendor_payment_details_meta_box($post) {
        $vendor_id = get_post_meta($post->ID, '_vendor_id', true);
        $amount = get_post_meta($post->ID, '_vendor_payment_amount', true);
        $payment_method = get_post_meta($post->ID, '_vendor_payment_method', true);
        $datetime = get_post_meta($post->ID, '_vendor_payment_datetime', true);
        $notes = get_post_meta($post->ID, '_vendor_payment_notes', true);
        $purpose = get_post_meta($post->ID, '_vendor_payment_service_type', true);
        // Fetch Vendors
        $vendors = get_posts([
            'post_type'   => 'vendor',
            'post_status' => 'publish',
            'numberposts' => -1
        ]);
        ?>
        <p>
            <label for="vendor_payment_vendor_id">Vendor:</label><br>
            <select id="vendor_payment_vendor_id" name="vendor_payment_vendor_id">
                <option value="">Select Vendor</option>
                <?php foreach ($vendors as $vendor) : ?>
                    <option value="<?php echo $vendor->ID; ?>" <?php selected($vendor_id, $vendor->ID); ?>>
                        <?php echo esc_html($vendor->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="vendor_payment_purpose">Payment Method:</label><br>
            <select id="vendor_payment_purpose" name="vendor_payment_purpose">
                <option value=""></option>
                <option value="Expenses" <?php selected($purpose, 'Expenses'); ?>>Expenses</option>
                <option value="Purchase" <?php selected($purpose, 'Purchase'); ?>>Purchase</option>
            </select>
        </p>
        <p>
            <label for="vendor_payment_amount">Amount:</label><br>
            <input type="number" id="vendor_payment_amount" name="vendor_payment_amount" value="<?php echo esc_attr($amount); ?>" style="width:100%;">
        </p>
        <p>
            <label for="vendor_payment_method">Payment Method:</label><br>
            <select id="vendor_payment_method" name="vendor_payment_method">
                <option value=""></option>
                <option value="Cash" <?php selected($payment_method, 'Cash'); ?>>Cash</option>
                <option value="Card" <?php selected($payment_method, 'Card'); ?>>Card</option>
                <option value="Cheque" <?php selected($payment_method, 'Cheque'); ?>>Cheque</option>
                <option value="Online" <?php selected($payment_method, 'Online'); ?>>Online</option>
                <option value="Other" <?php selected($payment_method, 'Other'); ?>>Other</option>
            </select>
        </p>
        <p>
            <label for="vendor_payment_notes">Notes:</label><br>
            <textarea id="vendor_payment_notes" name="vendor_payment_notes" style="width:100%;"><?php echo esc_textarea($notes); ?></textarea>
        </p>
        <?php
    }

    public function save_vendor_payment_meta($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        if (isset($_POST['vendor_payment_vendor_id'])) {
            update_post_meta($post_id, '_vendor_id', sanitize_text_field($_POST['vendor_payment_vendor_id']));
        }
        if (isset($_POST['vendor_payment_amount'])) {
            update_post_meta($post_id, '_vendor_payment_amount', floatval($_POST['vendor_payment_amount']));
        }
        if (isset($_POST['vendor_payment_method'])) {
            update_post_meta($post_id, '_vendor_payment_method', sanitize_text_field($_POST['vendor_payment_method']));
        }
        if (isset($_POST['vendor_payment_purpose'])) {
            update_post_meta($post_id, '_vendor_payment_service_type', sanitize_text_field($_POST['vendor_payment_purpose']));
        }
        if (isset($_POST['vendor_payment_notes'])) {
            update_post_meta($post_id, '_vendor_payment_notes', sanitize_textarea_field($_POST['vendor_payment_notes']));
        }
    }
}
