<?php
/**
 * مدیریت درخواست‌های AJAX
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

function mni_register_ajax_handlers() {
    add_action('wp_ajax_mni_test_connection', 'mni_ajax_test_connection');
    add_action('wp_ajax_mni_test_all_connections', 'mni_ajax_test_all_connections');
}
add_action('init', 'mni_register_ajax_handlers');

function mni_ajax_test_connection() {
    if (!check_ajax_referer('mni_test_connection_nonce', 'nonce', false)) {
        wp_send_json_error(array('message' => __('خطای امنیتی.', 'mni-free')));
    }
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('دسترسی ندارید.', 'mni-free')));
    }

    $messenger_key = isset($_POST['messenger']) ? sanitize_text_field($_POST['messenger']) : '';
    if (empty($messenger_key)) {
        wp_send_json_error(array('message' => __('پیام‌رسان مشخص نشده است.', 'mni-free')));
    }

    $result = mni_run_connection_test($messenger_key);
    if ($result['success']) {
        wp_send_json_success(array('message' => $result['message']));
    } else {
        wp_send_json_error(array('message' => $result['message']));
    }
}

function mni_ajax_test_all_connections() {
    if (!check_ajax_referer('mni_test_connection_nonce', 'nonce', false)) {
        wp_send_json_error(array('message' => __('خطای امنیتی.', 'mni-free')));
    }
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('دسترسی ندارید.', 'mni-free')));
    }

    // دریافت تنظیمات موقت از فرم
    $temp_settings = array();
    if (isset($_POST['messengers']) && is_array($_POST['messengers'])) {
        foreach ($_POST['messengers'] as $key => $data) {
            $temp_settings[$key] = array(
                'enabled'   => isset($data['enabled']) ? 1 : 0,
                'bot_token' => sanitize_text_field(isset($data['bot_token']) ? $data['bot_token'] : ''),
                'chat_id'   => sanitize_text_field(isset($data['chat_id']) ? $data['chat_id'] : ''),
            );
        }
    }

    $results = mni_run_all_connection_tests($temp_settings);
    wp_send_json_success(array('results' => $results));
}