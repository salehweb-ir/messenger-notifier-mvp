<?php
/**
 * Admin settings of the anonymous message form.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add the selected form template to the settings being saved.
 *
 * @param array $output Sanitized settings
 * @param array $input  Submitted settings
 * @return array
 */
function mni_sanitize_form_settings($output, $input) {
    if (isset($input['form_template'])) {
        $template = sanitize_key($input['form_template']);
        // Save only a registered template.
        $output['form_template'] = array_key_exists($template, mni_get_form_templates()) ? $template : 'default';
    }

    return $output;
}

/**
 * Display the form section of the settings page.
 *
 * @return void
 */
function mni_render_form_settings() {
    $selected = mni_get_selected_form_template();
    ?>
    <div class="mni-section" style="background:#fff; border:1px solid #ccd0d4; padding:20px; margin:20px 0; border-radius:4px;">
        <h2 style="margin-top:0;"><?php esc_html_e('📩 فرم پیام ناشناس', 'messengernotifier'); ?></h2>
        <p>
            <label for="mni_form_template"><?php esc_html_e('قالب فرم', 'messengernotifier'); ?></label>
            <select id="mni_form_template" name="mni_settings[form_template]">
                <?php foreach (mni_get_form_templates() as $key => $template): ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($selected, $key); ?>>
                        <?php echo esc_html($template['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p class="description">
            <?php esc_html_e('برای نمایش فرم، این کد کوتاه را در برگه قرار دهید:', 'messengernotifier'); ?>
            <code dir="ltr">[messengernotifier_default_template]</code>
        </p>
    </div>
    <?php
}
