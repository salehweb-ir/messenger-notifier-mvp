<?php
/**
 * Plugin Main functions
 *
 * @package MniFree
 */

// Prevent Direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * The Current version of the settings Structure
 * With fundamental changes in the Structure, This number will Increase.
 */
define('MNI_SETTINGS_VERSION', '1.0.0');

/**
 * Plugin Defalut settings
 *
 * @return array
 */
function mni_get_default_settings() {
    $messengers = mni_get_messengers();
    $features = mni_get_features();

    $default_messengers = array();
    foreach ($messengers as $key => $data) {
        $default_messengers[$key] = array(
            'enabled'   => 0,
            'bot_token' => '',
            'chat_id'   => '',
        );
    }

    $default_features = array();
    foreach ($features as $key => $data) {
        $default_features[$key] = array(
            'enabled'   => 0,
            'channels'  => array(),
            'roles'     => array(),
        );
    }

    return array(
        'version'       => MNI_SETTINGS_VERSION,
        'messengers'    => $default_messengers,
        'features'      => $default_features,
    );
}

/**
 
 *
 * @param string $key     Setting key (may be dotted: 'messengers.bale.enabled')
 * @param mixed  $default Default value if not set.
 * @return mixed
 */
function mni_get_setting($key, $default = null) {
    $settings = mni_get_all_settings();
    
    // Support for dotted keys like 'messengers.bale.enabled'
    if (strpos($key, '.') !== false) {
        $keys = explode('.', $key);
        $value = $settings;
        
        foreach ($keys as $k) {
            if (isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }
        
        return $value;
    }
    
    if (isset($settings[$key])) {
        return $settings[$key];
    }
    
    return $default;
}

/**
 * Get the entire configuration array (combining defaults and dynamic roles)
 *
 * @return array
 */
function mni_get_all_settings() {
    $defaults = mni_get_default_settings();
    $settings = get_option(MNI_SETTINGS, array());
    
    // Initial composition
    $merged = mni_array_merge_recursive($defaults, $settings);
    
    // Dynamic injection of new roles
    $merged['features'] = mni_inject_dynamic_roles($merged['features']);
    
    return $merged;
}

/**
 * Inject new roles into feature settings
 * Roles added by plugins or custom code are automatically detected and added
 *
 * @param array $features
 * @return array
 */
function mni_inject_dynamic_roles($features) {
    // Get all available roles in WordPress
    $all_roles = wp_roles()->get_names();
    
    foreach ($features as $feature_key => &$feature_config) {
        // If roles is empty, add all roles with a value of 1 (enabled).
        if (empty($feature_config['roles'])) {
            foreach ($all_roles as $role_key => $role_label) {
                $feature_config['roles'][$role_key] = 1;
            }
        } else {
            // Find and add new roles that are not in the settings.
            foreach ($all_roles as $role_key => $role_label) {
                if (!isset($feature_config['roles'][$role_key])) {
                    $feature_config['roles'][$role_key] = 1;
                }
            }
            
            // Delete roles that no longer exist.
            foreach ($feature_config['roles'] as $role_key => $value) {
                if (!isset($all_roles[$role_key])) {
                    unset($feature_config['roles'][$role_key]);
                }
            }
        }
    }
    unset($feature_config); // Stop referral
    
    return $features;
}

/**
 * Get a list of available roles (for use in the settings form)
 *
 * @return array
 */
function mni_get_all_roles() {
    $roles = wp_roles()->get_names();
    
    // Translate default WordPress roles
    $translated_roles = array();
    foreach ($roles as $key => $label) {
        $translated_roles[$key] = translate_user_role($label);
    }
    
    return $translated_roles;
}


/**
 * Recursive combination of arrays (to preserve multidimensional structure)
 *
 * @param array $defaults Array of default values
 * @param array $settings Array of stored values
 * @return array
 */
function mni_array_merge_recursive($defaults, $settings) {
    $merged = $defaults;
    
    foreach ($settings as $key => $value) {
        if (isset($merged[$key]) && is_array($merged[$key]) && is_array($value)) {
            $merged[$key] = mni_array_merge_recursive($merged[$key], $value);
        } else {
            $merged[$key] = $value;
        }
    }
    
    return $merged;
}

/**
 * Get a list of active messengers
 *
 * @return array
 */
function mni_get_active_messengers() {
    $messengers = mni_get_setting('messengers', array());
    $active = array();
    
    foreach ($messengers as $key => $config) {
        if (!empty($config['enabled']) && !empty($config['bot_token']) && !empty($config['chat_id'])) {
            $active[$key] = $config;
        }
    }
    
    return $active;
}

/**
 * بررسی کن آیا یک ویژگی برای کاربر فعلی مجاز هست یا نه
 *
 * @param string $feature_key
 * @param int    $user_id 
 * @return bool
 */
function mni_is_feature_allowed_for_user($feature_key, $user_id = 0) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return false;
    }
    
    $user = get_userdata($user_id);
    $feature = mni_get_setting("features.{$feature_key}", array());
    
    if (empty($feature['enabled'])) {
        return false;
    }
    
    
    $allowed_roles = isset($feature['roles']) ? $feature['roles'] : array();
    $user_roles = $user->roles;
    
    foreach ($user_roles as $role) {
        // New role not in settings → Auto-allowed
        if (isset($allowed_roles[$role]) && $allowed_roles[$role]) {
            return true;
        }
    }
    
    return false;
}

/**
 * Migrating settings from old versions to new ones
 */
function mni_migrate_settings() {
    $current_version = get_option('mni_settings_version', '0.0.0');
    
    if (version_compare($current_version, MNI_SETTINGS_VERSION, '<')) {
        $settings = get_option('mni_settings', array());
        
        // Migrating from version 0 to 1.0.0 (flat structure to new structure)
        if (version_compare($current_version, '1.0.0', '<')) {
            $old_settings = get_option('mni_settings', array());
            
            // Convert old structure to new one
            if (isset($old_settings['messenger']) && !isset($old_settings['messengers'])) {
                $new_settings = mni_get_default_settings();
                
                // Transfer old messenger settings
                $old_messenger = $old_settings['messenger'];
                if (isset($new_settings['messengers'][$old_messenger])) {
                    $new_settings['messengers'][$old_messenger]['enabled'] = 1;
                    $new_settings['messengers'][$old_messenger]['bot_token'] = 
                        isset($old_settings['bot_token']) ? $old_settings['bot_token'] : '';
                    $new_settings['messengers'][$old_messenger]['chat_id'] = 
                        isset($old_settings['chat_id']) ? $old_settings['chat_id'] : '';
                }
                
                // Transfer old features
                $feature_keys = array_keys(mni_get_features());
                foreach ($feature_keys as $feature_key) {
                    if (isset($old_settings[$feature_key])) {
                        $new_settings['features'][$feature_key]['enabled'] = intval($old_settings[$feature_key]);
                        if ($old_settings[$feature_key]) {
                            $new_settings['features'][$feature_key]['channels'] = array($old_messenger);
                        }
                    }
                }
                
                update_option('mni_settings', $new_settings);
            }
        }
        
        // update version
        update_option('mni_settings_version', MNI_SETTINGS_VERSION);
    }
}
add_action('admin_init', 'mni_migrate_settings');

/**
 * Get Messenger label
 *
 * @param string $messenger_key messenger key
 * @return string
 */
function mni_get_messenger_label($messenger_key) {
    $messengers = mni_get_messengers();
    if (isset($messengers[$messenger_key])) {
        return $messengers[$messenger_key]['label'];
    }
    return $messenger_key;
}

/**
 * Get Feature Key
 *
 * @param string $feature_key Feature key
 * @return string
 */
function mni_get_feature_label($feature_key) {
    $features = mni_get_features();
    if (isset($features[$feature_key])) {
        return $features[$feature_key]['label'];
    }
    return $feature_key;
}