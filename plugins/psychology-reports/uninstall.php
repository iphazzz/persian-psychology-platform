<?php
/**
 * Remove report settings on uninstall when full cleanup is enabled.
 *
 * @package PsychologyReports
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$psy_should_delete = defined( 'PSY_DELETE_DATA_ON_UNINSTALL' ) && PSY_DELETE_DATA_ON_UNINSTALL;
if ( ! $psy_should_delete ) {
    $psy_should_delete = '1' === (string) get_option( 'psy_delete_data_on_uninstall' );
}
if ( $psy_should_delete ) {
    delete_option( 'psy_report_settings' );
}
