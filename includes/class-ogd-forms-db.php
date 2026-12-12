<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Forms_DB
{
    public static function install()
    {
        global $wpdb;

        $charset = $wpdb->get_charset_collate();
        $forms = $wpdb->prefix . 'ogd_forms_forms';
        $entries = $wpdb->prefix . 'ogd_forms_entries';

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql_forms = "CREATE TABLE $forms (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL DEFAULT '',
            fields longtext NOT NULL,
            settings longtext NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset;";

        $sql_entries = "CREATE TABLE $entries (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            form_id bigint(20) unsigned NOT NULL,
            data longtext NOT NULL,
            ip varchar(100) NOT NULL DEFAULT '',
            user_agent text NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY form_id (form_id)
        ) $charset;";

        dbDelta($sql_forms);
        dbDelta($sql_entries);

        update_option('ogd_forms_db_version', OGD_FORMS_VERSION);
    }

    public static function get_forms()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ogd_forms_forms';
        return $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC");
    }

    public static function get_form($id)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ogd_forms_forms';
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));
    }

    public static function save_form($title, $fields, $settings, $id = 0)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ogd_forms_forms';
        $data = array(
            'title' => $title,
            'fields' => wp_json_encode($fields),
            'settings' => wp_json_encode($settings),
            'updated_at' => current_time('mysql'),
        );
        if ($id > 0) {
            $result = $wpdb->update($table, $data, array('id' => $id));
            return $result === false ? false : $id;
        }
        $data['created_at'] = current_time('mysql');
        $result = $wpdb->insert($table, $data);
        if ($result === false) {
            return false;
        }
        return (int) $wpdb->insert_id;
    }

    public static function delete_form($id)
    {
        global $wpdb;
        $wpdb->delete($wpdb->prefix . 'ogd_forms_forms', array('id' => $id));
        $wpdb->delete($wpdb->prefix . 'ogd_forms_entries', array('form_id' => $id));
    }

    public static function add_entry($form_id, $data, $ip, $user_agent)
    {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'ogd_forms_entries',
            array(
                'form_id' => $form_id,
                'data' => wp_json_encode($data),
                'ip' => $ip,
                'user_agent' => $user_agent,
                'created_at' => current_time('mysql'),
            )
        );
        return (int) $wpdb->insert_id;
    }

    public static function get_entries($form_id = 0, $per_page = 15, $page = 1, $search = '')
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ogd_forms_entries';
        $offset = ($page - 1) * $per_page;
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            if ($form_id > 0) {
                return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE form_id = %d AND data LIKE %s ORDER BY id DESC LIMIT %d OFFSET %d", $form_id, $like, $per_page, $offset));
            }
            return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE data LIKE %s ORDER BY id DESC LIMIT %d OFFSET %d", $like, $per_page, $offset));
        }
        if ($form_id > 0) {
            return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE form_id = %d ORDER BY id DESC LIMIT %d OFFSET %d", $form_id, $per_page, $offset));
        }
        return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset));
    }

    public static function count_entries($form_id = 0, $search = '')
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ogd_forms_entries';
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            if ($form_id > 0) {
                return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE form_id = %d AND data LIKE %s", $form_id, $like));
            }
            return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE data LIKE %s", $like));
        }
        if ($form_id > 0) {
            return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE form_id = %d", $form_id));
        }
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
    }

    public static function get_entry($id)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ogd_forms_entries';
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));
    }

    public static function delete_entry($id)
    {
        global $wpdb;
        $wpdb->delete($wpdb->prefix . 'ogd_forms_entries', array('id' => $id));
    }
}
