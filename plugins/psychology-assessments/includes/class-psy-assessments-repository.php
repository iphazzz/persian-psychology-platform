<?php
/**
 * Assessment definitions, versions, questions and categories.
 *
 * Published versions are immutable snapshots. Editing an assessment creates a
 * new version when it is published; in-progress sessions keep their version.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Assessments_Repository {

    const CATEGORY_TAXONOMY = 'psy_assessment_cat';

    const QUESTION_TYPES = array( 'single_choice', 'likert', 'short_text', 'long_text' );

    /**
     * Register the internal taxonomy used for assessment category terms.
     */
    public static function register_taxonomy() {
        register_taxonomy(
            self::CATEGORY_TAXONOMY,
            array(),
            array(
                'label'             => 'دسته‌بندی آزمون‌ها',
                'public'            => false,
                'show_ui'           => false,
                'show_in_nav_menus' => false,
                'show_admin_column' => false,
                'rewrite'           => false,
                'hierarchical'      => true,
            )
        );
    }

    /**
     * Default settings for a new assessment.
     *
     * @return array
     */
    public static function default_settings() {
        return array(
            'scoring'          => array(
                'band_basis' => 'percent',
            ),
            'bands'            => array(),
            'dimensions'       => array(),
            'dimension_bands'  => array(),
            'report'           => array(),
            'couples'          => array(
                'enabled'            => false,
                'title'              => '',
                'intro'              => '',
                'shared_threshold'   => 10,
                'dimension_texts'    => array(),
                'sections'           => array(),
                'recommendations'    => array(),
                'exercises'          => array(),
                'package_ids'        => array(),
                'disclaimer_extra'   => '',
            ),
            'approval_status'  => 'unapproved',
            'approved_by_name' => '',
            'approved_at'      => '',
        );
    }

    /**
     * Merge stored settings over defaults.
     *
     * @param array|string $settings Stored settings.
     * @return array
     */
    public static function normalize_settings( $settings ) {
        if ( is_string( $settings ) ) {
            $decoded  = json_decode( $settings, true );
            $settings = is_array( $decoded ) ? $decoded : array();
        }
        if ( ! is_array( $settings ) ) {
            $settings = array();
        }

        $defaults = self::default_settings();
        $merged   = array_replace_recursive( $defaults, $settings );

        // Scalar defaults that array_replace_recursive can preserve incorrectly.
        if ( ! in_array( $merged['scoring']['band_basis'], array( 'percent', 'total' ), true ) ) {
            $merged['scoring']['band_basis'] = 'percent';
        }
        if ( ! in_array( $merged['approval_status'], array( 'approved', 'unapproved' ), true ) ) {
            $merged['approval_status'] = 'unapproved';
        }
        $merged['couples']['enabled']          = ! empty( $merged['couples']['enabled'] );
        $merged['couples']['shared_threshold'] = max( 0, min( 100, (int) $merged['couples']['shared_threshold'] ) );
        if ( ! is_array( $merged['bands'] ) ) {
            $merged['bands'] = array();
        }
        if ( ! is_array( $merged['dimensions'] ) ) {
            $merged['dimensions'] = array();
        }
        if ( ! is_array( $merged['dimension_bands'] ) ) {
            $merged['dimension_bands'] = array();
        }

        return $merged;
    }

    /**
     * Fetch an assessment row.
     *
     * @param int $id Assessment ID.
     * @return object|null
     */
    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'assessments' ) . ' WHERE id = %d', absint( $id ) )
        );
    }

    /**
     * Fetch an assessment by slug.
     *
     * @param string $slug Slug.
     * @return object|null
     */
    public static function get_by_slug( $slug ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'assessments' ) . ' WHERE slug = %s', sanitize_title( $slug ) )
        );
    }

    /**
     * Query assessments for administration.
     *
     * @param array $args status, search, category_id, limit, offset, orderby.
     * @return array<int, object>
     */
    public static function query( $args = array() ) {
        global $wpdb;
        $args = wp_parse_args( $args, array(
            'status'      => '',
            'search'      => '',
            'category_id' => 0,
            'limit'       => 50,
            'offset'      => 0,
            'published'   => false,
        ) );

        $where  = array( '1=1' );
        $params = array();

        if ( $args['published'] ) {
            $where[] = "status = 'published'";
        } elseif ( in_array( $args['status'], array( 'draft', 'published' ), true ) ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( '' !== $args['search'] ) {
            $where[]  = '(title LIKE %s OR description LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ( $args['category_id'] ) {
            $where[]  = 'category_id = %d';
            $params[] = absint( $args['category_id'] );
        }

        $sql = 'SELECT * FROM ' . psy_table( 'assessments' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY updated_at DESC, id DESC LIMIT %d OFFSET %d';
        $params[] = min( 200, max( 1, (int) $args['limit'] ) );
        $params[] = max( 0, (int) $args['offset'] );

        return (array) $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
    }

    /**
     * Count assessments.
     *
     * @param array $args Same filters as query().
     * @return int
     */
    public static function count( $args = array() ) {
        global $wpdb;
        $args   = wp_parse_args( $args, array( 'status' => '', 'search' => '', 'category_id' => 0, 'published' => false ) );
        $where  = array( '1=1' );
        $params = array();

        if ( $args['published'] ) {
            $where[] = "status = 'published'";
        } elseif ( in_array( $args['status'], array( 'draft', 'published' ), true ) ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( '' !== $args['search'] ) {
            $where[]  = '(title LIKE %s OR description LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ( $args['category_id'] ) {
            $where[]  = 'category_id = %d';
            $params[] = absint( $args['category_id'] );
        }

        $sql = 'SELECT COUNT(*) FROM ' . psy_table( 'assessments' ) . ' WHERE ' . implode( ' AND ', $where );
        if ( $params ) {
            $sql = $wpdb->prepare( $sql, $params );
        }
        return (int) $wpdb->get_var( $sql );
    }

    /**
     * Insert or update an assessment row.
     *
     * @param array $data Assessment fields.
     * @return int|WP_Error
     */
    public static function save( $data ) {
        global $wpdb;

        $id     = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
        $now    = psy_now_mysql();
        $fields = array(
            'slug'              => sanitize_title( $data['slug'] ?? '' ),
            'title'             => sanitize_text_field( $data['title'] ?? '' ),
            'description'       => wp_kses_post( $data['description'] ?? '' ),
            'category_id'       => absint( $data['category_id'] ?? 0 ),
            'status'            => in_array( $data['status'] ?? 'draft', array( 'draft', 'published' ), true ) ? $data['status'] : 'draft',
            'is_demo'           => ! empty( $data['is_demo'] ) ? 1 : 0,
            'estimated_minutes' => max( 1, min( 240, absint( $data['estimated_minutes'] ?? 10 ) ) ),
            'settings'          => wp_json_encode( self::normalize_settings( $data['settings'] ?? array() ) ),
            'updated_at'        => $now,
        );

        if ( '' === $fields['slug'] || '' === $fields['title'] ) {
            return new WP_Error( 'psy_invalid_assessment', 'عنوان و نامک آزمون الزامی است.' );
        }

        $existing_slug = self::get_by_slug( $fields['slug'] );
        if ( $existing_slug && (int) $existing_slug->id !== $id ) {
            return new WP_Error( 'psy_duplicate_slug', 'این نامک قبلاً استفاده شده است.' );
        }

        if ( $id ) {
            $fields['updated_at'] = $now;
            $wpdb->update( psy_table( 'assessments' ), $fields, array( 'id' => $id ) );
            return $id;
        }

        $fields['created_by'] = get_current_user_id();
        $fields['created_at'] = $now;
        $fields['version']    = 0;
        $wpdb->insert( psy_table( 'assessments' ), $fields );
        if ( ! $wpdb->insert_id ) {
            return new WP_Error( 'psy_db_error', 'ذخیره آزمون ممکن نشد.' );
        }
        return (int) $wpdb->insert_id;
    }

    /**
     * Replace all draft questions and options for an assessment.
     *
     * @param int   $assessment_id Assessment ID.
     * @param array $questions     Sanitized question structures.
     * @return true|WP_Error
     */
    public static function replace_questions( $assessment_id, $questions ) {
        global $wpdb;
        $assessment_id = absint( $assessment_id );
        if ( ! $assessment_id ) {
            return new WP_Error( 'psy_invalid_assessment', 'شناسه آزمون معتبر نیست.' );
        }
        if ( empty( $questions ) || ! is_array( $questions ) ) {
            return new WP_Error( 'psy_no_questions', 'حداقل یک سؤال برای آزمون لازم است.' );
        }

        $clean = array();
        foreach ( array_values( $questions ) as $index => $question ) {
            $prompt = trim( sanitize_textarea_field( $question['prompt'] ?? '' ) );
            $type   = sanitize_key( $question['type'] ?? 'single_choice' );
            if ( '' === $prompt ) {
                return new WP_Error( 'psy_empty_prompt', 'متن همه سؤالات باید وارد شود.' );
            }
            if ( ! in_array( $type, self::QUESTION_TYPES, true ) ) {
                return new WP_Error( 'psy_invalid_type', 'نوع سؤال انتخاب‌شده معتبر نیست.' );
            }

            $options = array();
            if ( in_array( $type, array( 'single_choice', 'likert' ), true ) ) {
                $raw_options = isset( $question['options'] ) && is_array( $question['options'] ) ? $question['options'] : array();
                foreach ( array_values( $raw_options ) as $option ) {
                    // Working-copy options are objects, while builder/seeder input uses arrays.
                    $option = is_object( $option ) ? (array) $option : $option;
                    if ( ! is_array( $option ) ) {
                        continue;
                    }
                    $label = trim( sanitize_text_field( $option['label'] ?? '' ) );
                    if ( '' === $label ) {
                        continue;
                    }
                    $options[] = array(
                        'option_key' => sanitize_key( $option['option_key'] ?? '' ),
                        'label'      => $label,
                        'value'      => isset( $option['value'] ) ? sanitize_text_field( $option['value'] ) : '',
                        'score'      => psy_to_float( $option['score'] ?? 0 ),
                    );
                }
                if ( count( $options ) < 2 ) {
                    return new WP_Error( 'psy_not_enough_options', 'هر سؤال چندگزینه‌ای یا لیکرت باید حداقل دو گزینه داشته باشد.' );
                }
                $seen_keys = array();
                foreach ( $options as $i => &$option ) {
                    $key = $option['option_key'] ?: 'o' . ( $i + 1 );
                    while ( isset( $seen_keys[ $key ] ) ) {
                        $key .= '_' . ( $i + 1 );
                    }
                    $option['option_key'] = $key;
                    $seen_keys[ $key ]    = true;
                }
                unset( $option );
            }

            $weight = max( 0, psy_to_float( $question['weight'] ?? 1 ) );
            if ( 0.0 === $weight && in_array( $type, array( 'single_choice', 'likert' ), true ) ) {
                $weight = 1.0;
            }

            $clean[] = array(
                'question_key'   => sanitize_key( $question['question_key'] ?? '' ),
                'type'           => $type,
                'prompt'         => $prompt,
                'help_text'      => trim( sanitize_textarea_field( $question['help_text'] ?? '' ) ),
                'required'       => ! empty( $question['required'] ) ? 1 : 0,
                'reverse_scored' => ! empty( $question['reverse_scored'] ) && in_array( $type, array( 'single_choice', 'likert' ), true ) ? 1 : 0,
                'dimension'      => sanitize_key( $question['dimension'] ?? 'general' ) ?: 'general',
                'weight'         => $weight,
                'config'         => isset( $question['config'] ) && is_array( $question['config'] ) ? $question['config'] : array(),
                'sort_order'     => $index,
                'options'        => $options,
            );
        }

        $seen = array();
        foreach ( $clean as $i => &$question ) {
            $key = $question['question_key'] ?: 'q' . ( $i + 1 );
            while ( isset( $seen[ $key ] ) ) {
                $key .= '_' . ( $i + 1 );
            }
            $question['question_key'] = $key;
            $seen[ $key ]             = true;
        }
        unset( $question );

        $existing = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . psy_table( 'questions' ) . ' WHERE assessment_id = %d', $assessment_id ) );
        if ( $existing ) {
            $ids = implode( ',', array_map( 'absint', $existing ) );
            $wpdb->query( "DELETE FROM " . psy_table( 'options' ) . " WHERE question_id IN ({$ids})" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . psy_table( 'questions' ) . ' WHERE assessment_id = %d', $assessment_id ) );
        }

        $now = psy_now_mysql();
        foreach ( $clean as $question ) {
            $ok = $wpdb->insert(
                psy_table( 'questions' ),
                array(
                    'assessment_id'  => $assessment_id,
                    'question_key'   => $question['question_key'],
                    'type'           => $question['type'],
                    'prompt'         => $question['prompt'],
                    'help_text'      => $question['help_text'],
                    'required'       => $question['required'],
                    'reverse_scored' => $question['reverse_scored'],
                    'dimension'      => $question['dimension'],
                    'weight'         => $question['weight'],
                    'sort_order'     => $question['sort_order'],
                    'config'         => $question['config'] ? wp_json_encode( $question['config'] ) : null,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ),
                array( '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%f', '%d', '%s', '%s', '%s' )
            );
            if ( ! $ok ) {
                return new WP_Error( 'psy_db_error', 'ذخیره سؤال ممکن نشد.' );
            }
            $question_id = (int) $wpdb->insert_id;
            foreach ( $question['options'] as $option_index => $option ) {
                $wpdb->insert(
                    psy_table( 'options' ),
                    array(
                        'question_id' => $question_id,
                        'option_key'  => $option['option_key'],
                        'label'       => $option['label'],
                        'value'       => '' !== $option['value'] ? $option['value'] : (string) $option['score'],
                        'score'       => $option['score'],
                        'sort_order'  => $option_index,
                    ),
                    array( '%d', '%s', '%s', '%s', '%f', '%d' )
                );
            }
        }

        return true;
    }

    /**
     * Load current (editable) questions and options.
     *
     * @param int $assessment_id Assessment ID.
     * @return array<int, array>
     */
    public static function get_questions( $assessment_id ) {
        global $wpdb;
        $questions = (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM ' . psy_table( 'questions' ) . ' WHERE assessment_id = %d ORDER BY sort_order ASC, id ASC',
                absint( $assessment_id )
            )
        );
        if ( ! $questions ) {
            return array();
        }

        $ids = implode( ',', array_map( 'intval', wp_list_pluck( $questions, 'id' ) ) );
        $rows = (array) $wpdb->get_results( "SELECT * FROM " . psy_table( 'options' ) . " WHERE question_id IN ({$ids}) ORDER BY sort_order ASC, id ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $map  = array();
        foreach ( $rows as $row ) {
            $map[ (int) $row->question_id ][] = $row;
        }

        $output = array();
        foreach ( $questions as $row ) {
            $config = json_decode( (string) $row->config, true );
            $config = is_array( $config ) ? $config : array();
            $output[] = array(
                'id'             => (int) $row->id,
                'question_key'   => $row->question_key,
                'type'           => $row->type,
                'prompt'         => $row->prompt,
                'help_text'      => (string) $row->help_text,
                'required'       => (int) $row->required,
                'reverse_scored' => (int) $row->reverse_scored,
                'dimension'      => $row->dimension,
                'weight'         => (float) $row->weight,
                'sort_order'     => (int) $row->sort_order,
                'config'         => $config,
                'options'        => isset( $map[ (int) $row->id ] ) ? $map[ (int) $row->id ] : array(),
            );
        }
        return $output;
    }

    /**
     * Count current questions.
     *
     * @param int $assessment_id Assessment ID.
     * @return int
     */
    public static function count_questions( $assessment_id ) {
        global $wpdb;
        return (int) $wpdb->get_var(
            $wpdb->prepare( 'SELECT COUNT(*) FROM ' . psy_table( 'questions' ) . ' WHERE assessment_id = %d', absint( $assessment_id ) )
        );
    }

    /**
     * Publish a new immutable version snapshot.
     *
     * @param int $assessment_id Assessment ID.
     * @return int|WP_Error New version row ID.
     */
    public static function publish_version( $assessment_id ) {
        global $wpdb;
        $assessment = self::get( $assessment_id );
        if ( ! $assessment ) {
            return new WP_Error( 'psy_missing_assessment', 'آزمون پیدا نشد.' );
        }
        $questions = self::get_questions( $assessment_id );
        if ( empty( $questions ) ) {
            return new WP_Error( 'psy_no_questions', 'آزمون بدون سؤال قابل انتشار نیست.' );
        }

        $settings = self::normalize_settings( $assessment->settings );
        if ( 'approved' === $settings['approval_status'] && '' === trim( (string) $settings['approved_by_name'] ) ) {
            return new WP_Error( 'psy_approval_name_required', 'برای وضعیت تأییدشده، نام تأییدکننده لازم است.' );
        }

        $snapshot = array(
            'assessment' => array(
                'id'                => (int) $assessment->id,
                'slug'              => $assessment->slug,
                'title'             => $assessment->title,
                'description'       => $assessment->description,
                'category_id'       => (int) $assessment->category_id,
                'estimated_minutes' => (int) $assessment->estimated_minutes,
                'is_demo'           => (int) $assessment->is_demo,
                'settings'          => $settings,
            ),
            'questions'  => $questions,
        );

        $now = psy_now_mysql();
        $wpdb->query( 'START TRANSACTION' );
        try {
            $max_version = (int) $wpdb->get_var(
                $wpdb->prepare( 'SELECT MAX(version) FROM ' . psy_table( 'assessment_versions' ) . ' WHERE assessment_id = %d', absint( $assessment_id ) )
            );
            $next = $max_version + 1;

            $wpdb->query(
                $wpdb->prepare(
                    'UPDATE ' . psy_table( 'assessment_versions' ) . " SET status = 'archived' WHERE assessment_id = %d AND status = 'published'",
                    absint( $assessment_id )
                )
            );

            $inserted = $wpdb->insert(
                psy_table( 'assessment_versions' ),
                array(
                    'assessment_id' => absint( $assessment_id ),
                    'version'       => $next,
                    'status'        => 'published',
                    'snapshot'      => wp_json_encode( $snapshot ),
                    'created_by'    => get_current_user_id(),
                    'created_at'    => $now,
                    'published_at'  => $now,
                ),
                array( '%d', '%d', '%s', '%s', '%d', '%s', '%s' )
            );
            if ( ! $inserted ) {
                throw new RuntimeException( 'version insert failed' );
            }
            $version_id = (int) $wpdb->insert_id;

            $wpdb->update(
                psy_table( 'assessments' ),
                array( 'version' => $next, 'status' => 'published', 'updated_at' => $now ),
                array( 'id' => absint( $assessment_id ) )
            );

            $wpdb->query( 'COMMIT' );
        } catch ( Exception $e ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'psy_publish_failed', 'انتشار نسخه جدید ممکن نشد.' );
        }

        PSY_Audit_Log::log( 'assessment_published', 'assessment', $assessment_id, array( 'version' => $next ) );
        return $version_id;
    }

    /**
     * List immutable versions for an assessment, newest first.
     *
     * @param int $assessment_id Assessment ID.
     * @return array<int, object>
     */
    public static function get_versions( $assessment_id ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT id, version, status, created_by, created_at, published_at FROM ' . psy_table( 'assessment_versions' ) . ' WHERE assessment_id = %d ORDER BY version DESC',
                absint( $assessment_id )
            )
        );
    }

    /**
     * Create a new draft assessment from an immutable historical version.
     *
     * The original assessment and its published snapshot remain untouched.
     *
     * @param int $version_id Version row ID.
     * @return int|WP_Error New assessment ID.
     */
    public static function duplicate_version( $version_id ) {
        $definition = self::get_version_definition( $version_id );
        if ( is_wp_error( $definition ) ) {
            return $definition;
        }

        $base_slug = $definition['slug'] . '-v' . (int) $definition['version'];
        $slug      = $base_slug;
        $i         = 2;
        while ( self::get_by_slug( $slug ) ) {
            $slug = $base_slug . '-' . $i;
            $i++;
        }

        $new_id = self::save( array(
            'slug'              => $slug,
            'title'             => $definition['title'] . ' — رونوشت نسخه ' . (int) $definition['version'],
            'description'       => $definition['description'],
            'category_id'       => $definition['category_id'],
            'status'            => 'draft',
            'is_demo'           => $definition['is_demo'],
            'estimated_minutes' => $definition['estimated_minutes'],
            'settings'          => $definition['settings'],
        ) );
        if ( is_wp_error( $new_id ) ) {
            return $new_id;
        }

        $result = self::replace_questions( $new_id, $definition['questions'] );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        PSY_Audit_Log::log( 'assessment_version_duplicated', 'assessment', $new_id, array(
            'source_assessment' => (int) $definition['id'],
            'source_version'    => (int) $definition['version'],
        ) );
        return (int) $new_id;
    }

    /**
     * Remove an assessment from the public catalogue.
     *
     * Existing sessions and reports still reference their immutable snapshots.
     *
     * @param int $assessment_id Assessment ID.
     * @return bool
     */
    public static function unpublish( $assessment_id ) {
        global $wpdb;
        $wpdb->update(
            psy_table( 'assessments' ),
            array( 'status' => 'draft', 'updated_at' => psy_now_mysql() ),
            array( 'id' => absint( $assessment_id ) )
        );
        $wpdb->update(
            psy_table( 'assessment_versions' ),
            array( 'status' => 'archived' ),
            array( 'assessment_id' => absint( $assessment_id ), 'status' => 'published' )
        );
        PSY_Audit_Log::log( 'assessment_unpublished', 'assessment', $assessment_id );
        return true;
    }

    /**
     * Load the latest published snapshot for an assessment.
     *
     * @param int $assessment_id Assessment ID.
     * @return array|WP_Error
     */
    public static function get_published_definition( $assessment_id ) {
        global $wpdb;
        $row = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT v.* FROM ' . psy_table( 'assessment_versions' ) . " v INNER JOIN " . psy_table( 'assessments' ) . " a ON a.id = v.assessment_id AND a.status = 'published' WHERE v.assessment_id = %d AND v.status = 'published' ORDER BY v.version DESC LIMIT 1",
                absint( $assessment_id )
            )
        );
        if ( ! $row ) {
            return new WP_Error( 'psy_not_published', 'این آزمون منتشر نشده است.' );
        }
        return self::decode_version_row( $row );
    }

    /**
     * Load a specific immutable version snapshot.
     *
     * @param int $version_id Version row ID.
     * @return array|WP_Error
     */
    public static function get_version_definition( $version_id ) {
        global $wpdb;
        $row = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM ' . psy_table( 'assessment_versions' ) . ' WHERE id = %d', absint( $version_id ) )
        );
        if ( ! $row ) {
            return new WP_Error( 'psy_missing_version', 'نسخه آزمون پیدا نشد.' );
        }
        return self::decode_version_row( $row );
    }

    /**
     * Publish one definition array directly (used by the demo seeder).
     *
     * @param array $assessment Assessment data.
     * @param array $questions  Questions.
     * @param array $settings   Settings.
     * @param bool  $published  Whether to publish immediately.
     * @return int|WP_Error Assessment ID.
     */
    public static function import_definition( $assessment, $questions, $settings, $published = true ) {
        $assessment['settings'] = $settings;
        $assessment['status']   = $published ? 'published' : 'draft';
        $id                     = self::save( $assessment );
        if ( is_wp_error( $id ) ) {
            return $id;
        }
        $result = self::replace_questions( $id, $questions );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        if ( $published ) {
            $version = self::publish_version( $id );
            if ( is_wp_error( $version ) ) {
                return $version;
            }
        }
        return $id;
    }

    /**
     * Duplicate an assessment as a draft.
     *
     * @param int $assessment_id Source ID.
     * @return int|WP_Error New ID.
     */
    public static function duplicate( $assessment_id ) {
        $source = self::get( $assessment_id );
        if ( ! $source ) {
            return new WP_Error( 'psy_missing_assessment', 'آزمون مبدأ پیدا نشد.' );
        }
        $base_slug = $source->slug . '-copy';
        $slug      = $base_slug;
        $i         = 2;
        while ( self::get_by_slug( $slug ) ) {
            $slug = $base_slug . '-' . $i;
            $i++;
        }
        $questions = self::get_questions( $assessment_id );
        $settings  = self::normalize_settings( $source->settings );
        $new_id    = self::save( array(
            'slug'              => $slug,
            'title'             => $source->title . ' (رونوشت)',
            'description'       => $source->description,
            'category_id'       => $source->category_id,
            'status'            => 'draft',
            'is_demo'           => $source->is_demo,
            'estimated_minutes' => $source->estimated_minutes,
            'settings'          => $settings,
        ) );
        if ( is_wp_error( $new_id ) ) {
            return $new_id;
        }
        $result = self::replace_questions( $new_id, $questions );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        PSY_Audit_Log::log( 'assessment_duplicated', 'assessment', $new_id, array( 'source' => $assessment_id ) );
        return $new_id;
    }

    /**
     * Delete an assessment only when it has no sessions.
     *
     * @param int $assessment_id Assessment ID.
     * @return true|WP_Error
     */
    public static function delete( $assessment_id ) {
        global $wpdb;
        $assessment_id = absint( $assessment_id );
        $sessions      = (int) $wpdb->get_var(
            $wpdb->prepare( 'SELECT COUNT(*) FROM ' . psy_table( 'sessions' ) . ' WHERE assessment_id = %d', $assessment_id )
        );
        if ( $sessions > 0 ) {
            return new WP_Error( 'psy_in_use', 'این آزمون دارای سابقه شرکت‌کننده است و برای حفظ سوابق قابل حذف نیست. آن را از انتشار خارج کنید.' );
        }
        $questions = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . psy_table( 'questions' ) . ' WHERE assessment_id = %d', $assessment_id ) );
        if ( $questions ) {
            $ids = implode( ',', array_map( 'absint', $questions ) );
            $wpdb->query( "DELETE FROM " . psy_table( 'options' ) . " WHERE question_id IN ({$ids})" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        }
        $wpdb->delete( psy_table( 'questions' ), array( 'assessment_id' => $assessment_id ), array( '%d' ) );
        $wpdb->delete( psy_table( 'assessment_versions' ), array( 'assessment_id' => $assessment_id ), array( '%d' ) );
        $wpdb->delete( psy_table( 'assessments' ), array( 'id' => $assessment_id ), array( '%d' ) );
        PSY_Audit_Log::log( 'assessment_deleted', 'assessment', $assessment_id );
        return true;
    }

    /**
     * Assessment categories.
     *
     * @return array<int, object>
     */
    public static function get_categories() {
        $terms = get_terms( array(
            'taxonomy'   => self::CATEGORY_TAXONOMY,
            'hide_empty' => false,
        ) );
        return is_wp_error( $terms ) ? array() : $terms;
    }

    /**
     * Number of published assessments in a category.
     *
     * @param int $term_id Category term ID.
     * @return int
     */
    public static function category_count( $term_id ) {
        global $wpdb;
        return (int) $wpdb->get_var(
            $wpdb->prepare( 'SELECT COUNT(*) FROM ' . psy_table( 'assessments' ) . " WHERE category_id = %d AND status = 'published'", absint( $term_id ) )
        );
    }

    /**
     * Decode and normalize a version row.
     *
     * @param object $row Version row.
     * @return array|WP_Error
     */
    private static function decode_version_row( $row ) {
        $snapshot = json_decode( (string) $row->snapshot, true );
        if ( ! is_array( $snapshot ) || empty( $snapshot['assessment'] ) || empty( $snapshot['questions'] ) ) {
            return new WP_Error( 'psy_corrupt_version', 'ساختار نسخه آزمون معتبر نیست.' );
        }
        $assessment = $snapshot['assessment'];
        $settings   = self::normalize_settings( $assessment['settings'] ?? array() );

        // Snapshots are decoded as arrays; normalize option rows back to objects so
        // every consumer (session UI, answer validation, export, admin) can use the
        // same ->id / ->label / ->score accessors as working-copy options.
        $questions = array();
        foreach ( array_values( (array) $snapshot['questions'] ) as $question ) {
            $normalized_options = array();
            foreach ( (array) ( $question['options'] ?? array() ) as $option ) {
                $option = is_object( $option ) ? $option : (object) $option;
                if ( isset( $option->id ) ) {
                    $option->id = (int) $option->id;
                }
                $normalized_options[] = $option;
            }
            $question['options'] = $normalized_options;
            $questions[]         = $question;
        }

        return array(
            'id'                => (int) $assessment['id'],
            'assessment_id'     => (int) $assessment['id'],
            'version_id'        => (int) $row->id,
            'version'           => (int) $row->version,
            'slug'              => (string) $assessment['slug'],
            'title'             => (string) $assessment['title'],
            'description'       => (string) $assessment['description'],
            'category_id'       => (int) $assessment['category_id'],
            'estimated_minutes' => (int) $assessment['estimated_minutes'],
            'is_demo'           => (int) $assessment['is_demo'],
            'settings'          => $settings,
            'approval_status'   => $settings['approval_status'],
            'questions'         => $questions,
            'published_at'      => (string) $row->published_at,
        );
    }
}
