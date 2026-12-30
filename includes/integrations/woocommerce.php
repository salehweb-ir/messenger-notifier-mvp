<?php
/**
 * WooCommerce data shared by the WooCommerce notification hooks.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get the order details as template placeholders.
 * Used by the order hooks (currently: new order).
 * Contact details are not included.
 *
 * @param int $order_id Order ID
 * @return array Placeholder => value, or an empty array if the order is not found
 */
function mni_woo_get_order_details($order_id) {
    if (!function_exists('wc_get_order')) {
        return array();
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        return array();
    }

    $customer = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
    if ($customer === '') {
        $customer = __('نامشخص', 'mni-free');
    }

    $items = array();
    foreach ($order->get_items() as $item) {
        $items[] = $item->get_name() . ' × ' . $item->get_quantity();
    }

    // Use the currency of the order, not the current store currency.
    $total = wc_price($order->get_total(), array('currency' => $order->get_currency()));

    return array(
        '{{order_id}}'       => '#' . $order->get_order_number(),
        '{{customer}}'       => $customer,
        '{{total}}'          => html_entity_decode(wp_strip_all_tags($total), ENT_QUOTES, 'UTF-8'),
        '{{status}}'         => wc_get_order_status_name($order->get_status()),
        '{{items}}'          => implode('، ', $items),
        '{{items_count}}'    => count($items),
        '{{payment_method}}' => $order->get_payment_method_title(),
    );
}
// is it compatible with pro? can pro add more data ro it?