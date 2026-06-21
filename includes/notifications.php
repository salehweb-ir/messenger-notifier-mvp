<?php
/**
 * مدیریت ارسال اعلان‌ها
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ارسال یک اعلان به همه پیام‌رسان‌های فعال
 * دیگر نیازی به channels در تنظیمات نیست - خودکار به همه فعال‌ها ارسال میشه
 *
 * @param string $feature_key کلید ویژگی
 * @param string $message     متن پیام
 * @return array              نتیجه ارسال به تفکیک پیام‌رسان
 */
function mni_send_notification($feature_key, $message) {
    $results           = array();
    $active_messengers = mni_get_active_messengers();
    $all_messengers    = mni_get_messengers();

    // ارسال به همه پیام‌رسان‌های فعال
    foreach ($active_messengers as $channel => $config) {
        if (!isset($all_messengers[$channel]['function'])) {
            mni_log("تابع ارسال برای {$channel} تعریف نشده.");
            continue;
        }

        $send_function = $all_messengers[$channel]['function'];

        if (function_exists($send_function)) {
            $result = call_user_func($send_function, $message);
            $results[$channel] = $result !== false;
        } else {
            mni_log("تابع {$send_function} وجود ندارد.");
            $results[$channel] = false;
        }
    }

    return $results;
}

/**
 * ساخت پیام اعلان با شورت‌کدها و هشتگ‌های خودکار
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
    $message  = str_replace(array_keys($all_data), array_values($all_data), $template);

    if (!empty($hashtags) && strpos($template, '{{hashtags}}') === false) {
        $message .= "\n\n" . $hashtags;
    }

    return $message;
}

/**
 * دریافت هشتگ‌های مرتبط با یک ویژگی
 */
function mni_get_hashtags($feature_key = '') {
    $hashtags = array(
        'comment'         => '#ثبت_نظر #دیدگاه_جدید',
        'new_user'        => '#ثبت‌نام #کاربر_جدید',
        'post_publish'    => '#انتشار_پست #مطلب_جدید',
        'core_update'     => '#بروزرسانی #امنیت_سایت',
        'woo_new_order'   => '#سفارش_جدید #ووکامرس #پرداخت_موفق',
        'woo_card_emptied'=> '#سبد_خرید #رها_شدن_سبد',
        'rankmath_changes'=> '#سئو #RankMath',
        'wordfence_alert' => '#امنیت #Wordfence #هشدار',
    );

    if (!empty($feature_key) && isset($hashtags[$feature_key])) {
        return $hashtags[$feature_key];
    }

    $site_name = get_bloginfo('name');
    return '#' . str_replace(' ', '_', $site_name) . ' #اطلاع‌رسانی';
}

/**
 * دریافت قالب پیش‌فرض پیام برای یک ویژگی
 */
function mni_get_default_template($feature_key) {
    $templates = array(
        'comment'      => "💬 {{title}}\n\n👤 {{author}}\n📝 {{content}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
        'new_user'     => "👤 {{display_name}}\n📧 {{user_email}}\n👥 {{role}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
        'post_publish' => "📰 {{title}}\n✍️ {{author}}\n🔗 {{permalink}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
        'core_update'  => "🔄 {{update_type}}\n📦 {{item_name}}\n🔢 {{version}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
        'woo_new_order'=> "🛒 {{order_id}}\n👤 {{customer}}\n💰 {{total}}\n📦 {{status}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}",
    );

    if (isset($templates[$feature_key])) {
        return $templates[$feature_key];
    }

    return "📢 {{title}}\n\n📝 {{message}}\n\n📅 {{date}} {{time}}\n🌐 {{site_name}}";
}

/**
 * اضافه کردن هشتگ نوع پست به پیام
 *
 * @param string $message   متن پیام
 * @param string $post_type نوع پست
 * @return string
 */
function mni_add_post_type_hashtag($message, $post_type) {
    // پست‌های استاندارد (هشتگ‌های پیش‌فرض در mni_get_hashtags هست)
    $standard_types = array('post', 'page', 'product');
    
    if (in_array($post_type, $standard_types)) {
        return $message; // هشتگ‌های این‌ها در mni_get_hashtags مدیریت می‌شه
    }
    
    // برای custom post types
    $post_type_obj = get_post_type_object($post_type);
    if ($post_type_obj) {
        $label = $post_type_obj->labels->singular_name;
        $hashtag = '#' . str_replace(' ', '_', $label);
        $message .= ' ' . $hashtag;
    }
    
    return $message;
}