<?php
/**
 * Template Name: سوالات متداول
 *
 * @package PsychologyPlatform
 */

get_header();
while ( have_posts() ) :
    the_post();
    psy_page_hero( array(
        'kicker' => 'راهنمای کاربران',
        'title'  => get_the_title(),
    ) );
    $psy_faqs = get_posts( array(
        'post_type'      => 'psy_faq',
        'post_status'    => 'publish',
        'posts_per_page' => 60,
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
    ) );
    $psy_schema = array();
    ?>
    <article <?php post_class( 'psy-page psy-faq-page' ); ?>>
        <div class="psy-container">
            <div class="faq-layout">
                <div class="faq-intro entry-content">
                    <?php the_content(); ?>
                    <div class="faq-help-card">
                        <span aria-hidden="true"><?php echo psy_icon( 'mail', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <h2>پاسخ پرسش‌تان را پیدا نکردید؟</h2>
                        <p>پیام خود را از فرم تماس بفرستید تا راهنمایی‌تان کنیم.</p>
                        <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( psy_theme_url( 'contact' ) ); ?>">تماس با ما</a>
                    </div>
                </div>
                <div class="faq-list">
                    <?php if ( ! $psy_faqs ) : ?>
                        <div class="psy-empty"><p>در حال حاضر پرسش متداولی ثبت نشده است.</p></div>
                    <?php else : ?>
                        <?php foreach ( $psy_faqs as $psy_faq ) : ?>
                            <?php
                            $psy_q = get_the_title( $psy_faq->ID );
                            $psy_a = wp_strip_all_tags( (string) $psy_faq->post_content );
                            $psy_schema[] = array(
                                '@type'          => 'Question',
                                'name'           => $psy_q,
                                'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $psy_a ),
                            );
                            ?>
                            <details class="psy-faq-item">
                                <summary><?php echo esc_html( $psy_q ); ?><span class="psy-faq-icon" aria-hidden="true"><?php echo psy_icon( 'plus', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span></summary>
                                <div class="psy-faq-answer"><?php echo wp_kses_post( wpautop( $psy_faq->post_content ) ); ?></div>
                            </details>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </article>
    <?php if ( $psy_schema ) : ?>
        <script type="application/ld+json"><?php echo wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $psy_schema ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
    <?php endif; ?>
    <?php
endwhile;
get_footer();
