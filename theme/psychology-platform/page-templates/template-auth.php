<?php
/**
 * Template Name: ورود و ثبت‌نام
 * Description: قالب صفحه‌های ورود، ثبت‌نام، بازیابی و تعیین رمز عبور جدید.
 *
 * @package PsychologyPlatform
 */

get_header();

$psy_page_id = get_queried_object_id();
$psy_view    = (string) get_post_meta( $psy_page_id, '_psy_auth_view', true );
if ( ! $psy_view ) {
    $psy_slug = (string) get_post_field( 'post_name', $psy_page_id );
    $psy_map  = array(
        'login'          => 'login',
        'register'       => 'register',
        'lost-password'  => 'lost',
        'reset-password' => 'reset',
    );
    $psy_view = $psy_map[ $psy_slug ] ?? 'login';
}

$psy_fallback  = psy_theme_url( 'dashboard' );
$psy_target    = function_exists( 'psy_safe_redirect_target' ) ? psy_safe_redirect_target( $psy_fallback ) : $psy_fallback;
$psy_login_url = psy_auth_url( 'login' );
$psy_reg_url   = add_query_arg( 'redirect_to', rawurlencode( $psy_target ), psy_auth_url( 'register' ) );
$psy_lost_url  = psy_auth_url( 'lost_password' );
$psy_home      = home_url( '/' );
$psy_brand     = psy_brand_name();
$psy_quote     = (string) psy_mod( 'hero_quote', 'پرسش‌های درست، شروعِ شناخت‌اند.' );

$psy_titles = array(
    'login'    => array( 'خوش آمدید', 'برای ادامه مسیر وارد حساب کاربری خود شوید.', 'ورود به حساب' ),
    'register' => array( 'ساخت حساب کاربری', 'با ساخت حساب، آزمون‌ها، گزارش‌ها و پکیج‌های خود را یکجا داشته باشید.', 'ثبت‌نام' ),
    'lost'     => array( 'بازیابی رمز عبور', 'نام کاربری یا نشانی ایمیل خود را وارد کنید تا پیوند تعیین رمز جدید برایتان ارسال شود.', 'بازیابی رمز' ),
    'reset'    => array( 'تعیین رمز عبور جدید', 'رمز عبور تازه‌ای با حداقل ۱۰ نویسه انتخاب کنید.', 'تعیین رمز جدید' ),
);
$psy_title = $psy_titles[ $psy_view ] ?? $psy_titles['login'];
?>
<div class="auth-shell">
    <div class="psy-container">
        <div class="auth-layout">
            <section class="auth-card" aria-labelledby="auth-title">
                <?php if ( is_user_logged_in() && 'reset' !== $psy_view ) : ?>
                    <p class="psy-eyebrow">حساب کاربری</p>
                    <h1 id="auth-title">شما وارد حساب کاربری هستید</h1>
                    <p class="auth-lead">برای مدیریت آزمون‌ها، گزارش‌ها و پکیج‌ها به داشبورد بروید.</p>
                    <?php psy_theme_flash(); ?>
                    <div class="auth-actions">
                        <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_theme_url( 'dashboard' ) ); ?>">رفتن به داشبورد</a>
                        <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( wp_logout_url( $psy_home ) ); ?>">خروج از حساب</a>
                    </div>
                <?php else : ?>
                    <p class="psy-eyebrow"><?php echo esc_html( $psy_brand ); ?></p>
                    <h1 id="auth-title"><?php echo esc_html( $psy_title[0] ); ?></h1>
                    <p class="auth-lead"><?php echo esc_html( $psy_title[1] ); ?></p>
                    <?php psy_theme_flash(); ?>

                    <?php if ( 'login' === $psy_view ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-form">
                            <input type="hidden" name="action" value="psy_login">
                            <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $psy_target ); ?>">
                            <?php wp_nonce_field( 'psy_login' ); ?>
                            <div class="psy-field">
                                <label for="psy-login-user">نام کاربری یا نشانی ایمیل</label>
                                <input type="text" id="psy-login-user" name="user_login" class="psy-input" required autocomplete="username" dir="ltr" placeholder="username@example.com">
                            </div>
                            <div class="psy-field">
                                <label for="psy-login-pass">رمز عبور</label>
                                <div class="password-field">
                                    <input type="password" id="psy-login-pass" name="user_password" class="psy-input" required autocomplete="current-password" dir="ltr">
                                    <button type="button" class="password-toggle" data-psy-toggle-password data-target="psy-login-pass" aria-pressed="false">نمایش</button>
                                </div>
                            </div>
                            <div class="auth-row">
                                <label class="psy-check-field psy-check-field--inline"><input type="checkbox" name="rememberme" value="1"><span>مرا به خاطر بسپار</span></label>
                                <a class="psy-link" href="<?php echo esc_url( $psy_lost_url ); ?>">رمز عبور را فراموش کرده‌اید؟</a>
                            </div>
                            <button type="submit" class="psy-btn psy-btn--primary psy-btn--block">ورود به حساب</button>
                        </form>
                        <p class="auth-switch">حساب کاربری ندارید؟ <a href="<?php echo esc_url( $psy_reg_url ); ?>">ثبت‌نام کنید</a></p>

                    <?php elseif ( 'register' === $psy_view ) : ?>
                        <?php if ( ! get_option( 'users_can_register' ) ) : ?>
                            <div class="psy-notice psy-notice--warning" role="status">ثبت‌نام کاربران در حال حاضر غیرفعال است. برای ساخت حساب با پشتیبانی تماس بگیرید.</div>
                        <?php else : ?>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-form">
                                <input type="hidden" name="action" value="psy_register">
                                <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $psy_target ); ?>">
                                <?php wp_nonce_field( 'psy_register' ); ?>
                                <div class="psy-hp" aria-hidden="true">
                                    <label for="psy-reg-website">این فیلد را خالی بگذارید</label>
                                    <input type="text" id="psy-reg-website" name="website" tabindex="-1" autocomplete="off">
                                </div>
                                <div class="psy-field">
                                    <label for="psy-reg-name">نام نمایشی <span class="psy-required">*</span></label>
                                    <input type="text" id="psy-reg-name" name="display_name" class="psy-input" required maxlength="80" autocomplete="name" placeholder="نامی که در داشبورد دیده می‌شود">
                                </div>
                                <div class="psy-field">
                                    <label for="psy-reg-user">نام کاربری <span class="psy-required">*</span></label>
                                    <input type="text" id="psy-reg-user" name="user_login" class="psy-input" required maxlength="60" autocomplete="username" dir="ltr" spellcheck="false" placeholder="فقط حروف لاتین، عدد، خط تیره، نقطه و زیرخط">
                                    <small>این نام برای ورود استفاده می‌شود و بعداً قابل تغییر نیست.</small>
                                </div>
                                <div class="psy-field">
                                    <label for="psy-reg-email">نشانی ایمیل <span class="psy-required">*</span></label>
                                    <input type="email" id="psy-reg-email" name="user_email" class="psy-input" required maxlength="190" autocomplete="email" dir="ltr">
                                </div>
                                <div class="psy-field-row">
                                    <div class="psy-field">
                                        <label for="psy-reg-pass1">رمز عبور <span class="psy-required">*</span></label>
                                        <input type="password" id="psy-reg-pass1" name="pass1" class="psy-input" required minlength="10" autocomplete="new-password" dir="ltr">
                                    </div>
                                    <div class="psy-field">
                                        <label for="psy-reg-pass2">تکرار رمز عبور <span class="psy-required">*</span></label>
                                        <input type="password" id="psy-reg-pass2" name="pass2" class="psy-input" required minlength="10" autocomplete="new-password" dir="ltr">
                                    </div>
                                </div>
                                <p class="field-hint">رمز عبور باید حداقل ۱۰ نویسه باشد. از رمزهای تکراری یا قابل حدس استفاده نکنید.</p>
                                <label class="psy-check-field">
                                    <input type="checkbox" name="terms" value="1" required>
                                    <span><a href="<?php echo esc_url( psy_theme_url( 'terms' ) ); ?>">قوانین و مقررات</a> و <a href="<?php echo esc_url( psy_theme_url( 'privacy' ) ); ?>">سیاست حریم خصوصی</a> را خوانده‌ام و می‌پذیرم.</span>
                                </label>
                                <button type="submit" class="psy-btn psy-btn--primary psy-btn--block">ساخت حساب کاربری</button>
                            </form>
                            <p class="auth-switch">قبلاً ثبت‌نام کرده‌اید؟ <a href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( $psy_target ), $psy_login_url ) ); ?>">وارد شوید</a></p>
                        <?php endif; ?>

                    <?php elseif ( 'lost' === $psy_view ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-form">
                            <input type="hidden" name="action" value="psy_lost_password">
                            <?php wp_nonce_field( 'psy_lost_password' ); ?>
                            <div class="psy-field">
                                <label for="psy-lost-user">نام کاربری یا نشانی ایمیل</label>
                                <input type="text" id="psy-lost-user" name="user_login" class="psy-input" required autocomplete="username" dir="ltr">
                            </div>
                            <button type="submit" class="psy-btn psy-btn--primary psy-btn--block">ارسال پیوند بازیابی</button>
                        </form>
                        <p class="auth-switch">پیوند بازیابی را به خاطر دارید؟ <a href="<?php echo esc_url( $psy_login_url ); ?>">بازگشت به ورود</a></p>

                    <?php else : ?>
                        <?php
                        $psy_reset_login = isset( $_GET['login'] ) ? sanitize_text_field( wp_unslash( $_GET['login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        $psy_reset_key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        $psy_reset_user  = ( '' !== $psy_reset_login && '' !== $psy_reset_key ) ? check_password_reset_key( $psy_reset_key, $psy_reset_login ) : new WP_Error( 'invalid_key', 'invalid' );
                        ?>
                        <?php if ( is_wp_error( $psy_reset_user ) ) : ?>
                            <div class="psy-notice psy-notice--error" role="alert">پیوند بازیابی نامعتبر یا منقضی شده است. لطفاً درخواست تازه‌ای ثبت کنید.</div>
                            <a class="psy-btn psy-btn--primary psy-btn--block" href="<?php echo esc_url( $psy_lost_url ); ?>">دریافت پیوند تازه</a>
                        <?php else : ?>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-form">
                                <input type="hidden" name="action" value="psy_reset_password">
                                <input type="hidden" name="login" value="<?php echo esc_attr( $psy_reset_login ); ?>">
                                <input type="hidden" name="key" value="<?php echo esc_attr( $psy_reset_key ); ?>">
                                <?php wp_nonce_field( 'psy_reset_password' ); ?>
                                <div class="psy-field">
                                    <label for="psy-reset-pass1">رمز عبور جدید <span class="psy-required">*</span></label>
                                    <input type="password" id="psy-reset-pass1" name="pass1" class="psy-input" required minlength="10" autocomplete="new-password" dir="ltr">
                                </div>
                                <div class="psy-field">
                                    <label for="psy-reset-pass2">تکرار رمز عبور جدید <span class="psy-required">*</span></label>
                                    <input type="password" id="psy-reset-pass2" name="pass2" class="psy-input" required minlength="10" autocomplete="new-password" dir="ltr">
                                </div>
                                <p class="field-hint">رمز عبور باید حداقل ۱۰ نویسه باشد.</p>
                                <button type="submit" class="psy-btn psy-btn--primary psy-btn--block">ثبت رمز عبور جدید</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </section>

            <aside class="auth-aside" aria-label="درباره حساب کاربری">
                <div class="auth-aside__brand">
                    <span class="auth-aside__mark" aria-hidden="true"><?php echo psy_icon( 'leaf', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <strong><?php echo esc_html( $psy_brand ); ?></strong>
                </div>
                <p class="auth-aside__quote"><?php echo esc_html( $psy_quote ); ?></p>
                <ul class="auth-aside__list">
                    <li><?php echo psy_icon( 'shield', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>پاسخ‌های آزمون‌ها و گزارش‌های شما فقط برای حساب خودتان در دسترس است.</span></li>
                    <li><?php echo psy_icon( 'clipboard', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>آزمون‌های نیمه‌تمام ذخیره می‌شوند و هر زمان می‌توانید ادامه دهید.</span></li>
                    <li><?php echo psy_icon( 'heart', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>گزارش مشترک زوجین فقط با رضایت صریح هر دو نفر ساخته می‌شود.</span></li>
                </ul>
                <a class="auth-aside__back" href="<?php echo esc_url( $psy_home ); ?>">بازگشت به صفحه اصلی</a>
            </aside>
        </div>
    </div>
</div>
<?php
get_footer();
