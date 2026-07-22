<?php
if (!defined('ABSPATH')) {
    exit;
}

class Pinaka_Invoices_Api_Controller {

    protected $namespace = 'pinaka-pos/v1';
    protected $rest_base = 'invoices';

    public function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes() {

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base,
            array(
                'methods'  => 'GET',
                'callback' => array($this, 'get_invoices'),
                'permission_callback' => '__return_true',
            )
        );

    }
public function get_invoices($request) {

    global $wpdb;

    $rows = $wpdb->get_results("
        SELECT 
            i.id,
            i.invoice_number,
            i.vendor_name,
            i.invoice_datetime,
            i.total,
            it.item_name,
            it.quantity,
            it.price
        FROM invoices i
        LEFT JOIN invoice_items it
        ON i.id = it.invoice_id
        ORDER BY i.id DESC
    ");

    $invoices = [];

    foreach ($rows as $row) {

        $id = $row->id;

        if (!isset($invoices[$id])) {

            $invoices[$id] = [
                'id' => $row->id,
                'invoiceNumber' => $row->invoice_number,
                'vendorName' => $row->vendor_name,
                'invoiceDate' => $row->invoice_datetime,
                'total' => $row->total,
                'items' => []
            ];
        }

        if (!empty($row->item_name)) {

            $invoices[$id]['items'][] = [
                'name' => $row->item_name,
                'qty' => $row->quantity,
                'price' => $row->price
            ];
        }
    }

    return rest_ensure_response([
        "status" => true,
        "data" => array_values($invoices)
    ]);
}


}