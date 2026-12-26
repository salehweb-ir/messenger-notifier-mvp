<?php
/**
 * Core functions: default settings, reading settings and migration.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Current version of the settings structure.
 * Increase it when the structure changes, so the migration runs.
 */
define('MNI_SETTINGS_VERSION', '1.0.0');

/**
 * Get the default plugin settings.
 * Every messenger and feature is disabled by default.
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
        );
    }

    return array(
        'version'       => MNI_SETTINGS_VERSION,
        'messengers'    => $default_messengers,
        'features'      => $default_features,
    );
}

/**
 * Get a single setting value.
 *
 * @param string $key     Setting key, may be dotted: 'messengers.bale.enabled'
 * @param mixed  $default Value returned if the setting is not set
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
 * Get all settings: saved values merged over the defaults.
 *
 * @return array
 */
function mni_get_all_settings() {
    $defaults = mni_get_default_settings();
    $settings = get_option(MNI_SETTINGS, array());
    
    // Merge saved settings over the defaults.
    return mni_array_merge_recursive($defaults, $settings);
}

/**
 * Merge saved settings over the defaults, keeping nested arrays.
 *
 * @param array $defaults Default values
 * @param array $settings Saved values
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
 * Get messengers that are enabled and have both a bot token and a chat ID.
 *
 * @return array Messenger key => config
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
 * Migrate settings saved by older versions to the current structure.
 * Runs on admin_init and only when the stored version is older.
 *
 * @return void
 */
function mni_migrate_settings() {
    $current_version = get_option('mni_settings_version', '0.0.0');
    
    if (version_compare($current_version, MNI_SETTINGS_VERSION, '<')) {
        $settings = get_option('mni_settings', array());
        
        // From 0.x to 1.0.0: flat structure to nested structure.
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
        
        // Store the new version so the migration does not run again.
        update_option('mni_settings_version', MNI_SETTINGS_VERSION);
    }
}
add_action('admin_init', 'mni_migrate_settings');
