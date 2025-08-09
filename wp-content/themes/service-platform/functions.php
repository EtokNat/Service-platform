<?php
if (!defined('ABSPATH')) exit;

add_action('after_setup_theme', 'sp_theme_setup');
function sp_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form','comment-form','gallery','caption']);
    register_nav_menus(['primary' => 'Primary Menu']);
}

// Enqueue styles and scripts
add_action('wp_enqueue_scripts', 'sp_enqueue_assets');
function sp_enqueue_assets() {
    wp_enqueue_style('sp-style', get_stylesheet_uri(), [], '0.1');
    wp_enqueue_script('sp-main', get_template_directory_uri() . '/assets/js/main.js', ['jquery'], '0.1', true);
}

// Register project CPT
add_action('init', 'sp_register_project_cpt');
function sp_register_project_cpt() {
    $labels = [
        'name' => 'Projects',
        'singular_name' => 'Project',
        'add_new' => 'Add Project',
        'add_new_item' => 'Add New Project',
        'edit_item' => 'Edit Project',
    ];
    $args = [
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'has_archive' => false,
        'supports' => ['title','editor','author'],
    ];
    register_post_type('project', $args);

    // Service Category taxonomy
    register_taxonomy('service_category', ['project'], [
        'labels' => ['name' => 'Service Categories', 'singular_name' => 'Service Category'],
        'hierarchical' => true,
        'show_ui' => true,
    ]);
}
