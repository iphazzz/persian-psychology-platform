<?php
/**
 * Audit logging that never stores raw assessment answers.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Audit_Log {

    /**
     * Write an audit event.
     *
     * Callers must pass metadata only; never include assessment answers, free
     * text responses, report bodies, tokens, or email content.
     *
     * @param string $action      Machine-readable action.
     * @param string $object_type Object type.
     * @param int    $object_id   Object ID.
     * @param array  $meta        Safe scalar metadata.
     */
    public static function log( $action, $object_type = '', $object_id = 0, $meta = array() ) {
        global $wpdb;

        $safe_meta = array();
        foreach ( (array) $meta as $key => $value ) {
            if ( is_scalar( $value ) ) {
                $safe_meta[ sanitize_key( $key ) ] = sanitize_text_field( (string) $value );
            }
        }

        $wpdb->insert(
            psy_table( 'audit_log' ),
            array(
                'actor_id'    => get_current_user_id(),
                'action'      => sanitize_key( $action ),
                'object_type' => sanitize_key( $object_type ),
                'object_id'   => absint( $object_id ),
                'meta'        => $safe_meta ? wp_json_encode( $safe_meta ) : null,
                'ip_hash'     => psy_ip_hash(),
                'created_at'  => psy_now_mysql(),
            ),
            array( '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
        );
    }

    /**
     * Fetch recent audit events.
     *
     * @param int $limit  Limit.
     * @param int $offset Offset.
     * @return array<int, object>
     */
    public static function recent( $limit = 50, $offset = 0 ) {
        global $wpdb;
        $limit  = min( 200, max( 1, (int) $limit ) );
        $offset = max( 0, (int) $offset );
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM ' . psy_table( 'audit_log' ) . ' ORDER BY id DESC LIMIT %d OFFSET %d',
                $limit,
                $offset
            )
        );
    }

    /**
     * Count audit events.
     *
     * @return int
     */
    public static function count() {
        global $wpdb;
        return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . psy_table( 'audit_log' ) );
    }

    /**
     * Anonymize logs belonging to a user during privacy erasure.
     *
     * Event rows are retained for accountability, but the actor and IP link are removed.
     *
     * @param int $user_id User ID.
     */
    public static function anonymize_user( $user_id ) {
        global $wpdb;
        $wpdb->update(
            psy_table( 'audit_log' ),
            array( 'actor_id' => 0, 'ip_hash' => '' ),
            array( 'actor_id' => absint( $user_id ) ),
            array( '%d', '%s' ),
            array( '%d' )
        );
    }
}
