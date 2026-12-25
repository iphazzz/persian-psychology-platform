<?php
/**
 * Template Name: خدمات ما
 *
 * @package PsychologyPlatform
 */

get_header();
while ( have_posts() ) :
    the_post();
    psy_page_hero( array(
        'kicker' => 'خدمات ما',
        'title'  => get_the_title(),
    ) );
    ?>
    <article <?php post_class( 'psy-page psy-services-page' ); ?>>
        <div class="psy-container">
            <div class="entry-content psy-prose-wrap">
                <?php the_content(); ?>
            </div>
            <div class="psy-page-cta">
                <div>
                    <h2>از کدام مسیر شروع کنیم؟</h2>
                    <p>یک آزمون کوتاه می‌تواند نقطه شروع روشنی برای یادگیری بعدی باشد.</p>
                </div>
                <div class="psy-page-cta__actions">
                    <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_theme_url( 'assessments' ) ); ?>">مشاهده آزمون‌ها</a>
                    <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_store_url() ); ?>">مشاهده پکیج‌ها</a>
                </div>
            </div>
        </div>
    </article>
    <?php
endwhile;
get_footer();
