<?php
/**
 * مدیریت تست اتصال به پیام‌رسان‌ها
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * اجرای تست اتصال برای یک پیام‌رسان خاص
 *
 * @param string $messenger_key
 * @param string $bot_token
 * @param string $chat_id
 * @return array
 */
function mni_run_connection_test($messenger_key, $bot_token = '', $chat_id = '') {
    $messengers = mni_get_messengers();

    if (!isset($messengers[$messenger_key])) {
        return array(
            'success' => false,
            'message' => __('پیام‌رسان نامعتبر است.', 'mni-free'),
        );
    }

    $messenger_config = $messengers[$messenger_key];

    // اگر توکن/شناسه داده نشد، از تنظیمات ذخیره‌شده بخوان
    if (empty($bot_token)) {
        $bot_token = mni_get_setting("messengers.{$messenger_key}.bot_token", '');
    }
    if (empty($chat_id)) {
        $chat_id = mni_get_setting("messengers.{$messenger_key}.chat_id", '');
    }

    if (empty($bot_token)) {
        return array(
            'success' => false,
            'message' => __('توکن ربات تنظیم نشده است.', 'mni-free'),
        );
    }
    if (empty($chat_id)) {
        return array(
            'success' => false,
            'message' => __('شناسه چت تنظیم نشده است.', 'mni-free'),
        );
    }

    // بارگذاری فایل پیام‌رسان در صورت نیاز
    if (!function_exists($messenger_config['function'])) {
        if (file_exists($messenger_config['file'])) {
            require_once $messenger_config['file'];
        } else {
            return array(
                'success' => false,
                'message' => __('فایل پیام‌رسان یافت نشد.', 'mni-free'),
            );
        }
    }

    $test_function = 'mni_test_connection_' . $messenger_key;
    if (function_exists($test_function)) {
        return call_user_func($test_function, $bot_token, $chat_id);
    }

    return array(
        'success' => false,
        'message' => __('تابع تست یافت نشد.', 'mni-free'),
    );
}

/**
 * اجرای تست اتصال برای پیام‌رسان‌های مشخص‌شده
 *
 * @param array $temp_settings آرایه‌ای از تنظیمات موقت فرمت:
 *     array(
 *         'bale' => array('enabled' => 1, 'bot_token' => 'xxx', 'chat_id' => 'yyy'),
 *         'eitaa' => ...
 *     )
 * @return array
 */
function mni_run_all_connection_tests($temp_settings = array()) {
    $results        = array();
    $all_messengers = mni_get_messengers();

    // اگر تنظیمات موقت داده نشده، از دیتابیس بخوان (برای سازگاری)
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

        // فقط اگر توکن و شناسه چت وارد شده باشد تست کن
        if (!empty($token) && !empty($chat)) {
            $results[$key] = array(
                'label'  => $config['label'] . ($enabled ? '' : ' (غیرفعال)'),
                'result' => mni_run_connection_test($key, $token, $chat),
            );
        }
    }

    if (empty($results)) {
        $results['none'] = array(
            'label'  => __('هیچ پیام‌رسانی', 'mni-free'),
            'result' => array(
                'success' => false,
                'message' => __('هیچ پیام‌رسانی با توکن و شناسه چت پر نشده است.', 'mni-free'),
            ),
        );
    }

    return $results;
}