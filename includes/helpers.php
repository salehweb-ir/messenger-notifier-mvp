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