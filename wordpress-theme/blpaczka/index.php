<?php
/**
 * The main template file
 *
 * This is the most generic template file in a WordPress theme
 * and one of the two required files for a theme (the other being style.css).
 */

get_header(); ?>

<main id="main" class="main" role="main">
    <?php if (have_posts()) : ?>

        <?php if (is_home() && !is_front_page()) : ?>
            <header class="page-header section">
                <div class="container">
                    <h1 class="page-title"><?php single_post_title(); ?></h1>
                </div>
            </header>
        <?php endif; ?>

        <section class="posts-section section">
            <div class="container">
                <div class="posts-grid grid grid--2">
                    <?php while (have_posts()) : the_post(); ?>
                        <article id="post-<?php the_ID(); ?>" <?php post_class('card'); ?>>

                            <?php if (has_post_thumbnail()) : ?>
                                <div class="post-thumbnail mb-4">
                                    <a href="<?php the_permalink(); ?>">
                                        <?php the_post_thumbnail('large', array('class' => 'post-image')); ?>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <header class="entry-header">
                                <?php
                                if (is_singular()) :
                                    the_title('<h1 class="entry-title">', '</h1>');
                                else :
                                    the_title('<h2 class="entry-title"><a href="' . esc_url(get_permalink()) . '" rel="bookmark">', '</a></h2>');
                                endif;
                                ?>

                                <?php if ('post' === get_post_type()) : ?>
                                    <div class="entry-meta text-muted">
                                        <time class="published" datetime="<?php echo get_the_date('c'); ?>">
                                            <?php echo get_the_date(); ?>
                                        </time>
                                        <span class="author">
                                            <?php _e('by', 'blpaczka'); ?> <?php the_author(); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </header>

                            <div class="entry-content">
                                <?php
                                if (is_singular()) :
                                    the_content();
                                else :
                                    the_excerpt();
                                endif;
                                ?>
                            </div>

                            <?php if (!is_singular()) : ?>
                                <footer class="entry-footer">
                                    <a href="<?php the_permalink(); ?>" class="btn btn--outline">
                                        <?php _e('Read More', 'blpaczka'); ?>
                                    </a>
                                </footer>
                            <?php endif; ?>

                        </article>
                    <?php endwhile; ?>
                </div>

                <?php
                // Pagination
                the_posts_pagination(array(
                    'mid_size' => 2,
                    'prev_text' => __('Previous', 'blpaczka'),
                    'next_text' => __('Next', 'blpaczka'),
                ));
                ?>
            </div>
        </section>

    <?php else : ?>

        <section class="no-results section">
            <div class="container text-center">
                <h1 class="page-title"><?php _e('Nothing Found', 'blpaczka'); ?></h1>

                <?php if (is_home() && current_user_can('publish_posts')) : ?>
                    <p><?php printf(__('Ready to publish your first post? <a href="%1$s">Get started here</a>.', 'blpaczka'), esc_url(admin_url('post-new.php'))); ?></p>

                <?php elseif (is_search()) : ?>
                    <p><?php _e('Sorry, but nothing matched your search terms. Please try again with some different keywords.', 'blpaczka'); ?></p>
                    <?php get_search_form(); ?>

                <?php else : ?>
                    <p><?php _e('It seems we can&rsquo;t find what you&rsquo;re looking for. Perhaps searching can help.', 'blpaczka'); ?></p>
                    <?php get_search_form(); ?>

                <?php endif; ?>
            </div>
        </section>

    <?php endif; ?>
</main>

<?php get_footer();