<?php
/**
 * Template Name: تماس با ما
 *
 * @package PsychologyPlatform
 */

get_header();
while ( have_posts() ) :
    the_post();
    $psy_contact_email = sanitize_email( (string) psy_mod( 'contact_email', get_option( 'admin_email' ) ) );
    $psy_phone         = trim( (string) psy_mod( 'contact_phone', '' ) );
    $psy_address       = trim( (string) psy_mod( 'contact_address', '' ) );
    $psy_hours         = trim( (string) psy_mod( 'contact_hours', '' ) );
    $psy_instagram     = esc_url_raw( (string) psy_mod( 'social_instagram', '' ) );
    $psy_telegram      = esc_url_raw( (string) psy_mod( 'social_telegram', '' ) );
    $psy_current_user  = wp_get_current_user();
    psy_page_hero( array(
        'kicker' => 'ارتباط با ما',
        'title'  => get_the_title(),
    ) );
    ?>
    <article <?php post_class( 'psy-page psy-contact-page' ); ?>>
        <div class="psy-container">
            <?php psy_theme_flash(); ?>
            <div class="contact-layout">
                <div class="contact-info">
                    <div class="entry-content">
                        <?php the_content(); ?>
                    </div>
                    <div class="contact-cards">
                        <?php if ( $psy_contact_email ) : ?>
                            <a class="contact-card" href="<?php echo esc_url( 'mailto:' . $psy_contact_email ); ?>">
                                <span class="contact-card__icon" aria-hidden="true"><?php echo psy_icon( 'mail', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span><strong>ایمیل</strong><span dir="ltr"><?php echo esc_html( $psy_contact_email ); ?></span></span>
                            </a>
                        <?php endif; ?>
                        <?php if ( $psy_phone ) : ?>
                            <a class="contact-card" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $psy_phone ) ); ?>">
                                <span class="contact-card__icon" aria-hidden="true"><?php echo psy_icon( 'phone', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span><strong>تلفن</strong><span dir="ltr"><?php echo esc_html( $psy_phone ); ?></span></span>
                            </a>
                        <?php endif; ?>
                        <?php if ( $psy_address ) : ?>
                            <div class="contact-card">
                                <span class="contact-card__icon" aria-hidden="true"><?php echo psy_icon( 'pin', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span><strong>نشانی</strong><span><?php echo esc_html( $psy_address ); ?></span></span>
                            </div>
                        <?php endif; ?>
                        <?php if ( $psy_hours ) : ?>
                            <div class="contact-card">
                                <span class="contact-card__icon" aria-hidden="true"><?php echo psy_icon( 'clock', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span><strong>ساعات پاسخ‌گویی</strong><span><?php echo esc_html( $psy_hours ); ?></span></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ( $psy_instagram || $psy_telegram ) : ?>
                        <div class="contact-social">
                            <?php if ( $psy_instagram ) : ?>
                                <a class="psy-link" href="<?php echo esc_url( $psy_instagram ); ?>" target="_blank" rel="noopener noreferrer">اینستاگرام <?php echo psy_icon( 'external', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                            <?php endif; ?>
                            <?php if ( $psy_telegram ) : ?>
                                <a class="psy-link" href="<?php echo esc_url( $psy_telegram ); ?>" target="_blank" rel="noopener noreferrer">تلگرام <?php echo psy_icon( 'external', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="contact-form-card">
                    <h2>پیام خود را بنویسید</h2>
                    <p>برای پرسش درباره آزمون‌ها، پکیج‌ها یا حریم خصوصی داده‌ها، فرم زیر را کامل کنید.</p>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-form">
                        <input type="hidden" name="action" value="psy_contact">
                        <?php wp_nonce_field( 'psy_contact' ); ?>
                        <div class="psy-hp" aria-hidden="true">
                            <label for="psy-contact-website">این فیلد را خالی بگذارید</label>
                            <input type="text" id="psy-contact-website" name="website" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="psy-field-row">
                            <div class="psy-field">
                                <label for="psy-contact-name">نام و نام خانوادگی <span class="psy-required">*</span></label>
                                <input type="text" id="psy-contact-name" name="name" class="psy-input" required maxlength="120" autocomplete="name" value="<?php echo esc_attr( $psy_current_user->exists() ? $psy_current_user->display_name : '' ); ?>">
                            </div>
                            <div class="psy-field">
                                <label for="psy-contact-email">نشانی ایمیل <span class="psy-required">*</span></label>
                                <input type="email" id="psy-contact-email" name="email" class="psy-input" required maxlength="190" autocomplete="email" dir="ltr" value="<?php echo esc_attr( $psy_current_user->exists() ? $psy_current_user->user_email : '' ); ?>">
                            </div>
                        </div>
                        <div class="psy-field">
                            <label for="psy-contact-subject">موضوع</label>
                            <input type="text" id="psy-contact-subject" name="subject" class="psy-input" maxlength="180" placeholder="مثلاً: پرسش درباره گزارش آزمون">
                        </div>
                        <div class="psy-field">
                            <label for="psy-contact-message">متن پیام <span class="psy-required">*</span></label>
                            <textarea id="psy-contact-message" name="message" rows="6" class="psy-textarea" required maxlength="4000" placeholder="پیام خود را واضح بنویسید. اطلاعات حساس پزشکی یا پاسخ‌های آزمون را در این فرم قرار ندهید."></textarea>
                        </div>
                        <label class="psy-check-field">
                            <input type="checkbox" name="privacy_consent" value="1" required>
                            <span>می‌دانم که پیام من برای پاسخ‌گویی به تیم مرکز ارسال می‌شود و <a href="<?php echo esc_url( psy_theme_url( 'privacy' ) ); ?>">سیاست حریم خصوصی</a> را خوانده‌ام.</span>
                        </label>
                        <button type="submit" class="psy-btn psy-btn--primary">ارسال پیام</button>
                    </form>
                </div>
            </div>
        </div>
    </article>
    <?php
endwhile;
get_footer();
