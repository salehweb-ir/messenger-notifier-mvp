<?php
/**
 * Plugin Name: Messenger Notifier
 * Description: Sends WordPress action results to Iranian messengers through their APIs.
 * Version: 2.0.0
 * Author: Salehweb
 * Author URI: https://salehweb.ir
 * Plugin URI: https://eitaa.com/messengernotifier
 * License: GPL v3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.en.html
 * Text Domain: messengernotifier
 * Domain Path: /languages
 * Requires at least: 7.0
 * Requires PHP: 7.4
 */

/**
 * Main plugin file: defines constants, loads the plugin files
 * and registers the lifecycle hooks.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants: version, paths and the settings option name.
define('MNI_FREE_VERSION', '2.0.0');
define('MNI_FREE_PATH', plugin_dir_path(__FILE__));
define('MNI_FREE_URL', plugin_dir_url(__FILE__));
define('MNI_FREE_BASENAME', plugin_basename(__FILE__));
define('MNI_SETTINGS','mni_settings');

// Core files, loaded on every request.
// registry.php must be available before settings are built.
require_once MNI_FREE_PATH . 'includes/helpers.php';
require_once MNI_FREE_PATH . 'includes/functions.php';
require_once MNI_FREE_PATH . 'includes/notifications.php';
require_once MNI_FREE_PATH . 'includes/registry.php';
require_once MNI_FREE_PATH . 'includes/form-templates.php';

// Admin files: settings page, AJAX handlers and connection test.
if (is_admin()) {
    require_once MNI_FREE_PATH . 'admin/settings.php';
    require_once MNI_FREE_PATH . 'admin/ajax.php';
    require_once MNI_FREE_PATH . 'admin/test.php';
    require_once MNI_FREE_PATH . 'admin/logs.php';
    require_once MNI_FREE_PATH . 'admin/form-settings.php';
    require_once MNI_FREE_PATH . 'admin/notices.php';
}

// Front-end hooks.
require_once MNI_FREE_PATH . 'public/anonymous-message.php';

/**
 * Initialize the plugin.
 *
 * Loads the translation files from the languages directory.
 */
function mni_free_init() {
    load_plugin_textdomain('messengernotifier',false,dirname(MNI_FREE_BASENAME) . '/languages');
}
add_action('init', 'mni_free_init', 0);

    // Lifecycle hooks must be registered when the main file is loaded.
    register_activation_hook(__FILE__, 'mni_free_activate');
    register_deactivation_hook(__FILE__, 'mni_free_deactivate');

/**
 * Run on plugin activation.
 *
 * Saves the default settings only if no settings exist,
 * so existing user data is never overwritten.
 */
function mni_free_activate() {
    if (false === get_option(MNI_SETTINGS)) {
        add_option(MNI_SETTINGS, mni_get_default_settings());
        add_option('mni_settings_version', MNI_SETTINGS_VERSION);
    }
}

/**
 * Run on plugin deactivation.
 *
 * Removes the daily update check cron event. Settings are kept.
 */
function mni_free_deactivate() {
    wp_clear_scheduled_hook('mni_daily_update_check');
}