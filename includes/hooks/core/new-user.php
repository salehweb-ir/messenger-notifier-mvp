<?php
/**
 * Feature: notification for a new user registration.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize the new user notification.
 *
 * @return void
 */
function mni_feature_new_user_init() {
    add_action('user_register', 'mni_handle_new_user', 10, 2);
}

/**
 * Build and send the new user notification.
 * Contact details are not included in the free version.
 *
 * @param int   $user_id  User ID
 * @param array $userdata Raw data passed to wp_insert_user()
 * @return void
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
    $role  = ($slug && isset($names[$slug]))
        ? translate_user_role($names[$slug])
        : __('نامشخص', 'messengernotifier');

    // The message is plain text, so all tags are removed.
    $data = array(
        '{{display_name}}' => wp_strip_all_tags($user->display_name),
        '{{role}}'         => $role,
    );
    $data = apply_filters('mni_new_user_data', $data, $user);

    $template = __("👤 کاربر جدید\n\nنام: {{display_name}}\nنقش: {{role}}", 'messengernotifier');
    $template = apply_filters('mni_message_template', $template, $feature_key);

    $message = mni_build_message($template, $data, $feature_key);

    // admin_url() is used because the current visitor has no edit capability.
    $links = array(
        array(
            'label' => __('🔗 مشاهده کاربر', 'messengernotifier'),
            'url'   => admin_url('user-edit.php?user_id=' . (int) $user_id),
        ),
    );
    $links = apply_filters('mni_new_user_links', $links, $user);

    mni_send_notification($feature_key, $message, $links);
}
