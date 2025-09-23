<?php
/**
 * BLPaczka Theme Functions
 *
 * @package BLPaczka
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Theme Setup
 */
function blpaczka_setup() {
    // Load theme textdomain
    load_theme_textdomain('blpaczka', get_template_directory() . '/languages');

    // Add default posts and comments RSS feed links
    add_theme_support('automatic-feed-links');

    // Let WordPress manage the document title
    add_theme_support('title-tag');

    // Enable support for Post Thumbnails
    add_theme_support('post-thumbnails');

    // Set default Post Thumbnail size
    set_post_thumbnail_size(1200, 800, true);

    // Add additional image sizes
    add_image_size('blpaczka-medium', 600, 400, true);
    add_image_size('blpaczka-small', 300, 200, true);

    // Register navigation menus
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'blpaczka'),
        'footer'  => __('Footer Menu', 'blpaczka'),
    ));

    // Switch default core markup to output valid HTML5
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
    ));

    // Set up the WordPress core custom background feature
    add_theme_support('custom-background', apply_filters('blpaczka_custom_background_args', array(
        'default-color' => 'ffffff',
        'default-image' => '',
    )));

    // Add theme support for selective refresh for widgets
    add_theme_support('customize-selective-refresh-widgets');

    // Add support for custom logo
    add_theme_support('custom-logo', array(
        'height'      => 100,
        'width'       => 300,
        'flex-width'  => true,
        'flex-height' => true,
    ));

    // Add support for editor styles
    add_theme_support('editor-styles');
    add_editor_style('assets/css/editor-style.css');

    // Add support for wide alignment
    add_theme_support('align-wide');

    // Add support for block patterns
    add_theme_support('core-block-patterns');
}
add_action('after_setup_theme', 'blpaczka_setup');

/**
 * Set the content width
 */
function blpaczka_content_width() {
    $GLOBALS['content_width'] = apply_filters('blpaczka_content_width', 1200);
}
add_action('after_setup_theme', 'blpaczka_content_width', 0);

/**
 * Enqueue scripts and styles
 */
function blpaczka_scripts() {
    // Main stylesheet
    wp_enqueue_style('blpaczka-style', get_stylesheet_uri(), array(), '1.0.0');

    // Custom JavaScript
    wp_enqueue_script('blpaczka-js', get_template_directory_uri() . '/assets/js/main.js', array(), '1.0.0', true);

    // Comment reply script
    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }

    // Localize script for AJAX
    wp_localize_script('blpaczka-js', 'blpaczka_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('blpaczka_nonce'),
    ));
}
add_action('wp_enqueue_scripts', 'blpaczka_scripts');

/**
 * Register widget area
 */
function blpaczka_widgets_init() {
    register_sidebar(array(
        'name'          => __('Main Sidebar', 'blpaczka'),
        'id'            => 'sidebar-1',
        'description'   => __('Add widgets here.', 'blpaczka'),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ));

    register_sidebar(array(
        'name'          => __('Footer 1', 'blpaczka'),
        'id'            => 'footer-1',
        'description'   => __('Add widgets here for footer column 1.', 'blpaczka'),
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ));

    register_sidebar(array(
        'name'          => __('Footer 2', 'blpaczka'),
        'id'            => 'footer-2',
        'description'   => __('Add widgets here for footer column 2.', 'blpaczka'),
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ));

    register_sidebar(array(
        'name'          => __('Footer 3', 'blpaczka'),
        'id'            => 'footer-3',
        'description'   => __('Add widgets here for footer column 3.', 'blpaczka'),
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ));
}
add_action('widgets_init', 'blpaczka_widgets_init');

/**
 * Default menu fallback
 */
function blpaczka_default_menu() {
    echo '<ul class="nav-menu">';
    echo '<li><a href="' . esc_url(home_url('/')) . '" class="nav__link">' . __('Home', 'blpaczka') . '</a></li>';
    echo '<li><a href="#services" class="nav__link">' . __('Services', 'blpaczka') . '</a></li>';
    echo '<li><a href="#about" class="nav__link">' . __('About', 'blpaczka') . '</a></li>';
    echo '<li><a href="#contact" class="nav__link">' . __('Contact', 'blpaczka') . '</a></li>';
    echo '</ul>';
}

/**
 * Custom excerpt length
 */
function blpaczka_excerpt_length($length) {
    return 30;
}
add_filter('excerpt_length', 'blpaczka_excerpt_length', 999);

/**
 * Custom excerpt more
 */
function blpaczka_excerpt_more($more) {
    return '...';
}
add_filter('excerpt_more', 'blpaczka_excerpt_more');

/**
 * Add custom classes to body
 */
function blpaczka_body_classes($classes) {
    // Add class of hfeed to non-singular pages
    if (!is_singular()) {
        $classes[] = 'hfeed';
    }

    // Add class if we're viewing the Customizer for easier styling of theme options
    if (is_customize_preview()) {
        $classes[] = 'customizer-preview';
    }

    return $classes;
}
add_filter('body_class', 'blpaczka_body_classes');

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments
 */
function blpaczka_pingback_header() {
    if (is_singular() && pings_open()) {
        printf('<link rel="pingback" href="%s">', esc_url(get_bloginfo('pingback_url')));
    }
}
add_action('wp_head', 'blpaczka_pingback_header');

/**
 * Customizer additions
 */
function blpaczka_customize_register($wp_customize) {
    // Hero Section
    $wp_customize->add_section('hero_section', array(
        'title'    => __('Hero Section', 'blpaczka'),
        'priority' => 30,
    ));

    // Hero Title
    $wp_customize->add_setting('hero_title', array(
        'default'           => __('Fast & Reliable Courier Services', 'blpaczka'),
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('hero_title', array(
        'label'   => __('Hero Title', 'blpaczka'),
        'section' => 'hero_section',
        'type'    => 'text',
    ));

    // Hero Subtitle
    $wp_customize->add_setting('hero_subtitle', array(
        'default'           => __('Professional shipping solutions across Poland and Europe. Track your packages, calculate costs, and schedule pickups online.', 'blpaczka'),
        'sanitize_callback' => 'sanitize_textarea_field',
    ));

    $wp_customize->add_control('hero_subtitle', array(
        'label'   => __('Hero Subtitle', 'blpaczka'),
        'section' => 'hero_section',
        'type'    => 'textarea',
    ));

    // Contact Information Section
    $wp_customize->add_section('contact_info', array(
        'title'    => __('Contact Information', 'blpaczka'),
        'priority' => 40,
    ));

    // Phone Number
    $wp_customize->add_setting('contact_phone', array(
        'default'           => '+48 123 456 789',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('contact_phone', array(
        'label'   => __('Phone Number', 'blpaczka'),
        'section' => 'contact_info',
        'type'    => 'text',
    ));

    // Email Address
    $wp_customize->add_setting('contact_email', array(
        'default'           => 'info@blpaczka.com',
        'sanitize_callback' => 'sanitize_email',
    ));

    $wp_customize->add_control('contact_email', array(
        'label'   => __('Email Address', 'blpaczka'),
        'section' => 'contact_info',
        'type'    => 'email',
    ));

    // Address
    $wp_customize->add_setting('contact_address', array(
        'default'           => 'ul. Przykładowa 123, 00-001 Warszawa, Poland',
        'sanitize_callback' => 'sanitize_textarea_field',
    ));

    $wp_customize->add_control('contact_address', array(
        'label'   => __('Address', 'blpaczka'),
        'section' => 'contact_info',
        'type'    => 'textarea',
    ));
}
add_action('customize_register', 'blpaczka_customize_register');

/**
 * AJAX handlers for theme functionality
 */

// Cost calculator AJAX handler
function blpaczka_calculate_shipping_cost() {
    check_ajax_referer('blpaczka_nonce', 'nonce');

    $from = sanitize_text_field($_POST['from']);
    $to = sanitize_text_field($_POST['to']);
    $weight = floatval($_POST['weight']);
    $service = sanitize_text_field($_POST['service']);

    // Mock calculation - in real implementation, integrate with actual shipping APIs
    $base_cost = 15.00;
    $weight_cost = $weight * 2.50;
    $service_multiplier = ($service === 'express') ? 1.5 : 1.0;

    $total_cost = ($base_cost + $weight_cost) * $service_multiplier;

    wp_send_json_success(array(
        'cost' => number_format($total_cost, 2),
        'currency' => 'PLN'
    ));
}
add_action('wp_ajax_calculate_shipping_cost', 'blpaczka_calculate_shipping_cost');
add_action('wp_ajax_nopriv_calculate_shipping_cost', 'blpaczka_calculate_shipping_cost');

// Package tracking AJAX handler
function blpaczka_track_package() {
    check_ajax_referer('blpaczka_nonce', 'nonce');

    $tracking_number = sanitize_text_field($_POST['tracking_number']);

    // Mock tracking data - in real implementation, integrate with actual tracking APIs
    $tracking_data = array(
        'tracking_number' => $tracking_number,
        'status' => 'In Transit',
        'last_update' => current_time('mysql'),
        'location' => 'Warsaw Distribution Center',
        'events' => array(
            array(
                'date' => date('Y-m-d H:i:s', strtotime('-2 days')),
                'status' => 'Package picked up',
                'location' => 'Kraków'
            ),
            array(
                'date' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'status' => 'In transit',
                'location' => 'Warsaw Distribution Center'
            ),
            array(
                'date' => current_time('mysql'),
                'status' => 'Out for delivery',
                'location' => 'Warsaw'
            )
        )
    );

    wp_send_json_success($tracking_data);
}
add_action('wp_ajax_track_package', 'blpaczka_track_package');
add_action('wp_ajax_nopriv_track_package', 'blpaczka_track_package');

/**
 * Security enhancements
 */

// Remove WordPress version from head
remove_action('wp_head', 'wp_generator');

// Disable XML-RPC
add_filter('xmlrpc_enabled', '__return_false');

// Remove really simple discovery link
remove_action('wp_head', 'rsd_link');

// Remove wlwmanifest.xml link
remove_action('wp_head', 'wlwmanifest_link');

/**
 * Performance optimizations
 */

// Remove query strings from static resources
function blpaczka_remove_query_strings($src) {
    if (strpos($src, '?ver=')) {
        $src = remove_query_arg('ver', $src);
    }
    return $src;
}
add_filter('style_loader_src', 'blpaczka_remove_query_strings', 10, 1);
add_filter('script_loader_src', 'blpaczka_remove_query_strings', 10, 1);

// Optimize jQuery loading
function blpaczka_optimize_jquery() {
    if (!is_admin() && !is_customize_preview()) {
        wp_deregister_script('jquery');
        wp_register_script('jquery', includes_url('/js/jquery/jquery.min.js'), false, NULL, true);
        wp_enqueue_script('jquery');
    }
}
add_action('wp_enqueue_scripts', 'blpaczka_optimize_jquery');

/**
 * SEO enhancements
 */

// Add schema markup for organization
function blpaczka_schema_markup() {
    if (is_front_page()) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => get_bloginfo('name'),
            'url' => home_url(),
            'description' => get_bloginfo('description'),
            'contactPoint' => array(
                '@type' => 'ContactPoint',
                'telephone' => get_theme_mod('contact_phone', '+48 123 456 789'),
                'contactType' => 'customer service'
            )
        );

        echo '<script type="application/ld+json">' . json_encode($schema) . '</script>';
    }
}
add_action('wp_head', 'blpaczka_schema_markup');

/**
 * Custom post types for services (if needed)
 */
function blpaczka_register_custom_post_types() {
    // Services post type
    register_post_type('service', array(
        'labels' => array(
            'name' => __('Services', 'blpaczka'),
            'singular_name' => __('Service', 'blpaczka'),
        ),
        'public' => true,
        'has_archive' => true,
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
        'menu_icon' => 'dashicons-admin-tools',
    ));

    // Testimonials post type
    register_post_type('testimonial', array(
        'labels' => array(
            'name' => __('Testimonials', 'blpaczka'),
            'singular_name' => __('Testimonial', 'blpaczka'),
        ),
        'public' => true,
        'supports' => array('title', 'editor', 'thumbnail'),
        'menu_icon' => 'dashicons-format-quote',
    ));
}
add_action('init', 'blpaczka_register_custom_post_types');

/**
 * Include additional theme files
 */
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/customizer.php';