<?php
/**
 * ویژگی: اعلان ثبت نظر جدید
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * راه‌اندازی ویژگی اعلان نظر جدید
 */
function mni_feature_comment_init() {
    // اجرا بلافاصله بعد از درج نظر در دیتابیس
    add_action('comment_post', 'mni_handle_comment_posted', 10, 3);
}

/**
 * Handle a newly posted comment
 *
 * @param int        $comment_id       Comment ID
 * @param int|string $comment_approved Approval status (1, 0, 'spam', 'trash')
 * @param array      $commentdata      Raw comment data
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

    $title   = get_the_title($comment->comment_post_ID);
    $message = sprintf(
        "💬 %s\n\n👤 %s\n📧 %s\n📝 %s\n📌 %s\n🔗 %s",
        $title ? '📄 ' . $title : __('دیدگاه جدید', 'mni-free'),
        $comment->comment_author,
        $comment->comment_author_email,
        mb_strimwidth(wp_strip_all_tags($comment->comment_content), 0, 150, '...'),
        mni_get_comment_status_label($comment_approved),
        get_comment_link($comment)
    );

    if ((string) $comment_approved === '0') {
        // این لینک‌ها صفحه تأیید وردپرس را باز می‌کنند و nonce لازم ندارند
        $base     = admin_url("comment.php?c={$comment_id}&action=");
        $message .= "\n\n✅ تأیید: {$base}approve\n🚫 اسپم: {$base}spam\n🗑️ حذف: {$base}trash";
    }

    $message .= "\n\n📅 " . current_time('Y/m/d H:i:s');
    $message .= "\n🌐 " . get_bloginfo('name');
    $message .= "\n\n" . mni_get_hashtags($feature_key);

    mni_send_notification($feature_key, $message);
}

/**
 * دریافت برچسب فارسی وضعیت نظر
 *
 * @param int|string $status وضعیت نظر
 * @return string
 */
function mni_get_comment_status_label($status) {
    if ($status === '1' || $status === 1 || $status === 'approved') {
        return '✅ تأیید شده';
    } elseif ($status === '0' || $status === 0 || $status === 'hold') {
        return '⏳ در انتظار تأیید';
    } elseif ($status === 'spam') {
        return '🚫 اسپم';
    } else {
        return '❓ ' . $status;
    }
}