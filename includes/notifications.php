<?php
/**
 * Notifications: build the message text and send it.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Send a notification to the first active messenger.
 *
 * @param string $feature_key Feature key
 * @param string $message     Plain message text
 * @param array  $links       Optional links: array(array('label' => '', 'url' => ''))
 * @return array Messenger key => success
 */
function mni_send_notification($feature_key, $message, $links = array()) {
    $results = array();
    $all     = mni_get_messengers();
    $active  = mni_get_active_messengers();
    $message = apply_filters('mni_notification_message', $message, $feature_key);
    $links   = (array) apply_filters('mni_notification_links', $links, $feature_key);
    $channel = key($active);

    if ($channel !== null) {
        $function = isset($all[$channel]['function']) ? $all[$channel]['function'] : '';
        if ($function && function_exists($function)) {
            // Empty token and chat ID: the send function reads them from the settings.
            $results[$channel] = call_user_func($function, $message, '', '', $links) !== false;
        } else {
            mni_log_error($channel, 'Send function not found.');
            $results[$channel] = false;
        }
    }

    // Add-ons can deliver the same message to more destinations.
    do_action('mni_after_notification', $feature_key, $message, $results, $links);

    return $results;
}

/**
 * Build a message by replacing the placeholders of a template.
 * Hashtags are appended if the template has no {{hashtags}} placeholder.
 *
 * @param string $template    Message template
 * @param array  $data        Placeholder => value
 * @param string $feature_key Feature key
 * @return string
 */
function mni_build_message($template, $data = array(), $feature_key = '') {
    $defaults = array(
        '{{site_name}}'   => get_bloginfo('name'),
        '{{site_url}}'    => get_bloginfo('url'),
        '{{date}}'        => current_time('Y/m/d'),
        '{{time}}'        => current_time('H:i:s'),
        '{{admin_email}}' => get_bloginfo('admin_email'),
    );

    $hashtags = mni_get_hashtags($feature_key);
    $defaults['{{hashtags}}'] = $hashtags;
    
    $all_data = array_merge($defaults, $data);
    $message  = strtr($template, $all_data);

    if (!empty($hashtags) && strpos($template, '{{hashtags}}') === false) {
        $message .= "\n\n" . $hashtags;
    }

    return $message;
}

/**
 * Get the hashtags of a feature.
 * Add-ons can register their own with the 'mni_hashtags' filter.
 *
 * @param string $feature_key Feature key
 * @return string Feature hashtags, or site name hashtags as a fallback
 */
function mni_get_hashtags($feature_key = '') {
    $hashtags = apply_filters('mni_hashtags', array(
        'comment'       => '#ثبت_نظر #دیدگاه_جدید',
        'new_user'      => '#ثبت‌نام #کاربر_جدید',
        'post_publish'  => '#انتشار_پست #مطلب_جدید',
        'core_update'   => '#بروزرسانی #امنیت_سایت',
        'woo_new_order' => '#سفارش_جدید #ووکامرس',
    ));

    if (!empty($feature_key) && isset($hashtags[$feature_key])) {
        return $hashtags[$feature_key];
    }

    $site_name = get_bloginfo('name');
    return '#' . str_replace(' ', '_', $site_name) . ' #اطلاع‌رسانی';
}

/**
 * Get the message template of a feature.
 * Add-ons can change it with the 'mni_message_template' filter.
 *
 * @param string $feature_key Feature key
 * @return string
 */
function mni_get_default_template($feature_key) {
    $templates = array(
        'comment'      => "💬 {{title}}\n\n👤 {{author}}\n📝 {{content}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
        'new_user'     => "👤 {{display_name}}\n📧 {{user_email}}\n👥 {{role}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
        'post_publish' => "📰 {{title}}\n✍️ {{author}}\n🔗 {{permalink}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
        'core_update'  => "🔄 {{update_type}}\n📦 {{item_name}}\n🔢 {{version}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
        'woo_new_order'=> "🛒 {{order_id}}\n👤 {{customer}}\n💰 {{total}}\n📦 {{status}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
    );

    // Generic template for features without their own one.
    $template = isset($templates[$feature_key])
        ? $templates[$feature_key]
        : "📢 {{title}}\n\n📝 {{message}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}";

    return apply_filters('mni_message_template', $template, $feature_key);
}

/**
 * Append a hashtag with the post type name for custom post types.
 *
 * @param string $message   Message text
 * @param string $post_type Post type
 * @return string
 */
function mni_add_post_type_hashtag($message, $post_type) {
    // Standard types need no extra hashtag.
    $standard_types = array('post', 'page', 'product');
    
    if (in_array($post_type, $standard_types)) {
        return $message;
    }
    
    // Custom post types: use the singular label.
    $post_type_obj = get_post_type_object($post_type);
    if ($post_type_obj) {
        $label = $post_type_obj->labels->singular_name;
        $hashtag = '#' . str_replace(' ', '_', $label);
        $message .= ' ' . $hashtag;
    }
    
    return $message;
}