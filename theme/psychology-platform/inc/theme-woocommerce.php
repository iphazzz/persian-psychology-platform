<?php
/**
 * WooCommerce theme integration (loaded only when WooCommerce is active).
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Declare WooCommerce support.
 */
function psy_woo_setup() {
    add_theme_support( 'woocommerce', array(
        'thumbnail_image_width' => 600,
        'single_image_width'    => 900,
        'product_grid'          => array(
            'default_columns' => 3,
            'default_rows'    => 3,
            'min_columns'     => 2,
            'max_columns'     => 3,
        ),
    ) );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'psy_woo_setup', 20 );

/**
 * Replace default Woo wrappers with the themed container.
 */
function psy_woo_layout() {
    remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
    remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
    remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
    remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
    add_action( 'woocommerce_before_main_content', 'psy_woo_wrapper_open', 10 );
    add_action( 'woocommerce_after_main_content', 'psy_woo_wrapper_close', 10 );
}
add_action( 'init', 'psy_woo_layout' );

/**
 * Open shop container.
 */
function psy_woo_wrapper_open() {
    echo '<div class="psy-woo-shell"><div class="psy-container">';
}

/**
 * Close shop container.
 */
function psy_woo_wrapper_close() {
    echo '</div></div>';
}

/**
 * Product grid density.
 *
 * @return int
 */
function psy_woo_loop_columns() {
    return 3;
}
add_filter( 'loop_shop_columns', 'psy_woo_loop_columns' );

/**
 * Products per page.
 *
 * @return int
 */
function psy_woo_products_per_page() {
    return 9;
}
add_filter( 'loop_shop_per_page', 'psy_woo_products_per_page', 20 );

/**
 * Related products count and columns.
 *
 * @param array $args Related args.
 * @return array
 */
function psy_woo_related_args( $args ) {
    $args['posts_per_page'] = 3;
    $args['columns']        = 3;
    return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'psy_woo_related_args' );

/**
 * Branded placeholder image as an inline SVG.
 *
 * @return string
 */
function psy_woo_placeholder_src() {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 760 500" role="img" aria-label="پکیج آموزشی"><rect width="760" height="500" fill="#e8efe9"/><circle cx="590" cy="115" r="170" fill="none" stroke="#b9cfc0" stroke-width="2"/><circle cx="590" cy="115" r="125" fill="none" stroke="#cbb9a9" stroke-width="2" stroke-dasharray="6 8"/><path d="M105 355c95-8 170-62 220-156 38 96 97 143 190 156" fill="none" stroke="#6f8b7b" stroke-width="4" stroke-linecap="round"/><path d="M375 270c18-58 64-88 124-92-8 58-48 96-124 92Z" fill="#6f8b7b" opacity=".85"/><path d="M375 270c-28-42-66-58-112-58 14 40 48 64 112 58Z" fill="#3f5d4d" opacity=".8"/><text x="380" y="432" text-anchor="middle" font-family="Tahoma, sans-serif" font-size="24" fill="#3f5d4d">پکیج آموزشی</text></svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode( $svg );
}
add_filter( 'woocommerce_placeholder_img_src', 'psy_woo_placeholder_src' );

/**
 * Header cart link used by the AJAX fragment filter.
 */
function psy_header_cart_link() {
    if ( ! function_exists( 'wc_get_cart_url' ) ) {
        return;
    }
    $count = psy_cart_count();
    ?>
    <a class="psy-header-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php echo esc_attr( 'سبد خرید، ' . psy_persian_digits( $count ) . ' کالا' ); ?>">
        <?php echo psy_icon( 'cart', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <span class="psy-header-cart__label">سبد خرید</span>
        <span class="psy-header-cart__count" aria-hidden="true"><?php echo esc_html( psy_persian_digits( $count ) ); ?></span>
    </a>
    <?php
}

/**
 * Refresh header cart count after AJAX add-to-cart.
 *
 * @param array $fragments Fragments.
 * @return array
 */
function psy_woo_cart_fragments( $fragments ) {
    ob_start();
    psy_header_cart_link();
    $fragments['a.psy-header-cart'] = ob_get_clean();
    return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'psy_woo_cart_fragments' );

/**
 * Add a concise contents list and secure delivery note on single products.
 */
function psy_woo_package_contents() {
    if ( ! is_singular( 'product' ) ) {
        return;
    }
    $materials = get_post_meta( get_the_ID(), '_psy_materials', true );
    if ( is_array( $materials ) && $materials ) {
        echo '<div class="psy-product-includes">';
        echo '<h2>این پکیج شامل چه بخش‌هایی است؟</h2><ul class="psy-list psy-list--check">';
        foreach ( $materials as $material ) {
            $title = isset( $material['title'] ) ? $material['title'] : '';
            if ( '' !== $title ) {
                echo '<li>' . esc_html( $title ) . '</li>';
            }
        }
        echo '</ul></div>';
    }
    echo '<p class="psy-product-secure-note">' . psy_icon( 'shield', 18 ) . ' دسترسی به محتوای پکیج پس از پرداخت، فقط از طریق حساب کاربری خریدار و مسیر امن ارائه می‌شود.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'woocommerce_single_product_summary', 'psy_woo_package_contents', 35 );

/**
 * Keep the single product summary clear of default meta clutter that could expose technical English labels.
 */
function psy_woo_remove_product_meta() {
    remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
}
add_action( 'init', 'psy_woo_remove_product_meta' );
