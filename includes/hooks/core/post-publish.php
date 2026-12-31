<?php
/**
 * Feature: notification for a newly published post.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize the new post publish notification.
 *
 * @return void
 */
function mni_feature_post_publish_init() {
    // Runs after terms and meta are saved, also for scheduled posts.
    add_action('wp_after_insert_post', 'mni_handle_post_publish', 10, 4);
}

/**
 * Detect the first publish of a public post.
 *
 * @param int          $post_id     Post ID
 * @param WP_Post      $post        Saved post
 * @param bool         $update      Whether an existing post was updated
 * @param WP_Post|null $post_before Post before the update, null for new posts
 * @return void
 */
function mni_handle_post_publish($post_id, $post, $update, $post_before) {
    if ($post->post_status !== 'publish' || ($post_before && $post_before->post_status === 'publish')) {
        return;
    }

    $type = get_post_type_object($post->post_type);
    if (!$type || !$type->public) {
        return;
    }

    mni_send_post_notification($post);
}

/**
 * Build and send the post publish notification.
 *
 * @param WP_Post $post Published post
 * @return void
 */
function mni_send_post_notification($post) {
    $feature_key = 'post_publish';

    if (!mni_get_setting("features.{$feature_key}.enabled", 0)
        || get_post_meta($post->ID, '_mni_notified', true)) {
        return;
    }

    $type = get_post_type_object($post->post_type);

    // The message is plain text, so all tags are removed.
    $data = array(
        '{{type}}'   => $type ? $type->labels->singular_name : $post->post_type,
        '{{title}}'  => wp_strip_all_tags($post->post_title),
        '{{author}}' => wp_strip_all_tags(get_the_author_meta('display_name', $post->post_author)),
    );
    $data = apply_filters('mni_post_data', $data, $post);

    $template = __("📰 انتشار جدید\n\nنوع: {{type}}\nعنوان: {{title}}\nنویسنده: {{author}}", 'messengernotifier');
    $template = apply_filters('mni_message_template', $template, $feature_key);

    $message = mni_build_message($template, $data, $feature_key);
    $message = mni_add_post_type_hashtag($message, $post->post_type);

    $links = array(
        array('label' => __('🔗 مشاهده', 'messengernotifier'), 'url' => get_permalink($post->ID)),
    );
    $links = apply_filters('mni_post_links', $links, $post);

    $result = mni_send_notification($feature_key, $message, $links);

    // Mark only after a successful send.
    if (in_array(true, $result, true)) {
        update_post_meta($post->ID, '_mni_notified', 1);
    }
}
