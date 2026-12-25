<?php
/**
 * Contact form handler (Persian, nonce-protected, rate-limited, honeypot).
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handle a contact form submission.
 */
function psy_handle_contact() {
    $page  = psy_theme_url( 'contact' );
    $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

    if ( ! wp_verify_nonce( $nonce, 'psy_contact' ) ) {
        psy_redirect_flash( $page, 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.', 'error' );
    }
    if ( ! empty( $_POST['website'] ) ) {
        // Honeypot field filled: behave like success without sending mail.
        psy_redirect_flash( $page, 'پیام شما ارسال شد. هرچه زودتر پاسخ می‌دهیم.', 'success' );
    }
    if ( ! psy_theme_rate_limit( 'contact', 5, HOUR_IN_SECONDS ) ) {
        psy_redirect_flash( $page, 'تعداد پیام‌های ارسالی از این شبکه زیاد بوده است. لطفاً کمی بعد دوباره تلاش کنید.', 'warning' );
    }

    $name    = trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) );
    $email   = trim( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) );
    $subject = trim( sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) ) );
    $message = trim( sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ) );
    $consent = ! empty( $_POST['privacy_consent'] );

    if ( '' === $name || '' === $message ) {
        psy_redirect_flash( $page, 'نام و متن پیام را وارد کنید.', 'error' );
    }
    if ( '' === $email || ! is_email( $email ) ) {
        psy_redirect_flash( $page, 'نشانی ایمیل معتبر وارد کنید تا بتوانیم پاسخ دهیم.', 'error' );
    }
    if ( ! $consent ) {
        psy_redirect_flash( $page, 'برای ارسال پیام، تأیید آگاهی از سیاست حریم خصوصی الزامی است.', 'error' );
    }
    if ( mb_strlen( $message ) > 4000 ) {
        $message = mb_substr( $message, 0, 4000 );
    }
    if ( '' === $subject ) {
        $subject = 'پیام از فرم تماس';
    }

    $to = sanitize_email( get_theme_mod( 'contact_email', get_option( 'admin_email' ) ) );
    if ( ! is_email( $to ) ) {
        $to = sanitize_email( get_option( 'admin_email' ) );
    }
    if ( ! is_email( $to ) ) {
        psy_redirect_flash( $page, 'نشانی دریافت پیام در تنظیمات سایت مشخص نشده است.', 'error' );
    }

    $brand       = function_exists( 'psy_brand_name' ) ? psy_brand_name() : get_bloginfo( 'name' );
    $mail_subject = 'پیام تازه از فرم تماس ' . $brand . ' — ' . $subject;
    $body        = "نام فرستنده: {$name}\nایمیل پاسخ: {$email}\nموضوع: {$subject}\n\nمتن پیام:\n{$message}\n\n—\nاین پیام از فرم تماس وب‌سایت ارسال شده است.";
    $headers     = array(
        'Reply-To: ' . $email,
        'Content-Type: text/plain; charset=UTF-8',
    );

    $sent = wp_mail( $to, $mail_subject, $body, $headers );
    if ( class_exists( 'PSY_Audit_Log' ) ) {
        PSY_Audit_Log::log( 'contact_form_submitted', 'contact', 0, array( 'mail_sent' => $sent ? 'yes' : 'no' ) );
    }

    if ( ! $sent ) {
        psy_redirect_flash( $page, 'ارسال پیام در حال حاضر ممکن نشد. لطفاً کمی بعد دوباره تلاش کنید یا مستقیماً ایمیل بزنید.', 'error' );
    }
    psy_redirect_flash( $page, 'پیام شما ارسال شد. هرچه زودتر پاسخ می‌دهیم.', 'success' );
}
add_action( 'admin_post_nopriv_psy_contact', 'psy_handle_contact' );
add_action( 'admin_post_psy_contact', 'psy_handle_contact' );
