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
 * Copy the settings of the published 1.1 release to the new structure.
 * Runs once. Hooked to 'init', so notifications keep working after an
 * automatic update, before any admin visit.
 * The old options are kept, so a rollback to 1.1 still works.
 *
 * @return void
 */
function mni_migrate_legacy_settings() {
    if (get_option('mni_legacy_migrated')) {
        return;
    }

    $token   = (string) get_option('messengernotifier_token_eitaa_api', '');
    $chat_id = (string) get_option('messengernotifier_eitaa_channel_id', '');

    // Do not overwrite an Eitaa token already saved by the new version.
    if ($token !== '' && $chat_id !== '' && !mni_get_setting('messengers.eitaa.bot_token', '')) {
        $settings = mni_get_all_settings();

        $settings['messengers']['eitaa'] = array(
            'enabled'   => 1,
            'bot_token' => $token,
            'chat_id'   => $chat_id,
        );

        // Version 1.1 notified about new comments and orders.
        $settings['features']['comment']['enabled']       = 1;
        $settings['features']['woo_new_order']['enabled'] = 1;

        update_option(MNI_SETTINGS, $settings);
        update_option('mni_settings_version', MNI_SETTINGS_VERSION);
    }

    update_option('mni_legacy_migrated', 1);
}
// Priority 1: before messengers (10) and features (20) are loaded.
add_action('init', 'mni_migrate_legacy_settings', 1);
