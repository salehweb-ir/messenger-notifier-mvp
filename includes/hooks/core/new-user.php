<?php
/**
 * feature: WooCommerce new order notification
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize the new WooCommerce order notification.
 *
 * @return void
 */
function mni_feature_woo_new_order_init() {
    add_action('woocommerce_new_order', 'mni_queue_order_notification', 10, 1);
    add_action('woocommerce_order_status_changed', 'mni_queue_order_notification', 10, 1);
    add_action('mni_send_order_notification', 'mni_handle_new_order', 10, 1);
}

/**
 * Schedule the notification, so order items are saved and checkout is not delayed.
 *
 * @param int $order_id Order ID
 * @return void
 */
function mni_queue_order_notification($order_id) {
    $order = wc_get_order($order_id);
    if (!$order || $order->has_status('checkout-draft') || $order->get_meta('_mni_notified')) {
        return;
    }

    // A status change of an old order is not a new order.
    $created = $order->get_date_created();
    if ($created && $created->getTimestamp() < time() - DAY_IN_SECONDS) {
        return;
    }

    $args = array((int) $order_id);
    if (!wp_next_scheduled('mni_send_order_notification', $args)) {
        wp_schedule_single_event(time() + 30, 'mni_send_order_notification', $args);
    }
}

/**
 * Build and send the new order notification.
 *
 * @param int $order_id Order ID
 * @return void
 */
function mni_handle_new_order($order_id) {
    $feature_key = 'woo_new_order';
    $order       = function_exists('wc_get_order') ? wc_get_order($order_id) : false;

    if (!$order || $order->get_meta('_mni_notified') || !mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    $data = mni_woo_get_order_details($order_id);
    if (empty($data)) {
        return;
    }

    // The message is plain text, so all tags are removed.
    $data = array_map('wp_strip_all_tags', $data);

    // Add-ons can add placeholders and use them in their own template.
    $data = apply_filters('mni_woo_order_data', $data, $order);

    $template = __("🛒 سفارش جدید\n\n🔢 شماره: {{order_id}}\n👤 مشتری: {{customer}}\n💰 مبلغ: {{total}}\n📌 وضعیت: {{status}}", 'mni-free');
    $template = apply_filters('mni_message_template', $template, $feature_key);

    $message = mni_build_message($template, $data, $feature_key);

    $links = array(
        array('label' => __('🔗 مشاهده سفارش', 'mni-free'), 'url' => $order->get_edit_order_url()),
    );
    $links = apply_filters('mni_woo_order_links', $links, $order);

    $result = mni_send_notification($feature_key, $message, $links);

    if (in_array(true, $result, true)) {
        $order->update_meta_data('_mni_notified', 1);
        $order->save();
    }
}
