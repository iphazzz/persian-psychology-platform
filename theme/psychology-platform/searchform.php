<?php
/**
 * Persian search form.
 *
 * @package PsychologyPlatform
 */

$psy_search_id = 'psy-search-' . wp_unique_id();
?>
<form role="search" method="get" class="psy-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
    <label class="screen-reader-text" for="<?php echo esc_attr( $psy_search_id ); ?>">جست‌وجو در سایت</label>
    <input type="search" id="<?php echo esc_attr( $psy_search_id ); ?>" class="psy-search-form__input" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="جست‌وجو در مقالات و صفحات…">
    <button type="submit" class="psy-btn psy-btn--primary psy-btn--sm">
        <?php echo psy_icon( 'search', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        جست‌وجو
    </button>
</form>
