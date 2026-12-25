<?php
/**
 * Shared inline SVG icons.
 *
 * Icons use a 24px grid, 1.7 stroke, rounded caps and no external icon font.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Icons {

    /**
     * Return an inline SVG icon.
     *
     * @param string $name  Icon name.
     * @param int    $size  Size in pixels.
     * @param string $class Extra class.
     * @return string
     */
    public static function get( $name, $size = 24, $class = '' ) {
        $paths = self::paths();
        if ( ! isset( $paths[ $name ] ) ) {
            $name = 'spark';
        }
        $classes = trim( 'psy-icon psy-icon--' . sanitize_html_class( $name ) . ' ' . $class );
        return sprintf(
            '<svg class="%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
            esc_attr( $classes ),
            absint( $size ),
            $paths[ $name ] // Static trusted SVG markup from this class.
        );
    }

    /**
     * Icon path definitions.
     *
     * @return array<string, string>
     */
    private static function paths() {
        return array(
            'menu'        => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'close'       => '<path d="M6 6l12 12M18 6L6 18"/>',
            'chevron'     => '<path d="M9 6l6 6-6 6"/>',
            'chevron-down'=> '<path d="M6 9l6 6 6-6"/>',
            'arrow'       => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'arrow-left'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'check'       => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
            'shield'      => '<path d="M12 3l7 3v5c0 4.4-2.8 8.2-7 10-4.2-1.8-7-5.6-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
            'lock'        => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V8a4 4 0 018 0v2M12 14v2.5"/>',
            'user'        => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c.6-3.4 3.2-5.2 7-5.2s6.4 1.8 7 5.2"/>',
            'users'       => '<circle cx="9" cy="8" r="3"/><path d="M3.5 19c.5-3 2.5-4.7 5.5-4.7s5 1.7 5.5 4.7"/><path d="M15.5 6.3a3 3 0 010 5.4M17 14.5c2.1.4 3.3 1.9 3.6 4.5"/>',
            'heart'       => '<path d="M12 20s-7-4.2-7-9.5A4.2 4.2 0 0112 7.8 4.2 4.2 0 0119 10.5C19 15.8 12 20 12 20z"/>',
            'heart-pulse' => '<path d="M12 20s-7-4.2-7-9.5A4.2 4.2 0 0112 7.8 4.2 4.2 0 0119 10.5C19 15.8 12 20 12 20z"/><path d="M7.5 12h2l1.2-2.4 2.4 4.8 1.2-2.4h2.2"/>',
            'spark'       => '<path d="M12 3l1.5 5.3L19 10l-5.5 1.7L12 17l-1.5-5.3L5 10l5.5-1.7L12 3z"/><path d="M18.5 16.5l.6 2 2 .6-2 .6-.6 2-.6-2-2-.6 2-.6.6-2z"/>',
            'book'        => '<path d="M4 5.5A2.5 2.5 0 016.5 3H20v16H6.5A2.5 2.5 0 004 21.5v-16z"/><path d="M4 19a2 2 0 012-2h14M8 7h8M8 11h6"/>',
            'clipboard'   => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6v3H9zM8.5 11h7M8.5 15h5"/>',
            'chart'       => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/><path d="M4 8l6-4 6 7 5-3"/>',
            'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>',
            'calendar'    => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16M8 14h2M14 14h2M8 17.5h2"/>',
            'file'        => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
            'download'    => '<path d="M12 4v11M7.5 11.5L12 16l4.5-4.5M5 20h14"/>',
            'copy'        => '<rect x="8" y="8" width="11" height="12" rx="2"/><path d="M16 8V6a2 2 0 00-2-2H6a2 2 0 00-2 2v9a2 2 0 002 2h2"/>',
            'share'       => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.6M8.2 13.2l7.6 4.6"/>',
            'mail'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M4 7l8 6 8-6"/>',
            'phone'       => '<path d="M5 4h4l1.5 4-2.2 1.5a15 15 0 006.2 6.2L16 13.5l4 1.5v4a2 2 0 01-2 2C10 21 3 14 3 6a2 2 0 012-2z"/>',
            'pin'         => '<path d="M12 21s7-6 7-12a7 7 0 10-14 0c0 6 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
            'play'        => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5l6 3.5-6 3.5z"/>',
            'pause'       => '<path d="M9 6v12M15 6v12"/>',
            'headphones'  => '<path d="M4 14v-2a8 8 0 0116 0v2"/><rect x="3" y="13" width="4" height="7" rx="2"/><rect x="17" y="13" width="4" height="7" rx="2"/>',
            'home'        => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10M9.5 20v-6h5v6"/>',
            'grid'        => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
            'list'        => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
            'bell'        => '<path d="M6 17h12l-1.5-2.5V10a4.5 4.5 0 00-9 0v4.5L6 17zM10 20h4"/>',
            'settings'    => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 00-1.9-.3 1.7 1.7 0 00-1 1.6v.2h-4V21a1.7 1.7 0 00-1-1.6 1.7 1.7 0 00-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 00.3-1.9A1.7 1.7 0 003 14H2.8v-4H3a1.7 1.7 0 001.6-1 1.7 1.7 0 00-.3-1.9L4.2 7 7 4.2l.1.1a1.7 1.7 0 001.9.3A1.7 1.7 0 0010 3v-.2h4V3a1.7 1.7 0 001 1.6 1.7 1.7 0 001.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 00-.3 1.9 1.7 1.7 0 001.6 1h.2v4H21a1.7 1.7 0 00-1.6 1z"/>',
            'logout'      => '<path d="M10 4H5v16h5M14 8l4 4-4 4M8 12h10"/>',
            'plus'        => '<path d="M12 5v14M5 12h14"/>',
            'trash'       => '<path d="M4 7h16M9 7V4h6v3M6.5 7l.8 13h9.4l.8-13M10 11v5M14 11v5"/>',
            'edit'        => '<path d="M4 20h4l11-11-4-4L4 16v4zM13.5 6.5l4 4"/>',
            'link'        => '<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1.2 1.2"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1.2-1.2"/>',
            'refresh'     => '<path d="M20 7v5h-5M4 17v-5h5"/><path d="M6.1 8.3A7 7 0 0118.7 10M5.3 14A7 7 0 0017.9 15.7"/>',
            'search'      => '<circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21"/>',
            'info'        => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>',
            'warning'     => '<path d="M12 3l9.5 17h-19L12 3z"/><path d="M12 9v4.5M12 17h.01"/>',
            'leaf'        => '<path d="M20 4C11 4 5 8 5 15c0 2 .8 3.6 2 5"/><path d="M4 20c2-7 7-10 13-12M8 15c2-1.5 4-2.5 7-3"/>',
            'sun'         => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
            'moon'        => '<path d="M20 15.5A8.5 8.5 0 018.5 4 8.5 8.5 0 1020 15.5z"/>',
            'external'    => '<path d="M14 4h6v6M20 4l-9 9M18 13v6H5V6h6"/>',
            'filter'      => '<path d="M4 5h16l-6 8v6l-4 2v-8L4 5z"/>',
            'eye'         => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.7"/>',
            'star'        => '<path d="M12 3l2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3z"/>',
            'gift'        => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8c-1-3-5-3-5-1s3 1 5 1c2 0 5 1 5-1s-4-2-5 1z"/>',
            'cart'        => '<path d="M3 4h2.2l2.1 10.2a2 2 0 002 1.6h7.9a2 2 0 001.9-1.4L21 8H6"/><circle cx="9.5" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/>',
        );
    }
}
