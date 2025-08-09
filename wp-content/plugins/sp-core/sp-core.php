
<?php
/*
Plugin Name: Service Platform Core
Description: Core functionality for Service Platform (roles, assignment logic, DB schema).
Version: 0.1
Author: You
*/
require_once plugin_dir_path(__FILE__) . 'includes/chat-ajax.php';


if (!defined('ABSPATH')) exit;

register_activation_hook(__FILE__, 'sp_core_activate');
function sp_core_activate() {
    // Create roles
    sp_core_add_roles();

    // Create DB tables
    sp_core_create_tables();
}

function sp_core_add_roles() {
    // Client
    if (!get_role('client')) {
        add_role('client', 'Client', [
            'read' => true,
        ]);
    }

    // Project Manager
    if (!get_role('pm')) {
        add_role('pm', 'Project Manager', [
            'read' => true,
        ]);
    }

    // Engineer
    if (!get_role('engineer')) {
        add_role('engineer', 'Engineer', [
            'read' => true,
        ]);
    }

    // Add granular caps
    $pm = get_role('pm');
    if ($pm) {
        $pm->add_cap('sp_create_project');
        $pm->add_cap('sp_assign_engineer');
        $pm->add_cap('sp_view_all_projects');
    }

    $eng = get_role('engineer');
    if ($eng) {
        $eng->add_cap('sp_update_milestone');
    }
}

function sp_core_create_tables() {
    global $wpdb;
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    $charset_collate = $wpdb->get_charset_collate();
    $prefix = $wpdb->prefix;

    $sql = [];

    // Milestones
    $sql[] = "CREATE TABLE {$prefix}sp_milestones (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      project_id BIGINT UNSIGNED NOT NULL,
      description TEXT NOT NULL,
      progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
      review TEXT NULL,
      due_date DATETIME NULL,
      completed_at DATETIME NULL,
      PRIMARY KEY (id),
      KEY project_id (project_id)
    ) $charset_collate;";

    // Chats
    $sql[] = "CREATE TABLE {$prefix}sp_chats (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      project_id BIGINT UNSIGNED NOT NULL,
      sender_id BIGINT UNSIGNED NOT NULL,
      message LONGTEXT NOT NULL,
      is_system_msg TINYINT(1) NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY project_id (project_id),
      KEY sender_id (sender_id)
    ) $charset_collate;";

    // Payments
    $sql[] = "CREATE TABLE {$prefix}sp_payments (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      project_id BIGINT UNSIGNED NOT NULL,
      amount DECIMAL(12,2) NOT NULL,
      paystack_ref VARCHAR(255) NULL,
      status ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY project_id (project_id)
    ) $charset_collate;";

    // Assignments
    $sql[] = "CREATE TABLE {$prefix}sp_assignments (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      project_id BIGINT UNSIGNED NOT NULL,
      engineer_id BIGINT UNSIGNED NOT NULL,
      assigned_by BIGINT UNSIGNED NOT NULL,
      assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      status ENUM('assigned','reassigned','completed') NOT NULL DEFAULT 'assigned',
      PRIMARY KEY (id),
      KEY project_id (project_id),
      KEY engineer_id (engineer_id)
    ) $charset_collate;";

    // Queue (projects waiting for PM)
    $sql[] = "CREATE TABLE {$prefix}sp_project_queue (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      project_id BIGINT UNSIGNED NOT NULL,
      category_id BIGINT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY project_id (project_id)
    ) $charset_collate;";

    foreach ($sql as $s) {
        dbDelta($s);
    }
}



// Add after sp_core_create_tables() function
add_action('wp_login', 'sp_core_track_pm_login');
function sp_core_track_pm_login($user_login) {
    $user = get_user_by('login', $user_login);
    if (in_array('pm', (array)$user->roles)) {
        update_user_meta($user->ID, '_sp_online_status', 1);
        update_user_meta($user->ID, '_sp_online_since', current_time('mysql'));
    }
}

add_action('wp_logout', 'sp_core_track_pm_logout');
function sp_core_track_pm_logout() {
    $user_id = get_current_user_id();
    if (user_can($user_id, 'pm')) {
        update_user_meta($user_id, '_sp_online_status', 0);
    }
}

// Assignment logic
function sp_assign_project($project_id, $category_id) {
    global $wpdb;
    
    // 1. Find category-specific PMs
    $pm_id = $wpdb->get_var($wpdb->prepare(
        "SELECT user_id FROM $wpdb->usermeta 
        WHERE meta_key = '_sp_service_category' 
        AND meta_value = %d 
        AND user_id IN (
            SELECT user_id FROM $wpdb->usermeta 
            WHERE meta_key = '_sp_online_status' 
            AND meta_value = 1
        ) 
        ORDER BY RAND() LIMIT 1",
        $category_id
    ));
    
    // 2. Find any online PM
    if (!$pm_id) {
        $pm_id = $wpdb->get_var(
            "SELECT user_id FROM $wpdb->usermeta 
            WHERE meta_key = '_sp_online_status' 
            AND meta_value = 1 
            AND user_id IN (
                SELECT user_id FROM $wpdb->usermeta 
                WHERE meta_key = '_sp_service_category'
            ) 
            ORDER BY RAND() LIMIT 1"
        );
    }
    
    // 3. Queue if no PM available
    if ($pm_id) {
        update_post_meta($project_id, '_sp_pm_id', $pm_id);
        return $pm_id;
    } else {
        $wpdb->insert($wpdb->prefix.'sp_project_queue', [
            'project_id' => $project_id,
            'category_id' => $category_id,
            'created_at' => current_time('mysql')
        ]);
        return false;
    }
}










// Shortcode handler
add_shortcode('project_submission_form', 'sp_project_submission_shortcode');
function sp_project_submission_shortcode() {
    ob_start();
    ?>
    <form id="sp-project-form" method="post">
        <input type="hidden" name="action" value="submit_project">
        <?php wp_nonce_field('project_submission', 'sp_nonce'); ?>
        
        <div class="form-group">
            <label for="project-title">Project Title</label>
            <input type="text" name="project_title" required>
        </div>
        
        <div class="form-group">
            <label for="project-category">Service Category</label>
            <select name="project_category" required>
                <?php foreach (get_terms('service_category') as $term): ?>
                    <option value="<?= $term->term_id ?>"><?= $term->name ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="project-details">Project Details</label>
            <textarea name="project_details" rows="5" required></textarea>
        </div>
        
        <button type="submit">Submit Project</button>
    </form>
    <?php
    return ob_get_clean();
}

// Form processing
add_action('template_redirect', 'sp_handle_project_submission');
function sp_handle_project_submission() {
    if (!isset($_POST['action']) || $_POST['action'] !== 'submit_project') return;
    
    if (!wp_verify_nonce($_POST['sp_nonce'], 'project_submission')) {
        wp_die('Security check failed');
    }
    
    $current_user = wp_get_current_user();
    
    // Create project
    $project_id = wp_insert_post([
        'post_title'   => sanitize_text_field($_POST['project_title']),
        'post_content' => sanitize_textarea_field($_POST['project_details']),
        'post_type'    => 'project',
        'post_status'  => 'pending',
        'post_author'  => $current_user->ID
    ]);
    
    // Set category
    wp_set_object_terms($project_id, [(int)$_POST['project_category']], 'service_category');
    
    // Assign PM
    $pm_id = sp_assign_project($project_id, (int)$_POST['project_category']);
    
    // Create chat thread
    global $wpdb;
    $wpdb->insert($wpdb->prefix.'sp_chats', [
        'project_id'    => $project_id,
        'sender_id'     => 0, // System
        'message'       => sprintf('Project created by %s', $current_user->display_name),
        'is_system_msg' => 1,
        'created_at'    => current_time('mysql')
    ]);
    
    wp_redirect(home_url('/my-projects'));
    exit;
}








add_action('rest_api_init', function() {
    register_rest_route('sp/v1', '/paystack-webhook', [
        'methods' => 'POST',
        'callback' => 'sp_handle_paystack_webhook',
        'permission_callback' => '__return_true'
    ]);
});

function sp_handle_paystack_webhook($request) {
    $payload = $request->get_json_params();
    $secret = get_option('sp_paystack_secret_key');
    
    // Verify signature
    $computed_signature = hash_hmac('sha512', $payload, $secret);
    if ($computed_signature !== $_SERVER['HTTP_X_PAYSTACK_SIGNATURE']) {
        return new WP_REST_Response('Invalid signature', 401);
    }
    
    if ($payload['event'] === 'charge.success') {
        $project_id = (int)$payload['data']['metadata']['project_id'];
        
        // Update payment status
        global $wpdb;
        $wpdb->update($wpdb->prefix.'sp_payments', [
            'status' => 'success',
            'paystack_ref' => $payload['data']['reference']
        ], ['project_id' => $project_id]);
        
        // Update project status
        wp_update_post(['ID' => $project_id, 'post_status' => 'paid']);
        
        // Add system message
        $wpdb->insert($wpdb->prefix.'sp_chats', [
            'project_id' => $project_id,
            'sender_id' => 0,
            'message' => 'Payment confirmed via Paystack',
            'is_system_msg' => 1,
            'created_at' => current_time('mysql')
        ]);
    }
    
    return new WP_REST_Response('Processed', 200);
}








