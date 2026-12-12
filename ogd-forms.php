<?php
/*
Plugin Name: OGD Forms
Plugin URI: https://ogrodutit.com/wp-plugins/ogd-forms
Description: The lightweight drag-and-drop form builder for WordPress.
Version: 1.0.7
Author: Ogrodut IT
Author URI: https://ogrodutit.com
Copyright (c) 2026 Ogrodut IT
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: ogd-forms
Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit;
}

define('OGD_FORMS_VERSION', '1.0.7');
define('OGD_FORMS_PATH', plugin_dir_path(__FILE__));
define('OGD_FORMS_URL', plugin_dir_url(__FILE__));

require_once OGD_FORMS_PATH . 'includes/class-ogd-forms-db.php';
require_once OGD_FORMS_PATH . 'includes/class-ogd-forms-admin.php';
require_once OGD_FORMS_PATH . 'includes/class-ogd-forms-renderer.php';
require_once OGD_FORMS_PATH . 'includes/class-ogd-forms-handler.php';

register_activation_hook(__FILE__, 'ogd_forms_migrate_legacy');
register_activation_hook(__FILE__, array('OGD_Forms_DB', 'install'));

add_action('plugins_loaded', 'ogd_forms_bootstrap');

function ogd_forms_migrate_legacy()
{
    global $wpdb;
    OGD_Forms_DB::install();
    $pairs = array(
        $wpdb->prefix . 'formlite_forms' => $wpdb->prefix . 'ogd_forms_forms',
        $wpdb->prefix . 'formlite_entries' => $wpdb->prefix . 'ogd_forms_entries',
    );
    foreach ($pairs as $old => $new) {
        $wpdb->suppress_errors(true);
        $old_rows = $wpdb->get_var("SELECT COUNT(*) FROM $old");
        $wpdb->suppress_errors(false);
        if ($old_rows === null) {
            continue;
        }
        $new_rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM $new");
        if ($new_rows === 0 && (int) $old_rows > 0) {
            $wpdb->query("INSERT INTO $new SELECT * FROM $old");
        }
        if ((int) $wpdb->get_var("SELECT COUNT(*) FROM $new") === (int) $old_rows) {
            $wpdb->query("DROP TABLE IF EXISTS $old");
        }
    }
    if (get_option('ogd_forms_settings') === false && get_option('formlite_settings') !== false) {
        update_option('ogd_forms_settings', get_option('formlite_settings'));
    }
    if (get_option('ogd_forms_db_version') === false && get_option('formlite_db_version') !== false) {
        update_option('ogd_forms_db_version', get_option('formlite_db_version'));
    }
}

function ogd_forms_bootstrap()
{
    OGD_Forms_Admin::init();
    OGD_Forms_Renderer::init();
    OGD_Forms_Handler::init();
}

function ogd_forms_settings()
{
    $defaults = array(
        'spam_provider' => 'none',
        'recaptcha_site_key' => '',
        'recaptcha_secret_key' => '',
        'turnstile_site_key' => '',
        'turnstile_secret_key' => '',
    );
    $saved = get_option('ogd_forms_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return array_merge($defaults, $saved);
}

function ogd_forms_default_messages()
{
    return array(
        'success' => __('Your message has been sent successfully. Thank you!', 'ogd-forms'),
        'validation_error' => __('A few fields need attention. Please check the highlighted fields and try again.', 'ogd-forms'),
        'required' => __('This field cannot be left empty.', 'ogd-forms'),
        'invalid_email' => __('That email address does not look valid.', 'ogd-forms'),
        'invalid_number' => __('Please enter a valid number here.', 'ogd-forms'),
        'spam_failed' => __('Your submission looked like spam and was blocked. Please try again.', 'ogd-forms'),
        'mail_failed' => __('Sorry, your message could not be delivered. Please try again later.', 'ogd-forms'),
        'invalid_form' => __('This form could not be loaded. Please refresh the page and try again.', 'ogd-forms'),
    );
}

function ogd_forms_form_messages($form_settings)
{
    $stored = isset($form_settings['messages']) && is_array($form_settings['messages']) ? $form_settings['messages'] : array();
    if ((!isset($stored['success']) || $stored['success'] === '') && isset($form_settings['success_message']) && $form_settings['success_message'] !== '') {
        $stored['success'] = $form_settings['success_message'];
    }
    $messages = ogd_forms_default_messages();
    foreach ($messages as $key => $default) {
        if (isset($stored[$key]) && $stored[$key] !== '') {
            $messages[$key] = $stored[$key];
        }
    }
    return $messages;
}

function ogd_forms_field_types()
{
    return array(
        'text' => __('Text', 'ogd-forms'),
        'email' => __('Email', 'ogd-forms'),
        'number' => __('Number', 'ogd-forms'),
        'textarea' => __('Textarea', 'ogd-forms'),
        'select' => __('Dropdown', 'ogd-forms'),
        'checkbox' => __('Checkboxes', 'ogd-forms'),
        'radio' => __('Radio Buttons', 'ogd-forms'),
    );
}
