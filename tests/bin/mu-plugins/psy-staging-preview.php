<?php
/**
 * Plugin Name: Psychology Platform Staging Preview Notice
 * Description: Marks the temporary staging preview as fictional sample content and blocks search indexing. Staging/preview only.
 * Version:     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Show a persistent notice at the top of every public page.
 */
add_action(
    'wp_body_open',
    static function () {
        if ( is_admin() ) {
            return;
        }
        ?>
        <div class="psy-staging-banner" role="note" dir="rtl" style="background:#fff4d6;border-bottom:1px solid #e2b95a;color:#5a4300;padding:10px 16px;font-size:13px;line-height:1.9;text-align:center;font-family:inherit;">
            <strong>محیط آزمایشی (پیش‌نمایش موقت)</strong> — همه محتوا، آزمون‌ها، قیمت‌ها و حساب‌های این سایت نمونه و ساختگی هستند؛ داده واقعی یا حساس وارد نکنید. پرداخت آزمایشی است و درگاه واقعی متصل نیست. این پیش‌نمایش موقت پس از پایان اجرا کاملاً پاک می‌شود.
        </div>
        <?php
    },
    1
);

/**
 * Repeat the notice inside wp-admin and on the default WordPress login screen.
 */
add_action(
    'admin_notices',
    static function () {
        echo '<div class="notice notice-warning"><p><strong>محیط آزمایشی:</strong> همه داده‌ها نمونه و ساختگی هستند؛ درگاه پرداخت واقعی متصل نیست و پس از پایان پیش‌نمایش همه چیز پاک می‌شود.</p></div>';
    }
);

add_filter(
    'login_message',
    static function ( $message ) {
        $notice = '<div class="message"><strong>محیط آزمایشی:</strong> داده‌ها نمونه و ساختگی هستند و درگاه پرداخت واقعی متصل نیست.</div>';
        return $message . $notice;
    }
);

/**
 * Keep the preview out of search engines even if the web server header is not applied.
 */
add_filter(
    'wp_robots',
    static function ( $robots ) {
        $robots['noindex']   = true;
        $robots['nofollow']  = true;
        $robots['noarchive'] = true;
        return $robots;
    }
);

add_action(
    'send_headers',
    static function () {
        if ( ! headers_sent() ) {
            header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );
        }
    }
);

/**
 * Make the test payment method explicit at the gateway title too.
 */
add_filter(
    'woocommerce_gateway_title',
    static function ( $title, $gateway_id ) {
        if ( 'cod' === $gateway_id && false === strpos( (string) $title, 'آزمایشی' ) ) {
            $title .= ' (آزمایشی)';
        }
        return $title;
    },
    10,
    2
);
