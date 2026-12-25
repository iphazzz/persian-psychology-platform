<?php
/**
 * Theme setup, assets and inline design tokens.
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Theme supports and menus.
 */
function psy_theme_setup() {
    load_theme_textdomain( 'psychology-platform', get_template_directory() . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'custom-logo', array(
        'height'      => 72,
        'width'       => 260,
        'flex-height' => true,
        'flex-width'  => true,
    ) );
    add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'align-wide' );

    add_image_size( 'psy-card', 760, 500, true );
    add_image_size( 'psy-hero', 1200, 760, true );

    register_nav_menus( array(
        'primary' => 'منوی اصلی',
        'footer'  => 'منوی پانویس',
    ) );
}
add_action( 'after_setup_theme', 'psy_theme_setup' );

/**
 * Content width used by embeds.
 */
function psy_theme_content_width() {
    $GLOBALS['content_width'] = 820;
}
add_action( 'after_setup_theme', 'psy_theme_content_width', 0 );

/**
 * Enqueue styles and scripts.
 *
 * The assessment style is enqueued before the theme stylesheet because the
 * homepage reuses assessment cards outside the shortcode page context.
 */
function psy_theme_assets() {
    $main_css = PSY_THEME_DIR . '/assets/css/main.css';
    $main_js  = PSY_THEME_DIR . '/assets/js/main.js';
    $deps     = array();

    if ( defined( 'PSY_ASSESSMENTS_URL' ) ) {
        wp_enqueue_style(
            'psy-assessments',
            PSY_ASSESSMENTS_URL . 'assets/frontend/assessment.css',
            array(),
            defined( 'PSY_ASSESSMENTS_VERSION' ) ? PSY_ASSESSMENTS_VERSION : null
        );
        $deps[] = 'psy-assessments';
    }

    wp_enqueue_style(
        'psy-main',
        PSY_THEME_URI . '/assets/css/main.css',
        $deps,
        file_exists( $main_css ) ? (string) filemtime( $main_css ) : PSY_THEME_VERSION
    );

    $inline = psy_theme_inline_tokens();
    if ( $inline ) {
        wp_add_inline_style( 'psy-main', $inline );
    }

    wp_enqueue_script(
        'psy-main',
        PSY_THEME_URI . '/assets/js/main.js',
        array(),
        file_exists( $main_js ) ? (string) filemtime( $main_js ) : PSY_THEME_VERSION,
        true
    );
    if ( function_exists( 'wp_script_add_data' ) ) {
        wp_script_add_data( 'psy-main', 'strategy', 'defer' );
    }
}
add_action( 'wp_enqueue_scripts', 'psy_theme_assets', 5 );

/**
 * Enqueue WooCommerce overrides after WooCommerce's own styles.
 */
function psy_theme_woo_assets() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }
    $woo_css = PSY_THEME_DIR . '/assets/css/woocommerce.css';
    wp_enqueue_style(
        'psy-woo',
        PSY_THEME_URI . '/assets/css/woocommerce.css',
        array( 'psy-main' ),
        file_exists( $woo_css ) ? (string) filemtime( $woo_css ) : PSY_THEME_VERSION
    );
}
add_action( 'wp_enqueue_scripts', 'psy_theme_woo_assets', 20 );

/**
 * Build CSS custom-property overrides from the Customizer.
 *
 * @return string
 */
function psy_theme_inline_tokens() {
    $map = array(
        'color_ink'       => '--color-ink',
        'color_sage_deep' => '--color-sage-deep',
        'color_sage'      => '--color-sage',
        'color_clay'      => '--color-clay',
        'color_gold'      => '--color-gold',
        'color_paper'     => '--color-paper',
        'color_surface'   => '--color-surface',
    );
    $defaults = array(
        'color_ink'       => '#24332b',
        'color_sage_deep' => '#3f5d4d',
        'color_sage'      => '#6f8b7b',
        'color_clay'      => '#b8735a',
        'color_gold'      => '#b28c4d',
        'color_paper'     => '#f8f5ed',
        'color_surface'   => '#fffdf7',
    );
    $lines = array();
    foreach ( $map as $mod => $var ) {
        $value = get_theme_mod( $mod, $defaults[ $mod ] );
        $value = sanitize_hex_color( $value );
        if ( $value && strtolower( $value ) !== $defaults[ $mod ] ) {
            $lines[] = $var . ':' . $value;
        }
    }
    if ( ! $lines ) {
        return '';
    }
    return ':root{' . implode( ';', $lines ) . ';}';
}

/**
 * Body classes.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function psy_theme_body_class( $classes ) {
    $classes[] = 'psy-theme';
    $classes[] = 'psy-rtl';
    if ( is_page_template( 'page-templates/template-auth.php' ) ) {
        $classes[] = 'psy-auth-page';
    }
    return $classes;
}
add_filter( 'body_class', 'psy_theme_body_class' );

/**
 * Excerpt length and suffix for Persian copy.
 *
 * @param int $length Length.
 * @return int
 */
function psy_theme_excerpt_length( $length ) {
    return is_admin() ? $length : 24;
}
add_filter( 'excerpt_length', 'psy_theme_excerpt_length' );

/**
 * Excerpt more.
 *
 * @param string $more More string.
 * @return string
 */
function psy_theme_excerpt_more( $more ) {
    return is_admin() ? $more : '…';
}
add_filter( 'excerpt_more', 'psy_theme_excerpt_more' );

/**
 * Disable emoji script for a lighter frontend.
 */
function psy_theme_disable_emojis() {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'admin_print_styles', 'print_emoji_styles' );
}
add_action( 'init', 'psy_theme_disable_emojis' );

/**
 * Comments are not part of the public platform experience.
 */
function psy_theme_close_comments() {
    add_filter( 'comments_open', '__return_false', 20 );
    add_filter( 'pings_open', '__return_false', 20 );
}
add_action( 'init', 'psy_theme_close_comments' );

/**
 * Force the public document language and RTL direction even if the site locale is misconfigured.
 *
 * @param string $output Attribute string from language_attributes().
 * @return string
 */
function psy_language_attributes( $output ) {
    $output = preg_replace( '/\b lang="[^"]*"/', ' lang="fa-IR"', (string) $output );
    if ( false === strpos( $output, 'lang=' ) ) {
        $output = 'lang="fa-IR" ' . $output;
    }
    if ( false === strpos( $output, 'dir=' ) ) {
        $output .= ' dir="rtl"';
    }
    return trim( $output );
}
add_filter( 'language_attributes', 'psy_language_attributes' );

/**
 * Add a useful class to custom logo output.
 *
 * @param string $html Logo HTML.
 * @return string
 */
function psy_theme_custom_logo_class( $html ) {
    return str_replace( 'custom-logo-link', 'custom-logo-link psy-brand__logo', $html );
}
add_filter( 'get_custom_logo', 'psy_theme_custom_logo_class' );
