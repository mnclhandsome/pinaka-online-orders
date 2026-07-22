<?php
namespace PinakaPos\Admin\Settings\Onboard;
use WC_Tax;
use stdClass;
if (!defined('WPINC')) {
    die;
}

class OnboardPage 
{
    public function __construct()
    {
        $this->render_products_by_category();
    }
    public function build_orderout_menu($products) {
        $menu = [
            'menus'      => [],
            'categories' => [],
            'items'      => [],
            'modifier_groups'  => [],
            'modifiers'        => [],
        ];
    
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
    
        foreach ( $categories as $category ) {
    
            $category_map[ $category->term_id ] = [
                'id' => (string) $category->term_id,
    
                'title' => [
                    'translations' => [
                        'en_us' => $category->name,
                    ],
                ],
    
                'entities' => [],
            ];
        }
    
        /**
         * Products
         */
        $product_ids = wc_get_products([
            'include' => array_map('intval', $products),
            'return'  => 'ids',
            'limit'   => -1,
        ]);
        
        foreach ( $product_ids as $product_id ) {
    
            $product = wc_get_product( $product_id );
    
            if ( ! $product ) {
                continue;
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
                $product_id,
                'product_cat',
                [
                    'fields' => 'all',
                ]
            );

            foreach ( $product_categories as $product_category ) {

                // if ( isset( $category_map[ $product_category->term_id ] ) ) {

                    $category_map[ $product_category->term_id ]['entities'][] = [
                        'type' => 'ITEM',
                        'id'   => (string) $product->get_id(),
                    ];
                // }
            }
                
        }
                /**
         * Modifiers
         */
        $added_modifiers = [];

        foreach ( $product_ids as $product_id ) {

            $modifier_posts = get_posts( [
                'post_type'      => 'modifier',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'meta_query'     => [
                    [
                        'key'     => 'product_ids',
                        'value'   => 'i:' . (int) $product_id . ';',
                        'compare' => 'LIKE',
                    ],
                ],
            ] );

            if ( empty( $modifier_posts ) ) {
                continue;
            }

            $modifier_options = [];

            foreach ( $modifier_posts as $modifier_post ) {

                $modifier_id   = $modifier_post->ID;
                $modifier_type = get_post_meta( $modifier_id, 'modifier_type', true );
                $price         = (float) get_post_meta( $modifier_id, 'modifier_price', true );

                // Add modifier only once
                if ( ! isset( $added_modifiers[ $modifier_id ] ) ) {

                    $added_modifiers[ $modifier_id ] = true;

                    $menu['modifiers'][] = [
                        'id' => (string) $modifier_id,

                        'title' => [
                            'translations' => [
                                'en_us' => get_the_title( $modifier_id ),
                            ],
                        ],

                        'external_data' => (string) $modifier_id,

                        'price_info' => [
                            'price' => ( 'add-on' === $modifier_type )
                                ? (int) ( $price * 100 )
                                : 0,
                        ],
                    ];
                }

                // Add modifier to this product's group
                $modifier_options[] = [
                    'id'   => get_the_title( $modifier_id ),
                    'type' => 'ITEM',
                ];
            }

            // Create one group for this product
            $menu['modifier_groups'][] = [
                'id' => 'group-' . $product_id,

                'title' => [
                    'translations' => [
                        'en_us' => wc_get_product( $product_id )->get_name() . ' Modifiers',
                    ],
                ],

                'external_data' => (string) $product_id,

                'quantity_info' => [
                    'minimum_quantity' => 0,
                    'maximum_quantity' => count( $modifier_options ),
                ],

                'modifier_options' => $modifier_options,
            ];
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
                    'en_us' => 'Main Menu - ' . wp_date( 'Y-m-d H:i:s' ),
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
    public function send_to_orderout(
        $restaurant_id,
        $menu
    ) {
        $api_key = 's11pfICCvVLnNsQujYu60TuAo6OLqyhF';
    
        // $endpoint =
        //     "https://api.orderout.co/api/pos/restaurant/{$restaurant_id}/menu";
    
        // $response = wp_remote_post(
        //     $endpoint,
        //     [
        //         'timeout' => 60,
    
        //         'headers' => [
    
        //             'accept'       => 'application/json',
    
        //             'api-key'      => $api_key,
    
        //             'content-type' => 'application/json',
        //         ],
    
        //         'body' => wp_json_encode(
        //             $menu
        //         ),
        //     ]
        // );
        $menu_id = '6700041737732096';

        $endpoint = "https://api.orderout.co/api/pos/restaurant/{$restaurant_id}/menu/{$menu_id}";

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
        $modifiers_array = [];
        // echo '<pre>';
        // print_r($body['menu']['items']);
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
                if(isset($item['modifier_group_ids']['ids']))
                {
                    $modifiers = $item['modifier_group_ids']['ids'];
                    foreach ($modifiers as $key => $value) {
                        $modifiers_array[] = $item;
                    }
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
        
        if ( ! empty( $modifiers_array ) ) {

            foreach ( $modifiers_array as $modifier_group ) {
    
                if (
                    empty( $modifier_group['external_data'] ) ||
                    empty( $modifier_group['id'] )
                ) {
                    continue;
                }
                $modifier_id = sanitize_text_field( $item['external_data'] );
                $orderout_modifier_id = sanitize_text_field( $item['id'] );
                update_post_meta(
                    $modifier_id,
                    '_orderout_modifier_id',
                    $orderout_modifier_id
                );
                
            }
        }
        return [
            'response'    => $body,
            'modifiers_array' => $modifiers_array
        ];
    }
    public function render_products_by_category() {

        if ( isset( $_POST['pinaka_update_products'] ) ) {
            
            check_admin_referer( 'pinaka_update_products' );
            if(!empty($_POST['products']))
            {
                $restaurant_id = '5189587907510272';
                $menu = $this->build_orderout_menu($_POST['products']);
           
                $response = $this->send_to_orderout(
                    $restaurant_id,
                    $menu
                );
            }
            echo "<h3>Menu updated successfully</h3>";
        }

        $categories = get_terms( [
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
            'parent'     => 0,
        ] );
        ?>

        <div class="wrap">

            <h1>Products By Category</h1>

            <form method="post">

                <?php wp_nonce_field( 'pinaka_update_products' ); ?>
            
                <?php foreach ( $categories as $category ) : 
                    if(in_array($category->name,['Uncategorized','Default']))
                    {
                        continue;
                    }
                    
                    ?>

                    <div style="margin-bottom:30px;background:#fff;border:1px solid #ddd;padding:15px;">

                        <h2>
                            <label>
                                <input
                                type="checkbox"
                                class="category-checkbox">
                                <?php echo esc_html( $category->name ); ?>
                            </label>
                        </h2>

                        <?php

                        $products = get_posts( [
                            'post_type'      => 'product',
                            'posts_per_page' => -1,
                            'post_status'    => 'publish',
                            'tax_query'      => [
                                [
                                    'taxonomy' => 'product_cat',
                                    'field'    => 'term_id',
                                    'terms'    => $category->term_id,
                                ]
                            ]
                        ] );

                        if ( $products ) :
                        ?>

                            <table class="widefat striped">

                                <tbody>

                                <?php foreach ( $products as $product ) : ?>

                                    <tr>

                                        <td width="40">
                                            <input
                                                type="checkbox"
                                                class="product-checkbox"
                                                name="products[]"
                                                value="<?php echo esc_attr( $product->ID ); ?>">
                                        </td>

                                        <td>
                                            <strong><?php echo esc_html( $product->post_title ); ?></strong>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        <?php else : ?>

                            <p>No products found.</p>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

                <p>
                    <input
                        type="submit"
                        class="button button-primary"
                        name="pinaka_update_products"
                        value="Update Selected">
                </p>

            </form>

        </div>

        <script>

        // Category -> Products
        document.querySelectorAll('.category-checkbox').forEach(function (category) {

            category.addEventListener('change', function () {

                let container = this.closest('div');

                container.querySelectorAll('.product-checkbox').forEach(function (product) {
                    product.checked = category.checked;
                });

            });

        });

        // Product -> Category
        document.querySelectorAll('.product-checkbox').forEach(function (product) {

            product.addEventListener('change', function () {

                let container = this.closest('div');
                let category = container.querySelector('.category-checkbox');

                if (!category) {
                    return;
                }

                const anyChecked = container.querySelectorAll('.product-checkbox:checked').length > 0;

                category.checked = anyChecked;

            });

        });

        </script>

        <?php
    }
}
