<?php
/**
 * Encryption and token tests.
 *
 * @package PsychologyPlatform\Tests
 */

class PSY_Encryption_Test extends WP_UnitTestCase {

    public function test_encrypt_decrypt_roundtrip_with_persian_text() {
        if ( ! PSY_Encryption::available() ) {
            $this->markTestSkipped( 'OpenSSL AES-256-GCM is not available in this PHP build.' );
        }
        $plain   = 'احساس آرامش وقتی مرزهایم را روشن بیان می‌کنم. 123';
        $payload = PSY_Encryption::encrypt( $plain, 'response-text' );

        $this->assertStringStartsWith( PSY_Encryption::PREFIX, $payload );
        $this->assertNotSame( $plain, $payload );
        $this->assertSame( $plain, PSY_Encryption::decrypt( $payload, 'response-text' ) );
    }

    public function test_wrong_context_and_tampering_fail_closed() {
        if ( ! PSY_Encryption::available() ) {
            $this->markTestSkipped( 'OpenSSL AES-256-GCM is not available in this PHP build.' );
        }
        $payload = PSY_Encryption::encrypt( 'متن محرمانه', 'response-text' );
        $this->assertSame( '', PSY_Encryption::decrypt( $payload, 'invite-token' ) );

        $raw = base64_decode( substr( $payload, strlen( PSY_Encryption::PREFIX ) ), true );
        $raw[ strlen( $raw ) - 2 ] = chr( ord( $raw[ strlen( $raw ) - 2 ] ) ^ 0x01 );
        $tampered = PSY_Encryption::PREFIX . base64_encode( $raw );
        $this->assertSame( '', PSY_Encryption::decrypt( $tampered, 'response-text' ) );
    }

    public function test_token_generation_and_hash() {
        $token = PSY_Encryption::generate_token();
        $this->assertMatchesRegularExpression( '/^[a-f0-9]{48}$/', $token );

        $other = PSY_Encryption::generate_token();
        $this->assertNotSame( $token, $other );

        $hash = PSY_Encryption::hash_token( $token );
        $this->assertSame( 64, strlen( $hash ) );
        $this->assertSame( $hash, PSY_Encryption::hash_token( $token ) );
        $this->assertNotSame( $hash, PSY_Encryption::hash_token( $other ) );
    }
}
