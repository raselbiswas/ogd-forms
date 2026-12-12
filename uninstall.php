<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}ogd_forms_entries");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}ogd_forms_forms");

delete_option('ogd_forms_settings');
delete_option('ogd_forms_db_version');
