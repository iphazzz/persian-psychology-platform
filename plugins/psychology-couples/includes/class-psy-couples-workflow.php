<?php
/**
 * Couples invitation handlers and report completion workflow.
 *
 * @package PsychologyCouples
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Couples_Workflow {

    /**
     * Register hooks.
     */
    public static function init() {
        add_action( 'admin_post_psy_couples_create', array( __CLASS__, 'handle_create' ) );
        add_action( 'admin_post_psy_couples_accept', array( __CLASS__, 'handle_accept' ) );
        add_action( 'admin_post_nopriv_psy_couples_accept', array( __CLASS__, 'handle_accept' ) );
        add_action( 'admin_post_psy_couples_revoke', array( __CLASS__, 'handle_revoke' ) );
        add_action( 'admin_post_psy_couples_withdraw', array( __CLASS__, 'handle_withdraw' ) );
        add_action( 'psy_assessment_completed', array( __CLASS__, 'on_assessment_completed' ), 10, 3 );
    }

    /**
     * Create an invitation from an eligible result.
     */
    public static function handle_create() {
        $results_url = psy_page_url( 'couples' );
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $results_url ), psy_page_url( 'login' ) ) );
            exit;
        }
        $user_id   = get_current_user_id();
        $result_id = isset( $_POST['result_id'] ) ? absint( $_POST['result_id'] ) : 0;
        $nonce     = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

        if ( ! wp_verify_nonce( $nonce, 'psy_couples_create_' . $result_id ) ) {
            self::redirect( $results_url, 'error', 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.' );
        }
        if ( empty( $_POST['creator_consent'] ) ) {
            self::redirect( $results_url, 'error', 'برای ساخت دعوت‌نامه باید رضایت خود را برای استفاده از امتیازهای این نتیجه در گزارش مشترک تأیید کنید.' );
        }
        if ( ! PSY_Rate_Limiter::allow( 'couples_create', 10, HOUR_IN_SECONDS, (string) $user_id ) ) {
            self::redirect( $results_url, 'warning', 'تعداد درخواست‌های ساخت دعوت‌نامه زیاد است. کمی بعد دوباره تلاش کنید.' );
        }

        $invitation = PSY_Couples_Repository::create_invitation( $user_id, $result_id );
        if ( is_wp_error( $invitation ) ) {
            self::redirect( $results_url, 'error', $invitation->get_error_message() );
        }

        $status_url = psy_page_url( 'couples', array( 'psy_couple' => $invitation->uuid ) );
        self::redirect( $status_url, 'success', 'دعوت‌نامه ساخته شد. لینک اختصاصی را برای همسرتان بفرستید.' );
    }

    /**
     * Accept an invitation and start the partner assessment.
     */
    public static function handle_accept() {
        $token      = isset( $_POST['token'] ) ? strtolower( trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) ) : '';
        $invite_url = preg_match( '/^[a-f0-9]{48}$/', $token ) ? psy_page_url( 'couples', array( 'psy_invite' => $token ) ) : psy_page_url( 'couples' );

        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $invite_url ), psy_page_url( 'login' ) ) );
            exit;
        }
        $user_id = get_current_user_id();
        $nonce   = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'psy_couples_accept_' . $token ) ) {
            self::redirect( $invite_url, 'error', 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.' );
        }
        if ( ! PSY_Rate_Limiter::allow( 'couples_accept', 12, 10 * MINUTE_IN_SECONDS, (string) $user_id ) ) {
            self::redirect( $invite_url, 'warning', 'تعداد درخواست‌های شما زیاد است. کمی بعد دوباره تلاش کنید.' );
        }

        $invite = PSY_Couples_Repository::get_by_token( $token );
        if ( ! $invite ) {
            self::redirect( psy_page_url( 'couples' ), 'error', 'دعوت‌نامه معتبر نیست یا مهلت آن به پایان رسیده است.' );
        }
        $status_url = psy_page_url( 'couples', array( 'psy_couple' => $invite->uuid ) );

        if ( (int) $invite->creator_id === $user_id ) {
            self::redirect( $status_url, 'info', 'این دعوت‌نامه توسط خود شما ساخته شده است.' );
        }
        if ( 'accepted' === $invite->status && (int) $invite->accepted_by === $user_id ) {
            self::redirect( $status_url, 'info', 'شما پیش‌تر این دعوت را پذیرفته‌اید. وضعیت آزمون مشترک را از همین صفحه پیگیری کنید.' );
        }
        if ( 'pending' !== $invite->status ) {
            self::redirect( psy_page_url( 'couples' ), 'error', 'این دعوت‌نامه دیگر قابل پذیرش نیست.' );
        }
        if ( empty( $_POST['consent'] ) ) {
            self::redirect( $invite_url, 'error', 'برای پذیرش دعوت، مطالعه و تأیید رضایت‌نامه الزامی است.' );
        }

        $couple_id = PSY_Couples_Repository::accept_atomic( (int) $invite->id, $user_id, $invite->policy_version );
        if ( is_wp_error( $couple_id ) ) {
            self::redirect( $invite_url, 'error', $couple_id->get_error_message() );
        }

        $definition = PSY_Assessments_Repository::get_version_definition( (int) $invite->version_id );
        if ( is_wp_error( $definition ) ) {
            self::redirect( $status_url, 'error', 'نسخه آزمون این دعوت‌نامه در دسترس نیست. با سازنده دعوت تماس بگیرید.' );
        }
        $session_id = PSY_Session_Service::start_for_definition( $definition, $user_id, 'partner', (int) $couple_id );
        if ( is_wp_error( $session_id ) ) {
            self::redirect( $status_url, 'error', 'نشست آزمون ایجاد نشد. لطفاً از همین صفحه دوباره تلاش کنید.' );
        }
        $session = PSY_Sessions_Repository::get( $session_id );
        if ( ! $session ) {
            self::redirect( $status_url, 'error', 'نشست آزمون پیدا نشد.' );
        }

        PSY_Notifications::add(
            (int) $invite->creator_id,
            'couple_accepted',
            'دعوت همسر شما پذیرفته شد',
            'همسر شما دعوت را پذیرفت و آزمون مشترک را آغاز کرد. پس از تکمیل آزمون توسط هر دو نفر، گزارش مشترک آماده می‌شود.',
            $status_url
        );

        self::redirect( PSY_Frontend::session_url( $session->uuid ), 'success', 'دعوت پذیرفته شد. لطفاً پرسش‌ها را با آرامش کامل کنید.' );
    }

    /**
     * Revoke a pending invitation.
     */
    public static function handle_revoke() {
        $list_url = psy_page_url( 'couples' );
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( $list_url );
            exit;
        }
        $uuid = isset( $_POST['uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['uuid'] ) ) : '';
        $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'psy_couples_revoke_' . $uuid ) ) {
            self::redirect( $list_url, 'error', 'درخواست شما معتبر نبود.' );
        }
        $invite = $uuid ? PSY_Couples_Repository::get_by_uuid( $uuid ) : null;
        if ( ! $invite ) {
            self::redirect( $list_url, 'error', 'دعوت‌نامه پیدا نشد.' );
        }
        $result = PSY_Couples_Repository::revoke_pending( $invite, get_current_user_id() );
        if ( is_wp_error( $result ) ) {
            self::redirect( $list_url, 'error', $result->get_error_message() );
        }
        self::redirect( $list_url, 'success', 'دعوت‌نامه لغو شد و لینک آن دیگر قابل استفاده نیست.' );
    }

    /**
     * Withdraw sharing and delete the couples report for both participants.
     */
    public static function handle_withdraw() {
        $list_url = psy_page_url( 'couples' );
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( $list_url );
            exit;
        }
        $couple_id = isset( $_POST['couple_id'] ) ? absint( $_POST['couple_id'] ) : 0;
        $nonce     = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'psy_couples_withdraw_' . $couple_id ) ) {
            self::redirect( $list_url, 'error', 'درخواست شما معتبر نبود.' );
        }
        $user_id = get_current_user_id();
        if ( ! PSY_Rate_Limiter::allow( 'couples_withdraw', 10, HOUR_IN_SECONDS, (string) $user_id ) ) {
            self::redirect( $list_url, 'warning', 'تعداد درخواست‌های شما زیاد است. کمی بعد دوباره تلاش کنید.' );
        }

        $couple = PSY_Couples_Repository::get_couple( $couple_id );
        $invite = $couple ? PSY_Couples_Repository::get( (int) $couple->invitation_id ) : null;
        $result = PSY_Couples_Repository::withdraw_shared( $couple, $invite, $user_id );
        if ( is_wp_error( $result ) ) {
            self::redirect( $list_url, 'error', $result->get_error_message() );
        }

        PSY_Notifications::add(
            (int) $result['other_user_id'],
            'couple_withdrawn',
            'اشتراک‌گذاری گزارش مشترک لغو شد',
            'یکی از طرفین اشتراک‌گذاری گزارش مشترک را لغو کرد. گزارش مشترک حذف شد و دیگر در دسترس نیست. گزارش‌های فردی هر نفر نزد خود او باقی می‌ماند.',
            $list_url
        );

        self::redirect( $list_url, 'success', 'اشتراک‌گذاری گزارش مشترک لغو و گزارش از سامانه حذف شد.' );
    }

    /**
     * Generate the shared report when the partner finishes the assessment.
     *
     * @param object $session    Completed session.
     * @param array  $definition Definition.
     * @param int    $result_id  Partner result ID.
     */
    public static function on_assessment_completed( $session, $definition, $result_id ) {
        if ( empty( $session->couple_id ) ) {
            return;
        }
        $couple = PSY_Couples_Repository::get_couple( (int) $session->couple_id );
        if ( ! $couple || ! in_array( $couple->status, array( 'in_progress', 'awaiting_partner' ), true ) ) {
            return;
        }
        if ( (int) $session->user_id !== (int) $couple->user_b ) {
            return;
        }
        $invite = PSY_Couples_Repository::get( (int) $couple->invitation_id );
        if ( ! $invite || 'accepted' !== $invite->status ) {
            return;
        }

        // Both participants must currently hold explicit sharing consent.
        if ( ! PSY_Consents::is_granted( (int) $couple->user_a, PSY_Couples_Repository::PURPOSE_SHARE, (int) $invite->id )
            || ! PSY_Consents::is_granted( (int) $couple->user_b, PSY_Couples_Repository::PURPOSE_SHARE, (int) $invite->id ) ) {
            return;
        }

        $result_a = PSY_Sessions_Repository::get_result( (int) $couple->result_a );
        $result_b = PSY_Sessions_Repository::get_result( (int) $result_id );
        if ( ! $result_a || ! $result_b || (int) $result_a->version_id !== (int) $result_b->version_id ) {
            return;
        }
        PSY_Couples_Repository::set_partner_result( (int) $couple->id, (int) $result_b->id );

        $assess_definition = PSY_Assessments_Repository::get_version_definition( (int) $result_a->version_id );
        if ( is_wp_error( $assess_definition ) ) {
            return;
        }

        $report = PSY_Couples_Report_Engine::build( $couple, $result_a, $result_b, $assess_definition );
        if ( is_wp_error( $report ) ) {
            return;
        }
        $stored = PSY_Couples_Repository::store_completed_report( (int) $couple->id, $report );
        if ( is_wp_error( $stored ) ) {
            return;
        }

        PSY_Audit_Log::log( 'couples_report_generated', 'couple', (int) $couple->id, array(
            'invitation_id'  => (int) $invite->id,
            'assessment_id'  => (int) $couple->assessment_id,
        ) );

        $report_url = psy_page_url( 'couples', array( 'psy_couple' => $invite->uuid, 'psy_view' => 'report' ) );
        foreach ( array_unique( array( (int) $couple->user_a, (int) $couple->user_b ) ) as $notify_user ) {
            PSY_Notifications::add(
                $notify_user,
                'couple_report_ready',
                'گزارش مشترک شما آماده شد',
                'آزمون هر دو نفر تکمیل شد و گزارش تحلیلی مشترک برای مشاهده آماده است.',
                $report_url
            );
        }

        // Keep the $definition argument relevant for listeners inspecting source metadata.
        unset( $definition );
    }

    /**
     * Flash and redirect helper.
     *
     * @param string $url     Destination.
     * @param string $type    Flash type.
     * @param string $message Message.
     */
    private static function redirect( $url, $type, $message ) {
        PSY_Flash::add( $message, $type );
        wp_safe_redirect( $url ? $url : home_url( '/' ) );
        exit;
    }
}
