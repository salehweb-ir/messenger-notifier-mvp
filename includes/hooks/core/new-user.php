<?php
/**
 * ویژگی: اعلان ثبت‌نام کاربر جدید
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * راه‌اندازی ویژگی اعلان ثبت‌نام کاربر
 */
function mni_feature_new_user_init() {
    add_action('user_register', 'mni_handle_new_user', 10, 2);
}

/**
 * Send the new user registration notification
 */
function mni_handle_new_user($user_id, $userdata = array()) {
    $feature_key = 'new_user';

    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    $user = get_userdata($user_id);
    if (!$user) {
        return;
    }

    $slug  = reset($user->roles);
    $names = wp_roles()->get_names();
    $role  = isset($names[$slug]) ? translate_user_role($names[$slug]) : 'نامشخص';

    $message = mni_build_message(mni_get_default_template($feature_key), array(
        '{{display_name}}' => $user->display_name,
        '{{user_email}}'   => $user->user_email,
        '{{role}}'         => $role,
    ), $feature_key);

    mni_send_notification($feature_key, $message);
}