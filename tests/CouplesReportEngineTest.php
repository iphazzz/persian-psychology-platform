<?php
/**
 * Couples report engine tests (no compatibility score, authored copy only).
 *
 * @package PsychologyPlatform\Tests
 */

class PSY_Couples_Report_Engine_Test extends WP_UnitTestCase {

    /**
     * Build fake result rows with dimension scores.
     *
     * @param array $scores Dimension key => percent.
     * @return object
     */
    private function result( $scores ) {
        $dims = array();
        foreach ( $scores as $key => $percent ) {
            $dims[] = array(
                'key'        => $key,
                'label'      => $key,
                'percent'    => $percent,
                'score'      => $percent,
                'max'        => 100,
                'answered'   => 2,
                'has_range'  => true,
                'band_key'   => 'strong',
                'band_label' => 'قوی',
            );
        }
        return (object) array(
            'id'               => 1,
            'dimension_scores' => wp_json_encode( $dims ),
            'version_id'       => 5,
        );
    }

    public function test_builds_rule_based_report_without_compatibility_score() {
        $definition = array(
            'id'            => 9,
            'title'         => 'آزمون نمونه',
            'version'       => 1,
            'is_demo'       => 1,
            'approval_status' => 'unapproved',
            'settings'      => array(
                'dimensions' => array(
                    'communication' => array( 'label' => 'ارتباط' ),
                    'trust'         => array( 'label' => 'اعتماد' ),
                ),
                'couples'    => array(
                    'enabled'          => true,
                    'title'            => 'گزارش مشترک آزمایشی',
                    'intro'            => 'مقدمه آزمایشی',
                    'shared_threshold' => 10,
                    'dimension_texts'  => array(
                        'communication' => array(
                            'label'    => 'ارتباط',
                            'shared'   => 'متن اشتراک ارتباط',
                            'a_higher' => 'متن برتری طرف اول در ارتباط',
                            'b_higher' => 'متن برتری طرف دوم در ارتباط',
                        ),
                        'trust'         => array(
                            'label'    => 'اعتماد',
                            'shared'   => 'متن اشتراک اعتماد',
                            'a_higher' => 'متن برتری طرف اول در اعتماد',
                            'b_higher' => 'متن برتری طرف دوم در اعتماد',
                        ),
                    ),
                    'sections'         => array(
                        'needs'    => array( 'نیاز آموزشی آزمایشی' ),
                        'conflict' => array( 'زمینه تعارض آزمایشی' ),
                    ),
                    'recommendations'  => array( 'راهکار آزمایشی' ),
                    'exercises'        => array( array( 'title' => 'تمرین آزمایشی', 'description' => 'توضیح تمرین' ) ),
                    'package_ids'      => array(),
                    'disclaimer_extra' => 'سلب مسئولیت تکمیلی',
                ),
            ),
        );

        $couple = (object) array( 'id' => 7, 'user_a' => 10, 'user_b' => 20, 'assessment_id' => 9 );
        $report = PSY_Couples_Report_Engine::build( $couple, $this->result( array( 'communication' => 80, 'trust' => 60 ) ), $this->result( array( 'communication' => 72, 'trust' => 30 ) ), $definition );

        $this->assertIsArray( $report );
        $this->assertArrayNotHasKey( 'compatibility_score', $report );
        $this->assertSame( 'گزارش مشترک آزمایشی', $report['title'] );
        $this->assertCount( 2, $report['dimensions'] );

        $this->assertSame( 'shared', $report['dimensions'][0]['status'] );
        $this->assertSame( 'متن اشتراک ارتباط', $report['dimensions'][0]['text'] );

        $this->assertSame( 'different', $report['dimensions'][1]['status'] );
        $this->assertSame( 'a', $report['dimensions'][1]['higher'] );
        $this->assertSame( 'متن برتری طرف اول در اعتماد', $report['dimensions'][1]['text'] );

        $this->assertContains( 'متن اشتراک ارتباط', $report['sections']['shared'] );
        $this->assertContains( 'متن برتری طرف اول در اعتماد', $report['sections']['differences'] );
        $this->assertSame( array( 'نیاز آموزشی آزمایشی' ), $report['sections']['needs'] );
        $this->assertSame( array( 'زمینه تعارض آزمایشی' ), $report['sections']['conflict'] );
        $this->assertSame( 'تمرین آزمایشی', $report['exercises'][0]['title'] );
        $this->assertStringContainsString( 'سلب مسئولیت تکمیلی', $report['disclaimer'] );
        $this->assertTrue( $report['assessment']['is_demo'] );
    }

    public function test_b_side_higher_text_is_used_when_partner_scores_higher() {
        $definition = array(
            'id'       => 1,
            'title'    => 'آزمون',
            'version'  => 1,
            'is_demo'  => 1,
            'settings' => array(
                'dimensions' => array( 'trust' => array( 'label' => 'اعتماد' ) ),
                'couples'    => array(
                    'enabled'          => true,
                    'shared_threshold' => 5,
                    'dimension_texts'  => array(
                        'trust' => array( 'label' => 'اعتماد', 'a_higher' => 'A', 'b_higher' => 'B', 'shared' => 'S' ),
                    ),
                ),
            ),
        );
        $couple = (object) array( 'id' => 1, 'user_a' => 1, 'user_b' => 2, 'assessment_id' => 1 );
        $report = PSY_Couples_Report_Engine::build( $couple, $this->result( array( 'trust' => 40 ) ), $this->result( array( 'trust' => 90 ) ), $definition );
        $this->assertSame( 'b', $report['dimensions'][0]['higher'] );
        $this->assertSame( 'B', $report['dimensions'][0]['text'] );
        $this->assertContains( 'B', $report['sections']['differences'] );
    }
}
