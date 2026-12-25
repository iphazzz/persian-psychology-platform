<?php
/**
 * Capability-gated privacy exporter/eraser checks.
 *
 * This script must run with plain PHP (not WP-CLI) because the platform
 * exporter/eraser intentionally bypass capability gates under WP_CLI.
 *
 * Run:
 *   WP_DIR=/tmp/wordpress php tests/bin/privacy-checks.php
 *
 * @package PsychologyPlatform\Tests
 */

$psy_wp_dir = getenv( 'WP_DIR' ) ?: '/tmp/wordpress';
$psy_host   = parse_url( getenv( 'WP_URL' ) ?: 'http://127.0.0.1:8080', PHP_URL_HOST ) ?: '127.0.0.1';
$psy_port   = parse_url( getenv( 'WP_URL' ) ?: 'http://127.0.0.1:8080', PHP_URL_PORT );

$_SERVER['HTTP_HOST']       = $psy_port ? $psy_host . ':' . $psy_port : $psy_host;
$_SERVER['SERVER_NAME']     = $psy_host;
$_SERVER['SERVER_PORT']     = $psy_port ? (string) $psy_port : '80';
$_SERVER['REQUEST_URI']     = '/';
$_SERVER['REQUEST_METHOD']  = 'GET';
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'psy-privacy-checks';

define( 'WP_USE_THEMES', false );
require $psy_wp_dir . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

/**
 * Assertion helper.
 *
 * @param bool   $condition Condition.
 * @param string $message   Message.
 */
function psy_pc_assert( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( 'Privacy check failed: ' . $message );
    }
}

/**
 * Extract group IDs from an exporter result.
 *
 * @param array $result Exporter result.
 * @return string[]
 */
function psy_pc_group_ids( $result ) {
    $ids = array();
    foreach ( (array) ( $result['data'] ?? array() ) as $group ) {
        if ( ! empty( $group['group_id'] ) ) {
            $ids[] = (string) $group['group_id'];
        }
    }
    return $ids;
}

$psy_temp_user = 0;

try {
    psy_pc_assert( ! defined( 'WP_CLI' ), 'privacy-checks.php must run without WP-CLI so capability gates apply' );

    $admin   = get_user_by( 'login', getenv( 'WP_ADMIN_USER' ) ?: 'e2eadmin' );
    $privacy = get_user_by( 'login', 'privacy' );
    $clinician = get_user_by( 'login', 'clinician' );
    psy_pc_assert( $admin && $privacy && $clinician, 'fixture users (admin/privacy/clinician) are missing' );

    // Create a throwaway subscriber with a completed assessment.
    $login = 'itpriv_' . strtolower( wp_generate_password( 6, false, false ) );
    $uid   = wp_insert_user(
        array(
            'user_login'   => $login,
            'user_pass'    => 'PrivPass!2026_' . wp_generate_password( 4, false ),
            'user_email'   => $login . '@example.test',
            'display_name' => 'کاربر آزمون حریم خصوصی',
            'role'         => 'subscriber',
        )
    );
    psy_pc_assert( ! is_wp_error( $uid ), 'could not create temporary user' );
    $psy_temp_user = (int) $uid;
    $temp_email    = get_userdata( $psy_temp_user )->user_email;

    $assessment = PSY_Assessments_Repository::get_by_slug( 'self-awareness-stress' );
    psy_pc_assert( $assessment, 'self-awareness-stress assessment missing' );
    $definition = PSY_Assessments_Repository::get_published_definition( (int) $assessment->id );
    psy_pc_assert( ! is_wp_error( $definition ), 'definition missing' );

    $session_id = PSY_Session_Service::start( (int) $assessment->id, $psy_temp_user, 'self', 0 );
    psy_pc_assert( ! is_wp_error( $session_id ), 'could not start session for temporary user' );
    $session = PSY_Sessions_Repository::get( (int) $session_id );
    foreach ( array_values( (array) $definition['questions'] ) as $index => $question ) {
        $options = array_values( (array) $question['options'] );
        $option  = end( $options );
        $res     = PSY_Session_Service::save_and_move( $session, $definition, (int) $index, array( 'option_id' => (int) $option->id, 'answer_text' => '' ), 'next' );
        psy_pc_assert( ! is_wp_error( $res ), 'could not save temporary answer' );
        if ( isset( $res['status'] ) && 'completed' === $res['status'] ) {
            break;
        }
    }
    psy_pc_assert( count( PSY_Sessions_Repository::get_user_results( $psy_temp_user, 10 ) ) > 0, 'temporary user result missing' );

    // Standard administrator: no raw-answer/export/erase capability.
    wp_set_current_user( (int) $admin->ID );
    psy_pc_assert( ! current_user_can( 'export_psy_data' ), 'standard administrator must not have export_psy_data' );
    psy_pc_assert( ! current_user_can( 'manage_psy_privacy' ), 'standard administrator must not have manage_psy_privacy' );
    psy_pc_assert( ! current_user_can( 'view_psy_answers' ), 'standard administrator must not have view_psy_answers' );
    psy_pc_assert( current_user_can( 'manage_psy_assessments' ), 'administrator should keep content management capabilities' );

    $admin_export = PSY_Privacy::export( $temp_email );
    $admin_groups = psy_pc_group_ids( $admin_export );
    psy_pc_assert( in_array( 'psy-access', $admin_groups, true ), 'administrator export should contain the access note' );
    psy_pc_assert( ! in_array( 'psy-assessments-results', $admin_groups, true ), 'administrator export must not include psychology results' );

    $admin_erase = PSY_Privacy::erase( $temp_email );
    psy_pc_assert( ! empty( $admin_erase['items_retained'] ), 'administrator erase should retain platform data' );
    psy_pc_assert( count( PSY_Sessions_Repository::get_user_results( $psy_temp_user, 10 ) ) > 0, 'administrator erase must not delete results' );

    // Privacy officer: full export and erasure.
    wp_set_current_user( (int) $privacy->ID );
    psy_pc_assert( current_user_can( 'view_psy_answers' ), 'privacy officer missing view_psy_answers' );
    psy_pc_assert( current_user_can( 'export_psy_data' ), 'privacy officer missing export_psy_data' );
    psy_pc_assert( current_user_can( 'manage_psy_privacy' ), 'privacy officer missing manage_psy_privacy' );
    psy_pc_assert( current_user_can( 'export_others_personal_data' ) && current_user_can( 'erase_others_personal_data' ), 'privacy officer missing WordPress privacy tools caps' );
    psy_pc_assert( current_user_can( 'manage_privacy_options' ), 'privacy officer missing WordPress privacy options cap mapping' );

    $privacy_export = PSY_Privacy::export( $temp_email );
    $privacy_groups = psy_pc_group_ids( $privacy_export );
    psy_pc_assert( in_array( 'psy-assessments-results', $privacy_groups, true ), 'privacy officer export missing results group' );
    $privacy_json = wp_json_encode( $privacy_export, JSON_UNESCAPED_UNICODE );
    psy_pc_assert( false !== strpos( $privacy_json, 'خودآگاهی و مدیریت استرس' ), 'privacy officer export missing assessment content' );

    $privacy_erase = PSY_Privacy::erase( $temp_email );
    psy_pc_assert( ! empty( $privacy_erase['items_removed'] ), 'privacy officer erase did not remove items' );
    psy_pc_assert( count( PSY_Sessions_Repository::get_user_results( $psy_temp_user, 10 ) ) === 0, 'privacy officer erase did not delete results' );
    echo "OK privacy gating: administrator export/erase is gated; privacy officer export/erase works\n";

    // Clinician role: reports without raw answers.
    wp_set_current_user( (int) $clinician->ID );
    psy_pc_assert( current_user_can( 'view_psy_sensitive_reports' ) && current_user_can( 'manage_psy_reports' ), 'clinician missing report capabilities' );
    psy_pc_assert( ! current_user_can( 'view_psy_answers' ), 'clinician must not have view_psy_answers' );
    psy_pc_assert( ! current_user_can( 'export_psy_data' ), 'clinician must not have export_psy_data' );
    echo "OK clinician role: reports allowed, raw answers denied\n";

    wp_delete_user( $psy_temp_user );
    $psy_temp_user = 0;
    echo "ALL PRIVACY CHECKS PASSED\n";
} catch ( Throwable $e ) {
    if ( $psy_temp_user ) {
        @wp_delete_user( $psy_temp_user );
    }
    fwrite( STDERR, $e->getMessage() . PHP_EOL );
    exit( 1 );
}
