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
 * Send a notification after an update completes
 */
function mni_handle_upgrade_complete($upgrader, $options) {
    $feature_key = 'core_update';

    if (!mni_get_setting("features.{$feature_key}.enabled", 0)
        || !isset($options['action'], $options['type']) || $options['action'] !== 'update') {
        return;
    }

    $items = array();

    if ($options['type'] === 'core') {
        require ABSPATH . WPINC . '/version.php';
        $type    = '🔄 بروزرسانی هسته وردپرس';
        $items[] = array('WordPress', $wp_version);
    } elseif ($options['type'] === 'plugin') {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        $type  = '🧩 بروزرسانی افزونه';
        $files = !empty($options['plugins']) ? (array) $options['plugins']
            : (!empty($options['plugin']) ? array($options['plugin']) : array());
        foreach ($files as $file) {
            $data    = get_plugin_data(WP_PLUGIN_DIR . '/' . $file, false, false);
            $items[] = array($data['Name'], $data['Version']);
        }
    } elseif ($options['type'] === 'theme') {
        $type   = '🎨 بروزرسانی قالب';
        $themes = !empty($options['themes']) ? (array) $options['themes']
            : (!empty($options['theme']) ? array($options['theme']) : array());
        foreach ($themes as $slug) {
            $theme   = wp_get_theme($slug);
            $items[] = array($theme->get('Name'), $theme->get('Version'));
        }
    }

    foreach ($items as $item) {
        $message = mni_build_message(mni_get_default_template($feature_key), array(
            '{{update_type}}' => $type,
            '{{item_name}}'   => $item[0],
            '{{version}}'     => $item[1],
        ), $feature_key);
        mni_send_notification($feature_key, $message);
    }
}

/**
 * Send the daily report of available updates
 */
function mni_check_available_updates() {
    $feature_key = 'core_update';

    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    // wp_get_update_data در cron (بدون کاربر) صفر برمی‌گرداند
    $plugins = get_site_transient('update_plugins');
    $themes  = get_site_transient('update_themes');
    $core    = get_site_transient('update_core');

    $plugin_count = !empty($plugins->response) ? count($plugins->response) : 0;
    $theme_count  = !empty($themes->response) ? count($themes->response) : 0;
    $core_count   = (!empty($core->updates[0]->response) && $core->updates[0]->response === 'upgrade') ? 1 : 0;
    $total        = $plugin_count + $theme_count + $core_count;

    if (!$total) {
        return;
    }

    $message = sprintf(
        "⚠️ بروزرسانی‌های موجود:\n🔄 هسته: %d\n🧩 افزونه‌ها: %d\n🎨 قالب‌ها: %d\n🔢 مجموع: %d\n\n🌐 %s\n\n%s",
        $core_count, $plugin_count, $theme_count, $total,
        get_bloginfo('name'), mni_get_hashtags($feature_key)
    );

    mni_send_notification($feature_key, $message);
}