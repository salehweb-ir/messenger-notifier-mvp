<?php
/**
 * ویژگی: اعلان بروزرسانی‌های وردپرس
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * راه‌اندازی ویژگی اعلان بروزرسانی
 */
function mni_feature_core_update_init() {
    // بروزرسانی خودکار هسته
    add_action('upgrader_process_complete', 'mni_handle_upgrade_complete', 10, 2);
    
    // اعلان بروزرسانی‌های موجود (روزانه)
    add_action('mni_daily_update_check', 'mni_check_available_updates');
    
    // زمان‌بندی بررسی روزانه
    if (!wp_next_scheduled('mni_daily_update_check')) {
        wp_schedule_event(time(), 'daily', 'mni_daily_update_check');
    }
}

/**
 * پردازش تکمیل بروزرسانی
 */
function mni_handle_upgrade_complete($upgrader, $options) {
    $feature_key = 'core_update';
    
    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    if ($options['action'] !== 'update') {
        return;
    }

    $update_type = '';
    $item_name   = '';
    $version     = '';

    // بروزرسانی هسته
    if ($options['type'] === 'core') {
        $update_type = '🔄 بروزرسانی هسته وردپرس';
        $item_name   = 'WordPress';
        
        // خواندن نسخه جدید از فایل version.php که تازه بروزرسانی شده
        require ABSPATH . WPINC . '/version.php';
        $version = isset($wp_version) ? $wp_version : get_bloginfo('version');
    }
    // بروزرسانی افزونه‌ها
    elseif ($options['type'] === 'plugin' && !empty($options['plugins'])) {
        $update_type = '🧩 بروزرسانی افزونه';
        $plugin_file = $options['plugins'][0];
        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin_file);
        $item_name   = $plugin_data['Name'];
        $version     = $plugin_data['Version'];
    }
    // بروزرسانی قالب‌ها
    elseif ($options['type'] === 'theme' && !empty($options['themes'])) {
        $update_type = '🎨 بروزرسانی قالب';
        $theme_name  = $options['themes'][0];
        $theme_data  = wp_get_theme($theme_name);
        $item_name   = $theme_data->get('Name');
        $version     = $theme_data->get('Version');
    }

    if (empty($update_type)) {
        return;
    }

    // ساخت پیام
    $template = mni_get_default_template($feature_key);
    $data = array(
        '{{update_type}}' => $update_type,
        '{{item_name}}'   => $item_name,
        '{{version}}'     => $version,
        '{{site_name}}'   => get_bloginfo('name'),
        '{{date}}'        => current_time('Y/m/d'),
        '{{time}}'        => current_time('H:i:s'),
    );
    
    $message = mni_build_message($template, $data, $feature_key);
    mni_send_notification($feature_key, $message);
}

/**
 * بررسی بروزرسانی‌های موجود (روزانه)
 */
function mni_check_available_updates() {
    $feature_key = 'core_update';
    
    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    // دریافت تعداد بروزرسانی‌های موجود
    $updates = wp_get_update_data();
    
    if ($updates['counts']['total'] > 0) {
        $message = sprintf(
            "⚠️ بروزرسانی‌های موجود:\n🔄 هسته: %s\n🧩 افزونه‌ها: %s\n🎨 قالب‌ها: %s\n🔢 مجموع: %s",
            $updates['counts']['wordpress'],
            $updates['counts']['plugins'],
            $updates['counts']['themes'],
            $updates['counts']['total']
        );
        
        $template = mni_get_default_template($feature_key);
        $data = array(
            '{{update_type}}' => '📋 گزارش بروزرسانی‌های موجود',
            '{{item_name}}'   => $updates['counts']['total'] . ' مورد',
            '{{version}}'     => '—',
            '{{site_name}}'   => get_bloginfo('name'),
            '{{date}}'        => current_time('Y/m/d'),
            '{{time}}'        => current_time('H:i:s'),
        );
        
        $message = mni_build_message($template, $data, $feature_key);
        // اضافه کردن جزئیات به پیام
        $message .= "\n\n" . $message;
        
        mni_send_notification($feature_key, $message);
    }
}