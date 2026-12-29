<?php
/**
 * Communication with the Eitaa messenger through the Eitaayar API.
 *
 * @package MniFree
 * @see     https://eitaayar.ir
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Send a text message to Eitaa.
 *
 * @param string $text      Plain message text
 * @param string $bot_token API token, read from the settings if empty
 * @param string $chat_id   Chat ID or channel username, read from the settings if empty
 * @param array  $links     Optional links: array(array('label' => '', 'url' => ''))
 * @return array|false      API response, or false on failure
 */
function mni_send_message_eitaa($text, $bot_token = '', $chat_id = '', $links = array()) {
    if (empty($bot_token)) {
        $bot_token = mni_get_setting('messengers.eitaa.bot_token', '');
    }
    if (empty($chat_id)) {
        $chat_id = mni_get_setting('messengers.eitaa.chat_id', '');
    }
    // Eitaayar expects a channel username without the leading @.
    $chat_id = ltrim(trim($chat_id), '@');

    if (empty($bot_token)) {
        mni_log_error('eitaa', 'API token is not set.');
        return false;
    }
    if (empty($chat_id)) {
        mni_log_error('eitaa', 'Chat ID is not set.');
        return false;
    }
    if (empty($text)) {
        mni_log_error('eitaa', 'Message text is empty.');
        return false;
    }

    $url = "https://eitaayar.ir/api/{$bot_token}/sendMessage";

    $body = array(
        'chat_id'    => $chat_id,
        'text'       => mni_prepare_text_eitaa($text, $links),
        'parse_mode' => 'HTML',
    );

    $response = wp_remote_post($url, array(
        'timeout' => 10,
        'body'    => $body,
        'headers' => array(
            'Content-Type' => 'application/x-www-form-urlencoded',
        ),
    ));

    if (is_wp_error($response)) {
        mni_log_error('eitaa', 'Connection error - ' . $response->get_error_message());
        return false;
    }

    $http_code = wp_remote_retrieve_response_code($response);
    $body_json = wp_remote_retrieve_body($response);
    $data      = json_decode($body_json, true);

    if ($http_code !== 200) {
        $detail = isset($data['description']) ? ' - ' . $data['description'] : '';
        mni_log_error('eitaa', 'HTTP error ' . $http_code . $detail);
        return false;
    }

    if (!isset($data['ok']) || $data['ok'] !== true) {
        $error_msg = isset($data['description']) ? $data['description'] : 'Unknown error';
        mni_log_error('eitaa', 'Message was not sent - ' . $error_msg);
        return false;
    }

    mni_log('Eitaa: message sent - Message ID: ' .
        (isset($data['result']['message_id']) ? $data['result']['message_id'] : 'N/A'));

    return $data;
}

/**
 * Escape the text for Eitaa HTML mode and append the links.
 *
 * @param string $text  Plain message text
 * @param array  $links Links: array(array('label' => '', 'url' => ''))
 * @return string
 */
function mni_prepare_text_eitaa($text, $links = array()) {
    // Decode first to avoid double encoding, then escape only &, < and >.
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8');

    $lines = array();
    foreach ((array) $links as $link) {
        if (empty($link['label']) || empty($link['url'])) {
            continue;
        }
        $url = esc_url_raw($link['url']);
        if ($url !== '') {
            $lines[] = sprintf(
                '<a href="%s">%s</a>',
                htmlspecialchars($url, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($link['label'], ENT_NOQUOTES, 'UTF-8')
            );
        }
    }

    return $lines ? $text . "\n\n" . implode("\n", $lines) : $text;
}