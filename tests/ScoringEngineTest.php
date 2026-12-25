<?php
/**
 * Scoring engine tests.
 *
 * @package PsychologyPlatform\Tests
 */

class PSY_Scoring_Engine_Test extends WP_UnitTestCase {

    /**
     * Options scored 1..5.
     *
     * @return array
     */
    private function likert_options() {
        return array(
            array( 'id' => 11, 'label' => 'خیلی کم', 'score' => 1 ),
            array( 'id' => 12, 'label' => 'کم', 'score' => 2 ),
            array( 'id' => 13, 'label' => 'متوسط', 'score' => 3 ),
            array( 'id' => 14, 'label' => 'زیاد', 'score' => 4 ),
            array( 'id' => 15, 'label' => 'خیلی زیاد', 'score' => 5 ),
        );
    }

    /**
     * Test reverse scoring, weighting, dimensions and threshold matching.
     */
    public function test_reverse_scoring_weighting_and_band_matching() {
        $definition = array(
            'settings' => array(
                'scoring'         => array( 'band_basis' => 'percent' ),
                'dimensions'      => array( 'focus' => array( 'label' => 'تمرکز' ) ),
                'dimension_bands' => array(
                    'focus' => array(
                        array( 'key' => 'low', 'label' => 'کم', 'min' => 0, 'max' => 49.99, 'text' => 'low-text' ),
                        array( 'key' => 'high', 'label' => 'بالا', 'min' => 50, 'max' => 100, 'text' => 'high-text' ),
                    ),
                ),
                'bands'           => array(
                    array( 'key' => 'low', 'label' => 'پایین', 'min' => 0, 'max' => 49.99 ),
                    array( 'key' => 'high', 'label' => 'بالا', 'min' => 50, 'max' => 100 ),
                ),
            ),
            'questions' => array(
                array( 'id' => 1, 'type' => 'likert', 'reverse_scored' => 0, 'weight' => 2, 'dimension' => 'focus', 'options' => array_map( static function ( $o ) { return (object) $o; }, $this->likert_options() ) ),
                array( 'id' => 2, 'type' => 'likert', 'reverse_scored' => 1, 'weight' => 1, 'dimension' => 'focus', 'options' => array_map( static function ( $o ) { return (object) $o; }, $this->likert_options() ) ),
                array( 'id' => 3, 'type' => 'likert', 'reverse_scored' => 0, 'weight' => 1, 'dimension' => 'other', 'options' => array_map( static function ( $o ) { return (object) $o; }, $this->likert_options() ) ),
            ),
        );

        $responses = array(
            1 => array( 'option_id' => 14 ), // 4 * 2 = 8
            2 => array( 'option_id' => 12 ), // reversed: (5 + 1) - 2 = 4
            3 => array( 'option_id' => 15 ), // 5
        );

        $result = PSY_Scoring_Engine::score( $definition, $responses );

        $this->assertSame( 17.0, $result['total_score'] );
        $this->assertSame( 4.0, $result['min_score'] );
        $this->assertSame( 20.0, $result['max_score'] );
        $this->assertSame( 81.25, $result['normalized_score'] );
        $this->assertSame( 'high', $result['band_key'] );

        // Focus: score 12, min 3, max 15 => 75%.
        $this->assertSame( 75.0, $result['dimensions']['focus']['percent'] );
        $this->assertSame( 'high', $result['dimensions']['focus']['band_key'] );
        $this->assertSame( 'high-text', $result['dimensions']['focus']['band_text'] );
        $this->assertSame( 'تمرکز', $result['dimensions']['focus']['label'] );
    }

    /**
     * Optional unanswered scored questions are excluded from min/max.
     */
    public function test_unanswered_optional_question_is_excluded_from_range() {
        $options    = array( (object) array( 'id' => 1, 'score' => 1 ), (object) array( 'id' => 2, 'score' => 5 ) );
        $definition = array(
            'settings'  => array( 'scoring' => array( 'band_basis' => 'percent' ), 'bands' => array() ),
            'questions' => array(
                array( 'id' => 10, 'type' => 'single_choice', 'reverse_scored' => 0, 'weight' => 1, 'dimension' => 'a', 'options' => $options ),
                array( 'id' => 11, 'type' => 'single_choice', 'reverse_scored' => 0, 'weight' => 1, 'dimension' => 'a', 'options' => $options ),
            ),
        );

        $result = PSY_Scoring_Engine::score( $definition, array( 11 => array( 'option_id' => 2 ) ) );

        $this->assertSame( 1, $result['answered'] );
        $this->assertSame( 5.0, $result['max_score'] );
        $this->assertSame( 100.0, $result['normalized_score'] );
        $this->assertSame( '', $result['band_key'] );
        $this->assertNull( $result['band'] );
    }

    /**
     * Total-score basis uses raw score for band matching.
     */
    public function test_total_score_basis() {
        $options    = array( (object) array( 'id' => 1, 'score' => 2 ), (object) array( 'id' => 2, 'score' => 6 ) );
        $definition = array(
            'settings'  => array(
                'scoring' => array( 'band_basis' => 'total' ),
                'bands'   => array(
                    array( 'key' => 'moderate', 'label' => 'میانه', 'min' => 3, 'max' => 5 ),
                    array( 'key' => 'high', 'label' => 'بالا', 'min' => 5.01, 'max' => 8 ),
                ),
            ),
            'questions' => array(
                array( 'id' => 1, 'type' => 'single_choice', 'reverse_scored' => 0, 'weight' => 1, 'dimension' => 'general', 'options' => $options ),
            ),
        );

        $result = PSY_Scoring_Engine::score( $definition, array( 1 => array( 'option_id' => 2 ) ) );
        $this->assertSame( 6.0, $result['total_score'] );
        $this->assertSame( 'high', $result['band_key'] );
        $this->assertSame( 'total', $result['band_basis'] );
    }
}
