<?php
/**
 * ارتباط با API پیام‌رسان ایتا
 *
 * @package MniFree
 * @see     https://eitaayar.ir
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ارسال پیام به پیام‌رسان ایتا
 *
 * @param string $text     متن پیام (پشتیبانی از HTML)
 * @param string $bot_token توکن ربات (اختیاری - از تنظیمات خونده می‌شه)
 * @param string $chat_id   شناسه چت (اختیاری - از تنظیمات خونده می‌شه)
 * @return array|false     آرایه پاسخ API یا false در صورت خطا
 */
function mni_send_message_eitaa($text, $bot_token = '', $chat_id = '') {
    // اگه توکن یا شناسه چت داده نشده، از تنظیمات بخون
    if (empty($bot_token)) {
        $bot_token = mni_get_setting('messengers.eitaa.bot_token', '');
    }
    if (empty($chat_id)) {
        $chat_id = mni_get_setting('messengers.eitaa.chat_id', '');
    }

    // بررسی وجود تنظیمات ضروری
    if (empty($bot_token)) {
        mni_log('ایتا: توکن ربات تنظیم نشده است.');
        return false;
    }
    if (empty($chat_id)) {
        mni_log('ایتا: شناسه چت تنظیم نشده است.');
        return false;
    }
    if (empty($text)) {
        mni_log('ایتا: متن پیام خالی است.');
        return false;
    }

    // ساخت URL درخواست
    $url = "https://eitaayar.ir/api/{$bot_token}/sendMessage";

    // بدنه درخواست
    $body = array(
        'chat_id'    => $chat_id,
        'text'       => $text,
        'parse_mode' => 'HTML',
    );

    // ارسال درخواست
    $response = wp_remote_post($url, array(
        'timeout' => 30,
        'body'    => $body,
        'headers' => array(
            'Content-Type' => 'application/x-www-form-urlencoded',
        ),
    ));

    // بررسی خطای اتصال
    if (is_wp_error($response)) {
        mni_log('ایتا: خطا در اتصال - ' . $response->get_error_message());
        return false;
    }

    // دریافت کد وضعیت HTTP
    $http_code = wp_remote_retrieve_response_code($response);
    $body_json = wp_remote_retrieve_body($response);
    $data      = json_decode($body_json, true);

    // بررسی پاسخ
    if ($http_code !== 200) {
        mni_log('ایتا: خطای HTTP ' . $http_code . ' - ' . $body_json);
        return false;
    }

    if (!isset($data['ok']) || $data['ok'] !== true) {
        $error_msg = isset($data['description']) ? $data['description'] : 'خطای ناشناخته';
        mni_log('ایتا: خطا در ارسال پیام - ' . $error_msg);
        return false;
    }

    // لاگ موفقیت
    mni_log('ایتا: پیام با موفقیت ارسال شد - Message ID: ' . 
        (isset($data['result']['message_id']) ? $data['result']['message_id'] : 'N/A'));

    return $data;
}

/**
 * تست اتصال به ایتا
 *
 * @param string $bot_token توکن ربات
 * @param string $chat_id   شناسه چت
 * @return array            نتیجه تست با کلیدهای success و message
 */
function mni_test_connection_eitaa($bot_token = '', $chat_id = '') {
    if (empty($bot_token)) {
        $bot_token = mni_get_setting('messengers.eitaa.bot_token', '');
    }
    if (empty($chat_id)) {
        $chat_id = mni_get_setting('messengers.eitaa.chat_id', '');
    }

    if (empty($bot_token)) {
        return array(
            'success' => false,
            'message' => __('توکن ربات ایتا تنظیم نشده است.', 'mni-free'),
        );
    }
    if (empty($chat_id)) {
        return array(
            'success' => false,
            'message' => __('شناسه چت ایتا تنظیم نشده است.', 'mni-free'),
        );
    }

    // یک پیام تست ساده
    $test_message = sprintf(
        '✅ %s %s',
        get_bloginfo('name'),
        __('اتصال به ایتا با موفقیت برقرار شد!', 'mni-free')
    );

    $result = mni_send_message_eitaa($test_message, $bot_token, $chat_id);

    if ($result !== false) {
        return array(
            'success' => true,
            'message' => __('✅ اتصال به ایتا با موفقیت برقرار شد!', 'mni-free'),
        );
    }

    return array(
        'success' => false,
        'message' => __('❌ خطا در اتصال به ایتا. لطفاً تنظیمات را بررسی کنید.', 'mni-free'),
    );
}