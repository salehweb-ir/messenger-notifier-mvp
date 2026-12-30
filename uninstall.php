<?php
/**
 * Runs when the plugin is deleted from the WordPress dashboard.
 *
 * Kept on purpose, so a reinstall continues where it stopped:
 * mni_settings, mni_settings_version and the '_mni_notified' meta
 * of posts and orders.
 *
 * @package MniFree
 */

// Run only when WordPress uninstalls the plugin.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Saved sending errors.
delete_option('mni_error_log');

// Scheduled events, with any arguments.
wp_unschedule_hook('mni_daily_update_check');
wp_unschedule_hook('mni_send_order_notification');
