<?php
/**
 * Central registry of the free version: defines messengers and features
 * and loads the files they need.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get the supported messengers.
 * Other plugins can add messengers with 'mni_register_messengers'.
 *
 * @return array Messenger key => label, file and send function
 */
function mni_get_messengers() {
    return apply_filters('mni_register_messengers', array(
        'eitaa' => array(
            'label'    => __('ایتا', 'mni-free'),
            'file'     => MNI_FREE_PATH . 'includes/messenger/eitaa.php',
            'function' => 'mni_send_message_eitaa',
        ),
        'bale'  => array(
            'label'    => __('بله', 'mni-free'),
            'file'     => MNI_FREE_PATH . 'includes/messenger/bale.php',
            'function' => 'mni_send_message_bale',
        ),
    ));
}

/**
 * Get the built-in features of the free version.
 *
 * The 'hook' item is the feature's dependency (e.g. the WooCommerce class),
 * not an action name. An empty name means no dependency.
 *
 * @return array Feature key => definition
 */
function mni_get_core_features() {
    return array(
        'comment' => array(
            'label'    => __('ثبت نظر جدید', 'mni-free'),
            'file'     => MNI_FREE_PATH . 'includes/hooks/core/comment.php',
            'function' => 'mni_feature_comment_init',
            'hook'     => array('name' => '', 'type' => ''),
            'category' => 'core',
        ),
        'new_user' => array(
            'label'    => __('ثبت‌نام کاربر جدید', 'mni-free'),
            'file'     => MNI_FREE_PATH . 'includes/hooks/core/new-user.php',
            'function' => 'mni_feature_new_user_init',
            'hook'     => array('name' => '', 'type' => ''),
            'category' => 'core',
        ),
        'post_publish' => array(
            'label'    => __('انتشار پست جدید', 'mni-free'),
            'file'     => MNI_FREE_PATH . 'includes/hooks/core/post-publish.php',
            'function' => 'mni_feature_post_publish_init',
            'hook'     => array('name' => '', 'type' => ''),
            'category' => 'core',
        ),
        'core_update' => array(
            'label'    => __('بروزرسانی‌های وردپرس', 'mni-free'),
            'file'     => MNI_FREE_PATH . 'includes/hooks/core/core-update.php',
            'function' => 'mni_feature_core_update_init',
            'hook'     => array('name' => '', 'type' => ''),
            'category' => 'core',
        ),
        'woo_new_order' => array(
            'label'    => __('سفارش جدید ووکامرس', 'mni-free'),
            'file'     => MNI_FREE_PATH . 'includes/hooks/woocommerce/new-order.php',
            'function' => 'mni_feature_woo_new_order_init',
            'hook'     => array('name' => 'WooCommerce', 'type' => 'class'),
            'category' => 'woocommerce',
        ),
    );
}

/**
 * Get all registered features.
 * Other plugins (e.g. Pro) can add features with 'mni_register_features'.
 *
 * @return array
 */
function mni_get_features() {
    return apply_filters('mni_register_features', mni_get_core_features());
}

/**
 * Get the features enabled in the settings.
 *
 * @return array
 */
function mni_get_enabled_features() {
    $all_features = mni_get_features();
    $enabled = array();
    
    foreach ($all_features as $key => $feature) {
        $feature_config = mni_get_setting("features.{$key}", array());
        
        if (!empty($feature_config['enabled'])) {
            $enabled[$key] = array_merge($feature, array(
                'channels' => isset($feature_config['channels']) ? $feature_config['channels'] : array(),
            ));
        }
    }
    
    return $enabled;
}

/**
 * Check whether a feature's dependency is available.
 *
 * @param array $hook 'name' and 'type': 'class', 'function' or plugin path
 * @return bool
 */
function mni_is_hook_available($hook) {
    if (empty($hook['name'])) {
        return true;
    }
    
    if ($hook['type'] === 'class') {
        return class_exists($hook['name']);
    } elseif ($hook['type'] === 'function') {
        return function_exists($hook['name']);
    }
    
    if (!function_exists('is_plugin_active')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    
    return is_plugin_active($hook['name']);
}

/**
 * Load one integration file per feature category, if it exists.
 * Falls back to the Pro directory when MNI_PRO_PATH is defined.
 *
 * @return void
 */
function mni_load_all_integrations() {
    $features = mni_get_features();
    $loaded   = array();
    
    foreach ($features as $key => $feature) {
        $category = isset($feature['category']) ? $feature['category'] : '';
        
        if (!empty($category) && !isset($loaded[$category])) {
            $loaded[$category] = true;
            
            $file = MNI_FREE_PATH . 'includes/integrations/' . $category . '.php';
            
            if (!file_exists($file) && defined('MNI_PRO_PATH')) {
                $file = MNI_PRO_PATH . 'includes/integrations/' . $category . '.php';
            }
            
            if (file_exists($file)) {
                require_once $file;
            }
        }
    }
}
add_action('init', 'mni_load_all_integrations', 5);

/**
 * Load and initialize every enabled feature whose dependency is available.
 *
 * @return void
 */
function mni_load_features() {
    foreach (mni_get_enabled_features() as $feature) {
        // 'hook' is only a dependency check, not an action name.
        if (!mni_is_hook_available($feature['hook']) || !file_exists($feature['file'])) {
            continue;
        }
        require_once $feature['file'];
        if (function_exists($feature['function'])) {
            call_user_func($feature['function']);
        }
    }
}
add_action('init', 'mni_load_features', 20);

/**
 * Load the files of the active messengers only.
 *
 * @return void
 */
function mni_load_messengers() {
    $all_messengers = mni_get_messengers();
    $active = mni_get_active_messengers();
    
    foreach ($active as $key => $config) {
        if (isset($all_messengers[$key]) && file_exists($all_messengers[$key]['file'])) {
            require_once $all_messengers[$key]['file'];
        }
    }
}
add_action('init', 'mni_load_messengers', 10);