<?php
/**
 * PHPUnit bootstrap using the WordPress test suite.
 *
 * The test library is installed through Composer (wp-phpunit/wp-phpunit).
 * Override WP_TESTS_DIR to use a different copy of the WordPress PHPUnit
 * library. Database and WordPress core paths are read from tests/wp-tests-config.php.
 * See docs/testing.md.
 *
 * @package PsychologyPlatform\Tests
 */

$psy_root      = dirname( __DIR__ );
$psy_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $psy_tests_dir ) {
    $psy_tests_dir = $psy_root . '/vendor/wp-phpunit/wp-phpunit';
}
$psy_tests_dir = rtrim( $psy_tests_dir, '/' );

if ( ! file_exists( $psy_tests_dir . '/includes/functions.php' ) ) {
    fwrite( STDERR, "WordPress test suite not found at {$psy_tests_dir}. Run composer install or set WP_TESTS_DIR. See docs/testing.md.\n" );
    exit( 1 );
}

if ( ! defined( 'WP_TESTS_CONFIG_FILE_PATH' ) ) {
    define( 'WP_TESTS_CONFIG_FILE_PATH', __DIR__ . '/wp-tests-config.php' );
}

$psy_polyfills = $psy_root . '/vendor/yoast/phpunit-polyfills';
if ( is_dir( $psy_polyfills ) && ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
    define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $psy_polyfills );
}

require_once $psy_tests_dir . '/includes/functions.php';

tests_add_filter( 'muplugins_loaded', function () use ( $psy_root ) {
    require_once $psy_root . '/plugins/psychology-assessments/psychology-assessments.php';
    require_once $psy_root . '/plugins/psychology-reports/psychology-reports.php';
    require_once $psy_root . '/plugins/psychology-couples/psychology-couples.php';
} );

require_once $psy_tests_dir . '/includes/bootstrap.php';
