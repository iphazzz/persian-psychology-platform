<?php
/**
 * Configurable data-retention cleanup (daily WP-Cron event).
 *
 * Retention applies to audit logs, notifications, expired/revoked invitations
 * (and their revoked couples) and abandoned solo in-progress sessions. Completed
 * results/reports are kept until the user erases them or an operator removes them,
 * so retention of clinical/educational history stays an explicit policy choice.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Retention {

    const OPTION = 'psy_retention_settings';
    const HOOK   = 'psy_retention_cleanup';

    /**
     * Default retention settings (days; 0 = keep indefinitely).
     *
     * @return array
     */
    public static function defaults() {
        return array(
            'audit_days'        => 730,
            'notification_days' => 180,
            'invitation_days'   => 90,
            'incomplete_days'   => 90,
        );
    }

    /**
     * Sanitized settings.
     *
     * @return array
     */
    public static function settings() {
        $stored = get_option( self::OPTION, array() );
        $stored = is_array( $stored ) ? $stored : array();
        $merged = wp_parse_args( $stored, self::defaults() );
        foreach ( $merged as $key => $value ) {
            $merged[ $key ] = max( 0, min( 3650, absint( $value ) ) );
        }
        return $merged;
    }

    /**
     * Schedule the daily event once.
     */
    public static function maybe_schedule() {
        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
        }
    }

    /**
     * Remove the scheduled event (plugin deactivation).
     */
    public static function unschedule() {
        wp_clear_scheduled_hook( self::HOOK );
    }

    /**
     * Run cleanup according to settings.
     *
     * @return array Counts of removed rows/items.
     */
    public static function run() {
        global $wpdb;
        $settings = self::settings();
        $counts   = array(
            'audit'         => 0,
            'notifications' => 0,
            'sessions'      => 0,
            'invitations'   => 0,
            'couples'       => 0,
        );

        if ( $settings['audit_days'] > 0 ) {
            $cutoff = wp_date( 'Y-m-d H:i:s', time() - ( $settings['audit_days'] * DAY_IN_SECONDS ), wp_timezone() );
            $deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . psy_table( 'audit_log' ) . ' WHERE created_at < %s', $cutoff ) );
            $counts['audit'] = (int) $deleted;
        }

        if ( $settings['notification_days'] > 0 ) {
            $cutoff = wp_date( 'Y-m-d H:i:s', time() - ( $settings['notification_days'] * DAY_IN_SECONDS ), wp_timezone() );
            $deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . psy_table( 'notifications' ) . ' WHERE created_at < %s', $cutoff ) );
            $counts['notifications'] = (int) $deleted;
        }

        if ( $settings['incomplete_days'] > 0 ) {
            $cutoff = wp_date( 'Y-m-d H:i:s', time() - ( $settings['incomplete_days'] * DAY_IN_SECONDS ), wp_timezone() );
            $ids    = array_map( 'absint', (array) $wpdb->get_col(
                $wpdb->prepare(
                    'SELECT id FROM ' . psy_table( 'sessions' ) . " WHERE status = 'in_progress' AND couple_id = 0 AND updated_at < %s",
                    $cutoff
                )
            ) );
            if ( $ids ) {
                $in = implode( ',', $ids );
                $wpdb->query( "DELETE FROM " . psy_table( 'responses' ) . " WHERE session_id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                $wpdb->query( "DELETE FROM " . psy_table( 'sessions' ) . " WHERE id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                $counts['sessions'] = count( $ids );
            }
        }

        if ( $settings['invitation_days'] > 0 ) {
            $prefix   = $wpdb->prefix . 'psy_';
            $inv_table = $prefix . 'invitations';
            $table_exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $inv_table ) ) ) === $inv_table );
            if ( ! $table_exists ) {
                return self::finish( $counts );
            }
            $cutoff   = wp_date( 'Y-m-d H:i:s', time() - ( $settings['invitation_days'] * DAY_IN_SECONDS ), wp_timezone() );
            $invites  = array_map( 'absint', (array) $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT id FROM {$prefix}invitations WHERE status IN ('expired','revoked') AND updated_at < %s",
                    $cutoff
                )
            ) );
            if ( $invites ) {
                $in         = implode( ',', $invites );
                $couple_ids = array_map( 'absint', (array) $wpdb->get_col(
                    "SELECT id FROM {$prefix}couples WHERE invitation_id IN ({$in}) AND status IN ('revoked','completed')" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                ) );
                if ( $couple_ids ) {
                    $couple_in = implode( ',', $couple_ids );
                    $wpdb->query( "DELETE FROM {$prefix}couple_reports WHERE couple_id IN ({$couple_in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $wpdb->query( "DELETE FROM {$prefix}couples WHERE id IN ({$couple_in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $counts['couples'] = count( $couple_ids );
                }
                $wpdb->query( "DELETE FROM {$prefix}invitations WHERE id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $counts['invitations'] = count( $invites );
            }
        }

        return self::finish( $counts );
    }

    /**
     * Log the cleanup run and return counts.
     *
     * @param array $counts Counts.
     * @return array
     */
    private static function finish( $counts ) {
        PSY_Audit_Log::log( 'retention_cleanup', 'platform', 0, array(
            'audit'         => $counts['audit'],
            'notifications' => ( $counts['notifications'] ?? 0 ),
            'sessions'      => ( $counts['sessions'] ?? 0 ),
            'invitations'   => ( $counts['invitations'] ?? 0 ),
            'couples'       => ( $counts['couples'] ?? 0 ),
        ) );
        return $counts;
    }
}
