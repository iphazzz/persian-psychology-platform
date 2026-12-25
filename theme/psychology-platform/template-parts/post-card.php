<?php
/**
 * Article card.
 *
 * @package PsychologyPlatform
 */

$psy_post_id = isset( $args['post_id'] ) ? (int) $args['post_id'] : get_the_ID();
if ( ! $psy_post_id ) {
    return;
}
$psy_cats = get_the_category( $psy_post_id );
$psy_cat  = $psy_cats ? $psy_cats[0] : null;
$psy_url  = get_permalink( $psy_post_id );
?>
<article class="psy-post-card">
    <?php if ( has_post_thumbnail( $psy_post_id ) ) : ?>
        <a class="psy-post-card__media" href="<?php echo esc_url( $psy_url ); ?>" tabindex="-1" aria-hidden="true">
            <?php echo get_the_post_thumbnail( $psy_post_id, 'psy-card', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </a>
    <?php endif; ?>
    <div class="psy-post-card__body">
        <div class="psy-post-card__meta">
            <?php if ( $psy_cat ) : ?>
                <a class="psy-post-card__cat" href="<?php echo esc_url( get_category_link( $psy_cat->term_id ) ); ?>"><?php echo esc_html( $psy_cat->name ); ?></a>
            <?php endif; ?>
            <span><?php echo esc_html( psy_date( get_post_time( 'U', false, $psy_post_id ) ) ); ?></span>
        </div>
        <h3 class="psy-post-card__title"><a href="<?php echo esc_url( $psy_url ); ?>"><?php echo esc_html( get_the_title( $psy_post_id ) ); ?></a></h3>
        <p class="psy-post-card__excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $psy_post_id ) ), 24, '…' ) ); ?></p>
        <div class="psy-post-card__footer">
            <span><?php echo esc_html( psy_reading_time( $psy_post_id ) ); ?></span>
            <a class="psy-link" href="<?php echo esc_url( $psy_url ); ?>"><?php echo 'post' === get_post_type( $psy_post_id ) ? 'خواندن مقاله' : 'مشاهده صفحه'; ?> <?php echo psy_icon( 'arrow-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
        </div>
    </div>
</article>
