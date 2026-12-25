<?php
/**
 * Transient-based rate limiting.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Rate_Limiter {

    /**
     * Check and increment a rate-limit bucket.
     *
     * @param string $action  Bucket name.
     * @param int    $limit   Maximum hits in the window.
     * @param int    $window  Window in seconds.
     * @param string $subject Additional subject (e.g. user ID or login hash).
     * @return bool True when allowed, false when limited.
     */
    public static function allow( $action, $limit, $window, $subject = '' ) {
        $key   = 'psy_rl_' . substr( hash_hmac( 'sha256', $action . '|' . psy_ip_hash() . '|' . $subject, wp_salt( 'nonce' ) ), 0, 32 );
        $count = (int) get_transient( $key );
        if ( $count >= (int) $limit ) {
            return false;
        }
        set_transient( $key, $count + 1, (int) $window );
        return true;
    }

    /**
     * Clear a bucket (used after successful authentication).
     *
     * @param string $action  Action.
     * @param string $subject Subject.
     */
    public static function clear( $action, $subject = '' ) {
        $key = 'psy_rl_' . substr( hash_hmac( 'sha256', $action . '|' . psy_ip_hash() . '|' . $subject, wp_salt( 'nonce' ) ), 0, 32 );
        delete_transient( $key );
    }
}
