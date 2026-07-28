<?php

if (!defined('ABSPATH')) exit;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;


class OrderOut_Admin
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    public function menu()
    {
        add_menu_page(
            'Pinaka Online Orders',
            'Pinaka Online Orders',
            'manage_options',
            'pinakaonlineorders-dashboard',
            [$this, 'dashboard'],
            'dashicons-store'
        );

        add_submenu_page(
            'pinakaonlineorders-dashboard',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'pinakaonlineorders-dashboard',
            [$this, 'dashboard']
        );

        add_submenu_page(
            'pinakaonlineorders-dashboard',
            'Orders',
            'Orders',
            'manage_options',
            'pinakaonlineorders-orders',
            [$this, 'orders']
        );

        add_submenu_page(
            'pinakaonlineorders-dashboard', 
            'Create Menu', 
            'Create Menu', 
            'manage_options', 
            'pinakaonlineorders-menus-add-edit', 
            [$this, 'render_products_by_category']
        );

        add_submenu_page(
            'pinakaonlineorders-dashboard',
            'Menus',
            'Menus',
            'manage_options',
            'pinakaonlineorders-menus',
            [$this, 'render_list_menu']
        );

        

        add_submenu_page(
            'pinakaonlineorders-dashboard',
            'Settings',
            'Settings',
            'manage_options',
            'pinakaonlineorders-settings',
            [$this, 'settings']
        );

        add_submenu_page(
            'pinakaonlineorders-dashboard',
            'Logs',
            'Logs',
            'manage_options',
            'pinakaonlineorders-logs',
            [$this, 'logs']
        );
    }

    public function assets()
    {
        wp_enqueue_style(
            'orderout-admin',
            PINAKAONLINEORDERS_PLUGIN_URL . 'admin/assets/admin.css',
            [],
            PINAKAONLINEORDERS_VERSION
        );

        wp_enqueue_script(
            'orderout-admin',
            PINAKAONLINEORDERS_PLUGIN_URL . 'admin/assets/admin.js',
            ['jquery'],
            PINAKAONLINEORDERS_VERSION,
            true
        );

        wp_localize_script(
            'orderout-admin',
            'orderout_admin',
            [
                'email'       => wp_get_current_user()->user_email,
                'connect_url' => 'https://test.alekyatechsolutions.com/wp-json/custom/v1/connect-orderout',
                'save_url'    => rest_url('pinaka/v1/save-orderout'),
                'orders_url'  => rest_url('pinaka/v1/orders'),
                'nonce'       => wp_create_nonce('wp_rest'),
            ]
        );

        wp_localize_script(
            'orderout-admin',
            'orderout_webhook',
            [
                'nonce'             => wp_create_nonce('wp_rest'),
                'connect_webhook'   => rest_url('pinaka/v1/connect-webhook'),
            ]
        );
    }

    public function dashboard()
    {
        include PINAKAONLINEORDERS_PLUGIN_PATH . 'admin/views/dashboard.php';
    }

    public function settings()
    {
        include PINAKAONLINEORDERS_PLUGIN_PATH . 'admin/views/settings.php';
    }

    public function logs()
    {
        include PINAKAONLINEORDERS_PLUGIN_PATH . 'admin/views/logs.php';
    }

    public function orders()
    {
        include PINAKAONLINEORDERS_PLUGIN_PATH . 'admin/views/dashboard-orders.php';
    }

    public function register_rest_routes()
    {
        register_rest_route('pinaka/v1', '/save-orderout', [
            'methods' => 'POST',
            'callback' => [$this, 'save_orderout'],
            'permission_callback' => function () {
                return current_user_can('manage_options');
            }
        ]);

        register_rest_route('pinaka/v1', '/orders', [
            'methods' => 'GET',
            'callback' => [$this, 'orders_api'],
            'permission_callback' => function () {
                return current_user_can('manage_options');
            }
        ]);

        // Connect webhook (called from admin AJAX)
        register_rest_route(
            'pinaka/v1',
            '/connect-webhook',
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'connect_webhook'],
                'permission_callback' => function () {
                    return current_user_can('manage_options');
                }
            ]
        );

        // OrderOut webhook (called by OrderOut)
        register_rest_route(
            'pinaka-restaurant-pos/v1/uber-eats',
            '/webhook',
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'orderout_webhook'],
                'permission_callback' => '__return_true'
            ]
        );
    }

    public function save_orderout(WP_REST_Request $request)
    {
        $params = $request->get_json_params();

        $settings = get_option('orderout_settings', []);

        // $settings['connected']    = !empty($params['connected']);
        // $settings['connected_at'] = sanitize_text_field($params['connected_at'] ?? '');
        $api_response = $params['api_response'] ?? [];
        $res = json_decode($api_response, true);
        $orderout_restuarant_id  = $res['id'];
        $orderout_restuarant_api_created_at  = $res['api_created_at'];
        $orderout_restuarant_accountId  = $res['accountId'];
        $orderout_restuarant_pointOfSaleId  = $res['pointOfSaleId'];
        $orderout_restuarant_billing  = $res['billing'];

        // echo json_encode($settings);
        update_option('orderout_restuarant_id', $orderout_restuarant_id);
        update_option('orderout_restuarant_api_created_at', $orderout_restuarant_api_created_at);
        update_option('orderout_restuarant_accountId', $orderout_restuarant_accountId);
        update_option('orderout_restuarant_pointOfSaleId', $orderout_restuarant_pointOfSaleId);
        update_option('orderout_restuarant_billing', $orderout_restuarant_billing);

        return rest_ensure_response([
            'success' => true,
            'message' => 'Saved successfully.'
        ]);
    }


    public function get_orderout_orders($filters = [])
    {
        $api_key = "s11pfICCvVLnNsQujYu60TuAo6OLqyhF";
        $service_merchant_id = "0e841c9c-1991-4bd0-ad7f-b1c3ce640cfa";

        if (empty($api_key) || empty($service_merchant_id)) {

            return new WP_Error(
                'not_connected',
                'OrderOut is not connected.'
            );

        }

        $query = [
            'page' => $filters['page'] ?? 1,
            'items_per_page' => $filters['items_per_page'] ?? 10,
            'service_merchant_id' => $service_merchant_id
        ];

        if (!empty($filters['status'])) {
            $query['status'] = $filters['status'];
        }

        if (!empty($filters['from_date'])) {
            $query['from_date'] = $filters['from_date'];
        }

        if (!empty($filters['to_date'])) {
            $query['to_date'] = $filters['to_date'];
        }
        $url = add_query_arg(
            $query,
            'https://api.orderout.co/api/pos/order'
        );

        $response = wp_remote_get($url, [
            'timeout' => 30,
            'headers' => [  
                'accept' => 'application/json',
                'api-key' => $api_key
            ]
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        return json_decode(
            wp_remote_retrieve_body($response),
            true
        );
    }

    public function orders_api(WP_REST_Request $request)
    {
        $filters = [
            'page' => $request->get_param('page'),
            'items_per_page' => $request->get_param('items_per_page'),
            'status' => $request->get_param('status'),
            'from_date' => $request->get_param('from_date'),
            'to_date' => $request->get_param('to_date'),
        ];

        $orders = $this->get_orderout_orders($filters);

        if (is_wp_error($orders)) {

            return rest_ensure_response([
                'success' => false,
                'message' => $orders->get_error_message()
            ]);

        }

        return rest_ensure_response($orders);
    }

    public function orderout_webhook(WP_REST_Request $request)
    {
        $headers = $request->get_headers();

        $payload = $request->get_json_params();

        error_log("========= ORDEROUT WEBHOOK =========");
        error_log(print_r($headers,true));
        error_log(print_r($payload,true));

        update_option(
            'last_orderout_webhook',
            wp_json_encode($payload)
        );

        $this->publish_mqtt($payload);

        return new WP_REST_Response([
            'success' => true
        ],200);
    }

    private function publish_mqtt($payload)
    {
        $host = 'broker.emqx.io';
        $port = 1883;
        $client_id = 'pinaka-online-orders-' . uniqid();
        $topic = 'orderout/orders';

        $mqtt = new \PhpMqtt\Client\MqttClient($host, $port, $client_id);

        try {
            $mqtt->connect();
            $mqtt->publish($topic, json_encode($payload), 0);
            $mqtt->disconnect();
        } catch (\PhpMqtt\Client\Exceptions\MqttClientException $e) {
            error_log('MQTT Publish Error: ' . $e->getMessage());
        }
    }
    

    public function connect_webhook()
    {  
        $api_key = "s11pfICCvVLnNsQujYu60TuAo6OLqyhF";

        $endpoint = rest_url('pinaka/v1/orderout-webhook');

        $response = wp_remote_post(
            'https://api.orderout.co/api/webhooks/push_order',
            [
                'method'  => 'POST',
                'timeout' => 30,
                'headers' => [
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                    'api-key'      => $api_key
                ],
                'body' => wp_json_encode([
                    'endpoint' => $endpoint,
                    'method'   => 'POST',
                    "authorization_header" => [
                        "Authorization" => "Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJodHRwczpcL1wvbWVyY2hhbnRyZXRhaWwuYWxla3Rhc29sdXRpb25zLmNvbSIsImlhdCI6MTc4NDkxODE2MSwibmJmIjoxNzg0OTE4MTYxLCJleHAiOjE3ODc1MTAxNjEsImRhdGEiOnsidXNlciI6eyJpZCI6MTA4fX19.PVyt8J1ytAY5UF94AQi6Q6-C9mVte4IoutkZ-QUAntY"
                    ]
                ])
            ]
        );

        if (is_wp_error($response)) {

            return new WP_REST_Response([
                'success' => false,
                'message' => $response->get_error_message()
            ],400);

        }

        $status = wp_remote_retrieve_response_code($response);

        $body = wp_remote_retrieve_body($response);

        error_log("OrderOut Status : ".$status);
        error_log("OrderOut Response : ".$body);

        $result = json_decode($body,true);

        update_option(
            'orderout_webhook_response',
            $body
        );

        update_option(
            'orderout_webhook_connected_at',
            current_time('mysql')
        );

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Webhook registered successfully.',
            'data'    => $result
        ]);
    }

    public function render_list_menu()
    {
        $restaurant_id = '5189587907510272';
        $api_key = 's11pfICCvVLnNsQujYu60TuAo6OLqyhF';
        update_option( 'orderout_restaurant_id', $restaurant_id );
        update_option( 'orderout_api_key', $api_key );
        if ( empty( $restaurant_id ) ) {
            return new WP_Error( 'invalid_restaurant', 'Restaurant ID is required.' );
        }
        
        $url = sprintf(
            'https://api.orderout.co/api/pos/restaurant/%s/menu',
            rawurlencode( $restaurant_id )
        );
    
        $response = wp_remote_get(
            $url,
            [
                'headers' => [
                    'api-key'      => $api_key,
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
                'timeout' => 60,
            ]
        );
    
        if ( is_wp_error( $response ) ) {
            return $response;
        }
    
        $status_code = wp_remote_retrieve_response_code( $response );
        $body        = wp_remote_retrieve_body( $response );
    
        if ( $status_code !== 200 ) {
            return new WP_Error(
                'orderout_error',
                $body,
                [ 'status' => $status_code ]
            );
        }
    
        $response = json_decode( $body, true );
        ?>
        
        <div class="wrap">
            <h1 class="wp-heading-inline">Restaurant Menus</h1>
            <?php
            $create_url = admin_url( 'admin.php?page=pinakaonlineorders-menus-add-edit' );
            ?>
        
            <a href="<?php echo esc_url( $create_url ); ?>" class="page-title-action">
                Create New Menu
            </a>
            <table class="widefat fixed striped">
                <thead>
                    <tr>
                        <th width="20%">Menu Name</th>
                        <th>Description</th>
                        <th width="18%">Created At</th>
                        <th width="10%">Published</th>
                        <th width="10%">Archived</th>
                        <th width="10%">Action</th>
                    </tr>
                </thead>
        
                <tbody>
        
                <?php if ( ! empty( $response ) ) : ?>
        
                    <?php foreach ( $response as $menu ) : ?>
        
                        <tr>
                            <td>
                                <strong><?php echo esc_html( $menu['name'] ); ?></strong>
                            </td>
        
                            <td>
                                <?php echo esc_html( $menu['description'] ); ?>
                            </td>
        
                            <td>
                                <?php echo esc_html( date( 'd M Y H:i', strtotime( $menu['api_created_at'] ) ) ); ?>
                            </td>
        
                            <td>
                                <?php echo ! empty( $menu['published'] ) ? '✅ Yes' : '❌ No'; ?>
                            </td>
        
                            <td>
                                <?php echo ! empty( $menu['archived'] ) ? '✅ Yes' : '❌ No'; ?>
                            </td>
        
                            <td>
        
                                <?php
                                $edit_url = admin_url(
                                    'admin.php?page=pinakaonlineorders-menus-add-edit'
                                    . '&restaurant_id=' . urlencode( $restaurant_id )
                                    . '&menu_id=' . urlencode( $menu['id'] )
                                );
                                ?>
        
                                <a href="<?php echo esc_url( $edit_url ); ?>"
                                   class="button button-primary">
                                    Edit
                                </a>
        
                            </td>
                        </tr>
        
                    <?php endforeach; ?>
        
                <?php else : ?>
        
                    <tr>
                        <td colspan="6">
                            No menus found.
                        </td>
                    </tr>
        
                <?php endif; ?>
        
                </tbody>
            </table>
        </div>
        <?php
    }

    public function render_products_by_category() {
        $category_checked = false;

        $menu_id       =  @($_GET['menu_id']) ? sanitize_text_field( $_GET['menu_id'] ) : NULL;
        $restaurant_id = '5189587907510272';
        $response="";
        if ( isset( $_POST['pinaka_update_products'] ) ) {
            
            check_admin_referer( 'pinaka_update_products' );
           
            if(!empty($_POST['products']))
            {
                
                $menu_name = sanitize_text_field( $_POST['menu_name'] ?? '' );
                $menu_description = sanitize_textarea_field( $_POST['menu_description'] ?? '' );
                $menu_id_from = sanitize_text_field( $_POST['menu_id_from'] ?? '' );
                
                $menu = $this->build_orderout_menu($_POST['products'],$menu_name,$menu_description);
 
                $response = $this->send_to_orderout(
                    $restaurant_id,
                    $menu_id_from,
                    $menu
                );
                
            }
        }
        
        $api_key       = get_option( 'orderout_api_key' );
        $selected_items = [];
        if ( $response ) {
            echo "<h3>Menu Updated Successfully</h3>";
        }
        if($menu_id!='')
        {
            $endpoint = "https://api.orderout.co/api/pos/restaurant/{$restaurant_id}/menu/{$menu_id}";
            
            $response = wp_remote_get(
                $endpoint,
                [
                    'timeout' => 60,
                    'headers' => [
                        'accept'  => 'application/json',
                        'api-key' => $api_key,
                    ],
                ]
            );
            
            if ( is_wp_error( $response ) ) {
                wp_die( $response->get_error_message() );
            }
            
            $status_code = wp_remote_retrieve_response_code( $response );
            $body        = wp_remote_retrieve_body( $response );
    
            $menu = json_decode( $body, true );
     
            foreach ( $menu['items'] as $item ) {
                $selected_items[] = (string) $item['external_data'];
            }
        }

        $category_products = [];

        $products = get_posts([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
        ]);
        
        foreach ( $products as $product ) {
        
            $product_categories = wp_get_post_terms(
                $product->ID,
                'product_cat',
                [
                    'fields' => 'all',
                ]
            );
        
            foreach ( $product_categories as $category ) {
        
                // Skip unwanted categories
                if ( in_array( $category->name, [ 'Uncategorized', 'Default' ], true ) ) {
                    continue;
                }
        
                // Create category if it doesn't exist
                if ( ! isset( $category_products[ $category->term_id ] ) ) {
        
                    $category_products[ $category->term_id ] = [
                        'category' => $category,
                        'products' => [],
                    ];
                }
        
                $category_products[ $category->term_id ]['products'][] = $product;
            }
        }
        
        // Sort categories by name
        uasort( $category_products, function( $a, $b ) {
            return strcmp( $a['category']->name, $b['category']->name );
        });
        
        ?>
        <div class="wrap">
            <form method="post" id="orderout-menu-form">
                <div class="orderout-toolbar">
    
                    <div class="toolbar-fields">
                
                        <div class="toolbar-field">
                            <label for="menu_name"><strong>Menu Name</strong></label>
                            <input
                            type="text"
                            id="menu_name"
                            name="menu_name"
                            class="regular-text"
                            required
                            value="<?php echo esc_attr( $menu['name'] ?? '' ); ?>"
                            placeholder="Enter menu name" autocomplete="off">
                        </div>
                
                        <div class="toolbar-field toolbar-description">
                            <label for="menu_description"><strong>Menu Description</strong></label>
                            <textarea
                            id="menu_description"
                            name="menu_description"
                            rows="2"
                            autocomplete="off"
                            required
                            placeholder="Enter menu description"><?php echo esc_textarea( $menu['description'] ?? '' ); ?></textarea>
                        </div>
                        <input type="hidden" name="menu_id_from" value="<?php echo $menu_id; ?>">
                
                    </div>
                
                    <div class="toolbar-actions">
                
                        <input
                            type="submit"
                            class="button button-primary button-large"
                            name="pinaka_update_products"
                            value="<?php echo empty( $menu_id ) ? 'Create Menu' : 'Update Menu'; ?>">
                
                    </div>
                
                </div>
        
                <?php wp_nonce_field( 'pinaka_update_products' ); ?>
        
                <div class="orderout-category-grid">

                    <?php foreach ( $category_products as $data ) :
                    
                        $category = $data['category'];
                        $products = $data['products'];
                    
                        $category_name = $category->name;
                    
                        if ( $category->parent ) {
                    
                            $parent = get_term( $category->parent, 'product_cat' );
                    
                            if ( $parent && ! is_wp_error( $parent ) ) {
                                $category_name = $parent->name . ' → ' . $category->name;
                            }
                        }
                        
                    ?>
        
                        <div class="category-card">
        
                            <div class="category-header">
                        
                                <input
                                    type="checkbox"
                                    class="category-checkbox" <?php checked( $category_checked ); ?>>
                        
                                <h3><?php echo esc_html( $category_name ); ?></h3>
                        
                            </div>
                        
                            <div class="product-list">
                                
                                <?php foreach ( $products as $product ) :

                                        $wc_product = wc_get_product( $product->ID );
                                    
                                        if ( ! $wc_product ) {
                                            continue;
                                        }
                                    
                                        // Show variations instead of parent product
                                        if ( $wc_product->is_type( 'variable' ) ) :
                                    
                                            foreach ( $wc_product->get_children() as $variation_id ) :
                                    
                                                $variation = wc_get_product( $variation_id );
                                    
                                                if ( ! $variation ) {
                                                    continue;
                                                }
                                    ?>
                                    
                                                <label class="menu-item-row">
                                    
                                                    <div class="item-left">
                                    
                                                        <input
                                                            type="checkbox"
                                                            class="product-checkbox"
                                                            name="products[]"
                                                            value="<?php echo esc_attr( $variation_id ); ?>"
                                                            <?php checked( in_array( (string) $variation_id, $selected_items, true ) ); ?>>
                                    
                                                        <span class="item-name">
                                                            <?php echo esc_html( $variation->get_name() ); ?>
                                                        </span>
                                    
                                                    </div>
                                    
                                                </label>
                                    
                                    <?php
                                            endforeach;
                                    
                                        else :
                                    ?>
                                    
                                            <label class="menu-item-row">
                                    
                                                <div class="item-left">
                                    
                                                    <input
                                                        type="checkbox"
                                                        class="product-checkbox"
                                                        name="products[]"
                                                        value="<?php echo esc_attr( $product->ID ); ?>"
                                                        <?php checked( in_array( (string) $product->ID, $selected_items, true ) ); ?>>
                                    
                                                    <span class="item-name">
                                                        <?php echo esc_html( $wc_product->get_name() ); ?>
                                                    </span>
                                    
                                                </div>
                                    
                                            </label>
                                    
                                    <?php
                                        endif;
                                    
                                    endforeach;
                                    ?>
                        
                            </div>
                        
                        </div>
        
                    <?php endforeach; ?>
        
                </div>
        
            </form>
        
        </div>
        <?php
    }
    

    public function build_orderout_menu($products,$menu_name,$menu_description) {
        $menu = [
            'menus'      => [],
            'categories' => [],
            'items'      => [],
            'modifier_groups'  => [],
        ];
        $menu['name'] = $menu_name;

        $menu['description'] = $menu_description;
        /**
         * Categories
         */
        $categories = get_terms(
            [
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
                // 'include'    => array_map('intval', $categories),
            ]
        );
    
        $category_map = [];
    
        $product_ids = array_map('intval', $products);
        foreach ( $product_ids as $product_id ) {
    
            $product = wc_get_product( $product_id );
    
            if ( ! $product ) {
                continue;
            }
            $category_product_id = $product->is_type( 'variation' )
            ? $product->get_parent_id()
            : $product->get_id();

            $image_url = '';

            if ( $product->get_image_id() ) {
                $image_url = wp_get_attachment_image_url(
                    $product->get_image_id(),
                    'full'
                );
            }
            $tax_class = $product->get_tax_class();
            $tax_rates = WC_Tax::get_rates($tax_class);
            
            $total_tax_rate = 0;
            
            foreach ($tax_rates as $tax_rate_data) {
                $total_tax_rate += (float) $tax_rate_data['rate'];
            }
            $menu['items'][] = [
    
                'id' => (string) $product->get_id(),

                'title' => [
                    'translations' => [
                        'en_us' => $product->get_name(),
                    ],
                ],
    
                'description' => [
                    'translations' => [
                        'en_us' => wp_strip_all_tags(
                            $product->get_description()
                        ),
                    ],
                ],
                'image_url' => $image_url,

                'quantity_info' => new stdClass(),
    
                'external_data' => (string)$product->get_id(),
    
                'price_info' => [
                    'price' => (int) (
                        floatval( $product->get_price() ) * 100
                    ),
                ],
                'tax_info' => [
                    'tax_rate' => $total_tax_rate,
                    'vat_rate_percentage' => 0,
                ],
            ];
    
            $product_categories = wp_get_post_terms(
                $category_product_id,
                'product_cat',
                [
                    'fields' => 'all',
                ]
            );

            foreach ( $product_categories as $product_category ) {

                if ( ! isset( $category_map[ $product_category->term_id ] ) ) {
            
                    $category_map[ $product_category->term_id ] = [
                        'id' => (string) $product_category->term_id,
            
                        'title' => [
                            'translations' => [
                                'en_us' => $product_category->name,
                            ],
                        ],
            
                        'entities' => [],
                    ];
                }
            
                $category_map[ $product_category->term_id ]['entities'][] = [
                    'type' => 'ITEM',
                    'id'   => (string) $product->get_id(),
                ];
            }
                
        }

        /**
         * Categories
         */
        $menu['categories'] = array_values(
            $category_map
        );
    
        /**
         * Menu
         */

        $menu['menus'][] = [
    
            'id' => 'main-menu',

            'title' => [
                'translations' => [
                    'en_us' => $menu_name,
                ],
            ],
        
            'service_availability' => [
    
                [
                    'day_of_week' => 'monday',
                    'time_periods' => [
                        [
                            'start_time' => '00:00',
                            'end_time'   => '23:59',
                        ],
                    ],
                ],
                [
                    'day_of_week' => 'tuesday',
                    'time_periods' => [
                        [
                            'start_time' => '00:00',
                            'end_time'   => '23:59',
                        ],
                    ],
                ],
                [
                    'day_of_week' => 'wednesday',
                    'time_periods' => [
                        [
                            'start_time' => '00:00',
                            'end_time'   => '23:59',
                        ],
                    ],
                ],
                [
                    'day_of_week' => 'thursday',
                    'time_periods' => [
                        [
                            'start_time' => '00:00',
                            'end_time'   => '23:59',
                        ],
                    ],
                ],
                [
                    'day_of_week' => 'friday',
                    'time_periods' => [
                        [
                            'start_time' => '00:00',
                            'end_time'   => '23:59',
                        ],
                    ],
                ],
                [
                    'day_of_week' => 'saturday',
                    'time_periods' => [
                        [
                            'start_time' => '00:00',
                            'end_time'   => '23:59',
                        ],
                    ],
                ],
                [
                    'day_of_week' => 'sunday',
                    'time_periods' => [
                        [
                            'start_time' => '00:00',
                            'end_time'   => '23:59',
                        ],
                    ],
                ],
            ],
    
            'category_ids' => array_values(
                array_map(
                    function ( $category ) {
                        return (string) $category->term_id;
                    },
                    $categories
                )
            ),
        ];

        return $menu;
    }

    public function send_to_orderout( $restaurant_id, $menu_id_from, $menu) {
        
        $api_key = 's11pfICCvVLnNsQujYu60TuAo6OLqyhF';
        if($menu_id_from!='')
        {
            $endpoint = "https://api.orderout.co/api/pos/restaurant/{$restaurant_id}/menu/{$menu_id_from}";
    
            $response = wp_remote_request(
                $endpoint,
                [
                    'method'  => 'PUT',
                    'timeout' => 60,
    
                    'headers' => [
                        'accept'       => 'application/json',
                        'api-key'      => $api_key,
                        'content-type' => 'application/json',
                    ],
    
                    'body' => wp_json_encode( $menu ),
                ]
            );
        }
        else
        {

            $endpoint =
                "https://api.orderout.co/api/pos/restaurant/{$restaurant_id}/menu";
            
            $response = wp_remote_post(
                $endpoint,
                [
                    'timeout' => 60,
        
                    'headers' => [
        
                        'accept'       => 'application/json',
        
                        'api-key'      => $api_key,
        
                        'content-type' => 'application/json',
                    ],
        
                    'body' => wp_json_encode(
                        $menu
                    ),
                ]
            );
        }
        if ( is_wp_error( $response ) ) {
    
            return [
                'success' => false,
                'message' => $response->get_error_message(),
            ];
        }
    
        $body =
            json_decode(
                wp_remote_retrieve_body(
                    $response
                ),
                true
            );

        if (
            isset( $body['menu']['items'] ) &&
            is_array( $body['menu']['items'] )
        ) {
    
            foreach ( $body['menu']['items'] as $item ) {
    
                if (
                    empty( $item['external_data'] ) ||
                    empty( $item['id'] )
                ) {
                    continue;
                }
                $item_id = sanitize_text_field( $item['external_data'] );
                $orderout_item_id = sanitize_text_field( $item['id'] );
                update_post_meta(
                    $item_id,
                    '_orderout_item_id',
                    $orderout_item_id
                );
                
            }
        
        }
        
        $status_code = wp_remote_retrieve_response_code( $response );
        return [
            'response'    => $status_code
        ];
    }

    
}