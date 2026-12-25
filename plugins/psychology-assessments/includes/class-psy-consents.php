<?php
/**
 * Consent records.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Consents {

    const POLICY_VERSION = '1.0';

    /**
     * Record a consent decision.
     *
     * @param int    $user_id   User ID.
     * @param string $purpose   Purpose key.
     * @param bool   $granted   Whether granted.
     * @param int    $context_id Optional related object ID.
     * @param string $version   Policy version.
     * @param array  $meta      Safe metadata.
     * @return int Inserted row ID, or 0 on failure.
     */
    public static function record( $user_id, $purpose, $granted, $context_id = 0, $version = self::POLICY_VERSION, $meta = array() ) {
        global $wpdb;

        $now = psy_now_mysql();
        $ok  = $wpdb->insert(
            psy_table( 'consents' ),
            array(
                'user_id'        => absint( $user_id ),
                'purpose'        => sanitize_key( $purpose ),
                'context_id'     => absint( $context_id ),
                'policy_version' => sanitize_text_field( $version ),
                'granted'        => $granted ? 1 : 0,
                'granted_at'     => $granted ? $now : null,
                'revoked_at'     => $granted ? null : $now,
                'ip_hash'        => psy_ip_hash(),
                'meta'           => $meta ? wp_json_encode( $meta ) : null,
            ),
            array( '%d', '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s' )
        );

        if ( $ok ) {
            $id = (int) $wpdb->insert_id;
            PSY_Audit_Log::log( $granted ? 'consent_granted' : 'consent_withdrawn', 'consent', $id, array(
                'purpose'    => sanitize_key( $purpose ),
                'context_id' => absint( $context_id ),
                'version'    => sanitize_text_field( $version ),
            ) );
            return $id;
        }

        return 0;
    }

    /**
     * Check whether a user currently has an active consent for a purpose/context.
     *
     * @param int    $user_id    User ID.
     * @param string $purpose    Purpose.
     * @param int    $context_id Context ID.
     * @return bool
     */
    public static function is_granted( $user_id, $purpose, $context_id = 0 ) {
        global $wpdb;
        $row = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT granted FROM ' . psy_table( 'consents' ) . ' WHERE user_id = %d AND purpose = %s AND context_id = %d ORDER BY id DESC LIMIT 1',
                absint( $user_id ),
                sanitize_key( $purpose ),
                absint( $context_id )
            )
        );
        return $row && 1 === (int) $row->granted;
    }

    /**
     * List a user's latest consent per purpose/context.
     *
     * @param int $user_id User ID.
     * @return array<int, object>
     */
    public static function for_user( $user_id ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT c.* FROM ' . psy_table( 'consents' ) . ' c
                 INNER JOIN (
                    SELECT MAX(id) AS max_id FROM ' . psy_table( 'consents' ) . ' WHERE user_id = %d GROUP BY purpose, context_id
                 ) latest ON latest.max_id = c.id
                 ORDER BY c.id DESC',
                absint( $user_id )
            )
        );
    }

    /**
     * Withdraw a consent row.
     *
     * @param int    $user_id    User ID.
     * @param string $purpose    Purpose.
     * @param int    $context_id Context ID.
     * @return bool
     */
    public static function withdraw( $user_id, $purpose, $context_id = 0 ) {
        return (bool) self::record( $user_id, $purpose, false, $context_id );
    }

    /**
     * Delete consent rows for a user during erasure.
     *
     * @param int $user_id User ID.
     */
    public static function delete_for_user( $user_id ) {
        global $wpdb;
        $wpdb->delete( psy_table( 'consents' ), array( 'user_id' => absint( $user_id ) ), array( '%d' ) );
    }
}
