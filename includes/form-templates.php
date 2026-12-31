<?php
/**
 * Form templates of the anonymous message form, used by the site and the admin.
 *
 * @package MniFree
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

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

    // Sorted after the filter, so templates of add-ons are sorted too.
    return mni_sort_form_templates(apply_filters('mni_form_templates', $templates));
}

/**
 * Sort the templates: 'default' first, then by translated label.
 *
 * @param array $templates Template key => definition
 * @return array
 */
function mni_sort_form_templates($templates) {
    // Collator (PHP intl) knows the alphabet order of each language.
    $collator = class_exists('Collator') ? new Collator(determine_locale()) : null;

    uksort($templates, function ($a, $b) use ($templates, $collator) {
        if ($a === 'default' || $b === 'default') {
            return ($b === 'default') <=> ($a === 'default');
        }

        $label_a = $templates[$a]['label'];
        $label_b = $templates[$b]['label'];

        return $collator
            ? (int) $collator->compare($label_a, $label_b)
            : strnatcasecmp(mni_sort_key($label_a), mni_sort_key($label_b));
    });

    return $templates;
}

/**
 * Fix the order of Persian letters when PHP intl is not available,
 * because their Unicode order differs from the alphabet.
 *
 * @param string $label Label
 * @return string Value used only for comparing
 */
function mni_sort_key($label) {
    // "\u{06FF}" places a letter right after its base letter.
    return strtr($label, array(
        'پ' => "ب\u{06FF}",
        'چ' => "ج\u{06FF}",
        'ژ' => "ز\u{06FF}",
        'ک' => 'ك',
        'گ' => "ك\u{06FF}",
        'ه' => "و\u{06FF}",
        'ی' => 'ي',
    ));
}

/**
 * Get the key of the selected template.
 * Falls back to 'default' if the saved one no longer exists,
 * e.g. when the add-on that registered it is deactivated.
 *
 * @return string
 */
function mni_get_selected_form_template() {
    $template = mni_get_setting('form_template', 'default');
    return array_key_exists($template, mni_get_form_templates()) ? $template : 'default';
}
