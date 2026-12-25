<?php
/**
 * Rule-based report builder.
 *
 * Report text comes exclusively from assessment settings authored in the
 * administration or global report settings. The engine never generates a
 * diagnosis, personality inference or compatibility prediction.
 *
 * @package PsychologyReports
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Report_Engine {

    const SETTINGS_OPTION = 'psy_report_settings';

    /**
     * Default global report settings.
     *
     * @return array
     */
    public static function default_settings() {
        return array(
            'report_intro'     => 'این گزارش پاسخ‌های شما را به‌صورت ساختارمند مرور می‌کند تا گفت‌وگوی درونی و مسیر رشد شما روشن‌تر شود.',
            'disclaimer'       => 'این گزارش یک ابزار آموزشی برای خودشناسی است و جایگزین مشاوره، تشخیص یا درمان تخصصی نیست. اگر پاسخ‌ها یا احساسات شما نشان‌دهنده ناراحتی پایدار است، از یک متخصص واجد صلاحیت کمک بگیرید.',
            'crisis_notice'    => '',
            'footer_note'      => '',
            'show_print_button'=> 1,
            'recommendation_title' => 'پیشنهادهای ادامه مسیر',
        );
    }

    /**
     * Global report settings merged with defaults.
     *
     * @return array
     */
    public static function settings() {
        $stored = get_option( self::SETTINGS_OPTION, array() );
        $stored = is_array( $stored ) ? $stored : array();
        $merged = wp_parse_args( $stored, self::default_settings() );
        $merged['show_print_button'] = ! empty( $merged['show_print_button'] );
        return $merged;
    }

    /**
     * Build and persist a report if it is not already stored.
     *
     * @param int  $result_id Result ID.
     * @param bool $force     Rebuild even when stored report exists.
     * @return array|WP_Error
     */
    public static function get( $result_id, $force = false ) {
        $result = PSY_Sessions_Repository::get_result( $result_id );
        if ( ! $result ) {
            return new WP_Error( 'psy_missing_result', 'نتیجه آزمون پیدا نشد.' );
        }

        if ( ! $force && ! empty( $result->report_data ) ) {
            $decoded = json_decode( (string) $result->report_data, true );
            if ( is_array( $decoded ) && ! empty( $decoded['version'] ) ) {
                return $decoded;
            }
        }

        return self::build( $result_id );
    }

    /**
     * Build report data from the frozen result and its immutable version.
     *
     * @param int $result_id Result ID.
     * @return array|WP_Error
     */
    public static function build( $result_id ) {
        $result = PSY_Sessions_Repository::get_result( $result_id );
        if ( ! $result ) {
            return new WP_Error( 'psy_missing_result', 'نتیجه آزمون پیدا نشد.' );
        }
        $definition = PSY_Assessments_Repository::get_version_definition( (int) $result->version_id );
        if ( is_wp_error( $definition ) ) {
            return $definition;
        }

        $settings = $definition['settings'];
        $bands    = isset( $settings['bands'] ) && is_array( $settings['bands'] ) ? array_values( $settings['bands'] ) : array();
        $band     = array();
        foreach ( $bands as $candidate ) {
            if ( isset( $candidate['key'] ) && (string) $candidate['key'] === (string) $result->band_key ) {
                $band = $candidate;
                break;
            }
        }
        if ( empty( $band ) ) {
            $band = array(
                'key'           => (string) $result->band_key,
                'label'         => '',
                'summary'       => '',
                'interpretation'=> '',
                'strengths'     => array(),
                'growth'        => array(),
                'relationship'  => array(),
                'patterns'      => array(),
                'exercises'     => array(),
                'recommendations'=> array(),
                'product_ids'   => array(),
                'color'         => 'sage',
            );
        }

        $dimensions_raw = json_decode( (string) $result->dimension_scores, true );
        $dimensions_raw = is_array( $dimensions_raw ) ? $dimensions_raw : array();
        $dimensions     = array();
        foreach ( $dimensions_raw as $dimension ) {
            $dimensions[] = array(
                'key'        => sanitize_key( $dimension['key'] ?? '' ),
                'label'      => sanitize_text_field( $dimension['label'] ?? '' ),
                'percent'    => isset( $dimension['percent'] ) ? round( (float) $dimension['percent'], 1 ) : 0.0,
                'score'      => isset( $dimension['score'] ) ? round( (float) $dimension['score'], 2 ) : 0.0,
                'max'        => isset( $dimension['max'] ) ? round( (float) $dimension['max'], 2 ) : 0.0,
                'answered'   => (int) ( $dimension['answered'] ?? 0 ),
                'has_range'  => ! empty( $dimension['has_range'] ),
                'band_key'   => (string) ( $dimension['band_key'] ?? '' ),
                'band_label' => (string) ( $dimension['band_label'] ?? '' ),
                'band_text'  => (string) ( $dimension['band_text'] ?? '' ),
            );
        }

        $report_settings = self::settings();
        $assessment      = $definition;
        $is_demo         = ! empty( $assessment['is_demo'] );
        $approved        = ! $is_demo && 'approved' === ( $assessment['approval_status'] ?? 'unapproved' ) && '' !== trim( (string) ( $assessment['settings']['approved_by_name'] ?? '' ) );

        $global_intro = trim( (string) ( $settings['report']['intro'] ?? '' ) );
        if ( '' === $global_intro ) {
            $global_intro = (string) $report_settings['report_intro'];
        }

        $disclaimer = trim( (string) ( $settings['report']['disclaimer'] ?? '' ) );
        if ( '' === $disclaimer ) {
            $disclaimer = (string) $report_settings['disclaimer'];
        }

        $package_ids = array();
        foreach ( array( 'product_ids' ) as $key ) {
            if ( ! empty( $band[ $key ] ) && is_array( $band[ $key ] ) ) {
                $package_ids = array_merge( $package_ids, array_map( 'absint', $band[ $key ] ) );
            }
        }
        if ( ! empty( $settings['report']['package_ids'] ) && is_array( $settings['report']['package_ids'] ) ) {
            $package_ids = array_merge( $package_ids, array_map( 'absint', $settings['report']['package_ids'] ) );
        }
        $package_ids = array_values( array_unique( array_filter( $package_ids ) ) );

        $report = array(
            'version'      => 1,
            'generated_at' => (string) $result->created_at,
            'result_id'    => (int) $result->id,
            'user'         => array(
                'name' => psy_user_display_name( (int) $result->user_id ),
            ),
            'assessment'   => array(
                'id'                  => (int) $assessment['id'],
                'title'               => (string) $assessment['title'],
                'description'         => (string) $assessment['description'],
                'estimated_minutes'   => (int) $assessment['estimated_minutes'],
                'is_demo'             => $is_demo,
                'approval_status'     => $approved ? 'approved' : 'unapproved',
                'approved_by_name'    => $approved ? (string) $assessment['settings']['approved_by_name'] : '',
                'version'             => (int) $result->version_id,
            ),
            'score'        => array(
                'total'      => (float) $result->total_score,
                'min'        => (float) $result->min_score,
                'max'        => (float) $result->max_score,
                'normalized' => (float) $result->normalized_score,
                'basis'      => (string) ( $settings['scoring']['band_basis'] ?? 'percent' ),
            ),
            'band'         => array(
                'key'            => (string) ( $band['key'] ?? '' ),
                'label'          => (string) ( $band['label'] ?? '' ),
                'summary'        => (string) ( $band['summary'] ?? '' ),
                'interpretation' => (string) ( $band['interpretation'] ?? '' ),
                'color'          => in_array( $band['color'] ?? 'sage', array( 'sage', 'clay', 'gold', 'ink' ), true ) ? $band['color'] : 'sage',
                'range_min'      => isset( $band['min'] ) ? (float) $band['min'] : null,
                'range_max'      => isset( $band['max'] ) ? (float) $band['max'] : null,
            ),
            'intro'        => $global_intro,
            'dimensions'   => $dimensions,
            'sections'     => array(
                'strengths'       => self::string_list( $band['strengths'] ?? array() ),
                'growth'          => self::string_list( $band['growth'] ?? array() ),
                'relationship'    => self::string_list( $band['relationship'] ?? array() ),
                'patterns'        => self::string_list( $band['patterns'] ?? array() ),
                'exercises'       => self::pair_list( $band['exercises'] ?? array() ),
                'recommendations' => self::string_list( $band['recommendations'] ?? array() ),
            ),
            'packages'     => self::resolve_packages( $package_ids ),
            'disclaimer'   => $disclaimer,
            'crisis_notice'=> trim( (string) ( $settings['report']['crisis_notice'] ?? '' ) ) ?: (string) $report_settings['crisis_notice'],
            'footer_note'  => trim( (string) ( $settings['report']['footer_note'] ?? '' ) ) ?: (string) $report_settings['footer_note'],
            'show_print'   => (bool) $report_settings['show_print_button'],
        );

        // Copy dimension-authored interpretive text into the visible dimensions.
        foreach ( $report['dimensions'] as &$dimension ) {
            if ( ! empty( $dimension['band_text'] ) ) {
                continue;
            }
            $key = $dimension['key'];
            if ( ! empty( $settings['dimension_bands'][ $key ] ) && is_array( $settings['dimension_bands'][ $key ] ) && '' !== $dimension['band_key'] ) {
                foreach ( $settings['dimension_bands'][ $key ] as $candidate ) {
                    if ( (string) ( $candidate['key'] ?? '' ) === $dimension['band_key'] ) {
                        $dimension['band_text'] = (string) ( $candidate['text'] ?? '' );
                        $dimension['band_label'] = (string) ( $candidate['label'] ?? $dimension['band_label'] );
                        break;
                    }
                }
            }
        }
        unset( $dimension );

        /**
         * Filter final report data before it is frozen with the result.
         *
         * @param array $report   Report data.
         * @param object $result  Result row.
         * @param array $settings Assessment settings.
         */
        $report = apply_filters( 'psy_report_data', $report, $result, $settings );

        PSY_Sessions_Repository::update_report_data( (int) $result->id, $report );

        return $report;
    }

    /**
     * Resolve package IDs into public WooCommerce product previews.
     *
     * @param int[] $ids Product IDs.
     * @return array<int, array>
     */
    public static function resolve_packages( $ids ) {
        $packages = array();
        if ( empty( $ids ) || ! function_exists( 'wc_get_product' ) ) {
            return $packages;
        }
        foreach ( $ids as $id ) {
            $product = wc_get_product( $id );
            if ( ! $product || 'publish' !== $product->get_status() ) {
                continue;
            }
            $image_id = $product->get_image_id();
            $packages[] = array(
                'id'        => (int) $id,
                'title'     => $product->get_name(),
                'url'       => get_permalink( $id ),
                'price'     => $product->get_price_html(),
                'image'     => $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '',
                'excerpt'   => wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 22, '…' ),
            );
        }
        return $packages;
    }

    /**
     * Normalize a list of strings.
     *
     * @param mixed $items Raw items.
     * @return string[]
     */
    private static function string_list( $items ) {
        if ( is_string( $items ) ) {
            $items = psy_parse_lines( $items );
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
     * Normalize exercise/step pairs.
     *
     * @param mixed $items Raw items.
     * @return array<int, array{title:string,description:string}>
     */
    private static function pair_list( $items ) {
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
            } elseif ( is_string( $item ) && '' !== trim( $item ) ) {
                $parts = array_map( 'trim', explode( '|', $item, 2 ) );
                $out[] = array( 'title' => $parts[0], 'description' => $parts[1] ?? '' );
            }
        }
        return $out;
    }

    /**
     * Return a report only when the user owns the result.
     *
     * @param int $result_id Result ID.
     * @param int $user_id   User ID.
     * @return array|WP_Error
     */
    public static function get_for_user( $result_id, $user_id ) {
        $owned = PSY_Sessions_Repository::get_owned_result( $result_id, $user_id );
        if ( ! $owned ) {
            return new WP_Error( 'psy_forbidden', 'دسترسی به این گزارش مجاز نیست.' );
        }
        return self::get( $result_id );
    }
}
