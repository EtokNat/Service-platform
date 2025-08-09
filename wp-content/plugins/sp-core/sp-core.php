<?php
/*
Plugin Name: Service Platform Core
Description: Core functionality for Service Platform (roles, assignment logic, DB schema).
Version: 0.1
Author: You
*/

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
