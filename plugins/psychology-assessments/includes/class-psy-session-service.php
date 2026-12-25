<?php
/**
 * Orchestrates assessment sessions and completion.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Session_Service {

    /**
     * Start or resume a session.
     *
     * @param int    $assessment_id Assessment ID.
     * @param int    $user_id       User ID.
     * @param string $context       self|partner.
     * @param int    $couple_id     Couple ID for partner assessments.
     * @return int|WP_Error Session ID.
     */
    public static function start( $assessment_id, $user_id, $context = 'self', $couple_id = 0 ) {
        global $wpdb;

        $definition = PSY_Assessments_Repository::get_published_definition( $assessment_id );
        if ( is_wp_error( $definition ) ) {
            return $definition;
        }

        $user_id   = absint( $user_id );
        $couple_id = absint( $couple_id );
        if ( ! $user_id ) {
            return new WP_Error( 'psy_login_required', 'برای شروع آزمون باید وارد حساب کاربری شوید.' );
        }

        if ( $couple_id > 0 ) {
            $existing_id = (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT id FROM ' . psy_table( 'sessions' ) . " WHERE user_id = %d AND assessment_id = %d AND couple_id = %d AND status = 'in_progress' ORDER BY id DESC LIMIT 1",
                    $user_id,
                    absint( $assessment_id ),
                    $couple_id
                )
            );
        } else {
            $existing    = PSY_Sessions_Repository::latest_in_progress( $user_id, $assessment_id, true );
            $existing_id = $existing ? (int) $existing->id : 0;
        }

        if ( $existing_id ) {
            return $existing_id;
        }

        return PSY_Sessions_Repository::create( $definition, $user_id, $context, $couple_id );
    }

    /**
     * Start or resume a session from a known definition/version.
     *
     * Used by the couples workflow so the partner answers the exact version the
     * creator completed, even if a newer version has since been published.
     *
     * @param array  $definition Immutable definition.
     * @param int    $user_id    User ID.
     * @param string $context    Context key.
     * @param int    $couple_id  Couple ID.
     * @return int|WP_Error Session ID.
     */
    public static function start_for_definition( $definition, $user_id, $context = 'partner', $couple_id = 0 ) {
        global $wpdb;

        $user_id   = absint( $user_id );
        $couple_id = absint( $couple_id );
        if ( ! $user_id || empty( $definition['assessment_id'] ) || empty( $definition['version_id'] ) ) {
            return new WP_Error( 'psy_invalid_session', 'ایجاد نشست آزمون ممکن نشد.' );
        }
        if ( $couple_id ) {
            $existing_id = (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT id FROM ' . psy_table( 'sessions' ) . " WHERE user_id = %d AND assessment_id = %d AND couple_id = %d AND status = 'in_progress' ORDER BY id DESC LIMIT 1",
                    $user_id,
                    (int) $definition['assessment_id'],
                    $couple_id
                )
            );
            if ( $existing_id ) {
                return $existing_id;
            }
        }
        return PSY_Sessions_Repository::create( $definition, $user_id, $context, $couple_id );
    }

    /**
     * Return the definition bound to a session's immutable version.
     *
     * @param object $session Session row.
     * @return array|WP_Error
     */
    public static function definition_for_session( $session ) {
        if ( ! $session || empty( $session->version_id ) ) {
            return new WP_Error( 'psy_missing_session', 'نشست آزمون پیدا نشد.' );
        }
        return PSY_Assessments_Repository::get_version_definition( (int) $session->version_id );
    }

    /**
     * Get a question from a definition by zero-based index.
     *
     * @param array $definition Definition.
     * @param int   $index      Index.
     * @return array|null
     */
    public static function question_at( $definition, $index ) {
        $questions = isset( $definition['questions'] ) ? array_values( (array) $definition['questions'] ) : array();
        return isset( $questions[ $index ] ) ? $questions[ $index ] : null;
    }

    /**
     * Check whether a question has a usable response.
     *
     * @param array       $question Question.
     * @param object|null $response Response row.
     * @return bool
     */
    public static function is_answered( $question, $response ) {
        if ( ! $response ) {
            return false;
        }
        if ( in_array( $question['type'] ?? '', array( 'single_choice', 'likert' ), true ) ) {
            return ! empty( $response->option_id );
        }
        return '' !== trim( (string) $response->answer_text );
    }

    /**
     * Find the first unanswered required question.
     *
     * @param array $definition Definition.
     * @param array $responses  Response map.
     * @return int Zero-based index, or -1 when complete.
     */
    public static function first_missing_required( $definition, $responses ) {
        foreach ( array_values( (array) ( $definition['questions'] ?? array() ) ) as $index => $question ) {
            if ( empty( $question['required'] ) ) {
                continue;
            }
            $qid = (int) ( $question['id'] ?? 0 );
            if ( ! self::is_answered( $question, $responses[ $qid ] ?? null ) ) {
                return (int) $index;
            }
        }
        return -1;
    }

    /**
     * Save one answer and optionally move forward/backward or complete.
     *
     * @param object $session   Session row (owned by current user).
     * @param array  $definition Definition.
     * @param int    $index     Current zero-based question index.
     * @param array  $input     Raw input.
     * @param string $direction next|prev|stay.
     * @return array|WP_Error Array with status and index/result_id.
     */
    public static function save_and_move( $session, $definition, $index, $input, $direction = 'next' ) {
        $questions = array_values( (array) ( $definition['questions'] ?? array() ) );
        $total     = count( $questions );
        $index     = max( 0, min( $total - 1, (int) $index ) );
        $question  = $questions[ $index ] ?? null;
        if ( ! $question ) {
            return new WP_Error( 'psy_missing_question', 'سؤال جاری پیدا نشد.' );
        }

        if ( 'completed' === $session->status ) {
            $result = PSY_Sessions_Repository::get_result_by_session( (int) $session->id );
            return $result
                ? array( 'status' => 'completed', 'result_id' => (int) $result->id )
                : new WP_Error( 'psy_missing_result', 'نتیجه این آزمون پیدا نشد.' );
        }

        $saved = PSY_Sessions_Repository::save_answer( $session, $question, $input );
        if ( is_wp_error( $saved ) ) {
            return $saved;
        }

        if ( 'prev' === $direction ) {
            $new_index = max( 0, $index - 1 );
            PSY_Sessions_Repository::update_position( (int) $session->id, $new_index );
            return array( 'status' => 'moved', 'index' => $new_index );
        }

        if ( 'stay' === $direction ) {
            PSY_Sessions_Repository::update_position( (int) $session->id, $index );
            return array( 'status' => 'saved', 'index' => $index );
        }

        if ( ! empty( $question['required'] ) ) {
            $responses = PSY_Sessions_Repository::get_responses( (int) $session->id );
            $qid       = (int) $question['id'];
            if ( ! self::is_answered( $question, $responses[ $qid ] ?? null ) ) {
                return new WP_Error( 'psy_required_missing', 'پاسخ به این سؤال الزامی است. لطفاً یک گزینه را انتخاب یا پاسخ را وارد کنید.' );
            }
        }

        if ( $index + 1 >= $total ) {
            $result_id = self::complete( $session, $definition );
            if ( is_wp_error( $result_id ) ) {
                return $result_id;
            }
            return array( 'status' => 'completed', 'result_id' => $result_id );
        }

        $new_index = $index + 1;
        PSY_Sessions_Repository::update_position( (int) $session->id, $new_index );
        return array( 'status' => 'moved', 'index' => $new_index );
    }

    /**
     * Validate, score, store and announce a completed session.
     *
     * @param object $session    Session row.
     * @param array  $definition Definition.
     * @return int|WP_Error Result ID.
     */
    public static function complete( $session, $definition ) {
        $existing = PSY_Sessions_Repository::get_result_by_session( (int) $session->id );
        if ( $existing ) {
            return (int) $existing->id;
        }

        $responses = PSY_Sessions_Repository::get_responses( (int) $session->id );
        $missing   = self::first_missing_required( $definition, $responses );
        if ( $missing >= 0 ) {
            PSY_Sessions_Repository::update_position( (int) $session->id, $missing );
            return new WP_Error(
                'psy_required_missing',
                'پاسخ برخی سؤالات الزامی کامل نشده است. لطفاً سؤال مشخص‌شده را تکمیل کنید.',
                array( 'missing_index' => $missing )
            );
        }

        $scoring = PSY_Scoring_Engine::score( $definition, $responses );
        $result_id = PSY_Sessions_Repository::create_result( $session, $definition, $scoring );
        if ( is_wp_error( $result_id ) ) {
            return $result_id;
        }

        PSY_Sessions_Repository::mark_completed( (int) $session->id );

        PSY_Audit_Log::log( 'assessment_completed', 'result', $result_id, array(
            'assessment_id' => (int) $session->assessment_id,
            'version_id'    => (int) $session->version_id,
            'user_id'       => (int) $session->user_id,
        ) );

        $result_url = psy_page_url( 'assessments', array( 'psy_result' => $result_id ) );
        PSY_Notifications::add(
            (int) $session->user_id,
            'report_ready',
            'گزارش آزمون شما آماده است',
            'نتیجه و گزارش تحلیلی «' . sanitize_text_field( $definition['title'] ?? 'آزمون' ) . '» آماده مشاهده است.',
            $result_url
        );

        // Refresh session status for listeners such as the couples module.
        $fresh = PSY_Sessions_Repository::get( (int) $session->id );
        if ( $fresh ) {
            $session = $fresh;
        }

        /**
         * Fires after an assessment result has been stored.
         *
         * @param object $session    Completed session row.
         * @param array  $definition Immutable definition used.
         * @param int    $result_id  Result ID.
         */
        do_action( 'psy_assessment_completed', $session, $definition, $result_id );

        return (int) $result_id;
    }
}
