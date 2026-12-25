<?php
/**
 * Default page template.
 *
 * @package PsychologyPlatform
 */

get_header();
while ( have_posts() ) :
    the_post();
    $psy_is_woo = function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() );
    $psy_is_received = $psy_is_woo && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' );

    if ( ! $psy_is_received ) {
        psy_page_hero( array(
            'kicker' => $psy_is_woo ? 'فروشگاه پکیج‌های آموزشی' : 'آرام‌نگار',
            'title'  => get_the_title(),
        ) );
    }
    ?>
    <article <?php post_class( 'psy-page' ); ?>>
        <div class="psy-container">
            <div class="<?php echo $psy_is_woo ? 'psy-woo-page' : 'entry-content psy-prose-wrap'; ?>">
                <?php the_content(); ?>
            </div>
        </div>
    </article>
    <?php
endwhile;
get_footer();
