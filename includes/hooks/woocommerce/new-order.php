<?php
/**
 * ویژگی: اعلان سفارش جدید ووکامرس
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

function mni_feature_woo_new_order_init() {
    add_action('woocommerce_new_order', 'mni_handle_new_order', 10, 2);
    mni_log("new order initialized");
}

function mni_handle_new_order($order_id, $order = null) {
    $feature_key = 'woo_new_order';
    
    // بررسی فعال بودن ویژگی
    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    // بررسی وجود ووکامرس
    if (!function_exists('wc_get_order')) {
        return;
    }

    // دریافت سفارش اگر داده نشده
    if (!$order || !is_object($order)) {
        $order = wc_get_order($order_id);
        if (!$order) {
            mni_log("Order not found: {$order_id}");
            return;
        }
    }

    // دریافت داده‌ها از integration
    $order_data = mni_woo_get_order_details($order_id);
    if (empty($order_data)) {
        mni_log("Order data is empty for order: {$order_id}");
        return;
    }
    
    // اضافه کردن داده‌های عمومی
    $general = array(
        '{{site_name}}' => get_bloginfo('name'),
        '{{date}}'      => current_time('Y/m/d'),
        '{{time}}'      => current_time('H:i:s'),
    );
    
    $data = array_merge($general, $order_data);
    
    // ساخت و ارسال پیام
    $template = mni_get_default_template($feature_key);
    $message  = mni_build_message($template, $data, $feature_key);
    
    mni_log("Sending notification for new order: {$order_id}");
    mni_log("Message: {$message}");
    
    $result = mni_send_notification($feature_key, $message);
    mni_log("Send result: " . print_r($result, true));
}