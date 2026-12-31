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
 * Add-ons can add more data with the 'mni_woo_order_data' filter.
 *
 * @param int    $order_id    Order ID
 * @param string $feature_key Feature that requests the data
 * @return array Placeholder => value, or an empty array if the order is not found
 */
function mni_woo_get_order_details($order_id, $feature_key = 'woo_new_order') {
    if (!function_exists('wc_get_order')) {
        return array();
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        return array();
    }

    $customer = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
    if ($customer === '') {
        $customer = __('نامشخص', 'messengernotifier');
    }

    $items = array();
    foreach ($order->get_items() as $item) {
        $items[] = $item->get_name() . ' × ' . $item->get_quantity();
    }

    // Use the currency of the order, not the current store currency.
    $total = wc_price($order->get_total(), array('currency' => $order->get_currency()));

    $data = array(
        '{{order_id}}'       => '#' . $order->get_order_number(),
        '{{customer}}'       => $customer,
        '{{total}}'          => html_entity_decode(wp_strip_all_tags($total), ENT_QUOTES, 'UTF-8'),
        '{{status}}'         => wc_get_order_status_name($order->get_status()),
        '{{items}}'          => implode('، ', $items),
        '{{items_count}}'    => count($items),
        '{{payment_method}}' => $order->get_payment_method_title(),
    );

    // The message is plain text, so all tags are removed.
    $data = array_map('wp_strip_all_tags', $data);

    return apply_filters('mni_woo_order_data', $data, $order, $feature_key);
}

/**
 * Get the links of an order message.
 * Add-ons can add more links with the 'mni_woo_order_links' filter.
 *
 * @param int    $order_id    Order ID
 * @param string $feature_key Feature that requests the links
 * @return array Links for mni_send_notification()
 */
function mni_woo_get_order_links($order_id, $feature_key = 'woo_new_order') {
    $order = function_exists('wc_get_order') ? wc_get_order($order_id) : false;
    if (!$order) {
        return array();
    }

    $links = array(
        array('label' => __('🔗 مشاهده سفارش', 'messengernotifier'), 'url' => $order->get_edit_order_url()),
    );

    return apply_filters('mni_woo_order_links', $links, $order, $feature_key);
}
