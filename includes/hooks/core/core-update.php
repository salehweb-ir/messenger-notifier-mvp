<?php
/**
 * Feature: notifications for WordPress updates.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize the update notifications.
 *
 * @return void
 */
function mni_feature_core_update_init() {
    // Runs after core, plugin and theme updates, manual or automatic.
    add_action('upgrader_process_complete', 'mni_handle_upgrade_complete', 10, 2);

    // Daily report of the available updates.
    add_action('mni_daily_update_check', 'mni_check_available_updates');

    if (!wp_next_scheduled('mni_daily_update_check')) {
        wp_schedule_event(time(), 'daily', 'mni_daily_update_check');
    }
}

/**
 * Get the link to the updates screen.
 *
 * @return array Links for mni_send_notification()
 */
function mni_get_update_links() {
    return apply_filters('mni_update_links', array(
        array(
            'label' => __('🔗 صفحه بروزرسانی‌ها', 'messengernotifier'),
            'url'   => network_admin_url('update-core.php'),
        ),
    ));
}

/**
 * Send one summary notification after an update completes.
 *
 * @param WP_Upgrader $upgrader Upgrader instance
 * @param array       $options  Update details: action, type and updated items
 * @return void
 */
function mni_handle_upgrade_complete($upgrader, $options) {
    $feature_key = 'core_update';

    if (!mni_get_setting("features.{$feature_key}.enabled", 0)
        || !isset($options['action'], $options['type']) || $options['action'] !== 'update') {
        return;
    }

    // Bulk updates use the plural keys, single and automatic updates the singular ones.
    if ($options['type'] === 'core') {
        $type  = __('🔄 هسته وردپرس', 'messengernotifier');
        $count = 1;
    } elseif ($options['type'] === 'plugin') {
        $type  = __('🧩 افزونه', 'messengernotifier');
        $count = !empty($options['plugins']) ? count((array) $options['plugins']) : (int) !empty($options['plugin']);
    } elseif ($options['type'] === 'theme') {
        $type  = __('🎨 قالب', 'messengernotifier');
        $count = !empty($options['themes']) ? count((array) $options['themes']) : (int) !empty($options['theme']);
    } else {
        return;
    }

    if (!$count) {
        return;
    }

    $data = array(
        '{{update_type}}' => $type,
        '{{count}}'       => $count,
    );
    // Add-ons can use $options to add names, versions and other details.
    $data = apply_filters('mni_update_data', $data, $options, $upgrader);

    $template = __("🔄 بروزرسانی انجام شد\n\n{{update_type}}: {{count}} مورد", 'messengernotifier');
    $template = apply_filters('mni_message_template', $template, $feature_key);

    $message = mni_build_message($template, $data, $feature_key);

    mni_send_notification($feature_key, $message, mni_get_update_links());
}

/**
 * Send the daily report of available updates.
 *
 * @return void
 */
function mni_check_available_updates() {
    $feature_key = 'core_update';

    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    // Transients are used because wp_get_update_data() returns zero in cron (no user).
    $plugins = get_site_transient('update_plugins');
    $themes  = get_site_transient('update_themes');
    $core    = get_site_transient('update_core');

    $plugin_count = !empty($plugins->response) ? count($plugins->response) : 0;
    $theme_count  = !empty($themes->response) ? count($themes->response) : 0;
    $core_count   = (!empty($core->updates[0]->response) && $core->updates[0]->response === 'upgrade') ? 1 : 0;

    if (!$plugin_count && !$theme_count && !$core_count) {
        return;
    }

    $data = array(
        '{{core_count}}'   => $core_count,
        '{{plugin_count}}' => $plugin_count,
        '{{theme_count}}'  => $theme_count,
    );
    $data = apply_filters('mni_update_report_data', $data, $plugins, $themes, $core);

    $template = __("⚠️ بروزرسانی‌های موجود\n\nهسته: {{core_count}}\nافزونه‌ها: {{plugin_count}}\nقالب‌ها: {{theme_count}}", 'messengernotifier');
    $template = apply_filters('mni_message_template', $template, 'core_update_report');

    $message = mni_build_message($template, $data, $feature_key);

    mni_send_notification($feature_key, $message, mni_get_update_links());
}
