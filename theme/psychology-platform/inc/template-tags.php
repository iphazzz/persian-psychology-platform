<?php
/**
 * Presentation helpers and theme fallbacks.
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Return a theme mod with a default.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Default.
 * @return mixed
 */
function psy_mod( $key, $default = '' ) {
    return get_theme_mod( $key, $default );
}

/**
 * Inline SVG icon via the platform icon set.
 *
 * @param string $name  Icon.
 * @param int    $size  Size.
 * @param string $class Extra class.
 * @return string
 */
function psy_icon( $name, $size = 24, $class = '' ) {
    if ( class_exists( 'PSY_Icons' ) ) {
        return PSY_Icons::get( $name, $size, $class );
    }
    return '<span class="psy-icon-fallback" aria-hidden="true">•</span>';
}

/**
 * Get a Jalali date string from MySQL date or timestamp.
 *
 * @param string|int $datetime Date.
 * @param bool       $with_time Include time.
 * @return string
 */
function psy_date( $datetime, $with_time = false ) {
    if ( class_exists( 'PSY_Jalali' ) ) {
        return PSY_Jalali::format( $datetime, $with_time );
    }
    return $datetime ? date_i18n( 'Y-m-d H:i', is_numeric( $datetime ) ? (int) $datetime : strtotime( $datetime ) ) : '';
}

/**
 * Platform page URL with a safe slug fallback when the plugin page map is not installed yet.
 *
 * @param string $key  Core page key.
 * @param array  $args Query args.
 * @return string
 */
function psy_theme_url( $key, $args = array() ) {
    if ( function_exists( 'psy_page_url' ) ) {
        $url = psy_page_url( $key, $args );
        $map = (array) get_option( 'psy_core_pages', array() );
        if ( ! empty( $map[ $key ] ) ) {
            return $url;
        }
    }
    $slugs = array(
        'home'           => '',
        'about'          => 'about',
        'contact'        => 'contact',
        'faq'            => 'faq',
        'services'       => 'services',
        'assessments'    => 'assessments',
        'history'        => 'results-history',
        'couples'        => 'couples',
        'dashboard'      => 'dashboard',
        'login'          => 'login',
        'register'       => 'register',
        'lost_password'  => 'lost-password',
        'reset_password' => 'reset-password',
        'blog'           => 'blog',
        'terms'          => 'terms',
        'privacy'        => 'privacy',
        'store'          => 'store',
        'cart'           => 'cart',
        'checkout'       => 'checkout',
    );
    $base = home_url( '/' );
    if ( ! empty( $slugs[ $key ] ) ) {
        if ( 'store' === $key && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
            $base = get_permalink( wc_get_page_id( 'shop' ) );
        } elseif ( 'cart' === $key && function_exists( 'wc_get_cart_url' ) ) {
            $base = wc_get_cart_url();
        } elseif ( 'checkout' === $key && function_exists( 'wc_get_checkout_url' ) ) {
            $base = wc_get_checkout_url();
        } elseif ( 'blog' === $key && get_option( 'page_for_posts' ) ) {
            $base = get_permalink( (int) get_option( 'page_for_posts' ) );
        } elseif ( 'store' === $key ) {
            return home_url( '/store/' );
        } else {
            $base = home_url( '/' . $slugs[ $key ] . '/' );
        }
    }
    return $args ? add_query_arg( $args, $base ) : $base;
}

/**
 * Store URL.
 *
 * @return string
 */
function psy_store_url() {
    if ( function_exists( 'wc_get_page_id' ) ) {
        $id = wc_get_page_id( 'shop' );
        if ( $id > 0 ) {
            return get_permalink( $id );
        }
    }
    return psy_theme_url( 'store' );
}

/**
 * Brand name.
 *
 * @return string
 */
function psy_brand_name() {
    $name = trim( (string) psy_mod( 'brand_name', 'آرام‌نگار' ) );
    return $name ? $name : get_bloginfo( 'name' );
}

/**
 * Brand tagline.
 *
 * @return string
 */
function psy_brand_tagline() {
    return (string) psy_mod( 'brand_tagline', 'روان‌شناسی برای زندگی روزمره' );
}

/**
 * Brand mark + name for header/footer.
 *
 * @param string $context header|footer|auth.
 */
function psy_render_brand( $context = 'header' ) {
    $name = psy_brand_name();
    if ( has_custom_logo() && 'footer' !== $context && 'auth' !== $context ) {
        the_custom_logo();
        return;
    }
    $tagline = psy_brand_tagline();
    ?>
    <a class="psy-brand psy-brand--<?php echo esc_attr( $context ); ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
        <span class="psy-brand__mark" aria-hidden="true"><?php echo psy_icon( 'leaf', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
        <span class="psy-brand__text">
            <span class="psy-brand__name"><?php echo esc_html( $name ); ?></span>
            <?php if ( $tagline ) : ?>
                <span class="psy-brand__tagline"><?php echo esc_html( $tagline ); ?></span>
            <?php endif; ?>
        </span>
    </a>
    <?php
}

/**
 * Primary menu fallback built from core pages.
 */
function psy_primary_menu_fallback() {
    $map   = (array) get_option( 'psy_core_pages', array() );
    $keys  = array( 'home', 'assessments', 'store', 'couples', 'blog', 'about', 'contact' );
    echo '<ul id="primary-menu" class="primary-menu">';
    foreach ( $keys as $key ) {
        if ( empty( $map[ $key ] ) || ! get_post( (int) $map[ $key ] ) ) {
            continue;
        }
        $url = get_permalink( (int) $map[ $key ] );
        printf( '<li class="menu-item"><a href="%s">%s</a></li>', esc_url( $url ), esc_html( get_the_title( (int) $map[ $key ] ) ) );
    }
    echo '</ul>';
}

/**
 * Footer menu fallback.
 */
function psy_footer_menu_fallback() {
    $map  = (array) get_option( 'psy_core_pages', array() );
    $keys = array( 'about', 'services', 'faq', 'contact', 'terms', 'privacy' );
    echo '<ul class="footer-menu">';
    foreach ( $keys as $key ) {
        if ( empty( $map[ $key ] ) || ! get_post( (int) $map[ $key ] ) ) {
            continue;
        }
        printf( '<li class="menu-item"><a href="%s">%s</a></li>', esc_url( get_permalink( (int) $map[ $key ] ) ), esc_html( get_the_title( (int) $map[ $key ] ) ) );
    }
    echo '</ul>';
}

/**
 * Flash and platform notices.
 */
function psy_theme_flash() {
    if ( function_exists( 'psy_render_flash' ) ) {
        psy_render_flash();
    }
}

/**
 * Rate limiter compatible with the platform helper.
 *
 * @param string $action  Action.
 * @param int    $limit   Limit.
 * @param int    $window  Window seconds.
 * @param string $subject Subject.
 * @return bool
 */
function psy_theme_rate_limit( $action, $limit, $window, $subject = '' ) {
    if ( class_exists( 'PSY_Rate_Limiter' ) ) {
        return PSY_Rate_Limiter::allow( $action, $limit, $window, $subject );
    }
    $ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
    $key   = 'psy_t_rl_' . md5( $action . '|' . $ip . '|' . $subject );
    $count = (int) get_transient( $key );
    if ( $count >= $limit ) {
        return false;
    }
    set_transient( $key, $count + 1, $window );
    return true;
}

/**
 * Flash helper that uses platform storage or a transient bucket.
 *
 * @param string $message Message.
 * @param string $type    success|error|info|warning.
 */
function psy_add_flash( $message, $type = 'success' ) {
    if ( class_exists( 'PSY_Flash' ) ) {
        PSY_Flash::add( $message, $type );
    }
}

/**
 * Redirect with flash and exit.
 *
 * @param string $url     URL.
 * @param string $message Message.
 * @param string $type    Type.
 */
function psy_redirect_flash( $url, $message, $type = 'info' ) {
    if ( $message ) {
        psy_add_flash( $message, $type );
    }
    wp_safe_redirect( $url );
    exit;
}

/**
 * Render a consistent page hero.
 *
 * @param array $args title, kicker, lead, class.
 */
function psy_page_hero( $args = array() ) {
    $args = wp_parse_args( $args, array(
        'title'  => get_the_title(),
        'kicker' => '',
        'lead'   => '',
        'class'  => '',
    ) );
    ?>
    <header class="psy-page-hero <?php echo esc_attr( $args['class'] ); ?>">
        <div class="psy-container">
            <?php if ( $args['kicker'] ) : ?>
                <p class="psy-eyebrow"><?php echo esc_html( $args['kicker'] ); ?></p>
            <?php endif; ?>
            <h1><?php echo esc_html( $args['title'] ); ?></h1>
            <?php if ( $args['lead'] ) : ?>
                <div class="psy-page-hero__lead"><?php echo wp_kses_post( $args['lead'] ); ?></div>
            <?php endif; ?>
        </div>
    </header>
    <?php
}

/**
 * Number of cart items for the header badge.
 *
 * @return int
 */
function psy_cart_count() {
    if ( function_exists( 'WC' ) && WC()->cart ) {
        return (int) WC()->cart->get_cart_contents_count();
    }
    return 0;
}

/**
 * Human-friendly reading time in Persian.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function psy_reading_time( $post_id = 0 ) {
    $post_id = $post_id ? $post_id : get_the_ID();
    $content = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
    $words   = preg_split( '/\s+/u', trim( $content ) );
    $count   = is_array( $words ) ? count( array_filter( $words ) ) : 0;
    $minutes = max( 1, (int) ceil( $count / 180 ) );
    return psy_persian_digits( $minutes ) . ' دقیقه مطالعه';
}

/**
 * Render a homepage product teaser from a WooCommerce product.
 *
 * @param WC_Product $product Product.
 */
function psy_render_package_teaser( $product ) {
    if ( ! $product || ! is_object( $product ) ) {
        return;
    }
    $url   = $product->get_permalink();
    $image = $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), 'psy-card', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ) : '';
    ?>
    <article class="psy-package-teaser">
        <a class="psy-package-teaser__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
            <?php if ( $image ) : ?>
                <?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php else : ?>
                <span class="psy-package-teaser__placeholder">
                    <span class="psy-package-teaser__rings"></span>
                    <?php echo psy_icon( 'book', 36 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
            <?php endif; ?>
        </a>
        <div class="psy-package-teaser__body">
            <h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
            <p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 22, '…' ) ); ?></p>
            <div class="psy-package-teaser__footer">
                <span class="psy-package-teaser__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
                <a class="psy-link" href="<?php echo esc_url( $url ); ?>">مشاهده پکیج <?php echo psy_icon( 'arrow-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
            </div>
        </div>
    </article>
    <?php
}
