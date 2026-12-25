<?php
/**
 * Runtime integration checks executed with WP-CLI after WordPress, WooCommerce,
 * the platform plugins and demo content are installed.
 *
 * Run:
 *   php wp-cli.phar --path=/tmp/wordpress --allow-root eval-file tests/bin/integration-checks.php
 *
 * Covers schema creation, encrypted text answers, rule-based reports, retention
 * cleanup and the couples invitation/report/withdrawal invariants at API level.
 * Capability-gated privacy tools are checked separately in privacy-checks.php
 * because WP-CLI intentionally bypasses those capability gates.
 *
 * @package PsychologyPlatform\Tests
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/user.php';

/**
 * Assertion helper.
 *
 * @param bool   $condition Condition.
 * @param string $message   Message.
 */
function psy_it_assert( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( 'Integration check failed: ' . $message );
    }
}

/**
 * Create a throwaway user.
 *
 * @param string $prefix Login prefix.
 * @param string $role   Role.
 * @return int
 */
function psy_it_user( $prefix, $role = 'subscriber' ) {
    $login = $prefix . '_' . strtolower( wp_generate_password( 6, false, false ) );
    $id    = wp_insert_user(
        array(
            'user_login'   => $login,
            'user_pass'    => 'ItPass!2026_' . wp_generate_password( 4, false ),
            'user_email'   => $login . '@example.test',
            'display_name' => 'کاربر آزمون ' . $prefix,
            'role'         => $role,
        )
    );
    psy_it_assert( ! is_wp_error( $id ), 'could not create test user ' . $login );
    return (int) $id;
}

/**
 * Complete a session definition for a user, choosing the last option for choice
 * questions and a deterministic text for free-text questions.
 *
 * @param array $definition Definition.
 * @param int   $user_id    User ID.
 * @param int   $session_id Session ID.
 * @param array $texts      Optional question_id => text map.
 * @return int Result ID.
 */
function psy_it_finish_session( $definition, $user_id, $session_id, $texts = array() ) {
    $session = PSY_Sessions_Repository::get( (int) $session_id );
    psy_it_assert( $session, 'session not found' );
    $questions = array_values( (array) $definition['questions'] );
    $result_id = 0;
    foreach ( $questions as $index => $question ) {
        $type  = $question['type'] ?? 'likert';
        $input = array( 'option_id' => 0, 'answer_text' => '' );
        if ( in_array( $type, array( 'single_choice', 'likert' ), true ) ) {
            $options = array_values( (array) $question['options'] );
            $option  = end( $options );
            $input['option_id'] = (int) $option->id;
        } else {
            $qid = (int) $question['id'];
            $input['answer_text'] = isset( $texts[ $qid ] ) ? $texts[ $qid ] : 'پاسخ متنی آزمایشی';
        }
        $result = PSY_Session_Service::save_and_move( $session, $definition, (int) $index, $input, 'next' );
        psy_it_assert( ! is_wp_error( $result ), 'save_and_move failed: ' . ( is_wp_error( $result ) ? $result->get_error_message() : '' ) );
        if ( isset( $result['status'] ) && 'completed' === $result['status'] ) {
            $result_id = (int) $result['result_id'];
            break;
        }
    }
    psy_it_assert( $result_id > 0, 'session did not complete' );
    return $result_id;
}

try {
    global $wpdb;

    // 1. Schema and demo content.
    $expected_tables = array(
        'assessments', 'assessment_versions', 'questions', 'options', 'sessions', 'responses',
        'results', 'audit_log', 'consents', 'notifications', 'invitations', 'couples', 'couple_reports',
    );
    foreach ( $expected_tables as $suffix ) {
        $table = $wpdb->prefix . 'psy_' . $suffix;
        $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
        psy_it_assert( $found === $table, 'missing table ' . $table );
    }
    echo "OK schema: 13 platform tables exist\n";

    $pages = (array) get_option( 'psy_core_pages', array() );
    foreach ( array( 'home', 'about', 'contact', 'faq', 'services', 'assessments', 'history', 'couples', 'dashboard', 'login', 'register', 'lost_password', 'reset_password', 'blog', 'terms', 'privacy', 'store', 'cart', 'checkout', 'account' ) as $key ) {
        psy_it_assert( ! empty( $pages[ $key ] ) && get_post( (int) $pages[ $key ] ), 'core page missing: ' . $key );
    }
    $published = PSY_Assessments_Repository::query( array( 'published' => true, 'limit' => 50 ) );
    $demo_slugs = array();
    foreach ( $published as $row ) {
        $demo_slugs[ $row->slug ] = true;
    }
    foreach ( array( 'self-awareness-stress', 'relationship-patterns', 'emotional-needs' ) as $slug ) {
        psy_it_assert( isset( $demo_slugs[ $slug ] ), 'demo assessment not published: ' . $slug );
    }
    $products = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 20, 'fields' => 'ids' ) );
    psy_it_assert( count( $products ) >= 3, 'demo products missing' );
    echo "OK demo content: pages, assessments and products seeded\n";

    // 2. Encrypted free-text responses, scoring and report rendering.
    $secret_text = 'متن محرمانه آزمایشی برای بررسی رمزنگاری ۱۲۳';
    $it_user     = psy_it_user( 'itre' );
    $suffix      = strtolower( wp_generate_password( 5, false, false ) );
    $assessment_id = PSY_Assessments_Repository::import_definition(
        array(
            'title'             => 'آزمون یکپارچه‌سازی رمزنگاری ' . $suffix,
            'slug'              => 'it-encryption-' . $suffix,
            'description'       => '<p>آزمون موقت برای بررسی یکپارچگی سامانه.</p>',
            'estimated_minutes' => 2,
            'is_demo'           => 1,
        ),
        array(
            array(
                'question_key'   => 'it_q1',
                'type'           => 'likert',
                'prompt'         => 'پرسش امتیازی آزمایشی',
                'help_text'      => '',
                'required'       => 1,
                'reverse_scored' => 0,
                'dimension'      => 'test_dim',
                'weight'         => 1,
                'options'        => array(
                    array( 'option_key' => 'low', 'label' => 'کم', 'score' => 1 ),
                    array( 'option_key' => 'high', 'label' => 'زیاد', 'score' => 2 ),
                ),
            ),
            array(
                'question_key'   => 'it_q2',
                'type'           => 'long_text',
                'prompt'         => 'تجربه خود را بنویسید',
                'help_text'      => '',
                'required'       => 1,
                'reverse_scored' => 0,
                'dimension'      => 'test_dim',
                'weight'         => 1,
                'options'        => array(),
            ),
        ),
        array(
            'scoring'         => array( 'band_basis' => 'percent' ),
            'dimensions'      => array( 'test_dim' => array( 'label' => 'بُعد آزمایشی' ) ),
            'dimension_bands' => array(
                'test_dim' => array(
                    array( 'key' => 'high', 'label' => 'بالا', 'min' => 50, 'max' => 100, 'text' => 'متن بُعد آزمایشی' ),
                ),
            ),
            'bands'           => array(
                array(
                    'key' => 'high', 'label' => 'سطح بالا', 'min' => 50, 'max' => 100, 'color' => 'sage',
                    'summary' => 'خلاصه آزمایشی', 'interpretation' => 'تفسیر آزمایشی',
                    'strengths' => array( 'نقطه قوت آزمایشی' ), 'growth' => array( 'زمینه رشد آزمایشی' ),
                    'relationship' => array(), 'patterns' => array(),
                    'exercises' => array( array( 'title' => 'تمرین آزمایشی', 'description' => 'توضیح تمرین آزمایشی' ) ),
                    'recommendations' => array( 'راهکار آزمایشی' ), 'product_ids' => array(),
                ),
            ),
            'report'          => array(),
            'approval_status' => 'unapproved',
        ),
        true
    );
    psy_it_assert( ! is_wp_error( $assessment_id ), 'could not import test assessment: ' . ( is_wp_error( $assessment_id ) ? $assessment_id->get_error_message() : '' ) );

    $definition = PSY_Assessments_Repository::get_published_definition( (int) $assessment_id );
    psy_it_assert( ! is_wp_error( $definition ), 'test assessment definition missing' );
    $text_question_id = 0;
    foreach ( $definition['questions'] as $question ) {
        if ( 'long_text' === $question['type'] ) {
            $text_question_id = (int) $question['id'];
        }
    }
    psy_it_assert( $text_question_id > 0, 'text question missing from definition' );

    $session_id = PSY_Session_Service::start( (int) $assessment_id, $it_user, 'self', 0 );
    psy_it_assert( ! is_wp_error( $session_id ), 'could not start test session' );
    $result_id = psy_it_finish_session( $definition, $it_user, (int) $session_id, array( $text_question_id => $secret_text ) );
    psy_it_assert( $result_id > 0, 'test result missing' );

    $raw = $wpdb->get_var(
        $wpdb->prepare(
            'SELECT answer_text FROM ' . psy_table( 'responses' ) . ' WHERE session_id = %d AND question_id = %d',
            (int) $session_id,
            $text_question_id
        )
    );
    psy_it_assert( is_string( $raw ) && 0 === strpos( $raw, PSY_Encryption::PREFIX ), 'text response is not encrypted at rest' );
    psy_it_assert( false === strpos( $raw, $secret_text ), 'raw response leaks plaintext' );
    psy_it_assert( PSY_Encryption::decrypt( $raw, 'response-text' ) === $secret_text, 'text response decryption failed' );

    $report = PSY_Report_Engine::get( $result_id );
    psy_it_assert( is_array( $report ), 'report engine did not return a report' );
    psy_it_assert( ( $report['band']['label'] ?? '' ) === 'سطح بالا', 'report band mismatch' );
    ob_start();
    PSY_Report_Renderer::render( $report, array( 'print_mode' => false, 'in_admin' => true, 'show_print_btn' => false ) );
    $report_html = (string) ob_get_clean();
    psy_it_assert( false !== strpos( $report_html, 'گزارش تحلیلی' ), 'report HTML marker missing' );
    psy_it_assert( false !== strpos( $report_html, 'سطح بالا' ), 'report HTML band missing' );
    psy_it_assert( false === strpos( $report_html, $secret_text ), 'free-text answer should not be printed in the rule-based report' );
    echo "OK assessment pipeline: encrypted text answer, scoring, stored report and HTML rendering\n";

    // Cleanup temporary assessment pipeline data.
    PSY_Sessions_Repository::delete_user_data( $it_user );
    $deleted = PSY_Assessments_Repository::delete( (int) $assessment_id );
    psy_it_assert( true === $deleted, 'temporary assessment cleanup failed: ' . ( is_wp_error( $deleted ) ? $deleted->get_error_message() : '' ) );
    wp_delete_user( $it_user );

    // 3. Couples invariants: encrypted token, single acceptance, report creation, withdrawal.
    $couple_a = psy_it_user( 'itca' );
    $couple_b = psy_it_user( 'itcb' );

    $rel_row = PSY_Assessments_Repository::get_by_slug( 'relationship-patterns' );
    psy_it_assert( $rel_row, 'relationship-patterns assessment missing' );
    $rel_definition = PSY_Assessments_Repository::get_published_definition( (int) $rel_row->id );
    psy_it_assert( ! is_wp_error( $rel_definition ), 'relationship-patterns definition missing' );

    $session_a = PSY_Session_Service::start( (int) $rel_row->id, $couple_a, 'self', 0 );
    psy_it_assert( ! is_wp_error( $session_a ), 'could not start couples assessment for user A' );
    $result_a = psy_it_finish_session( $rel_definition, $couple_a, (int) $session_a );

    $invitation = PSY_Couples_Repository::create_invitation( $couple_a, $result_a );
    psy_it_assert( ! is_wp_error( $invitation ), 'could not create invitation: ' . ( is_wp_error( $invitation ) ? $invitation->get_error_message() : '' ) );
    $token = PSY_Couples_Repository::decrypt_token( $invitation );
    psy_it_assert( 1 === preg_match( '/^[a-f0-9]{48}$/', $token ), 'invitation token format invalid' );
    $invite_row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $wpdb->prefix . 'psy_invitations WHERE id = %d', (int) $invitation->id ) );
    psy_it_assert( $invite_row && $invite_row->token_hash === PSY_Encryption::hash_token( $token ), 'invitation token hash mismatch' );
    psy_it_assert( 0 === strpos( (string) $invite_row->token_enc, PSY_Encryption::PREFIX ), 'invitation token not encrypted at rest' );
    psy_it_assert( false === strpos( (string) $invite_row->token_hash . (string) $invite_row->token_enc, $token ), 'plaintext token stored in DB' );

    $looked_up = PSY_Couples_Repository::get_by_token( $token );
    psy_it_assert( $looked_up && (int) $looked_up->id === (int) $invitation->id, 'token lookup failed' );

    $couple_id = PSY_Couples_Repository::accept_atomic( (int) $invitation->id, $couple_b, $invitation->policy_version );
    psy_it_assert( ! is_wp_error( $couple_id ), 'atomic acceptance failed: ' . ( is_wp_error( $couple_id ) ? $couple_id->get_error_message() : '' ) );
    $second_accept = PSY_Couples_Repository::accept_atomic( (int) $invitation->id, $couple_a, $invitation->policy_version );
    psy_it_assert( is_wp_error( $second_accept ), 'second acceptance should be rejected' );

    $partner_session_id = PSY_Session_Service::start_for_definition( $rel_definition, $couple_b, 'partner', (int) $couple_id );
    psy_it_assert( ! is_wp_error( $partner_session_id ), 'could not start partner session' );
    $result_b = psy_it_finish_session( $rel_definition, $couple_b, (int) $partner_session_id );

    $couple_row = PSY_Couples_Repository::get_couple( (int) $couple_id );
    psy_it_assert( $couple_row && 'completed' === $couple_row->status, 'couple not completed after partner finished' );
    psy_it_assert( (int) $couple_row->result_b === $result_b, 'partner result not stored on couple' );
    $couple_report = PSY_Couples_Report_Engine::get_for_couple( (int) $couple_id );
    psy_it_assert( is_array( $couple_report ), 'shared couples report missing' );
    $report_json = wp_json_encode( $couple_report );
    psy_it_assert( false === strpos( $report_json, 'compatibility_score' ), 'couples report must not contain a compatibility score' );
    psy_it_assert( false !== strpos( $report_json, 'مقایسه' ) || ! empty( $couple_report['dimensions'] ), 'couples report dimensions missing' );

    $withdrawn = PSY_Couples_Repository::withdraw_shared( $couple_row, $invitation, $couple_b );
    psy_it_assert( ! is_wp_error( $withdrawn ) && (int) $withdrawn['other_user_id'] === $couple_a, 'withdraw failed' );
    psy_it_assert( null === PSY_Couples_Repository::get_report_by_couple( (int) $couple_id ), 'shared report not deleted on withdraw' );
    $couple_after = PSY_Couples_Repository::get_couple( (int) $couple_id );
    psy_it_assert( $couple_after && 'revoked' === $couple_after->status, 'couple not revoked on withdraw' );
    echo "OK couples: encrypted token, single acceptance, shared report, withdrawal\n";

    // Cleanup couples API test users and platform rows.
    foreach ( array( $couple_a, $couple_b ) as $uid ) {
        PSY_Sessions_Repository::delete_user_data( $uid );
        do_action( 'psy_privacy_erase_user', $uid );
        wp_delete_user( $uid );
    }

    // 4. Retention cleanup deletes only stale operational rows, keeping completed results.
    $state     = (array) get_option( 'psy_e2e_fixture_state', array() );
    $member_result = isset( $state['member_result_id'] ) ? (int) $state['member_result_id'] : 0;
    psy_it_assert( $member_result && PSY_Sessions_Repository::get_result( $member_result ), 'fixture member result missing before retention check' );

    $old = wp_date( 'Y-m-d H:i:s', time() - ( 40 * DAY_IN_SECONDS ), wp_timezone() );
    $wpdb->insert(
        psy_table( 'notifications' ),
        array( 'user_id' => 1, 'type' => 'retention_test', 'title' => 'اعلان قدیمی آزمایشی', 'message' => 'متن', 'url' => '', 'read_at' => null, 'created_at' => $old ),
        array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
    );
    $old_notification = (int) $wpdb->insert_id;
    $wpdb->insert(
        psy_table( 'audit_log' ),
        array( 'actor_id' => 0, 'action' => 'retention_test_old', 'object_type' => 'platform', 'object_id' => 0, 'meta' => null, 'ip_hash' => '', 'created_at' => $old ),
        array( '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
    );
    $old_audit = (int) $wpdb->insert_id;

    update_option( 'psy_retention_settings', array( 'audit_days' => 1, 'notification_days' => 1, 'invitation_days' => 0, 'incomplete_days' => 0 ), false );
    $counts = PSY_Retention::run();
    delete_option( 'psy_retention_settings' );

    psy_it_assert( ! empty( $counts['notifications'] ) && ! empty( $counts['audit'] ), 'retention did not report deletions' );
    psy_it_assert( null === $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . psy_table( 'notifications' ) . ' WHERE id = %d', $old_notification ) ), 'stale notification was not deleted' );
    psy_it_assert( null === $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . psy_table( 'audit_log' ) . ' WHERE id = %d', $old_audit ) ), 'stale audit row was not deleted' );
    psy_it_assert( (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . psy_table( 'audit_log' ) . " WHERE action = 'retention_cleanup'" ) > 0, 'retention cleanup audit event missing' );
    psy_it_assert( PSY_Sessions_Repository::get_result( $member_result ), 'completed result should survive retention cleanup' );
    echo "OK retention: stale notifications/audit rows removed, completed result kept\n";

    echo "ALL INTEGRATION CHECKS PASSED\n";
} catch ( Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . PHP_EOL );
    exit( 1 );
}
