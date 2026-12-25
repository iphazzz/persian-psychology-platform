<?php
/**
 * Single article.
 *
 * @package PsychologyPlatform
 */

get_header();
while ( have_posts() ) :
    the_post();
    $psy_cats = get_the_category();
    $psy_cat  = $psy_cats ? $psy_cats[0] : null;
    $psy_post_id = get_the_ID();
    ?>
    <article <?php post_class( 'psy-article' ); ?>>
        <header class="psy-article__head">
            <div class="psy-container psy-article__head-inner">
                <?php if ( $psy_cat ) : ?>
                    <a class="psy-badge psy-badge--sage" href="<?php echo esc_url( get_category_link( $psy_cat->term_id ) ); ?>"><?php echo esc_html( $psy_cat->name ); ?></a>
                <?php endif; ?>
                <h1><?php the_title(); ?></h1>
                <div class="psy-article__meta">
                    <span><?php echo psy_icon( 'calendar', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( psy_date( get_post_time( 'U', false, $psy_post_id ) ) ); ?></span>
                    <span><?php echo psy_icon( 'clock', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( psy_reading_time( $psy_post_id ) ); ?></span>
                    <?php if ( get_the_author() ) : ?>
                        <span><?php echo psy_icon( 'user', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( get_the_author() ); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <?php if ( has_post_thumbnail() ) : ?>
            <div class="psy-container">
                <figure class="psy-article__media">
                    <?php the_post_thumbnail( 'psy-hero', array( 'loading' => 'eager', 'decoding' => 'async' ) ); ?>
                </figure>
            </div>
        <?php endif; ?>

        <div class="psy-container">
            <div class="entry-content psy-prose-wrap psy-article__content">
                <?php the_content(); ?>
            </div>

            <div class="psy-article__footer">
                <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_theme_url( 'blog' ) ); ?>"><?php echo psy_icon( 'arrow-right', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> بازگشت به مقالات</a>
                <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_theme_url( 'assessments' ) ); ?>">شروع یک آزمون خودشناسی</a>
            </div>
        </div>
    </article>

    <?php
    $psy_related_args = array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 3,
        'post__not_in'   => array( $psy_post_id ),
        'orderby'        => 'date',
        'order'          => 'DESC',
    );
    if ( $psy_cat ) {
        $psy_related_args['category__in'] = array( (int) $psy_cat->term_id );
    }
    $psy_related = get_posts( $psy_related_args );
    if ( $psy_related ) :
        ?>
        <section class="psy-related-posts" aria-labelledby="psy-related-title">
            <div class="psy-container">
                <div class="home-section__head">
                    <div>
                        <p class="psy-eyebrow">ادامه مطالعه</p>
                        <h2 id="psy-related-title">مقالات مرتبط</h2>
                    </div>
                </div>
                <div class="psy-post-grid">
                    <?php foreach ( $psy_related as $psy_related_post ) : ?>
                        <?php get_template_part( 'template-parts/post-card', null, array( 'post_id' => $psy_related_post->ID ) ); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
    <?php
endwhile;
get_footer();
