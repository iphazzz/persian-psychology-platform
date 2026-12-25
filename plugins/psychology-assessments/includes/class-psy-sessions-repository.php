<?php
/**
 * Assessment sessions, responses, results and reporting storage.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Sessions_Repository {

    /**
     * Create an in-progress session from an immutable definition.
     *
     * @param array $definition Published definition.
     * @param int   $user_id    Owner user ID.
     * @param string $context   self|partner|couples.
     * @param int   $couple_id  Optional couple ID.
     * @return int|WP_Error Session ID.
     */
    public static function create( $definition, $user_id, $context = 'self', $couple_id = 0 ) {
        global $wpdb;

        $user_id = absint( $user_id );
        if ( ! $user_id || empty( $definition['assessment_id'] ) || empty( $definition['version_id'] ) ) {
            return new WP_Error( 'psy_invalid_session', 'ایجاد نشست آزمون ممکن نشد.' );
        }

        $now = psy_now_mysql();
        $uuid = wp_generate_uuid4();
        $ok   = $wpdb->insert(
            psy_table( 'sessions' ),
            array(
                'uuid'            => $uuid,
                'assessment_id'   => (int) $definition['assessment_id'],
                'version_id'      => (int) $definition['version_id'],
                'user_id'         => $user_id,
                'context'         => sanitize_key( $context ) ?: 'self',
                'couple_id'       => absint( $couple_id ),
                'status'          => 'in_progress',
                'current_index'   => 0,
                'started_at'      => $now,
                'updated_at'      => $now,
                'completed_at'    => null,
                'ip_hash'         => psy_ip_hash(),
                'user_agent_hash' => psy_user_agent_hash(),
            ),
            array( '%s', '%d', '%d', '%d', '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( ! $ok ) {
            return new WP_Error( 'psy_db_error', 'ذخیره نشست آزمون ممکن نشد.' );
        }
        return (int) $wpdb->insert_id;
    }

    /**
     * Get a session by ID.
     *
     * @param int $id Session ID.
     * @return object|null
     */
    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'sessions' ) . ' WHERE id = %d', absint( $id ) ) );
    }

    /**
     * Get a session by UUID.
     *
     * @param string $uuid UUID.
     * @return object|null
     */
    public static function get_by_uuid( $uuid ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'sessions' ) . ' WHERE uuid = %s', sanitize_text_field( $uuid ) )
        );
    }

    /**
     * Get a session only when it belongs to the user.
     *
     * @param string $uuid    Session UUID.
     * @param int    $user_id User ID.
     * @return object|null
     */
    public static function get_owned_by_uuid( $uuid, $user_id ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . psy_table( 'sessions' ) . ' WHERE uuid = %s AND user_id = %d',
                sanitize_text_field( $uuid ),
                absint( $user_id )
            )
        );
    }

    /**
     * Return all in-progress sessions for a user, newest activity first.
     *
     * @param int $user_id User ID.
     * @return array<int, object>
     */
    public static function active_sessions( $user_id ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT s.*, a.title AS assessment_title, a.is_demo
                 FROM ' . psy_table( 'sessions' ) . ' s
                 INNER JOIN ' . psy_table( 'assessments' ) . ' a ON a.id = s.assessment_id
                 WHERE s.user_id = %d AND s.status = %s
                 ORDER BY s.updated_at DESC, s.id DESC',
                absint( $user_id ),
                'in_progress'
            )
        );
    }

    /**
     * Latest in-progress session for a user and assessment.
     *
     * @param int $user_id       User ID.
     * @param int $assessment_id Assessment ID.
     * @param int $exclude_couple Determine whether a couple session should be excluded.
     * @return object|null
     */
    public static function latest_in_progress( $user_id, $assessment_id, $exclude_couple = false ) {
        global $wpdb;
        $sql = 'SELECT * FROM ' . psy_table( 'sessions' ) . " WHERE user_id = %d AND assessment_id = %d AND status = 'in_progress'";
        $params = array( absint( $user_id ), absint( $assessment_id ) );
        if ( $exclude_couple ) {
            $sql .= ' AND couple_id = 0';
        }
        $sql .= ' ORDER BY id DESC LIMIT 1';
        return $wpdb->get_row( $wpdb->prepare( $sql, $params ) );
    }

    /**
     * Save or clear one response.
     *
     * @param object $session  Session row.
     * @param array  $question Question from the session's immutable definition.
     * @param array  $input    Raw input with option_id and/or answer_text.
     * @return true|WP_Error
     */
    public static function save_answer( $session, $question, $input ) {
        global $wpdb;

        $question_id = isset( $question['id'] ) ? absint( $question['id'] ) : 0;
        $type        = $question['type'] ?? '';
        if ( ! $question_id ) {
            return new WP_Error( 'psy_invalid_question', 'سؤال معتبر نیست.' );
        }

        $existing = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . psy_table( 'responses' ) . ' WHERE session_id = %d AND question_id = %d',
                (int) $session->id,
                $question_id
            )
        );

        if ( in_array( $type, array( 'single_choice', 'likert' ), true ) ) {
            $option_id = isset( $input['option_id'] ) ? absint( $input['option_id'] ) : 0;
            if ( ! $option_id ) {
                if ( $existing ) {
                    $wpdb->delete( psy_table( 'responses' ), array( 'id' => (int) $existing->id ), array( '%d' ) );
                }
                return true;
            }

            $option = null;
            foreach ( (array) ( $question['options'] ?? array() ) as $candidate ) {
                if ( (int) $candidate->id === $option_id ) {
                    $option = $candidate;
                    break;
                }
            }
            if ( ! $option ) {
                return new WP_Error( 'psy_invalid_option', 'گزینه انتخاب‌شده برای این سؤال معتبر نیست.' );
            }

            $data = array(
                'session_id'  => (int) $session->id,
                'question_id' => $question_id,
                'option_id'   => $option_id,
                'answer_text' => null,
                'score'       => (float) $option->score,
                'answered_at' => psy_now_mysql(),
            );
            $ok = $wpdb->replace( psy_table( 'responses' ), $data, array( '%d', '%d', '%d', '%s', '%f', '%s' ) );
            return $ok ? true : new WP_Error( 'psy_db_error', 'ذخیره پاسخ ممکن نشد.' );
        }

        $raw = isset( $input['answer_text'] ) ? wp_unslash( $input['answer_text'] ) : '';
        $raw = sanitize_textarea_field( $raw );
        if ( function_exists( 'mb_substr' ) ) {
            $raw = mb_substr( $raw, 0, 2000 );
        }

        if ( '' === trim( $raw ) ) {
            if ( $existing ) {
                $wpdb->delete( psy_table( 'responses' ), array( 'id' => (int) $existing->id ), array( '%d' ) );
            }
            return true;
        }

        $encrypted = PSY_Encryption::encrypt( $raw, 'response-text' );
        if ( '' === $encrypted ) {
            return new WP_Error( 'psy_encryption_unavailable', 'ذخیره امن پاسخ متنی در حال حاضر ممکن نیست. لطفاً با پشتیبانی تماس بگیرید.' );
        }

        $data = array(
            'session_id'  => (int) $session->id,
            'question_id' => $question_id,
            'option_id'   => null,
            'answer_text' => $encrypted,
            'score'       => null,
            'answered_at' => psy_now_mysql(),
        );
        $ok = $wpdb->replace( psy_table( 'responses' ), $data, array( '%d', '%d', '%d', '%s', '%s', '%s' ) );
        return $ok ? true : new WP_Error( 'psy_db_error', 'ذخیره پاسخ ممکن نشد.' );
    }

    /**
     * Load responses keyed by question ID.
     *
     * @param int $session_id Session ID.
     * @return array<int, object>
     */
    public static function get_responses( $session_id ) {
        global $wpdb;
        $rows = (array) $wpdb->get_results(
            $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'responses' ) . ' WHERE session_id = %d ORDER BY id ASC', absint( $session_id ) )
        );
        $map = array();
        foreach ( $rows as $row ) {
            $map[ (int) $row->question_id ] = $row;
        }
        return $map;
    }

    /**
     * Update the current question index.
     *
     * @param int $session_id Session ID.
     * @param int $index      New zero-based index.
     * @return bool
     */
    public static function update_position( $session_id, $index ) {
        global $wpdb;
        return false !== $wpdb->update(
            psy_table( 'sessions' ),
            array( 'current_index' => max( 0, (int) $index ), 'updated_at' => psy_now_mysql() ),
            array( 'id' => absint( $session_id ) ),
            array( '%d', '%s' ),
            array( '%d' )
        );
    }

    /**
     * Mark a session completed.
     *
     * @param int $session_id Session ID.
     * @return bool
     */
    public static function mark_completed( $session_id ) {
        global $wpdb;
        $now = psy_now_mysql();
        return false !== $wpdb->update(
            psy_table( 'sessions' ),
            array( 'status' => 'completed', 'completed_at' => $now, 'updated_at' => $now ),
            array( 'id' => absint( $session_id ) ),
            array( '%s', '%s', '%s' ),
            array( '%d' )
        );
    }

    /**
     * Store a calculated result idempotently per session.
     *
     * @param object $session    Session row.
     * @param array  $definition Definition.
     * @param array  $scoring    Scoring engine output.
     * @return int|WP_Error Result ID.
     */
    public static function create_result( $session, $definition, $scoring ) {
        global $wpdb;

        $existing = self::get_result_by_session( (int) $session->id );
        if ( $existing ) {
            return (int) $existing->id;
        }

        $ok = $wpdb->insert(
            psy_table( 'results' ),
            array(
                'uuid'             => wp_generate_uuid4(),
                'session_id'       => (int) $session->id,
                'user_id'          => (int) $session->user_id,
                'assessment_id'    => (int) $session->assessment_id,
                'version_id'       => (int) $session->version_id,
                'total_score'      => (float) $scoring['total_score'],
                'max_score'        => (float) $scoring['max_score'],
                'min_score'        => (float) $scoring['min_score'],
                'normalized_score' => (float) $scoring['normalized_score'],
                'band_key'         => sanitize_key( $scoring['band_key'] ?? '' ),
                'dimension_scores' => wp_json_encode( $scoring['dimensions'] ?? array() ),
                'report_data'      => null,
                'created_at'       => psy_now_mysql(),
            ),
            array( '%s', '%d', '%d', '%d', '%d', '%f', '%f', '%f', '%f', '%s', '%s', '%s', '%s' )
        );
        if ( ! $ok ) {
            $existing = self::get_result_by_session( (int) $session->id );
            if ( $existing ) {
                return (int) $existing->id;
            }
            return new WP_Error( 'psy_db_error', 'ذخیره نتیجه آزمون ممکن نشد.' );
        }
        return (int) $wpdb->insert_id;
    }

    /**
     * Get a result by ID.
     *
     * @param int $id Result ID.
     * @return object|null
     */
    public static function get_result( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'results' ) . ' WHERE id = %d', absint( $id ) ) );
    }

    /**
     * Get a result by UUID.
     *
     * @param string $uuid UUID.
     * @return object|null
     */
    public static function get_result_by_uuid( $uuid ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'results' ) . ' WHERE uuid = %s', sanitize_text_field( $uuid ) ) );
    }

    /**
     * Get a result by session.
     *
     * @param int $session_id Session ID.
     * @return object|null
     */
    public static function get_result_by_session( $session_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'results' ) . ' WHERE session_id = %d', absint( $session_id ) ) );
    }

    /**
     * Get a result only when owned by the user.
     *
     * @param int $id      Result ID.
     * @param int $user_id User ID.
     * @return object|null
     */
    public static function get_owned_result( $id, $user_id ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'results' ) . ' WHERE id = %d AND user_id = %d', absint( $id ), absint( $user_id ) )
        );
    }

    /**
     * Update stored report data.
     *
     * @param int   $result_id Result ID.
     * @param array $data      Report data.
     * @return bool
     */
    public static function update_report_data( $result_id, $data ) {
        global $wpdb;
        return false !== $wpdb->update(
            psy_table( 'results' ),
            array( 'report_data' => wp_json_encode( $data ) ),
            array( 'id' => absint( $result_id ) ),
            array( '%s' ),
            array( '%d' )
        );
    }

    /**
     * List a user's results, newest first.
     *
     * @param int $user_id User ID.
     * @param int $limit   Limit.
     * @param int $offset  Offset.
     * @return array<int, object>
     */
    public static function get_user_results( $user_id, $limit = 50, $offset = 0 ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT r.*, a.title AS assessment_title, a.is_demo, a.status AS assessment_status
                 FROM ' . psy_table( 'results' ) . ' r
                 INNER JOIN ' . psy_table( 'assessments' ) . ' a ON a.id = r.assessment_id
                 WHERE r.user_id = %d ORDER BY r.id DESC LIMIT %d OFFSET %d',
                absint( $user_id ),
                min( 200, max( 1, (int) $limit ) ),
                max( 0, (int) $offset )
            )
        );
    }

    /**
     * List results for clinician review (metadata only; no raw answers).
     *
     * @param array $args assessment_id, limit, offset.
     * @return array<int, object>
     */
    public static function query_results( $args = array() ) {
        global $wpdb;
        $args   = wp_parse_args( $args, array( 'assessment_id' => 0, 'limit' => 50, 'offset' => 0 ) );
        $where  = array( '1=1' );
        $params = array();
        if ( $args['assessment_id'] ) {
            $where[]  = 'r.assessment_id = %d';
            $params[] = absint( $args['assessment_id'] );
        }
        $sql = 'SELECT r.*, a.title AS assessment_title, a.is_demo FROM ' . psy_table( 'results' ) . ' r
                INNER JOIN ' . psy_table( 'assessments' ) . ' a ON a.id = r.assessment_id
                WHERE ' . implode( ' AND ', $where ) . ' ORDER BY r.id DESC LIMIT %d OFFSET %d';
        $params[] = min( 200, max( 1, (int) $args['limit'] ) );
        $params[] = max( 0, (int) $args['offset'] );
        return (array) $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
    }

    /**
     * Count results for clinician pagination.
     *
     * @param int $assessment_id Optional assessment ID.
     * @return int
     */
    public static function count_results( $assessment_id = 0 ) {
        global $wpdb;
        if ( $assessment_id ) {
            return (int) $wpdb->get_var(
                $wpdb->prepare( 'SELECT COUNT(*) FROM ' . psy_table( 'results' ) . ' WHERE assessment_id = %d', absint( $assessment_id ) )
            );
        }
        return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . psy_table( 'results' ) );
    }

    /**
     * List sessions for the authorized sensitive-data reviewer.
     *
     * @param array $args status, assessment_id, user_id, limit, offset.
     * @return array<int, object>
     */
    public static function query_sessions( $args = array() ) {
        global $wpdb;
        $args   = wp_parse_args( $args, array( 'status' => '', 'assessment_id' => 0, 'user_id' => 0, 'limit' => 50, 'offset' => 0 ) );
        $where  = array( '1=1' );
        $params = array();
        if ( in_array( $args['status'], array( 'in_progress', 'completed', 'abandoned' ), true ) ) {
            $where[]  = 's.status = %s';
            $params[] = $args['status'];
        }
        if ( $args['assessment_id'] ) {
            $where[]  = 's.assessment_id = %d';
            $params[] = absint( $args['assessment_id'] );
        }
        if ( $args['user_id'] ) {
            $where[]  = 's.user_id = %d';
            $params[] = absint( $args['user_id'] );
        }
        $sql = 'SELECT s.*, a.title AS assessment_title
                FROM ' . psy_table( 'sessions' ) . ' s
                INNER JOIN ' . psy_table( 'assessments' ) . ' a ON a.id = s.assessment_id
                WHERE ' . implode( ' AND ', $where ) . ' ORDER BY s.id DESC LIMIT %d OFFSET %d';
        $params[] = min( 200, max( 1, (int) $args['limit'] ) );
        $params[] = max( 0, (int) $args['offset'] );
        return (array) $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
    }

    /**
     * Count sessions for pagination.
     *
     * @param array $args Same filters as query_sessions.
     * @return int
     */
    public static function count_sessions( $args = array() ) {
        global $wpdb;
        $args   = wp_parse_args( $args, array( 'status' => '', 'assessment_id' => 0, 'user_id' => 0 ) );
        $where  = array( '1=1' );
        $params = array();
        if ( in_array( $args['status'], array( 'in_progress', 'completed', 'abandoned' ), true ) ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( $args['assessment_id'] ) {
            $where[]  = 'assessment_id = %d';
            $params[] = absint( $args['assessment_id'] );
        }
        if ( $args['user_id'] ) {
            $where[]  = 'user_id = %d';
            $params[] = absint( $args['user_id'] );
        }
        $sql = 'SELECT COUNT(*) FROM ' . psy_table( 'sessions' ) . ' WHERE ' . implode( ' AND ', $where );
        return (int) $wpdb->get_var( $params ? $wpdb->prepare( $sql, $params ) : $sql );
    }

    /**
     * Delete all assessment data for one user (privacy erasure).
     *
     * @param int $user_id User ID.
     * @return array{results:int,sessions:int,responses:int}
     */
    public static function delete_user_data( $user_id ) {
        global $wpdb;
        $user_id    = absint( $user_id );
        $session_ids = array_map( 'absint', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . psy_table( 'sessions' ) . ' WHERE user_id = %d', $user_id ) ) );
        $response_count = 0;
        if ( $session_ids ) {
            $in = implode( ',', $session_ids );
            $response_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . psy_table( 'responses' ) . " WHERE session_id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->query( "DELETE FROM " . psy_table( 'responses' ) . " WHERE session_id IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        }
        $results_count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . psy_table( 'results' ) . ' WHERE user_id = %d', $user_id ) );
        $wpdb->delete( psy_table( 'results' ), array( 'user_id' => $user_id ), array( '%d' ) );
        $sessions_count = count( $session_ids );
        $wpdb->delete( psy_table( 'sessions' ), array( 'user_id' => $user_id ), array( '%d' ) );
        PSY_Notifications::delete_for_user( $user_id );
        PSY_Consents::delete_for_user( $user_id );

        return array(
            'results'   => $results_count,
            'sessions'  => $sessions_count,
            'responses' => $response_count,
        );
    }
}
