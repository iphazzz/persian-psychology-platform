<?php
/**
 * Router script for PHP's built-in web server used by the automated test environment.
 *
 * Usage: php -S 127.0.0.1:8080 -t /tmp/wordpress tests/bin/router.php
 *
 * It serves real files, denies direct access to the private uploads directory
 * (mirroring the Apache .htaccess rule) and sends all other requests to WordPress.
 */

$psy_docroot = rtrim( (string) ( $_SERVER['DOCUMENT_ROOT'] ?? getenv( 'WP_DIR' ) ), '/' );
$psy_path    = rawurldecode( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ) );
if ( '' === $psy_path ) {
    $psy_path = '/';
}

// Close each connection after the response so idle browser keep-alive sockets
// cannot block the built-in server's workers.
header( 'Connection: close' );

if ( 0 === strpos( $psy_path, '/wp-content/uploads/psy-private' ) ) {
    http_response_code( 403 );
    header( 'Content-Type: text/plain; charset=UTF-8' );
    echo 'Forbidden';
    return true;
}

if ( false !== strpos( $psy_path, '..' ) ) {
    http_response_code( 404 );
    header( 'Content-Type: text/plain; charset=UTF-8' );
    echo 'Not Found';
    return true;
}

$psy_candidate = $psy_docroot . $psy_path;
if ( '/' !== $psy_path && is_file( $psy_candidate ) ) {
    return false;
}
if ( '/' !== $psy_path && is_dir( $psy_candidate ) && is_file( rtrim( $psy_candidate, '/' ) . '/index.php' ) ) {
    return false;
}

$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $psy_docroot . '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';
chdir( $psy_docroot );
require $psy_docroot . '/index.php';
return true;
