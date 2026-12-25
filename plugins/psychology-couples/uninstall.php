<?php
/**
 * Optional full uninstall cleanup for the couples plugin.
 *
 * Tables are removed only when PSY_DELETE_DATA_ON_UNINSTALL is true or the
 * psy_delete_data_on_uninstall option is 1. If the assessments plugin is also
 * uninstalled, its uninstall script handles the shared cleanup.
 *
 * @package PsychologyCouples
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$psy_should_delete = defined( 'PSY_DELETE_DATA_ON_UNINSTALL' ) && PSY_DELETE_DATA_ON_UNINSTALL;
if ( ! $psy_should_delete ) {
    $psy_should_delete = '1' === (string) get_option( 'psy_delete_data_on_uninstall' );
}
if ( ! $psy_should_delete ) {
    return;
}

global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'psy_couple_reports' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'psy_couples' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'psy_invitations' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
delete_option( 'psy_couples_settings' );
delete_option( 'psy_couples_db_version' );
