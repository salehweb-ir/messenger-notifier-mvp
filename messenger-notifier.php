<?php
/**
 * Plugin Name: messenger-notifier
 * Description: sends action results to Iranian messengers by API
 * Version: 2.0.0
 * Author: Salehweb
 * Author URI: https://salehweb.ir
 * Plugin URI: https://eitaa.com/messengernotifier
 * License: GPL v3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.en.html
 * Text Domain: messenger-notifier
 * Domain Path: /languages
 * Requires at least: 7.0
 * Requires PHP: 7.4
 */

// Prevent Direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constant
define('MNI_FREE_VERSION', '2.0.0');
define('MNI_FREE_PATH', plugin_dir_path(__FILE__));
define('MNI_FREE_URL', plugin_dir_url(__FILE__));
define('MNI_FREE_BASENAME', plugin_basename(__FILE__));
define('MNI_SETTINGS','mni_settings');

// Load Main files
require_once MNI_FREE_PATH . 'includes/helpers.php';
require_once MNI_FREE_PATH . 'includes/functions.php';
require_once MNI_FREE_PATH . 'includes/notifications.php';
require_once MNI_FREE_PATH . 'includes/registry.php';

// Load Admin files
if (is_admin()) {
    require_once MNI_FREE_PATH . 'admin/settings.php';
    require_once MNI_FREE_PATH . 'admin/ajax.php';
    require_once MNI_FREE_PATH . 'admin/test.php';
}

// Load Public files
require_once MNI_FREE_PATH . 'public/hooks.php';

/**
 * Initilize The plugin
 */
function mni_free_init() {
    // Load translator
    load_plugin_textdomain('mni_free',false,dirname(MNI_FREE_BASENAME) . '/languages');
}
add_action('plugins_loaded', 'mni_free_init');

    // Activation/Deactivation hook
    register_activation_hook(__FILE__, 'mni_free_activate');
    register_deactivation_hook(__FILE__, 'mni_free_deactivate');

/**
* Function Executed when the plugin is Activated
 */
function mni_free_activate() {
    if (false === get_option(MNI_SETTINGS)) {
        add_option(MNI_SETTINGS, mni_get_default_settings());
        add_option('mni_settings_version', MNI_SETTINGS_VERSION);
    }
}

/**
* Function Executed when the plugin is Deactivated
*/
function mni_free_deactivate() {
    wp_clear_scheduled_hook('mni_daily_update_check');
}