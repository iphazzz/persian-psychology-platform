<?php
/**
 * Persian authentication flows: login, registration, password recovery and reset.
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Auth page URL.
 *
 * @param string $view login|register|lost_password|reset_password.
 * @param array  $args Query args.
 * @return string
 */
function psy_auth_url( $view, $args = array() ) {
    return psy_theme_url( $view, $args );
}

/**
 * Clean a validated post-login redirect target, avoiding auth loops.
 *
 * @param string $fallback Fallback URL.
 * @return string
 */
function psy_auth_target( $fallback = '' ) {
    $fallback = $fallback ? $fallback : psy_theme_url( 'dashboard' );
    $target   = function_exists( 'psy_safe_redirect_target' ) ? psy_safe_redirect_target( $fallback ) : $fallback;
    if ( ! $target ) {
        $target = $fallback;
    }
    $blocked  = array( psy_auth_url( 'login' ), psy_auth_url( 'register' ), psy_auth_url( 'lost_password' ) );
    foreach ( $blocked as $url ) {
        if ( untrailingslashit( $target ) === untrailingslashit( $url ) ) {
            return $fallback;
        }
    }
    return $target;
}

/**
 * Handle login form.
 */
function psy_handle_login() {
    $target    = psy_auth_target();
    $login_url = add_query_arg( 'redirect_to', rawurlencode( $target ), psy_auth_url( 'login' ) );
    $nonce    = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

    if ( ! wp_verify_nonce( $nonce, 'psy_login' ) ) {
        psy_redirect_flash( $login_url, 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.', 'error' );
    }

    $login    = trim( sanitize_text_field( wp_unslash( $_POST['user_login'] ?? '' ) ) );
    $password = isset( $_POST['user_password'] ) ? (string) wp_unslash( $_POST['user_password'] ) : '';
    $remember = ! empty( $_POST['rememberme'] );
    $limit_id = md5( strtolower( $login ) );

    if ( '' === $login || '' === $password ) {
        psy_redirect_flash( $login_url, 'نام کاربری و رمز عبور را وارد کنید.', 'error' );
    }
    if ( ! psy_theme_rate_limit( 'login', 8, 15 * MINUTE_IN_SECONDS, $limit_id ) ) {
        psy_redirect_flash( $login_url, 'تلاش‌های ناموفق زیاد بوده است. لطفاً چند دقیقه دیگر دوباره تلاش کنید.', 'warning' );
    }

    if ( is_email( $login ) ) {
        $user = get_user_by( 'email', $login );
        if ( $user ) {
            $login = $user->user_login;
        }
    }

    $user = wp_signon( array(
        'user_login'    => $login,
        'user_password' => $password,
        'remember'      => $remember,
    ), is_ssl() );

    if ( is_wp_error( $user ) ) {
        psy_redirect_flash( $login_url, 'نام کاربری یا رمز عبور نادرست است.', 'error' );
    }

    if ( class_exists( 'PSY_Rate_Limiter' ) ) {
        PSY_Rate_Limiter::clear( 'login', $limit_id );
    }
    wp_safe_redirect( $target );
    exit;
}
add_action( 'admin_post_nopriv_psy_login', 'psy_handle_login' );
add_action( 'admin_post_psy_login', 'psy_handle_login' );

/**
 * Handle registration form.
 */
function psy_handle_register() {
    $target = psy_auth_target();
    $back   = add_query_arg( 'redirect_to', rawurlencode( $target ), psy_auth_url( 'register' ) );

    if ( is_user_logged_in() ) {
        wp_safe_redirect( $target );
        exit;
    }
    if ( ! get_option( 'users_can_register' ) ) {
        psy_redirect_flash( $back, 'ثبت‌نام کاربران در حال حاضر غیرفعال است.', 'warning' );
    }

    $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'psy_register' ) ) {
        psy_redirect_flash( $back, 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.', 'error' );
    }
    if ( ! empty( $_POST['website'] ) ) {
        // Honeypot: silently send bots back.
        wp_safe_redirect( $back );
        exit;
    }
    if ( ! psy_theme_rate_limit( 'register', 5, HOUR_IN_SECONDS ) ) {
        psy_redirect_flash( $back, 'تعداد ثبت‌نام‌ها از این شبکه زیاد بوده است. کمی بعد دوباره تلاش کنید.', 'warning' );
    }

    $display_name = trim( sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) ) );
    $username_raw = trim( wp_unslash( $_POST['user_login'] ?? '' ) );
    $username     = sanitize_user( $username_raw, true );
    $email        = trim( sanitize_email( wp_unslash( $_POST['user_email'] ?? '' ) ) );
    $password     = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : '';
    $password2    = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : '';
    $terms        = ! empty( $_POST['terms'] );

    if ( '' === $display_name ) {
        psy_redirect_flash( $back, 'نام نمایشی را وارد کنید.', 'error' );
    }
    if ( '' === $username || $username !== $username_raw || ! validate_username( $username ) ) {
        psy_redirect_flash( $back, 'نام کاربری فقط می‌تواند شامل حروف لاتین، عدد، خط تیره، نقطه و زیرخط باشد.', 'error' );
    }
    if ( username_exists( $username ) ) {
        psy_redirect_flash( $back, 'این نام کاربری قبلاً ثبت شده است.', 'error' );
    }
    if ( '' === $email || ! is_email( $email ) ) {
        psy_redirect_flash( $back, 'نشانی ایمیل معتبر وارد کنید.', 'error' );
    }
    if ( email_exists( $email ) ) {
        psy_redirect_flash( $back, 'این نشانی ایمیل قبلاً ثبت شده است.', 'error' );
    }
    if ( mb_strlen( $password ) < 10 ) {
        psy_redirect_flash( $back, 'رمز عبور باید حداقل ۱۰ نویسه باشد.', 'error' );
    }
    if ( ! hash_equals( $password, $password2 ) ) {
        psy_redirect_flash( $back, 'رمز عبور و تکرار آن یکسان نیستند.', 'error' );
    }
    if ( ! $terms ) {
        psy_redirect_flash( $back, 'برای ساخت حساب باید قوانین و حریم خصوصی را بپذیرید.', 'error' );
    }

    $user_id = wp_insert_user( array(
        'user_login'   => $username,
        'user_pass'    => $password,
        'user_email'   => $email,
        'display_name' => $display_name,
        'nickname'     => $display_name,
        'role'         => get_option( 'default_role', 'subscriber' ) ?: 'subscriber',
    ) );
    if ( is_wp_error( $user_id ) ) {
        psy_redirect_flash( $back, 'ساخت حساب ممکن نشد. لطفاً اطلاعات را بازبینی کنید.', 'error' );
    }

    if ( class_exists( 'PSY_Consents' ) ) {
        PSY_Consents::record( (int) $user_id, 'terms_and_privacy', true, 0, class_exists( 'PSY_Consents' ) ? PSY_Consents::POLICY_VERSION : '1.0', array( 'source' => 'registration' ) );
    }

    wp_set_current_user( (int) $user_id );
    wp_set_auth_cookie( (int) $user_id, true, is_ssl() );
    $user = get_userdata( (int) $user_id );
    if ( $user ) {
        do_action( 'wp_login', $user->user_login, $user );
    }

    $brand = function_exists( 'psy_brand_name' ) ? psy_brand_name() : get_bloginfo( 'name' );
    $login_url = psy_auth_url( 'login' );
    $subject   = 'حساب شما در ' . $brand . ' ساخته شد';
    $message   = "سلام {$display_name}،\n\nحساب کاربری شما با نام کاربری {$username} ساخته شد.\nنشانی ورود: {$login_url}\n\nاگر شما این حساب را نساخته‌اید، این ایمیل را نادیده بگیرید و با پشتیبانی تماس بگیرید.\n";
    wp_mail( $email, $subject, $message, array( 'Content-Type: text/plain; charset=UTF-8' ) );

    psy_add_flash( 'حساب شما ساخته شد. به جمع ما خوش آمدید.', 'success' );
    wp_safe_redirect( $target );
    exit;
}
add_action( 'admin_post_nopriv_psy_register', 'psy_handle_register' );
add_action( 'admin_post_psy_register', 'psy_handle_register' );

/**
 * Handle password recovery request.
 */
function psy_handle_lost_password() {
    $page = psy_auth_url( 'lost_password' );
    $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

    if ( ! wp_verify_nonce( $nonce, 'psy_lost_password' ) ) {
        psy_redirect_flash( $page, 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.', 'error' );
    }
    if ( ! psy_theme_rate_limit( 'lost_password', 5, 15 * MINUTE_IN_SECONDS ) ) {
        psy_redirect_flash( $page, 'تعداد درخواست‌ها زیاد بوده است. لطفاً کمی بعد دوباره تلاش کنید.', 'warning' );
    }

    $identifier = trim( sanitize_text_field( wp_unslash( $_POST['user_login'] ?? '' ) ) );
    $generic    = 'اگر حسابی با این مشخصات وجود داشته باشد، پیوند بازیابی رمز به ایمیل آن ارسال می‌شود. صندوق ورودی و پوشه هرزنامه را بررسی کنید.';

    if ( '' === $identifier ) {
        psy_redirect_flash( $page, 'نام کاربری یا نشانی ایمیل خود را وارد کنید.', 'error' );
    }

    $user = is_email( $identifier ) ? get_user_by( 'email', $identifier ) : get_user_by( 'login', $identifier );
    if ( $user ) {
        $key = get_password_reset_key( $user );
        if ( ! is_wp_error( $key ) ) {
            $reset_url = add_query_arg( array(
                'login' => $user->user_login,
                'key'   => $key,
            ), psy_auth_url( 'reset_password' ) );
            $brand   = function_exists( 'psy_brand_name' ) ? psy_brand_name() : get_bloginfo( 'name' );
            $subject = 'بازیابی رمز عبور ' . $brand;
            $message = "سلام {$user->display_name}،\n\nبرای تعیین رمز عبور جدید، از پیوند زیر استفاده کنید:\n{$reset_url}\n\nاین پیوند محدودیت زمانی دارد. اگر شما درخواست بازیابی نداده‌اید، این ایمیل را نادیده بگیرید؛ رمز عبور فعلی شما تغییری نمی‌کند.\n";
            wp_mail( $user->user_email, $subject, $message, array( 'Content-Type: text/plain; charset=UTF-8' ) );
        }
    }

    psy_redirect_flash( $page, $generic, 'success' );
}
add_action( 'admin_post_nopriv_psy_lost_password', 'psy_handle_lost_password' );
add_action( 'admin_post_psy_lost_password', 'psy_handle_lost_password' );

/**
 * Handle new password submission.
 */
function psy_handle_reset_password() {
    $login = isset( $_POST['login'] ) ? sanitize_text_field( wp_unslash( $_POST['login'] ) ) : '';
    $key   = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
    $back  = add_query_arg( array( 'login' => $login, 'key' => $key ), psy_auth_url( 'reset_password' ) );
    $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

    if ( ! wp_verify_nonce( $nonce, 'psy_reset_password' ) ) {
        psy_redirect_flash( $back, 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.', 'error' );
    }
    if ( ! psy_theme_rate_limit( 'reset_password', 8, 15 * MINUTE_IN_SECONDS ) ) {
        psy_redirect_flash( $back, 'تعداد درخواست‌ها زیاد بوده است. کمی بعد دوباره تلاش کنید.', 'warning' );
    }

    $user = check_password_reset_key( $key, $login );
    if ( is_wp_error( $user ) ) {
        psy_redirect_flash( psy_auth_url( 'lost_password' ), 'پیوند بازیابی نامعتبر یا منقضی شده است. لطفاً درخواست تازه‌ای ثبت کنید.', 'error' );
    }

    $password  = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : '';
    $password2 = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : '';

    if ( mb_strlen( $password ) < 10 ) {
        psy_redirect_flash( $back, 'رمز عبور باید حداقل ۱۰ نویسه باشد.', 'error' );
    }
    if ( ! hash_equals( $password, $password2 ) ) {
        psy_redirect_flash( $back, 'رمز عبور و تکرار آن یکسان نیستند.', 'error' );
    }

    reset_password( $user, $password );
    psy_redirect_flash( psy_auth_url( 'login' ), 'رمز عبور با موفقیت تغییر کرد. اکنون می‌توانید وارد شوید.', 'success' );
}
add_action( 'admin_post_nopriv_psy_reset_password', 'psy_handle_reset_password' );
add_action( 'admin_post_psy_reset_password', 'psy_handle_reset_password' );
