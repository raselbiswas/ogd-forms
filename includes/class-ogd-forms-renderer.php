<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Forms_Renderer
{
    private static $rendered = false;

    public static function init()
    {
        add_shortcode('ogd-forms', array(__CLASS__, 'shortcode'));
        add_shortcode('formlite', array(__CLASS__, 'shortcode'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'maybe_enqueue'));
    }

    public static function maybe_enqueue()
    {
        global $post;
        if (is_a($post, 'WP_Post') && (has_shortcode($post->post_content, 'ogd-forms') || has_shortcode($post->post_content, 'formlite'))) {
            self::enqueue_assets();
        }
    }

    private static function enqueue_assets()
    {
        wp_enqueue_style('ogd-forms-frontend', OGD_FORMS_URL . 'assets/css/frontend.css', array(), OGD_FORMS_VERSION);
        wp_enqueue_script('ogd-forms-frontend', OGD_FORMS_URL . 'assets/js/frontend.js', array(), OGD_FORMS_VERSION, true);
        wp_localize_script('ogd-forms-frontend', 'ogdFormsAjax', array(
            'url' => admin_url('admin-ajax.php'),
        ));

        $settings = ogd_forms_settings();
        wp_localize_script('ogd-forms-frontend', 'ogdFormsSpam', array(
            'recaptchaSiteKey' => $settings['spam_provider'] === 'recaptcha_v3' ? $settings['recaptcha_site_key'] : '',
        ));

        if ($settings['spam_provider'] === 'recaptcha_v3' && $settings['recaptcha_site_key'] !== '') {
            wp_enqueue_script('ogd-forms-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . urlencode($settings['recaptcha_site_key']), array(), null, true);
        } elseif ($settings['spam_provider'] === 'recaptcha_v2' && $settings['recaptcha_site_key'] !== '') {
            wp_enqueue_script('ogd-forms-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), null, true);
        } elseif ($settings['spam_provider'] === 'turnstile' && $settings['turnstile_site_key'] !== '') {
            wp_enqueue_script('ogd-forms-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true);
        }
    }

    public static function shortcode($atts)
    {
        $atts = shortcode_atts(array('id' => 0), $atts, 'ogd-forms');
        $form_id = (int) $atts['id'];
        if ($form_id <= 0) {
            return '';
        }
        $form = OGD_Forms_DB::get_form($form_id);
        if (!$form) {
            return '';
        }
        if (!self::$rendered) {
            self::enqueue_assets();
            self::$rendered = true;
        }

        $fields = json_decode($form->fields, true);
        if (!is_array($fields)) {
            $fields = array();
        }
        $form_settings = json_decode($form->settings, true);
        if (!is_array($form_settings)) {
            $form_settings = array();
        }
        $button_text = isset($form_settings['button_text']) && $form_settings['button_text'] !== '' ? $form_settings['button_text'] : __('Send', 'ogd-forms');
        $wrapper_class = '';
        if (isset($form_settings['wrapper_class']) && $form_settings['wrapper_class'] !== '') {
            $classes = preg_split('/\s+/', trim($form_settings['wrapper_class']));
            $clean = array();
            foreach ($classes as $cls) {
                $cls = sanitize_html_class($cls);
                if ($cls !== '') {
                    $clean[] = $cls;
                }
            }
            $wrapper_class = implode(' ', $clean);
        }
        $settings = ogd_forms_settings();

        ob_start();
        ?>
        <form class="ogd-forms-form<?php echo $wrapper_class !== '' ? ' ' . esc_attr($wrapper_class) : ''; ?>" method="post" data-form-id="<?php echo esc_attr($form_id); ?>" data-spam="<?php echo esc_attr($settings['spam_provider']); ?>" novalidate>
            <?php foreach ($fields as $field) : ?>
                <?php echo self::render_field($field); ?>
            <?php endforeach; ?>
            <div class="ogd-forms-hp" aria-hidden="true">
                <label><?php esc_html_e('Leave this field empty', 'ogd-forms'); ?>
                    <input type="text" name="ogd_forms_hp_website" tabindex="-1" autocomplete="off" value="">
                </label>
            </div>
            <?php if ($settings['spam_provider'] === 'recaptcha_v2' && $settings['recaptcha_site_key'] !== '') : ?>
                <div class="ogd-forms-field">
                    <div class="g-recaptcha" data-sitekey="<?php echo esc_attr($settings['recaptcha_site_key']); ?>"></div>
                    <p class="ogd-forms-error" data-error-for="spam"></p>
                </div>
            <?php elseif ($settings['spam_provider'] === 'turnstile' && $settings['turnstile_site_key'] !== '') : ?>
                <div class="ogd-forms-field">
                    <div class="cf-turnstile" data-sitekey="<?php echo esc_attr($settings['turnstile_site_key']); ?>"></div>
                    <p class="ogd-forms-error" data-error-for="spam"></p>
                </div>
            <?php endif; ?>
            <input type="hidden" name="ogd_forms_nonce" value="<?php echo esc_attr(wp_create_nonce('ogd_forms_submit_' . $form_id)); ?>">
            <div class="ogd-forms-actions">
                <button type="submit" class="ogd-forms-submit"><?php echo esc_html($button_text); ?></button>
            </div>
            <p class="ogd-forms-message" role="status"></p>
        </form>
        <?php
        return ob_get_clean();
    }

    private static function render_field($field)
    {
        $id = isset($field['id']) ? $field['id'] : '';
        $type = isset($field['type']) ? $field['type'] : 'text';
        $label = isset($field['label']) ? $field['label'] : '';
        $required = !empty($field['required']);
        $placeholder = isset($field['placeholder']) ? $field['placeholder'] : '';
        $options = isset($field['options']) && is_array($field['options']) ? $field['options'] : array();
        $default_value = isset($field['default_value']) ? $field['default_value'] : '';
        $default_option = isset($field['default_option']) ? $field['default_option'] : '';
        $name = 'data[' . $id . ']';
        $input_id = 'ogd-forms-' . $id . '-' . wp_rand(100, 999);

        ob_start();
        ?>
        <div class="ogd-forms-field ogd-forms-field-<?php echo esc_attr($type); ?>">
            <label class="ogd-forms-label" for="<?php echo esc_attr($input_id); ?>">
                <?php echo esc_html($label); ?>
                <?php if ($required) : ?><span class="ogd-forms-required" aria-hidden="true">*</span><?php endif; ?>
            </label>
            <?php if ($type === 'textarea') : ?>
                <textarea id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($name); ?>" rows="5" placeholder="<?php echo esc_attr($placeholder); ?>" <?php echo $required ? 'required' : ''; ?>><?php echo esc_textarea($default_value); ?></textarea>
            <?php elseif ($type === 'select') : ?>
                <select id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($name); ?>" <?php echo $required ? 'required' : ''; ?>>
                    <?php if ($placeholder !== '') : ?>
                        <option value=""><?php echo esc_html($placeholder); ?></option>
                    <?php endif; ?>
                    <?php foreach ($options as $option) : ?>
                        <option value="<?php echo esc_attr($option); ?>" <?php selected($default_option, $option); ?>><?php echo esc_html($option); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($type === 'checkbox' || $type === 'radio') : ?>
                <div class="ogd-forms-choices" id="<?php echo esc_attr($input_id); ?>">
                    <?php foreach ($options as $i => $option) : ?>
                        <label class="ogd-forms-choice">
                            <input type="<?php echo esc_attr($type); ?>" name="<?php echo esc_attr($name . ($type === 'checkbox' ? '[]' : '')); ?>" value="<?php echo esc_attr($option); ?>" <?php echo $type === 'radio' ? checked($default_option, $option, false) : ''; ?>>
                            <?php echo esc_html($option); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <input id="<?php echo esc_attr($input_id); ?>" type="<?php echo esc_attr($type); ?>" name="<?php echo esc_attr($name); ?>" placeholder="<?php echo esc_attr($placeholder); ?>" value="<?php echo esc_attr($default_value); ?>" <?php echo $required ? 'required' : ''; ?>>
            <?php endif; ?>
            <p class="ogd-forms-error" data-error-for="<?php echo esc_attr($id); ?>"></p>
        </div>
        <?php
        return ob_get_clean();
    }
}
