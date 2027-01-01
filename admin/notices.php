<?php
/**
 * Admin notices.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_notices', 'mni_setup_notice');

/**
 * Ask the admin to finish the setup.
 * Shown on every admin screen until a messenger is enabled
 * and has both a bot token and a chat ID.
 *
 * @return void
 */
function mni_setup_notice() {
    if (!current_user_can('manage_options') || mni_get_active_messengers()) {
        return;
    }
    ?>
    <div class="notice notice-warning">
        <p>
            <?php esc_html_e('برای دریافت اعلان‌ها، تنظیمات پیام‌رسان را کامل کنید.', 'messengernotifier'); ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page=mni-settings')); ?>">
                <?php esc_html_e('رفتن به تنظیمات', 'messengernotifier'); ?>
            </a>
        </p>
    </div>
    <?php
}
