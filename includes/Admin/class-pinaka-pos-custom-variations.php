<?php
if (!defined('ABSPATH')) {
    exit;
}
if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_REST_Product_Variations_Controller' ) ) {
    return;
}
class Custom_Variation_Controller extends WC_REST_Product_Variations_Controller {
    private $plugin_name;
    private $version;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;

        add_filter('woocommerce_rest_prepare_product_variation', [$this, 'add_custom_fields_to_variation'], 10, 3);
        add_filter('woocommerce_rest_prepare_product_variation_object', [$this, 'add_custom_fields_to_variation'], 10, 3);
    }

    public function add_custom_fields_to_variation( $response, $object, $request ) 
    {
        $route = $request->get_route();
        if ( ! preg_match( '#^/wc/v3/products/\d+/variations$#', $route ) ) {
            return $response;
        }
        $variation_attributes = wc_get_formatted_variation( $object, true, false, false );
        $parent_name = get_the_title( $object->get_parent_id() );
        $variation_name = strip_tags( $variation_attributes );

        $data = $response->get_data();

        $parent_name = get_the_title( $object->get_parent_id() );
        
        $attributes = [];
 
        foreach ( $object->get_attributes() as $attribute_name => $attribute_value ) {
        
            $term = get_term_by(
                'slug',
                $attribute_value,
                str_replace( 'attribute_', '', $attribute_name )
            );
        
            $attributes[] = $term ? $term->name : $attribute_value;
        }

        $data['name'] = preg_replace(
            '/\s+/',
            ' ',
            trim(
                $parent_name . ' ' . implode( ' ', $attributes )
            )
        );
        // $loyalty_type = get_option('pinaka_loyalty_mode', 'order');

        // if ($loyalty_type === 'item') {

        //     global $wpdb;

        //     $meta_id = $wpdb->get_var(
        //         $wpdb->prepare(
        //             "SELECT meta_id
        //             FROM {$wpdb->postmeta}
        //             WHERE post_id = %d
        //             AND meta_key = %s",
        //             $object->get_id(),
        //             '_product_loyalty_points'
        //         )
        //     );

        //     $product_loyalty_points = get_post_meta(
        //         $object->get_id(),
        //         '_product_loyalty_points',
        //         true
        //     );

        //     if (!isset($data['meta_data']) || !is_array($data['meta_data'])) {
        //         $data['meta_data'] = [];
        //     }

        //     $data['meta_data'][] = [
        //         'id'    => $meta_id ? (int) $meta_id : 0,
        //         'key'   => '_product_loyalty_points',
        //         'value' => $meta_id ? (int) $product_loyalty_points : 0,
        //     ];

        // } else {

        //     if (!isset($data['meta_data']) || !is_array($data['meta_data'])) {
        //         $data['meta_data'] = [];
        //     }

        //     $data['meta_data'][] = [
        //         'id'    => 0,
        //         'key'   => '_product_loyalty_points',
        //         'value' => 0,
        //     ];
        // }

        $response->set_data($data);

        return $response;
        $response->set_data( $data );
        
        return $response;
    }
}
