<?php
/**
 * Gregorian to Jalali (Solar Hijri) date conversion for Persian UI.
 *
 * Algorithm: the well-known astronomical-range arithmetic conversion used by
 * jalaali-js and the Persian calendar community. Valid for 1900–2100.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Jalali {

    const MONTHS = array(
        1  => 'فروردین',
        2  => 'اردیبهشت',
        3  => 'خرداد',
        4  => 'تیر',
        5  => 'مرداد',
        6  => 'شهریور',
        7  => 'مهر',
        8  => 'آبان',
        9  => 'آذر',
        10 => 'دی',
        11 => 'بهمن',
        12 => 'اسفند',
    );

    /**
     * Format a MySQL datetime or timestamp in the site's timezone.
     *
     * @param string|int $datetime MySQL datetime or Unix timestamp.
     * @param bool       $with_time Include time.
     * @return string
     */
    public static function format( $datetime, $with_time = false ) {
        if ( is_numeric( $datetime ) ) {
            $timestamp = (int) $datetime;
        } else {
            try {
                $date      = new DateTimeImmutable( (string) $datetime, wp_timezone() );
                $timestamp = $date->getTimestamp();
            } catch ( Exception $e ) {
                $timestamp = strtotime( (string) $datetime );
                if ( ! $timestamp ) {
                    return '';
                }
            }
        }

        $local = ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( wp_timezone() );
        $jy    = (int) $local->format( 'Y' );
        $gm    = (int) $local->format( 'n' );
        $gd    = (int) $local->format( 'j' );

        list( $jy, $jm, $jd ) = self::from_gregorian( $jy, $gm, $gd );
        $output = psy_persian_digits( $jd ) . ' ' . self::MONTHS[ $jm ] . ' ' . psy_persian_digits( $jy );

        if ( $with_time ) {
            $output .= '، ساعت ' . psy_persian_digits( $local->format( 'H:i' ) );
        }

        return $output;
    }

    /**
     * Convert Gregorian Y-m-d to Jalali.
     *
     * @param int $gy Gregorian year.
     * @param int $gm Gregorian month.
     * @param int $gd Gregorian day.
     * @return array{0:int,1:int,2:int}
     */
    public static function from_gregorian( $gy, $gm, $gd ) {
        $g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
        $gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
        $days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];

        $jy = -1595 + ( 33 * intdiv( $days, 12053 ) );
        $days %= 12053;

        $jy += 4 * intdiv( $days, 1461 );
        $days %= 1461;

        if ( $days > 365 ) {
            $jy  += intdiv( $days - 1, 365 );
            $days = ( $days - 1 ) % 365;
        }

        if ( $days < 186 ) {
            $jm = 1 + intdiv( $days, 31 );
            $jd = 1 + ( $days % 31 );
        } else {
            $jm = 7 + intdiv( $days - 186, 30 );
            $jd = 1 + ( ( $days - 186 ) % 30 );
        }

        return array( (int) $jy, (int) $jm, (int) $jd );
    }
}
