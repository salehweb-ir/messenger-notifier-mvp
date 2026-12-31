<?php
/**
 * Connection tests of the messengers.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Test the connection of a messenger by sending a test message.
 *
 * @param string $messenger_key Messenger key
 * @param string $bot_token     Bot token
 * @param string $chat_id       Chat ID
 * @return array 'success' (bool) and 'message' (string)
 */
function mni_run_connection_test($messenger_key, $bot_token = '', $chat_id = '') {
    $messengers = mni_get_messengers();

    if (!isset($messengers[$messenger_key])) {
        return array('success' => false, 'message' => __('پیام‌رسان نامعتبر است.', 'messengernotifier'));
    }
    if (empty($bot_token) || empty($chat_id)) {
        return array('success' => false, 'message' => __('توکن ربات یا شناسه چت تنظیم نشده است.', 'messengernotifier'));
    }

    $messenger = $messengers[$messenger_key];

    // Only active messengers are loaded at startup, so load the file if needed.
    if (!function_exists($messenger['function']) && file_exists($messenger['file'])) {
        require_once $messenger['file'];
    }
    if (!function_exists($messenger['function'])) {
        return array('success' => false, 'message' => __('تابع ارسال یافت نشد.', 'messengernotifier'));
    }

    $test_message = "✅ Test message from Messenger Notifier\n\n#test";
    $sent = call_user_func($messenger['function'], $test_message, $bot_token, $chat_id) !== false;

    return array(
        'success' => $sent,
        'message' => sprintf(
            /* translators: %s: messenger name */
            $sent ? __('✅ اتصال به %s برقرار شد.', 'messengernotifier')
                  /* translators: %s: messenger name */
                  : __('❌ خطا در اتصال به %s. تنظیمات را بررسی کنید.', 'messengernotifier'),
            $messenger['label']
        ),
    );
}

/**
 * Test every messenger that has both a bot token and a chat ID.
 *
 * @param array $temp_settings Unsaved form values, e.g.
 *                             array('bale' => array('enabled' => 1, 'bot_token' => '', 'chat_id' => ''))
 *                             If empty, the saved settings are used.
 * @return array Messenger key => 'label' and 'result'
 */
function mni_run_all_connection_tests($temp_settings = array()) {
    $results        = array();
    $all_messengers = mni_get_messengers();

    // Fall back to the saved settings if the form sent nothing.
    $use_temp = !empty($temp_settings);

    foreach ($all_messengers as $key => $config) {
        if ($use_temp) {
            if (isset($temp_settings[$key])) {
                $data = $temp_settings[$key];
                $enabled = isset($data['enabled']) ? $data['enabled'] : 0;
                $token   = isset($data['bot_token']) ? trim($data['bot_token']) : '';
                $chat    = isset($data['chat_id']) ? trim($data['chat_id']) : '';
            } else {
                continue;
            }
        } else {
            $enabled = mni_get_setting("messengers.{$key}.enabled", 0);
            $token   = mni_get_setting("messengers.{$key}.bot_token", '');
            $chat    = mni_get_setting("messengers.{$key}.chat_id", '');
        }

        // Test only if both the token and the chat ID are filled.
        if (!empty($token) && !empty($chat)) {
            $results[$key] = array(
                'label'  => $config['label'] . ($enabled ? '' : ' (' . __('غیرفعال', 'messengernotifier') . ')'),
                'result' => mni_run_connection_test($key, $token, $chat),
            );
        }
    }

    if (empty($results)) {
        $results['none'] = array(
            'label'  => __('هیچ پیام‌رسانی', 'messengernotifier'),
            'result' => array(
                'success' => false,
                'message' => __('هیچ پیام‌رسانی با توکن و شناسه چت پر نشده است.', 'messengernotifier'),
            ),
        );
    }

    return $results;
}
