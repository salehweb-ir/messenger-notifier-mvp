<?php
/**
 * Feature: notification for a new comment.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize the new comment notification.
 *
 * @return void
 */
function mni_feature_comment_init() {
    // Runs right after the comment is saved in the database.
    add_action('comment_post', 'mni_handle_comment_posted', 10, 3);
}

/**
 * Handle a newly posted comment
 *
 * @param int        $comment_id       Comment ID
 * @param int|string $comment_approved Approval status (1, 0, 'spam', 'trash')
 * @param array      $commentdata      Raw comment data
 * @return void
 */
function mni_handle_comment_posted($comment_id, $comment_approved, $commentdata) {
    $feature_key = 'comment';

    if (!mni_get_setting("features.{$feature_key}.enabled", 0)
        || in_array($comment_approved, array('spam', 'trash'), true)) {
        return;
    }

    $comment = get_comment($comment_id);
    if (!$comment) {
        return;
    }

    $is_pending = (string) $comment_approved === '0';

    // User text is sent as plain text, so all tags are removed.
    // Entities are decoded before trimming, so none is cut in half.
    $content = html_entity_decode(wp_strip_all_tags($comment->comment_content), ENT_QUOTES, 'UTF-8');

    $data = array(
        '{{author}}'  => wp_strip_all_tags($comment->comment_author),
        '{{status}}'  => mni_get_comment_status_label($comment_approved),
        '{{content}}' => mb_strimwidth($content, 0, 150, '...', 'UTF-8'),
        '{{notice}}'  => $is_pending ? "\n\n" . __('⚠️ این دیدگاه در انتظار تأیید است.', 'messengernotifier') : '',
    );
    $data = apply_filters('mni_comment_data', $data, $comment);

    $template = __("🔔 دیدگاه جدید\n\n👤 نویسنده: {{author}}\n📌 وضعیت: {{status}}\n\n💬 دیدگاه:\n{{content}}{{notice}}", 'messengernotifier');
    $template = apply_filters('mni_message_template', $template, $feature_key);

    $message = mni_build_message($template, $data, $feature_key);

    // Each messenger formats the links in its own way.
    $links = array(
        array('label' => __('🔗 مشاهده دیدگاه', 'messengernotifier'), 'url' => get_comment_link($comment)),
    );

    if ($is_pending) {
        // These URLs open the WordPress confirmation screen, so no nonce is needed.
        $base = admin_url('comment.php?c=' . (int) $comment_id . '&action=');

        $links[] = array('label' => __('✅ تأیید', 'messengernotifier'), 'url' => $base . 'approve');
        $links[] = array('label' => __('🚫 علامت به عنوان هرزنامه', 'messengernotifier'), 'url' => $base . 'spam');
        $links[] = array('label' => __('🗑️ حذف', 'messengernotifier'), 'url' => $base . 'trash');
    }

    mni_send_notification($feature_key, $message, $links);
}

/**
 * Get the label of a comment status.
 *
 * @param int|string $status Comment status
 * @return string
 */
function mni_get_comment_status_label($status) {
    switch ((string) $status) {
        case '1':
        case 'approved':
            return __('✅ تأیید شده', 'messengernotifier');
        case '0':
        case 'hold':
            return __('⏳ در انتظار تأیید', 'messengernotifier');
        case 'spam':
            return __('🚫 هرزنامه', 'messengernotifier');
        default:
            return '❓ ' . $status;
    }
}
