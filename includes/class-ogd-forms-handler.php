<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Forms_Handler
{
    public static function init()
    {
        add_action('wp_ajax_ogd_forms_submit', array(__CLASS__, 'submit'));
        add_action('wp_ajax_nopriv_ogd_forms_submit', array(__CLASS__, 'submit'));
    }

    public static function submit()
    {
        $defaults = ogd_forms_default_messages();
        $form_id = isset($_POST['form_id']) ? (int) $_POST['form_id'] : 0;
        if ($form_id <= 0) {
            wp_send_json_error(array('message' => $defaults['invalid_form']), 400);
        }

        $nonce = isset($_POST['ogd_forms_nonce']) ? sanitize_text_field(wp_unslash($_POST['ogd_forms_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'ogd_forms_submit_' . $form_id)) {
            wp_send_json_error(array('message' => $defaults['invalid_form']), 403);
        }

        if (!empty($_POST['ogd_forms_hp_website'])) {
            wp_send_json_success(array('message' => $defaults['success']));
        }

        $form = OGD_Forms_DB::get_form($form_id);
        if (!$form) {
            wp_send_json_error(array('message' => $defaults['invalid_form']), 404);
        }

        $fields = json_decode($form->fields, true);
        if (!is_array($fields)) {
            $fields = array();
        }
        $form_settings = json_decode($form->settings, true);
        if (!is_array($form_settings)) {
            $form_settings = array();
        }
        $messages = ogd_forms_form_messages($form_settings);

        $raw = isset($_POST['data']) && is_array($_POST['data']) ? wp_unslash($_POST['data']) : array();
        $errors = array();
        $clean = array();

        foreach ($fields as $field) {
            $fid = isset($field['id']) ? $field['id'] : '';
            $type = isset($field['type']) ? $field['type'] : 'text';
            $label = isset($field['label']) ? $field['label'] : $fid;
            $required = !empty($field['required']);
            $value = isset($raw[$fid]) ? $raw[$fid] : '';

            if ($type === 'checkbox') {
                $items = is_array($value) ? array_map('sanitize_text_field', $value) : array();
                $items = array_values(array_filter($items, 'strlen'));
                if ($required && empty($items)) {
                    $errors[$fid] = $messages['required'];
                }
                $clean[$fid] = array('label' => $label, 'value' => $items);
                continue;
            }

            $value = is_array($value) ? '' : (string) $value;

            if ($type === 'email') {
                $value = sanitize_email($value);
                if ($required && $value === '') {
                    $errors[$fid] = $messages['required'];
                } elseif ($value !== '' && !is_email($value)) {
                    $errors[$fid] = $messages['invalid_email'];
                }
            } elseif ($type === 'number') {
                $value = trim($value);
                if ($required && $value === '') {
                    $errors[$fid] = $messages['required'];
                } elseif ($value !== '' && !is_numeric($value)) {
                    $errors[$fid] = $messages['invalid_number'];
                }
            } elseif ($type === 'textarea') {
                $value = sanitize_textarea_field($value);
                if ($required && $value === '') {
                    $errors[$fid] = $messages['required'];
                }
            } else {
                $value = sanitize_text_field($value);
                if ($required && $value === '') {
                    $errors[$fid] = $messages['required'];
                }
            }

            $clean[$fid] = array('label' => $label, 'value' => $value);
        }

        if (!empty($errors)) {
            wp_send_json_error(array('errors' => $errors, 'message' => $messages['validation_error']), 422);
        }

        $spam_error = self::verify_spam($messages['spam_failed']);
        if ($spam_error !== '') {
            wp_send_json_error(array('errors' => array('spam' => $spam_error), 'message' => $spam_error), 422);
        }

        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';

        OGD_Forms_DB::add_entry($form_id, $clean, $ip, $user_agent);
        $sent = self::send_notification($form, $form_settings, $clean);
        if (!$sent) {
            wp_send_json_error(array('message' => $messages['mail_failed']), 500);
        }

        wp_send_json_success(array('message' => $messages['success']));
    }

    private static function verify_spam($spam_message)
    {
        $settings = ogd_forms_settings();
        $provider = $settings['spam_provider'];

        if ($provider === 'recaptcha_v3' || $provider === 'recaptcha_v2') {
            $secret = $settings['recaptcha_secret_key'];
            if ($secret === '') {
                return '';
            }
            $token = '';
            if (!empty($_POST['fl_recaptcha_token'])) {
                $token = sanitize_text_field(wp_unslash($_POST['fl_recaptcha_token']));
            } elseif (!empty($_POST['g-recaptcha-response'])) {
                $token = sanitize_text_field(wp_unslash($_POST['g-recaptcha-response']));
            }
            if ($token === '') {
                return $spam_message;
            }
            $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', array(
                'timeout' => 10,
                'body' => array(
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '',
                ),
            ));
            if (is_wp_error($response)) {
                return '';
            }
            $result = json_decode(wp_remote_retrieve_body($response), true);
            if (empty($result['success'])) {
                return $spam_message;
            }
            if ($provider === 'recaptcha_v3' && isset($result['score']) && (float) $result['score'] < 0.5) {
                return $spam_message;
            }
            return '';
        }

        if ($provider === 'turnstile') {
            $secret = $settings['turnstile_secret_key'];
            if ($secret === '') {
                return '';
            }
            $token = isset($_POST['cf-turnstile-response']) ? sanitize_text_field(wp_unslash($_POST['cf-turnstile-response'])) : '';
            if ($token === '') {
                return $spam_message;
            }
            $response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
                'timeout' => 10,
                'body' => array(
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '',
                ),
            ));
            if (is_wp_error($response)) {
                return '';
            }
            $result = json_decode(wp_remote_retrieve_body($response), true);
            if (empty($result['success'])) {
                return $spam_message;
            }
            return '';
        }

        return '';
    }

    private static function send_notification($form, $form_settings, $clean)
    {
        $to = isset($form_settings['notify_email']) && is_email($form_settings['notify_email']) ? $form_settings['notify_email'] : get_option('admin_email');
        $subject = sprintf(__('New submission: %s', 'ogd-forms'), $form->title);
        $lines = array();
        $reply_to = '';
        foreach ($clean as $item) {
            $value = $item['value'];
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            if ($reply_to === '' && is_email($value)) {
                $reply_to = $value;
            }
            $lines[] = $item['label'] . ': ' . $value;
        }
        $headers = array('Content-Type: text/plain; charset=UTF-8');
        if ($reply_to !== '') {
            $headers[] = 'Reply-To: ' . $reply_to;
        }
        return wp_mail($to, $subject, implode("\n", $lines), $headers);
    }
}
