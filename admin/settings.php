<?php
/**
 * صفحه تنظیمات افزونه (نسخه رایگان)
 * هیچ کدی از نسخه پرو در این فایل وجود ندارد.
 *
 * @package MniFree
 */

if (!defined('ABSPATH')) {
    exit;
}

function mni_add_admin_menu() {
    add_menu_page(
        __('تنظیمات پیام‌رسان من', 'mni-free'),
        __('پیام‌رسان من', 'mni-free'),
        'manage_options',
        'mni-settings',
        'mni_render_settings_page',
        'dashicons-email-alt',
        30
    );

    add_submenu_page(
        'mni_settings',
        __( 'settings', 'messenger-notifier' ),
        __( 'settings', 'messenger-notifier' ),
        'manage_options', 'mni-settings',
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

function mni_sanitize_settings($input) {
    $current = mni_get_all_settings();
    $output  = array();

    if (isset($input['messengers']) && is_array($input['messengers'])) {
        $allowed_messengers = array_keys(mni_get_messengers());
        foreach ($input['messengers'] as $key => $data) {
            if (in_array($key, $allowed_messengers)) {
                $output['messengers'][$key] = array(
                    'enabled'   => isset($data['enabled']) ? 1 : 0,
                    'bot_token' => sanitize_text_field(isset($data['bot_token']) ? $data['bot_token'] : ''),
                    'chat_id'   => sanitize_text_field(isset($data['chat_id']) ? $data['chat_id'] : ''),
                );
            }
        }
    }

    if (isset($input['features']) && is_array($input['features'])) {
        $all_features = mni_get_features();
        $all_roles    = array_keys(wp_roles()->get_names());

        foreach ($input['features'] as $feature_key => $data) {
            if (isset($all_features[$feature_key])) {
                $output['features'][$feature_key]['enabled'] = isset($data['enabled']) ? 1 : 0;
                $output['features'][$feature_key]['channels'] = array();
                if (isset($data['channels']) && is_array($data['channels'])) {
                    $allowed = array_keys(mni_get_messengers());
                    foreach ($data['channels'] as $ch) {
                        if (in_array($ch, $allowed)) {
                            $output['features'][$feature_key]['channels'][] = sanitize_text_field($ch);
                        }
                    }
                }
                $output['features'][$feature_key]['roles'] = array();
                if (isset($data['roles']) && is_array($data['roles'])) {
                    foreach ($all_roles as $role_key) {
                        $output['features'][$feature_key]['roles'][$role_key] =
                            isset($data['roles'][$role_key]) ? 1 : 0;
                    }
                }
            }
        }
    }

    return array_merge($current, $output);
}

/**
 * اطلاعات ظاهری هر دسته (آیکون و رنگ)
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
 * گروه‌بندی ویژگی‌ها بر اساس category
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
 * فقط ویژگی‌هایی را برمی‌گرداند که hook آنها در دسترس است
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

function mni_render_settings_page() {
    $messengers = mni_get_messengers();
    $features   = mni_get_features();               // همه ویژگی‌ها (رایگان + پرو)
    $features   = mni_filter_available_features($features); // فقط ویژگی‌های در دسترس
    $grouped    = mni_group_features_by_category($features);

    // ترتیب نمایش دلخواه دسته‌ها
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

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('تنظیمات پیام‌رسان من', 'mni-free'); ?></h1>
        <p class="description" style="font-size:14px;">
            <?php echo esc_html__('با ما سریع‌تر از اتفاقات سایت‌تون مطلع بشوید 🏎', 'mni-free'); ?>
        </p>

        <?php if (isset($_GET['settings-updated'])): ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e('تنظیمات با موفقیت ذخیره شد.', 'mni-free'); ?></p>
            </div>
        <?php endif; ?>

        <form method="post" action="options.php">
            <?php settings_fields('mni_settings_group'); ?>

            <!-- ==================== پیام‌رسان‌ها ==================== -->
            <div class="mni-section" style="background:#fff; border:1px solid #ccd0d4; padding:20px; margin:20px 0; border-radius:4px;">
                <h2 style="margin-top:0;"><?php esc_html_e('📡 پیام‌رسان‌ها', 'mni-free'); ?></h2>
                <p class="description"><?php esc_html_e('اعلان‌ها به طور خودکار به همه پیام‌رسان‌های فعال ارسال می‌شوند.', 'mni-free'); ?></p>
                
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
                                <input type="text" 
                                       name="mni_settings[messengers][<?php echo esc_attr($key); ?>][bot_token]" 
                                       value="<?php echo esc_attr(mni_get_setting("messengers.{$key}.bot_token", '')); ?>" 
                                       class="regular-text" dir="ltr" 
                                       placeholder="<?php esc_attr_e('توکن ربات', 'mni-free'); ?>" />
                                <br><br>
                                <input type="text" 
                                       name="mni_settings[messengers][<?php echo esc_attr($key); ?>][chat_id]" 
                                       value="<?php echo esc_attr(mni_get_setting("messengers.{$key}.chat_id", '')); ?>" 
                                       class="regular-text" dir="ltr" 
                                       placeholder="<?php esc_attr_e('شناسه چت', 'mni-free'); ?>" />
                                <p class="description">
                                    <?php if ($key === 'bale'): ?>
                                        🔗 <a href="https://ble.ir/botfather" target="_blank"><?php esc_html_e('دریافت توکن از BotFather بله', 'mni-free'); ?></a>
                                    <?php elseif ($key === 'eitaa'): ?>
                                        🔗 <a href="https://eitaayar.ir" target="_blank"><?php esc_html_e('دریافت توکن از پنل ایتا', 'mni-free'); ?></a>
                                    <?php endif; ?>
                                </p>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                
                <button type="button" id="mni_test_connection" class="button button-secondary">
                    <?php esc_html_e('🧪 تست اتصال', 'mni-free'); ?>
                </button>
                <span id="mni_test_result" style="margin-right:10px; display:none;"></span>
            </div>

            <!-- ==================== ویژگی‌ها (دسته‌بندی هوشمند) ==================== -->
            <?php if (empty($sorted)): ?>
                <p><?php esc_html_e('هیچ ویژگی قابل استفاده‌ای یافت نشد.', 'mni-free'); ?></p>
            <?php else: ?>
                <?php foreach ($sorted as $category => $cat_features): 
                    $style = mni_get_category_style($category);
                    $total = count($cat_features);
                    $desc_parts = array();
                    $desc_parts[] = sprintf(__('%d ویژگی', 'mni-free'), $total);
                    ?>
                    <div class="mni-category-section" style="background:#fff; border:1px solid #ccd0d4; padding:20px; margin:20px 0; border-radius:4px; border-right:4px solid <?php echo esc_attr($style['color']); ?>;">
                        <h2 style="margin-top:0; color:<?php echo esc_attr($style['color']); ?>;">
                            <?php echo esc_html($style['icon'] . ' ' . $category); ?>
                        </h2>
                        <p class="description" style="margin-bottom:15px;"><?php echo esc_html(implode(' ', $desc_parts)); ?></p>
                        
                        <?php foreach ($cat_features as $feature_key => $feature): 
                            // فیلتر برای تعیین صفات باکس ویژگی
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
                                     * نسخه پرو می‌تواند نشان PRO یا سایر اطلاعات را اضافه کند.
                                     */
                                    do_action('mni_feature_label_extra', $feature_key, $feature);
                                    ?>
                                </h3>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php submit_button(); ?>
        </form>
    </div>
    <?php
	// بارگذاری CSS و JS
wp_enqueue_style(
    'mni-admin-style',
    MNI_FREE_URL . 'assets/css/admin.css',
    array(),
    MNI_FREE_VERSION
);

wp_enqueue_script(
    'mni-admin-script',
    MNI_FREE_URL . 'assets/js/admin.js',
    array('jquery'),
    MNI_FREE_VERSION,
    true
);

// nonce برای AJAX
$ajax_nonce = wp_create_nonce('mni_test_connection_nonce');
echo '<input type="hidden" id="mni_ajax_nonce" value="' . esc_attr($ajax_nonce) . '" />';
}