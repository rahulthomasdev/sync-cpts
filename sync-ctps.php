<?php

/**
 * Plugin Name: Sync CPTs
 * Description: Sync custom post types between websites with meta field mapping — supports multiple CPT relations.
 * Version: 2.3
 * Author: Rahul Thomas
 */

defined('ABSPATH') || exit;

define('SYNC_CTPS_VERSION', '2.2');

add_action('admin_init', function () {
    wp_enqueue_script('sync-ctps', plugins_url('/js/sync-cpts.js', __FILE__), array('jquery'), SYNC_CTPS_VERSION, true);
    wp_enqueue_style('sync-ctps', plugins_url('/css/styles.css', __FILE__), array(), SYNC_CTPS_VERSION);
    wp_localize_script('sync-ctps', 'sync_ctps', array('ajax_url' => admin_url('admin-ajax.php'), 'sync_now_nonce' => wp_create_nonce('sync_now')));

    register_setting('sync-ctps', 'sync-ctps');
    register_setting('sync-ctps-cron-settings', 'sync-ctps-cron-settings');

    add_settings_section('sync-ctps', 'Sync CPTs', 'sync_ctps_section', 'sync-ctps');
});

add_action('admin_menu', 'sync_ctps_menu_page');
function sync_ctps_menu_page()
{
    add_menu_page('Sync CPTs', 'Sync CPTs', 'manage_options', 'sync-ctps', 'sync_ctps_menu_page_callback', 'dashicons-update-alt');


    add_submenu_page(
        'sync-ctps',
        'Sync Cron Settings',
        'Sync Cron Settings',
        'manage_options',
        'sync-ctps-cron',
        'sync_ctps_cron_page_callback'
    );
}

function sync_ctps_menu_page_callback()
{
?>
    <div class="wrap">
        <h1>Sync CPTs</h1>
        <form method="post" action="options.php">
            <?php settings_fields('sync-ctps'); ?>
            <?php do_settings_sections('sync-ctps'); ?>
            <?php submit_button('Save Settings'); ?>
        </form>
    </div>
<?php
}

function sync_ctps_section()
{
    $current_options = get_option('sync-ctps');
    $relations = isset($current_options['cpt_relations']) ? $current_options['cpt_relations'] : [];
    $available_cpts = get_post_types(['public' => true, '_builtin' => false], 'objects');
?>
    <p>Define multiple CPT sync relationships between your sites and map their meta fields.</p>
    <p><i>Install this on source site to expose custom post types to sync.</i></p>

    <div id="cpt-relations-wrapper">
        <?php if (!empty($relations)) : ?>
            <?php foreach ($relations as $index => $relation) : ?>
                <?php sync_ctps_relation_block($index, $relation, $available_cpts); ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <p><button type="button" id="add-relation" class="button button-primary">+ Add CPT Relation</button></p>

    <template id="relation-template">
        <?php sync_ctps_relation_block('__INDEX__', [], $available_cpts); ?>
    </template>
<?php
}

function sync_ctps_relation_block($index, $relation, $available_cpts)
{
    if ($relation) {
        $sync_from_url = isset($relation['sync_from_url']) ? esc_url($relation['sync_from_url']) : '';
        $custom_post_types_url = str_replace("/\/+$/", '', $sync_from_url) . "/wp-json/custom/v1/post-types";
        $response = wp_remote_get($custom_post_types_url);
        if (is_wp_error($response)) {
            $res = $response->get_error_message();
        } else {
            $res = wp_remote_retrieve_body($response);
        }
        $custom_post_types = json_decode($res);
    }
?>
    <div class="cpt-relation" data-index="<?php echo esc_attr($index); ?>">
        <h3>CPT Relation #<?php echo is_numeric($index) ? $index + 1 : '{{index}}'; ?>
            <a href="#" class="remove-relation">Remove</a>
        </h3>
        <table class="form-table">
            <tr>
                <th scope="row">Source Website URL:</th>
                <td><input type="text" name="sync-ctps[cpt_relations][<?php echo esc_attr($index); ?>][sync_from_url]" class="sync_from_url" value="<?php echo isset($relation['sync_from_url']) ? esc_url($relation['sync_from_url']) : ''; ?>" /></td>
            </tr>
            <tr>
                <th scope="row">From CPT:</th>
                <td>
                    <select name="sync-ctps[cpt_relations][<?php echo esc_attr($index); ?>][from]" class="from-cpt">
                        <option value="">Select CPT</option>
                        <?php if (!empty($custom_post_types)): foreach ($custom_post_types as $cpt) : ?>
                                <option value="<?php echo esc_attr($cpt->slug); ?>" <?php selected(isset($relation['from']) ? $relation['from'] : '', $cpt->slug); ?>><?php echo esc_html($cpt->name); ?></option>
                        <?php endforeach;
                        endif; ?>
                    </select>
                </td>
                <th scope="row">To CPT:</th>
                <td>
                    <select name="sync-ctps[cpt_relations][<?php echo esc_attr($index); ?>][to]" class="to-cpt">
                        <option value="">Select CPT</option>
                        <?php if (!empty($available_cpts)): foreach ($available_cpts as $key => $cpt) : ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected(isset($relation['to']) ? $relation['to'] : '', $key); ?>><?php echo esc_html($cpt->label); ?></option>
                        <?php endforeach;
                        endif; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">Post Fields to Sync:</th>
                <td>
                    <label for="">Title</label>
                    <input type="checkbox" name="sync-ctps[cpt_relations][<?php echo esc_attr($index); ?>][sync_title]" value="1" <?php checked(isset($relation['sync_title']) ? $relation['sync_title'] : '', 1); ?> />
                </td>
                <td>
                    <label for="">Content</label>
                    <input type="checkbox" name="sync-ctps[cpt_relations][<?php echo esc_attr($index); ?>][sync_content]" value="1" <?php checked(isset($relation['sync_content']) ? $relation['sync_content'] : '', 1); ?> />
                </td>
            </tr>
        </table>

        <div class="meta-map-section">
            <h4>Meta Mapping</h4>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Source Meta</th>
                        <th>Destination Meta</th>
                        <th>ID's Mapping (JSON)</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (!empty($relation['meta_maps'])) :
                        foreach ($relation['meta_maps'] as $meta_index => $meta_map) :
                    ?>
                            <tr>
                                <td>
                                    <select data-selected="<?php echo isset($meta_map['source']) ? $meta_map['source'] : ''; ?>" name="sync-ctps[cpt_relations][<?php echo esc_attr($index); ?>][meta_maps][<?php echo esc_attr($meta_index); ?>][source]" class="cpt_to_sync_from_dynamic">
                                        <option value="">Select Field</option>

                                    </select>
                                </td>
                                <td>
                                    <select data-selected="<?php echo isset($meta_map['target']) ? $meta_map['target'] : ''; ?>" name="sync-ctps[cpt_relations][<?php echo esc_attr($index); ?>][meta_maps][<?php echo esc_attr($meta_index); ?>][target]" class="cpt_to_sync_to_dynamic">
                                        <option value="">Select Field</option>

                                    </select>
                                </td>
                                <td>
                                    <textarea name="sync-ctps[cpt_relations][<?php echo esc_attr($index); ?>][meta_maps][<?php echo esc_attr($meta_index); ?>][filter]"><?php echo isset($meta_map['filter']) ? $meta_map['filter'] : ''; ?></textarea>
                                </td>
                                <td><a href="#" class="remove-meta button">Remove</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <tr>
                        <td colspan="4"><a href="#" class="add-meta button button-secondary">+ Add Meta Mapping</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php
}

add_action('wp_ajax_get_cpt_to_sync_to_metas', 'get_cpt_to_sync_to_metas');
function get_cpt_to_sync_to_metas()
{
    $post_type = sanitize_text_field($_POST['post_type'] ?? '');
    if (empty($post_type)) {
        wp_send_json_error(['message' => 'Post type missing']);
    }

    if (!function_exists('acf_get_field_groups')) {
        wp_send_json_error(['message' => 'ACF not active']);
    }

    $groups = acf_get_field_groups(['post_type' => $post_type]);
    $data = [];

    foreach ($groups as $group) {
        $fields = acf_get_fields($group['key']);
        $data[] = [
            'group'  => $group,
            'fields' => $fields ?: [],
        ];
    }

    wp_send_json_success($data);
}

function sync_ctps_cron_page_callback()
{
?>
    <div class="wrap">
        <h1>Sync CPTs - Cron Settings</h1>
        <p>Configure the cron settings for syncing CPTs between websites.</p>
        <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>">
            <?php settings_fields('sync-ctps-cron-settings'); ?>
            <?php $sync_settings = get_option('sync-ctps-cron-settings'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">Cron Interval:</th>
                    <td>
                        <select name="sync-ctps-cron-settings[cron_interval]">
                            <option value="hourly" <?php isset($sync_settings['cron_interval']) && $sync_settings['cron_interval'] == 'hourly' ? 'selected' : ''; ?>>Hourly</option>
                            <option value="daily" <?php isset($sync_settings['cron_interval']) && $sync_settings['cron_interval'] == 'daily' ? 'selected' : ''; ?>>Daily</option>
                            <option value="weekly" <?php isset($sync_settings['cron_interval']) && $sync_settings['cron_interval'] == 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                            <option value="monthly" <?php isset($sync_settings['cron_interval']) && $sync_settings['cron_interval'] == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Actions:</th>
                    <td>
                        <button type="button" class="button button-primary" id="sync-now">Sync Now</button>
                        <button type="button" class="button button-primary" id="sync-reset">Cron Reset</button>
                        <div class="p_wrap">
                            <div id="progress_indicator">
                            </div>
                            <span id="progress_text"></span>
                        </div>
                        <span></span>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
<?php
}

add_action('wp_ajax_sync_now', 'sync_via_ajax');
add_action('wp_ajax_nopriv_sync_now', 'sync_via_ajax');

function sync_via_ajax()
{
    // delete_transient('sync_is_running');
    // delete_transient('sync_progress');
    if (empty($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'sync_now')) {
        wp_send_json_error(['message' => 'Invalid nonce']);
    }

    $sync_is_running = get_transient('sync_is_running');
    if ($sync_is_running) {
        wp_send_json(['message' => 'Sync is already running', 'progress' => get_transient('sync_progress'), 'is_running' => true]);
    }

    // Mark as running for 15 minutes
    set_transient('sync_is_running', true, 15 * MINUTE_IN_SECONDS);
    set_transient('sync_progress', 0);

    // Fire background process (non-blocking)
    $response = wp_remote_post(admin_url('admin-ajax.php?action=run_sync_now'), [
        'timeout'  => 0.01,
        'blocking' => false,
        'body'     => [
            'action' => 'run_sync_now',
        ],
    ]);

    if (is_wp_error($response)) {
        error_log('Sync trigger failed: ' . $response->get_error_message());
    } else {
        error_log('Sync trigger sent successfully.');
    }

    wp_send_json(['message' => 'Sync started', 'is_running' => true]);
}


add_action('wp_ajax_get_progress', 'get_progress');
add_action('wp_ajax_nopriv_get_progress', 'get_progress');

function get_progress()
{
    if (empty($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'sync_now')) {
        wp_send_json_error(['message' => 'Invalid nonce']);
    }
    $progress = get_transient('sync_progress');
    wp_send_json(['progress' => $progress, 'is_running' => get_transient('sync_is_running')]);
}

// Handle background sync (both logged-in and public)
add_action('wp_ajax_run_sync_now', 'run_sync_now');
add_action('wp_ajax_nopriv_run_sync_now', 'run_sync_now');

function run_sync_now()
{
    // error_log('run_sync_now triggered');

    // Run your long process
    sync_now(true);

    // error_log('run_sync_now completed');

    delete_transient('sync_is_running');
    delete_transient('sync_progress');

    wp_send_json_success(['message' => 'Sync completed']);
}

function sync_now($internal) //$internal for cron or ajax
{
    if ($internal) {
        $sync_cpts_options = get_option('sync-ctps');
        // error_log(print_r($sync_cpts_options, true));
        foreach ($sync_cpts_options['cpt_relations'] as $relation) {
            $sync_from_url = sanitize_text_field($relation['sync_from_url']);
            $fromCpt = sanitize_text_field($relation['from']);
            $toCpt = sanitize_text_field($relation['to']);
            $syncTitle = isset($relation['sync_title']) ? true : false;
            $syncContent = isset($relation['sync_content']) ? true : false;

            $current_sync_cpt = $fromCpt;

            $fetchURL = $sync_from_url . '/wp-json/custom/v1/posts?post_type=' . $fromCpt;

            foreach ($relation['meta_maps'] as $meta_map) {
                $source  = sanitize_text_field($meta_map['source']);
                $target = sanitize_text_field($meta_map['target']);
                $filter = sanitize_text_field($meta_map['filter']);

                if ($filter == '') {
                    continue;
                }
                $json_decode_filter = json_decode($filter);
                $newValue = '';
                foreach ($json_decode_filter as $key => $value) {
                    $newValue .= $key . '+';
                }
                $fetchURL .= '&acf_field=' . $source . '&acf_value=' . $newValue;
            }
            // error_log(print_r($fetchURL, true));



            $response = wp_remote_get($fetchURL);
            $data = json_decode(wp_remote_retrieve_body($response), true);

            // error_log(print_r($data, true));

            if (!empty($data)  && is_array($data)) {

                $total = count($data);
                $sync_progress = get_transient('sync_progress');

                foreach ($data as $item) {
                    $postId = $item['id'];
                    $postTitle = $item['title'];
                    $postContent = $item['content'];
                    $fetauredImg = $item['fetaured_img'];


                    set_transient('sync_progress',  (int)((++$sync_progress) / $total * 100), 15 * MINUTE_IN_SECONDS);

                    $findExstingPost = get_posts(array('post_type' => $toCpt, 'posts_per_page' => 1, 'meta_key' => 'sync_cpt_source_id', 'meta_value' => $postId));
                    if (!empty($findExstingPost)) {
                        // error_log(print_r('Exsting', true));
                        $updatePost = array(
                            'ID' => $findExstingPost[0]->ID,
                            'post_status' => 'publish',
                        );
                        if ($syncTitle) {
                            $updatePost['post_title'] = $postTitle;
                        }
                        if ($syncContent) {
                            $updatePost['post_content'] = $postContent;
                        }
                        if (!empty($fetauredImg)) {

                            $response = wp_remote_get($fetauredImg);
                            if (is_wp_error($response)) {
                                error_log('Failed to download image: ' . $fetauredImg);
                                return;
                            }

                            $image_data = wp_remote_retrieve_body($response);

                            $upload_dir = wp_upload_dir();
                            $filename   = basename(parse_url($fetauredImg, PHP_URL_PATH));

                            if (wp_mkdir_p($upload_dir['path'])) {
                                $file_path = $upload_dir['path'] . '/' . $filename;
                            } else {
                                $file_path = $upload_dir['basedir'] . '/' . $filename;
                            }

                            file_put_contents($file_path, $image_data);

                            $wp_filetype = wp_check_filetype($filename, null);

                            $attachment = [
                                'post_mime_type' => $wp_filetype['type'],
                                'post_title'     => sanitize_file_name($filename),
                                'post_content'   => '',
                                'post_status'    => 'inherit'
                            ];

                            $attach_id = wp_insert_attachment($attachment, $file_path, $findExstingPost[0]->ID);

                            require_once(ABSPATH . 'wp-admin/includes/image.php');
                            $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
                            wp_update_attachment_metadata($attach_id, $attach_data);

                            set_post_thumbnail($findExstingPost[0]->ID, $attach_id);
                        }


                        wp_update_post($updatePost);

                        // update acf data
                        foreach ($item['acf'] as $acf_key => $acf_value) {
                            foreach ($relation['meta_maps'] as $meta_map) {
                                $source  = sanitize_text_field($meta_map['source']);
                                $target = sanitize_text_field($meta_map['target']);
                                $filter = sanitize_text_field($meta_map['filter']);

                                if ($source == $acf_key) {
                                    if (empty($filter)) {
                                        update_field($target, $acf_value, $findExstingPost[0]->ID);
                                    } else {
                                        $json_decode_filter = json_decode($filter);

                                        foreach ($json_decode_filter as $key => $value) {
                                            // check acf value is array
                                            if (is_array($acf_value) && isset($acf_value['ID'])) {
                                                $acf_value = $acf_value['ID'];
                                            }
                                            // Handle array of arrays for multiple values
                                            if (is_array($acf_value)) {
                                                foreach ($acf_value as $k => $v) {
                                                    if (isset($v['ID']) && $key == $v['ID']) {
                                                        $acf_value = $v['ID'];  // check acf value macthes the key in filter rule for the multi select field
                                                    }
                                                }

                                            }
                                            // check acf value macthes the key in filter rule
                                            if ($key == $acf_value) {
                                                $acf_value = $value;
                                            }
                                        }
                                        update_field($target, $acf_value, $findExstingPost[0]->ID);
                                    }
                                }

                                // force afc to deafult value to apply
                                if ($source == 'acf_defualt_value' && empty(get_field($target, $findExstingPost[0]->ID))) {
                                    $defValue = get_acf_default_value($target, $findExstingPost[0]->ID);
                                    update_field($target, $defValue, $findExstingPost[0]->ID);
                                }
                            }
                            update_field($acf_key, $acf_value, $findExstingPost[0]->ID);
                        }
                    } else {
                        // error_log(print_r('New', true));
                        $newPost = array(
                            'post_type' => $toCpt,
                            'post_status' => 'publish',
                        );
                        if ($syncTitle) {
                            $newPost['post_title'] = $postTitle;
                        }
                        if ($syncContent) {
                            $newPost['post_content'] = $postContent;
                        }
                        $newPostId = wp_insert_post($newPost);
                        if (!empty($fetauredImg)) {

                            $response = wp_remote_get($fetauredImg);
                            if (is_wp_error($response)) {
                                error_log('Failed to download image: ' . $fetauredImg);
                                return;
                            }

                            $image_data = wp_remote_retrieve_body($response);

                            $upload_dir = wp_upload_dir();
                            $filename   = basename(parse_url($fetauredImg, PHP_URL_PATH));

                            if (wp_mkdir_p($upload_dir['path'])) {
                                $file_path = $upload_dir['path'] . '/' . $filename;
                            } else {
                                $file_path = $upload_dir['basedir'] . '/' . $filename;
                            }

                            file_put_contents($file_path, $image_data);

                            $wp_filetype = wp_check_filetype($filename, null);

                            $attachment = [
                                'post_mime_type' => $wp_filetype['type'],
                                'post_title'     => sanitize_file_name($filename),
                                'post_content'   => '',
                                'post_status'    => 'inherit'
                            ];

                            $attach_id = wp_insert_attachment($attachment, $file_path, $newPostId);

                            require_once(ABSPATH . 'wp-admin/includes/image.php');
                            $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
                            wp_update_attachment_metadata($attach_id, $attach_data);

                            set_post_thumbnail($newPostId, $attach_id);
                        }

                        update_post_meta($newPostId, 'sync_cpt_source_id', $postId);

                        // update acf data
                        foreach ($item['acf'] as $acf_key => $acf_value) {
                            foreach ($relation['meta_maps'] as $meta_map) {
                                $source  = sanitize_text_field($meta_map['source']);
                                $target = sanitize_text_field($meta_map['target']);
                                $filter = sanitize_text_field($meta_map['filter']);

                                if ($source == $acf_key) {
                                    if (empty($filter)) {
                                        update_field($target, $acf_value, $newPostId);
                                    } else {
                                        $json_decode_filter = json_decode($filter);

                                        foreach ($json_decode_filter as $key => $value) {
                                            // check acf value is array
                                            if (is_array($acf_value) && isset($acf_value['ID'])) {
                                                $acf_value = $acf_value['ID'];
                                            }
                                             // Handle array of arrays for multiple values
                                            if (is_array($acf_value)) {
                                                foreach ($acf_value as $k => $v) {
                                                    if (isset($v['ID']) && $key == $v['ID']) {
                                                        $acf_value = $v['ID'];  // check acf value macthes the key in filter rule for the multi select field
                                                    }
                                                }

                                            }
                                            // check acf value macthes the key in filter rule
                                            if ($key == $acf_value) {
                                                $acf_value = $value;
                                            }
                                        }
                                        update_field($target, $acf_value, $newPostId);
                                    }
                                }

                                // force afc to deafult value to apply
                                if ($source == 'acf_defualt_value') {
                                    $defValue = get_acf_default_value($target, $newPostId);
                                    update_field($target, $defValue, $newPostId);
                                }
                            }
                            update_field($acf_key, $acf_value, $newPostId);
                        }
                    }
                }
                set_transient('sync_progress', 0, 15 * MINUTE_IN_SECONDS);
            }
        }
    }
}


function get_acf_default_value($field_name, $post_type = null)
{
    $field = acf_get_field($field_name);

    if (!$field && $post_type) {
        $groups = acf_get_field_groups(['post_type' => $post_type]);
        foreach ($groups as $group) {
            $fields = acf_get_fields($group['key']);
            foreach ($fields as $f) {
                if ($f['name'] === $field_name) {
                    $field = $f;
                    break 2;
                }
            }
        }
    }
    return $field['default_value'] ?? null;
}


register_activation_hook(__FILE__, function () {
    $cron_settings = get_option('sync-ctps-cron-settings');
    $interval = isset($cron_settings['cron_interval']) ? $cron_settings['cron_interval'] : 'hourly';

    if (!wp_next_scheduled('sync_ctps_cron')) {
        wp_schedule_event(time(), $interval, 'sync_ctps_cron');
        // error_log('Cron scheduled on activation: ' . $interval);
    }
});

register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('sync_ctps_cron');
    // error_log('Cron cleared on deactivation.');
});

add_action('update_option_sync-ctps-cron-settings', function ($old_value, $value) {
    $old_interval = $old_value['cron_interval'] ?? 'hourly';
    $new_interval = $value['cron_interval'] ?? 'hourly';

    if ($old_interval !== $new_interval) {
        wp_clear_scheduled_hook('sync_ctps_cron');
        wp_schedule_event(time(), $new_interval, 'sync_ctps_cron');
        // error_log("Cron interval changed from $old_interval to $new_interval");
    }
}, 10, 2);

add_action('sync_ctps_cron', function () {
    // error_log('Running sync_ctps_cron at ' . current_time('mysql'));
    sync_now(true);
});

add_action('wp_ajax_sync_reset', function () {
    wp_clear_scheduled_hook('sync_ctps_cron');
    $new_interval = get_option('sync-ctps-cron-settings')['cron_interval'] ?? 'hourly';
    wp_schedule_event(time(), $new_interval, 'sync_ctps_cron');
    wp_send_json_success(['message' => 'Cron reset to ' . $new_interval]);
});

// add_action('admin_init', 'display_cron_details');

// function display_cron_details()
// {
//     $cron_settings = get_option('sync-ctps-cron-settings');
//     $interval = isset($cron_settings['cron_interval']) ? $cron_settings['cron_interval'] : 'hourly';
//     error_log('Cron interval: ' . $interval);
//     $next_run_time = wp_next_scheduled('sync_ctps_cron');
//     if ($next_run_time) {
//         error_log('Cron last run time: ' . date('Y-m-d H:i:s', $next_run_time - 60 * 60));
//         error_log('Current time: ' . current_time('mysql'));
//         error_log('Cron next run time: ' . date('Y-m-d H:i:s', $next_run_time));
//     } else {
//         error_log('Cron is not scheduled.');
//     }
// }


// Expose routes

add_filter('acf/load_field_group', function ($field_group) {
    $field_group['show_in_rest'] = 1;
    return $field_group;
});

// Expose ACF field groups
add_action('rest_api_init', function () {
    register_rest_route('custom/v1', '/acf-field-groups/(?P<post_type>[a-zA-Z0-9_-]+)', [
        'methods'  => 'GET',
        'callback' => function ($request) {

            $post_type = sanitize_text_field($request['post_type']);

            if (!function_exists('acf_get_field_groups')) {
                return new WP_Error('acf_missing', 'ACF must be active.', ['status' => 500]);
            }

            // Get field groups for this post type
            $groups = acf_get_field_groups(['post_type' => $post_type]);

            if (empty($groups)) {
                return new WP_Error('no_groups', 'No ACF field groups found for this post type.', ['status' => 404]);
            }

            $data = [];

            foreach ($groups as $group) {
                $fields = acf_get_fields($group['key']);

                $data[] = [
                    'group'  => [
                        'id'          => $group['ID'] ?? null,
                        'key'         => $group['key'],
                        'title'       => $group['title'],
                        'menu_order'  => $group['menu_order'] ?? 0,
                        'location'    => $group['location'] ?? [],
                        'active'      => $group['active'] ?? true,
                        'style'       => $group['style'] ?? '',
                        'label_placement' => $group['label_placement'] ?? '',
                    ],
                    'fields' => $fields ?: [],
                ];
            }

            return rest_ensure_response($data);
        },
        'permission_callback' => '__return_true',
    ]);
    register_rest_route('custom/v1', '/post-types', [
        'methods'  => 'GET',
        'callback' => function () {
            $post_types = get_post_types(
                [
                    '_builtin' => false,
                    'public' => true, 
                ],
                'objects'
            );

            $data = [];
            foreach ($post_types as $slug => $type) {
                $data[] = [
                    'name'         => $type->labels->name,
                    'slug'         => $slug,
                    'description'  => $type->description,
                    'rest_base'    => $type->rest_base,
                    'hierarchical' => $type->hierarchical,
                ];
            }

            return rest_ensure_response($data);
        },
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('custom/v1', '/posts', [
        'methods'  => 'GET',
        'callback' => function (WP_REST_Request $request) {

            $post_type = sanitize_text_field($request->get_param('post_type'));
            $acf_fields = $request->get_param('acf_field');
            $acf_values = $request->get_param('acf_value');

            if (empty($post_type) || !post_type_exists($post_type)) {
                return new WP_Error('rest_post_invalid_post_type', __('Invalid post type.'), ['status' => 400]);
            }

            // Normalize arrays — WordPress auto-parses repeated params into arrays
            if (!is_array($acf_fields)) $acf_fields = $acf_fields ? [$acf_fields] : [];
            if (!is_array($acf_values)) $acf_values = $acf_values ? [$acf_values] : [];

            $meta_query = ['relation' => 'AND'];

            foreach ($acf_fields as $index => $field) {
                $value_string = $acf_values[$index] ?? '';
                $values = array_filter(explode('+', trim($value_string, '+ ')));

                if (empty($field) || empty($values)) continue;

                $sub_query = ['relation' => 'OR'];

                foreach ($values as $v) {
                    $sub_query[] = [
                        'key'     => sanitize_text_field($field),
                        'value'   => sanitize_text_field($v),
                        'compare' => 'IN',
                    ];
                }

                $meta_query[] = $sub_query;
            }

            $args = [
                'post_type'      => $post_type,
                'posts_per_page' => -1,
                'post_status'    => 'publish',
            ];

            if (count($meta_query) > 1) {
                $args['meta_query'] = $meta_query;
            }

            $query = new WP_Query($args);
            $posts = [];

            foreach ($query->posts as $post) {
                $posts[] = [
                    'id'    => $post->ID,
                    'title' => get_the_title($post),
                    'link'  => get_permalink($post),
                    'acf'   => function_exists('get_fields') ? get_fields($post->ID) : [],
                    'content' => $post->post_content,
                    'fetaured_img' => get_the_post_thumbnail_url($post->ID),
                ];
            }

            return rest_ensure_response($posts);
        },
        'permission_callback' => '__return_true',
        'args' => [
            'post_type' => [
                'required' => true,
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'acf_field' => [
                'required' => false,
            ],
            'acf_value' => [
                'required' => false,
            ],
        ],
    ]);
});
