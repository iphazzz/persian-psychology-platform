<?php
/**
 * Plugin Name: Psychology Platform Test Harness
 * Description: Test-only mail capture and deterministic COD status for the automated E2E environment.
 * Version:     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Capture outgoing WordPress mail as JSON lines instead of sending it.
 *
 * The log file defaults to /tmp/psy-mails.log and can be overridden with the
 * PSY_MAIL_LOG environment variable.
 */
add_filter(
    'pre_wp_mail',
    static function ( $return, $atts ) {
        if ( null !== $return ) {
            return $return;
        }
        $log = getenv( 'PSY_MAIL_LOG' );
        $log = $log ? $log : '/tmp/psy-mails.log';

        $to = $atts['to'] ?? '';
        if ( is_array( $to ) ) {
            $to = implode( ',', $to );
        }
        $headers = $atts['headers'] ?? '';

        $entry = array(
            'time'    => gmdate( 'c' ),
            'to'      => (string) $to,
            'subject' => isset( $atts['subject'] ) ? (string) $atts['subject'] : '',
            'message' => isset( $atts['message'] ) ? (string) $atts['message'] : '',
            'headers' => is_array( $headers ) ? $headers : (string) $headers,
        );
        @file_put_contents( $log, wp_json_encode( $entry ) . "\n", FILE_APPEND | LOCK_EX ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        @chmod( $log, 0666 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged — share the log between WP-CLI and the web server user.
        return true;
    },
    10,
    2
);

/**
 * Treat cash-on-delivery orders as paid (processing) in the test environment
 * so package access can be verified immediately after checkout.
 */
add_filter(
    'woocommerce_cod_process_payment_order_status',
    static function ( $status, $order = null ) {
        return 'processing';
    },
    10,
    2
);
