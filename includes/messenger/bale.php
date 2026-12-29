<?php
/**
 * Communication with the Bale messenger API.
 *
 * @package MniFree
 * @see     https://docs.bale.ai
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Send a text message to Bale.
 *
 * @param string $text      Plain message text
 * @param string $bot_token Bot token, read from the settings if empty
 * @param string $chat_id   Chat ID, read from the settings if empty
 * @param array  $links     Optional links: array(array('label' => '', 'url' => ''))
 * @return array|false      API response, or false on failure
 */
function mni_send_message_bale($text, $bot_token = '', $chat_id = '', $links = array()) {
    if (empty($bot_token)) {
        $bot_token = mni_get_setting('messengers.bale.bot_token', '');
    }
    if (empty($chat_id)) {
        $chat_id = mni_get_setting('messengers.bale.chat_id', '');
    }

    if (empty($bot_token)) {
        mni_log_error('bale', 'Bot token is not set.');
        return false;
    }
    if (empty($chat_id)) {
        mni_log_error('bale', 'Chat ID is not set.');
        return false;
    }
    if (empty($text)) {
        mni_log_error('bale', 'Message text is empty.');
        return false;
    }

    $url = "https://tapi.bale.ai/bot{$bot_token}/sendMessage";

    $body = array(
        'chat_id' => $chat_id,
        'text'    => mni_prepare_text_bale($text, $links),
    );

    $response = wp_remote_post($url, array(
        'timeout' => 10,
        'body'    => $body,
        'headers' => array(
            'Content-Type' => 'application/x-www-form-urlencoded',
        ),
    ));

    if (is_wp_error($response)) {
        mni_log_error('bale', 'Connection error - ' . $response->get_error_message());
        return false;
    }

    $http_code = wp_remote_retrieve_response_code($response);
    $body_json = wp_remote_retrieve_body($response);
    $data      = json_decode($body_json, true);

    if ($http_code !== 200) {
        $detail = isset($data['description']) ? ' - ' . $data['description'] : '';
        mni_log_error('bale', 'HTTP error ' . $http_code . $detail);
        return false;
    }

    if (!isset($data['ok']) || $data['ok'] !== true) {
        $error_msg = isset($data['description']) ? $data['description'] : 'Unknown error';
        mni_log_error('bale', 'Message was not sent - ' . $error_msg);
        return false;
    }

    mni_log('Bale: message sent - Message ID: ' .
        (isset($data['result']['message_id']) ? $data['result']['message_id'] : 'N/A'));

    return $data;
}

/**
 * Make the text safe for Bale formatting and append the links.
 * The result is limited to 4096 characters; only the text is shortened,
 * so the links stay complete.
 *
 * @param string $text  Plain message text
 * @param array  $links Links: array(array('label' => '', 'url' => ''))
 * @return string
 */
function mni_prepare_text_bale($text, $links = array()) {
    // Decode first, so the replacements below also see decoded characters.
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

    // Stop user text from creating hidden links or collapsible blocks.
    $text = str_replace(array('](', '```'), array('] (', "'''"), $text);

    $lines = array();
    foreach ((array) $links as $link) {
        if (empty($link['label']) || empty($link['url'])) {
            continue;
        }
        $label = str_replace(array('[', ']'), '', $link['label']);
        $url   = str_replace(array('(', ')'), array('%28', '%29'), esc_url_raw($link['url']));

        if ($url !== '') {
            $lines[] = "[{$label}]({$url})";
        }
    }
    $links_block = $lines ? "\n\n" . implode("\n", $lines) : '';

    $max_length = 4096 - mb_strlen($links_block, 'UTF-8');
    if (mb_strlen($text, 'UTF-8') > $max_length) {
        $text = mb_substr($text, 0, max(0, $max_length - 1), 'UTF-8') . '…';
    }

    return $text . $links_block;
}