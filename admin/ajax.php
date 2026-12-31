<?php
/**
 * AJAX request handlers of the admin area.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_ajax_mni_test_all_connections', 'mni_ajax_test_all_connections');

/**
 * Test the connection of the messengers using the current form values.
 * Sends a JSON response and stops execution.
 *
 * @return void
 */
function mni_ajax_test_all_connections() {
    if (!check_ajax_referer('mni_test_connection_nonce', 'nonce', false)) {
        wp_send_json_error(array('message' => __('خطای امنیتی.', 'messengernotifier')));
    }
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('دسترسی ندارید.', 'messengernotifier')));
    }

    // Unsaved values sent by the form. Every field is sanitized below.
    $messengers = isset($_POST['messengers']) && is_array($_POST['messengers'])
        ? wp_unslash($_POST['messengers'])
        : array();

    $temp_settings = array();
    foreach ($messengers as $key => $data) {
        if (!is_array($data)) {
            continue;
        }
        $temp_settings[sanitize_key($key)] = array(
            'enabled'   => !empty($data['enabled']) ? 1 : 0,
            'bot_token' => sanitize_text_field(isset($data['bot_token']) ? $data['bot_token'] : ''),
            'chat_id'   => sanitize_text_field(isset($data['chat_id']) ? $data['chat_id'] : ''),
        );
    }

    $results = mni_run_all_connection_tests($temp_settings);
    wp_send_json_success(array('results' => $results));
}
