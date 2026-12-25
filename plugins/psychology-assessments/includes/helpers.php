<?php
/**
 * Shared helpers for the psychology platform plugin family.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Returns a platform table name with the active WordPress prefix.
 *
 * @param string $name Table suffix without prefix.
 * @return string
 */
function psy_table( $name ) {
    global $wpdb;
    $allowed = array(
        'assessments',
        'assessment_versions',
        'questions',
        'options',
        'sessions',
        'responses',
        'results',
        'audit_log',
        'consents',
        'notifications',
    );
    $name = in_array( $name, $allowed, true ) ? $name : '';
    return $name ? $wpdb->prefix . 'psy_' . $name : '';
}

/**
 * Converts Latin digits to Persian digits.
 *
 * @param string|int|float $value Input value.
 * @return string
 */
function psy_persian_digits( $value ) {
    return strtr( (string) $value, array(
        '0' => '۰',
        '1' => '۱',
        '2' => '۲',
        '3' => '۳',
        '4' => '۴',
        '5' => '۵',
        '6' => '۶',
        '7' => '۷',
        '8' => '۸',
        '9' => '۹',
    ) );
}

/**
 * Formats a number for Persian UI.
 *
 * @param float|int $number   Number to format.
 * @param int       $decimals Decimal places.
 * @return string
 */
function psy_format_number( $number, $decimals = 0 ) {
    $formatted = number_format( (float) $number, (int) $decimals, '.', ',' );
    return psy_persian_digits( str_replace( array( ',', '.' ), array( '٬', '٫' ), $formatted ) );
}

/**
 * Returns a formatted Jalali date from a MySQL date or Unix timestamp.
 *
 * @param string|int $datetime MySQL datetime or timestamp.
 * @param bool       $with_time Include time.
 * @return string
 */
function psy_jalali_date( $datetime, $with_time = false ) {
    return PSY_Jalali::format( $datetime, $with_time );
}

/**
 * Splits a textarea into clean, non-empty lines.
 *
 * @param string $text Raw textarea.
 * @return string[]
 */
function psy_parse_lines( $text ) {
    $lines  = preg_split( '/\r\n|\r|\n/', (string) $text );
    $output = array();
    foreach ( (array) $lines as $line ) {
        $line = trim( sanitize_text_field( $line ) );
        if ( '' !== $line ) {
            $output[] = $line;
        }
    }
    return array_values( array_unique( $output ) );
}

/**
 * Parses "title | description" lines into structured exercise/step items.
 *
 * @param string $text Raw textarea.
 * @return array<int, array{title:string,description:string}>
 */
function psy_parse_pairs( $text ) {
    $items = array();
    foreach ( psy_parse_lines( $text ) as $line ) {
        $parts = array_map( 'trim', explode( '|', $line, 2 ) );
        if ( '' === $parts[0] ) {
            continue;
        }
        $items[] = array(
            'title'       => $parts[0],
            'description' => isset( $parts[1] ) ? $parts[1] : '',
        );
    }
    return $items;
}

/**
 * Parses a comma/newline separated list of positive integer IDs.
 *
 * @param string $text Raw input.
 * @return int[]
 */
function psy_parse_id_list( $text ) {
    $parts = preg_split( '/[\s,،]+/u', (string) $text );
    $ids   = array();
    foreach ( (array) $parts as $part ) {
        $id = absint( $part );
        if ( $id > 0 ) {
            $ids[] = $id;
        }
    }
    return array_values( array_unique( $ids ) );
}

/**
 * Normalizes a score threshold entry.
 *
 * @param mixed $value Raw value.
 * @return float
 */
function psy_to_float( $value ) {
    if ( is_string( $value ) ) {
        $value = str_replace( array( '٫', '٬', ',' ), array( '.', '', '' ), $value );
        $value = psy_persian_digits_to_latin( $value );
    }
    return is_numeric( $value ) ? (float) $value : 0.0;
}

/**
 * Converts Persian and Arabic digits back to Latin digits for input processing.
 *
 * @param string $value Input.
 * @return string
 */
function psy_persian_digits_to_latin( $value ) {
    return strtr( (string) $value, array(
        '۰' => '0',
        '۱' => '1',
        '۲' => '2',
        '۳' => '3',
        '۴' => '4',
        '۵' => '5',
        '۶' => '6',
        '۷' => '7',
        '۸' => '8',
        '۹' => '9',
        '٠' => '0',
        '١' => '1',
        '٢' => '2',
        '٣' => '3',
        '٤' => '4',
        '٥' => '5',
        '٦' => '6',
        '٧' => '7',
        '٨' => '8',
        '٩' => '9',
    ) );
}

/**
 * Returns a privacy-preserving hash of the visitor IP address.
 *
 * @return string
 */
function psy_ip_hash() {
    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
    return hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
}

/**
 * Returns a privacy-preserving hash of the current user agent.
 *
 * @return string
 */
function psy_user_agent_hash() {
    $agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : 'unknown';
    return hash_hmac( 'sha256', $agent, wp_salt( 'auth' ) );
}

/**
 * Returns the current user's display name or an empty string.
 *
 * @param int $user_id User ID.
 * @return string
 */
function psy_user_display_name( $user_id ) {
    $user = get_userdata( (int) $user_id );
    return $user ? $user->display_name : '';
}

/**
 * Returns a safe internal URL from the stored core page map.
 *
 * @param string $key  Page key (assessments, dashboard, login, etc.).
 * @param array  $args Query arguments.
 * @return string
 */
function psy_page_url( $key, $args = array() ) {
    $pages = (array) get_option( 'psy_core_pages', array() );
    $id    = isset( $pages[ $key ] ) ? absint( $pages[ $key ] ) : 0;
    if ( ! $id || ! get_post( $id ) ) {
        return home_url( '/' );
    }
    $url = get_permalink( $id );
    if ( isset( $args['redirect_to'] ) && is_string( $args['redirect_to'] ) ) {
        // add_query_arg() does not encode values; encode URLs so query strings survive.
        $args['redirect_to'] = rawurlencode( $args['redirect_to'] );
    }
    return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Escapes a URL for output.
 *
 * @param string $url URL.
 * @return string
 */
function psy_esc_url( $url ) {
    return esc_url( $url );
}

/**
 * Returns an inline icon from the shared icon set.
 *
 * @param string $name  Icon name.
 * @param int    $size  Pixel size.
 * @param string $class Extra CSS class.
 * @return string
 */
function psy_inline_icon( $name, $size = 24, $class = '' ) {
    if ( class_exists( 'PSY_Icons' ) ) {
        return PSY_Icons::get( $name, $size, $class );
    }
    if ( function_exists( 'psy_icon' ) ) {
        return psy_icon( $name, $size, $class );
    }
    return '';
}

/**
 * Returns a safe redirect target, restricted to this site by default.
 *
 * @param string $fallback Fallback URL.
 * @return string
 */
function psy_safe_redirect_target( $fallback = '' ) {
    $fallback = $fallback ? $fallback : home_url( '/' );
    $target   = isset( $_REQUEST['redirect_to'] ) ? wp_unslash( $_REQUEST['redirect_to'] ) : '';
    $target   = is_string( $target ) ? trim( rawurldecode( $target ) ) : '';
    if ( '' === $target ) {
        return $fallback;
    }
    $validated = wp_validate_redirect( $target, $fallback );
    return '' === $validated ? $fallback : $validated;
}

/**
 * Lightweight one-time message store for logged-in users and guests.
 */
final class PSY_Flash {

    /**
     * Store a message.
     *
     * @param string $message Message.
     * @param string $type    success|error|info|warning.
     */
    public static function add( $message, $type = 'success' ) {
        $key  = self::key();
        $data = get_transient( $key );
        $data = is_array( $data ) ? $data : array();
        $data[] = array(
            'message' => sanitize_text_field( $message ),
            'type'    => in_array( $type, array( 'success', 'error', 'info', 'warning' ), true ) ? $type : 'info',
        );
        set_transient( $key, $data, 5 * MINUTE_IN_SECONDS );
    }

    /**
     * Pull and clear stored messages.
     *
     * @return array<int, array{message:string,type:string}>
     */
    public static function pull() {
        $key  = self::key();
        $data = get_transient( $key );
        delete_transient( $key );
        return is_array( $data ) ? $data : array();
    }

    /**
     * Stabilize the bucket between requests in the same browser session.
     *
     * @return string
     */
    private static function key() {
        if ( is_user_logged_in() ) {
            return 'psy_flash_u_' . get_current_user_id();
        }
        return 'psy_flash_g_' . substr( psy_ip_hash(), 0, 24 );
    }
}

/**
 * Renders stored flash messages.
 */
function psy_render_flash() {
    foreach ( PSY_Flash::pull() as $flash ) {
        $type = in_array( $flash['type'], array( 'success', 'error', 'info', 'warning' ), true ) ? $flash['type'] : 'info';
        printf(
            '<div class="psy-notice psy-notice--%1$s" role="%2$s">%3$s</div>',
            esc_attr( $type ),
            'error' === $type ? 'alert' : 'status',
            esc_html( $flash['message'] )
        );
    }
}

/**
 * Converts a local MySQL datetime to a Unix timestamp using site timezone.
 *
 * @param string $mysql_datetime Datetime.
 * @return int
 */
function psy_mysql_to_timestamp( $mysql_datetime ) {
    if ( ! $mysql_datetime ) {
        return time();
    }
    try {
        $date = new DateTimeImmutable( $mysql_datetime, wp_timezone() );
        return $date->getTimestamp();
    } catch ( Exception $e ) {
        return strtotime( $mysql_datetime ) ?: time();
    }
}

/**
 * Returns a MySQL datetime in site time.
 *
 * @param string $modifier Optional strtotime modifier.
 * @return string
 */
function psy_now_mysql( $modifier = '' ) {
    $timestamp = $modifier ? strtotime( $modifier ) : time();
    return wp_date( 'Y-m-d H:i:s', $timestamp, wp_timezone() );
}

/**
 * Returns current currency unit for platform-owned displays.
 *
 * @return string toman|rial
 */
function psy_currency_unit() {
    $unit = get_option( 'psy_currency_unit', 'toman' );
    return in_array( $unit, array( 'toman', 'rial' ), true ) ? $unit : 'toman';
}

/**
 * Formats a platform-owned amount with Persian digits.
 *
 * @param float|int $amount Amount in the configured unit.
 * @return string
 */
function psy_format_price( $amount ) {
    $label = 'rial' === psy_currency_unit() ? 'ریال' : 'تومان';
    return psy_format_number( $amount ) . ' ' . $label;
}
