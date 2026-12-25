<?php
/**
 * wp-tests-config.php for the WordPress PHPUnit test suite.
 *
 * Values are read from environment variables so the same file works in CI and
 * locally. WP_CORE_DIR must point at a downloaded WordPress core directory.
 *
 * @package PsychologyPlatform\Tests
 */

$psy_wp_core = getenv( 'WP_CORE_DIR' );
$psy_wp_core = $psy_wp_core ? $psy_wp_core : '/tmp/wordpress';

define( 'ABSPATH', rtrim( $psy_wp_core, '/' ) . '/' );
define( 'WP_DEFAULT_THEME', 'default' );

define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', true );

define( 'DB_NAME', getenv( 'WP_TESTS_DB_NAME' ) ?: 'wordpress_test' );
define( 'DB_USER', getenv( 'WP_TESTS_DB_USER' ) ?: 'root' );
define( 'DB_PASSWORD', getenv( 'WP_TESTS_DB_PASS' ) ?: 'root' );
define( 'DB_HOST', getenv( 'WP_TESTS_DB_HOST' ) ?: '127.0.0.1' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

$table_prefix = 'wptests_';

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Psychology Platform Tests' );
define( 'WP_PHP_BINARY', 'php' );

define( 'AUTH_KEY',         'psy-tests-auth-key' );
define( 'SECURE_AUTH_KEY',  'psy-tests-secure-auth-key' );
define( 'LOGGED_IN_KEY',    'psy-tests-logged-in-key' );
define( 'NONCE_KEY',        'psy-tests-nonce-key' );
define( 'AUTH_SALT',        'psy-tests-auth-salt' );
define( 'SECURE_AUTH_SALT', 'psy-tests-secure-auth-salt' );
define( 'LOGGED_IN_SALT',   'psy-tests-logged-in-salt' );
define( 'NONCE_SALT',       'psy-tests-nonce-salt' );
