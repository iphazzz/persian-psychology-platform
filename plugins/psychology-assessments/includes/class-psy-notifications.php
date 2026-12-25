<?php
/**
 * In-app notification records.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Notifications {

    /**
     * Add a notification.
     *
     * @param int    $user_id User ID.
     * @param string $type    Type key.
     * @param string $title   Title.
     * @param string $message Message.
     * @param string $url     Local URL.
     * @return int
     */
    public static function add( $user_id, $type, $title, $message, $url = '' ) {
        global $wpdb;
        $user_id = absint( $user_id );
        if ( ! $user_id ) {
            return 0;
        }

        $ok = $wpdb->insert(
            psy_table( 'notifications' ),
            array(
                'user_id'    => $user_id,
                'type'       => sanitize_key( $type ),
                'title'      => sanitize_text_field( $title ),
                'message'    => sanitize_text_field( $message ),
                'url'        => esc_url_raw( $url ),
                'read_at'    => null,
                'created_at' => psy_now_mysql(),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        return $ok ? (int) $wpdb->insert_id : 0;
    }

    /**
     * List a user's notifications.
     *
     * @param int $user_id User ID.
     * @param int $limit   Limit.
     * @return array<int, object>
     */
    public static function for_user( $user_id, $limit = 50 ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM ' . psy_table( 'notifications' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT %d',
                absint( $user_id ),
                min( 100, max( 1, (int) $limit ) )
            )
        );
    }

    /**
     * Number of unread notifications.
     *
     * @param int $user_id User ID.
     * @return int
     */
    public static function unread_count( $user_id ) {
        global $wpdb;
        return (int) $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM ' . psy_table( 'notifications' ) . ' WHERE user_id = %d AND read_at IS NULL',
                absint( $user_id )
            )
        );
    }

    /**
     * Mark all notifications as read.
     *
     * @param int $user_id User ID.
     */
    public static function mark_all_read( $user_id ) {
        global $wpdb;
        $wpdb->query(
            $wpdb->prepare(
                'UPDATE ' . psy_table( 'notifications' ) . ' SET read_at = %s WHERE user_id = %d AND read_at IS NULL',
                psy_now_mysql(),
                absint( $user_id )
            )
        );
    }

    /**
     * Delete notifications for a user.
     *
     * @param int $user_id User ID.
     */
    public static function delete_for_user( $user_id ) {
        global $wpdb;
        $wpdb->delete( psy_table( 'notifications' ), array( 'user_id' => absint( $user_id ) ), array( '%d' ) );
    }
}
