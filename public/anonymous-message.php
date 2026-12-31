<?php
/**
 * Anonymous message form: shortcode, form templates and submit handler.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// The shortcode of version 1.1 is kept, so existing pages keep working.
add_shortcode('messengernotifier_default_template', 'mni_render_anonymous_form');
add_action('admin_post_mni_anonymous_message', 'mni_handle_anonymous_message');
add_action('admin_post_nopriv_mni_anonymous_message', 'mni_handle_anonymous_message');

/**
 * Get the form templates.
 * Add-ons can add more with the 'mni_form_templates' filter.
 *
 * @return array Template key => label and CSS file URL
 */
function mni_get_form_templates() {
    $labels = array(
        'default' => __('پیش‌فرض', 'messengernotifier'),
        'minimal' => __('ساده', 'messengernotifier'),
        'soft' => __('ملایم', 'messengernotifier'),
        'shadow' => __('سایه‌دار', 'messengernotifier'),
        'dark' => __('تیره', 'messengernotifier'),
    );

    $templates = array();
    foreach ($labels as $key => $label) {
        $templates[$key] = array(
            'label' => $label,
            'css'   => MNI_FREE_URL . 'assets/css/forms/' . $key . '.css',
        );
    }

    return apply_filters('mni_form_templates', $templates);
}

/**
 * Render the anonymous message form.
 *
 * @return string Form HTML
 */
function mni_render_anonymous_form() {
    $templates = mni_get_form_templates();
    $template  = mni_get_setting('form_template', 'default');

    // The saved template may belong to an add-on that is no longer active.
    if (!isset($templates[$template])) {
        $template = 'default';
    }

    if (!empty($templates[$template]['css'])) {
        wp_enqueue_style(
            'mni-form-' . $template,
            $templates[$template]['css'],
            array(),
            MNI_FREE_VERSION
        );
    }

    $notices = array(
        'sent'  => __('پیام شما ارسال شد.', 'messengernotifier'),
        'empty' => __('متن پیام را بنویسید.', 'messengernotifier'),
        'wait'  => __('لطفاً یک دقیقه دیگر دوباره تلاش کنید.', 'messengernotifier'),
        'error' => __('ارسال پیام ناموفق بود.', 'messengernotifier'),
    );
    $status = isset($_GET['mni_form']) ? sanitize_key(wp_unslash($_GET['mni_form'])) : '';

    ob_start();
    ?>
    <div class="mni-form mni-form--<?php echo esc_attr($template); ?>">
        <?php if (isset($notices[$status])) : ?>
            <p class="mni-form__notice mni-form__notice--<?php echo esc_attr($status); ?>" role="status">
                <?php echo esc_html($notices[$status]); ?>
            </p>
        <?php endif; ?>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="mni_anonymous_message">
            <input type="hidden" name="mni_redirect" value="<?php echo esc_url(get_permalink()); ?>">
            <?php wp_nonce_field('mni_anonymous_message', 'mni_nonce'); ?>

            <p class="mni-form__field">
                <label><?php esc_html_e('پیام شما', 'messengernotifier'); ?>
                    <textarea class="mni-form__textarea" name="mni_message" rows="6" required></textarea>
                </label>
            </p>

            <?php // Honeypot: hidden from people, often filled by bots. ?>
            <p class="mni-form__extra" style="display:none" aria-hidden="true">
                <input type="text" name="mni_website" tabindex="-1" autocomplete="off">
            </p>

            <?php do_action('mni_form_fields', $template); ?>

            <p class="mni-form__actions">
                <button type="submit" class="mni-form__button"><?php esc_html_e('ارسال', 'messengernotifier'); ?></button>
            </p>
        </form>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Handle the submitted form, then redirect back to the form page.
 *
 * @return void
 */
function mni_handle_anonymous_message() {
    if (!isset($_POST['mni_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mni_nonce'])), 'mni_anonymous_message')) {
        wp_die(esc_html__('بررسی امنیتی ناموفق بود.', 'messengernotifier'), '', array('response' => 403, 'back_link' => true));
    }

    $redirect = isset($_POST['mni_redirect']) ? esc_url_raw(wp_unslash($_POST['mni_redirect'])) : home_url('/');
    $status   = mni_process_anonymous_message();

    wp_safe_redirect(add_query_arg('mni_form', $status, $redirect));
    exit;
}

/**
 * Validate and send the message. The nonce is checked by the caller.
 *
 * @return string Status: 'sent', 'empty', 'wait' or 'error'
 */
function mni_process_anonymous_message() {
    // Bots get a success answer, but nothing is sent.
    if (!empty($_POST['mni_website'])) {
        return 'sent';
    }

    $text = isset($_POST['mni_message']) ? trim(sanitize_textarea_field(wp_unslash($_POST['mni_message']))) : '';
    if ($text === '') {
        return 'empty';
    }

    // One message per minute. Only a salted hash of the IP is kept, for one minute.
    $ip  = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $key = 'mni_form_' . wp_hash($ip);
    if (get_transient($key)) {
        return 'wait';
    }
    set_transient($key, 1, MINUTE_IN_SECONDS);

    $feature_key = 'anonymous_message';

    $data = array(
        '{{message}}'  => $text,
        '{{hashtags}}' => __('#پیام_ناشناس', 'messengernotifier'),
    );
    $data = apply_filters('mni_anonymous_data', $data);

    $template = __("📩 پیام ناشناس جدید\n\n{{message}}\n\n{{hashtags}}", 'messengernotifier');
    $template = apply_filters('mni_message_template', $template, $feature_key);

    $message = mni_build_message($template, $data, $feature_key);
    $result  = mni_send_notification($feature_key, $message);

    return in_array(true, $result, true) ? 'sent' : 'error';
}
