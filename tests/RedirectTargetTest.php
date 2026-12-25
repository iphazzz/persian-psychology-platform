<?php
/**
 * Redirect target helper tests.
 *
 * @package PsychologyPlatform\Tests
 */

class PSY_Redirect_Target_Test extends WP_UnitTestCase {

    public function tear_down() {
        unset( $_REQUEST['redirect_to'], $_GET['redirect_to'], $_POST['redirect_to'] );
        parent::tear_down();
    }

    public function test_empty_target_falls_back() {
        $fallback = home_url( '/dashboard/' );
        $this->assertSame( $fallback, psy_safe_redirect_target( $fallback ) );
    }

    public function test_internal_target_with_query_string_is_preserved() {
        $fallback = home_url( '/dashboard/' );
        $target   = home_url( '/wp-admin/admin.php?page=psy-reports&result=26' );

        $_REQUEST['redirect_to'] = $target;

        $this->assertSame( $target, psy_safe_redirect_target( $fallback ) );
    }

    public function test_encoded_invite_target_is_decoded_and_preserved() {
        $fallback = home_url( '/dashboard/' );
        $target   = home_url( '/couples/?psy_invite=' . str_repeat( 'a', 48 ) );
        $encoded  = rawurlencode( $target );

        $_GET['redirect_to']     = $encoded;
        $_REQUEST['redirect_to'] = $encoded;

        $this->assertSame( $target, psy_safe_redirect_target( $fallback ) );
    }

    public function test_external_host_falls_back() {
        $fallback = home_url( '/dashboard/' );

        $_REQUEST['redirect_to'] = 'https://evil.example/phish';

        $this->assertSame( $fallback, psy_safe_redirect_target( $fallback ) );
    }
}
