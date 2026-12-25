<?php
/**
 * Optional full uninstall cleanup for the assessments plugin.
 *
 * By default all data is preserved on uninstall. To remove platform tables,
 * options, roles and capabilities, define PSY_DELETE_DATA_ON_UNINSTALL as true
 * in wp-config.php or set the option psy_delete_data_on_uninstall to 1.
 *
 * @package PsychologyAssessments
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

$psy_tables = array(
    $wpdb->prefix . 'psy_assessments',
    $wpdb->prefix . 'psy_assessment_versions',
    $wpdb->prefix . 'psy_questions',
    $wpdb->prefix . 'psy_options',
    $wpdb->prefix . 'psy_sessions',
    $wpdb->prefix . 'psy_responses',
    $wpdb->prefix . 'psy_results',
    $wpdb->prefix . 'psy_audit_log',
    $wpdb->prefix . 'psy_consents',
    $wpdb->prefix . 'psy_notifications',
    $wpdb->prefix . 'psy_invitations',
    $wpdb->prefix . 'psy_couples',
    $wpdb->prefix . 'psy_couple_reports',
);
foreach ( $psy_tables as $psy_table ) {
    $wpdb->query( "DROP TABLE IF EXISTS {$psy_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

$psy_options = array(
    'psy_db_version',
    'psy_platform_version',
    'psy_core_pages',
    'psy_currency_unit',
    'psy_demo_seeded_at',
    'psy_report_settings',
    'psy_couples_settings',
    'psy_couples_db_version',
    'psy_delete_data_on_uninstall',
    'psy_needs_activation_redirect',
    'psy_retention_settings',
);
wp_clear_scheduled_hook( 'psy_retention_cleanup' );
foreach ( $psy_options as $psy_option ) {
    delete_option( $psy_option );
}

$psy_caps = array( 'manage_psy_assessments', 'manage_psy_reports', 'manage_psy_couples', 'manage_psy_settings', 'view_psy_sensitive_reports', 'view_psy_answers', 'view_psy_audit_log', 'export_psy_data', 'manage_psy_privacy' );
foreach ( wp_roles()->roles as $psy_role_name => $psy_role ) {
    $psy_role_obj = get_role( $psy_role_name );
    if ( ! $psy_role_obj ) {
        continue;
    }
    foreach ( $psy_caps as $psy_cap ) {
        $psy_role_obj->remove_cap( $psy_cap );
    }
}
remove_role( 'psy_clinician' );
remove_role( 'psy_privacy_officer' );
