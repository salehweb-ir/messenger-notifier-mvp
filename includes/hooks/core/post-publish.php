<?php
/**
 * New post publish notifica feature
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize new post publish notification
 */
 function mni_feature_post_publish_init() {
    add_action('transition_post_status', 'mni_handle_post_transition', 10, 3);
}

/**
 * Detect the first publish of a public post
 */
function mni_handle_post_transition($new_status, $old_status, $post) {
    if ($new_status !== 'publish' || $old_status === 'publish') {
        return;
    }
    $type = get_post_type_object($post->post_type);
    if (!$type || !$type->public) {
        return;
    }
    mni_send_post_notification($post);
}

/**
 * Send the post publish notification
 */
function mni_send_post_notification($post) {
    $feature_key = 'post_publish';

    if (!mni_get_setting("features.{$feature_key}.enabled", 0) || get_post_meta($post->ID, '_mni_notified', true)) {
        return;
    }

    $data = array(
        '{{title}}'     => $post->post_title,
        '{{author}}'    => get_the_author_meta('display_name', $post->post_author),
        '{{permalink}}' => get_permalink($post->ID),
    );

    $message = mni_build_message(mni_get_default_template($feature_key), $data, $feature_key);
    $message = mni_add_post_type_hashtag($message, $post->post_type);
    $result  = mni_send_notification($feature_key, $message);

    if (in_array(true, $result, true)) {
        update_post_meta($post->ID, '_mni_notified', 1);
    }
}