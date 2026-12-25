<?php
/**
 * Combined couples report builder.
 *
 * The engine compares two independently scored results dimension by dimension.
 * It does not compute a compatibility percentage, diagnose the relationship,
 * or predict its future. Every explanatory sentence comes from authored config.
 *
 * @package PsychologyCouples
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Couples_Report_Engine {

    /**
     * Build a combined report from two completed results of the same version.
     *
     * @param object $couple     Couple row.
     * @param object $result_a   Creator result row.
     * @param object $result_b   Partner result row.
     * @param array  $definition Immutable assessment definition.
     * @return array|WP_Error
     */
    public static function build( $couple, $result_a, $result_b, $definition ) {
        $settings = $definition['settings'] ?? array();
        $cfg      = $settings['couples'] ?? array();
        if ( empty( $cfg['enabled'] ) ) {
            return new WP_Error( 'psy_couples_disabled', 'این آزمون برای گزارش مشترک پیکربندی نشده است.' );
        }

        $global   = PSY_Couples_Repository::settings();
        $a_dims   = self::dimension_map( $result_a );
        $b_dims   = self::dimension_map( $result_b );
        $order    = array();

        foreach ( (array) ( $settings['dimensions'] ?? array() ) as $key => $unused ) {
            $order[] = sanitize_key( (string) $key );
        }
        foreach ( (array) ( $cfg['dimension_texts'] ?? array() ) as $key => $unused ) {
            $order[] = sanitize_key( (string) $key );
        }
        foreach ( array_keys( $a_dims ) as $key ) {
            $order[] = sanitize_key( (string) $key );
        }
        foreach ( array_keys( $b_dims ) as $key ) {
            $order[] = sanitize_key( (string) $key );
        }
        $order = array_values( array_unique( array_filter( $order ) ) );

        $threshold  = max( 0, min( 100, (int) ( $cfg['shared_threshold'] ?? 10 ) ) );
        $dimensions = array();
        $shared_dim_texts = array();
        $diff_dim_texts   = array();

        foreach ( $order as $key ) {
            if ( ! isset( $a_dims[ $key ], $b_dims[ $key ] ) ) {
                continue;
            }
            $a = $a_dims[ $key ];
            $b = $b_dims[ $key ];
            if ( empty( $a['answered'] ) || empty( $b['answered'] ) ) {
                continue;
            }
            $dim_cfg = $cfg['dimension_texts'][ $key ] ?? array();
            $dim_cfg = is_array( $dim_cfg ) ? $dim_cfg : array();

            $a_percent = max( 0.0, min( 100.0, (float) ( $a['percent'] ?? 0 ) ) );
            $b_percent = max( 0.0, min( 100.0, (float) ( $b['percent'] ?? 0 ) ) );
            $diff      = abs( $a_percent - $b_percent );
            $is_shared = $diff <= $threshold;
            $higher    = $is_shared ? 'similar' : ( $a_percent > $b_percent ? 'a' : 'b' );

            $text = '';
            if ( $is_shared ) {
                $text = (string) ( $dim_cfg['shared'] ?? '' );
                if ( '' !== $text ) {
                    $shared_dim_texts[] = $text;
                }
            } else {
                if ( 'a' === $higher ) {
                    $text = (string) ( $dim_cfg['a_higher'] ?? '' );
                } else {
                    $text = (string) ( $dim_cfg['b_higher'] ?? '' );
                }
                if ( '' === $text ) {
                    $text = (string) ( $dim_cfg['different'] ?? '' );
                }
                if ( '' !== $text ) {
                    $diff_dim_texts[] = $text;
                }
            }

            $dimensions[] = array(
                'key'           => $key,
                'label'         => (string) ( $dim_cfg['label'] ?? $a['label'] ?? $b['label'] ?? $key ),
                'a_percent'     => round( $a_percent, 1 ),
                'b_percent'     => round( $b_percent, 1 ),
                'difference'    => round( $diff, 1 ),
                'status'        => $is_shared ? 'shared' : 'different',
                'higher'        => $higher,
                'a_band_label'  => (string) ( $a['band_label'] ?? '' ),
                'b_band_label'  => (string) ( $b['band_label'] ?? '' ),
                'a_has_range'   => ! empty( $a['has_range'] ),
                'b_has_range'   => ! empty( $b['has_range'] ),
                'text'          => $text,
            );
        }

        $authored = isset( $cfg['sections'] ) && is_array( $cfg['sections'] ) ? $cfg['sections'] : array();
        $sections = array(
            'shared'      => array_merge( self::string_list( $authored['shared'] ?? array() ), $shared_dim_texts ),
            'differences' => array_merge( self::string_list( $authored['differences'] ?? array() ), $diff_dim_texts ),
            'needs'       => self::string_list( $authored['needs'] ?? array() ),
            'strengths'   => self::string_list( $authored['strengths'] ?? array() ),
            'conflict'    => self::string_list( $authored['conflict'] ?? array() ),
            'patterns'    => self::string_list( $authored['patterns'] ?? array() ),
        );
        foreach ( $sections as $key => $items ) {
            $sections[ $key ] = array_values( array_unique( array_filter( $items ) ) );
        }

        $package_ids = array_merge(
            isset( $cfg['package_ids'] ) && is_array( $cfg['package_ids'] ) ? array_map( 'absint', $cfg['package_ids'] ) : array(),
            $global['default_package_ids']
        );
        $package_ids = array_values( array_unique( array_filter( $package_ids ) ) );
        $packages    = class_exists( 'PSY_Report_Engine' ) ? PSY_Report_Engine::resolve_packages( $package_ids ) : array();

        $intro = trim( (string) ( $cfg['intro'] ?? '' ) );
        if ( '' === $intro ) {
            $intro = (string) $global['report_intro'];
        }
        $disclaimer = trim( (string) $global['disclaimer'] );
        if ( ! empty( $cfg['disclaimer_extra'] ) ) {
            $disclaimer .= "\n" . trim( (string) $cfg['disclaimer_extra'] );
        }

        $is_demo  = ! empty( $definition['is_demo'] );
        $approved = ! $is_demo && 'approved' === ( $definition['approval_status'] ?? 'unapproved' );

        $report = array(
            'version'      => 1,
            'generated_at' => psy_now_mysql(),
            'couple_id'    => (int) $couple->id,
            'assessment'   => array(
                'id'               => (int) ( $definition['id'] ?? $couple->assessment_id ),
                'title'            => (string) ( $definition['title'] ?? '' ),
                'version'          => (int) ( $definition['version'] ?? 0 ),
                'is_demo'          => $is_demo,
                'approval_status'  => $approved ? 'approved' : 'unapproved',
                'approved_by_name' => $approved ? (string) ( $settings['approved_by_name'] ?? '' ) : '',
            ),
            'participants' => array(
                'a' => array( 'user_id' => (int) $couple->user_a, 'label' => 'طرف اول' ),
                'b' => array( 'user_id' => (int) $couple->user_b, 'label' => 'طرف دوم' ),
            ),
            'title'        => trim( (string) ( $cfg['title'] ?? '' ) ) ?: 'گزارش مشترک زوجین',
            'intro'        => $intro,
            'threshold'    => $threshold,
            'dimensions'   => $dimensions,
            'sections'     => $sections,
            'exercises'    => self::exercise_list( $cfg['exercises'] ?? array() ),
            'recommendations' => self::string_list( $cfg['recommendations'] ?? array() ),
            'packages'     => $packages,
            'disclaimer'   => $disclaimer,
            'footer_note'  => (string) $global['footer_note'],
        );

        /**
         * Filter combined report data before storage.
         *
         * @param array  $report     Report.
         * @param object $couple     Couple row.
         * @param array  $definition Assessment definition.
         */
        $report = apply_filters( 'psy_couples_report_data', $report, $couple, $definition );
        return $report;
    }

    /**
     * Load a stored couples report.
     *
     * @param int $couple_id Couple ID.
     * @return array|WP_Error
     */
    public static function get_for_couple( $couple_id ) {
        $row = PSY_Couples_Repository::get_report_by_couple( $couple_id );
        if ( ! $row ) {
            return new WP_Error( 'psy_couples_report_missing', 'گزارش مشترک هنوز آماده نشده است.' );
        }
        $data = json_decode( (string) $row->report_data, true );
        return is_array( $data ) ? $data : new WP_Error( 'psy_couples_report_corrupt', 'داده گزارش مشترک معتبر نیست.' );
    }

    /**
     * Map dimension results by key.
     *
     * @param object $result Result row.
     * @return array<string, array>
     */
    private static function dimension_map( $result ) {
        $decoded = json_decode( (string) $result->dimension_scores, true );
        $map     = array();
        foreach ( (array) $decoded as $dimension ) {
            if ( is_array( $dimension ) && ! empty( $dimension['key'] ) ) {
                $map[ sanitize_key( (string) $dimension['key'] ) ] = $dimension;
            }
        }
        return $map;
    }

    /**
     * Normalize a string/array config field.
     *
     * @param mixed $items Raw.
     * @return string[]
     */
    private static function string_list( $items ) {
        if ( is_string( $items ) ) {
            return psy_parse_lines( $items );
        }
        if ( ! is_array( $items ) ) {
            return array();
        }
        $out = array();
        foreach ( $items as $item ) {
            $item = trim( sanitize_text_field( (string) $item ) );
            if ( '' !== $item ) {
                $out[] = $item;
            }
        }
        return $out;
    }

    /**
     * Normalize exercise pairs.
     *
     * @param mixed $items Raw.
     * @return array<int, array{title:string,description:string}>
     */
    private static function exercise_list( $items ) {
        if ( is_string( $items ) ) {
            return psy_parse_pairs( $items );
        }
        if ( ! is_array( $items ) ) {
            return array();
        }
        $out = array();
        foreach ( $items as $item ) {
            if ( is_array( $item ) ) {
                $title = trim( sanitize_text_field( (string) ( $item['title'] ?? '' ) ) );
                $desc  = trim( sanitize_text_field( (string) ( $item['description'] ?? '' ) ) );
                if ( '' !== $title || '' !== $desc ) {
                    $out[] = array( 'title' => $title, 'description' => $desc );
                }
            }
        }
        return $out;
    }
}
