<?php
/**
 * یکپارچه‌سازی با WooCommerce (نسخه پایه - مشترک بین رایگان و پرو)
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get the basic order details as template placeholders.
 *
 * @param int $order_id Order ID
 * @return array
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
    if (empty($customer)) {
        $customer = $order->get_billing_email();
    }

    $items = array();
    foreach ($order->get_items() as $item) {
        $items[] = $item->get_name() . ' × ' . $item->get_quantity();
    }

    return array(
        '{{order_id}}'       => '#' . $order_id,
        '{{customer}}'       => $customer,
        '{{total}}'          => html_entity_decode(wp_strip_all_tags(wc_price($order->get_total())), ENT_QUOTES, 'UTF-8'),
        '{{status}}'         => wc_get_order_status_name($order->get_status()),
        '{{items}}'          => implode('، ', $items),
        '{{items_count}}'    => count($items),
        '{{payment_method}}' => $order->get_payment_method_title(),
    );
}