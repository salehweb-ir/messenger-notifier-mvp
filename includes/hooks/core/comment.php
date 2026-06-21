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
 * پردازش نظر جدید ثبت‌شده
 *
 * @param int        $comment_id       شناسه نظر
 * @param int|string $comment_approved وضعیت تأیید (1, 0, 'spam')
 * @param array      $commentdata      داده‌های خام نظر
 */
function mni_handle_comment_posted($comment_id, $comment_approved, $commentdata) {
    $feature_key = 'comment';

    // بررسی فعال بودن ویژگی
    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    // دریافت آبجکت کامل نظر
    $comment = get_comment($comment_id);
    if (!$comment) {
        return;
    }

    // دریافت عنوان پست مادر
    $post_title = '';
    if (!empty($comment->comment_post_ID)) {
        $post_title = get_the_title($comment->comment_post_ID);
    }

    // تعیین برچسب وضعیت
    $status_label = mni_get_comment_status_label($comment_approved);

    // ساخت متن خلاصه‌ی نظر
    $content = wp_strip_all_tags($comment->comment_content);
    $content = mb_strimwidth($content, 0, 150, '...');

    // لینک مستقیم به نظر
    $comment_link = get_comment_link($comment);

    // ساخت پیام اصلی
    $message = sprintf(
        "💬 %s\n\n👤 %s\n📧 %s\n📝 %s\n📌 %s\n🔗 %s",
        !empty($post_title) ? '📄 ' . $post_title : __('دیدگاه جدید', 'mni-free'),
        $comment->comment_author,
        $comment->comment_author_email,
        $content,
        $status_label,
        $comment_link
    );

    // اضافه کردن لینک‌های مدیریت برای نظرات در انتظار تأیید
    if ((int) $comment_approved === 0) {
        $nonce = wp_create_nonce("approve-comment_$comment_id");
        
        $message .= "\n\n⚠️ " . __('این نظر در انتظار تأیید است.', 'mni-free') . "\n";
        $message .= "✅ " . sprintf(
            __('تأیید: %s', 'mni-free'),
            admin_url("comment.php?action=approve&c={$comment_id}&_wpnonce={$nonce}")
        ) . "\n";
        $message .= "🚫 " . sprintf(
            __('اسپم: %s', 'mni-free'),
            admin_url("comment.php?action=spam&c={$comment_id}&_wpnonce={$nonce}")
        ) . "\n";
        $message .= "🗑️ " . sprintf(
            __('حذف: %s', 'mni-free'),
            admin_url("comment.php?action=trash&c={$comment_id}&_wpnonce={$nonce}")
        ) . "\n";
    }

    // اضافه کردن اطلاعات سایت و زمان
    $message .= "\n📅 " . current_time('Y/m/d H:i:s');
    $message .= "\n🌐 " . get_bloginfo('name');

    // اضافه کردن هشتگ‌ها
    $hashtags = mni_get_hashtags($feature_key);
    if (!empty($hashtags)) {
        $message .= "\n\n" . $hashtags;
    }

    // ارسال اعلان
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