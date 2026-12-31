<?php
/**
 * Admin screen for the latest sending errors.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// Priority 20: the parent menu must be registered first.
add_action('admin_menu', 'mni_add_logs_menu', 20);
add_action('admin_post_mni_clear_error_log', 'mni_handle_clear_error_log');

/**
 * Add the error log submenu.
 *
 * @return void
 */
function mni_add_logs_menu() {
    add_submenu_page(
        'mni-settings',
        __('خطاهای اخیر', 'messengernotifier'),
        __('خطاهای اخیر', 'messengernotifier'),
        'manage_options',
        'mni-error-log',
        'mni_render_logs_page'
    );
}

/**
 * Display the saved errors, newest first.
 *
 * @return void
 */
function mni_render_logs_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $errors     = mni_get_error_log();
    $messengers = mni_get_messengers();
    $format     = get_option('date_format') . ' ' . get_option('time_format');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('خطاهای اخیر', 'messengernotifier'); ?></h1>

        <?php if (isset($_GET['mni_cleared'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e('خطاها پاک شدند.', 'messengernotifier'); ?></p>
            </div>
        <?php endif; ?>

        <?php if (empty($errors)) : ?>
            <p><?php esc_html_e('خطایی ثبت نشده است.', 'messengernotifier'); ?></p>
        <?php else : ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('تاریخ', 'messengernotifier'); ?></th>
                        <th scope="col"><?php esc_html_e('پیام‌رسان', 'messengernotifier'); ?></th>
                        <th scope="col"><?php esc_html_e('شرح خطا', 'messengernotifier'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($errors as $error) :
                        $key   = isset($error['messenger']) ? $error['messenger'] : '';
                        $label = isset($messengers[$key]['label']) ? $messengers[$key]['label'] : $key;
                        ?>
                        <tr>
                            <td><?php echo esc_html(wp_date($format, isset($error['time']) ? $error['time'] : 0)); ?></td>
                            <td><?php echo esc_html($label); ?></td>
                            <td dir="ltr"><?php echo esc_html(isset($error['message']) ? $error['message'] : ''); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="mni_clear_error_log">
                <?php
                wp_nonce_field('mni_clear_error_log');
                submit_button(__('پاک‌کردن خطاها', 'messengernotifier'), 'delete');
                ?>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Handle the clear button: check access, delete the errors and go back.
 *
 * @return void
 */
function mni_handle_clear_error_log() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('دسترسی ندارید.', 'messengernotifier'), '', array('response' => 403));
    }
    check_admin_referer('mni_clear_error_log');

    mni_clear_error_log();

    wp_safe_redirect(admin_url('admin.php?page=mni-error-log&mni_cleared=1'));
    exit;
}