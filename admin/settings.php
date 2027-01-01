<?php
/**
 * settings page
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

function mni_add_admin_menu() {
    add_menu_page(
        __('تنظیمات پیام‌رسان من', 'messengernotifier'),
        __('پیام‌رسان من', 'messengernotifier'),
        'manage_options',
        'mni-settings',
        'mni_render_settings_page',
        'dashicons-email-alt',
        30
    );

    // Rename the first submenu item of the plugin menu.
    add_submenu_page(
        'mni-settings',
        __('تنظیمات', 'messengernotifier'),
        __('تنظیمات', 'messengernotifier'),
        'manage_options',
        'mni-settings',
        'mni_render_settings_page'
    );

    // hooks to add submenu
    do_action( 'mni_admin_submenu' );
}
add_action('admin_menu', 'mni_add_admin_menu');

function mni_register_settings() {
    register_setting('mni_settings_group', 'mni_settings', 'mni_sanitize_settings');
}
add_action('admin_init', 'mni_register_settings');

/**
 * sanitizing settings before save
 */
function mni_sanitize_settings($input) {
    $output = get_option(MNI_SETTINGS, array());
    $output = is_array($output) ? $output : array();

    if (!is_array($input)) {
        return $output;
    }

    foreach (array_keys(mni_get_messengers()) as $key) {
        if (!isset($input['messengers'][$key])) {
            continue;
        }
        $data = $input['messengers'][$key];
        $output['messengers'][$key] = array(
            'enabled'   => !empty($data['enabled']) ? 1 : 0,
            'bot_token' => sanitize_text_field(isset($data['bot_token']) ? $data['bot_token'] : ''),
            'chat_id'   => sanitize_text_field(isset($data['chat_id']) ? $data['chat_id'] : ''),
        );
    }

    foreach (mni_get_features() as $key => $feature) {
        // تنظیمات ویژگی‌هایی که در فرم نیستند حفظ می‌شود
        if (!mni_is_hook_available($feature['hook'])) {
            continue;
        }
        $output['features'][$key]['enabled'] = !empty($input['features'][$key]['enabled']) ? 1 : 0;
    }

    $output = mni_sanitize_form_settings($output, $input);

    return $output;
}

/**
 * theme information of each category (color and icon)
 */
function mni_get_category_style($category) {
    $styles = array(
        'core'        => array('icon' => '🛠️', 'color' => '#0073aa'),
        'woocommerce' => array('icon' => '🛒', 'color' => '#7f54b3'),
        'rankmath'    => array('icon' => '📈', 'color' => '#4a90e2'),
        'wordfence'   => array('icon' => '🛡️', 'color' => '#d32f2f'),
    );

    return isset($styles[$category]) ? $styles[$category] : array('icon' => '📌', 'color' => '#555');
}

/**
 * group features by category
 */
function mni_group_features_by_category($features) {
    $grouped = array();
    foreach ($features as $key => $feature) {
        $category = isset($feature['category']) ? $feature['category'] : 'other';
        $grouped[$category][$key] = $feature;
    }
    return $grouped;
}

/**
 * only return features which their hook is available
 */
function mni_filter_available_features($features) {
    $available = array();
    foreach ($features as $key => $feature) {
        if (mni_is_hook_available($feature['hook'])) {
            $available[$key] = $feature;
        }
    }
    return $available;
}
/**
 * Get the title of a feature category.
 *
 * @param string $category Category key
 * @return string
 */
function mni_get_category_label($category) {
    $labels = apply_filters('mni_category_labels', array(
        'core'        => __('وردپرس', 'messengernotifier'),
        'woocommerce' => __('ووکامرس', 'messengernotifier'),
    ));

    return isset($labels[$category]) ? $labels[$category] : $category;
}

/**
 * Load the styles and scripts of the settings page only.
 *
 * @param string $hook Current admin page
 * @return void
 */
function mni_enqueue_settings_assets($hook) {
    if ($hook !== 'toplevel_page_mni-settings') {
        return;
    }

    wp_enqueue_style('mni-admin-style', MNI_FREE_URL . 'assets/css/admin.css', array(), MNI_FREE_VERSION);
    wp_enqueue_script('mni-admin-script', MNI_FREE_URL . 'assets/js/admin.js', array('jquery'), MNI_FREE_VERSION, true);
}
add_action('admin_enqueue_scripts', 'mni_enqueue_settings_assets');

/**
 * Display the settings page with tabs.
 * All tabs are in one form, so saving keeps the values of every tab.
 *
 * @return void
 */
function mni_render_settings_page() {
    $messengers = mni_get_messengers();
    $features   = mni_get_features();    //all features
    $features   = mni_filter_available_features($features); // only available features
    $grouped    = mni_group_features_by_category($features);

    // order display categories
    $order = array('core', 'woocommerce', 'rankmath', 'wordfence');
    $sorted = array();
    foreach ($order as $cat) {
        if (isset($grouped[$cat])) {
            $sorted[$cat] = $grouped[$cat];
            unset($grouped[$cat]);
        }
    }
    foreach ($grouped as $cat => $feat) {
        $sorted[$cat] = $feat;
    }

    // Add-ons add a tab here and print it on 'mni_settings_tab_{key}'.
    $tabs = apply_filters('mni_settings_tabs', array(
        'messengers' => __('پیام‌رسان‌ها', 'messengernotifier'),
        'features'   => __('اعلان‌ها', 'messengernotifier'),
        'form'       => __('فرم پیام ناشناس', 'messengernotifier'),
    ));
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('تنظیمات پیام‌رسان من', 'messengernotifier'); ?></h1>
        <p class="description" style="font-size:14px;">
            <?php echo esc_html__('با ما سریع‌تر از اتفاقات سایت‌تون مطلع بشوید 🏎', 'messengernotifier'); ?>
        </p>

        <?php if (isset($_GET['settings-updated'])): ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e('تنظیمات با موفقیت ذخیره شد.', 'messengernotifier'); ?></p>
            </div>
        <?php endif; ?>

        <h2 class="nav-tab-wrapper mni-tabs">
            <?php foreach ($tabs as $tab => $label): ?>
                <a href="#<?php echo esc_attr($tab); ?>" class="nav-tab" data-tab="<?php echo esc_attr($tab); ?>">
                    <?php echo esc_html($label); ?>
                </a>
            <?php endforeach; ?>
        </h2>

        <form method="post" action="options.php">
            <?php settings_fields('mni_settings_group'); ?>

            <div class="mni-tab-panel" data-tab="messengers">
            <!-- ==================== messengers ==================== -->
            <div class="mni-section" style="background:#fff; border:1px solid #ccd0d4; padding:20px; margin:20px 0; border-radius:4px;">
                <h2 style="margin-top:0;"><?php esc_html_e('📡 پیام‌رسان‌ها', 'messengernotifier'); ?></h2>
                <p class="description"><?php esc_html_e('اعلان‌ها به اولین پیام‌رسان فعال ارسال می‌شوند.', 'messengernotifier'); ?></p>
                
                <table class="form-table">
                    <?php foreach ($messengers as $key => $messenger): ?>
                        <tr>
                            <th scope="row" style="width:150px;">
                                <label>
                                    <input type="checkbox" 
                                           name="mni_settings[messengers][<?php echo esc_attr($key); ?>][enabled]" 
                                           value="1" 
                                           <?php checked(mni_get_setting("messengers.{$key}.enabled", 0), 1); ?> />
                                    <strong><?php echo esc_html($messenger['label']); ?></strong>
                                </label>
                            </th>
                            <td>
                                <input type="password" autocomplete="new-password"
                                       name="mni_settings[messengers][<?php echo esc_attr($key); ?>][bot_token]" 
                                       value="<?php echo esc_attr(mni_get_setting("messengers.{$key}.bot_token", '')); ?>" 
                                       class="regular-text" dir="ltr" 
                                       placeholder="<?php esc_attr_e('توکن ربات', 'messengernotifier'); ?>" />
                                <br><br>
                                <input type="text" 
                                       name="mni_settings[messengers][<?php echo esc_attr($key); ?>][chat_id]" 
                                       value="<?php echo esc_attr(mni_get_setting("messengers.{$key}.chat_id", '')); ?>" 
                                       class="regular-text" dir="ltr" 
                                       placeholder="<?php esc_attr_e('شناسه چت', 'messengernotifier'); ?>" />
                                <p class="description">
                                    <?php if ($key === 'bale'): ?>
                                        🔗 <a href="https://ble.ir/botfather" target="_blank"><?php esc_html_e('دریافت توکن از BotFather بله', 'messengernotifier'); ?></a>
                                    <?php elseif ($key === 'eitaa'): ?>
                                        🔗 <a href="https://eitaayar.ir" target="_blank"><?php esc_html_e('دریافت توکن از پنل ایتا', 'messengernotifier'); ?></a>
                                    <?php endif; ?>
                                </p>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                
                <button type="button" id="mni_test_connection" class="button button-secondary">
                    <?php esc_html_e('🧪 تست اتصال', 'messengernotifier'); ?>
                </button>
                <span id="mni_test_result" style="margin-right:10px; display:none;"></span>
            </div>
            </div>

            <div class="mni-tab-panel" data-tab="features">
            <!-- ==================== categorize features ==================== -->
            <?php if (empty($sorted)): ?>
                <p><?php esc_html_e('هیچ ویژگی قابل استفاده‌ای یافت نشد.', 'messengernotifier'); ?></p>
            <?php else: ?>
                <?php foreach ($sorted as $category => $cat_features): 
                    $style = mni_get_category_style($category);
                    $total = count($cat_features);
                    $desc_parts = array();
                    $desc_parts[] = sprintf(__('%d ویژگی', 'messengernotifier'), $total);
                    ?>
                    <div class="mni-category-section" style="background:#fff; border:1px solid #ccd0d4; padding:20px; margin:20px 0; border-radius:4px; border-right:4px solid <?php echo esc_attr($style['color']); ?>;">
                        <h2 style="margin-top:0; color:<?php echo esc_attr($style['color']); ?>;">
                            <?php echo esc_html($style['icon'] . ' ' . mni_get_category_label($category)); ?>
                        </h2>
                        <p class="description" style="margin-bottom:15px;"><?php echo esc_html(implode(' ', $desc_parts)); ?></p>
                        
                        <?php foreach ($cat_features as $feature_key => $feature): 
                            // filter hook for features checkbox attributes
                            $box_attributes = apply_filters('mni_feature_box_attributes', array(
                                'class' => 'mni-feature-box',
                                'style' => 'background:#f8f9fa; border:1px solid #e2e4e7; padding:15px; margin:10px 0; border-radius:4px;',
                            ), $feature_key, $feature);

                            $attr_string = '';
                            foreach ($box_attributes as $attr => $value) {
                                $attr_string .= esc_attr($attr) . '="' . esc_attr($value) . '" ';
                            }
                            ?>
                            <div <?php echo $attr_string; ?>>
                                <h3 style="margin-top:0; display:flex; align-items:center; gap:10px;">
                                    <label style="flex:1;">
                                        <input type="checkbox" 
                                               name="mni_settings[features][<?php echo esc_attr($feature_key); ?>][enabled]" 
                                               value="1" 
                                               <?php checked(mni_get_setting("features.{$feature_key}.enabled", 0), 1); ?> />
                                        <?php echo esc_html($feature['label']); ?>
                                    </label>
                                    <?php 
                                    /**
                                     * Action: mni_feature_label_extra
                                     */
                                    do_action('mni_feature_label_extra', $feature_key, $feature);
                                    ?>
                                </h3>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            </div>

            <div class="mni-tab-panel" data-tab="form">
                <?php mni_render_form_settings(); ?>
            </div>

            <?php foreach (array_diff(array_keys($tabs), array('messengers', 'features', 'form')) as $tab): ?>
                <div class="mni-tab-panel" data-tab="<?php echo esc_attr($tab); ?>">
                    <?php do_action('mni_settings_tab_' . $tab); ?>
                </div>
            <?php endforeach; ?>

            <?php submit_button(); ?>
        </form>

        <input type="hidden" id="mni_ajax_nonce" value="<?php echo esc_attr(wp_create_nonce('mni_test_connection_nonce')); ?>">
    </div>
    <?php
}
