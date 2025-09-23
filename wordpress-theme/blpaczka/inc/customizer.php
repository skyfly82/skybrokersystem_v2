<?php
/**
 * BLPaczka Theme Customizer
 *
 * @package BLPaczka
 */

/**
 * Add postMessage support for site title and description for the Theme Customizer
 */
function blpaczka_customize_register($wp_customize) {
    $wp_customize->get_setting('blogname')->transport         = 'postMessage';
    $wp_customize->get_setting('blogdescription')->transport  = 'postMessage';
    $wp_customize->get_setting('header_textcolor')->transport = 'postMessage';

    if (isset($wp_customize->selective_refresh)) {
        $wp_customize->selective_refresh->add_partial('blogname', array(
            'selector'        => '.site-title a',
            'render_callback' => 'blpaczka_customize_partial_blogname',
        ));
        $wp_customize->selective_refresh->add_partial('blogdescription', array(
            'selector'        => '.site-description',
            'render_callback' => 'blpaczka_customize_partial_blogdescription',
        ));
    }

    // Brand Colors Section
    $wp_customize->add_section('brand_colors', array(
        'title'    => __('Brand Colors', 'blpaczka'),
        'priority' => 30,
    ));

    // Primary Brand Color
    $wp_customize->add_setting('brand_primary_color', array(
        'default'           => '#0066CC',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'postMessage',
    ));

    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'brand_primary_color', array(
        'label'   => __('Primary Brand Color', 'blpaczka'),
        'section' => 'brand_colors',
    )));

    // Secondary Brand Color
    $wp_customize->add_setting('brand_secondary_color', array(
        'default'           => '#00A651',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'postMessage',
    ));

    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'brand_secondary_color', array(
        'label'   => __('Secondary Brand Color', 'blpaczka'),
        'section' => 'brand_colors',
    )));

    // Accent Color
    $wp_customize->add_setting('brand_accent_color', array(
        'default'           => '#FF6B35',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'postMessage',
    ));

    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'brand_accent_color', array(
        'label'   => __('Accent Color', 'blpaczka'),
        'section' => 'brand_colors',
    )));

    // Typography Section
    $wp_customize->add_section('typography', array(
        'title'    => __('Typography', 'blpaczka'),
        'priority' => 35,
    ));

    // Heading Font
    $wp_customize->add_setting('heading_font', array(
        'default'           => 'Poppins',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ));

    $wp_customize->add_control('heading_font', array(
        'label'   => __('Heading Font', 'blpaczka'),
        'section' => 'typography',
        'type'    => 'select',
        'choices' => array(
            'Poppins'     => 'Poppins',
            'Roboto'      => 'Roboto',
            'Open Sans'   => 'Open Sans',
            'Lato'        => 'Lato',
            'Montserrat'  => 'Montserrat',
        ),
    ));

    // Body Font
    $wp_customize->add_setting('body_font', array(
        'default'           => 'Inter',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ));

    $wp_customize->add_control('body_font', array(
        'label'   => __('Body Font', 'blpaczka'),
        'section' => 'typography',
        'type'    => 'select',
        'choices' => array(
            'Inter'       => 'Inter',
            'Roboto'      => 'Roboto',
            'Open Sans'   => 'Open Sans',
            'Source Sans' => 'Source Sans Pro',
            'Lato'        => 'Lato',
        ),
    ));

    // Layout Options Section
    $wp_customize->add_section('layout_options', array(
        'title'    => __('Layout Options', 'blpaczka'),
        'priority' => 40,
    ));

    // Container Width
    $wp_customize->add_setting('container_width', array(
        'default'           => '1200',
        'sanitize_callback' => 'absint',
        'transport'         => 'postMessage',
    ));

    $wp_customize->add_control('container_width', array(
        'label'       => __('Container Width (px)', 'blpaczka'),
        'section'     => 'layout_options',
        'type'        => 'number',
        'input_attrs' => array(
            'min'  => 960,
            'max'  => 1400,
            'step' => 20,
        ),
    ));

    // Sidebar Layout
    $wp_customize->add_setting('sidebar_layout', array(
        'default'           => 'right',
        'sanitize_callback' => 'blpaczka_sanitize_sidebar_layout',
    ));

    $wp_customize->add_control('sidebar_layout', array(
        'label'   => __('Sidebar Layout', 'blpaczka'),
        'section' => 'layout_options',
        'type'    => 'radio',
        'choices' => array(
            'left'  => __('Left Sidebar', 'blpaczka'),
            'right' => __('Right Sidebar', 'blpaczka'),
            'none'  => __('No Sidebar', 'blpaczka'),
        ),
    ));

    // Social Media Section
    $wp_customize->add_section('social_media', array(
        'title'    => __('Social Media', 'blpaczka'),
        'priority' => 50,
    ));

    // Social Media Links
    $social_networks = array(
        'facebook'  => 'Facebook',
        'twitter'   => 'Twitter',
        'instagram' => 'Instagram',
        'linkedin'  => 'LinkedIn',
        'youtube'   => 'YouTube',
    );

    foreach ($social_networks as $network => $label) {
        $wp_customize->add_setting('social_' . $network, array(
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
        ));

        $wp_customize->add_control('social_' . $network, array(
            'label'   => $label . ' ' . __('URL', 'blpaczka'),
            'section' => 'social_media',
            'type'    => 'url',
        ));
    }

    // Footer Section
    $wp_customize->add_section('footer_options', array(
        'title'    => __('Footer Options', 'blpaczka'),
        'priority' => 60,
    ));

    // Footer Text
    $wp_customize->add_setting('footer_text', array(
        'default'           => sprintf(__('© %d %s. All rights reserved.', 'blpaczka'), date('Y'), get_bloginfo('name')),
        'sanitize_callback' => 'wp_kses_post',
        'transport'         => 'postMessage',
    ));

    $wp_customize->add_control('footer_text', array(
        'label'   => __('Footer Copyright Text', 'blpaczka'),
        'section' => 'footer_options',
        'type'    => 'textarea',
    ));

    // Show Footer Widgets
    $wp_customize->add_setting('show_footer_widgets', array(
        'default'           => true,
        'sanitize_callback' => 'wp_validate_boolean',
    ));

    $wp_customize->add_control('show_footer_widgets', array(
        'label'   => __('Show Footer Widgets', 'blpaczka'),
        'section' => 'footer_options',
        'type'    => 'checkbox',
    ));
}
add_action('customize_register', 'blpaczka_customize_register');

/**
 * Render the site title for the selective refresh partial
 */
function blpaczka_customize_partial_blogname() {
    bloginfo('name');
}

/**
 * Render the site tagline for the selective refresh partial
 */
function blpaczka_customize_partial_blogdescription() {
    bloginfo('description');
}

/**
 * Sanitize sidebar layout option
 */
function blpaczka_sanitize_sidebar_layout($input) {
    $valid = array('left', 'right', 'none');
    return in_array($input, $valid) ? $input : 'right';
}

/**
 * Binds JS handlers to make Theme Customizer preview reload changes asynchronously
 */
function blpaczka_customize_preview_js() {
    wp_enqueue_script('blpaczka-customizer', get_template_directory_uri() . '/assets/js/customizer.js', array('customize-preview'), '1.0.0', true);
}
add_action('customize_preview_init', 'blpaczka_customize_preview_js');

/**
 * Output custom CSS for customizer options
 */
function blpaczka_customizer_css() {
    $primary_color   = get_theme_mod('brand_primary_color', '#0066CC');
    $secondary_color = get_theme_mod('brand_secondary_color', '#00A651');
    $accent_color    = get_theme_mod('brand_accent_color', '#FF6B35');
    $heading_font    = get_theme_mod('heading_font', 'Poppins');
    $body_font       = get_theme_mod('body_font', 'Inter');
    $container_width = get_theme_mod('container_width', 1200);

    ?>
    <style type="text/css">
        :root {
            --brand-primary: <?php echo esc_html($primary_color); ?>;
            --brand-secondary: <?php echo esc_html($secondary_color); ?>;
            --brand-accent: <?php echo esc_html($accent_color); ?>;
            --font-family-heading: '<?php echo esc_html($heading_font); ?>', var(--font-family-primary);
            --font-family-primary: '<?php echo esc_html($body_font); ?>', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .container {
            max-width: <?php echo esc_html($container_width); ?>px;
        }

        /* Dynamic color variations */
        .btn--primary:hover {
            background-color: <?php echo blpaczka_adjust_brightness($primary_color, -20); ?>;
        }

        .btn--secondary:hover {
            background-color: <?php echo blpaczka_adjust_brightness($secondary_color, -20); ?>;
        }

        .hero {
            background: linear-gradient(135deg, <?php echo esc_html($primary_color); ?> 0%, <?php echo esc_html($secondary_color); ?> 100%);
        }

        /* Font imports */
        @import url('https://fonts.googleapis.com/css2?family=<?php echo str_replace(' ', '+', $heading_font); ?>:wght@400;500;600;700&family=<?php echo str_replace(' ', '+', $body_font); ?>:wght@300;400;500;600;700&display=swap');
    </style>
    <?php
}
add_action('wp_head', 'blpaczka_customizer_css');

/**
 * Helper function to adjust color brightness
 */
function blpaczka_adjust_brightness($hex, $steps) {
    // Steps should be between -255 and 255. Negative = darker, positive = lighter
    $steps = max(-255, min(255, $steps));

    // Normalize into a six character long hex string
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex, 0, 1), 2) . str_repeat(substr($hex, 1, 1), 2) . str_repeat(substr($hex, 2, 1), 2);
    }

    // Split into three parts: R, G and B
    $color_parts = str_split($hex, 2);
    $return = '#';

    foreach ($color_parts as $color) {
        $color   = hexdec($color); // Convert to decimal
        $color   = max(0, min(255, $color + $steps)); // Adjust color
        $return .= str_pad(dechex($color), 2, '0', STR_PAD_LEFT); // Make two char hex code
    }

    return $return;
}