<?php
if (!defined('ABSPATH')) {
    exit;
}

class Pinaka_Warehouse_Api_Controller {

    protected $namespace = 'pinaka-pos/v1';
    protected $rest_base = 'invoice';

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes() {

        /* CREATE WAREHOUSE */
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/create-warehouse',
            [
                'methods'  => 'POST',
                'callback' => [$this, 'create_warehouse'],
                'permission_callback' => [$this, 'check_user_role_permission']
            ]
        );

        /* GET WAREHOUSES */
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/get-warehouses',
            [
                'methods'  => 'GET',
                'callback' => [$this, 'get_warehouses'],
                'permission_callback' => [$this, 'check_user_role_permission']
            ]
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/create',
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'rest_create_warehouse'],
                'permission_callback' => [$this, 'check_user_role_permission'],
            ]
        );
    }

    /**
     * check whether a given request has permission to view system status.
     * 
     * @param WP_Rest_Request $request Full details about the request.
     * @return WP_Error|boolean
     */
    public function check_user_role_permission($request)
    {
        $user_id = get_current_user_id();
        $user    = get_userdata($user_id);
        if($user == null){
            return new WP_Error('pinakapos_rest_cannot_view', esc_html__('Sorry, you cannot give permission.', 'pinaka-pos'), array('status' => rest_authorization_require_code()));
        }
        if(in_array('administrator', (array) $user->roles)){
            return true;

        }elseif(in_array('shop_manager', (array) $user->roles)){
            return true;

        }elseif(in_array('employee', (array) $user->roles)){
            return true;

        }else{
            return new WP_Error('pinakapos_rest_cannot_view', esc_html__('Sorry, you cannot give permission.', 'pinaka-pos'), array('status' => rest_authorization_require_code()));
        }
    }

    /*
    CREATE WAREHOUSE
    */
     public function create_warehouse($request) {

    $params = $request->get_json_params();

if (isset($params['data'])) {
    $params = $params['data']; // 🔥 THIS LINE FIXES EVERYTHING
}

    if (empty($params)) {
        $params = $request->get_params();
    }

    $vendor_name  = sanitize_text_field($params['vendorName'] ?? $params['vendor_name'] ?? '');
$invoice_num  = sanitize_text_field($params['invoiceNumber'] ?? $params['invoice_number'] ?? '');
$invoice_date = sanitize_text_field($params['invoiceDate'] ?? $params['invoice_date'] ?? '');

$raw_items = $params['items'] ?? $params['line_items'] ?? [];

$items = [];

foreach ($raw_items as $item) {

    $items[] = [
    'product_name'   => $item['product_name'] ?? '',
    'cases_qty'      => intval($item['Cases_quantity'] ?? $item['cases_qty'] ?? $item['cases'] ?? 0),

    'unit_size'      => $item['unit_size'] ?? '',

    'units_per_case' => intval($item['units_per_case'] ?? 0),
    'units_quantity' => intval($item['units_quantity'] ?? 0),
    'total_units'    => intval($item['total_units'] ?? 0),
    'price_per_case' => floatval($item['price_per_case'] ?? 0),
];
}

if (!empty($items)) {

    update_post_meta(
        $post_id,
        '_warehouse_items',
        wp_json_encode($items)
    );
}
    $subtotal = floatval($params['subtotal'] ?? 0);
    $tax      = floatval($params['tax'] ?? 0);
    $total    = floatval($params['total'] ?? 0);

    /*
    CREATE POST
    */
    $post_id = wp_insert_post([
        'post_type'   => 'warehouse',
        'post_title'  => $invoice_num,
        'post_status' => 'publish'
    ]);

    if (is_wp_error($post_id)) {

        return new WP_REST_Response([
            'status' => false,
            'message' => 'Warehouse creation failed'
        ], 500);
    }

    /*
    SAVE META
    */

    update_post_meta($post_id, '_warehouse_invoice_num', $invoice_num);
    update_post_meta($post_id, '_warehouse_vendor_name', $vendor_name);
    update_post_meta($post_id, '_warehouse_invoice_date', $invoice_date);

    update_post_meta($post_id, '_warehouse_subtotal', $subtotal);
    update_post_meta($post_id, '_warehouse_tax', $tax);
    update_post_meta($post_id, '_warehouse_total', $total);

    /*
    SAVE ITEMS
    */
    if (!empty($items)) {

        update_post_meta(
            $post_id,
            '_warehouse_items',
            wp_json_encode($items)
        );
    }

    return new WP_REST_Response([
        'status' => true,
        'message' => 'Warehouse created successfully',
        'warehouse_id' => $post_id
    ], 200);
}

    /*
    GET WAREHOUSES
    */
    public function get_warehouses($request) {

        $query = new WP_Query([
            'post_type' => 'warehouse',
            'post_status' => 'publish',
            'posts_per_page' => -1
        ]);

        $data = [];

        if ($query->have_posts()) {

            foreach ($query->posts as $post) {

                $items_json = get_post_meta($post->ID, '_warehouse_items', true);

                $data[] = [
                    'id' => $post->ID,
                    'invoiceNumber' => get_post_meta($post->ID, '_warehouse_invoice_num', true),
                    'vendorName' => get_post_meta($post->ID, '_warehouse_vendor_name', true),
                    'items' => $items_json ? json_decode($items_json, true) : [],
                    'subtotal' => get_post_meta($post->ID, '_warehouse_subtotal', true),
                    'tax' => get_post_meta($post->ID, '_warehouse_tax', true),
                    'total' => get_post_meta($post->ID, '_warehouse_total', true),
                    'invoiceDate' => get_post_meta($post->ID, '_warehouse_invoice_date', true),
                ];
            }
        }

        return new WP_REST_Response([
            'status' => true,
            'data' => $data
        ], 200);
    }

    public function rest_create_warehouse(WP_REST_Request $request) {
        $params = $request->get_params();

        $post_id = wp_insert_post([
            'post_type'   => 'warehouse',
            'post_title'  => sanitize_text_field($params['invoice_num'] ?? 'Invoice'),
            'post_status' => 'publish',
        ]);

        if (is_wp_error($post_id)) {
            return new WP_Error('create_failed', $post_id->get_error_message(), ['status' => 500]);
        }

        $fields = [
            '_warehouse_invoice_num'    => $params['invoice_num']    ?? '',
            '_warehouse_vendor_name'    => $params['vendor_name']    ?? '',
            '_warehouse_subtotal'       => $params['subtotal']       ?? 0,
            '_warehouse_tax'            => $params['tax']            ?? 0,
            '_warehouse_total'          => $params['total']          ?? 0,
            '_warehouse_items' => is_array($params['items']) 
    ? json_encode($params['items']) 
    : ($params['items'] ?? '[]'),
            '_warehouse_invoice_date'   => $params['invoice_date']   ?? '',
            '_warehouse_due_date'       => $params['due_date']       ?? '',
            '_warehouse_vendor_address' => $params['vendor_address'] ?? '',
            '_warehouse_vendor_phone'   => $params['vendor_phone']   ?? '',
            '_warehouse_vendor_email'   => $params['vendor_email']   ?? '',
            '_warehouse_client_name'    => $params['client_name']    ?? '',
            '_warehouse_client_address' => $params['client_address'] ?? '',
            '_warehouse_client_phone'   => $params['client_phone']   ?? '',
            '_warehouse_client_email'   => $params['client_email']   ?? '',
            '_warehouse_client_vat'     => $params['client_vat']     ?? '',
        ];

        foreach ($fields as $key => $value) {
            update_post_meta($post_id, $key, $value);
        }

        return rest_ensure_response([
            'success' => true,
            'post_id' => $post_id,
        ]);
    }
}
new Pinaka_Warehouse_Api_Controller();