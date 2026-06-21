<?php
/**
 * ویژگی: اعلان انتشار پست جدید
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * راه‌اندازی ویژگی اعلان انتشار پست
 */
function mni_feature_post_publish_init() {
    add_action('publish_post', 'mni_handle_post_publish', 10, 2);
    add_action('publish_page', 'mni_handle_post_publish', 10, 2);
    
    // پشتیبانی از custom post types
    add_action('transition_post_status', 'mni_handle_post_transition', 10, 3);
}

/**
 * پردازش انتشار پست (برای post و page)
 */
function mni_handle_post_publish($post_id, $post) {
    mni_send_post_notification($post);
}

/**
 * پردازش تغییر وضعیت پست (پشتیبانی از custom post types)
 */
function mni_handle_post_transition($new_status, $old_status, $post) {
    if ($new_status !== 'publish') {
        return;
    }
    
    // برای post و page قبلاً با publish_post/publish_page هندل شده
    if (in_array($post->post_type, array('post', 'page'))) {
        return;
    }
    
    // فقط وقتی که از حالت publish نبوده (جلوگیری از ارسال تکراری)
    if ($old_status === 'publish') {
        return;
    }
    
    mni_send_post_notification($post);
}

/**
 * ارسال اعلان انتشار پست
 */
function mni_send_post_notification($post) {
    $feature_key = 'post_publish';
    
    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    if (get_post_meta($post->ID, '_mni_notified', true)) {
        return;
    }

    $author = get_the_author_meta('display_name', $post->post_author);
    
    // تشخیص نوع پست
    $post_type_obj = get_post_type_object($post->post_type);
    $post_type_label = $post_type_obj ? $post_type_obj->labels->singular_name : $post->post_type;

    $template = mni_get_default_template($feature_key);
    $data = array(
        '{{title}}'      => $post->post_title,
        '{{author}}'     => $author,
        '{{permalink}}'  => get_permalink($post->ID),
        '{{post_type}}'  => $post_type_label,
        '{{site_name}}'  => get_bloginfo('name'),
        '{{date}}'       => current_time('Y/m/d'),
        '{{time}}'       => current_time('H:i:s'),
    );
    
    $message = mni_build_message($template, $data, $feature_key);
    
    // اضافه کردن هشتگ نوع پست سفارشی
    $message = mni_add_post_type_hashtag($message, $post->post_type);
    
    $result = mni_send_notification($feature_key, $message);

    if (!empty($result)) {
        update_post_meta($post->ID, '_mni_notified', 1);
    }
}