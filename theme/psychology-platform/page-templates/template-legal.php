<?php
/**
 * Template Name: اطلاعات حقوقی
 *
 * @package PsychologyPlatform
 */

get_header();
while ( have_posts() ) :
    the_post();
    psy_page_hero( array(
        'kicker' => 'اطلاعات حقوقی و شفافیت',
        'title'  => get_the_title(),
        'lead'   => '<p>آخرین به‌روزرسانی این صفحه: ' . esc_html( psy_date( get_the_modified_date( 'U' ), false ) ) . '</p>',
    ) );
    ?>
    <article <?php post_class( 'psy-page psy-legal-page' ); ?>>
        <div class="psy-container">
            <div class="entry-content psy-prose-wrap">
                <?php the_content(); ?>
            </div>
        </div>
    </article>
    <?php
endwhile;
get_footer();
