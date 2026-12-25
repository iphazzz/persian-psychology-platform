<?php
/**
 * Site footer.
 *
 * @package PsychologyPlatform
 */

$psy_brand = psy_brand_name();
$psy_map   = (array) get_option( 'psy_core_pages', array() );
$psy_email = sanitize_email( (string) psy_mod( 'contact_email', get_option( 'admin_email' ) ) );
$psy_phone = trim( (string) psy_mod( 'contact_phone', '' ) );
$psy_addr  = trim( (string) psy_mod( 'contact_address', '' ) );
$psy_hours = trim( (string) psy_mod( 'contact_hours', '' ) );
$psy_insta = esc_url_raw( (string) psy_mod( 'social_instagram', '' ) );
$psy_tg    = esc_url_raw( (string) psy_mod( 'social_telegram', '' ) );
$psy_year  = class_exists( 'PSY_Jalali' ) ? (int) PSY_Jalali::from_gregorian( (int) wp_date( 'Y' ), (int) wp_date( 'n' ), (int) wp_date( 'j' ) )[0] : (int) wp_date( 'Y' );
?>
</main>

<footer class="site-footer" aria-label="پانویس سایت">
    <div class="psy-container">
        <div class="footer-grid">
            <div class="footer-brand">
                <?php psy_render_brand( 'footer' ); ?>
                <p class="footer-about"><?php echo esc_html( (string) psy_mod( 'footer_about', 'فضایی آرام برای خودشناسی، یادگیری مهارت‌های ارتباطی و ساختن گام‌های کوچک اما واقعی در زندگی روزمره.' ) ); ?></p>
                <?php if ( $psy_insta || $psy_tg ) : ?>
                    <div class="footer-social">
                        <?php if ( $psy_insta ) : ?>
                            <a href="<?php echo esc_url( $psy_insta ); ?>" target="_blank" rel="noopener noreferrer">اینستاگرام <?php echo psy_icon( 'external', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                        <?php endif; ?>
                        <?php if ( $psy_tg ) : ?>
                            <a href="<?php echo esc_url( $psy_tg ); ?>" target="_blank" rel="noopener noreferrer">تلگرام <?php echo psy_icon( 'external', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="footer-col">
                <h2>دسترسی سریع</h2>
                <?php
                wp_nav_menu( array(
                    'theme_location' => 'footer',
                    'container'      => false,
                    'menu_class'     => 'footer-menu',
                    'fallback_cb'    => 'psy_footer_menu_fallback',
                    'depth'          => 1,
                ) );
                ?>
            </div>

            <div class="footer-col">
                <h2>حساب کاربری</h2>
                <ul class="footer-menu">
                    <?php if ( is_user_logged_in() ) : ?>
                        <li><a href="<?php echo esc_url( psy_theme_url( 'dashboard' ) ); ?>">داشبورد کاربری</a></li>
                        <li><a href="<?php echo esc_url( psy_theme_url( 'dashboard', array( 'psy_tab' => 'packages' ) ) ); ?>">پکیج‌های من</a></li>
                        <li><a href="<?php echo esc_url( psy_theme_url( 'couples' ) ); ?>">دعوت از همسر</a></li>
                        <li><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">خروج از حساب</a></li>
                    <?php else : ?>
                        <li><a href="<?php echo esc_url( psy_theme_url( 'login' ) ); ?>">ورود</a></li>
                        <li><a href="<?php echo esc_url( psy_theme_url( 'register' ) ); ?>">ثبت‌نام</a></li>
                        <li><a href="<?php echo esc_url( psy_theme_url( 'assessments' ) ); ?>">آزمون‌های روان‌شناسی</a></li>
                        <li><a href="<?php echo esc_url( psy_theme_url( 'couples' ) ); ?>">دعوت از همسر</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="footer-col">
                <h2>ارتباط با ما</h2>
                <ul class="footer-contact">
                    <?php if ( $psy_phone ) : ?>
                        <li><?php echo psy_icon( 'phone', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $psy_phone ) ); ?>" dir="ltr"><?php echo esc_html( $psy_phone ); ?></a></li>
                    <?php endif; ?>
                    <?php if ( $psy_email ) : ?>
                        <li><?php echo psy_icon( 'mail', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a href="<?php echo esc_url( 'mailto:' . $psy_email ); ?>" dir="ltr"><?php echo esc_html( $psy_email ); ?></a></li>
                    <?php endif; ?>
                    <?php if ( $psy_addr ) : ?>
                        <li><?php echo psy_icon( 'pin', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $psy_addr ); ?></span></li>
                    <?php endif; ?>
                    <?php if ( $psy_hours ) : ?>
                        <li><?php echo psy_icon( 'clock', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $psy_hours ); ?></span></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© <?php echo esc_html( psy_persian_digits( $psy_year ) . ' ' . $psy_brand . ' — همه حقوق محفوظ است.' ); ?></p>
            <div class="footer-legal">
                <?php if ( ! empty( $psy_map['terms'] ) ) : ?>
                    <a href="<?php echo esc_url( get_permalink( (int) $psy_map['terms'] ) ); ?>">قوانین و مقررات</a>
                <?php endif; ?>
                <?php if ( ! empty( $psy_map['privacy'] ) ) : ?>
                    <a href="<?php echo esc_url( get_permalink( (int) $psy_map['privacy'] ) ); ?>">حریم خصوصی</a>
                <?php endif; ?>
                <?php $psy_note = trim( (string) psy_mod( 'footer_note', '' ) ); ?>
                <?php if ( $psy_note ) : ?>
                    <span><?php echo esc_html( $psy_note ); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
