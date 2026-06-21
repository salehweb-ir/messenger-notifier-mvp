<?php
/**
 * Plugin helper functions
 *
 * @package MniFree
 */

// Prevent Direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Logging in debug mode
 *
 * @param mixed $message    Message or data to be logged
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
 * Check if a JSON string is valid
 *
 * @param string $string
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
 * Convert array to secure JSON string
 *
 * @param array $data
 * @return string
 */
function mni_json_encode($data) {
    return wp_json_encode($data, JSON_UNESCAPED_UNICODE);
}

/**
 * Convert JSON string to array
 *
 * @param string $json
 * @return array
 */
function mni_json_decode($json) {
    $data = json_decode($json, true);
    return is_array($data) ? $data : array();
}