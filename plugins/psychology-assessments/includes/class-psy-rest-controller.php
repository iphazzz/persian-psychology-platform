<?php
/**
 * Secure REST endpoint for automatic answer saving.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Rest_Controller {

    const REST_NAMESPACE = 'psy/v1';

    /**
     * Register hooks.
     */
    public static function init() {
        add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
    }

    /**
     * Register routes.
     */
    public static function register_routes() {
        register_rest_route(
            self::REST_NAMESPACE,
            '/sessions/(?P<uuid>[a-f0-9-]{36})/answers',
            array(
                'methods'             => 'POST',
                'callback'            => array( __CLASS__, 'save_answer' ),
                'permission_callback' => array( __CLASS__, 'can_save_answer' ),
                'args'                => array(
                    'uuid'        => array(
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'question_id' => array(
                        'required'          => true,
                        'sanitize_callback' => 'absint',
                    ),
                    'option_id'   => array(
                        'required'          => false,
                        'sanitize_callback' => 'absint',
                    ),
                    'answer_text' => array(
                        'required'          => false,
                        'sanitize_callback' => 'sanitize_textarea_field',
                    ),
                ),
            )
        );
    }

    /**
     * Permission check: logged-in owner, within rate limit.
     *
     * @param WP_REST_Request $request Request.
     * @return true|WP_Error
     */
    public static function can_save_answer( $request ) {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'psy_rest_unauthenticated', 'برای ذخیره پاسخ باید وارد حساب کاربری شوید.', array( 'status' => 401 ) );
        }

        $user_id = get_current_user_id();
        if ( ! PSY_Rate_Limiter::allow( 'rest_autosave', 240, 10 * MINUTE_IN_SECONDS, (string) $user_id ) ) {
            return new WP_Error( 'psy_rest_rate_limited', 'تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.', array( 'status' => 429 ) );
        }

        $session = PSY_Sessions_Repository::get_owned_by_uuid( (string) $request['uuid'], $user_id );
        if ( ! $session ) {
            return new WP_Error( 'psy_rest_forbidden', 'این نشست آزمون برای حساب شما در دسترس نیست.', array( 'status' => 403 ) );
        }

        return true;
    }

    /**
     * Save one answer via REST.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    public static function save_answer( $request ) {
        $session = PSY_Sessions_Repository::get_owned_by_uuid( (string) $request['uuid'], get_current_user_id() );
        if ( ! $session ) {
            return new WP_Error( 'psy_rest_forbidden', 'این نشست آزمون برای حساب شما در دسترس نیست.', array( 'status' => 403 ) );
        }
        if ( 'in_progress' !== $session->status ) {
            return new WP_Error( 'psy_rest_closed', 'این نشست دیگر قابل ویرایش نیست.', array( 'status' => 409 ) );
        }

        $definition = PSY_Session_Service::definition_for_session( $session );
        if ( is_wp_error( $definition ) ) {
            return new WP_Error( 'psy_rest_definition', 'نسخه آزمون در دسترس نیست.', array( 'status' => 409 ) );
        }

        $question_id = absint( $request->get_param( 'question_id' ) );
        $question    = null;
        foreach ( (array) $definition['questions'] as $candidate ) {
            if ( (int) ( $candidate['id'] ?? 0 ) === $question_id ) {
                $question = $candidate;
                break;
            }
        }
        if ( ! $question ) {
            return new WP_Error( 'psy_rest_question', 'سؤال در این نسخه آزمون پیدا نشد.', array( 'status' => 404 ) );
        }

        $input = array(
            'option_id'   => absint( $request->get_param( 'option_id' ) ),
            'answer_text' => (string) $request->get_param( 'answer_text' ),
        );

        $saved = PSY_Sessions_Repository::save_answer( $session, $question, $input );
        if ( is_wp_error( $saved ) ) {
            return new WP_Error( $saved->get_error_code(), $saved->get_error_message(), array( 'status' => 400 ) );
        }

        return new WP_REST_Response(
            array(
                'saved'       => true,
                'question_id' => $question_id,
                'saved_at'    => psy_jalali_date( current_time( 'mysql' ), true ),
            ),
            200
        );
    }
}
