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
 * پردازش ثبت‌نام کاربر جدید
 */
function mni_handle_new_user($user_id, $userdata = array()) {
    $feature_key = 'new_user';
    
    // بررسی فعال بودن ویژگی
    if (!mni_get_setting("features.{$feature_key}.enabled", 0)) {
        return;
    }

    $user = get_userdata($user_id);
    if (!$user) {
        return;
    }

    // دریافت نقش کاربر
    $roles = $user->roles;
    $role  = !empty($roles) ? translate_user_role(ucfirst($roles[0])) : 'نامشخص';

    // ساخت پیام
    $template = mni_get_default_template($feature_key);
    $data = array(
        '{{display_name}}' => $user->display_name,
        '{{user_email}}'   => $user->user_email,
        '{{role}}'         => $role,
        '{{site_name}}'    => get_bloginfo('name'),
        '{{date}}'         => current_time('Y/m/d'),
        '{{time}}'         => current_time('H:i:s'),
    );
    
    $message = mni_build_message($template, $data, $feature_key);
    mni_send_notification($feature_key, $message);
}