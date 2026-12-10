<?php
if (!defined('ABSPATH')) { exit; }

define('KHIDMA_THEME_VERSION', '1.0.0');
function khidma_setup() {
    load_theme_textdomain('khidma', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', ['height' => 70, 'width' => 220, 'flex-height' => true, 'flex-width' => true]);
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('align-wide');
    add_theme_support('responsive-embeds');
    add_theme_support('editor-styles');
    add_editor_style('assets/css/editor.css');
    register_nav_menus(['primary' => __('القائمة الرئيسية', 'khidma'), 'footer' => __('قائمة التذييل', 'khidma')]);
}
add_action('after_setup_theme', 'khidma_setup');
function khidma_assets() {
    wp_enqueue_style('khidma-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap', [], null);
    wp_enqueue_style('khidma-style', get_stylesheet_uri(), ['khidma-fonts'], KHIDMA_THEME_VERSION);
    wp_enqueue_script('khidma-navigation', get_template_directory_uri() . '/assets/js/navigation.js', [], KHIDMA_THEME_VERSION, true);
}
add_action('wp_enqueue_scripts', 'khidma_assets');
function khidma_elementor_support() { add_theme_support('elementor'); }
add_action('after_setup_theme', 'khidma_elementor_support');
function khidma_service_request_url($slug = '') {
    if (class_exists('Khidma_Services')) return Khidma_Services::request_url($slug);
    return add_query_arg('service', rawurlencode($slug), home_url('/request-service/'));
}
function khidma_is_elementor_page() {
    if (!did_action('elementor/loaded') || !class_exists('Elementor\\Plugin')) return false;
    return \Elementor\Plugin::$instance->db->is_built_with_elementor(get_the_ID());
}
