<?php
/**
 * Custom template tags for this theme
 *
 * @package BLPaczka
 */

if (!function_exists('blpaczka_posted_on')) :
    /**
     * Prints HTML with meta information for the current post-date/time
     */
    function blpaczka_posted_on() {
        $time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
        if (get_the_time('U') !== get_the_modified_time('U')) {
            $time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
        }

        $time_string = sprintf($time_string,
            esc_attr(get_the_date(DATE_W3C)),
            esc_html(get_the_date()),
            esc_attr(get_the_modified_date(DATE_W3C)),
            esc_html(get_the_modified_date())
        );

        $posted_on = sprintf(
            /* translators: %s: post date. */
            esc_html_x('Posted on %s', 'post date', 'blpaczka'),
            '<a href="' . esc_url(get_permalink()) . '" rel="bookmark">' . $time_string . '</a>'
        );

        echo '<span class="posted-on">' . $posted_on . '</span>'; // WPCS: XSS OK.
    }
endif;

if (!function_exists('blpaczka_posted_by')) :
    /**
     * Prints HTML with meta information for the current author
     */
    function blpaczka_posted_by() {
        $byline = sprintf(
            /* translators: %s: post author. */
            esc_html_x('by %s', 'post author', 'blpaczka'),
            '<span class="author vcard"><a class="url fn n" href="' . esc_url(get_author_posts_url(get_the_author_meta('ID'))) . '">' . esc_html(get_the_author()) . '</a></span>'
        );

        echo '<span class="byline"> ' . $byline . '</span>'; // WPCS: XSS OK.
    }
endif;

if (!function_exists('blpaczka_entry_footer')) :
    /**
     * Prints HTML with meta information for the categories, tags and comments
     */
    function blpaczka_entry_footer() {
        // Hide category and tag text for pages
        if ('post' === get_post_type()) {
            /* translators: used between list items, there is a space after the comma */
            $categories_list = get_the_category_list(esc_html__(', ', 'blpaczka'));
            if ($categories_list) {
                /* translators: 1: list of categories. */
                printf('<span class="cat-links">' . esc_html__('Posted in %1$s', 'blpaczka') . '</span>', $categories_list); // WPCS: XSS OK.
            }

            /* translators: used between list items, there is a space after the comma */
            $tags_list = get_the_tag_list('', esc_html_x(', ', 'list item separator', 'blpaczka'));
            if ($tags_list) {
                /* translators: 1: list of tags. */
                printf('<span class="tags-links">' . esc_html__('Tagged %1$s', 'blpaczka') . '</span>', $tags_list); // WPCS: XSS OK.
            }
        }

        if (!is_single() && !post_password_required() && (comments_open() || get_comments_number())) {
            echo '<span class="comments-link">';
            comments_popup_link(
                sprintf(
                    wp_kses(
                        /* translators: %s: post title */
                        __('Leave a Comment<span class="screen-reader-text"> on %s</span>', 'blpaczka'),
                        array(
                            'span' => array(
                                'class' => array(),
                            ),
                        )
                    ),
                    get_the_title()
                )
            );
            echo '</span>';
        }

        edit_post_link(
            sprintf(
                wp_kses(
                    /* translators: %s: Name of current post. Only visible to screen readers */
                    __('Edit <span class="screen-reader-text">%s</span>', 'blpaczka'),
                    array(
                        'span' => array(
                            'class' => array(),
                        ),
                    )
                ),
                get_the_title()
            ),
            '<span class="edit-link">',
            '</span>'
        );
    }
endif;

if (!function_exists('blpaczka_post_thumbnail')) :
    /**
     * Displays an optional post thumbnail
     */
    function blpaczka_post_thumbnail() {
        if (post_password_required() || is_attachment() || !has_post_thumbnail()) {
            return;
        }

        if (is_singular()) :
            ?>
            <div class="post-thumbnail">
                <?php the_post_thumbnail('large', array('class' => 'img-responsive')); ?>
            </div><!-- .post-thumbnail -->
        <?php else : ?>
            <a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
                <?php
                the_post_thumbnail('medium', array(
                    'alt' => the_title_attribute(array(
                        'echo' => false,
                    )),
                    'class' => 'img-responsive'
                ));
                ?>
            </a>
        <?php
        endif; // End is_singular().
    }
endif;

if (!function_exists('blpaczka_comment_form')) :
    /**
     * Custom comment form
     */
    function blpaczka_comment_form() {
        $fields = array(
            'author' => '<div class="form-group"><label for="author">' . __('Name', 'blpaczka') . ' <span class="required">*</span></label><input id="author" name="author" type="text" value="' . esc_attr($commenter['comment_author']) . '" size="30" required></div>',
            'email'  => '<div class="form-group"><label for="email">' . __('Email', 'blpaczka') . ' <span class="required">*</span></label><input id="email" name="email" type="email" value="' . esc_attr($commenter['comment_author_email']) . '" size="30" required></div>',
            'url'    => '<div class="form-group"><label for="url">' . __('Website', 'blpaczka') . '</label><input id="url" name="url" type="url" value="' . esc_attr($commenter['comment_author_url']) . '" size="30"></div>',
        );

        $args = array(
            'fields'               => $fields,
            'comment_field'        => '<div class="form-group"><label for="comment">' . __('Comment', 'blpaczka') . ' <span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="8" required></textarea></div>',
            'submit_button'        => '<button name="submit" type="submit" id="submit" class="btn btn--primary">%4$s</button>',
            'submit_field'         => '<div class="form-actions">%1$s %2$s</div>',
            'title_reply'          => __('Leave a Reply', 'blpaczka'),
            'title_reply_to'       => __('Leave a Reply to %s', 'blpaczka'),
            'cancel_reply_link'    => __('Cancel Reply', 'blpaczka'),
            'label_submit'         => __('Post Comment', 'blpaczka'),
        );

        comment_form($args);
    }
endif;

if (!function_exists('blpaczka_breadcrumbs')) :
    /**
     * Display breadcrumb navigation
     */
    function blpaczka_breadcrumbs() {
        if (is_front_page()) {
            return;
        }

        echo '<nav class="breadcrumbs" aria-label="' . __('Breadcrumb Navigation', 'blpaczka') . '">';
        echo '<ol class="breadcrumb-list">';

        // Home link
        echo '<li class="breadcrumb-item"><a href="' . home_url() . '">' . __('Home', 'blpaczka') . '</a></li>';

        if (is_category() || is_single()) {
            echo '<li class="breadcrumb-item">';
            the_category(' ');
            echo '</li>';

            if (is_single()) {
                echo '<li class="breadcrumb-item active" aria-current="page">';
                the_title();
                echo '</li>';
            }
        } elseif (is_page()) {
            if ($post->post_parent) {
                $ancestors = get_post_ancestors(get_the_ID());
                $ancestors = array_reverse($ancestors);

                foreach ($ancestors as $crumb) {
                    echo '<li class="breadcrumb-item"><a href="' . get_permalink($crumb) . '">' . get_the_title($crumb) . '</a></li>';
                }
            }

            echo '<li class="breadcrumb-item active" aria-current="page">' . get_the_title() . '</li>';
        } elseif (is_search()) {
            echo '<li class="breadcrumb-item active" aria-current="page">' . __('Search Results', 'blpaczka') . '</li>';
        } elseif (is_404()) {
            echo '<li class="breadcrumb-item active" aria-current="page">' . __('Page Not Found', 'blpaczka') . '</li>';
        }

        echo '</ol>';
        echo '</nav>';
    }
endif;