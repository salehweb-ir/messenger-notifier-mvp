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