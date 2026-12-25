<?php
/**
 * Deterministic weighted scoring engine.
 *
 * This engine performs arithmetic only. Interpretations, bands, exercises and
 * recommendations are authored by the site's qualified content team in the
 * assessment settings and are never invented here.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Scoring_Engine {

    /**
     * Score a completed or partially completed response set.
     *
     * Optional unanswered scored questions are excluded from both the numerator
     * and the maximum/minimum possible score, so skipping an optional question
     * never lowers a participant's score.
     *
     * @param array $definition Published definition.
     * @param array $responses  Map question_id => response object/array.
     * @return array
     */
    public static function score( $definition, $responses ) {
        $settings  = isset( $definition['settings'] ) && is_array( $definition['settings'] ) ? $definition['settings'] : array();
        $questions = isset( $definition['questions'] ) && is_array( $definition['questions'] ) ? $definition['questions'] : array();

        $total_score = 0.0;
        $total_min   = 0.0;
        $total_max   = 0.0;
        $answered    = 0;

        $dims = array();
        if ( ! empty( $settings['dimensions'] ) && is_array( $settings['dimensions'] ) ) {
            foreach ( $settings['dimensions'] as $key => $config ) {
                $dims[ $key ] = array(
                    'key'      => (string) $key,
                    'label'    => is_array( $config ) && ! empty( $config['label'] ) ? (string) $config['label'] : (string) $key,
                    'score'    => 0.0,
                    'min'      => 0.0,
                    'max'      => 0.0,
                    'answered' => 0,
                );
            }
        }

        foreach ( $questions as $question ) {
            $type = $question['type'] ?? '';
            if ( ! in_array( $type, array( 'single_choice', 'likert' ), true ) ) {
                continue;
            }

            $question_id = (int) ( $question['id'] ?? 0 );
            $option_id   = 0;
            if ( isset( $responses[ $question_id ] ) ) {
                $response  = $responses[ $question_id ];
                $option_id = is_object( $response ) ? (int) $response->option_id : (int) ( $response['option_id'] ?? 0 );
            }
            if ( ! $option_id ) {
                continue;
            }

            $option = null;
            $scores = array();
            foreach ( (array) ( $question['options'] ?? array() ) as $candidate ) {
                $candidate_id = is_object( $candidate ) ? (int) $candidate->id : (int) ( $candidate['id'] ?? 0 );
                $candidate_score = is_object( $candidate ) ? (float) $candidate->score : (float) ( $candidate['score'] ?? 0 );
                $scores[] = $candidate_score;
                if ( $candidate_id === $option_id ) {
                    $option = $candidate;
                }
            }
            if ( ! $option || empty( $scores ) ) {
                continue;
            }

            $raw        = is_object( $option ) ? (float) $option->score : (float) ( $option['score'] ?? 0 );
            $min_option = min( $scores );
            $max_option = max( $scores );
            $reverse    = ! empty( $question['reverse_scored'] );
            if ( $reverse ) {
                $raw = ( $max_option + $min_option ) - $raw;
            }

            $weight = isset( $question['weight'] ) ? max( 0.0, (float) $question['weight'] ) : 1.0;
            if ( 0.0 === $weight ) {
                $weight = 1.0;
            }

            $weighted      = $raw * $weight;
            $weighted_min  = $min_option * $weight;
            $weighted_max  = $max_option * $weight;

            $dimension = sanitize_key( $question['dimension'] ?? 'general' ) ?: 'general';
            if ( ! isset( $dims[ $dimension ] ) ) {
                $dims[ $dimension ] = array(
                    'key'      => $dimension,
                    'label'    => self::dimension_label( $settings, $dimension ),
                    'score'    => 0.0,
                    'min'      => 0.0,
                    'max'      => 0.0,
                    'answered' => 0,
                );
            }

            $dims[ $dimension ]['score']    += $weighted;
            $dims[ $dimension ]['min']      += $weighted_min;
            $dims[ $dimension ]['max']      += $weighted_max;
            $dims[ $dimension ]['answered'] += 1;

            $total_score += $weighted;
            $total_min   += $weighted_min;
            $total_max   += $weighted_max;
            $answered++;
        }

        $dimension_output = array();
        foreach ( $dims as $key => $dim ) {
            $range   = $dim['max'] - $dim['min'];
            $percent = $range > 0 ? ( ( $dim['score'] - $dim['min'] ) / $range ) * 100 : 0.0;
            $percent = max( 0.0, min( 100.0, $percent ) );

            $band = self::match_dimension_band( $settings, $key, $percent );
            $dimension_output[ $key ] = array(
                'key'          => $key,
                'label'        => $dim['label'],
                'score'        => round( $dim['score'], 3 ),
                'min'          => round( $dim['min'], 3 ),
                'max'          => round( $dim['max'], 3 ),
                'percent'      => round( $percent, 2 ),
                'answered'     => (int) $dim['answered'],
                'has_range'    => $range > 0,
                'band_key'     => $band ? (string) $band['key'] : '',
                'band_label'   => $band ? (string) $band['label'] : '',
                'band_text'    => $band && ! empty( $band['text'] ) ? (string) $band['text'] : '',
            );
        }

        $total_range = $total_max - $total_min;
        $normalized  = $total_range > 0 ? ( ( $total_score - $total_min ) / $total_range ) * 100 : 0.0;
        $normalized  = round( max( 0.0, min( 100.0, $normalized ) ), 2 );

        $basis = $settings['scoring']['band_basis'] ?? 'percent';
        $basis_value = ( 'total' === $basis ) ? $total_score : $normalized;
        $band = self::match_band( $settings, $basis_value );

        $result = array(
            'total_score'      => round( $total_score, 3 ),
            'min_score'        => round( $total_min, 3 ),
            'max_score'        => round( $total_max, 3 ),
            'normalized_score' => $normalized,
            'band_key'         => $band ? (string) ( $band['key'] ?? '' ) : '',
            'band'             => $band,
            'dimensions'       => $dimension_output,
            'answered'         => $answered,
            'total_questions'  => count( $questions ),
            'band_basis'       => $basis,
        );

        /**
         * Allow an approved custom scoring extension to adjust arithmetic output.
         *
         * The report engine still uses authored configuration for interpretations.
         *
         * @param array $result     Calculated result.
         * @param array $definition Definition.
         * @param array $responses  Response map.
         */
        return apply_filters( 'psy_score_result', $result, $definition, $responses );
    }

    /**
     * Find the first overall band containing the value.
     *
     * @param array $settings Settings.
     * @param float $value    Basis value.
     * @return array|null
     */
    private static function match_band( $settings, $value ) {
        $bands = isset( $settings['bands'] ) && is_array( $settings['bands'] ) ? $settings['bands'] : array();
        foreach ( $bands as $band ) {
            $min = isset( $band['min'] ) ? (float) $band['min'] : null;
            $max = isset( $band['max'] ) ? (float) $band['max'] : null;
            if ( null === $min || null === $max ) {
                continue;
            }
            if ( $value >= $min - 0.0001 && $value <= $max + 0.0001 ) {
                return $band;
            }
        }
        return null;
    }

    /**
     * Find the configured dimension band containing a percentage.
     *
     * @param array  $settings Settings.
     * @param string $dim_key  Dimension key.
     * @param float  $percent  Dimension percentage.
     * @return array|null
     */
    private static function match_dimension_band( $settings, $dim_key, $percent ) {
        $bands = $settings['dimension_bands'][ $dim_key ] ?? array();
        if ( ! is_array( $bands ) ) {
            return null;
        }
        foreach ( $bands as $band ) {
            $min = isset( $band['min'] ) ? (float) $band['min'] : null;
            $max = isset( $band['max'] ) ? (float) $band['max'] : null;
            if ( null === $min || null === $max ) {
                continue;
            }
            if ( $percent >= $min - 0.0001 && $percent <= $max + 0.0001 ) {
                return $band;
            }
        }
        return null;
    }

    /**
     * Resolve a dimension label from settings.
     *
     * @param array  $settings Settings.
     * @param string $key      Dimension key.
     * @return string
     */
    private static function dimension_label( $settings, $key ) {
        $dim = $settings['dimensions'][ $key ] ?? null;
        if ( is_array( $dim ) && ! empty( $dim['label'] ) ) {
            return (string) $dim['label'];
        }
        if ( is_string( $dim ) && '' !== $dim ) {
            return $dim;
        }
        return $key;
    }
}
