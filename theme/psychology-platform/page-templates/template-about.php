<?php
/**
 * Template Name: درباره ما
 *
 * @package PsychologyPlatform
 */

get_header();
while ( have_posts() ) :
    the_post();
    psy_page_hero( array(
        'kicker' => 'درباره ما',
        'title'  => get_the_title(),
    ) );
    ?>
    <article <?php post_class( 'psy-page psy-about-page' ); ?>>
        <div class="psy-container">
            <div class="entry-content psy-prose-wrap">
                <?php the_content(); ?>
            </div>
        </div>
    </article>
    <?php
endwhile;
get_footer();
