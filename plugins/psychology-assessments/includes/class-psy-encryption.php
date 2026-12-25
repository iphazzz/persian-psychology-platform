<?php
/**
 * Authenticated encryption helpers for sensitive free text and invitation tokens.
 *
 * Uses AES-256-GCM with a key derived from WordPress salts. This protects data at
 * rest; it does not replace TLS, database access controls, or backups.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Encryption {

    const PREFIX = 'enc:v1:';

    /**
     * Check whether the required cipher is available.
     *
     * @return bool
     */
    public static function available() {
        return function_exists( 'openssl_encrypt' ) && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true );
    }

    /**
     * Encrypt a plaintext value.
     *
     * @param string $plaintext Value.
     * @param string $context   Purpose binding.
     * @return string Encrypted envelope, or an empty string for empty input.
     */
    public static function encrypt( $plaintext, $context = 'general' ) {
        $plaintext = (string) $plaintext;
        if ( '' === $plaintext ) {
            return '';
        }
        if ( ! self::available() ) {
            // Refuse to silently store sensitive text in plaintext.
            return '';
        }

        $iv     = random_bytes( 12 );
        $tag    = '';
        $cipher = openssl_encrypt( $plaintext, 'aes-256-gcm', self::key( $context ), OPENSSL_RAW_DATA, $iv, $tag, $context );
        if ( false === $cipher ) {
            return '';
        }

        return self::PREFIX . base64_encode( $iv . $tag . $cipher );
    }

    /**
     * Decrypt an encrypted envelope.
     *
     * @param string $payload Stored payload.
     * @param string $context Purpose binding.
     * @return string Plaintext or an empty string on failure.
     */
    public static function decrypt( $payload, $context = 'general' ) {
        $payload = (string) $payload;
        if ( '' === $payload ) {
            return '';
        }
        if ( 0 !== strpos( $payload, self::PREFIX ) || ! self::available() ) {
            return '';
        }

        $raw = base64_decode( substr( $payload, strlen( self::PREFIX ) ), true );
        if ( false === $raw || strlen( $raw ) < 29 ) {
            return '';
        }

        $iv     = substr( $raw, 0, 12 );
        $tag    = substr( $raw, 12, 16 );
        $cipher = substr( $raw, 28 );
        $plain  = openssl_decrypt( $cipher, 'aes-256-gcm', self::key( $context ), OPENSSL_RAW_DATA, $iv, $tag, $context );

        return false === $plain ? '' : $plain;
    }

    /**
     * Returns true when a stored string is an encryption envelope.
     *
     * @param string $payload Stored string.
     * @return bool
     */
    public static function is_encrypted( $payload ) {
        return is_string( $payload ) && 0 === strpos( $payload, self::PREFIX );
    }

    /**
     * Hash an invitation token for indexed lookup.
     *
     * @param string $token Plain token.
     * @return string
     */
    public static function hash_token( $token ) {
        return hash_hmac( 'sha256', (string) $token, self::key( 'invite-token-hash' ) );
    }

    /**
     * Generate a cryptographically secure invitation token.
     *
     * @return string 48 hexadecimal characters (192 bits).
     */
    public static function generate_token() {
        return bin2hex( random_bytes( 24 ) );
    }

    /**
     * Derive a purpose-bound key from WordPress salts.
     *
     * @param string $context Purpose.
     * @return string 32-byte key.
     */
    private static function key( $context ) {
        return hash_hmac( 'sha256', 'psy-platform|' . $context, wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), true );
    }
}
