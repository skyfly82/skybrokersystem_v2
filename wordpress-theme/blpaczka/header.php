<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="profile" href="https://gmpg.org/xfn/11">

    <!-- Preconnect to external fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link sr-only" href="#main"><?php _e('Skip to content', 'blpaczka'); ?></a>

<div id="page" class="site">
    <header id="masthead" class="header site-header" role="banner">
        <div class="container">
            <div class="header__container">
                <div class="site-branding">
                    <?php if (has_custom_logo()) : ?>
                        <div class="site-logo">
                            <?php the_custom_logo(); ?>
                        </div>
                    <?php else : ?>
                        <h1 class="site-title">
                            <a href="<?php echo esc_url(home_url('/')); ?>" class="logo" rel="home">
                                <?php bloginfo('name'); ?>
                            </a>
                        </h1>
                        <?php
                        $description = get_bloginfo('description', 'display');
                        if ($description || is_customize_preview()) :
                        ?>
                            <p class="site-description text-muted"><?php echo $description; ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <nav id="site-navigation" class="nav main-navigation" role="navigation" aria-label="<?php _e('Primary Menu', 'blpaczka'); ?>">
                    <button class="menu-toggle" aria-controls="primary-menu" aria-expanded="false">
                        <span class="sr-only"><?php _e('Main Menu', 'blpaczka'); ?></span>
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>

                    <?php
                    wp_nav_menu(array(
                        'theme_location' => 'primary',
                        'menu_id'        => 'primary-menu',
                        'menu_class'     => 'nav-menu',
                        'container'      => false,
                        'fallback_cb'    => 'blpaczka_default_menu',
                    ));
                    ?>
                </nav>

                <!-- CTA Button -->
                <div class="header-cta">
                    <a href="#contact" class="btn btn--primary"><?php _e('Get Quote', 'blpaczka'); ?></a>
                </div>
            </div>
        </div>
    </header>

    <?php if (is_front_page() && !is_home()) : ?>
        <!-- Hero Section for Front Page -->
        <section class="hero">
            <div class="container">
                <h1 class="hero__title">
                    <?php
                    $hero_title = get_theme_mod('hero_title', __('Fast & Reliable Courier Services', 'blpaczka'));
                    echo esc_html($hero_title);
                    ?>
                </h1>
                <p class="hero__subtitle">
                    <?php
                    $hero_subtitle = get_theme_mod('hero_subtitle', __('Professional shipping solutions across Poland and Europe. Track your packages, calculate costs, and schedule pickups online.', 'blpaczka'));
                    echo esc_html($hero_subtitle);
                    ?>
                </p>
                <div class="hero__cta">
                    <a href="#services" class="btn btn--primary btn--lg"><?php _e('Our Services', 'blpaczka'); ?></a>
                    <a href="#calculator" class="btn btn--outline btn--lg"><?php _e('Calculate Cost', 'blpaczka'); ?></a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <div id="content" class="site-content">