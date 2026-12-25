<?php
/**
 * Private file storage and authenticated streaming for purchased materials.
 *
 * Files are stored outside the media library in uploads/psy-private, which is
 * denied by Apache and IIS rules. Nginx deployments must add the rule documented
 * in docs/deployment.md; application-level authorization is always enforced.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Secure_Files {

    /**
     * Absolute private upload directory.
     *
     * @return string
     */
    public static function private_dir() {
        $uploads = wp_upload_dir();
        return trailingslashit( $uploads['basedir'] ) . 'psy-private';
    }

    /**
     * Create the private directory and deny direct web access.
     */
    public static function prepare_directory() {
        $dir = self::private_dir();
        if ( ! wp_mkdir_p( $dir ) ) {
            return false;
        }

        $htaccess = $dir . '/.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            @file_put_contents( $htaccess, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        }
        $web_config = $dir . '/web.config';
        if ( ! file_exists( $web_config ) ) {
            @file_put_contents( $web_config, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        }
        $index = $dir . '/index.php';
        if ( ! file_exists( $index ) ) {
            @file_put_contents( $index, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        }
        return true;
    }

    /**
     * Normalize a relative path and reject traversal.
     *
     * @param string $relative Relative path inside the private directory.
     * @return string Clean relative path, or empty string when invalid.
     */
    public static function sanitize_relative_path( $relative ) {
        $relative = wp_normalize_path( trim( (string) $relative ) );
        $relative = ltrim( $relative, '/' );
        if ( '' === $relative ) {
            return '';
        }
        $parts = explode( '/', $relative );
        $clean = array();
        foreach ( $parts as $part ) {
            if ( '' === $part || '.' === $part ) {
                continue;
            }
            if ( '..' === $part || false !== strpos( $part, "\0" ) ) {
                return '';
            }
            $clean[] = sanitize_file_name( $part );
        }
        return implode( '/', $clean );
    }

    /**
     * Resolve a private file path, ensuring it stays inside the private folder.
     *
     * @param string $relative Relative filename.
     * @return string|WP_Error Absolute path.
     */
    public static function resolve( $relative ) {
        $clean = self::sanitize_relative_path( $relative );
        if ( '' === $clean ) {
            return new WP_Error( 'psy_invalid_file', 'مسیر فایل معتبر نیست.' );
        }
        $base = realpath( self::private_dir() );
        $path = realpath( self::private_dir() . '/' . $clean );
        if ( ! $base || ! $path ) {
            return new WP_Error( 'psy_file_missing', 'فایل در پوشه خصوصی پیدا نشد.' );
        }
        $base = rtrim( wp_normalize_path( $base ), '/' ) . '/';
        if ( 0 !== strpos( wp_normalize_path( $path ), $base ) || ! is_file( $path ) ) {
            return new WP_Error( 'psy_invalid_file', 'مسیر فایل معتبر نیست.' );
        }
        return $path;
    }

    /**
     * Map a file extension to a safe content type.
     *
     * @param string $path File path.
     * @return string
     */
    public static function content_type( $path ) {
        $ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
        $map = array(
            'pdf'  => 'application/pdf',
            'mp4'  => 'video/mp4',
            'm4v'  => 'video/mp4',
            'webm' => 'video/webm',
            'ogv'  => 'video/ogg',
            'mp3'  => 'audio/mpeg',
            'm4a'  => 'audio/mp4',
            'wav'  => 'audio/wav',
            'ogg'  => 'audio/ogg',
        );
        return $map[ $ext ] ?? 'application/octet-stream';
    }

    /**
     * Allowed extensions.
     *
     * @return string[]
     */
    public static function allowed_extensions() {
        return array( 'pdf', 'mp4', 'm4v', 'webm', 'ogv', 'mp3', 'm4a', 'wav', 'ogg' );
    }

    /**
     * Stream a protected file with Range support.
     *
     * Calls exit after streaming.
     *
     * @param string $path Absolute file path.
     * @param string $download_name Display name for download.
     */
    public static function stream( $path, $download_name = '' ) {
        $size = filesize( $path );
        if ( false === $size ) {
            wp_die( 'خواندن فایل ممکن نشد.', 'خطای فایل', array( 'response' => 500 ) );
        }

        $ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
        $mime = self::content_type( $path );
        $name = $download_name ? sanitize_file_name( $download_name ) : basename( $path );
        if ( ! preg_match( '/\.' . preg_quote( $ext, '/' ) . '$/i', $name ) ) {
            $name .= '.' . $ext;
        }

        $start = 0;
        $end   = $size - 1;
        $partial = false;

        if ( ! empty( $_SERVER['HTTP_RANGE'] ) ) {
            $range = sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) );
            if ( preg_match( '/^bytes=(\d*)-(\d*)$/i', trim( $range ), $matches ) ) {
                if ( '' !== $matches[1] ) {
                    $start = (int) $matches[1];
                    if ( '' !== $matches[2] ) {
                        $end = min( (int) $matches[2], $size - 1 );
                    }
                } elseif ( '' !== $matches[2] ) {
                    $suffix = (int) $matches[2];
                    $start  = max( 0, $size - $suffix );
                }
                if ( $start > $end || $start >= $size ) {
                    header( 'HTTP/1.1 416 Requested Range Not Satisfiable' );
                    header( 'Content-Range: bytes */' . $size );
                    exit;
                }
                $partial = true;
            }
        }

        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }

        status_header( $partial ? 206 : 200 );
        header( 'Content-Type: ' . $mime );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'Accept-Ranges: bytes' );
        header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
        header( 'Pragma: no-cache' );
        header( 'X-Robots-Tag: noindex, nofollow' );
        $disposition = ( 'pdf' === $ext ) ? 'inline' : 'inline';
        header( 'Content-Disposition: ' . $disposition . "; filename*=UTF-8''" . rawurlencode( $name ) );
        header( 'Content-Length: ' . (string) ( $end - $start + 1 ) );
        if ( $partial ) {
            header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $size );
        }

        if ( 'HEAD' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
            exit;
        }

        $handle = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        if ( ! $handle ) {
            exit;
        }
        fseek( $handle, $start ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fseek
        $remaining = $end - $start + 1;
        while ( $remaining > 0 && ! feof( $handle ) ) {
            $chunk = fread( $handle, (int) min( 8192, $remaining ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
            if ( false === $chunk ) {
                break;
            }
            echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — binary file stream.
            $remaining -= strlen( $chunk );
            flush();
        }
        fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }
}
