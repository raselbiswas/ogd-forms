<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Forms_Admin
{
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_action('admin_post_ogd_forms_save_form', array(__CLASS__, 'save_form'));
        add_action('admin_post_ogd_forms_delete_form', array(__CLASS__, 'delete_form'));
        add_action('admin_post_ogd_forms_delete_entry', array(__CLASS__, 'delete_entry'));
        add_action('wp_ajax_ogd_forms_entries', array(__CLASS__, 'ajax_entries'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }

    public static function menu()
    {
        add_menu_page(
            __('OGD Forms', 'ogd-forms'),
            __('OGD Forms', 'ogd-forms'),
            'manage_options',
            'ogd-forms',
            array(__CLASS__, 'forms_page'),
            'dashicons-feedback',
            30
        );
        add_submenu_page('ogd-forms', __('All Forms', 'ogd-forms'), __('All Forms', 'ogd-forms'), 'manage_options', 'ogd-forms', array(__CLASS__, 'forms_page'));
        add_submenu_page('ogd-forms', __('Add New Form', 'ogd-forms'), __('Add New', 'ogd-forms'), 'manage_options', 'ogd-forms-builder', array(__CLASS__, 'builder_page'));
        add_submenu_page('ogd-forms', __('Entries', 'ogd-forms'), __('Entries', 'ogd-forms'), 'manage_options', 'ogd-forms-entries', array(__CLASS__, 'entries_page'));
        add_submenu_page('ogd-forms', __('Settings', 'ogd-forms'), __('Settings', 'ogd-forms'), 'manage_options', 'ogd-forms-settings', array(__CLASS__, 'settings_page'));
    }

    public static function enqueue($hook)
    {
        if (strpos($hook, 'ogd-forms') === false) {
            return;
        }
        wp_enqueue_style('ogd-forms-admin', OGD_FORMS_URL . 'assets/css/admin.css', array(), OGD_FORMS_VERSION);
        if (strpos($hook, 'ogd-forms-builder') !== false) {
            wp_enqueue_script('ogd-forms-builder', OGD_FORMS_URL . 'assets/js/admin-builder.js', array(), OGD_FORMS_VERSION, true);
        }
        if (strpos($hook, 'ogd-forms-settings') !== false) {
            wp_enqueue_script('ogd-forms-settings', OGD_FORMS_URL . 'assets/js/admin-settings.js', array(), OGD_FORMS_VERSION, true);
        }
        if (strpos($hook, 'ogd-forms-entries') !== false) {
            wp_enqueue_script('ogd-forms-entries', OGD_FORMS_URL . 'assets/js/admin-entries.js', array(), OGD_FORMS_VERSION, true);
            wp_localize_script('ogd-forms-entries', 'ogdFormsEntries', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ogd_forms_entries'),
            ));
        }
    }

    public static function forms_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $forms = OGD_Forms_DB::get_forms();
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php esc_html_e('Forms', 'ogd-forms'); ?></h1>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-forms-builder')); ?>" class="page-title-action"><?php esc_html_e('Add New', 'ogd-forms'); ?></a>
            <hr class="wp-header-end">
            <?php if (isset($_GET['saved'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Form saved.', 'ogd-forms'); ?></p></div>
            <?php endif; ?>
            <?php if (isset($_GET['deleted'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Form deleted.', 'ogd-forms'); ?></p></div>
            <?php endif; ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Title', 'ogd-forms'); ?></th>
                        <th><?php esc_html_e('Shortcode', 'ogd-forms'); ?></th>
                        <th><?php esc_html_e('Entries', 'ogd-forms'); ?></th>
                        <th><?php esc_html_e('Created', 'ogd-forms'); ?></th>
                        <th><?php esc_html_e('Actions', 'ogd-forms'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($forms)) : ?>
                        <tr><td colspan="5"><?php esc_html_e('No forms yet. Create your first form.', 'ogd-forms'); ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($forms as $form) : ?>
                        <tr>
                            <td><strong><a href="<?php echo esc_url(admin_url('admin.php?page=ogd-forms-builder&form_id=' . $form->id)); ?>"><?php echo esc_html($form->title); ?></a></strong></td>
                            <td><input type="text" readonly value="[ogd-forms id=&quot;<?php echo esc_attr($form->id); ?>&quot;]" onclick="this.select();" style="width:180px;"></td>
                            <td><a href="<?php echo esc_url(admin_url('admin.php?page=ogd-forms-entries&form_id=' . $form->id)); ?>"><?php echo esc_html(OGD_Forms_DB::count_entries($form->id)); ?></a></td>
                            <td><?php echo esc_html($form->created_at); ?></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-forms-builder&form_id=' . $form->id)); ?>"><?php esc_html_e('Edit', 'ogd-forms'); ?></a> |
                                <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ogd_forms_delete_form&form_id=' . $form->id), 'ogd_forms_delete_form_' . $form->id)); ?>" onclick="return confirm('<?php echo esc_js(__('Delete this form and all its entries?', 'ogd-forms')); ?>');"><?php esc_html_e('Delete', 'ogd-forms'); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public static function builder_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $form_id = isset($_GET['form_id']) ? (int) $_GET['form_id'] : 0;
        $title = '';
        $fields = array();
        $settings = array('notify_email' => '', 'success_message' => '', 'button_text' => '', 'wrapper_class' => '');
        if ($form_id > 0) {
            $form = OGD_Forms_DB::get_form($form_id);
            if ($form) {
                $title = $form->title;
                $decoded = json_decode($form->fields, true);
                if (is_array($decoded)) {
                    $fields = $decoded;
                }
                $decoded_settings = json_decode($form->settings, true);
                if (is_array($decoded_settings)) {
                    $settings = array_merge($settings, $decoded_settings);
                }
            }
        }
        $types = ogd_forms_field_types();
        $messages = ogd_forms_form_messages($settings);
        $message_labels = array(
            'success' => __('Success message', 'ogd-forms'),
            'validation_error' => __('Validation error summary', 'ogd-forms'),
            'required' => __('Required field', 'ogd-forms'),
            'invalid_email' => __('Invalid email address', 'ogd-forms'),
            'invalid_number' => __('Invalid number', 'ogd-forms'),
            'spam_failed' => __('Spam check failed', 'ogd-forms'),
            'mail_failed' => __('Message sending failed', 'ogd-forms'),
            'invalid_form' => __('Form could not be loaded', 'ogd-forms'),
        );
        ?>
        <div class="wrap">
            <h1><?php echo $form_id > 0 ? esc_html__('Edit Form', 'ogd-forms') : esc_html__('Add New Form', 'ogd-forms'); ?></h1>
            <?php if (isset($_GET['saved'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Form saved.', 'ogd-forms'); ?></p></div>
            <?php endif; ?>
            <?php if (isset($_GET['save_error']) && $_GET['save_error'] === 'db') : ?>
                <div class="notice notice-error is-dismissible"><p><?php esc_html_e('The form could not be saved to the database. Please try again.', 'ogd-forms'); ?></p></div>
            <?php endif; ?>
            <?php if (isset($_GET['save_error']) && $_GET['save_error'] === 'missing') : ?>
                <div class="notice notice-error is-dismissible"><p><?php esc_html_e('That form no longer exists, so the changes could not be saved.', 'ogd-forms'); ?></p></div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="fl-builder-form">
                <input type="hidden" name="action" value="ogd_forms_save_form">
                <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                <?php wp_nonce_field('ogd_forms_save_form'); ?>
                <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;margin-bottom:12px;">
                    <p style="flex:1;min-width:280px;margin:0;">
                        <input type="text" name="form_title" class="regular-text" style="width:100%;" placeholder="<?php echo esc_attr__('Form title', 'ogd-forms'); ?>" value="<?php echo esc_attr($title); ?>" required>
                    </p>
                    <?php if ($form_id > 0) : ?>
                        <p style="flex:1;min-width:280px;margin:0;">
                            <strong><?php esc_html_e('Shortcode', 'ogd-forms'); ?></strong><br>
                            <input type="text" readonly value="[ogd-forms id=&quot;<?php echo esc_attr($form_id); ?>&quot;]" onclick="this.select();" style="width:100%;">
                        </p>
                    <?php endif; ?>
                </div>
                <h2 class="nav-tab-wrapper fl-tabs">
                    <a href="#" class="nav-tab nav-tab-active" data-tab="build"><?php esc_html_e('Fields', 'ogd-forms'); ?></a>
                    <a href="#" class="nav-tab" data-tab="settings"><?php esc_html_e('Form Settings', 'ogd-forms'); ?></a>
                    <a href="#" class="nav-tab" data-tab="messages"><?php esc_html_e('Messages', 'ogd-forms'); ?></a>
                </h2>
                <div class="fl-tab-panel" id="fl-tab-build">
                <div class="fl-builder">
                    <div class="fl-palette">
                        <h3><?php esc_html_e('Fields', 'ogd-forms'); ?></h3>
                        <p class="description"><?php esc_html_e('Click or drag a field into the form.', 'ogd-forms'); ?></p>
                        <?php foreach ($types as $key => $label) : ?>
                            <button type="button" class="button fl-add-field" draggable="true" data-add="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="fl-canvas-wrap">
                        <h3><?php esc_html_e('Your Form', 'ogd-forms'); ?></h3>
                        <div class="fl-canvas" id="fl-canvas"></div>
                        <p class="description" id="fl-canvas-empty"><?php esc_html_e('No fields yet. Add fields from the left panel.', 'ogd-forms'); ?></p>
                    </div>
                    <div class="fl-props">
                        <h3><?php esc_html_e('Field Settings', 'ogd-forms'); ?></h3>
                        <div id="fl-props-body">
                            <p class="description"><?php esc_html_e('Select a field to edit its settings.', 'ogd-forms'); ?></p>
                        </div>
                    </div>
                </div>
                </div>
                <div class="fl-tab-panel" id="fl-tab-settings" style="display:none;">
                <div class="fl-form-settings">
                    <h3><?php esc_html_e('Form Settings', 'ogd-forms'); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th><label for="fl-notify"><?php esc_html_e('Notification Email', 'ogd-forms'); ?></label></th>
                            <td><input type="email" id="fl-notify" name="notify_email" class="regular-text" value="<?php echo esc_attr($settings['notify_email']); ?>" placeholder="<?php echo esc_attr(get_option('admin_email')); ?>">
                            <p class="description"><?php esc_html_e('Where submissions are emailed. Leave empty to use the site admin email.', 'ogd-forms'); ?></p></td>
                        </tr>
                        <tr>
                            <th><label for="fl-button"><?php esc_html_e('Button Text', 'ogd-forms'); ?></label></th>
                            <td><input type="text" id="fl-button" name="button_text" class="regular-text" value="<?php echo esc_attr($settings['button_text']); ?>" placeholder="<?php echo esc_attr__('Send', 'ogd-forms'); ?>"></td>
                        </tr>
                        <tr>
                            <th><label for="fl-wrapper"><?php esc_html_e('Wrapper CSS Class', 'ogd-forms'); ?></label></th>
                            <td><input type="text" id="fl-wrapper" name="wrapper_class" class="regular-text" value="<?php echo esc_attr($settings['wrapper_class']); ?>" placeholder="<?php echo esc_attr__('my-contact-form', 'ogd-forms'); ?>">
                            <p class="description"><?php esc_html_e('A unique class added to this form only, so you can style each form differently with your own CSS.', 'ogd-forms'); ?></p></td>
                        </tr>
                    </table>
                </div>
                </div>
                <div class="fl-tab-panel" id="fl-tab-messages" style="display:none;">
                <div class="fl-form-settings">
                    <h3><?php esc_html_e('Messages', 'ogd-forms'); ?></h3>
                    <p class="description"><?php esc_html_e('Every message this form shows to visitors. Edit any of them; clear a box to go back to the default wording.', 'ogd-forms'); ?></p>
                    <table class="form-table">
                        <?php foreach ($message_labels as $msg_key => $msg_label) : ?>
                        <tr>
                            <th><label for="fl-msg-<?php echo esc_attr($msg_key); ?>"><?php echo esc_html($msg_label); ?></label></th>
                            <td><input type="text" id="fl-msg-<?php echo esc_attr($msg_key); ?>" name="msg_<?php echo esc_attr($msg_key); ?>" class="large-text" value="<?php echo esc_attr($messages[$msg_key]); ?>"></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                </div>
                <input type="hidden" name="fields_json" id="fl-fields-json" value="">
                <p><button type="submit" class="button button-primary button-large"><?php esc_html_e('Save Form', 'ogd-forms'); ?></button></p>
            </form>
        </div>
        <script>
            var ogdFormsInitialFields = <?php echo wp_json_encode($fields); ?>;
        </script>
        <?php
    }

    public static function entries_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        if (isset($_GET['entry_id'])) {
            self::entry_view_page((int) $_GET['entry_id']);
            return;
        }
        $form_id = isset($_GET['form_id']) ? (int) $_GET['form_id'] : 0;
        $page = isset($_GET['paged']) ? max(1, (int) $_GET['paged']) : 1;
        $search = isset($_GET['ogd_forms_search']) ? sanitize_text_field(wp_unslash($_GET['ogd_forms_search'])) : '';
        $forms = OGD_Forms_DB::get_forms();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Entries', 'ogd-forms'); ?></h1>
            <?php if (isset($_GET['entry_deleted'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Entry deleted.', 'ogd-forms'); ?></p></div>
            <?php endif; ?>
            <form method="get">
                <input type="hidden" name="page" value="ogd-forms-entries">
                <?php if ($search !== '') : ?>
                    <input type="hidden" name="ogd_forms_search" value="<?php echo esc_attr($search); ?>">
                <?php endif; ?>
                <label for="fl-filter"><?php esc_html_e('Form:', 'ogd-forms'); ?></label>
                <select name="form_id" id="fl-filter" onchange="this.form.submit();">
                    <option value="0"><?php esc_html_e('All forms', 'ogd-forms'); ?></option>
                    <?php foreach ($forms as $f) : ?>
                        <option value="<?php echo esc_attr($f->id); ?>" <?php selected($form_id, (int) $f->id); ?>><?php echo esc_html($f->title); ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <form id="ogd-forms-entries-search" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                <input type="hidden" name="page" value="ogd-forms-entries">
                <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                <p class="search-box">
                    <label class="screen-reader-text" for="ogd-forms-search-input"><?php esc_html_e('Search entries', 'ogd-forms'); ?></label>
                    <input type="search" id="ogd-forms-search-input" name="ogd_forms_search" value="<?php echo esc_attr($search); ?>">
                    <?php submit_button(__('Search', 'ogd-forms'), 'secondary', '', false); ?>
                </p>
            </form>
            <div id="ogd-forms-entries-results">
                <?php echo self::render_entries_results($form_id, $search, $page); ?>
            </div>
        </div>
        <?php
    }

    public static function ajax_entries()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to do this.', 'ogd-forms')));
        }
        check_ajax_referer('ogd_forms_entries', 'nonce');
        $form_id = isset($_POST['form_id']) ? (int) $_POST['form_id'] : 0;
        $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $page = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
        wp_send_json_success(array('html' => self::render_entries_results($form_id, $search, $page)));
    }

    public static function render_entries_results($form_id, $search, $page)
    {
        $per_page = 15;
        $total = OGD_Forms_DB::count_entries($form_id, $search);
        $entries = OGD_Forms_DB::get_entries($form_id, $per_page, $page, $search);
        $total_pages = (int) ceil($total / $per_page);
        $forms = OGD_Forms_DB::get_forms();
        $form_titles = array();
        foreach ($forms as $f) {
            $form_titles[$f->id] = $f->title;
        }
        ob_start();
        if ($search !== '') :
            ?>
            <p><?php printf(esc_html__('%d entries found for "%s".', 'ogd-forms'), $total, esc_html($search)); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-forms-entries&form_id=' . $form_id)); ?>"><?php esc_html_e('Show all', 'ogd-forms'); ?></a></p>
            <?php
        endif;
        if ($entries) :
            ?>
            <table class="wp-list-table widefat fixed striped" style="margin-top:12px;">
                <thead>
                    <tr>
                        <th style="width:60px;"><?php esc_html_e('ID', 'ogd-forms'); ?></th>
                        <th><?php esc_html_e('Form', 'ogd-forms'); ?></th>
                        <th><?php esc_html_e('Summary', 'ogd-forms'); ?></th>
                        <th><?php esc_html_e('Date', 'ogd-forms'); ?></th>
                        <th><?php esc_html_e('Actions', 'ogd-forms'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry) : ?>
                        <?php
                        $data = json_decode($entry->data, true);
                        $parts = array();
                        if (is_array($data)) {
                            foreach ($data as $item) {
                                $v = isset($item['value']) ? $item['value'] : '';
                                if (is_array($v)) {
                                    $v = implode(', ', $v);
                                }
                                if ($v !== '') {
                                    $parts[] = $item['label'] . ': ' . $v;
                                }
                                if (count($parts) >= 3) {
                                    break;
                                }
                            }
                        }
                        ?>
                        <tr>
                            <td><?php echo esc_html($entry->id); ?></td>
                            <td><?php echo esc_html(isset($form_titles[$entry->form_id]) ? $form_titles[$entry->form_id] : '#' . $entry->form_id); ?></td>
                            <td><?php echo esc_html(implode(' | ', $parts)); ?></td>
                            <td><?php echo esc_html($entry->created_at); ?></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-forms-entries&entry_id=' . $entry->id)); ?>"><?php esc_html_e('View', 'ogd-forms'); ?></a> |
                                <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ogd_forms_delete_entry&entry_id=' . $entry->id), 'ogd_forms_delete_entry_' . $entry->id)); ?>" onclick="return confirm('<?php echo esc_js(__('Delete this entry?', 'ogd-forms')); ?>');"><?php esc_html_e('Delete', 'ogd-forms'); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($total_pages > 1) : ?>
                <div class="tablenav"><div class="tablenav-pages">
                    <?php
                    $base_args = array('page' => 'ogd-forms-entries', 'form_id' => $form_id, 'paged' => '%#%');
                    if ($search !== '') {
                        $base_args['ogd_forms_search'] = $search;
                    }
                    echo paginate_links(array(
                        'base' => add_query_arg($base_args, admin_url('admin.php')),
                        'format' => '',
                        'current' => $page,
                        'total' => $total_pages,
                    ));
                    ?>
                </div></div>
            <?php endif; ?>
            <?php
        else :
            if ($search !== '') :
                ?>
                <p><?php printf(esc_html__('No entries match "%s".', 'ogd-forms'), esc_html($search)); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-forms-entries&form_id=' . $form_id)); ?>"><?php esc_html_e('Show all', 'ogd-forms'); ?></a></p>
                <?php
            else :
                ?>
                <p><?php esc_html_e('No entries yet.', 'ogd-forms'); ?></p>
                <?php
            endif;
        endif;
        return ob_get_clean();
    }

    private static function entry_view_page($entry_id)
    {
        $entry = OGD_Forms_DB::get_entry($entry_id);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Entry', 'ogd-forms'); ?> #<?php echo esc_html($entry_id); ?></h1>
            <p><a href="<?php echo esc_url(admin_url('admin.php?page=ogd-forms-entries')); ?>">&larr; <?php esc_html_e('Back to entries', 'ogd-forms'); ?></a></p>
            <?php if (!$entry) : ?>
                <p><?php esc_html_e('Entry not found.', 'ogd-forms'); ?></p>
            <?php else : ?>
                <?php $form = OGD_Forms_DB::get_form($entry->form_id); ?>
                <table class="widefat striped" style="max-width:760px;">
                    <tbody>
                        <tr><th style="width:200px;"><?php esc_html_e('Form', 'ogd-forms'); ?></th><td><?php echo esc_html($form ? $form->title : '#' . $entry->form_id); ?></td></tr>
                        <tr><th><?php esc_html_e('Date', 'ogd-forms'); ?></th><td><?php echo esc_html($entry->created_at); ?></td></tr>
                        <tr><th><?php esc_html_e('IP Address', 'ogd-forms'); ?></th><td><?php echo esc_html($entry->ip); ?></td></tr>
                        <?php
                        $data = json_decode($entry->data, true);
                        if (is_array($data)) {
                            foreach ($data as $item) {
                                $v = isset($item['value']) ? $item['value'] : '';
                                if (is_array($v)) {
                                    $v = implode(', ', $v);
                                }
                                echo '<tr><th>' . esc_html(isset($item['label']) ? $item['label'] : '') . '</th><td>' . esc_html($v) . '</td></tr>';
                            }
                        }
                        ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function register_settings()
    {
        register_setting('ogd_forms_settings_group', 'ogd_forms_settings', array(
            'type' => 'array',
            'sanitize_callback' => array(__CLASS__, 'sanitize_settings'),
        ));
    }

    public static function sanitize_settings($input)
    {
        $providers = array('none', 'recaptcha_v3', 'recaptcha_v2', 'turnstile');
        if (isset($input['spam_provider']) && !in_array($input['spam_provider'], $providers, true)) {
            add_settings_error('ogd_forms_settings', 'ogd_forms_invalid_provider', __('The spam provider was not recognised, so spam protection was reset to none.', 'ogd-forms'), 'error');
        }
        $out = array(
            'spam_provider' => isset($input['spam_provider']) && in_array($input['spam_provider'], $providers, true) ? $input['spam_provider'] : 'none',
            'recaptcha_site_key' => isset($input['recaptcha_site_key']) ? sanitize_text_field($input['recaptcha_site_key']) : '',
            'recaptcha_secret_key' => isset($input['recaptcha_secret_key']) ? sanitize_text_field($input['recaptcha_secret_key']) : '',
            'turnstile_site_key' => isset($input['turnstile_site_key']) ? sanitize_text_field($input['turnstile_site_key']) : '',
            'turnstile_secret_key' => isset($input['turnstile_secret_key']) ? sanitize_text_field($input['turnstile_secret_key']) : '',
        );
        return $out;
    }

    public static function settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $settings = ogd_forms_settings();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('OGD Forms Settings', 'ogd-forms'); ?></h1>
            <?php settings_errors(); ?>
            <form method="post" action="options.php">
                <?php settings_fields('ogd_forms_settings_group'); ?>
                <h2><?php esc_html_e('Spam Protection', 'ogd-forms'); ?></h2>
                <p class="description"><?php esc_html_e('A honeypot check is always active. You can also add reCAPTCHA or Cloudflare Turnstile with your own free keys.', 'ogd-forms'); ?></p>
                <table class="form-table">
                    <tr>
                        <th><label for="fl-provider"><?php esc_html_e('Provider', 'ogd-forms'); ?></label></th>
                        <td>
                            <select id="fl-provider" name="ogd_forms_settings[spam_provider]">
                                <option value="none" <?php selected($settings['spam_provider'], 'none'); ?>><?php esc_html_e('None (honeypot only)', 'ogd-forms'); ?></option>
                                <option value="recaptcha_v3" <?php selected($settings['spam_provider'], 'recaptcha_v3'); ?>><?php esc_html_e('reCAPTCHA v3', 'ogd-forms'); ?></option>
                                <option value="recaptcha_v2" <?php selected($settings['spam_provider'], 'recaptcha_v2'); ?>><?php esc_html_e('reCAPTCHA v2 (checkbox)', 'ogd-forms'); ?></option>
                                <option value="turnstile" <?php selected($settings['spam_provider'], 'turnstile'); ?>><?php esc_html_e('Cloudflare Turnstile', 'ogd-forms'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr class="ogd-forms-row-recaptcha">
                        <th><label for="fl-rc-site"><?php esc_html_e('reCAPTCHA Site Key', 'ogd-forms'); ?></label></th>
                        <td><input type="text" id="fl-rc-site" class="regular-text" name="ogd_forms_settings[recaptcha_site_key]" value="<?php echo esc_attr($settings['recaptcha_site_key']); ?>"></td>
                    </tr>
                    <tr class="ogd-forms-row-recaptcha">
                        <th><label for="fl-rc-secret"><?php esc_html_e('reCAPTCHA Secret Key', 'ogd-forms'); ?></label></th>
                        <td><input type="text" id="fl-rc-secret" class="regular-text" name="ogd_forms_settings[recaptcha_secret_key]" value="<?php echo esc_attr($settings['recaptcha_secret_key']); ?>"></td>
                    </tr>
                    <tr class="ogd-forms-row-turnstile">
                        <th><label for="fl-ts-site"><?php esc_html_e('Turnstile Site Key', 'ogd-forms'); ?></label></th>
                        <td><input type="text" id="fl-ts-site" class="regular-text" name="ogd_forms_settings[turnstile_site_key]" value="<?php echo esc_attr($settings['turnstile_site_key']); ?>"></td>
                    </tr>
                    <tr class="ogd-forms-row-turnstile">
                        <th><label for="fl-ts-secret"><?php esc_html_e('Turnstile Secret Key', 'ogd-forms'); ?></label></th>
                        <td><input type="text" id="fl-ts-secret" class="regular-text" name="ogd_forms_settings[turnstile_secret_key]" value="<?php echo esc_attr($settings['turnstile_secret_key']); ?>"></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public static function save_form()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', 'ogd-forms'));
        }
        check_admin_referer('ogd_forms_save_form');

        $form_id = isset($_POST['form_id']) ? (int) $_POST['form_id'] : 0;
        $title = isset($_POST['form_title']) ? sanitize_text_field(wp_unslash($_POST['form_title'])) : '';
        if ($title === '') {
            $title = __('Untitled Form', 'ogd-forms');
        }
        if ($form_id > 0 && !OGD_Forms_DB::get_form($form_id)) {
            wp_safe_redirect(admin_url('admin.php?page=ogd-forms-builder&form_id=' . $form_id . '&save_error=missing'));
            exit;
        }

        $fields = array();
        $json = isset($_POST['fields_json']) ? wp_unslash($_POST['fields_json']) : '';
        $decoded = json_decode($json, true);
        if (is_array($decoded)) {
            $allowed = array_keys(ogd_forms_field_types());
            foreach ($decoded as $field) {
                if (!isset($field['type']) || !in_array($field['type'], $allowed, true)) {
                    continue;
                }
                $options = array();
                if (isset($field['options']) && is_array($field['options'])) {
                    foreach ($field['options'] as $opt) {
                        $opt = sanitize_text_field($opt);
                        if ($opt !== '') {
                            $options[] = $opt;
                        }
                    }
                }
                $fields[] = array(
                    'id' => isset($field['id']) ? sanitize_key($field['id']) : 'f' . wp_rand(10000, 99999),
                    'type' => $field['type'],
                    'label' => isset($field['label']) ? sanitize_text_field($field['label']) : '',
                    'required' => !empty($field['required']),
                    'placeholder' => isset($field['placeholder']) ? sanitize_text_field($field['placeholder']) : '',
                    'default_value' => isset($field['default_value']) ? sanitize_text_field($field['default_value']) : '',
                    'default_option' => isset($field['default_option']) ? sanitize_text_field($field['default_option']) : '',
                    'options' => $options,
                );
            }
        }

        $settings = array(
            'notify_email' => isset($_POST['notify_email']) ? sanitize_email(wp_unslash($_POST['notify_email'])) : '',
            'success_message' => isset($_POST['success_message']) ? sanitize_text_field(wp_unslash($_POST['success_message'])) : '',
            'button_text' => isset($_POST['button_text']) ? sanitize_text_field(wp_unslash($_POST['button_text'])) : '',
            'wrapper_class' => isset($_POST['wrapper_class']) ? sanitize_text_field(wp_unslash($_POST['wrapper_class'])) : '',
        );
        $message_keys = array('success', 'validation_error', 'required', 'invalid_email', 'invalid_number', 'spam_failed', 'mail_failed', 'invalid_form');
        $form_messages = array();
        foreach ($message_keys as $msg_key) {
            $form_messages[$msg_key] = isset($_POST['msg_' . $msg_key]) ? sanitize_text_field(wp_unslash($_POST['msg_' . $msg_key])) : '';
        }
        $settings['messages'] = $form_messages;

        $saved_id = OGD_Forms_DB::save_form($title, $fields, $settings, $form_id);
        if ($saved_id === false) {
            wp_safe_redirect(admin_url('admin.php?page=ogd-forms-builder&form_id=' . $form_id . '&save_error=db'));
            exit;
        }
        wp_safe_redirect(admin_url('admin.php?page=ogd-forms-builder&form_id=' . $saved_id . '&saved=1'));
        exit;
    }

    public static function delete_form()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', 'ogd-forms'));
        }
        $form_id = isset($_GET['form_id']) ? (int) $_GET['form_id'] : 0;
        check_admin_referer('ogd_forms_delete_form_' . $form_id);
        OGD_Forms_DB::delete_form($form_id);
        wp_safe_redirect(admin_url('admin.php?page=ogd-forms&deleted=1'));
        exit;
    }

    public static function delete_entry()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', 'ogd-forms'));
        }
        $entry_id = isset($_GET['entry_id']) ? (int) $_GET['entry_id'] : 0;
        check_admin_referer('ogd_forms_delete_entry_' . $entry_id);
        OGD_Forms_DB::delete_entry($entry_id);
        wp_safe_redirect(admin_url('admin.php?page=ogd-forms-entries&entry_deleted=1'));
        exit;
    }
}
