<?php
/**
 * Plugin helper functions: debug logging and JSON utilities.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Write a message to the PHP error log.
 *
 * Does nothing unless WP_DEBUG is true.
 * Arrays and objects are converted to readable text.
 *
 * @param mixed $message Message or data to be logged
 * @return void
 */
function mni_log($message) {
    if (defined('WP_DEBUG') && WP_DEBUG === true) {
        if (is_array($message) || is_object($message)) {
            error_log('[MNI Free] ' . print_r($message, true));
        } else {
            error_log('[MNI Free] ' . $message);
        }
    }
}

/**
 * Check whether a value is a valid JSON string.
 *
 * @param mixed $string Value to check
 * @return bool
 */
function mni_is_json($string) {
    if (!is_string($string)) {
        return false;
    }
    json_decode($string);
    return (json_last_error() === JSON_ERROR_NONE);
}

/**
 * Encode data as JSON, keeping Unicode characters (e.g. Persian) readable.
 *
 * @param mixed $data Data to encode
 * @return string|false JSON string, or false on failure
 */
function mni_json_encode($data) {
    return wp_json_encode($data, JSON_UNESCAPED_UNICODE);
}

/**
 * Decode a JSON string into an array.
 *
 * @param string $json JSON string
 * @return array Decoded array, or an empty array if the result is not an array
 */
function mni_json_decode($json) {
    $data = json_decode($json, true);
    return is_array($data) ? $data : array();
}

/**
 * Save a sending error, so the site admin can review it.
 * Only the latest 20 errors are kept. Works without WP_DEBUG.
 *
 * @param string $messenger Messenger key, e.g. 'eitaa'
 * @param string $message   Error description (never pass the message text)
 * @return void
 */
function mni_log_error($messenger, $message) {
    // Request URLs contain the bot token, so hide it if a URL is quoted.
    $message = preg_replace('#(/api/|/bot)[^/\s]+#', '$1***', (string) $message);
    $message = mb_substr(sanitize_text_field($message), 0, 300, 'UTF-8');

    $errors = mni_get_error_log();
    array_unshift($errors, array(
        'time'      => time(),
        'messenger' => sanitize_key($messenger),
        'message'   => $message,
    ));

    // Not autoloaded: it is only needed on the log screen.
    update_option('mni_error_log', array_slice($errors, 0, 20), false);

    mni_log($messenger . ': ' . $message);
}

/**
 * Get the saved sending errors, newest first.
 *
 * @return array Items with 'time' (Unix timestamp), 'messenger' and 'message'
 */
function mni_get_error_log() {
    $errors = get_option('mni_error_log', array());
    return is_array($errors) ? $errors : array();
}

/**
 * Delete all saved sending errors.
 *
 * @return void
 */
function mni_clear_error_log() {
    delete_option('mni_error_log');
}

/**
 * Get the user's phone number: admin-selected meta key first, then known keys
 */
function mni_get_user_phone($user_id) {
    if (!$user_id) {
        return '';
    }

    $keys = array('phone_number', 'user_phone', 'user_mobile', 'mobile_number', 'billing_phone');

    $selected = mni_get_setting('phone_meta_key', '');
    if ($selected) {
        array_unshift($keys, $selected);
    }

    $keys = apply_filters('mni_phone_meta_keys', array_unique($keys));

    foreach ($keys as $key) {
        $phone = get_user_meta($user_id, $key, true);
        if (is_string($phone) && $phone !== '') {
            return $phone;
        }
    }

    return '';
}

/**
 * Return the email only if it is usable, otherwise an empty string
 */
function mni_get_display_email($email, $user_id = 0) {
    if (!is_email($email)) {
        return '';
    }

    list($local, $domain) = explode('@', strtolower($email), 2);

    // دامنه‌های ایمیل فرضی
    $fake_domains = array_map('strtolower', apply_filters('mni_placeholder_email_domains', array()));
    if (in_array($domain, $fake_domains, true)) {
        return '';
    }

    // ایمیلی که بخش اول آن همان موبایل کاربر است
    $phone = preg_replace('/\D/', '', mni_get_user_phone($user_id));
    if (strlen($phone) >= 10 && preg_match('/^\+?\d{10,15}$/', $local)
        && substr($local, -10) === substr($phone, -10)) {
        return '';
    }

    return $email;
}

/**
 * Find user meta keys that hold Iranian mobile numbers
 */
function mni_detect_phone_meta_keys() {
    global $wpdb;

    return $wpdb->get_results($wpdb->prepare(
        "SELECT meta_key, COUNT(DISTINCT user_id) AS users
         FROM {$wpdb->usermeta}
         WHERE meta_value REGEXP %s
         GROUP BY meta_key
         ORDER BY users DESC
         LIMIT 10",
        '^(\\+98|0098|98|0)?9[0-9]{9}$'
    ));
}