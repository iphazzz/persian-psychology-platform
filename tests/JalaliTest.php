<?php
/**
 * Jalali conversion tests.
 *
 * @package PsychologyPlatform\Tests
 */

class PSY_Jalali_Test extends WP_UnitTestCase {

    public function test_nowruz_boundary_conversions() {
        $this->assertSame( array( 1403, 1, 1 ), PSY_Jalali::from_gregorian( 2024, 3, 20 ) );
        $this->assertSame( array( 1402, 12, 29 ), PSY_Jalali::from_gregorian( 2024, 3, 19 ) );
        $this->assertSame( array( 1403, 12, 30 ), PSY_Jalali::from_gregorian( 2025, 3, 20 ) );
        $this->assertSame( array( 1404, 1, 1 ), PSY_Jalali::from_gregorian( 2025, 3, 21 ) );
    }

    public function test_known_mid_year_dates() {
        $this->assertSame( array( 1401, 1, 1 ), PSY_Jalali::from_gregorian( 2022, 3, 21 ) );
        $this->assertSame( array( 1402, 7, 12 ), PSY_Jalali::from_gregorian( 2023, 10, 4 ) );
        $this->assertSame( array( 1403, 11, 22 ), PSY_Jalali::from_gregorian( 2025, 2, 10 ) );
    }
}
