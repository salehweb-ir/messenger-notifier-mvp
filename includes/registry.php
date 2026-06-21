<?php
/**
 * رجیستری مرکزی افزونه (نسخه رایگان)
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

$_mni_features = array();

function mni_get_messengers() {
    return array(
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
    );
}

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
            'hook'     => array('name' => 'woocommerce/woocommerce.php', 'type' => ''),
            'category' => 'woocommerce',
        ),
    );
}

function mni_get_features() {
    global $_mni_features;
    
    if (empty($_mni_features)) {
        $_mni_features = mni_get_core_features();
    }
    
    $_mni_features = apply_filters('mni_register_features', $_mni_features);
    
    return $_mni_features;
}

function mni_get_enabled_features() {
    $all_features = mni_get_features();
    $enabled = array();
    
    foreach ($all_features as $key => $feature) {
        $feature_config = mni_get_setting("features.{$key}", array());
        
        if (!empty($feature_config['enabled'])) {
            $enabled[$key] = array_merge($feature, array(
                'channels' => isset($feature_config['channels']) ? $feature_config['channels'] : array(),
                'roles'    => isset($feature_config['roles']) ? $feature_config['roles'] : array(),
            ));
        }
    }
    
    return $enabled;
}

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

function mni_load_features() {
    $features = mni_get_enabled_features();
    
    foreach ($features as $key => $feature) {
        $hook = $feature['hook'];
        
        if (!empty($hook['name'])) {
            if (!mni_is_hook_available($hook)) {
                continue;
            }
            
            add_action($hook['name'], function() use ($feature, $key) {
                if (file_exists($feature['file'])) {
                    require_once $feature['file'];
                    if (function_exists($feature['function'])) {
                        call_user_func($feature['function']);
                    }
                }
            });
        } else {
            if (file_exists($feature['file'])) {
                require_once $feature['file'];
                if (function_exists($feature['function'])) {
                    call_user_func($feature['function']);
                }
            }
        }
    }
}
add_action('init', 'mni_load_features', 20);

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