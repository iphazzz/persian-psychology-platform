<?php
/**
 * Theme bootstrap.
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PSY_THEME_VERSION', '1.0.0' );
define( 'PSY_THEME_DIR', get_template_directory() );
define( 'PSY_THEME_URI', get_template_directory_uri() );

require_once PSY_THEME_DIR . '/inc/setup.php';
require_once PSY_THEME_DIR . '/inc/template-tags.php';
require_once PSY_THEME_DIR . '/inc/customizer.php';
require_once PSY_THEME_DIR . '/inc/auth.php';
require_once PSY_THEME_DIR . '/inc/contact.php';
require_once PSY_THEME_DIR . '/inc/dashboard.php';
require_once PSY_THEME_DIR . '/inc/seo.php';

if ( class_exists( 'WooCommerce' ) ) {
    require_once PSY_THEME_DIR . '/inc/theme-woocommerce.php';
}
