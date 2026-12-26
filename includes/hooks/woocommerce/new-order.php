<?php
/**
 * feature: WooCommerce new order notification
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

function mni_feature_woo_new_order_init() {
    add_action('woocommerce_new_order', 'mni_queue_order_notification', 10, 1);
    add_action('woocommerce_order_status_changed', 'mni_queue_order_notification', 10, 1);
    add_action('mni_send_order_notification', 'mni_handle_new_order', 10, 1);
}

function mni_queue_order_notification($order_id) {
    $order = wc_get_order($order_id);
    if (!$order || $order->has_status('checkout-draft') || $order->get_meta('_mni_notified')) {
        return;
    }
    // تغییر وضعیت سفارش‌های قدیمی نباید به‌عنوان سفارش جدید ارسال شود
    $created = $order->get_date_created();
    if ($created && $created->getTimestamp() < time() - DAY_IN_SECONDS) {
        return;
    }
    $args = array((int) $order_id);
    if (!wp_next_scheduled('mni_send_order_notification', $args)) {
        wp_schedule_single_event(time() + 30, 'mni_send_order_notification', $args);
    }
}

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

    $message = mni_build_message(mni_get_default_template($feature_key), $data, $feature_key);
    $result  = mni_send_notification($feature_key, $message);

    if (in_array(true, $result, true)) {
        $order->update_meta_data('_mni_notified', 1);
        $order->save();
    }
}